<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Strand;
use App\Models\User;
use App\Models\Yearbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Access control on routes and files, security headers, and account states.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Strand::firstOrCreate(['code' => 'STEM'], ['name' => 'STEM']);
        Storage::fake('local');
        Storage::fake('public');
    }

    private function make(string $role, array $extra = []): User
    {
        static $n = 0;
        $n++;
        return User::create(array_merge([
            'name' => ucfirst($role) . " {$n}", 'email' => "{$role}{$n}@example.test",
            'password' => bcrypt('Passw0rd!'), 'role' => $role, 'status' => 'active',
        ], $extra));
    }

    private function alumnusWithRecord(int $year = 2019): array
    {
        $user = $this->make('alumnus');
        $alumni = Alumni::create(['name' => $user->name, 'email' => $user->email, 'strand' => 'STEM', 'year_graduated' => $year, 'user_id' => $user->id]);
        return [$user, $alumni];
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        foreach (['/dashboard', '/alumni', '/staff', '/activity', '/alumnus/dashboard', '/yearbook'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_alumni_cannot_open_staff_pages(): void
    {
        [$user] = $this->alumnusWithRecord();
        $this->actingAs($user);
        foreach (['/dashboard', '/alumni', '/staff', '/yearbook', '/settings', '/activity'] as $url) {
            $this->get($url)->assertRedirect(route('alumnus.dashboard'));
        }
    }

    public function test_editors_reach_editor_pages_but_not_admin_pages(): void
    {
        $editor = $this->make('editor');
        $this->actingAs($editor);

        foreach (['/dashboard', '/yearbook', '/events', '/announcements', '/settings'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['/alumni', '/pending', '/staff', '/activity', '/strands', '/chat'] as $url) {
            $this->get($url)->assertRedirect(route('dashboard'));
        }
        $this->getJson('/alumni/export')->assertForbidden();
    }

    public function test_editor_without_permission_cannot_publish_or_delete(): void
    {
        $editor = $this->make('editor');
        $yb = Yearbook::create(['title' => 'Yearbook 2019', 'batch_year' => 2019, 'file_path' => 'yearbooks/a.pdf', 'file_name' => 'a.pdf', 'file_size' => 1, 'status' => 'published']);

        $this->actingAs($editor)->patchJson(route('yearbook.status', $yb->id))->assertForbidden();
        $this->actingAs($editor)->deleteJson(route('yearbook.destroy', $yb->id))->assertForbidden();
        $this->assertSame('published', $yb->fresh()->status);

        $editor->update(['can_publish' => true]);
        $this->actingAs($editor->fresh())->patch(route('yearbook.status', $yb->id))->assertRedirect();
        $this->assertSame('unpublished', $yb->fresh()->status);
    }

    public function test_editor_announcement_without_permission_stays_draft(): void
    {
        $editor = $this->make('editor');
        $this->actingAs($editor)->post(route('announcements.store'), [
            'title' => 'Homecoming', 'category' => 'Event', 'content' => 'Soon', 'status' => 'published',
        ])->assertRedirect();
        $this->assertDatabaseHas('announcements', ['title' => 'Homecoming', 'status' => 'draft']);
    }

    public function test_yearbook_pdf_is_private_and_checked(): void
    {
        Storage::disk('local')->put('yearbooks/y.pdf', '%PDF-1.4 test');
        $yb = Yearbook::create(['title' => 'Yearbook 2019', 'batch_year' => 2019, 'file_path' => 'yearbooks/y.pdf', 'file_name' => 'y.pdf', 'file_size' => 12, 'status' => 'published']);

        $this->assertFalse(Storage::disk('public')->exists('yearbooks/y.pdf'), 'not reachable as a public file');

        [$mine] = $this->alumnusWithRecord(2019);
        $this->actingAs($mine)->get(route('alumnus.yearbook.view', $yb->id))->assertOk();

        [$other] = $this->alumnusWithRecord(2020);
        $this->actingAs($other)->get(route('alumnus.yearbook.view', $yb->id))->assertForbidden();
    }

    public function test_chat_attachment_only_for_owner_and_admin(): void
    {
        [$owner, $alumni] = $this->alumnusWithRecord();
        [$stranger] = $this->alumnusWithRecord();
        Storage::disk('local')->put('chat_attachments/p.jpg', 'img');
        $c = Conversation::create(['alumni_id' => $alumni->id, 'status' => 'open']);
        $m = Message::create(['conversation_id' => $c->id, 'sender_id' => $owner->id, 'sender_role' => 'alumnus', 'body' => '', 'attachment_path' => 'chat_attachments/p.jpg', 'attachment_name' => 'p.jpg']);

        $this->actingAs($owner)->get(route('chat.attachment', $m->id))->assertOk();
        $this->actingAs($this->make('admin'))->get(route('chat.attachment', $m->id))->assertOk();
        $this->actingAs($stranger)->get(route('chat.attachment', $m->id))->assertForbidden();
        $this->actingAs($this->make('editor'))->get(route('chat.attachment', $m->id))->assertForbidden();
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("object-src 'none'", $this->get('/')->headers->get('Content-Security-Policy'));
    }

    public function test_deactivated_account_cannot_sign_in(): void
    {
        [$user] = $this->alumnusWithRecord();
        $user->update(['status' => 'inactive']);

        $this->post('/login', ['email' => $user->email, 'password' => 'Passw0rd!'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_account_is_signed_out_on_next_request(): void
    {
        [$user] = $this->alumnusWithRecord();
        $this->actingAs($user);
        $user->update(['status' => 'inactive']);

        $this->get('/alumnus/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_email_is_case_insensitive(): void
    {
        [$user] = $this->alumnusWithRecord();
        $this->post('/login', ['email' => '  ' . strtoupper($user->email) . ' ', 'password' => 'Passw0rd!'])
            ->assertRedirect(route('alumnus.dashboard'));
    }

    public function test_friendly_error_pages(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('find that page')->assertSee('Go to the home page');
    }
}
