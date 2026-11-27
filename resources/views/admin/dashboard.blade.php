@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('live_scope', 'dashboard')

@section('content')

<div class="page-header">
  <div class="page-title-wrap">
    <h1 class="page-title">Dashboard</h1>
    <p class="page-subtitle">Welcome, {{ explode(' ', auth()->user()->name ?? 'Admin')[0] }}! Here is what is happening in the archive.</p>
  </div>
  <span class="page-date" id="pageDate"></span>
</div>

@php $isAdmin = auth()->user()->isAdmin(); @endphp
<div class="stats-grid">
  <a @if($isAdmin) href="{{ route('alumni.index') }}" @endif class="stat-card">
    <span class="stat-label">Total Alumni</span>
    <span class="stat-num" data-target="{{ $stats['alumni'] }}">{{ number_format($stats['alumni']) }}</span>
    <div class="stat-top"><div class="stat-icon ic4"><i class="fa fa-users"></i></div></div>
  </a>
  <a @if($isAdmin) href="{{ route('pending.index') }}" @endif class="stat-card">
    <span class="stat-label">Pending Requests</span>
    <span class="stat-num" data-target="{{ $stats['pending'] }}">{{ $stats['pending'] }}</span>
    <div class="stat-top"><div class="stat-icon ic3"><i class="fa fa-clock"></i></div></div>
  </a>
  <a href="{{ route('yearbook.index') }}" class="stat-card">
    <span class="stat-label">Published Yearbooks</span>
    <span class="stat-num" data-target="{{ $stats['yearbooks'] }}">{{ $stats['yearbooks'] }}</span>
    <div class="stat-top"><div class="stat-icon ic1"><i class="fa fa-book"></i></div></div>
  </a>
  <a href="{{ route('events.index') }}" class="stat-card">
    <span class="stat-label">Archived Events{{ $stats['drafts'] ? " · {$stats['drafts']} draft" . ($stats['drafts'] === 1 ? '' : 's') : '' }}</span>
    <span class="stat-num" data-target="{{ $stats['events'] }}">{{ $stats['events'] }}</span>
    <div class="stat-top"><div class="stat-icon ic5"><i class="fa fa-calendar-days"></i></div></div>
  </a>
</div>

<div class="dash-grid">
  <div class="panel">
    <div class="panel-header">
      <h2 class="panel-title">Recent Activity</h2>
      <span class="panel-badge">{{ $recentActivities->count() }} latest</span>
    </div>
    <div class="table-wrap">
      <table class="data-table dash-activity">
        <thead>
          <tr>
            <th>Activity</th>
            <th>Status</th>
            <th>Time</th>
          </tr>
        </thead>
        <tbody>
          @forelse($recentActivities as $a)
          <tr>
            <td>
              <div class="dash-act">
                <span class="dash-act-icon {{ $a['tone'] }}"><i class="fa {{ $a['icon'] }}"></i></span>
                <span>{{ $a['text'] }}</span>
              </div>
            </td>
            <td>
              @php
                $badge = match ($a['status']) {
                  'Approved', 'Published', 'Active' => 'badge-success',
                  'Rejected'                        => 'badge-rejected',
                  'Pending'                         => 'badge-warn',
                  default                           => 'badge-muted',
                };
              @endphp
              <span class="badge {{ $badge }}">{{ $a['status'] }}</span>
            </td>
            <td class="dash-time">{{ $a['at']->isToday() ? 'Today, ' . $a['at']->format('g:i A') : ($a['at']->isYesterday() ? 'Yesterday, ' . $a['at']->format('g:i A') : $a['at']->format('M d, Y')) }}</td>
          </tr>
          @empty
          <tr>
            <td colspan="3" style="text-align:center;padding:40px;color:var(--muted)">No activity yet.</td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="dash-side">
    <div class="panel">
      <div class="panel-header">
        <h2 class="panel-title">Quick Actions</h2>
      </div>
      <div class="panel-body dash-actions">
        <a href="{{ route('yearbook.index') }}" class="dash-action"><i class="fa fa-book"></i> Open Yearbook Editor</a>
        <a href="{{ route('events.index') }}" class="dash-action"><i class="fa fa-calendar-plus"></i> Manage Event Archive</a>
        <a href="{{ route('announcements.index') }}" class="dash-action"><i class="fa fa-bullhorn"></i> Add Announcement</a>
        @if($isAdmin)
        <a href="{{ route('alumni.index') }}" class="dash-action"><i class="fa fa-users"></i> Manage Alumni</a>
        <a href="{{ route('pending.index') }}" class="dash-action">
          <i class="fa fa-clock"></i> Review Requests
          @if($stats['pending'] > 0)<span class="nav-badge" style="margin-left:auto;">{{ $stats['pending'] }}</span>@endif
        </a>
        @endif
      </div>
    </div>

    <div class="panel">
      <div class="panel-header">
        <h2 class="panel-title">Latest Yearbooks</h2>
        <a href="{{ route('yearbook.index') }}" class="panel-link">View All</a>
      </div>
      <div class="panel-body dash-yb-list">
        @forelse($latestYearbooks as $yb)
          <a href="{{ route('yearbook.download', $yb->id) }}" class="dash-yb" data-turbo="false" title="Download {{ $yb->title }}">
            <span class="dash-yb-cover"><i class="fa fa-book-open"></i><b>{{ $yb->batch_year }}</b></span>
            <span class="dash-yb-info">
              <strong>{{ $yb->title }}</strong>
              <small>{{ $yb->file_size_label }} · {{ $yb->downloads }} download{{ $yb->downloads == 1 ? '' : 's' }}</small>
            </span>
          </a>
        @empty
          <p class="dash-empty">No yearbooks published yet.</p>
        @endforelse
      </div>
    </div>
  </div>
</div>

@endsection

@push('styles')
<style>
  .dash-grid { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 20px; align-items: start; }
  .dash-side { display: flex; flex-direction: column; gap: 20px; }
  .dash-act { display: flex; align-items: center; gap: 12px; }
  .dash-act-icon { width: 32px; height: 32px; border-radius: 8px; display: grid; place-items: center; font-size: 13px; flex-shrink: 0; }
  .dash-time { color: var(--muted); white-space: nowrap; font-size: 12.5px; }
  .dash-actions { display: flex; flex-direction: column; gap: 8px; padding: 14px 16px; }
  .dash-action {
    display: flex; align-items: center; gap: 11px; padding: 10px 12px;
    border: 1px solid var(--border); border-radius: var(--radius-sm);
    font-size: 13px; font-weight: 500; color: var(--text); text-decoration: none;
    transition: border-color .2s, background .2s, color .2s;
  }
  .dash-action i { width: 16px; text-align: center; color: var(--primary); }
  .dash-action:hover { border-color: var(--primary); background: var(--primary-soft); color: var(--primary); }
  .dash-yb-list { display: flex; flex-direction: column; gap: 10px; padding: 14px 16px; }
  .dash-yb { display: flex; align-items: center; gap: 12px; text-decoration: none; color: var(--text); padding: 4px; border-radius: var(--radius-sm); }
  .dash-yb:hover { background: var(--surface2); }
  .dash-yb-cover {
    width: 44px; height: 56px; border-radius: 6px; flex-shrink: 0;
    background: linear-gradient(160deg, var(--primary), var(--primary-dark));
    color: #f5d77a; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 3px;
    font-size: 13px; box-shadow: inset -3px 0 0 rgba(0,0,0,.18);
  }
  .dash-yb-cover b { font-size: 10px; color: #fff; letter-spacing: .04em; }
  .dash-yb-info { display: flex; flex-direction: column; gap: 3px; min-width: 0; }
  .dash-yb-info strong { font-size: 13px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .dash-yb-info small { font-size: 11.5px; color: var(--muted); }
  .dash-empty { font-size: 13px; color: var(--muted); }
  @media (max-width: 1100px) { .dash-grid { grid-template-columns: 1fr; } }
</style>
@endpush
