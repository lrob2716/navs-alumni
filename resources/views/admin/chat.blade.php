<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NAVS Alumni – Messages</title>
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
      <span class="nav-label">Dashboard</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('pending.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-clock"></i></span>
      <span class="nav-label">Pending Requests</span>
      @if($pendingCount > 0)<span class="nav-badge">{{ $pendingCount }}</span>@endif
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('announcements.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-bullhorn"></i></span>
      <span class="nav-label">Announcements</span>
      <span class="nav-indicator"></span>
    </a>
    <span class="nav-section-label">Records</span>
    <a href="{{ route('alumni.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-users"></i></span>
      <span class="nav-label">Alumni Records</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('strands.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-graduation-cap"></i></span>
      <span class="nav-label">Strands</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('yearbook.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-book"></i></span>
      <span class="nav-label">Yearbook Files</span>
      <span class="nav-indicator"></span>
    </a>
    <span class="nav-section-label">System</span>
    <a href="{{ route('admin.chat.index') }}" class="nav-item active" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-comments"></i></span>
      <span class="nav-label">Messages</span>
      @if($totalUnread > 0)<span class="nav-badge">{{ $totalUnread }}</span>@endif
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('settings.index') }}" class="nav-item">
      <span class="nav-icon"><i class="fa fa-gear"></i></span>
      <span class="nav-label">Settings</span>
      <span class="nav-indicator"></span>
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
        <span class="bc-current">Messages</span>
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

<turbo-frame id="main-content">
  <main class="content">
    <div class="page-header">
      <div class="page-title-wrap">
        <h1 class="page-title">Messages</h1>
        <p class="page-subtitle">View and reply to alumni conversations.</p>
      </div>
      @if($totalUnread > 0)
        <span class="panel-badge" style="font-size:13px;padding:7px 16px">
          {{ $totalUnread }} unread
        </span>
      @endif
    </div>

    <div class="panel" style="--delay:.10s">
      <div class="panel-header">
        <h2 class="panel-title"><i class="fa fa-comments"></i> All Conversations</h2>
        <span class="panel-badge">{{ $conversations->count() }} total</span>
      </div>

      @forelse($conversations as $conv)
      <a href="{{ route('admin.chat.show', $conv['id']) }}" class="chat-conv-row {{ $conv['unread'] > 0 ? 'unread' : '' }}">
        <div class="chat-conv-avatar">
          {{ strtoupper(substr($conv['alumni_name'], 0, 1)) }}
        </div>
        <div class="chat-conv-info">
          <div class="chat-conv-top">
            <span class="chat-conv-name">{{ $conv['alumni_name'] }}</span>
            <span class="chat-conv-time">{{ $conv['last_time'] }}</span>
          </div>
          <div class="chat-conv-bottom">
            <span class="chat-conv-preview">{{ Str::limit($conv['last_message'], 60) }}</span>
            <div style="display:flex;align-items:center;gap:6px">
              @if($conv['status'] === 'closed')
                <span class="chat-status-badge closed">Closed</span>
              @else
                <span class="chat-status-badge open">Open</span>
              @endif
              @if($conv['unread'] > 0)
                <span class="chat-unread-dot">{{ $conv['unread'] }}</span>
              @endif
            </div>
          </div>
        </div>
      </a>
      @empty
      <div class="pr-empty">
        <i class="fa fa-comments"></i>
        <p>No conversations yet.</p>
      </div>
      @endforelse
    </div>
  </main>
</turbo-frame>
</div>

<script src="{{ asset('js/admin/dashboard.js') }}"></script>
</body>
</html>