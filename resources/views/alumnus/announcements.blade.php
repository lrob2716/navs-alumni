@extends('layouts.alumnus')

@section('page-title', 'Announcements')
@section('live_scope', 'alumnus-announcements')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/alumnus/announcements.css') }}?v={{ filemtime(public_path('css/alumnus/announcements.css')) }}">
@endpush

@section('content')

  <main class="al-content" id="main-content" tabindex="-1">

    <div class="al-page-hd">
      <div>
        <h1>Announcements</h1>
        <p>School and alumni news from the NAVS alumni office.</p>
      </div>
    </div>

    @include('alumnus.partials.flash')

    <div class="al-section-hd">
      <div class="al-section-title"><i class="fa fa-bullhorn"></i> Latest Announcements</div>
      <span class="al-section-count">{{ count($announcements) }} announcements</span>
    </div>
    @php
      $catColors = [
        'EVENT'      => '#9b1c1c',
        'ACTIVITY'   => '#15803d',
        'UPDATE'     => '#b45309',
        'WORKSHOP'   => '#7c3aed',
        'NOTICE'     => '#2563eb',
        'NEWSLETTER' => '#0e7490',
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
  <script src="{{ asset('js/alumnus/announcements.js') }}?v={{ filemtime(public_path('js/alumnus/announcements.js')) }}"></script>
@endpush