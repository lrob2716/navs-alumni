<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use App\Models\Alumni;
use App\Models\AlumnusProfile;
use App\Models\Yearbook;
use App\Models\YearbookProgramme;
use App\Models\YearbookAdviser;
use App\Models\YearbookSection;
use App\Models\YearbookStaff;
use App\Models\YearbookStaffPage;
use App\Models\YearbookVerse;
use App\Models\YearbookRequest;
use App\Models\Conversation;
use App\Models\Message;

class YearbookGeneratorController extends Controller
{
    // ─── Programme structure (fixed) ─────────────────────────────────────────

    private function programmeStructure(): array
    {
        return [
            ['I',     'Pinning of Ribbons to the Graduates'],
            ['II',    'Processional'],
            ['III',   'Prayer'],
            ['IV',    'Pambansang Awit'],
            ['V',     'Welcome Address'],
            ['VI',    'Message'],
            ['VII',   'Presentation of Candidates for Graduation'],
            ['VIII',  'Recommendation of Candidates for Graduation'],
            ['IX',    'Confirmation of Graduation'],
            ['X',     'Awarding of Certificates of Graduation (to be assisted by)'],
            ['XI',    'Message'],
            ['XII',   'Commencement Message'],
            ['XIII',  'Introduction of the Guest Speaker'],
            ['XIV',   'Message'],
            ['XV',    'Awarding of Medals to the Honor Students'],
            ['XVI',   'Awarding of Special Awards'],
            ['XVII',  'Valedictory Address'],
            ['XVIII', 'Commencement Song'],
            ['XIX',   'Tribute to the Parents'],
            ['XX',    'Pledge of Commitment'],
            ['XXI',   'Induction of Graduates to Alumni Association'],
            ['XXII',  'Loyalty Song'],
            ['XXIII', 'Recessional'],
            ['XXIV',  'Bouquet Offering, Gift Giving and Picture Taking'],
        ];
    }

    private function defaultPresenters(): array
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

    private function defaultExtras(): array
    {
        return [
            'date_time'   => '',
            'caption'     => 'Graduation is a time for reflection on the labor of the past, the accomplishment of the present, and the possibilities of the future.',
            'emcee_name'  => '',
            'emcee_title' => 'T-III, Emcee',
        ];
    }

    private function resolveProgramme(int $batchYear): array
    {
        $structure = $this->programmeStructure();
        try {
            $saved = YearbookProgramme::where('batch_year', $batchYear)->first();
        } catch (\Exception $e) {
            Log::warning('yearbook_programmes table unavailable, using defaults: ' . $e->getMessage());
            $saved = null;
        }
        $presenters = $saved ? ($saved->presenters ?? $this->defaultPresenters()) : $this->defaultPresenters();

        return array_map(function ($row, $i) use ($presenters) {
            return [
                'number'    => $row[0],
                'activity'  => $row[1],
                'presenter' => $presenters[$i] ?? '',
            ];
        }, $structure, array_keys($structure));
    }

    private function resolveExtras(int $batchYear): array
    {
        try {
            $saved = YearbookProgramme::where('batch_year', $batchYear)->first();
        } catch (\Exception $e) {
            $saved = null;
        }
        return array_merge($this->defaultExtras(), $saved?->extras ?? []);
    }

    // ─── Honor students ───────────────────────────────────────────────────────

    private function defaultHonors(): array
    {
        // 10 honor slots. Titles are editable; name/message blank by default.
        $titles = [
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
        return array_map(fn($t) => ['name' => '', 'title' => $t, 'message' => ''], $titles);
    }

    private function resolveHonors(int $batchYear): array
    {
        try {
            $saved = YearbookProgramme::where('batch_year', $batchYear)->first();
        } catch (\Exception $e) {
            $saved = null;
        }
        $defaults = $this->defaultHonors();
        $stored   = $saved?->honors ?? [];

        // Merge stored over defaults slot-by-slot so titles persist if blank.
        return array_map(function ($def, $i) use ($stored) {
            $row = $stored[$i] ?? [];
            return [
                'name'    => $row['name']    ?? '',
                'title'   => $row['title']   ?? $def['title'],
                'message' => $row['message'] ?? '',
            ];
        }, $defaults, array_keys($defaults));
    }

    private function findHonorPhoto(int $batchYear, int $slot): string
    {
        $dir = public_path('images/yearbook');
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = "{$dir}/honor-photo-{$batchYear}-{$slot}.{$ext}";
            if (file_exists($path)) {
                $mime = $ext === 'jpg' ? 'jpeg' : $ext;
                return 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }
        return '';
    }

    private function honorPhotoUrl(int $batchYear, int $slot): ?string
    {
        $dir = public_path('images/yearbook');
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            if (file_exists("{$dir}/honor-photo-{$batchYear}-{$slot}.{$ext}")) {
                return asset("images/yearbook/honor-photo-{$batchYear}-{$slot}.{$ext}") . '?v=' . time();
            }
        }
        return null;
    }

    public function uploadHonorPhoto(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'slot'       => 'required|integer|min:1|max:10',
            'photo'      => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $dir = public_path('images/yearbook');
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $old = $dir . "/honor-photo-{$request->batch_year}-{$request->slot}.{$ext}";
            if (file_exists($old)) unlink($old);
        }

        $file = $request->file('photo');
        $ext  = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) $ext = 'jpg';
        $file->move($dir, "honor-photo-{$request->batch_year}-{$request->slot}.{$ext}");

        return response()->json([
            'success' => true,
            'message' => "Honor student photo {$request->slot} updated successfully.",
            'url'     => asset("images/yearbook/honor-photo-{$request->batch_year}-{$request->slot}.{$ext}") . '?v=' . time(),
        ]);
    }

    // ─── Commencement photo helpers ───────────────────────────────────────────

    private function findCommPhoto(int $batchYear, int $slot): string
    {
        $dir = public_path('images/yearbook');
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = "{$dir}/commencement-photo-{$batchYear}-{$slot}.{$ext}";
            if (file_exists($path)) {
                $mime = $ext === 'jpg' ? 'jpeg' : $ext;
                return 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = "{$dir}/commencement-photo-{$slot}.{$ext}";
            if (file_exists($path)) {
                $mime = $ext === 'jpg' ? 'jpeg' : $ext;
                return 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }
        return '';
    }

    private function commPhotoUrl(int $batchYear, int $slot): ?string
    {
        $dir = public_path('images/yearbook');
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            if (file_exists("{$dir}/commencement-photo-{$batchYear}-{$slot}.{$ext}")) {
                return asset("images/yearbook/commencement-photo-{$batchYear}-{$slot}.{$ext}") . '?v=' . time();
            }
        }
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            if (file_exists("{$dir}/commencement-photo-{$slot}.{$ext}")) {
                return asset("images/yearbook/commencement-photo-{$slot}.{$ext}") . '?v=' . time();
            }
        }
        return null;
    }

    // ─── Programme API ────────────────────────────────────────────────────────

    public function getProgramme(Request $request)
    {
        $request->validate(['batch_year' => 'required|digits:4|integer|min:1990|max:2099']);
        $batchYear = (int) $request->batch_year;

        $photos = [];
        for ($i = 1; $i <= 16; $i++) {
            $photos[$i] = $this->commPhotoUrl($batchYear, $i);
        }

        $honorPhotos = [];
        for ($i = 1; $i <= 10; $i++) {
            $honorPhotos[$i] = $this->honorPhotoUrl($batchYear, $i);
        }

        return response()->json([
            'items'        => $this->resolveProgramme($batchYear),
            'photos'       => $photos,
            'extras'       => $this->resolveExtras($batchYear),
            'honors'       => $this->resolveHonors($batchYear),
            'honor_photos' => $honorPhotos,
        ]);
    }

    public function saveProgramme(Request $request)
    {
        $request->validate([
            'batch_year'   => 'required|digits:4|integer|min:1990|max:2099',
            'presenters'   => 'required|array|size:24',
            'presenters.*' => 'nullable|string|max:500',
            'extras'       => 'nullable|array',
            'honors'           => 'nullable|array',
            'honors.*.name'    => 'nullable|string|max:120',
            'honors.*.title'   => 'nullable|string|max:120',
            'honors.*.message' => 'nullable|string|max:1500',
        ]);

        $extras = array_merge($this->defaultExtras(), $request->extras ?? []);

        $data = [
            'presenters' => $request->presenters,
            'extras'     => $extras,
        ];
        if ($request->has('honors')) {
            $data['honors'] = $request->honors ?? [];
        }

        YearbookProgramme::updateOrCreate(
            ['batch_year' => $request->batch_year],
            $data
        );

        return response()->json([
            'success' => true,
            'message' => "Commencement data for Batch {$request->batch_year} saved.",
        ]);
    }

    public function saveHonors(Request $request)
    {
        $request->validate([
            'batch_year'       => 'required|digits:4|integer|min:1990|max:2099',
            'honors'           => 'required|array|max:10',
            'honors.*.name'    => 'nullable|string|max:120',
            'honors.*.title'   => 'nullable|string|max:120',
            'honors.*.message' => 'nullable|string|max:1500',
        ]);

        $programme = YearbookProgramme::firstOrNew(['batch_year' => $request->batch_year]);
        if (!$programme->exists) {
            $programme->presenters = $this->defaultPresenters();
            $programme->extras     = $this->defaultExtras();
        }
        $programme->honors = $request->honors;
        $programme->save();

        return response()->json([
            'success' => true,
            'message' => "Honor students for Batch {$request->batch_year} saved.",
        ]);
    }

    // ─── Alumni batch list ────────────────────────────────────────────────────

    public function getAlumniForBatch(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4',
            'strand'     => 'nullable|string|max:50',
        ]);

        $query = Alumni::where('year_graduated', $request->batch_year);
        if ($request->strand) {
            $query->where('strand', $request->strand);
        }

        $alumniList = $query->orderBy('strand')->orderBy('name')->get();

        $mapped = $alumniList->map(function ($a) {
            $photoUrl  = null;
            $photoFile = $a->photo;

            if (!$photoFile) {
                $photoFile = AlumnusProfile::where('alumni_id', $a->id)->value('photo');
            }

            if ($photoFile) {
                $paths = [
                    $photoFile,
                    'alumni_photos/' . basename($photoFile),
                ];
                foreach ($paths as $p) {
                    if (Storage::disk('public')->exists($p)) {
                        $photoUrl = asset('storage/' . $p);
                        break;
                    }
                }
            }

            return [
                'id'              => $a->id,
                'name'            => $a->name,
                'strand'          => $a->strand,
                'section'         => $a->section ?? '',
                'email'           => $a->email,
                'initials'        => $a->initials,
                'photo'           => $photoUrl,
                'motto'           => $a->motto ?? '',
                'birthdate'       => $a->birthdate ? $a->birthdate->format('Y-m-d') : '',
                'address'         => $a->address ?? '',
                'parent_guardian' => $a->parent_guardian ?? '',
                'ambition'        => $a->ambition ?? '',
            ];
        });

        return response()->json([
            'alumni' => $mapped,
            'total'  => $mapped->count(),
        ]);
    }

    // ─── Bulk photo upload ────────────────────────────────────────────────────

    public function bulkPhotos(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'photos'     => 'required|array',
            'photos.*'   => 'image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $batchYear = $request->batch_year;
        $uploaded  = 0;
        $failed    = [];

        foreach ($request->file('photos', []) as $alumniId => $photo) {
            $alumni = Alumni::where('id', $alumniId)
                ->where('year_graduated', $batchYear)
                ->first();

            if (!$alumni) {
                $failed[] = "Alumni ID {$alumniId} not found";
                continue;
            }

            try {
                if ($alumni->photo && Storage::disk('public')->exists($alumni->photo)) {
                    Storage::disk('public')->delete($alumni->photo);
                }
                $path = $photo->store('alumni_photos', 'public');
                $alumni->update(['photo' => $path]);
                $uploaded++;
            } catch (\Exception $e) {
                $failed[] = $alumni->name;
                Log::error("Bulk photo upload failed for alumni {$alumniId}: " . $e->getMessage());
            }
        }

        return response()->json([
            'success'  => true,
            'uploaded' => $uploaded,
            'failed'   => $failed,
            'message'  => "{$uploaded} photo(s) uploaded successfully." .
                (count($failed) ? ' Failed: ' . implode(', ', $failed) : ''),
        ]);
    }

    // ─── Person photo upload ──────────────────────────────────────────────────

    public function uploadPersonPhoto(Request $request)
    {
        $request->validate([
            'type'  => 'required|in:secretary,principal,mayor,adviser',
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $dir = public_path('images/yearbook');
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $old = $dir . "/{$request->type}-photo.{$ext}";
            if (file_exists($old)) unlink($old);
        }

        $file = $request->file('photo');
        $ext  = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) $ext = 'jpg';
        $file->move($dir, "{$request->type}-photo.{$ext}");

        return response()->json([
            'success' => true,
            'message' => ucfirst($request->type) . ' photo updated successfully.',
        ]);
    }

    // ─── Commencement photo upload ────────────────────────────────────────────

    public function uploadCommencementPhoto(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'slot'       => 'required|integer|min:1|max:16',
            'photo'      => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $dir = public_path('images/yearbook');
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $old = $dir . "/commencement-photo-{$request->batch_year}-{$request->slot}.{$ext}";
            if (file_exists($old)) unlink($old);
        }

        $file = $request->file('photo');
        $ext  = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) $ext = 'jpg';
        $file->move($dir, "commencement-photo-{$request->batch_year}-{$request->slot}.{$ext}");

        return response()->json([
            'success' => true,
            'message' => "Commencement photo {$request->slot} updated successfully.",
            'url'     => asset("images/yearbook/commencement-photo-{$request->batch_year}-{$request->slot}.{$ext}") . '?v=' . time(),
        ]);
    }

    // ─── Save motto / grad info ───────────────────────────────────────────────

    public function saveMotto(Request $request)
    {
        $request->validate([
            'alumni_id'       => 'required|integer|exists:alumni,id',
            'motto'           => 'nullable|string|max:200',
            'birthdate'       => 'nullable|date',
            'address'         => 'nullable|string|max:255',
            'parent_guardian' => 'nullable|string|max:255',
            'ambition'        => 'nullable|string|max:255',
            'section'         => 'nullable|string|max:80',
        ]);

        Alumni::findOrFail($request->alumni_id)->update([
            'motto'           => $request->motto,
            'birthdate'       => $request->birthdate ?: null,
            'address'         => $request->address,
            'parent_guardian' => $request->parent_guardian,
            'ambition'        => $request->ambition,
            'section'         => $request->section,
        ]);

        return response()->json(['success' => true]);
    }

    public function bulkAssignSection(Request $request)
    {
        $request->validate([
            'batch_year'   => 'required|digits:4|integer|min:1990|max:2099',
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

    // ─── PDF view data helper ─────────────────────────────────────────────────

    private function buildViewData(int $batchYear, string $strandLabel, array $aiContent, array $alumniData, int $total, string $paperSize): array
    {
        $commProgramme = $this->resolveProgramme($batchYear);
        $commExtras    = $this->resolveExtras($batchYear);
        $honors        = $this->resolveHonors($batchYear);

        $commPhotos = [];
        for ($i = 1; $i <= 16; $i++) {
            $commPhotos[$i] = $this->findCommPhoto($batchYear, $i);
        }

        $honorPhotos = [];
        for ($i = 1; $i <= 10; $i++) {
            $honorPhotos[$i] = $this->findHonorPhoto($batchYear, $i);
        }

        // Build graduate groups by SECTION (falling back to the strand when a
        // student has no section assigned). Each group carries its own adviser.
        $isAllStrands  = (trim($strandLabel) === '' || strcasecmp($strandLabel, 'All Strands') === 0);
        $savedSections = YearbookSection::where('batch_year', $batchYear)->get();
        $secByKey = $savedSections->keyBy(fn($s) => $s->strand . '||' . $s->name);

        $groups = [];
        foreach ($alumniData as $a) {
            $strandVal = $a['strand'] ?? '';
            $secName   = trim($a['section'] ?? '');
            if ($secName === '') $secName = $strandVal !== '' ? $strandVal : 'Graduates';
            $key = $strandVal . '||' . $secName;
            if (!isset($groups[$key])) {
                // Parallelogram label: "STRAND-SECTION" only when building All Strands
                // (and the section isn't just a strand fallback); otherwise section only.
                $label = $secName;
                if ($isAllStrands && $strandVal !== '' && strcasecmp($secName, $strandVal) !== 0) {
                    $label = $strandVal . '-' . $secName;
                }
                $groups[$key] = [
                    'name'        => $secName,
                    'label'       => $label,
                    'strand'      => $strandVal,
                    'students'    => [],
                    'adviser'     => null,
                    'class_photo' => '',
                    'sort'        => 999,
                ];
            }
            $groups[$key]['students'][] = $a;
        }

        foreach ($groups as $key => $g) {
            $row = $secByKey->get($key);
            if ($row) {
                $groups[$key]['sort']    = $row->sort ?? 0;
                $groups[$key]['adviser'] = [
                    'name'    => $row->adviser_name    ?? '',
                    'title'   => $row->adviser_title   ?: 'Class Adviser',
                    'message' => $row->adviser_message ?? '',
                    'photo'   => $this->findSectionPhoto($batchYear, $g['strand'], $g['name']),
                ];
            }
            // Section group photo (shown on the class page after this section's graduates)
            $groups[$key]['class_photo'] = $this->findSectionClassPhoto($batchYear, $g['strand'], $g['name']);
        }

        $gradGroups = collect($groups)
            ->sortBy([['strand', 'asc'], ['sort', 'asc'], ['name', 'asc']])
            ->values()
            ->all();

        return array_merge([
            'batchYear'        => $batchYear,
            'strand'           => $strandLabel,
            'aiContent'        => $aiContent,
            'alumniData'       => $alumniData,
            'total'            => $total,
            'generatedAt'      => now()->format('F d, Y'),
            'paperSize'        => $paperSize,
            'commProgramme'    => $commProgramme,
            'commExtras'       => $commExtras,
            'commPhotos'       => $commPhotos,
            'honors'           => $honors,
            'honorPhotos'      => $honorPhotos,
            'gradGroups'       => $gradGroups,
            'wordsHeartPhotos' => $this->wordsHeartPhotos($batchYear),
            'wordsHeartBorder' => $this->wordsHeartBorder(),
            'placesPhotos'     => $this->placesPhotos($batchYear),
        ], array_merge($this->staffPageData($batchYear), $this->versesPageData($batchYear)));
    }

    // ─── Preview ──────────────────────────────────────────────────────────────

    public function preview(Request $request)
    {
        $request->validate([
            'batch_year'   => 'required|digits:4|integer|min:1990|max:2099',
            'strand'       => 'nullable|string|max:50',
            'ai_overrides' => 'nullable|array',
            'paper_size'   => 'nullable|in:letter,a4,legal',
        ]);

        $batchYear = (int) $request->batch_year;
        $strand    = $request->strand;
        $paperSize = $request->paper_size ?: 'letter';

        $query = Alumni::where('year_graduated', $batchYear);
        if ($strand) $query->where('strand', $strand);
        $alumniList = $query->orderBy('name')->get();

        if ($alumniList->isEmpty()) {
            $available = Alumni::whereNotNull('year_graduated')
                ->distinct()->orderByDesc('year_graduated')
                ->pluck('year_graduated')->implode(', ');
            return response()->json([
                'error' => "No alumni found for Batch {$batchYear}" .
                    ($strand ? " – {$strand}" : '') .
                    '. Available batches: ' . ($available ?: 'none yet') . '.',
            ], 404);
        }

        $missing = $this->unassignedSections($alumniList);
        if ($missing->isNotEmpty()) {
            return response()->json([
                'error'         => 'These graduates still need a section assigned. Set it on their card in Step 2 (or select several and use Assign Section): ' . $missing->implode(', '),
                'needs_section' => $missing,
            ], 422);
        }

        $strandLabel   = $strand ?: 'All Strands';
        $graduateLines = $alumniList->map(fn($a) => "- {$a->name} (Strand: {$a->strand})")->implode("\n");
        $aiContent     = $this->generateAiContent((string) $batchYear, $strandLabel, $graduateLines, $alumniList->count());

        if ($request->ai_overrides) {
            $aiContent = array_merge($aiContent, $request->ai_overrides);
        }

        $alumniData = $this->buildAlumniData($alumniList);
        $viewData   = $this->buildViewData($batchYear, $strandLabel, $aiContent, $alumniData, $alumniList->count(), $paperSize);

        try {
            $html = view('admin.yearbook-pdf', $viewData)->render();

            return response()->json([
                'success'    => true,
                'html'       => $html,
                'batch_year' => $batchYear,
                'strand'     => $strandLabel,
                'total'      => $alumniList->count(),
                'ai_content' => $aiContent,
                'paper_size' => $paperSize,
            ]);
        } catch (\Exception $e) {
            Log::error('Yearbook preview error: ' . $e->getMessage());
            return response()->json(['error' => 'Preview failed: ' . $e->getMessage()], 500);
        }
    }

    // ─── Print PDF ────────────────────────────────────────────────────────────

    public function printPdf(Request $request)
    {
        $request->validate([
            'batch_year'   => 'required|digits:4|integer|min:1990|max:2099',
            'strand'       => 'nullable|string|max:50',
            'ai_overrides' => 'nullable|array',
            'paper_size'   => 'nullable|in:letter,a4,legal',
        ]);

        $batchYear = (int) $request->batch_year;
        $strand    = $request->strand;
        $paperSize = $request->paper_size ?: 'letter';

        $query = Alumni::where('year_graduated', $batchYear);
        if ($strand) $query->where('strand', $strand);
        $alumniList = $query->orderBy('name')->get();

        if ($alumniList->isEmpty()) {
            return response()->json(['error' => "No alumni found for Batch {$batchYear}."], 404);
        }

        $missing = $this->unassignedSections($alumniList);
        if ($missing->isNotEmpty()) {
            return response()->json([
                'error'         => 'These graduates still need a section assigned. Set it on their card in Step 2 (or select several and use Assign Section): ' . $missing->implode(', '),
                'needs_section' => $missing,
            ], 422);
        }

        $strandLabel   = $strand ?: 'All Strands';
        $graduateLines = $alumniList->map(fn($a) => "- {$a->name} (Strand: {$a->strand})")->implode("\n");
        $aiContent     = $this->generateAiContent((string) $batchYear, $strandLabel, $graduateLines, $alumniList->count());

        if ($request->ai_overrides) {
            $aiContent = array_merge($aiContent, $request->ai_overrides);
        }

        $alumniData = $this->buildAlumniData($alumniList);
        $viewData   = $this->buildViewData($batchYear, $strandLabel, $aiContent, $alumniData, $alumniList->count(), $paperSize);

        try {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.yearbook-pdf', $viewData)
                ->setPaper($paperSize, 'portrait');
            return $pdf->stream("yearbook_{$batchYear}.pdf");
        } catch (\Exception $e) {
            Log::error('Yearbook print error: ' . $e->getMessage());
            return response()->json(['error' => 'Print failed: ' . $e->getMessage()], 500);
        }
    }

    // ─── Generate & publish ───────────────────────────────────────────────────

    public function generate(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'strand'     => 'nullable|string|max:50',
            'ai_content' => 'nullable|array',
            'paper_size' => 'nullable|in:letter,a4,legal',
        ]);

        $batchYear = (int) $request->batch_year;
        $strand    = $request->strand;
        $paperSize = $request->paper_size ?: 'letter';

        $query = Alumni::where('year_graduated', $batchYear);
        if ($strand) $query->where('strand', $strand);
        $alumniList = $query->orderBy('name')->get();

        if ($alumniList->isEmpty()) {
            return response()->json(['error' => "No alumni found for Batch {$batchYear}."], 404);
        }

        $missing = $this->unassignedSections($alumniList);
        if ($missing->isNotEmpty()) {
            return response()->json([
                'error'         => 'These graduates still need a section assigned. Set it on their card in Step 2 (or select several and use Assign Section): ' . $missing->implode(', '),
                'needs_section' => $missing,
            ], 422);
        }

        $strandLabel   = $strand ?: 'All Strands';
        $graduateLines = $alumniList->map(fn($a) => "- {$a->name} (Strand: {$a->strand})")->implode("\n");

        $aiContent  = $request->ai_content
            ?: $this->generateAiContent((string) $batchYear, $strandLabel, $graduateLines, $alumniList->count());
        $alumniData = $this->buildAlumniData($alumniList);
        $viewData   = $this->buildViewData($batchYear, $strandLabel, $aiContent, $alumniData, $alumniList->count(), $paperSize);

        try {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.yearbook-pdf', $viewData)
                ->setPaper($paperSize, 'portrait');

            $suffix     = ($strand ? '_' . $strand : '') . '_' . time();
            $fileName   = "yearbook_{$batchYear}{$suffix}.pdf";
            $pdfContent = $pdf->output();

            Storage::disk('public')->put('yearbooks/' . $fileName, $pdfContent);

            $yearbook = Yearbook::create([
                'title'      => 'Yearbook ' . $batchYear . ($strand ? ' – ' . $strand : ''),
                'batch_year' => $batchYear,
                'file_path'  => 'yearbooks/' . $fileName,
                'file_name'  => $fileName,
                'file_size'  => strlen($pdfContent),
            ]);

            $notified = $this->notifyBatchAlumni($batchYear, $yearbook);
            $totalNotified = $notified['requesters'] + $notified['others'];

            $message = "Yearbook for Batch {$batchYear} published! Alumni can now download it.";
            if ($totalNotified > 0) {
                $message .= " {$totalNotified} alumnus" . ($totalNotified === 1 ? '' : 'es')
                    . " " . ($totalNotified === 1 ? 'was' : 'were') . " automatically notified.";
            }

            return response()->json([
                'success'        => true,
                'message'        => $message,
                'yearbook_id'    => $yearbook->id,
                'download_url'   => route('yearbook.download', $yearbook->id),
                'title'          => $yearbook->title,
                'notified_count' => $totalNotified,
            ]);
        } catch (\Exception $e) {
            Log::error('Yearbook generate error: ' . $e->getMessage());
            return response()->json(['error' => 'Generation failed: ' . $e->getMessage()], 500);
        }
    }

    // ─── Auto-notify the whole batch when a yearbook is published ─────────────
    // Runs right after a yearbook is published. Any 'pending' YearbookRequest
    // for this batch_year gets marked 'approved' and that alumnus gets a
    // targeted message. Every OTHER alumnus in the same batch_year (who never
    // submitted a request) also gets notified, since the yearbook is a single
    // batch-wide document — everyone in the batch can already download it the
    // moment it exists, so everyone should be told it exists, not just the
    // subset who happened to ask first.
    private function notifyBatchAlumni(int $batchYear, Yearbook $yearbook): array
    {
        $downloadUrl = route('alumnus.yearbook.download', $yearbook->id);
        $requesterIds = [];
        $notifiedRequesters = 0;

        if (Schema::hasTable('yearbook_requests')) {
            $requests = YearbookRequest::where('batch_year', $batchYear)
                ->where('status', 'pending')
                ->get();

            foreach ($requests as $req) {
                $req->update(['status' => 'approved']);
                $this->sendAlumnusMessage(
                    $req->alumni_id,
                    "Good news! Your requested Yearbook for Batch {$batchYear} has just been published. "
                    . "You can download it now from the My Yearbooks tab, or here: {$downloadUrl}"
                );
                $notifiedRequesters++;
            }

            $requesterIds = YearbookRequest::where('batch_year', $batchYear)->pluck('alumni_id')->toArray();
        }

        $others = Alumni::where('year_graduated', $batchYear)
            ->whereNotIn('id', $requesterIds)
            ->get();

        $notifiedOthers = 0;
        foreach ($others as $alumnus) {
            $this->sendAlumnusMessage(
                $alumnus->id,
                "Your Batch {$batchYear} yearbook is now ready! You can view or download it from the My Yearbooks tab, or here: {$downloadUrl}"
            );
            $notifiedOthers++;
        }

        return ['requesters' => $notifiedRequesters, 'others' => $notifiedOthers];
    }

    // Sends a system message to a specific alumnus, creating their conversation
    // if they don't have one yet, and reopening it if it was closed.
    private function sendAlumnusMessage(int $alumniId, string $body): void
    {
        $conversation = Conversation::firstOrCreate(
            ['alumni_id' => $alumniId],
            ['status' => 'open', 'last_message_at' => now()]
        );

        if ($conversation->status === 'closed') {
            $conversation->update(['status' => 'open']);
        }

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => 1,
            'sender_role'     => 'admin',
            'body'            => $body,
            'is_read'         => false,
        ]);

        $conversation->update(['last_message_at' => now()]);
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    private function unassignedSections($alumniList)
    {
        return $alumniList
            ->filter(fn($a) => trim((string) $a->section) === '')
            ->pluck('name')
            ->values();
    }

    private function buildAlumniData($alumniList): array
    {
        return $alumniList->map(function ($a) {
            $photoPath = null;
            $photoFile = $a->photo;
            if (!$photoFile) {
                $photoFile = AlumnusProfile::where('alumni_id', $a->id)->value('photo');
            }

            if ($photoFile) {
                $possiblePaths = [
                    $photoFile,
                    'alumni_photos/' . basename($photoFile),
                ];
                foreach ($possiblePaths as $path) {
                    if (Storage::disk('public')->exists($path)) {
                        try {
                            $raw  = Storage::disk('public')->get($path);
                            $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                            $mime = match($ext) {
                                'jpg', 'jpeg' => 'jpeg',
                                'png'         => 'png',
                                'webp'        => 'webp',
                                'gif'         => 'gif',
                                default       => 'jpeg',
                            };
                            $photoPath = "data:image/{$mime};base64," . base64_encode($raw);
                        } catch (\Exception $e) {
                            Log::warning("Could not load photo for alumni {$a->id}: " . $e->getMessage());
                        }
                        break;
                    }
                }
            }

            return [
                'name'            => $a->name,
                'strand'          => $a->strand,
                'section'         => $a->section ?? '',
                'email'           => $a->email,
                'initials'        => strtoupper(substr(trim($a->name), 0, 1)),
                'photo'           => $photoPath,
                'motto'           => $a->motto ?? '',
                'birthdate'       => $a->birthdate ? $a->birthdate->format('F d, Y') : '',
                'address'         => $a->address ?? '',
                'parent_guardian' => $a->parent_guardian ?? '',
                'ambition'        => $a->ambition ?? '',
            ];
        })->toArray();
    }

    private function generateAiContent(string $year, string $strand, string $graduates, int $total): array
    {
        $apiKey = config('services.groq.key');

        $prompt = "Generate simple, heartfelt yearbook content for Northern Antique Vocational School (NAVS) " .
            "Batch {$year}, {$strand} strand. There are {$total} graduates.\n\n" .
            "Graduates:\n{$graduates}\n\n" .
            "Return ONLY a JSON object (no markdown, no extra text):\n" .
            "{\n" .
            "  \"foreword\": \"2-3 paragraph foreword\",\n" .
            "  \"batch_summary\": \"summary of the batch\",\n" .
            "  \"batch_theme\": \"short inspiring motto\",\n" .
            "  \"class_will\": \"fun collective class will\",\n" .
            "  \"farewell\": \"short farewell message\",\n" .
            "  \"dedication\": \"dedication paragraph\",\n" .
            "  \"closing_message\": \"closing message\",\n" .
            "  \"faculty_list\": \"Format EXACTLY like this, with real department section headers in ALL CAPS followed by a blank line then one placeholder name per line as '[Name]  —  Subject/Role'. Cover these departments in this order: RELATED SUBJECTS DEPARTMENT, VOCATIONAL SUBJECTS DEPARTMENT, HEALTH SERVICES, FACILITATIVE STAFF, LIBRARY SERVICES, SPECIAL SERVICES. Do NOT include any note, disclaimer, or explanation about names being placeholders or not provided — just output the formatted list as-is, ready for the admin to fill in real names.\",\n" .
            "  \"secretary_message\": \"exactly 3 paragraphs, max 2 sentences each, under 120 words total, congratulatory message from the DepEd Secretary\",\n" .
            "  \"principal_message\": \"exactly 3 paragraphs, max 2 sentences each, under 120 words total, congratulatory message from the School Principal\",\n" .
            "  \"mayor_message\": \"exactly 3 paragraphs, max 2 sentences each, under 120 words total, congratulatory message from the Municipal Mayor of Culasi\",\n" .
            "  \"adviser_message\": \"exactly 3 paragraphs, max 2 sentences each, under 120 words total, congratulatory message from the Class Adviser\"\n" .
            "}";

        if (!$apiKey) return $this->fallbackContent($year, $strand, $total);

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type'  => 'application/json',
            ])->timeout(30)->post('https://api.groq.com/openai/v1/chat/completions', [
                'model'       => 'llama-3.3-70b-versatile',
                'max_tokens'  => 1800,
                'temperature' => 0.8,
                'messages'    => [
                    ['role' => 'system', 'content' => 'You are a yearbook content writer. Always respond with valid JSON only, no markdown.'],
                    ['role' => 'user',   'content' => $prompt],
                ],
            ]);

            if ($response->successful()) {
                $text    = $response->json('choices.0.message.content') ?? '';
                $text    = preg_replace('/```json|```/', '', $text);
                $decoded = json_decode(trim($text), true);
                if (is_array($decoded)) return $decoded;
            }
        } catch (\Exception $e) {
            Log::error('Groq yearbook content error: ' . $e->getMessage());
        }

        return $this->fallbackContent($year, $strand, $total);
    }

    private function fallbackContent(string $year, string $strand, int $total): array
    {
        return [
            'foreword'          => "Welcome to the NAVS Batch {$year} Yearbook. This yearbook is a testament to the hard work and dedication of our {$total} graduates from the {$strand} strand. We are proud of their accomplishments and wish them the best in all their future endeavors.",
            'batch_summary'     => "The Batch {$year} graduates of the {$strand} strand have shown exceptional commitment to their studies and personal growth throughout their time at NAVS.",
            'batch_theme'       => "Excellence Today, Leaders Tomorrow",
            'class_will'        => "We, the graduates of Batch {$year}, do hereby leave our spirit of excellence, camaraderie, and dedication to the students who follow in our footsteps.",
            'farewell'          => "As we close this chapter, we carry with us the lessons learned, friendships made, and memories cherished at NAVS. Onward and upward, Class of {$year}!",
            'dedication'        => "This yearbook is dedicated to the faculty, staff, parents, and friends who supported the Batch {$year} graduates throughout their journey at NAVS.",
            'closing_message'   => "Congratulations, Batch {$year}! May your future be as bright as the promise you carry within you.",
            'faculty_list'      => "RELATED SUBJECTS DEPARTMENT\n\n[Name]  —  Principal III\n[Name]  —  Head Teacher\n[Name]  —  Administrative Officer\n[Name]  —  MT-I\n[Name]  —  MT-I\n[Name]  —  T-III\n\nVOCATIONAL SUBJECTS DEPARTMENT\n\n[Name]  —  MT-I\n[Name]  —  MT-I\n[Name]  —  T-III\n[Name]  —  T-III\n[Name]  —  T-II\n[Name]  —  T-II\n\nHEALTH SERVICES\n\n[Name]  —  Dentist I\n[Name]  —  Nurse I\n\nFACILITATIVE STAFF\n\n[Name]  —  Admin Officer II\n[Name]  —  Admin Aide III\n[Name]  —  Admin Aide III\n[Name]  —  Bookkeeper\n\nLIBRARY SERVICES\n\n[Name]  —  Special Librarian II\n\nSPECIAL SERVICES\n\n[Name]  —  Utility Worker II\n[Name]  —  Security Guard II",
            'secretary_message' => "Congratulations to the graduates of Batch {$year}! Your achievement is a testament to your hard work, dedication, and perseverance.\n\nAs you step forward, carry with you the values and lessons learned at NAVS. The Department of Education is proud of each and every one of you.\n\nMay you continue to grow, serve, and make a difference in your communities and our nation.",
            'principal_message' => "To the Class of {$year}, congratulations on reaching this significant milestone! Your journey at NAVS has shaped you into the individuals you are today.\n\nWe are proud of your achievements and the character you have shown throughout your years here. Remember that NAVS will always be your home.\n\nGo forth with confidence, and may you always strive for excellence in everything you do.",
            'mayor_message'     => "On behalf of the Municipality of Culasi, congratulations to the graduates of Batch {$year}! Your success brings pride to our entire community.\n\nYou have worked hard to reach this moment, and your families and neighbors celebrate this achievement with you. We look forward to seeing the contributions you will make.\n\nMay God bless each of you as you begin this exciting new chapter in your lives.",
            'adviser_message'   => "To my dear graduates of Batch {$year}, congratulations! It has been an honor and a privilege to walk alongside you in this journey.\n\nI have witnessed your growth, your struggles, and your triumphs, and I could not be more proud of who you have become. You are ready for what lies ahead.\n\nAlways remember the lessons you have learned, stay true to your values, and never stop reaching for your dreams.",
            'secretary_name'    => 'Secretary Name',
            'secretary_title'   => 'Secretary, Department of Education',
            'principal_name'    => 'Principal Name',
            'principal_title'   => 'Principal III',
            'mayor_name'        => 'Mayor Name',
            'mayor_title'       => 'Municipal Mayor',
            'adviser_name'      => 'Class Adviser Name',
            'adviser_title'     => 'Class Adviser',
        ];
    }

    // ─── Per-strand advisers ──────────────────────────────────────────────────

    private function strandSlug(string $strand): string
    {
        $slug = strtolower(trim($strand));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-') ?: 'general';
    }

    private function findAdviserPhoto(int $batchYear, string $strand): string
    {
        $slug = $this->strandSlug($strand);
        $dir  = public_path('images/yearbook');
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = "{$dir}/adviser-{$batchYear}-{$slug}.{$ext}";
            if (file_exists($path)) {
                $mime = $ext === 'jpg' ? 'jpeg' : $ext;
                return 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }
        return '';
    }

    private function adviserPhotoUrl(int $batchYear, string $strand): ?string
    {
        $slug = $this->strandSlug($strand);
        $dir  = public_path('images/yearbook');
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            if (file_exists("{$dir}/adviser-{$batchYear}-{$slug}.{$ext}")) {
                return asset("images/yearbook/adviser-{$batchYear}-{$slug}.{$ext}") . '?v=' . time();
            }
        }
        return null;
    }

    public function getAdvisers(Request $request)
    {
        $request->validate(['batch_year' => 'required|digits:4|integer|min:1990|max:2099']);
        $batchYear = (int) $request->batch_year;

        // Distinct strands that actually have graduates this batch
        $strands = Alumni::where('year_graduated', $batchYear)
            ->whereNotNull('strand')
            ->distinct()->orderBy('strand')
            ->pluck('strand')->all();

        $saved = YearbookAdviser::where('batch_year', $batchYear)->get()->keyBy('strand');

        $advisers = [];
        foreach ($strands as $strand) {
            $row = $saved->get($strand);
            $advisers[] = [
                'strand'  => $strand,
                'name'    => $row->name    ?? '',
                'title'   => $row->title   ?? 'Class Adviser',
                'message' => $row->message ?? '',
                'photo'   => $this->adviserPhotoUrl($batchYear, $strand),
            ];
        }

        return response()->json(['advisers' => $advisers]);
    }

    public function saveAdvisers(Request $request)
    {
        $request->validate([
            'batch_year'         => 'required|digits:4|integer|min:1990|max:2099',
            'advisers'           => 'required|array|max:50',
            'advisers.*.strand'  => 'required|string|max:50',
            'advisers.*.name'    => 'nullable|string|max:120',
            'advisers.*.title'   => 'nullable|string|max:120',
            'advisers.*.message' => 'nullable|string|max:1500',
        ]);

        foreach ($request->advisers as $a) {
            YearbookAdviser::updateOrCreate(
                ['batch_year' => $request->batch_year, 'strand' => $a['strand']],
                [
                    'name'    => $a['name']    ?? '',
                    'title'   => $a['title']   ?? '',
                    'message' => $a['message'] ?? '',
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => "Advisers for Batch {$request->batch_year} saved.",
        ]);
    }

    public function uploadAdviserPhoto(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'strand'     => 'required|string|max:50',
            'photo'      => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $slug = $this->strandSlug($request->strand);
        $dir  = public_path('images/yearbook');
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $old = $dir . "/adviser-{$request->batch_year}-{$slug}.{$ext}";
            if (file_exists($old)) unlink($old);
        }

        $file = $request->file('photo');
        $ext  = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) $ext = 'jpg';
        $file->move($dir, "adviser-{$request->batch_year}-{$slug}.{$ext}");

        return response()->json([
            'success' => true,
            'message' => "Adviser photo for {$request->strand} updated successfully.",
            'url'     => asset("images/yearbook/adviser-{$request->batch_year}-{$slug}.{$ext}") . '?v=' . time(),
        ]);
    }

    // ─── Sections (per batch, addable; each carries its own adviser) ───────────

    private function sectionSlug(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-') ?: 'section';
    }

    private function findSectionPhoto(int $batchYear, string $strand, string $name): string
    {
        $base = "section-{$batchYear}-{$this->sectionSlug($strand)}-{$this->sectionSlug($name)}";
        $dir  = public_path('images/yearbook');
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = "{$dir}/{$base}.{$ext}";
            if (file_exists($path)) {
                $mime = $ext === 'jpg' ? 'jpeg' : $ext;
                return 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }
        return '';
    }

    private function sectionPhotoUrl(int $batchYear, string $strand, string $name): ?string
    {
        $base = "section-{$batchYear}-{$this->sectionSlug($strand)}-{$this->sectionSlug($name)}";
        $dir  = public_path('images/yearbook');
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            if (file_exists("{$dir}/{$base}.{$ext}")) {
                return asset("images/yearbook/{$base}.{$ext}") . '?v=' . time();
            }
        }
        return null;
    }

    private function findSectionClassPhoto(int $batchYear, string $strand, string $name): string
    {
        $dir   = public_path('images/yearbook');
        $bases = [
            // Exact section match
            "section-class-{$batchYear}-{$this->sectionSlug($strand)}-{$this->sectionSlug($name)}",
            // Fallback: strand-level class photo (shows even if the section name differs)
            "section-class-{$batchYear}-{$this->sectionSlug($strand)}",
        ];

        foreach ($bases as $base) {
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $path = "{$dir}/{$base}.{$ext}";
                if (file_exists($path)) {
                    $mime = $ext === 'jpg' ? 'jpeg' : $ext;
                    return 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($path));
                }
            }
        }
        return '';
    }
    private function wordsHeartIndices(int $batchYear): array
    {
        $dir   = public_path('images/yearbook');
        $found = [];
        foreach (glob("{$dir}/words-heart-{$batchYear}-*.*") ?: [] as $path) {
            if (preg_match('/words-heart-' . $batchYear . '-(\d+)\.(jpg|jpeg|png|webp)$/i', basename($path), $m)) {
                $found[(int) $m[1]] = $path;
            }
        }
        ksort($found);
        return $found;
    }

    private function wordsHeartPhotos(int $batchYear): array
    {
        $out = [];
        foreach ($this->wordsHeartIndices($batchYear) as $path) {
            $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $mime = $ext === 'jpg' ? 'jpeg' : $ext;
            $out[] = 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($path));
        }
        return $out;
    }

    private function wordsHeartBorder(): string
    {
        $dir = public_path('images/yearbook');
        foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
            $path = "{$dir}/border.{$ext}";
            if (file_exists($path)) {
                $mime = $ext === 'jpg' ? 'jpeg' : $ext;
                return 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }
        return '';
    }

    private function placesIndices(int $batchYear): array
    {
        $dir   = public_path('images/yearbook');
        $found = [];
        foreach (glob("{$dir}/places-{$batchYear}-*.*") ?: [] as $path) {
            if (preg_match('/places-' . $batchYear . '-(\d+)\.(jpg|jpeg|png|webp)$/i', basename($path), $m)) {
                $found[(int) $m[1]] = $path;
            }
        }
        ksort($found);
        return $found;
    }

    private function placesPhotos(int $batchYear): array
    {
        $out = [];
        foreach ($this->placesIndices($batchYear) as $path) {
            $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $mime = $ext === 'jpg' ? 'jpeg' : $ext;
            $out[] = 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($path));
        }
        return $out;
    }

    private function sectionClassPhotoUrl(int $batchYear, string $strand, string $name): ?string
    {
        $base = "section-class-{$batchYear}-{$this->sectionSlug($strand)}-{$this->sectionSlug($name)}";
        $dir  = public_path('images/yearbook');
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            if (file_exists("{$dir}/{$base}.{$ext}")) {
                return asset("images/yearbook/{$base}.{$ext}") . '?v=' . time();
            }
        }
        return null;
    }

    public function getSections(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'strand'     => 'nullable|string|max:50',
        ]);
        $batchYear = (int) $request->batch_year;

        $query = YearbookSection::where('batch_year', $batchYear);
        if ($request->strand) $query->where('strand', $request->strand);

        $sections = $query->orderBy('strand')->orderBy('sort')->orderBy('name')
            ->get()
            ->map(function ($s) use ($batchYear) {
                return [
                    'strand'          => $s->strand,
                    'name'            => $s->name,
                    'adviser_name'    => $s->adviser_name    ?? '',
                    'adviser_title'   => $s->adviser_title   ?? 'Class Adviser',
                    'adviser_message' => $s->adviser_message ?? '',
                    'photo'           => $this->sectionPhotoUrl($batchYear, $s->strand, $s->name),
                    'class_photo'     => $this->sectionClassPhotoUrl($batchYear, $s->strand, $s->name),
                ];
            })->all();

        // Strands that actually have graduates this batch (for the dropdown)
        $strands = Alumni::where('year_graduated', $batchYear)
            ->whereNotNull('strand')->distinct()->orderBy('strand')
            ->pluck('strand')->all();

        return response()->json(['sections' => $sections, 'strands' => $strands]);
    }

    public function saveSections(Request $request)
    {
        $request->validate([
            'batch_year'                 => 'required|digits:4|integer|min:1990|max:2099',
            'scope_strand'               => 'nullable|string|max:50',
            'sections'                   => 'present|array|max:100',
            'sections.*.strand'          => 'required|string|max:50',
            'sections.*.name'            => 'required|string|max:80',
            'sections.*.adviser_name'    => 'nullable|string|max:120',
            'sections.*.adviser_title'   => 'nullable|string|max:120',
            'sections.*.adviser_message' => 'nullable|string|max:1500',
        ]);

        $batchYear = (int) $request->batch_year;
        $scope     = $request->scope_strand; // when set, only this strand is replaced

        // Keys we keep this save (strand||name)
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

        // Remove sections the admin deleted (within the saved scope only)
        $delQuery = YearbookSection::where('batch_year', $batchYear);
        if ($scope) $delQuery->where('strand', $scope);
        foreach ($delQuery->get() as $row) {
            if (!in_array($row->strand . '||' . $row->name, $keep, true)) {
                $row->delete();
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Sections for Batch {$batchYear} saved.",
        ]);
    }

    public function uploadSectionPhoto(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'strand'     => 'required|string|max:50',
            'name'       => 'required|string|max:80',
            'photo'      => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $base = "section-{$request->batch_year}-{$this->sectionSlug($request->strand)}-{$this->sectionSlug($request->name)}";
        $dir  = public_path('images/yearbook');
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $old = "{$dir}/{$base}.{$ext}";
            if (file_exists($old)) unlink($old);
        }

        $file = $request->file('photo');
        $ext  = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) $ext = 'jpg';
        $file->move($dir, "{$base}.{$ext}");

        return response()->json([
            'success' => true,
            'message' => "Adviser photo for {$request->name} updated successfully.",
            'url'     => asset("images/yearbook/{$base}.{$ext}") . '?v=' . time(),
        ]);
    }

    public function uploadSectionClassPhoto(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'strand'     => 'required|string|max:50',
            'name'       => 'required|string|max:80',
            'photo'      => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $dir = public_path('images/yearbook');
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $base = "section-class-{$request->batch_year}-{$this->sectionSlug($request->strand)}-{$this->sectionSlug($request->name)}";

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $old = "{$dir}/{$base}.{$ext}";
            if (file_exists($old)) unlink($old);
        }

        $file = $request->file('photo');
        $ext  = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) $ext = 'jpg';
        $file->move($dir, "{$base}.{$ext}");

        return response()->json([
            'success' => true,
            'message' => "Class photo for {$request->name} updated successfully.",
            'url'     => asset("images/yearbook/{$base}.{$ext}") . '?v=' . time(),
        ]);
    }
    public function uploadWordsHeartPhoto(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'photo'      => 'required|image|mimes:jpg,jpeg,png,webp|max:8192',
        ]);

        $dir = public_path('images/yearbook');
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $indices = array_keys($this->wordsHeartIndices((int) $request->batch_year));
        $next    = $indices ? (max($indices) + 1) : 1;
        $base    = "words-heart-{$request->batch_year}-{$next}";

        $file = $request->file('photo');
        $ext  = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) $ext = 'jpg';
        $file->move($dir, "{$base}.{$ext}");

        return response()->json([
            'success' => true,
            'index'   => $next,
            'message' => "Message added to Words From The Heart.",
            'url'     => asset("images/yearbook/{$base}.{$ext}") . '?v=' . time(),
        ]);
    }

    public function listWordsHeartPhotos(Request $request)
    {
        $request->validate(['batch_year' => 'required|digits:4|integer|min:1990|max:2099']);

        $photos = [];
        foreach ($this->wordsHeartIndices((int) $request->batch_year) as $i => $path) {
            $photos[] = [
                'index' => $i,
                'url'   => asset('images/yearbook/' . basename($path)) . '?v=' . time(),
            ];
        }

        return response()->json(['success' => true, 'photos' => $photos]);
    }

    public function deleteWordsHeartPhoto(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'index'      => 'required|integer|min:1',
        ]);

        $dir     = public_path('images/yearbook');
        $base    = "words-heart-{$request->batch_year}-{$request->index}";
        $removed = false;
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = "{$dir}/{$base}.{$ext}";
            if (file_exists($path)) { unlink($path); $removed = true; }
        }

        return response()->json([
            'success' => $removed,
            'message' => $removed ? 'Message removed.' : 'Image not found.',
        ]);
    }

    public function uploadPlacesPhoto(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'photo'      => 'required|image|mimes:jpg,jpeg,png,webp|max:8192',
        ]);

        $dir = public_path('images/yearbook');
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $indices = array_keys($this->placesIndices((int) $request->batch_year));
        $next    = $indices ? (max($indices) + 1) : 1;
        $base    = "places-{$request->batch_year}-{$next}";

        $file = $request->file('photo');
        $ext  = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) $ext = 'jpg';
        $file->move($dir, "{$base}.{$ext}");

        return response()->json([
            'success' => true,
            'index'   => $next,
            'message' => 'Place added.',
            'url'     => asset("images/yearbook/{$base}.{$ext}") . '?v=' . time(),
        ]);
    }

    public function listPlacesPhotos(Request $request)
    {
        $request->validate(['batch_year' => 'required|digits:4|integer|min:1990|max:2099']);

        $photos = [];
        foreach ($this->placesIndices((int) $request->batch_year) as $i => $path) {
            $photos[] = [
                'index' => $i,
                'url'   => asset('images/yearbook/' . basename($path)) . '?v=' . time(),
            ];
        }

        return response()->json(['success' => true, 'photos' => $photos]);
    }

    public function deletePlacesPhoto(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'index'      => 'required|integer|min:1',
        ]);

        $dir     = public_path('images/yearbook');
        $base    = "places-{$request->batch_year}-{$request->index}";
        $removed = false;
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = "{$dir}/{$base}.{$ext}";
            if (file_exists($path)) { unlink($path); $removed = true; }
        }

        return response()->json([
            'success' => $removed,
            'message' => $removed ? 'Place removed.' : 'Image not found.',
        ]);
    }

    public function uploadSectionOverviewPhoto(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'strand'     => 'required|string|max:50',
            'name'       => 'required|string|max:80',
            'photo'      => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $dir = public_path('images/yearbook');
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $base = "section-overview-{$request->batch_year}-{$this->sectionSlug($request->strand)}-{$this->sectionSlug($request->name)}";

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $old = "{$dir}/{$base}.{$ext}";
            if (file_exists($old)) unlink($old);
        }

        $file = $request->file('photo');
        $ext  = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) $ext = 'jpg';
        $file->move($dir, "{$base}.{$ext}");

        return response()->json([
            'success' => true,
            'message' => "Overview photo for {$request->name} updated successfully.",
            'url'     => asset("images/yearbook/{$base}.{$ext}") . '?v=' . time(),
        ]);
    }

    public function deleteSectionOverviewPhoto(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'strand'     => 'required|string|max:50',
            'name'       => 'required|string|max:80',
        ]);

        $dir     = public_path('images/yearbook');
        $base    = "section-overview-{$request->batch_year}-{$this->sectionSlug($request->strand)}-{$this->sectionSlug($request->name)}";
        $removed = false;
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = "{$dir}/{$base}.{$ext}";
            if (file_exists($path)) { unlink($path); $removed = true; }
        }

        return response()->json([
            'success' => $removed,
            'message' => $removed ? 'Overview photo removed.' : 'Image not found.',
        ]);
    }

    // ─── Staff (Handumanan Staff page: poem + individual staff + moderators) ──

    private function findStaffPhoto(int $batchYear, string $name): string
    {
        $base = "staff-{$batchYear}-{$this->sectionSlug($name)}";
        $dir  = public_path('images/yearbook');
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = "{$dir}/{$base}.{$ext}";
            if (file_exists($path)) {
                $mime = $ext === 'jpg' ? 'jpeg' : $ext;
                return 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }
        return '';
    }

    private function staffPhotoUrl(int $batchYear, string $name): ?string
    {
        $base = "staff-{$batchYear}-{$this->sectionSlug($name)}";
        $dir  = public_path('images/yearbook');
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            if (file_exists("{$dir}/{$base}.{$ext}")) {
                return asset("images/yearbook/{$base}.{$ext}") . '?v=' . time();
            }
        }
        return null;
    }

    private function findModeratorsPhoto(int $batchYear): string
    {
        $dir = public_path('images/yearbook');
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = "{$dir}/staff-moderators-{$batchYear}.{$ext}";
            if (file_exists($path)) {
                $mime = $ext === 'jpg' ? 'jpeg' : $ext;
                return 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }
        return '';
    }

    private function moderatorsPhotoUrl(int $batchYear): ?string
    {
        $dir = public_path('images/yearbook');
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            if (file_exists("{$dir}/staff-moderators-{$batchYear}.{$ext}")) {
                return asset("images/yearbook/staff-moderators-{$batchYear}.{$ext}") . '?v=' . time();
            }
        }
        return null;
    }

    private function staffPageData(int $batchYear): array
    {
        $staff = YearbookStaff::where('batch_year', $batchYear)
            ->orderBy('sort')->orderBy('id')
            ->get()
            ->map(fn($s) => [
                'name'  => $s->name,
                'photo' => $this->findStaffPhoto($batchYear, $s->name),
            ])->all();

        $page = YearbookStaffPage::where('batch_year', $batchYear)->first();

        return [
            'staffList'            => $staff,
            'staffPoem'            => $page->poem_text        ?? '',
            'staffModerator1'      => $page->moderator1_name  ?? '',
            'staffModerator2'      => $page->moderator2_name  ?? '',
            'staffModeratorLabel'  => $page->moderator_label  ?? 'Handumanan Moderators',
            'staffModeratorsPhoto' => $this->findModeratorsPhoto($batchYear),
        ];
    }

    public function getStaff(Request $request)
    {
        $request->validate(['batch_year' => 'required|digits:4|integer|min:1990|max:2099']);
        $batchYear = (int) $request->batch_year;

        $staff = YearbookStaff::where('batch_year', $batchYear)
            ->orderBy('sort')->orderBy('id')
            ->get()
            ->map(function ($s) use ($batchYear) {
                return [
                    'name'  => $s->name,
                    'photo' => $this->staffPhotoUrl($batchYear, $s->name),
                ];
            })->all();

        $page = YearbookStaffPage::where('batch_year', $batchYear)->first();

        return response()->json([
            'staff'            => $staff,
            'poem_text'        => $page->poem_text        ?? '',
            'moderator1_name'  => $page->moderator1_name  ?? '',
            'moderator2_name'  => $page->moderator2_name  ?? '',
            'moderator_label'  => $page->moderator_label  ?? 'Handumanan Moderators',
            'moderators_photo' => $this->moderatorsPhotoUrl($batchYear),
        ]);
    }

    public function saveStaff(Request $request)
    {
        $request->validate([
            'batch_year'      => 'required|digits:4|integer|min:1990|max:2099',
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

            YearbookStaff::updateOrCreate(
                ['batch_year' => $batchYear, 'name' => $name],
                ['sort' => $i]
            );
        }

        foreach (YearbookStaff::where('batch_year', $batchYear)->get() as $row) {
            if (!in_array($row->name, $keep, true)) {
                $row->delete();
            }
        }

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

    public function uploadStaffPhoto(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'name'       => 'required|string|max:120',
            'photo'      => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $base = "staff-{$request->batch_year}-{$this->sectionSlug($request->name)}";
        $dir  = public_path('images/yearbook');
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $old = "{$dir}/{$base}.{$ext}";
            if (file_exists($old)) unlink($old);
        }

        $file = $request->file('photo');
        $ext  = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) $ext = 'jpg';
        $file->move($dir, "{$base}.{$ext}");

        return response()->json([
            'success' => true,
            'message' => "Staff photo for {$request->name} updated successfully.",
            'url'     => asset("images/yearbook/{$base}.{$ext}") . '?v=' . time(),
        ]);
    }

    public function uploadModeratorsPhoto(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'photo'      => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $dir = public_path('images/yearbook');
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $old = "{$dir}/staff-moderators-{$request->batch_year}.{$ext}";
            if (file_exists($old)) unlink($old);
        }

        $file = $request->file('photo');
        $ext  = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) $ext = 'jpg';
        $file->move($dir, "staff-moderators-{$request->batch_year}.{$ext}");

        return response()->json([
            'success' => true,
            'message' => 'Moderators photo updated successfully.',
            'url'     => asset("images/yearbook/staff-moderators-{$request->batch_year}.{$ext}") . '?v=' . time(),
        ]);
    }

    // ─── Verses (two side-by-side custom text blocks, admin-authored) ─────────

    private function versesPageData(int $batchYear): array
    {
        $row = YearbookVerse::where('batch_year', $batchYear)->first();

        return [
            'versesLeftTitle'  => $row->left_title  ?? '',
            'versesLeftText'   => $row->left_text   ?? '',
            'versesRightTitle' => $row->right_title ?? '',
            'versesRightText'  => $row->right_text  ?? '',
        ];
    }

    public function getVerses(Request $request)
    {
        $request->validate(['batch_year' => 'required|digits:4|integer|min:1990|max:2099']);
        $batchYear = (int) $request->batch_year;

        $row = YearbookVerse::where('batch_year', $batchYear)->first();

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
            'batch_year'  => 'required|digits:4|integer|min:1990|max:2099',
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
}