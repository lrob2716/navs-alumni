<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlumnusProfile extends Model
{
    protected $table = 'alumnus_profiles';

    protected $fillable = [
        'alumni_id',
        'first_name',
        'last_name',
        'date_of_birth',
        'gender',
        'strand',
        'year_graduated',
        'student_id',
        'email',
        'mobile',
        'alt_number',
        'address',
        'employment_status',
        'company',
        'position',
        'photo',
    ];

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo
            ? asset('storage/' . $this->photo)
            : null;
    }

    public function alumni()
    {
        return $this->belongsTo(Alumni::class);
    }
}