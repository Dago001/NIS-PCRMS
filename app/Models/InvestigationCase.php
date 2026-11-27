<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvestigationCase extends Model
{
    protected $fillable = [
        'case_reference',
        'title',
        'lead_investigator_id',
        'department',
        'unit',
        'investigation_date',
        'nature_of_investigation',
        'status',
        'summary',
        'outcome',
        'closure_date',
        'closed_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'investigation_date' => 'date',
            'closure_date' => 'date',
        ];
    }

    public function leadInvestigator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_investigator_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function passports(): BelongsToMany
    {
        return $this->belongsToMany(Passport::class, 'investigation_passports')
            ->withPivot([
                'id', 'role_in_case', 'hold_type', 'hold_active',
                'hold_imposed_by', 'hold_imposed_at', 'hold_reason',
                'hold_lifted_by', 'hold_lift_approved_by', 'hold_lifted_at', 'hold_lift_reason',
                'linked_by', 'linked_at',
            ])
            ->withTimestamps();
    }

    public function passportLinks(): HasMany
    {
        return $this->hasMany(InvestigationPassport::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(InvestigationDocument::class)->latest('uploaded_at');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(InvestigationNote::class)->latest();
    }
}
