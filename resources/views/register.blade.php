<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NAVS Alumni – Register</title>
  <link rel="stylesheet" href="{{ asset('css/login.css') }}">
  <link rel="stylesheet" href="{{ asset('css/register.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <script type="module" src="https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.4/dist/turbo.es2017.esm.js"></script>
  <style>
    #rainCanvas { pointer-events: none !important; }
    .bg-animation { pointer-events: none !important; }
    .blob { pointer-events: none !important; }
    .login-wrapper { position: relative; z-index: 10; }
    .login-card { position: relative; z-index: 10; }
    .card-body { position: relative; z-index: 10; }
    .input-wrap { position: relative; z-index: 10; }
    .reg-step-content { position: relative; z-index: 10; }
    .reg-btn-row { position: relative; z-index: 10; }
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
      z-index: 50;
      padding: 8px;
      line-height: 1;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .toggle-pass:hover { color: #9b1c1c; }
    .btn-login {
      position: relative;
      z-index: 10;
      cursor: pointer;
    }
    .reg-btn-back {
      position: relative;
      z-index: 10;
      cursor: pointer;
    }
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

      <form id="registerForm" method="POST" action="{{ route('register') }}" data-turbo="false">
        @csrf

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

        <!-- STEP 1 -->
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

          <div class="field-group">
            <label class="field-label">
              <span class="lbl-dot" style="background:#1a5c2a"></span> Password
            </label>
            <div class="input-wrap">
              <i class="fa fa-lock input-icon"></i>
              <input type="password" name="password" id="regPassword"
                class="field-input" placeholder="At least 8 characters"/>
              <button type="button" class="toggle-pass" id="toggleRegPass">
                <i class="fa fa-eye" id="regEyeIcon"></i>
              </button>
              <div class="input-glow-bar"></div>
            </div>
            <div class="reg-strength-wrap" id="regStrengthWrap" style="display:none">
              <div class="reg-strength-bar" id="regStrengthBar"></div>
              <span class="reg-strength-label" id="regStrengthLabel"></span>
            </div>
          </div>

          <div class="field-group">
            <label class="field-label">
              <span class="lbl-dot" style="background:#7c3aed"></span> Confirm Password
            </label>
            <div class="input-wrap">
              <i class="fa fa-lock input-icon"></i>
              <input type="password" name="password_confirmation" id="regConfirm"
                class="field-input" placeholder="Re-enter password"/>
              <div class="input-glow-bar"></div>
            </div>
          </div>

          <div class="reg-btn-row">
            <a href="{{ route('login') }}" class="btn-login reg-btn-back"
               style="display:flex;align-items:center;justify-content:center;gap:8px;text-decoration:none;">
              <i class="fa fa-arrow-left" style="font-size:12px;"></i>
              <span>Back</span>
            </a>
            <button type="button" class="btn-login" style="flex:2;" onclick="goStep(2)">
              <span class="btn-text">Next</span>
              <i class="fa fa-arrow-right btn-icon"></i>
              <div class="btn-shimmer"></div>
            </button>
          </div>
        </div>

        <!-- STEP 2 -->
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
              Student ID
              <span style="opacity:.50;font-weight:400;text-transform:none;letter-spacing:0">(optional)</span>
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
            <button type="button" class="btn-login reg-btn-back" onclick="goStep(1)">
              <i class="fa fa-arrow-left" style="font-size:12px;margin-right:4px;"></i>
              <span>Back</span>
            </button>
            <button type="button" class="btn-login" style="flex:2;" onclick="goStep(3)">
              <span class="btn-text">Next</span>
              <i class="fa fa-arrow-right btn-icon"></i>
              <div class="btn-shimmer"></div>
            </button>
          </div>
        </div>

        <!-- STEP 3 -->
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
            <button type="button" class="btn-login reg-btn-back" onclick="goStep(2)">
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