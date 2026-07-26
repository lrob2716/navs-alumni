<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YearbookAdviser extends Model
{
    protected $fillable = ['batch_year', 'strand', 'section_label', 'name', 'title', 'message'];
}