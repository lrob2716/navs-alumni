<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Production readiness check, run ON THE LIVE SERVER after each deployment:
 *
 *   php artisan deploy:check          settings, database, files, accounts
 *   php artisan deploy:check --http   also tests the live site from outside
 *
 * Covers the production items of security-audit-checklist.md and
 * docs/DEPLOYMENT.md §5. Exit code 1 when anything FAILS.
 */
class DeployCheck extends Command
{
    protected $signature = 'deploy:check {--http : Also request the live site (HTTPS redirect, headers, hidden files)}';

    protected $description = 'Check that the production settings, accounts and server are safe to go live';

    private array $rows = [];
    private int $fails = 0;
    private int $warns = 0;

    public function handle(): int
    {
        $this->settings();
        $this->database();
        $this->files();
        $this->accounts();
        if ($this->option('http')) $this->live();

        $this->table(['', 'Check', 'Details'], $this->rows);
        $msg = "{$this->fails} failed, {$this->warns} warnings, " . (count($this->rows) - $this->fails - $this->warns) . ' passed.';
        $this->fails ? $this->error($msg) : ($this->warns ? $this->warn($msg) : $this->info($msg));
        if (!$this->option('http')) $this->line('Run again with --http to test the live site from outside.');

        return $this->fails ? self::FAILURE : self::SUCCESS;
    }

    private function add(string $level, string $check, string $details = ''): void
    {
        $this->rows[] = [$level, $check, $details];
        if ($level === 'FAIL') $this->fails++;
        if ($level === 'WARN') $this->warns++;
    }

    private function check(bool $ok, string $check, string $details = '', string $levelIfNot = 'FAIL'): void
    {
        $this->add($ok ? 'ok' : $levelIfNot, $check, $ok ? '' : $details);
    }

    private function settings(): void
    {
        $this->check(app()->environment('production'), 'APP_ENV is production', 'APP_ENV=' . app()->environment());
        $this->check(!config('app.debug'), 'APP_DEBUG is off', 'Set APP_DEBUG=false: errors would show code and settings to visitors');
        $key = (string) config('app.key');
        $this->check($key !== '' && strlen(base64_decode(str_replace('base64:', '', $key))) === 32, 'APP_KEY is set (unique per environment)', 'Run php artisan key:generate on this server only');
        $url = (string) config('app.url');
        $this->check(str_starts_with($url, 'https://'), 'APP_URL uses https://', "APP_URL={$url}");
        $level = strtolower((string) config('logging.channels.' . config('logging.default') . '.level', config('logging.channels.daily.level', 'debug')));
        $this->check(!in_array($level, ['debug'], true), 'Log level is not debug', 'Set LOG_LEVEL=warning', 'WARN');
        $this->check((bool) config('session.secure'), 'Session cookie is HTTPS-only', 'Set SESSION_SECURE_COOKIE=true');
        $this->check((bool) config('session.encrypt'), 'Session data is encrypted', 'Set SESSION_ENCRYPT=true', 'WARN');
        $this->check(in_array(config('session.same_site'), ['lax', 'strict'], true), 'Session cookie SameSite is lax/strict', 'SESSION_SAME_SITE=' . config('session.same_site'));
        $this->check((bool) config('app.force_https'), 'Plain HTTP is redirected to HTTPS', 'Remove FORCE_HTTPS=false');
        $this->check((bool) config('app.check_breached_passwords'), 'Breached passwords are refused', 'Set CHECK_BREACHED_PASSWORDS=true', 'WARN');
        $this->check(!filter_var(ini_get('expose_php'), FILTER_VALIDATE_BOOLEAN), 'PHP version is hidden (expose_php=Off)', 'Set expose_php = Off in php.ini', 'WARN');
        $this->check(!class_exists(\PHPUnit\Framework\TestCase::class), 'Development packages are not installed', 'Deploy with composer install --no-dev', 'WARN');
        $this->check(config('app.timezone') === 'Asia/Manila', 'Time zone is Asia/Manila', 'APP_TIMEZONE=' . config('app.timezone'), 'WARN');
    }

    private function database(): void
    {
        $conn = config('database.connections.' . config('database.default'));
        try {
            DB::connection()->getPdo();
            $this->add('ok', 'Database connection works');
        } catch (\Throwable $e) {
            $this->add('FAIL', 'Database connection works', mb_substr($e->getMessage(), 0, 120));
            return;
        }
        $this->check(($conn['username'] ?? '') !== 'root', 'App does not use the database root user', 'Create a user with rights only on this database');
        $this->check(strlen((string) ($conn['password'] ?? '')) >= 16, 'Database password is long (16+ characters)', 'Use a long random password', 'WARN');
        $protected = array_map('trim', explode(',', (string) config('app.mask_protected_databases')));
        $this->check(in_array($conn['database'] ?? '', $protected, true), 'data:mask can never run on this database', 'Add ' . ($conn['database'] ?? '?') . ' to MASK_PROTECTED_DATABASES');
        try {
            $pending = collect(app('migrator')->getMigrationFiles(database_path('migrations')))->keys()
                ->diff(app('migrator')->getRepository()->getRan());
            $this->check($pending->isEmpty(), 'All migrations have run', $pending->count() . ' pending: php artisan migrate --force');
        } catch (\Throwable $e) {
            $this->add('WARN', 'All migrations have run', 'Could not check');
        }
    }

    private function files(): void
    {
        foreach (['storage', 'bootstrap/cache'] as $dir) {
            $this->check(is_writable(base_path($dir)), "{$dir} is writable", 'Give the web user write access');
        }
        $this->check(is_dir(public_path('storage')) || @readlink(public_path('storage')) !== false, 'Public storage link exists', 'php artisan storage:link');
        $this->check(!is_writable(base_path('app')) && !is_writable(base_path('routes')),
            'Code folders are read-only for the web user', 'Only storage/ and bootstrap/cache/ should be writable', 'WARN');

        $password = (string) config('app.backup_password');
        $this->check(strlen($password) >= 12, 'Backups are encrypted (BACKUP_PASSWORD, 12+ characters)', 'Set BACKUP_PASSWORD and keep it in the password manager');
        $disk = (string) config('app.backup_offsite_disk');
        if ($disk === '') {
            $this->add('FAIL', 'Off-site backup copy configured', 'Set BACKUP_OFFSITE_DISK (docs/OPERATIONS.md §2.3)');
        } elseif (str_contains((string) config("filesystems.disks.{$disk}.root"), 'offsite-not-configured')) {
            $this->add('FAIL', 'Off-site backup copy configured', 'Set BACKUP_OFFSITE_PATH to the network drive / NAS folder');
        } else {
            try {
                $probe = 'navs-backups/.deploy-check-' . uniqid();
                Storage::disk($disk)->put($probe, 'ok');
                Storage::disk($disk)->delete($probe);
                $this->add('ok', "Off-site backup disk \"{$disk}\" is writable");
            } catch (\Throwable $e) {
                $this->add('FAIL', "Off-site backup disk \"{$disk}\" is writable", mb_substr($e->getMessage(), 0, 120));
            }
        }
        $latest = collect(glob(storage_path('app/backups/navs-backup-*.zip')) ?: [])->sortDesc()->first();
        $this->check($latest && filemtime($latest) > now()->subDays(2)->getTimestamp(), 'A backup was made in the last 2 days', 'Run php artisan backup:run and check the scheduler (cron) is set up', 'WARN');
        $this->check(is_file(FileIntegrity::manifestPath()), 'Code fingerprints recorded', 'Run php artisan security:file-integrity --record after deploying', 'WARN');
    }

    private function accounts(): void
    {
        try {
            $test = User::where(fn($q) => $q->where('email', 'like', '%@example.%')->orWhere('email', 'like', '%@test.%')
                ->orWhere('email', 'like', 'uitest%')->orWhere('email', 'like', '%.test'))->pluck('email');
            $this->check($test->isEmpty(), 'No test accounts', $test->take(5)->implode(', '));

            $initial = (string) (env('ADMIN_INITIAL_PASSWORD') ?: getenv('ADMIN_INITIAL_PASSWORD'));
            $stillInitial = $initial !== '' && User::where('role', 'admin')->get()->contains(fn($u) => Hash::check($initial, $u->password));
            $this->check(!$stillInitial, 'First admin password was changed', 'Sign in, change it in Settings, then remove ADMIN_INITIAL_PASSWORD');

            $admins = User::where('role', 'admin')->where('status', 'active')->get();
            $without = $admins->reject->hasTwoFactor()->pluck('email');
            $this->check($admins->isNotEmpty(), 'At least one active administrator', 'php artisan db:seed --force');
            $this->check($without->isEmpty(), 'Every administrator uses two-step sign-in', 'Not yet: ' . $without->take(5)->implode(', '), 'WARN');
        } catch (\Throwable $e) {
            $this->add('WARN', 'Account checks', 'Could not check: ' . mb_substr($e->getMessage(), 0, 100));
        }
    }

    private function live(): void
    {
        $url  = rtrim((string) config('app.url'), '/');
        $host = parse_url($url, PHP_URL_HOST);
        $http = Http::timeout(15)->withoutRedirecting();
        try {
            $r = $http->get('http://' . $host . '/login');
            $this->check(in_array($r->status(), [301, 302, 307, 308], true) && str_starts_with((string) $r->header('Location'), 'https://'),
                'http:// redirects to https://', 'HTTP ' . $r->status());

            $r = $http->get($url . '/login');
            $this->check($r->status() === 200, 'Site answers over HTTPS', 'HTTP ' . $r->status());
            $this->check(str_contains((string) $r->header('Strict-Transport-Security'), 'max-age'), 'HSTS header sent', 'Missing Strict-Transport-Security');
            $this->check($r->header('X-Powered-By') === '', 'X-Powered-By header hidden', $r->header('X-Powered-By'), 'WARN');
            $this->check(!preg_match('/\d/', (string) $r->header('Server')), 'Server header shows no version', $r->header('Server'), 'WARN');
            $this->check(str_contains((string) $r->header('Content-Security-Policy'), 'default-src'), 'Content-Security-Policy sent', '');
            $cookie = implode(' ', (array) ($r->headers()['Set-Cookie'] ?? []));
            $this->check($cookie === '' || (stripos($cookie, 'secure') !== false && stripos($cookie, 'httponly') !== false), 'Cookies are Secure and HttpOnly', mb_substr($cookie, 0, 100));

            foreach (['/.env', '/.git/config', '/composer.json', '/storage/logs/laravel.log', '/phpmyadmin/', '/adminer.php', '/vendor/autoload.php'] as $path) {
                $s = $http->get($url . $path)->status();
                $this->check(in_array($s, [403, 404], true), "{$path} is not reachable", "HTTP {$s}");
            }

            $r = $http->get($url . '/this-page-does-not-exist-' . uniqid());
            $this->check($r->status() === 404 && !preg_match('/vendor[\\\\\/]laravel|Stack trace|\.php:\d+/i', $r->body()), 'Error pages show no code or file paths', 'HTTP ' . $r->status());

            $r = $http->withHeaders(['Host' => 'evil.example'])->get($url . '/login');
            $this->check($r->status() >= 400 || !str_contains($r->body(), 'evil.example'), 'Forged Host header is refused', 'HTTP ' . $r->status());
        } catch (\Throwable $e) {
            $this->add('FAIL', 'Live site reachable', mb_substr($e->getMessage(), 0, 120));
        }
    }
}
