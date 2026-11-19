<?php

namespace Tests\Feature;

use App\Console\Commands\FileIntegrity;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Production-only behaviour: HTTPS redirect, secure cookies, code integrity
 * checks, system alerts and the deploy readiness report.
 */
class ProductionTest extends TestCase
{
    use RefreshDatabase;

    private ?string $storageDir = null;

    protected function tearDown(): void
    {
        if ($this->storageDir) File::deleteDirectory($this->storageDir);
        // Trusted hosts are static in Symfony's Request: don't let production's list leak into other tests.
        \Illuminate\Http\Request::setTrustedHosts([]);
        parent::tearDown();
    }

    private function production(): void
    {
        $this->app->detectEnvironment(fn() => 'production');
        config(['app.url' => 'https://alumni.example.test', 'app.force_https' => true]);
    }

    public function test_plain_http_is_redirected_to_the_https_app_url(): void
    {
        $this->production();
        $this->get('http://alumni.example.test/login?x=1')
            ->assertStatus(301)
            ->assertRedirect('https://alumni.example.test/login?x=1');
    }

    public function test_https_behind_a_proxy_is_served_and_health_check_is_not_redirected(): void
    {
        $this->production();
        $this->withHeaders(['X-Forwarded-Proto' => 'https'])->get('http://alumni.example.test/login')->assertOk();
        $this->get('http://alumni.example.test/up')->assertOk();
    }

    public function test_redirect_never_uses_a_forged_host(): void
    {
        $this->production();
        $res = $this->get('http://evil.example/login');
        $this->assertFalse(str_contains((string) $res->headers->get('Location'), 'evil.example'));
    }

    public function test_no_redirect_outside_production(): void
    {
        $this->get('http://localhost/login')->assertOk();
    }

    public function test_session_cookie_defaults_to_secure_and_encrypted_in_production(): void
    {
        $config = require base_path('config/session.php');
        $this->assertFalse((bool) $config['secure']);   // testing environment

        putenv('APP_ENV=production'); $_ENV['APP_ENV'] = 'production'; $_SERVER['APP_ENV'] = 'production';
        putenv('SESSION_SECURE_COOKIE'); unset($_ENV['SESSION_SECURE_COOKIE'], $_SERVER['SESSION_SECURE_COOKIE']);
        putenv('SESSION_ENCRYPT'); unset($_ENV['SESSION_ENCRYPT'], $_SERVER['SESSION_ENCRYPT']);
        try {
            $config = require base_path('config/session.php');
            $this->assertTrue($config['secure']);
            $this->assertTrue($config['encrypt']);
        } finally {
            putenv('APP_ENV=testing'); $_ENV['APP_ENV'] = 'testing'; $_SERVER['APP_ENV'] = 'testing';
        }
    }

    public function test_file_integrity_detects_added_changed_and_removed_files(): void
    {
        $this->storageDir = sys_get_temp_dir() . '/navs-int-' . uniqid();
        File::ensureDirectoryExists($this->storageDir . '/app/private');
        $this->app->useStoragePath($this->storageDir);
        config(['app.integrity_paths' => ['routes', 'lang']]);

        $this->artisan('security:file-integrity')->assertExitCode(1);   // nothing recorded yet
        $this->artisan('security:file-integrity --record')->assertExitCode(0);
        $this->artisan('security:file-integrity')->assertExitCode(0);
        $this->assertSame(0, AuditLog::where('action', 'system.files_changed')->count());

        // Tamper with the saved fingerprints instead of the real files.
        $manifest = json_decode(file_get_contents(FileIntegrity::manifestPath()), true);
        $manifest['files']['routes/web.php'] = str_repeat('0', 64);          // looks changed
        unset($manifest['files']['routes/console.php']);                     // looks added
        $manifest['files']['routes/old-shell.php'] = str_repeat('1', 64);    // looks removed
        file_put_contents(FileIntegrity::manifestPath(), json_encode($manifest));

        $this->artisan('security:file-integrity')
            ->expectsOutputToContain('1 added, 1 changed, 1 removed')
            ->assertExitCode(1);
        $this->assertSame(1, AuditLog::where('action', 'system.files_changed')->count());
    }

    public function test_system_problems_show_in_the_admin_bell(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'status' => 'active']);
        // The item is always in the page (for live updates) but hidden while there is nothing to report.
        $html = $this->actingAs($admin)->get(route('dashboard'))->getContent();
        $this->assertMatchesRegularExpression('/data-live-show="system"\s+hidden/', $html);

        AuditLog::record('system.backup_offsite_failed', 'The off-site backup copy to "offsite-s3" failed');
        $html = $this->actingAs($admin)->get(route('dashboard'))->getContent();
        $this->assertDoesNotMatchRegularExpression('/data-live-show="system"\s+hidden/', $html);
        $this->assertStringContainsString('The off-site backup copy to &quot;offsite-s3&quot; failed', $html);
        $this->assertStringContainsString('System problem', $html);
    }

    public function test_deploy_check_reports_failures_outside_production(): void
    {
        $this->artisan('deploy:check')
            ->expectsOutputToContain('APP_ENV is production')
            ->assertExitCode(1);
    }
}
