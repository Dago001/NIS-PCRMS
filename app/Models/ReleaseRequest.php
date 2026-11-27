<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ReleaseRequest extends Model
{
    protected $fillable = [
        'request_ref',
        'passport_id',
        'claimant_full_name',
        'claimant_relationship',
        'claimant_id_type',
        'claimant_id_number_encrypted',
        'claimant_id_number_masked',
        'claimant_phone_encrypted',
        'claimant_email_encrypted',
        'claimant_address_encrypted',
        'entitlement_basis',
        'request_notes',
        'status',
        'requested_by',
        'identity_verified',
        'entitlement_verified',
        'hold_check_passed',
        'hold_check_at',
        'hold_check_notes',
        'approval_levels_required',
        'approval_levels_completed',
        'approved_at',
        'rejection_reason',
        'released_by',
        'released_at',
        'recipient_acknowledged_at',
        'recipient_acknowledgement_ref',
        'handover_notes',
    ];

    protected $hidden = [
        'claimant_id_number_encrypted',
        'claimant_phone_encrypted',
        'claimant_email_encrypted',
        'claimant_address_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'claimant_id_number_encrypted' => 'encrypted',
            'claimant_phone_encrypted' => 'encrypted',
            'claimant_email_encrypted' => 'encrypted',
            'claimant_address_encrypted' => 'encrypted',
            'identity_verified' => 'boolean',
            'entitlement_verified' => 'boolean',
            'hold_check_passed' => 'boolean',
            'hold_check_at' => 'datetime',
            'approved_at' => 'datetime',
            'released_at' => 'datetime',
            'recipient_acknowledged_at' => 'datetime',
        ];
    }

    public function passport(): BelongsTo
    {
        return $this->belongsTo(Passport::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(VerificationRecord::class)->latest('verified_at');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ReleaseApproval::class)->orderBy('approval_level');
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(ReleaseReceipt::class);
    }
}
