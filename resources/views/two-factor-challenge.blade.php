<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="robots" content="noindex">
  <title>Two-step sign-in · NAVS Alumni</title>
  <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
  <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}?v={{ filemtime(public_path('css/fontawesome/css/all.min.css')) }}">
</head>
<body>
@include('partials.maintenance-banner')
<div class="auth">
  @include('partials.auth-brand', ['lede' => 'One more step keeps staff accounts safe, even if a password leaks.'])
  <main class="auth-panel" id="main-content">
    <div class="auth-form-wrap">
      <p class="auth-eyebrow">Two-step sign-in</p>
      <h1 class="auth-title">Enter your code</h1>
      <p class="auth-sub">Open your authenticator app and type the 6-digit code for <strong>NAVS Alumni</strong>. Lost your phone? Type one of your recovery codes instead.</p>

      @if($errors->any())
        <div class="auth-alert" role="alert"><i class="fa fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span></div>
      @endif

      <form method="POST" action="{{ route('two-factor.verify') }}" novalidate>
        @csrf
        <div class="auth-field">
          <label class="auth-label" for="code">Code</label>
          <div class="auth-control">
            <i class="fa fa-shield-halved"></i>
            <input type="text" id="code" name="code" class="auth-input" inputmode="numeric" autocomplete="one-time-code"
                   maxlength="32" required autofocus placeholder="123456"/>
          </div>
        </div>
        <button type="submit" class="auth-btn auth-btn-primary"><span>Verify and sign in</span> <i class="fa fa-arrow-right"></i></button>
      </form>
      <p class="auth-foot"><a href="{{ route('login') }}" class="auth-link">Start over</a></p>
    </div>
  </main>
</div>
</body>
</html>
