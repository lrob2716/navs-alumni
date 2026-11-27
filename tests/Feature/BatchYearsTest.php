<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\Strand;
use App\Models\User;
use App\Models\Yearbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Settings → Batch years: the years offered in the Yearbook Editor, chosen by administrators. */
class BatchYearsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();
        Strand::firstOrCreate(['code' => 'STEM'], ['name' => 'STEM']);
        $this->admin  = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'status' => 'active']);
        $this->editor = User::create(['name' => 'Ed', 'email' => 'ed@example.test', 'password' => bcrypt('x'), 'role' => 'editor', 'status' => 'active', 'can_publish' => true]);
        Alumni::create(['name' => 'Grad', 'email' => 'g@example.test', 'strand' => 'STEM', 'year_graduated' => 2019]);
    }

    /** The years in the editor's "Batch year" picker. */
    private function editorYears(User $as): array
    {
        $html = $this->actingAs($as)->get(route('yearbook.index'))->assertOk()->getContent();
        preg_match('~<select id="sharedBatchYear".*?</select>~s', $html, $m);
        preg_match_all('~<option value="(\d{4})">~', $m[0] ?? '', $years);
        return array_map('intval', $years[1]);
    }

    public function test_until_saved_the_list_holds_the_years_already_in_use(): void
    {
        Yearbook::create(['title' => 'Yearbook 2016', 'batch_year' => 2016, 'status' => Yearbook::PUBLISHED, 'file_path' => 'y/a.pdf', 'file_name' => 'a.pdf', 'file_size' => 1]);

        $this->assertSame([2019, 2016], $this->editorYears($this->admin));
        // The long explanation under the picker is gone.
        $this->actingAs($this->admin)->get(route('yearbook.index'))
            ->assertDontSee('Missing a year')->assertDontSee('Only batches with graduates on record');
    }

    public function test_admin_adds_and_removes_years_and_the_editor_follows(): void
    {
        $this->actingAs($this->admin)->post(route('settings.years.add'), ['year' => 2025])
            ->assertRedirect(route('settings.index', ['tab' => 'years']))->assertSessionHas('success');
        $this->assertSame([2025, 2019], $this->editorYears($this->editor));

        // Adding it again changes nothing.
        $this->actingAs($this->admin)->post(route('settings.years.add'), ['year' => 2025])->assertSessionHas('success');
        $this->assertSame([2025, 2019], Setting::batchYears());

        // Removed: no longer offered, even though Batch 2019 alumni exist; the alumni stay.
        $this->delete(route('settings.years.remove', 2019))->assertRedirect(route('settings.index', ['tab' => 'years']));
        $this->assertSame([2025], $this->editorYears($this->admin));
        $this->assertSame(1, Alumni::where('year_graduated', 2019)->count());

        $this->assertSame(2, AuditLog::whereIn('action', ['settings.batch_year_added', 'settings.batch_year_removed'])->count());

        // Every year removed: an empty picker, not the old automatic list.
        $this->delete(route('settings.years.remove', 2025));
        $this->assertSame([], $this->editorYears($this->admin));
        $this->get(route('yearbook.index'))->assertSee('No batch years yet');
    }

    public function test_only_real_years_are_accepted(): void
    {
        Setting::setBatchYears([2019]);
        foreach (['abcd', '19', '1989', (string) (date('Y') + 2), ''] as $bad) {
            $this->actingAs($this->admin)->from(route('settings.index', ['tab' => 'years']))
                ->post(route('settings.years.add'), ['year' => $bad])->assertSessionHasErrors('year');
        }
        $this->assertSame([2019], Setting::batchYears());
    }

    public function test_only_administrators_manage_the_list(): void
    {
        // Sent back to the dashboard ("Only administrators can open that page."), nothing saved.
        $this->actingAs($this->editor)->post(route('settings.years.add'), ['year' => 2025])->assertRedirect(route('dashboard'));
        $this->actingAs($this->editor)->delete(route('settings.years.remove', 2019))->assertRedirect(route('dashboard'));
        $this->assertSame([2019], Setting::batchYears());

        // Editors don't see the tab, and ?tab=years opens their own settings instead.
        $this->actingAs($this->editor)->get(route('settings.index', ['tab' => 'years']))->assertOk()
            ->assertDontSee('id="tab-years"', false);
        $this->actingAs($this->admin)->get(route('settings.index', ['tab' => 'years']))->assertOk()
            ->assertSee('id="tab-years"', false)->assertSee(route('settings.years.add'), false)
            // Sections sits right beside Batch years.
            ->assertSeeInOrder(['data-tab="general"', 'data-tab="years"', 'data-tab="sections"', 'data-tab="assistant"'], false);
    }

    public function test_alumni_type_their_own_year_and_the_admin_sees_it_in_settings(): void
    {
        Setting::setBatchYears([2019]);
        Alumni::create(['name' => 'New', 'email' => 'n1@example.test', 'strand' => 'STEM', 'year_graduated' => 2021]);
        Alumni::create(['name' => 'New2', 'email' => 'n2@example.test', 'strand' => 'STEM', 'year_graduated' => 2021]);

        $html = $this->actingAs($this->admin)->get(route('settings.index', ['tab' => 'years']))->assertOk()->getContent();
        $this->assertStringContainsString('Entered by alumni, not on the list', $html);
        $this->assertMatchesRegularExpression('~by-chip-muted">2021 <small>· 2 alumni</small>~', $html);
        // Not added by itself: the administrator decides.
        $this->assertSame([2019], Setting::batchYears());
        $this->assertSame([2019], $this->editorYears($this->admin));
    }

    public function test_uploaded_pdf_must_be_for_a_listed_year(): void
    {
        Storage::fake('local');
        Setting::setBatchYears([2019]);
        $pdf = fn() => UploadedFile::fake()->create('book.pdf', 20, 'application/pdf');

        $this->actingAs($this->admin)->post(route('yearbook.store'), ['batch_year' => 2018, 'yearbook_file' => $pdf()])
            ->assertSessionHasErrors('batch_year');
        $this->assertSame(0, Yearbook::count());

        $this->post(route('yearbook.store'), ['batch_year' => 2019, 'yearbook_file' => $pdf()])->assertSessionHasNoErrors();
        $this->assertSame(1, Yearbook::where('batch_year', 2019)->count());
    }
}
