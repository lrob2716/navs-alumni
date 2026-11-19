<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Looks for files in public/ that could run on the server or don't belong
 * there (web shells, leftover backups, copied .env files). Run after every
 * deployment and when investigating an incident.
 */
class CheckPublicFolder extends Command
{
    protected $signature = 'security:check-public';

    protected $description = 'Find unexpected executable, backup or secret files under public/';

    private const ALLOWED_PHP = ['index.php'];

    public function handle(): int
    {
        $root = public_path();
        $found = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            $name = strtolower($file->getFilename());
            $ext = strtolower($file->getExtension());

            if (in_array($ext, ['php', 'phtml', 'phar', 'php5', 'php7', 'phps', 'cgi', 'pl', 'py', 'sh', 'asp', 'aspx', 'jsp'], true) && !in_array($rel, self::ALLOWED_PHP, true)) {
                $found[] = ['Runs on the server', $rel];
            } elseif (in_array($ext, ['sql', 'zip', 'bak', 'old', 'tar', 'gz', '7z', 'rar', 'log'], true) || str_ends_with($name, '~')) {
                $found[] = ['Backup or log file', $rel];
            } elseif (str_starts_with($name, '.env') || $name === 'id_rsa' || str_contains($rel, '.git/')) {
                $found[] = ['Secret or repository file', $rel];
            } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'ico'], true) && $this->hidesCode($file->getPathname())) {
                $found[] = ['Image containing PHP code', $rel];
            }
        }

        if (!$found) {
            $this->info('public/ is clean: no unexpected scripts, backups or secrets.');
            return self::SUCCESS;
        }
        $this->table(['Problem', 'File'], $found);
        $this->warn('Check these files. Anything you did not put there must be removed and investigated (docs/OPERATIONS.md §5).');
        // Shows as "System problem" in the administrators' bell (scheduled daily on the server).
        \App\Models\AuditLog::record('system.files_changed', 'Unexpected files found in the public folder (' . count($found) . ')', null, [
            'files' => array_slice(array_column($found, 1), 0, 20),
        ]);
        return self::FAILURE;
    }

    private function hidesCode(string $path): bool
    {
        if (filesize($path) > 20 * 1024 * 1024) return false;
        $head = (string) file_get_contents($path, false, null, 0, 2 * 1024 * 1024);
        // "<?php" is a clear sign. A short "<?=" can appear by chance inside
        // compressed image data, so it only counts together with web-shell code.
        if (stripos($head, '<?php') !== false) return true;
        return (bool) preg_match('/<\?=\s*[\$a-z_]/i', $head)
            && (bool) preg_match('/\b(eval|assert|system|shell_exec|passthru|base64_decode|proc_open|popen)\s*\(|\$_(GET|POST|REQUEST|COOKIE)\b/i', $head);
    }
}
