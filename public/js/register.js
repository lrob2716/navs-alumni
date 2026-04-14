/* ══════════════════════════════════════
   REGISTER.JS
   - goStep is GLOBAL (onclick in HTML)
   - Eye toggles use getElementById (safe)
   - Works with or without Turbo
══════════════════════════════════════ */

let currentStep = 1;

/* ── GLOBAL step navigation ── */
window.goStep = function(n) {
  document.getElementById('regStep' + currentStep)?.classList.remove('active');

  // Mark previous dot
  const prevDot = document.getElementById('step' + currentStep + 'Dot');
  if (prevDot) {
    prevDot.classList.remove('active');
    if (isStepFilled(currentStep)) {
      prevDot.classList.add('done');
    } else {
      prevDot.classList.remove('done');
    }
  }

  // Going back — un-done the target dot
  if (n < currentStep) {
    const targetDot = document.getElementById('step' + n + 'Dot');
    if (targetDot) targetDot.classList.remove('done');
  }

  currentStep = n;

  document.getElementById('regStep' + n)?.classList.add('active');
  const newDot = document.getElementById('step' + n + 'Dot');
  if (newDot) {
    newDot.classList.add('active');
    newDot.classList.remove('done');
  }

  if (n === 3) populateConfirm();

  document.querySelector('.login-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
};

function isStepFilled(step) {
  if (step === 1) {
    const name  = document.querySelector('input[name="name"]')?.value.trim();
    const email = document.querySelector('input[name="email"]')?.value.trim();
    const pass  = document.getElementById('regPassword')?.value;
    const conf  = document.getElementById('regConfirm')?.value;
    return !!(name && email && pass && pass.length >= 8 && pass === conf);
  }
  if (step === 2) {
    const strand = document.querySelector('select[name="strand"]')?.value;
    const year   = document.querySelector('input[name="year_graduated"]')?.value;
    return !!(strand && year);
  }
  return true;
}

function populateConfirm() {
  const v = (sel) => document.querySelector(sel)?.value.trim() || '—';
  document.getElementById('cName').textContent   = v('input[name="name"]');
  document.getElementById('cEmail').textContent  = v('input[name="email"]');
  document.getElementById('cStrand').textContent = document.querySelector('select[name="strand"]')?.value || '—';
  document.getElementById('cYear').textContent   = v('input[name="year_graduated"]');
}

/* ── Toggle a password field ── */
function togglePassword(inputId, iconId) {
  const inp  = document.getElementById(inputId);
  const icon = document.getElementById(iconId);
  if (!inp || !icon) return;
  const show = inp.type === 'password';
  inp.type       = show ? 'text' : 'password';
  icon.className = show ? 'fa fa-eye-slash' : 'fa fa-eye';
}

/* ── Main init ── */
function initRegister() {

  /* Prevent double-init */
  if (document.getElementById('registerForm')?._regInit) return;
  if (document.getElementById('registerForm')) {
    document.getElementById('registerForm')._regInit = true;
  }

  /* ── Button listeners (IDs instead of onclick) ── */
  document.getElementById('nextStep1')?.addEventListener('click', () => window.goStep(2));
  document.getElementById('nextStep2')?.addEventListener('click', () => window.goStep(3));
  document.getElementById('backStep2')?.addEventListener('click', () => window.goStep(1));
  document.getElementById('backStep3')?.addEventListener('click', () => window.goStep(2));

  /* ── Password eye toggle ── */
  document.getElementById('toggleRegPass')?.addEventListener('click', function(e) {
    e.preventDefault();
    e.stopPropagation();
    togglePassword('regPassword', 'regEyeIcon');
  });

  document.getElementById('toggleRegConfirm')?.addEventListener('click', function(e) {
    e.preventDefault();
    e.stopPropagation();
    togglePassword('regConfirm', 'regConfirmEyeIcon');
  });

  /* ── Password strength ── */
  document.getElementById('regPassword')?.addEventListener('input', function() {
    const wrap  = document.getElementById('regStrengthWrap');
    const bar   = document.getElementById('regStrengthBar');
    const label = document.getElementById('regStrengthLabel');
    if (!wrap) return;
    if (!this.value) { wrap.style.display = 'none'; return; }

    wrap.style.display = 'flex';
    let strength = 0;
    if (this.value.length >= 8)           strength++;
    if (/[A-Z]/.test(this.value))         strength++;
    if (/[0-9]/.test(this.value))         strength++;
    if (/[^A-Za-z0-9]/.test(this.value))  strength++;

    const levels = [
      { w:'20%',  bg:'#dc2626', lbl:'Weak'   },
      { w:'45%',  bg:'#d97706', lbl:'Fair'   },
      { w:'72%',  bg:'#2563eb', lbl:'Good'   },
      { w:'100%', bg:'#16a34a', lbl:'Strong' },
    ];
    const d = levels[Math.max(strength - 1, 0)];
    bar.style.width      = d.w;
    bar.style.background = d.bg;
    label.textContent    = d.lbl;
    label.style.color    = d.bg;
  });

  /* ── Confirm password match indicator ── */
  document.getElementById('regConfirm')?.addEventListener('input', function() {
    const pass = document.getElementById('regPassword')?.value;
    const mismatch = this.value && this.value !== pass;
    this.style.borderColor = mismatch ? 'rgba(155,28,28,.55)' : '';
    this.style.boxShadow   = mismatch ? '0 0 0 3px rgba(155,28,28,.10)' : '';
  });

  /* ── Live dot updates ── */
  document.querySelectorAll('#registerForm input, #registerForm select')
    .forEach(el => {
      el.addEventListener('input',  updateDots);
      el.addEventListener('change', updateDots);
    });

  /* ── Form submit guard ── */
  document.getElementById('registerForm')?.addEventListener('submit', function(e) {
    const missing = [];
    const name   = document.querySelector('input[name="name"]')?.value.trim();
    const email  = document.querySelector('input[name="email"]')?.value.trim();
    const pass   = document.getElementById('regPassword')?.value;
    const conf   = document.getElementById('regConfirm')?.value;
    const strand = document.querySelector('select[name="strand"]')?.value;
    const year   = document.querySelector('input[name="year_graduated"]')?.value;

    if (!name)                    missing.push('Full name');
    if (!email)                   missing.push('Email address');
    if (!pass || pass.length < 8) missing.push('Password (min 8 chars)');
    if (pass && pass !== conf)    missing.push('Passwords must match');
    if (!strand)                  missing.push('Academic strand');
    if (!year)                    missing.push('Year graduated');

    if (missing.length) {
      e.preventDefault();
      showFormError('Please complete: ' + missing.join(', ') + '.');
    }
  });
}

function updateDots() {
  for (let s = 1; s <= 3; s++) {
    if (s === currentStep) continue;
    const dot = document.getElementById('step' + s + 'Dot');
    if (!dot || s > currentStep) continue;
    if (isStepFilled(s)) {
      dot.classList.add('done');
      dot.classList.remove('active');
    } else {
      dot.classList.remove('done');
      dot.classList.remove('active');
    }
  }
}

function showFormError(msg) {
  let box = document.querySelector('.alert-error');
  if (!box) {
    box = document.createElement('div');
    box.className = 'alert-error';
    document.querySelector('.card-body')?.prepend(box);
  }
  box.innerHTML    = '<i class="fa fa-circle-exclamation"></i> ' + msg;
  box.style.display = 'flex';
  box.scrollIntoView({ behavior: 'smooth', block: 'center' });
  setTimeout(() => { box.style.display = 'none'; }, 4000);
}

/* ── Run on both page load strategies ── */
document.addEventListener('DOMContentLoaded', initRegister);
document.addEventListener('turbo:load',       initRegister);