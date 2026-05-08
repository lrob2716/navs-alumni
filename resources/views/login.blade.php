<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NAVS Alumni – Login</title>
  <link rel="stylesheet" href="{{ asset('css/login.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
</head>
<body>

{{-- ── Animated background ── --}}
<div class="bg-animation" aria-hidden="true">
  <div class="blob blob1"></div>
  <div class="blob blob2"></div>
  <div class="blob blob3"></div>
  <div class="blob blob4"></div>
  <div class="blob blob5"></div>
  <canvas id="rainCanvas"></canvas>
</div>

{{-- ── Loader ── --}}
<div class="loader-overlay" id="loaderOverlay" aria-hidden="true">
  <div class="loader-content">
    <div class="loader-ring-wrap">
      <div class="ring"></div>
      <div class="ring"></div>
      <div class="ring"></div>
      <div class="loader-logo">
        <img src="{{ asset('images/navslogo.png') }}" alt="NAVS Logo"/>
      </div>
    </div>
    <p class="loader-text">Authenticating<span class="dots"><span>.</span><span>.</span><span>.</span></span></p>
  </div>
</div>

{{-- ── Page ── --}}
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
      <p class="brand-sub">Alumni Portal</p>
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
      @if($errors->has('email'))
        <div class="alert-error">
          <i class="fa fa-triangle-exclamation"></i> {{ $errors->first('email') }}
        </div>
      @endif

      <form method="POST" action="{{ route('login') }}" id="loginForm" novalidate>
        @csrf

        {{-- Email --}}
        <div class="field-group">
          <label class="field-label" for="email">
            <span class="lbl-dot"></span> Email Address
          </label>
          <div class="input-wrap">
            <i class="fa fa-envelope input-icon"></i>
            <input type="email" id="email" name="email"
              class="field-input @error('email') is-error @enderror"
              placeholder="you@example.com"
              value="{{ old('email') }}"
              autocomplete="email" autofocus/>
            <div class="input-glow-bar"></div>
          </div>
        </div>

        {{-- Password --}}
        <div class="field-group">
          <label class="field-label" for="password">
            <span class="lbl-dot" style="background:var(--green)"></span> Password
          </label>
          <div class="input-wrap">
            <i class="fa fa-lock input-icon"></i>
            <input type="password" id="password" name="password"
              class="field-input"
              placeholder="••••••••"
              autocomplete="current-password"/>
            <button type="button" class="toggle-pass" id="togglePass" tabindex="-1" aria-label="Show/hide password">
              <i class="fa fa-eye" id="eyeIcon"></i>
            </button>
            <div class="input-glow-bar"></div>
          </div>
        </div>

        {{-- Remember me --}}
        <div class="remember-row">
          <label class="remember-check">
            <input type="checkbox" name="remember"/>
            <span class="check-box"></span>
            <span class="remember-label">Remember me</span>
          </label>
        </div>

        {{-- Submit --}}
        <button type="submit" class="btn-login" id="loginBtn">
          <span class="btn-text">Sign In</span>
          <i class="fa fa-arrow-right btn-icon"></i>
          <div class="btn-shimmer"></div>
        </button>

        {{-- Register link --}}
        <div class="login-divider"><span>New to NAVS Alumni?</span></div>
        <a href="{{ route('register') }}" class="btn-register">
          <i class="fa fa-user-plus"></i>
          <span>Create an Account</span>
        </a>
      </form>

      <div class="login-footer">
        <div class="footer-badges">
          <span class="fbadge fbadge-red"><i class="fa fa-shield-halved"></i> Secure</span>
          <span class="fbadge fbadge-green"><i class="fa fa-circle-check"></i> Verified</span>
        </div>
        NAVS Alumni Portal &copy; {{ date('Y') }}
      </div>
    </div>

  </div>
</div>

<script>
/* ── Password toggle ── */
document.getElementById('togglePass').addEventListener('click', function() {
  const inp = document.getElementById('password');
  const ico = document.getElementById('eyeIcon');
  if (inp.type === 'password') { inp.type = 'text';     ico.classList.replace('fa-eye','fa-eye-slash'); }
  else                         { inp.type = 'password'; ico.classList.replace('fa-eye-slash','fa-eye'); }
});

/* ── Loader on submit ── */
document.getElementById('loginForm').addEventListener('submit', function() {
  document.getElementById('loaderOverlay').classList.add('active');
});

/* ── Sparkle / bokeh canvas ── */
(function() {
  const canvas = document.getElementById('rainCanvas');
  if (!canvas) return;
  const ctx = canvas.getContext('2d');
  let W, H;
  function resize() { W = canvas.width = window.innerWidth; H = canvas.height = window.innerHeight; }
  resize();
  window.addEventListener('resize', resize);

  const COLORS = [[255,220,130],[255,240,180],[180,220,255],[255,255,255],[200,230,255],[255,200,80]];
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
      const prog = this.life/this.maxLife;
      this.alpha = prog<.15 ? (prog/.15)*this.maxA : prog>.80 ? ((1-prog)/.20)*this.maxA : this.maxA;
      this.x += this.vx + Math.sin(this.phase*.7)*.18; this.y += this.vy;
      return this.life < this.maxLife && this.y > -50;
    }
    draw() {
      const g = ctx.createRadialGradient(this.x,this.y,0,this.x,this.y,this.r);
      const [r,g2,b] = this.color;
      g.addColorStop(0, `rgba(${r},${g2},${b},${this.alpha})`);
      g.addColorStop(.5,`rgba(${r},${g2},${b},${this.alpha*.45})`);
      g.addColorStop(1, `rgba(${r},${g2},${b},0)`);
      ctx.beginPath(); ctx.arc(this.x,this.y,this.r,0,Math.PI*2);
      ctx.fillStyle = g; ctx.fill();
    }
  }

  const particles = Array.from({length:55}, () => new P(true));

  function animate() {
    ctx.clearRect(0,0,W,H);
    for (let i = particles.length-1; i >= 0; i--) {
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