<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}">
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

{{-- ── ADMIN AI ASSISTANT CHAT PANEL ── --}}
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
  {{-- Header --}}
  <div style="
    background:linear-gradient(135deg,#9b1c1c,#c41e1e);
    padding:14px 18px;
    display:flex; align-items:center; gap:12px;
    flex-shrink:0;
  ">
    <div style="
      width:38px; height:38px; border-radius:50%;
      background:rgba(255,255,255,0.20);
      display:grid; place-items:center;
      font-size:17px; color:#fff;
      border:2px solid rgba(255,255,255,0.30);
      flex-shrink:0;
    "><i class="fa fa-robot"></i></div>
    <div style="flex:1">
      <div style="font-size:14px;font-weight:800;color:#fff;">NAVS AI Assistant</div>
      <div style="font-size:11px;color:rgba(255,255,255,0.65);display:flex;align-items:center;gap:5px;">
        <span style="width:7px;height:7px;background:#4ade80;border-radius:50%;display:inline-block;"></span>
        Online · Admin Mode
      </div>
    </div>
    <button onclick="toggleAdminAI()" style="
      width:28px;height:28px;border-radius:50%;
      background:rgba(255,255,255,0.15);border:none;
      color:#fff;font-size:13px;cursor:pointer;
      display:grid;place-items:center;
    "><i class="fa fa-xmark"></i></button>
  </div>

  {{-- Quick Actions --}}
  <div id="aiQuickActions" style="
    padding:10px 12px; background:#f9fafb;
    border-bottom:1px solid rgba(0,0,0,0.06);
    display:flex; gap:6px; flex-wrap:wrap; flex-shrink:0;
  ">
    <button onclick="aiQuickSend('How many alumni are registered?')" style="
      padding:5px 10px; border-radius:20px; font-size:11px; font-weight:600;
      background:#fff; border:1.5px solid rgba(155,28,28,0.20);
      color:#9b1c1c; cursor:pointer; font-family:inherit;
      transition:all .2s;
    " onmouseover="this.style.background='#9b1c1c';this.style.color='#fff'"
       onmouseout="this.style.background='#fff';this.style.color='#9b1c1c'">
      📊 Alumni Stats
    </button>
    <button onclick="aiQuickSend('Show me pending requests')" style="
      padding:5px 10px; border-radius:20px; font-size:11px; font-weight:600;
      background:#fff; border:1.5px solid rgba(155,28,28,0.20);
      color:#9b1c1c; cursor:pointer; font-family:inherit;
      transition:all .2s;
    " onmouseover="this.style.background='#9b1c1c';this.style.color='#fff'"
       onmouseout="this.style.background='#fff';this.style.color='#9b1c1c'">
      ⏳ Pending
    </button>
    <button onclick="aiQuickSend('Help me write an announcement')" style="
      padding:5px 10px; border-radius:20px; font-size:11px; font-weight:600;
      background:#fff; border:1.5px solid rgba(155,28,28,0.20);
      color:#9b1c1c; cursor:pointer; font-family:inherit;
      transition:all .2s;
    " onmouseover="this.style.background='#9b1c1c';this.style.color='#fff'"
       onmouseout="this.style.background='#fff';this.style.color='#9b1c1c'">
      📢 Draft Post
    </button>
    <button onclick="aiQuickSend('Help me create yearbook content for batch 2024')" style="
      padding:5px 10px; border-radius:20px; font-size:11px; font-weight:600;
      background:#fff; border:1.5px solid rgba(155,28,28,0.20);
      color:#9b1c1c; cursor:pointer; font-family:inherit;
      transition:all .2s;
    " onmouseover="this.style.background='#9b1c1c';this.style.color='#fff'"
       onmouseout="this.style.background='#fff';this.style.color='#9b1c1c'">
      📚 Yearbook
    </button>
  </div>

  {{-- Messages --}}
  <div id="adminAiMessages" style="
    flex:1; overflow-y:auto; padding:16px;
    display:flex; flex-direction:column; gap:12px;
    scroll-behavior:smooth;
  ">
    {{-- Welcome message --}}
    <div style="display:flex;gap:10px;align-items:flex-start;">
      <div style="
        width:30px;height:30px;border-radius:50%;flex-shrink:0;
        background:linear-gradient(135deg,#9b1c1c,#c41e1e);
        display:grid;place-items:center;font-size:13px;color:#fff;
      "><i class="fa fa-robot"></i></div>
      <div style="
        background:#f3f4f6; border-radius:16px; border-bottom-left-radius:4px;
        padding:10px 14px; font-size:13px; line-height:1.6; color:#111827;
        max-width:80%;
      ">
        👋 Hello Admin! I'm your NAVS AI Assistant. I can help you with:<br><br>
        • 📊 Alumni statistics & reports<br>
        • 📢 Drafting announcements<br>
        • 📚 Yearbook content<br>
        • ✉️ Composing messages<br><br>
        What can I help you with today?
      </div>
    </div>
  </div>

  {{-- Input --}}
  <div style="
    padding:12px 14px; border-top:1px solid rgba(0,0,0,0.07);
    background:#fff; flex-shrink:0;
  ">
    <div style="
      display:flex; align-items:flex-end; gap:8px;
      background:#f9fafb; border:1.5px solid rgba(0,0,0,0.10);
      border-radius:14px; padding:8px 12px;
      transition:border-color .2s;
    " id="aiInputWrap">
      <textarea id="adminAiInput" rows="1" placeholder="Ask me anything…" style="
        flex:1; border:none; outline:none; background:transparent;
        font-size:13px; font-family:inherit; color:#111827;
        resize:none; max-height:80px; line-height:1.5;
      " oninput="this.style.height='auto';this.style.height=Math.min(this.scrollHeight,80)+'px'"
        onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();sendAdminAI();}">
      </textarea>
      <button onclick="sendAdminAI()" id="adminAiSendBtn" style="
        width:34px;height:34px;border-radius:10px;flex-shrink:0;
        background:#9b1c1c;color:#fff;border:none;cursor:pointer;
        display:grid;place-items:center;font-size:14px;
        transition:background .2s,transform .18s;
      " onmouseover="this.style.background='#c41e1e'"
         onmouseout="this.style.background='#9b1c1c'">
        <i class="fa fa-paper-plane"></i>
      </button>
    </div>
  </div>
</div>

{{-- FAB button --}}
<button onclick="toggleAdminAI()" id="adminAiFab" style="
  position:fixed; bottom:28px; right:28px;
  width:56px; height:56px; border-radius:50%;
  background:linear-gradient(135deg,#9b1c1c,#c41e1e);
  border:none; color:#fff; font-size:22px; cursor:pointer;
  display:grid; place-items:center;
  box-shadow:0 6px 24px rgba(155,28,28,0.42);
  transition:transform .2s, box-shadow .2s;
  z-index:9998;
" onmouseover="this.style.transform='scale(1.10)'"
   onmouseout="this.style.transform='scale(1)'">
  <i class="fa fa-robot" id="adminAiFabIcon"></i>
</button>

<script>
let adminAiOpen = false;
let adminAiHistory = []; // conversation history for context

function toggleAdminAI() {
  adminAiOpen = !adminAiOpen;
  const panel = document.getElementById('adminAiPanel');
  const icon  = document.getElementById('adminAiFabIcon');
  if (adminAiOpen) {
    panel.style.opacity       = '1';
    panel.style.pointerEvents = 'all';
    panel.style.transform     = 'translateY(0) scale(1)';
    icon.className = 'fa fa-xmark';
    document.getElementById('adminAiInput')?.focus();
  } else {
    panel.style.opacity       = '0';
    panel.style.pointerEvents = 'none';
    panel.style.transform     = 'translateY(20px) scale(0.95)';
    icon.className = 'fa fa-robot';
  }
}

function aiQuickSend(text) {
  const input = document.getElementById('adminAiInput');
  if (input) input.value = text;
  sendAdminAI();
}

function appendAiMessage(text, role) {
  const container = document.getElementById('adminAiMessages');
  if (!container) return;

  const isAI = role === 'assistant';
  const wrap  = document.createElement('div');
  wrap.style.cssText = `display:flex;gap:10px;align-items:flex-start;${!isAI ? 'flex-direction:row-reverse;' : ''}`;

  const avatar = document.createElement('div');
  avatar.style.cssText = `
    width:30px;height:30px;border-radius:50%;flex-shrink:0;
    display:grid;place-items:center;font-size:12px;color:#fff;font-weight:700;
    background:${isAI ? 'linear-gradient(135deg,#9b1c1c,#c41e1e)' : 'linear-gradient(135deg,#374151,#1f2937)'};
  `;
  avatar.innerHTML = isAI ? '<i class="fa fa-robot"></i>' : 'A';

  const bubble = document.createElement('div');
  bubble.style.cssText = `
    padding:10px 14px; border-radius:16px; font-size:13px;
    line-height:1.6; max-width:78%; white-space:pre-wrap; word-break:break-word;
    ${isAI
      ? 'background:#f3f4f6;color:#111827;border-bottom-left-radius:4px;'
      : 'background:#9b1c1c;color:#fff;border-bottom-right-radius:4px;'}
  `;
  bubble.textContent = text;

  wrap.appendChild(avatar);
  wrap.appendChild(bubble);
  container.appendChild(wrap);
  container.scrollTop = container.scrollHeight;
  return bubble;
}

function appendTyping() {
  const container = document.getElementById('adminAiMessages');
  const wrap = document.createElement('div');
  wrap.id = 'aiTyping';
  wrap.style.cssText = 'display:flex;gap:10px;align-items:flex-start;';
  wrap.innerHTML = `
    <div style="width:30px;height:30px;border-radius:50%;flex-shrink:0;
      background:linear-gradient(135deg,#9b1c1c,#c41e1e);
      display:grid;place-items:center;font-size:13px;color:#fff;">
      <i class="fa fa-robot"></i>
    </div>
    <div style="background:#f3f4f6;border-radius:16px;border-bottom-left-radius:4px;
      padding:12px 16px;display:flex;gap:5px;align-items:center;">
      <span style="width:7px;height:7px;background:#9ca3af;border-radius:50%;
        animation:aiDot .8s infinite;animation-delay:0s"></span>
      <span style="width:7px;height:7px;background:#9ca3af;border-radius:50%;
        animation:aiDot .8s infinite;animation-delay:.2s"></span>
      <span style="width:7px;height:7px;background:#9ca3af;border-radius:50%;
        animation:aiDot .8s infinite;animation-delay:.4s"></span>
    </div>`;
  container.appendChild(wrap);
  container.scrollTop = container.scrollHeight;
  if (!document.getElementById('aiDotStyle')) {
    const s = document.createElement('style');
    s.id = 'aiDotStyle';
    s.textContent = `@keyframes aiDot{0%,60%,100%{transform:translateY(0);opacity:.4}30%{transform:translateY(-5px);opacity:1}}`;
    document.head.appendChild(s);
  }
}

async function sendAdminAI() {
  const input  = document.getElementById('adminAiInput');
  const btn    = document.getElementById('adminAiSendBtn');
  const text   = input?.value.trim();
  if (!text) return;

  // Hide quick actions after first message
  const qa = document.getElementById('aiQuickActions');
  if (qa) qa.style.display = 'none';

  input.value = '';
  input.style.height = '';
  if (btn) btn.disabled = true;

  // Show user bubble
  appendAiMessage(text, 'user');
  adminAiHistory.push({ role: 'user', content: text });

  // Show typing indicator
  appendTyping();

  try {
    const res  = await fetch('/admin/ai-chat', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
        'Accept': 'application/json',
      },
      body: JSON.stringify({ message: text, history: adminAiHistory }),
    });

    document.getElementById('aiTyping')?.remove();

    if (res.ok) {
      const data = await res.json();
      const reply = data.reply || 'Sorry, I could not process that.';
      appendAiMessage(reply, 'assistant');
      adminAiHistory.push({ role: 'assistant', content: reply });
      // Keep history to last 10 exchanges
      if (adminAiHistory.length > 20) adminAiHistory = adminAiHistory.slice(-20);
    } else {
      appendAiMessage('⚠️ Something went wrong. Please try again.', 'assistant');
    }
  } catch(e) {
    document.getElementById('aiTyping')?.remove();
    appendAiMessage('⚠️ Network error. Please check your connection.', 'assistant');
  } finally {
    if (btn) btn.disabled = false;
    input?.focus();
  }
}
</script>

<script src="{{ asset('js/admin/dashboard.js') }}"></script>
@stack('scripts')
</body>
</html>