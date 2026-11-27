@extends('layouts.alumnus')

@section('page-title', 'My Yearbooks')
@section('live_scope', 'alumnus-yearbooks')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/alumnus/my-yearbooks.css') }}?v={{ filemtime(public_path('css/alumnus/my-yearbooks.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/pdf-pages.css') }}?v={{ filemtime(public_path('css/pdf-pages.css')) }}">
@endpush

@section('content')

  <main class="al-content" id="main-content" tabindex="-1">

    <div class="al-page-hd">
      <div>
        <h1>Yearbooks &amp; Events</h1>
        <p>Your batch yearbook and the events album of your school year.</p>
      </div>
    </div>

    @include('alumnus.partials.flash')

    <div class="al-section-hd">
      <div class="al-section-title"><i class="fa fa-book-open"></i> My Yearbooks</div>
    </div>
    @if(($yearbookRequestStatus ?? null) === 'pending')
      <div class="al-yb-status-banner al-yb-status-pending">
        <i class="fa fa-clock"></i> Your yearbook request is pending admin review. You'll be notified here and via chat once it's ready.
      </div>
    @elseif(($yearbookRequestStatus ?? null) === 'approved' && $yearbookCount > 0)
      <div class="al-yb-status-banner al-yb-status-ready">
        <i class="fa fa-circle-check"></i> Your requested yearbook is ready — view or download it below.
      </div>
    @endif
    <div class="al-yb-grid">
      @forelse($yearbooks as $yb)
      <div class="al-yb-card">
        <div class="al-yb-cover">
          <span class="al-yb-book-icon"><i class="fa fa-book"></i></span>
          <div class="al-yb-year">{{ $yb['batch_year'] }}</div>
          <div class="al-yb-label">{{ $yb['title'] }}</div>
          @if($yb['is_my_batch'])
            <div class="al-yb-mine-badge"><i class="fa fa-star"></i> Your Batch</div>
          @endif
        </div>
        <div class="al-yb-card-body">
          <div class="al-yb-actions">
            <button type="button" class="al-yb-btn al-yb-btn-view"
                    onclick="openPdfPreview('{{ route('alumnus.yearbook.view', $yb['id']) }}', '{{ route('alumnus.yearbook.download', $yb['id']) }}')">
              <i class="fa fa-eye"></i> View
            </button>
            <a href="{{ route('alumnus.yearbook.download', $yb['id']) }}"
               class="al-yb-btn al-yb-btn-dl">
              <i class="fa fa-download"></i> Download
            </a>
          </div>
          <button type="button" class="al-yb-btn-graduates" onclick="openYearbookModal({{ $yb['batch_year'] }})">
            <i class="fa fa-users"></i> Browse Graduates
          </button>
        </div>
      </div>
      @empty
      <div class="al-empty" style="grid-column:1/-1">
        <div class="al-empty-icon"><i class="fa fa-book"></i></div>
        <h3>No yearbooks yet</h3>
        <p>Yearbooks will appear here once uploaded by admin.<br>
           You can also
           <button class="al-link-btn" onclick="requestYearbookAndOpen(event)">request your yearbook</button>
           via Support.</p>
      </div>
      @endforelse

      @if($eventsAlbum)
      <div class="al-yb-card">
        <div class="al-yb-cover al-yb-cover-events">
          <span class="al-yb-book-icon"><i class="fa fa-camera-retro"></i></span>
          <div class="al-yb-year">{{ $alumni->year_graduated }}</div>
          <div class="al-yb-label">Events Album</div>
          <div class="al-yb-mine-badge"><i class="fa fa-images"></i> {{ $eventsAlbum['photos'] }} picture{{ $eventsAlbum['photos'] == 1 ? '' : 's' }}</div>
        </div>
        <div class="al-yb-card-body">
          <div class="al-yb-actions">
            <button type="button" class="al-yb-btn al-yb-btn-view"
                    onclick="openPdfPreview('{{ route('alumnus.events.album') }}', '{{ route('alumnus.events.album', ['download' => 1]) }}', 'Events Album {{ $alumni->year_graduated }}')">
              <i class="fa fa-eye"></i> View
            </button>
            <a href="{{ route('alumnus.events.album', ['download' => 1]) }}" class="al-yb-btn al-yb-btn-dl">
              <i class="fa fa-download"></i> Download
            </a>
          </div>
          <p class="al-yb-note">Pictures from {{ $eventsAlbum['events'] }} school event{{ $eventsAlbum['events'] == 1 ? '' : 's' }} of your year.</p>
        </div>
      </div>
      @endif
    </div>

  </main>

  <div class="al-modal-overlay" id="ybModalOverlay">
    <div class="al-modal" id="ybModal">
      <button class="al-modal-close" id="ybModalClose" aria-label="Close">
        <i class="fa fa-xmark"></i>
      </button>
      <div class="al-modal-scroll">
        <div id="ybModalContent"></div>
      </div>
    </div>
  </div>

  <div class="al-pdf-modal-overlay" id="alPdfModalOverlay" onclick="if(event.target===this) closePdfPreview()">
    <div class="al-pdf-modal">
      <div class="al-pdf-modal-hd">
        <div class="al-pdf-modal-title"><i class="fa fa-book-open"></i> <span id="alPdfTitle">Yearbook Preview</span></div>
        <button class="al-modal-close" onclick="closePdfPreview()" aria-label="Close"><i class="fa fa-xmark"></i></button>
      </div>
      <iframe id="alPdfFrame" class="al-pdf-frame" src="about:blank" title="Yearbook PDF"></iframe>
      {{-- Phones can't show a PDF inside a page, so the pages are drawn here instead --}}
      <div id="alPdfPages" class="al-pdf-pages" hidden aria-live="polite"></div>
      <div class="al-pdf-modal-ft">
        <a id="alPdfDownloadLink" href="#" class="al-yb-btn al-yb-btn-dl" target="_blank" rel="noopener noreferrer">
          <i class="fa fa-download"></i> Download
        </a>
      </div>
    </div>
  </div>

@endsection

@push('scripts')
  <script>
    window.__YEARBOOKS__ = {!! $yearbookJson ?? '{}' !!};
  </script>
  <script src="{{ asset('js/pdf-pages.js') }}?v={{ filemtime(public_path('js/pdf-pages.js')) }}"></script>
  <script src="{{ asset('js/alumnus/my-yearbooks.js') }}?v={{ filemtime(public_path('js/alumnus/my-yearbooks.js')) }}"></script>
@endpush