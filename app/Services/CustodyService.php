<?php

namespace App\Services;

use App\Enums\CustodyTransactionType;
use App\Enums\PassportStatus;
use App\Models\CustodyAssignment;
use App\Models\CustodyTransaction;
use App\Models\Passport;
use App\Models\StorageEnvelope;
use App\Models\TransferApproval;
use App\Models\TransferRequest;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CustodyService
{
    public function __construct(
        private readonly StateTransitionService $stateTransition,
        private readonly StorageService $storageService,
        private readonly ReferenceNumberService $refGenerator,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications
    ) {}

    /**
     * Initiate a custody retrieval, temporary issuance, or transfer.
     * For internal officer-to-officer handovers, transfer stays PENDING ACKNOWLEDGEMENT
     * until the receiving officer explicitly acknowledges custody!
     */
    public function initiateTransferOrRetrieval(Passport $passport, array $data, User $initiator): TransferRequest
    {
        return DB::transaction(function () use ($passport, $data, $initiator) {
            /** @var Passport $locked */
            $locked = Passport::query()->whereKey($passport->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_draft) {
                throw new DomainException('Cannot initiate custody movement for an incomplete draft passport.');
            }

            if ($locked->operational_status === PassportStatus::RELEASED) {
                throw new DomainException('Cannot initiate custody transfer for a passport that has already been released.');
            }

            // Prevent concurrent pending transfer requests for the same passport
            $pendingExists = TransferRequest::query()
                ->where('passport_id', $locked->id)
                ->whereIn('status', ['pending_approval', 'pending_acknowledgement'])
                ->lockForUpdate()
                ->exists();

            if ($pendingExists) {
                throw new DomainException("Passport {$locked->tracking_number} already has an open custody transfer request awaiting approval or acknowledgement.");
            }

            $transferType = (string) $data['transfer_type'];
            $isExternal = in_array($transferType, ['formation_transfer', 'foreign_authority_transfer', 'diplomatic_mission_transfer'], true);

            if ($isExternal && $locked->hasAnyActiveHold()) {
                throw new DomainException("External transfer blocked: passport {$locked->tracking_number} is under an active legal or investigative hold.");
            }

            if (! $isExternal && empty($data['to_officer_id'])) {
                throw new DomainException('An identifiable receiving officer is required for internal custody transfers and retrievals.');
            }

            $requiresApproval = $isExternal;
            $initialRequestStatus = $requiresApproval ? 'pending_approval' : 'pending_acknowledgement';

            $previousLocationId = $locked->current_storage_location_id;
            $fromOfficerId = $locked->current_custodian_id ?? $initiator->id;

            $txnType = CustodyTransactionType::tryFrom($transferType) ?? CustodyTransactionType::OFFICER_TRANSFER;

            $txn = CustodyTransaction::create([
                'transaction_ref' => $this->refGenerator->nextTransactionReference(),
                'passport_id' => $locked->id,
                'transaction_type' => $txnType,
                'previous_custodian_id' => $fromOfficerId,
                'new_custodian_id' => $data['to_officer_id'] ?? null,
                'previous_location_id' => $previousLocationId,
                'new_location_id' => null,
                'initiating_officer_id' => $initiator->id,
                'receiving_officer_id' => $data['to_officer_id'] ?? null,
                'external_recipient' => $data['external_recipient_name'] ?? null,
                'reason' => $data['reason'],
                'notes' => $data['notes'] ?? null,
                'transaction_at' => now(),
                'expected_return_at' => $data['expected_return_at'] ?? null,
                'status' => 'pending_acknowledgement',
            ]);

            $transferRequest = TransferRequest::create([
                'request_ref' => $this->refGenerator->nextTransferReference(),
                'passport_id' => $locked->id,
                'transfer_type' => $transferType,
                'from_officer_id' => $fromOfficerId,
                'to_officer_id' => $data['to_officer_id'] ?? null,
                'to_formation_id' => $data['to_formation_id'] ?? null,
                'to_foreign_agency_id' => $data['to_foreign_agency_id'] ?? null,
                'to_diplomatic_mission_id' => $data['to_diplomatic_mission_id'] ?? null,
                'to_unit_name' => $data['to_unit_name'] ?? null,
                'external_recipient_name' => $data['external_recipient_name'] ?? null,
                'external_recipient_reference' => $data['external_recipient_reference'] ?? null,
                'reason' => $data['reason'],
                'expected_return_at' => $data['expected_return_at'] ?? null,
                'status' => $initialRequestStatus,
                'requested_by' => $initiator->id,
                'custody_transaction_id' => $txn->id,
            ]);

            $this->audit->log(
                category: 'custody',
                action: 'transfer_initiated',
                description: "Initiated {$txnType->label()} ({$transferRequest->request_ref}) for passport {$locked->tracking_number}: {$data['reason']}",
                auditable: $transferRequest,
                newValues: [
                    'request_ref' => $transferRequest->request_ref,
                    'transfer_type' => $transferType,
                    'from_officer_id' => $fromOfficerId,
                    'to_officer_id' => $data['to_officer_id'] ?? null,
                    'status' => $initialRequestStatus,
                ],
                actor: $initiator
            );

            if ($requiresApproval) {
                $this->notifications->notifyRoles(
                    roleNames: ['Unit Commander', 'System Administrator', 'Super Admin'],
                    title: "External Transfer Approval Required ({$transferRequest->request_ref})",
                    message: "Passport {$locked->tracking_number} transfer ({$txnType->label()}) requested by {$initiator->display_identity} requires command approval.",
                    category: 'custody',
                    severity: 'warning',
                    actionUrl: route('custody.index'),
                    excludeUserId: $initiator->id
                );
            } elseif (! empty($data['to_officer_id'])) {
                $recipient = User::find($data['to_officer_id']);
                if ($recipient) {
                    $this->notifications->notifyUser(
                        recipient: $recipient,
                        title: "Pending Custody Acknowledgement ({$transferRequest->request_ref})",
                        message: "{$initiator->display_identity} has initiated a handover of passport {$locked->tracking_number} to you. Confirm physical receipt to complete custody transfer.",
                        category: 'custody',
                        severity: 'warning',
                        actionUrl: route('custody.index')
                    );
                }
            }

            Cache::forget('nis_dashboard_stats');

            return $transferRequest;
        });
    }

    /**
     * Supervisor approves or rejects an external transfer request (enforcing Separation of Duties).
     */
    public function decideTransferApproval(TransferRequest $transferRequest, User $approver, string $decision, ?string $remarks = null): TransferRequest
    {
        return DB::transaction(function () use ($transferRequest, $approver, $decision, $remarks) {
            /** @var TransferRequest $locked */
            $locked = TransferRequest::query()->whereKey($transferRequest->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending_approval') {
                throw new DomainException('This transfer request is not awaiting supervisor approval.');
            }

            if (config('nis.security.enforce_separation_of_duties', true) && $locked->requested_by === $approver->id) {
                throw new DomainException('Separation of duties violation: an officer cannot approve their own transfer request.');
            }

            TransferApproval::create([
                'transfer_request_id' => $locked->id,
                'approver_id' => $approver->id,
                'decision' => $decision,
                'remarks' => $remarks,
                'decided_at' => now(),
            ]);

            if ($decision === 'rejected') {
                $locked->update([
                    'status' => 'rejected',
                    'approved_by' => $approver->id,
                    'approved_at' => now(),
                    'rejection_reason' => $remarks ?? 'Rejected by approving authority.',
                ]);

                if ($locked->custodyTransaction) {
                    $locked->custodyTransaction->update([
                        'status' => 'rejected',
                        'approving_officer_id' => $approver->id,
                    ]);
                }

                $this->audit->log(
                    category: 'custody',
                    action: 'transfer_rejected',
                    description: "Transfer request {$locked->request_ref} rejected by {$approver->display_identity}.",
                    auditable: $locked,
                    metadata: ['remarks' => $remarks],
                    actor: $approver
                );

                return $locked;
            }

            // Approved external transfer -> complete handover & mark passport TRANSFERRED
            $passport = Passport::query()->whereKey($locked->passport_id)->lockForUpdate()->firstOrFail();
            $this->storageService->vacateLocation($passport, $approver, "External transfer {$locked->request_ref}");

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

            $this->stateTransition->transition(
                $passport,
                PassportStatus::TRANSFERRED,
                $approver,
                "External transfer {$locked->request_ref} approved and dispatched."
            );

            $locked->update([
                'status' => 'completed',
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'acknowledged_by' => $approver->id,
                'acknowledged_at' => now(),
                'acknowledgement_notes' => $remarks,
            ]);

            if ($locked->custodyTransaction) {
                $locked->custodyTransaction->update([
                    'status' => 'completed',
                    'approving_officer_id' => $approver->id,
                    'acknowledged_at' => now(),
                    'acknowledgement_notes' => $remarks,
                ]);
            }

            $this->audit->log(
                category: 'custody',
                action: 'transfer_approved_and_completed',
                description: "External transfer {$locked->request_ref} approved and completed by {$approver->display_identity}.",
                auditable: $locked,
                metadata: ['remarks' => $remarks],
                actor: $approver
            );

            Cache::forget('nis_dashboard_stats');

            return $locked;
        });
    }

    /**
     * Receiving officer explicitly acknowledges physical receipt of passport to complete transfer.
     */
    public function acknowledgeTransfer(TransferRequest $transferRequest, User $recipient, ?string $notes = null): TransferRequest
    {
        return DB::transaction(function () use ($transferRequest, $recipient, $notes) {
            /** @var TransferRequest $locked */
            $locked = TransferRequest::query()->whereKey($transferRequest->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending_acknowledgement') {
                throw new DomainException('This transfer request is not awaiting custody acknowledgement.');
            }

            if ($locked->to_officer_id !== $recipient->id && ! $recipient->hasAnyRole(['System Administrator', 'Super Admin'])) {
                throw new DomainException('Only the designated receiving officer may acknowledge receipt of this passport.');
            }

            /** @var Passport $passport */
            $passport = Passport::query()->whereKey($locked->passport_id)->lockForUpdate()->firstOrFail();

            // Vacate physical storage location since passport is now in officer custody
            $this->storageService->vacateLocation($passport, $recipient, "Retrieved/transferred via {$locked->request_ref}");

            // Close prior active custody assignment atomically (prevents multiple active custodians)
            CustodyAssignment::query()
                ->where('passport_id', $passport->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->update([
                    'is_active' => false,
                    'active_passport_id' => null,
                    'returned_at' => now(),
                ]);

            $assignmentType = match ($locked->transfer_type) {
                'temporary_issuance' => 'temporary_issue',
                'retrieval' => 'investigation_custody',
                default => 'investigation_custody',
            };

            CustodyAssignment::create([
                'passport_id' => $passport->id,
                'custodian_id' => $locked->to_officer_id,
                'assignment_type' => $assignmentType,
                'assigned_by' => $locked->requested_by,
                'assigned_at' => now(),
                'expected_return_at' => $locked->expected_return_at,
                'is_active' => true,
                'active_passport_id' => $passport->id,
                'notes' => $notes ?? $locked->reason,
            ]);

            $passport->update(['current_custodian_id' => $locked->to_officer_id]);

            // Update operational status when not under hold
            if (! $passport->hasAnyActiveHold()) {
                $targetStatus = match ($locked->transfer_type) {
                    'temporary_issuance', 'retrieval' => PassportStatus::TEMPORARILY_ISSUED,
                    default => $recipient->hasRole('Investigating Officer')
                        ? PassportStatus::UNDER_INVESTIGATION
                        : PassportStatus::TEMPORARILY_ISSUED,
                };

                if ($passport->operational_status->canTransitionTo($targetStatus)) {
                    $this->stateTransition->transition(
                        $passport,
                        $targetStatus,
                        $recipient,
                        "Custody acknowledged under {$locked->request_ref}"
                    );
                }
            }

            $locked->update([
                'status' => 'completed',
                'acknowledged_by' => $recipient->id,
                'acknowledged_at' => now(),
                'acknowledgement_notes' => $notes,
            ]);

            if ($locked->custodyTransaction) {
                $locked->custodyTransaction->update([
                    'status' => 'completed',
                    'acknowledged_at' => now(),
                    'acknowledgement_notes' => $notes,
                ]);
            }

            $this->audit->log(
                category: 'custody',
                action: 'custody_acknowledged',
                description: "Officer {$recipient->display_identity} acknowledged physical custody of passport {$passport->tracking_number} ({$locked->request_ref}).",
                auditable: $locked,
                newValues: [
                    'new_custodian_id' => $locked->to_officer_id,
                    'acknowledged_at' => now()->toIso8601String(),
                ],
                metadata: ['notes' => $notes],
                actor: $recipient
            );

            $requester = User::find($locked->requested_by);
            if ($requester && $requester->id !== $recipient->id) {
                $this->notifications->notifyUser(
                    recipient: $requester,
                    title: "Custody Handover Acknowledged ({$locked->request_ref})",
                    message: "{$recipient->display_identity} has confirmed receipt of passport {$passport->tracking_number}.",
                    category: 'custody',
                    severity: 'success',
                    actionUrl: route('passports.show', $passport)
                );
            }

            Cache::forget('nis_dashboard_stats');

            return $locked;
        });
    }

    /**
     * Return a temporarily issued or investigated passport back into a specific physical storage location.
     */
    public function returnToStorage(Passport $passport, StorageEnvelope $envelope, User $officer, string $reason, ?string $notes = null): void
    {
        $this->storageService->assignToEnvelope($passport, $envelope, $officer, "Return to storage: {$reason}", $notes);
    }
}
