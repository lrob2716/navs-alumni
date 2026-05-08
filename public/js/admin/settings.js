/* ═══════════════════════════════════════════════════
   NAVS Admin — System Settings
   public/js/admin/settings.js
═══════════════════════════════════════════════════ */

/* ══════════════════════════
   TAB SWITCHER — global so blade onclick="" can call it directly
══════════════════════════ */
window.settingsSwitchTab = function (tabName) {
  document.querySelectorAll('.set-tab').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.set-section').forEach(s => s.classList.remove('active'));

  const tab     = document.querySelector('.set-tab[data-tab="' + tabName + '"]');
  const section = document.getElementById('tab-' + tabName);

  if (tab)     tab.classList.add('active');
  if (section) section.classList.add('active');
};

/* ══════════════════════════
   PASSWORD TOGGLE — global so blade onclick="" can call it
══════════════════════════ */
window.togglePass = function (inputId, iconId) {
  var inp  = document.getElementById(inputId);
  var icon = document.getElementById(iconId);
  if (!inp || !icon) return;
  var show       = inp.type === 'password';
  inp.type       = show ? 'text' : 'password';
  icon.className = show ? 'fa fa-eye-slash' : 'fa fa-eye';
};

/* ══════════════════════════
   INIT — password validation + alerts
   Runs on every Turbo navigation
══════════════════════════ */
function initSettings() {
  /* Password match highlight */
  var newPass  = document.getElementById('newPass');
  var confPass = document.getElementById('confPass');

  if (newPass && confPass && !confPass._settingsBound) {
    confPass._settingsBound = true;
    confPass.addEventListener('input', function () {
      var mismatch = this.value && this.value !== newPass.value;
      this.style.borderColor = mismatch ? 'rgba(155,28,28,.55)' : '';
      this.style.boxShadow   = mismatch ? '0 0 0 3px rgba(155,28,28,.10)' : '';
    });
  }

  /* Auto-dismiss alerts */
  document.querySelectorAll('.set-alert').forEach(function (el) {
    if (el._dismissed) return;
    el._dismissed = true;
    setTimeout(function () {
      el.style.transition = 'opacity .5s ease';
      el.style.opacity    = '0';
      setTimeout(function () { el.remove(); }, 500);
    }, 3500);
  });
}

document.addEventListener('DOMContentLoaded', initSettings);
document.addEventListener('turbo:load',       initSettings);
document.addEventListener('turbo:render',     initSettings);