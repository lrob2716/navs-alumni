<?php

namespace Tests\Feature;

use App\Models\Strand;
use App\Models\User;
use App\Services\YearbookBuilder;
use App\Support\YearbookRichText;
use App\Support\YearbookText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Formatted message text: highlighted words with their own font, size, colour,
 * bold / italic / underline, and aligned paragraphs (see YearbookRichText).
 */
class RichTextTest extends TestCase
{
    use RefreshDatabase;

    private string $publicDir;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->publicDir = sys_get_temp_dir() . '/navs-test-public-' . uniqid();
        File::ensureDirectoryExists($this->publicDir . '/css/admin');
        File::ensureDirectoryExists($this->publicDir . '/fonts/yearbook');
        File::copy(base_path('public/css/admin/yearbook-pdf.css'), $this->publicDir . '/css/admin/yearbook-pdf.css');
        File::copy(base_path('public/fonts/yearbook/Lobster-Regular.ttf'), $this->publicDir . '/fonts/yearbook/Lobster-Regular.ttf');
        $this->app->usePublicPath($this->publicDir);

        Strand::firstOrCreate(['code' => 'STEM'], ['name' => 'STEM']);
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('Secret-pass-123'), 'role' => 'admin', 'status' => 'active']));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicDir);
        parent::tearDown();
    }

    public function test_only_the_allowed_formatting_is_kept(): void
    {
        $in = '<div data-yb-rich>Dear <strong>graduates</strong>,'
            . '<div data-align="center" onclick="x()"><span data-font="lora" data-color="#9B1C1C" data-size="150" style="position:fixed">Congrats</span>'
            . '<script>alert(1)</script><a href="javascript:alert(1)">link</a><img src=x onerror=alert(1)>'
            . '<span data-font="no-such-font" data-color="red" data-size="999">plain</span></div>'
            . '<div data-align="sideways"><em>end</em> &lt;3</div></div>';

        $out = YearbookRichText::sanitize($in);

        $this->assertSame(
            '<div data-yb-rich>Dear <b>graduates</b>,<div data-align="center"><span data-font="lora" data-color="#9b1c1c" data-size="150">Congrats</span>linkplain</div><div><i>end</i> &lt;3</div></div>',
            $out
        );
        $this->assertSame('Plain text <b>stays</b> as typed', YearbookRichText::sanitize('Plain text <b>stays</b> as typed'));
    }

    public function test_words_alone_and_printed_paragraphs(): void
    {
        $rich = '<div data-yb-rich><div><b>Dear</b> class,</div><div><br></div><div data-align="right">We are <span data-font="lobster" data-size="150">proud</span>.</div></div>';

        $this->assertSame("Dear class,\n\nWe are proud.", YearbookRichText::plain($rich));
        $this->assertSame(['lobster'], YearbookRichText::fontKeys([$rich, 'plain', null]));

        $paragraphs = YearbookRichText::paragraphs($rich);
        $this->assertCount(2, $paragraphs);                    // the empty line is not printed
        $this->assertSame('<b>Dear</b> class,', $paragraphs[0]['html']);
        $this->assertSame('right', $paragraphs[1]['align']);
        $this->assertStringContainsString("font-family: &#039;YB Lobster&#039;", $paragraphs[1]['html']);
        $this->assertStringContainsString('font-size: 150%', $paragraphs[1]['html']);

        // Plain text prints as before: one escaped paragraph per line.
        $this->assertSame([['html' => 'One', 'align' => null], ['html' => 'Two &lt;3', 'align' => null]], YearbookRichText::paragraphs("One\n\nTwo <3"));
    }

    public function test_saving_cleans_formatted_messages_and_keeps_the_faculty_list_plain(): void
    {
        $this->postJson(route('yearbook.content.save'), ['batch_year' => 2019, 'messages' => [
            'principal_message' => '<div data-yb-rich><div><b>Hello</b><script>bad()</script></div></div>',
            'faculty_list'      => '<div data-yb-rich><div><b>SCIENCE</b></div><div>Ms. Cruz</div></div>',
        ]])->assertSuccessful();

        $stored = YearbookText::stored(2019)['messages'];
        $this->assertSame('<div data-yb-rich><div><b>Hello</b></div></div>', $stored['principal_message']);
        $this->assertSame("SCIENCE\nMs. Cruz", $stored['faculty_list']);

        $this->postJson(route('yearbook.content.save'), ['batch_year' => 2019, 'messages' => [
            'mayor_message' => '<div data-yb-rich><div>' . str_repeat('word ', 1300) . '</div></div>',
        ]])->assertStatus(422);
    }

    public function test_a_message_with_formatting_but_no_words_still_counts_as_missing(): void
    {
        $this->postJson(route('yearbook.content.save'), ['batch_year' => 2019, 'messages' => [
            'principal_message' => '<div data-yb-rich><div><b> </b></div></div>',
            'principal_name'    => 'Dr. Santos',
        ]])->assertSuccessful();

        $item = collect(app(YearbookBuilder::class)->checklist(2019, null))->firstWhere('label', "Principal's message");
        $this->assertStringContainsString('message text', $item['detail']);
    }

    public function test_the_printed_page_uses_the_fonts_of_highlighted_words(): void
    {
        $this->postJson(route('yearbook.content.save'), ['batch_year' => 2019, 'messages' => [
            'principal_message' => '<div data-yb-rich><div>We are <span data-font="lobster" data-color="#9b1c1c">proud</span> of you.</div></div>',
        ]])->assertSuccessful();

        $pdf = $this->post(route('yearbook.preview.page'), ['batch_year' => 2019, 'sections' => ['messages']]);
        $pdf->assertSuccessful();
        $this->assertStringContainsString('Lobster-Regular', $pdf->getContent());
    }
}
