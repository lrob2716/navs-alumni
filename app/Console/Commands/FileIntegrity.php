<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Detects unexpected changes to the application's code after deployment
 * (a planted web shell, a tampered controller, an edited vendor file).
 *
 *   php artisan security:file-integrity --record   right after each deployment
 *   php artisan security:file-integrity            compare (scheduled daily)
 *
 * The fingerprints (SHA-256 of every code file) are kept in
 * storage/app/private/file-integrity.json. Uploaded files, logs, caches and
 * backups are not code and are left out.
 */
class FileIntegrity extends Command
{
    protected $signature = 'security:file-integrity {--record : Save the current files as the trusted state}';

    protected $description = 'Record or check fingerprints of the code files to spot unexpected changes';

    /** Code locations to watch. */
    public const PATHS = ['app', 'bootstrap/app.php', 'bootstrap/providers.php', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'vendor', 'artisan', 'composer.json', 'composer.lock'];

    /** Not code: user uploads, generated or runtime files. */
    private const EXCLUDE = '#^(public/storage|public/images/yearbook|public/hot)(/|$)|(^|/)\.gitignore$#';

    public static function manifestPath(): string
    {
        return storage_path('app/private/file-integrity.json');
    }

    public function handle(): int
    {
        if (!$this->option('record') && !is_file(self::manifestPath())) {
            $this->warn('Nothing recorded yet. Run: php artisan security:file-integrity --record (right after deploying).');
            return self::FAILURE;
        }

        $current = $this->scan();

        if ($this->option('record')) {
            @mkdir(dirname(self::manifestPath()), 0750, true);
            file_put_contents(self::manifestPath(), json_encode(['recorded_at' => now()->toIso8601String(), 'files' => $current], JSON_UNESCAPED_SLASHES));
            $this->info('Recorded ' . count($current) . ' files as the trusted state.');
            return self::SUCCESS;
        }

        $saved   = json_decode((string) file_get_contents(self::manifestPath()), true) ?: [];
        $trusted = $saved['files'] ?? [];
        $added   = array_keys(array_diff_key($current, $trusted));
        $removed = array_keys(array_diff_key($trusted, $current));
        $changed = array_keys(array_filter($current, fn($hash, $file) => isset($trusted[$file]) && $trusted[$file] !== $hash, ARRAY_FILTER_USE_BOTH));

        if (!$added && !$removed && !$changed) {
            $this->info('All ' . count($current) . ' code files match the state recorded on ' . ($saved['recorded_at'] ?? '?') . '.');
            return self::SUCCESS;
        }

        $rows = [];
        foreach (['Added' => $added, 'Changed' => $changed, 'Removed' => $removed] as $what => $files) {
            foreach (array_slice($files, 0, 50) as $f) $rows[] = [$what, $f];
        }
        $this->table(['What', 'File'], $rows);
        $summary = count($added) . ' added, ' . count($changed) . ' changed, ' . count($removed) . ' removed';
        $this->error("Unexpected file changes: {$summary}. If this was not a deployment, treat it as an incident (docs/OPERATIONS.md §5).");

        Log::channel('daily')->warning('File integrity check found changes', compact('added', 'changed', 'removed'));
        AuditLog::record('system.files_changed', "Unexpected code file changes found ({$summary})", null, [
            'added' => array_slice($added, 0, 20), 'changed' => array_slice($changed, 0, 20), 'removed' => array_slice($removed, 0, 20),
        ]);

        return self::FAILURE;
    }

    /** @return array<string,string> relative path => sha256 */
    private function scan(): array
    {
        $base  = base_path();
        $files = [];
        foreach ((array) (config('app.integrity_paths') ?: self::PATHS) as $path) {
            $full = base_path($path);
            if (is_file($full)) {
                $files[$path] = hash_file('sha256', $full);
                continue;
            }
            if (!is_dir($full)) continue;
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($full, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (!$file->isFile()) continue;
                $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1));
                if (preg_match(self::EXCLUDE, $rel)) continue;
                $files[$rel] = hash_file('sha256', $file->getPathname());
            }
        }
        ksort($files);
        return $files;
    }
}
