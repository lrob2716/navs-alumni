@extends('layouts.alumnus')

@section('page-title', 'Dashboard')
@section('live_scope', 'alumnus-dashboard')

@php
  $annStyle = [
    'event'      => ['fa-calendar-check', 'tone-red'],
    'activity'   => ['fa-people-group',  'tone-green'],
    'workshop'   => ['fa-chalkboard-user','tone-blue'],
    'newsletter' => ['fa-newspaper',     'tone-gold'],
    'notice'     => ['fa-circle-info',   'tone-blue'],
    'update'     => ['fa-bell',          'tone-gold'],
  ];
@endphp

@section('content')
<main class="al-content" id="main-content" tabindex="-1">

  @include('alumnus.partials.flash')

  <div class="al-page-hd">
    <div>
      <h1>Welcome back, {{ explode(' ', trim($alumni->name ?? 'Alumni'))[0] }}!</h1>
      <p>Stay connected. Relive the memories. Be part of the journey.</p>
    </div>
  </div>

  <div class="al-stats">
    <a href="{{ route('alumnus.yearbooks') }}" class="al-stat">
      <span class="al-stat-label">Available Yearbooks</span>
      <span class="al-stat-num">{{ $stats['yearbooks'] }}</span>
      <span class="al-stat-icon tone-red"><i class="fa fa-book"></i></span>
    </a>
    <a href="{{ route('alumnus.yearbooks') }}" class="al-stat">
      <span class="al-stat-label">Events in Album</span>
      <span class="al-stat-num">{{ $stats['events'] }}</span>
      <span class="al-stat-icon tone-gold"><i class="fa fa-calendar-days"></i></span>
    </a>
    <div class="al-stat">
      <span class="al-stat-label">Batchmates</span>
      <span class="al-stat-num">{{ number_format($stats['batchmates']) }}</span>
      <span class="al-stat-icon tone-blue"><i class="fa fa-users"></i></span>
    </div>
    <a href="{{ route('alumnus.announcements') }}" class="al-stat">
      <span class="al-stat-label">New Announcements</span>
      <span class="al-stat-num">{{ $stats['announcements'] }}</span>
      <span class="al-stat-icon tone-green"><i class="fa fa-bell"></i></span>
    </a>
  </div>

  <section class="al-panel">
    <div class="al-panel-hd">
      <h2>Latest Announcements</h2>
      <a href="{{ route('alumnus.announcements') }}" class="al-panel-link">View All</a>
    </div>
    @if($latest->isEmpty())
      <div class="al-empty" style="padding:36px 20px;">
        <div class="al-empty-icon"><i class="fa fa-bullhorn"></i></div>
        <p>No announcements yet. Check back soon.</p>
      </div>
    @else
      <ul class="al-ann-list">
        @foreach($latest as $ann)
          @php [$icon, $tone] = $annStyle[strtolower($ann->category)] ?? ['fa-bullhorn', 'tone-red']; @endphp
          <li class="al-ann-row">
            <span class="al-ann-icon {{ $tone }}"><i class="fa {{ $icon }}"></i></span>
            <div class="al-ann-main">
              <div class="al-ann-row-top">
                <span class="al-ann-row-title">{{ $ann->title }}</span>
                <span class="al-ann-row-date">{{ $ann->created_at->format('M d, Y') }}</span>
              </div>
              <div class="al-ann-row-text">{{ $ann->content }}</div>
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <section class="al-panel">
    <div class="al-panel-hd">
      <h2>Your Yearbooks &amp; Albums</h2>
      <a href="{{ route('alumnus.yearbooks') }}" class="al-panel-link">View All</a>
    </div>
    <div class="al-panel-body">
      @if($yearbooks->isEmpty() && !$eventsAlbum)
        <div class="al-empty" style="padding:24px 10px;">
          <div class="al-empty-icon"><i class="fa fa-book-open"></i></div>
          <h3>Nothing published yet</h3>
          <p>The yearbook for Class of {{ $alumni->year_graduated }} has not been published. You can request it from the support chat.</p>
        </div>
      @else
        <div class="al-book-cards">
          @foreach($yearbooks as $yb)
            <a href="{{ route('alumnus.yearbooks') }}" class="al-book-card">
              <span class="al-book-cover"><i class="fa fa-book-open"></i><b>Yearbook</b><strong>{{ $yb->batch_year }}</strong></span>
              <span>{{ $yb->title }}</span>
              <small>Updated {{ $yb->updated_at?->format('M d, Y') }}</small>
            </a>
          @endforeach
          @if($eventsAlbum)
            <a href="{{ route('alumnus.yearbooks') }}" class="al-book-card">
              <span class="al-book-cover is-album"><i class="fa fa-camera-retro"></i><b>Events Album</b><strong>{{ $alumni->year_graduated }}</strong></span>
              <span>Events Album {{ $alumni->year_graduated }}</span>
              <small>{{ $eventsAlbum['events'] }} event{{ $eventsAlbum['events'] === 1 ? '' : 's' }} · {{ $eventsAlbum['photos'] }} photo{{ $eventsAlbum['photos'] === 1 ? '' : 's' }}</small>
            </a>
          @endif
        </div>
      @endif
    </div>
  </section>

</main>
@endsection
