<?php

namespace App\Http\Controllers;

use App\Models\Alumni;
use App\Models\Yearbook;
use App\Models\YearbookEvent;
use Illuminate\Http\Request;

/**
 * Public home page. Guests only see what is safe to show to anyone: the titles
 * and years of published yearbooks and the names and dates of published
 * events. Opening a yearbook or an album still requires signing in.
 */
class HomeController extends Controller
{
    public function index(Request $request)
    {
        if ($user = $request->user()) {
            return redirect()->route($user->role === 'admin' ? 'dashboard' : 'alumnus.dashboard');
        }

        $q = trim((string) $request->query('q', ''));
        $q = mb_substr($q, 0, 80);

        $yearbooks = Yearbook::published()
            ->when($q !== '', fn($query) => $query->where(fn($w) => $w
                ->where('title', 'like', "%{$q}%")
                ->orWhere('batch_year', 'like', "%{$q}%")))
            ->orderByDesc('batch_year')->orderByDesc('updated_at')
            ->get(['id', 'title', 'batch_year', 'updated_at'])
            ->unique('batch_year')
            ->take($q !== '' ? 12 : 4)
            ->values();

        $events = YearbookEvent::published()
            ->when($q !== '', fn($query) => $query->where(fn($w) => $w
                ->where('title', 'like', "%{$q}%")
                ->orWhere('batch_year', 'like', "%{$q}%")))
            ->orderByDesc('event_date')->orderByDesc('published_at')
            ->take($q !== '' ? 12 : 4)
            ->get(['id', 'title', 'category', 'event_date', 'batch_year']);

        return view('home', [
            'q'         => $q,
            'yearbooks' => $yearbooks,
            'events'    => $events,
            'counts'    => [
                'yearbooks' => Yearbook::published()->distinct('batch_year')->count('batch_year'),
                'events'    => YearbookEvent::published()->count(),
                'alumni'    => Alumni::count(),
            ],
        ]);
    }
}
