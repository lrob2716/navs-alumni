<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="icon" href="{{ asset('favicon.ico') }}">
  <title>NAVS Alumni – @yield('title', 'Admin Portal')</title>

  <script src="{{ asset('js/admin/theme-init.js') }}"></script>

  <link rel="stylesheet" href="{{ asset('css/admin/dashboard.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin/modal-fix.css') }}">
  @stack('styles')
  <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}">
  <script src="{{ asset('js/turbo.js') }}" defer></script>
</head>
<body data-date="{{ now()->format('F d, Y') }}">

@include('partials.login-splash')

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
      <button class="hamburger" id="hamburger" aria-label="Toggle menu">
        <span></span><span></span><span></span>
      </button>
      <nav class="breadcrumb">
        <span class="bc-home"><i class="fa fa-house"></i> Admin</span>
        <i class="fa fa-chevron-right bc-sep"></i>
        <span class="bc-current">@yield('page-title', 'Dashboard')</span>
      </nav>
    </div>
    <div class="topbar-center"></div>
    <div class="topbar-right">

      <button type="button" id="themeToggle" class="icon-btn"
              title="Toggle dark mode"
              style="position:relative;z-index:9999;cursor:pointer;pointer-events:all;"
              onclick="(function(){
                var html = document.documentElement;
                html.classList.toggle('dark');
                var isDark = html.classList.contains('dark');
                localStorage.setItem('navs_theme', isDark ? 'dark' : 'light');
                var icon = document.getElementById('themeIcon');
                if (icon) icon.className = isDark ? 'fa fa-sun' : 'fa fa-moon';
              })()">
        <i class="fa fa-moon" id="themeIcon"></i>
      </button>

      <div style="position:relative;z-index:9999;">
        <button type="button" id="notifBtn" class="icon-btn"
                title="Notifications"
                style="cursor:pointer;pointer-events:all;"
                onclick="(function(){
                  var d = document.getElementById('notifDropdown');
                  if (!d) return;
                  var isOpen = d.classList.contains('open');
                  document.querySelectorAll('.topbar-dropdown.open').forEach(function(x){ x.classList.remove('open'); });
                  if (!isOpen) d.classList.add('open');
                  event.stopPropagation();
                })()">
          <i class="fa fa-bell"></i>
          @if(($pendingCount ?? 0) > 0)
            <span class="notif-dot">{{ $pendingCount }}</span>
          @endif
        </button>
        <div class="topbar-dropdown notif-dropdown" id="notifDropdown">
          <div class="notif-drop-hd">
            <i class="fa fa-bell"></i> Notifications
          </div>
          @if(($pendingCount ?? 0) > 0)
            <a href="{{ route('pending.index') }}" class="notif-drop-item">
              <span class="notif-drop-icon" style="background:rgba(200,150,12,.12);color:#c8960c;">
                <i class="fa fa-clock"></i>
              </span>
              <div>
                <div class="notif-drop-title">{{ $pendingCount }} Pending Request{{ $pendingCount !== 1 ? 's' : '' }}</div>
                <div class="notif-drop-sub">Alumni awaiting approval</div>
              </div>
            </a>
          @else
            <div class="notif-drop-empty">
              <i class="fa fa-bell-slash"></i>
              <p>No new notifications</p>
            </div>
          @endif
        </div>
      </div>

      <div style="position:relative;z-index:9999;">
        <button type="button" id="userPill" class="user-pill"
                style="cursor:pointer;pointer-events:all;"
                onclick="(function(){
                  var d = document.getElementById('userDropdown');
                  if (!d) return;
                  var isOpen = d.classList.contains('open');
                  document.querySelectorAll('.topbar-dropdown.open').forEach(function(x){ x.classList.remove('open'); });
                  if (!isOpen) d.classList.add('open');
                  event.stopPropagation();
                })()">
          <div class="user-avatar">
            {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
          </div>
          <div>
            <span class="user-name">{{ auth()->user()->name ?? 'Admin User' }}</span>
            <span class="user-role">Administrator</span>
          </div>
          <i class="fa fa-chevron-down" style="font-size:10px;color:var(--muted);margin-left:4px;"></i>
        </button>
        <div class="topbar-dropdown user-dropdown" id="userDropdown">
          <a href="{{ route('settings.index') }}" class="user-drop-item">
            <i class="fa fa-gear"></i> Settings
          </a>
          <form method="POST" action="{{ route('logout') }}" data-turbo="false">
            @csrf
            <button type="submit" class="user-drop-item user-drop-logout">
              <i class="fa fa-right-from-bracket"></i> Logout
            </button>
          </form>
        </div>
      </div>

    </div>
  </header>

  <main class="content">
    @if(session('success'))
      <div class="admin-flash admin-flash-success" role="status">
        <i class="fa fa-circle-check"></i> {{ session('success') }}
      </div>
    @endif
    @if(session('error') || $errors->any())
      <div class="admin-flash admin-flash-error" role="alert">
        <i class="fa fa-circle-exclamation"></i> {{ session('error') ?: $errors->first() }}
      </div>
    @endif

    @yield('content')
  </main>

</div>

{{-- Admin AI Panel --}}
<div id="adminAiPanel" style="
  position:fixed; bottom:90px; right:28px;
  width:380px; height:520px;
  background:#fff; border-radius:20px;
  box-shadow:0 24px 64px rgba(0,0,0,0.18), 0 4px 16px rgba(0,0,0,0.08);
  border:1px solid rgba(0,0,0,0.08);
  display:flex; flex-direction:column;
  z-index:9999; overflow:hidden;
  transform:translateY(20px) scale(0.95);
  opacity:0; pointer-events:none;
  transition:all .28s cubic-bezier(.22,1,.36,1);
">
  <div style="background:linear-gradient(135deg,#9b1c1c,#c41e1e);padding:14px 18px;display:flex;align-items:center;gap:12px;flex-shrink:0;">
    <div style="width:38px;height:38px;border-radius:50%;background:rgba(255,255,255,0.20);display:grid;place-items:center;font-size:17px;color:#fff;border:2px solid rgba(255,255,255,0.30);flex-shrink:0;"><i class="fa fa-robot"></i></div>
    <div style="flex:1">
      <div style="font-size:14px;font-weight:800;color:#fff;">NAVS AI Assistant</div>
      <div style="font-size:11px;color:rgba(255,255,255,0.65);display:flex;align-items:center;gap:5px;">
        <span style="width:7px;height:7px;background:#4ade80;border-radius:50%;display:inline-block;"></span>
        Online · Admin Mode
      </div>
    </div>
    <button onclick="toggleAdminAI()" style="width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,0.15);border:none;color:#fff;font-size:13px;cursor:pointer;display:grid;place-items:center;"><i class="fa fa-xmark"></i></button>
  </div>
  <div id="aiQuickActions" style="padding:10px 12px;background:#f9fafb;border-bottom:1px solid rgba(0,0,0,0.06);display:flex;gap:6px;flex-wrap:wrap;flex-shrink:0;">
    <button onclick="aiQuickSend('How many alumni are registered?')"
      style="padding:5px 11px;border-radius:20px;border:1.5px solid rgba(0,0,0,0.10);background:#fff;font-size:11.5px;cursor:pointer;font-family:inherit;color:#374151;transition:all .18s;"
      onmouseover="this.style.borderColor='#9b1c1c';this.style.color='#9b1c1c';"
      onmouseout="this.style.borderColor='rgba(0,0,0,0.10)';this.style.color='#374151';">
      Alumni stats
    </button>
    <button onclick="aiQuickSend('Draft an announcement for alumni homecoming')"
      style="padding:5px 11px;border-radius:20px;border:1.5px solid rgba(0,0,0,0.10);background:#fff;font-size:11.5px;cursor:pointer;font-family:inherit;color:#374151;transition:all .18s;"
      onmouseover="this.style.borderColor='#9b1c1c';this.style.color='#9b1c1c';"
      onmouseout="this.style.borderColor='rgba(0,0,0,0.10)';this.style.color='#374151';">
      Draft announcement
    </button>
    <button onclick="aiQuickSend('Help me write a yearbook foreword')"
      style="padding:5px 11px;border-radius:20px;border:1.5px solid rgba(0,0,0,0.10);background:#fff;font-size:11.5px;cursor:pointer;font-family:inherit;color:#374151;transition:all .18s;"
      onmouseover="this.style.borderColor='#9b1c1c';this.style.color='#9b1c1c';"
      onmouseout="this.style.borderColor='rgba(0,0,0,0.10)';this.style.color='#374151';">
      Yearbook content
    </button>
  </div>
  <div id="adminAiMessages" style="flex:1;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:12px;">
    <div style="display:flex;gap:10px;align-items:flex-start;">
      <div style="width:30px;height:30px;border-radius:50%;flex-shrink:0;background:linear-gradient(135deg,#9b1c1c,#c41e1e);display:grid;place-items:center;font-size:13px;color:#fff;"><i class="fa fa-robot"></i></div>
      <div style="background:#f3f4f6;border-radius:16px;border-bottom-left-radius:4px;padding:10px 14px;font-size:13px;line-height:1.6;color:#111827;max-width:78%;">
        I'm your NAVS AI Assistant. I can help you with:<br><br>
        • Alumni statistics &amp; reports<br>• Drafting announcements<br>• Yearbook content<br>• Composing messages<br><br>What can I help you with today?
      </div>
    </div>
  </div>
  <div style="padding:12px 14px;border-top:1px solid rgba(0,0,0,0.07);background:#fff;flex-shrink:0;">
    <div style="display:flex;align-items:flex-end;gap:8px;background:#f9fafb;border:1.5px solid rgba(0,0,0,0.10);border-radius:14px;padding:8px 12px;" id="aiInputWrap">
      <textarea id="adminAiInput" rows="1" placeholder="Ask me anything…" style="flex:1;border:none;outline:none;background:transparent;font-size:13px;font-family:inherit;color:#111827;resize:none;max-height:80px;line-height:1.5;"
        oninput="this.style.height='auto';this.style.height=Math.min(this.scrollHeight,80)+'px'"
        onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();sendAdminAI();}"></textarea>
      <button onclick="sendAdminAI()" id="adminAiSendBtn" style="width:34px;height:34px;border-radius:10px;flex-shrink:0;background:#9b1c1c;color:#fff;border:none;cursor:pointer;display:grid;place-items:center;font-size:14px;">
        <i class="fa fa-paper-plane"></i>
      </button>
    </div>
  </div>
</div>

<button onclick="toggleAdminAI()" id="adminAiFab" style="position:fixed;bottom:28px;right:28px;width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,#9b1c1c,#c41e1e);border:none;color:#fff;font-size:22px;cursor:pointer;display:grid;place-items:center;box-shadow:0 6px 24px rgba(155,28,28,0.42);transition:transform .2s,box-shadow .2s;z-index:9998;">
  <i class="fa fa-robot" id="adminAiFabIcon"></i>
</button>

<script src="{{ asset('js/admin/admin-ai.js') }}"></script>

<script src="{{ asset('js/admin/dashboard.js') }}"></script>

@stack('modals')
@stack('scripts')
</body>
</html>