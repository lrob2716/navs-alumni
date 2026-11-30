// Pending Requests: the two tabs (new accounts / yearbook requests) and the
// Waiting / Approved / Rejected / All filter of the yearbook requests.

function initPending() {
  // Only on the Pending Requests page, once per page view.
  const root = document.getElementById('panelAccounts');
  if (!root || root._pendingReady) return;
  root._pendingReady = true;

  // ── Tabs ──────────────────────────────────────────────────────────────
  const tabs = document.querySelectorAll('.pq-tab');
  function showTab(name) {
    tabs.forEach(t => {
      const on = t.dataset.tab === name;
      t.classList.toggle('active', on);
      t.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    document.getElementById('panelAccounts').hidden = name !== 'accounts';
    document.getElementById('panelRequests').hidden = name !== 'requests';
    // In the address too, so a refresh, or saving an Approve / Reject, comes back to this tab.
    try {
      const url = new URL(location.href);
      url.searchParams.set('tab', name);
      url.hash = '';
      history.replaceState(history.state, '', url);
    } catch (e) { /* old browser: the tab just resets on reload */ }
  }
  tabs.forEach(t => t.addEventListener('click', () => showTab(t.dataset.tab)));
  // Arrow keys move between the two tabs, as in any tab list.
  tabs.forEach((t, i) => t.addEventListener('keydown', e => {
    if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
    const next = tabs[(i + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
    next.focus();
    showTab(next.dataset.tab);
  }));
  // Old links to …/pending#newAccounts open the accounts tab.
  if (location.hash === '#newAccounts') showTab('accounts');

  // ── Yearbook request filter ───────────────────────────────────────────
  const rows    = document.querySelectorAll('#pendingBody tr[data-status]');
  const filters = document.querySelectorAll('.pq-filter');
  const empty   = document.getElementById('emptyState');
  function applyFilter(name) {
    let shown = 0;
    rows.forEach(tr => {
      const on = name === 'all' || tr.dataset.status === name;
      tr.hidden = !on;
      if (on) shown++;
    });
    filters.forEach(b => {
      const on = b.dataset.filter === name;
      b.classList.toggle('active', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    if (empty) empty.hidden = shown !== 0;
  }
  filters.forEach(b => b.addEventListener('click', () => applyFilter(b.dataset.filter)));
  document.querySelectorAll('.pq-link[data-filter]').forEach(b => b.addEventListener('click', () => applyFilter(b.dataset.filter)));
  const active = document.querySelector('.pq-filter.active');
  if (active) applyFilter(active.dataset.filter);
}

if (!window.__PENDING_LOAD_BOUND__) {
  window.__PENDING_LOAD_BOUND__ = true;
  document.addEventListener('turbo:load', initPending);
}
// A page opened from the sidebar (Turbo) loads this script after Turbo's
// "page ready" event has already fired, so the setup also runs right away.
// The marker on the page element keeps it to once per page view.
if (document.readyState !== 'loading') initPending();
