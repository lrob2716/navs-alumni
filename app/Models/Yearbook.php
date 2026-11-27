<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Yearbook extends Model
{
    protected $table = 'yearbooks';

    protected $casts = ['published_at' => 'datetime'];

    /**
     * Yearbook PDFs live on the private disk (storage/app/private), so they can
     * only be opened through the signed-in download routes, which check the
     * batch, strand and publish status. Older files may still sit on the
     * public disk until `php artisan yearbooks:secure` moves them.
     */
    public const DISK = 'local';

    public function fileDisk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        $private = \Illuminate\Support\Facades\Storage::disk(self::DISK);
        if ($this->file_path && !$private->exists($this->file_path)
            && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->file_path)) {
            return \Illuminate\Support\Facades\Storage::disk('public');
        }
        return $private;
    }

    public function fileExists(): bool
    {
        return (bool) $this->file_path && $this->fileDisk()->exists($this->file_path);
    }

    public function absolutePath(): string
    {
        return $this->fileDisk()->path($this->file_path);
    }

    public function deleteFile(): void
    {
        if (!$this->file_path) return;
        \Illuminate\Support\Facades\Storage::disk(self::DISK)->delete($this->file_path);
        \Illuminate\Support\Facades\Storage::disk('public')->delete($this->file_path);
    }

    public const PUBLISHED   = 'published';
    public const UNPUBLISHED = 'unpublished';

    protected $fillable = [
        'title',
        'batch_year',
        'strand',
        'status',
        'published_at',
        'file_path',
        'file_name',
        'file_size',
        'downloads',
    ];

    /**
     * Yearbooks an alumnus may open: whole-batch editions of their batch, plus
     * the edition of their own strand (strand editions stay within the strand).
     */
    /** Editions alumni can see; an unpublished one stays in the admin library only. */
    public function scopePublished($query)
    {
        return $query->where('status', self::PUBLISHED);
    }

    public function isPublished(): bool
    {
        return ($this->status ?? self::PUBLISHED) === self::PUBLISHED;
    }

    public function scopeVisibleTo($query, $alumni)
    {
        return $query->published()->where('batch_year', $alumni->year_graduated)
            ->where(fn($q) => $q->whereNull('strand')->orWhere('strand', $alumni->strand));
    }

    /**
     * Count a download. A download is not an edit, so updated_at is left alone:
     * it is the "updated" date in the library, the moment an edition was
     * unpublished (who to tell when it comes back), and part of the
     * "new updates" check (App\Support\PageVersion).
     */
    public function countDownload(): void
    {
        static::withoutTimestamps(fn() => $this->increment('downloads'));
    }

    public function isVisibleTo($alumni): bool
    {
        return $alumni
            && $this->isPublished()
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