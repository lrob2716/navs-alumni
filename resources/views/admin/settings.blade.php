<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NAVS Alumni – System Settings</title>
  <link rel="stylesheet" href="{{ asset('css/admin/dashboard.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin/settings.css') }}">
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
      <span class="nav-badge">{{ $pendingCount ?? 5 }}</span>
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
    <a href="{{ route('settings.index') }}" class="nav-item active" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-gear"></i></span>
      <span class="nav-label">Settings</span>
      <span class="nav-indicator"></span>
    </a>
  </nav>
  <div class="sidebar-footer">
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="btn-logout">
        <i class="fa fa-right-from-bracket"></i>
        <span>Logout</span>
      </button>
    </form>
  </div>
</aside>

<!-- ─── MAIN ─── -->
<div class="main-wrap">

  <!-- Topbar -->
  <header class="topbar" data-turbo-permanent="">
    <div class="topbar-left">
      <button class="hamburger" id="hamburger"><span></span><span></span><span></span></button>
      <nav class="breadcrumb">
        <span class="bc-home"><i class="fa fa-house"></i> Admin</span>
        <i class="fa fa-chevron-right bc-sep"></i>
        <span class="bc-current">System Settings</span>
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
      <button class="icon-btn" title="Notifications">
        <i class="fa fa-bell"></i>
        <span class="notif-dot">3</span>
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

  <!-- Content -->
<turbo-frame id="main-content">
  <main class="content">

    <div class="page-header">
      <div class="page-title-wrap">
        <h1 class="page-title">System Settings</h1>
        <p class="page-subtitle">Configure system preferences and account security.</p>
      </div>
    </div>

    @if(session('success'))
      <div class="set-alert set-alert-success">
        <i class="fa fa-circle-check"></i> {{ session('success') }}
      </div>
    @endif
    @if(session('error'))
      <div class="set-alert set-alert-error">
        <i class="fa fa-circle-exclamation"></i> {{ session('error') }}
      </div>
    @endif

    <form method="POST" action="{{ route('settings.update') }}" id="settingsForm">
      @csrf @method('PUT')

      <!-- ── Settings Tabs ── -->
      <div class="set-tabs">
        <button type="button" class="set-tab active" data-tab="general">
          <i class="fa fa-sliders"></i> General
        </button>
        <button type="button" class="set-tab" data-tab="notifications">
          <i class="fa fa-bell"></i> Notifications
        </button>
        <button type="button" class="set-tab" data-tab="security">
          <i class="fa fa-shield-halved"></i> Security
        </button>
      </div>

      <!-- ── GENERAL TAB ── -->
      <div class="set-section active" id="tab-general">
        <div class="panel" style="--delay:.10s">
          <div class="panel-header">
            <h2 class="panel-title"><i class="fa fa-sliders"></i> System Settings</h2>
          </div>
          <div class="set-body">
            <div class="set-row">
              <div class="set-group">
                <label class="set-label">School Name</label>
                <input type="text" name="school_name" class="set-input"
                  value="{{ old('school_name', $settings['school_name'] ?? 'Northern Antique Vocational School') }}"
                  placeholder="Enter school name"/>
              </div>
              <div class="set-group">
                <label class="set-label">System Name</label>
                <input type="text" name="system_name" class="set-input"
                  value="{{ old('system_name', $settings['system_name'] ?? 'NAVS Alumni System') }}"
                  placeholder="Enter system name"/>
              </div>
            </div>
            <div class="set-row">
              <div class="set-group">
                <label class="set-label">Admin Email</label>
                <input type="email" name="admin_email" class="set-input"
                  value="{{ old('admin_email', $settings['admin_email'] ?? 'admin@navs.edu.ph') }}"
                  placeholder="Enter admin email"/>
              </div>
              <div class="set-group">
                <label class="set-label">Contact Number</label>
                <input type="text" name="contact_number" class="set-input"
                  value="{{ old('contact_number', $settings['contact_number'] ?? '') }}"
                  placeholder="+63 XXX XXX XXXX"/>
              </div>
            </div>
            <div class="set-group">
              <label class="set-label">School Address</label>
              <textarea name="school_address" class="set-input set-textarea"
                placeholder="Enter school address">{{ old('school_address', $settings['school_address'] ?? '') }}</textarea>
            </div>
          </div>
        </div>
      </div>

      <!-- ── NOTIFICATIONS TAB ── -->
      <div class="set-section" id="tab-notifications">
        <div class="panel" style="--delay:.10s">
          <div class="panel-header">
            <h2 class="panel-title"><i class="fa fa-bell"></i> Email Notifications</h2>
          </div>
          <div class="set-body">
            <p class="set-desc">Choose which events trigger an email notification to the admin.</p>
            <div class="set-checks">
              <label class="set-check-label">
                <input type="checkbox" name="notif_new_alumni" value="1"
                  class="set-checkbox"
                  {{ ($settings['notif_new_alumni'] ?? true) ? 'checked' : '' }}/>
                <span class="set-check-custom"></span>
                <div class="set-check-text">
                  <span class="set-check-title">New Alumni Registration</span>
                  <span class="set-check-sub">Send email when a new alumni registers</span>
                </div>
              </label>
              <label class="set-check-label">
                <input type="checkbox" name="notif_pending" value="1"
                  class="set-checkbox"
                  {{ ($settings['notif_pending'] ?? true) ? 'checked' : '' }}/>
                <span class="set-check-custom"></span>
                <div class="set-check-text">
                  <span class="set-check-title">Pending Approvals</span>
                  <span class="set-check-sub">Send email for pending alumni approvals</span>
                </div>
              </label>
              <label class="set-check-label">
                <input type="checkbox" name="notif_weekly" value="1"
                  class="set-checkbox"
                  {{ ($settings['notif_weekly'] ?? false) ? 'checked' : '' }}/>
                <span class="set-check-custom"></span>
                <div class="set-check-text">
                  <span class="set-check-title">Weekly Activity Summary</span>
                  <span class="set-check-sub">Receive a weekly digest of system activity</span>
                </div>
              </label>
            </div>
          </div>
        </div>
      </div>

      <!-- ── SECURITY TAB ── -->
      <div class="set-section" id="tab-security">
        <div class="panel" style="--delay:.10s">
          <div class="panel-header">
            <h2 class="panel-title"><i class="fa fa-shield-halved"></i> Account Security</h2>
          </div>
          <div class="set-body">
            <p class="set-desc">Change your admin password. Leave blank to keep the current password.</p>
            <div class="set-row">
              <div class="set-group">
                <label class="set-label">Current Password</label>
                <div class="set-pass-wrap">
                  <input type="password" name="current_password" id="curPass"
                    class="set-input" placeholder="Enter current password"/>
                  <button type="button" class="set-eye" onclick="togglePass('curPass','eyeCur')">
                    <i class="fa fa-eye" id="eyeCur"></i>
                  </button>
                </div>
              </div>
              <div class="set-group">
                <label class="set-label">New Password</label>
                <div class="set-pass-wrap">
                  <input type="password" name="new_password" id="newPass"
                    class="set-input" placeholder="Enter new password"/>
                  <button type="button" class="set-eye" onclick="togglePass('newPass','eyeNew')">
                    <i class="fa fa-eye" id="eyeNew"></i>
                  </button>
                </div>
              </div>
            </div>
            <div class="set-group" style="max-width:calc(50% - 8px)">
              <label class="set-label">Confirm New Password</label>
              <div class="set-pass-wrap">
                <input type="password" name="new_password_confirmation" id="confPass"
                  class="set-input" placeholder="Confirm new password"/>
                <button type="button" class="set-eye" onclick="togglePass('confPass','eyeConf')">
                  <i class="fa fa-eye" id="eyeConf"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ── Form Footer ── -->
      <div class="set-footer">
        <button type="button" class="set-btn set-btn-cancel" onclick="window.location.reload()">
          <i class="fa fa-xmark"></i> Cancel
        </button>
        <button type="submit" class="set-btn set-btn-save">
          <i class="fa fa-floppy-disk"></i> Save Changes
        </button>
      </div>

    </form>
  </turbo-frame>
  </main>
</div>

<!-- Chat FAB -->
<button class="chat-fab">
  <i class="fa fa-comment"></i>
  <span class="chat-badge">3</span>
</button>

<script src="{{ asset('js/admin/dashboard.js') }}"></script>
<script src="{{ asset('js/admin/settings.js') }}"></script>
</body>
</html>