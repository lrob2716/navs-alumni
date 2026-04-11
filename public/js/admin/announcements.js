document.addEventListener('turbo:load', function() {
/* ══════════════════════════
   FILTER TABS
══════════════════════════ */
const filterBtns = document.querySelectorAll('.pr-filter-btn');
const rows        = document.querySelectorAll('#annBody tr');
const emptyState  = document.getElementById('emptyState');
const tableCount  = document.getElementById('tableCount');

function applyFilter(filter) {
  let visible = 0;
  rows.forEach(tr => {
    const show = filter === 'all' || tr.dataset.status === filter;
    tr.style.display = show ? '' : 'none';
    if (show) visible++;
  });
  tableCount.textContent = visible + ' announcement' + (visible !== 1 ? 's' : '');
  emptyState.style.display = visible === 0 ? 'flex' : 'none';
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

/* ══════════════════════════
   SEARCH
══════════════════════════ */
function applySearch(q) {
  let visible = 0;
  rows.forEach(tr => {
    const text = tr.textContent.toLowerCase();
    const show = text.includes(q);
    tr.style.display = show ? '' : 'none';
    if (show) visible++;
  });
  tableCount.textContent = visible + ' announcement' + (visible !== 1 ? 's' : '');
  emptyState.style.display = visible === 0 ? 'flex' : 'none';
}

document.getElementById('searchInput')?.addEventListener('input', function () {
  const activeFilter = document.querySelector('.pr-filter-btn.active')?.dataset.filter || 'all';
  applyFilter(activeFilter);
  if (this.value.trim()) applySearch(this.value.trim().toLowerCase());
});

/* ══════════════════════════
   MODAL — ADD
══════════════════════════ */
const overlay   = document.getElementById('modalOverlay');
const annForm   = document.getElementById('annForm');
const formMethod= document.getElementById('formMethod');

document.getElementById('openAddModal')?.addEventListener('click', () => {
  // reset form
  annForm.reset();
  document.getElementById('annId').value      = '';
  document.getElementById('modalTitle').innerHTML = '<i class="fa fa-bullhorn"></i> Add Announcement';
  document.getElementById('saveBtnText').textContent = 'Save Announcement';
  formMethod.value = 'POST';
  annForm.action   = annForm.dataset.storeUrl || annForm.action;
  overlay.classList.add('open');
});

/* ══════════════════════════
   MODAL — EDIT
══════════════════════════ */
function openEditModal(id, title, category, status) {
  document.getElementById('annId').value       = id;
  document.getElementById('fTitle').value      = title;
  document.getElementById('fCategory').value   = category;
  document.getElementById('fStatus').value     = status;
  document.getElementById('fContent').value    = '';
  document.getElementById('modalTitle').innerHTML = '<i class="fa fa-pen-to-square"></i> Edit Announcement';
  document.getElementById('saveBtnText').textContent = 'Update Announcement';
  formMethod.value = 'PUT';
  // swap action to update route — adjust URL pattern as needed
  annForm.action = `/announcements/${id}`;
  overlay.classList.add('open');
}

/* ══════════════════════════
   MODAL — CLOSE
══════════════════════════ */
function closeModal(e) {
  if (e === null || e.target === overlay) overlay.classList.remove('open');
}
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') overlay.classList.remove('open');
});

/* ══════════════════════════
   TABLE ROW ENTRANCE
══════════════════════════ */
document.querySelectorAll('#annBody tr').forEach((tr, i) => {
  tr.style.opacity   = '0';
  tr.style.transform = 'translateX(-8px)';
  tr.style.transition= 'opacity .38s ease, transform .38s ease';
  setTimeout(() => {
    tr.style.opacity   = '1';
    tr.style.transform = 'translateX(0)';
  }, 380 + i * 80);
});
});