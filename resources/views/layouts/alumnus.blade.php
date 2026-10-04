<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="icon" href="{{ asset('favicon.ico') }}">
  <title>NAVS Alumni – @yield('page-title', 'Dashboard')</title>
  <link rel="stylesheet" href="{{ asset('css/alumnus/layout.css') }}">
  <link rel="stylesheet" href="{{ asset('css/alumnus/chat.css') }}">
  @stack('styles')
  <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}">
</head>
<body>

@include('partials.login-splash')

<div class="al-sb-overlay" id="alSbOverlay" onclick="closeSidebar()"></div>

@include('alumnus.partials.sidebar')

<div class="al-main-wrap">

  @include('alumnus.partials.topbar')

  @yield('content')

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
      <div class="al-chat-panel-sub">AI Assistant · Admin Support</div>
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
<script src="{{ asset('js/alumnus/layout.js') }}"></script>
<script src="{{ asset('js/alumnus/chat.js') }}"></script>
@stack('scripts')
</body>
</html>