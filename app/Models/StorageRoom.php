<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StorageRoom extends Model
{
    protected $fillable = ['code', 'name', 'building', 'floor', 'description', 'capacity', 'custodian_id', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function custodian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'custodian_id');
    }

    public function cabinets(): HasMany
    {
        return $this->hasMany(StorageCabinet::class);
    }

    public function activeLocations(): HasMany
    {
        return $this->hasMany(StorageLocation::class)->where('is_active', true);
    }
}
