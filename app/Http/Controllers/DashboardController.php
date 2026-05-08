<?php

namespace App\Http\Controllers;

use App\Models\Alumni;
use App\Models\Strand;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $totalAlumni  = Alumni::count();
        $totalStrands = Strand::count();

        // Guard every optional model with Schema::hasTable
        $totalYearbooks = Schema::hasTable('yearbooks')
            ? \App\Models\Yearbook::count()
            : 0;

        $pendingCount = Schema::hasTable('yearbook_requests')
            ? \App\Models\YearbookRequest::where('status', 'pending')->count()
            : 0;

        $recentActivities = [];
        if (Schema::hasTable('yearbook_requests')) {
            $recentActivities = \App\Models\YearbookRequest::with('alumni')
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

        return view('admin.dashboard', compact(
            'totalAlumni',
            'totalStrands',
            'pendingCount',
            'totalYearbooks',
            'recentActivities'
        ));
    }
}