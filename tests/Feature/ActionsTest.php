<?php

namespace Tests\Feature;

use App\Models\AdminAiMessage;
use App\Models\Alumni;
use App\Models\Announcement;
use App\Models\Conversation;
use App\Models\Section;
use App\Models\Strand;
use App\Models\User;
use App\Models\Yearbook;
use App\Models\YearbookEvent;
use App\Models\YearbookEventPhoto;
use App\Models\YearbookRequest;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Every button that changes data: each action is run once with realistic
 * input and checked for its effect. Files go to fake disks and a temporary
 * public folder, never the real yearbook pictures.
 */
class ActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private string $publicDir;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->publicDir = sys_get_temp_dir() . '/navs-test-public-' . uniqid();
        File::ensureDirectoryExists($this->publicDir . '/images');
        File::ensureDirectoryExists($this->publicDir . '/css/admin');   // the PDF reads its stylesheet
        File::copy(base_path('public/css/admin/yearbook-pdf.css'), $this->publicDir . '/css/admin/yearbook-pdf.css');
        $this->app->usePublicPath($this->publicDir);

        Strand::firstOrCreate(['code' => 'STEM'], ['name' => 'STEM']);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('Secret-pass-123'), 'role' => 'admin', 'status' => 'active']);
        $this->actingAs($this->admin);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicDir);
        parent::tearDown();
    }

    private function alumnus(string $email = 'grad@example.test'): array
    {
        $user = User::create(['name' => 'Grad One', 'email' => $email, 'password' => bcrypt('x'), 'role' => 'alumnus', 'status' => 'active']);
        $alumni = Alumni::create(['user_id' => $user->id, 'name' => 'Grad One', 'email' => $email, 'strand' => 'STEM', 'section' => 'Rizal', 'year_graduated' => 2019]);
        return [$user, $alumni];
    }

    public function test_yearbook_requests_are_approved_and_rejected_with_a_chat_message(): void
    {
        [, $alumni] = $this->alumnus();
        $a = YearbookRequest::create(['alumni_id' => $alumni->id, 'batch_year' => 2019, 'status' => 'pending']);
        $b = YearbookRequest::create(['alumni_id' => $alumni->id, 'batch_year' => 2018, 'status' => 'pending']);

        $this->patch(route('pending.approve', $a->id))->assertSessionHas('success');
        $this->patch(route('pending.reject', $b->id))->assertSessionHas('success');

        $this->assertSame('approved', $a->fresh()->status);
        $this->assertSame('rejected', $b->fresh()->status);
        $this->assertSame(2, Conversation::where('alumni_id', $alumni->id)->first()->messages()->count());
    }

    public function test_pending_account_is_rejected(): void
    {
        $u = User::create(['name' => 'New', 'email' => 'new@example.test', 'password' => bcrypt('x'), 'role' => 'alumnus', 'status' => 'pending']);
        $this->patch(route('accounts.reject', $u->id))->assertSessionHas('success');
        $this->assertSame('rejected', $u->fresh()->status);
    }

    public function test_announcement_update_and_delete(): void
    {
        $a = Announcement::create(['title' => 'Old', 'category' => 'Notice', 'content' => 'x', 'status' => 'draft']);
        $this->put(route('announcements.update', $a->id), ['title' => 'New title', 'category' => 'Event', 'content' => 'Body', 'status' => 'published'])
            ->assertSessionHasNoErrors();
        $this->assertSame('New title', $a->fresh()->title);
        $this->delete(route('announcements.destroy', $a->id));
        $this->assertNull(Announcement::find($a->id));
    }

    public function test_strand_and_section_management(): void
    {
        $s = Strand::where('code', 'STEM')->first();
        $this->put(route('strands.update', $s->id), ['code' => 'STEM', 'name' => 'Science & Tech'])->assertSessionHasNoErrors();
        $this->assertSame('Science & Tech', $s->fresh()->name);

        $this->postJson(route('sections.store'), ['strand' => 'STEM', 'name' => 'Rizal'])->assertSuccessful();
        $section = Section::where('name', 'Rizal')->firstOrFail();
        $this->deleteJson(route('sections.destroy', $section->id))->assertSuccessful();
        $this->assertNull(Section::find($section->id));

        $empty = Strand::create(['code' => 'ZZTEST', 'name' => 'Unused strand']);
        $this->delete(route('strands.destroy', $empty->id));
        $this->assertNull(Strand::find($empty->id));
    }

    public function test_admin_chat_send_and_toggle(): void
    {
        [, $alumni] = $this->alumnus();
        $c = Conversation::create(['alumni_id' => $alumni->id, 'status' => 'open']);

        $this->postJson(route('admin.chat.send', $c->id), ['body' => 'Hello from the office'])->assertSuccessful();
        $this->assertSame('Hello from the office', $c->messages()->latest('id')->value('body'));

        $before = $c->fresh()->status;
        $this->patch(route('admin.chat.toggle', $c->id))->assertSessionHas('success');
        $this->assertNotSame($before, $c->fresh()->status);
    }

    public function test_ai_assistant_without_a_key_answers_gracefully_and_history_is_managed(): void
    {
        $this->postJson(route('admin.ai.chat'), ['message' => 'How many alumni are there?'])->assertSuccessful();

        $m = AdminAiMessage::create(['user_id' => $this->admin->id, 'role' => 'user', 'content' => 'hi']);
        $this->deleteJson(route('admin.ai.delete', $m->id))->assertSuccessful();
        $this->assertNull(AdminAiMessage::find($m->id));

        AdminAiMessage::create(['user_id' => $this->admin->id, 'role' => 'user', 'content' => 'hi']);
        $this->deleteJson(route('admin.ai.clear'))->assertSuccessful();
        $this->assertSame(0, AdminAiMessage::where('user_id', $this->admin->id)->count());

        $this->patchJson(route('admin.ai.visibility'), ['visible' => false])->assertSuccessful();
    }

    public function test_password_resets_for_alumnus_and_staff(): void
    {
        [$user, $alumni] = $this->alumnus();
        $old = $user->password;
        $this->post(route('alumni.password.reset', $alumni->id))->assertSessionHasNoErrors();
        $this->assertNotSame($old, $user->fresh()->password);

        $ed = User::create(['name' => 'Ed', 'email' => 'ed@example.test', 'password' => bcrypt('x'), 'role' => 'editor', 'status' => 'active']);
        $old = $ed->password;
        $this->post(route('staff.password', $ed->id))->assertSessionHas('sticky_code');
        $this->assertNotSame($old, $ed->fresh()->password);
    }

    public function test_two_factor_full_cycle(): void
    {
        $this->post(route('two-factor.enable'))->assertSessionHasNoErrors();
        $secret = $this->admin->fresh()->two_factor_secret;
        $this->assertNotEmpty($secret);

        $this->post(route('two-factor.confirm'), ['code' => Totp::codeAt($secret, time())])->assertSessionHasNoErrors();
        $this->assertNotNull($this->admin->fresh()->two_factor_confirmed_at);

        $codes = $this->admin->fresh()->two_factor_recovery_codes;
        $this->post(route('two-factor.codes'), ['current_password' => 'Secret-pass-123'])->assertSessionHasNoErrors();
        $this->assertNotEquals($codes, $this->admin->fresh()->two_factor_recovery_codes);

        $this->delete(route('two-factor.disable'), ['current_password' => 'Secret-pass-123'])->assertSessionHasNoErrors();
        $this->assertFalse($this->admin->fresh()->hasTwoFactor());

        $ed = User::create(['name' => 'Ed', 'email' => 'ed@example.test', 'password' => bcrypt('x'), 'role' => 'editor', 'status' => 'active']);
        $ed->forceFill(['two_factor_secret' => Totp::newSecret(), 'two_factor_confirmed_at' => now()])->save();
        $this->post(route('staff.two-factor.reset', $ed->id))->assertSessionHasNoErrors();
        $this->assertFalse($ed->fresh()->hasTwoFactor());
    }

    public function test_live_badge_counts_for_admins_only(): void
    {
        User::create(['name' => 'New', 'email' => 'new@example.test', 'password' => bcrypt('x'), 'role' => 'alumnus', 'status' => 'pending']);
        $this->getJson(route('admin.live.counts'))->assertOk()->assertJson(['pending' => 1, 'chat' => 0, 'security' => null, 'system' => null]);

        $ed = User::create(['name' => 'Ed', 'email' => 'ed@example.test', 'password' => bcrypt('x'), 'role' => 'editor', 'status' => 'active']);
        $this->actingAs($ed)->getJson(route('admin.live.counts'))->assertForbidden();

        auth()->logout();
        $this->get(route('admin.live.counts'))->assertRedirect(route('login'));
    }

    public function test_registering_with_a_taken_email_creates_nothing_and_says_so_honestly(): void
    {
        [$user, $alumni] = $this->alumnus('taken@example.test');
        auth()->logout();
        $this->post(route('register'), [
            'first_name' => 'Other', 'last_name' => 'Person', 'email' => 'taken@example.test',
            'password' => 'A-long-pass-phrase-123', 'password_confirmation' => 'A-long-pass-phrase-123',
            'strand' => 'STEM', 'year_graduated' => 2021, 'age_group' => 'adult', 'privacy_consent' => 1,
        ])->assertRedirect(route('login'))
          ->assertSessionHas('success', fn($m) => str_contains($m, 'nothing new was created') && !str_contains($m, 'Your account was created'));

        $this->assertSame(1, User::where('email', 'taken@example.test')->count());
        $this->assertSame(2019, (int) $alumni->fresh()->year_graduated);   // the existing record is untouched
        $this->assertSame(0, Alumni::where('year_graduated', 2021)->count());
    }

    public function test_yearbook_page_explains_how_to_add_a_missing_batch(): void
    {
        $this->app->usePublicPath(base_path('public'));   // read-only: the page reads its stylesheets' dates
        $this->get(route('yearbook.index'))->assertSee('Only batches with graduates on record are listed')
            ->assertSee(route('alumni.import'));

        $ed = User::create(['name' => 'Ed', 'email' => 'ed@example.test', 'password' => bcrypt('x'), 'role' => 'editor', 'status' => 'active']);
        $this->actingAs($ed)->get(route('yearbook.index'))->assertSee('Ask an administrator')
            ->assertDontSee(route('alumni.import'));
    }

    public function test_deciding_a_request_or_account_twice_changes_nothing(): void
    {
        [, $alumni] = $this->alumnus();
        $r = YearbookRequest::create(['alumni_id' => $alumni->id, 'batch_year' => 2019, 'status' => 'pending']);

        $this->patch(route('pending.approve', $r->id))->assertSessionHas('success');
        // Second click (or a second tab): no change, no second message.
        $this->patch(route('pending.approve', $r->id))->assertSessionHas('error');
        $this->patch(route('pending.reject', $r->id))->assertSessionHas('error');
        $this->assertSame('approved', $r->fresh()->status);
        $this->assertSame(1, Conversation::where('alumni_id', $alumni->id)->first()->messages()->count());

        // A deactivated account is not switched back on from the Pending page.
        $off = User::create(['name' => 'Off', 'email' => 'off@example.test', 'password' => bcrypt('x'), 'role' => 'alumnus', 'status' => 'inactive']);
        $this->patch(route('accounts.approve', $off->id))->assertSessionHas('error');
        $this->patch(route('accounts.reject', $off->id))->assertSessionHas('error');
        $this->assertSame('inactive', $off->fresh()->status);

        // A rejected registration can still be approved later.
        $no = User::create(['name' => 'Later', 'email' => 'later@example.test', 'password' => bcrypt('x'), 'role' => 'alumnus', 'status' => 'rejected']);
        $this->patch(route('accounts.approve', $no->id))->assertSessionHas('success');
        $this->assertSame('active', $no->fresh()->status);
    }

    public function test_editor_without_publishing_cannot_change_a_live_announcement(): void
    {
        $editor = User::create(['name' => 'Ed', 'email' => 'ed@example.test', 'password' => bcrypt('x'), 'role' => 'editor', 'status' => 'active', 'can_publish' => false]);
        $live   = Announcement::create(['title' => 'Live news', 'category' => 'Notice', 'content' => 'Original', 'status' => 'published']);
        $draft  = Announcement::create(['title' => 'Draft news', 'category' => 'Notice', 'content' => 'x', 'status' => 'draft']);

        $this->actingAs($editor);
        $this->put(route('announcements.update', $live->id), ['title' => 'Changed', 'category' => 'Notice', 'content' => 'Changed', 'status' => 'published'])
            ->assertSessionHas('error');
        $this->assertSame('Original', $live->fresh()->content);

        // Drafts stay editable.
        $this->put(route('announcements.update', $draft->id), ['title' => 'Draft v2', 'category' => 'Notice', 'content' => 'y', 'status' => 'draft'])
            ->assertSessionHas('success');
        $this->assertSame('Draft v2', $draft->fresh()->title);

        // The page offers only what they may do: no Edit on the live one, no Delete at all.
        $this->app->usePublicPath(base_path('public'));   // the page reads its stylesheet's date (read only)
        $page = $this->get(route('announcements.index'))->assertOk();
        $page->assertSee('ann-locked', false)->assertDontSee('ann-btn-delete', false);
    }

    public function test_republishing_a_hidden_yearbook_tells_those_who_asked_meanwhile(): void
    {
        [, $approved] = $this->alumnus('approved@example.test');
        [, $pending]  = $this->alumnus('pending@example.test');
        [, $quiet]    = $this->alumnus('quiet@example.test');

        $yb = Yearbook::create(['title' => 'Yearbook 2019', 'batch_year' => 2019, 'status' => Yearbook::UNPUBLISHED,
            'file_path' => 'yearbooks/y.pdf', 'file_name' => 'y.pdf', 'file_size' => 10]);
        Yearbook::where('id', $yb->id)->update(['updated_at' => now()->subHour()]);   // hidden an hour ago

        // Approved while hidden ("you'll get a message when it's published"), and one still waiting.
        YearbookRequest::create(['alumni_id' => $approved->id, 'batch_year' => 2019, 'status' => 'approved']);
        $waiting = YearbookRequest::create(['alumni_id' => $pending->id, 'batch_year' => 2019, 'status' => 'pending']);

        $this->patch(route('yearbook.status', $yb->id))->assertSessionHas('success');

        $this->assertTrue($yb->fresh()->isPublished());
        $this->assertSame('approved', $waiting->fresh()->status);
        $this->assertStringContainsString('is now available', Conversation::where('alumni_id', $approved->id)->first()->messages()->value('body'));
        $this->assertStringContainsString('has just been published', Conversation::where('alumni_id', $pending->id)->first()->messages()->value('body'));
        // The rest of the batch already had it once; they are not messaged again.
        $this->assertNull(Conversation::where('alumni_id', $quiet->id)->first());
    }

    public function test_alumni_record_cannot_take_a_staff_email(): void
    {
        $this->post(route('alumni.store'), ['first_name' => 'A', 'last_name' => 'B', 'email' => 'admin@example.test',
            'strand' => 'STEM', 'year_graduated' => 2021])->assertSessionHasErrors('email');
        $this->post(route('alumni.store'), ['first_name' => 'A', 'last_name' => 'B', 'email' => 'new2021@example.test',
            'strand' => 'STEM', 'year_graduated' => 2021])->assertSessionHasNoErrors();
        $this->assertSame(1, Alumni::where('year_graduated', 2021)->count());
    }

    public function test_ai_assistant_offline_reply_reads_correctly(): void
    {
        [, $alumni] = $this->alumnus();
        YearbookRequest::create(['alumni_id' => $alumni->id, 'batch_year' => 2019, 'status' => 'pending']);

        $this->postJson(route('admin.ai.chat'), ['message' => 'Any pending yearbooks?'])
            ->assertJsonPath('reply', 'There is 1 pending yearbook request awaiting review.');
    }

    public function test_renaming_a_strand_renames_its_yearbook_edition(): void
    {
        $s = Strand::where('code', 'STEM')->first();
        $yb = Yearbook::create(['title' => 'Yearbook 2019 – STEM', 'batch_year' => 2019, 'strand' => 'STEM', 'status' => Yearbook::PUBLISHED,
            'file_path' => 'yearbooks/s.pdf', 'file_name' => 's.pdf', 'file_size' => 10]);

        $this->put(route('strands.update', $s->id), ['code' => 'STEMX', 'name' => 'STEM'])->assertSessionHasNoErrors();

        $this->assertSame('STEMX', $yb->fresh()->strand);
        $this->assertSame('Yearbook 2019 – STEMX', $yb->fresh()->title);
    }

    public function test_logout_ends_the_session(): void
    {
        $this->post(route('logout'))->assertRedirect();
        $this->assertGuest();
    }

    public function test_events_create_update_caption_publish_delete(): void
    {
        $this->post(route('yearbook.events.store'), ['batch_year' => 2019, 'title' => 'Foundation Day', 'event_date' => '2019-03-01', 'description' => 'Fun'])
            ->assertSessionHasNoErrors();
        $e = YearbookEvent::where('title', 'Foundation Day')->firstOrFail();

        $this->put(route('yearbook.events.update', $e->id), ['title' => 'Foundation Week', 'description' => 'More fun'])->assertSessionHasNoErrors();
        $this->assertSame('Foundation Week', $e->fresh()->title);

        $p = YearbookEventPhoto::create(['yearbook_event_id' => $e->id, 'path' => 'events/x.jpg', 'sort' => 1]);
        $this->patch(route('yearbook.events.caption', $p->id), ['caption' => 'The stage'])->assertSessionHasNoErrors();
        $this->assertSame('The stage', $p->fresh()->caption);

        $this->patch(route('yearbook.events.status', $e->id), ['status' => 'published'])->assertSessionHasNoErrors();
        $this->assertSame('published', $e->fresh()->status);

        $this->delete(route('yearbook.events.destroy', $e->id));
        $this->assertNull(YearbookEvent::find($e->id));
    }

    public function test_yearbook_editor_saves(): void
    {
        [, $alumni] = $this->alumnus();
        $y = ['batch_year' => 2019];

        $this->postJson(route('yearbook.programme.save'), $y + ['presenters' => array_fill(0, 24, 'Someone')])->assertSuccessful();
        $this->postJson(route('yearbook.honors.save'), $y + ['honors' => [['name' => 'Ana', 'title' => 'Valedictorian', 'message' => 'Thanks']]])->assertSuccessful();
        $this->postJson(route('yearbook.save.motto'), $y + ['alumni_id' => $alumni->id, 'motto' => 'Dream big', 'section' => 'Rizal'])->assertSuccessful();
        $this->assertSame('Dream big', $alumni->fresh()->motto);
        $this->postJson(route('yearbook.bulk.section'), $y + ['alumni_ids' => [$alumni->id], 'section' => 'Mabini'])->assertSuccessful();
        $this->assertSame('Mabini', $alumni->fresh()->section);
        $this->postJson(route('yearbook.sections.save'), $y + ['sections' => [['strand' => 'STEM', 'name' => 'Mabini', 'adviser_name' => 'Mr. Cruz']]])->assertSuccessful();
        $this->postJson(route('yearbook.staff.save'), $y + ['staff' => [['name' => 'Ms. Reyes', 'title' => 'Adviser']], 'poem_text' => 'A poem'])->assertSuccessful();
        $this->postJson(route('yearbook.verses.save'), $y + ['left_title' => 'Left', 'left_text' => 'Verse'])->assertSuccessful();
        $this->postJson(route('yearbook.content.save'), $y + ['text' => ['cover_title' => 'Batch 2019'], 'style' => ['accent_color' => '#123456', 'font_scale' => 100], 'print_mode' => 'single'])->assertSuccessful();
    }

    public function test_yearbook_photos_upload_swap_delete_stay_in_the_test_folder(): void
    {
        $y = ['batch_year' => 2019];
        $this->post(route('yearbook.photo.upload'), $y + ['type' => 'commencement', 'slot' => 1, 'photo' => UploadedFile::fake()->image('a.jpg', 300, 200)], ['Accept' => 'application/json'])->assertSuccessful();
        $this->post(route('yearbook.photo.upload'), $y + ['type' => 'commencement', 'slot' => 2, 'photo' => UploadedFile::fake()->image('b.png', 300, 200)], ['Accept' => 'application/json'])->assertSuccessful();
        $dir = $this->publicDir . '/images/yearbook';
        $this->assertFileExists("$dir/commencement-photo-2019-1.jpg");
        $this->assertFileExists("$dir/commencement-photo-2019-2.png");

        $this->postJson(route('yearbook.photo.swap'), $y + ['type' => 'commencement', 'a' => 1, 'b' => 2])->assertSuccessful();
        $this->assertFileExists("$dir/commencement-photo-2019-1.png");
        $this->assertFileExists("$dir/commencement-photo-2019-2.jpg");

        $this->postJson(route('yearbook.photo.delete'), $y + ['type' => 'commencement', 'slot' => 1])->assertSuccessful();
        $this->assertFileDoesNotExist("$dir/commencement-photo-2019-1.png");
    }

    public function test_preview_print_generate_and_bulk_delete(): void
    {
        $this->alumnus();
        $y = ['batch_year' => 2019, 'paper_size' => 'a4', 'print_mode' => 'single'];

        $this->post(route('yearbook.preview.page'), $y + ['sections' => ['cover']])->assertSuccessful();
        $this->post(route('yearbook.print'), $y)->assertSuccessful()->assertHeader('Content-Type', 'application/pdf');

        $this->postJson(route('yearbook.generate'), $y)->assertSuccessful()->assertJson(['success' => true]);
        $yb = Yearbook::where('batch_year', 2019)->firstOrFail();
        Storage::disk(Yearbook::DISK)->assertExists($yb->file_path);

        $this->postJson(route('yearbook.bulk.destroy'), ['ids' => [$yb->id]])->assertSuccessful()->assertJson(['deleted' => 1]);
        Storage::disk(Yearbook::DISK)->assertMissing($yb->file_path);
    }
}
