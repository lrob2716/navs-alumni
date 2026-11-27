<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'can_publish',
        'privacy_consent_at',
        'last_login_at',
        'registered_as_minor',
        'guardian_name',
        'guardian_consent_at',
    ];

    /** Staff roles that use the admin portal. */
    public const STAFF_ROLES = ['admin', 'editor'];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'can_publish'       => 'boolean',
            'privacy_consent_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'registered_as_minor' => 'boolean',
            'guardian_consent_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function alumni()
    {
        return $this->hasOne(Alumni::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Admin or yearbook editor: uses the admin portal. */
    public function isStaff(): bool
    {
        return in_array($this->role, self::STAFF_ROLES, true);
    }

    public function isEditor(): bool
    {
        return $this->role === 'editor';
    }

    /**
     * May publish, unpublish or delete official content (yearbooks, events,
     * announcements). Admins always; editors only when an admin allows it.
     */
    public function canPublish(): bool
    {
        return $this->isActive() && ($this->isAdmin() || ($this->isEditor() && $this->can_publish));
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin'  => 'Administrator',
            'editor' => 'Yearbook Editor',
            default  => 'Alumnus',
        };
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret;
    }

    /**
     * End this account's other sessions (database session driver) and make old
     * "remember me" cookies useless. Used after a password change or reset.
     */
    public function signOutOtherSessions(?string $keepSessionId = null): void
    {
        \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))
            ->where('user_id', $this->id)
            ->when($keepSessionId, fn($q) => $q->where('id', '!=', $keepSessionId))
            ->delete();
        $this->setRememberToken(\Illuminate\Support\Str::random(60));
        $this->saveQuietly();
    }

    /**
     * Sign-in bookkeeping (last sign-in, used two-step codes) without touching
     * updated_at: signing in is not a change to the account, and the Alumni
     * list and dashboard would otherwise offer "new updates" after every
     * sign-in (App\Support\PageVersion).
     */
    public function saveSignInDetails(array $attributes): void
    {
        static::withoutTimestamps(fn() => $this->forceFill($attributes)->saveQuietly());
    }

    public function isAlumnus(): bool
    {
        return $this->role === 'alumnus';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}