/* ═══════════════════════════════════════════════════
   NAVS Admin — dashboard.js
   Shared across ALL admin pages via layouts/admin.blade.php
═══════════════════════════════════════════════════ */

document.addEventListener('DOMContentLoaded', initAdminPage);
document.addEventListener('turbo:load',       initAdminPage);

window._adminPageInited = window._adminPageInited ?? false;
function initAdminPage() {
  if (_adminPageInited) { _adminPageInited = false; return; }
  _adminPageInited = true;

  /* ══════════════════════════
     DARK MODE SYNC
     html.dark is set by the inline <head> script before paint.
     Turbo never replaces <html>, so the class persists across
     all page navigations. We only need to sync the icon here.
  ══════════════════════════ */
  var themeIcon = document.getElementById('themeIcon');
  var isDarkNow = document.documentElement.classList.contains('dark');
  if (themeIcon) themeIcon.className = isDarkNow ? 'fa fa-sun' : 'fa fa-moon';

  /* ══════════════════════════
     NOTIFICATION BELL
  ══════════════════════════ */
  const notifBtn  = document.getElementById('notifBtn');
  const notifDrop = document.getElementById('notifDropdown');

  if (notifBtn && notifDrop && !notifBtn._notifBound) {
    notifBtn._notifBound = true;

    notifBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      const isOpen = notifDrop.classList.contains('open');
      // Close any other open dropdowns
      document.querySelectorAll('.topbar-dropdown.open').forEach(d => d.classList.remove('open'));
      notifDrop.classList.toggle('open', !isOpen);
    });

    // Close on outside click
    document.addEventListener('click', function () {
      notifDrop.classList.remove('open');
    });
    notifDrop.addEventListener('click', function (e) {
      e.stopPropagation();
    });
  }

  /* ══════════════════════════
     USER PILL DROPDOWN
  ══════════════════════════ */
  const userPill = document.getElementById('userPill');
  const userDrop = document.getElementById('userDropdown');

  if (userPill && userDrop && !userPill._userBound) {
    userPill._userBound = true;
    userPill.addEventListener('click', function (e) {
      e.stopPropagation();
      const isOpen = userDrop.classList.contains('open');
      document.querySelectorAll('.topbar-dropdown.open').forEach(d => d.classList.remove('open'));
      userDrop.classList.toggle('open', !isOpen);
    });
    userDrop.addEventListener('click', e => e.stopPropagation());
  }

  /* ══════════════════════════
     HAMBURGER / SIDEBAR
  ══════════════════════════ */
  const hamburger = document.getElementById('hamburger');
  const sidebar   = document.getElementById('sidebar');

  if (hamburger && sidebar && !hamburger._hambBound) {
    hamburger._hambBound = true;
    hamburger.addEventListener('click', function (e) {
      e.stopPropagation();
      sidebar.classList.toggle('open');
      let overlay = document.getElementById('sidebarOverlay');
      if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'sidebarOverlay';
        overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:99;backdrop-filter:blur(2px);display:none;';
        overlay.addEventListener('click', () => {
          sidebar.classList.remove('open');
          overlay.style.display = 'none';
        });
        document.body.appendChild(overlay);
      }
      overlay.style.display = sidebar.classList.contains('open') ? 'block' : 'none';
    });
  }

  /* ══════════════════════════
     STAT COUNTER ANIMATION
  ══════════════════════════ */
  function animateCounter(el) {
    const target   = parseInt(el.dataset.target, 10) || 0;
    const isPlain  = el.dataset.format === 'plain';
    const duration = 1500;
    const start    = performance.now();
    const update   = now => {
      const p = Math.min((now - start) / duration, 1);
      const v = Math.floor((1 - Math.pow(1 - p, 4)) * target);
      el.textContent = isPlain ? v.toString() : v.toLocaleString();
      if (p < 1) requestAnimationFrame(update);
      else el.textContent = isPlain ? target.toString() : target.toLocaleString();
    };
    requestAnimationFrame(update);
  }

  const counterObs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) { animateCounter(e.target); counterObs.unobserve(e.target); }
    });
  }, { threshold: 0.5 });

  document.querySelectorAll('.stat-num[data-target]').forEach(el => {
    if (!el._counted) { el.textContent = '0'; counterObs.observe(el); }
  });

  /* ══════════════════════════
     PAGE DATE
  ══════════════════════════ */
  const dateEl = document.getElementById('pageDate');
  if (dateEl && !dateEl.textContent.trim()) {
    dateEl.textContent = new Date().toLocaleDateString('en-US', {
      weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
    });
  }

  /* ══════════════════════════
     AUTO-DISMISS FLASH ALERTS
  ══════════════════════════ */
  document.querySelectorAll('.alm-flash,.pr-flash,.set-alert,.ann-flash,.yb-alert').forEach(el => {
    if (el._dismissed) return;
    el._dismissed = true;
    setTimeout(() => {
      el.style.transition = 'opacity .5s ease';
      el.style.opacity    = '0';
      setTimeout(() => el.remove(), 500);
    }, 4000);
  });
}