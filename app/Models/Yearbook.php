<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Yearbook extends Model
{
    protected $table = 'yearbooks';

    protected $fillable = [
        'title',
        'batch_year',
        'strand',
        'file_path',
        'file_name',
        'file_size',
        'downloads',
    ];

    /**
     * Yearbooks an alumnus may open: whole-batch editions of their batch, plus
     * the edition of their own strand (strand editions stay within the strand).
     */
    public function scopeVisibleTo($query, $alumni)
    {
        return $query->where('batch_year', $alumni->year_graduated)
            ->where(fn($q) => $q->whereNull('strand')->orWhere('strand', $alumni->strand));
    }

    public function isVisibleTo($alumni): bool
    {
        return $alumni
            && (int) $this->batch_year === (int) $alumni->year_graduated
            && ($this->strand === null || $this->strand === $alumni->strand);
    }

    public function getFileSizeLabelAttribute(): string
    {
        $kb = $this->file_size / 1024;
        $mb = $kb / 1024;
        return $mb >= 1
            ? round($mb, 1) . ' MB'
            : round($kb, 1) . ' KB';
    }

    public function getColorAttribute(): string
    {
        $colors = ['red', 'blue', 'green', 'purple', 'gold'];
        return $colors[$this->batch_year % count($colors)];
    }
}