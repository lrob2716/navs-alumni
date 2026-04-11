<?php

use Livewire\Component;
use App\Models\Alumni;
use App\Models\AlumniRequest;
use App\Models\Yearbook;
use App\Models\Strand;

new class extends Component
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
};
?>

<div>
    <div class="page-header">
        <div class="page-title-wrap">
            <h1 class="page-title">Dashboard Overview</h1>
            <p class="page-subtitle">Welcome back, Admin — here's what's happening today.</p>
        </div>
        <span class="page-date" id="pageDate"></span>
    </div>

    <div class="stats-grid">
        <div class="stat-card" style="--delay:.05s;--card-top:linear-gradient(90deg,#9b1c1c,#c8960c);--card-orb:radial-gradient(circle,rgba(155,28,28,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon ic1"><i class="fa fa-users"></i></div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 12%</span>
            </div>
            <span class="stat-num" data-target="{{ $totalAlumni }}">0</span>
            <span class="stat-label">Total Alumni</span>
            <div class="stat-shimmer"></div>
        </div>
        <div class="stat-card" style="--delay:.12s;--card-top:linear-gradient(90deg,#c8960c,#f5c842);--card-orb:radial-gradient(circle,rgba(200,150,12,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon ic2"><i class="fa fa-graduation-cap"></i></div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 2%</span>
            </div>
            <span class="stat-num" data-target="{{ $totalStrands }}">0</span>
            <span class="stat-label">Active Strands</span>
            <div class="stat-shimmer"></div>
        </div>
        <div class="stat-card" style="--delay:.19s;--card-top:linear-gradient(90deg,#d97706,#fbbf24);--card-orb:radial-gradient(circle,rgba(217,119,6,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon ic3"><i class="fa fa-clock"></i></div>
                <span class="stat-trend trend-down"><i class="fa fa-arrow-down"></i> 1</span>
            </div>
            <span class="stat-num" data-target="{{ $pendingCount }}">0</span>
            <span class="stat-label">Pending Requests</span>
            <div class="stat-shimmer"></div>
        </div>
        <div class="stat-card" style="--delay:.26s;--card-top:linear-gradient(90deg,#7c3aed,#a78bfa);--card-orb:radial-gradient(circle,rgba(124,58,237,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon ic4"><i class="fa fa-book"></i></div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 3</span>
            </div>
            <span class="stat-num" data-target="{{ $totalYearbooks }}">0</span>
            <span class="stat-label">Yearbook Files</span>
            <div class="stat-shimmer"></div>
        </div>
    </div>

    <div class="panel" style="--delay:.34s">
        <div class="panel-header">
            <h2 class="panel-title"><i class="fa fa-bolt"></i> Recent Activities</h2>
            <span class="panel-badge">{{ count($recentActivities) }} entries</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Activity</th>
                        <th>User</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentActivities as $a)
                    <tr>
                        <td>{{ $a['activity'] }}</td>
                        <td>{{ $a['user'] }}</td>
                        <td>{{ $a['date'] }}</td>
                        <td>
                            @if($a['status'] === 'Completed')
                                <span class="badge badge-success">Completed</span>
                            @elseif($a['status'] === 'Rejected')
                                <span class="badge" style="background:rgba(220,38,38,.10);color:#dc2626;border:1px solid rgba(220,38,38,.20)">Rejected</span>
                            @else
                                <span class="badge badge-warn">Pending</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" style="text-align:center;padding:40px;color:var(--muted)">No recent activities.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>