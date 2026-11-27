<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecoveryRecord extends Model
{
    protected $fillable = [
        'passport_id',
        'recovery_category_id',
        'recovery_country_id',
        'state_province',
        'city',
        'specific_location',
        'date_of_recovery',
        'circumstances',
        'reason_for_seizure',
        'recovering_authority',
        'reporting_agency',
        'case_reference',
        'police_report_number',
        'foreign_immigration_reference',
        'foreign_agency_id',
        'diplomatic_mission_id',
        'correspondence_reference',
        'correspondence_date',
        'transmission_date',
        'transmission_method',
        'narrative',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'date_of_recovery' => 'date',
            'correspondence_date' => 'date',
            'transmission_date' => 'date',
        ];
    }

    public function passport(): BelongsTo
    {
        return $this->belongsTo(Passport::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(RecoveryCategory::class, 'recovery_category_id');
    }

    public function recoveryCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'recovery_country_id');
    }

    public function foreignAgency(): BelongsTo
    {
        return $this->belongsTo(ForeignAgency::class);
    }

    public function diplomaticMission(): BelongsTo
    {
        return $this->belongsTo(DiplomaticMission::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
