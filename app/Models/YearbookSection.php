<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YearbookSection extends Model
{
    protected $fillable = [
        'batch_year',
        'strand',
        'name',
        'adviser_name',
        'adviser_title',
        'adviser_message',
        'sort',
    ];
}