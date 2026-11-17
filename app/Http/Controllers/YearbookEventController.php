<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Models\YearbookEvent;
use App\Models\YearbookEventPhoto;
use App\Services\YearbookBuilder;

/**
 * The events of a school year and their pictures, compiled into one
 * "Events Album" document per year.
 *
 * Every event is a draft until staff publish it: only published events reach
 * the alumni's copy of the album.
 */
class YearbookEventController extends Controller
{
    private const YEAR_RULE = 'required|digits:4|integer|min:1990|max:2099';

    public function __construct(private YearbookBuilder $builder) {}

    private function present(YearbookEvent $event): array
    {
        return [
            'id'           => $event->id,
            'batch_year'   => $event->batch_year,
            'title'        => $event->title,
            'category'     => $event->category ?? '',
            'event_date'   => $event->event_date?->format('Y-m-d') ?? '',
            'description'  => $event->description ?? '',
            'status'       => $event->status ?? 'draft',
            'published_at' => $event->published_at?->format('M d, Y g:i A'),
            'photos'       => $event->photos->map(fn($p) => [
                'id'      => $p->id,
                'caption' => $p->caption ?? '',
                'url'     => asset('storage/' . $p->path) . '?v=' . $p->updated_at?->timestamp,
            ])->all(),
        ];
    }

    private function rules(): array
    {
        return [
            'title'       => 'required|string|max:150',
            'category'    => ['nullable', Rule::in(array_keys(YearbookEvent::CATEGORIES))],
            'event_date'  => 'nullable|date',
            'description' => 'nullable|string|max:1000',
        ];
    }

    /** Respond with JSON to the builder, or redirect back for the archive page's plain forms. */
    private function reply(Request $request, string $message, array $extra = [])
    {
        return $request->expectsJson()
            ? response()->json(array_merge(['success' => true, 'message' => $message], $extra))
            : back()->with('success', $message);
    }

    // ─── Event archive page (every school year, searchable) ─────────────────

    public function archive(Request $request)
    {
        $filters = $request->validate([
            'year'     => 'nullable|digits:4|integer',
            'category' => ['nullable', Rule::in(array_keys(YearbookEvent::CATEGORIES))],
            'status'   => 'nullable|in:draft,published',
            'q'        => 'nullable|string|max:100',
        ]);

        $events = YearbookEvent::query()
            ->with(['photos' => fn($q) => $q->select('id', 'yearbook_event_id', 'path', 'updated_at')])
            ->withCount('photos')
            ->when($filters['year'] ?? null, fn($q, $y) => $q->where('batch_year', $y))
            ->when($filters['category'] ?? null, fn($q, $c) => $q->where('category', $c))
            ->when($filters['status'] ?? null, fn($q, $s) => $q->where('status', $s))
            ->when($filters['q'] ?? null, fn($q, $term) => $q->where(fn($w) => $w
                ->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")))
            ->orderByDesc('batch_year')
            ->orderByRaw('event_date IS NULL')->orderByDesc('event_date')->orderBy('sort')
            ->paginate(12)
            ->withQueryString();

        // One annual document per school year.
        $years = YearbookEvent::query()
            ->selectRaw("batch_year, COUNT(*) as events, SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published")
            ->groupBy('batch_year')->orderByDesc('batch_year')->get()
            ->map(function ($row) {
                $row->photos = YearbookEventPhoto::whereHas('event', fn($q) => $q->where('batch_year', $row->batch_year))->count();
                return $row;
            });

        $totals = [
            'events'    => YearbookEvent::count(),
            'published' => YearbookEvent::published()->count(),
            'drafts'    => YearbookEvent::where('status', '!=', 'published')->count(),
            'photos'    => YearbookEventPhoto::count(),
        ];

        return view('admin.events', [
            'events'     => $events,
            'years'      => $years,
            'totals'     => $totals,
            'filters'    => $filters,
            'categories' => YearbookEvent::CATEGORIES,
        ]);
    }

    // ─── Builder API ──────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $request->validate(['batch_year' => self::YEAR_RULE]);

        return response()->json([
            'events'     => $this->builder->events((int) $request->batch_year)
                ->map(fn($e) => $this->present($e))->all(),
            'categories' => YearbookEvent::CATEGORIES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['batch_year' => self::YEAR_RULE] + $this->rules());

        $event = YearbookEvent::create([
            'batch_year'  => $data['batch_year'],
            'title'       => $data['title'],
            'category'    => $data['category'] ?? null,
            'event_date'  => ($data['event_date'] ?? null) ?: null,
            'description' => $data['description'] ?? null,
            'status'      => 'draft',
            'sort'        => (int) YearbookEvent::where('batch_year', $data['batch_year'])->max('sort') + 1,
        ]);

        if (!$request->expectsJson()) {
            // Straight to the builder's Events tab, where the pictures are added.
            return redirect()->route('yearbook.index', ['batch' => $event->batch_year, 'tab' => 'events'])
                ->with('success', "Event \"{$event->title}\" added as a draft. Add its pictures below, then publish it.");
        }

        return $this->reply($request, "Event \"{$event->title}\" added as a draft.", [
            'event' => $this->present($event->load('photos')),
        ]);
    }

    public function update(Request $request, $id)
    {
        $event = YearbookEvent::findOrFail($id);
        $data  = $request->validate($this->rules());

        $event->update([
            'title'       => $data['title'],
            'category'    => $data['category'] ?? null,
            'event_date'  => ($data['event_date'] ?? null) ?: null,
            'description' => $data['description'] ?? null,
        ]);

        return $this->reply($request, 'Event saved.');
    }

    /** Publishing is its own action: saving or adding pictures never publishes. */
    public function status(Request $request, $id)
    {
        $event = YearbookEvent::withCount('photos')->findOrFail($id);
        $data  = $request->validate(['status' => 'required|in:draft,published']);
        $this->requirePublishPermission();

        if ($data['status'] === 'published' && $event->photos_count === 0) {
            $message = 'Add at least one picture before publishing this event.';
            return $request->expectsJson()
                ? response()->json(['error' => $message], 422)
                : back()->with('error', $message);
        }

        $event->update([
            'status'       => $data['status'],
            'published_at' => $data['status'] === 'published' ? now() : null,
        ]);

        \App\Models\AuditLog::record(
            $data['status'] === 'published' ? 'event.published' : 'event.unpublished',
            ($data['status'] === 'published' ? 'Published' : 'Unpublished') . " the event \"{$event->title}\" ({$event->batch_year})",
            $event
        );

        return $this->reply($request, $data['status'] === 'published'
            ? "\"{$event->title}\" is published. Alumni of batch {$event->batch_year} now see it in their events album."
            : "\"{$event->title}\" was unpublished and moved back to drafts.", ['status' => $event->status]);
    }

    public function caption(Request $request, $photoId)
    {
        $photo = YearbookEventPhoto::findOrFail($photoId);
        $data  = $request->validate(['caption' => 'nullable|string|max:200']);

        $photo->update(['caption' => trim((string) ($data['caption'] ?? '')) ?: null]);

        return response()->json(['success' => true, 'message' => 'Caption saved.', 'caption' => $photo->caption ?? '']);
    }

    public function destroy(Request $request, $id)
    {
        $this->requirePublishPermission();

        $event = YearbookEvent::with('photos')->findOrFail($id);

        foreach ($event->photos as $photo) {
            Storage::disk('public')->delete($photo->path);
        }
        $event->delete();
        \App\Models\AuditLog::record('event.deleted', "Deleted the event \"{$event->title}\" ({$event->batch_year}) and its " . $event->photos->count() . ' picture(s)', $event);

        return $this->reply($request, 'Event removed.');
    }

    /** The year's Events Album as a PDF (inline, or as a download with ?download=1). */
    public function album(Request $request)
    {
        $request->validate(['batch_year' => self::YEAR_RULE, 'published' => 'nullable|boolean']);
        $batchYear     = (int) $request->batch_year;
        $publishedOnly = $request->boolean('published');

        try {
            $path = $this->builder->eventsAlbum($batchYear, $publishedOnly);
        } catch (\Throwable $e) {
            Log::error('Events album error: ' . $e->getMessage());
            return response()->json(['error' => 'The events album could not be built. Please try again; if it keeps failing, tell the system administrator (details are in the error log).'], 500);
        }

        if (!$path) {
            $what = $publishedOnly ? 'published event pictures' : 'event pictures';
            return response()->json(['error' => "No {$what} for {$batchYear} yet."], 404);
        }

        $name = "NAVS_Events_Album_{$batchYear}.pdf";

        return $request->boolean('download')
            ? response()->download($path, $name)
            : response()->file($path, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"{$name}\""]);
    }
}
