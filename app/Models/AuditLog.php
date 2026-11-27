<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'sequence_number',
        'category',
        'action',
        'auditable_type',
        'auditable_id',
        'actor_id',
        'actor_name',
        'actor_service_number',
        'actor_role',
        'ip_address',
        'user_agent',
        'request_method',
        'request_url',
        'description',
        'old_values',
        'new_values',
        'metadata',
        'previous_hash',
        'record_hash',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'metadata' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new RuntimeException('AuditLog records are append-only and cannot be updated.');
        });

        static::deleting(function () {
            throw new RuntimeException('AuditLog records are append-only and cannot be deleted.');
        });
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function computeExpectedHash(): string
    {
        $payload = json_encode([
            'sequence_number' => (int) $this->sequence_number,
            'category' => (string) $this->category,
            'action' => (string) $this->action,
            'auditable_type' => $this->auditable_type,
            'auditable_id' => $this->auditable_id !== null ? (int) $this->auditable_id : null,
            'actor_id' => $this->actor_id !== null ? (int) $this->actor_id : null,
            'actor_service_number' => $this->actor_service_number,
            'description' => (string) $this->description,
            'old_values' => self::canonicalize($this->old_values),
            'new_values' => self::canonicalize($this->new_values),
            'metadata' => self::canonicalize($this->metadata),
            'previous_hash' => (string) $this->previous_hash,
            'occurred_at' => $this->occurred_at?->format('Y-m-d H:i:s'),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return hash('sha256', (string) $payload);
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        foreach ($value as $k => $v) {
            $value[$k] = self::canonicalize($v);
        }

        return $value;
    }
}
