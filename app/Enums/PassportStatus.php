<?php

namespace App\Enums;

enum PassportStatus: string
{
    case RECEIVED = 'received';
    case AWAITING_REGISTRATION = 'awaiting_registration';
    case REGISTERED = 'registered';
    case IN_STORAGE = 'in_storage';
    case TEMPORARILY_ISSUED = 'temporarily_issued';
    case UNDER_INVESTIGATION = 'under_investigation';
    case AWAITING_VERIFICATION = 'awaiting_verification';
    case AWAITING_RELEASE_APPROVAL = 'awaiting_release_approval';
    case APPROVED_FOR_RELEASE = 'approved_for_release';
    case RELEASED = 'released';
    case TRANSFERRED = 'transferred';
    case UNDER_LEGAL_HOLD = 'under_legal_hold';
    case UNDER_INVESTIGATIVE_HOLD = 'under_investigative_hold';

    public function label(): string
    {
        return match ($this) {
            self::RECEIVED => 'Received',
            self::AWAITING_REGISTRATION => 'Awaiting Registration',
            self::REGISTERED => 'Registered',
            self::IN_STORAGE => 'In Storage',
            self::TEMPORARILY_ISSUED => 'Temporarily Issued',
            self::UNDER_INVESTIGATION => 'Under Investigation',
            self::AWAITING_VERIFICATION => 'Awaiting Verification',
            self::AWAITING_RELEASE_APPROVAL => 'Awaiting Release Approval',
            self::APPROVED_FOR_RELEASE => 'Approved for Release',
            self::RELEASED => 'Released',
            self::TRANSFERRED => 'Transferred',
            self::UNDER_LEGAL_HOLD => 'Under Legal Hold',
            self::UNDER_INVESTIGATIVE_HOLD => 'Under Investigative Hold',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::RECEIVED, self::AWAITING_REGISTRATION => 'neutral',
            self::REGISTERED => 'info',
            self::IN_STORAGE => 'success',
            self::TEMPORARILY_ISSUED => 'warning',
            self::UNDER_INVESTIGATION => 'purple',
            self::AWAITING_VERIFICATION, self::AWAITING_RELEASE_APPROVAL => 'amber',
            self::APPROVED_FOR_RELEASE => 'teal',
            self::RELEASED => 'slate',
            self::TRANSFERRED => 'blue',
            self::UNDER_LEGAL_HOLD, self::UNDER_INVESTIGATIVE_HOLD => 'danger',
        };
    }

    /**
     * Allowed backend state transitions (strictly enforced by StateTransitionService).
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::RECEIVED => [
                self::AWAITING_REGISTRATION,
                self::REGISTERED,
            ],
            self::AWAITING_REGISTRATION => [
                self::REGISTERED,
            ],
            self::REGISTERED => [
                self::IN_STORAGE,
                self::UNDER_INVESTIGATION,
                self::UNDER_LEGAL_HOLD,
                self::UNDER_INVESTIGATIVE_HOLD,
                self::TRANSFERRED,
            ],
            self::IN_STORAGE => [
                self::TEMPORARILY_ISSUED,
                self::UNDER_INVESTIGATION,
                self::AWAITING_VERIFICATION,
                self::TRANSFERRED,
                self::UNDER_LEGAL_HOLD,
                self::UNDER_INVESTIGATIVE_HOLD,
            ],
            self::TEMPORARILY_ISSUED => [
                self::IN_STORAGE,
                self::UNDER_INVESTIGATION,
                self::UNDER_LEGAL_HOLD,
                self::UNDER_INVESTIGATIVE_HOLD,
                self::TRANSFERRED,
            ],
            self::UNDER_INVESTIGATION => [
                self::IN_STORAGE,
                self::TEMPORARILY_ISSUED,
                self::UNDER_LEGAL_HOLD,
                self::UNDER_INVESTIGATIVE_HOLD,
                self::AWAITING_VERIFICATION,
                self::TRANSFERRED,
            ],
            self::UNDER_LEGAL_HOLD => [
                self::IN_STORAGE,
                self::UNDER_INVESTIGATION,
                self::UNDER_INVESTIGATIVE_HOLD,
            ],
            self::UNDER_INVESTIGATIVE_HOLD => [
                self::IN_STORAGE,
                self::UNDER_INVESTIGATION,
                self::UNDER_LEGAL_HOLD,
            ],
            self::AWAITING_VERIFICATION => [
                self::AWAITING_RELEASE_APPROVAL,
                self::IN_STORAGE,
                self::UNDER_INVESTIGATION,
                self::UNDER_LEGAL_HOLD,
                self::UNDER_INVESTIGATIVE_HOLD,
            ],
            self::AWAITING_RELEASE_APPROVAL => [
                self::APPROVED_FOR_RELEASE,
                self::IN_STORAGE,
                self::AWAITING_VERIFICATION,
                self::UNDER_LEGAL_HOLD,
                self::UNDER_INVESTIGATIVE_HOLD,
            ],
            self::APPROVED_FOR_RELEASE => [
                self::RELEASED,
                self::IN_STORAGE,
                self::UNDER_LEGAL_HOLD,
                self::UNDER_INVESTIGATIVE_HOLD,
            ],
            self::RELEASED => [],
            self::TRANSFERRED => [
                self::IN_STORAGE,
                self::RECEIVED,
            ],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return true;
        }

        return in_array($target, $this->allowedTransitions(), true);
    }

    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }
        return $options;
    }
}
