<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NAVS Alumni – Dashboard</title>
  <link rel="stylesheet" href="{{ asset('css/admin/dashboard.css') }}">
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
    <a href="#" class="nav-item active" data-page="dashboard">
      <span class="nav-icon"><i class="fa fa-chart-line"></i></span>
      <span class="nav-label">Dashboard</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('pending.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-clock"></i></span>
      <span class="nav-label">Pending Requests</span>
      <span class="nav-badge">5</span>
    </a>
    <a href="{{ route('announcements.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-bullhorn"></i></span>
      <span class="nav-label">Announcements</span>
    </a>

    <span class="nav-section-label">Records</span>
    <a href="{{ route('alumni.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-users"></i></span>
      <span class="nav-label">Alumni Records</span>
    </a>
    <a href="{{ route('strands.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-graduation-cap"></i></span>
      <span class="nav-label">Strands</span>
    </a>
    <a href="{{ route('yearbook.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-book"></i></span>
      <span class="nav-label">Yearbook Files</span>
    </a>

    <span class="nav-section-label">System</span>
    <a href="{{ route('settings.index') }}" class="nav-item" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-gear"></i></span>
      <span class="nav-label">Settings</span>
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
      <button class="hamburger" id="hamburger">
        <span></span><span></span><span></span>
      </button>
      <nav class="breadcrumb">
        <span class="bc-home"><i class="fa fa-house"></i> Admin</span>
        <i class="fa fa-chevron-right bc-sep"></i>
        <span class="bc-current" id="bcCurrent">Dashboard</span>
      </nav>
    </div>
    <div class="topbar-center">
      <div class="search-bar">
        <i class="fa fa-magnifying-glass"></i>
        <input type="text" placeholder="Search alumni, records, files…" />
      </div>
    </div>
    <div class="topbar-right">
      <button class="icon-btn" id="themeToggle" title="Toggle dark mode">
        <i class="fa fa-moon" id="themeIcon"></i>
      </button>
      <button class="icon-btn notif-btn" title="Notifications">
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
        <h1 class="page-title">Dashboard Overview</h1>
        <p class="page-subtitle">Welcome back, Admin — here's what's happening today.</p>
      </div>
      <span class="page-date" id="pageDate"></span>
    </div>

    <!-- Stat Cards -->
    <div class="stats-grid">

      <div class="stat-card" style="--delay:.05s; --card-top:linear-gradient(90deg,#9b1c1c,#c8960c); --card-orb:radial-gradient(circle,rgba(155,28,28,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon ic1"><i class="fa fa-users"></i></div>
          <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 12%</span>
        </div>
        <span class="stat-num" data-target="1234">0</span>
        <span class="stat-label">Total Alumni</span>
        <div class="stat-shimmer"></div>
      </div>

      <div class="stat-card" style="--delay:.12s; --card-top:linear-gradient(90deg,#c8960c,#f5c842); --card-orb:radial-gradient(circle,rgba(200,150,12,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon ic2"><i class="fa fa-graduation-cap"></i></div>
          <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 2%</span>
        </div>
        <span class="stat-num" data-target="5">0</span>
        <span class="stat-label">Active Strands</span>
        <div class="stat-shimmer"></div>
      </div>

      <div class="stat-card" style="--delay:.19s; --card-top:linear-gradient(90deg,#d97706,#fbbf24); --card-orb:radial-gradient(circle,rgba(217,119,6,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon ic3"><i class="fa fa-clock"></i></div>
          <span class="stat-trend trend-down"><i class="fa fa-arrow-down"></i> 1</span>
        </div>
        <span class="stat-num" data-target="3">0</span>
        <span class="stat-label">Pending Requests</span>
        <div class="stat-shimmer"></div>
      </div>

      <div class="stat-card" style="--delay:.26s; --card-top:linear-gradient(90deg,#7c3aed,#a78bfa); --card-orb:radial-gradient(circle,rgba(124,58,237,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon ic4"><i class="fa fa-book"></i></div>
          <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 3</span>
        </div>
        <span class="stat-num" data-target="12">0</span>
        <span class="stat-label">Yearbook Files</span>
        <div class="stat-shimmer"></div>
      </div>

    </div>

    <!-- Recent Activities -->
    <div class="panel" style="--delay:.34s">
      <div class="panel-header">
        <h2 class="panel-title"><i class="fa fa-bolt"></i> Recent Activities</h2>
        <span class="panel-badge">5 entries</span>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Activity</th>
              <th>User</th>
              <th>Date</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>New Alumni Registration</td>
              <td>Jamaica Mae Ventura</td>
              <td>Jan 15, 2024 2:30 PM</td>
              <td><span class="badge badge-success">Completed</span></td>
            </tr>
            <tr>
              <td>Announcement Posted</td>
              <td>Riza Mae Pedro</td>
              <td>Jan 15, 2024 10:00 AM</td>
              <td><span class="badge badge-info">Published</span></td>
            </tr>
            <tr>
              <td>Yearbook Upload</td>
              <td>Kissya Estelloso</td>
              <td>Jan 14, 2024 4:15 PM</td>
              <td><span class="badge badge-success">Completed</span></td>
            </tr>
            <tr>
              <td>Alumni Profile Updated</td>
              <td>Abegail Barrientos</td>
              <td>Jan 13, 2024 3:20 PM</td>
              <td><span class="badge badge-success">Completed</span></td>
            </tr>
            <tr>
              <td>Document Submission</td>
              <td>Everlie Narciso</td>
              <td>Jan 12, 2024 11:45 AM</td>
              <td><span class="badge badge-success">Completed</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </main>
  </turbo-frame>
</div>

<!-- Chat FAB -->
<button class="chat-fab" id="chatFab">
  <i class="fa fa-comment"></i>
  <span class="chat-badge">3</span>
</button>

<script src="{{ asset('js/admin/dashboard.js') }}"></script>
</body>
</html>