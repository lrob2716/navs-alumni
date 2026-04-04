<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// NOTE: This file is Yearbook.php — Alumni.php update is separate
class Yearbook extends Model
{
    protected $table = 'yearbooks';

    protected $fillable = [
        'title',
        'batch_year',
        'file_path',
        'file_name',
        'file_size',
        'downloads',
    ];

    /**
     * Return human-readable file size (e.g. 12.5 MB).
     */
    public function getFileSizeLabelAttribute(): string
    {
        $kb = $this->file_size / 1024;
        $mb = $kb / 1024;
        return $mb >= 1
            ? round($mb, 1) . ' MB'
            : round($kb, 1) . ' KB';
    }

    /**
     * Assign a cover color class based on batch year cycle.
     */
    public function getColorAttribute(): string
    {
        $colors = ['yb-pink', 'yb-green', 'yb-blue', 'yb-orange', 'yb-purple', 'yb-red'];
        return $colors[$this->batch_year % count($colors)];
    }
}