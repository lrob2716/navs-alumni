<?php

namespace App\Console\Commands;

use App\Models\Yearbook;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Moves yearbook PDFs from the public disk (reachable by URL without signing
 * in) to the private disk. Each file is copied, compared byte for byte, and
 * only then removed from the public folder. Safe to run more than once.
 */
class SecureYearbookFiles extends Command
{
    protected $signature = 'yearbooks:secure {--dry-run : Only list what would be moved}';

    protected $description = 'Move published yearbook PDFs from public storage to private storage';

    public function handle(): int
    {
        $public  = Storage::disk('public');
        $private = Storage::disk(Yearbook::DISK);
        $moved = $already = $missing = 0;

        foreach (Yearbook::all() as $yb) {
            if (!$yb->file_path) continue;

            if ($private->exists($yb->file_path)) {
                $already++;
                if (!$this->option('dry-run') && $public->exists($yb->file_path)
                    && hash_file('sha256', $private->path($yb->file_path)) === hash_file('sha256', $public->path($yb->file_path))) {
                    $public->delete($yb->file_path);            // leftover public copy
                }
                continue;
            }
            if (!$public->exists($yb->file_path)) {
                $missing++;
                $this->warn("Missing file for \"{$yb->title}\": {$yb->file_path}");
                continue;
            }

            if ($this->option('dry-run')) {
                $this->line("Would move {$yb->file_path}");
                $moved++;
                continue;
            }

            $private->put($yb->file_path, $public->readStream($yb->file_path));
            if (hash_file('sha256', $private->path($yb->file_path)) !== hash_file('sha256', $public->path($yb->file_path))) {
                $private->delete($yb->file_path);
                $this->error("Copy check failed for {$yb->file_path}; left it where it was.");
                continue;
            }
            $public->delete($yb->file_path);
            $moved++;
            $this->info("Moved {$yb->file_path}");
        }

        $this->line("Done. Moved: {$moved}, already private: {$already}, missing: {$missing}.");
        return self::SUCCESS;
    }
}
