<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use ZipArchive;

/**
 * Checks a backup: every file listed in the manifest is present and matches
 * its SHA-256 checksum, and the SQL dump contains every table. Run after each
 * backup (scheduled) and before relying on one for a restore.
 */
class BackupVerify extends Command
{
    protected $signature = 'backup:verify {file? : Backup zip name; default is the newest}';

    protected $description = 'Verify that a backup zip is complete and readable';

    public function handle(): int
    {
        $dir  = storage_path('app/backups');
        $file = $this->argument('file')
            ? $dir . '/' . basename($this->argument('file'))
            : collect(glob("{$dir}/navs-backup-*.zip"))->sortByDesc(fn($f) => filemtime($f))->first();

        if (!$file || !is_file($file)) {
            $this->error('No backup found. Run: php artisan backup:run');
            return self::FAILURE;
        }

        $zip = new ZipArchive();
        if ($zip->open($file) !== true) {
            return $this->fail_("Cannot open " . basename($file));
        }
        if ($pw = (string) config('app.backup_password', '')) $zip->setPassword($pw);

        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        if (!is_array($manifest) || empty($manifest['files'])) {
            return $this->fail_('The manifest is missing or unreadable.');
        }

        $bad = 0;
        foreach ($manifest['files'] as $entry => $hash) {
            $stream = $zip->getStream($entry);
            if (!$stream) { $bad++; $this->warn("Missing: {$entry}"); continue; }
            $ctx = hash_init('sha256');
            while (!feof($stream)) hash_update($ctx, fread($stream, 1 << 20));
            fclose($stream);
            if (hash_final($ctx) !== $hash) { $bad++; $this->warn("Checksum differs: {$entry}"); }
        }

        $sql = (string) $zip->getFromName('database.sql');
        foreach ($manifest['tables'] ?? [] as $table) {
            if (!str_contains($sql, "CREATE TABLE `{$table}`")) { $bad++; $this->warn("Table missing in SQL: {$table}"); }
        }
        $zip->close();

        if ($bad) {
            return $this->fail_(basename($file) . " has {$bad} problem(s).");
        }

        $this->info(basename($file) . ' is complete: ' . count($manifest['files']) . ' files and ' . count($manifest['tables'] ?? []) . ' tables verified.');
        Log::channel('daily')->info('Backup verified', ['file' => basename($file)]);
        return self::SUCCESS;
    }

    private function fail_(string $message): int
    {
        $this->error($message);
        Log::channel('daily')->error('Backup verification failed: ' . $message);
        return self::FAILURE;
    }
}
