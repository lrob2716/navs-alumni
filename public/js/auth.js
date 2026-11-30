'use strict';

// Sign-in and registration pages.
(function () {

  const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  // Mark a field valid/invalid and show the message underneath it.
  function setValid(input, valid) {
    input.classList.toggle('is-invalid', !valid);
    input.setAttribute('aria-invalid', String(!valid));
    input.closest('.auth-field')?.querySelector('.auth-error')?.classList.toggle('is-shown', !valid);
    return valid;
  }

  // Show / hide password
  document.querySelectorAll('[data-toggle-password]').forEach(button => {
    button.addEventListener('click', () => {
      const input  = document.getElementById(button.dataset.togglePassword);
      const reveal = input.type === 'password';
      input.type = reveal ? 'text' : 'password';
      button.setAttribute('aria-pressed', String(reveal));
      button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
      button.querySelector('i').className = reveal ? 'fa fa-eye-slash' : 'fa fa-eye';
    });
  });

  // Once a field has been flagged, clear the flag as soon as it is corrected.
  document.querySelectorAll('.auth-input').forEach(input => {
    input.addEventListener('input', () => {
      if (input.classList.contains('is-invalid')) setValid(input, true);
    });
  });

  function lockSubmit(button, label) {
    button.disabled = true;
    button.innerHTML = `<i class="fa fa-spinner fa-spin"></i> <span>${label}</span>`;
  }

  // ── First field gets the cursor on computers only ─────────────────────────
  // On a phone that would scroll the page past the header and may open the
  // keyboard before the person has seen the page.
  const canAutofocus = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  if (canAutofocus) {
    document.querySelector('[data-autofocus]')?.focus({ preventScroll: true });
  }

  // ── Success messages close by themselves ─────────────────────────────────
  // After 5 s the message fades and the form moves up smoothly. Pointing at it
  // keeps it open. Errors and the lockout countdown stay until they are dealt with.
  function fadeAway(el, ms) {
    if (!el || el._fading) return;
    let timer;
    const start = () => { clearTimeout(timer); timer = setTimeout(close, ms); };
    const close = () => {
      el._fading = true;
      el.style.height = el.offsetHeight + 'px';
      el.offsetHeight;                       // apply the height before animating it
      el.classList.add('is-leaving');
      setTimeout(() => el.remove(), 450);
    };
    el.addEventListener('mouseenter', () => clearTimeout(timer));
    el.addEventListener('mouseleave', () => { if (!el._fading) { clearTimeout(timer); timer = setTimeout(close, 2000); } });
    start();
  }
  document.querySelectorAll('.auth-alert.is-success').forEach(el => fadeAway(el, 5000));

  // ── Sign in ───────────────────────────────────────────────────────────────
  const loginForm = document.getElementById('loginForm');

  // After too many wrong passwords the server locks sign-in for a while:
  // keep the form disabled and count down until it can be used again.
  function startLockout(seconds) {
    const button = document.getElementById('loginBtn');
    const text   = document.getElementById('loginAlertText');
    const inputs = loginForm.querySelectorAll('input, button');
    const idle   = button.innerHTML;
    const ends   = Date.now() + seconds * 1000;

    inputs.forEach(el => { el.disabled = true; });

    const tick = () => {
      const left = Math.max(0, Math.ceil((ends - Date.now()) / 1000));
      if (left > 0) {
        button.innerHTML = `<i class="fa fa-lock"></i> <span>Try again in ${left}s</span>`;
        if (text) text.textContent = `Too many failed attempts. Please wait ${left} second${left === 1 ? '' : 's'} before trying again.`;
        setTimeout(tick, 250);
        return;
      }
      inputs.forEach(el => { el.disabled = false; });
      button.innerHTML = idle;
      const alert = document.getElementById('loginAlert');
      if (alert && text) {
        alert.classList.add('is-success');
        alert.querySelector('i').className = 'fa fa-unlock';
        text.textContent = 'You can sign in again.';
        fadeAway(alert, 4000);
      }
      document.getElementById('passwordInput').focus();
    };
    tick();
  }

  if (loginForm) {
    const lockout = Number(loginForm.dataset.lockout) || 0;
    if (lockout > 0) startLockout(lockout);

    loginForm.addEventListener('submit', event => {
      const email    = document.getElementById('email');
      const password = document.getElementById('passwordInput');

      const okEmail    = setValid(email, emailPattern.test(email.value.trim()));
      const okPassword = setValid(password, password.value !== '');

      if (!okEmail || !okPassword) {
        event.preventDefault();
        (okEmail ? password : email).focus();
        return;
      }
      lockSubmit(document.getElementById('loginBtn'), 'Signing in…');
    });
  }

  // ── Registration ──────────────────────────────────────────────────────────
  const regForm = document.getElementById('regForm');
  if (!regForm) return;

  const field = id => document.getElementById(id);
  const steps = regForm.querySelectorAll('.auth-step');

  function showStep(number, focus = true) {
    steps.forEach(step => { step.hidden = Number(step.dataset.step) !== number; });
    document.querySelectorAll('#regSteps li').forEach(item => {
      const n = Number(item.dataset.step);
      item.classList.toggle('is-current', n === number);
      item.classList.toggle('is-done', n < number);
    });
    if (focus) regForm.querySelector(`.auth-step[data-step="${number}"] .auth-input`)?.focus({ preventScroll: !canAutofocus });
  }

  function validateAccount() {
    const checks = [
      setValid(field('regFirstName'), field('regFirstName').value.trim() !== ''),
      setValid(field('regLastName'),  field('regLastName').value.trim() !== ''),
      setValid(field('regEmail'),     emailPattern.test(field('regEmail').value.trim())),
      setValid(field('regPass'),      field('regPass').value.length >= 12),
      setValid(field('regConfirm'),   field('regConfirm').value !== '' && field('regConfirm').value === field('regPass').value),
    ];
    return checks.every(Boolean);
  }

  function validateEducation() {
    const year    = Number(field('regYear').value);
    const maxYear = Number(field('regYear').max);
    const checks  = [
      setValid(field('regStrand'), field('regStrand').value !== ''),
      setValid(field('regYear'),   Number.isInteger(year) && year >= 1990 && year <= maxYear),
    ];
    return checks.every(Boolean);
  }

  const focusFirstInvalid = () => regForm.querySelector('.auth-step:not([hidden]) .is-invalid')?.focus();

  field('regNext').addEventListener('click', () => {
    if (validateAccount()) showStep(2); else focusFirstInvalid();
  });
  field('regBack').addEventListener('click', () => showStep(1));

  // Enter on the first step moves on instead of submitting half a form.
  regForm.addEventListener('submit', event => {
    if (!steps[1].hidden && validateAccount() && validateEducation()) {
      lockSubmit(field('regSubmit'), 'Creating account…');
      return;
    }
    event.preventDefault();
    if (steps[1].hidden) field('regNext').click(); else if (!validateAccount()) showStep(1);
    focusFirstInvalid();
  });

  // Password strength
  field('regPass').addEventListener('input', function () {
    const value = this.value;
    const wrap  = field('strengthWrap');
    wrap.hidden = value === '';
    if (!value) return;

    const score = [value.length >= 12, value.length >= 16, /[0-9]/.test(value), /[^A-Za-z0-9]/.test(value)].filter(Boolean).length;
    const level = [
      { width: '25%',  color: '#b91c1c', label: 'Weak' },
      { width: '25%',  color: '#b91c1c', label: 'Weak' },
      { width: '50%',  color: '#c2410c', label: 'Fair' },
      { width: '75%',  color: '#a16207', label: 'Good' },
      { width: '100%', color: '#166534', label: 'Strong' },
    ][score];

    field('strengthFill').style.width      = level.width;
    field('strengthFill').style.background = level.color;
    field('strengthLabel').textContent     = level.label;
    field('strengthLabel').style.color     = level.color;
  });

  showStep(Number(regForm.dataset.startStep) || 1, canAutofocus);   // on load: computers only

})();
