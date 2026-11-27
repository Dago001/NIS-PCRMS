<?php

namespace App\Services;

use App\Enums\CustodyTransactionType;
use App\Enums\PassportStatus;
use App\Models\CustodyAssignment;
use App\Models\CustodyTransaction;
use App\Models\Passport;
use App\Models\StorageEnvelope;
use App\Models\StorageLocation;
use App\Models\StorageReconciliation;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StorageService
{
    public function __construct(
        private readonly StateTransitionService $stateTransition,
        private readonly ReferenceNumberService $refGenerator,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications
    ) {}

    /**
     * Assign or relocate a passport into an exact hierarchical physical storage envelope.
     * Prevents dual active storage assignments and envelope double-booking via row locks + unique guards.
     */
    public function assignToEnvelope(
        Passport $passport,
        StorageEnvelope $envelope,
        User $officer,
        string $reason,
        ?string $notes = null
    ): StorageLocation {
        return DB::transaction(function () use ($passport, $envelope, $officer, $reason, $notes) {
            /** @var Passport $lockedPassport */
            $lockedPassport = Passport::query()->whereKey($passport->id)->lockForUpdate()->firstOrFail();

            if ($lockedPassport->is_draft) {
                throw new DomainException('Draft passport registrations cannot be assigned to physical storage until finalised.');
            }

            if ($lockedPassport->operational_status === PassportStatus::RELEASED) {
                throw new DomainException('A released passport cannot be assigned to physical storage.');
            }

            /** @var StorageEnvelope $lockedEnvelope */
            $lockedEnvelope = StorageEnvelope::query()
                ->with(['box.shelf.cabinet.room'])
                ->whereKey($envelope->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedEnvelope->is_active || ! $lockedEnvelope->box->is_active || ! $lockedEnvelope->box->shelf->is_active || ! $lockedEnvelope->box->shelf->cabinet->is_active || ! $lockedEnvelope->box->shelf->cabinet->room->is_active) {
                throw new DomainException('Selected physical storage location or one of its parent units is inactive.');
            }

            $existingOccupant = StorageLocation::query()
                ->where('storage_envelope_id', $lockedEnvelope->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if ($existingOccupant && $existingOccupant->passport_id !== $lockedPassport->id) {
                throw new DomainException("Envelope {$lockedEnvelope->code} is already occupied by another passport.");
            }

            // Deactivate any previous active storage location for this passport (preserving full history)
            $previousLocation = StorageLocation::query()
                ->where('passport_id', $lockedPassport->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            $isRelocation = $previousLocation !== null;

            if ($previousLocation) {
                $previousLocation->update([
                    'is_active' => false,
                    'active_passport_id' => null,
                    'active_envelope_id' => null,
                    'vacated_by' => $officer->id,
                    'vacated_at' => now(),
                    'vacated_reason' => "Relocated: {$reason}",
                ]);
            }

            $box = $lockedEnvelope->box;
            $shelf = $box->shelf;
            $cabinet = $shelf->cabinet;
            $room = $cabinet->room;
            $locationCode = $lockedEnvelope->fullLocationCode();

            $newLocation = StorageLocation::create([
                'passport_id' => $lockedPassport->id,
                'storage_room_id' => $room->id,
                'storage_cabinet_id' => $cabinet->id,
                'storage_shelf_id' => $shelf->id,
                'storage_box_id' => $box->id,
                'storage_envelope_id' => $lockedEnvelope->id,
                'location_code' => $locationCode,
                'is_active' => true,
                'active_passport_id' => $lockedPassport->id,
                'active_envelope_id' => $lockedEnvelope->capacity <= 1 ? $lockedEnvelope->id : null,
                'assignment_notes' => $notes,
                'assigned_by' => $officer->id,
                'assigned_at' => now(),
            ]);

            // Determine responsible storage custodian (cabinet custodian -> room custodian -> acting officer)
            $custodianId = $cabinet->custodian_id ?? $room->custodian_id ?? $officer->id;
            $previousCustodianId = $lockedPassport->current_custodian_id;

            // Update active custody assignment atomically
            CustodyAssignment::query()
                ->where('passport_id', $lockedPassport->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->update([
                    'is_active' => false,
                    'active_passport_id' => null,
                    'returned_at' => now(),
                ]);

            CustodyAssignment::create([
                'passport_id' => $lockedPassport->id,
                'custodian_id' => $custodianId,
                'assignment_type' => 'storage_custodian',
                'assigned_by' => $officer->id,
                'assigned_at' => now(),
                'is_active' => true,
                'active_passport_id' => $lockedPassport->id,
                'notes' => "Assigned to physical location {$locationCode}",
            ]);

            $lockedPassport->update([
                'current_storage_location_id' => $newLocation->id,
                'current_envelope_id' => $lockedEnvelope->id,
                'current_custodian_id' => $custodianId,
            ]);

            $txnType = match (true) {
                $isRelocation => CustodyTransactionType::STORAGE_RELOCATION,
                $lockedPassport->operational_status === PassportStatus::TEMPORARILY_ISSUED || $lockedPassport->operational_status === PassportStatus::UNDER_INVESTIGATION => CustodyTransactionType::RETURN_TO_STORAGE,
                default => CustodyTransactionType::INITIAL_STORAGE,
            };

            CustodyTransaction::create([
                'transaction_ref' => $this->refGenerator->nextTransactionReference(),
                'passport_id' => $lockedPassport->id,
                'transaction_type' => $txnType,
                'previous_custodian_id' => $previousCustodianId,
                'new_custodian_id' => $custodianId,
                'previous_location_id' => $previousLocation?->id,
                'new_location_id' => $newLocation->id,
                'initiating_officer_id' => $officer->id,
                'receiving_officer_id' => $custodianId,
                'reason' => $reason,
                'notes' => $notes,
                'transaction_at' => now(),
                'acknowledged_at' => now(),
                'status' => 'completed',
            ]);

            // Transition status to IN_STORAGE if not under active hold (passports under hold remain under hold status while stored)
            if (! $lockedPassport->hasAnyActiveHold() && $lockedPassport->operational_status !== PassportStatus::IN_STORAGE) {
                $this->stateTransition->transition(
                    $lockedPassport,
                    PassportStatus::IN_STORAGE,
                    $officer,
                    "Stored at {$locationCode}: {$reason}"
                );
            }

            $this->audit->log(
                category: 'storage',
                action: $isRelocation ? 'storage_relocated' : 'storage_assigned',
                description: "Passport {$lockedPassport->tracking_number} assigned to physical storage {$locationCode}.",
                auditable: $newLocation,
                oldValues: $previousLocation ? ['location_code' => $previousLocation->location_code] : null,
                newValues: ['location_code' => $locationCode, 'envelope_id' => $lockedEnvelope->id],
                metadata: ['passport_id' => $lockedPassport->id, 'reason' => $reason],
                actor: $officer
            );

            $this->notifications->notifyRoles(
                roleNames: ['Records Officer', 'Unit Commander'],
                title: $isRelocation ? 'Passport Storage Relocated' : 'Passport Assigned to Storage',
                message: "Passport {$lockedPassport->tracking_number} placed at {$locationCode} by {$officer->display_identity}.",
                category: 'storage',
                severity: 'info',
                actionUrl: route('passports.show', $lockedPassport),
                excludeUserId: $officer->id
            );

            Cache::forget('nis_dashboard_stats');

            return $newLocation;
        });
    }

    /**
     * Vacate a passport's active storage slot (used during retrieval, external transfer, or final release).
     */
    public function vacateLocation(Passport $passport, User $officer, string $reason): ?StorageLocation
    {
        return DB::transaction(function () use ($passport, $officer, $reason) {
            /** @var StorageLocation|null $active */
            $active = StorageLocation::query()
                ->where('passport_id', $passport->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (! $active) {
                return null;
            }

            $active->update([
                'is_active' => false,
                'active_passport_id' => null,
                'active_envelope_id' => null,
                'vacated_by' => $officer->id,
                'vacated_at' => now(),
                'vacated_reason' => $reason,
            ]);

            $passport->update([
                'current_storage_location_id' => null,
                'current_envelope_id' => null,
            ]);

            return $active;
        });
    }

    /**
     * Record a physical storage reconciliation audit and flag any discrepancies.
     */
    public function recordReconciliation(array $data, User $officer): StorageReconciliation
    {
        return DB::transaction(function () use ($data, $officer) {
            $expectedQuery = StorageLocation::query()
                ->where('storage_room_id', $data['storage_room_id'])
                ->where('is_active', true);

            if (! empty($data['storage_cabinet_id'])) {
                $expectedQuery->where('storage_cabinet_id', $data['storage_cabinet_id']);
            }

            $expectedCount = $expectedQuery->count();
            $verifiedCount = (int) $data['verified_count'];
            $discrepancyCount = abs($expectedCount - $verifiedCount);
            $status = $discrepancyCount > 0 ? 'discrepancy_flagged' : 'completed';

            $reconciliation = StorageReconciliation::create([
                'reconciliation_ref' => $this->refGenerator->nextReconciliationReference(),
                'storage_room_id' => $data['storage_room_id'],
                'storage_cabinet_id' => $data['storage_cabinet_id'] ?? null,
                'expected_count' => $expectedCount,
                'verified_count' => $verifiedCount,
                'discrepancy_count' => $discrepancyCount,
                'status' => $status,
                'discrepancy_details' => $data['discrepancy_details'] ?? null,
                'notes' => $data['notes'] ?? null,
                'conducted_by' => $officer->id,
                'conducted_at' => now(),
            ]);

            $this->audit->log(
                category: 'storage',
                action: 'storage_reconciliation_recorded',
                description: "Storage reconciliation {$reconciliation->reconciliation_ref} completed (Expected: {$expectedCount}, Verified: {$verifiedCount}, Discrepancies: {$discrepancyCount}).",
                auditable: $reconciliation,
                newValues: $reconciliation->toArray(),
                actor: $officer
            );

            if ($discrepancyCount > 0) {
                $this->notifications->notifyRoles(
                    roleNames: ['Unit Commander', 'Audit Officer', 'System Administrator', 'Super Admin'],
                    title: "Storage Inventory Discrepancy Detected ({$reconciliation->reconciliation_ref})",
                    message: "Physical inventory audit flagged {$discrepancyCount} discrepancy(ies) in room #{$data['storage_room_id']} (Expected {$expectedCount}, Verified {$verifiedCount}). Immediate review required.",
                    category: 'storage',
                    severity: 'danger',
                    actionUrl: route('storage.index')
                );
            }

            return $reconciliation;
        });
    }
}
