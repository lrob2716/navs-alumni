<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="login-url" content="{{ route('login') }}">
  {{-- Light or dark, as chosen last time (shared with the admin portal); set before the page is drawn --}}
  <script>try { if (localStorage.getItem('navs_theme') === 'dark') document.documentElement.classList.add('dark'); } catch (e) {}</script>
  <meta name="color-scheme" content="light dark">
  <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}" sizes="any">
  <link rel="icon" type="image/png" href="{{ asset('images/icons/favicon-32.png') }}" sizes="32x32">
  <link rel="apple-touch-icon" href="{{ asset('images/icons/apple-touch-icon.png') }}">
  <title>@yield('page-title', 'Dashboard') · Digital Archive &amp; NAVS Alumni Communication System</title>
  <link rel="stylesheet" href="{{ asset('css/alumnus/layout.css') }}?v={{ filemtime(public_path('css/alumnus/layout.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/alumnus/chat.css') }}?v={{ filemtime(public_path('css/alumnus/chat.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/live-refresh.css') }}?v={{ filemtime(public_path('css/live-refresh.css')) }}">
  {{-- Pop-up messages and "stay where you were after saving" --}}
  <link rel="stylesheet" href="{{ asset('css/notice.css') }}?v={{ filemtime(public_path('css/notice.css')) }}">
  <script src="{{ asset('js/notice.js') }}?v={{ filemtime(public_path('js/notice.js')) }}" defer></script>
  <script src="{{ asset('js/keep-place.js') }}?v={{ filemtime(public_path('js/keep-place.js')) }}" defer></script>
  {{-- Styled "Are you sure?" window in place of the browser's confirm box --}}
  <link rel="stylesheet" href="{{ asset('css/confirm-dialog.css') }}?v={{ filemtime(public_path('css/confirm-dialog.css')) }}">
  <script src="{{ asset('js/confirm-dialog.js') }}?v={{ filemtime(public_path('js/confirm-dialog.js')) }}" defer></script>
  @stack('styles')
  <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}?v={{ filemtime(public_path('css/fontawesome/css/all.min.css')) }}">
</head>
<body>
<a href="#main-content" class="skip-link">Skip to main content</a>

@include('partials.login-splash')

<div class="al-sb-overlay" id="alSbOverlay" onclick="closeSidebar()"></div>

@include('alumnus.partials.sidebar')

<div class="al-main-wrap">

  @include('partials.maintenance-banner')
  @include('alumnus.partials.topbar')

  @yield('content')
  @include('partials.page-version')

</div>

{{-- Phones: all navigation sits in this bottom bar (no top menu). --}}
<nav class="al-bottom-nav" aria-label="Alumni (mobile)">
  <a href="{{ route('alumnus.dashboard') }}" class="{{ request()->routeIs('alumnus.dashboard') ? 'active' : '' }}"><i class="fa fa-house"></i><span>Home</span></a>
  <a href="{{ route('alumnus.yearbooks') }}" class="{{ request()->routeIs('alumnus.yearbooks') ? 'active' : '' }}"><i class="fa fa-book-open"></i><span>Yearbooks</span></a>
  <button type="button" id="alNavChat" onclick="document.getElementById('alChatFab').click()" aria-label="Support chat">
    <span class="al-nav-icon"><i class="fa fa-comments"></i><span class="al-nav-badge" id="alNavChatBadge" hidden></span></span><span>Chat</span>
  </button>
  <a href="{{ route('alumnus.announcements') }}" class="{{ request()->routeIs('alumnus.announcements') ? 'active' : '' }}"><i class="fa fa-bullhorn"></i><span>News</span></a>
  <button type="button" onclick="openAlSheet()" class="{{ request()->routeIs('alumnus.profile', 'alumnus.settings') ? 'active' : '' }}" aria-haspopup="dialog" aria-controls="alSheet"><i class="fa fa-circle-user"></i><span>Me</span></button>
</nav>

<div class="al-sheet-backdrop" id="alSheetBackdrop" onclick="closeAlSheet()"></div>
<div class="al-sheet" id="alSheet" role="dialog" aria-modal="true" aria-label="My account" aria-hidden="true">
  <div class="al-sheet-handle" aria-hidden="true"></div>
  <div class="al-sheet-me">
    <div class="al-sb-avatar">
      @if($profile?->photo)
        <img src="{{ asset('storage/'.$profile->photo) }}" alt="Photo"/>
      @else
        {{ strtoupper(substr($alumni->name ?? 'G', 0, 1)) }}
      @endif
    </div>
    <div>
      <div class="al-sheet-name">{{ $alumni->name ?? 'Alumni' }}</div>
      <div class="al-sheet-sub">{{ $alumni->strand ?? '—' }} · Class of {{ $alumni->year_graduated ?? '—' }}</div>
    </div>
  </div>
  <a href="{{ route('alumnus.profile') }}" class="al-sheet-item"><i class="fa fa-circle-user"></i> My Profile <i class="fa fa-chevron-right"></i></a>
  <a href="{{ route('alumnus.settings') }}" class="al-sheet-item"><i class="fa fa-shield-halved"></i> Security <i class="fa fa-chevron-right"></i></a>
  <a href="{{ route('privacy') }}" class="al-sheet-item" target="_blank" rel="noopener"><i class="fa fa-user-lock"></i> Privacy notice <i class="fa fa-chevron-right"></i></a>
  <form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit" class="al-sheet-item al-sheet-logout"><i class="fa fa-right-from-bracket"></i> Log Out</button>
  </form>
</div>

{{-- Chat widget: shared on every alumnus page, lives in the layout itself
     (not a partial file, per instruction that partials are sidebar/topbar only) --}}
<button class="al-chat-fab" id="alChatFab" aria-label="Support Chat">
  <i class="fa fa-comments"></i>
  <span class="al-chat-fab-badge" id="alChatBadge" style="display:none">0</span>
</button>

<div class="al-chat-panel" id="alChatPanel">
  <div class="al-chat-panel-hd">
    <div>
      <div class="al-chat-panel-title"><i class="fa fa-headset"></i> NAVS Support</div>
      <div class="al-chat-panel-sub">AI answers instantly · a school admin replies personally</div>
    </div>
    <button class="al-chat-panel-close" id="alChatClose" aria-label="Close chat">
      <i class="fa fa-xmark"></i>
    </button>
  </div>

  <div class="al-chat-quick">
    <button class="al-chat-qbtn al-chat-qbtn-primary" id="alYbReqBtn">
      <i class="fa fa-book-open"></i> Request Yearbook
    </button>
    <button class="al-chat-qbtn al-chat-qbtn-outline" id="alAskBtn">
      <i class="fa fa-circle-question"></i> Ask a Question
    </button>
  </div>

  <div class="al-chat-messages" id="alChatMessages">
    <div class="al-chat-empty">
      <i class="fa fa-headset"></i>
      <p>Hi {{ explode(' ', $alumni->name ?? 'Alumni')[0] }}!<br>How can we help you today?</p>
    </div>
  </div>

  <div class="al-chat-closed-note" id="alChatClosed" style="display:none">
    <i class="fa fa-lock"></i> This conversation has been closed by the admin.
  </div>

  <div class="al-chat-attach-preview" id="alAttachPreview" style="display:none">
    <i class="fa fa-paperclip"></i>
    <span id="alAttachName"></span>
    <button type="button" class="al-chat-attach-remove" id="alAttachRemove"><i class="fa fa-xmark"></i></button>
  </div>

  <div class="al-chat-input-area" id="alChatInputArea">
    <input type="file" id="alAttachInput" accept="image/*" style="display:none"/>
    <button type="button" class="al-chat-attach-btn" id="alAttachBtn" title="Attach a photo" aria-label="Attach a photo">
      <i class="fa fa-paperclip"></i>
    </button>
    <textarea id="alChatInput" class="al-chat-textarea" rows="1"
      placeholder="Type a message here…"></textarea>
    <button class="al-chat-send-btn" id="alChatSend" aria-label="Send">
      <i class="fa fa-paper-plane"></i>
    </button>
  </div>
</div>

<script>
  window.__BATCH_YEAR__ = {{ $alumni?->year_graduated ?? 'null' }};
  window.__INITIAL__    = '{{ strtoupper(substr($alumni?->name ?? "A", 0, 1)) }}';
  window.__CSRF__       = '{{ csrf_token() }}';
  window.__ROUTES__ = {
    chatGet:    '{{ route("alumnus.chat.get") }}',
    chatSend:   '{{ route("alumnus.chat.send") }}',
    chatPoll:   '{{ route("alumnus.chat.poll") }}',
    chatUnread: '{{ route("alumnus.chat.unread") }}',
    ybRequest:  '{{ route("alumnus.chat.request.yearbook") }}',
  };
</script>
<script src="{{ asset('js/alumnus/layout.js') }}?v={{ filemtime(public_path('js/alumnus/layout.js')) }}"></script>
<script src="{{ asset('js/alumnus/chat.js') }}?v={{ filemtime(public_path('js/alumnus/chat.js')) }}"></script>
<script src="{{ asset('js/live-refresh.js') }}?v={{ filemtime(public_path('js/live-refresh.js')) }}"></script>
@stack('scripts')
</body>
</html>