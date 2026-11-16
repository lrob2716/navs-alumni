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

    public function isAlumnus(): bool
    {
        return $this->role === 'alumnus';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}