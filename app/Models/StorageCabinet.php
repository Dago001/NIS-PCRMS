<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StorageCabinet extends Model
{
    protected $fillable = ['storage_room_id', 'code', 'name', 'description', 'capacity', 'custodian_id', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(StorageRoom::class, 'storage_room_id');
    }

    public function custodian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'custodian_id');
    }

    public function shelves(): HasMany
    {
        return $this->hasMany(StorageShelf::class);
    }

    public function activeLocations(): HasMany
    {
        return $this->hasMany(StorageLocation::class)->where('is_active', true);
    }
}
