@extends('layouts.alumnus')

@section('page-title', 'Announcements')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/alumnus/announcements.css') }}">
@endpush

@section('content')

  <section class="al-hero-banner">
    <div class="al-hero-inner">
      <div class="al-hero-left">
        <div class="al-hero-avatar" id="heroAvatar">
          @if($profile?->photo)
            <img src="{{ asset('storage/'.$profile->photo) }}" alt="Photo"/>
          @else
            <i class="fa fa-user"></i>
          @endif
        </div>
        <div>
          <div class="al-hero-name">{{ $alumni->name ?? 'Guest Alumni' }}</div>
          <div class="al-hero-tags">
            <span class="al-hero-tag"><i class="fa fa-graduation-cap"></i> {{ $alumni->strand ?? '—' }}</span>
            <span class="al-hero-tag"><i class="fa fa-calendar"></i> Class of {{ $alumni->year_graduated ?? '—' }}</span>
            <span class="al-hero-tag"><i class="fa fa-envelope"></i> {{ $alumni->email ?? '—' }}</span>
          </div>
        </div>
      </div>
      <div class="al-hero-stats">
        <div class="al-hero-stat">
          <span class="al-hero-stat-val">{{ $alumni->year_graduated ?? '—' }}</span>
          <span class="al-hero-stat-lbl">Grad Year</span>
        </div>
        <div class="al-hero-stat">
          <span class="al-hero-stat-val">{{ $alumni->strand ?? '—' }}</span>
          <span class="al-hero-stat-lbl">Strand</span>
        </div>
        <div class="al-hero-stat">
          <span class="al-hero-stat-val">{{ count($announcements) }}</span>
          <span class="al-hero-stat-lbl">Announcements</span>
        </div>
      </div>
    </div>
  </section>

  <main class="al-content">

    @if(session('success'))
      <div class="al-flash al-flash-success"><i class="fa fa-circle-check"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
      <div class="al-flash al-flash-error"><i class="fa fa-circle-exclamation"></i> {{ session('error') }}</div>
    @endif

    <div class="al-section-hd">
      <div class="al-section-title"><i class="fa fa-bullhorn"></i> Latest Announcements</div>
      <span class="al-section-count">{{ count($announcements) }} announcements</span>
    </div>
    @php
      $catColors = [
        'EVENT'      => '#9b1c1c',
        'ACTIVITY'   => '#16a34a',
        'UPDATE'     => '#d97706',
        'WORKSHOP'   => '#7c3aed',
        'NOTICE'     => '#2563eb',
        'NEWSLETTER' => '#0891b2',
      ];
    @endphp
    <div class="al-ann-grid">
      @forelse($announcements as $ann)
      <div class="al-ann-card">
        <div class="al-ann-top">
          <div>
            <div class="al-ann-title">{{ $ann['title'] }}</div>
            <div class="al-ann-date"><i class="fa fa-clock"></i> {{ $ann['date'] }}</div>
          </div>
          <span class="al-ann-badge"
            style="background:{{ $catColors[$ann['category']] ?? '#9b1c1c' }}">
            {{ $ann['category'] }}
          </span>
        </div>
        <div class="al-ann-body">{{ $ann['content'] }}</div>
      </div>
      @empty
      <div class="al-empty" style="grid-column:1/-1">
        <div class="al-empty-icon"><i class="fa fa-bullhorn"></i></div>
        <h3>No announcements yet</h3>
        <p>Check back soon for updates from the admin.</p>
      </div>
      @endforelse
    </div>

  </main>

@endsection

@push('scripts')
  <script src="{{ asset('js/alumnus/announcements.js') }}"></script>
@endpush