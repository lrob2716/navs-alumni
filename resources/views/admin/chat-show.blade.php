<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NAVS Alumni – Chat with {{ $alumni->name }}</title>
  <link rel="stylesheet" href="{{ asset('css/admin/dashboard.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin/chat.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <script type="module" src="https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.4/dist/turbo.es2017.esm.js"></script>
</head>
<body>

<!-- ─── SIDEBAR ─── -->
<aside class="sidebar" id="sidebar" data-turbo-permanent>
  <div class="sidebar-header">
    <div class="sb-logo-wrap">
      <img src="{{ asset('images/navslogo.png') }}" alt="Logo" class="sb-logo"/>
      <div class="sb-logo-glow"></div>
    </div>
    <div class="sb-brand">
      <span class="sb-title">NAVS Alumni</span>
      <span class="sb-sub">Admin Portal</span>
    </div>
  </div>
  <nav class="sidebar-nav">
    <span class="nav-section-label">Main</span>
    <a href="{{ route('dashboard') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-chart-line"></i></span>
      <span class="nav-label">Dashboard</span><span class="nav-indicator"></span>
    </a>
    <a href="{{ route('pending.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-clock"></i></span>
      <span class="nav-label">Pending Requests</span>
      @if($pendingCount > 0)<span class="nav-badge">{{ $pendingCount }}</span>@endif
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('announcements.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-bullhorn"></i></span>
      <span class="nav-label">Announcements</span><span class="nav-indicator"></span>
    </a>
    <span class="nav-section-label">Records</span>
    <a href="{{ route('alumni.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-users"></i></span>
      <span class="nav-label">Alumni Records</span><span class="nav-indicator"></span>
    </a>
    <a href="{{ route('strands.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-graduation-cap"></i></span>
      <span class="nav-label">Strands</span><span class="nav-indicator"></span>
    </a>
    <a href="{{ route('yearbook.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-book"></i></span>
      <span class="nav-label">Yearbook Files</span><span class="nav-indicator"></span>
    </a>
    <span class="nav-section-label">System</span>
    <a href="{{ route('admin.chat.index') }}" class="nav-item active" data-turbo-frame="main-content  ">
      <span class="nav-icon"><i class="fa fa-comments"></i></span>
      <span class="nav-label">Messages</span><span class="nav-indicator"></span>
    </a>
    <a href="{{ route('settings.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-gear"></i></span>
      <span class="nav-label">Settings</span><span class="nav-indicator"></span>
    </a>
  </nav>
  <div class="sidebar-footer">
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="btn-logout">
        <i class="fa fa-right-from-bracket"></i><span>Logout</span>
      </button>
    </form>
  </div>
</aside>

<!-- ─── MAIN ─── -->
<div class="main-wrap">
  <header class="topbar" data-turbo-permanent>
    <div class="topbar-left">
      <button class="hamburger" id="hamburger"><span></span><span></span><span></span></button>
      <nav class="breadcrumb">
        <span class="bc-home"><i class="fa fa-house"></i> Admin</span>
        <i class="fa fa-chevron-right bc-sep"></i>
        <a href="{{ route('admin.chat.index') }}" style="color:var(--muted);text-decoration:none">Messages</a>
        <i class="fa fa-chevron-right bc-sep"></i>
        <span class="bc-current">{{ $alumni->name }}</span>
      </nav>
    </div>
    <div class="topbar-right">
      <button class="icon-btn" id="themeToggle"><i class="fa fa-moon" id="themeIcon"></i></button>
      <div class="user-pill">
        <div class="user-avatar">A</div>
        <div class="user-info">
          <span class="user-name">Admin User</span>
          <span class="user-role">Administrator</span>
        </div>
        <i class="fa fa-chevron-down"></i>
      </div>
    </div>
  </header>

  <main class="content" style="padding-bottom:0">
    <div class="chat-window-wrap">

      <!-- Chat header -->
      <div class="chat-win-header">
        <a href="{{ route('admin.chat.index') }}" class="chat-back-btn">
          <i class="fa fa-arrow-left"></i>
        </a>
        <div class="chat-win-avatar">{{ strtoupper(substr($alumni->name, 0, 1)) }}</div>
        <div class="chat-win-info">
          <span class="chat-win-name">{{ $alumni->name }}</span>
          <span class="chat-win-meta">{{ $alumni->strand }} · Class of {{ $alumni->year_graduated }}</span>
        </div>
        <form method="POST" action="{{ route('admin.chat.toggle', $conversation->id) }}" style="margin-left:auto">
          @csrf @method('PATCH')
          <button type="submit" class="chat-status-toggle {{ $conversation->status === 'open' ? 'open' : 'closed' }}">
            @if($conversation->status === 'open')
              <i class="fa fa-lock"></i> Close Chat
            @else
              <i class="fa fa-lock-open"></i> Reopen
            @endif
          </button>
        </form>
      </div>

      <!-- Messages area -->
      <div class="chat-messages" id="chatMessages">
        @foreach($messages as $msg)
        <div class="chat-bubble-wrap {{ $msg->sender_role === 'admin' ? 'mine' : 'theirs' }}"
             data-id="{{ $msg->id }}">
          @if($msg->sender_role !== 'admin')
            <div class="chat-bubble-avatar">{{ strtoupper(substr($alumni->name, 0, 1)) }}</div>
          @endif
          <div class="chat-bubble">
            <p>{{ $msg->body }}</p>
            <span class="chat-bubble-time">{{ $msg->created_at->format('h:i A') }}</span>
          </div>
        </div>
        @endforeach
        <div id="chatBottom"></div>
      </div>

      <!-- Input -->
      @if($conversation->status === 'open')
      <div class="chat-input-bar">
        <textarea id="adminMsgInput" class="chat-textarea"
          placeholder="Type a message…" rows="1"
          onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();adminSend();}"></textarea>
        <button class="chat-send-btn" onclick="adminSend()">
          <i class="fa fa-paper-plane"></i>
        </button>
      </div>
      @else
      <div class="chat-closed-bar">
        <i class="fa fa-lock"></i> This conversation is closed. Reopen it to reply.
      </div>
      @endif

    </div>
  </main>
</div>

<script>
const CONV_ID   = {{ $conversation->id }};
const SEND_URL  = "{{ route('admin.chat.send', $conversation->id) }}";
const POLL_URL  = "{{ route('admin.chat.poll', $conversation->id) }}";
const CSRF      = "{{ csrf_token() }}";
const ALUMNI_INITIAL = "{{ strtoupper(substr($alumni->name, 0, 1)) }}";
</script>
<script src="{{ asset('js/admin/dashboard.js') }}"></script>
<script src="{{ asset('js/admin/chat.js') }}"></script>
</body>
</html>