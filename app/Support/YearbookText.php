<?php

namespace App\Support;

use App\Models\YearbookContent;

/**
 * Editable wording and typography of the yearbook PDF.
 *
 * Every piece of fixed text on the pages is listed in schema() with its default,
 * and can be overridden per batch year from the builder ("Text & Fonts" tab).
 * Two placeholders are available in any field: {year} and {ordinal}
 * (the commencement number, e.g. "79th").
 */
class YearbookText
{
    public const MESSAGE_KEYS = [
        'secretary_message', 'secretary_name', 'secretary_title',
        'principal_message', 'principal_name', 'principal_title',
        'mayor_message',     'mayor_name',     'mayor_title',
        'adviser_message',   'adviser_name',   'adviser_title',
        'faculty_list',      'cover_story',
    ];

    public const STYLE_DEFAULTS = [
        'font_script'  => 'classic',
        'font_serif'   => 'dejavu-serif',
        'font_sans'    => 'dejavu-sans',
        'font_scale'    => 100,   // body text
        'heading_scale' => 100,
        'name_scale'    => 100,
        'accent_color'  => '#9b1c1c',
    ];

    /** Allowed size range (percent) per kind of text: pages have fixed layouts, so text may only grow a little. */
    public const SCALE_LIMITS = [
        'font_scale'    => [90, 110],
        'heading_scale' => [85, 115],
        'name_scale'    => [90, 112],
    ];

    public const PRINT_MODES = ['duplex', 'single'];

    public static function schema(): array
    {
        $f = fn(string $key, string $label, string $default, string $type = 'text', string $help = '') =>
            compact('key', 'label', 'default', 'type', 'help');

        return [
            ['group' => 'Front Cover', 'icon' => 'fa-book', 'fields' => [
                $f('cover_title', 'Yearbook title', 'Handumanan'),
                $f('cover_year_line', 'Line under the title', 'CLASS OF {year}'),
            ]],
            ['group' => 'Vision, Mission & Core Values', 'icon' => 'fa-bullseye', 'fields' => [
                $f('vm_vision_title', 'Vision heading', 'Vision'),
                $f('vm_vision_text', 'Vision', "We dream of Filipinos who passionately love their country and whose values and competencies enable them to realize their full potential and contribute meaningfully to building the nation.\n\nAs a learner-centered public institution, the Department of Education continuously improves itself to better serve its stakeholders.", 'textarea', 'Leave a blank line between paragraphs.'),
                $f('vm_mission_title', 'Mission heading', 'Mission'),
                $f('vm_mission_text', 'Mission', "To protect and promote the right of every Filipino to quality, equitable, culture-based, and complete basic education where:\n- Students learn in a child-friendly, gender-sensitive, safe, and motivating environment;\n- Teachers facilitate learning and constantly nurture every learner;\n- Administrators and staff of the institution ensure an enabling and supporting environment for effective learning to happen; and\n- Family, community, and other stakeholders are actively engaged and share responsibility for developing life-long learners.", 'textarea', 'Start a line with "-" to make it a bullet.'),
                $f('vm_values_title', 'Core Values heading', 'Core Values'),
                $f('vm_values', 'Core Values', "Maka-Diyos\nMakatao\nMakabayan\nMakakalikasan", 'textarea', 'One value per line.'),
            ]],
            ['group' => 'School Hymn', 'icon' => 'fa-music', 'fields' => [
                $f('hymn_title_small', 'Heading (small caps part)', 'NAVS'),
                $f('hymn_title_script', 'Heading (script part)', 'Hymn'),
                $f('hymn_attribution', 'Lyricist / composer line', '', 'text', 'e.g. Words and music by …'),
                $f('hymn_text', 'Hymn lyrics', '', 'textarea', 'Leave a blank line between verses. A line with only a verse number (I, II, III…) or text in (parentheses) is styled as a marker. The hymn page is left out of the yearbook while this is empty.'),
            ]],
            ['group' => 'Messages Pages', 'icon' => 'fa-envelope-open-text', 'fields' => [
                $f('messages_banner', 'Banner between the two messages', 'Messages'),
                $f('secretary_header_1', 'Secretary – letterhead', 'Republic of the Philippines · Department of Education'),
                $f('secretary_header_2', 'Secretary – office', 'Office of the Secretary'),
                $f('principal_header_1', 'Principal – letterhead', 'Northern Antique Vocational School · Culasi, Antique'),
                $f('principal_header_2', 'Principal – office', 'Office of the School Principal'),
                $f('mayor_header_1', 'Mayor – letterhead', 'Republic of the Philippines · Municipality of Culasi, Antique'),
                $f('mayor_header_2', 'Mayor – office', 'Office of the Municipal Mayor'),
                $f('adviser_header_1', 'Class Adviser – letterhead', 'Northern Antique Vocational School · Culasi, Antique'),
                $f('adviser_header_2', 'Class Adviser – office', 'Office of the Class Adviser'),
            ]],
            ['group' => 'Commencement Pages', 'icon' => 'fa-graduation-cap', 'fields' => [
                $f('comm_title', 'Page heading', 'The {ordinal} Annual Commencement Exercises', 'text', 'Includes the commencement number for this batch, e.g. 79th.'),
                $f('comm_subtitle', 'Photo page sub-heading', 'CLASS OF {year}'),
                $f('programme_title', 'Programme page sub-heading', 'Programme'),
            ]],
            ['group' => 'Graduates Pages', 'icon' => 'fa-users', 'fields' => [
                $f('grad_side_text', 'Vertical banner', 'CLASS OF {year}'),
                $f('grad_quote', 'Quote at the end of each section', '“Start where you are. Use what you have. Do what you can.”', 'textarea'),
                $f('classphoto_title', 'Class photo page title', 'The Class of {year}'),
                $f('classphoto_adviser_label', 'Class photo adviser label', '- Adviser -'),
                $f('sections_verse', 'Verse on the sections overview page', "“For I know the plans I have for you”, declares the Lord\n“Plans to prosper you and not to harm you, plans to give you hope and a future”.\nJeremiah 29:11", 'textarea'),
            ]],
            ['group' => 'Memories Page', 'icon' => 'fa-heart', 'fields' => [
                $f('memories_title', 'Heading', 'Memories'),
                $f('memories_lines', 'Fill-in lines', "My Favorite Teachers\nMy Favorite Subjects\nBestfriends\nBest Classmates\nBest Seatmates\nMy First HS Crush\nMy First dance in our JS Program\n# Unforgettable Project in:\n- 1st year\n- 2nd year\n- 3rd year\n- 4th year\nOur Favorite Hang-out\n# My most unforgettable moments\n_\n_\n_\n# Our section Adviser during:\n- 1st year\n- 2nd year\n- 3rd year\n- 4th year", 'textarea', 'One line each. Start with "#" for a sub-heading, "-" for an indented line, or use "_" for an empty writing line.'),
                $f('places_title', 'Places heading', 'Places to Remember'),
                $f('cover_story_title', 'Cover story heading', 'Cover Story'),
            ]],
            ['group' => 'Staff Page', 'icon' => 'fa-user-group', 'fields' => [
                $f('staff_title', 'Heading', 'Handumanan {year}'),
                $f('staff_subtitle', 'Sub-heading', 'Staff'),
                $f('staff_poem_title', 'Poem title', '“Thanks To You”'),
            ]],
            ['group' => 'Faculty Page & Footer', 'icon' => 'fa-chalkboard-user', 'fields' => [
                $f('faculty_label', 'Small label', 'Northern Antique Vocational School'),
                $f('faculty_title', 'Heading', 'Members of Faculty and Administrative Personnel'),
                $f('footer_text', 'Page footer', 'NAVS Yearbook {year}'),
            ]],
        ];
    }

    public static function defaults(): array
    {
        $out = [];
        foreach (self::schema() as $group) {
            foreach ($group['fields'] as $field) {
                $out[$field['key']] = $field['default'];
            }
        }
        return $out;
    }

    /** Raw stored record for a batch, always with the expected keys. */
    public static function stored(int $batchYear): array
    {
        $data = YearbookContent::where('batch_year', $batchYear)->value('data') ?? [];
        if (is_string($data)) {
            $data = json_decode($data, true) ?: [];
        }

        return [
            'text'       => is_array($data['text'] ?? null)     ? $data['text']     : [],
            'style'      => is_array($data['style'] ?? null)    ? $data['style']    : [],
            'messages'   => is_array($data['messages'] ?? null) ? $data['messages'] : [],
            'print_mode' => in_array($data['print_mode'] ?? null, self::PRINT_MODES, true) ? $data['print_mode'] : 'duplex',
        ];
    }

    /** Text as the admin sees it in the editor (defaults filled in, placeholders intact). */
    public static function editable(int $batchYear): array
    {
        return array_merge(self::defaults(), array_intersect_key(self::stored($batchYear)['text'], self::defaults()));
    }

    /** Text ready for the PDF: defaults + overrides, placeholders replaced. */
    public static function resolved(int $batchYear): array
    {
        $replace = [
            '{year}'    => (string) $batchYear,
            '{ordinal}' => self::commencementOrdinal($batchYear),
        ];

        return array_map(
            fn($value) => strtr((string) $value, $replace),
            self::editable($batchYear)
        );
    }

    public static function style(int $batchYear): array
    {
        $style = array_merge(self::STYLE_DEFAULTS, array_intersect_key(self::stored($batchYear)['style'], self::STYLE_DEFAULTS));
        $fonts = self::fonts();

        foreach (['script', 'serif', 'sans'] as $role) {
            if (!isset($fonts[$role][$style["font_{$role}"]])) {
                $style["font_{$role}"] = self::STYLE_DEFAULTS["font_{$role}"];
            }
        }
        foreach (self::SCALE_LIMITS as $key => [$min, $max]) {
            $style[$key] = max($min, min($max, (int) $style[$key]));
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', (string) $style['accent_color'])) {
            $style['accent_color'] = self::STYLE_DEFAULTS['accent_color'];
        }

        return $style;
    }

    // NAVS held its 69th commencement in 2014.
    public static function commencementOrdinal(int $batchYear): string
    {
        $n      = 69 + ($batchYear - 2014);
        $suffix = 'th';
        if (!in_array($n % 100, [11, 12, 13], true)) {
            $suffix = match ($n % 10) { 1 => 'st', 2 => 'nd', 3 => 'rd', default => 'th' };
        }
        return $n . $suffix;
    }

    /**
     * Fonts offered in the builder, grouped by the role they play on the page.
     * "files" lists the TTFs to register with the PDF renderer; fonts without
     * files are built into it.
     */
    public static function fonts(): array
    {
        // Every bundled font is a static TTF under the SIL Open Font License
        // (licence files sit next to the fonts in public/fonts/yearbook).
        $yb     = fn(string $file) => public_path('fonts/yearbook/' . $file);
        $public = fn(string $file) => public_path('css/' . $file);

        // A bundled font: label, family name, fallback generic family, files by style.
        $font = fn(string $label, string $family, string $fallback, array $files) => [
            'label'  => $label,
            'family' => 'YB ' . $family,
            'stack'  => "'YB {$family}', " . ($fallback === 'sans' ? "'DejaVu Sans', sans-serif" : "'DejaVu Serif', serif"),
            'files'  => array_map($yb, $files),
        ];

        $cinzel = [
            'label'  => 'Cinzel (engraved capitals)',
            'family' => 'YB Cinzel',
            'stack'  => "'YB Cinzel', 'DejaVu Serif', serif",
            'files'  => ['normal' => $public('Cinzel/static/Cinzel-Regular.ttf'), 'bold' => $public('Cinzel/static/Cinzel-Bold.ttf')],
        ];

        return [
            // Cover title, page titles, section names.
            'script' => [
                'classic'      => ['label' => 'Classic Italic Serif (default)', 'stack' => "'DejaVu Serif', serif", 'files' => []],
                'great-vibes'  => $font('Great Vibes (flowing script)', 'Great Vibes', 'serif', ['normal' => 'GreatVibes-Regular.ttf']),
                'pinyon'       => $font('Pinyon Script (formal script)', 'Pinyon', 'serif', ['normal' => 'PinyonScript-Regular.ttf']),
                'alex-brush'   => $font('Alex Brush (brush script)', 'Alex Brush', 'serif', ['normal' => 'AlexBrush-Regular.ttf']),
                'parisienne'   => $font('Parisienne (graceful script)', 'Parisienne', 'serif', ['normal' => 'Parisienne-Regular.ttf']),
                'allura'       => $font('Allura (calligraphy)', 'Allura', 'serif', ['normal' => 'Allura-Regular.ttf']),
                'tangerine'    => $font('Tangerine (fine calligraphy)', 'Tangerine', 'serif', ['normal' => 'Tangerine-Regular.ttf', 'bold' => 'Tangerine-Bold.ttf']),
                'sacramento'   => $font('Sacramento (handwritten)', 'Sacramento', 'serif', ['normal' => 'Sacramento-Regular.ttf']),
                'playball'     => $font('Playball (sporty script)', 'Playball', 'serif', ['normal' => 'Playball-Regular.ttf']),
                'kaushan'      => $font('Kaushan Script (bold brush)', 'Kaushan', 'serif', ['normal' => 'KaushanScript-Regular.ttf']),
                'cinzel'       => $cinzel,
                'cinzel-deco'  => $font('Cinzel Decorative (ornate capitals)', 'Cinzel Decorative', 'serif', ['normal' => 'CinzelDecorative-Regular.ttf', 'bold' => 'CinzelDecorative-Bold.ttf']),
                'abril'        => $font('Abril Fatface (bold display)', 'Abril Fatface', 'serif', ['normal' => 'AbrilFatface-Regular.ttf']),
                'dancing'      => $font('Dancing Script (lively script)', 'Dancing Script', 'serif', ['normal' => 'DancingScript-Regular.ttf']),
                'satisfy'      => $font('Satisfy (casual script)', 'Satisfy', 'serif', ['normal' => 'Satisfy-Regular.ttf']),
                'pacifico'     => $font('Pacifico (rounded brush)', 'Pacifico', 'serif', ['normal' => 'Pacifico-Regular.ttf']),
                'lobster'      => $font('Lobster (bold retro)', 'Lobster', 'serif', ['normal' => 'Lobster-Regular.ttf']),
                'cookie'       => $font('Cookie (soft script)', 'Cookie', 'serif', ['normal' => 'Cookie-Regular.ttf']),
                'yellowtail'   => $font('Yellowtail (vintage script)', 'Yellowtail', 'serif', ['normal' => 'Yellowtail-Regular.ttf']),
                'italianno'    => $font('Italianno (fine italic script)', 'Italianno', 'serif', ['normal' => 'Italianno-Regular.ttf']),
                'marck'        => $font('Marck Script (handwriting)', 'Marck Script', 'serif', ['normal' => 'MarckScript-Regular.ttf']),
            ],
            // Graduate names, poems, verses, cover story.
            'serif' => [
                'dejavu-serif' => ['label' => 'DejaVu Serif (default)', 'stack' => "'DejaVu Serif', serif", 'files' => []],
                'crimson'      => $font('Crimson Text (book serif)', 'Crimson', 'serif', ['normal' => 'CrimsonText-Regular.ttf', 'bold' => 'CrimsonText-Bold.ttf', 'italic' => 'CrimsonText-Italic.ttf', 'bold_italic' => 'CrimsonText-BoldItalic.ttf']),
                'cardo'        => $font('Cardo (classic book)', 'Cardo', 'serif', ['normal' => 'Cardo-Regular.ttf', 'bold' => 'Cardo-Bold.ttf', 'italic' => 'Cardo-Italic.ttf']),
                'old-standard' => $font('Old Standard (vintage print)', 'Old Standard', 'serif', ['normal' => 'OldStandard-Regular.ttf', 'bold' => 'OldStandard-Bold.ttf', 'italic' => 'OldStandard-Italic.ttf']),
                'spectral'     => $font('Spectral (elegant serif)', 'Spectral', 'serif', ['normal' => 'Spectral-Regular.ttf', 'bold' => 'Spectral-Bold.ttf', 'italic' => 'Spectral-Italic.ttf', 'bold_italic' => 'Spectral-BoldItalic.ttf']),
                'goudy'        => $font('Sorts Mill Goudy (old-style)', 'Goudy', 'serif', ['normal' => 'SortsMillGoudy-Regular.ttf', 'italic' => 'SortsMillGoudy-Italic.ttf']),
                'quattrocento' => $font('Quattrocento (formal serif)', 'Quattrocento', 'serif', ['normal' => 'Quattrocento-Regular.ttf', 'bold' => 'Quattrocento-Bold.ttf']),
                'alice'        => $font('Alice (storybook serif)', 'Alice', 'serif', ['normal' => 'Alice-Regular.ttf']),
                'cinzel'       => $cinzel,
                'times'        => ['label' => 'Times', 'stack' => "'Times New Roman', Times, serif", 'files' => []],
                'playfair'     => $font('Playfair Display (high contrast)', 'Playfair Display', 'serif', ['normal' => 'PlayfairDisplay-Regular.ttf', 'bold' => 'PlayfairDisplay-Bold.ttf', 'italic' => 'PlayfairDisplay-Italic.ttf', 'bold_italic' => 'PlayfairDisplay-BoldItalic.ttf']),
                'lora'         => $font('Lora (calm book serif)', 'Lora', 'serif', ['normal' => 'Lora-Regular.ttf', 'bold' => 'Lora-Bold.ttf', 'italic' => 'Lora-Italic.ttf', 'bold_italic' => 'Lora-BoldItalic.ttf']),
                'merriweather' => $font('Merriweather (sturdy, readable)', 'Merriweather', 'serif', ['normal' => 'Merriweather-Regular.ttf', 'bold' => 'Merriweather-Bold.ttf', 'italic' => 'Merriweather-Italic.ttf', 'bold_italic' => 'Merriweather-BoldItalic.ttf']),
                'eb-garamond'  => $font('EB Garamond (classic Garamond)', 'EB Garamond', 'serif', ['normal' => 'EBGaramond-Regular.ttf', 'bold' => 'EBGaramond-Bold.ttf', 'italic' => 'EBGaramond-Italic.ttf', 'bold_italic' => 'EBGaramond-BoldItalic.ttf']),
                'baskerville'  => $font('Libre Baskerville (traditional)', 'Libre Baskerville', 'serif', ['normal' => 'LibreBaskerville-Regular.ttf', 'bold' => 'LibreBaskerville-Bold.ttf', 'italic' => 'LibreBaskerville-Italic.ttf', 'bold_italic' => 'LibreBaskerville-BoldItalic.ttf']),
                'cormorant'    => $font('Cormorant Garamond (elegant display)', 'Cormorant Garamond', 'serif', ['normal' => 'CormorantGaramond-Regular.ttf', 'bold' => 'CormorantGaramond-Bold.ttf', 'italic' => 'CormorantGaramond-Italic.ttf', 'bold_italic' => 'CormorantGaramond-BoldItalic.ttf']),
            ],
            // Messages, programme, lists and captions.
            'sans' => [
                'dejavu-sans'  => ['label' => 'DejaVu Sans (default)', 'stack' => "'DejaVu Sans', sans-serif", 'files' => []],
                'poppins'      => ['label' => 'Poppins', 'family' => 'YB Poppins', 'stack' => "'YB Poppins', 'DejaVu Sans', sans-serif", 'files' => [
                    'normal' => $public('Poppins/Poppins-Regular.ttf'), 'bold' => $public('Poppins/Poppins-Bold.ttf'),
                    'italic' => $public('Poppins/Poppins-Italic.ttf'),  'bold_italic' => $public('Poppins/Poppins-BoldItalic.ttf'),
                ]],
                'inter'        => ['label' => 'Inter', 'family' => 'YB Inter', 'stack' => "'YB Inter', 'DejaVu Sans', sans-serif", 'files' => [
                    'normal' => $public('Inter/static/Inter_18pt-Regular.ttf'), 'bold' => $public('Inter/static/Inter_18pt-Bold.ttf'),
                    'italic' => $public('Inter/static/Inter_18pt-Italic.ttf'),  'bold_italic' => $public('Inter/static/Inter_18pt-BoldItalic.ttf'),
                ]],
                'lato'         => $font('Lato (friendly, clear)', 'Lato', 'sans', ['normal' => 'Lato-Regular.ttf', 'bold' => 'Lato-Bold.ttf', 'italic' => 'Lato-Italic.ttf', 'bold_italic' => 'Lato-BoldItalic.ttf']),
                'pt-sans'      => $font('PT Sans (compact, readable)', 'PT Sans', 'sans', ['normal' => 'PT_Sans-Web-Regular.ttf', 'bold' => 'PT_Sans-Web-Bold.ttf', 'italic' => 'PT_Sans-Web-Italic.ttf', 'bold_italic' => 'PT_Sans-Web-BoldItalic.ttf']),
                'fira-sans'    => $font('Fira Sans (modern)', 'Fira Sans', 'sans', ['normal' => 'FiraSans-Regular.ttf', 'bold' => 'FiraSans-Bold.ttf', 'italic' => 'FiraSans-Italic.ttf', 'bold_italic' => 'FiraSans-BoldItalic.ttf']),
                'helvetica'    => ['label' => 'Helvetica', 'stack' => 'Helvetica, Arial, sans-serif', 'files' => []],
                'montserrat'   => $font('Montserrat (geometric)', 'Montserrat', 'sans', ['normal' => 'Montserrat-Regular.ttf', 'bold' => 'Montserrat-Bold.ttf', 'italic' => 'Montserrat-Italic.ttf', 'bold_italic' => 'Montserrat-BoldItalic.ttf']),
                'open-sans'    => $font('Open Sans (neutral, clear)', 'Open Sans', 'sans', ['normal' => 'OpenSans-Regular.ttf', 'bold' => 'OpenSans-Bold.ttf', 'italic' => 'OpenSans-Italic.ttf', 'bold_italic' => 'OpenSans-BoldItalic.ttf']),
                'roboto'       => $font('Roboto (clean)', 'Roboto', 'sans', ['normal' => 'Roboto-Regular.ttf', 'bold' => 'Roboto-Bold.ttf', 'italic' => 'Roboto-Italic.ttf', 'bold_italic' => 'Roboto-BoldItalic.ttf']),
                'nunito'       => $font('Nunito (rounded)', 'Nunito', 'sans', ['normal' => 'Nunito-Regular.ttf', 'bold' => 'Nunito-Bold.ttf', 'italic' => 'Nunito-Italic.ttf', 'bold_italic' => 'Nunito-BoldItalic.ttf']),
                'raleway'      => $font('Raleway (light, stylish)', 'Raleway', 'sans', ['normal' => 'Raleway-Regular.ttf', 'bold' => 'Raleway-Bold.ttf', 'italic' => 'Raleway-Italic.ttf', 'bold_italic' => 'Raleway-BoldItalic.ttf']),
                'source-sans'  => $font('Source Sans 3 (plain, readable)', 'Source Sans', 'sans', ['normal' => 'SourceSans3-Regular.ttf', 'bold' => 'SourceSans3-Bold.ttf', 'italic' => 'SourceSans3-Italic.ttf', 'bold_italic' => 'SourceSans3-BoldItalic.ttf']),
                'work-sans'    => $font('Work Sans (friendly)', 'Work Sans', 'sans', ['normal' => 'WorkSans-Regular.ttf', 'bold' => 'WorkSans-Bold.ttf', 'italic' => 'WorkSans-Italic.ttf', 'bold_italic' => 'WorkSans-BoldItalic.ttf']),
            ],
        ];
    }

    /**
     * Every font once, by key, whatever its role: the choices for highlighted
     * words in a formatted message. "classic" is left out (it is DejaVu Serif).
     */
    public static function allFonts(): array
    {
        $all = [];
        foreach (self::fonts() as $fonts) {
            foreach ($fonts as $key => $font) {
                if ($key !== 'classic') {
                    $all[$key] ??= $font;
                }
            }
        }
        return $all;
    }

    /** Font names for the builder's pickers, by role. */
    public static function fontChoices(): array
    {
        return array_map(
            fn(array $role) => array_map(fn(array $font) => $font['label'], $role),
            self::fonts()
        );
    }

    /**
     * What the builder needs to show a sample of each font in the browser: the
     * regular (and italic) file's public URL and a CSS fallback stack.
     *
     * The DejaVu defaults are built into the PDF renderer, so they have no files
     * of their own; most computers do not have them either, so the browser gets
     * copies of them to show what will print.
     */
    public static function fontSamples(): array
    {
        $root    = str_replace('\\', '/', public_path());
        $publicUrl = function (?string $file) use ($root): ?string {
            $file = str_replace('\\', '/', (string) $file);
            return $file !== '' && str_starts_with($file, $root) && is_file($file) ? asset(ltrim(substr($file, strlen($root)), '/')) : null;
        };
        $dejavu = [
            'DejaVu Serif' => ['normal' => 'DejaVuSerif.ttf', 'italic' => 'DejaVuSerif-Italic.ttf'],
            'DejaVu Sans'  => ['normal' => 'DejaVuSans.ttf'],
        ];

        $samples = [];
        foreach (self::fonts() as $role => $fonts) {
            foreach ($fonts as $key => $font) {
                $files = $font['files'];
                if (!$files && preg_match("/^'(DejaVu (?:Serif|Sans))'/", $font['stack'], $m)) {
                    $files = array_map(fn($f) => public_path('fonts/yearbook/' . $f), $dejavu[$m[1]]);
                }
                $url = $publicUrl($files['normal'] ?? null);
                $samples[$role][$key] = [
                    'family'     => $url ? "YBP {$role} {$key}" : null,
                    'url'        => $url,
                    'italic_url' => $url ? $publicUrl($files['italic'] ?? null) : null,
                    'stack'      => $font['stack'],
                ];
            }
        }
        return $samples;
    }

    /**
     * CSS placed ahead of the yearbook stylesheet: registers the chosen fonts and
     * sets the variables the stylesheet reads.
     */
    public static function styleCss(array $style, array $extraFonts = []): string
    {
        $fonts = self::fonts();
        $css   = '';
        $done  = [];
        $vars  = [];

        // The three role fonts, then any font picked for highlighted words in a
        // formatted message (see YearbookRichText::fontKeys).
        $register = [];
        foreach (['script', 'serif', 'sans'] as $role) {
            $font = $fonts[$role][$style["font_{$role}"]];
            $vars[] = "--yb-{$role}: {$font['stack']};";
            $register[] = $font;
        }
        $all = self::allFonts();
        foreach ($extraFonts as $key) {
            if (isset($all[$key])) {
                $register[] = $all[$key];
            }
        }

        foreach ($register as $font) {
            if (empty($font['files']) || isset($done[$font['family']])) {
                continue;
            }
            $done[$font['family']] = true;

            // The renderer only uses a family for a style it has a file for, so a
            // font shipped in one style is registered for all four.
            $files = $font['files'];
            $files += [
                'bold'        => $files['normal'],
                'italic'      => $files['normal'],
                'bold_italic' => $files['bold'] ?? $files['italic'] ?? $files['normal'],
            ];

            foreach ($files as $variant => $file) {
                if (!is_file($file)) {
                    continue;
                }
                $weight = str_contains($variant, 'bold') ? 'bold' : 'normal';
                $fstyle = str_contains($variant, 'italic') ? 'italic' : 'normal';
                $url    = str_replace('\\', '/', $file);
                $css   .= "@font-face { font-family: '{$font['family']}'; src: url('{$url}') format('truetype'); font-weight: {$weight}; font-style: {$fstyle}; }\n";
            }
        }

        $vars[] = "--yb-accent: {$style['accent_color']};";

        return $css . 'html { ' . implode(' ', $vars) . " }\n";
    }

    // Apply the text-size percentage to the body-copy sizes of the stylesheet
    // (the ones followed by a "scales" comment). Headings and tightly packed
    // layouts keep their designed size so a page can never overflow.
    /**
     * Apply the text sizes. Sizes marked "scales" are reading text (body size);
     * other sizes in a rule set in the heading font follow the heading size, and
     * those in the names font follow the names size. Everything else is fixed.
     *
     * @param int|array $scale body percent, or a style array with font_scale / heading_scale / name_scale
     */
    public static function scaleCss(string $css, int|array $scale): string
    {
        $pct = is_array($scale)
            ? ['body' => (int) ($scale['font_scale'] ?? 100), 'heading' => (int) ($scale['heading_scale'] ?? 100), 'name' => (int) ($scale['name_scale'] ?? 100)]
            : ['body' => $scale, 'heading' => 100, 'name' => 100];

        if ($pct['body'] === 100 && $pct['heading'] === 100 && $pct['name'] === 100) {
            return $css;
        }

        return preg_replace_callback('/([^{}]*)\{([^{}]*)\}/', function ($rule) use ($pct) {
            $role = str_contains($rule[2], 'var(--yb-script)') ? 'heading'
                : (str_contains($rule[2], 'var(--yb-serif)') ? 'name' : null);

            $body = preg_replace_callback('/font-size:\s*([\d.]+)px(\s*;\s*\/\* scales)?/', function ($f) use ($pct, $role) {
                $percent = !empty($f[2]) ? $pct['body'] : ($role ? $pct[$role] : 100);
                return $percent === 100 ? $f[0] : 'font-size: ' . round((float) $f[1] * $percent / 100, 2) . 'px' . ($f[2] ?? '');
            }, $rule[2]);

            return $rule[1] . '{' . $body . '}';
        }, $css);
    }
}
