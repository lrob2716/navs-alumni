<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NAVS Alumni – Login</title>
  <link rel="stylesheet" href="{{ asset('css/login.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <script type="module" src="https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.4/dist/turbo.es2017.esm.js"></script>
  <style>
    /* Background layers — never intercept clicks */
    #rainCanvas,
    .bg-animation,
    .bg-animation *,
    .blob {
      pointer-events: none !important;
    }

    /* Ensure the whole foreground stack is above the canvas */
    .login-wrapper {
      position: relative;
      z-index: 10;
    }
    .login-card {
      position: relative;
      z-index: 10;
    }
    .card-body {
      position: relative;
      z-index: 10;
    }

    /* Password toggle — sits inside input-wrap, must be clickable */
    .input-wrap {
      position: relative;
      z-index: 10;
    }
    .toggle-pass {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      color: rgba(26,26,26,.40);
      font-size: 14px;
      /* keep above the input but inside the same stacking context */
      z-index: 20;
      padding: 8px;
      line-height: 1;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .toggle-pass:hover { color: #9b1c1c; }
  </style>
</head>
<body>

<div class="bg-animation">
  <div class="aurora"></div>
  <div class="blob blob1"></div>
  <div class="blob blob2"></div>
  <div class="blob blob3"></div>
  <div class="blob blob4"></div>
  <div class="blob blob5"></div>
  <canvas id="rainCanvas"></canvas>
</div>

<div class="loader-overlay" id="loaderOverlay">
  <div class="loader-content">
    <div class="loader-ring-wrap">
      <div class="ring"></div>
      <div class="ring"></div>
      <div class="ring"></div>
      <div class="loader-logo">
        <img src="{{ asset('images/navslogo.png') }}" alt="NAVS Logo"/>
      </div>
    </div>
    <p class="loader-text">
      Authenticating<span class="dots"><span>.</span><span>.</span><span>.</span></span>
    </p>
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
      <h1 class="brand-title">NAVS Alumni</h1>
      <p class="brand-sub">Admin Portal</p>
      <div class="banner-dots">
        <span></span><span></span><span></span><span></span><span></span>
      </div>
    </div>

    <div class="card-body">

      @if(session('success'))
        <div class="alert-error"
          style="background:rgba(22,163,74,.10);border-color:rgba(22,163,74,.30);color:#15803d;">
          <i class="fa fa-circle-check"></i> {{ session('success') }}
        </div>
      @endif

      @if($errors->any())
        <div class="alert-error">
          <i class="fa fa-circle-exclamation"></i> {{ $errors->first() }}
        </div>
      @endif

      <form id="loginForm" method="POST" action="{{ route('login') }}" data-turbo="false">
        @csrf

        <div class="field-group">
          <label class="field-label">
            <span class="lbl-dot"></span> Username or Email
          </label>
          <div class="input-wrap">
            <i class="fa fa-user input-icon"></i>
            <input type="text" name="email" class="field-input"
              placeholder="Enter your email address"
              value="{{ old('email') }}" required autocomplete="off"/>
            <div class="input-glow-bar"></div>
          </div>
        </div>

        <div class="field-divider"><span>secure login</span></div>

        <div class="field-group">
          <label class="field-label">
            <span class="lbl-dot" style="background:var(--green)"></span> Password
          </label>
          <div style="position:relative; display:flex; align-items:center;">
            <i class="fa fa-lock input-icon" style="position:absolute;left:14px;z-index:5;pointer-events:none;color:rgba(26,26,26,.4);font-size:14px;"></i>
            <input type="password" name="password" id="passwordInput"
              class="field-input" placeholder="Enter your password" required
              style="padding-left:40px; padding-right:48px; width:100%;"/>
            <button type="button" id="togglePass"
              style="position:absolute;right:0;top:0;bottom:0;width:48px;
                     background:none;border:none;cursor:pointer;z-index:99;
                     display:flex;align-items:center;justify-content:center;
                     color:rgba(26,26,26,.45);font-size:15px;
                     pointer-events:all !important;">
              <i class="fa fa-eye" id="eyeIcon"></i>
            </button>
          </div>
        </div>

        <div class="remember-row">
          <label class="remember-label">
            <input type="checkbox" name="remember" class="remember-check"/>
            <span class="check-custom"></span>
            <span>Remember me</span>
          </label>
          <a href="#" class="forgot-link">Forgot password?</a>
        </div>

        <button type="submit" class="btn-login" id="loginBtn">
          <span class="btn-text">Sign In</span>
          <i class="fa fa-arrow-right btn-icon"></i>
          <div class="btn-shimmer"></div>
        </button>
        <div class="btn-accent"></div>

      </form>

      <div class="login-divider"><span>or</span></div>

      <a href="{{ route('register') }}" class="btn-register">
        <i class="fa fa-user-plus"></i>
        <span>Create Alumni Account</span>
      </a>

      <div class="login-footer">
        <div class="footer-badges">
          <span class="fbadge fbadge-red"><i class="fa fa-shield-halved"></i> Secure</span>
          <span class="fbadge fbadge-green"><i class="fa fa-circle-check"></i> Verified</span>
        </div>
        Northern Antique Vocational School &copy; {{ date('Y') }}
      </div>

    </div>
  </div>
</div>

<script src="{{ asset('js/login.js') }}"></script>
</body>
</html>