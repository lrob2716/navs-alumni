<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YearbookContent extends Model
{
    protected $fillable = ['batch_year', 'data'];

    protected $casts = [
        'data' => 'array',
    ];
}
