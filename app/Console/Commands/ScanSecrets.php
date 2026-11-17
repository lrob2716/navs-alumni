<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

/**
 * Searches the working tree and the whole Git history for leaked secrets
 * (API keys, private keys, passwords in .env-style lines). Prints where they
 * are, never the full secret. A dedicated tool such as gitleaks is more
 * thorough; this one needs nothing extra installed.
 */
class ScanSecrets extends Command
{
    protected $signature = 'security:scan-secrets {--no-history : Only the current files}';

    protected $description = 'Look for API keys, private keys and passwords in the code and the Git history';

    private const PATTERNS = [
        'Google API key'          => '/AIza[0-9A-Za-z_\-]{35}/',
        'Google Gemini/OAuth key' => '/\bAQ\.[0-9A-Za-z_\-]{30,}/',
        'AWS access key'          => '/\bAKIA[0-9A-Z]{16}\b/',
        'GitHub token'            => '/\bgh[pousr]_[0-9A-Za-z]{36,}\b/',
        'Slack token'             => '/\bxox[baprs]-[0-9A-Za-z\-]{10,}/',
        'Private key'             => '/-----BEGIN (?:RSA |EC |OPENSSH |DSA )?PRIVATE KEY-----/',
        'Laravel APP_KEY'         => '/APP_KEY=base64:[A-Za-z0-9+\/=]{40,}/',
        'Password in env line'    => '/^\+?\s*(?:DB_PASSWORD|MAIL_PASSWORD|BACKUP_PASSWORD|GEMINI_API_KEY|GROQ_API_KEY|AWS_SECRET_ACCESS_KEY)=(?!\s*$)(?!null\b)(?!""|\'\')\S{4,}/m',
    ];

    public function handle(): int
    {
        $hits = [];

        $files = new Process(['git', 'ls-files', '-co', '--exclude-standard'], base_path());
        $files->run();
        foreach (array_filter(explode("\n", $files->getOutput())) as $rel) {
            if (str_starts_with($rel, 'vendor/') || str_starts_with($rel, 'node_modules/') || $rel === '.env.example') continue;
            $path = base_path($rel);
            if (!is_file($path) || filesize($path) > 2 * 1024 * 1024) continue;
            $this->check((string) file_get_contents($path), "file {$rel}", $hits);
        }

        if (!$this->option('no-history')) {
            $log = new Process(['git', 'log', '--all', '-p', '--no-color', '--', '.', ':(exclude)vendor', ':(exclude)node_modules', ':(exclude)*.lock', ':(exclude)package-lock.json', ':(exclude).env.example'], base_path());
            $log->setTimeout(600);
            $log->run();
            $commit = '';
            foreach (explode("\n", $log->getOutput()) as $line) {
                if (str_starts_with($line, 'commit ')) { $commit = substr($line, 7, 10); continue; }
                if ($line === '' || $line[0] !== '+') continue;   // only added lines
                $this->check($line, "history {$commit}", $hits);
            }
        }

        if (!$hits) {
            $this->info('No secrets found in ' . ($this->option('no-history') ? 'the current files.' : 'the current files or the Git history.'));
            return self::SUCCESS;
        }
        $this->table(['What', 'Where', 'Starts with'], array_values(array_unique($hits, SORT_REGULAR)));
        $this->warn('Rotate every secret listed (docs/OPERATIONS.md §5a), then remove it from the code.');
        return self::FAILURE;
    }

    private function check(string $text, string $where, array &$hits): void
    {
        foreach (self::PATTERNS as $what => $re) {
            if (preg_match_all($re, $text, $m)) {
                foreach ($m[0] as $found) {
                    $hits[] = [$what, $where, substr(trim($found, '+ '), 0, 12) . '…'];
                }
            }
        }
    }
}
