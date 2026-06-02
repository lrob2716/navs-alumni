<?php
// app/Http/Controllers/YearbookGeneratorController.php
// REPLACE the full file with this.

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\Alumni;
use App\Models\AlumnusProfile;
use App\Models\Yearbook;

class YearbookGeneratorController extends Controller
{
    /* ══════════════════════════════════════
       GET ALUMNI FOR BATCH
       — pulls photo from alumni.photo first,
         then falls back to alumnus_profiles.photo
         so the admin sees the real portrait
    ══════════════════════════════════════ */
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
            // Priority 1: alumni.photo
            // Priority 2: alumnus_profiles.photo
            $photoUrl = null;
            $photoFile = $a->photo;

            if (!$photoFile) {
                $photoFile = AlumnusProfile::where('alumni_id', $a->id)->value('photo');
            }

            if ($photoFile) {
                // Handle both "alumni_photos/xxx" and bare filenames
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
                'id'       => $a->id,
                'name'     => $a->name,
                'strand'   => $a->strand,
                'email'    => $a->email,
                'initials' => $a->initials,
                'photo'    => $photoUrl,   // null if truly no photo
                'motto'    => $a->motto ?? '',
            ];
        });

        return response()->json([
            'alumni' => $mapped,
            'total'  => $mapped->count(),
        ]);
    }

    /* ══════════════════════════════════════
       BULK PHOTO UPLOAD
       — stores to alumni.photo column
    ══════════════════════════════════════ */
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

    /* ══════════════════════════════════════
       SAVE MOTTO
    ══════════════════════════════════════ */
    public function saveMotto(Request $request)
    {
        $request->validate([
            'alumni_id' => 'required|integer|exists:alumni,id',
            'motto'     => 'nullable|string|max:200',
        ]);
        Alumni::findOrFail($request->alumni_id)
            ->update(['motto' => $request->motto]);
        return response()->json(['success' => true]);
    }

    /* ══════════════════════════════════════
       PREVIEW — returns rendered HTML
       — also accepts ai_overrides from Step 3
    ══════════════════════════════════════ */
    public function preview(Request $request)
    {
        $request->validate([
            'batch_year'   => 'required|digits:4|integer|min:1990|max:2099',
            'strand'       => 'nullable|string|max:50',
            'ai_overrides' => 'nullable|array',
        ]);

        $batchYear = $request->batch_year;
        $strand    = $request->strand;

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

        $strandLabel   = $strand ?: 'All Strands';
        $graduateLines = $alumniList->map(fn($a) => "- {$a->name} (Strand: {$a->strand})")->implode("\n");
        $aiContent     = $this->generateAiContent($batchYear, $strandLabel, $graduateLines, $alumniList->count());

        // Merge admin-edited sections from Step 3 (if any)
        if ($request->ai_overrides) {
            $aiContent = array_merge($aiContent, $request->ai_overrides);
        }

        $alumniData = $this->buildAlumniData($alumniList);

        try {
            $html = view('admin.yearbook-pdf', [
                'batchYear'   => $batchYear,
                'strand'      => $strandLabel,
                'aiContent'   => $aiContent,
                'alumniData'  => $alumniData,
                'total'       => $alumniList->count(),
                'generatedAt' => now()->format('F d, Y'),
            ])->render();

            return response()->json([
                'success'    => true,
                'html'       => $html,
                'batch_year' => $batchYear,
                'strand'     => $strandLabel,
                'total'      => $alumniList->count(),
                // Pass everything needed to generate() later
                'ai_content' => $aiContent,
            ]);
        } catch (\Exception $e) {
            Log::error('Yearbook preview error: ' . $e->getMessage());
            return response()->json(['error' => 'Preview failed: ' . $e->getMessage()], 500);
        }
    }

    /* ══════════════════════════════════════
       GENERATE — saves PDF to disk
       — accepts the full payload from preview()
    ══════════════════════════════════════ */
    public function generate(Request $request)
    {
        $request->validate([
            'batch_year' => 'required|digits:4|integer|min:1990|max:2099',
            'strand'     => 'nullable|string|max:50',
            'ai_content' => 'nullable|array',
        ]);

        $batchYear = $request->batch_year;
        $strand    = $request->strand;

        $query = Alumni::where('year_graduated', $batchYear);
        if ($strand) $query->where('strand', $strand);
        $alumniList = $query->orderBy('name')->get();

        if ($alumniList->isEmpty()) {
            return response()->json(['error' => "No alumni found for Batch {$batchYear}."], 404);
        }

        $strandLabel   = $strand ?: 'All Strands';
        $graduateLines = $alumniList->map(fn($a) => "- {$a->name} (Strand: {$a->strand})")->implode("\n");

        // Use passed-in AI content (from preview) or regenerate
        $aiContent = $request->ai_content
            ?: $this->generateAiContent($batchYear, $strandLabel, $graduateLines, $alumniList->count());

        $alumniData = $this->buildAlumniData($alumniList);

        try {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.yearbook-pdf', [
                'batchYear'   => $batchYear,
                'strand'      => $strandLabel,
                'aiContent'   => $aiContent,
                'alumniData'  => $alumniData,
                'total'       => $alumniList->count(),
                'generatedAt' => now()->format('F d, Y'),
            ])->setPaper('a4', 'portrait');

            $suffix   = ($strand ? '_' . $strand : '') . '_' . time();
            $fileName = "yearbook_{$batchYear}{$suffix}.pdf";
            $pdfContent = $pdf->output();

            Storage::disk('public')->put('yearbooks/' . $fileName, $pdfContent);

            $yearbook = Yearbook::create([
                'title'      => 'Yearbook ' . $batchYear . ($strand ? ' – ' . $strand : ''),
                'batch_year' => $batchYear,
                'file_path'  => 'yearbooks/' . $fileName,
                'file_name'  => $fileName,
                'file_size'  => strlen($pdfContent),
            ]);

            return response()->json([
                'success'      => true,
                'message'      => "Yearbook for Batch {$batchYear} published! Alumni can now download it.",
                'yearbook_id'  => $yearbook->id,
                'download_url' => route('yearbook.download', $yearbook->id),
                'title'        => $yearbook->title,
            ]);
        } catch (\Exception $e) {
            Log::error('Yearbook generate error: ' . $e->getMessage());
            return response()->json(['error' => 'Generation failed: ' . $e->getMessage()], 500);
        }
    }

    /* ══════════════════════════════════════
       PRIVATE — build alumni data with photos
    ══════════════════════════════════════ */
    private function buildAlumniData($alumniList): array
    {
        return $alumniList->map(function ($a) {
            $photoPath = null;

            // Priority 1: alumni.photo — Priority 2: alumnus_profiles.photo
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
                'name'     => $a->name,
                'strand'   => $a->strand,
                'email'    => $a->email,
                'initials' => strtoupper(substr(trim($a->name), 0, 1)),
                'photo'    => $photoPath,
                'motto'    => $a->motto ?? '',
            ];
        })->toArray();
    }

    /* ══════════════════════════════════════
       PRIVATE — AI content via Groq
    ══════════════════════════════════════ */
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
            "  \"closing_message\": \"closing message\"\n" .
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
                $text = $response->json('choices.0.message.content') ?? '';
                $text = preg_replace('/```json|```/', '', $text);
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
            'foreword'        => "Welcome to the NAVS Batch {$year} Yearbook. This yearbook is a testament to the hard work and dedication of our {$total} graduates from the {$strand} strand. We are proud of their accomplishments and wish them the best in all their future endeavors.",
            'batch_summary'   => "The Batch {$year} graduates of the {$strand} strand have shown exceptional commitment to their studies and personal growth throughout their time at NAVS.",
            'batch_theme'     => "Excellence Today, Leaders Tomorrow",
            'class_will'      => "We, the graduates of Batch {$year}, do hereby leave our spirit of excellence, camaraderie, and dedication to the students who follow in our footsteps.",
            'farewell'        => "As we close this chapter, we carry with us the lessons learned, friendships made, and memories cherished at NAVS. Onward and upward, Class of {$year}!",
            'dedication'      => "This yearbook is dedicated to our families, teachers, and friends who supported us every step of the way.",
            'closing_message' => "To the Class of {$year}: you have made NAVS proud. Go forth and make your mark on the world!",
        ];
    }
}