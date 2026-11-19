if (!window.__DASHBOARD_LISTENERS_BOUND__) {
  window.__DASHBOARD_LISTENERS_BOUND__ = true;
  document.addEventListener('DOMContentLoaded', initAdminPage);
  document.addEventListener('turbo:load',       initAdminPage);
  document.addEventListener('turbo:render',     initAdminPage);

  // Changing pages must never animate the sidebar: freeze transitions while the
  // new page is swapped in, then allow them again once it has been drawn.
  var releaseSidebar = function () {
    requestAnimationFrame(function () {
      requestAnimationFrame(function () { document.documentElement.classList.remove('sb-preload'); });
    });
  };
  document.addEventListener('turbo:before-render', function () { document.documentElement.classList.add('sb-preload'); });
  document.addEventListener('turbo:load', releaseSidebar);
  document.addEventListener('DOMContentLoaded', releaseSidebar);

  // Phones: the "More" sheet of the bottom bar.
  window.openMoreSheet = function () {
    var sheet = document.getElementById('mbSheet');
    if (!sheet) return;
    sheet.classList.add('open');
    sheet.setAttribute('aria-hidden', 'false');
    document.getElementById('mbSheetBackdrop')?.classList.add('active');
  };
  window.closeMoreSheet = function () {
    document.getElementById('mbSheet')?.classList.remove('open');
    document.getElementById('mbSheet')?.setAttribute('aria-hidden', 'true');
    document.getElementById('mbSheetBackdrop')?.classList.remove('active');
  };
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') window.closeMoreSheet(); });
  document.addEventListener('turbo:before-render', function () { window.closeMoreSheet(); });

  // Icon rail: show each icon's name beside it on hover / keyboard focus.
  var tip = null;
  var railItem = function (target) {
    if (!document.documentElement.classList.contains('sb-collapsed') || window.innerWidth <= 900) return null;
    return target.closest && target.closest('.sidebar .nav-item, .sidebar .btn-logout');
  };
  var showTip = function (item) {
    var label = item.querySelector('.nav-label') || item.querySelector('span');
    if (!label) return;
    if (!tip || !document.body.contains(tip)) {
      tip = document.createElement('div');
      tip.className = 'sb-tip';
      tip.setAttribute('role', 'tooltip');
      document.body.appendChild(tip);
    }
    var badge = item.querySelector('.nav-badge');
    tip.textContent = label.textContent.trim() + (badge ? ' (' + badge.textContent.trim() + ')' : '');
    var r = item.getBoundingClientRect();
    tip.style.left = (r.right + 12) + 'px';
    tip.style.top  = (r.top + r.height / 2 - 15) + 'px';
    tip.classList.add('show');
  };
  var hideTip = function () { if (tip) tip.classList.remove('show'); };
  document.addEventListener('mouseover', function (e) { var item = railItem(e.target); item ? showTip(item) : hideTip(); });
  document.addEventListener('focusin',   function (e) { var item = railItem(e.target); item ? showTip(item) : hideTip(); });
  document.addEventListener('focusout', hideTip);
  document.addEventListener('turbo:before-render', hideTip);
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

      // Desktop: show / hide the sidebar and remember the choice.
      if (window.innerWidth > 900) {
        document.documentElement.classList.remove('sb-preload');
        var collapsed = document.documentElement.classList.toggle('sb-collapsed');
        hamburger.setAttribute('aria-expanded', String(!collapsed));
        try { localStorage.setItem('navs_sidebar', collapsed ? 'collapsed' : 'open'); } catch (err) {}
        return;
      }

      // Phone / tablet: slide the sidebar in over the page.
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

  document.querySelectorAll('.admin-flash-success:not(.admin-flash-sticky)').forEach(el => {
    if (el._dismissed) return;
    el._dismissed = true;
    setTimeout(() => {
      el.style.transition = 'opacity .5s ease';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 500);
    }, 4000);
  });
}

// ─── Shared notices and error wording for background requests ──────────────
// adminNotice(text, 'error'|'success'|'info') shows a short message in the corner.
window.adminNotice = function (text, kind) {
  document.getElementById('adminNotice')?.remove();
  const el = document.createElement('div');
  el.id = 'adminNotice';
  el.setAttribute('role', kind === 'error' ? 'alert' : 'status');
  const bg = kind === 'error' ? '#9b1c1c' : (kind === 'success' ? '#166534' : '#1f2430');
  el.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:100000;max-width:min(92vw,440px);padding:12px 18px;border-radius:12px;color:#fff;font:600 13.5px/1.5 Inter,system-ui,sans-serif;box-shadow:0 12px 32px rgba(0,0,0,.25);background:' + bg;
  el.textContent = text;
  document.body.appendChild(el);
  setTimeout(() => el.remove(), 5000);
};

// A clear sentence for a failed request: the server's own reason when it gave one.
window.requestErrorMessage = function (res, data, fallback) {
  const first = data && data.errors ? Object.values(data.errors)[0] : null;
  if (first && first[0]) return first[0];
  if (data && data.error) return data.error;
  const status = res ? res.status : 0;
  if (status === 413) return 'That file is too large to upload.';
  if (status === 419 || status === 401) return 'Your session has ended. Please sign in again.';
  if (status === 429) return 'You are doing that too quickly. Please wait a minute and try again.';
  if (status === 403) return 'You do not have permission to do that.';
  if (status === 404) return 'That item no longer exists. Reload the page to see the latest list.';
  if (status === 503) return 'The portal is under maintenance. Please try again shortly.';
  if (status >= 500) return 'Something went wrong on our side. Please try again in a moment.';
  return fallback;
};

// ─── Live badge and bell numbers ───────────────────────────────────────────
// Administrators: every 30 s while the tab is visible (and at once when they
// come back to it, which also keeps several open tabs in step) the pending,
// unread-message and alert numbers are refreshed without reloading the page.
(function () {
  if (window.__liveCountsBound) return;
  window.__liveCountsBound = true;
  let busy = false;

  function setNumber(key, value) {
    document.querySelectorAll('[data-live="' + key + '"]').forEach(function (el) {
      const cap = parseInt(el.dataset.cap || '0', 10);
      el.textContent = cap && value > cap ? cap + '+' : String(value);
      el.hidden = !value;
    });
  }
  function show(key, visible) {
    document.querySelectorAll('[data-live-show="' + key + '"]').forEach(function (el) { el.hidden = !visible; });
  }

  async function refresh() {
    const url = document.querySelector('meta[name="live-counts-url"]')?.content;
    if (!url || busy || document.visibilityState !== 'visible') return;
    busy = true;
    try {
      const res = await fetch(url, { headers: { Accept: 'application/json' }, signal: AbortSignal.timeout(15000) });
      if (!res.ok) return;
      const c = await res.json();
      const bell = (c.pending || 0) + (c.security ? 1 : 0) + (c.system ? 1 : 0);
      setNumber('pending', c.pending || 0);
      setNumber('chat', c.chat || 0);
      setNumber('bell', bell);
      document.querySelectorAll('[data-live="pending-title"]').forEach(function (el) {
        el.textContent = (c.pending || 0) + ' Pending Request' + (c.pending === 1 ? '' : 's');
      });
      show('pending', (c.pending || 0) > 0);
      show('security', !!c.security);
      if (c.security) { setNumber('security-failed', c.security.failed); setNumber('security-locks', c.security.locks); document.querySelectorAll('[data-live^="security-"]').forEach(function (el) { el.hidden = false; }); }
      show('system', !!c.system);
      document.querySelectorAll('[data-live="system"]').forEach(function (el) { el.textContent = c.system || ''; });
      show('empty', bell === 0);
    } catch (e) { /* offline or slow: try again on the next tick */ }
    finally { busy = false; }
  }

  setInterval(refresh, 30000);
  document.addEventListener('visibilitychange', refresh);
})();

// ─── Keep what was typed in a pop-up form when saving fails ────────────────
// A pop-up form remembers which form it was and where it posted; when the
// server sends the person back with an error, the same pop-up reopens with
// their text and the problem fields marked.
(function () {
  if (window.__modalRestoreBound) return;
  window.__modalRestoreBound = true;

  function setHidden(form, name, value) {
    let el = form.querySelector('input[type="hidden"][name="' + name + '"]');
    if (!el) { el = document.createElement('input'); el.type = 'hidden'; el.name = name; form.appendChild(el); }
    el.value = value;
  }

  document.addEventListener('submit', function (e) {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.id || !form.closest('#modalOverlay')) return;
    setHidden(form, '_restore_form', form.id);
    setHidden(form, '_restore_action', form.getAttribute('action') || '');
  }, true);

  function restore() {
    const holder = document.getElementById('formRestore');
    if (!holder) return;
    let payload;
    try { payload = JSON.parse(holder.textContent); } catch (e) { return; }
    holder.remove();
    const old = payload.old || {}, errors = payload.errors || {};
    const form = old._restore_form && document.getElementById(old._restore_form);
    if (!form) return;

    document.getElementById('openAddModal')?.click();   // the page's own way of opening the pop-up

    try {
      const url = new URL(old._restore_action || '', location.href);
      if (url.origin === location.origin) form.action = url.href;
    } catch (e) { /* keep the default action */ }

    Object.keys(old).forEach(function (name) {
      if (name === '_token' || name.startsWith('_restore')) return;
      const value = old[name];
      form.querySelectorAll('[name="' + CSS.escape(name) + '"]').forEach(function (field) {
        if (field.type === 'file' || field.type === 'password') return;
        if (field.type === 'checkbox' || field.type === 'radio') field.checked = String(field.value) === String(value) || (field.type === 'checkbox' && value && field.value === 'on');
        else field.value = value == null ? '' : value;
      });
    });

    if (String(old._method || '').toUpperCase() === 'PUT') {
      const title = document.getElementById('modalTitle');
      if (title) title.innerHTML = title.innerHTML.replace(/\bAdd\b/, 'Edit');
    }

    form.querySelector('.form-restore-error')?.remove();
    const box = document.createElement('div');
    box.className = 'form-restore-error';
    box.setAttribute('role', 'alert');
    box.style.cssText = 'margin:0 0 12px;padding:10px 14px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:13px;line-height:1.5;';
    const list = Object.values(errors).map(function (m) { return m[0]; });
    box.textContent = list.length > 1 ? 'Please fix these and save again: ' + list.join(' ') : (list[0] || 'Please check the form and save again.');
    const firstField = form.querySelector('input:not([type=hidden]), select, textarea');
    (firstField?.closest('.pr-field, .form-group, label, div') || form.firstElementChild)?.before(box);

    let focused = false;
    Object.keys(errors).forEach(function (name) {
      form.querySelectorAll('[name="' + CSS.escape(name) + '"]').forEach(function (field) {
        field.setAttribute('aria-invalid', 'true');
        field.style.borderColor = '#dc2626';
        field.addEventListener('input', function () { field.removeAttribute('aria-invalid'); field.style.borderColor = ''; }, { once: true });
        if (!focused) { field.focus(); focused = true; }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', restore);
  document.addEventListener('turbo:load', restore);
})();

// ─── Expired sign-in during a background request ────────────────────────────
// A 419 (expired form token) or 401, or being redirected to the sign-in page,
// means the session ended: tell the person and take them to sign in again.
(function () {
  if (window.__sessionGuard) return;
  window.__sessionGuard = true;
  const nativeFetch = window.fetch.bind(window);
  let warned = false;
  window.fetch = async function (...args) {
    const res = await nativeFetch(...args);
    const toLogin = res.redirected && /\/login(\?|$)/.test(new URL(res.url).pathname + new URL(res.url).search);
    if ((res.status === 419 || res.status === 401 || toLogin) && !warned) {
      warned = true;
      const box = document.createElement('div');
      box.setAttribute('role', 'alert');
      box.style.cssText = 'position:fixed;left:50%;top:18px;transform:translateX(-50%);z-index:100000;max-width:min(92vw,440px);padding:14px 18px;border-radius:12px;background:#1f2430;color:#fff;font:600 13.5px/1.5 Inter,system-ui,sans-serif;box-shadow:0 14px 34px rgba(0,0,0,.3)';
      box.textContent = 'Your session has ended. Taking you to the sign-in page… (anything not yet saved may need to be entered again)';
      document.body.appendChild(box);
      setTimeout(() => { window.location.href = (document.querySelector('meta[name="login-url"]')?.content) || '/login'; }, 2200);
    }
    return res;
  };
})();
