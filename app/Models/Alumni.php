<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Alumni extends Model
{
    protected $table = 'alumni';

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'strand',
        'section',
        'year_graduated',
        'achievements',
        'photo',
        'show_photo_to_batch',
        'motto',
        'birthdate',
        'address',
        'parent_guardian',
        'ambition',
    ];

    protected $casts = [
        'birthdate' => 'date',
        'show_photo_to_batch' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo
            ? asset('storage/' . $this->photo)
            : null;
    }

    public function getInitialsAttribute(): string
    {
        $words = explode(' ', trim($this->name));
        return strtoupper(
            collect($words)->map(fn($w) => substr($w, 0, 1))->take(2)->implode('')
        );
    }
}