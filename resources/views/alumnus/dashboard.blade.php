<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="stylesheet" href="{{ asset('css/alumnus/dashboard.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <script type="module" src="https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.4/dist/turbo.es2017.esm.js"></script>
</head>
<body>

<!-- ─── TOPBAR ─── -->
<header class="al-topbar" data-turbo-permanent>
  <div class="al-topbar-brand">
    <div class="al-brand-logo">
      <img src="{{ asset('images/navslogo.png') }}" alt="NAVS Logo"/>
    </div>
    <div class="al-brand-text">
      <span class="al-brand-title">NAVS Alumni System</span>
      <span class="al-brand-sub">Northern Antique Vocational School</span>
    </div>
  </div>
  <p class="al-topbar-tagline">
    Welcome to your alumni portal. Stay connected, access your yearbooks, and keep up with the latest news.
  </p>
</header>

<!-- ─── HERO / PROFILE CARD ─── -->
<section class="al-hero">
  <div class="al-hero-inner">
    <div class="al-profile-row">
      <div class="al-profile-avatar" id="heroAvatar">
        @if($profile?->photo_url)
          <img src="{{ $profile->photo_url }}" alt="Profile Photo"/>
        @else
          <i class="fa fa-user"></i>
        @endif
      </div>
      <div class="al-profile-info">
        <h1 class="al-profile-name">{{ $alumni->name ?? 'Guest Alumni' }}</h1>
        <div class="al-profile-meta">
          <span><i class="fa fa-graduation-cap"></i> {{ $alumni->strand ?? '—' }} Graduate</span>
          <span><i class="fa fa-calendar"></i> Class of {{ $alumni->year_graduated ?? '—' }}</span>
          <span><i class="fa fa-envelope"></i> {{ $alumni->email ?? '—' }}</span>
        </div>
      </div>
    </div>
    <div class="al-stats-row">
      <div class="al-stat-box">
        <span class="al-stat-icon">🎓</span>
        <span class="al-stat-val">{{ $alumni->year_graduated ?? '—' }}</span>
        <span class="al-stat-lbl">GRADUATION YEAR</span>
      </div>
      <div class="al-stat-box">
        <span class="al-stat-icon">📚</span>
        <span class="al-stat-val">{{ $alumni->strand ?? '—' }}</span>
        <span class="al-stat-lbl">STRAND</span>
      </div>
      <div class="al-stat-box">
        <span class="al-stat-icon">📖</span>
        <span class="al-stat-val">{{ $yearbookCount ?? 0 }}</span>
        <span class="al-stat-lbl">YEARBOOK AVAILABLE</span>
      </div>
    </div>
  </div>
</section>

<!-- ─── TABS NAV ─── -->
<nav class="al-tabs-nav">
  <div class="al-tabs-inner">
    <button class="al-tab active" data-tab="announcements">
      <i class="fa fa-bullhorn"></i> Announcements
    </button>
    <button class="al-tab" data-tab="yearbooks">
      <i class="fa fa-book-open"></i> My Yearbooks
    </button>
    <button class="al-tab" data-tab="profile">
      <i class="fa fa-circle-user"></i> Profile
    </button>
  </div>
</nav>

<!-- ─── MAIN CONTENT ─── -->
<main class="al-main">

  <!-- ══ ANNOUNCEMENTS TAB ══ -->
  <div class="al-tab-content active" id="tab-announcements">
    @php
      $catColors = [
        'EVENT'=>'#9b1c1c','ACTIVITY'=>'#16a34a','UPDATE'=>'#d97706',
        'WORKSHOP'=>'#7c3aed','NOTICE'=>'#2563eb','NEWSLETTER'=>'#0891b2'
      ];
    @endphp
    @forelse($announcements as $ann)
    <div class="al-ann-card">
      <div class="al-ann-top">
        <div class="al-ann-title-wrap">
          <h3 class="al-ann-title">{{ $ann['title'] }}</h3>
          <p class="al-ann-date">Posted on {{ $ann['date'] }}</p>
        </div>
        <span class="al-ann-badge"
          style="background:{{ $catColors[strtoupper($ann['category'])] ?? '#9b1c1c' }}">
          {{ strtoupper($ann['category']) }}
        </span>
      </div>
      <p class="al-ann-body">{{ $ann['content'] }}</p>
    </div>
    @empty
    <div class="al-empty">
      <i class="fa fa-bullhorn"></i>
      <p>No announcements yet.</p>
    </div>
    @endforelse
  </div>

  <!-- ══ MY YEARBOOKS TAB ══ -->
  <div class="al-tab-content" id="tab-yearbooks">
    @forelse($yearbooks as $yb)
    <div class="al-yb-card">
      <div class="al-yb-cover">
        <div class="al-yb-book-icon">📕</div>
        <div class="al-yb-year">{{ $yb['batch_year'] }}</div>
        <div class="al-yb-label">{{ $yb['title'] }}</div>
        @if($yb['is_my_batch'])
          <div class="al-yb-yours">
            Class of {{ $yb['batch_year'] }} ✨ Your Graduation Year
          </div>
        @endif
        <div class="al-yb-actions">
          <button class="al-yb-btn al-yb-btn-view"
            onclick="openYearbookModal({{ $yb['id'] }}, {{ $yb['batch_year'] }})">
            <i class="fa fa-eye"></i> VIEW
          </button>
          <a href="{{ route('alumnus.yearbook.download', $yb['id']) }}"
             class="al-yb-btn al-yb-btn-dl">
            <i class="fa fa-download"></i> DOWNLOAD
          </a>
        </div>
      </div>
    </div>
    @empty
    <div class="al-empty">
      <i class="fa fa-book"></i>
      <p>No yearbooks available yet.</p>
    </div>
    @endforelse
  </div>

  <!-- ══ PROFILE TAB ══ -->
  <div class="al-tab-content" id="tab-profile">

    @if(session('success'))
      <div class="al-flash al-flash-success">
        <i class="fa fa-circle-check"></i> {{ session('success') }}
      </div>
    @endif
    @if(session('error'))
      <div class="al-flash al-flash-error">
        <i class="fa fa-circle-exclamation"></i> {{ session('error') }}
      </div>
    @endif

    <!-- Profile Completion -->
    @php
      $checks = [
        'Basic Information'   => !empty($profile?->first_name) && !empty($profile?->last_name),
        'Education Details'   => !empty($alumni?->strand) && !empty($alumni?->year_graduated),
        'Contact Information' => !empty($profile?->mobile),
        'Career Information'  => !empty($profile?->employment_status),
      ];
      $pct = count(array_filter($checks)) > 0
        ? round((count(array_filter($checks)) / count($checks)) * 100)
        : 0;
    @endphp
    <div class="al-completion-card">
      <div class="al-completion-header">
        <span class="al-completion-icon">📊</span>
        <span class="al-completion-title">Profile Completion</span>
      </div>
      <div class="al-progress-bar-wrap">
        <div class="al-progress-bar" style="width:{{ $pct }}%"></div>
      </div>
      <p class="al-progress-pct">{{ $pct }}% Complete</p>
      <ul class="al-completion-checks">
        @foreach($checks as $label => $done)
        <li class="{{ $done ? 'done' : '' }}">
          @if($done)
            <i class="fa fa-circle-check"></i>
          @else
            <i class="fa fa-circle"></i>
          @endif
          {{ $label }}
        </li>
        @endforeach
      </ul>
    </div>

    <!-- Profile Form -->
    <form method="POST" action="{{ route('alumnus.profile.update') }}" data-turbo="false"
          id="profileForm" enctype="multipart/form-data">
      @csrf @method('PUT')

      <!-- ── PERSONAL INFORMATION ── -->
      <div class="al-form-section">
        <div class="al-form-section-header">
          <span class="al-section-icon"><i class="fa fa-circle-user" style="color:#9b1c1c"></i></span>
          <span class="al-section-label">PERSONAL INFORMATION</span>
        </div>

        <!-- Photo Upload -->
        <div style="display:flex;flex-direction:column;align-items:center;padding:20px 16px 8px;gap:12px">
          <div class="al-avatar-preview" id="alAvatarPreview">
            @if($profile?->photo_url)
              <img src="{{ $profile->photo_url }}" alt="Profile Photo"/>
            @else
              <i class="fa fa-user"></i>
            @endif
          </div>
          <div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center">
            <label class="al-photo-btn" for="alPhotoInput">
              <i class="fa fa-camera"></i> Change Photo
              <input type="file" name="photo" id="alPhotoInput"
                     accept="image/jpeg,image/png,image/webp" style="display:none"/>
            </label>
            <button type="button" class="al-photo-remove" id="alPhotoRemove"
              style="{{ $profile?->photo ? '' : 'display:none' }}"
              onclick="alRemovePhoto()">
              <i class="fa fa-trash"></i> Remove
            </button>
          </div>
          <p style="font-size:11px;color:rgba(255,255,255,0.35);text-align:center">
            JPG, PNG or WebP · Max 2 MB
          </p>
          <input type="hidden" name="remove_photo" id="alRemovePhotoFlag" value="0"/>
        </div>

        <div class="al-form-grid-2">
          <div class="al-form-group">
            <label class="al-form-label">FIRST NAME</label>
            <input type="text" name="first_name" class="al-form-input"
              value="{{ old('first_name', $profile?->first_name ?? '') }}"
              placeholder="First name"/>
          </div>
          <div class="al-form-group">
            <label class="al-form-label">LAST NAME</label>
            <input type="text" name="last_name" class="al-form-input"
              value="{{ old('last_name', $profile?->last_name ?? '') }}"
              placeholder="Last name"/>
          </div>
        </div>
        <div class="al-form-grid-2">
          <div class="al-form-group">
            <label class="al-form-label">DATE OF BIRTH</label>
            <input type="date" name="date_of_birth" class="al-form-input"
              value="{{ old('date_of_birth', $profile?->date_of_birth ?? '') }}"/>
          </div>
          <div class="al-form-group">
            <label class="al-form-label">GENDER</label>
            <select name="gender" class="al-form-input">
              @foreach(['Male','Female','Prefer not to say'] as $g)
              <option value="{{ $g }}"
                {{ ($profile?->gender ?? '') === $g ? 'selected' : '' }}>{{ $g }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <!-- spacer -->
        <div style="height:8px"></div>
      </div>

      <!-- ── EDUCATION DETAILS ── -->
      <div class="al-form-section">
        <div class="al-form-section-header">
          <span class="al-section-icon"><i class="fa fa-graduation-cap" style="color:#9b1c1c"></i></span>
          <span class="al-section-label">EDUCATION DETAILS</span>
        </div>
        <div class="al-form-grid-2">
          <div class="al-form-group">
            <label class="al-form-label">STRAND</label>
            <select name="strand" class="al-form-input">
              @foreach(['STEM','ABM','HUMSS','GAS','TVL'] as $s)
              <option value="{{ $s }}"
                {{ ($profile?->strand ?? $alumni?->strand ?? '') === $s ? 'selected' : '' }}>
                {{ $s }}
              </option>
              @endforeach
            </select>
          </div>
          <div class="al-form-group">
            <label class="al-form-label">YEAR GRADUATED</label>
            <input type="number" name="year_graduated" class="al-form-input"
              value="{{ old('year_graduated', $profile?->year_graduated ?? $alumni?->year_graduated ?? '') }}"
              placeholder="e.g. 2023" min="1990" max="2099"/>
          </div>
        </div>
        <div class="al-form-group" style="padding:0 16px 16px">
          <label class="al-form-label">STUDENT ID NUMBER</label>
          <input type="text" name="student_id" class="al-form-input"
            value="{{ old('student_id', $profile?->student_id ?? '') }}"
            placeholder="e.g. 2023-ABM-1234"/>
        </div>
      </div>

      <!-- ── CONTACT INFORMATION ── -->
      <div class="al-form-section">
        <div class="al-form-section-header">
          <span class="al-section-icon"><i class="fa fa-envelope" style="color:#9b1c1c"></i></span>
          <span class="al-section-label">CONTACT INFORMATION</span>
        </div>
        <div class="al-form-group" style="padding:16px 16px 0">
          <label class="al-form-label">EMAIL ADDRESS</label>
          <input type="email" name="email" class="al-form-input"
            value="{{ old('email', $profile?->email ?? $alumni?->email ?? '') }}"
            placeholder="your@email.com"/>
        </div>
        <div class="al-form-grid-2">
          <div class="al-form-group">
            <label class="al-form-label">MOBILE NUMBER</label>
            <input type="text" name="mobile" class="al-form-input"
              value="{{ old('mobile', $profile?->mobile ?? '') }}"
              placeholder="+63 912 345 6789"/>
          </div>
          <div class="al-form-group">
            <label class="al-form-label">ALTERNATE NUMBER</label>
            <input type="text" name="alt_number" class="al-form-input"
              value="{{ old('alt_number', $profile?->alt_number ?? '') }}"
              placeholder="+63 912 345 6789"/>
          </div>
        </div>
        <div class="al-form-group" style="padding:0 16px 16px">
          <label class="al-form-label">CURRENT ADDRESS</label>
          <textarea name="address" class="al-form-input al-form-textarea"
            placeholder="Street, Barangay, City, Province">{{ old('address', $profile?->address ?? '') }}</textarea>
        </div>
      </div>

      <!-- ── CAREER INFORMATION ── -->
      <div class="al-form-section">
        <div class="al-form-section-header">
          <span class="al-section-icon"><i class="fa fa-briefcase" style="color:#9b1c1c"></i></span>
          <span class="al-section-label">CAREER INFORMATION</span>
        </div>
        <div class="al-form-group" style="padding:16px 16px 0">
          <label class="al-form-label">EMPLOYMENT STATUS</label>
          <select name="employment_status" class="al-form-input">
            @foreach(['Employed','Self-employed','Unemployed','Student','Others'] as $es)
            <option value="{{ $es }}"
              {{ ($profile?->employment_status ?? '') === $es ? 'selected' : '' }}>{{ $es }}</option>
            @endforeach
          </select>
        </div>
        <div class="al-form-group" style="padding:12px 16px 0">
          <label class="al-form-label">COMPANY / INSTITUTION</label>
          <input type="text" name="company" class="al-form-input"
            value="{{ old('company', $profile?->company ?? '') }}"
            placeholder="Company or institution name"/>
        </div>
        <div class="al-form-group" style="padding:12px 16px 16px">
          <label class="al-form-label">POSITION / COURSE</label>
          <input type="text" name="position" class="al-form-input"
            value="{{ old('position', $profile?->position ?? '') }}"
            placeholder="Your job title or course"/>
        </div>
      </div>

      <div class="al-form-actions">
        <button type="submit" class="al-btn-save">
          <i class="fa fa-floppy-disk"></i> SAVE CHANGES
        </button>
        <button type="reset" class="al-btn-reset">
          <i class="fa fa-rotate-left"></i> RESET
        </button>
      </div>
    </form>

    <!-- ── ACCOUNT SECURITY ── -->
    <div class="al-form-section">
      <div class="al-form-section-header">
        <span class="al-section-icon"><i class="fa fa-lock" style="color:#9b1c1c"></i></span>
        <span class="al-section-label">ACCOUNT SECURITY</span>
      </div>
      <form method="POST" action="{{ route('alumnus.password.update') }}" id="passForm">
        @csrf @method('PUT')
        <div class="al-form-group" style="padding:16px 16px 0">
          <label class="al-form-label">CURRENT PASSWORD</label>
          <input type="password" name="current_password" class="al-form-input"
            placeholder="Enter current password"/>
        </div>
        <div class="al-form-group" style="padding:12px 16px 0">
          <label class="al-form-label">NEW PASSWORD</label>
          <input type="password" name="new_password" id="alNewPass"
            class="al-form-input" placeholder="Enter new password"/>
        </div>
        <div class="al-form-group" style="padding:12px 16px 16px">
          <label class="al-form-label">CONFIRM PASSWORD</label>
          <input type="password" name="new_password_confirmation" id="alConfPass"
            class="al-form-input" placeholder="Confirm new password"/>
        </div>
        <div style="padding:0 0 12px">
          <button type="submit" class="al-btn-save">
            <i class="fa fa-lock"></i> UPDATE PASSWORD
          </button>
        </div>
      </form>
    </div>

    <!-- Logout -->
    <div style="padding:4px 0 40px">
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="al-btn-logout">
          <i class="fa fa-right-from-bracket"></i> LOGOUT
        </button>
      </form>
    </div>

  </div><!-- /tab-profile -->

</main>

<!-- ─── YEARBOOK VIEW MODAL ─── -->
<div class="al-modal-overlay" id="ybModalOverlay" onclick="closeYearbookModal(event)">
  <div class="al-modal" id="ybModal">
    <button class="al-modal-close" onclick="closeYearbookModal(null)">
      <i class="fa fa-xmark"></i>
    </button>
    <div id="ybModalContent"></div>
  </div>
</div>

<!-- Yearbook data for JS modal -->
<script>
  window.__YEARBOOKS__ = {!! $yearbookJson ?? '{}' !!};
</script>

<!-- ─── CHAT PANEL ─── -->
<div class="al-chat-panel" id="alChatPanel">
  <div class="al-chat-panel-header">
    <div>
      <div class="al-chat-panel-title"><i class="fa fa-comments"></i> Message Admin</div>
      <div class="al-chat-panel-sub">NAVS Alumni Support</div>
    </div>
    <button class="al-chat-panel-close" id="alChatClose">
      <i class="fa fa-xmark"></i>
    </button>
  </div>
  <div class="al-chat-messages" id="alChatMessages">
    <div class="al-chat-empty">
      <i class="fa fa-comments"></i>
      <p>No messages yet.<br>Say hello to the admin!</p>
    </div>
  </div>
  <div class="al-chat-closed-note" id="alChatClosed" style="display:none">
    <i class="fa fa-lock"></i> This conversation has been closed by the admin.
  </div>
  <div class="al-chat-input-bar" id="alChatInputBar">
    <textarea class="al-chat-input" id="alChatInput"
      placeholder="Type a message…" rows="1"></textarea>
    <button class="al-chat-send" onclick="alSend()">
      <i class="fa fa-paper-plane"></i>
    </button>
  </div>
</div>

<!-- Chat FAB -->
<button class="al-chat-fab" id="chatFab">
  <i class="fa fa-comment"></i>
  <span class="al-chat-fab-badge" id="alChatBadge"></span>
</button>

<script src="{{ asset('js/alumnus/dashboard.js') }}"></script>
<script src="{{ asset('js/alumnus/chat.js') }}"></script>
</body>
</html>