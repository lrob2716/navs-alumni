<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Strand;
use App\Models\User;
use App\Models\Yearbook;
use App\Models\YearbookRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Support chat rules (who wrote what, AI quiet while an admin replies, read
 * receipts for the badge, yearbook requests) and privacy consent.
 */
class ChatAndPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Alumni $alumni;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => '']);   // offline fallback replies
        Strand::firstOrCreate(['code' => 'STEM'], ['name' => 'STEM']);
        User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'status' => 'active']);
        $this->user = User::create(['name' => 'Ana Cruz', 'email' => 'ana@example.test', 'password' => bcrypt('x'), 'role' => 'alumnus', 'status' => 'active']);
        $this->alumni = Alumni::create(['name' => 'Ana Cruz', 'email' => 'ana@example.test', 'strand' => 'STEM', 'year_graduated' => 2019, 'user_id' => $this->user->id]);
    }

    public function test_ai_reply_is_labelled_and_request_is_filed_when_no_yearbook(): void
    {
        $res = $this->actingAs($this->user)->postJson(route('alumnus.chat.send'), ['body' => 'Can I get my yearbook?'])->assertOk();

        $res->assertJsonPath('ai_message.sender_type', 'ai')->assertJsonPath('yearbook_requested', true);
        $this->assertSame(1, YearbookRequest::where('alumni_id', $this->alumni->id)->where('batch_year', 2019)->count());
    }

    public function test_no_request_when_the_yearbook_is_already_available(): void
    {
        Yearbook::create(['title' => 'Yearbook 2019', 'batch_year' => 2019, 'file_path' => 'yearbooks/a.pdf', 'file_name' => 'a.pdf', 'file_size' => 1, 'status' => 'published']);

        $res = $this->actingAs($this->user)->postJson(route('alumnus.chat.send'), ['body' => 'where is my yearbook'])->assertOk();
        $this->assertStringContainsString('already available', $res->json('ai_message.body'));
        $this->assertSame(0, YearbookRequest::count());
    }

    public function test_request_button_always_uses_own_batch(): void
    {
        $this->actingAs($this->user)->postJson(route('alumnus.chat.request.yearbook'), ['batch_year' => 2001])->assertOk();
        $this->assertSame(2019, (int) YearbookRequest::value('batch_year'));
    }

    public function test_ai_stays_quiet_while_an_admin_is_replying(): void
    {
        $c = Conversation::create(['alumni_id' => $this->alumni->id, 'status' => 'open']);
        Message::create(['conversation_id' => $c->id, 'sender_id' => 1, 'sender_role' => 'admin', 'body' => 'Hi, this is the office.', 'is_read' => false]);

        $this->actingAs($this->user)->postJson(route('alumnus.chat.send'), ['body' => 'Thank you!'])
            ->assertOk()->assertJsonPath('ai_message', null);
    }

    public function test_opening_the_chat_clears_the_unread_badge(): void
    {
        $c = Conversation::create(['alumni_id' => $this->alumni->id, 'status' => 'open']);
        Message::create(['conversation_id' => $c->id, 'sender_id' => 1, 'sender_role' => 'admin', 'body' => 'Notice', 'is_read' => false]);

        $this->actingAs($this->user)->getJson(route('alumnus.chat.unread'))->assertJsonPath('count', 1);
        $this->actingAs($this->user)->getJson(route('alumnus.chat.get'))->assertOk();
        $this->actingAs($this->user)->getJson(route('alumnus.chat.unread'))->assertJsonPath('count', 0);
    }

    public function test_registration_requires_privacy_consent_and_records_it(): void
    {
        $data = ['first_name' => 'Ben', 'last_name' => 'Uy', 'email' => 'ben@example.test', 'password' => 'Passw0rd!2026',
                 'password_confirmation' => 'Passw0rd!2026', 'strand' => 'STEM', 'year_graduated' => 2019, 'age_group' => 'adult'];

        $this->post('/register', $data)->assertSessionHasErrors('privacy_consent');
        $this->assertDatabaseMissing('users', ['email' => 'ben@example.test']);

        $this->post('/register', $data + ['privacy_consent' => 1])->assertRedirect(route('login'));
        $this->assertNotNull(User::where('email', 'ben@example.test')->value('privacy_consent_at'));
    }

    public function test_privacy_and_terms_pages_are_public(): void
    {
        $this->get(route('privacy'))->assertOk()->assertSee('Data Privacy Act of 2012');
        $this->get(route('terms'))->assertOk()->assertSee('Terms of Use');
    }
}
