<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StorageBox extends Model
{
    protected $fillable = ['storage_shelf_id', 'code', 'name', 'description', 'capacity', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function shelf(): BelongsTo
    {
        return $this->belongsTo(StorageShelf::class, 'storage_shelf_id');
    }

    public function envelopes(): HasMany
    {
        return $this->hasMany(StorageEnvelope::class);
    }

    public function activeLocations(): HasMany
    {
        return $this->hasMany(StorageLocation::class)->where('is_active', true);
    }
}
