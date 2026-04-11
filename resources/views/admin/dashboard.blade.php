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

<!-- SIDEBAR -->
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
    <a href="{{ route('dashboard') }}" class="nav-item active">
      <span class="nav-icon"><i class="fa fa-chart-line"></i></span>
      <span class="nav-label">Dashboard</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('pending.index') }}" class="nav-item">
      <span class="nav-icon"><i class="fa fa-clock"></i></span>
      <span class="nav-label">Pending Requests</span>
      <span class="nav-badge">{{ $pendingCount ?? 0 }}</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('announcements.index') }}" class="nav-item">
      <span class="nav-icon"><i class="fa fa-bullhorn"></i></span>
      <span class="nav-label">Announcements</span>
      <span class="nav-indicator"></span>
    </a>

    <span class="nav-section-label">Records</span>
    <a href="{{ route('alumni.index') }}" class="nav-item">
      <span class="nav-icon"><i class="fa fa-users"></i></span>
      <span class="nav-label">Alumni Records</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('strands.index') }}" class="nav-item">
      <span class="nav-icon"><i class="fa fa-graduation-cap"></i></span>
      <span class="nav-label">Strands</span>
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('yearbook.index') }}" class="nav-item">
      <span class="nav-icon"><i class="fa fa-book"></i></span>
      <span class="nav-label">Yearbook Files</span>
      <span class="nav-indicator"></span>
    </a>

    <span class="nav-section-label">System</span>
    <a href="{{ route('admin.chat.index') }}" class="nav-item">
      <span class="nav-icon"><i class="fa fa-comments"></i></span>
      <span class="nav-label">Messages</span>
      @if(($chatUnread ?? 0) > 0)
        <span class="nav-badge">{{ $chatUnread }}</span>
      @endif
      <span class="nav-indicator"></span>
    </a>
    <a href="{{ route('settings.index') }}" class="nav-item">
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

<!-- MAIN -->
<div class="main-wrap">

  <header class="topbar">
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

    <div class="page-header">
      <div class="page-title-wrap">
        <h1 class="page-title">Dashboard Overview</h1>
        <p class="page-subtitle">Welcome back, Admin — here's what's happening today.</p>
      </div>
      <span class="page-date" id="pageDate"></span>
    </div>

    <!-- Stat Cards -->
    <div class="stats-grid">

      <div class="stat-card" style="--delay:.05s;--card-top:linear-gradient(90deg,#9b1c1c,#c8960c);--card-orb:radial-gradient(circle,rgba(155,28,28,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon ic1"><i class="fa fa-users"></i></div>
          <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 12%</span>
        </div>
        <span class="stat-num" data-target="{{ $totalAlumni ?? 0 }}">0</span>
        <span class="stat-label">Total Alumni</span>
        <div class="stat-shimmer"></div>
      </div>

      <div class="stat-card" style="--delay:.12s;--card-top:linear-gradient(90deg,#c8960c,#f5c842);--card-orb:radial-gradient(circle,rgba(200,150,12,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon ic2"><i class="fa fa-graduation-cap"></i></div>
          <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 2%</span>
        </div>
        <span class="stat-num" data-target="{{ $totalStrands ?? 0 }}">0</span>
        <span class="stat-label">Active Strands</span>
        <div class="stat-shimmer"></div>
      </div>

      <div class="stat-card" style="--delay:.19s;--card-top:linear-gradient(90deg,#d97706,#fbbf24);--card-orb:radial-gradient(circle,rgba(217,119,6,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon ic3"><i class="fa fa-clock"></i></div>
          <span class="stat-trend trend-down"><i class="fa fa-arrow-down"></i> 1</span>
        </div>
        <span class="stat-num" data-target="{{ $pendingCount ?? 0 }}">0</span>
        <span class="stat-label">Pending Requests</span>
        <div class="stat-shimmer"></div>
      </div>

      <div class="stat-card" style="--delay:.26s;--card-top:linear-gradient(90deg,#7c3aed,#a78bfa);--card-orb:radial-gradient(circle,rgba(124,58,237,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon ic4"><i class="fa fa-book"></i></div>
          <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 3</span>
        </div>
        <span class="stat-num" data-target="{{ $totalYearbooks ?? 0 }}">0</span>
        <span class="stat-label">Yearbook Files</span>
        <div class="stat-shimmer"></div>
      </div>

    </div>

    <!-- Recent Activities -->
    <div class="panel" style="--delay:.34s">
      <div class="panel-header">
        <h2 class="panel-title"><i class="fa fa-bolt"></i> Recent Activities</h2>
        <span class="panel-badge">{{ count($recentActivities ?? []) }} entries</span>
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
            @forelse($recentActivities ?? [] as $activity)
            <tr>
              <td>{{ $activity['activity'] }}</td>
              <td>{{ $activity['user'] }}</td>
              <td>{{ $activity['date'] }}</td>
              <td>
                @if($activity['status'] === 'Completed')
                  <span class="badge badge-success">Completed</span>
                @elseif($activity['status'] === 'Rejected')
                  <span class="badge" style="background:rgba(220,38,38,.10);color:#dc2626;border:1px solid rgba(220,38,38,.20)">Rejected</span>
                @else
                  <span class="badge badge-warn">Pending</span>
                @endif
              </td>
            </tr>
            @empty
            <tr>
              <td colspan="4" style="text-align:center;padding:40px;color:var(--muted)">No recent activities.</td>
            </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

  </main>
</div>

<!-- Chat FAB -->
<a href="{{ route('admin.chat.index') }}" class="chat-fab" id="chatFab" style="text-decoration:none;">
  <i class="fa fa-comment"></i>
  @if(($chatUnread ?? 0) > 0)
    <span class="chat-badge">{{ $chatUnread }}</span>
  @endif
</a>

<script src="{{ asset('js/admin/dashboard.js') }}"></script>
</body>
</html>