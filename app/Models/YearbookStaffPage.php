<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YearbookStaffPage extends Model
{
    protected $fillable = [
        'batch_year',
        'poem_text',
        'moderator1_name',
        'moderator2_name',
        'moderator_label',
    ];
}