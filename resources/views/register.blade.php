<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NAVS Alumni – Register</title>
  <link rel="stylesheet" href="{{ asset('css/login.css') }}">
  <link rel="stylesheet" href="{{ asset('css/register.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <style>
    #rainCanvas,
    .bg-animation,
    .bg-animation *,
    .blob { pointer-events: none !important; }

    .login-wrapper,
    .login-card,
    .card-body,
    .reg-step-content,
    .reg-btn-row { position: relative; z-index: 10; }

    .btn-login,
    .reg-btn-back { position: relative; z-index: 20; cursor: pointer; }

    /* ── Password wrapper — must be relative so toggle is positioned inside ── */
    .input-wrap {
      position: relative;
      z-index: 10;
    }

    /* ── Eye toggle button ── */
    .toggle-pass {
      position: absolute;
      right: 0;
      top: 0;
      bottom: 0;
      width: 44px;
      background: none;
      border: none;
      cursor: pointer !important;
      color: rgba(26,26,26,.45);
      font-size: 15px;
      z-index: 30;
      display: flex;
      align-items: center;
      justify-content: center;
      pointer-events: all !important;
      -webkit-tap-highlight-color: transparent;
    }
    .toggle-pass:hover { color: #9b1c1c; }
    .toggle-pass:focus { outline: none; }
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
        <div class="alert-error"
          style="background:rgba(22,163,74,.10);border-color:rgba(22,163,74,.30);color:#15803d;">
          <i class="fa fa-circle-check"></i> {{ session('success') }}
        </div>
      @endif

      @if($errors->any())
        <div class="alert-error" id="serverError">
          <i class="fa fa-circle-exclamation"></i> {{ $errors->first() }}
        </div>
      @endif

      <form id="registerForm" method="POST" action="{{ route('register') }}">
        @csrf

        {{-- Step indicators --}}
        <div class="reg-steps">
          <div class="reg-step active" id="step1Dot">
            <span>1</span><small>Account</small>
          </div>
          <div class="reg-step-line"></div>
          <div class="reg-step" id="step2Dot">
            <span>2</span><small>Education</small>
          </div>
          <div class="reg-step-line"></div>
          <div class="reg-step" id="step3Dot">
            <span>3</span><small>Confirm</small>
          </div>
        </div>

        {{-- ── STEP 1 ── --}}
        <div class="reg-step-content active" id="regStep1">
          <p class="reg-step-title">Account Information</p>

          <div class="field-group">
            <label class="field-label"><span class="lbl-dot"></span> Full Name</label>
            <div class="input-wrap">
              <i class="fa fa-user input-icon"></i>
              <input type="text" name="name" class="field-input"
                placeholder="e.g. Jamaica Mae Ventura"
                value="{{ old('name') }}"/>
              <div class="input-glow-bar"></div>
            </div>
          </div>

          <div class="field-group">
            <label class="field-label">
              <span class="lbl-dot" style="background:#c8960c"></span> Email Address
            </label>
            <div class="input-wrap">
              <i class="fa fa-envelope input-icon"></i>
              <input type="email" name="email" class="field-input"
                placeholder="your@email.com"
                value="{{ old('email') }}"/>
              <div class="input-glow-bar"></div>
            </div>
          </div>

          {{-- Password with eye toggle --}}
          <div class="field-group">
            <label class="field-label">
              <span class="lbl-dot" style="background:#1a5c2a"></span> Password
            </label>
            <div style="position:relative; display:flex; align-items:center;">
              <i class="fa fa-lock" style="position:absolute;left:14px;z-index:5;pointer-events:none;color:rgba(26,26,26,.4);font-size:14px;"></i>
              <input type="password" name="password" id="regPassword"
                class="field-input" placeholder="At least 8 characters"
                style="padding-left:40px; padding-right:48px; width:100%;"/>
              <button type="button" id="toggleRegPass"
                style="position:absolute;right:0;top:0;bottom:0;width:48px;
                       background:none;border:none;cursor:pointer;z-index:99;
                       display:flex;align-items:center;justify-content:center;
                       color:rgba(26,26,26,.45);font-size:15px;
                       pointer-events:all !important;">
                <i class="fa fa-eye" id="regEyeIcon"></i>
              </button>
            </div>
            <div class="reg-strength-wrap" id="regStrengthWrap" style="display:none;margin-top:6px;">
              <div class="reg-strength-bar" id="regStrengthBar"></div>
              <span class="reg-strength-label" id="regStrengthLabel"></span>
            </div>
          </div>

          {{-- Confirm Password with eye toggle --}}
          <div class="field-group">
            <label class="field-label">
              <span class="lbl-dot" style="background:#7c3aed"></span> Confirm Password
            </label>
            <div style="position:relative; display:flex; align-items:center;">
              <i class="fa fa-lock" style="position:absolute;left:14px;z-index:5;pointer-events:none;color:rgba(26,26,26,.4);font-size:14px;"></i>
              <input type="password" name="password_confirmation" id="regConfirm"
                class="field-input" placeholder="Re-enter password"
                style="padding-left:40px; padding-right:48px; width:100%;"/>
              <button type="button" id="toggleRegConfirm"
                style="position:absolute;right:0;top:0;bottom:0;width:48px;
                       background:none;border:none;cursor:pointer;z-index:99;
                       display:flex;align-items:center;justify-content:center;
                       color:rgba(26,26,26,.45);font-size:15px;
                       pointer-events:all !important;">
                <i class="fa fa-eye" id="regConfirmEyeIcon"></i>
              </button>
            </div>
          </div>

          <div class="reg-btn-row">
            <a href="{{ route('login') }}" class="btn-login reg-btn-back"
               style="display:flex;align-items:center;justify-content:center;gap:8px;text-decoration:none;">
              <i class="fa fa-arrow-left" style="font-size:12px;"></i>
              <span>Back</span>
            </a>
            <button type="button" class="btn-login" style="flex:2;" id="nextStep1">
              <span class="btn-text">Next</span>
              <i class="fa fa-arrow-right btn-icon"></i>
              <div class="btn-shimmer"></div>
            </button>
          </div>
        </div>

        {{-- ── STEP 2 ── --}}
        <div class="reg-step-content" id="regStep2">
          <p class="reg-step-title">Education Details</p>

          <div class="field-group">
            <label class="field-label"><span class="lbl-dot"></span> Academic Strand</label>
            <div class="input-wrap">
              <i class="fa fa-graduation-cap input-icon"></i>
              <select name="strand" class="field-input reg-select">
                <option value="" disabled selected>Select your strand</option>
                @foreach(['STEM','ABM','HUMSS','GAS','TVL'] as $s)
                  <option value="{{ $s }}" {{ old('strand') === $s ? 'selected' : '' }}>{{ $s }}</option>
                @endforeach
              </select>
              <div class="input-glow-bar"></div>
            </div>
          </div>

          <div class="field-group">
            <label class="field-label">
              <span class="lbl-dot" style="background:#c8960c"></span> Year Graduated
            </label>
            <div class="input-wrap">
              <i class="fa fa-calendar input-icon"></i>
              <input type="number" name="year_graduated" class="field-input"
                placeholder="e.g. 2023" min="1990" max="{{ date('Y') }}"
                value="{{ old('year_graduated') }}"/>
              <div class="input-glow-bar"></div>
            </div>
          </div>

          <div class="field-group">
            <label class="field-label">
              <span class="lbl-dot" style="background:#1a5c2a"></span>
              Student ID <span style="opacity:.50;font-weight:400;text-transform:none;letter-spacing:0">(optional)</span>
            </label>
            <div class="input-wrap">
              <i class="fa fa-id-card input-icon"></i>
              <input type="text" name="student_id" class="field-input"
                placeholder="e.g. 2023-ABM-1234"
                value="{{ old('student_id') }}"/>
              <div class="input-glow-bar"></div>
            </div>
          </div>

          <div class="reg-btn-row">
            <button type="button" class="btn-login reg-btn-back" id="backStep2">
              <i class="fa fa-arrow-left" style="font-size:12px;margin-right:4px;"></i>
              <span>Back</span>
            </button>
            <button type="button" class="btn-login" style="flex:2;" id="nextStep2">
              <span class="btn-text">Next</span>
              <i class="fa fa-arrow-right btn-icon"></i>
              <div class="btn-shimmer"></div>
            </button>
          </div>
        </div>

        {{-- ── STEP 3 ── --}}
        <div class="reg-step-content" id="regStep3">
          <p class="reg-step-title">Confirm &amp; Submit</p>

          <div class="reg-confirm-box">
            <div class="reg-confirm-row">
              <span class="reg-confirm-label"><i class="fa fa-user"></i> Name</span>
              <span class="reg-confirm-val" id="cName">—</span>
            </div>
            <div class="reg-confirm-row">
              <span class="reg-confirm-label"><i class="fa fa-envelope"></i> Email</span>
              <span class="reg-confirm-val" id="cEmail">—</span>
            </div>
            <div class="reg-confirm-row">
              <span class="reg-confirm-label"><i class="fa fa-graduation-cap"></i> Strand</span>
              <span class="reg-confirm-val" id="cStrand">—</span>
            </div>
            <div class="reg-confirm-row">
              <span class="reg-confirm-label"><i class="fa fa-calendar"></i> Year</span>
              <span class="reg-confirm-val" id="cYear">—</span>
            </div>
          </div>

          <p class="reg-note">
            <i class="fa fa-circle-info"></i>
            Your account will be reviewed by the admin before it is fully activated.
          </p>

          <div class="reg-btn-row">
            <button type="button" class="btn-login reg-btn-back" id="backStep3">
              <i class="fa fa-arrow-left" style="font-size:12px;margin-right:4px;"></i>
              <span>Back</span>
            </button>
            <button type="submit" class="btn-login" style="flex:2;">
              <span class="btn-text">Create Account</span>
              <i class="fa fa-check btn-icon"></i>
              <div class="btn-shimmer"></div>
            </button>
          </div>
        </div>

      </form>

      <div class="login-footer" style="margin-top:20px">
        Already have an account?
        <a href="{{ route('login') }}" class="reg-login-link"> Sign In</a>
        <br/><br/>
        Northern Antique Vocational School &copy; {{ date('Y') }}
      </div>

    </div>
  </div>
</div>

<script src="{{ asset('js/login.js') }}"></script>
<script src="{{ asset('js/register.js') }}"></script>
</body>
</html>