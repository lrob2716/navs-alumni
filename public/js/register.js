function mkToggle(btnId, inputId, iconId) {
  var btn = document.getElementById(btnId);
  if (!btn) return;
  btn.addEventListener('click', function () {
    var i = document.getElementById(inputId);
    var c = document.getElementById(iconId);
    i.type === 'password'
      ? (i.type = 'text',     c.className = 'fa fa-eye-slash')
      : (i.type = 'password', c.className = 'fa fa-eye');
  });
}
mkToggle('toggleRegPass',    'regPass',    'regPassIcon');
mkToggle('toggleRegConfirm', 'regConfirm', 'regConfirmIcon');

document.getElementById('regPass').addEventListener('input', function () {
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
    { pct: '25%',  color: '#ef4444', label: 'Weak' },
    { pct: '50%',  color: '#f97316', label: 'Fair' },
    { pct: '75%',  color: '#eab308', label: 'Good' },
    { pct: '100%', color: '#22c55e', label: 'Strong' },
  ];
  var lvl = levels[score - 1] || levels[0];
  f.style.width      = lvl.pct;
  f.style.background = lvl.color;
  l.textContent      = lvl.label;
  l.style.color      = lvl.color;
});

var s1    = document.getElementById('regStep1');
var s2    = document.getElementById('regStep2');
var bar   = document.getElementById('progressFill');
var pText = document.getElementById('progressText');
var pPct  = document.getElementById('progressPct');

document.getElementById('nextStep1').addEventListener('click', function () {
  var firstName = document.getElementById('regFirstName').value.trim();
  var lastName  = document.getElementById('regLastName').value.trim();
  var email     = document.querySelector('[name="email"]').value.trim();
  var pass      = document.getElementById('regPass').value;
  var conf      = document.getElementById('regConfirm').value;
  if (!firstName)      { alert('Please enter your first name.'); return; }
  if (!lastName)       { alert('Please enter your last name.'); return; }
  if (!email)          { alert('Please enter your email address.'); return; }
  if (pass.length < 8) { alert('Password must be at least 8 characters.'); return; }
  if (pass !== conf)   { alert('Passwords do not match.'); return; }
  s1.style.display  = 'none';
  s2.style.display  = 'block';
  bar.style.width   = '100%';
  pText.textContent = 'Step 2 of 2 — Education Details';
  pPct.textContent  = '100%';
});

document.getElementById('backStep2').addEventListener('click', function () {
  s2.style.display  = 'none';
  s1.style.display  = 'block';
  bar.style.width   = '50%';
  pText.textContent = 'Step 1 of 2 — Account Info';
  pPct.textContent  = '50%';
});

(function () {
  var canvas = document.getElementById('rainCanvas');
  if (!canvas) return;
  var ctx = canvas.getContext('2d');
  var W, H;
  function resize() { W = canvas.width = window.innerWidth; H = canvas.height = window.innerHeight; }
  resize();
  window.addEventListener('resize', resize);
  var COLORS = [[255,220,130],[255,240,180],[180,220,255],[255,255,255],[200,230,255],[255,200,80]];
  function rc() { return COLORS[Math.floor(Math.random() * COLORS.length)]; }
  function P(born) { this.reset(born); }
  P.prototype.reset = function (born) {
    this.x       = Math.random() * W;
    this.y       = born ? Math.random() * H : H + 20;
    this.r       = 2 + Math.random() * 18;
    this.baseR   = this.r;
    this.vx      = (Math.random() - .5) * .25;
    this.vy      = -(0.12 + Math.random() * .38);
    this.alpha   = 0;
    this.maxA    = this.r > 12 ? .06 + Math.random() * .08 : .10 + Math.random() * .18;
    this.phase   = Math.random() * Math.PI * 2;
    this.speed   = .008 + Math.random() * .015;
    this.color   = rc();
    this.life    = 0;
    this.maxLife = 180 + Math.random() * 300;
  };
  P.prototype.update = function () {
    this.life++; this.phase += this.speed;
    this.r = this.baseR * (1 + Math.sin(this.phase) * .12);
    var prog = this.life / this.maxLife;
    this.alpha = prog < .15 ? (prog / .15) * this.maxA
               : prog > .80 ? ((1 - prog) / .20) * this.maxA
               : this.maxA;
    this.x += this.vx + Math.sin(this.phase * .7) * .18;
    this.y += this.vy;
    return this.life < this.maxLife && this.y > -50;
  };
  P.prototype.draw = function () {
    var g  = ctx.createRadialGradient(this.x, this.y, 0, this.x, this.y, this.r);
    var r  = this.color[0], g2 = this.color[1], b = this.color[2];
    g.addColorStop(0,  'rgba(' + r + ',' + g2 + ',' + b + ',' + this.alpha + ')');
    g.addColorStop(.5, 'rgba(' + r + ',' + g2 + ',' + b + ',' + (this.alpha * .45) + ')');
    g.addColorStop(1,  'rgba(' + r + ',' + g2 + ',' + b + ',0)');
    ctx.beginPath();
    ctx.arc(this.x, this.y, this.r, 0, Math.PI * 2);
    ctx.fillStyle = g;
    ctx.fill();
  };
  var particles = [];
  for (var i = 0; i < 55; i++) particles.push(new P(true));
  function animate() {
    ctx.clearRect(0, 0, W, H);
    for (var j = particles.length - 1; j >= 0; j--) {
      particles[j].draw();
      if (!particles[j].update()) particles[j] = new P(false);
    }
    requestAnimationFrame(animate);
  }
  animate();
})();