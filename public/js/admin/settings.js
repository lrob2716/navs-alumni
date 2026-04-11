document.addEventListener('turbo:load', function() {

  /* ══════════════════════════
     SETTINGS TABS
  ══════════════════════════ */
  const tabs     = document.querySelectorAll('.set-tab');
  const sections = document.querySelectorAll('.set-section');

  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      tabs.forEach(t => t.classList.remove('active'));
      sections.forEach(s => s.classList.remove('active'));
      tab.classList.add('active');
      const target = document.getElementById('tab-' + tab.dataset.tab);
      if (target) target.classList.add('active');
    });
  });

  /* ══════════════════════════
     PASSWORD TOGGLE
  ══════════════════════════ */
  window.togglePass = function(inputId, iconId) {
    const inp  = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (!inp || !icon) return;
    const show = inp.type === 'password';
    inp.type       = show ? 'text' : 'password';
    icon.className = show ? 'fa fa-eye-slash' : 'fa fa-eye';
  };

  /* ══════════════════════════
     PASSWORD MATCH VALIDATION
  ══════════════════════════ */
  const newPass  = document.getElementById('newPass');
  const confPass = document.getElementById('confPass');

  if (confPass && newPass) {
    confPass.addEventListener('input', function() {
      this.style.borderColor = (this.value && this.value !== newPass.value)
        ? 'rgba(155,28,28,.55)' : '';
      this.style.boxShadow = (this.value && this.value !== newPass.value)
        ? '0 0 0 3px rgba(155,28,28,.10)' : '';
    });
  }

  /* ══════════════════════════
     AUTO-DISMISS ALERTS
  ══════════════════════════ */
  document.querySelectorAll('.set-alert').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .5s ease';
      el.style.opacity    = '0';
      setTimeout(() => el.remove(), 500);
    }, 3500);
  });

}); // end turbo:load