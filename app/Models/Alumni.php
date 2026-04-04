<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Alumni extends Model
{
    protected $table = 'alumni';

    protected $fillable = [
        'name', 'email', 'strand',
        'year_graduated', 'achievements', 'photo',
    ];

    /**
     * Get the photo URL or null if no photo.
     */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo
            ? asset('storage/' . $this->photo)
            : null;
    }

    /**
     * Get initials from name for avatar fallback.
     */
    public function getInitialsAttribute(): string
    {
        $words = explode(' ', trim($this->name));
        return strtoupper(
            collect($words)->map(fn($w) => substr($w, 0, 1))->take(2)->implode('')
        );
    }
}