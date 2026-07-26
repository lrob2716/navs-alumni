<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NAVS Alumni – Login</title>
  <link rel="stylesheet" href="{{ asset('css/login.css') }}">
  <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}">
</head>
<body>

<div class="bg-animation" aria-hidden="true">
  <div class="blob blob1"></div>
  <div class="blob blob2"></div>
  <div class="blob blob3"></div>
  <div class="blob blob4"></div>
  <div class="blob blob5"></div>
  <canvas id="rainCanvas"></canvas>
</div>

<div class="loader-overlay" id="loaderOverlay" aria-hidden="true">
  <div class="loader-content">
    <div class="loader-ring-wrap">
      <div class="ring"></div>
      <div class="ring"></div>
      <div class="ring"></div>
      <div class="loader-logo">
        <img src="{{ asset('images/navslogo.png') }}" alt="NAVS Logo" class="logo-img"/>
      </div>
    </div>
    <p class="loader-text">Authenticating<span class="dots"><span>.</span><span>.</span><span>.</span></span></p>
  </div>
</div>

<div class="login-wrapper login-page">
  <div class="login-card">

    <div class="card-banner">
      <div class="banner-shimmer"></div>
      <div class="logo-wrap">
        <div class="logo-ring-outer"></div>
        <div class="logo-ring-inner"></div>
        <img src="{{ asset('images/navslogo.png') }}" alt="NAVS Logo" class="logo-img"/>
      </div>
      <h1 class="brand-title">NAVS Alumni Portal</h1>
      <p class="brand-sub">Northern Antique Vocational School</p>
    </div>

    <div class="card-body">

      @if($errors->any())
        <div class="alert-error">
          <i class="fa fa-circle-exclamation"></i> {{ $errors->first() }}
        </div>
      @endif

      @if(session('success'))
        <div class="alert-error" style="background:rgba(22,163,74,.10);border-color:rgba(22,163,74,.30);color:#15803d;">
          <i class="fa fa-circle-check"></i> {{ session('success') }}
        </div>
      @endif

      <form method="POST" action="{{ route('login') }}" id="loginForm" novalidate>
        @csrf

        <div class="field-group">
          <label class="field-label" for="email">
            <span class="lbl-dot" style="background:var(--gold)"></span> Email Address
          </label>
          <div class="input-wrap">
            <i class="fa fa-envelope input-icon"></i>
            <input type="email" id="email" name="email"
              class="field-input"
              placeholder="your@email.com"
              value="{{ old('email') }}"
              autocomplete="email"
              required/>
            <div class="input-glow-bar"></div>
          </div>
        </div>

        <div class="field-group">
          <label class="field-label" for="passwordInput">
            <span class="lbl-dot" style="background:var(--green)"></span> Password
          </label>
          <div class="input-wrap">
            <i class="fa fa-lock input-icon"></i>
            <input type="password" id="passwordInput" name="password"
              class="field-input"
              placeholder="Enter your password"
              autocomplete="current-password"
              required/>
            <button type="button" class="toggle-pass" id="togglePass" tabindex="-1" aria-label="Show or hide password">
              <i class="fa fa-eye" id="eyeIcon"></i>
            </button>
            <div class="input-glow-bar"></div>
          </div>
        </div>

        <div class="remember-row">
          <label class="remember-check" for="remember">
            <input type="checkbox" id="remember" name="remember"/>
            <span class="check-box"></span>
            <span class="remember-label">Remember me</span>
          </label>
        </div>

        <button type="submit" class="btn-login" id="loginBtn">
          <span class="btn-text">Sign In</span>
          <i class="fa fa-arrow-right btn-icon"></i>
          <div class="btn-shimmer"></div>
        </button>

        <div class="login-divider"><span>New to NAVS Alumni?</span></div>
        <a href="{{ route('register') }}" class="btn-register">
          <i class="fa fa-user-plus"></i>
          <span>Create an Account</span>
        </a>
      </form>

      <div class="login-footer">
        NAVS Alumni Portal &copy; {{ date('Y') }}
      </div>

    </div>
  </div>
</div>

<script src="{{ asset('js/login.js') }}"></script>
</body>
</html>