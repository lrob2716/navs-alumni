<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YearbookProgramme extends Model
{
    protected $fillable = ['batch_year', 'presenters', 'extras', 'honors'];

    protected $casts = [
        'presenters' => 'array',
        'extras'     => 'array',
        'honors'     => 'array',
    ];
}