/* ══════════════════════════
   MULTI-STEP FORM
══════════════════════════ */
let currentStep = 1;

/* ── goStep is GLOBAL so onclick="goStep(2)" works ── */
window.goStep = function(n) {
  document.getElementById(`regStep${currentStep}`)?.classList.remove('active');

  if (isStepFilled(currentStep)) {
    document.getElementById(`step${currentStep}Dot`)?.classList.remove('active');
    document.getElementById(`step${currentStep}Dot`)?.classList.add('done');
  } else {
    document.getElementById(`step${currentStep}Dot`)?.classList.remove('active');
    document.getElementById(`step${currentStep}Dot`)?.classList.remove('done');
  }

  if (n < currentStep) {
    document.getElementById(`step${n}Dot`)?.classList.remove('done');
  }

  currentStep = n;

  document.getElementById(`regStep${n}`)?.classList.add('active');
  document.getElementById(`step${n}Dot`)?.classList.add('active');
  document.getElementById(`step${n}Dot`)?.classList.remove('done');

  if (n === 3) populateConfirm();

  document.querySelector('.login-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
};

function isStepFilled(step) {
  if (step === 1) {
    const name  = document.querySelector('input[name="name"]')?.value.trim();
    const email = document.querySelector('input[name="email"]')?.value.trim();
    const pass  = document.getElementById('regPassword')?.value;
    const conf  = document.getElementById('regConfirm')?.value;
    return name && email && pass && pass.length >= 8 && pass === conf;
  }
  if (step === 2) {
    const strand = document.querySelector('select[name="strand"]')?.value;
    const year   = document.querySelector('input[name="year_graduated"]')?.value;
    return strand && year;
  }
  return true;
}

function populateConfirm() {
  document.getElementById('cName').textContent =
    document.querySelector('input[name="name"]')?.value.trim() || '—';
  document.getElementById('cEmail').textContent =
    document.querySelector('input[name="email"]')?.value.trim() || '—';
  document.getElementById('cStrand').textContent =
    document.querySelector('select[name="strand"]')?.value || '—';
  document.getElementById('cYear').textContent =
    document.querySelector('input[name="year_graduated"]')?.value || '—';
}

function updateDots() {
  for (let s = 1; s <= 3; s++) {
    if (s === currentStep) continue;
    const dot = document.getElementById(`step${s}Dot`);
    if (!dot) continue;
    if (s < currentStep) {
      if (isStepFilled(s)) {
        dot.classList.add('done');
        dot.classList.remove('active');
      } else {
        dot.classList.remove('done');
        dot.classList.remove('active');
      }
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
  box.innerHTML    = `<i class="fa fa-circle-exclamation"></i> ${msg}`;
  box.style.display = 'flex';
  box.scrollIntoView({ behavior: 'smooth', block: 'center' });
  setTimeout(() => { box.style.display = 'none'; }, 4000);
}

/* ── Init everything once DOM is ready ── */
function initRegister() {
  /* Live dot updates */
  document.querySelectorAll('#registerForm input, #registerForm select').forEach(el => {
    el.addEventListener('input', updateDots);
    el.addEventListener('change', updateDots);
  });

  /* Password toggle */
  document.getElementById('toggleRegPass')?.addEventListener('click', () => {
    const inp  = document.getElementById('regPassword');
    const icon = document.getElementById('regEyeIcon');
    const show = inp.type === 'password';
    inp.type       = show ? 'text' : 'password';
    icon.className = show ? 'fa fa-eye-slash' : 'fa fa-eye';
  });

  /* Password strength */
  document.getElementById('regPassword')?.addEventListener('input', function () {
    const wrap  = document.getElementById('regStrengthWrap');
    const bar   = document.getElementById('regStrengthBar');
    const label = document.getElementById('regStrengthLabel');
    if (!this.value) { wrap.style.display = 'none'; return; }

    wrap.style.display = 'flex';
    let strength = 0;
    if (this.value.length >= 8)           strength++;
    if (/[A-Z]/.test(this.value))         strength++;
    if (/[0-9]/.test(this.value))         strength++;
    if (/[^A-Za-z0-9]/.test(this.value))  strength++;

    const data = [
      { w:'20%',  bg:'#dc2626', lbl:'Weak'   },
      { w:'45%',  bg:'#d97706', lbl:'Fair'   },
      { w:'72%',  bg:'#2563eb', lbl:'Good'   },
      { w:'100%', bg:'#16a34a', lbl:'Strong' },
    ];
    const d = data[Math.max(strength - 1, 0)];
    bar.style.width      = d.w;
    bar.style.background = d.bg;
    label.textContent    = d.lbl;
    label.style.color    = d.bg;
  });

  /* Confirm password match */
  document.getElementById('regConfirm')?.addEventListener('input', function () {
    const pass = document.getElementById('regPassword')?.value;
    this.style.borderColor = (this.value && this.value !== pass)
      ? 'rgba(155,28,28,.55)' : '';
    this.style.boxShadow = (this.value && this.value !== pass)
      ? '0 0 0 3px rgba(155,28,28,.10)' : '';
  });

  /* Form submit validation */
  document.getElementById('registerForm')?.addEventListener('submit', function (e) {
    if (!isStepFilled(1) || !isStepFilled(2)) {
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
    }
  });
}

/* Run on normal load AND turbo navigation */
document.addEventListener('DOMContentLoaded', initRegister);
document.addEventListener('turbo:load', initRegister);