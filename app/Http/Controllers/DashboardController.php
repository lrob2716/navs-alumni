<?php

namespace App\Http\Controllers;

use App\Models\Alumni;
use App\Models\Announcement;
use App\Models\User;
use App\Models\Yearbook;
use App\Models\YearbookEvent;
use App\Models\YearbookRequest;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'alumni'    => Alumni::count(),
            'pending'   => YearbookRequest::where('status', 'pending')->count()
                         + User::where('role', 'alumnus')->where('status', 'pending')->count(),
            'yearbooks' => Yearbook::count(),
            'events'    => YearbookEvent::count(),
            'drafts'    => YearbookEvent::where('status', '!=', 'published')->count(),
        ];

        $latestYearbooks = Yearbook::orderByDesc('batch_year')->orderByDesc('updated_at')->take(4)->get();

        return view('admin.dashboard', [
            'stats'            => $stats,
            'pendingCount'     => $stats['pending'],
            'recentActivities' => $this->recentActivity(),
            'latestYearbooks'  => $latestYearbooks,
        ]);
    }

    /** The latest things that happened across the system, newest first. */
    private function recentActivity(): Collection
    {
        $requests = YearbookRequest::with('alumni')->latest()->take(6)->get()->map(fn($r) => [
            'icon'   => 'fa-book-open',
            'tone'   => 'ic3',
            'text'   => 'Yearbook request from ' . ($r->alumni->name ?? 'an alumnus'),
            'status' => ucfirst($r->status),
            'at'     => $r->created_at,
        ]);

        $registrations = User::where('role', 'alumnus')->latest()->take(6)->get()->map(fn($u) => [
            'icon'   => 'fa-user-plus',
            'tone'   => 'ic4',
            'text'   => "New alumni registration: {$u->name}",
            'status' => ($u->status ?? 'active') === 'pending' ? 'Waiting' : ucfirst($u->status ?? 'active'),
            'at'     => $u->created_at,
        ]);

        $yearbooks = Yearbook::latest('updated_at')->take(6)->get()->map(fn($y) => [
            'icon'   => 'fa-book',
            'tone'   => 'ic1',
            'text'   => $y->isPublished() ? "{$y->title} published" : "{$y->title} unpublished",
            'status' => $y->isPublished() ? 'Published' : 'Unpublished',
            'at'     => $y->updated_at,
        ]);

        $events = YearbookEvent::whereNotNull('published_at')->latest('published_at')->take(6)->get()->map(fn($e) => [
            'icon'   => 'fa-calendar-days',
            'tone'   => 'ic5',
            'text'   => "Event \"{$e->title}\" ({$e->batch_year}) published",
            'status' => 'Published',
            'at'     => $e->published_at,
        ]);

        $announcements = Announcement::latest()->take(6)->get()->map(fn($a) => [
            'icon'   => 'fa-bullhorn',
            'tone'   => 'ic2',
            'text'   => "Announcement: {$a->title}",
            'status' => ucfirst($a->status ?? 'draft'),
            'at'     => $a->created_at,
        ]);

        return collect()
            ->concat($requests)->concat($registrations)->concat($yearbooks)->concat($events)->concat($announcements)
            ->filter(fn($a) => $a['at'])
            ->sortByDesc('at')
            ->take(8)
            ->values();
    }
}
