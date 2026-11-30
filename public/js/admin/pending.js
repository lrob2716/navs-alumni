function initPending() {
  // Only on the Pending Requests page, once per page view.
  const pendingBody = document.getElementById('pendingBody');
  if (!pendingBody || pendingBody._pendingReady) return;
  pendingBody._pendingReady = true;

  const filterBtns = document.querySelectorAll('.pr-filter-btn');
  const rows       = document.querySelectorAll('#pendingBody tr[data-status]');   // request rows only
  const emptyState = document.getElementById('emptyState');                     // "No matching requests"
  const tableCount = document.getElementById('tableCount');

  function showCount(visible) {
    if (tableCount) tableCount.textContent = visible + ' request' + (visible !== 1 ? 's' : '');
    emptyState?.toggleAttribute('hidden', visible !== 0 || rows.length === 0);
  }

  function applyFilter(filter) {
    let visible = 0;
    rows.forEach(tr => {
      const show = filter === 'all' || tr.dataset.status === filter;
      tr.style.display = show ? '' : 'none';
      if (show) visible++;
    });
    showCount(visible);
  }

  function applySearch(q) {
    let visible = 0;
    rows.forEach(tr => {
      if (tr.style.display === 'none') return;
      const show = tr.textContent.toLowerCase().includes(q);
      tr.style.display = show ? '' : 'none';
      if (show) visible++;
    });
    showCount(visible);
  }

  filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      filterBtns.forEach(b => { b.classList.remove('active'); b.setAttribute('aria-pressed', 'false'); });
      btn.classList.add('active');
      btn.setAttribute('aria-pressed', 'true');
      applyFilter(btn.dataset.filter);
      const q = document.getElementById('searchInput')?.value.trim().toLowerCase();
      if (q) applySearch(q);
    });
  });

  document.getElementById('searchInput')?.addEventListener('input', function () {
    const activeFilter = document.querySelector('.pr-filter-btn.active')?.dataset.filter || 'all';
    applyFilter(activeFilter);
    if (this.value.trim()) applySearch(this.value.trim().toLowerCase());
  });

  rows.forEach((tr, i) => {
    tr.style.opacity = '0';
    tr.style.transform = 'translateX(-8px)';
    tr.style.transition = 'opacity .38s ease, transform .38s ease';
    setTimeout(() => {
      tr.style.opacity = '1';
      tr.style.transform = 'translateX(0)';
    }, 380 + Math.min(i, 8) * 80);   // long lists: the rest appear together
  });

}

if (!window.__PENDING_LOAD_BOUND__) {
  window.__PENDING_LOAD_BOUND__ = true;
  document.addEventListener('turbo:load', initPending);
}
// A page opened from the sidebar (Turbo) loads this script after Turbo's
// "page ready" event has already fired, so the setup also runs right away.
// The marker on the page element keeps it to once per page view.
if (document.readyState !== 'loading') initPending();
