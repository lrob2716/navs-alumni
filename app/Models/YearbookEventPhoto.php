<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YearbookEventPhoto extends Model
{
    protected $fillable = ['yearbook_event_id', 'path', 'caption', 'sort'];

    public function event()
    {
        return $this->belongsTo(YearbookEvent::class, 'yearbook_event_id');
    }
}
