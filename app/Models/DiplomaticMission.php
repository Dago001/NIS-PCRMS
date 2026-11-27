<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiplomaticMission extends Model
{
    protected $fillable = [
        'code',
        'name',
        'mission_type',
        'country_id',
        'city',
        'address',
        'contact_email',
        'contact_phone',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function recoveryRecords(): HasMany
    {
        return $this->hasMany(RecoveryRecord::class);
    }
}
