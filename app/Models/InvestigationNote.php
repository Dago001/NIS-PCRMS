<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestigationNote extends Model
{
    protected $fillable = [
        'investigation_case_id',
        'passport_id',
        'author_id',
        'note_type',
        'content',
        'is_confidential',
    ];

    protected function casts(): array
    {
        return ['is_confidential' => 'boolean'];
    }

    public function investigationCase(): BelongsTo
    {
        return $this->belongsTo(InvestigationCase::class);
    }

    public function passport(): BelongsTo
    {
        return $this->belongsTo(Passport::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
