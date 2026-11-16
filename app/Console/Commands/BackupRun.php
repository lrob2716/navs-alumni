<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use ZipArchive;

/**
 * Full backup in one zip: the database (as SQL) plus every uploaded file
 * (yearbook PDFs, photos, chat attachments, yearbook images). A manifest with
 * SHA-256 checksums lets `backup:verify` prove the zip is complete.
 *
 * Kept in storage/app/backups for BACKUP_KEEP_DAYS days (default 30). Copy
 * them off the server too (see docs/OPERATIONS.md). If BACKUP_PASSWORD is set
 * the zip is AES-256 encrypted.
 */
class BackupRun extends Command
{
    protected $signature = 'backup:run {--no-files : Database only}';

    protected $description = 'Back up the database and uploaded files into storage/app/backups';

    /** Folders that hold uploaded or generated files worth keeping. */
    public const FOLDERS = [
        'storage/app/public'    => 'files/storage-public',
        'storage/app/private'   => 'files/storage-private',
        'public/images/yearbook' => 'files/public-images-yearbook',
    ];

    public function handle(): int
    {
        @set_time_limit(0);
        $dir = storage_path('app/backups');
        if (!is_dir($dir)) mkdir($dir, 0750, true);

        $stamp = now()->format('Y-m-d_His');
        $zipPath = "{$dir}/navs-backup-{$stamp}.zip";
        $sqlPath = "{$dir}/.database-{$stamp}.sql";

        $this->info('Dumping the database…');
        $tables = $this->dumpDatabase($sqlPath);

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error('Could not create the backup file.');
            return self::FAILURE;
        }
        $password = (string) config('app.backup_password', '');
        if ($password !== '') $zip->setPassword($password);

        $manifest = ['created_at' => now()->toIso8601String(), 'app' => config('app.name'), 'database' => config('database.connections.' . config('database.default') . '.database'), 'tables' => $tables, 'files' => []];

        $add = function (string $file, string $entry) use ($zip, &$manifest, $password) {
            $zip->addFile($file, $entry);
            if ($password !== '') $zip->setEncryptionName($entry, ZipArchive::EM_AES_256);
            $manifest['files'][$entry] = hash_file('sha256', $file);
        };

        $add($sqlPath, 'database.sql');

        if (!$this->option('no-files')) {
            foreach (self::FOLDERS as $folder => $prefix) {
                $root = base_path($folder);
                if (!is_dir($root)) continue;
                $this->info("Adding {$folder}…");
                $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
                foreach ($it as $file) {
                    if (!$file->isFile() || $file->getFilename() === '.gitignore') continue;
                    $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                    $add($file->getPathname(), "{$prefix}/{$rel}");
                }
            }
        }

        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->close();
        @unlink($sqlPath);

        $size = round(filesize($zipPath) / 1048576, 1);
        $this->info("Backup saved: storage/app/backups/" . basename($zipPath) . " ({$size} MB, " . count($manifest['files']) . " files, " . count($tables) . " tables).");
        Log::channel('daily')->info('Backup created', ['file' => basename($zipPath), 'mb' => $size]);

        $this->prune($dir);
        return self::SUCCESS;
    }

    /** Plain SQL dump through the app's own connection (no mysqldump needed). */
    private function dumpDatabase(string $path): array
    {
        $out = fopen($path, 'w');
        fwrite($out, "-- NAVS Alumni backup " . now()->toDateTimeString() . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        $pdo = DB::connection()->getPdo();
        $tables = array_map(fn($r) => array_values((array) $r)[0], DB::select('SHOW TABLES'));

        foreach ($tables as $table) {
            $create = array_values((array) DB::selectOne("SHOW CREATE TABLE `{$table}`"))[1];
            fwrite($out, "DROP TABLE IF EXISTS `{$table}`;\n{$create};\n\n");

            $offset = 0;
            while (true) {
                $rows = DB::table($table)->offset($offset)->limit(500)->get();
                if ($rows->isEmpty()) break;
                $cols = '`' . implode('`,`', array_keys((array) $rows[0])) . '`';
                $values = $rows->map(fn($r) => '(' . implode(',', array_map(
                    fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values((array) $r))) . ')')->implode(",\n");
                fwrite($out, "INSERT INTO `{$table}` ({$cols}) VALUES\n{$values};\n");
                $offset += 500;
            }
            fwrite($out, "\n");
        }
        fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($out);
        return $tables;
    }

    private function prune(string $dir): void
    {
        $keepDays = max(1, (int) config('app.backup_keep_days', 30));
        foreach (glob("{$dir}/navs-backup-*.zip") as $old) {
            if (filemtime($old) < now()->subDays($keepDays)->getTimestamp()) {
                unlink($old);
                $this->line('Removed old backup ' . basename($old));
            }
        }
    }
}
