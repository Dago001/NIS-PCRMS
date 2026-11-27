<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Models\DocumentAccessLog;
use App\Models\InvestigationCase;
use App\Models\InvestigationDocument;
use App\Models\Passport;
use App\Models\PassportDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\ImageManager;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentSecurityService
{
    private const MAGIC_SIGNATURES = [
        'application/pdf' => ['%PDF-'],
        'image/jpeg' => ["\xFF\xD8\xFF"],
        'image/png' => ["\x89PNG\r\n\x1A\n"],
    ];

    public function __construct(private readonly AuditService $audit) {}

    public function storePassportDocument(
        Passport $passport,
        UploadedFile $file,
        DocumentType $documentType,
        string $title,
        User $uploader
    ): PassportDocument {
        $processed = $this->validateAndStorePrivate($file, "passports/{$passport->id}");

        $doc = PassportDocument::create([
            'passport_id' => $passport->id,
            'document_type' => $documentType,
            'title' => $title,
            'original_filename' => $this->sanitizeFilename($file->getClientOriginalName()),
            'stored_filename' => $processed['stored_filename'],
            'storage_disk' => 'private_documents',
            'storage_path' => $processed['storage_path'],
            'mime_type' => $processed['mime_type'],
            'file_size' => $processed['file_size'],
            'sha256_hash' => $processed['sha256_hash'],
            'is_encrypted' => $processed['is_encrypted'],
            'scan_status' => $processed['scan_status'],
            'uploaded_by' => $uploader->id,
            'uploaded_at' => now(),
        ]);

        $this->audit->log(
            category: 'document',
            action: 'document_uploaded',
            description: "Uploaded {$documentType->label()} ('{$title}') for passport {$passport->tracking_number}.",
            auditable: $doc,
            newValues: [
                'passport_id' => $passport->id,
                'document_type' => $documentType->value,
                'mime_type' => $processed['mime_type'],
                'file_size' => $processed['file_size'],
                'sha256_hash' => $processed['sha256_hash'],
            ],
            actor: $uploader
        );

        return $doc;
    }

    public function storeInvestigationDocument(
        InvestigationCase $case,
        ?Passport $passport,
        UploadedFile $file,
        string $documentType,
        string $title,
        User $uploader
    ): InvestigationDocument {
        $processed = $this->validateAndStorePrivate($file, "investigations/{$case->id}");

        $doc = InvestigationDocument::create([
            'investigation_case_id' => $case->id,
            'passport_id' => $passport?->id,
            'document_type' => $documentType,
            'title' => $title,
            'original_filename' => $this->sanitizeFilename($file->getClientOriginalName()),
            'stored_filename' => $processed['stored_filename'],
            'storage_disk' => 'private_documents',
            'storage_path' => $processed['storage_path'],
            'mime_type' => $processed['mime_type'],
            'file_size' => $processed['file_size'],
            'sha256_hash' => $processed['sha256_hash'],
            'is_encrypted' => $processed['is_encrypted'],
            'uploaded_by' => $uploader->id,
            'uploaded_at' => now(),
        ]);

        $this->audit->log(
            category: 'document',
            action: 'investigation_document_uploaded',
            description: "Uploaded investigation document '{$title}' for case {$case->case_reference}.",
            auditable: $doc,
            newValues: [
                'investigation_case_id' => $case->id,
                'passport_id' => $passport?->id,
                'mime_type' => $processed['mime_type'],
                'sha256_hash' => $processed['sha256_hash'],
            ],
            actor: $uploader
        );

        return $doc;
    }

    public function streamPassportDocument(PassportDocument $document, User $accessor, bool $inline = false): StreamedResponse
    {
        return $this->streamPrivateFile(
            disk: $document->storage_disk,
            path: $document->storage_path,
            originalFilename: $document->original_filename,
            mimeType: $document->mime_type,
            isEncrypted: $document->is_encrypted,
            expectedHash: $document->sha256_hash,
            docTypeLabel: 'passport_document',
            docId: $document->id,
            passportId: $document->passport_id,
            accessor: $accessor,
            inline: $inline
        );
    }

    public function streamInvestigationDocument(InvestigationDocument $document, User $accessor, bool $inline = false): StreamedResponse
    {
        return $this->streamPrivateFile(
            disk: $document->storage_disk,
            path: $document->storage_path,
            originalFilename: $document->original_filename,
            mimeType: $document->mime_type,
            isEncrypted: $document->is_encrypted,
            expectedHash: $document->sha256_hash,
            docTypeLabel: 'investigation_document',
            docId: $document->id,
            passportId: $document->passport_id,
            accessor: $accessor,
            inline: $inline
        );
    }

    /**
     * @return array{stored_filename: string, storage_path: string, mime_type: string, file_size: int, sha256_hash: string, is_encrypted: bool, scan_status: string}
     */
    private function validateAndStorePrivate(UploadedFile $file, string $subDirectory): array
    {
        $maxBytes = config('nis.documents.max_upload_kb', 10240) * 1024;
        if ($file->getSize() > $maxBytes) {
            throw new RuntimeException('Uploaded file exceeds the maximum authorised size limit.');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $allowedExtensions = config('nis.documents.allowed_extensions', ['pdf', 'jpg', 'jpeg', 'png']);
        if (! in_array($extension, $allowedExtensions, true)) {
            throw new RuntimeException("File extension '.{$extension}' is not permitted.");
        }

        $detectedMime = (string) $file->getMimeType();
        $allowedMimes = config('nis.documents.allowed_mimes', ['application/pdf', 'image/jpeg', 'image/png']);
        if (! in_array($detectedMime, $allowedMimes, true)) {
            throw new RuntimeException("Detected MIME type '{$detectedMime}' is not permitted.");
        }

        $rawBytes = file_get_contents($file->getRealPath());
        if ($rawBytes === false || $rawBytes === '') {
            throw new RuntimeException('Uploaded file could not be read or is empty.');
        }

        // Magic byte verification against MIME spoofing
        $this->assertMagicBytes($rawBytes, $detectedMime);

        // Optional ClamAV malware scan when enabled on production host
        $scanStatus = 'clean';
        if (config('nis.documents.clamav_enabled')) {
            $scanStatus = $this->runClamAvScan($file->getRealPath());
        }

        // Re-encode uploaded raster images via Intervention Image to strip EXIF metadata and neutralize embedded payloads
        if (in_array($detectedMime, ['image/jpeg', 'image/png'], true)) {
            try {
                $manager = new ImageManager(new GdDriver());
                $image = method_exists($manager, 'decodeBinary')
                    ? $manager->decodeBinary($rawBytes)
                    : $manager->read($rawBytes);
                if ($image->width() > 2400) {
                    $image->scaleDown(width: 2400);
                }
                $encoded = $detectedMime === 'image/png'
                    ? $image->encode(new PngEncoder())->toString()
                    : $image->encode(new JpegEncoder(quality: 88))->toString();
                $rawBytes = $encoded;
            } catch (\Throwable $e) {
                report($e);
                throw new RuntimeException('Image failed integrity verification and could not be safely processed.');
            }
        }

        $sha256 = hash('sha256', $rawBytes);
        $fileSize = strlen($rawBytes);
        $encrypt = (bool) config('nis.documents.encrypt_at_rest', true);
        $payload = $encrypt ? Crypt::encryptString(base64_encode($rawBytes)) : $rawBytes;

        $storedFilename = Str::uuid()->toString().($encrypt ? '.enc' : ".{$extension}");
        $storagePath = trim($subDirectory, '/').'/'.$storedFilename;

        Storage::disk('private_documents')->put($storagePath, $payload);

        return [
            'stored_filename' => $storedFilename,
            'storage_path' => $storagePath,
            'mime_type' => $detectedMime,
            'file_size' => $fileSize,
            'sha256_hash' => $sha256,
            'is_encrypted' => $encrypt,
            'scan_status' => $scanStatus,
        ];
    }

    private function streamPrivateFile(
        string $disk,
        string $path,
        string $originalFilename,
        string $mimeType,
        bool $isEncrypted,
        string $expectedHash,
        string $docTypeLabel,
        int $docId,
        ?int $passportId,
        User $accessor,
        bool $inline
    ): StreamedResponse {
        // Prevent path traversal
        if (str_contains($path, '..')) {
            throw new RuntimeException('Invalid document path detected.');
        }

        if (! Storage::disk($disk)->exists($path)) {
            abort(404, 'Document file not found in secure vault.');
        }

        $stored = Storage::disk($disk)->get($path);
        $binary = $isEncrypted ? base64_decode(Crypt::decryptString($stored), true) : $stored;

        if ($binary === false || ! hash_equals($expectedHash, hash('sha256', $binary))) {
            $this->audit->log(
                category: 'document',
                action: 'document_integrity_failure',
                description: "Document integrity hash mismatch detected while accessing {$docTypeLabel} #{$docId}.",
                metadata: ['document_type' => $docTypeLabel, 'document_id' => $docId],
                actor: $accessor
            );
            abort(500, 'Document integrity check failed. Incident logged.');
        }

        $action = $inline ? 'preview' : 'download';

        DocumentAccessLog::create([
            'document_type' => $docTypeLabel,
            'document_id' => $docId,
            'passport_id' => $passportId,
            'user_id' => $accessor->id,
            'action' => $action,
            'ip_address' => Request::ip(),
            'user_agent' => mb_substr((string) Request::userAgent(), 0, 500),
            'accessed_at' => now(),
        ]);

        $this->audit->log(
            category: 'document',
            action: "document_{$action}",
            description: "Officer {$accessor->service_number} performed {$action} on {$docTypeLabel} #{$docId}.",
            metadata: ['document_type' => $docTypeLabel, 'document_id' => $docId, 'passport_id' => $passportId],
            actor: $accessor
        );

        $disposition = $inline ? 'inline' : 'attachment';
        $safeFilename = $this->sanitizeFilename($originalFilename);

        return response()->stream(function () use ($binary) {
            echo $binary;
        }, 200, [
            'Content-Type' => $mimeType,
            'Content-Length' => (string) strlen($binary),
            'Content-Disposition' => "{$disposition}; filename=\"{$safeFilename}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
        ]);
    }

    private function assertMagicBytes(string $bytes, string $mime): void
    {
        $signatures = self::MAGIC_SIGNATURES[$mime] ?? [];
        foreach ($signatures as $sig) {
            if (str_starts_with($bytes, $sig)) {
                return;
            }
        }

        throw new RuntimeException('Uploaded file content does not match its declared file format.');
    }

    private function runClamAvScan(string $realPath): string
    {
        $binary = (string) config('nis.documents.clamav_binary', '/usr/bin/clamscan');
        if (! is_executable($binary)) {
            return 'skipped';
        }

        $process = new \Symfony\Component\Process\Process([$binary, '--no-summary', $realPath]);
        $process->setTimeout(30);
        $process->run();
        $exitCode = $process->getExitCode();

        if ($exitCode === 1) {
            throw new RuntimeException('Security scan detected potential malware in uploaded file. Upload rejected.');
        }

        return $exitCode === 0 ? 'clean' : 'skipped';
    }

    private function sanitizeFilename(string $filename): string
    {
        $base = basename(str_replace(['\\', '/'], '_', $filename));

        return preg_replace('/[^A-Za-z0-9._-]/', '_', $base) ?: 'document';
    }
}
