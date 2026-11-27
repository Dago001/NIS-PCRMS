<?php

namespace App\Enums;

enum CustodyTransactionType: string
{
    case INITIAL_STORAGE = 'initial_storage';
    case RETRIEVAL = 'retrieval';
    case TEMPORARY_ISSUANCE = 'temporary_issuance';
    case RETURN_TO_STORAGE = 'return_to_storage';
    case OFFICER_TRANSFER = 'officer_transfer';
    case UNIT_TRANSFER = 'unit_transfer';
    case STORAGE_RELOCATION = 'storage_relocation';
    case FORMATION_TRANSFER = 'formation_transfer';
    case FOREIGN_AUTHORITY_TRANSFER = 'foreign_authority_transfer';
    case DIPLOMATIC_MISSION_TRANSFER = 'diplomatic_mission_transfer';
    case RELEASE_HANDOVER = 'release_handover';

    public function label(): string
    {
        return match ($this) {
            self::INITIAL_STORAGE => 'Initial Storage Assignment',
            self::RETRIEVAL => 'Retrieval from Storage',
            self::TEMPORARY_ISSUANCE => 'Temporary Issuance',
            self::RETURN_TO_STORAGE => 'Return to Storage',
            self::OFFICER_TRANSFER => 'Transfer Between Officers',
            self::UNIT_TRANSFER => 'Transfer Between Units',
            self::STORAGE_RELOCATION => 'Storage Relocation',
            self::FORMATION_TRANSFER => 'Transfer to NIS Formation',
            self::FOREIGN_AUTHORITY_TRANSFER => 'Transfer to Foreign Authority',
            self::DIPLOMATIC_MISSION_TRANSFER => 'Transfer to Diplomatic Mission',
            self::RELEASE_HANDOVER => 'Authorised Release Handover',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }
        return $out;
    }
}
