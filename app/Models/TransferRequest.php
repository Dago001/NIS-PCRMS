<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransferRequest extends Model
{
    protected $fillable = [
        'request_ref',
        'passport_id',
        'transfer_type',
        'from_officer_id',
        'to_officer_id',
        'to_formation_id',
        'to_foreign_agency_id',
        'to_diplomatic_mission_id',
        'to_unit_name',
        'external_recipient_name',
        'external_recipient_reference',
        'reason',
        'expected_return_at',
        'status',
        'requested_by',
        'approved_by',
        'approved_at',
        'acknowledged_by',
        'acknowledged_at',
        'acknowledgement_notes',
        'rejection_reason',
        'custody_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'expected_return_at' => 'datetime',
            'approved_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    public function passport(): BelongsTo
    {
        return $this->belongsTo(Passport::class);
    }

    public function fromOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_officer_id');
    }

    public function toOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_officer_id');
    }

    public function toFormation(): BelongsTo
    {
        return $this->belongsTo(Formation::class, 'to_formation_id');
    }

    public function toForeignAgency(): BelongsTo
    {
        return $this->belongsTo(ForeignAgency::class, 'to_foreign_agency_id');
    }

    public function toDiplomaticMission(): BelongsTo
    {
        return $this->belongsTo(DiplomaticMission::class, 'to_diplomatic_mission_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(TransferApproval::class);
    }

    public function custodyTransaction(): BelongsTo
    {
        return $this->belongsTo(CustodyTransaction::class);
    }
}
