<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\Message;
use App\Models\Setting;
use App\Models\Strand;
use App\Models\User;
use App\Models\Yearbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * Minors' protection, the AI switch (cross-border control), scheduled
 * maintenance notices, password length and test-data masking.
 */
class GovernanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Strand::firstOrCreate(['code' => 'STEM'], ['name' => 'STEM']);
    }

    private function form(array $extra = []): array
    {
        return array_merge([
            'first_name' => 'Rica', 'last_name' => 'Lim', 'email' => 'rica@example.test',
            'password' => 'a long enough passphrase', 'password_confirmation' => 'a long enough passphrase',
            'strand' => 'STEM', 'year_graduated' => 2026, 'privacy_consent' => 1, 'age_group' => 'adult',
        ], $extra);
    }

    public function test_minor_needs_guardian_consent_and_photo_is_hidden_by_default(): void
    {
        $this->post('/register', $this->form(['age_group' => 'minor']))
            ->assertSessionHasErrors(['guardian_name', 'guardian_consent']);
        $this->assertDatabaseMissing('users', ['email' => 'rica@example.test']);

        $this->post('/register', $this->form(['age_group' => 'minor', 'guardian_name' => 'Maria Lim', 'guardian_consent' => 1]))
            ->assertRedirect(route('login'));

        $user = User::where('email', 'rica@example.test')->first();
        $this->assertTrue($user->registered_as_minor);
        $this->assertSame('Maria Lim', $user->guardian_name);
        $this->assertNotNull($user->guardian_consent_at);
        $this->assertFalse(Alumni::where('user_id', $user->id)->first()->show_photo_to_batch);
    }

    public function test_hidden_photo_is_left_out_of_the_graduates_list(): void
    {
        $u = User::create(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x'), 'role' => 'alumnus', 'status' => 'active']);
        Alumni::create(['name' => 'A', 'email' => 'a@example.test', 'strand' => 'STEM', 'year_graduated' => 2019, 'user_id' => $u->id]);
        Alumni::create(['name' => 'Hidden Kid', 'email' => 'h@example.test', 'strand' => 'STEM', 'year_graduated' => 2019, 'photo' => 'alumni_photos/h.jpg', 'show_photo_to_batch' => false]);
        Alumni::create(['name' => 'Shown Grad', 'email' => 's@example.test', 'strand' => 'STEM', 'year_graduated' => 2019, 'photo' => 'alumni_photos/s.jpg', 'show_photo_to_batch' => true]);
        Yearbook::create(['title' => 'Yearbook 2019', 'batch_year' => 2019, 'file_path' => 'yearbooks/a.pdf', 'file_name' => 'a.pdf', 'file_size' => 1, 'status' => 'published']);

        $html = $this->actingAs($u)->get(route('alumnus.yearbooks'))->assertOk()->getContent();
        $this->assertStringContainsString('alumni_photos\/s.jpg', $html);
        $this->assertStringNotContainsString('alumni_photos\/h.jpg', $html);
    }

    public function test_short_passwords_are_rejected(): void
    {
        $this->post('/register', $this->form(['password' => 'short1!', 'password_confirmation' => 'short1!']))
            ->assertSessionHasErrors('password');
    }

    public function test_switching_off_ai_keeps_chat_replies_on_the_server(): void
    {
        config(['services.gemini.key' => 'fake-key-that-must-not-be-used']);
        Setting::set('alumni_ai_enabled', '0');
        \Illuminate\Support\Facades\Http::fake(fn() => throw new \RuntimeException('Gemini must not be called'));

        $u = User::create(['name' => 'Ana', 'email' => 'ana@example.test', 'password' => bcrypt('x'), 'role' => 'alumnus', 'status' => 'active']);
        Alumni::create(['name' => 'Ana', 'email' => 'ana@example.test', 'strand' => 'STEM', 'year_graduated' => 2019, 'user_id' => $u->id]);

        $this->actingAs($u)->postJson(route('alumnus.chat.send'), ['body' => 'How do I change my password?'])
            ->assertOk()->assertJsonPath('ai_message.sender_type', 'ai');
        $this->assertStringContainsString('Security', Message::where('sender_type', 'ai')->value('body'));
        $this->get(route('privacy'))->assertSee('automatic AI replies are switched off');
    }

    public function test_maintenance_notice_shows_in_advance_and_disappears_after(): void
    {
        Setting::set('maintenance_starts_at', now()->addDays(2)->format('Y-m-d\TH:i'));
        Setting::set('maintenance_ends_at', now()->addDays(2)->addHours(2)->format('Y-m-d\TH:i'));
        Setting::set('maintenance_message', 'Adding the Batch 2026 yearbook.');
        $this->get('/login')->assertSee('Scheduled maintenance')->assertSee('Adding the Batch 2026 yearbook.');

        Setting::set('maintenance_starts_at', now()->subDays(2)->format('Y-m-d\TH:i'));
        Setting::set('maintenance_ends_at', now()->subDay()->format('Y-m-d\TH:i'));
        $this->get('/login')->assertDontSee('Scheduled maintenance');
    }

    public function test_data_mask_refuses_protected_databases(): void
    {
        config(['app.mask_protected_databases' => config('database.connections.' . config('database.default') . '.database')]);
        $this->assertSame(1, Artisan::call('data:mask', ['--yes' => true]));
    }

    public function test_data_mask_replaces_personal_data_in_a_copy(): void
    {
        config(['app.mask_protected_databases' => 'navs_alumni']);
        $u = User::create(['name' => 'Real Person', 'email' => 'real@person.ph', 'password' => bcrypt('x'), 'role' => 'alumnus', 'status' => 'active']);
        $a = Alumni::create(['name' => 'Real Person', 'email' => 'real@person.ph', 'strand' => 'STEM', 'year_graduated' => 2019, 'user_id' => $u->id, 'address' => 'Culasi']);
        $keep = User::create(['name' => 'Tester', 'email' => 'tester@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'status' => 'active']);

        $this->assertSame(0, Artisan::call('data:mask', ['--yes' => true, '--keep' => 'tester@example.test']));

        $this->assertDatabaseMissing('users', ['email' => 'real@person.ph']);
        $this->assertDatabaseMissing('alumni', ['name' => 'Real Person']);
        $this->assertNull($a->fresh()->address);
        $this->assertSame($u->fresh()->email, $a->fresh()->email, 'account and record stay linked');
        $this->assertSame('tester@example.test', $keep->fresh()->email);
    }
}
