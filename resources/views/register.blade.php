<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NAVS Alumni – Register</title>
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

<div class="login-wrapper">
  <div class="login-card reg-card">

    <div class="card-banner">
      <div class="banner-shimmer"></div>
      <div class="logo-wrap">
        <div class="logo-ring-outer"></div>
        <div class="logo-ring-inner"></div>
        <img src="{{ asset('images/navslogo.png') }}" alt="NAVS Logo" class="logo-img"/>
      </div>
      <h1 class="brand-title">NAVS Alumni</h1>
      <p class="brand-sub">Alumni Registration</p>
      <div class="banner-dots">
        <span></span><span></span><span></span><span></span><span></span>
      </div>
    </div>

    <div class="card-body">

      @if(session('success'))
        <div class="alert-error" style="background:rgba(22,163,74,.10);border-color:rgba(22,163,74,.30);color:#15803d;">
          <i class="fa fa-circle-check"></i> {{ session('success') }}
        </div>
      @endif
      @if($errors->any())
        <div class="alert-error">
          <i class="fa fa-triangle-exclamation"></i> {{ $errors->first() }}
        </div>
      @endif

      <div class="reg-progress-wrap">
        <div class="reg-progress-label">
          <span id="progressText">Step 1 of 2 — Account Info</span>
          <span id="progressPct">50%</span>
        </div>
        <div class="reg-progress-bar">
          <div class="reg-progress-fill" id="progressFill" style="width:50%"></div>
        </div>
      </div>

      <form method="POST" action="{{ route('register') }}" id="regForm" novalidate>
        @csrf

        <div class="reg-step-content" id="regStep1">
          <p class="reg-step-title">
            <span class="reg-step-tab"><i class="fa fa-user"></i> Step 1</span>
            Account Information
          </p>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="field-group" style="margin-bottom:0">
              <label class="field-label" for="regFirstName"><span class="lbl-dot"></span> First Name</label>
              <div class="input-wrap">
                <i class="fa fa-user input-icon"></i>
                <input type="text" name="first_name" id="regFirstName" class="field-input"
                  placeholder="e.g. Juan"
                  value="{{ old('first_name') }}" autocomplete="given-name"/>
                <div class="input-glow-bar"></div>
              </div>
            </div>
            <div class="field-group" style="margin-bottom:0">
              <label class="field-label" for="regLastName"><span class="lbl-dot"></span> Last Name</label>
              <div class="input-wrap">
                <i class="fa fa-user input-icon"></i>
                <input type="text" name="last_name" id="regLastName" class="field-input"
                  placeholder="e.g. Dela Cruz"
                  value="{{ old('last_name') }}" autocomplete="family-name"/>
                <div class="input-glow-bar"></div>
              </div>
            </div>
          </div>

          <div class="field-group">
            <label class="field-label" for="regEmail"><span class="lbl-dot" style="background:var(--gold)"></span> Email Address</label>
            <div class="input-wrap">
              <i class="fa fa-envelope input-icon"></i>
              <input type="email" name="email" id="regEmail" class="field-input"
                placeholder="you@example.com"
                value="{{ old('email') }}" autocomplete="email"/>
              <div class="input-glow-bar"></div>
            </div>
          </div>

          <div class="field-group">
            <label class="field-label" for="regPass"><span class="lbl-dot" style="background:var(--green)"></span> Password</label>
            <div class="input-wrap">
              <i class="fa fa-lock input-icon"></i>
              <input type="password" name="password" id="regPass" class="field-input"
                placeholder="Minimum 8 characters" autocomplete="new-password"/>
              <button type="button" class="toggle-pass" id="toggleRegPass" tabindex="-1" aria-label="Show or hide password">
                <i class="fa fa-eye" id="regPassIcon"></i>
              </button>
              <div class="input-glow-bar"></div>
            </div>
            <div class="reg-strength-wrap" id="strengthWrap" style="display:none">
              <div class="reg-strength-bar"><div class="reg-strength-fill" id="strengthFill"></div></div>
              <span class="reg-strength-label" id="strengthLabel"></span>
            </div>
          </div>

          <div class="field-group">
            <label class="field-label" for="regConfirm"><span class="lbl-dot" style="background:#7c3aed"></span> Confirm Password</label>
            <div class="input-wrap">
              <i class="fa fa-lock input-icon"></i>
              <input type="password" name="password_confirmation" id="regConfirm" class="field-input"
                placeholder="Re-enter password" autocomplete="new-password"/>
              <button type="button" class="toggle-pass" id="toggleRegConfirm" tabindex="-1" aria-label="Show or hide password">
                <i class="fa fa-eye" id="regConfirmIcon"></i>
              </button>
              <div class="input-glow-bar"></div>
            </div>
          </div>

          <div class="reg-btn-row">
            <a href="{{ route('login') }}" class="reg-btn-back">
              <i class="fa fa-arrow-left" style="font-size:12px"></i> Back
            </a>
            <button type="button" class="btn-login" style="flex:2" id="nextStep1">
              <span class="btn-text">Continue</span>
              <i class="fa fa-arrow-right btn-icon"></i>
              <div class="btn-shimmer"></div>
            </button>
          </div>
        </div>

        <div class="reg-step-content" id="regStep2" style="display:none">
          <p class="reg-step-title">
            <span class="reg-step-tab"><i class="fa fa-graduation-cap"></i> Step 2</span>
            Education Details
          </p>

          <div class="field-group">
            <label class="field-label" for="regStrand"><span class="lbl-dot"></span> Academic Strand</label>
            <div class="input-wrap">
              <i class="fa fa-graduation-cap input-icon"></i>
              <select name="strand" id="regStrand" class="field-input reg-select">
                <option value="" disabled selected>Select your strand</option>
                @foreach(['STEM','ABM','HUMSS','GAS','TVL'] as $s)
                  <option value="{{ $s }}" {{ old('strand') === $s ? 'selected' : '' }}>{{ $s }}</option>
                @endforeach
              </select>
              <div class="input-glow-bar"></div>
            </div>
          </div>

          <div class="field-group">
            <label class="field-label" for="regYear"><span class="lbl-dot" style="background:var(--gold)"></span> Year Graduated</label>
            <div class="input-wrap">
              <i class="fa fa-calendar input-icon"></i>
              <input type="number" name="year_graduated" id="regYear" class="field-input"
                placeholder="e.g. 2023" min="1990" max="{{ date('Y') }}"
                value="{{ old('year_graduated') }}"/>
              <div class="input-glow-bar"></div>
            </div>
          </div>

          <div class="reg-btn-row">
            <button type="button" class="reg-btn-back" id="backStep2">
              <i class="fa fa-arrow-left" style="font-size:12px"></i> Back
            </button>
            <button type="submit" class="btn-login" style="flex:2">
              <span class="btn-text">Create Account</span>
              <i class="fa fa-user-plus btn-icon"></i>
              <div class="btn-shimmer"></div>
            </button>
          </div>
        </div>

      </form>

      <div class="login-footer" style="margin-top:14px">
        NAVS Alumni Portal &copy; {{ date('Y') }}
      </div>

    </div>
  </div>
</div>

<script src="{{ asset('js/register.js') }}"></script>
</body>
</html>