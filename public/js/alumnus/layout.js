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