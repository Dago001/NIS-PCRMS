<?php

namespace App\Enums;

enum DocumentType: string
{
    case BIODATA_PAGE = 'biodata_page';
    case PASSPORT_PHOTO = 'passport_photo';
    case PASSPORT_COVER = 'passport_cover';
    case POLICE_REPORT = 'police_report';
    case RECOVERY_REPORT = 'recovery_report';
    case SEIZURE_REPORT = 'seizure_report';
    case EMBASSY_CORRESPONDENCE = 'embassy_correspondence';
    case HANDOVER_RECORD = 'handover_record';
    case INVESTIGATION_REPORT = 'investigation_report';
    case CLAIMANT_ID = 'claimant_id';
    case RELEASE_DOCUMENT = 'release_document';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::BIODATA_PAGE => 'Passport Biodata Page',
            self::PASSPORT_PHOTO => 'Passport Photograph',
            self::PASSPORT_COVER => 'Passport Cover Image',
            self::POLICE_REPORT => 'Police Report',
            self::RECOVERY_REPORT => 'Recovery Report',
            self::SEIZURE_REPORT => 'Seizure Report',
            self::EMBASSY_CORRESPONDENCE => 'Embassy / Mission Correspondence',
            self::HANDOVER_RECORD => 'Handover Record',
            self::INVESTIGATION_REPORT => 'Investigation Report',
            self::CLAIMANT_ID => 'Claimant Identification Document',
            self::RELEASE_DOCUMENT => 'Release Documentation',
            self::OTHER => 'Other Supporting Evidence',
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
