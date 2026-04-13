<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NAVS Alumni – @yield('title', 'Admin Portal')</title>
  <link rel="stylesheet" href="{{ asset('css/admin/dashboard.css') }}">
  @stack('styles')
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  {{-- Turbo — correct URL (no turbo.es2017.esm, use the UMD build) --}}
  <script src="https://cdn.jsdelivr.net/npm/@hotwired/turbo@8/dist/turbo.es2017-umd.js" defer></script>
</head>
<body>

<aside class="sidebar" id="sidebar">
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
    <a href="{{ route('dashboard') }}"
       class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-chart-line"></i></span>
      <span class="nav-label">Dashboard</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('pending.index') }}"
       class="nav-item {{ request()->routeIs('pending.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-clock"></i></span>
      <span class="nav-label">Pending Requests</span>
      @if(($pendingCount ?? 0) > 0)
        <span class="nav-badge">{{ $pendingCount }}</span>
      @endif
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('announcements.index') }}"
       class="nav-item {{ request()->routeIs('announcements.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-bullhorn"></i></span>
      <span class="nav-label">Announcements</span>
      <span class="nav-indicator"></span>
    </a>

    <span class="nav-section-label">Records</span>
    <a href="{{ route('alumni.index') }}"
       class="nav-item {{ request()->routeIs('alumni.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-users"></i></span>
      <span class="nav-label">Alumni Records</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('strands.index') }}"
       class="nav-item {{ request()->routeIs('strands.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-graduation-cap"></i></span>
      <span class="nav-label">Strands</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('yearbook.index') }}"
       class="nav-item {{ request()->routeIs('yearbook.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-book"></i></span>
      <span class="nav-label">Yearbook Files</span>
      <span class="nav-indicator"></span>
    </a>

    <span class="nav-section-label">System</span>
    <a href="{{ route('admin.chat.index') }}"
       class="nav-item {{ request()->routeIs('admin.chat.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-comments"></i></span>
      <span class="nav-label">Messages</span>
      @if(($chatUnread ?? 0) > 0)
        <span class="nav-badge">{{ $chatUnread }}</span>
      @endif
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('settings.index') }}"
       class="nav-item {{ request()->routeIs('settings.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-gear"></i></span>
      <span class="nav-label">Settings</span>
      <span class="nav-indicator"></span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <form method="POST" action="{{ route('logout') }}" data-turbo="false">
      @csrf
      <button type="submit" class="btn-logout">
        <i class="fa fa-right-from-bracket"></i>
        <span>Logout</span>
      </button>
    </form>
  </div>
</aside>

<div class="main-wrap">

  <header class="topbar">
    <div class="topbar-left">
      <button class="hamburger" id="hamburger">
        <span></span><span></span><span></span>
      </button>
      <nav class="breadcrumb">
        <span class="bc-home"><i class="fa fa-house"></i> Admin</span>
        <i class="fa fa-chevron-right bc-sep"></i>
        <span class="bc-current">@yield('page-title', 'Dashboard')</span>
      </nav>
    </div>
    <div class="topbar-center">
      <div class="search-bar">
        <i class="fa fa-magnifying-glass"></i>
        <input type="text" placeholder="Search alumni, records, files…"/>
      </div>
    </div>
    <div class="topbar-right">
      <button class="icon-btn" id="themeToggle" title="Toggle dark mode">
        <i class="fa fa-moon" id="themeIcon"></i>
      </button>
      <button class="icon-btn" title="Notifications" style="position:relative;">
        <i class="fa fa-bell"></i>
        @if(($pendingCount ?? 0) > 0)
          <span class="notif-dot">{{ $pendingCount }}</span>
        @endif
      </button>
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

  <main class="content">
    @yield('content')
  </main>

</div>

<a href="{{ route('admin.chat.index') }}" class="chat-fab" style="text-decoration:none;">
  <i class="fa fa-comment"></i>
  @if(($chatUnread ?? 0) > 0)
    <span class="chat-badge">{{ $chatUnread }}</span>
  @endif
</a>

<script src="{{ asset('js/admin/dashboard.js') }}"></script>
@stack('scripts')
</body>
</html>