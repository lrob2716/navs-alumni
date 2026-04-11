<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NAVS Alumni – Academic Strands</title>
  <link rel="stylesheet" href="{{ asset('css/admin/dashboard.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin/strands.css') }}">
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
      <span class="nav-badge">5</span>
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
    <a href="{{ route('strands.index') }}" class="nav-item active" data-turbo-frame="main-content">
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
      <button class="hamburger" id="hamburger">
        <span></span><span></span><span></span>
      </button>
      <nav class="breadcrumb">
        <span class="bc-home"><i class="fa fa-house"></i> Admin</span>
        <i class="fa fa-chevron-right bc-sep"></i>
        <span class="bc-current">Academic Strands</span>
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
        <h1 class="page-title">Academic Strands Overview</h1>
        <p class="page-subtitle">Manage and monitor all academic strands and their alumni.</p>
      </div>
      <button class="alm-btn-add" id="openAddModal">
        <i class="fa fa-plus"></i> Add Strand
      </button>
    </div>

    <!-- Summary Stat Cards -->
    <div class="stats-grid" style="margin-bottom:32px;">
      <div class="stat-card" style="--delay:.05s;--card-top:linear-gradient(90deg,#9b1c1c,#c8960c);--card-orb:radial-gradient(circle,rgba(155,28,28,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon ic1"><i class="fa fa-graduation-cap"></i></div>
          <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 5%</span>
        </div>
        <span class="stat-num" data-target="5">0</span>
        <span class="stat-label">Total Strands</span>
        <div class="stat-shimmer"></div>
      </div>
      <div class="stat-card" style="--delay:.12s;--card-top:linear-gradient(90deg,#c8960c,#f5c842);--card-orb:radial-gradient(circle,rgba(200,150,12,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon ic2"><i class="fa fa-users"></i></div>
          <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 12%</span>
        </div>
        <span class="stat-num" data-target="1234">0</span>
        <span class="stat-label">Total Graduates</span>
        <div class="stat-shimmer"></div>
      </div>
      <div class="stat-card" style="--delay:.19s;--card-top:linear-gradient(90deg,#2563eb,#60a5fa);--card-orb:radial-gradient(circle,rgba(37,99,235,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon" style="background:linear-gradient(135deg,rgba(37,99,235,.12),rgba(96,165,250,.06));color:#2563eb;border:1px solid rgba(37,99,235,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;"><i class="fa fa-trophy"></i></div>
          <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 1</span>
        </div>
        <span class="stat-num" data-target="342">0</span>
        <span class="stat-label">Top Strand (STEM)</span>
        <div class="stat-shimmer"></div>
      </div>
      <div class="stat-card" style="--delay:.26s;--card-top:linear-gradient(90deg,#7c3aed,#a78bfa);--card-orb:radial-gradient(circle,rgba(124,58,237,0.08),transparent 70%)">
        <div class="stat-top">
          <div class="stat-icon ic4"><i class="fa fa-chart-bar"></i></div>
          <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 8%</span>
        </div>
        <span class="stat-num" data-target="247">0</span>
        <span class="stat-label">Avg. Graduates / Strand</span>
        <div class="stat-shimmer"></div>
      </div>
    </div>

    <!-- Strand Cards Grid -->
    @php
      $strands = $strands ?? [
        ['id'=>1,'code'=>'STEM', 'name'=>'Science, Technology, Engineering, Mathematics','graduates'=>342,'icon'=>'fa-flask',        'color'=>'stem'],
        ['id'=>2,'code'=>'ABM',  'name'=>'Accountancy, Business, Management',            'graduates'=>298,'icon'=>'fa-chart-line',    'color'=>'abm'],
        ['id'=>3,'code'=>'HUMSS','name'=>'Humanities & Social Sciences',                 'graduates'=>265,'icon'=>'fa-book-open',     'color'=>'humss'],
        ['id'=>4,'code'=>'GAS',  'name'=>'General Academic Strand',                      'graduates'=>187,'icon'=>'fa-gear',          'color'=>'gas'],
        ['id'=>5,'code'=>'TVL',  'name'=>'Technical-Vocational-Livelihood',              'graduates'=>142,'icon'=>'fa-screwdriver-wrench','color'=>'tvl'],
      ];
    @endphp

    <div class="strand-grid" id="strandGrid">
      @foreach($strands as $s)
      <div class="strand-card strand-card-{{ $s['color'] }}" style="--delay:{{ 0.05 + $loop->index * 0.08 }}s"
           data-id="{{ $s['id'] }}">

        <!-- Top decoration bar -->
        <div class="strand-top-bar"></div>

        <div class="strand-card-header">
          <div class="strand-card-icon strand-icon-{{ $s['color'] }}">
            <i class="fa {{ $s['icon'] }}"></i>
          </div>
          <div class="strand-card-meta">
            <h3 class="strand-code">{{ $s['code'] }}</h3>
            <p class="strand-desc">{{ $s['name'] }}</p>
          </div>
          <div class="strand-card-menu">
            <button class="strand-menu-btn" onclick="toggleMenu({{ $s['id'] }})">
              <i class="fa fa-ellipsis-vertical"></i>
            </button>
            <div class="strand-dropdown" id="menu-{{ $s['id'] }}">
              <button class="strand-dd-item"
                onclick="openEditModal({{ $s['id'] }},'{{ $s['code'] }}','{{ addslashes($s['name']) }}','{{ $s['graduates'] }}','{{ $s['icon'] }}')">
                <i class="fa fa-pen-to-square"></i> Edit
              </button>
              <form method="POST" action="{{ route('strands.destroy', $s['id']) }}"
                onsubmit="return confirm('Delete {{ $s['code'] }} strand?')">
                @csrf @method('DELETE')
                <button type="submit" class="strand-dd-item strand-dd-delete">
                  <i class="fa fa-trash"></i> Delete
                </button>
              </form>
            </div>
          </div>
        </div>

        <div class="strand-graduates">
          <span class="strand-grad-num" data-target="{{ $s['graduates'] }}">0</span>
          <span class="strand-grad-label">Total Graduates</span>
        </div>

        <!-- Progress bar relative to max -->
        <div class="strand-progress-wrap">
          <div class="strand-progress-bar strand-bar-{{ $s['color'] }}"
               style="--bar-width:{{ round(($s['graduates'] / 342) * 100) }}%"></div>
        </div>

        <button class="strand-view-btn"
          onclick="openViewModal('{{ $s['code'] }}','{{ addslashes($s['name']) }}','{{ $s['graduates'] }}','{{ $s['color'] }}','{{ $s['icon'] }}')">
          <i class="fa fa-eye"></i> View Details
        </button>

      </div>
      @endforeach
    </div>
  </main>
  </turbo-frame>
</div>

<!-- ─── ADD / EDIT MODAL ─── -->
<div class="pr-modal-overlay" id="modalOverlay" onclick="closeModal(event)">
  <div class="pr-modal" style="max-width:480px">
    <div class="pr-modal-header">
      <h3 class="pr-modal-title" id="modalTitle">
        <i class="fa fa-graduation-cap"></i> Add Strand
      </h3>
      <button class="pr-modal-close" onclick="closeModal(null)"><i class="fa fa-xmark"></i></button>
    </div>
    <form method="POST" id="strandForm" action="{{ route('strands.store') }}">
      @csrf
      <input type="hidden" name="_method" id="formMethod" value="POST">
      <input type="hidden" name="strand_id" id="strandId">
      <div class="pr-modal-body" style="align-items:stretch;padding:24px;gap:0">

        <div class="alm-form-row" style="margin-bottom:16px">
          <div class="ann-form-group">
            <label class="ann-form-label"><span class="lbl-dot" style="background:var(--primary)"></span> Strand Code</label>
            <input type="text" name="code" id="fCode" class="ann-form-input"
              placeholder="e.g. STEM" maxlength="10" required/>
          </div>
          <div class="ann-form-group">
            <label class="ann-form-label"><span class="lbl-dot" style="background:var(--gold)"></span> Total Graduates</label>
            <input type="number" name="graduates" id="fGraduates" class="ann-form-input"
              placeholder="e.g. 342" min="0" required/>
          </div>
        </div>

        <div class="ann-form-group" style="margin-bottom:16px">
          <label class="ann-form-label"><span class="lbl-dot" style="background:#7c3aed"></span> Full Name / Description</label>
          <input type="text" name="name" id="fName" class="ann-form-input"
            placeholder="e.g. Science, Technology, Engineering, Mathematics" required/>
        </div>

        <div class="ann-form-group">
          <label class="ann-form-label"><span class="lbl-dot" style="background:#2563eb"></span> Icon (Font Awesome class)</label>
          <input type="text" name="icon" id="fIcon" class="ann-form-input"
            placeholder="e.g. fa-flask" value="fa-graduation-cap"/>
        </div>

      </div>
      <div class="pr-modal-footer">
        <button type="button" class="pr-btn pr-btn-view" style="color:var(--text)" onclick="closeModal(null)">
          <i class="fa fa-xmark"></i> Cancel
        </button>
        <button type="submit" class="alm-btn alm-btn-save">
          <i class="fa fa-floppy-disk"></i> <span id="saveBtnText">Save Strand</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ─── VIEW DETAIL MODAL ─── -->
<div class="pr-modal-overlay" id="viewOverlay" onclick="closeView(event)">
  <div class="pr-modal" style="max-width:440px">
    <div class="pr-modal-header">
      <h3 class="pr-modal-title"><i class="fa fa-graduation-cap"></i> Strand Details</h3>
      <button class="pr-modal-close" onclick="closeView(null)"><i class="fa fa-xmark"></i></button>
    </div>
    <div class="pr-modal-body" style="padding:28px 24px">
      <div class="strand-view-icon" id="vIcon"><i class="fa fa-flask"></i></div>
      <div class="pr-modal-grid" style="margin-top:20px">
        <div class="pr-modal-field">
          <span class="pr-modal-label">Strand Code</span>
          <span class="pr-modal-value" id="vCode">—</span>
        </div>
        <div class="pr-modal-field">
          <span class="pr-modal-label">Total Graduates</span>
          <span class="pr-modal-value" id="vGrads">—</span>
        </div>
        <div class="pr-modal-field" style="grid-column:1/-1">
          <span class="pr-modal-label">Full Name</span>
          <span class="pr-modal-value" id="vName">—</span>
        </div>
      </div>
    </div>
    <div class="pr-modal-footer">
      <button class="pr-btn pr-btn-view" style="color:var(--text)" onclick="closeView(null)">
        <i class="fa fa-xmark"></i> Close
      </button>
      <a href="{{ route('alumni.index') }}" class="alm-btn alm-btn-view" style="text-decoration:none">
        <i class="fa fa-users"></i> View Alumni
      </a>
    </div>
  </div>
</div>

<!-- Chat FAB -->
<button class="chat-fab">
  <i class="fa fa-comment"></i>
  <span class="chat-badge">3</span>
</button>

<script src="{{ asset('js/admin/dashboard.js') }}"></script>
<script src="{{ asset('js/admin/strands.js') }}"></script>
</body>
</html>