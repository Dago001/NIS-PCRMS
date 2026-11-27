<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorageLocation extends Model
{
    protected $fillable = [
        'passport_id',
        'storage_room_id',
        'storage_cabinet_id',
        'storage_shelf_id',
        'storage_box_id',
        'storage_envelope_id',
        'location_code',
        'is_active',
        'active_passport_id',
        'active_envelope_id',
        'assignment_notes',
        'assigned_by',
        'assigned_at',
        'vacated_by',
        'vacated_at',
        'vacated_reason',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'assigned_at' => 'datetime',
            'vacated_at' => 'datetime',
        ];
    }

    public function passport(): BelongsTo
    {
        return $this->belongsTo(Passport::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(StorageRoom::class, 'storage_room_id');
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(StorageCabinet::class, 'storage_cabinet_id');
    }

    public function shelf(): BelongsTo
    {
        return $this->belongsTo(StorageShelf::class, 'storage_shelf_id');
    }

    public function box(): BelongsTo
    {
        return $this->belongsTo(StorageBox::class, 'storage_box_id');
    }

    public function envelope(): BelongsTo
    {
        return $this->belongsTo(StorageEnvelope::class, 'storage_envelope_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function vacatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vacated_by');
    }
}
