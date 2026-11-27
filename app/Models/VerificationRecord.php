<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationRecord extends Model
{
    protected $fillable = [
        'release_request_id',
        'passport_id',
        'verification_type',
        'verified_by',
        'verified_at',
        'status',
        'verification_method',
        'findings',
        'supporting_document_id',
    ];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function releaseRequest(): BelongsTo
    {
        return $this->belongsTo(ReleaseRequest::class);
    }

    public function passport(): BelongsTo
    {
        return $this->belongsTo(Passport::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function supportingDocument(): BelongsTo
    {
        return $this->belongsTo(PassportDocument::class, 'supporting_document_id');
    }
}
