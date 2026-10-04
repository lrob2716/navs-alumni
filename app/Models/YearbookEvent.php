<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YearbookEvent extends Model
{
    protected $fillable = ['batch_year', 'title', 'event_date', 'description', 'sort'];

    protected $casts = [
        'event_date' => 'date',
    ];

    public function photos()
    {
        return $this->hasMany(YearbookEventPhoto::class)->orderBy('sort')->orderBy('id');
    }
}
