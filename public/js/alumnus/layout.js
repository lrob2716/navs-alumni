'use strict';

// ── Light / dark ───────────────────────────────────────────────────────────
// The choice is kept in this browser (navs_theme, the same as the admin portal).
function alSyncThemeButton() {
  const dark = document.documentElement.classList.contains('dark');
  const btn  = document.getElementById('alThemeBtn');
  const icon = document.getElementById('alThemeIcon');
  if (icon) icon.className = 'fa ' + (dark ? 'fa-sun' : 'fa-moon');
  if (btn) {
    btn.setAttribute('aria-pressed', dark ? 'true' : 'false');
    btn.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    btn.title = dark ? 'Light mode' : 'Dark mode';
  }
}
document.getElementById('alThemeBtn')?.addEventListener('click', () => {
  const dark = document.documentElement.classList.toggle('dark');
  try { localStorage.setItem('navs_theme', dark ? 'dark' : 'light'); } catch (e) { /* storage blocked */ }
  alSyncThemeButton();
});
alSyncThemeButton();

function toggleSidebar() {
  document.getElementById('alSidebar').classList.toggle('open');
  document.getElementById('alSbOverlay').classList.toggle('active');
}

function closeSidebar() {
  document.getElementById('alSidebar')?.classList.remove('open');
  document.getElementById('alSbOverlay')?.classList.remove('active');
}

const ROUTES = window.__ROUTES__ || {};

function getCsrf() {
  return document.querySelector('meta[name="csrf-token"]')?.content
      || window.__CSRF__
      || '';
}

// ─── Notification dropdown ──────────────────────────────────────────────────
const notifBtn  = document.getElementById('alNotifBtn');
const notifDrop = document.getElementById('alNotifDropdown');
if (notifBtn && notifDrop) {
  notifBtn.addEventListener('click', function (e) {
    e.stopPropagation();
    notifDrop.classList.toggle('open');
  });
  notifDrop.addEventListener('click', e => e.stopPropagation());
  document.addEventListener('click', () => notifDrop.classList.remove('open'));
}

// ─── Smooth page transitions ─────────────────────────────────────────────────
// Each page is now a real route (no more client-side tab switching), so a plain
// browser navigation can feel like an abrupt flash compared to the old
// tab-toggle version. Fade-in on load is handled purely by CSS (see layout.css
// - no JS needed for that half). This just handles the fade-OUT: intercept
// clicks on internal nav links, play a short fade, then let navigation proceed.
const FADE_OUT_MS = 160;

function navigateWithFade(url) {
  document.body.classList.add('al-page-leaving');
  setTimeout(() => { window.location.href = url; }, FADE_OUT_MS);
}

document.querySelectorAll('.al-sidebar a.al-sb-item, .al-header-user').forEach(link => {
  link.addEventListener('click', function (e) {
    const href = this.getAttribute('href');
    // Skip anchors, new-tab links, or anything without a real destination -
    // only fade for genuine same-page internal navigation.
    if (!href || href === '#' || this.target === '_blank') return;
    e.preventDefault();
    navigateWithFade(href);
  });
});

// Browser back/forward restores the page from cache in some browsers without
// re-running the fade-in animation - force it to replay so back/forward feels
// consistent with a fresh navigation.
window.addEventListener('pageshow', function (e) {
  if (e.persisted) {
    document.body.classList.remove('al-page-leaving');
    document.body.classList.remove('al-page-enter-replay');
    void document.body.offsetWidth; // force reflow so the animation restarts
    document.body.classList.add('al-page-enter-replay');
  }
});
// ─── Phone navigation: "Me" sheet and the Chat tab ───────────────────────────
function openAlSheet() {
  document.getElementById('alSheet')?.classList.add('open');
  document.getElementById('alSheet')?.setAttribute('aria-hidden', 'false');
  document.getElementById('alSheetBackdrop')?.classList.add('active');
}

function closeAlSheet() {
  document.getElementById('alSheet')?.classList.remove('open');
  document.getElementById('alSheet')?.setAttribute('aria-hidden', 'true');
  document.getElementById('alSheetBackdrop')?.classList.remove('active');
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeAlSheet(); });

// The Chat tab mirrors the chat panel (highlighted while open) and its unread count.
(function () {
  const navChat  = document.getElementById('alNavChat');
  const navBadge = document.getElementById('alNavChatBadge');
  const panel    = document.getElementById('alChatPanel');
  const badge    = document.getElementById('alChatBadge');
  if (!navChat) return;

  if (panel) new MutationObserver(() => navChat.classList.toggle('active', panel.classList.contains('open')))
    .observe(panel, { attributes: true, attributeFilter: ['class'] });

  if (badge && navBadge) {
    const sync = () => {
      const shown = badge.style.display !== 'none' && badge.textContent.trim() !== '0' && badge.textContent.trim() !== '';
      navBadge.hidden = !shown;
      navBadge.textContent = badge.textContent.trim();
    };
    new MutationObserver(sync).observe(badge, { attributes: true, childList: true, characterData: true, subtree: true });
    sync();
  }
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
