<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NAVS Alumni – Register</title>
  <link rel="stylesheet" href="{{ asset('css/login.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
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
      <div class="logo-wrap" style="width:108px;height:108px;">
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

        {{-- ── Step 1: Account Info ── --}}
        <div class="reg-step-content" id="regStep1">
          <p class="reg-step-title">
            <span class="reg-step-tab"><i class="fa fa-user"></i> Step 1</span>
            Account Information
          </p>

          {{-- First Name + Last Name row --}}
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="field-group" style="margin-bottom:0">
              <label class="field-label"><span class="lbl-dot"></span> First Name</label>
              <div class="input-wrap">
                <i class="fa fa-user input-icon"></i>
                <input type="text" name="first_name" id="regFirstName" class="field-input"
                  placeholder="e.g. Juan"
                  value="{{ old('first_name') }}" autocomplete="given-name"/>
                <div class="input-glow-bar"></div>
              </div>
            </div>
            <div class="field-group" style="margin-bottom:0">
              <label class="field-label"><span class="lbl-dot"></span> Last Name</label>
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
            <label class="field-label"><span class="lbl-dot" style="background:var(--gold)"></span> Email Address</label>
            <div class="input-wrap">
              <i class="fa fa-envelope input-icon"></i>
              <input type="email" name="email" class="field-input"
                placeholder="you@example.com"
                value="{{ old('email') }}" autocomplete="email"/>
              <div class="input-glow-bar"></div>
            </div>
          </div>

          <div class="field-group">
            <label class="field-label"><span class="lbl-dot" style="background:var(--green)"></span> Password</label>
            <div class="input-wrap">
              <i class="fa fa-lock input-icon"></i>
              <input type="password" name="password" id="regPass" class="field-input"
                placeholder="Minimum 8 characters" autocomplete="new-password"/>
              <button type="button" class="toggle-pass" id="toggleRegPass" tabindex="-1">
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
            <label class="field-label"><span class="lbl-dot" style="background:#7c3aed"></span> Confirm Password</label>
            <div class="input-wrap">
              <i class="fa fa-lock input-icon"></i>
              <input type="password" name="password_confirmation" id="regConfirm" class="field-input"
                placeholder="Re-enter password" autocomplete="new-password"/>
              <button type="button" class="toggle-pass" id="toggleRegConfirm" tabindex="-1">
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

        {{-- ── Step 2: Education Details ── --}}
        <div class="reg-step-content" id="regStep2" style="display:none">
          <p class="reg-step-title">
            <span class="reg-step-tab"><i class="fa fa-graduation-cap"></i> Step 2</span>
            Education Details
          </p>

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
            <label class="field-label"><span class="lbl-dot" style="background:var(--gold)"></span> Year Graduated</label>
            <div class="input-wrap">
              <i class="fa fa-calendar input-icon"></i>
              <input type="number" name="year_graduated" class="field-input"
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

<script>
function mkToggle(btnId, inputId, iconId) {
  document.getElementById(btnId).addEventListener('click', function() {
    var i = document.getElementById(inputId);
    var c = document.getElementById(iconId);
    i.type === 'password'
      ? (i.type = 'text',  c.className = 'fa fa-eye-slash')
      : (i.type = 'password', c.className = 'fa fa-eye');
  });
}
mkToggle('toggleRegPass',    'regPass',    'regPassIcon');
mkToggle('toggleRegConfirm', 'regConfirm', 'regConfirmIcon');

// Password strength
document.getElementById('regPass').addEventListener('input', function() {
  var v = this.value;
  var w = document.getElementById('strengthWrap');
  var f = document.getElementById('strengthFill');
  var l = document.getElementById('strengthLabel');
  if (!v) { w.style.display = 'none'; return; }
  w.style.display = 'flex';
  var score = 0;
  if (v.length >= 8)          score++;
  if (/[A-Z]/.test(v))        score++;
  if (/[0-9]/.test(v))        score++;
  if (/[^A-Za-z0-9]/.test(v)) score++;
  var levels = [
    { pct:'25%', color:'#ef4444', label:'Weak' },
    { pct:'50%', color:'#f97316', label:'Fair' },
    { pct:'75%', color:'#eab308', label:'Good' },
    { pct:'100%',color:'#22c55e', label:'Strong' },
  ];
  var lvl = levels[score - 1] || levels[0];
  f.style.width = lvl.pct;
  f.style.background = lvl.color;
  l.textContent = lvl.label;
  l.style.color = lvl.color;
});

// Step navigation
var s1    = document.getElementById('regStep1');
var s2    = document.getElementById('regStep2');
var bar   = document.getElementById('progressFill');
var pText = document.getElementById('progressText');
var pPct  = document.getElementById('progressPct');

document.getElementById('nextStep1').addEventListener('click', function() {
  var firstName = document.getElementById('regFirstName').value.trim();
  var lastName  = document.getElementById('regLastName').value.trim();
  var email = document.querySelector('[name="email"]').value.trim();
  var pass  = document.getElementById('regPass').value;
  var conf  = document.getElementById('regConfirm').value;
  if (!firstName)     { alert('Please enter your first name.'); return; }
  if (!lastName)      { alert('Please enter your last name.'); return; }
  if (!email)         { alert('Please enter your email address.'); return; }
  if (pass.length < 8){ alert('Password must be at least 8 characters.'); return; }
  if (pass !== conf)  { alert('Passwords do not match.'); return; }
  s1.style.display = 'none';
  s2.style.display = 'block';
  bar.style.width  = '100%';
  pText.textContent = 'Step 2 of 2 — Education Details';
  pPct.textContent  = '100%';
});

document.getElementById('backStep2').addEventListener('click', function() {
  s2.style.display = 'none';
  s1.style.display = 'block';
  bar.style.width  = '50%';
  pText.textContent = 'Step 1 of 2 — Account Info';
  pPct.textContent  = '50%';
});

(function() {
  var canvas = document.getElementById('rainCanvas');
  if (!canvas) return;
  var ctx = canvas.getContext('2d');
  var W, H;
  function resize() { W = canvas.width = window.innerWidth; H = canvas.height = window.innerHeight; }
  resize();
  window.addEventListener('resize', resize);
  var COLORS = [[255,220,130],[255,240,180],[180,220,255],[255,255,255],[200,230,255],[255,200,80]];
  function rc() { return COLORS[Math.floor(Math.random()*COLORS.length)]; }
  class P {
    constructor(born) { this.reset(born); }
    reset(born) {
      this.x = Math.random()*W; this.y = born ? Math.random()*H : H+20;
      this.r = 2+Math.random()*18; this.baseR = this.r;
      this.vx = (Math.random()-.5)*.25; this.vy = -(0.12+Math.random()*.38);
      this.alpha = 0; this.maxA = this.r>12 ? .06+Math.random()*.08 : .10+Math.random()*.18;
      this.phase = Math.random()*Math.PI*2; this.speed = .008+Math.random()*.015;
      this.color = rc(); this.life = 0; this.maxLife = 180+Math.random()*300;
    }
    update() {
      this.life++; this.phase += this.speed;
      this.r = this.baseR*(1+Math.sin(this.phase)*.12);
      var prog = this.life/this.maxLife;
      this.alpha = prog<.15 ? (prog/.15)*this.maxA : prog>.80 ? ((1-prog)/.20)*this.maxA : this.maxA;
      this.x += this.vx + Math.sin(this.phase*.7)*.18; this.y += this.vy;
      return this.life < this.maxLife && this.y > -50;
    }
    draw() {
      var g = ctx.createRadialGradient(this.x,this.y,0,this.x,this.y,this.r);
      var r = this.color[0], g2 = this.color[1], b = this.color[2];
      g.addColorStop(0, `rgba(${r},${g2},${b},${this.alpha})`);
      g.addColorStop(.5,`rgba(${r},${g2},${b},${this.alpha*.45})`);
      g.addColorStop(1, `rgba(${r},${g2},${b},0)`);
      ctx.beginPath(); ctx.arc(this.x,this.y,this.r,0,Math.PI*2);
      ctx.fillStyle = g; ctx.fill();
    }
  }
  var particles = Array.from({length:55}, () => new P(true));
  function animate() {
    ctx.clearRect(0,0,W,H);
    for (var i = particles.length-1; i >= 0; i--) {
      particles[i].draw();
      if (!particles[i].update()) particles[i] = new P(false);
    }
    requestAnimationFrame(animate);
  }
  animate();
})();
</script>
</body>
</html>