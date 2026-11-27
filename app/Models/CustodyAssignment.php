<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustodyAssignment extends Model
{
    protected $fillable = [
        'passport_id',
        'custodian_id',
        'assignment_type',
        'assigned_by',
        'assigned_at',
        'expected_return_at',
        'returned_at',
        'is_active',
        'active_passport_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'expected_return_at' => 'datetime',
            'returned_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function passport(): BelongsTo
    {
        return $this->belongsTo(Passport::class);
    }

    public function custodian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'custodian_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function isOverdue(): bool
    {
        return $this->is_active && $this->expected_return_at !== null && $this->expected_return_at->isPast();
    }
}
