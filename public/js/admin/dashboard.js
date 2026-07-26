if (!window.__DASHBOARD_LISTENERS_BOUND__) {
  window.__DASHBOARD_LISTENERS_BOUND__ = true;
  document.addEventListener('DOMContentLoaded', initAdminPage);
  document.addEventListener('turbo:load',       initAdminPage);
  document.addEventListener('turbo:render',     initAdminPage);
}

function initAdminPage() {
  var themeIcon = document.getElementById('themeIcon');
  var isDarkNow = document.documentElement.classList.contains('dark');
  if (themeIcon) themeIcon.className = isDarkNow ? 'fa fa-sun' : 'fa fa-moon';

  const notifBtn = document.getElementById('notifBtn');
  const notifDrop = document.getElementById('notifDropdown');

  if (notifBtn && notifDrop && !notifBtn._notifBound) {
    notifBtn._notifBound = true;
    notifBtn.removeAttribute('onclick');
    notifBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      e.preventDefault();
      const isOpen = notifDrop.classList.contains('open');
      document.querySelectorAll('.topbar-dropdown.open').forEach(d => d.classList.remove('open'));
      if (!isOpen) notifDrop.classList.add('open');
    });
    notifDrop.addEventListener('click', function (e) {
      e.stopPropagation();
    });
  }

  const userPill = document.getElementById('userPill');
  const userDrop = document.getElementById('userDropdown');

  if (userPill && userDrop && !userPill._userBound) {
    userPill._userBound = true;
    userPill.removeAttribute('onclick');
    userPill.addEventListener('click', function (e) {
      e.stopPropagation();
      const isOpen = userDrop.classList.contains('open');
      document.querySelectorAll('.topbar-dropdown.open').forEach(d => d.classList.remove('open'));
      if (!isOpen) userDrop.classList.add('open');
    });
    userDrop.addEventListener('click', e => e.stopPropagation());
  }

  if (!window._dropdownCloseBound) {
    window._dropdownCloseBound = true;
    document.addEventListener('click', function () {
      document.querySelectorAll('.topbar-dropdown.open').forEach(d => d.classList.remove('open'));
    });
  }

  const hamburger = document.getElementById('hamburger');
  const sidebar = document.getElementById('sidebar');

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

  function animateCounter(el) {
    const target = parseInt(el.dataset.target, 10) || 0;
    const isPlain = el.dataset.format === 'plain';
    const duration = 1500;
    const start = performance.now();
    const update = now => {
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

  const dateEl = document.getElementById('pageDate');
  if (dateEl && !dateEl.textContent.trim()) {
    dateEl.textContent = new Date().toLocaleDateString('en-US', {
      weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
    });
  }

  document.querySelectorAll('.alm-flash,.pr-flash,.set-alert,.ann-flash,.yb-alert').forEach(el => {
    if (el._dismissed) return;
    el._dismissed = true;
    setTimeout(() => {
      el.style.transition = 'opacity .5s ease';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 500);
    }, 4000);
  });
}