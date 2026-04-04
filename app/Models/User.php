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
        'role',     // 'admin' | 'alumnus'
        'status',   // 'active' | 'pending'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    /* ── Relationships ── */

    public function alumni()
    {
        return $this->hasOne(Alumni::class);
    }

    /* ── Helpers ── */

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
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