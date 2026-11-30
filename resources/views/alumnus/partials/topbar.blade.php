<header class="al-header">
  <div class="al-header-left">
    <button class="al-hamburger" id="alHamburger" onclick="toggleSidebar()" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
    <img src="{{ asset('images/navslogo-web.png') }}" alt="" class="al-header-logo">
    <div style="min-width:0;">
      <div class="al-page-title">@yield('page-title', 'Dashboard')</div>
      <div class="al-page-sub">Digital Archive &amp; NAVS Alumni Communication System</div>
    </div>
  </div>
  <div class="al-header-right">
    <button type="button" class="al-header-btn" id="alThemeBtn" aria-label="Switch to dark mode" aria-pressed="false" title="Dark mode">
      <i class="fa fa-moon" id="alThemeIcon" aria-hidden="true"></i>
    </button>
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
    <a href="{{ route('alumnus.profile') }}" class="al-header-user">
      <div class="al-header-avatar" id="headerAvatar">
        @if($profile?->photo)
          <img src="{{ asset('storage/'.$profile->photo) }}" alt="Photo"/>
        @else
          {{ strtoupper(substr($alumni->name ?? 'G', 0, 1)) }}
        @endif
      </div>
      <div>
        <span class="al-header-uname">{{ $alumni->name ?? 'Guest' }}</span>
        <span class="al-header-urole">Alumni · {{ $alumni->year_graduated ?? '—' }}</span>
      </div>
    </a>
  </div>
</header>
