<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>NAVS Alumni – My Dashboard</title>
  <link rel="stylesheet" href="{{ asset('css/alumnus/dashboard.css') }}">
  <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}">
</head>
<body>

<div class="al-sb-overlay" id="alSbOverlay" onclick="closeSidebar()"></div>

<aside class="al-sidebar" id="alSidebar">

  <div class="al-sb-brand">
    <div class="al-sb-logo">
      <img src="{{ asset('images/navslogo.png') }}" alt="NAVS"/>
    </div>
    <div>
      <div class="al-sb-title">NAVS Alumni</div>
      <div class="al-sb-sub">Alumni Portal</div>
    </div>
  </div>

  <div class="al-sb-profile">
    <div class="al-sb-avatar" id="sbAvatar">
      @if($profile?->photo)
        <img src="{{ asset('storage/'.$profile->photo) }}" alt="Photo"/>
      @else
        {{ strtoupper(substr($alumni->name ?? 'G', 0, 1)) }}
      @endif
    </div>
    <div>
      <div class="al-sb-name">{{ $alumni->name ?? 'Guest Alumni' }}</div>
      <div class="al-sb-role">{{ $alumni->strand ?? '—' }} · {{ $alumni->year_graduated ?? '—' }}</div>
    </div>
  </div>

  <nav class="al-sb-nav">
    <div class="al-sb-section">Main</div>
    <button class="al-sb-item active" data-tab="announcements" onclick="switchTab('announcements',this)">
      <i class="fa fa-bullhorn"></i> Announcements
    </button>
    <button class="al-sb-item" data-tab="yearbooks" onclick="switchTab('yearbooks',this)">
      <i class="fa fa-book-open"></i> My Yearbooks
    </button>

    <div class="al-sb-section">Account</div>
    <button class="al-sb-item" data-tab="profile" onclick="switchTab('profile',this)">
      <i class="fa fa-circle-user"></i> My Profile
    </button>
    <button class="al-sb-item" data-tab="security" onclick="switchTab('security',this)">
      <i class="fa fa-shield-halved"></i> Security
    </button>
  </nav>

  <div class="al-sb-footer">
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="al-sb-logout">
        <i class="fa fa-right-from-bracket"></i> Logout
      </button>
    </form>
  </div>

</aside>

<div class="al-main-wrap">

  <header class="al-header">
    <div class="al-header-left">
      <button class="al-hamburger" id="alHamburger" onclick="toggleSidebar()" aria-label="Menu">
        <span></span><span></span><span></span>
      </button>
      <div>
        <div class="al-page-title" id="alPageTitle">Announcements</div>
        <div class="al-page-sub">NAVS Alumni Portal</div>
      </div>
    </div>
    <div class="al-header-right">
      <div class="al-notif-wrap">
        <button class="al-header-btn" id="alNotifBtn" aria-label="Notifications">
          <i class="fa fa-bell"></i>
          <span class="al-notif-dot" id="alNotifDot" style="display:none"></span>
        </button>
        <div class="al-notif-dropdown" id="alNotifDropdown">
          <div class="al-notif-hd"><i class="fa fa-bell"></i> Notifications</div>
          <div id="alNotifList">
            <div class="al-notif-empty"><i class="fa fa-bell-slash"></i><p>No new notifications</p></div>
          </div>
        </div>
      </div>
      <div class="al-header-user" onclick="switchTab('profile',null)" role="button" tabindex="0">
        <div class="al-header-avatar" id="headerAvatar">
          @if($profile?->photo)
            <img src="{{ asset('storage/'.$profile->photo) }}" alt="Photo"/>
          @else
            {{ strtoupper(substr($alumni->name ?? 'G', 0, 1)) }}
          @endif
        </div>
        <span class="al-header-uname">{{ $alumni->name ?? 'Guest' }}</span>
      </div>
    </div>
  </header>

  <section class="al-hero-banner">
    <div class="al-hero-inner">
      <div class="al-hero-left">
        <div class="al-hero-avatar" id="heroAvatar">
          @if($profile?->photo)
            <img src="{{ asset('storage/'.$profile->photo) }}" alt="Photo"/>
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
          <span class="al-hero-stat-val">{{ count($announcements) }}</span>
          <span class="al-hero-stat-lbl">Announcements</span>
        </div>
      </div>
    </div>
  </section>

  <main class="al-content">

    @if(session('success'))
      <div class="al-flash al-flash-success"><i class="fa fa-circle-check"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
      <div class="al-flash al-flash-error"><i class="fa fa-circle-exclamation"></i> {{ session('error') }}</div>
    @endif

    {{-- Announcements --}}
    <div class="al-tab-pane active" id="pane-announcements">
      <div class="al-section-hd">
        <div class="al-section-title"><i class="fa fa-bullhorn"></i> Latest Announcements</div>
        <span class="al-section-count">{{ count($announcements) }} announcements</span>
      </div>
      @php
        $catColors = [
          'EVENT'      => '#9b1c1c',
          'ACTIVITY'   => '#16a34a',
          'UPDATE'     => '#d97706',
          'WORKSHOP'   => '#7c3aed',
          'NOTICE'     => '#2563eb',
          'NEWSLETTER' => '#0891b2',
        ];
      @endphp
      <div class="al-ann-grid">
        @forelse($announcements as $ann)
        <div class="al-ann-card">
          <div class="al-ann-top">
            <div>
              <div class="al-ann-title">{{ $ann['title'] }}</div>
              <div class="al-ann-date"><i class="fa fa-clock"></i> {{ $ann['date'] }}</div>
            </div>
            <span class="al-ann-badge"
              style="background:{{ $catColors[$ann['category']] ?? '#9b1c1c' }}">
              {{ $ann['category'] }}
            </span>
          </div>
          <div class="al-ann-body">{{ $ann['content'] }}</div>
        </div>
        @empty
        <div class="al-empty" style="grid-column:1/-1">
          <div class="al-empty-icon"><i class="fa fa-bullhorn"></i></div>
          <h3>No announcements yet</h3>
          <p>Check back soon for updates from the admin.</p>
        </div>
        @endforelse
      </div>
    </div>

    {{-- My Yearbooks --}}
    <div class="al-tab-pane" id="pane-yearbooks">
      <div class="al-section-hd">
        <div class="al-section-title"><i class="fa fa-book-open"></i> My Yearbooks</div>
      </div>
      @if(($yearbookRequestStatus ?? null) === 'pending')
        <div class="al-yb-status-banner al-yb-status-pending">
          <i class="fa fa-clock"></i> Your yearbook request is pending admin review. You'll be notified here and via chat once it's ready.
        </div>
      @elseif(($yearbookRequestStatus ?? null) === 'approved' && $yearbookCount > 0)
        <div class="al-yb-status-banner al-yb-status-ready">
          <i class="fa fa-circle-check"></i> Your requested yearbook is ready — view or download it below.
        </div>
      @endif
      <div class="al-yb-grid">
        @forelse($yearbooks as $yb)
        <div class="al-yb-card">
          <div class="al-yb-cover">
            <span class="al-yb-book-icon">📕</span>
            <div class="al-yb-year">{{ $yb['batch_year'] }}</div>
            <div class="al-yb-label">{{ $yb['title'] }}</div>
            @if($yb['is_my_batch'])
              <div class="al-yb-mine-badge"><i class="fa fa-star"></i> Your Batch</div>
            @endif
          </div>
          <div class="al-yb-card-body">
            <div class="al-yb-actions">
              <button type="button" class="al-yb-btn al-yb-btn-view"
                      onclick="openPdfPreview('{{ route('alumnus.yearbook.view', $yb['id']) }}', '{{ route('alumnus.yearbook.download', $yb['id']) }}')">
                <i class="fa fa-eye"></i> View
              </button>
              <a href="{{ route('alumnus.yearbook.download', $yb['id']) }}"
                 class="al-yb-btn al-yb-btn-dl">
                <i class="fa fa-download"></i> Download
              </a>
            </div>
            <button type="button" class="al-yb-btn-graduates" onclick="openYearbookModal({{ $yb['batch_year'] }})">
              <i class="fa fa-users"></i> Browse Graduates
            </button>
          </div>
        </div>
        @empty
        <div class="al-empty" style="grid-column:1/-1">
          <div class="al-empty-icon"><i class="fa fa-book"></i></div>
          <h3>No yearbooks yet</h3>
          <p>Yearbooks will appear here once uploaded by admin.<br>
             You can also
             <button class="al-link-btn" onclick="requestYearbookAndOpen(event)">request your yearbook</button>
             via Support.</p>
        </div>
        @endforelse
      </div>
    </div>

    {{-- My Profile --}}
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
          ? round((count(array_filter($checks)) / count($checks)) * 100)
          : 0;
      @endphp

      <div class="al-profile-grid">

        <div>
          <div class="al-completion-card">
            <div class="al-completion-top">
              <label for="alPhotoInput" style="cursor:pointer">
                <div class="al-completion-avatar" id="alAvatarPreview">
                  @if($profile?->photo)
                    <img src="{{ asset('storage/'.$profile->photo) }}" alt="Photo"/>
                  @else
                    <i class="fa fa-user" style="font-size:34px"></i>
                  @endif
                  <div class="al-completion-avatar-overlay"><i class="fa fa-camera"></i></div>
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
                  <i class="fa {{ $done ? 'fa-circle-check' : 'fa-circle' }}"></i> {{ $label }}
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

        <div class="al-form-panels">
          <form method="POST" action="{{ route('alumnus.profile.update') }}"
                id="profileForm" enctype="multipart/form-data">
            @csrf @method('PUT')
            <input type="file" name="photo" id="alPhotoInput"
                   accept="image/jpeg,image/png,image/webp" style="display:none"/>
            <input type="hidden" name="remove_photo" id="alRemovePhotoFlag" value="0"/>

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
                  <div class="al-fg">
                    <label class="al-label" for="firstName">First Name</label>
                    <input type="text" name="first_name" id="firstName" class="al-input" autocomplete="given-name"
                      value="{{ old('first_name', $profile?->first_name ?? '') }}" placeholder="First name"/>
                  </div>
                  <div class="al-fg">
                    <label class="al-label" for="lastName">Last Name</label>
                    <input type="text" name="last_name" id="lastName" class="al-input" autocomplete="family-name"
                      value="{{ old('last_name', $profile?->last_name ?? '') }}" placeholder="Last name"/>
                  </div>
                </div>
                <div class="al-form-grid-2">
                  <div class="al-fg">
                    <label class="al-label" for="dob">Date of Birth</label>
                    <input type="date" name="date_of_birth" id="dob" class="al-input" autocomplete="bday"
                      value="{{ old('date_of_birth', $profile?->date_of_birth ?? '') }}"/>
                  </div>
                  <div class="al-fg">
                    <label class="al-label" for="gender">Gender</label>
                    <select name="gender" id="gender" class="al-input">
                      @foreach(['Male','Female','Other'] as $g)
                        <option value="{{ $g }}" {{ ($profile?->gender ?? '') === $g ? 'selected' : '' }}>{{ $g }}</option>
                      @endforeach
                    </select>
                  </div>
                </div>
              </div>
            </div>

            <div class="al-form-card">
              <div class="al-form-card-hd">
                <div class="al-form-card-hd-icon"><i class="fa fa-graduation-cap"></i></div>
                <div>
                  <div class="al-form-card-title">Education Details</div>
                  <div class="al-form-card-sub">Your academic information at NAVS</div>
                </div>
              </div>
              <div class="al-form-card-body">
                {{-- Strand & year are admin-controlled; submit them so the profile saves --}}
                <input type="hidden" name="strand" value="{{ $alumni->strand }}"/>
                <input type="hidden" name="year_graduated" value="{{ $alumni->year_graduated }}"/>

                <div class="al-form-grid-3">
                  <div class="al-fg">
                    <label class="al-label" for="strandDisplay">Strand</label>
                    <input type="text" id="strandDisplay" class="al-input" value="{{ $alumni->strand ?? '—' }}" readonly autocomplete="off"
                           style="background:var(--surface3);cursor:not-allowed;opacity:.7"/>
                  </div>
                  <div class="al-fg">
                    <label class="al-label" for="yearGradDisplay">Year Graduated</label>
                    <input type="text" id="yearGradDisplay" class="al-input" value="{{ $alumni->year_graduated ?? '—' }}" readonly autocomplete="off"
                           style="background:var(--surface3);cursor:not-allowed;opacity:.7"/>
                  </div>
                  <div class="al-fg">
                    <label class="al-label" for="studentIdDisplay">Student ID</label>
                    <input type="text" id="studentIdDisplay" class="al-input" value="{{ $alumni->student_id ?? '—' }}" readonly autocomplete="off"
                           style="background:var(--surface3);cursor:not-allowed;opacity:.7"/>
                  </div>
                </div>

                <div class="al-form-grid-3" style="margin-top:14px;">
                  <div class="al-fg">
                    <label class="al-label" for="section">Section</label>
                    <select name="section" id="section" class="al-input">
                      <option value="">— Select section —</option>
                      @foreach(($sectionsByStrand[$alumni->strand] ?? []) as $sec)
                        <option value="{{ $sec }}" {{ ($mySection ?? '') === $sec ? 'selected' : '' }}>{{ $sec }}</option>
                      @endforeach
                      @if(($mySection ?? '') && !in_array($mySection, $sectionsByStrand[$alumni->strand] ?? []))
                        <option value="{{ $mySection }}" selected>{{ $mySection }}</option>
                      @endif
                    </select>
                  </div>
                </div>
                @if(empty($sectionsByStrand[$alumni->strand] ?? []))
                  <p class="al-form-card-sub" style="margin-top:8px;">
                    No sections have been set up for {{ $alumni->strand ?? 'your strand' }} yet. Please check back later.
                  </p>
                @endif
              </div>
            </div>

            <div class="al-form-card">
              <div class="al-form-card-hd">
                <div class="al-form-card-hd-icon"><i class="fa fa-address-book"></i></div>
                <div>
                  <div class="al-form-card-title">Contact Information</div>
                  <div class="al-form-card-sub">How alumni office can reach you</div>
                </div>
              </div>
              <div class="al-form-card-body">
                <div class="al-fg">
                  <label class="al-label" for="emailDisplay">Email Address</label>
                  <input type="email" id="emailDisplay" class="al-input" value="{{ $alumni->email ?? '—' }}" readonly autocomplete="off"
                         style="background:var(--surface3);cursor:not-allowed;opacity:.7"/>
                </div>
                <div class="al-form-grid-2">
                  <div class="al-fg">
                    <label class="al-label" for="mobile">Mobile Number</label>
                    <input type="text" name="mobile" id="mobile" class="al-input" autocomplete="tel"
                      value="{{ old('mobile', $profile?->mobile ?? '') }}" placeholder="09xxxxxxxxx"/>
                  </div>
                  <div class="al-fg">
                    <label class="al-label" for="mobile2">Secondary Mobile</label>
                    <input type="text" name="mobile2" id="mobile2" class="al-input" autocomplete="tel"
                      value="{{ old('mobile2', $profile?->mobile2 ?? '') }}" placeholder="Optional"/>
                  </div>
                </div>
                <div class="al-fg">
                  <label class="al-label" for="address">Current Address</label>
                  <input type="text" name="address" id="address" class="al-input" autocomplete="street-address"
                    value="{{ old('address', $profile?->address ?? '') }}" placeholder="Street, Barangay, City"/>
                </div>
              </div>
            </div>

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
                  <label class="al-label" for="employmentStatus">Employment Status</label>
                  <select name="employment_status" id="employmentStatus" class="al-input">
                    @foreach(['Employed','Self-Employed','Unemployed','Student','Freelancer'] as $es)
                      <option value="{{ $es }}" {{ ($profile?->employment_status ?? '') === $es ? 'selected' : '' }}>{{ $es }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="al-form-grid-2">
                  <div class="al-fg">
                    <label class="al-label" for="company">Company / School</label>
                    <input type="text" name="company" id="company" class="al-input" autocomplete="organization"
                      value="{{ old('company', $profile?->company ?? '') }}" placeholder="Company name"/>
                  </div>
                  <div class="al-fg">
                    <label class="al-label" for="position">Position / Course</label>
                    <input type="text" name="position" id="position" class="al-input" autocomplete="off"
                      value="{{ old('position', $profile?->position ?? '') }}" placeholder="Job title or course"/>
                  </div>
                </div>
              </div>
            </div>

            <div class="al-form-actions">
              <button type="reset" class="al-btn-reset"><i class="fa fa-rotate-left"></i> Reset</button>
              <button type="submit" class="al-btn-save"><i class="fa fa-floppy-disk"></i> Save Changes</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    {{-- Security --}}
    <div class="al-tab-pane" id="pane-security">
      <div class="al-section-hd">
        <div class="al-section-title"><i class="fa fa-shield-halved"></i> Account Security</div>
      </div>
      <div class="al-form-card" style="max-width:560px">
        <div class="al-form-card-hd">
          <div class="al-form-card-hd-icon"><i class="fa fa-lock"></i></div>
          <div>
            <div class="al-form-card-title">Change Password</div>
            <div class="al-form-card-sub">Keep your account secure with a strong password</div>
          </div>
        </div>
        <div class="al-form-card-body">
          <form method="POST" action="{{ route('alumnus.password.update') }}">
            @csrf @method('PUT')
            <div class="al-fg">
              <label class="al-label" for="currentPassword">Current Password</label>
              <input type="password" name="current_password" id="currentPassword" class="al-input" autocomplete="current-password" placeholder="Enter current password"/>
            </div>
            <div class="al-fg">
              <label class="al-label" for="newPassword">New Password</label>
              <input type="password" name="new_password" id="newPassword" class="al-input" autocomplete="new-password" placeholder="Minimum 8 characters"/>
            </div>
            <div class="al-fg">
              <label class="al-label" for="newPasswordConfirm">Confirm New Password</label>
              <input type="password" name="new_password_confirmation" id="newPasswordConfirm" class="al-input" autocomplete="new-password" placeholder="Re-enter new password"/>
            </div>
            <div class="al-form-actions">
              <button type="submit" class="al-btn-save"><i class="fa fa-lock"></i> Update Password</button>
            </div>
          </form>
        </div>
      </div>
    </div>

  </main>
</div>

<div class="al-modal-overlay" id="ybModalOverlay">
  <div class="al-modal" id="ybModal">
    <button class="al-modal-close" id="ybModalClose" aria-label="Close">
      <i class="fa fa-xmark"></i>
    </button>
    <div class="al-modal-scroll">
      <div id="ybModalContent"></div>
    </div>
  </div>
</div>

<div class="al-pdf-modal-overlay" id="alPdfModalOverlay" onclick="if(event.target===this) closePdfPreview()">
  <div class="al-pdf-modal">
    <div class="al-pdf-modal-hd">
      <div class="al-pdf-modal-title"><i class="fa fa-file-pdf"></i> Yearbook Preview</div>
      <button class="al-modal-close" onclick="closePdfPreview()" aria-label="Close"><i class="fa fa-xmark"></i></button>
    </div>
    <iframe id="alPdfFrame" class="al-pdf-frame" src="about:blank"></iframe>
    <div class="al-pdf-modal-ft">
      <a id="alPdfDownloadLink" href="#" class="al-yb-btn al-yb-btn-dl" target="_blank">
        <i class="fa fa-download"></i> Download
      </a>
    </div>
  </div>
</div>

<button class="al-chat-fab" id="alChatFab" aria-label="Support Chat">
  <i class="fa fa-comments"></i>
  <span class="al-chat-fab-badge" id="alChatBadge" style="display:none">0</span>
</button>

<div class="al-chat-panel" id="alChatPanel">
  <div class="al-chat-panel-hd">
    <div>
      <div class="al-chat-panel-title"><i class="fa fa-headset"></i> NAVS Support</div>
      <div class="al-chat-panel-sub">AI Assistant · Admin Support</div>
    </div>
    <button class="al-chat-panel-close" id="alChatClose" aria-label="Close chat">
      <i class="fa fa-xmark"></i>
    </button>
  </div>

  <div class="al-chat-quick">
    <button class="al-chat-qbtn al-chat-qbtn-primary" id="alYbReqBtn">
      <i class="fa fa-book-open"></i> Request Yearbook
    </button>
    <button class="al-chat-qbtn al-chat-qbtn-outline" id="alAskBtn">
      <i class="fa fa-circle-question"></i> Ask a Question
    </button>
  </div>

  <div class="al-chat-messages" id="alChatMessages">
    <div class="al-chat-empty">
      <i class="fa fa-headset"></i>
      <p>Hi {{ explode(' ', $alumni->name ?? 'Alumni')[0] }}!<br>How can we help you today?</p>
    </div>
  </div>

  <div class="al-chat-closed-note" id="alChatClosed" style="display:none">
    <i class="fa fa-lock"></i> This conversation has been closed by the admin.
  </div>

  <div class="al-chat-attach-preview" id="alAttachPreview" style="display:none">
    <i class="fa fa-paperclip"></i>
    <span id="alAttachName"></span>
    <button type="button" class="al-chat-attach-remove" id="alAttachRemove"><i class="fa fa-xmark"></i></button>
  </div>

  <div class="al-chat-input-area" id="alChatInputArea">
    <input type="file" id="alAttachInput" accept="image/*" style="display:none"/>
    <button type="button" class="al-chat-attach-btn" id="alAttachBtn" title="Attach a photo" aria-label="Attach a photo">
      <i class="fa fa-paperclip"></i>
    </button>
    <textarea id="alChatInput" class="al-chat-textarea" rows="1"
      placeholder="Type a message here…"></textarea>
    <button class="al-chat-send-btn" id="alChatSend" aria-label="Send">
      <i class="fa fa-paper-plane"></i>
    </button>
  </div>
</div>

<script>
  window.__YEARBOOKS__  = {!! $yearbookJson ?? '{}' !!};
  window.__BATCH_YEAR__ = {{ $alumni?->year_graduated ?? 'null' }};
  window.__INITIAL__    = '{{ strtoupper(substr($alumni?->name ?? "A", 0, 1)) }}';
  window.__CSRF__       = '{{ csrf_token() }}';
  window.__ROUTES__ = {
    chatGet:    '{{ route("alumnus.chat.get") }}',
    chatSend:   '{{ route("alumnus.chat.send") }}',
    chatPoll:   '{{ route("alumnus.chat.poll") }}',
    chatUnread: '{{ route("alumnus.chat.unread") }}',
    ybRequest:  '{{ route("alumnus.chat.request.yearbook") }}',
  };
</script>
<script src="{{ asset('js/alumnus/dashboard.js') }}"></script>
</body>
</html>