@extends('layouts.alumnus')

@section('page-title', 'Account Security')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/alumnus/settings.css') }}">
@endpush

@section('content')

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
          <span class="al-hero-stat-val"><i class="fa fa-shield-halved"></i></span>
          <span class="al-hero-stat-lbl">Account Security</span>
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

    <div class="al-section-hd">
      <div class="al-section-title"><i class="fa fa-shield-halved"></i> Account Security</div>
    </div>
    <div class="al-form-card al-settings-card">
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

  </main>

@endsection

@push('scripts')
  <script src="{{ asset('js/alumnus/settings.js') }}"></script>
@endpush