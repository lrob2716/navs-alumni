<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
     * Human-readable file size (e.g. "12.5 MB").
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
     * Cover color class cycled by batch year.
     */
    public function getColorAttribute(): string
    {
        $colors = ['red', 'blue', 'green', 'purple', 'gold'];
        return $colors[$this->batch_year % count($colors)];
    }
}