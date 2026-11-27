<?php

namespace App\Services;

use App\Enums\PassportStatus;
use App\Models\InvestigationCase;
use App\Models\InvestigationNote;
use App\Models\InvestigationPassport;
use App\Models\Passport;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class InvestigationService
{
    public function __construct(
        private readonly ReferenceNumberService $refGenerator,
        private readonly StateTransitionService $stateTransition,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications
    ) {}

    public function createCase(array $data, User $creator): InvestigationCase
    {
        return DB::transaction(function () use ($data, $creator) {
            $case = InvestigationCase::create([
                'case_reference' => $this->refGenerator->nextInvestigationReference(),
                'title' => $data['title'],
                'lead_investigator_id' => $data['lead_investigator_id'] ?? $creator->id,
                'department' => $data['department'] ?? 'Investigation & Compliance',
                'unit' => $data['unit'] ?? 'Document Fraud Unit',
                'investigation_date' => $data['investigation_date'] ?? now()->toDateString(),
                'nature_of_investigation' => $data['nature_of_investigation'],
                'status' => $data['status'] ?? 'open',
                'summary' => $data['summary'] ?? null,
                'created_by' => $creator->id,
            ]);

            if (! empty($data['passport_ids']) && is_array($data['passport_ids'])) {
                foreach ($data['passport_ids'] as $passportId) {
                    $passport = Passport::find($passportId);
                    if ($passport) {
                        $this->linkPassport($case, $passport, $creator, 'Primary Exhibit', $data['initial_hold_type'] ?? 'none', $data['hold_reason'] ?? null);
                    }
                }
            }

            $this->audit->log(
                category: 'investigation',
                action: 'case_created',
                description: "Opened investigation case {$case->case_reference}: {$case->title}.",
                auditable: $case,
                newValues: ['case_reference' => $case->case_reference, 'status' => $case->status],
                actor: $creator
            );

            Cache::forget('nis_dashboard_stats');

            return $case;
        });
    }

    public function linkPassport(
        InvestigationCase $case,
        Passport $passport,
        User $officer,
        string $roleInCase = 'Exhibit',
        string $holdType = 'none',
        ?string $holdReason = null
    ): InvestigationPassport {
        return DB::transaction(function () use ($case, $passport, $officer, $roleInCase, $holdType, $holdReason) {
            /** @var Passport $lockedPassport */
            $lockedPassport = Passport::query()->whereKey($passport->id)->lockForUpdate()->firstOrFail();

            if ($lockedPassport->operational_status === PassportStatus::RELEASED) {
                throw new DomainException('Cannot attach an already released passport to an active investigation exhibit hold.');
            }

            $link = InvestigationPassport::firstOrCreate(
                [
                    'investigation_case_id' => $case->id,
                    'passport_id' => $lockedPassport->id,
                ],
                [
                    'role_in_case' => $roleInCase,
                    'hold_type' => 'none',
                    'hold_active' => false,
                    'linked_by' => $officer->id,
                    'linked_at' => now(),
                ]
            );

            if ($holdType !== 'none' && $holdReason) {
                $this->imposeHold($link, $holdType, $holdReason, $officer);
            } elseif (! $lockedPassport->hasAnyActiveHold() && $lockedPassport->operational_status->canTransitionTo(PassportStatus::UNDER_INVESTIGATION)) {
                $this->stateTransition->transition(
                    $lockedPassport,
                    PassportStatus::UNDER_INVESTIGATION,
                    $officer,
                    "Linked to investigation case {$case->case_reference}"
                );
            }

            $this->audit->log(
                category: 'investigation',
                action: 'passport_linked',
                description: "Linked passport {$lockedPassport->tracking_number} to investigation case {$case->case_reference}.",
                auditable: $case,
                metadata: ['passport_id' => $lockedPassport->id, 'role_in_case' => $roleInCase],
                actor: $officer
            );

            Cache::forget('nis_dashboard_stats');

            return $link->fresh();
        });
    }

    public function imposeHold(InvestigationPassport $link, string $holdType, string $reason, User $officer): InvestigationPassport
    {
        if (! in_array($holdType, ['legal_hold', 'investigative_hold'], true)) {
            throw new DomainException('Invalid hold type specified.');
        }

        if (! $officer->can('investigations.manage_holds')) {
            throw new DomainException('Officer is not authorised to impose legal or investigative holds.');
        }

        return DB::transaction(function () use ($link, $holdType, $reason, $officer) {
            /** @var Passport $passport */
            $passport = Passport::query()->whereKey($link->passport_id)->lockForUpdate()->firstOrFail();

            if ($passport->operational_status === PassportStatus::RELEASED) {
                throw new DomainException('Cannot impose hold on an already released passport.');
            }

            $link->update([
                'hold_type' => $holdType,
                'hold_active' => true,
                'hold_imposed_by' => $officer->id,
                'hold_imposed_at' => now(),
                'hold_reason' => $reason,
                'hold_lifted_by' => null,
                'hold_lift_approved_by' => null,
                'hold_lifted_at' => null,
                'hold_lift_reason' => null,
            ]);

            $this->syncPassportHoldFlags($passport, $officer, "Imposed {$holdType}: {$reason}");

            InvestigationNote::create([
                'investigation_case_id' => $link->investigation_case_id,
                'passport_id' => $passport->id,
                'author_id' => $officer->id,
                'note_type' => 'hold_justification',
                'content' => strtoupper(str_replace('_', ' ', $holdType))." IMPOSED: {$reason}",
                'is_confidential' => false,
            ]);

            $this->audit->log(
                category: 'investigation',
                action: 'hold_imposed',
                description: "Imposed {$holdType} on passport {$passport->tracking_number}: {$reason}",
                auditable: $passport,
                newValues: ['hold_type' => $holdType, 'hold_reason' => $reason],
                actor: $officer
            );

            $this->notifications->notifyRoles(
                roleNames: ['Unit Commander', 'Release Officer', 'Custody Officer'],
                title: 'Hold Imposed on Passport '.$passport->tracking_number,
                message: strtoupper(str_replace('_', ' ', $holdType))." imposed on {$passport->tracking_number} by {$officer->display_identity}. Release workflow is locked.",
                category: 'investigation',
                severity: 'danger',
                actionUrl: route('passports.show', $passport)
            );

            Cache::forget('nis_dashboard_stats');

            return $link->fresh();
        });
    }

    public function liftHold(InvestigationPassport $link, string $justification, User $approver): InvestigationPassport
    {
        if (! $approver->can('investigations.lift_holds')) {
            throw new DomainException('Only authorised supervisors may lift a legal or investigative hold.');
        }

        return DB::transaction(function () use ($link, $justification, $approver) {
            if (! $link->hold_active) {
                throw new DomainException('No active hold exists on this investigation link.');
            }

            /** @var Passport $passport */
            $passport = Passport::query()->whereKey($link->passport_id)->lockForUpdate()->firstOrFail();

            $oldHoldType = $link->hold_type;
            $link->update([
                'hold_active' => false,
                'hold_lifted_by' => $approver->id,
                'hold_lift_approved_by' => $approver->id,
                'hold_lifted_at' => now(),
                'hold_lift_reason' => $justification,
            ]);

            $this->syncPassportHoldFlags($passport, $approver, "Lifted {$oldHoldType}: {$justification}");

            InvestigationNote::create([
                'investigation_case_id' => $link->investigation_case_id,
                'passport_id' => $passport->id,
                'author_id' => $approver->id,
                'note_type' => 'clearance',
                'content' => strtoupper(str_replace('_', ' ', $oldHoldType))." LIFTED: {$justification}",
                'is_confidential' => false,
            ]);

            $this->audit->log(
                category: 'investigation',
                action: 'hold_lifted',
                description: "Lifted {$oldHoldType} on passport {$passport->tracking_number}: {$justification}",
                auditable: $passport,
                oldValues: ['hold_type' => $oldHoldType, 'hold_active' => true],
                newValues: ['hold_active' => false, 'hold_lift_reason' => $justification],
                actor: $approver
            );

            $this->notifications->notifyRoles(
                roleNames: ['Release Officer', 'Custody Officer'],
                title: "Hold Lifted on Passport {$passport->tracking_number}",
                message: "Authorised officer {$approver->display_identity} lifted {$oldHoldType} on {$passport->tracking_number}.",
                category: 'investigation',
                severity: 'info',
                actionUrl: route('passports.show', $passport)
            );

            Cache::forget('nis_dashboard_stats');

            return $link->fresh();
        });
    }

    public function addNote(InvestigationCase $case, array $data, User $author): InvestigationNote
    {
        $note = InvestigationNote::create([
            'investigation_case_id' => $case->id,
            'passport_id' => $data['passport_id'] ?? null,
            'author_id' => $author->id,
            'note_type' => $data['note_type'] ?? 'progress',
            'content' => $data['content'],
            'is_confidential' => (bool) ($data['is_confidential'] ?? false),
        ]);

        $this->audit->log(
            category: 'investigation',
            action: 'investigation_note_added',
            description: "Added {$note->note_type} note to investigation case {$case->case_reference}.",
            auditable: $case,
            metadata: ['note_id' => $note->id, 'is_confidential' => $note->is_confidential],
            actor: $author
        );

        return $note;
    }

    public function updateCaseOutcome(InvestigationCase $case, array $data, User $officer): InvestigationCase
    {
        return DB::transaction(function () use ($case, $data, $officer) {
            $oldStatus = $case->status;
            $newStatus = $data['status'] ?? $case->status;

            $case->update([
                'status' => $newStatus,
                'outcome' => $data['outcome'] ?? $case->outcome,
                'summary' => $data['summary'] ?? $case->summary,
                'closure_date' => in_array($newStatus, ['concluded', 'closed'], true) ? ($data['closure_date'] ?? now()->toDateString()) : null,
                'closed_by' => in_array($newStatus, ['concluded', 'closed'], true) ? $officer->id : null,
            ]);

            $this->audit->log(
                category: 'investigation',
                action: 'case_updated',
                description: "Updated investigation case {$case->case_reference} status from {$oldStatus} to {$newStatus}.",
                auditable: $case,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => $newStatus, 'outcome' => $case->outcome],
                actor: $officer
            );

            Cache::forget('nis_dashboard_stats');

            return $case->fresh();
        });
    }

    private function syncPassportHoldFlags(Passport $passport, User $actor, string $reason): void
    {
        $hasLegal = InvestigationPassport::query()
            ->where('passport_id', $passport->id)
            ->where('hold_active', true)
            ->where('hold_type', 'legal_hold')
            ->exists();

        $hasInvestigative = InvestigationPassport::query()
            ->where('passport_id', $passport->id)
            ->where('hold_active', true)
            ->where('hold_type', 'investigative_hold')
            ->exists();

        $passport->update([
            'has_legal_hold' => $hasLegal,
            'has_investigative_hold' => $hasInvestigative,
        ]);

        if ($hasLegal) {
            $this->stateTransition->transition($passport, PassportStatus::UNDER_LEGAL_HOLD, $actor, $reason, bypassHoldCheck: true);
        } elseif ($hasInvestigative) {
            $this->stateTransition->transition($passport, PassportStatus::UNDER_INVESTIGATIVE_HOLD, $actor, $reason, bypassHoldCheck: true);
        } else {
            // Restore appropriate non-hold operational status
            $target = $passport->current_storage_location_id ? PassportStatus::IN_STORAGE : PassportStatus::UNDER_INVESTIGATION;
            if ($passport->operational_status->canTransitionTo($target)) {
                $this->stateTransition->transition($passport, $target, $actor, $reason, bypassHoldCheck: true);
            }
        }
    }
}
