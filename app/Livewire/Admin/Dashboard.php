<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Alumni;
use App\Models\AlumniRequest;
use App\Models\Yearbook;
use App\Models\Strand;

class Dashboard extends Component
{
    public function render()
    {
        $totalAlumni    = Alumni::count();
        $totalStrands   = Strand::count();
        $pendingCount   = AlumniRequest::where('status', 'pending')->count();
        $totalYearbooks = Yearbook::count();

        $recentActivities = AlumniRequest::latest()
            ->take(5)
            ->get()
            ->map(fn($r) => [
                'activity' => 'Alumni Registration Request',
                'user'     => $r->name,
                'date'     => $r->created_at->format('M d, Y g:i A'),
                'status'   => match($r->status) {
                    'approved' => 'Completed',
                    'rejected' => 'Rejected',
                    default    => 'Pending',
                },
            ])->toArray();

        return view('components.admin.dashboard', compact(
            'totalAlumni', 'totalStrands',
            'pendingCount', 'totalYearbooks',
            'recentActivities'
        ))->layout('layouts.app', ['pageTitle' => 'Dashboard']);
    }
}