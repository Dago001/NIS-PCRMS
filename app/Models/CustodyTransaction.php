<?php

namespace App\Models;

use App\Enums\CustodyTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustodyTransaction extends Model
{
    protected $fillable = [
        'transaction_ref',
        'passport_id',
        'transaction_type',
        'previous_custodian_id',
        'new_custodian_id',
        'previous_location_id',
        'new_location_id',
        'initiating_officer_id',
        'receiving_officer_id',
        'approving_officer_id',
        'external_recipient',
        'reason',
        'notes',
        'transaction_at',
        'expected_return_at',
        'acknowledged_at',
        'acknowledgement_notes',
        'status',
        'supporting_document_id',
    ];

    protected function casts(): array
    {
        return [
            'transaction_type' => CustodyTransactionType::class,
            'transaction_at' => 'datetime',
            'expected_return_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    public function passport(): BelongsTo
    {
        return $this->belongsTo(Passport::class);
    }

    public function previousCustodian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'previous_custodian_id');
    }

    public function newCustodian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'new_custodian_id');
    }

    public function previousLocation(): BelongsTo
    {
        return $this->belongsTo(StorageLocation::class, 'previous_location_id');
    }

    public function newLocation(): BelongsTo
    {
        return $this->belongsTo(StorageLocation::class, 'new_location_id');
    }

    public function initiatingOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiating_officer_id');
    }

    public function receivingOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiving_officer_id');
    }

    public function approvingOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approving_officer_id');
    }

    public function supportingDocument(): BelongsTo
    {
        return $this->belongsTo(PassportDocument::class, 'supporting_document_id');
    }
}
