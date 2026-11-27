<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestigationPassport extends Model
{
    protected $fillable = [
        'investigation_case_id',
        'passport_id',
        'role_in_case',
        'hold_type',
        'hold_active',
        'hold_imposed_by',
        'hold_imposed_at',
        'hold_reason',
        'hold_lifted_by',
        'hold_lift_approved_by',
        'hold_lifted_at',
        'hold_lift_reason',
        'linked_by',
        'linked_at',
    ];

    protected function casts(): array
    {
        return [
            'hold_active' => 'boolean',
            'hold_imposed_at' => 'datetime',
            'hold_lifted_at' => 'datetime',
            'linked_at' => 'datetime',
        ];
    }

    public function investigationCase(): BelongsTo
    {
        return $this->belongsTo(InvestigationCase::class);
    }

    public function passport(): BelongsTo
    {
        return $this->belongsTo(Passport::class);
    }

    public function holdImposedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hold_imposed_by');
    }

    public function holdLiftedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hold_lifted_by');
    }

    public function holdLiftApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hold_lift_approved_by');
    }
}
