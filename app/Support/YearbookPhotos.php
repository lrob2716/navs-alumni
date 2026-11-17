<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * File store for every picture that appears in the yearbook builder.
 *
 * Pictures live in public/images/yearbook and are addressed by a "base" name
 * (file name without extension), e.g. "commencement-photo-2024-3".
 */
class YearbookPhotos
{
    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    // Longest edge kept for an uploaded picture. Anything larger only makes the PDF heavier.
    private const MAX_EDGE = 2000;

    // Full-page artwork. Each slot can be overridden per batch year; when it isn't,
    // the shared default file (same base without the year) is used.
    public const PAGE_IMAGES = [
        'cover'         => ['base' => 'cover',              'label' => 'Front Cover',                 'hint' => 'Full-page cover artwork'],
        'vm_bg'         => ['base' => 'vision-mission-bg',  'label' => 'Vision & Mission Background', 'hint' => 'Photo behind the Vision / Mission card'],
        'hymn_bg'       => ['base' => 'hymn-bg',            'label' => 'Hymn Page Background',        'hint' => 'Photo behind the school hymn'],
        'messages_bg'   => ['base' => 'messages-page-bg',   'label' => 'Messages Background',         'hint' => 'Paper texture behind the messages'],
        'faculty'       => ['base' => 'faculty-photo',      'label' => 'Faculty Group Photo',         'hint' => 'Shown above the faculty list'],
        'cover_story'   => ['base' => 'cover-story',        'label' => 'Cover Story Picture',         'hint' => 'Small picture beside the cover story'],
        'grad_bg_left'  => ['base' => 'graduates-bg-left',  'label' => 'Graduates Page (left)',       'hint' => 'Background of left-hand graduate pages'],
        'grad_bg_right' => ['base' => 'graduates-bg-right', 'label' => 'Graduates Page (right)',      'hint' => 'Background of right-hand graduate pages'],
        'honor_footer'  => ['base' => 'footer-honor',       'label' => 'Honor Page Footer',           'hint' => 'Banner at the bottom of the first honors page'],
        'grad_footer'   => ['base' => 'footer-graduates',   'label' => 'Graduates Footer',            'hint' => 'Banner at the bottom of the second honors page'],
        'wfth_border'   => ['base' => 'border',             'label' => 'Words From The Heart Frame',  'hint' => 'Decorative border frame'],
    ];

    public const PERSONS = ['secretary', 'principal', 'mayor', 'adviser'];

    public static function dir(): string
    {
        $dir = public_path('images/yearbook');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public static function slug(string $value, string $fallback = 'section'): string
    {
        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($value)));
        return trim($slug, '-') ?: $fallback;
    }

    /**
     * Base name used when SAVING a picture of the given type.
     */
    public static function base(string $type, int $year, array $p = []): string
    {
        return match ($type) {
            'person'          => "{$p['who']}-photo-{$year}",
            'commencement'    => "commencement-photo-{$year}-" . (int) $p['slot'],
            'honor'           => "honor-photo-{$year}-" . (int) $p['slot'],
            'section_adviser' => "section-{$year}-" . self::slug($p['strand']) . '-' . self::slug($p['name']),
            'section_class'   => "section-class-{$year}-" . self::slug($p['strand']) . '-' . self::slug($p['name']),
            'words_heart'     => "words-heart-{$year}-" . (int) $p['index'],
            'places'          => "places-{$year}-" . (int) $p['index'],
            'staff'           => "staff-{$year}-" . self::slug($p['name']),
            'moderators'      => "staff-moderators-{$year}",
            'page'            => self::PAGE_IMAGES[$p['slot']]['base'] . "-{$year}",
        };
    }

    /**
     * Every base name to try when READING a picture: the batch's own file first,
     * then the shared defaults older uploads were saved under.
     */
    public static function candidates(string $type, int $year, array $p = []): array
    {
        $bases = [self::base($type, $year, $p)];

        switch ($type) {
            case 'person':
                $bases[] = "{$p['who']}-photo";
                break;
            case 'commencement':
                $bases[] = 'commencement-photo-' . (int) $p['slot'];
                break;
            case 'section_class':
                $bases[] = "section-class-{$year}-" . self::slug($p['strand']);
                break;
            case 'page':
                $bases[] = self::PAGE_IMAGES[$p['slot']]['base'];
                break;
        }

        return $bases;
    }

    /** Absolute path of the first candidate that exists. */
    public static function find(string ...$bases): ?string
    {
        $dir = self::dir();
        foreach ($bases as $base) {
            foreach (self::EXTENSIONS as $ext) {
                $path = "{$dir}/{$base}.{$ext}";
                if (is_file($path)) {
                    return $path;
                }
            }
        }
        return null;
    }

    public static function path(string $type, int $year, array $p = []): ?string
    {
        $path = self::find(...self::candidates($type, $year, $p));

        // The original cover shipped outside the yearbook folder.
        if (!$path && $type === 'page' && $p['slot'] === 'cover' && is_file(public_path('images/front-page.png'))) {
            $path = public_path('images/front-page.png');
        }

        return $path;
    }

    /** Browser URL (cache-busted) for the builder. */
    public static function url(string $type, int $year, array $p = []): ?string
    {
        return self::pathUrl(self::path($type, $year, $p));
    }

    /** True when the batch has its own picture (not just the shared default). */
    public static function isCustom(string $type, int $year, array $p = []): bool
    {
        return self::find(self::base($type, $year, $p)) !== null;
    }

    public static function pathUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        $relative = ltrim(str_replace('\\', '/', substr($path, strlen(public_path()))), '/');
        return asset($relative) . '?v=' . filemtime($path);
    }

    /** Inline data URI for the PDF renderer ('' when missing). */
    public static function data(string $type, int $year, array $p = []): string
    {
        return self::pathData(self::path($type, $year, $p));
    }

    public static function pathData(?string $path): string
    {
        if (!$path || !is_file($path)) {
            return '';
        }
        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = $ext === 'jpg' ? 'jpeg' : $ext;
        return 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($path));
    }

    /** Save an upload under the given base, replacing any earlier file. Returns the new path. */
    public static function store(string $base, UploadedFile $file): string
    {
        self::delete($base);

        $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension());
        if ($ext === 'jpeg' || !in_array($ext, self::EXTENSIONS, true)) {
            $ext = 'jpg';
        }

        $file->move(self::dir(), "{$base}.{$ext}");
        $path = self::dir() . "/{$base}.{$ext}";
        self::optimise($path);

        return $path;
    }

    public static function delete(string $base): bool
    {
        $removed = false;
        foreach (self::EXTENSIONS as $ext) {
            $path = self::dir() . "/{$base}.{$ext}";
            if (is_file($path)) {
                unlink($path);
                $removed = true;
            }
        }
        return $removed;
    }

    /** Exchange the pictures stored under two bases (either may be empty). */
    public static function swap(string $a, string $b): void
    {
        $pathA = self::find($a);
        $pathB = self::find($b);
        $dir   = self::dir();

        $tmp = null;
        if ($pathA) {
            $tmp = "{$dir}/.swap-" . uniqid() . '.' . pathinfo($pathA, PATHINFO_EXTENSION);
            rename($pathA, $tmp);
        }
        if ($pathB) {
            rename($pathB, "{$dir}/{$a}." . pathinfo($pathB, PATHINFO_EXTENSION));
        }
        if ($tmp) {
            rename($tmp, "{$dir}/{$b}." . pathinfo($tmp, PATHINFO_EXTENSION));
        }
    }

    /** [index => path] for numbered pictures such as "places-2024-3.jpg", in order. */
    public static function indexed(string $prefix): array
    {
        $found = [];
        foreach (glob(self::dir() . "/{$prefix}-*.*") ?: [] as $path) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '-(\d+)\.(jpg|jpeg|png|webp)$/i', basename($path), $m)) {
                $found[(int) $m[1]] = $path;
            }
        }
        ksort($found);
        return $found;
    }

    public static function nextIndex(string $prefix): int
    {
        $indices = array_keys(self::indexed($prefix));
        return $indices ? max($indices) + 1 : 1;
    }

    /**
     * Straighten phone photos (EXIF rotation is ignored by the PDF renderer) and
     * scale down oversized pictures. Never fatal: on any problem the file is kept as uploaded.
     */
    /**
     * Resize, fix rotation, and re-encode the image. Re-encoding always happens
     * ($stripMetadata), which drops EXIF data such as the GPS location where a
     * phone photo was taken.
     */
    public static function optimise(string $path, int $maxEdge = self::MAX_EDGE, bool $stripMetadata = true): void
    {
        if (!function_exists('imagecreatetruecolor') || !is_file($path)) {
            return;
        }

        try {
            $info = @getimagesize($path);
            if (!$info) {
                return;
            }
            [$width, $height, $type] = $info;

            $angle = 0;
            if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
                $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
            }

            $scale = min(1, $maxEdge / max($width, $height));
            if ($scale >= 1 && $angle === 0 && !$stripMetadata) {
                return;
            }

            $source = match ($type) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
                IMAGETYPE_PNG  => @imagecreatefrompng($path),
                IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
                default        => false,
            };
            if (!$source) {
                return;
            }

            $newW   = max(1, (int) round($width * $scale));
            $newH   = max(1, (int) round($height * $scale));
            $target = imagecreatetruecolor($newW, $newH);

            if ($type !== IMAGETYPE_JPEG) {
                imagealphablending($target, false);
                imagesavealpha($target, true);
            }
            imagecopyresampled($target, $source, 0, 0, 0, 0, $newW, $newH, $width, $height);

            if ($angle !== 0) {
                $target = imagerotate($target, $angle, 0);
            }

            match ($type) {
                IMAGETYPE_JPEG => imagejpeg($target, $path, 88),
                IMAGETYPE_PNG  => imagepng($target, $path, 6),
                IMAGETYPE_WEBP => imagewebp($target, $path, 88),
            };
        } catch (\Throwable $e) {
            // Keep the original upload.
        }
    }
}
