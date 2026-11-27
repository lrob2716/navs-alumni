<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\Announcement;
use App\Models\Strand;
use App\Models\User;
use App\Models\Yearbook;
use App\Models\YearbookRequest;
use App\Support\PageVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The "This page has new updates" bar: page fingerprints and who may read them. */
class LiveRefreshTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();
        Strand::firstOrCreate(['code' => 'STEM'], ['name' => 'STEM']);
        $this->admin  = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'status' => 'active']);
        $this->editor = User::create(['name' => 'Ed', 'email' => 'ed@example.test', 'password' => bcrypt('x'), 'role' => 'editor', 'status' => 'active']);
    }

    private function alumnus(int $year = 2019): array
    {
        $u = User::create(['name' => 'Grad', 'email' => "grad{$year}@example.test", 'password' => bcrypt('x'), 'role' => 'alumnus', 'status' => 'active']);
        $a = Alumni::create(['user_id' => $u->id, 'name' => 'Grad', 'email' => $u->email, 'strand' => 'STEM', 'year_graduated' => $year]);
        return [$u, $a];
    }

    private function version(User $as, string $route, string $scope): string
    {
        return $this->actingAs($as)->getJson(route($route, $scope))->assertOk()->json('version');
    }

    public function test_pending_page_carries_its_version_and_it_changes_when_a_request_arrives(): void
    {
        [, $alumni] = $this->alumnus();

        $page = $this->actingAs($this->admin)->get(route('pending.index'))->assertOk();
        $v1   = $this->version($this->admin, 'admin.page.version', 'pending');
        $page->assertSee('id="pageVersion"', false)->assertSee('data-version="' . $v1 . '"', false);

        // Nothing changed: same answer, so no bar.
        $this->assertSame($v1, $this->version($this->admin, 'admin.page.version', 'pending'));

        // Another admin's work, or a new request: different answer, so the bar appears.
        $r = YearbookRequest::create(['alumni_id' => $alumni->id, 'batch_year' => 2019, 'status' => 'pending']);
        $v2 = $this->version($this->admin, 'admin.page.version', 'pending');
        $this->assertNotSame($v1, $v2);

        $this->travel(2)->seconds();
        $r->update(['status' => 'approved']);
        $this->assertNotSame($v2, $this->version($this->admin, 'admin.page.version', 'pending'));
    }

    public function test_each_scope_is_only_for_the_people_who_see_that_page(): void
    {
        [$alumnusUser] = $this->alumnus();

        // Editors: their own pages yes, administrator pages no.
        $this->actingAs($this->editor)->getJson(route('admin.page.version', 'announcements'))->assertOk();
        $this->actingAs($this->editor)->getJson(route('admin.page.version', 'pending'))->assertNotFound();
        $this->actingAs($this->editor)->getJson(route('admin.page.version', 'alumni'))->assertNotFound();

        // Unknown scopes and alumni scopes on the staff address: nothing.
        $this->actingAs($this->admin)->getJson(route('admin.page.version', 'settings'))->assertNotFound();
        $this->actingAs($this->admin)->getJson(route('admin.page.version', 'alumnus-yearbooks'))->assertNotFound();

        // Alumni: only their own scopes, never the staff address.
        $this->actingAs($alumnusUser)->getJson(route('alumnus.page.version', 'alumnus-yearbooks'))->assertOk();
        $this->actingAs($alumnusUser)->getJson(route('alumnus.page.version', 'pending'))->assertNotFound();
        $this->actingAs($alumnusUser)->getJson(route('admin.page.version', 'dashboard'))->assertForbidden();

        // Guests: sign in first.
        auth()->logout();
        $this->getJson(route('admin.page.version', 'dashboard'))->assertUnauthorized();
    }

    public function test_my_yearbooks_changes_when_their_own_batch_gets_a_yearbook_only(): void
    {
        [$user] = $this->alumnus(2019);
        $v1 = $this->version($user, 'alumnus.page.version', 'alumnus-yearbooks');

        // Another batch's yearbook is not on this alumnus's page.
        Yearbook::create(['title' => 'Yearbook 2020', 'batch_year' => 2020, 'status' => Yearbook::PUBLISHED, 'file_path' => 'y/a.pdf', 'file_name' => 'a.pdf', 'file_size' => 1]);
        $this->assertSame($v1, $this->version($user, 'alumnus.page.version', 'alumnus-yearbooks'));

        // An unpublished one of their batch is not either.
        $own = Yearbook::create(['title' => 'Yearbook 2019', 'batch_year' => 2019, 'status' => Yearbook::UNPUBLISHED, 'file_path' => 'y/b.pdf', 'file_name' => 'b.pdf', 'file_size' => 1]);
        $this->assertSame($v1, $this->version($user, 'alumnus.page.version', 'alumnus-yearbooks'));

        // Published for their batch: the page is out of date.
        $own->update(['status' => Yearbook::PUBLISHED]);
        $this->assertNotSame($v1, $this->version($user, 'alumnus.page.version', 'alumnus-yearbooks'));
    }

    public function test_alumni_announcements_ignore_drafts(): void
    {
        [$user] = $this->alumnus();
        $v1 = $this->version($user, 'alumnus.page.version', 'alumnus-announcements');

        Announcement::create(['title' => 'Draft', 'category' => 'Notice', 'content' => 'x', 'status' => 'draft']);
        $this->assertSame($v1, $this->version($user, 'alumnus.page.version', 'alumnus-announcements'));

        Announcement::create(['title' => 'News', 'category' => 'Notice', 'content' => 'x', 'status' => 'published']);
        $this->assertNotSame($v1, $this->version($user, 'alumnus.page.version', 'alumnus-announcements'));
    }

    public function test_signing_in_and_downloading_are_not_updates(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        \Illuminate\Support\Facades\Storage::disk('local')->put('yearbooks/y.pdf', '%PDF-1.4');
        [$user] = $this->alumnus(2019);
        $user->update(['password' => bcrypt('Passw0rd!')]);
        $yb = Yearbook::create(['title' => 'Yearbook 2019', 'batch_year' => 2019, 'status' => Yearbook::PUBLISHED,
            'file_path' => 'yearbooks/y.pdf', 'file_name' => 'y.pdf', 'file_size' => 8]);
        $this->travel(5)->seconds();

        $admin = ['dashboard' => '', 'alumni' => '', 'pending' => ''];
        foreach ($admin as $scope => $_) $admin[$scope] = $this->version($this->admin, 'admin.page.version', $scope);
        $mine = $this->version($user, 'alumnus.page.version', 'alumnus-yearbooks');
        $stamp = $yb->fresh()->updated_at;
        auth()->logout();

        // An alumnus signs in and downloads the yearbook twice (as alumnus and as admin).
        $this->post('/login', ['email' => $user->email, 'password' => 'Passw0rd!']);
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->get(route('alumnus.yearbook.download', $yb->id))->assertOk();
        $this->actingAs($this->admin)->get(route('yearbook.download', $yb->id))->assertOk();

        $this->assertSame(2, $yb->fresh()->downloads);
        // Still "updated" when it was last changed; this is also when an unpublished
        // edition was hidden, which decides who is told when it comes back.
        $this->assertEquals($stamp, $yb->fresh()->updated_at);
        foreach ($admin as $scope => $v) {
            $this->assertSame($v, $this->version($this->admin, 'admin.page.version', $scope), "$scope bar after a sign-in or download");
        }
        $this->assertSame($mine, $this->version($user, 'alumnus.page.version', 'alumnus-yearbooks'));
    }

    public function test_only_pages_that_list_changing_data_carry_the_marker(): void
    {
        [$user] = $this->alumnus();

        $this->actingAs($this->editor)->get(route('dashboard'))->assertOk()->assertSee('id="pageVersion"', false);
        $this->actingAs($this->admin)->get(route('settings.index'))->assertOk()->assertDontSee('id="pageVersion"', false);
        $this->actingAs($user)->get(route('alumnus.yearbooks'))->assertOk()->assertSee('id="pageVersion"', false);
        $this->actingAs($user)->get(route('alumnus.profile'))->assertOk()->assertDontSee('id="pageVersion"', false);

        // The answer is a short code: no names, emails or counts are sent to the page.
        $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/', PageVersion::compute('dashboard', $this->admin));
    }
}
