<?php

namespace App\Services;

use App\Enums\PassportStatus;
use App\Models\Passport;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class StateTransitionService
{
    public function __construct(private readonly AuditService $audit) {}

    public function transition(
        Passport $passport,
        PassportStatus $targetStatus,
        User $actor,
        string $reason,
        bool $bypassHoldCheck = false
    ): Passport {
        return DB::transaction(function () use ($passport, $targetStatus, $actor, $reason, $bypassHoldCheck) {
            /** @var Passport $locked */
            $locked = Passport::query()->whereKey($passport->id)->lockForUpdate()->firstOrFail();
            $current = $locked->operational_status;

            if (! $current->canTransitionTo($targetStatus)) {
                throw new DomainException(
                    "Invalid operational status transition for {$locked->tracking_number}: cannot move from '{$current->label()}' to '{$targetStatus->label()}'."
                );
            }

            // Enforce Legal and Investigative Holds strictly against release progression
            $releaseProgressionStates = [
                PassportStatus::AWAITING_VERIFICATION,
                PassportStatus::AWAITING_RELEASE_APPROVAL,
                PassportStatus::APPROVED_FOR_RELEASE,
                PassportStatus::RELEASED,
            ];

            if (! $bypassHoldCheck && $locked->hasAnyActiveHold() && in_array($targetStatus, $releaseProgressionStates, true)) {
                throw new DomainException(
                    "Release progression blocked for {$locked->tracking_number}: passport has an active legal or investigative hold."
                );
            }

            if ($current === $targetStatus) {
                return $locked;
            }

            $oldStatus = $current->value;
            $locked->operational_status = $targetStatus;
            if ($targetStatus === PassportStatus::RELEASED) {
                $locked->released_at = now();
            }
            $locked->save();

            $this->audit->log(
                category: 'passport',
                action: 'status_transition',
                description: "Operational status changed from {$current->label()} to {$targetStatus->label()} for {$locked->tracking_number}: {$reason}",
                auditable: $locked,
                oldValues: ['operational_status' => $oldStatus],
                newValues: ['operational_status' => $targetStatus->value],
                metadata: ['reason' => $reason],
                actor: $actor
            );

            return $locked;
        });
    }
}
