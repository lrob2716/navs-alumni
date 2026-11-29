<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\Alumni;
use App\Models\Yearbook;
use App\Models\YearbookProgramme;
use App\Models\YearbookSection;
use App\Models\YearbookStaff;
use App\Models\YearbookStaffPage;
use App\Models\YearbookVerse;
use App\Services\YearbookBuilder;
use App\Services\YearbookNotifier;
use App\Support\YearbookPhotos;
use App\Support\YearbookRichText;
use App\Support\YearbookText;

class YearbookGeneratorController extends Controller
{
    private const YEAR_RULE = 'required|digits:4|integer|min:1990|max:2099';

    public function __construct(private YearbookBuilder $builder) {}

    // ─── Commencement programme & honor students ──────────────────────────────

    public function getProgramme(Request $request)
    {
        $request->validate(['batch_year' => self::YEAR_RULE]);
        $batchYear = (int) $request->batch_year;

        $photos = [];
        for ($i = 1; $i <= 16; $i++) {
            $photos[$i] = YearbookPhotos::url('commencement', $batchYear, ['slot' => $i]);
        }

        $honorPhotos = [];
        for ($i = 1; $i <= 10; $i++) {
            $honorPhotos[$i] = YearbookPhotos::url('honor', $batchYear, ['slot' => $i]);
        }

        return response()->json([
            'items'        => $this->builder->programme($batchYear),
            'photos'       => $photos,
            'extras'       => $this->builder->extras($batchYear),
            'honors'       => $this->builder->honors($batchYear),
            'honor_photos' => $honorPhotos,
            'title'        => YearbookText::resolved($batchYear)['comm_title'],
        ]);
    }

    public function saveProgramme(Request $request)
    {
        $request->validate([
            'batch_year'         => self::YEAR_RULE,
            'presenters'         => 'required|array|size:24',
            'presenters.*'       => 'nullable|string|max:500',
            'activities'         => 'nullable|array|size:24',
            'activities.*'       => 'nullable|string|max:200',
            'extras'             => 'nullable|array',
            'extras.date_time'   => 'nullable|string|max:120',
            'extras.caption'     => 'nullable|string|max:500',
            'extras.emcee_name'  => 'nullable|string|max:120',
            'extras.emcee_title' => 'nullable|string|max:120',
        ]);

        $programme = YearbookProgramme::firstOrNew(['batch_year' => $request->batch_year]);

        $extras = array_merge(
            YearbookBuilder::defaultExtras(),
            array_map('strval', array_intersect_key($request->input('extras', []), YearbookBuilder::defaultExtras()))
        );
        $extras['activities'] = $request->has('activities')
            ? array_map(fn($a) => (string) $a, $request->activities)
            : ($programme->extras['activities'] ?? []);

        $programme->presenters = array_map(fn($p) => (string) $p, $request->presenters);
        $programme->extras     = $extras;
        $programme->save();

        return response()->json([
            'success' => true,
            'message' => "Commencement data for Batch {$request->batch_year} saved.",
        ]);
    }

    public function saveHonors(Request $request)
    {
        $request->validate([
            'batch_year'       => self::YEAR_RULE,
            'honors'           => 'required|array|max:10',
            'honors.*.name'    => 'nullable|string|max:120',
            'honors.*.title'   => 'nullable|string|max:120',
            'honors.*.message' => 'nullable|string|max:1500',
        ]);

        $programme = YearbookProgramme::firstOrNew(['batch_year' => $request->batch_year]);
        if (!$programme->exists) {
            $programme->presenters = YearbookBuilder::defaultPresenters();
            $programme->extras     = YearbookBuilder::defaultExtras();
        }
        $programme->honors = $request->honors;
        $programme->save();

        return response()->json([
            'success' => true,
            'message' => "Honor students for Batch {$request->batch_year} saved.",
        ]);
    }

    // ─── Graduates (Step 2) ───────────────────────────────────────────────────

    public function getAlumniForBatch(Request $request)
    {
        $request->validate([
            'batch_year' => self::YEAR_RULE,
            'strand'     => 'nullable|string|max:50',
        ]);

        $graduates = Alumni::where('year_graduated', $request->batch_year)
            ->when($request->strand, fn($q) => $q->where('strand', $request->strand))
            ->orderBy('strand')->orderBy('name')
            ->get();

        $portraits = $this->builder->portraitPaths($graduates);

        $mapped = $graduates->map(fn($a) => [
            'id'              => $a->id,
            'name'            => $a->name,
            'strand'          => $a->strand,
            'section'         => $a->section ?? '',
            'photo'           => isset($portraits[$a->id])
                ? asset('storage/' . $portraits[$a->id]) . '?v=' . Storage::disk('public')->lastModified($portraits[$a->id])
                : null,
            'motto'           => $a->motto ?? '',
            'birthdate'       => $a->birthdate ? $a->birthdate->format('Y-m-d') : '',
            'address'         => $a->address ?? '',
            'parent_guardian' => $a->parent_guardian ?? '',
            'ambition'        => $a->ambition ?? '',
        ]);

        return response()->json(['alumni' => $mapped, 'total' => $mapped->count()]);
    }

    public function saveMotto(Request $request)
    {
        $data = $request->validate([
            'alumni_id'       => 'required|integer|exists:alumni,id',
            'motto'           => 'nullable|string|max:200',
            'birthdate'       => 'nullable|date',
            'address'         => 'nullable|string|max:255',
            'parent_guardian' => 'nullable|string|max:255',
            'ambition'        => 'nullable|string|max:255',
            'section'         => 'nullable|string|max:80',
        ]);

        Alumni::findOrFail($data['alumni_id'])->update([
            'motto'           => $data['motto'] ?? null,
            'birthdate'       => ($data['birthdate'] ?? null) ?: null,
            'address'         => $data['address'] ?? null,
            'parent_guardian' => $data['parent_guardian'] ?? null,
            'ambition'        => $data['ambition'] ?? null,
            'section'         => $data['section'] ?? null,
        ]);

        return response()->json(['success' => true]);
    }

    public function bulkAssignSection(Request $request)
    {
        $request->validate([
            'batch_year'   => self::YEAR_RULE,
            'alumni_ids'   => 'required|array|min:1',
            'alumni_ids.*' => 'integer',
            'section'      => 'required|string|max:80',
        ]);

        $updated = Alumni::where('year_graduated', $request->batch_year)
            ->whereIn('id', $request->alumni_ids)
            ->update(['section' => trim($request->section)]);

        return response()->json([
            'success' => true,
            'updated' => $updated,
            'message' => "{$updated} graduate(s) assigned to {$request->section}.",
        ]);
    }

    // ─── Sections (per batch; each carries its own adviser) ───────────────────

    public function getSections(Request $request)
    {
        $request->validate([
            'batch_year' => self::YEAR_RULE,
            'strand'     => 'nullable|string|max:50',
        ]);
        $batchYear = (int) $request->batch_year;

        $sections = YearbookSection::where('batch_year', $batchYear)
            ->when($request->strand, fn($q) => $q->where('strand', $request->strand))
            ->orderBy('strand')->orderBy('sort')->orderBy('name')
            ->get()
            ->map(fn($s) => [
                'strand'          => $s->strand,
                'name'            => $s->name,
                'adviser_name'    => $s->adviser_name    ?? '',
                'adviser_title'   => $s->adviser_title   ?: 'Class Adviser',
                'adviser_message' => $s->adviser_message ?? '',
                'photo'           => YearbookPhotos::url('section_adviser', $batchYear, ['strand' => $s->strand, 'name' => $s->name]),
                'class_photo'     => YearbookPhotos::url('section_class', $batchYear, ['strand' => $s->strand, 'name' => $s->name]),
            ])->all();

        return response()->json(['sections' => $sections]);
    }

    public function saveSections(Request $request)
    {
        $request->validate([
            'batch_year'                 => self::YEAR_RULE,
            'scope_strand'               => 'nullable|string|max:50',
            'sections'                   => 'present|array|max:100',
            'sections.*.strand'          => 'required|string|max:50',
            'sections.*.name'            => 'required|string|max:80',
            'sections.*.adviser_name'    => 'nullable|string|max:120',
            'sections.*.adviser_title'   => 'nullable|string|max:120',
            'sections.*.adviser_message' => 'nullable|string|max:1500',
        ]);

        $batchYear = (int) $request->batch_year;

        $keep = [];
        foreach ($request->sections as $i => $s) {
            $strand = trim($s['strand']);
            $name   = trim($s['name']);
            if ($name === '' || $strand === '') continue;
            $keep[] = $strand . '||' . $name;

            YearbookSection::updateOrCreate(
                ['batch_year' => $batchYear, 'strand' => $strand, 'name' => $name],
                [
                    'adviser_name'    => $s['adviser_name']    ?? '',
                    'adviser_title'   => $s['adviser_title']   ?? '',
                    'adviser_message' => $s['adviser_message'] ?? '',
                    'sort'            => $i,
                ]
            );
        }

        // Remove sections the admin deleted — only within the strand being edited.
        YearbookSection::where('batch_year', $batchYear)
            ->when($request->scope_strand, fn($q) => $q->where('strand', $request->scope_strand))
            ->get()
            ->reject(fn($row) => in_array($row->strand . '||' . $row->name, $keep, true))
            ->each->delete();

        return response()->json([
            'success' => true,
            'message' => "Sections for Batch {$batchYear} saved.",
        ]);
    }

    // ─── Staff page (poem + staff + moderators) ───────────────────────────────

    public function getStaff(Request $request)
    {
        $request->validate(['batch_year' => self::YEAR_RULE]);
        $batchYear = (int) $request->batch_year;

        $page = YearbookStaffPage::where('batch_year', $batchYear)->first();

        return response()->json([
            'staff' => YearbookStaff::where('batch_year', $batchYear)->orderBy('sort')->orderBy('id')->get()
                ->map(fn($s) => [
                    'name'  => $s->name,
                    'photo' => YearbookPhotos::url('staff', $batchYear, ['name' => $s->name]),
                ])->all(),
            'poem_text'        => $page->poem_text        ?? '',
            'moderator1_name'  => $page->moderator1_name  ?? '',
            'moderator2_name'  => $page->moderator2_name  ?? '',
            'moderator_label'  => $page->moderator_label  ?? 'Handumanan Moderators',
            'moderators_photo' => YearbookPhotos::url('moderators', $batchYear),
        ]);
    }

    public function saveStaff(Request $request)
    {
        $request->validate([
            'batch_year'      => self::YEAR_RULE,
            'staff'           => 'present|array|max:50',
            'staff.*.name'    => 'required|string|max:120',
            'poem_text'       => 'nullable|string|max:5000',
            'moderator1_name' => 'nullable|string|max:120',
            'moderator2_name' => 'nullable|string|max:120',
            'moderator_label' => 'nullable|string|max:120',
        ]);

        $batchYear = (int) $request->batch_year;

        $keep = [];
        foreach ($request->staff as $i => $s) {
            $name = trim($s['name']);
            if ($name === '') continue;
            $keep[] = $name;
            YearbookStaff::updateOrCreate(['batch_year' => $batchYear, 'name' => $name], ['sort' => $i]);
        }

        YearbookStaff::where('batch_year', $batchYear)->whereNotIn('name', $keep)->get()
            ->each(function ($row) use ($batchYear) {
                YearbookPhotos::delete(YearbookPhotos::base('staff', $batchYear, ['name' => $row->name]));
                $row->delete();
            });

        YearbookStaffPage::updateOrCreate(
            ['batch_year' => $batchYear],
            [
                'poem_text'       => $request->poem_text       ?? '',
                'moderator1_name' => $request->moderator1_name ?? '',
                'moderator2_name' => $request->moderator2_name ?? '',
                'moderator_label' => $request->moderator_label ?: 'Handumanan Moderators',
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Staff page for Batch {$batchYear} saved.",
        ]);
    }

    // ─── Verses page ──────────────────────────────────────────────────────────

    public function getVerses(Request $request)
    {
        $request->validate(['batch_year' => self::YEAR_RULE]);

        $row = YearbookVerse::where('batch_year', $request->batch_year)->first();

        return response()->json([
            'left_title'  => $row->left_title  ?? '',
            'left_text'   => $row->left_text   ?? '',
            'right_title' => $row->right_title ?? '',
            'right_text'  => $row->right_text  ?? '',
        ]);
    }

    public function saveVerses(Request $request)
    {
        $request->validate([
            'batch_year'  => self::YEAR_RULE,
            'left_title'  => 'nullable|string|max:120',
            'left_text'   => 'nullable|string|max:5000',
            'right_title' => 'nullable|string|max:120',
            'right_text'  => 'nullable|string|max:5000',
        ]);

        YearbookVerse::updateOrCreate(
            ['batch_year' => $request->batch_year],
            [
                'left_title'  => $request->left_title  ?? '',
                'left_text'   => $request->left_text   ?? '',
                'right_title' => $request->right_title ?? '',
                'right_text'  => $request->right_text  ?? '',
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Verses page for Batch {$request->batch_year} saved.",
        ]);
    }

    // ─── Editable text, fonts, messages and page artwork ──────────────────────

    public function getContent(Request $request)
    {
        $request->validate(['batch_year' => self::YEAR_RULE]);
        $batchYear = (int) $request->batch_year;
        $stored    = YearbookText::stored($batchYear);

        $pageImages = [];
        foreach (YearbookPhotos::PAGE_IMAGES as $slot => $meta) {
            $pageImages[] = [
                'slot'   => $slot,
                'label'  => $meta['label'],
                'hint'   => $meta['hint'],
                'url'    => YearbookPhotos::url('page', $batchYear, ['slot' => $slot]),
                'custom' => YearbookPhotos::isCustom('page', $batchYear, ['slot' => $slot]),
            ];
        }

        $personPhotos = [];
        foreach (YearbookPhotos::PERSONS as $who) {
            $personPhotos[$who] = YearbookPhotos::url('person', $batchYear, ['who' => $who]);
        }

        return response()->json([
            'schema'        => YearbookText::schema(),
            'text'          => YearbookText::editable($batchYear),
            'style'         => YearbookText::style($batchYear),
            'fonts'         => YearbookText::fontChoices(),
            'font_samples'  => YearbookText::fontSamples(),
            'messages'      => (object) $stored['messages'],
            'print_mode'    => $stored['print_mode'],
            'page_images'   => $pageImages,
            'person_photos' => $personPhotos,
            // What {year} and {ordinal} turn into when this batch is printed.
            'placeholders'  => [
                '{year}'    => (string) $batchYear,
                '{ordinal}' => YearbookText::commencementOrdinal($batchYear),
            ],
        ]);
    }

    public function saveContent(Request $request)
    {
        $request->validate([
            'batch_year'         => self::YEAR_RULE,
            'text'               => 'nullable|array',
            'text.*'             => 'nullable|string|max:6000',
            'style'              => 'nullable|array',
            'style.font_script'  => 'nullable|string|max:40',
            'style.font_serif'   => 'nullable|string|max:40',
            'style.font_sans'    => 'nullable|string|max:40',
            'style.font_scale'    => 'nullable|integer|min:90|max:110',
            'style.heading_scale' => 'nullable|integer|min:85|max:115',
            'style.name_scale'    => 'nullable|integer|min:90|max:112',
            'style.accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'messages'           => 'nullable|array',
            'messages.*'         => 'nullable|string|max:30000',   // formatted messages carry their markup
            'print_mode'         => 'nullable|in:' . implode(',', YearbookText::PRINT_MODES),
        ]);

        $strings = fn(array $values, array $allowed) => array_map(
            fn($v) => (string) $v,
            array_intersect_key($values, array_flip($allowed))
        );

        $changes = [];
        if ($request->has('text')) {
            $changes['text'] = $strings($request->input('text', []), array_keys(YearbookText::defaults()));
        }
        if ($request->has('messages')) {
            $changes['messages'] = $strings($request->input('messages', []), YearbookText::MESSAGE_KEYS);
            foreach ($changes['messages'] as $key => $value) {
                $changes['messages'][$key] = in_array($key, YearbookRichText::KEYS, true)
                    ? YearbookRichText::sanitize($value)
                    : (YearbookRichText::isRich($value) ? YearbookRichText::plain($value) : $value);
                if (mb_strlen(YearbookRichText::plain($changes['messages'][$key])) > 6000) {
                    return response()->json(['message' => 'That text is too long (6,000 characters at most).'], 422);
                }
            }
        }
        if ($request->has('style')) {
            $changes['style'] = array_filter(
                array_intersect_key($request->input('style', []), YearbookText::STYLE_DEFAULTS),
                fn($v) => $v !== null && $v !== ''
            );
        }
        if ($request->filled('print_mode')) {
            $changes['print_mode'] = $request->print_mode;
        }

        $this->builder->saveContent((int) $request->batch_year, $changes);

        return response()->json(['success' => true, 'message' => 'Saved.']);
    }

    public function checklist(Request $request)
    {
        $request->validate([
            'batch_year' => self::YEAR_RULE,
            'strand'     => 'nullable|string|max:50',
        ]);

        return response()->json([
            'items' => $this->builder->checklist((int) $request->batch_year, $request->strand ?: null),
        ]);
    }

    // ─── Build ────────────────────────────────────────────────────────────────

    /**
     * Validate a build request and render the batch's yearbook.
     * Returns the rendered PDF, or a JSON error response when it can't be built.
     */
    private function build(Request $request)
    {
        $request->validate([
            'batch_year' => self::YEAR_RULE,
            'strand'     => 'nullable|string|max:50',
            'paper_size' => 'nullable|in:' . implode(',', YearbookBuilder::PAPER_SIZES),
            'print_mode' => 'nullable|in:' . implode(',', YearbookText::PRINT_MODES),
        ]);

        $batchYear = (int) $request->batch_year;
        $strand    = $request->strand ?: null;
        $paperSize = $request->paper_size ?: 'letter';
        $printMode = $request->print_mode ?: YearbookText::stored($batchYear)['print_mode'];

        $graduates = $this->builder->graduates($batchYear, $strand);

        if ($graduates->isEmpty()) {
            $available = Alumni::whereNotNull('year_graduated')->distinct()
                ->orderByDesc('year_graduated')->pluck('year_graduated')->implode(', ');
            return response()->json([
                'error' => "No alumni found for Batch {$batchYear}" . ($strand ? " – {$strand}" : '')
                    . '. Available batches: ' . ($available ?: 'none yet') . '.',
            ], 404);
        }

        $missing = $this->builder->unassigned($graduates);
        if ($missing->isNotEmpty()) {
            return response()->json([
                'error'         => 'These graduates still need a section assigned. Set it on their card in Step 2 (or select several and use Assign Section): ' . $missing->implode(', '),
                'needs_section' => $missing,
            ], 422);
        }

        try {
            $messages = $this->builder->messages($batchYear, $strand ?: 'All Strands', $graduates);
            $data     = $this->builder->viewData($batchYear, $strand, $graduates, $messages, $paperSize, $printMode);

            return $this->builder->render('admin.yearbook-pdf', $data, $paperSize, $printMode === 'duplex');
        } catch (\Throwable $e) {
            Log::error('Yearbook build error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['error' => 'The yearbook could not be built. Please try again; if it keeps failing, tell the system administrator (details are in the error log).'], 500);
        }
    }

    /** Build and stream the PDF for the preview / print dialog. */
    /** Every section of the printed yearbook, as tagged in admin/yearbook-pdf.blade.php. */
    private const SECTIONS = ['cover', 'vm', 'hymn', 'messages', 'comm', 'honors', 'grads', 'wfth', 'secov', 'memories', 'staff', 'verses', 'faculty'];

    /**
     * One page of the yearbook as it will print, for the editor's preview pane.
     * Only the requested sections are laid out, so it renders in a second or two,
     * and draft messages are shown as they are (no AI, nothing saved).
     */
    public function previewPage(Request $request)
    {
        $data = $request->validate([
            'batch_year' => self::YEAR_RULE,
            'strand'     => 'nullable|string|max:50',
            'paper_size' => 'nullable|in:' . implode(',', YearbookBuilder::PAPER_SIZES),
            'print_mode' => 'nullable|in:' . implode(',', YearbookText::PRINT_MODES),
            'sections'   => 'required|array|min:1',
            'sections.*' => 'in:' . implode(',', self::SECTIONS),
        ]);

        $batchYear = (int) $data['batch_year'];
        $strand    = ($data['strand'] ?? null) ?: null;
        $paperSize = ($data['paper_size'] ?? null) ?: 'letter';
        $printMode = ($data['print_mode'] ?? null) ?: YearbookText::stored($batchYear)['print_mode'];
        $graduates = $this->builder->graduates($batchYear, $strand);

        $needsGraduates = array_intersect($data['sections'], ['grads', 'secov']);
        if ($needsGraduates && $graduates->isEmpty()) {
            return response()->json(['error' => "There are no graduates for Batch {$batchYear}" . ($strand ? " – {$strand}" : '') . ' yet.'], 404);
        }
        if ($needsGraduates && ($missing = $this->builder->unassigned($graduates))->isNotEmpty()) {
            return response()->json(['error' => 'Assign a section to these graduates first: ' . $missing->implode(', ')], 422);
        }

        try {
            $view = $this->builder->viewData($batchYear, $strand, $graduates, $this->builder->draftMessages($batchYear), $paperSize, $printMode);

            return $this->builder->renderSections('admin.yearbook-pdf', $view, $data['sections'], $paperSize)
                ->stream("yearbook_{$batchYear}_preview.pdf");
        } catch (\Throwable $e) {
            Log::error('Yearbook page preview error: ' . $e->getMessage());
            return response()->json(['error' => 'This page could not be previewed. Please try again; if it keeps failing, tell the system administrator (details are in the error log).'], 500);
        }
    }

    public function printPdf(Request $request)
    {
        $pdf = $this->build($request);

        return $pdf instanceof \Barryvdh\DomPDF\PDF
            ? $pdf->stream("yearbook_{$request->batch_year}.pdf")
            : $pdf;
    }

    /** Build the PDF, store it in the library and tell the batch. */
    public function generate(Request $request)
    {
        $this->requirePublishPermission();

        $pdf = $this->build($request);
        if (!$pdf instanceof \Barryvdh\DomPDF\PDF) {
            return $pdf;
        }

        $batchYear = (int) $request->batch_year;
        $strand    = $request->strand ?: null;
        $title     = 'Yearbook ' . $batchYear . ($strand ? ' – ' . $strand : '');
        $fileName  = "yearbook_{$batchYear}" . ($strand ? '_' . YearbookPhotos::slug($strand) : '') . '_' . time() . '.pdf';
        $content   = $pdf->output();

        Storage::disk(Yearbook::DISK)->put('yearbooks/' . $fileName, $content);

        // Publishing the same batch (and strand) again replaces the earlier edition
        // instead of piling up duplicates in the library.
        $yearbook = Yearbook::where('batch_year', $batchYear)->where('title', $title)->latest('id')->first();
        $isUpdate = (bool) $yearbook;
        // An edition that was unpublished comes back: alumni approved meanwhile are told.
        $hiddenSince = $isUpdate && !$yearbook->isPublished() ? $yearbook->updated_at : null;

        if ($isUpdate) {
            // Never the file just written (two builds within the same second).
            if ($yearbook->file_path !== 'yearbooks/' . $fileName) {
                $yearbook->deleteFile();
            }
            $yearbook->update([
                'strand'    => $strand,
                'status'    => Yearbook::PUBLISHED,
                'published_at' => now(),
                'file_path' => 'yearbooks/' . $fileName,
                'file_name' => $fileName,
                'file_size' => strlen($content),
            ]);
        } else {
            $yearbook = Yearbook::create([
                'title'      => $title,
                'batch_year' => $batchYear,
                'strand'     => $strand,
                'status'     => Yearbook::PUBLISHED,
                'published_at' => now(),
                'file_path'  => 'yearbooks/' . $fileName,
                'file_name'  => $fileName,
                'file_size'  => strlen($content),
            ]);
        }

        $notified = YearbookNotifier::announceAfterResponse($batchYear, $yearbook, $isUpdate, $hiddenSince);
        \App\Models\AuditLog::record(
            $isUpdate ? 'yearbook.republished' : 'yearbook.published',
            ($isUpdate ? 'Republished ' : 'Published ') . $yearbook->title . ' from the Yearbook Editor',
            $yearbook,
            ['file' => $fileName, 'size' => $yearbook->file_size_label] + $notified
        );

        return response()->json([
            'success'      => true,
            'updated'      => $isUpdate,
            'message'      => ($isUpdate
                    ? "Yearbook for Batch {$batchYear} was republished — the library copy has been replaced."
                    : "Yearbook for Batch {$batchYear}" . ($strand ? " ({$strand})" : '') . " published! "
                        . ($strand ? "{$strand} alumni of that batch can now download it." : 'Alumni of that batch can now download it.'))
                . YearbookNotifier::summary($notified),
            'yearbook_id'  => $yearbook->id,
            'download_url' => route('yearbook.download', $yearbook->id),
            'title'        => $yearbook->title,
            'strand'       => $yearbook->strand ?? '',
            'size'         => $yearbook->file_size_label,
            'downloads'    => $yearbook->downloads,
        ]);
    }
}
