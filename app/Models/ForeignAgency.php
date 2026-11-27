<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForeignAgency extends Model
{
    protected $fillable = [
        'code',
        'name',
        'agency_type',
        'country_id',
        'city',
        'contact_person',
        'contact_email_encrypted',
        'contact_phone_encrypted',
        'notes',
        'is_active',
    ];

    protected $hidden = [
        'contact_email_encrypted',
        'contact_phone_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'contact_email_encrypted' => 'encrypted',
            'contact_phone_encrypted' => 'encrypted',
            'is_active' => 'boolean',
        ];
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
