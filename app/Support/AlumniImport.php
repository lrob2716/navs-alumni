<?php

namespace App\Support;

use App\Models\Alumni;
use App\Models\Strand;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Reads a graduate list (Excel .xlsx/.xls or CSV) with PhpSpreadsheet and
 * checks every row before anything is saved. Used by Alumni → Import.
 *
 * Expected columns (any order, header names are forgiving):
 *   first_name, last_name  (or a single "name" / "full name" column)
 *   email, strand, year_graduated, section (optional)
 */
class AlumniImport
{
    public const MAX_ROWS = 2000;

    private const ALIASES = [
        'first_name'     => ['first_name', 'first name', 'firstname', 'given name', 'pangalan'],
        'last_name'      => ['last_name', 'last name', 'lastname', 'surname', 'family name', 'apelyido'],
        'name'           => ['name', 'full name', 'fullname', 'full_name', 'graduate'],
        'email'          => ['email', 'e-mail', 'email address'],
        'strand'         => ['strand', 'track', 'course'],
        'year_graduated' => ['year_graduated', 'year graduated', 'year', 'batch', 'batch year', 'graduation year', 'sy'],
        'section'        => ['section', 'class', 'advisory'],
    ];

    /** @return array{rows?: array, counts?: array, error?: string} */
    public function read(string $path, string $extension): array
    {
        if (in_array(strtolower($extension), ['xlsx'], true) && !$this->zipSizeIsSafe($path)) {
            return ['error' => 'This spreadsheet is unusually large inside. Save it again as .xlsx or .csv with only the graduate list.'];
        }

        try {
            $type   = match (strtolower($extension)) { 'csv', 'txt' => 'Csv', 'xls' => 'Xls', default => 'Xlsx' };
            $reader = IOFactory::createReader($type);
            if ($type === 'Csv') {
                $reader->setInputEncoding('UTF-8');
                $reader->setDelimiter($this->guessDelimiter($path));
            }
            $reader->setReadDataOnly(true);
            $sheet = $reader->load($path)->getActiveSheet();
            $data  = $sheet->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return ['error' => 'The file could not be read. Save it as .xlsx or .csv and try again.'];
        }

        // Drop empty rows; the first remaining row is the header.
        $data = array_values(array_filter($data, fn($r) => count(array_filter($r, fn($v) => trim((string) $v) !== '')) > 0));
        if (count($data) < 2) {
            return ['error' => 'The file has no graduate rows under the header.'];
        }
        if (count($data) - 1 > self::MAX_ROWS) {
            return ['error' => 'Please import at most ' . self::MAX_ROWS . ' rows at a time.'];
        }

        $map = $this->mapHeader(array_shift($data));
        $missing = array_diff(['email', 'strand', 'year_graduated'], array_keys($map));
        if (!isset($map['name']) && !(isset($map['first_name']) && isset($map['last_name']))) {
            $missing[] = 'first_name + last_name (or name)';
        }
        if ($missing) {
            return ['error' => 'Missing column(s): ' . implode(', ', $missing) . '. Download the template to see the expected headers.'];
        }

        $strands  = Strand::pluck('code')->map(fn($c) => strtoupper($c))->all();
        $existing = Alumni::pluck('email')->map(fn($e) => strtolower($e))->flip();
        $seen     = [];
        $rows     = [];

        foreach ($data as $i => $raw) {
            $get = fn($key) => isset($map[$key]) ? trim((string) ($raw[$map[$key]] ?? '')) : '';

            $first = $get('first_name');
            $last  = $get('last_name');
            if (($first === '' || $last === '') && $get('name') !== '') {
                [$first, $last] = $this->splitName($get('name'));
            }
            $row = [
                'line'           => $i + 2,                       // spreadsheet row number
                'first_name'     => $this->clean($first),
                'last_name'      => $this->clean($last),
                'email'          => strtolower($get('email')),
                'strand'         => strtoupper($get('strand')),
                'year_graduated' => (int) preg_replace('/\D/', '', substr($get('year_graduated'), -4)),
                'section'        => $this->clean($get('section')),
                'errors'         => [],
            ];

            if ($row['first_name'] === '' || $row['last_name'] === '') $row['errors'][] = 'First and last name are required';
            if (!filter_var($row['email'], FILTER_VALIDATE_EMAIL))     $row['errors'][] = 'Email is missing or invalid';
            if (!in_array($row['strand'], $strands, true))             $row['errors'][] = "Unknown strand \"{$row['strand']}\"";
            if ($row['year_graduated'] < 1990 || $row['year_graduated'] > (int) date('Y') + 1) $row['errors'][] = 'Year must be between 1990 and ' . (date('Y') + 1);
            if (mb_strlen($row['first_name'] . $row['last_name']) > 190) $row['errors'][] = 'Name is too long';

            if (!$row['errors']) {
                if (isset($existing[$row['email']]))  { $row['status'] = 'skip'; $row['note'] = 'Already on record'; }
                elseif (isset($seen[$row['email']]))  { $row['status'] = 'skip'; $row['note'] = 'Same email as row ' . $seen[$row['email']]; }
                else                                   { $row['status'] = 'new'; $seen[$row['email']] = $row['line']; }
            } else {
                $row['status'] = 'error';
            }
            $rows[] = $row;
        }

        return [
            'rows'   => $rows,
            'counts' => [
                'new'   => count(array_filter($rows, fn($r) => $r['status'] === 'new')),
                'skip'  => count(array_filter($rows, fn($r) => $r['status'] === 'skip')),
                'error' => count(array_filter($rows, fn($r) => $r['status'] === 'error')),
            ],
        ];
    }

    /** An .xlsx unpacks to at most 50 MB in at most 200 parts (zip-bomb guard). */
    private function zipSizeIsSafe(string $path): bool
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) return false;
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $total += (int) ($zip->statIndex($i)['size'] ?? 0);
        }
        $ok = $zip->numFiles <= 200 && $total <= 50 * 1024 * 1024;
        $zip->close();
        return $ok;
    }

    private function mapHeader(array $header): array
    {
        $map = [];
        foreach ($header as $index => $label) {
            $norm = strtolower(trim(preg_replace('/\s+/', ' ', str_replace("\xEF\xBB\xBF", '', (string) $label))));
            foreach (self::ALIASES as $key => $names) {
                if (!isset($map[$key]) && in_array($norm, $names, true)) { $map[$key] = $index; break; }
            }
        }
        return $map;
    }

    /** "Dela Cruz, Juan" or "Juan Dela Cruz" → [first, last]. */
    private function splitName(string $name): array
    {
        $name = $this->clean($name);
        if (str_contains($name, ',')) {
            [$last, $first] = array_map('trim', explode(',', $name, 2));
            return [$first, $last];
        }
        $parts = explode(' ', $name);
        $last  = array_pop($parts);
        return [implode(' ', $parts), $last];
    }

    private function clean(string $v): string
    {
        return trim(preg_replace('/\s+/u', ' ', $v));
    }

    private function guessDelimiter(string $path): string
    {
        $line = (string) fgets(fopen($path, 'r'));
        $counts = [',' => substr_count($line, ','), ';' => substr_count($line, ';'), "\t" => substr_count($line, "\t")];
        arsort($counts);
        return array_key_first($counts);
    }
}
