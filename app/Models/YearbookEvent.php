<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YearbookEvent extends Model
{
    public const CATEGORIES = [
        'school'    => 'School Event',
        'academic'  => 'Academic',
        'sports'    => 'Sports',
        'cultural'  => 'Cultural & Arts',
        'community' => 'Community',
        'religious' => 'Religious',
        'other'     => 'Other',
    ];

    protected $fillable = ['batch_year', 'title', 'category', 'event_date', 'description', 'status', 'published_at', 'sort'];

    protected $casts = [
        'event_date'   => 'date',
        'published_at' => 'datetime',
    ];

    public function photos()
    {
        return $this->hasMany(YearbookEventPhoto::class)->orderBy('sort')->orderBy('id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Uncategorised';
    }
}
