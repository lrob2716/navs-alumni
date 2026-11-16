@extends('layouts.admin')

@section('title', 'Activity Log')
@section('page-title', 'Activity Log')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/activity.css') }}?v={{ filemtime(public_path('css/admin/activity.css')) }}">
@endpush

@section('content')

  <div class="page-header">
    <div class="page-title-wrap">
      <h1 class="page-title">Activity Log</h1>
      <p class="page-subtitle">Who published, deleted, approved or changed what, and when. Entries cannot be edited.</p>
    </div>
  </div>

  {{-- Filter chips --}}
  <nav class="act-chips" aria-label="Filter by type">
    <a href="{{ route('activity.index', array_filter(['q' => $q, 'from' => $from, 'to' => $to])) }}"
       class="act-chip {{ $group ? '' : 'active' }}" @unless($group) aria-current="page" @endunless>All <b>{{ $counts->sum() }}</b></a>
    @foreach($groups as $key => $g)
      <a href="{{ route('activity.index', array_filter(['group' => $key, 'q' => $q, 'from' => $from, 'to' => $to])) }}"
         class="act-chip {{ $group === $key ? 'active' : '' }}" @if($group === $key) aria-current="page" @endif>
        <i class="fa {{ $g['icon'] }}"></i> {{ $g['label'] }} <b>{{ $counts[$key] ?? 0 }}</b>
      </a>
    @endforeach
  </nav>

  <div class="panel">
    <form method="GET" action="{{ route('activity.index') }}" class="act-filters" data-turbo-frame="_top">
      @if($group)<input type="hidden" name="group" value="{{ $group }}">@endif
      <div class="act-search">
        <i class="fa fa-magnifying-glass"></i>
        <input type="search" name="q" value="{{ $q }}" placeholder="Search by name, title or admin…" aria-label="Search the activity log">
      </div>
      <label class="act-date">From <input type="date" name="from" value="{{ $from }}"></label>
      <label class="act-date">To <input type="date" name="to" value="{{ $to }}"></label>
      <button type="submit" class="btn btn-primary"><i class="fa fa-filter"></i> Filter</button>
      @if($q || $from || $to || $group)
        <a href="{{ route('activity.index') }}" class="btn btn-ghost">Clear</a>
      @endif
    </form>

    @if($logs->isEmpty())
      <div class="act-empty">
        <i class="fa fa-clock-rotate-left"></i>
        <h3>No activity {{ ($q || $from || $to || $group) ? 'matches these filters' : 'recorded yet' }}</h3>
        <p>Publishing, unpublishing, deleting, approving accounts, password resets and settings changes appear here.</p>
      </div>
    @else
      <ol class="act-list">
        @php $lastDay = null; @endphp
        @foreach($logs as $log)
          @php $day = $log->created_at->isToday() ? 'Today' : ($log->created_at->isYesterday() ? 'Yesterday' : $log->created_at->format('l, M d, Y')); @endphp
          @if($day !== $lastDay)
            <li class="act-day">{{ $day }}</li>
            @php $lastDay = $day; @endphp
          @endif
          <li class="act-item act-{{ $log->tone }}">
            <span class="act-icon"><i class="fa {{ $groups[$log->group]['icon'] ?? 'fa-circle-info' }}"></i></span>
            <div class="act-body">
              <div class="act-text">{{ $log->description }}</div>
              <div class="act-meta">
                <span><i class="fa fa-user"></i> {{ $log->user_name ?? 'Visitor (self-registration)' }}</span>
                <span title="{{ $log->created_at->format('M d, Y h:i:s A') }}"><i class="fa fa-clock"></i> {{ $log->created_at->format('h:i A') }}</span>
                <span class="act-tag">{{ str_replace(['.', '_'], [' · ', ' '], $log->action) }}</span>
                @if($log->ip)<span class="act-ip">IP {{ $log->ip }}</span>@endif
              </div>
            </div>
          </li>
        @endforeach
      </ol>

      @if($logs->hasPages())
        <nav class="act-pager" aria-label="Pages">
          @if($logs->onFirstPage())
            <span class="btn btn-outline" aria-disabled="true"><i class="fa fa-chevron-left"></i> Newer</span>
          @else
            <a class="btn btn-outline" href="{{ $logs->previousPageUrl() }}"><i class="fa fa-chevron-left"></i> Newer</a>
          @endif
          <span class="act-page">Page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}</span>
          @if($logs->hasMorePages())
            <a class="btn btn-outline" href="{{ $logs->nextPageUrl() }}">Older <i class="fa fa-chevron-right"></i></a>
          @else
            <span class="btn btn-outline" aria-disabled="true">Older <i class="fa fa-chevron-right"></i></span>
          @endif
        </nav>
      @endif
    @endif
  </div>

@endsection
