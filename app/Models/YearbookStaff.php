<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YearbookStaff extends Model
{
    protected $table = 'yearbook_staffs';

    protected $fillable = ['batch_year', 'name', 'sort'];
}