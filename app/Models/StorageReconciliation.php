<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorageReconciliation extends Model
{
    protected $fillable = [
        'reconciliation_ref',
        'storage_room_id',
        'storage_cabinet_id',
        'expected_count',
        'verified_count',
        'discrepancy_count',
        'status',
        'discrepancy_details',
        'notes',
        'conducted_by',
        'conducted_at',
    ];

    protected function casts(): array
    {
        return ['conducted_at' => 'datetime'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(StorageRoom::class, 'storage_room_id');
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(StorageCabinet::class, 'storage_cabinet_id');
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'conducted_by');
    }
}
