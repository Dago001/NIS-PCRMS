<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PassportHolder extends Model
{
    protected $fillable = [
        'surname',
        'other_names',
        'date_of_birth',
        'sex',
        'nationality_country_id',
        'place_of_birth',
        'phone_encrypted',
        'email_encrypted',
        'address_encrypted',
        'national_id_encrypted',
        'created_by',
    ];

    protected $hidden = [
        'phone_encrypted',
        'email_encrypted',
        'address_encrypted',
        'national_id_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'phone_encrypted' => 'encrypted',
            'email_encrypted' => 'encrypted',
            'address_encrypted' => 'encrypted',
            'national_id_encrypted' => 'encrypted',
        ];
    }

    public function nationality(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'nationality_country_id');
    }

    public function passports(): HasMany
    {
        return $this->hasMany(Passport::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->surname}, {$this->other_names}");
    }
}
