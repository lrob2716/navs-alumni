'use strict';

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