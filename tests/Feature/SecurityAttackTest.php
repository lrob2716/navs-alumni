<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Strand;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Attack tests from security-audit-checklist.md (Part E). Each test is an
 * attack; it passes when the attack is blocked.
 */
class SecurityAttackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Strand::firstOrCreate(['code' => 'STEM'], ['name' => 'STEM']);
        Strand::firstOrCreate(['code' => 'ABM'], ['name' => 'ABM']);
        Storage::fake('local');
        Storage::fake('public');
    }

    private function user(string $role = 'alumnus', array $extra = []): User
    {
        static $n = 0; $n++;
        $user = User::create(['name' => "User {$n}", 'email' => "u{$n}@example.test", 'password' => bcrypt('a long passphrase'),
            'role' => $role, 'status' => 'active']);
        // Two-step fields are deliberately not mass-assignable; set them the way the app does.
        $user->forceFill($extra)->save();
        return $user->fresh();
    }

    private function alumnus(): array
    {
        $u = $this->user();
        $a = Alumni::create(['name' => $u->name, 'email' => $u->email, 'strand' => 'STEM', 'year_graduated' => 2019, 'user_id' => $u->id]);
        return [$u, $a];
    }

    // ─── E3 Authentication ──────────────────────────────────────────────────

    public function test_two_factor_is_required_and_cannot_be_skipped(): void
    {
        $secret = Totp::newSecret();
        $admin = $this->user('admin', ['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()]);

        $this->post('/login', ['email' => $admin->email, 'password' => 'a long passphrase'])->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');            // skipping the code step

        $this->post(route('two-factor.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $code = Totp::codeAt($secret, time());
        $this->post(route('two-factor.verify'), ['code' => $code])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login', 'entity_id' => $admin->id]);

        // The same code cannot be used again (replay).
        auth()->logout();
        $this->post('/login', ['email' => $admin->email, 'password' => 'a long passphrase']);
        $this->post(route('two-factor.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_two_factor_codes_are_rate_limited_and_recovery_codes_work_once(): void
    {
        $admin = $this->user('admin', ['two_factor_secret' => Totp::newSecret(), 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => ['ABCDE-FGHIJ']]);
        $this->post('/login', ['email' => $admin->email, 'password' => 'a long passphrase']);
        for ($i = 0; $i < 5; $i++) $this->post(route('two-factor.verify'), ['code' => '111111']);
        $this->post(route('two-factor.verify'), ['code' => 'ABCDE-FGHIJ'])->assertSessionHasErrors('code');   // locked even with a good code
        $this->assertGuest();

        RateLimiter::clear('2fa:' . $admin->id);
        $this->post(route('two-factor.verify'), ['code' => 'abcde-fghij'])->assertRedirect();
        $this->assertAuthenticatedAs($admin);
        $this->assertSame([], $admin->fresh()->two_factor_recovery_codes);
    }

    public function test_failed_logins_are_logged_and_one_address_is_limited_across_accounts(): void
    {
        $this->post('/login', ['email' => 'victim@example.test', 'password' => 'wrong']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login_failed']);

        for ($i = 0; $i < 30; $i++) {
            $this->post('/login', ['email' => "spray{$i}@example.test", 'password' => 'Summer2026!']);
        }
        $u = $this->user();
        $this->post('/login', ['email' => $u->email, 'password' => 'a long passphrase'])->assertSessionHasErrors('email');
        $this->assertGuest();   // even the right password waits while the address is locked
    }

    public function test_register_does_not_reveal_existing_emails(): void
    {
        $existing = $this->user();
        $form = fn($email) => ['first_name' => 'Ana', 'last_name' => 'Cruz', 'email' => $email, 'password' => 'a long passphrase',
            'password_confirmation' => 'a long passphrase', 'strand' => 'STEM', 'year_graduated' => 2019, 'privacy_consent' => 1, 'age_group' => 'adult'];

        $taken = $this->post('/register', $form($existing->email));
        $new   = $this->post('/register', $form('brand.new@example.test'));
        $taken->assertRedirect(route('login'))->assertSessionDoesntHaveErrors();
        $this->assertSame(session('success'), $new->getSession()->get('success') ?? session('success'));
        $this->assertSame(1, User::where('email', $existing->email)->count());
    }

    public function test_password_change_ends_other_sessions(): void
    {
        [$u] = $this->alumnus();
        DB::table('sessions')->insert([
            ['id' => 'other-device', 'user_id' => $u->id, 'payload' => '', 'last_activity' => time(), 'ip_address' => null, 'user_agent' => null],
            ['id' => 'someone-else', 'user_id' => $u->id + 99, 'payload' => '', 'last_activity' => time(), 'ip_address' => null, 'user_agent' => null],
        ]);
        $token = $u->remember_token;

        $this->actingAs($u)->put(route('alumnus.password.update'), [
            'current_password' => 'a long passphrase', 'new_password' => 'another long passphrase', 'new_password_confirmation' => 'another long passphrase',
        ])->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
        $this->assertDatabaseHas('sessions', ['id' => 'someone-else']);
        $this->assertNotSame($token, $u->fresh()->remember_token);
        $this->assertDatabaseHas('audit_logs', ['action' => 'account.password_changed']);
    }

    // ─── E2/E4 Sessions and caching ─────────────────────────────────────────

    public function test_signed_in_pages_are_not_cached_and_php_version_hidden(): void
    {
        [$u] = $this->alumnus();
        $res = $this->actingAs($u)->get('/alumnus/dashboard');
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        $this->assertFalse($res->headers->has('X-Powered-By'));
    }

    // ─── E5 Injection ───────────────────────────────────────────────────────

    public function test_exports_neutralise_spreadsheet_formulas(): void
    {
        $admin = $this->user('admin');
        Alumni::create(['name' => '=HYPERLINK("http://evil.test") X', 'email' => 'f@example.test', 'strand' => 'STEM', 'year_graduated' => 2019]);
        $csv = $this->actingAs($admin)->get(route('alumni.export', ['format' => 'csv']))->streamedContent();
        $this->assertStringContainsString("\"'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',"=HYPERLINK', $csv);
    }

    // ─── E6 XSS ─────────────────────────────────────────────────────────────

    public function test_script_in_names_titles_and_search_is_shown_as_text(): void
    {
        $admin = $this->user('admin');
        $payload = '<script>alert(1)</script>';
        Alumni::create(['name' => $payload . '" onmouseover="alert(2)', 'email' => 'x@example.test', 'strand' => 'STEM', 'year_graduated' => 2019]);
        Announcement::create(['title' => $payload, 'category' => 'Event', 'content' => $payload, 'status' => 'published']);

        $html = $this->actingAs($admin)->get(route('alumni.index', ['q' => $payload]))->getContent();
        $this->assertStringNotContainsString($payload, $html);
        $this->assertStringNotContainsString('" onmouseover="alert(2)', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);

        [$u] = $this->alumnus();
        $this->assertStringNotContainsString($payload, $this->actingAs($u)->get(route('alumnus.announcements'))->getContent());
        $this->assertStringNotContainsString($payload, $this->get('/?q=' . urlencode($payload))->getContent());
    }

    // ─── E8 Uploads ─────────────────────────────────────────────────────────

    public function test_dangerous_uploads_are_rejected(): void
    {
        [$u] = $this->alumnus();
        $base = ['first_name' => 'A', 'last_name' => 'B'];

        $php = UploadedFile::fake()->createWithContent('shell.jpg', '<?php system($_GET["c"]); ?>');
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $big = UploadedFile::fake()->image('big.jpg')->size(9000);
        $huge = UploadedFile::fake()->image('huge.png', 9000, 10);
        $phpExt = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');

        foreach ([$php, $svg, $big, $huge, $phpExt] as $file) {
            $this->actingAs($u)->put(route('alumnus.profile.update'), $base + ['photo' => $file])->assertSessionHasErrors('photo');
        }

        // Real image with a double extension: stored under a random .jpg/.png name, never .php
        $ok = UploadedFile::fake()->image('shell.php.jpg', 200, 200);
        $this->actingAs($u)->put(route('alumnus.profile.update'), $base + ['photo' => $ok])->assertSessionHasNoErrors();
        $stored = Alumni::where('user_id', $u->id)->value('photo');
        $this->assertDoesNotMatchRegularExpression('/\.php/i', $stored);
    }

    public function test_chat_photos_lose_their_location_data_and_documents_are_refused(): void
    {
        [$u] = $this->alumnus();
        // A JPEG with an EXIF block carrying a fake GPS marker.
        $img = imagecreatetruecolor(40, 40); ob_start(); imagejpeg($img); $jpeg = ob_get_clean();
        $exif = "Exif\0\0GPS-LOCATION-14.6,121.0";
        $jpeg = substr($jpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpeg, 2);
        $file = UploadedFile::fake()->createWithContent('photo.jpg', $jpeg);

        $this->actingAs($u)->post(route('alumnus.chat.send'), ['attachment' => $file, 'body' => ''])->assertOk();
        $path = \App\Models\Message::whereNotNull('attachment_path')->value('attachment_path');
        $this->assertStringNotContainsString('GPS-LOCATION', Storage::disk('local')->get($path));

        $pdf = UploadedFile::fake()->create('x.pdf', 10, 'application/pdf');
        $this->actingAs($u)->postJson(route('alumnus.chat.send'), ['attachment' => $pdf])->assertStatus(422);
    }

    public function test_zip_bomb_spreadsheets_are_refused(): void
    {
        $admin = $this->user('admin');
        $path = tempnam(sys_get_temp_dir(), 'bomb') . '.xlsx';
        $zip = new \ZipArchive(); $zip->open($path, \ZipArchive::CREATE);
        $zip->addFromString('xl/worksheets/sheet1.xml', str_repeat('0', 60 * 1024 * 1024));
        $zip->close();
        $file = new UploadedFile($path, 'bomb.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($admin)->post(route('alumni.import.preview'), ['file' => $file])->assertSessionHas('error');
        @unlink($path);
    }

    // ─── E9 Business logic / mass assignment ────────────────────────────────

    public function test_extra_fields_cannot_change_role_status_or_locked_details(): void
    {
        [$u, $a] = $this->alumnus();
        $this->actingAs($u)->put(route('alumnus.profile.update'), [
            'first_name' => 'A', 'last_name' => 'B', 'role' => 'admin', 'status' => 'active', 'can_publish' => 1,
            'strand' => 'ABM', 'year_graduated' => 2000, 'email' => 'hijack@example.test', 'user_id' => 1,
        ])->assertRedirect();
        $this->assertSame('alumnus', $u->fresh()->role);
        $this->assertFalse((bool) $u->fresh()->can_publish);
        $this->assertSame(['STEM', 2019, $u->email], [$a->fresh()->strand, (int) $a->fresh()->year_graduated, $a->fresh()->email]);

        auth()->logout();
        $this->post('/register', ['first_name' => 'Z', 'last_name' => 'Y', 'email' => 'z@example.test', 'password' => 'a long passphrase',
            'password_confirmation' => 'a long passphrase', 'strand' => 'STEM', 'year_graduated' => 2019, 'privacy_consent' => 1,
            'age_group' => 'adult', 'role' => 'admin', 'status' => 'active']);
        $this->assertSame(['alumnus', 'pending'], [User::where('email', 'z@example.test')->value('role'), User::where('email', 'z@example.test')->value('status')]);
    }

    public function test_editor_cannot_grant_themselves_admin_or_publish(): void
    {
        $editor = $this->user('editor');
        $this->actingAs($editor)->put(route('staff.update', $editor->id), ['role' => 'admin', 'can_publish' => 1])->assertRedirect(route('dashboard'));
        $this->assertSame('editor', $editor->fresh()->role);
        $this->assertFalse((bool) $editor->fresh()->can_publish);
    }

    // ─── Totp sanity (RFC 6238 test vector) ─────────────────────────────────

    public function test_totp_matches_the_rfc_test_vector(): void
    {
        // RFC 6238, SHA-1 secret "12345678901234567890" at T=59 → 94287082 (last 6 digits: 287082)
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $this->assertSame('287082', Totp::codeAt($secret, 59));
        $this->assertNotNull(Totp::verify($secret, '287082', null, 59));
        $this->assertNull(Totp::verify($secret, '287082', null, 59 + 120));
    }
}
