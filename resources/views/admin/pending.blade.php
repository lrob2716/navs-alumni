@extends('layouts.admin')
@section('title', 'Pending Requests')
@section('page-title', 'Pending Requests')
@section('live_scope', 'pending')
@section('page-sub', 'New portal accounts to approve, and alumni asking for their batch yearbook.')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/pending.css') }}?v={{ filemtime(public_path('css/admin/pending.css')) }}">
@endpush
@section('content')
@php
  // An email may only wrap at the "@" (never "testing1@gmail.c / om"). Each part is escaped.
  $splitEmail = fn($email) => str_contains((string) $email, '@')
      ? e(strstr($email, '@', true)) . '<wbr>' . e(strstr($email, '@'))
      : e($email);
@endphp

{{-- ── New accounts: registrations the school did not have on record ── --}}
<div class="panel pr-accounts" style="--delay:.04s" id="newAccounts">
  <div class="panel-header">
    <div>
      <h2 class="panel-title"><i class="fa fa-user-clock"></i> New accounts
        @if($accountsPending)<span class="panel-badge">{{ $accountsPending }} waiting</span>@endif
      </h2>
      <p class="pr-panel-sub">People who registered with an email the school does not have on record. Check that they really graduated from NAVS in that batch before approving; an account opens that batch's yearbook and classmates list.</p>
    </div>
  </div>

  @if($accounts->isEmpty())
    <div class="pr-accounts-empty"><i class="fa fa-circle-check"></i> No accounts waiting. Graduates whose email the school already has are let in automatically.</div>
  @else
  <div class="table-wrap">
    <table class="data-table pr-stack">
      <thead>
        <tr><th>Name</th><th>Says they are</th><th>Registered</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        @foreach($accounts as $acc)
        <tr>
          <td class="pr-cell-wide">
            <div class="pr-name-cell">
              <div class="pr-avatar">{{ strtoupper(substr($acc['name'], 0, 1)) }}</div>
              <div class="pr-name-text">
                <span>{{ $acc['name'] }}</span>
                <span class="pr-hint pr-email">{!! $splitEmail($acc['email']) !!}</span>
              </div>
            </div>
          </td>
          <td class="pr-cell-wide" data-label="Says they are">
            <strong>{{ $acc['strand'] }} · Batch {{ $acc['year'] }}</strong>
            <div class="pr-hint">{{ $acc['batchmates'] }} other{{ $acc['batchmates'] == 1 ? '' : 's' }} on record for that batch</div>
            @if($acc['minor'])
              <div class="pr-hint" style="color:#b45309;font-weight:600"><i class="fa fa-child"></i> Under 18 · parent/guardian consent: {{ $acc['guardian'] ?: '—' }}</div>
            @endif
          </td>
          <td data-label="Registered"><span class="pr-date">{{ $acc['date'] }}</span></td>
          <td data-label="Status">
            @if($acc['status'] === 'pending')
              <span class="badge badge-pending">Waiting</span>
            @else
              <span class="badge badge-rejected">Rejected</span>
            @endif
          </td>
          <td class="pr-cell-wide">
            <div class="pr-actions">
              <form method="POST" action="{{ route('accounts.approve', $acc['id']) }}" style="display:inline"
                    onsubmit="return confirm('Approve ' + @js($acc['name']) + '? They can sign in and open the Batch {{ $acc['year'] }} yearbook.')">
                @csrf @method('PATCH')
                <button type="submit" class="pr-btn pr-btn-approve"><i class="fa fa-check"></i> Approve</button>
              </form>
              @if($acc['status'] === 'pending')
              <form method="POST" action="{{ route('accounts.reject', $acc['id']) }}" style="display:inline"
                    onsubmit="return confirm('Reject ' + @js($acc['name']) + '? They will be told their registration was not approved.')">
                @csrf @method('PATCH')
                <button type="submit" class="pr-btn pr-btn-reject"><i class="fa fa-xmark"></i> Reject</button>
              </form>
              @endif
            </div>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>

<h2 class="pr-section-title"><i class="fa fa-book-open"></i> Yearbook requests
  <small>Publishing a batch's yearbook approves its waiting requests automatically.</small>
</h2>

<div class="pr-stats-grid">
  <div class="stat-card" style="--delay:.07s">
    <div class="stat-top">
      <div class="stat-icon" style="background:rgba(234,179,8,.15)">
        <i class="fa fa-clock" style="color:#ca8a04"></i>
      </div>
    </div>
    <span class="stat-num" data-target="{{ $pendingCount }}">0</span>
    <span class="stat-label">Pending</span>
    <div class="stat-shimmer"></div>
  </div>
  <div class="stat-card" style="--delay:.13s">
    <div class="stat-top">
      <div class="stat-icon" style="background:rgba(22,163,74,.12)">
        <i class="fa fa-circle-check" style="color:#16a34a"></i>
      </div>
    </div>
    <span class="stat-num" data-target="{{ $approvedCount }}">0</span>
    <span class="stat-label">Approved</span>
    <div class="stat-shimmer"></div>
  </div>
  <div class="stat-card" style="--delay:.19s">
    <div class="stat-top">
      <div class="stat-icon" style="background:rgba(155,28,28,.10)">
        <i class="fa fa-circle-xmark" style="color:#9b1c1c"></i>
      </div>
    </div>
    <span class="stat-num" data-target="{{ $rejectedCount }}">0</span>
    <span class="stat-label">Rejected</span>
    <div class="stat-shimmer"></div>
  </div>
</div>

<div class="panel" style="--delay:.26s">
  <div class="panel-header">
    <h2 class="panel-title"><i class="fa fa-book-open"></i> Yearbook Requests</h2>
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
      <span class="panel-badge" id="tableCount">{{ count($requests) }} requests</span>
      <button type="button" class="pr-filter-btn active" data-filter="all">All</button>
      <button type="button" class="pr-filter-btn" data-filter="pending">Pending</button>
      <button type="button" class="pr-filter-btn" data-filter="approved">Approved</button>
      <button type="button" class="pr-filter-btn" data-filter="rejected">Rejected</button>
    </div>
  </div>

  <div class="table-wrap">
    <table class="data-table pr-stack" id="pendingTable">
      <thead>
        <tr>
          <th>#</th>
          <th>Name</th>
          <th>Batch</th>
          <th>Submitted</th>
          <th>Yearbook</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="pendingBody">
        @forelse($requests as $r)
        <tr data-status="{{ $r['status'] }}">
          <td class="pr-cell-id"><span class="pr-id-badge">#{{ $r['id'] }}</span></td>
          <td class="pr-cell-wide">
            <div class="pr-name-cell">
              <div class="pr-avatar">{{ strtoupper(substr($r['name'], 0, 1)) }}</div>
              {{-- Email under the name, strand beside the year: nine columns did not
                   fit beside the sidebar and pushed Approve / Reject out of view. --}}
              <div class="pr-name-text">
                <span>{{ $r['name'] }}</span>
                <span class="pr-hint pr-email">{!! $splitEmail($r['email']) !!}</span>
              </div>
            </div>
          </td>
          <td data-label="Batch" class="pr-cell-batch"><strong>{{ $r['batch_year'] }}</strong> <span class="alm-strand alm-strand-{{ strtolower($r['strand']) }}">{{ $r['strand'] }}</span></td>
          <td data-label="Submitted"><span class="pr-date"><i class="fa fa-calendar-days" style="font-size:11px;color:var(--muted);margin-right:5px"></i>{{ $r['date'] }}</span></td>
          <td data-label="Yearbook">
            @if($r['yearbook_ready'])
              <span class="badge badge-success" title="Approving sends them the download link"><i class="fa fa-check"></i> Published</span>
            @else
              <span class="badge badge-pending" title="Approving only tells them it is coming; publish it in Yearbooks">Not yet</span>
            @endif
          </td>
          <td data-label="Status">
            @if($r['status'] === 'approved')
              <span class="badge badge-success">Approved</span>
            @elseif($r['status'] === 'rejected')
              <span class="badge badge-rejected">Rejected</span>
            @else
              <span class="badge badge-pending">Pending</span>
            @endif
          </td>
          <td class="pr-cell-wide pr-cell-actions">
            <div class="pr-actions">
              @if($r['status'] === 'pending')
                <form method="POST" action="{{ route('pending.approve', $r['id']) }}" style="display:inline"
                  onsubmit="return confirm(@js($r['yearbook_ready'] ? 'Approve and send ' . $r['name'] . ' the download link?' : 'Approve? ' . $r['name'] . ' will be told the yearbook is coming, and gets the link automatically once you publish it.'))">
                  @csrf @method('PATCH')
                  <button type="submit" class="pr-btn pr-btn-approve" style="cursor:pointer">
                    <i class="fa fa-check"></i> Approve
                  </button>
                </form>
                <form method="POST" action="{{ route('pending.reject', $r['id']) }}" style="display:inline"
                  onsubmit="return confirm('Reject this request from ' + @js($r['name']) + '?')">
                  @csrf @method('PATCH')
                  <button type="submit" class="pr-btn pr-btn-reject" style="cursor:pointer">
                    <i class="fa fa-xmark"></i> Reject
                  </button>
                </form>
              @else
                <span style="font-size:12px;color:var(--muted)">—</span>
              @endif
            </div>
          </td>
        </tr>
        @empty
        <tr id="emptyRow">
          <td colspan="7">
            <div class="al-empty" style="padding:40px 0">
              <div class="al-empty-icon"><i class="fa fa-inbox"></i></div>
              <h3>No requests found</h3>
              <p>Yearbook requests from alumni will appear here.</p>
            </div>
          </td>
        </tr>
        @endforelse
        @if(count($requests))
        <tr id="emptyState" hidden>
          <td colspan="7">
            <div class="al-empty" style="padding:32px 0">
              <div class="al-empty-icon"><i class="fa fa-filter"></i></div>
              <h3>No matching requests</h3>
              <p>No request has this status. Choose <strong>All</strong> to see every request.</p>
            </div>
          </td>
        </tr>
        @endif
      </tbody>
    </table>
  </div>
</div>

@endsection

@push('scripts')
<script src="{{ asset('js/admin/pending.js') }}?v={{ filemtime(public_path('js/admin/pending.js')) }}"></script>
@endpush