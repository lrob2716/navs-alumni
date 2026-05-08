<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YearbookRequest extends Model
{
    protected $table = 'yearbook_requests';

    protected $fillable = [
        'alumni_id',
        'batch_year',
        'note',
        'status',
    ];

    public function alumni()
    {
        return $this->belongsTo(Alumni::class, 'alumni_id');
    }
}