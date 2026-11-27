<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\PassportStatus;
use App\Models\Passport;
use App\Models\PassportHolder;
use App\Models\RecoveryRecord;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PassportRegistrationService
{
    public function __construct(
        private readonly ReferenceNumberService $refGenerator,
        private readonly DocumentSecurityService $documentService,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications
    ) {}

    /**
     * Register a new passport (or save as draft) across sections A-E.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|array<int, UploadedFile>>  $files
     */
    public function register(array $data, array $files, User $officer, bool $asDraft = false): Passport
    {
        $normalizedNumber = Passport::normalizeNumber($data['passport_number']);
        $numberHash = Passport::hashNumber($normalizedNumber);
        $numberMasked = Passport::maskNumber($normalizedNumber);
        $uniqueGuard = Passport::buildUniqueGuard(
            (int) $data['issuing_country_id'],
            (int) $data['passport_type_id'],
            $numberHash
        );

        return DB::transaction(function () use ($data, $files, $officer, $asDraft, $normalizedNumber, $numberHash, $numberMasked, $uniqueGuard) {
            // Check duplicate passport (issuing country + passport number + document type)
            $existing = Passport::query()
                ->where('issuing_country_id', $data['issuing_country_id'])
                ->where('passport_type_id', $data['passport_type_id'])
                ->where('passport_number_hash', $numberHash)
                ->first();

            $duplicateApproved = false;
            $duplicateOfId = null;

            if ($existing) {
                $wantsException = ! empty($data['duplicate_exception_approved']) && ! empty($data['duplicate_exception_reason']);
                if (! $wantsException || ! $officer->can('passports.approve_duplicate_exception')) {
                    throw new DomainException(
                        "Duplicate passport detected: a record with matching issuing country, document type, and passport number already exists ({$existing->tracking_number}). Authorised supervisor approval is required for replacement/duplicate exceptions."
                    );
                }
                $duplicateApproved = true;
                $duplicateOfId = $existing->id;
                $uniqueGuard = null; // Permitted exception bypasses unique guard while recording full linkage
            }

            $holder = PassportHolder::create([
                'surname' => strtoupper(trim($data['surname'])),
                'other_names' => trim($data['other_names']),
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'sex' => $data['sex'] ?? 'M',
                'nationality_country_id' => $data['nationality_country_id'],
                'place_of_birth' => $data['place_of_birth'] ?? null,
                'phone_encrypted' => $data['holder_phone'] ?? null,
                'email_encrypted' => $data['holder_email'] ?? null,
                'address_encrypted' => $data['holder_address'] ?? null,
                'created_by' => $officer->id,
            ]);

            $trackingNumber = $this->refGenerator->nextPassportTrackingNumber();
            $initialStatus = $asDraft ? PassportStatus::AWAITING_REGISTRATION : PassportStatus::REGISTERED;

            $passport = Passport::create([
                'tracking_number' => $trackingNumber,
                'qr_token' => Passport::generateOpaqueQrToken(),
                'passport_holder_id' => $holder->id,
                'passport_number_encrypted' => $normalizedNumber,
                'passport_number_hash' => $numberHash,
                'passport_number_masked' => $numberMasked,
                'unique_document_guard' => $uniqueGuard,
                'passport_type_id' => $data['passport_type_id'],
                'issuing_country_id' => $data['issuing_country_id'],
                'date_of_issue' => $data['date_of_issue'] ?? null,
                'expiry_date' => $data['expiry_date'] ?? null,
                'place_of_issue' => $data['place_of_issue'] ?? null,
                'issuing_authority' => $data['issuing_authority'] ?? null,
                'operational_status' => $initialStatus,
                'is_draft' => $asDraft,
                'current_custodian_id' => $officer->id,
                'date_received' => $data['date_received'] ?? now()->toDateString(),
                'receiving_officer_id' => $officer->id,
                'receiving_formation_id' => $data['receiving_formation_id'] ?? $officer->formation_id,
                'source_of_receipt' => $data['source_of_receipt'] ?? 'Foreign Diplomatic / Agency Transmission',
                'transmitting_formation_id' => $data['transmitting_formation_id'] ?? null,
                'handing_over_officer_name' => $data['handing_over_officer_name'] ?? null,
                'handing_over_officer_rank' => $data['handing_over_officer_rank'] ?? null,
                'handing_over_officer_service_no' => $data['handing_over_officer_service_no'] ?? null,
                'handover_reference' => $data['handover_reference'] ?? null,
                'passport_condition' => $data['passport_condition'] ?? 'Intact',
                'accompanying_documents_summary' => $data['accompanying_documents_summary'] ?? null,
                'duplicate_exception_approved' => $duplicateApproved,
                'duplicate_exception_reason' => $duplicateApproved ? $data['duplicate_exception_reason'] : null,
                'duplicate_exception_approved_by' => $duplicateApproved ? $officer->id : null,
                'duplicate_of_passport_id' => $duplicateOfId,
                'registered_by' => $officer->id,
                'registered_at' => $asDraft ? null : now(),
            ]);

            RecoveryRecord::create([
                'passport_id' => $passport->id,
                'recovery_category_id' => $data['recovery_category_id'],
                'recovery_country_id' => $data['recovery_country_id'],
                'state_province' => $data['state_province'] ?? null,
                'city' => $data['city'] ?? null,
                'specific_location' => $data['specific_location'] ?? null,
                'date_of_recovery' => $data['date_of_recovery'] ?? null,
                'circumstances' => $data['circumstances'] ?? null,
                'reason_for_seizure' => $data['reason_for_seizure'] ?? null,
                'recovering_authority' => $data['recovering_authority'] ?? null,
                'reporting_agency' => $data['reporting_agency'] ?? null,
                'case_reference' => $data['case_reference'] ?? null,
                'police_report_number' => $data['police_report_number'] ?? null,
                'foreign_immigration_reference' => $data['foreign_immigration_reference'] ?? null,
                'foreign_agency_id' => $data['foreign_agency_id'] ?? null,
                'diplomatic_mission_id' => $data['diplomatic_mission_id'] ?? null,
                'correspondence_reference' => $data['correspondence_reference'] ?? null,
                'correspondence_date' => $data['correspondence_date'] ?? null,
                'transmission_date' => $data['transmission_date'] ?? null,
                'transmission_method' => $data['transmission_method'] ?? null,
                'narrative' => $data['narrative'] ?? null,
                'recorded_by' => $officer->id,
            ]);

            // Create initial custody assignment to receiving/registering officer until shelved
            $passport->custodyAssignments()->create([
                'custodian_id' => $officer->id,
                'assignment_type' => 'storage_custodian',
                'assigned_by' => $officer->id,
                'assigned_at' => now(),
                'is_active' => true,
                'active_passport_id' => $passport->id,
                'notes' => 'Initial receipt custody upon registration.',
            ]);

            $this->processUploads($passport, $files, $officer);

            $this->audit->log(
                category: 'passport',
                action: $asDraft ? 'passport_draft_saved' : 'passport_registered',
                description: ($asDraft ? 'Saved draft registration' : 'Registered passport')." {$passport->tracking_number} ({$passport->passport_number_masked}) for {$holder->full_name}.",
                auditable: $passport,
                newValues: [
                    'tracking_number' => $passport->tracking_number,
                    'passport_number_masked' => $passport->passport_number_masked,
                    'operational_status' => $passport->operational_status->value,
                    'is_draft' => $asDraft,
                    'duplicate_exception_approved' => $duplicateApproved,
                ],
                actor: $officer
            );

            if (! $asDraft) {
                $this->notifications->notifyRoles(
                    roleNames: ['Custody Officer', 'Unit Commander'],
                    title: 'New Passport Registered - Storage Assignment Required',
                    message: "Passport {$passport->tracking_number} ({$passport->passport_number_masked}) registered by {$officer->display_identity} awaits physical storage assignment.",
                    category: 'passport',
                    severity: 'info',
                    actionUrl: route('passports.show', $passport),
                    metadata: ['passport_id' => $passport->id, 'tracking_number' => $passport->tracking_number],
                    excludeUserId: $officer->id
                );
            }

            Cache::forget('nis_dashboard_stats');

            return $passport->load(['holder.nationality', 'issuingCountry', 'passportType', 'recoveryRecord', 'documents']);
        });
    }

    /**
     * Finalise an existing draft passport registration.
     */
    public function finalizeDraft(Passport $passport, array $data, array $files, User $officer): Passport
    {
        if (! $passport->is_draft) {
            throw new DomainException('Only draft registrations can be finalised through this workflow.');
        }

        return DB::transaction(function () use ($passport, $data, $files, $officer) {
            /** @var Passport $locked */
            $locked = Passport::query()->whereKey($passport->id)->lockForUpdate()->firstOrFail();

            $locked->holder->update([
                'surname' => strtoupper(trim($data['surname'] ?? $locked->holder->surname)),
                'other_names' => trim($data['other_names'] ?? $locked->holder->other_names),
                'date_of_birth' => $data['date_of_birth'] ?? $locked->holder->date_of_birth,
                'sex' => $data['sex'] ?? $locked->holder->sex,
                'nationality_country_id' => $data['nationality_country_id'] ?? $locked->holder->nationality_country_id,
                'place_of_birth' => $data['place_of_birth'] ?? $locked->holder->place_of_birth,
            ]);

            $locked->update([
                'date_of_issue' => $data['date_of_issue'] ?? $locked->date_of_issue,
                'expiry_date' => $data['expiry_date'] ?? $locked->expiry_date,
                'place_of_issue' => $data['place_of_issue'] ?? $locked->place_of_issue,
                'issuing_authority' => $data['issuing_authority'] ?? $locked->issuing_authority,
                'passport_condition' => $data['passport_condition'] ?? $locked->passport_condition,
                'handover_reference' => $data['handover_reference'] ?? $locked->handover_reference,
                'accompanying_documents_summary' => $data['accompanying_documents_summary'] ?? $locked->accompanying_documents_summary,
                'is_draft' => false,
                'operational_status' => PassportStatus::REGISTERED,
                'registered_at' => now(),
            ]);

            if ($locked->recoveryRecord) {
                $locked->recoveryRecord->update([
                    'recovery_category_id' => $data['recovery_category_id'] ?? $locked->recoveryRecord->recovery_category_id,
                    'recovery_country_id' => $data['recovery_country_id'] ?? $locked->recoveryRecord->recovery_country_id,
                    'state_province' => $data['state_province'] ?? $locked->recoveryRecord->state_province,
                    'city' => $data['city'] ?? $locked->recoveryRecord->city,
                    'specific_location' => $data['specific_location'] ?? $locked->recoveryRecord->specific_location,
                    'date_of_recovery' => $data['date_of_recovery'] ?? $locked->recoveryRecord->date_of_recovery,
                    'circumstances' => $data['circumstances'] ?? $locked->recoveryRecord->circumstances,
                    'reason_for_seizure' => $data['reason_for_seizure'] ?? $locked->recoveryRecord->reason_for_seizure,
                    'recovering_authority' => $data['recovering_authority'] ?? $locked->recoveryRecord->recovering_authority,
                    'reporting_agency' => $data['reporting_agency'] ?? $locked->recoveryRecord->reporting_agency,
                    'case_reference' => $data['case_reference'] ?? $locked->recoveryRecord->case_reference,
                    'police_report_number' => $data['police_report_number'] ?? $locked->recoveryRecord->police_report_number,
                    'foreign_immigration_reference' => $data['foreign_immigration_reference'] ?? $locked->recoveryRecord->foreign_immigration_reference,
                    'foreign_agency_id' => $data['foreign_agency_id'] ?? $locked->recoveryRecord->foreign_agency_id,
                    'diplomatic_mission_id' => $data['diplomatic_mission_id'] ?? $locked->recoveryRecord->diplomatic_mission_id,
                    'correspondence_reference' => $data['correspondence_reference'] ?? $locked->recoveryRecord->correspondence_reference,
                    'narrative' => $data['narrative'] ?? $locked->recoveryRecord->narrative,
                ]);
            }

            $this->processUploads($locked, $files, $officer);

            $this->audit->log(
                category: 'passport',
                action: 'passport_draft_finalized',
                description: "Finalised draft passport registration {$locked->tracking_number}.",
                auditable: $locked,
                oldValues: ['is_draft' => true, 'operational_status' => PassportStatus::AWAITING_REGISTRATION->value],
                newValues: ['is_draft' => false, 'operational_status' => PassportStatus::REGISTERED->value],
                actor: $officer
            );

            Cache::forget('nis_dashboard_stats');

            return $locked->fresh(['holder.nationality', 'issuingCountry', 'passportType', 'recoveryRecord', 'documents']);
        });
    }

    /**
     * @param  array<string, UploadedFile|array<int, UploadedFile>>  $files
     */
    private function processUploads(Passport $passport, array $files, User $officer): void
    {
        $singleMap = [
            'passport_photo' => [DocumentType::PASSPORT_PHOTO, 'Passport Holder Photograph'],
            'biodata_scan' => [DocumentType::BIODATA_PAGE, 'Scanned Passport Biodata Page'],
            'cover_scan' => [DocumentType::PASSPORT_COVER, 'Passport Cover Image'],
        ];

        foreach ($singleMap as $inputName => [$docType, $title]) {
            if (! empty($files[$inputName]) && $files[$inputName] instanceof UploadedFile) {
                $this->documentService->storePassportDocument($passport, $files[$inputName], $docType, $title, $officer);
            }
        }

        if (! empty($files['supporting_documents']) && is_array($files['supporting_documents'])) {
            $types = $files['supporting_document_types'] ?? [];
            $titles = $files['supporting_document_titles'] ?? [];
            foreach ($files['supporting_documents'] as $idx => $uploadedFile) {
                if ($uploadedFile instanceof UploadedFile) {
                    $typeVal = $types[$idx] ?? DocumentType::OTHER->value;
                    $docType = DocumentType::tryFrom((string) $typeVal) ?? DocumentType::OTHER;
                    $title = ! empty($titles[$idx]) ? (string) $titles[$idx] : $docType->label();
                    $this->documentService->storePassportDocument($passport, $uploadedFile, $docType, $title, $officer);
                }
            }
        }
    }
}
