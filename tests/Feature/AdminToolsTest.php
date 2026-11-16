<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\Strand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Staff management, alumni import/export/report, account deactivation and
 * the alumni list paging/search.
 */
class AdminToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Strand::firstOrCreate(['code' => 'STEM'], ['name' => 'STEM']);
        Strand::firstOrCreate(['code' => 'ABM'], ['name' => 'ABM']);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'status' => 'active']);
        $this->actingAs($this->admin);
    }

    public function test_admin_adds_an_editor_with_a_temporary_password(): void
    {
        $this->post(route('staff.store'), ['name' => 'Ed Itor', 'email' => 'ED@Example.test', 'role' => 'editor', 'can_publish' => 1])
            ->assertRedirect(route('staff.index'))
            ->assertSessionHas('sticky_code');

        $ed = User::where('email', 'ed@example.test')->first();
        $this->assertSame('editor', $ed->role);
        $this->assertTrue($ed->can_publish);
        $this->assertDatabaseHas('audit_logs', ['action' => 'account.staff_created']);
    }

    public function test_last_admin_cannot_be_demoted_or_deactivate_self(): void
    {
        $this->put(route('staff.update', $this->admin->id), ['role' => 'editor'])->assertSessionHas('error');
        $this->patch(route('staff.toggle', $this->admin->id))->assertSessionHas('error');
        $this->assertSame('admin', $this->admin->fresh()->role);
        $this->assertSame('active', $this->admin->fresh()->status);
    }

    public function test_import_preview_then_confirm(): void
    {
        Alumni::create(['name' => 'Old One', 'email' => 'old@example.test', 'strand' => 'STEM', 'year_graduated' => 2018]);
        $csv = "first_name,last_name,email,strand,year_graduated,section\n"
             . "Juan,Dela Cruz,Juan@Example.test,stem,2019,Rizal\n"     // ok (normalised)
             . "Ana,Reyes,old@example.test,ABM,2019,\n"                 // already on record
             . "Bad,Row,not-an-email,XYZ,1980,\n"                       // three problems
             . "Juan,Copy,juan@example.test,STEM,2019,\n";              // duplicate inside file
        $file = UploadedFile::fake()->createWithContent('grads.csv', $csv);

        $page = $this->post(route('alumni.import.preview'), ['file' => $file])->assertOk();
        $page->assertSee('1 to add')->assertSee('2 skipped')->assertSee('1 with problems');
        $page->assertSee('Unknown strand');

        preg_match('/name="token" value="([^"]+)"/', $page->getContent(), $m);
        $this->post(route('alumni.import.confirm'), ['token' => $m[1]])->assertRedirect(route('alumni.index'));

        $this->assertDatabaseHas('alumni', ['email' => 'juan@example.test', 'strand' => 'STEM', 'year_graduated' => 2019, 'section' => 'Rizal']);
        $this->assertSame(2, Alumni::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'alumni.imported']);
    }

    public function test_imported_graduate_registers_without_approval(): void
    {
        Alumni::create(['name' => 'Juan Dela Cruz', 'email' => 'juan@example.test', 'strand' => 'STEM', 'year_graduated' => 2019]);
        auth()->logout();
        $this->post('/register', [
            'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'email' => 'juan@example.test',
            'password' => 'Passw0rd!2026', 'password_confirmation' => 'Passw0rd!2026', 'strand' => 'STEM', 'year_graduated' => 2019,
            'privacy_consent' => 1, 'age_group' => 'adult',
        ])->assertRedirect(route('alumnus.dashboard'));
    }

    public function test_exports_and_report(): void
    {
        Alumni::create(['name' => 'José Ñiño', 'email' => 'jose@example.test', 'strand' => 'STEM', 'year_graduated' => 2019]);

        $csv = $this->get(route('alumni.export', ['format' => 'csv']))->assertOk();
        $body = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body, 'UTF-8 BOM for Excel');
        $this->assertStringContainsString('Ñiño', $body);

        $xlsx = $this->get(route('alumni.export', ['format' => 'xlsx', 'year' => 2019]))->assertOk();
        $this->assertStringStartsWith('PK', $xlsx->streamedContent(), 'xlsx is a zip file');

        $this->get(route('alumni.report'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_alumni_list_is_paged_and_searchable(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            Alumni::create(['name' => "Grad {$i}", 'email' => "g{$i}@example.test", 'strand' => $i % 2 ? 'STEM' : 'ABM', 'year_graduated' => 2019]);
        }
        $this->get(route('alumni.index'))->assertOk()->assertSee('Showing 1–25 of 30');
        $this->get(route('alumni.index', ['q' => 'Grad 7']))->assertOk()->assertSee('Grad 7')->assertDontSee('Grad 8<');
        $this->get(route('alumni.index', ['strand' => 'ABM']))->assertSee('15 records found');
    }

    public function test_admin_deactivates_and_reactivates_an_alumnus_account(): void
    {
        $u = User::create(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x'), 'role' => 'alumnus', 'status' => 'active']);
        $a = Alumni::create(['name' => 'A', 'email' => 'a@example.test', 'strand' => 'STEM', 'year_graduated' => 2019, 'user_id' => $u->id]);

        $this->patch(route('alumni.account.toggle', $a->id))->assertRedirect();
        $this->assertSame('inactive', $u->fresh()->status);
        $this->patch(route('alumni.account.toggle', $a->id));
        $this->assertSame('active', $u->fresh()->status);
    }
}
