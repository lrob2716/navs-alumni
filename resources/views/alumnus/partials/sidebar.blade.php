<aside class="al-sidebar" id="alSidebar">

  <div class="al-sb-brand">
    <div class="al-sb-logo">
      <img src="{{ asset('images/navslogo-web.png') }}" alt="NAVS logo"/>
    </div>
    <div>
      <div class="al-sb-title">Digital Archive &amp; NAVS</div>
      <div class="al-sb-sub">Alumni Communication System</div>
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
      <div class="al-sb-role">{{ $alumni->strand ?? '—' }} · Class of {{ $alumni->year_graduated ?? '—' }}</div>
    </div>
  </div>

  <nav class="al-sb-nav" aria-label="Alumni">
    <a href="{{ route('alumnus.dashboard') }}" class="al-sb-item {{ request()->routeIs('alumnus.dashboard') ? 'active' : '' }}">
      <i class="fa fa-table-columns"></i> Dashboard
    </a>
    <a href="{{ route('alumnus.announcements') }}" class="al-sb-item {{ request()->routeIs('alumnus.announcements') ? 'active' : '' }}">
      <i class="fa fa-bullhorn"></i> Announcements
    </a>
    <a href="{{ route('alumnus.yearbooks') }}" class="al-sb-item {{ request()->routeIs('alumnus.yearbooks') ? 'active' : '' }}">
      <i class="fa fa-book-open"></i> Yearbooks &amp; Events
    </a>

    <div class="al-sb-section">Account</div>
    <a href="{{ route('alumnus.profile') }}" class="al-sb-item {{ request()->routeIs('alumnus.profile') ? 'active' : '' }}">
      <i class="fa fa-circle-user"></i> My Profile
    </a>
    <a href="{{ route('alumnus.settings') }}" class="al-sb-item {{ request()->routeIs('alumnus.settings') ? 'active' : '' }}">
      <i class="fa fa-shield-halved"></i> Security
    </a>
  </nav>

  <div class="al-sb-footer">
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="al-sb-logout">
        <i class="fa fa-right-from-bracket"></i> Log Out
      </button>
    </form>
  </div>

</aside>
