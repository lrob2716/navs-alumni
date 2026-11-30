<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="login-url" content="{{ route('login') }}">
  @if(auth()->user()?->isAdmin())<meta name="live-counts-url" content="{{ route('admin.live.counts') }}">@endif
  <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}" sizes="any">
  <link rel="icon" type="image/png" href="{{ asset('images/icons/favicon-32.png') }}" sizes="32x32">
  <link rel="apple-touch-icon" href="{{ asset('images/icons/apple-touch-icon.png') }}">
  <title>@yield('title', 'Admin') · Digital Archive &amp; NAVS Alumni Communication System</title>

  <script src="{{ asset('js/admin/theme-init.js') }}?v={{ filemtime(public_path('js/admin/theme-init.js')) }}"></script>

  <link rel="stylesheet" href="{{ asset('css/admin/dashboard.css') }}?v={{ filemtime(public_path('css/admin/dashboard.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/admin/modal-fix.css') }}?v={{ filemtime(public_path('css/admin/modal-fix.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/live-refresh.css') }}?v={{ filemtime(public_path('css/live-refresh.css')) }}">
  @stack('styles')
  <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}?v={{ filemtime(public_path('css/fontawesome/css/all.min.css')) }}">
  <script src="{{ asset('js/turbo.js') }}?v={{ filemtime(public_path('js/turbo.js')) }}" defer></script>
  {{-- Pop-up messages and "stay where you were after saving" (in <head>, so they load once) --}}
  <link rel="stylesheet" href="{{ asset('css/notice.css') }}?v={{ filemtime(public_path('css/notice.css')) }}">
  <script src="{{ asset('js/notice.js') }}?v={{ filemtime(public_path('js/notice.js')) }}" defer></script>
  <script src="{{ asset('js/keep-place.js') }}?v={{ filemtime(public_path('js/keep-place.js')) }}" defer></script>
  {{-- Styled "Are you sure?" window in place of the browser's confirm box --}}
  <link rel="stylesheet" href="{{ asset('css/confirm-dialog.css') }}?v={{ filemtime(public_path('css/confirm-dialog.css')) }}">
  <script src="{{ asset('js/confirm-dialog.js') }}?v={{ filemtime(public_path('js/confirm-dialog.js')) }}" defer></script>
</head>
<body data-date="{{ now()->format('F d, Y') }}">
<a href="#main-content" class="skip-link">Skip to main content</a>

@include('partials.login-splash')

@php $isAdmin = auth()->user()?->isAdmin(); @endphp
<aside class="sidebar" id="sidebar">
  <div class="sidebar-header">
    <div class="sb-logo-wrap">
      <img src="{{ asset('images/navslogo-web.png') }}" alt="Logo" class="sb-logo"/>
      <div class="sb-logo-glow"></div>
    </div>
    <div class="sb-brand">
      <span class="sb-title">NAVS Alumni</span>
      <span class="sb-sub">Admin Portal</span>
    </div>
  </div>

  <nav class="sidebar-nav">
    <a href="{{ route('dashboard') }}"
       class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-chart-line"></i></span>
      <span class="nav-label">Dashboard</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('announcements.index') }}"
       class="nav-item {{ request()->routeIs('announcements.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-bullhorn"></i></span>
      <span class="nav-label">Announcements</span>
      <span class="nav-indicator"></span>
    </a>
    @if($isAdmin)
    <a href="{{ route('pending.index') }}"
       class="nav-item {{ request()->routeIs('pending.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-clock"></i></span>
      <span class="nav-label">Pending Requests</span>
      <span class="nav-badge" data-live="pending" @if(!($pendingCount ?? 0)) hidden @endif>{{ $pendingCount ?? 0 }}</span>
      <span class="nav-indicator"></span>
    </a>
    @endif

    <span class="nav-section-label">Digital Archive</span>
    <a href="{{ route('yearbook.index') }}"
       class="nav-item {{ request()->routeIs('yearbook.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-book"></i></span>
      <span class="nav-label">Yearbooks</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('events.index') }}"
       class="nav-item {{ request()->routeIs('events.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-calendar-days"></i></span>
      <span class="nav-label">Event Archive</span>
      <span class="nav-indicator"></span>
    </a>

    @if($isAdmin)
    <span class="nav-section-label">Records</span>
    <a href="{{ route('alumni.index') }}"
       class="nav-item {{ request()->routeIs('alumni.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-users"></i></span>
      <span class="nav-label">Alumni</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('strands.index') }}"
       class="nav-item {{ request()->routeIs('strands.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-graduation-cap"></i></span>
      <span class="nav-label">Strands</span>
      <span class="nav-indicator"></span>
    </a>
    @endif

    <span class="nav-section-label">System</span>
    @if($isAdmin)
    <a href="{{ route('admin.chat.index') }}"
       class="nav-item {{ request()->routeIs('admin.chat.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-comments"></i></span>
      <span class="nav-label">Messages</span>
      <span class="nav-badge" data-live="chat" @if(!($chatUnread ?? 0)) hidden @endif>{{ $chatUnread ?? 0 }}</span>
      <span class="nav-indicator"></span>
    </a>
    @endif
    @if($isAdmin)
    <a href="{{ route('activity.index') }}"
       class="nav-item {{ request()->routeIs('activity.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-clock-rotate-left"></i></span>
      <span class="nav-label">Activity Log</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('staff.index') }}"
       class="nav-item {{ request()->routeIs('staff.*') ? 'active' : '' }}">
      <span class="nav-icon"><i class="fa fa-users-gear"></i></span>
      <span class="nav-label">Staff &amp; Roles</span>
      <span class="nav-indicator"></span>
    </a>
    @endif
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
        <span>Log Out</span>
      </button>
    </form>
  </div>
</aside>

<div class="main-wrap">
  @include('partials.maintenance-banner')

  <header class="topbar">
    <div class="topbar-left">
      <button class="hamburger" id="hamburger" aria-label="Show or hide the menu" title="Show or hide the menu">
        <span></span><span></span><span></span>
      </button>
      <img src="{{ asset('images/navslogo-web.png') }}" alt="" class="topbar-logo">
      <nav class="breadcrumb">
        <span class="bc-home">Admin</span>
        <i class="fa fa-chevron-right bc-sep"></i>
        <span class="bc-current">@yield('page-title', 'Dashboard')</span>
      </nav>
    </div>
    <div class="topbar-center"></div>
    <div class="topbar-right">

      <button type="button" id="themeToggle" class="icon-btn"
              title="Toggle dark mode" aria-label="Toggle dark mode"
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
                title="Notifications" aria-label="Notifications" aria-haspopup="true"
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
          @php $bellCount = ($pendingCount ?? 0) + (!empty($securityAlert) ? 1 : 0) + (!empty($systemAlert) ? 1 : 0); @endphp
          @if($isAdmin)
            <span class="notif-dot" data-live="bell" @if(!$bellCount) hidden @endif>{{ $bellCount }}</span>
          @endif
        </button>
        <div class="topbar-dropdown notif-dropdown" id="notifDropdown">
          <div class="notif-drop-hd">
            <i class="fa fa-bell"></i> Notifications
          </div>
          @if($isAdmin)
            {{-- Always present (hidden when empty) so dashboard.js can update them without a reload --}}
            <a href="{{ route('activity.index', ['group' => 'auth']) }}" class="notif-drop-item" data-live-show="security" @if(empty($securityAlert)) hidden @endif>
              <span class="notif-drop-icon" style="background:rgba(155,28,28,.12);color:#9b1c1c;">
                <i class="fa fa-shield-halved"></i>
              </span>
              <div>
                <div class="notif-drop-title">Unusual sign-in activity</div>
                <div class="notif-drop-sub"><span data-live="security-failed">{{ $securityAlert['failed'] ?? 0 }}</span> failed sign-ins and <span data-live="security-locks">{{ $securityAlert['locks'] ?? 0 }}</span> lockout(s) in the last hour. Review the sign-in log.</div>
              </div>
            </a>
            <a href="{{ route('activity.index', ['group' => 'system']) }}" class="notif-drop-item" data-live-show="system" @if(empty($systemAlert)) hidden @endif>
              <span class="notif-drop-icon" style="background:rgba(155,28,28,.12);color:#9b1c1c;">
                <i class="fa fa-server"></i>
              </span>
              <div>
                <div class="notif-drop-title">System problem</div>
                <div class="notif-drop-sub"><span data-live="system">{{ $systemAlert }}</span>. Tell the system administrator.</div>
              </div>
            </a>
            <a href="{{ route('pending.index') }}" class="notif-drop-item" data-live-show="pending" @if(!($pendingCount ?? 0)) hidden @endif>
              <span class="notif-drop-icon" style="background:rgba(200,150,12,.12);color:#c8960c;">
                <i class="fa fa-clock"></i>
              </span>
              <div>
                <div class="notif-drop-title"><span data-live="pending-title">{{ ($pendingCount ?? 0) }} Pending Request{{ ($pendingCount ?? 0) !== 1 ? 's' : '' }}</span></div>
                <div class="notif-drop-sub">New accounts and yearbook requests to review</div>
              </div>
            </a>
          @endif
          <div class="notif-drop-empty" data-live-show="empty" @if($isAdmin && $bellCount) hidden @endif>
            <i class="fa fa-bell-slash"></i>
            <p>No new notifications</p>
          </div>
        </div>
      </div>

      <div style="position:relative;z-index:9999;">
        <button type="button" id="userPill" class="user-pill" aria-label="Account menu" aria-haspopup="true"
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
            <span class="user-role">{{ auth()->user()->roleLabel() }}</span>
          </div>
          <i class="fa fa-chevron-down" style="font-size:10px;color:var(--muted);margin-left:2px;"></i>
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

  <main class="content" id="main-content" tabindex="-1">
    {{-- Result of the last action, shown as a pop-up at the top centre (js/notice.js) --}}
    @if(session('success'))
      <script type="application/json" data-notice>{!! json_encode(['text' => session('success'), 'kind' => 'success'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
    @if(session('sticky'))
      {{-- Stays until closed: holds something to copy, like a temporary password --}}
      <script type="application/json" data-notice>{!! json_encode(['text' => session('sticky'), 'kind' => 'success', 'sticky' => true, 'icon' => 'fa-key', 'code' => session('sticky_code')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
    @if(session('error') || $errors->any())
      <script type="application/json" data-notice>{!! json_encode(['text' => session('error') ?: $errors->first(), 'kind' => 'error'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
    @if($errors->any() && session()->hasOldInput('_restore_form'))
      {{-- Reopens the pop-up form with what was typed (dashboard.js) --}}
      @php
        $formRestore = [
            'old'    => collect(session()->getOldInput())->except(['_token', 'password', 'password_confirmation', 'current_password']),
            'errors' => $errors->getMessages(),
        ];
      @endphp
      <script type="application/json" id="formRestore">@json($formRestore)</script>
    @endif

    @yield('content')
    @include('partials.page-version')
  </main>

</div>

{{-- Phones and small tablets: all navigation sits in this bottom bar (no top menu). --}}
@php $inMore = request()->routeIs('pending.*', 'strands.*', 'settings.*', 'activity.*', 'staff.*', 'admin.chat.assistant') || ($isAdmin && request()->routeIs('announcements.*', 'events.*')); @endphp
<nav class="mb-nav" aria-label="Admin (mobile)">
  <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="fa fa-chart-line"></i><span>Home</span></a>
  <a href="{{ route('yearbook.index') }}" class="{{ request()->routeIs('yearbook.*') ? 'active' : '' }}"><i class="fa fa-book"></i><span>Yearbooks</span></a>
  @if($isAdmin)
  <a href="{{ route('alumni.index') }}" class="{{ request()->routeIs('alumni.*') ? 'active' : '' }}"><i class="fa fa-users"></i><span>Alumni</span></a>
  <a href="{{ route('admin.chat.index') }}" class="{{ request()->routeIs('admin.chat.*') ? 'active' : '' }}">
    <span class="mb-nav-icon"><i class="fa fa-comments"></i><span class="mb-nav-badge" data-live="chat" data-cap="9" @if(!($chatUnread ?? 0)) hidden @endif>{{ ($chatUnread ?? 0) > 9 ? '9+' : ($chatUnread ?? 0) }}</span></span><span>Messages</span>
  </a>
  @else
  <a href="{{ route('events.index') }}" class="{{ request()->routeIs('events.*') ? 'active' : '' }}"><i class="fa fa-calendar-days"></i><span>Events</span></a>
  <a href="{{ route('announcements.index') }}" class="{{ request()->routeIs('announcements.*') ? 'active' : '' }}"><i class="fa fa-bullhorn"></i><span>News</span></a>
  @endif
  <button type="button" onclick="openMoreSheet()" class="{{ $inMore ? 'active' : '' }}" aria-haspopup="dialog" aria-controls="mbSheet">
    <span class="mb-nav-icon"><i class="fa fa-grip"></i>@if($isAdmin)<span class="mb-nav-badge" data-live="pending" data-cap="9" @if(!($pendingCount ?? 0)) hidden @endif>{{ ($pendingCount ?? 0) > 9 ? '9+' : ($pendingCount ?? 0) }}</span>@endif</span><span>More</span>
  </button>
</nav>

<div class="mb-sheet-backdrop" id="mbSheetBackdrop" onclick="closeMoreSheet()"></div>
<div class="mb-sheet" id="mbSheet" role="dialog" aria-modal="true" aria-label="More pages" aria-hidden="true">
  <div class="mb-sheet-handle" aria-hidden="true"></div>
  <div class="mb-sheet-title">More</div>
  <div class="mb-sheet-grid">
    @if($isAdmin)
    <a href="{{ route('announcements.index') }}" class="mb-tile {{ request()->routeIs('announcements.*') ? 'active' : '' }}"><i class="fa fa-bullhorn"></i><span>Announcements</span></a>
    <a href="{{ route('pending.index') }}" class="mb-tile {{ request()->routeIs('pending.*') ? 'active' : '' }}"><i class="fa fa-clock"></i><span>Pending Requests</span><b class="mb-tile-badge" data-live="pending" @if(!($pendingCount ?? 0)) hidden @endif>{{ $pendingCount ?? 0 }}</b></a>
    <a href="{{ route('events.index') }}" class="mb-tile {{ request()->routeIs('events.*') ? 'active' : '' }}"><i class="fa fa-calendar-days"></i><span>Event Archive</span></a>
    <a href="{{ route('strands.index') }}" class="mb-tile {{ request()->routeIs('strands.*') ? 'active' : '' }}"><i class="fa fa-graduation-cap"></i><span>Strands</span></a>
    @endif
    <a href="{{ route('settings.index') }}" class="mb-tile {{ request()->routeIs('settings.*') ? 'active' : '' }}"><i class="fa fa-gear"></i><span>Settings</span></a>
    <a href="{{ route('admin.chat.assistant') }}" class="mb-tile"><i class="fa fa-robot"></i><span>AI Assistant</span></a>
    @if($isAdmin)
    <a href="{{ route('activity.index') }}" class="mb-tile {{ request()->routeIs('activity.*') ? 'active' : '' }}"><i class="fa fa-clock-rotate-left"></i><span>Activity Log</span></a>
    <a href="{{ route('staff.index') }}" class="mb-tile {{ request()->routeIs('staff.*') ? 'active' : '' }}"><i class="fa fa-users-gear"></i><span>Staff &amp; Roles</span></a>
    @endif
  </div>
  <form method="POST" action="{{ route('logout') }}" data-turbo="false">
    @csrf
    <button type="submit" class="mb-sheet-logout"><i class="fa fa-right-from-bracket"></i> Log Out</button>
  </form>
</div>

{{-- Admin AI Panel (each admin can hide it: Settings → AI Assistant; its chat is also under Messages) --}}
@php $showAiAssistant = \App\Models\Setting::aiAssistantVisible(auth()->id()) && !request()->routeIs('admin.chat.assistant'); @endphp
@if($showAiAssistant)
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
    <a href="{{ route('admin.chat.assistant') }}" title="Open the full conversation in Messages" aria-label="Open in Messages" style="width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,0.15);color:#fff;font-size:12px;display:grid;place-items:center;text-decoration:none;"><i class="fa fa-up-right-from-square"></i></a>
    <button onclick="hideAdminAI()" title="Hide the assistant button (turn it back on in Settings)" aria-label="Hide assistant" style="width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,0.15);border:none;color:#fff;font-size:12px;cursor:pointer;display:grid;place-items:center;"><i class="fa fa-eye-slash"></i></button>
    <button onclick="toggleAdminAI()" title="Close" aria-label="Close" style="width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,0.15);border:none;color:#fff;font-size:13px;cursor:pointer;display:grid;place-items:center;"><i class="fa fa-xmark"></i></button>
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
      <button onclick="sendAdminAI()" id="adminAiSendBtn" aria-label="Send message" style="width:34px;height:34px;border-radius:10px;flex-shrink:0;background:#9b1c1c;color:#fff;border:none;cursor:pointer;display:grid;place-items:center;font-size:14px;">
        <i class="fa fa-paper-plane"></i>
      </button>
    </div>
  </div>
</div>

<button onclick="toggleAdminAI()" id="adminAiFab" aria-label="Open the AI assistant" title="AI assistant" style="position:fixed;bottom:28px;right:28px;width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,#9b1c1c,#c41e1e);border:none;color:#fff;font-size:22px;cursor:pointer;display:grid;place-items:center;box-shadow:0 6px 24px rgba(155,28,28,0.42);transition:transform .2s,box-shadow .2s;z-index:9998;">
  <i class="fa fa-robot" id="adminAiFabIcon"></i>
</button>

<script>window.__AI_ROUTES__ = { chat: '{{ route('admin.ai.chat') }}', history: '{{ route('admin.ai.history') }}', visibility: '{{ route('admin.ai.visibility') }}', messages: '{{ route('admin.chat.assistant') }}' };</script>
<script src="{{ asset('js/admin/admin-ai.js') }}?v={{ filemtime(public_path('js/admin/admin-ai.js')) }}"></script>
@endif

<script src="{{ asset('js/admin/dashboard.js') }}?v={{ filemtime(public_path('js/admin/dashboard.js')) }}"></script>
<script src="{{ asset('js/live-refresh.js') }}?v={{ filemtime(public_path('js/live-refresh.js')) }}"></script>

@stack('modals')
@stack('scripts')
</body>
</html>