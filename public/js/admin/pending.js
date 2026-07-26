function initPending() {

  const filterBtns = document.querySelectorAll('.pr-filter-btn');
  const rows = document.querySelectorAll('#pendingBody tr');
  const emptyState = document.getElementById('emptyState');
  const tableCount = document.getElementById('tableCount');

  function applyFilter(filter) {
    let visible = 0;
    rows.forEach(tr => {
      const status = tr.dataset.status;
      const show = filter === 'all' || status === filter;
      tr.style.display = show ? '' : 'none';
      if (show) visible++;
    });
    tableCount.textContent = visible + ' request' + (visible !== 1 ? 's' : '');
    emptyState.style.display = visible === 0 ? 'flex' : 'none';
    if (visible === 0) emptyState.style.flexDirection = 'column';
  }

  filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      filterBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      applyFilter(btn.dataset.filter);
      const q = document.getElementById('searchInput')?.value.trim().toLowerCase();
      if (q) applySearch(q);
    });
  });

  function applySearch(q) {
    let visible = 0;
    rows.forEach(tr => {
      if (tr.style.display === 'none' && !q) return;
      const text = tr.textContent.toLowerCase();
      const show = text.includes(q);
      tr.style.display = show ? '' : 'none';
      if (show) visible++;
    });
    tableCount.textContent = visible + ' request' + (visible !== 1 ? 's' : '');
    emptyState.style.display = visible === 0 ? 'flex' : 'none';
    if (visible === 0) emptyState.style.flexDirection = 'column';
  }

  document.getElementById('searchInput')?.addEventListener('input', function () {
    const activeFilter = document.querySelector('.pr-filter-btn.active')?.dataset.filter || 'all';
    applyFilter(activeFilter);
    if (this.value.trim()) applySearch(this.value.trim().toLowerCase());
  });

  document.querySelectorAll('#pendingBody tr').forEach((tr, i) => {
    tr.style.opacity = '0';
    tr.style.transform = 'translateX(-8px)';
    tr.style.transition = 'opacity .38s ease, transform .38s ease';
    setTimeout(() => {
      tr.style.opacity = '1';
      tr.style.transform = 'translateX(0)';
    }, 380 + i * 80);
  });

}

if (!window.__PENDING_LOAD_BOUND__) {
  window.__PENDING_LOAD_BOUND__ = true;
  document.addEventListener('turbo:load', initPending);
}