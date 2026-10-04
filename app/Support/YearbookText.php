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
        'font_scale'   => 100,
        'accent_color' => '#9b1c1c',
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
                $f('comm_title', 'Page heading', 'The {ordinal} Annual Commencement Exercises', 'text', '{ordinal} becomes the commencement number, e.g. 79th.'),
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
        $style['font_scale'] = max(90, min(110, (int) $style['font_scale']));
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
        $bundled = fn(string $file) => resource_path('fonts/yearbook/' . $file);
        $public  = fn(string $file) => public_path('css/' . $file);

        $cinzel = [
            'label'  => 'Cinzel (engraved capitals)',
            'family' => 'YB Cinzel',
            'stack'  => "'YB Cinzel', 'DejaVu Serif', serif",
            'files'  => ['normal' => $public('Cinzel/static/Cinzel-Regular.ttf'), 'bold' => $public('Cinzel/static/Cinzel-Bold.ttf')],
        ];

        return [
            'script' => [
                'classic'     => ['label' => 'Classic Italic Serif (default)', 'stack' => "'DejaVu Serif', serif", 'files' => []],
                'great-vibes' => ['label' => 'Great Vibes (flowing script)', 'family' => 'YB Great Vibes', 'stack' => "'YB Great Vibes', 'DejaVu Serif', serif", 'files' => ['normal' => $bundled('GreatVibes-Regular.ttf')]],
                'pinyon'      => ['label' => 'Pinyon Script (formal script)', 'family' => 'YB Pinyon', 'stack' => "'YB Pinyon', 'DejaVu Serif', serif", 'files' => ['normal' => $bundled('PinyonScript-Regular.ttf')]],
                'alex-brush'  => ['label' => 'Alex Brush (brush script)', 'family' => 'YB Alex Brush', 'stack' => "'YB Alex Brush', 'DejaVu Serif', serif", 'files' => ['normal' => $bundled('AlexBrush-Regular.ttf')]],
                'cinzel'      => $cinzel,
            ],
            'serif' => [
                'dejavu-serif' => ['label' => 'DejaVu Serif (default)', 'stack' => "'DejaVu Serif', serif", 'files' => []],
                'crimson'      => ['label' => 'Crimson Text (book serif)', 'family' => 'YB Crimson', 'stack' => "'YB Crimson', 'DejaVu Serif', serif", 'files' => [
                    'normal' => $bundled('CrimsonText-Regular.ttf'), 'bold' => $bundled('CrimsonText-Bold.ttf'),
                    'italic' => $bundled('CrimsonText-Italic.ttf'),  'bold_italic' => $bundled('CrimsonText-BoldItalic.ttf'),
                ]],
                'cinzel'       => $cinzel,
                'times'        => ['label' => 'Times', 'stack' => "'Times New Roman', Times, serif", 'files' => []],
            ],
            'sans' => [
                'dejavu-sans' => ['label' => 'DejaVu Sans (default)', 'stack' => "'DejaVu Sans', sans-serif", 'files' => []],
                'poppins'     => ['label' => 'Poppins', 'family' => 'YB Poppins', 'stack' => "'YB Poppins', 'DejaVu Sans', sans-serif", 'files' => [
                    'normal' => $public('Poppins/Poppins-Regular.ttf'), 'bold' => $public('Poppins/Poppins-Bold.ttf'),
                    'italic' => $public('Poppins/Poppins-Italic.ttf'),  'bold_italic' => $public('Poppins/Poppins-BoldItalic.ttf'),
                ]],
                'inter'       => ['label' => 'Inter', 'family' => 'YB Inter', 'stack' => "'YB Inter', 'DejaVu Sans', sans-serif", 'files' => [
                    'normal' => $public('Inter/static/Inter_18pt-Regular.ttf'), 'bold' => $public('Inter/static/Inter_18pt-Bold.ttf'),
                    'italic' => $public('Inter/static/Inter_18pt-Italic.ttf'),  'bold_italic' => $public('Inter/static/Inter_18pt-BoldItalic.ttf'),
                ]],
                'helvetica'   => ['label' => 'Helvetica', 'stack' => 'Helvetica, Arial, sans-serif', 'files' => []],
            ],
        ];
    }

    /** {role: {key: label}} for the font pickers. */
    public static function fontChoices(): array
    {
        return array_map(
            fn(array $role) => array_map(fn(array $font) => $font['label'], $role),
            self::fonts()
        );
    }

    /**
     * CSS placed ahead of the yearbook stylesheet: registers the chosen fonts and
     * sets the variables the stylesheet reads.
     */
    public static function styleCss(array $style): string
    {
        $fonts = self::fonts();
        $css   = '';
        $done  = [];
        $vars  = [];

        foreach (['script', 'serif', 'sans'] as $role) {
            $font = $fonts[$role][$style["font_{$role}"]];
            $vars[] = "--yb-{$role}: {$font['stack']};";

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
    public static function scaleCss(string $css, int $percent): string
    {
        if ($percent === 100) {
            return $css;
        }

        return preg_replace_callback(
            '/font-size:\s*([\d.]+)px(?=;\s*\/\* scales)/',
            fn($m) => 'font-size: ' . round((float) $m[1] * $percent / 100, 2) . 'px',
            $css
        );
    }
}
