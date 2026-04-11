<?php

use Livewire\Component;
use App\Models\AlumniRequest;

new class extends Component
{
    public function render()
    {
        $requests = AlumniRequest::orderBy('created_at', 'desc')
            ->get()
            ->map(fn($r) => [
                'id'     => $r->alumni_id,
                'name'   => $r->name,
                'email'  => $r->email,
                'date'   => $r->created_at->format('M d, Y'),
                'status' => $r->status,
            ])->toArray();

        $pendingCount  = collect($requests)->where('status', 'pending')->count();
        $approvedCount = collect($requests)->where('status', 'approved')->count();
        $rejectedCount = collect($requests)->where('status', 'rejected')->count();

        return view('components.admin.pending', compact(
            'requests', 'pendingCount', 'approvedCount', 'rejectedCount'
        ))->layout('layouts.app', ['pageTitle' => 'Pending Requests']);
    }
};
?>

<div>
    @if(session('success'))
        <div class="pr-flash pr-flash-success">
            <i class="fa fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif

    <div class="page-header">
        <div class="page-title-wrap">
            <h1 class="page-title">Pending Requests</h1>
            <p class="page-subtitle">Review and manage alumni verification requests.</p>
        </div>
        <span class="page-date" id="pageDate"></span>
    </div>

    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:28px;">
        <div class="stat-card" style="--delay:.05s;--card-top:linear-gradient(90deg,#d97706,#fbbf24);--card-orb:radial-gradient(circle,rgba(217,119,6,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon ic3"><i class="fa fa-clock"></i></div>
                <span class="stat-trend trend-down"><i class="fa fa-arrow-down"></i> live</span>
            </div>
            <span class="stat-num" data-target="{{ $pendingCount }}">0</span>
            <span class="stat-label">Pending</span>
            <div class="stat-shimmer"></div>
        </div>
        <div class="stat-card" style="--delay:.12s;--card-top:linear-gradient(90deg,#16a34a,#4ade80);--card-orb:radial-gradient(circle,rgba(22,163,74,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon" style="background:linear-gradient(135deg,rgba(22,163,74,.12),rgba(74,222,128,.06));color:#16a34a;border:1px solid rgba(22,163,74,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
                    <i class="fa fa-circle-check"></i>
                </div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> live</span>
            </div>
            <span class="stat-num" data-target="{{ $approvedCount }}">0</span>
            <span class="stat-label">Approved</span>
            <div class="stat-shimmer"></div>
        </div>
        <div class="stat-card" style="--delay:.19s;--card-top:linear-gradient(90deg,#9b1c1c,#c41e1e);--card-orb:radial-gradient(circle,rgba(155,28,28,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon ic1"><i class="fa fa-circle-xmark"></i></div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> live</span>
            </div>
            <span class="stat-num" data-target="{{ $rejectedCount }}">0</span>
            <span class="stat-label">Rejected</span>
            <div class="stat-shimmer"></div>
        </div>
    </div>

    <div class="panel" style="--delay:.26s">
        <div class="panel-header">
            <h2 class="panel-title"><i class="fa fa-user-clock"></i> Alumni Verification Requests</h2>
            <div style="display:flex;align-items:center;gap:10px;">
                <span class="panel-badge" id="tableCount">{{ count($requests) }} requests</span>
                <button class="pr-filter-btn active" data-filter="all">All</button>
                <button class="pr-filter-btn" data-filter="pending">Pending</button>
                <button class="pr-filter-btn" data-filter="approved">Approved</button>
                <button class="pr-filter-btn" data-filter="rejected">Rejected</button>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table" id="pendingTable">
                <thead>
                    <tr>
                        <th>Alumni ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="pendingBody">
                    @forelse($requests as $r)
                    <tr data-status="{{ $r['status'] }}">
                        <td><span class="pr-id-badge">#{{ $r['id'] }}</span></td>
                        <td>
                            <div class="pr-name-cell">
                                <div class="pr-avatar">{{ strtoupper(substr($r['name'], 0, 1)) }}</div>
                                <span>{{ $r['name'] }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="pr-email">
                                <i class="fa fa-envelope" style="font-size:11px;color:var(--muted);margin-right:5px;"></i>
                                {{ $r['email'] }}
                            </span>
                        </td>
                        <td>
                            <span class="pr-date">
                                <i class="fa fa-calendar-days" style="font-size:11px;color:var(--muted);margin-right:5px;"></i>
                                {{ $r['date'] }}
                            </span>
                        </td>
                        <td>
                            @if($r['status'] === 'approved')
                                <span class="badge badge-success">Approved</span>
                            @elseif($r['status'] === 'rejected')
                                <span class="badge badge-rejected">Rejected</span>
                            @else
                                <span class="badge badge-pending">Pending</span>
                            @endif
                        </td>
                        <td>
                            <div class="pr-actions">
                                @if($r['status'] === 'pending')
                                    <form method="POST"
                                        action="{{ route('pending.approve', $r['id']) }}"
                                        style="display:inline"
                                        onsubmit="return confirm('Approve {{ addslashes($r['name']) }}?')">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="pr-btn pr-btn-approve">
                                            <i class="fa fa-check"></i> Approve
                                        </button>
                                    </form>
                                    <form method="POST"
                                        action="{{ route('pending.reject', $r['id']) }}"
                                        style="display:inline"
                                        onsubmit="return confirm('Reject {{ addslashes($r['name']) }}?')">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="pr-btn pr-btn-reject">
                                            <i class="fa fa-xmark"></i> Reject
                                        </button>
                                    </form>
                                @else
                                    <span class="pr-resolved">
                                        <i class="fa fa-check-double"></i> Resolved
                                    </span>
                                @endif
                                <button class="pr-btn pr-btn-view" title="View Details"
                                    onclick="openModal('{{ $r['id'] }}','{{ addslashes($r['name']) }}','{{ $r['email'] }}','{{ $r['date'] }}','{{ $r['status'] }}')">
                                    <i class="fa fa-eye"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align:center;padding:48px;color:var(--muted)">
                            <i class="fa fa-inbox" style="font-size:32px;display:block;margin-bottom:10px;opacity:.3"></i>
                            No requests found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pr-empty" id="emptyState" style="display:none;">
            <i class="fa fa-inbox"></i>
            <p>No requests found.</p>
        </div>
    </div>

    {{-- DETAIL MODAL --}}
    <div class="pr-modal-overlay" id="modalOverlay" onclick="closeModal(event)">
        <div class="pr-modal">
            <div class="pr-modal-header">
                <h3 class="pr-modal-title"><i class="fa fa-id-card"></i> Alumni Details</h3>
                <button class="pr-modal-close" onclick="closeModal(null)">
                    <i class="fa fa-xmark"></i>
                </button>
            </div>
            <div class="pr-modal-body">
                <div class="pr-modal-avatar" id="mAvatar">J</div>
                <div class="pr-modal-grid">
                    <div class="pr-modal-field">
                        <span class="pr-modal-label">Alumni ID</span>
                        <span class="pr-modal-value" id="mId">—</span>
                    </div>
                    <div class="pr-modal-field">
                        <span class="pr-modal-label">Full Name</span>
                        <span class="pr-modal-value" id="mName">—</span>
                    </div>
                    <div class="pr-modal-field">
                        <span class="pr-modal-label">Email Address</span>
                        <span class="pr-modal-value" id="mEmail">—</span>
                    </div>
                    <div class="pr-modal-field">
                        <span class="pr-modal-label">Submitted</span>
                        <span class="pr-modal-value" id="mDate">—</span>
                    </div>
                    <div class="pr-modal-field">
                        <span class="pr-modal-label">Status</span>
                        <span class="pr-modal-value" id="mStatus">—</span>
                    </div>
                </div>
            </div>
            <div class="pr-modal-footer" id="mFooter"></div>
        </div>
    </div>

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/admin/pending.css') }}">
    @endpush

    @push('scripts')
        <script src="{{ asset('js/admin/pending.js') }}"></script>
    @endpush
</div>