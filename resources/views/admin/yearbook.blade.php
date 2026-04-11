<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NAVS Alumni – Yearbook Files</title>
  <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
  <link rel="stylesheet" href="{{ asset('css/yearbook.css') }}">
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
    <a href="{{ route('yearbook.index') }}" class="nav-item active" data-turbo-frame="main-content">
      <span class="nav-icon"><i class="fa fa-book"></i></span>
      <span class="nav-label">Yearbook Files</span>
      <span class="nav-indicator"></span>
    </a>
    <span class="nav-section-label">System</span>
    <a href="{{ route('settings.index') }}" class="nav-item" data-turbo-frame="main-content">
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
        <span class="bc-current">Yearbook Files</span>
      </nav>
    </div>
    <div class="topbar-center">
      <div class="search-bar">
        <i class="fa fa-magnifying-glass"></i>
        <input type="text" id="yearbookSearch" placeholder="Search yearbook files…"/>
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

    <!-- Page Header -->
    <div class="page-header">
      <div class="page-title-wrap">
        <h1 class="page-title">Yearbook Files</h1>
        <p class="page-subtitle">Upload, manage, and download digital yearbooks for each batch.</p>
      </div>
    </div>

    <!-- Stat Cards -->
    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:28px;">
      <div class="stat-card" style="--delay:.05s;--card-top:linear-gradient(90deg,#9b1c1c,#c8960c);--card-orb:radial-gradient(circle,rgba(155,28,28,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon ic1"><i class="fa fa-book"></i></div>
          <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 1</span>
        </div>
        <span class="stat-num" data-target="{{ $totalFiles ?? 4 }}">0</span>
        <span class="stat-label">Total Yearbooks</span>
        <div class="stat-shimmer"></div>
      </div>
      <div class="stat-card" style="--delay:.12s;--card-top:linear-gradient(90deg,#2563eb,#60a5fa);--card-orb:radial-gradient(circle,rgba(37,99,235,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon" style="background:linear-gradient(135deg,rgba(37,99,235,.12),rgba(96,165,250,.06));color:#2563eb;border:1px solid rgba(37,99,235,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;"><i class="fa fa-hard-drive"></i></div>
          <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 5%</span>
        </div>
        <span class="stat-num" data-target="{{ $totalSizeMB ?? 44 }}">0</span>
        <span class="stat-label">Total Size (MB)</span>
        <div class="stat-shimmer"></div>
      </div>
      <div class="stat-card" style="--delay:.19s;--card-top:linear-gradient(90deg,#16a34a,#4ade80);--card-orb:radial-gradient(circle,rgba(22,163,74,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon" style="background:linear-gradient(135deg,rgba(22,163,74,.12),rgba(74,222,128,.06));color:#16a34a;border:1px solid rgba(22,163,74,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;"><i class="fa fa-calendar"></i></div>
          <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 1</span>
        </div>
        <span class="stat-num" data-target="{{ $latestBatch ?? 2023 }}">0</span>
        <span class="stat-label">Latest Batch</span>
        <div class="stat-shimmer"></div>
      </div>
      <div class="stat-card" style="--delay:.26s;--card-top:linear-gradient(90deg,#7c3aed,#a78bfa);--card-orb:radial-gradient(circle,rgba(124,58,237,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon ic4"><i class="fa fa-download"></i></div>
          <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 8%</span>
        </div>
        <span class="stat-num" data-target="{{ $totalDownloads ?? 128 }}">0</span>
        <span class="stat-label">Total Downloads</span>
        <div class="stat-shimmer"></div>
      </div>
    </div>

    <!-- Upload Zone -->
    <div class="panel" style="--delay:.28s;margin-bottom:28px;">
      <div class="panel-header">
        <h2 class="panel-title"><i class="fa fa-cloud-arrow-up"></i> Upload Yearbook</h2>
      </div>
      <div class="yb-upload-zone" id="uploadZone">
        <div class="yb-upload-icon">
          <i class="fa fa-cloud-arrow-up"></i>
        </div>
        <p class="yb-upload-title">Upload Yearbook File</p>
        <p class="yb-upload-sub">Click to browse or drag and drop PDF files</p>
        <form method="POST" action="{{ route('yearbook.store') }}" enctype="multipart/form-data" id="uploadForm" data-turbo="false">
          @csrf
          <input type="file" name="yearbook_file" id="fileInput" accept=".pdf" style="display:none"/>
          <input type="number" name="batch_year" id="batchYear" placeholder="Batch Year e.g. 2024"
            class="yb-year-input" min="1990" max="2099"/>
          <button type="button" class="yb-browse-btn" onclick="document.getElementById('fileInput').click()">
            <i class="fa fa-folder-open"></i> Browse File
          </button>
          <div class="yb-selected-file" id="selectedFile" style="display:none">
            <i class="fa fa-file-pdf"></i>
            <span id="selectedFileName">No file chosen</span>
            <button type="submit" class="yb-upload-btn">
              <i class="fa fa-cloud-arrow-up"></i> Upload
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Yearbook Cards -->
    <div class="panel" style="--delay:.34s">
      <div class="panel-header">
        <h2 class="panel-title"><i class="fa fa-book-open"></i> Yearbook Library</h2>
        <span class="panel-badge" id="ybCount">{{ count($yearbooks ?? []) }} files</span>
      </div>
      <div class="yb-grid" id="ybGrid">

        @php
          $yearbooks = $yearbooks ?? [
            ['id'=>1,'title'=>'Yearbook 2023','batch'=>'Batch 2023','size'=>'12.5 MB','file'=>'yearbook_2023.pdf','color'=>'yb-pink'],
            ['id'=>2,'title'=>'Yearbook 2022','batch'=>'Batch 2022','size'=>'11.8 MB','file'=>'yearbook_2022.pdf','color'=>'yb-green'],
            ['id'=>3,'title'=>'Yearbook 2021','batch'=>'Batch 2021','size'=>'10.2 MB','file'=>'yearbook_2021.pdf','color'=>'yb-blue'],
            ['id'=>4,'title'=>'Yearbook 2020','batch'=>'Batch 2020','size'=>'9.7 MB', 'file'=>'yearbook_2020.pdf','color'=>'yb-orange'],
          ];
        @endphp

        @foreach($yearbooks as $yb)
        <div class="yb-card {{ $yb['color'] }}" data-title="{{ strtolower($yb['title']) }}">
          <div class="yb-card-cover">
            <i class="fa fa-book-open yb-cover-icon"></i>
            <div class="yb-cover-shine"></div>
          </div>
          <div class="yb-card-body">
            <h3 class="yb-card-title">{{ $yb['title'] }}</h3>
            <p class="yb-card-meta">{{ $yb['batch'] }} &bull; {{ $yb['size'] }}</p>
            <div class="yb-card-actions">
              <a href="{{ route('yearbook.download', $yb['id']) }}" class="yb-btn yb-btn-download">
                <i class="fa fa-download"></i> Download
              </a>
              <form method="POST" action="{{ route('yearbook.destroy', $yb['id']) }}"
                onsubmit="return confirm('Delete {{ $yb['title'] }}?')" style="display:inline">
                @csrf @method('DELETE')
                <button type="submit" class="yb-btn yb-btn-delete">
                  <i class="fa fa-trash"></i>
                </button>
              </form>
            </div>
          </div>
        </div>
        @endforeach

      </div>

      <!-- Empty state -->
      <div class="pr-empty" id="ybEmpty" style="display:none;">
        <i class="fa fa-book"></i>
        <p>No yearbook files found.</p>
      </div>
    </div>
  </main>
  </turbo-frame>
</div>

<!-- Chat FAB -->
<button class="chat-fab">
  <i class="fa fa-comment"></i>
  <span class="chat-badge">3</span>
</button>

<script src="{{ asset('js/dashboard.js') }}"></script>
<script src="{{ asset('js/yearbook.js') }}"></script>
</body>
</html>