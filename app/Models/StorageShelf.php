<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StorageShelf extends Model
{
    protected $fillable = ['storage_cabinet_id', 'code', 'name', 'description', 'capacity', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(StorageCabinet::class, 'storage_cabinet_id');
    }

    public function boxes(): HasMany
    {
        return $this->hasMany(StorageBox::class);
    }

    public function activeLocations(): HasMany
    {
        return $this->hasMany(StorageLocation::class)->where('is_active', true);
    }
}
