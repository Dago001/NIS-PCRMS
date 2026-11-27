<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;

class AuditService
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'mfa_secret',
        'mfa_recovery_codes',
        'remember_token',
        '_token',
        'passport_number_encrypted',
        'claimant_id_number_encrypted',
        'file_contents',
        'raw_content',
    ];

    public function log(
        string $category,
        string $action,
        string $description,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $metadata = null,
        ?User $actor = null
    ): AuditLog {
        $actor = $actor ?? Auth::user();
        $cleanOld = $this->sanitize($oldValues);
        $cleanNew = $this->sanitize($newValues);
        $cleanMeta = $this->sanitize($metadata);

        $auditLog = DB::transaction(function () use (
            $category,
            $action,
            $description,
            $auditable,
            $cleanOld,
            $cleanNew,
            $cleanMeta,
            $actor
        ) {
            $last = AuditLog::query()
                ->orderByDesc('sequence_number')
                ->lockForUpdate()
                ->first();

            $sequenceNumber = $last ? ((int) $last->sequence_number + 1) : 1;
            $previousHash = $last ? $last->record_hash : str_repeat('0', 64);
            $occurredAt = now()->startOfSecond();

            $entry = new AuditLog([
                'sequence_number' => $sequenceNumber,
                'category' => $category,
                'action' => $action,
                'auditable_type' => $auditable ? $auditable::class : null,
                'auditable_id' => $auditable?->getKey(),
                'actor_id' => $actor?->id,
                'actor_name' => $actor?->name ?? 'System',
                'actor_service_number' => $actor?->service_number,
                'actor_role' => $actor?->primary_role_name,
                'ip_address' => app()->runningInConsole() ? '127.0.0.1' : Request::ip(),
                'user_agent' => app()->runningInConsole() ? 'artisan-cli' : mb_substr((string) Request::userAgent(), 0, 500),
                'request_method' => app()->runningInConsole() ? 'CLI' : Request::method(),
                'request_url' => app()->runningInConsole() ? 'artisan' : mb_substr((string) Request::fullUrl(), 0, 500),
                'description' => $description,
                'old_values' => $cleanOld,
                'new_values' => $cleanNew,
                'metadata' => $cleanMeta,
                'previous_hash' => $previousHash,
                'occurred_at' => $occurredAt,
            ]);

            $entry->record_hash = $entry->computeExpectedHash();
            $entry->save();

            return $entry;
        });

        // Mirror to Spatie Activitylog for dual operational visibility
        try {
            $activity = activity($category)
                ->event($action)
                ->withProperties([
                    'audit_sequence' => $auditLog->sequence_number,
                    'metadata' => $cleanMeta,
                ]);
            if ($actor) {
                $activity->causedBy($actor);
            }
            if ($auditable) {
                $activity->performedOn($auditable);
            }
            $activity->log($description);
        } catch (\Throwable) {
            // Do not fail primary transaction if secondary activity log mirror fails
        }

        return $auditLog;
    }

    /**
     * Verify full cryptographic hash chain across the audit_logs table.
     *
     * @return array{valid: bool, checked: int, broken_sequence: ?int, reason: ?string}
     */
    public function verifyChain(): array
    {
        $expectedPreviousHash = str_repeat('0', 64);
        $expectedSequence = 1;
        $checked = 0;

        foreach (AuditLog::query()->orderBy('sequence_number')->cursor() as $log) {
            $checked++;

            if ((int) $log->sequence_number !== $expectedSequence) {
                return [
                    'valid' => false,
                    'checked' => $checked,
                    'broken_sequence' => (int) $log->sequence_number,
                    'reason' => "Sequence gap detected: expected {$expectedSequence}, found {$log->sequence_number}.",
                ];
            }

            if ($log->previous_hash !== $expectedPreviousHash) {
                return [
                    'valid' => false,
                    'checked' => $checked,
                    'broken_sequence' => (int) $log->sequence_number,
                    'reason' => "Previous hash mismatch at sequence {$log->sequence_number}.",
                ];
            }

            $computed = $log->computeExpectedHash();
            if (! hash_equals($computed, $log->record_hash)) {
                return [
                    'valid' => false,
                    'checked' => $checked,
                    'broken_sequence' => (int) $log->sequence_number,
                    'reason' => "Record hash mismatch (tampered payload) at sequence {$log->sequence_number}.",
                ];
            }

            $expectedPreviousHash = $log->record_hash;
            $expectedSequence++;
        }

        return [
            'valid' => true,
            'checked' => $checked,
            'broken_sequence' => null,
            'reason' => null,
        ];
    }

    private function sanitize(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        $clean = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);
            if (in_array($lowerKey, self::SENSITIVE_KEYS, true) || str_contains($lowerKey, 'password') || str_contains($lowerKey, 'secret') || str_contains($lowerKey, 'token')) {
                $clean[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $clean[$key] = $this->sanitize($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
