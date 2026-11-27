<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReleaseApproval extends Model
{
    protected $fillable = [
        'release_request_id',
        'approval_level',
        'approver_id',
        'decision',
        'remarks',
        'decided_at',
    ];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function releaseRequest(): BelongsTo
    {
        return $this->belongsTo(ReleaseRequest::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
