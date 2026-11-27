<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'service_number',
        'rank',
        'department',
        'unit',
        'formation_id',
        'email',
        'password',
        'account_status',
        'mfa_enabled',
        'mfa_secret',
        'mfa_recovery_codes',
        'mfa_confirmed_at',
        'failed_login_attempts',
        'locked_until',
        'password_changed_at',
        'must_change_password',
        'last_login_at',
        'last_login_ip',
        'created_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'mfa_secret',
        'mfa_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'mfa_enabled' => 'boolean',
            'mfa_secret' => 'encrypted',
            'mfa_recovery_codes' => 'encrypted:array',
            'mfa_confirmed_at' => 'datetime',
            'locked_until' => 'datetime',
            'password_changed_at' => 'datetime',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    public function activeCustodyAssignments(): HasMany
    {
        return $this->hasMany(CustodyAssignment::class, 'custodian_id')->where('is_active', true);
    }

    public function isActive(): bool
    {
        return $this->account_status === 'active';
    }

    public function isLocked(): bool
    {
        if ($this->account_status === 'locked') {
            return true;
        }

        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function requiresMfa(): bool
    {
        if ($this->mfa_enabled) {
            return true;
        }

        if (! config('nis.security.enforce_mfa', true)) {
            return false;
        }

        if (config('nis.security.mfa_required_all_users', true)) {
            return true;
        }

        return $this->hasAnyRole(config('nis.security.mfa_required_roles', []));
    }

    public function cachedUnreadNotificationsCount(): int
    {
        return \Illuminate\Support\Facades\Cache::remember(
            "user:{$this->id}:unread_notifications_count",
            30,
            fn () => $this->unreadNotifications()->count()
        );
    }

    public function clearUnreadNotificationsCache(): void
    {
        \Illuminate\Support\Facades\Cache::forget("user:{$this->id}:unread_notifications_count");
    }

    public function getDisplayIdentityAttribute(): string
    {
        return "{$this->rank} {$this->name} ({$this->service_number})";
    }

    public function getPrimaryRoleNameAttribute(): string
    {
        return $this->roles->first()?->name ?? 'Unassigned';
    }
}
