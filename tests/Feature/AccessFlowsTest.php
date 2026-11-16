<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\AuditLog;
use App\Models\Strand;
use App\Models\User;
use App\Models\Yearbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The flows that decide who sees what: account approval, unpublishing a
 * yearbook, strand editions, and the activity log that records them.
 */
class AccessFlowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Strand::firstOrCreate(['code' => 'STEM'], ['name' => 'Science, Technology, Engineering and Mathematics']);
        Strand::firstOrCreate(['code' => 'ABM'], ['name' => 'Accountancy, Business and Management']);
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('secret123'), 'role' => 'admin', 'status' => 'active']);
    }

    private function registration(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Ana', 'last_name' => 'Cruz', 'email' => 'ana@example.test',
            'password' => 'Passw0rd!2026', 'password_confirmation' => 'Passw0rd!2026',
            'strand' => 'STEM', 'year_graduated' => 2019,
            'privacy_consent' => 1,
            'age_group' => 'adult',
        ], $overrides);
    }

    public function test_unknown_registration_waits_for_approval_and_cannot_sign_in(): void
    {
        $this->post('/register', $this->registration())->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame('pending', User::where('email', 'ana@example.test')->value('status'));

        $this->post('/login', ['email' => 'ana@example.test', 'password' => 'Passw0rd!2026'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'account.requested']);
    }

    public function test_email_on_school_record_signs_in_straight_away_with_school_values(): void
    {
        Alumni::create(['name' => 'Ana Cruz', 'email' => 'ana@example.test', 'strand' => 'STEM', 'year_graduated' => 2019]);

        $this->post('/register', $this->registration(['strand' => 'ABM', 'year_graduated' => 2020]))
            ->assertRedirect(route('alumnus.dashboard'));

        $this->assertAuthenticated();
        $alumni = Alumni::where('email', 'ana@example.test')->first();
        $this->assertSame(['STEM', 2019], [$alumni->strand, (int) $alumni->year_graduated]);
    }

    public function test_admin_approval_lets_the_alumnus_in_and_is_logged(): void
    {
        $this->post('/register', $this->registration());
        $user = User::where('email', 'ana@example.test')->first();

        $this->actingAs($this->admin())->patch(route('accounts.approve', $user->id))->assertRedirect();
        $this->assertSame('active', $user->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'account.approved', 'entity_id' => $user->id]);

        auth()->logout();
        $this->post('/login', ['email' => 'ana@example.test', 'password' => 'Passw0rd!2026'])
            ->assertRedirect(route('alumnus.dashboard'));
    }

    public function test_unpublished_and_other_strand_yearbooks_are_hidden_from_alumni(): void
    {
        $user   = User::create(['name' => 'Ben', 'email' => 'ben@example.test', 'password' => bcrypt('x'), 'role' => 'alumnus', 'status' => 'active']);
        $alumni = Alumni::create(['name' => 'Ben', 'email' => 'ben@example.test', 'strand' => 'ABM', 'year_graduated' => 2019, 'user_id' => $user->id]);

        $whole = Yearbook::create(['title' => 'Yearbook 2019', 'batch_year' => 2019, 'file_path' => 'yearbooks/a.pdf', 'file_name' => 'a.pdf', 'file_size' => 1, 'status' => 'published']);
        $stem  = Yearbook::create(['title' => 'Yearbook 2019 – STEM', 'batch_year' => 2019, 'strand' => 'STEM', 'file_path' => 'yearbooks/b.pdf', 'file_name' => 'b.pdf', 'file_size' => 1, 'status' => 'published']);

        $this->assertTrue($whole->isVisibleTo($alumni));
        $this->assertFalse($stem->isVisibleTo($alumni), 'a strand edition stays within its strand');

        $this->actingAs($this->admin())->patch(route('yearbook.status', $whole->id))->assertRedirect();
        $this->assertSame('unpublished', $whole->fresh()->status);
        $this->assertFalse($whole->fresh()->isVisibleTo($alumni), 'unpublished is hidden');
        $this->assertSame(0, Yearbook::visibleTo($alumni)->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'yearbook.unpublished']);

        $this->actingAs($user)->get(route('alumnus.yearbook.view', $whole->id))->assertForbidden();
    }

    public function test_activity_log_page_lists_entries(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        AuditLog::record('yearbook.deleted', 'Deleted Yearbook 2001 and its PDF');

        $this->get(route('activity.index'))->assertOk()->assertSee('Deleted Yearbook 2001 and its PDF');
        $this->get(route('activity.index', ['group' => 'account']))->assertOk()->assertDontSee('Deleted Yearbook 2001');
    }
}
