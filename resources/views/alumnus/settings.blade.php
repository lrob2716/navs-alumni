@extends('layouts.alumnus')

@section('page-title', 'Account Security')

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/alumnus/settings.css') }}?v={{ filemtime(public_path('css/alumnus/settings.css')) }}">
@endpush

@section('content')

  <main class="al-content" id="main-content" tabindex="-1">

    <div class="al-page-hd">
      <div>
        <h1>Security</h1>
        <p>Keep your account safe by changing your password regularly.</p>
      </div>
    </div>

    @include('alumnus.partials.flash')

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
            <input type="password" name="new_password" id="newPassword" class="al-input" autocomplete="new-password" placeholder="At least 12 characters" minlength="12" maxlength="128"/>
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
  <script src="{{ asset('js/alumnus/settings.js') }}?v={{ filemtime(public_path('js/alumnus/settings.js')) }}"></script>
@endpush