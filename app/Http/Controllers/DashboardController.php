<?php

namespace App\Http\Controllers;

use App\Models\Alumni;
use App\Models\Strand;
use App\Models\Yearbook;
use App\Models\YearbookRequest;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $totalAlumni  = Alumni::count();
        $totalStrands = Strand::count();

        $totalYearbooks = Schema::hasTable('yearbooks')
            ? Yearbook::count()
            : 0;

        $yearbookCount = $totalYearbooks;

        $pendingCount = Schema::hasTable('yearbook_requests')
            ? YearbookRequest::where('status', 'pending')->count()
            : 0;

        $recentActivities = [];
        if (Schema::hasTable('yearbook_requests')) {
            $recentActivities = YearbookRequest::with('alumni')
                ->latest()
                ->take(5)
                ->get()
                ->map(fn($r) => [
                    'activity' => 'Yearbook Request',
                    'user'     => $r->alumni->name ?? '—',
                    'date'     => $r->created_at->format('M d, Y g:i A'),
                    'status'   => ucfirst($r->status),
                ])->toArray();
        }

        $profile = null;

        return view('admin.dashboard', compact(
            'totalAlumni',
            'totalStrands',
            'pendingCount',
            'totalYearbooks',
            'yearbookCount',
            'recentActivities',
            'profile'
        ));
    }
}