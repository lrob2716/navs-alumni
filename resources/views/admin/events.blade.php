@extends('layouts.admin')

@section('title', 'Event Archive')
@section('page-title', 'Event Archive')
@section('live_scope', 'events')

@section('content')
@php $canPublish = auth()->user()->canPublish(); @endphp

<div class="page-header">
  <div class="page-title-wrap">
    <h1 class="page-title">Event Archive</h1>
    <p class="page-subtitle">Every school event by year. Events stay drafts until you publish them; only published events reach the alumni.</p>
  </div>
  <button type="button" class="btn btn-primary" onclick="document.getElementById('evAddDialog').showModal()">
    <i class="fa fa-plus"></i> Add Event
  </button>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <span class="stat-label">Total Events</span>
    <span class="stat-num">{{ $totals['events'] }}</span>
    <div class="stat-top"><div class="stat-icon ic1"><i class="fa fa-calendar-days"></i></div></div>
  </div>
  <div class="stat-card">
    <span class="stat-label">Published</span>
    <span class="stat-num">{{ $totals['published'] }}</span>
    <div class="stat-top"><div class="stat-icon ic5"><i class="fa fa-circle-check"></i></div></div>
  </div>
  <div class="stat-card">
    <span class="stat-label">Drafts</span>
    <span class="stat-num">{{ $totals['drafts'] }}</span>
    <div class="stat-top"><div class="stat-icon ic3"><i class="fa fa-pen-to-square"></i></div></div>
  </div>
  <div class="stat-card">
    <span class="stat-label">Photographs</span>
    <span class="stat-num">{{ $totals['photos'] }}</span>
    <div class="stat-top"><div class="stat-icon ic4"><i class="fa fa-images"></i></div></div>
  </div>
</div>

<div class="ev-grid">
  <div class="panel">
    <form method="GET" action="{{ route('events.index') }}" class="ev-filters" role="search">
      <select name="year" class="form-control" aria-label="School year" onchange="this.form.submit()">
        <option value="">All Years</option>
        @foreach($years as $y)
          <option value="{{ $y->batch_year }}" @selected(($filters['year'] ?? '') == $y->batch_year)>{{ $y->batch_year }}</option>
        @endforeach
      </select>
      <select name="category" class="form-control" aria-label="Category" onchange="this.form.submit()">
        <option value="">All Categories</option>
        @foreach($categories as $key => $label)
          <option value="{{ $key }}" @selected(($filters['category'] ?? '') === $key)>{{ $label }}</option>
        @endforeach
      </select>
      <select name="status" class="form-control" aria-label="Status" onchange="this.form.submit()">
        <option value="">Any Status</option>
        <option value="published" @selected(($filters['status'] ?? '') === 'published')>Published</option>
        <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Draft</option>
      </select>
      <div class="ev-search">
        <i class="fa fa-magnifying-glass"></i>
        <input type="search" name="q" class="form-control" placeholder="Search events…" value="{{ $filters['q'] ?? '' }}" aria-label="Search events">
      </div>
      @if(array_filter($filters))
        <a href="{{ route('events.index') }}" class="btn btn-ghost btn-sm">Clear</a>
      @endif
    </form>

    <div class="ev-list">
      @forelse($events as $event)
        @php $cover = $event->photos->first(); @endphp
        <div class="ev-row">
          <div class="ev-thumb">
            @if($cover)
              <img src="{{ asset('storage/' . $cover->path) }}?v={{ $cover->updated_at?->timestamp }}" alt="" loading="lazy">
            @else
              <i class="fa fa-image"></i>
            @endif
          </div>
          <div class="ev-info">
            <div class="ev-title">{{ $event->title }}</div>
            <div class="ev-meta">
              <span><i class="fa fa-calendar"></i> {{ $event->event_date?->format('M d, Y') ?? 'No date' }}</span>
              <span><i class="fa fa-school"></i> SY {{ $event->batch_year }}</span>
              <span><i class="fa fa-images"></i> {{ $event->photos_count }} photo{{ $event->photos_count === 1 ? '' : 's' }}</span>
            </div>
            <div class="ev-tags">
              <span class="badge badge-muted ev-cat">{{ $event->category_label }}</span>
              @if($event->status === 'published')
                <span class="badge badge-success" title="Published {{ $event->published_at?->format('M d, Y g:i A') }}">Published</span>
              @else
                <span class="badge badge-warn">Draft</span>
              @endif
            </div>
          </div>
          <div class="ev-actions">
            <a href="{{ route('yearbook.index', ['batch' => $event->batch_year, 'tab' => 'events']) }}" class="btn btn-outline btn-sm" title="Edit the details, pictures and captions">
              <i class="fa fa-pen"></i> Edit
            </a>
            @if($canPublish)
            <form method="POST" action="{{ route('yearbook.events.status', $event->id) }}">
              @csrf @method('PATCH')
              @if($event->status === 'published')
                <input type="hidden" name="status" value="draft">
                <button type="submit" class="btn btn-outline btn-sm" title="Withdraw from the alumni's album"><i class="fa fa-eye-slash"></i> Unpublish</button>
              @else
                <input type="hidden" name="status" value="published">
                <button type="submit" class="btn btn-success btn-sm" @disabled($event->photos_count === 0)
                        title="{{ $event->photos_count ? 'Show this event in the alumni events album' : 'Add a picture first' }}">
                  <i class="fa fa-upload"></i> Publish
                </button>
              @endif
            </form>
            @else
              <span class="badge" style="background:var(--surface2,#f3f4f6);color:var(--muted)" title="An administrator publishes events"><i class="fa fa-lock"></i> Admin publishes</span>
            @endif
          </div>
        </div>
      @empty
        <div class="pr-empty">
          <i class="fa fa-calendar-xmark"></i>
          <p>{{ array_filter($filters) ? 'No events match these filters.' : 'No events yet. Add the first one.' }}</p>
        </div>
      @endforelse
    </div>

    @if($events->hasPages())
      <div class="ev-pager">
        <span>Showing {{ $events->firstItem() }}–{{ $events->lastItem() }} of {{ $events->total() }}</span>
        <div>
          @if($events->onFirstPage())
            <span class="btn btn-outline btn-sm" aria-disabled="true" style="opacity:.5">Previous</span>
          @else
            <a href="{{ $events->previousPageUrl() }}" class="btn btn-outline btn-sm">Previous</a>
          @endif
          @if($events->hasMorePages())
            <a href="{{ $events->nextPageUrl() }}" class="btn btn-outline btn-sm">Next</a>
          @else
            <span class="btn btn-outline btn-sm" aria-disabled="true" style="opacity:.5">Next</span>
          @endif
        </div>
      </div>
    @endif
  </div>

  <div class="panel">
    <div class="panel-header">
      <h2 class="panel-title">Annual Documents</h2>
    </div>
    <div class="panel-body ev-years">
      <p class="ev-years-hint">Each school year's events are compiled into one printable album. The staff copy includes drafts; alumni receive only the published events.</p>
      @forelse($years as $y)
        <div class="ev-year">
          <div class="ev-year-hd">
            <strong>SY {{ $y->batch_year }}</strong>
            <span>{{ $y->events }} event{{ $y->events == 1 ? '' : 's' }} · {{ (int) $y->published }} published · {{ $y->photos }} photo{{ $y->photos == 1 ? '' : 's' }}</span>
          </div>
          <div class="ev-year-actions">
            <a href="{{ route('yearbook.events.album', ['batch_year' => $y->batch_year]) }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm" @if(!$y->photos) aria-disabled="true" style="pointer-events:none;opacity:.5" @endif>
              <i class="fa fa-eye"></i> Staff preview
            </a>
            <a href="{{ route('yearbook.events.album', ['batch_year' => $y->batch_year, 'published' => 1]) }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm" @if(!(int) $y->published) aria-disabled="true" style="pointer-events:none;opacity:.5" @endif>
              <i class="fa fa-user-graduate"></i> Alumni copy
            </a>
            <a href="{{ route('yearbook.events.album', ['batch_year' => $y->batch_year, 'download' => 1]) }}" class="btn btn-ghost btn-sm" data-turbo="false" @if(!$y->photos) aria-disabled="true" style="pointer-events:none;opacity:.5" @endif>
              <i class="fa fa-download"></i> PDF
            </a>
          </div>
        </div>
      @empty
        <p class="ev-years-hint">No school years with events yet.</p>
      @endforelse
    </div>
  </div>
</div>

<dialog id="evAddDialog" class="ev-dialog" aria-labelledby="evAddTitle">
  <form method="POST" action="{{ route('yearbook.events.store') }}" data-turbo="false">
    @csrf
    <div class="ev-dialog-hd">
      <h2 id="evAddTitle">Add Event</h2>
      <button type="button" class="icon-btn" onclick="this.closest('dialog').close()" aria-label="Close"><i class="fa fa-xmark"></i></button>
    </div>
    <div class="ev-dialog-body">
      <div class="ev-form-row">
        <label>
          <span class="form-label">School year *</span>
          <input type="number" name="batch_year" class="form-control" min="1990" max="2099" required value="{{ old('batch_year', $filters['year'] ?? date('Y')) }}">
        </label>
        <label>
          <span class="form-label">Date</span>
          <input type="date" name="event_date" class="form-control" value="{{ old('event_date') }}">
        </label>
      </div>
      <label>
        <span class="form-label">Event title *</span>
        <input type="text" name="title" class="form-control" maxlength="150" required placeholder="e.g. Foundation Day Celebration" value="{{ old('title') }}">
      </label>
      <label>
        <span class="form-label">Category</span>
        <select name="category" class="form-control">
          <option value="">Choose a category…</option>
          @foreach($categories as $key => $label)
            <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
          @endforeach
        </select>
      </label>
      <label>
        <span class="form-label">Description</span>
        <textarea name="description" class="form-control" rows="3" maxlength="1000" placeholder="What happened at this event (optional)">{{ old('description') }}</textarea>
      </label>
      <p class="ev-years-hint" style="margin:0;"><i class="fa fa-circle-info"></i> The event is saved as a draft. Next you add its pictures in the yearbook editor, then publish it.</p>
    </div>
    <div class="ev-dialog-ft">
      <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Cancel</button>
      <button type="submit" class="btn btn-primary"><i class="fa fa-floppy-disk"></i> Save Draft &amp; Add Pictures</button>
    </div>
  </form>
</dialog>

@endsection

@push('styles')
<style>
  .ev-grid { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 20px; align-items: start; }
  .ev-filters { display: flex; gap: 10px; padding: 14px 16px; border-bottom: 1px solid var(--border); flex-wrap: wrap; align-items: center; }
  .ev-filters select.form-control { width: auto; min-width: 130px; flex: 0 1 auto; }
  .ev-search { position: relative; flex: 1 1 200px; }
  .ev-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 13px; }
  .ev-search .form-control { padding-left: 34px; }
  .ev-list { display: flex; flex-direction: column; }
  .ev-row { display: flex; align-items: center; gap: 16px; padding: 14px 16px; border-bottom: 1px solid var(--border); }
  .ev-row:last-child { border-bottom: none; }
  .ev-thumb { width: 96px; height: 68px; border-radius: 8px; overflow: hidden; flex-shrink: 0; background: var(--surface3); display: grid; place-items: center; color: var(--muted); font-size: 20px; }
  .ev-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .ev-info { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 5px; }
  .ev-title { font-size: 14px; font-weight: 600; color: var(--text); }
  .ev-meta { display: flex; flex-wrap: wrap; gap: 4px 14px; font-size: 12px; color: var(--muted); }
  .ev-meta i { margin-right: 3px; }
  .ev-tags { display: flex; gap: 6px; flex-wrap: wrap; }
  .ev-cat::before { display: none; }
  .ev-actions { display: flex; gap: 8px; flex-shrink: 0; }
  .ev-pager { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 12px 16px; border-top: 1px solid var(--border); font-size: 12.5px; color: var(--muted); }
  .ev-pager div { display: flex; gap: 8px; }
  .ev-years { display: flex; flex-direction: column; gap: 12px; }
  .ev-years-hint { font-size: 12.5px; color: var(--muted); line-height: 1.5; }
  .ev-year { border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 12px; display: flex; flex-direction: column; gap: 10px; }
  .ev-year-hd { display: flex; flex-direction: column; gap: 2px; }
  .ev-year-hd strong { font-size: 14px; color: var(--text); }
  .ev-year-hd span { font-size: 12px; color: var(--muted); }
  .ev-year-actions { display: flex; gap: 6px; flex-wrap: wrap; }
  .ev-dialog { border: none; border-radius: var(--radius); padding: 0; width: min(540px, calc(100vw - 32px)); background: var(--surface); color: var(--text); box-shadow: var(--shadow-lg); margin: auto; }
  .ev-dialog::backdrop { background: rgba(15, 18, 26, .5); }
  .ev-dialog-hd { display: flex; justify-content: space-between; align-items: center; padding: 16px 20px; border-bottom: 1px solid var(--border); }
  .ev-dialog-hd h2 { font-size: 16px; font-weight: 700; }
  .ev-dialog-body { padding: 18px 20px; display: flex; flex-direction: column; gap: 14px; }
  .ev-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .ev-dialog-ft { display: flex; justify-content: flex-end; gap: 10px; padding: 14px 20px; border-top: 1px solid var(--border); background: var(--surface2); }
  @media (max-width: 1100px) { .ev-grid { grid-template-columns: 1fr; } }
  @media (max-width: 640px) {
    .ev-row { flex-wrap: wrap; }
    .ev-thumb { width: 72px; height: 56px; }
    .ev-info { flex-basis: calc(100% - 90px); }
    .ev-actions { width: 100%; justify-content: flex-end; }
    .ev-filters select.form-control { flex: 1 1 40%; }
    .ev-form-row { grid-template-columns: 1fr; }
  }
</style>
@endpush

@if($errors->any())
  @push('scripts')
    <script>document.getElementById('evAddDialog')?.showModal();</script>
  @endpush
@endif
