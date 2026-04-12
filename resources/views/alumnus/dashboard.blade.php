<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>NAVS Alumni – My Dashboard</title>
  <link rel="stylesheet" href="{{ asset('css/alumnus/dashboard.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
</head>
<body>

{{-- ─── SIDEBAR OVERLAY (mobile) ─── --}}
<div class="al-sb-overlay" id="alSbOverlay" onclick="closeSidebar()"></div>

{{-- ─── SIDEBAR ─── --}}
<aside class="al-sidebar" id="alSidebar">

  {{-- Brand --}}
  <div class="al-sb-brand">
    <div class="al-sb-logo">
      <img src="{{ asset('images/navslogo.png') }}" alt="NAVS"/>
    </div>
    <div>
      <div class="al-sb-title">NAVS Alumni</div>
      <div class="al-sb-sub">Alumni Portal</div>
    </div>
  </div>

  {{-- Profile --}}
  <div class="al-sb-profile">
    <div class="al-sb-avatar" id="sbAvatar">
      @if($profile?->photo_url)
        <img src="{{ $profile->photo_url }}" alt="Photo"/>
      @else
        {{ strtoupper(substr($alumni->name ?? 'G', 0, 1)) }}
      @endif
    </div>
    <div>
      <div class="al-sb-name">{{ $alumni->name ?? 'Guest Alumni' }}</div>
      <div class="al-sb-role">{{ $alumni->strand ?? '—' }} · {{ $alumni->year_graduated ?? '—' }}</div>
    </div>
  </div>

  {{-- Nav --}}
  <nav class="al-sb-nav">
    <div class="al-sb-section">Main</div>
    <button class="al-sb-item active" data-tab="announcements" onclick="switchTab('announcements', this)">
      <i class="fa fa-bullhorn"></i> Announcements
    </button>
    <button class="al-sb-item" data-tab="yearbooks" onclick="switchTab('yearbooks', this)">
      <i class="fa fa-book-open"></i> My Yearbooks
      @if($yearbookCount > 0)
        <span class="al-sb-badge">{{ $yearbookCount }}</span>
      @endif
    </button>
    <div class="al-sb-section">Account</div>
    <button class="al-sb-item" data-tab="profile" onclick="switchTab('profile', this)">
      <i class="fa fa-circle-user"></i> My Profile
    </button>
    <button class="al-sb-item" data-tab="security" onclick="switchTab('security', this)">
      <i class="fa fa-shield-halved"></i> Security
    </button>
  </nav>

  {{-- Logout --}}
  <div class="al-sb-footer">
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="al-sb-logout">
        <i class="fa fa-right-from-bracket"></i> Logout
      </button>
    </form>
  </div>

</aside>

{{-- ─── MAIN WRAP ─── --}}
<div class="al-main-wrap">

  {{-- ─── TOP HEADER ─── --}}
  <header class="al-header">
    <div class="al-header-left">
      <button class="al-hamburger" id="alHamburger" onclick="toggleSidebar()">
        <span></span><span></span><span></span>
      </button>
      <div>
        <div class="al-page-title" id="alPageTitle">Announcements</div>
        <div class="al-page-sub">NAVS Alumni Portal</div>
      </div>
    </div>
    <div class="al-header-right">
      <button class="al-header-btn" title="Notifications">
        <i class="fa fa-bell"></i>
      </button>
      <div class="al-header-user" onclick="switchTab('profile', null)">
        <div class="al-header-avatar" id="headerAvatar">
          @if($profile?->photo_url)
            <img src="{{ $profile->photo_url }}" alt="Photo"/>
          @else
            {{ strtoupper(substr($alumni->name ?? 'G', 0, 1)) }}
          @endif
        </div>
        <span class="al-header-uname">{{ $alumni->name ?? 'Guest' }}</span>
      </div>
    </div>
  </header>

  {{-- ─── HERO BANNER ─── --}}
  <section class="al-hero-banner">
    <div class="al-hero-inner">
      <div class="al-hero-left">
        <div class="al-hero-avatar" id="heroAvatar">
          @if($profile?->photo_url)
            <img src="{{ $profile->photo_url }}" alt="Photo"/>
          @else
            <i class="fa fa-user"></i>
          @endif
        </div>
        <div>
          <div class="al-hero-name">{{ $alumni->name ?? 'Guest Alumni' }}</div>
          <div class="al-hero-tags">
            <span class="al-hero-tag"><i class="fa fa-graduation-cap"></i> {{ $alumni->strand ?? '—' }}</span>
            <span class="al-hero-tag"><i class="fa fa-calendar"></i> Class of {{ $alumni->year_graduated ?? '—' }}</span>
            <span class="al-hero-tag"><i class="fa fa-envelope"></i> {{ $alumni->email ?? '—' }}</span>
          </div>
        </div>
      </div>
      <div class="al-hero-stats">
        <div class="al-hero-stat">
          <span class="al-hero-stat-val">{{ $alumni->year_graduated ?? '—' }}</span>
          <span class="al-hero-stat-lbl">Grad Year</span>
        </div>
        <div class="al-hero-stat">
          <span class="al-hero-stat-val">{{ $alumni->strand ?? '—' }}</span>
          <span class="al-hero-stat-lbl">Strand</span>
        </div>
        <div class="al-hero-stat">
          <span class="al-hero-stat-val">{{ $yearbookCount ?? 0 }}</span>
          <span class="al-hero-stat-lbl">Yearbooks</span>
        </div>
        <div class="al-hero-stat">
          <span class="al-hero-stat-val">{{ count($announcements) }}</span>
          <span class="al-hero-stat-lbl">Posts</span>
        </div>
      </div>
    </div>
  </section>

  {{-- ─── CONTENT ─── --}}
  <main class="al-content">

    {{-- Flash Messages --}}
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

    {{-- ══ ANNOUNCEMENTS ══ --}}
    <div class="al-tab-pane active" id="pane-announcements">
      <div class="al-section-hd">
        <div class="al-section-title"><i class="fa fa-bullhorn"></i> Latest Announcements</div>
        <span class="al-section-count">{{ count($announcements) }} posts</span>
      </div>
      @php
        $catColors = [
          'EVENT'=>'#9b1c1c','ACTIVITY'=>'#16a34a','UPDATE'=>'#d97706',
          'WORKSHOP'=>'#7c3aed','NOTICE'=>'#2563eb','NEWSLETTER'=>'#0891b2'
        ];
      @endphp
      <div class="al-ann-grid">
        @forelse($announcements as $ann)
        <div class="al-ann-card">
          <div class="al-ann-top">
            <div>
              <div class="al-ann-title">{{ $ann['title'] }}</div>
              <div class="al-ann-date">
                <i class="fa fa-clock"></i> {{ $ann['date'] }}
              </div>
            </div>
            <span class="al-ann-badge"
              style="background:{{ $catColors[strtoupper($ann['category'])] ?? '#9b1c1c' }}">
              {{ strtoupper($ann['category']) }}
            </span>
          </div>
          <div class="al-ann-body">{{ $ann['content'] }}</div>
        </div>
        @empty
        <div class="al-empty">
          <div class="al-empty-icon"><i class="fa fa-bullhorn"></i></div>
          <h3>No announcements yet</h3>
          <p>Check back soon for updates from the admin.</p>
        </div>
        @endforelse
      </div>
    </div>

    {{-- ══ YEARBOOKS ══ --}}
    <div class="al-tab-pane" id="pane-yearbooks">
      <div class="al-section-hd">
        <div class="al-section-title"><i class="fa fa-book-open"></i> My Yearbooks</div>
        <span class="al-section-count">{{ $yearbookCount }} available</span>
      </div>
      <div class="al-yb-grid">
        @forelse($yearbooks as $yb)
        <div class="al-yb-card">
          <div class="al-yb-cover">
            <span class="al-yb-book-icon">📕</span>
            <div class="al-yb-year">{{ $yb['batch_year'] }}</div>
            <div class="al-yb-label">{{ $yb['title'] }}</div>
            @if($yb['is_my_batch'])
              <div class="al-yb-mine-badge">
                <i class="fa fa-star"></i> Your Batch
              </div>
            @endif
          </div>
          <div class="al-yb-card-body">
            <div class="al-yb-actions">
              <button class="al-yb-btn al-yb-btn-view"
                onclick="openYearbookModal({{ $yb['id'] }}, {{ $yb['batch_year'] }})">
                <i class="fa fa-eye"></i> View
              </button>
              <a href="{{ route('alumnus.yearbook.download', $yb['id']) }}"
                 class="al-yb-btn al-yb-btn-dl">
                <i class="fa fa-download"></i> Download
              </a>
            </div>
          </div>
        </div>
        @empty
        <div class="al-empty" style="grid-column:1/-1">
          <div class="al-empty-icon"><i class="fa fa-book"></i></div>
          <h3>No yearbooks yet</h3>
          <p>Yearbooks will appear here once uploaded by admin.</p>
        </div>
        @endforelse
      </div>
    </div>

    {{-- ══ PROFILE ══ --}}
    <div class="al-tab-pane" id="pane-profile">
      <div class="al-section-hd">
        <div class="al-section-title"><i class="fa fa-circle-user"></i> My Profile</div>
      </div>

      @php
        $checks = [
          'Basic Information'   => !empty($profile?->first_name) && !empty($profile?->last_name),
          'Education Details'   => !empty($alumni?->strand) && !empty($alumni?->year_graduated),
          'Contact Information' => !empty($profile?->mobile),
          'Career Information'  => !empty($profile?->employment_status),
        ];
        $pct = count(array_filter($checks)) > 0
          ? round((count(array_filter($checks)) / count($checks)) * 100) : 0;
      @endphp

      <div class="al-profile-grid">

        {{-- LEFT: Completion + Photo --}}
        <div>
          <div class="al-completion-card">
            <div class="al-completion-top">
              <label for="alPhotoInput" style="cursor:pointer;">
                <div class="al-completion-avatar" id="alAvatarPreview">
                  @if($profile?->photo_url)
                    <img src="{{ $profile->photo_url }}" alt="Photo"/>
                  @else
                    <i class="fa fa-user" style="font-size:34px;"></i>
                  @endif
                  <div class="al-completion-avatar-overlay">
                    <i class="fa fa-camera"></i>
                  </div>
                </div>
              </label>
              <div class="al-completion-name">{{ $alumni->name ?? 'Guest Alumni' }}</div>
              <div class="al-completion-strand">
                <i class="fa fa-graduation-cap"></i>
                {{ $alumni->strand ?? '—' }} · {{ $alumni->year_graduated ?? '—' }}
              </div>
            </div>
            <div class="al-completion-body">
              <div class="al-completion-label">Profile Completion</div>
              <div class="al-progress-bar-wrap">
                <div class="al-progress-bar" style="width:{{ $pct }}%"></div>
              </div>
              <div class="al-progress-pct">{{ $pct }}%</div>
              <div class="al-checks">
                @foreach($checks as $label => $done)
                <div class="al-check-item {{ $done ? 'done' : '' }}">
                  <i class="fa {{ $done ? 'fa-circle-check' : 'fa-circle' }}"></i>
                  {{ $label }}
                </div>
                @endforeach
              </div>
              <div class="al-photo-actions">
                <label class="al-photo-btn" for="alPhotoInput">
                  <i class="fa fa-camera"></i> Change Photo
                </label>
                <button type="button" class="al-photo-remove" id="alPhotoRemove"
                  style="{{ $profile?->photo ? '' : 'display:none' }}"
                  onclick="alRemovePhoto()">
                  <i class="fa fa-trash"></i>
                </button>
              </div>
            </div>
          </div>
        </div>

        {{-- RIGHT: Form Panels --}}
        <div class="al-form-panels">
          <form method="POST" action="{{ route('alumnus.profile.update') }}"
                id="profileForm" enctype="multipart/form-data">
            @csrf @method('PUT')
            <input type="file" name="photo" id="alPhotoInput"
                   accept="image/jpeg,image/png,image/webp" style="display:none"/>
            <input type="hidden" name="remove_photo" id="alRemovePhotoFlag" value="0"/>

            {{-- Personal Information --}}
            <div class="al-form-card">
              <div class="al-form-card-hd">
                <div class="al-form-card-hd-icon"><i class="fa fa-user"></i></div>
                <div>
                  <div class="al-form-card-title">Personal Information</div>
                  <div class="al-form-card-sub">Your basic personal details</div>
                </div>
              </div>
              <div class="al-form-card-body">
                <div class="al-form-grid-2">
                  <div class="al-fg al-fg-grid">
                    <label class="al-label">First Name</label>
                    <input type="text" name="first_name" class="al-input"
                      value="{{ old('first_name', $profile?->first_name ?? '') }}"
                      placeholder="First name"/>
                  </div>
                  <div class="al-fg al-fg-grid">
                    <label class="al-label">Last Name</label>
                    <input type="text" name="last_name" class="al-input"
                      value="{{ old('last_name', $profile?->last_name ?? '') }}"
                      placeholder="Last name"/>
                  </div>
                </div>
                <div class="al-form-grid-2" style="margin-top:16px">
                  <div class="al-fg al-fg-grid">
                    <label class="al-label">Date of Birth</label>
                    <input type="date" name="date_of_birth" class="al-input"
                      value="{{ old('date_of_birth', $profile?->date_of_birth ?? '') }}"/>
                  </div>
                  <div class="al-fg al-fg-grid">
                    <label class="al-label">Gender</label>
                    <select name="gender" class="al-input">
                      @foreach(['Male','Female','Prefer not to say'] as $g)
                      <option value="{{ $g }}" {{ ($profile?->gender ?? '') === $g ? 'selected' : '' }}>{{ $g }}</option>
                      @endforeach
                    </select>
                  </div>
                </div>
              </div>
            </div>

            {{-- Education --}}
            <div class="al-form-card">
              <div class="al-form-card-hd">
                <div class="al-form-card-hd-icon"><i class="fa fa-graduation-cap"></i></div>
                <div>
                  <div class="al-form-card-title">Education Details</div>
                  <div class="al-form-card-sub">Your academic information at NAVS</div>
                </div>
              </div>
              <div class="al-form-card-body">
                <div class="al-form-grid-3">
                  <div class="al-fg al-fg-grid">
                    <label class="al-label">Strand</label>
                    <select name="strand" class="al-input">
                      @foreach(['STEM','ABM','HUMSS','GAS','TVL'] as $s)
                      <option value="{{ $s }}"
                        {{ ($profile?->strand ?? $alumni?->strand ?? '') === $s ? 'selected' : '' }}>{{ $s }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="al-fg al-fg-grid">
                    <label class="al-label">Year Graduated</label>
                    <input type="number" name="year_graduated" class="al-input"
                      value="{{ old('year_graduated', $profile?->year_graduated ?? $alumni?->year_graduated ?? '') }}"
                      placeholder="e.g. 2023" min="1990" max="2099"/>
                  </div>
                  <div class="al-fg al-fg-grid">
                    <label class="al-label">Student ID</label>
                    <input type="text" name="student_id" class="al-input"
                      value="{{ old('student_id', $profile?->student_id ?? '') }}"
                      placeholder="e.g. 2023-ABM-01"/>
                  </div>
                </div>
              </div>
            </div>

            {{-- Contact --}}
            <div class="al-form-card">
              <div class="al-form-card-hd">
                <div class="al-form-card-hd-icon"><i class="fa fa-envelope"></i></div>
                <div>
                  <div class="al-form-card-title">Contact Information</div>
                  <div class="al-form-card-sub">How we can reach you</div>
                </div>
              </div>
              <div class="al-form-card-body">
                <div class="al-fg">
                  <label class="al-label">Email Address</label>
                  <input type="email" name="email" class="al-input"
                    value="{{ old('email', $profile?->email ?? $alumni?->email ?? '') }}"
                    placeholder="your@email.com"/>
                </div>
                <div class="al-form-grid-2">
                  <div class="al-fg al-fg-grid">
                    <label class="al-label">Mobile Number</label>
                    <input type="text" name="mobile" class="al-input"
                      value="{{ old('mobile', $profile?->mobile ?? '') }}"
                      placeholder="+63 912 345 6789"/>
                  </div>
                  <div class="al-fg al-fg-grid">
                    <label class="al-label">Alternate Number</label>
                    <input type="text" name="alt_number" class="al-input"
                      value="{{ old('alt_number', $profile?->alt_number ?? '') }}"
                      placeholder="+63 912 345 6789"/>
                  </div>
                </div>
                <div class="al-fg" style="margin-top:16px">
                  <label class="al-label">Current Address</label>
                  <textarea name="address" class="al-input"
                    placeholder="Street, Barangay, City, Province">{{ old('address', $profile?->address ?? '') }}</textarea>
                </div>
              </div>
            </div>

            {{-- Career --}}
            <div class="al-form-card">
              <div class="al-form-card-hd">
                <div class="al-form-card-hd-icon"><i class="fa fa-briefcase"></i></div>
                <div>
                  <div class="al-form-card-title">Career Information</div>
                  <div class="al-form-card-sub">Your current employment status</div>
                </div>
              </div>
              <div class="al-form-card-body">
                <div class="al-fg">
                  <label class="al-label">Employment Status</label>
                  <select name="employment_status" class="al-input">
                    @foreach(['Employed','Self-employed','Unemployed','Student','Others'] as $es)
                    <option value="{{ $es }}"
                      {{ ($profile?->employment_status ?? '') === $es ? 'selected' : '' }}>{{ $es }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="al-form-grid-2" style="margin-top:16px">
                  <div class="al-fg al-fg-grid">
                    <label class="al-label">Company / Institution</label>
                    <input type="text" name="company" class="al-input"
                      value="{{ old('company', $profile?->company ?? '') }}"
                      placeholder="Company name"/>
                  </div>
                  <div class="al-fg al-fg-grid">
                    <label class="al-label">Position / Course</label>
                    <input type="text" name="position" class="al-input"
                      value="{{ old('position', $profile?->position ?? '') }}"
                      placeholder="Job title or course"/>
                  </div>
                </div>
              </div>
            </div>

            <div class="al-form-actions">
              <button type="reset" class="al-btn-reset">
                <i class="fa fa-rotate-left"></i> Reset
              </button>
              <button type="submit" class="al-btn-save">
                <i class="fa fa-floppy-disk"></i> Save Changes
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    {{-- ══ SECURITY ══ --}}
    <div class="al-tab-pane" id="pane-security">
      <div class="al-section-hd">
        <div class="al-section-title"><i class="fa fa-shield-halved"></i> Account Security</div>
      </div>
      <div class="al-form-card" style="max-width:560px">
        <div class="al-form-card-hd">
          <div class="al-form-card-hd-icon"><i class="fa fa-lock"></i></div>
          <div>
            <div class="al-form-card-title">Change Password</div>
            <div class="al-form-card-sub">Keep your account secure</div>
          </div>
        </div>
        <div class="al-form-card-body">
          <form method="POST" action="{{ route('alumnus.password.update') }}">
            @csrf @method('PUT')
            <div class="al-fg">
              <label class="al-label">Current Password</label>
              <input type="password" name="current_password" class="al-input"
                placeholder="Enter current password"/>
            </div>
            <div class="al-fg" style="margin-top:16px">
              <label class="al-label">New Password</label>
              <input type="password" name="new_password" class="al-input"
                placeholder="Min. 8 characters"/>
            </div>
            <div class="al-fg" style="margin-top:16px">
              <label class="al-label">Confirm New Password</label>
              <input type="password" name="new_password_confirmation" class="al-input"
                placeholder="Re-enter new password"/>
            </div>
            <div class="al-form-actions">
              <button type="submit" class="al-btn-save">
                <i class="fa fa-lock"></i> Update Password
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

  </main>
</div>

{{-- ─── YEARBOOK MODAL ─── --}}
<div class="al-modal-overlay" id="ybModalOverlay" onclick="closeYearbookModal(event)">
  <div class="al-modal" id="ybModal">
    <button class="al-modal-close" onclick="closeYearbookModal(null)">
      <i class="fa fa-xmark"></i>
    </button>
    <div id="ybModalContent"></div>
  </div>
</div>

<script>
  window.__YEARBOOKS__ = {!! $yearbookJson ?? '{}' !!};
</script>

{{-- ─── CHAT PANEL ─── --}}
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

<button class="al-chat-fab" id="chatFab">
  <i class="fa fa-comment"></i>
  <span class="al-chat-fab-badge" id="alChatBadge" style="display:none"></span>
</button>

<script>
/* ── Tab switching ── */
function switchTab(tab, btn) {
  document.querySelectorAll('.al-tab-pane').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.al-sb-item').forEach(b => b.classList.remove('active'));
  document.getElementById('pane-' + tab)?.classList.add('active');
  if (btn) btn.classList.add('active');
  else {
    const match = document.querySelector(`.al-sb-item[data-tab="${tab}"]`);
    if (match) match.classList.add('active');
  }
  const titles = {
    announcements: 'Announcements',
    yearbooks: 'My Yearbooks',
    profile: 'My Profile',
    security: 'Account Security'
  };
  document.getElementById('alPageTitle').textContent = titles[tab] || 'Dashboard';
  closeSidebar();
  history.replaceState(null, '', '#' + tab);
}

/* Restore tab from URL hash */
(function() {
  const hash = location.hash.replace('#','');
  if (hash) {
    const btn = document.querySelector(`.al-sb-item[data-tab="${hash}"]`);
    switchTab(hash, btn);
  }
})();

/* ── Sidebar toggle ── */
function toggleSidebar() {
  document.getElementById('alSidebar').classList.toggle('open');
  document.getElementById('alSbOverlay').classList.toggle('active');
}
function closeSidebar() {
  document.getElementById('alSidebar').classList.remove('open');
  document.getElementById('alSbOverlay').classList.remove('active');
}

/* ── Photo preview ── */
document.getElementById('alPhotoInput')?.addEventListener('change', function() {
  const file = this.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = e => {
    const img = `<img src="${e.target.result}" alt="Preview" style="width:100%;height:100%;object-fit:cover;border-radius:50%">`;
    const imgH = `<img src="${e.target.result}" alt="Preview" style="width:100%;height:100%;object-fit:cover;border-radius:50%">`;
    ['alAvatarPreview','heroAvatar','sbAvatar','headerAvatar'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.innerHTML = id === 'alAvatarPreview'
        ? img + `<div class="al-completion-avatar-overlay"><i class="fa fa-camera"></i></div>`
        : imgH;
    });
    document.getElementById('alPhotoRemove').style.display = 'inline-flex';
    document.getElementById('alRemovePhotoFlag').value = '0';
  };
  reader.readAsDataURL(file);
});

function alRemovePhoto() {
  ['alAvatarPreview','heroAvatar','sbAvatar','headerAvatar'].forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    if (id === 'alAvatarPreview') {
      el.innerHTML = `<i class="fa fa-user" style="font-size:34px;"></i><div class="al-completion-avatar-overlay"><i class="fa fa-camera"></i></div>`;
    } else if (id === 'heroAvatar') {
      el.innerHTML = `<i class="fa fa-user"></i>`;
    } else {
      el.textContent = '{{ strtoupper(substr($alumni->name ?? "G", 0, 1)) }}';
    }
  });
  document.getElementById('alPhotoInput').value = '';
  document.getElementById('alRemovePhotoFlag').value = '1';
  document.getElementById('alPhotoRemove').style.display = 'none';
}

/* ── Progress bar animate ── */
document.addEventListener('DOMContentLoaded', () => {
  setTimeout(() => {
    const bar = document.querySelector('.al-progress-bar');
    if (bar) { const w = bar.style.width; bar.style.width='0%'; setTimeout(()=>bar.style.width=w, 100); }
  }, 300);
});

/* ── Yearbook modal ── */
const yearbookData = window.__YEARBOOKS__ || {};
const strandEmojis = { ABM:'📊', STEM:'🔬', HUMSS:'📖', GAS:'⚙️', TVL:'🔧' };

function openYearbookModal(id, year) {
  const data = yearbookData[year];
  if (!data) return;
  let html = `
    <div class="al-modal-cover">
      <div class="al-modal-cover-year">${data.year}</div>
      <div class="al-modal-cover-title">NAVS Yearbook</div>
      <div class="al-modal-cover-sub">Northern Antique Vocational School<br>Celebrating Excellence &amp; Achievement</div>
    </div>
    <div class="al-modal-body">`;
  for (const [strand, grads] of Object.entries(data.strands)) {
    const emoji = strandEmojis[strand] || '🎓';
    html += `<div class="al-strand-section">
      <div class="al-strand-heading"><span style="font-size:22px">${emoji}</span><h3>${strand} Strand Graduates</h3></div>
      <hr class="al-strand-divider"/>
      <div class="al-graduates-grid">`;
    grads.forEach((g, i) => {
      html += `<div class="al-grad-card" style="animation-delay:${i*.06}s">
        <div class="al-grad-avatar">${g.initials}</div>
        <div class="al-grad-name">${g.name}</div>
        <div class="al-grad-strand">${strand}</div>
      </div>`;
    });
    html += `</div></div>`;
  }
  html += `</div>`;
  document.getElementById('ybModalContent').innerHTML = html;
  document.getElementById('ybModalOverlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeYearbookModal(e) {
  if (e === null || e.target === document.getElementById('ybModalOverlay')) {
    document.getElementById('ybModalOverlay').classList.remove('open');
    document.body.style.overflow = '';
  }
}
document.addEventListener('keydown', e => { if (e.key==='Escape') closeYearbookModal(null); });
</script>

<script src="{{ asset('js/alumnus/chat.js') }}"></script>
</body>
</html>