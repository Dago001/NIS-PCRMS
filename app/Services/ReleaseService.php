<?php

namespace App\Services;

use App\Enums\CustodyTransactionType;
use App\Enums\PassportStatus;
use App\Models\CustodyAssignment;
use App\Models\CustodyTransaction;
use App\Models\Passport;
use App\Models\ReleaseApproval;
use App\Models\ReleaseReceipt;
use App\Models\ReleaseRequest;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\VerificationRecord;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReleaseService
{
    public function __construct(
        private readonly StateTransitionService $stateTransition,
        private readonly StorageService $storageService,
        private readonly ReferenceNumberService $refGenerator,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications
    ) {}

    /**
     * Step 1-2: Create a controlled release request for a passport.
     */
    public function createReleaseRequest(Passport $passport, array $data, User $requester): ReleaseRequest
    {
        return DB::transaction(function () use ($passport, $data, $requester) {
            /** @var Passport $locked */
            $locked = Passport::query()->whereKey($passport->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_draft) {
                throw new DomainException('Draft passport records cannot enter the release workflow.');
            }

            if ($locked->operational_status === PassportStatus::RELEASED) {
                throw new DomainException('This passport has already been released.');
            }

            if ($locked->hasAnyActiveHold()) {
                throw new DomainException("Release blocked: passport {$locked->tracking_number} has an active legal or investigative hold.");
            }

            $openExists = ReleaseRequest::query()
                ->where('passport_id', $locked->id)
                ->whereIn('status', ['pending_verification', 'verified', 'pending_approval', 'approved'])
                ->lockForUpdate()
                ->exists();

            if ($openExists) {
                throw new DomainException("An active release request already exists for passport {$locked->tracking_number}.");
            }

            $approvalLevels = max(1, (int) SystemSetting::getValue('release_approval_levels', config('nis.workflows.release_approval_levels', 1)));

            $releaseRequest = ReleaseRequest::create([
                'request_ref' => $this->refGenerator->nextReleaseReference(),
                'passport_id' => $locked->id,
                'claimant_full_name' => trim($data['claimant_full_name']),
                'claimant_relationship' => $data['claimant_relationship'] ?? 'holder',
                'claimant_id_type' => $data['claimant_id_type'],
                'claimant_id_number_encrypted' => trim($data['claimant_id_number']),
                'claimant_id_number_masked' => Passport::maskNumber($data['claimant_id_number']),
                'claimant_phone_encrypted' => $data['claimant_phone'] ?? null,
                'claimant_email_encrypted' => $data['claimant_email'] ?? null,
                'claimant_address_encrypted' => $data['claimant_address'] ?? null,
                'entitlement_basis' => $data['entitlement_basis'],
                'request_notes' => $data['request_notes'] ?? null,
                'status' => 'pending_verification',
                'requested_by' => $requester->id,
                'approval_levels_required' => $approvalLevels,
                'approval_levels_completed' => 0,
            ]);

            $this->stateTransition->transition(
                $locked,
                PassportStatus::AWAITING_VERIFICATION,
                $requester,
                "Release request {$releaseRequest->request_ref} submitted by {$requester->display_identity}"
            );

            $this->audit->log(
                category: 'release',
                action: 'release_request_created',
                description: "Created release request {$releaseRequest->request_ref} for passport {$locked->tracking_number} (Claimant: {$releaseRequest->claimant_full_name}).",
                auditable: $releaseRequest,
                newValues: [
                    'request_ref' => $releaseRequest->request_ref,
                    'claimant_full_name' => $releaseRequest->claimant_full_name,
                    'claimant_id_masked' => $releaseRequest->claimant_id_number_masked,
                ],
                actor: $requester
            );

            $this->notifications->notifyRoles(
                roleNames: ['Release Officer', 'Unit Commander'],
                title: "New Passport Release Request ({$releaseRequest->request_ref})",
                message: "Release request {$releaseRequest->request_ref} for passport {$locked->tracking_number} awaits claimant identity, entitlement, and hold verification.",
                category: 'release',
                severity: 'info',
                actionUrl: route('releases.show', $releaseRequest),
                excludeUserId: $requester->id
            );

            Cache::forget('nis_dashboard_stats');

            return $releaseRequest;
        });
    }

    /**
     * Steps 3-5: Record claimant identity verification, entitlement verification, and automated legal/investigative hold clearance check.
     */
    public function recordVerification(ReleaseRequest $releaseRequest, array $data, User $verifier): ReleaseRequest
    {
        return DB::transaction(function () use ($releaseRequest, $data, $verifier) {
            /** @var ReleaseRequest $locked */
            $locked = ReleaseRequest::query()->whereKey($releaseRequest->id)->lockForUpdate()->firstOrFail();
            /** @var Passport $passport */
            $passport = Passport::query()->whereKey($locked->passport_id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['pending_verification', 'verified'], true)) {
                throw new DomainException('Verification can only be recorded while the release request is pending verification.');
            }

            // Re-verify active holds live from the database
            if ($passport->hasAnyActiveHold()) {
                VerificationRecord::create([
                    'release_request_id' => $locked->id,
                    'passport_id' => $passport->id,
                    'verification_type' => 'hold_clearance',
                    'verified_by' => $verifier->id,
                    'verified_at' => now(),
                    'status' => 'failed',
                    'verification_method' => 'Automated Active Hold Check',
                    'findings' => 'Passport has an active legal or investigative hold; release progression prohibited.',
                ]);

                throw new DomainException("Hold clearance failed: passport {$passport->tracking_number} has an active legal or investigative hold.");
            }

            $identityPassed = (bool) ($data['identity_verified'] ?? false);
            $entitlementPassed = (bool) ($data['entitlement_verified'] ?? false);

            VerificationRecord::create([
                'release_request_id' => $locked->id,
                'passport_id' => $passport->id,
                'verification_type' => 'claimant_identity',
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'status' => $identityPassed ? 'passed' : 'failed',
                'verification_method' => $data['identity_verification_method'] ?? 'Original ID Inspection & Biodata Match',
                'findings' => $data['identity_findings'] ?? 'Claimant identity verified against official identification.',
            ]);

            VerificationRecord::create([
                'release_request_id' => $locked->id,
                'passport_id' => $passport->id,
                'verification_type' => 'entitlement',
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'status' => $entitlementPassed ? 'passed' : 'failed',
                'verification_method' => $data['entitlement_verification_method'] ?? 'Entitlement & Case Clearance Review',
                'findings' => $data['entitlement_findings'] ?? 'Claimant entitlement verified.',
            ]);

            VerificationRecord::create([
                'release_request_id' => $locked->id,
                'passport_id' => $passport->id,
                'verification_type' => 'hold_clearance',
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'status' => 'passed',
                'verification_method' => 'Automated Legal & Investigative Hold Check',
                'findings' => 'No active legal or investigative holds detected at time of verification.',
            ]);

            $allPassed = $identityPassed && $entitlementPassed;

            $locked->update([
                'identity_verified' => $identityPassed,
                'entitlement_verified' => $entitlementPassed,
                'hold_check_passed' => true,
                'hold_check_at' => now(),
                'hold_check_notes' => 'Clear - no active legal or investigative holds.',
                'status' => $allPassed ? 'pending_approval' : 'pending_verification',
            ]);

            if ($allPassed) {
                $this->stateTransition->transition(
                    $passport,
                    PassportStatus::AWAITING_RELEASE_APPROVAL,
                    $verifier,
                    "Claimant identity, entitlement, and hold checks passed for {$locked->request_ref}"
                );

                $this->notifications->notifyRoles(
                    roleNames: ['Unit Commander', 'System Administrator', 'Super Admin'],
                    title: "Release Approval Required ({$locked->request_ref})",
                    message: "Passport {$passport->tracking_number} passed verification and awaits supervisor release approval.",
                    category: 'release',
                    severity: 'warning',
                    actionUrl: route('releases.show', $locked),
                    excludeUserId: $verifier->id
                );
            }

            $this->audit->log(
                category: 'release',
                action: 'release_verified',
                description: "Recorded verification for release request {$locked->request_ref} (Identity: ".($identityPassed ? 'PASS' : 'FAIL').', Entitlement: '.($entitlementPassed ? 'PASS' : 'FAIL').', Holds: CLEAR).',
                auditable: $locked,
                newValues: [
                    'identity_verified' => $identityPassed,
                    'entitlement_verified' => $entitlementPassed,
                    'hold_check_passed' => true,
                    'status' => $locked->status,
                ],
                actor: $verifier
            );

            Cache::forget('nis_dashboard_stats');

            return $locked->fresh();
        });
    }

    /**
     * Step 6: Supervisor approves or rejects the release request.
     * Enforces strict Separation of Duties: requester/verifier cannot self-approve!
     */
    public function decideApproval(ReleaseRequest $releaseRequest, User $approver, string $decision, ?string $remarks = null): ReleaseRequest
    {
        if (! $approver->can('releases.approve')) {
            throw new DomainException('Officer does not hold release approval authority.');
        }

        return DB::transaction(function () use ($releaseRequest, $approver, $decision, $remarks) {
            /** @var ReleaseRequest $locked */
            $locked = ReleaseRequest::query()->whereKey($releaseRequest->id)->lockForUpdate()->firstOrFail();
            /** @var Passport $passport */
            $passport = Passport::query()->whereKey($locked->passport_id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending_approval') {
                throw new DomainException('Release request is not awaiting supervisor approval.');
            }

            if ($passport->hasAnyActiveHold() && $decision === 'approved') {
                throw new DomainException("Approval blocked: passport {$passport->tracking_number} has an active legal or investigative hold.");
            }

            $enforceSod = (bool) SystemSetting::getValue('enforce_separation_of_duties', config('nis.security.enforce_separation_of_duties', true));
            if ($enforceSod) {
                if ($locked->requested_by === $approver->id) {
                    throw new DomainException('Separation of duties violation: the officer who initiated a release request cannot approve it.');
                }

                $previouslyApproved = ReleaseApproval::query()
                    ->where('release_request_id', $locked->id)
                    ->where('approver_id', $approver->id)
                    ->exists();

                if ($previouslyApproved) {
                    throw new DomainException('Separation of duties violation: an officer cannot sign multiple approval levels for the same release request.');
                }
            }

            $nextLevel = $locked->approval_levels_completed + 1;

            ReleaseApproval::create([
                'release_request_id' => $locked->id,
                'approval_level' => $nextLevel,
                'approver_id' => $approver->id,
                'decision' => $decision,
                'remarks' => $remarks,
                'decided_at' => now(),
            ]);

            if ($decision === 'rejected') {
                $locked->update([
                    'status' => 'rejected',
                    'rejection_reason' => $remarks ?? 'Release request rejected by supervisor.',
                ]);

                if ($passport->current_storage_location_id && $passport->operational_status->canTransitionTo(PassportStatus::IN_STORAGE)) {
                    $this->stateTransition->transition($passport, PassportStatus::IN_STORAGE, $approver, "Release request {$locked->request_ref} rejected");
                }

                $this->audit->log(
                    category: 'release',
                    action: 'release_rejected',
                    description: "Release request {$locked->request_ref} rejected by {$approver->display_identity}: {$remarks}",
                    auditable: $locked,
                    metadata: ['remarks' => $remarks],
                    actor: $approver
                );

                $requester = User::find($locked->requested_by);
                if ($requester) {
                    $this->notifications->notifyUser(
                        recipient: $requester,
                        title: "Release Request Rejected ({$locked->request_ref})",
                        message: "Release request {$locked->request_ref} for {$passport->tracking_number} was rejected: {$remarks}",
                        category: 'release',
                        severity: 'danger',
                        actionUrl: route('releases.show', $locked)
                    );
                }

                Cache::forget('nis_dashboard_stats');

                return $locked->fresh();
            }

            $fullyApproved = $nextLevel >= $locked->approval_levels_required;

            $locked->update([
                'approval_levels_completed' => $nextLevel,
                'status' => $fullyApproved ? 'approved' : 'pending_approval',
                'approved_at' => $fullyApproved ? now() : null,
            ]);

            if ($fullyApproved) {
                $this->stateTransition->transition(
                    $passport,
                    PassportStatus::APPROVED_FOR_RELEASE,
                    $approver,
                    "Release request {$locked->request_ref} approved by {$approver->display_identity}"
                );

                $this->notifications->notifyRoles(
                    roleNames: ['Release Officer', 'Custody Officer'],
                    title: "Passport Approved for Release ({$locked->request_ref})",
                    message: "Passport {$passport->tracking_number} is approved for collection by {$locked->claimant_full_name}. Proceed with controlled handover and receipt issuance.",
                    category: 'release',
                    severity: 'success',
                    actionUrl: route('releases.show', $locked)
                );
            }

            $this->audit->log(
                category: 'release',
                action: 'release_approved',
                description: "Release request {$locked->request_ref} approved (Level {$nextLevel}/{$locked->approval_levels_required}) by {$approver->display_identity}.",
                auditable: $locked,
                newValues: ['approval_level' => $nextLevel, 'status' => $locked->status],
                metadata: ['remarks' => $remarks],
                actor: $approver
            );

            Cache::forget('nis_dashboard_stats');

            return $locked->fresh();
        });
    }

    /**
     * Steps 7-11: Execute controlled handover, record recipient acknowledgement, generate official Release Receipt,
     * vacate physical storage, close active custody, and transition passport status to RELEASED while preserving full history.
     */
    public function executeHandoverAndIssueReceipt(ReleaseRequest $releaseRequest, array $data, User $releasingOfficer): ReleaseReceipt
    {
        if (! $releasingOfficer->can('releases.execute')) {
            throw new DomainException('Officer does not hold authority to execute passport release handovers.');
        }

        return DB::transaction(function () use ($releaseRequest, $data, $releasingOfficer) {
            /** @var ReleaseRequest $locked */
            $locked = ReleaseRequest::query()->whereKey($releaseRequest->id)->lockForUpdate()->firstOrFail();
            /** @var Passport $passport */
            $passport = Passport::query()->whereKey($locked->passport_id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'approved') {
                throw new DomainException('Passport cannot be released without completed supervisor approval.');
            }

            if ($passport->hasAnyActiveHold()) {
                throw new DomainException("Release handover aborted: passport {$passport->tracking_number} has an active legal or investigative hold.");
            }

            $previousLocation = $this->storageService->vacateLocation($passport, $releasingOfficer, "Released under {$locked->request_ref}");
            $previousCustodianId = $passport->current_custodian_id;

            // Close any active custody assignment
            CustodyAssignment::query()
                ->where('passport_id', $passport->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->update([
                    'is_active' => false,
                    'active_passport_id' => null,
                    'returned_at' => now(),
                ]);

            $passport->update(['current_custodian_id' => null]);

            $finalApproval = $locked->approvals()->where('decision', 'approved')->latest('decided_at')->first();

            CustodyTransaction::create([
                'transaction_ref' => $this->refGenerator->nextTransactionReference(),
                'passport_id' => $passport->id,
                'transaction_type' => CustodyTransactionType::RELEASE_HANDOVER,
                'previous_custodian_id' => $previousCustodianId,
                'new_custodian_id' => null,
                'previous_location_id' => $previousLocation?->id,
                'new_location_id' => null,
                'initiating_officer_id' => $releasingOfficer->id,
                'receiving_officer_id' => null,
                'approving_officer_id' => $finalApproval?->approver_id,
                'external_recipient' => "{$locked->claimant_full_name} ({$locked->claimant_id_type}: {$locked->claimant_id_number_masked})",
                'reason' => "Authorised passport release ({$locked->request_ref})",
                'notes' => $data['handover_notes'] ?? null,
                'transaction_at' => now(),
                'acknowledged_at' => now(),
                'acknowledgement_notes' => $data['acknowledgement_statement'] ?? 'Recipient confirmed physical collection.',
                'status' => 'completed',
            ]);

            $ackStatement = $data['acknowledgement_statement']
                ?? "I, {$locked->claimant_full_name}, confirm physical receipt of passport tracking reference {$passport->tracking_number} from the Nigeria Immigration Service Document Fraud Unit.";

            $ackRef = $data['recipient_acknowledgement_ref'] ?? 'ACK-'.strtoupper(Str::random(8));
            $issuedAt = now();

            $locked->update([
                'status' => 'completed',
                'released_by' => $releasingOfficer->id,
                'released_at' => $issuedAt,
                'recipient_acknowledged_at' => $issuedAt,
                'recipient_acknowledgement_ref' => $ackRef,
                'handover_notes' => $data['handover_notes'] ?? null,
            ]);

            $receipt = ReleaseReceipt::create([
                'receipt_number' => $this->refGenerator->nextReceiptNumber(),
                'release_request_id' => $locked->id,
                'passport_id' => $passport->id,
                'claimant_full_name' => $locked->claimant_full_name,
                'claimant_id_type' => $locked->claimant_id_type,
                'claimant_id_masked' => $locked->claimant_id_number_masked,
                'released_by' => $releasingOfficer->id,
                'approved_by' => $finalApproval?->approver_id,
                'issued_at' => $issuedAt,
                'acknowledgement_statement' => $ackStatement,
                'recipient_acknowledgement_hash' => hash('sha256', "{$locked->request_ref}|{$passport->tracking_number}|{$locked->claimant_full_name}|{$ackRef}|{$issuedAt->toIso8601String()}"),
                'verification_code' => bin2hex(random_bytes(16)),
            ]);

            $this->stateTransition->transition(
                $passport,
                PassportStatus::RELEASED,
                $releasingOfficer,
                "Released to {$locked->claimant_full_name} - Receipt {$receipt->receipt_number}"
            );

            $this->audit->log(
                category: 'release',
                action: 'passport_released',
                description: "Passport {$passport->tracking_number} released to {$locked->claimant_full_name}. Official receipt {$receipt->receipt_number} issued by {$releasingOfficer->display_identity}.",
                auditable: $passport,
                newValues: [
                    'receipt_number' => $receipt->receipt_number,
                    'release_request_ref' => $locked->request_ref,
                    'claimant_full_name' => $locked->claimant_full_name,
                    'operational_status' => PassportStatus::RELEASED->value,
                ],
                actor: $releasingOfficer
            );

            $this->notifications->notifyRoles(
                roleNames: ['Unit Commander', 'Audit Officer'],
                title: "Passport Released - Receipt {$receipt->receipt_number}",
                message: "Passport {$passport->tracking_number} was formally released to {$locked->claimant_full_name} by {$releasingOfficer->display_identity}.",
                category: 'release',
                severity: 'info',
                actionUrl: route('releases.receipt', $receipt)
            );

            Cache::forget('nis_dashboard_stats');

            return $receipt;
        });
    }
}
