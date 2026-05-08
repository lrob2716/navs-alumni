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

{{-- ── Animated background ── --}}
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

      {{-- Progress bar --}}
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

        {{-- ══ STEP 1 ══ --}}
        <div class="reg-step-content" id="regStep1">
          <p class="reg-step-title">
            <span class="reg-step-tab"><i class="fa fa-user"></i> Step 1</span>
            Account Information
          </p>

          {{-- Full Name --}}
          <div class="field-group">
            <label class="field-label"><span class="lbl-dot"></span> Full Name</label>
            <div class="input-wrap">
              <i class="fa fa-user input-icon"></i>
              <input type="text" name="name" class="field-input"
                placeholder="e.g. Juan Dela Cruz"
                value="{{ old('name') }}" autocomplete="name"/>
              <div class="input-glow-bar"></div>
            </div>
          </div>

          {{-- Email --}}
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

          {{-- Password --}}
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

          {{-- Confirm Password --}}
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

        {{-- ══ STEP 2 ══ --}}
        <div class="reg-step-content" id="regStep2" style="display:none">
          <p class="reg-step-title">
            <span class="reg-step-tab"><i class="fa fa-graduation-cap"></i> Step 2</span>
            Education Details
          </p>

          {{-- Strand --}}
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

          {{-- Year Graduated --}}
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

          {{-- Student ID (optional) --}}
          <div class="field-group">
            <label class="field-label">
              <span class="lbl-dot" style="background:var(--green)"></span>
              Student ID <span style="opacity:.45;font-weight:400;text-transform:none;letter-spacing:0">(optional)</span>
            </label>
            <div class="input-wrap">
              <i class="fa fa-id-card input-icon"></i>
              <input type="text" name="student_id" class="field-input"
                placeholder="e.g. 2023-0001"
                value="{{ old('student_id') }}"/>
              <div class="input-glow-bar"></div>
            </div>
          </div>

          {{-- Instant access notice --}}
          <div class="info-notice">
            <i class="fa fa-bolt"></i>
            <span>Your account will be <strong>activated instantly</strong> — no admin approval needed.</span>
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
        <div class="footer-badges">
          <span class="fbadge fbadge-red"><i class="fa fa-shield-halved"></i> Secure</span>
          <span class="fbadge fbadge-green"><i class="fa fa-circle-check"></i> Free</span>
        </div>
        NAVS Alumni Portal &copy; {{ date('Y') }}
      </div>

    </div>
  </div>
</div>

<script>
/* ── Password eye toggles ── */
function mkToggle(btnId, inputId, iconId) {
  document.getElementById(btnId).addEventListener('click', function() {
    const i = document.getElementById(inputId);
    const c = document.getElementById(iconId);
    i.type === 'password'
      ? (i.type='text',     c.classList.replace('fa-eye','fa-eye-slash'))
      : (i.type='password', c.classList.replace('fa-eye-slash','fa-eye'));
  });
}
mkToggle('toggleRegPass',    'regPass',    'regPassIcon');
mkToggle('toggleRegConfirm', 'regConfirm', 'regConfirmIcon');

/* ── Password strength ── */
document.getElementById('regPass').addEventListener('input', function() {
  const v = this.value;
  const wrap  = document.getElementById('strengthWrap');
  const fill  = document.getElementById('strengthFill');
  const label = document.getElementById('strengthLabel');
  if (!v) { wrap.style.display='none'; return; }
  wrap.style.display = 'flex';
  let s = 0;
  if (v.length >= 8)          s++;
  if (/[A-Z]/.test(v))        s++;
  if (/[0-9]/.test(v))        s++;
  if (/[^A-Za-z0-9]/.test(v)) s++;
  const map = [['10%','#ef4444','Weak'],['40%','#f97316','Fair'],['70%','#eab308','Good'],['100%','#22c55e','Strong']];
  const [pct,clr,txt] = map[Math.min(s,4)-1] || map[0];
  fill.style.width = pct; fill.style.background = clr;
  label.textContent = txt; label.style.color = clr;
});

/* ── Step navigation ── */
const s1    = document.getElementById('regStep1');
const s2    = document.getElementById('regStep2');
const bar   = document.getElementById('progressFill');
const pText = document.getElementById('progressText');
const pPct  = document.getElementById('progressPct');

document.getElementById('nextStep1').addEventListener('click', function() {
  const name  = document.querySelector('[name="name"]').value.trim();
  const email = document.querySelector('[name="email"]').value.trim();
  const pass  = document.getElementById('regPass').value;
  const conf  = document.getElementById('regConfirm').value;
  if (!name)         { alert('Please enter your full name.'); return; }
  if (!email)        { alert('Please enter your email address.'); return; }
  if (pass.length < 8){ alert('Password must be at least 8 characters.'); return; }
  if (pass !== conf) { alert('Passwords do not match.'); return; }

  s1.style.animation = 'none';
  s1.style.display = 'none';
  s2.style.display = 'block';
  s2.style.animation = 'stepFadeIn .35s ease both';
  bar.style.width = '100%';
  pText.textContent = 'Step 2 of 2 — Education Details';
  pPct.textContent  = '100%';
});

document.getElementById('backStep2').addEventListener('click', function() {
  s2.style.display = 'none';
  s1.style.display = 'block';
  s1.style.animation = 'stepFadeIn .35s ease both';
  bar.style.width = '50%';
  pText.textContent = 'Step 1 of 2 — Account Info';
  pPct.textContent  = '50%';
});

/* ── Sparkle canvas ── */
(function() {
  const canvas = document.getElementById('rainCanvas');
  if (!canvas) return;
  const ctx = canvas.getContext('2d');
  let W, H;
  function resize() { W = canvas.width = window.innerWidth; H = canvas.height = window.innerHeight; }
  resize(); window.addEventListener('resize', resize);
  const COLORS = [[255,220,130],[255,240,180],[180,220,255],[255,255,255],[200,230,255],[255,200,80]];
  function rc() { return COLORS[Math.floor(Math.random()*COLORS.length)]; }
  class P {
    constructor(born) { this.reset(born); }
    reset(born) {
      this.x=Math.random()*W; this.y=born?Math.random()*H:H+20;
      this.r=2+Math.random()*18; this.baseR=this.r;
      this.vx=(Math.random()-.5)*.25; this.vy=-(0.12+Math.random()*.38);
      this.alpha=0; this.maxA=this.r>12?.06+Math.random()*.08:.10+Math.random()*.18;
      this.phase=Math.random()*Math.PI*2; this.speed=.008+Math.random()*.015;
      this.color=rc(); this.life=0; this.maxLife=180+Math.random()*300;
    }
    update() {
      this.life++; this.phase+=this.speed;
      this.r=this.baseR*(1+Math.sin(this.phase)*.12);
      const p=this.life/this.maxLife;
      this.alpha=p<.15?(p/.15)*this.maxA:p>.80?((1-p)/.20)*this.maxA:this.maxA;
      this.x+=this.vx+Math.sin(this.phase*.7)*.18; this.y+=this.vy;
      return this.life<this.maxLife&&this.y>-50;
    }
    draw() {
      const g=ctx.createRadialGradient(this.x,this.y,0,this.x,this.y,this.r);
      const [r,gv,b]=this.color;
      g.addColorStop(0,`rgba(${r},${gv},${b},${this.alpha})`);
      g.addColorStop(.5,`rgba(${r},${gv},${b},${this.alpha*.45})`);
      g.addColorStop(1,`rgba(${r},${gv},${b},0)`);
      ctx.beginPath(); ctx.arc(this.x,this.y,this.r,0,Math.PI*2);
      ctx.fillStyle=g; ctx.fill();
    }
  }
  const particles=Array.from({length:50},()=>new P(true));
  function animate() {
    ctx.clearRect(0,0,W,H);
    for(let i=particles.length-1;i>=0;i--){
      particles[i].draw();
      if(!particles[i].update()) particles[i]=new P(false);
    }
    requestAnimationFrame(animate);
  }
  animate();
})();
</script>
</body>
</html>