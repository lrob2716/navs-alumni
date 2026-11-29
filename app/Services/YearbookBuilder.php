<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\Alumni;
use App\Models\AlumnusProfile;
use App\Models\YearbookContent;
use App\Models\YearbookEvent;
use App\Models\YearbookProgramme;
use App\Models\YearbookSection;
use App\Models\YearbookStaff;
use App\Models\YearbookStaffPage;
use App\Models\YearbookVerse;
use App\Support\YearbookPhotos;
use App\Support\YearbookRichText;
use App\Support\YearbookText;

/**
 * Gathers everything a batch's yearbook is made of and renders it to PDF.
 */
class YearbookBuilder
{
    public const PAPER_SIZES = ['letter', 'a4', 'legal'];

    // ─── Commencement programme ───────────────────────────────────────────────

    public static function programmeNumbers(): array
    {
        return ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII', 'XIII', 'XIV', 'XV', 'XVI',
                'XVII', 'XVIII', 'XIX', 'XX', 'XXI', 'XXII', 'XXIII', 'XXIV'];
    }

    public static function defaultActivities(): array
    {
        return [
            'Pinning of Ribbons to the Graduates',
            'Processional',
            'Prayer',
            'Pambansang Awit',
            'Welcome Address',
            'Message',
            'Presentation of Candidates for Graduation',
            'Recommendation of Candidates for Graduation',
            'Confirmation of Graduation',
            'Awarding of Certificates of Graduation (to be assisted by)',
            'Message',
            'Commencement Message',
            'Introduction of the Guest Speaker',
            'Message',
            'Awarding of Medals to the Honor Students',
            'Awarding of Special Awards',
            'Valedictory Address',
            'Commencement Song',
            'Tribute to the Parents',
            'Pledge of Commitment',
            'Induction of Graduates to Alumni Association',
            'Loyalty Song',
            'Recessional',
            'Bouquet Offering, Gift Giving and Picture Taking',
        ];
    }

    public static function defaultPresenters(): array
    {
        return [
            'Parents',
            "Entrance of the Graduating Class\nParents, Guests, Administrative and Teaching Staff",
            'NAVS Chorale',
            'NAVS Chorale',
            '[Name], Class Salutatorian',
            '[Name], Municipal Mayor',
            '[Name], 4th Year Class Adviser',
            '[Name], Principal',
            '[Name], Municipal Mayor',
            "[Name]\n[Name]\n[Name]\n[Name]",
            '[Name]',
            'Secretary of Education (read by [Name])',
            '[Name]',
            '[Name], Guest Speaker',
            'Gold, Silver & Bronze Medals',
            '[Names of Awardees]',
            '[Name], Valedictorian',
            'Graduating Class',
            '[Name]',
            'Graduating Class',
            '[Name], Alumni Association President',
            'NAVS Hymn',
            '',
            '',
        ];
    }

    public static function defaultExtras(): array
    {
        return [
            'date_time'   => '',
            'caption'     => 'Graduation is a time for reflection on the labor of the past, the accomplishment of the present, and the possibilities of the future.',
            'emcee_name'  => '',
            'emcee_title' => 'T-III, Emcee',
        ];
    }

    public static function defaultHonorTitles(): array
    {
        return [
            'Class Valedictorian',
            'Class Salutatorian',
            'Class 1st Hon. Mention',
            'Class 2nd Hon. Mention',
            'Class 3rd Hon. Mention',
            'Class 4th Hon. Mention',
            'Class 5th Hon. Mention',
            'Class 6th Hon. Mention',
            'Class 7th Hon. Mention',
            'Class 8th Hon. Mention',
        ];
    }

    private function programmeRow(int $batchYear): ?YearbookProgramme
    {
        return YearbookProgramme::where('batch_year', $batchYear)->first();
    }

    /** The 24 programme rows: number, activity and presenter. */
    public function programme(int $batchYear): array
    {
        $saved      = $this->programmeRow($batchYear);
        $presenters = $saved?->presenters ?: self::defaultPresenters();
        $activities = $saved?->extras['activities'] ?? [];
        $defaults   = self::defaultActivities();

        $rows = [];
        foreach (self::programmeNumbers() as $i => $number) {
            $activity = trim((string) ($activities[$i] ?? ''));
            $rows[] = [
                'number'    => $number,
                'activity'  => $activity !== '' ? $activity : $defaults[$i],
                'presenter' => (string) ($presenters[$i] ?? ''),
            ];
        }
        return $rows;
    }

    public function extras(int $batchYear): array
    {
        $saved = $this->programmeRow($batchYear)?->extras ?? [];
        return array_merge(self::defaultExtras(), array_intersect_key($saved, self::defaultExtras()));
    }

    /** The 10 honor slots; a blank title falls back to its default rank. */
    public function honors(int $batchYear): array
    {
        $stored = $this->programmeRow($batchYear)?->honors ?? [];

        $rows = [];
        foreach (self::defaultHonorTitles() as $i => $title) {
            $row    = $stored[$i] ?? [];
            $rows[] = [
                'name'    => (string) ($row['name'] ?? ''),
                'title'   => trim((string) ($row['title'] ?? '')) !== '' ? $row['title'] : $title,
                'message' => (string) ($row['message'] ?? ''),
            ];
        }
        return $rows;
    }

    // ─── Graduates ────────────────────────────────────────────────────────────

    public function graduates(int $batchYear, ?string $strand = null): Collection
    {
        return Alumni::where('year_graduated', $batchYear)
            ->when($strand, fn($q) => $q->where('strand', $strand))
            ->orderBy('name')
            ->get();
    }

    /** Names of graduates that still have no section. */
    public function unassigned(Collection $graduates): Collection
    {
        return $graduates
            ->filter(fn($a) => trim((string) $a->section) === '')
            ->pluck('name')
            ->values();
    }

    /** [alumni_id => storage path] of each graduate's portrait (their own upload or the admin's). */
    public function portraitPaths(Collection $graduates): array
    {
        $profilePhotos = AlumnusProfile::whereIn('alumni_id', $graduates->pluck('id'))
            ->whereNotNull('photo')
            ->pluck('photo', 'alumni_id');

        $disk  = Storage::disk('public');
        $paths = [];
        foreach ($graduates as $a) {
            $file = $a->photo ?: $profilePhotos->get($a->id);
            if (!$file) {
                continue;
            }
            foreach ([$file, 'alumni_photos/' . basename($file)] as $candidate) {
                if ($disk->exists($candidate)) {
                    $paths[$a->id] = $candidate;
                    break;
                }
            }
        }
        return $paths;
    }

    // ─── Written content (messages, faculty list, cover story) ────────────────

    /**
     * Messages for the batch: what the admin saved, topped up by the AI writer
     * (or the built-in wording when the AI is unavailable) for anything still empty.
     * Whatever had to be written is saved, so every later build prints the same text.
     */
    public function messages(int $batchYear, string $strandLabel, Collection $graduates): array
    {
        $filled = fn(array $values) => array_filter(
            array_intersect_key($values, array_flip(YearbookText::MESSAGE_KEYS)),
            fn($v) => is_string($v) && trim(YearbookRichText::plain($v)) !== ''
        );

        $stored   = $filled(YearbookText::stored($batchYear)['messages']);
        $required = ['secretary_message', 'principal_message', 'mayor_message', 'adviser_message', 'faculty_list'];
        $missing  = array_diff($required, array_keys($stored));

        // Positions printed under each photo when the admin leaves the title blank.
        $blank = array_merge(array_fill_keys(YearbookText::MESSAGE_KEYS, ''), [
            'secretary_title' => 'Secretary, Department of Education',
            'principal_title' => 'School Principal',
            'mayor_title'     => 'Municipal Mayor',
            'adviser_title'   => 'Class Adviser',
        ]);

        if (!$missing) {
            return array_merge($blank, $stored);
        }

        $written = $filled($this->writeWithAi($batchYear, $strandLabel, $graduates))
            + $this->fallbackMessages($batchYear);
        $written = array_intersect_key($written, array_flip($missing));

        $this->saveContent($batchYear, ['messages' => $written]);

        return array_merge($blank, $stored, $written);
    }

    /**
     * The messages as they stand right now, for the editor's page preview:
     * nothing is written by AI and nothing is saved.
     */
    public function draftMessages(int $batchYear): array
    {
        $stored = array_filter(
            array_intersect_key(YearbookText::stored($batchYear)['messages'], array_flip(YearbookText::MESSAGE_KEYS)),
            fn($v) => is_string($v) && trim(YearbookRichText::plain($v)) !== ''
        );

        $draft = array_merge(array_fill_keys(YearbookText::MESSAGE_KEYS, ''), [
            'secretary_title' => 'Secretary, Department of Education',
            'principal_title' => 'School Principal',
            'mayor_title'     => 'Municipal Mayor',
            'adviser_title'   => 'Class Adviser',
        ], $stored);

        foreach (['secretary_message', 'principal_message', 'mayor_message', 'adviser_message', 'faculty_list'] as $key) {
            if (trim($draft[$key]) === '') {
                $draft[$key] = '(Not written yet — type it in the editor, or use Write with AI.)';
            }
        }

        return $draft;
    }

    private function writeWithAi(int $year, string $strand, Collection $graduates): array
    {
        $gemini = app(GeminiClient::class);
        if (!$gemini->configured()) {
            return [];
        }

        $total = $graduates->count();
        $names = $graduates->map(fn($a) => "- {$a->name} (Strand: {$a->strand})")->implode("\n");

        $prompt = "Generate simple, heartfelt yearbook content for Northern Antique Vocational School (NAVS) " .
            "Batch {$year}, {$strand} strand. There are {$total} graduates.\n\n" .
            "Graduates:\n{$names}\n\n" .
            "Return ONLY a JSON object (no markdown, no extra text):\n" .
            "{\n" .
            "  \"faculty_list\": \"Format EXACTLY like this, with real department section headers in ALL CAPS followed by a blank line then one placeholder name per line as '[Name]  —  Subject/Role'. Cover these departments in this order: RELATED SUBJECTS DEPARTMENT, VOCATIONAL SUBJECTS DEPARTMENT, HEALTH SERVICES, FACILITATIVE STAFF, LIBRARY SERVICES, SPECIAL SERVICES. Do NOT include any note, disclaimer, or explanation about names being placeholders or not provided — just output the formatted list as-is, ready for the admin to fill in real names.\",\n" .
            "  \"secretary_message\": \"exactly 3 paragraphs, max 2 sentences each, under 120 words total, congratulatory message from the DepEd Secretary\",\n" .
            "  \"principal_message\": \"exactly 3 paragraphs, max 2 sentences each, under 120 words total, congratulatory message from the School Principal\",\n" .
            "  \"mayor_message\": \"exactly 3 paragraphs, max 2 sentences each, under 120 words total, congratulatory message from the Municipal Mayor of Culasi\",\n" .
            "  \"adviser_message\": \"exactly 3 paragraphs, max 2 sentences each, under 120 words total, congratulatory message from the Class Adviser\"\n" .
            "}";

        $text = $gemini->chat(
            'You are a yearbook content writer. Always respond with valid JSON only, no markdown.',
            [['role' => 'user', 'content' => $prompt]],
            ['max_tokens' => 2500, 'temperature' => 0.8, 'json' => true, 'timeout' => 45]
        );

        $decoded = json_decode(trim(preg_replace('/```json|```/', '', (string) $text)), true);
        if (is_array($decoded)) {
            return $decoded;
        }
        if ($text !== null) {
            Log::warning('Gemini yearbook content was not valid JSON.');
        }

        return [];
    }

    private function fallbackMessages(int $year): array
    {
        return [
            'faculty_list'      => "RELATED SUBJECTS DEPARTMENT\n\n[Name]  —  Principal III\n[Name]  —  Head Teacher\n[Name]  —  Administrative Officer\n[Name]  —  MT-I\n[Name]  —  MT-I\n[Name]  —  T-III\n\nVOCATIONAL SUBJECTS DEPARTMENT\n\n[Name]  —  MT-I\n[Name]  —  MT-I\n[Name]  —  T-III\n[Name]  —  T-III\n[Name]  —  T-II\n[Name]  —  T-II\n\nHEALTH SERVICES\n\n[Name]  —  Dentist I\n[Name]  —  Nurse I\n\nFACILITATIVE STAFF\n\n[Name]  —  Admin Officer II\n[Name]  —  Admin Aide III\n[Name]  —  Admin Aide III\n[Name]  —  Bookkeeper\n\nLIBRARY SERVICES\n\n[Name]  —  Special Librarian II\n\nSPECIAL SERVICES\n\n[Name]  —  Utility Worker II\n[Name]  —  Security Guard II",
            'secretary_message' => "Congratulations to the graduates of Batch {$year}! Your achievement is a testament to your hard work, dedication, and perseverance.\n\nAs you step forward, carry with you the values and lessons learned at NAVS. The Department of Education is proud of each and every one of you.\n\nMay you continue to grow, serve, and make a difference in your communities and our nation.",
            'principal_message' => "To the Class of {$year}, congratulations on reaching this significant milestone! Your journey at NAVS has shaped you into the individuals you are today.\n\nWe are proud of your achievements and the character you have shown throughout your years here. Remember that NAVS will always be your home.\n\nGo forth with confidence, and may you always strive for excellence in everything you do.",
            'mayor_message'     => "On behalf of the Municipality of Culasi, congratulations to the graduates of Batch {$year}! Your success brings pride to our entire community.\n\nYou have worked hard to reach this moment, and your families and neighbors celebrate this achievement with you. We look forward to seeing the contributions you will make.\n\nMay God bless each of you as you begin this exciting new chapter in your lives.",
            'adviser_message'   => "To my dear graduates of Batch {$year}, congratulations! It has been an honor and a privilege to walk alongside you in this journey.\n\nI have witnessed your growth, your struggles, and your triumphs, and I could not be more proud of who you have become. You are ready for what lies ahead.\n\nAlways remember the lessons you have learned, stay true to your values, and never stop reaching for your dreams.",
        ];
    }

    /** Merge a partial update into the batch's saved content. */
    public function saveContent(int $batchYear, array $changes): array
    {
        $current = YearbookText::stored($batchYear);

        foreach (['text', 'style', 'messages'] as $section) {
            if (isset($changes[$section]) && is_array($changes[$section])) {
                $current[$section] = array_merge($current[$section], $changes[$section]);
            }
        }
        if (in_array($changes['print_mode'] ?? null, YearbookText::PRINT_MODES, true)) {
            $current['print_mode'] = $changes['print_mode'];
        }

        YearbookContent::updateOrCreate(['batch_year' => $batchYear], ['data' => $current]);

        return $current;
    }

    // ─── Sections ─────────────────────────────────────────────────────────────

    /**
     * Graduates grouped by section (falling back to the strand), each group with
     * its adviser and class photo, in the order the sections were saved.
     */
    public function sectionGroups(int $batchYear, ?string $strand, Collection $graduates, array $portraits): array
    {
        $allStrands = !$strand;
        $saved      = YearbookSection::where('batch_year', $batchYear)->get()
            ->keyBy(fn($s) => $s->strand . '||' . $s->name);

        $groups = [];
        foreach ($graduates as $a) {
            $strandVal = (string) $a->strand;
            $section   = trim((string) $a->section) ?: ($strandVal ?: 'Graduates');
            $key       = $strandVal . '||' . $section;

            if (!isset($groups[$key])) {
                // The tab reads "STRAND-SECTION" only when several strands share the book.
                $label = ($allStrands && $strandVal !== '' && strcasecmp($section, $strandVal) !== 0)
                    ? $strandVal . '-' . $section
                    : $section;

                $row = $saved->get($key);
                $groups[$key] = [
                    'name'        => $section,
                    'label'       => $label,
                    'strand'      => $strandVal,
                    'sort'        => $row->sort ?? 999,
                    'students'    => [],
                    'class_photo' => YearbookPhotos::data('section_class', $batchYear, ['strand' => $strandVal, 'name' => $section]),
                    'adviser'     => $row ? [
                        'name'    => (string) $row->adviser_name,
                        'title'   => $row->adviser_title ?: 'Class Adviser',
                        'message' => (string) $row->adviser_message,
                        'photo'   => YearbookPhotos::data('section_adviser', $batchYear, ['strand' => $strandVal, 'name' => $section]),
                    ] : null,
                ];
            }

            $portrait = isset($portraits[$a->id]) ? Storage::disk('public')->path($portraits[$a->id]) : null;

            $groups[$key]['students'][] = [
                'name'            => $a->name,
                'strand'          => $strandVal,
                'initials'        => strtoupper(substr(trim($a->name), 0, 1)),
                'photo'           => YearbookPhotos::pathData($portrait),
                'motto'           => (string) $a->motto,
                'birthdate'       => $a->birthdate ? $a->birthdate->format('F d, Y') : '',
                'address'         => (string) $a->address,
                'parent_guardian' => (string) $a->parent_guardian,
                'ambition'        => (string) $a->ambition,
            ];
        }

        return collect($groups)
            ->sortBy([['strand', 'asc'], ['sort', 'asc'], ['name', 'asc']])
            ->values()
            ->all();
    }

    // ─── PDF ──────────────────────────────────────────────────────────────────

    public function viewData(int $batchYear, ?string $strand, Collection $graduates, array $messages, string $paperSize, string $printMode): array
    {
        $pageImages = [];
        foreach (array_keys(YearbookPhotos::PAGE_IMAGES) as $slot) {
            $pageImages[$slot] = YearbookPhotos::data('page', $batchYear, ['slot' => $slot]);
        }

        $personPhotos = [];
        foreach (YearbookPhotos::PERSONS as $who) {
            $personPhotos[$who] = YearbookPhotos::data('person', $batchYear, ['who' => $who]);
        }

        $commPhotos = [];
        for ($i = 1; $i <= 16; $i++) {
            $commPhotos[$i] = YearbookPhotos::data('commencement', $batchYear, ['slot' => $i]);
        }

        $honorPhotos = [];
        for ($i = 1; $i <= 10; $i++) {
            $honorPhotos[$i] = YearbookPhotos::data('honor', $batchYear, ['slot' => $i]);
        }

        $staffPage = YearbookStaffPage::where('batch_year', $batchYear)->first();
        $verses    = YearbookVerse::where('batch_year', $batchYear)->first();
        $style     = YearbookText::style($batchYear);

        return [
            'batchYear'    => $batchYear,
            'strand'       => $strand ?: 'All Strands',
            'paperSize'    => $paperSize,
            'duplex'       => $printMode === 'duplex',
            't'            => YearbookText::resolved($batchYear),
            'styleCss'     => YearbookText::styleCss($style, YearbookRichText::fontKeys($messages)),
            'fontScale'    => $style,   // all text sizes (see YearbookText::scaleCss)
            'logoImage'    => YearbookPhotos::pathData(public_path('images/navslogo.png')),
            'pageImages'   => $pageImages,
            'personPhotos' => $personPhotos,
            'messages'     => $messages,
            'commProgramme' => $this->programme($batchYear),
            'commExtras'   => $this->extras($batchYear),
            'commPhotos'   => $commPhotos,
            'honors'       => $this->honors($batchYear),
            'honorPhotos'  => $honorPhotos,
            'gradGroups'   => $this->sectionGroups($batchYear, $strand, $graduates, $this->portraitPaths($graduates)),
            'wordsHeartPhotos' => array_map([YearbookPhotos::class, 'pathData'], array_values(YearbookPhotos::indexed("words-heart-{$batchYear}"))),
            'placesPhotos' => array_map([YearbookPhotos::class, 'pathData'], array_values(YearbookPhotos::indexed("places-{$batchYear}"))),
            'staffList'    => YearbookStaff::where('batch_year', $batchYear)->orderBy('sort')->orderBy('id')->get()
                ->map(fn($s) => [
                    'name'  => $s->name,
                    'photo' => YearbookPhotos::data('staff', $batchYear, ['name' => $s->name]),
                ])->all(),
            'staffPoem'            => (string) ($staffPage->poem_text ?? ''),
            'staffModerator1'      => (string) ($staffPage->moderator1_name ?? ''),
            'staffModerator2'      => (string) ($staffPage->moderator2_name ?? ''),
            'staffModeratorLabel'  => $staffPage->moderator_label ?? 'Handumanan Moderators',
            'staffModeratorsPhoto' => YearbookPhotos::data('moderators', $batchYear),
            'versesLeftTitle'  => (string) ($verses->left_title ?? ''),
            'versesLeftText'   => (string) ($verses->left_text ?? ''),
            'versesRightTitle' => (string) ($verses->right_title ?? ''),
            'versesRightText'  => (string) ($verses->right_text ?? ''),
        ];
    }

    /**
     * Render a Blade view to PDF. In double-sided mode the document is padded to a
     * whole number of sheets and flagged so print dialogs default to
     * "print on both sides, flip on long edge".
     */
    public function render(string $view, array $data, string $paperSize, bool $duplex): \Barryvdh\DomPDF\PDF
    {
        return $this->renderHtml(view($view, $data)->render(), $paperSize, $duplex);
    }

    /**
     * Only some sections of the yearbook (the editor's page preview): the other
     * top-level pages are removed from the HTML before it is laid out, so the
     * preview is quick and has no stray blank pages.
     */
    public function renderSections(string $view, array $data, array $keep, string $paperSize): \Barryvdh\DomPDF\PDF
    {
        $html = view($view, $data)->render();

        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_PARSEHUGE | LIBXML_NONET);
        libxml_clear_errors();

        $body = $doc->getElementsByTagName('body')->item(0);
        foreach (iterator_to_array($body?->childNodes ?? []) as $node) {
            if (!$node instanceof \DOMElement) {
                continue;
            }
            preg_match('/\bsec-([a-z]+)\b/', $node->getAttribute('class'), $m);
            if (!$m || !in_array($m[1], $keep, true)) {
                $body->removeChild($node);
            } else {
                $last = $node;
            }
        }

        // No page break after the last page shown (the cover has no such rule of its own).
        if (isset($last)) {
            $last->setAttribute('style', trim($last->getAttribute('style') . '; page-break-after: avoid', '; '));
        }

        // Drop the encoding hint added above; left in, it blanks the PDF.
        $out = str_replace('<?xml encoding="utf-8" ?>', '', $doc->saveHTML());

        return $this->renderHtml($out, $paperSize, false);
    }

    private function renderHtml(string $html, string $paperSize, bool $duplex): \Barryvdh\DomPDF\PDF
    {
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        // The PDF renderer caches font metrics here.
        if (!is_dir(storage_path('fonts'))) {
            @mkdir(storage_path('fonts'), 0755, true);
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper($paperSize, 'portrait');
        $pdf->render();

        if ($duplex) {
            $canvas = $pdf->getDomPDF()->getCanvas();
            if ($canvas->get_page_count() % 2 === 1) {
                $canvas->new_page();
            }
            if (method_exists($canvas, 'get_cpdf')) {
                $canvas->get_cpdf()->setPreferences('Duplex', 'DuplexFlipLongEdge');
            }
        }

        return $pdf;
    }

    // ─── Events album (one document per year with the pictures of every event) ─

    public function events(int $batchYear, bool $publishedOnly = false): Collection
    {
        return YearbookEvent::where('batch_year', $batchYear)
            ->when($publishedOnly, fn($q) => $q->published())
            ->with('photos')
            ->orderByRaw('event_date IS NULL')->orderBy('event_date')->orderBy('sort')->orderBy('id')
            ->get();
    }

    /**
     * Path of the year's events album PDF, rebuilt only when its events, pictures
     * or styling changed. Null when the year has no event pictures yet.
     *
     * Alumni get the published events only; staff preview every event, drafts
     * included, before publishing them.
     */
    public function eventsAlbum(int $batchYear, bool $publishedOnly = false): ?string
    {
        $events = $this->events($batchYear, $publishedOnly);
        if ($events->sum(fn($e) => $e->photos->count()) === 0) {
            return null;
        }

        $style     = YearbookText::style($batchYear);
        $duplex    = YearbookText::stored($batchYear)['print_mode'] === 'duplex';
        $signature = md5(json_encode([
            $events->map(fn($e) => [$e->id, $e->title, $e->category, (string) $e->event_date, $e->description, $e->photos->map(fn($p) => [$p->path, $p->caption, (string) $p->updated_at])]),
            $style, $duplex, filemtime(resource_path('views/admin/events-album-pdf.blade.php')),
        ]));

        $disk = Storage::disk('local');
        $variant = $publishedOnly ? 'published' : 'all';
        $file    = "events_albums/{$batchYear}-{$variant}-{$signature}.pdf";

        if (!$disk->exists($file)) {
            foreach ($disk->files('events_albums') as $old) {
                if (str_starts_with(basename($old), "{$batchYear}-{$variant}-") || preg_match("/^{$batchYear}-[0-9a-f]{32}\.pdf$/", basename($old))) {
                    $disk->delete($old);
                }
            }

            $pdf = $this->render('admin.events-album-pdf', [
                'batchYear' => $batchYear,
                'styleCss'  => YearbookText::styleCss($style),
                'fontScale' => $style,
                'logoImage' => YearbookPhotos::pathData(public_path('images/navslogo.png')),
                'events'    => $events->map(fn($e) => [
                    'title'       => $e->title,
                    'category'    => $e->category ? $e->category_label : '',
                    'date'        => $e->event_date?->format('F d, Y') ?? '',
                    'description' => (string) $e->description,
                    'photos'      => $e->photos
                        ->map(fn($p) => ['src' => YearbookPhotos::pathData(Storage::disk('public')->path($p->path)), 'caption' => (string) $p->caption])
                        ->filter(fn($p) => $p['src'])->values()->all(),
                ])->filter(fn($e) => count($e['photos']) > 0)->values()->all(),
            ], 'letter', $duplex);

            $disk->put($file, $pdf->output());
        }

        return $disk->path($file);
    }

    // ─── Completeness checklist ───────────────────────────────────────────────

    /**
     * What the yearbook still needs before it goes to print. Each item names the
     * builder tab that fixes it.
     */
    public function checklist(int $batchYear, ?string $strand): array
    {
        $graduates = $this->graduates($batchYear, $strand);
        $portraits = $this->portraitPaths($graduates);
        $stored    = YearbookText::stored($batchYear);
        $text      = YearbookText::editable($batchYear);
        $messages  = $stored['messages'];
        $items     = [];

        $add = function (string $label, bool $ok, string $detail, string $tab, bool $optional = false) use (&$items) {
            $items[] = [
                'label'  => $label,
                'status' => $ok ? 'ok' : ($optional ? 'optional' : 'missing'),
                'detail' => $detail,
                'tab'    => $tab,
            ];
        };

        $total      = $graduates->count();
        $noPortrait = $total - count($portraits);
        $noSection  = $this->unassigned($graduates)->count();
        $add('Graduate portraits', $total > 0 && $noPortrait === 0,
            $total === 0 ? 'No graduates in this batch yet.' : ($noPortrait ? "{$noPortrait} of {$total} graduates have no photo." : "All {$total} graduates have a photo."), 'step2');
        $add('Graduate sections', $total > 0 && $noSection === 0,
            $noSection ? "{$noSection} graduate(s) have no section — required before building." : 'Every graduate is assigned to a section.', 'step2');

        $has = fn(string $key) => trim(YearbookRichText::plain((string) ($messages[$key] ?? ''))) !== '';
        foreach (['secretary' => "Secretary's message", 'principal' => "Principal's message", 'mayor' => "Mayor's message", 'adviser' => "Class adviser's message"] as $who => $label) {
            $gaps = [];
            if (!$has("{$who}_message")) $gaps[] = 'message text';
            if (!$has("{$who}_name"))    $gaps[] = 'name';
            if (!YearbookPhotos::path('person', $batchYear, ['who' => $who])) $gaps[] = 'photo';
            $add($label, !$gaps, $gaps ? 'Missing: ' . implode(', ', $gaps) . '.' : 'Message, name and photo are set.', "{$who}_message");
        }

        $add('Front cover', (bool) YearbookPhotos::path('page', $batchYear, ['slot' => 'cover']), 'Cover artwork.', 'page_images');
        $add('Vision & Mission background', (bool) YearbookPhotos::path('page', $batchYear, ['slot' => 'vm_bg']), 'Photo behind the Vision / Mission card.', 'page_images', true);
        $add('School hymn', trim($text['hymn_text']) !== '', trim($text['hymn_text']) !== '' ? 'Lyrics entered.' : 'No lyrics yet — the hymn page is left out until they are entered.', 'page_text');

        $commCount = 0;
        for ($i = 1; $i <= 16; $i++) {
            if (YearbookPhotos::path('commencement', $batchYear, ['slot' => $i])) $commCount++;
        }
        $add('Commencement photos', $commCount === 16, "{$commCount} of 16 photo slots filled.", 'commencement');

        $placeholders = collect($this->programme($batchYear))->filter(fn($r) => str_contains($r['presenter'], '[Name'))->count();
        $add('Commencement programme', $placeholders === 0 && $this->extras($batchYear)['date_time'] !== '',
            $placeholders ? "{$placeholders} programme line(s) still say [Name]." : ($this->extras($batchYear)['date_time'] === '' ? 'Date and time not set.' : 'Programme is filled in.'), 'commencement');

        $named = collect($this->honors($batchYear))->filter(fn($h) => trim($h['name']) !== '')->count();
        $add('Honor students', $named > 0, $named ? "{$named} honor student(s) listed." : 'No honor students entered — the honors pages are left out.', 'honors');

        $sections = YearbookSection::where('batch_year', $batchYear)
            ->when($strand, fn($q) => $q->where('strand', $strand))->get();
        $noAdviser = $sections->filter(fn($s) => trim((string) $s->adviser_name) === '')->count();
        $noClass   = $sections->filter(fn($s) => !YearbookPhotos::path('section_class', $batchYear, ['strand' => $s->strand, 'name' => $s->name]))->count();
        $add('Sections & advisers', $sections->isNotEmpty() && !$noAdviser && !$noClass,
            $sections->isEmpty() ? 'No sections saved for this batch.' : (($noAdviser || $noClass) ? "{$noAdviser} without an adviser, {$noClass} without a class photo." : "{$sections->count()} section(s) complete."), 'advisers');

        $wfth = count(YearbookPhotos::indexed("words-heart-{$batchYear}"));
        $add('Words From The Heart', $wfth > 0, $wfth ? "{$wfth} message photo(s)." : 'No message photos — the page is left out.', 'words_heart', true);

        $places = count(YearbookPhotos::indexed("places-{$batchYear}"));
        $add('Places to Remember', $places > 0, $places ? "{$places} photo(s)." : 'No campus photos on the Memories page.', 'cover_story', true);

        $staff = YearbookStaff::where('batch_year', $batchYear)->count();
        $add('Yearbook staff page', $staff > 0, $staff ? "{$staff} staff member(s)." : 'No staff listed — the page is left out.', 'staff', true);

        $verses = YearbookVerse::where('batch_year', $batchYear)->first();
        $hasVerses = $verses && (trim((string) $verses->left_text) !== '' || trim((string) $verses->right_text) !== '');
        $add('Verses page', $hasVerses, $hasVerses ? 'Text entered.' : 'Empty — the page is left out.', 'verses', true);

        $faculty = (string) ($messages['faculty_list'] ?? '');
        $gaps = [];
        if (trim($faculty) === '')              $gaps[] = 'the list is empty';
        elseif (str_contains($faculty, '[Name')) $gaps[] = 'the list still has [Name] placeholders';
        if (!YearbookPhotos::path('page', $batchYear, ['slot' => 'faculty'])) $gaps[] = 'no faculty group photo';
        $add('Faculty page', !$gaps, $gaps ? ucfirst(implode('; ', $gaps)) . '.' : 'List and photo are set.', 'faculty_list');

        $events = YearbookEvent::where('batch_year', $batchYear)->withCount('photos')->get();
        $add('Events album', $events->isNotEmpty() && $events->sum('photos_count') > 0,
            $events->isEmpty() ? 'No events added for this year.' : "{$events->count()} event(s), {$events->sum('photos_count')} photo(s), {$events->where('status', 'published')->count()} published.", 'events', true);

        return $items;
    }
}
