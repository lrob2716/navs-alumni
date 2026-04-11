document.addEventListener('turbo:load', function() { 
/* ══════════════════════════
   FILTER TABS
══════════════════════════ */
const filterBtns = document.querySelectorAll('.pr-filter-btn');
const rows        = document.querySelectorAll('#pendingBody tr');
const emptyState  = document.getElementById('emptyState');
const tableCount  = document.getElementById('tableCount');

function applyFilter(filter) {
  let visible = 0;
  rows.forEach(tr => {
    const status = tr.dataset.status;
    const show   = filter === 'all' || status === filter;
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
    // sync search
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

document.getElementById('searchInput')?.addEventListener('input', function() {
  const activeFilter = document.querySelector('.pr-filter-btn.active')?.dataset.filter || 'all';
  applyFilter(activeFilter);          // reset filter first
  if (this.value.trim()) applySearch(this.value.trim().toLowerCase());
});

/* ══════════════════════════
   MODAL
══════════════════════════ */
const overlay = document.getElementById('modalOverlay');

function openModal(id, name, email, date, status) {
  document.getElementById('mId').textContent    = '#' + id;
  document.getElementById('mName').textContent  = name;
  document.getElementById('mEmail').textContent = email;
  document.getElementById('mDate').textContent  = date;
  document.getElementById('mAvatar').textContent = name.charAt(0).toUpperCase();

  // status badge
  const statusMap = {
    pending:  ['badge-pending',  'Pending'],
    approved: ['badge-success',  'Approved'],
    rejected: ['badge-rejected', 'Rejected'],
  };
  const [cls, label] = statusMap[status] || ['badge-pending','Pending'];
  document.getElementById('mStatus').innerHTML =
    `<span class="badge ${cls}">${label}</span>`;

  // footer actions
  const footer = document.getElementById('mFooter');
  footer.innerHTML = status === 'pending'
    ? `<button class="pr-btn pr-btn-reject" onclick="closeModal(null)"><i class="fa fa-xmark"></i> Close</button>
       <button class="pr-btn pr-btn-approve" onclick="closeModal(null)"><i class="fa fa-check"></i> Approve</button>`
    : `<button class="pr-btn pr-btn-view" style="color:var(--text);border-color:var(--border)" onclick="closeModal(null)">
         <i class="fa fa-xmark"></i> Close
       </button>`;

  overlay.classList.add('open');
}

function closeModal(e) {
  if (e === null || e.target === overlay) overlay.classList.remove('open');
}

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') overlay.classList.remove('open');
});

/* ══════════════════════════
   TABLE ROW ENTRANCE (reuse dashboard pattern)
══════════════════════════ */
document.querySelectorAll('#pendingBody tr').forEach((tr, i) => {
  tr.style.opacity   = '0';
  tr.style.transform = 'translateX(-8px)';
  tr.style.transition= 'opacity .38s ease, transform .38s ease';
  setTimeout(() => {
    tr.style.opacity   = '1';
    tr.style.transform = 'translateX(0)';
  }, 380 + i * 80);
});
});