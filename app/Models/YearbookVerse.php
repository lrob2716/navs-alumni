<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YearbookVerse extends Model
{
    protected $table = 'yearbook_verses';

    protected $fillable = [
        'batch_year',
        'left_title',
        'left_text',
        'right_title',
        'right_text',
    ];
}