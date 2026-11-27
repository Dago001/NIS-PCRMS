<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    protected $fillable = [
        'iso2',
        'iso3',
        'name',
        'nationality',
        'region',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function foreignAgencies(): HasMany
    {
        return $this->hasMany(ForeignAgency::class);
    }

    public function diplomaticMissions(): HasMany
    {
        return $this->hasMany(DiplomaticMission::class);
    }

    public function passportsIssued(): HasMany
    {
        return $this->hasMany(Passport::class, 'issuing_country_id');
    }

    public function recoveryRecords(): HasMany
    {
        return $this->hasMany(RecoveryRecord::class, 'recovery_country_id');
    }
}
