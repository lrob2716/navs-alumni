document.addEventListener('turbo:load', function() {
/* ── Password Toggle ── */
const togglePass  = document.getElementById('togglePass');
const passwordInp = document.getElementById('passwordInput');
const eyeIcon     = document.getElementById('eyeIcon');

if (togglePass) {
  togglePass.addEventListener('click', () => {
    const isPass = passwordInp.type === 'password';
    passwordInp.type  = isPass ? 'text' : 'password';
    eyeIcon.className = isPass ? 'fa fa-eye-slash' : 'fa fa-eye';
  });
}

/* ── Login Form → Loader ── */
const loginForm     = document.getElementById('loginForm');
const loaderOverlay = document.getElementById('loaderOverlay');

if (loginForm) {
  loginForm.addEventListener('submit', function () {
    const email    = this.querySelector('input[name="email"]').value.trim();
    const password = passwordInp ? passwordInp.value.trim() : '';
    if (email && password && loaderOverlay) {
      loaderOverlay.classList.add('active');
    }
  });
}

/* ── Input focus micro-animation ── */
document.querySelectorAll('.field-input').forEach(inp => {
  inp.addEventListener('focus', () => {
    inp.closest('.input-wrap')?.querySelector('.input-icon')?.classList.add('focused');
  });
  inp.addEventListener('blur', () => {
    inp.closest('.input-wrap')?.querySelector('.input-icon')?.classList.remove('focused');
  });
});

/* ══════════════════════════════════════
   GLASSMORPHISM — login card override
══════════════════════════════════════ */
(function applyGlass() {
  const card = document.querySelector('.login-card');
  const body = document.querySelector('.card-body');
  if (card) {
    card.style.cssText += `
      background: rgba(255,255,255,0.82) !important;
      backdrop-filter: blur(28px) saturate(1.8) !important;
      -webkit-backdrop-filter: blur(28px) saturate(1.8) !important;
      border: 1px solid rgba(255,255,255,0.90) !important;
      box-shadow: 0 12px 56px rgba(155,28,28,0.18), 0 4px 20px rgba(0,0,0,0.10),
                  inset 0 1px 0 rgba(255,255,255,1) !important;
    `;
  }
  if (body) {
    body.style.cssText += `
      background: transparent !important;
    `;
  }

  /* labels fully visible */
  document.querySelectorAll('.field-label').forEach(el => {
    el.style.cssText += `color: rgba(26,26,26,0.72) !important;`;
  });

  /* inputs — white bg, strong border, dark text */
  document.querySelectorAll('.field-input').forEach(el => {
    el.style.cssText += `
      background: rgba(255,255,255,0.88) !important;
      border: 1.5px solid rgba(155,28,28,0.28) !important;
      color: #1a1a1a !important;
      backdrop-filter: blur(6px) !important;
      -webkit-backdrop-filter: blur(6px) !important;
    `;
  });

  /* divider text */
  document.querySelectorAll('.field-divider span').forEach(el => {
    el.style.cssText += `color: rgba(26,26,26,0.40) !important;`;
  });

  /* remember label */
  document.querySelectorAll('.remember-label').forEach(el => {
    el.style.cssText += `color: rgba(26,26,26,0.65) !important;`;
  });

  /* footer text */
  document.querySelectorAll('.login-footer').forEach(el => {
    el.style.cssText += `color: rgba(26,26,26,0.45) !important;`;
  });

  /* alert error box */
  document.querySelectorAll('.alert-error').forEach(el => {
    el.style.cssText += `
      background: rgba(155,28,28,0.09) !important;
      border: 1px solid rgba(155,28,28,0.30) !important;
      color: #9b1c1c !important;
    `;
  });

  /* glass sign-in button — keep gradient, add gloss */
  const btn = document.querySelector('.btn-login');
  if (btn) {
    btn.style.cssText += `
      box-shadow: 0 8px 28px rgba(155,28,28,0.38),
                  inset 0 1px 0 rgba(255,255,255,0.28) !important;
    `;
  }
})();

/* ══════════════════════════════════════
   SPARKLE / SOFT PARTICLE ANIMATION
══════════════════════════════════════ */
(function () {
  const canvas = document.getElementById('rainCanvas');
  if (!canvas) return;
  const ctx = canvas.getContext('2d');

  let W, H;
  function resize() {
    W = canvas.width  = window.innerWidth;
    H = canvas.height = window.innerHeight;
  }
  resize();
  window.addEventListener('resize', resize);

  /* ── Palette — blue & gold to match bokeh bg ── */
  const PCOLORS = [
    [255, 220, 130],  // warm gold
    [255, 240, 180],  // light gold-white
    [180, 220, 255],  // soft blue
    [255, 255, 255],  // pure white sparkle
    [200, 230, 255],  // ice blue
    [255, 200,  80],  // deep gold
  ];

  function randColor() { return PCOLORS[Math.floor(Math.random() * PCOLORS.length)]; }

  /* ════════════════════════════
     FLOATING PARTICLE
  ════════════════════════════ */
  class Particle {
    constructor(born) { this.init(born); }
    init(born) {
      this.x     = Math.random() * W;
      this.y     = born ? Math.random() * H : H + 20;
      this.r     = 3 + Math.random() * 22;      // large bokeh range
      this.baseR = this.r;
      this.vx    = (Math.random() - 0.5) * 0.28;
      this.vy    = -(0.15 + Math.random() * 0.40);
      this.alpha = 0;
      this.maxA  = this.r > 14
                    ? 0.12 + Math.random() * 0.14   // big bokeh — very soft
                    : 0.40 + Math.random() * 0.45;  // small dots — brighter
      this.phase = Math.random() * Math.PI * 2;
      this.freq  = 0.010 + Math.random() * 0.015;
      this.color = randColor();
      this.twinkleSpeed = 0.020 + Math.random() * 0.030;
      this.twinkle = Math.random() * Math.PI * 2;
      this.state = 'fadein';
      this.life  = 0;
      this.maxLife = 200 + Math.floor(Math.random() * 260);
    }
    update() {
      this.life++;
      this.x += this.vx + Math.sin(this.phase + this.life * this.freq) * 0.15;
      this.y += this.vy;
      this.twinkle += this.twinkleSpeed;
      if (this.state === 'fadein')  { this.alpha = Math.min(this.alpha + 0.014, this.maxA); if (this.alpha >= this.maxA) this.state = 'alive'; }
      if (this.state === 'alive')   { if (this.life > this.maxLife - 70) this.state = 'fadeout'; }
      if (this.state === 'fadeout') { this.alpha = Math.max(0, this.alpha - 0.012); }
      if (this.alpha <= 0 && this.state === 'fadeout') this.init(false);
    }
    draw() {
      const [r, g, b] = this.color;
      const pulse = 0.5 + 0.5 * Math.sin(this.twinkle);
      ctx.save();
      ctx.globalAlpha = this.alpha * (0.7 + 0.3 * pulse);

      if (this.baseR > 14) {
        /* ── BOKEH CIRCLE — soft blurred ring ── */
        const grad = ctx.createRadialGradient(this.x, this.y, this.baseR * 0.55, this.x, this.y, this.baseR);
        grad.addColorStop(0,   `rgba(${r},${g},${b},0)`);
        grad.addColorStop(0.6, `rgba(${r},${g},${b},0.35)`);
        grad.addColorStop(0.85,`rgba(${r},${g},${b},0.55)`);
        grad.addColorStop(1,   `rgba(${r},${g},${b},0)`);
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.baseR, 0, Math.PI * 2);
        ctx.fillStyle = grad;
        ctx.fill();
        /* inner soft glow */
        const inner = ctx.createRadialGradient(this.x, this.y, 0, this.x, this.y, this.baseR * 0.6);
        inner.addColorStop(0,   `rgba(255,255,255,0.18)`);
        inner.addColorStop(1,   `rgba(${r},${g},${b},0)`);
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.baseR * 0.6, 0, Math.PI * 2);
        ctx.fillStyle = inner;
        ctx.fill();
      } else {
        /* ── SMALL GLOWING DOT ── */
        const cr = this.baseR * (0.7 + 0.5 * pulse);
        const glow = ctx.createRadialGradient(this.x, this.y, 0, this.x, this.y, cr * 4);
        glow.addColorStop(0,   `rgba(${r},${g},${b},0.50)`);
        glow.addColorStop(0.4, `rgba(${r},${g},${b},0.15)`);
        glow.addColorStop(1,   `rgba(${r},${g},${b},0)`);
        ctx.beginPath();
        ctx.arc(this.x, this.y, cr * 4, 0, Math.PI * 2);
        ctx.fillStyle = glow;
        ctx.fill();
        const core = ctx.createRadialGradient(this.x, this.y, 0, this.x, this.y, cr);
        core.addColorStop(0,   `rgba(255,255,255,0.95)`);
        core.addColorStop(0.5, `rgba(${r},${g},${b},0.85)`);
        core.addColorStop(1,   `rgba(${r},${g},${b},0)`);
        ctx.beginPath();
        ctx.arc(this.x, this.y, cr, 0, Math.PI * 2);
        ctx.fillStyle = core;
        ctx.fill();
      }
      ctx.restore();
    }
  }

  /* ════════════════════════════
     4-POINT STAR SPARKLE
  ════════════════════════════ */
  class StarSparkle {
    constructor() { this.init(); }
    init() {
      this.x      = Math.random() * W;
      this.y      = Math.random() * H;
      this.size   = 3 + Math.random() * 9;
      this.alpha  = 0;
      this.maxA   = 0.35 + Math.random() * 0.5;
      this.color  = randColor();
      this.rot    = Math.random() * Math.PI;
      this.rotSpd = (Math.random() - 0.5) * 0.012;
      this.life   = 0;
      this.maxLife= 120 + Math.floor(Math.random() * 160);
      this.state  = 'fadein';
    }
    update() {
      this.life++;
      this.rot += this.rotSpd;
      if (this.state === 'fadein')  { this.alpha = Math.min(this.alpha + 0.022, this.maxA); if (this.alpha >= this.maxA) this.state = 'alive'; }
      if (this.state === 'alive')   { if (this.life > this.maxLife - 50) this.state = 'fadeout'; }
      if (this.state === 'fadeout') { this.alpha = Math.max(0, this.alpha - 0.018); }
      if (this.alpha <= 0 && this.state === 'fadeout') this.init();
    }
    draw() {
      const [r, g, b] = this.color;
      ctx.save();
      ctx.globalAlpha = this.alpha;
      ctx.translate(this.x, this.y);
      ctx.rotate(this.rot);

      /* draw 4-point star */
      const s = this.size, t = s * 0.18;
      ctx.beginPath();
      ctx.moveTo(0, -s);
      ctx.quadraticCurveTo( t,  -t,  s,  0);
      ctx.quadraticCurveTo( t,   t,  0,  s);
      ctx.quadraticCurveTo(-t,   t, -s,  0);
      ctx.quadraticCurveTo(-t,  -t,  0, -s);
      ctx.closePath();

      const grad = ctx.createRadialGradient(0, 0, 0, 0, 0, s);
      grad.addColorStop(0,   `rgba(255,255,255,1)`);
      grad.addColorStop(0.35,`rgba(${r},${g},${b},0.9)`);
      grad.addColorStop(1,   `rgba(${r},${g},${b},0)`);
      ctx.fillStyle = grad;
      ctx.fill();

      /* tiny center dot */
      ctx.beginPath();
      ctx.arc(0, 0, t * 1.2, 0, Math.PI * 2);
      ctx.fillStyle = 'rgba(255,255,255,0.95)';
      ctx.fill();

      ctx.restore();
    }
  }

  /* ════════════════════════════
     DRIFT ORBS (large soft blobs)
  ════════════════════════════ */
  class DriftOrb {
    constructor() { this.init(true); }
    init(born) {
      this.x    = Math.random() * W;
      this.y    = born ? Math.random() * H : H + 120;
      this.r    = 55 + Math.random() * 90;
      this.vx   = (Math.random() - 0.5) * 0.2;
      this.vy   = -(0.08 + Math.random() * 0.18);
      this.alpha= 0.03 + Math.random() * 0.055;
      this.color= randColor();
      this.phase= Math.random() * Math.PI * 2;
    }
    update() {
      this.phase += 0.008;
      this.x += this.vx + Math.sin(this.phase) * 0.12;
      this.y += this.vy;
      if (this.y + this.r < -20) this.init(false);
    }
    draw() {
      const [r, g, b] = this.color;
      const grad = ctx.createRadialGradient(this.x, this.y, 0, this.x, this.y, this.r);
      grad.addColorStop(0,   `rgba(${r},${g},${b},${this.alpha})`);
      grad.addColorStop(0.5, `rgba(${r},${g},${b},${(this.alpha * 0.5).toFixed(3)})`);
      grad.addColorStop(1,   `rgba(${r},${g},${b},0)`);
      ctx.save();
      ctx.beginPath();
      ctx.arc(this.x, this.y, this.r, 0, Math.PI * 2);
      ctx.fillStyle = grad;
      ctx.fill();
      ctx.restore();
    }
  }

  /* ── Build scene ── */
  const particles  = Array.from({ length: 70 }, () => new Particle(true));
  const stars      = Array.from({ length: 22 }, () => new StarSparkle());
  const orbs       = Array.from({ length: 9  }, () => new DriftOrb());

  function loop() {
    ctx.clearRect(0, 0, W, H);
    orbs.forEach(o  => { o.update(); o.draw(); });
    particles.forEach(p => { p.update(); p.draw(); });
    stars.forEach(s => { s.update(); s.draw(); });
    requestAnimationFrame(loop);
  }
  loop();
})();
});