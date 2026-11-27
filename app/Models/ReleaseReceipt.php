<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReleaseReceipt extends Model
{
    protected $fillable = [
        'receipt_number',
        'release_request_id',
        'passport_id',
        'claimant_full_name',
        'claimant_id_type',
        'claimant_id_masked',
        'released_by',
        'approved_by',
        'issued_at',
        'acknowledgement_statement',
        'recipient_acknowledgement_hash',
        'verification_code',
        'pdf_path',
    ];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime'];
    }

    public function releaseRequest(): BelongsTo
    {
        return $this->belongsTo(ReleaseRequest::class);
    }

    public function passport(): BelongsTo
    {
        return $this->belongsTo(Passport::class);
    }

    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
