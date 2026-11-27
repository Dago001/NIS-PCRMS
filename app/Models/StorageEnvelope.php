<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StorageEnvelope extends Model
{
    protected $fillable = ['storage_box_id', 'code', 'label', 'description', 'capacity', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function box(): BelongsTo
    {
        return $this->belongsTo(StorageBox::class, 'storage_box_id');
    }

    public function activeLocation(): HasOne
    {
        return $this->hasOne(StorageLocation::class)->where('is_active', true);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(StorageLocation::class);
    }

    public function fullLocationCode(): string
    {
        $box = $this->box;
        $shelf = $box?->shelf;
        $cabinet = $shelf?->cabinet;
        $room = $cabinet?->room;

        return implode(' / ', array_filter([
            $room?->code,
            $cabinet?->code,
            $shelf?->code,
            $box?->code,
            $this->code,
        ]));
    }
}
