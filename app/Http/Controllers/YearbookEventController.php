<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\YearbookEvent;
use App\Services\YearbookBuilder;

/**
 * The events of a school year and their pictures, compiled into one
 * "Events Album" document per year.
 */
class YearbookEventController extends Controller
{
    private const YEAR_RULE = 'required|digits:4|integer|min:1990|max:2099';

    public function __construct(private YearbookBuilder $builder) {}

    private function present(YearbookEvent $event): array
    {
        return [
            'id'          => $event->id,
            'title'       => $event->title,
            'event_date'  => $event->event_date?->format('Y-m-d') ?? '',
            'description' => $event->description ?? '',
            'photos'      => $event->photos->map(fn($p) => [
                'id'  => $p->id,
                'url' => asset('storage/' . $p->path) . '?v=' . $p->updated_at?->timestamp,
            ])->all(),
        ];
    }

    public function index(Request $request)
    {
        $request->validate(['batch_year' => self::YEAR_RULE]);

        return response()->json([
            'events' => $this->builder->events((int) $request->batch_year)
                ->map(fn($e) => $this->present($e))->all(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'batch_year'  => self::YEAR_RULE,
            'title'       => 'required|string|max:150',
            'event_date'  => 'nullable|date',
            'description' => 'nullable|string|max:1000',
        ]);

        $event = YearbookEvent::create([
            'batch_year'  => $data['batch_year'],
            'title'       => $data['title'],
            'event_date'  => ($data['event_date'] ?? null) ?: null,
            'description' => $data['description'] ?? null,
            'sort'        => (int) YearbookEvent::where('batch_year', $data['batch_year'])->max('sort') + 1,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Event \"{$event->title}\" added.",
            'event'   => $this->present($event->load('photos')),
        ]);
    }

    public function update(Request $request, $id)
    {
        $event = YearbookEvent::findOrFail($id);

        $data = $request->validate([
            'title'       => 'required|string|max:150',
            'event_date'  => 'nullable|date',
            'description' => 'nullable|string|max:1000',
        ]);

        $event->update([
            'title'       => $data['title'],
            'event_date'  => ($data['event_date'] ?? null) ?: null,
            'description' => $data['description'] ?? null,
        ]);

        return response()->json(['success' => true, 'message' => 'Event saved.']);
    }

    public function destroy($id)
    {
        $event = YearbookEvent::with('photos')->findOrFail($id);

        foreach ($event->photos as $photo) {
            Storage::disk('public')->delete($photo->path);
        }
        $event->delete();

        return response()->json(['success' => true, 'message' => 'Event removed.']);
    }

    /** The year's Events Album as a PDF (inline, or as a download with ?download=1). */
    public function album(Request $request)
    {
        $request->validate(['batch_year' => self::YEAR_RULE]);
        $batchYear = (int) $request->batch_year;

        try {
            $path = $this->builder->eventsAlbum($batchYear);
        } catch (\Throwable $e) {
            Log::error('Events album error: ' . $e->getMessage());
            return response()->json(['error' => 'The events album could not be built: ' . $e->getMessage()], 500);
        }

        if (!$path) {
            return response()->json(['error' => "No event pictures have been added for {$batchYear} yet."], 404);
        }

        $name = "NAVS_Events_Album_{$batchYear}.pdf";

        return $request->boolean('download')
            ? response()->download($path, $name)
            : response()->file($path, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"{$name}\""]);
    }
}
