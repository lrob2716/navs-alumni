<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Models\Alumni;
use App\Models\AlumnusProfile;
use App\Models\YearbookEvent;
use App\Models\YearbookEventPhoto;
use App\Support\YearbookPhotos;

/**
 * One upload / replace / remove / reorder endpoint for every picture in the
 * yearbook builder. The "type" says which picture is meant; the remaining
 * fields identify the exact slot.
 */
class YearbookPhotoController extends Controller
{
    private const YEAR_RULE  = 'required|digits:4|integer|min:1990|max:2099';
    private const PHOTO_RULE = 'required|image|mimes:jpg,jpeg,png,webp|max:8192|dimensions:max_width=8000,max_height=8000';

    // Numbered galleries: type => file prefix.
    private const GALLERIES = ['words_heart' => 'words-heart', 'places' => 'places'];

    private function rules(string $type): array
    {
        return match ($type) {
            'person'          => ['who' => ['required', Rule::in(YearbookPhotos::PERSONS)]],
            'commencement'    => ['slot' => 'required|integer|min:1|max:16'],
            'honor'           => ['slot' => 'required|integer|min:1|max:10'],
            'section_adviser',
            'section_class'   => ['strand' => 'required|string|max:50', 'name' => 'required|string|max:80'],
            'words_heart',
            'places'          => ['index' => 'nullable|integer|min:1'],
            'staff'           => ['name' => 'required|string|max:120'],
            'page'            => ['slot' => ['required', Rule::in(array_keys(YearbookPhotos::PAGE_IMAGES))]],
            'graduate'        => ['alumni_id' => 'required|integer|exists:alumni,id'],
            'event'           => ['event_id' => 'nullable|integer|exists:yearbook_events,id', 'photo_id' => 'nullable|integer|exists:yearbook_event_photos,id'],
            default           => [],
        };
    }

    private function validated(Request $request, array $extra = []): array
    {
        $request->validate([
            'type' => ['required', Rule::in([
                'person', 'commencement', 'honor', 'section_adviser', 'section_class',
                'words_heart', 'places', 'staff', 'moderators', 'page', 'graduate', 'event',
            ])],
        ]);

        return $request->validate(array_merge(
            ['type' => 'required|string', 'batch_year' => self::YEAR_RULE],
            $this->rules($request->type),
            $extra
        ));
    }

    public function upload(Request $request)
    {
        $data = $this->validated($request, ['photo' => self::PHOTO_RULE]);
        $type = $data['type'];
        $year = (int) $data['batch_year'];
        $file = $request->file('photo');

        if ($type === 'graduate') {
            return $this->storeGraduate(Alumni::findOrFail($data['alumni_id']), $file);
        }
        if ($type === 'event') {
            return $this->storeEventPhoto($data, $file);
        }

        $response = [];
        if (isset(self::GALLERIES[$type])) {
            $data['index']     = $data['index'] ?? YearbookPhotos::nextIndex(self::GALLERIES[$type] . "-{$year}");
            $response['index'] = (int) $data['index'];
        }

        $path = YearbookPhotos::store(YearbookPhotos::base($type, $year, $data), $file);

        return response()->json($response + [
            'success' => true,
            'message' => 'Picture saved.',
            'url'     => YearbookPhotos::pathUrl($path),
        ]);
    }

    public function destroy(Request $request)
    {
        $data = $this->validated($request);
        $type = $data['type'];
        $year = (int) $data['batch_year'];

        if ($type === 'graduate') {
            $alumni = Alumni::findOrFail($data['alumni_id']);
            $this->replaceGraduatePhoto($alumni, null);
            return response()->json(['success' => true, 'message' => 'Picture removed.', 'url' => null]);
        }

        if ($type === 'event') {
            $photo = YearbookEventPhoto::findOrFail($data['photo_id'] ?? 0);
            Storage::disk('public')->delete($photo->path);
            $photo->delete();
            return response()->json(['success' => true, 'message' => 'Picture removed.', 'url' => null]);
        }

        if (isset(self::GALLERIES[$type]) && empty($data['index'])) {
            return response()->json(['success' => false, 'message' => 'Picture not found.'], 422);
        }

        $removed = YearbookPhotos::delete(YearbookPhotos::base($type, $year, $data));

        return response()->json([
            'success' => $removed,
            'message' => $removed ? 'Picture removed.' : 'This is the shared default picture — upload a new one to replace it.',
            // A shared default may show through once the batch's own picture is gone.
            'url'     => YearbookPhotos::url($type, $year, $data),
        ], $removed ? 200 : 422);
    }

    /** Exchange two pictures of the same kind (drag one onto the other). */
    public function swap(Request $request)
    {
        $data = $request->validate([
            'type'       => 'required|in:commencement,honor,words_heart,places,event',
            'batch_year' => self::YEAR_RULE,
            'a'          => 'required|integer|min:1',
            'b'          => 'required|integer|min:1|different:a',
        ]);
        $year = (int) $data['batch_year'];

        if ($data['type'] === 'event') {
            $a = YearbookEventPhoto::findOrFail($data['a']);
            $b = YearbookEventPhoto::findOrFail($data['b']);
            abort_unless($a->yearbook_event_id === $b->yearbook_event_id, 422, 'Pictures belong to different events.');

            // A caption describes its picture, so it moves with it.
            [$pathA, $pathB] = [$a->path, $b->path];
            [$capA, $capB]   = [$a->caption, $b->caption];
            $a->update(['path' => $pathB, 'caption' => $capB]);
            $b->update(['path' => $pathA, 'caption' => $capA]);

            return response()->json([
                'success' => true,
                'message' => 'Pictures swapped.',
                'urls'    => [
                    'a' => asset('storage/' . $pathB) . '?v=' . time(),
                    'b' => asset('storage/' . $pathA) . '?v=' . time(),
                ],
            ]);
        }

        $key = isset(self::GALLERIES[$data['type']]) ? 'index' : 'slot';
        $max = ['commencement' => 16, 'honor' => 10][$data['type']] ?? PHP_INT_MAX;
        abort_if($data['a'] > $max || $data['b'] > $max, 422, 'Unknown picture slot.');

        $baseA = YearbookPhotos::base($data['type'], $year, [$key => $data['a']]);
        $baseB = YearbookPhotos::base($data['type'], $year, [$key => $data['b']]);
        YearbookPhotos::swap($baseA, $baseB);

        return response()->json([
            'success' => true,
            'message' => 'Pictures swapped.',
            'urls'    => [
                'a' => YearbookPhotos::pathUrl(YearbookPhotos::find($baseA)),
                'b' => YearbookPhotos::pathUrl(YearbookPhotos::find($baseB)),
            ],
        ]);
    }

    /** Pictures of a numbered gallery (Words From The Heart, Places to Remember). */
    public function index(Request $request)
    {
        $data = $request->validate([
            'type'       => ['required', Rule::in(array_keys(self::GALLERIES))],
            'batch_year' => self::YEAR_RULE,
        ]);

        $photos = [];
        foreach (YearbookPhotos::indexed(self::GALLERIES[$data['type']] . '-' . $data['batch_year']) as $index => $path) {
            $photos[] = ['index' => $index, 'url' => YearbookPhotos::pathUrl($path)];
        }

        return response()->json(['success' => true, 'photos' => $photos]);
    }

    // ─── Pictures kept in storage rather than the yearbook folder ─────────────

    private function storeGraduate(Alumni $alumni, $file)
    {
        $path = $file->store('alumni_photos', 'public');
        YearbookPhotos::optimise(Storage::disk('public')->path($path));
        $this->replaceGraduatePhoto($alumni, $path);

        return response()->json([
            'success' => true,
            'message' => "Photo saved for {$alumni->name}.",
            'url'     => asset('storage/' . $path) . '?v=' . time(),
        ]);
    }

    /**
     * Point the graduate (and their portal profile, which shares the same
     * portrait) at the new file and remove the old one.
     */
    private function replaceGraduatePhoto(Alumni $alumni, ?string $path): void
    {
        $profile = AlumnusProfile::where('alumni_id', $alumni->id)->first();
        $old     = array_unique(array_filter([$alumni->photo, $profile?->photo]));

        $alumni->update(['photo' => $path]);
        $profile?->update(['photo' => $path]);

        foreach ($old as $file) {
            if ($file !== $path) {
                Storage::disk('public')->delete($file);
            }
        }
    }

    private function storeEventPhoto(array $data, $file)
    {
        if (!empty($data['photo_id'])) {
            $photo = YearbookEventPhoto::findOrFail($data['photo_id']);
            $event = $photo->event;
        } else {
            $event = YearbookEvent::findOrFail($data['event_id'] ?? 0);
            $photo = null;
        }

        // Album pictures print about 3.5in wide, so a smaller copy keeps the PDF light.
        $path = $file->store("yearbook_events/{$event->batch_year}", 'public');
        YearbookPhotos::optimise(Storage::disk('public')->path($path), 1400);

        if ($photo) {
            Storage::disk('public')->delete($photo->path);
            $photo->update(['path' => $path]);
        } else {
            $photo = $event->photos()->create([
                'path' => $path,
                'sort' => (int) $event->photos()->max('sort') + 1,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Picture saved.',
            'id'      => $photo->id,
            'url'     => asset('storage/' . $path) . '?v=' . time(),
        ]);
    }
}
