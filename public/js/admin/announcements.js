/* ═══════════════════════════════════════════════════
   NAVS Admin — Announcements Page
   public/js/admin/announcements.js
═══════════════════════════════════════════════════ */

document.addEventListener('DOMContentLoaded', initAnnouncements);
document.addEventListener('turbo:load',       initAnnouncements);
document.addEventListener('turbo:render',     initAnnouncements);

function initAnnouncements() {

  const annForm    = document.getElementById('annForm');
  const formMethod = document.getElementById('formMethod');
  const overlay    = document.getElementById('modalOverlay');

  if (!annForm || !overlay) return;

  /* ══════════════════════════════════════════════════
     MODAL ENGINE — inline styles beat ALL CSS rules
     Fixes dashboard.css / announcements.css opacity:0
  ══════════════════════════════════════════════════ */
  function showOverlay() {
    // Move to <body> to escape stacking contexts
    if (overlay.parentElement !== document.body) {
      document.body.appendChild(overlay);
    }

    // setAttribute replaces the entire style attribute —
    // beats any CSS class rule including !important on classes
    overlay.setAttribute('style', [
      'display:flex',
      'position:fixed',
      'top:0', 'left:0',
      'width:100vw', 'height:100vh',
      'z-index:99999',
      'background:rgba(0,0,0,0.55)',
      'align-items:center',
      'justify-content:center',
      'padding:20px',
      'box-sizing:border-box',
      'backdrop-filter:blur(4px)',
      '-webkit-backdrop-filter:blur(4px)',
      'pointer-events:all',
      'opacity:1',
      'visibility:visible',
    ].join(';'));

    // Modal box — structural only, no color overrides so CSS vars still apply
    const box = overlay.querySelector('.pr-modal');
    if (box) {
      box.style.setProperty('position',       'relative',           'important');
      box.style.setProperty('border-radius',  '18px',               'important');
      box.style.setProperty('width',          '100%',               'important');
      box.style.setProperty('max-width',      '560px',              'important');
      box.style.setProperty('max-height',     'calc(100vh - 80px)', 'important');
      box.style.setProperty('display',        'flex',               'important');
      box.style.setProperty('flex-direction', 'column',             'important');
      box.style.setProperty('box-shadow',     '0 32px 80px rgba(0,0,0,0.30)', 'important');
      box.style.setProperty('overflow',       'hidden',             'important');
      box.style.setProperty('pointer-events', 'all',                'important');
      box.style.setProperty('z-index',        '100000',             'important');
      box.style.setProperty('opacity',        '1',                  'important');
      box.style.setProperty('visibility',     'visible',            'important');
      box.style.setProperty('transform',      'none',               'important');
    }

    // Scrollable body
    const body = overlay.querySelector('.pr-modal-body');
    if (body) {
      body.style.setProperty('flex',          '1 1 auto', 'important');
      body.style.setProperty('overflow-y',    'auto',     'important');
      body.style.setProperty('overflow-x',    'hidden',   'important');
      body.style.setProperty('pointer-events','all',      'important');
      body.style.setProperty('opacity',       '1',        'important');
      body.style.setProperty('visibility',    'visible',  'important');
    }

    // Every interactive element
    overlay.querySelectorAll('input, select, textarea, button, label, a').forEach(el => {
      el.style.setProperty('pointer-events', 'all',      'important');
      el.style.setProperty('opacity',        '1',        'important');
      el.style.setProperty('visibility',     'visible',  'important');
      el.style.setProperty('position',       'relative', 'important');
      el.style.setProperty('z-index',        '100001',   'important');
    });

    document.body.style.overflow = 'hidden';
  }

  function hideOverlay() {
    overlay.setAttribute('style', 'display:none');
    document.body.style.overflow = '';
  }

  /* ══════════════════════════
     MODAL — ADD
  ══════════════════════════ */
  const addBtn = document.getElementById('openAddModal');
  if (addBtn && !addBtn._annBound) {
    addBtn._annBound = true;
    addBtn.addEventListener('click', () => {
      annForm.reset();
      document.getElementById('annId').value             = '';
      document.getElementById('modalTitle').innerHTML    = '<i class="fa fa-bullhorn"></i> Add Announcement';
      document.getElementById('saveBtnText').textContent = 'Save Announcement';
      formMethod.value = 'POST';
      annForm.action   = annForm.dataset.storeUrl || annForm.action;
      showOverlay();
    });
  }

  /* ══════════════════════════
     MODAL — EDIT
  ══════════════════════════ */
  window.openEditModal = function(id, title, category, status, content) {
    document.getElementById('annId').value             = id;
    document.getElementById('fTitle').value            = title;
    document.getElementById('fCategory').value         = category;
    document.getElementById('fStatus').value           = status;
    document.getElementById('fContent').value          = content;
    document.getElementById('modalTitle').innerHTML    = '<i class="fa fa-pen-to-square"></i> Edit Announcement';
    document.getElementById('saveBtnText').textContent = 'Update Announcement';
    formMethod.value = 'PUT';
    annForm.action   = `/announcements/${id}`;
    showOverlay();
  };

  /* ══════════════════════════
     MODAL — CLOSE
  ══════════════════════════ */
  window.closeModal = function(e) {
    if (e === null || e.target === overlay) hideOverlay();
  };

  // Backdrop click
  if (!overlay._annBackdrop) {
    overlay._annBackdrop = true;
    overlay.addEventListener('click', e => {
      if (e.target === overlay) hideOverlay();
    });
  }

  // ESC key
  if (!window._annEscBound) {
    window._annEscBound = true;
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') hideOverlay();
    });
  }

  /* ══════════════════════════
     FILTER TABS
  ══════════════════════════ */
  const filterBtns = document.querySelectorAll('.pr-filter-btn');
  const rows       = document.querySelectorAll('#annTable tbody tr');
  const tableCount = document.getElementById('tableCount');
  const emptyState = document.getElementById('emptyState');

  function applyFilter(filter) {
    let visible = 0;
    rows.forEach(tr => {
      const show = filter === 'all' || tr.dataset.status === filter;
      tr.style.display = show ? '' : 'none';
      if (show) visible++;
    });
    if (tableCount) tableCount.textContent = visible + ' announcement' + (visible !== 1 ? 's' : '');
    if (emptyState) emptyState.style.display = visible === 0 ? 'flex' : 'none';
  }

  filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      filterBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      applyFilter(btn.dataset.filter);
    });
  });

  /* ══════════════════════════
     TABLE ROW ENTRANCE
  ══════════════════════════ */
  document.querySelectorAll('#annTable tbody tr').forEach((tr, i) => {
    if (tr._animated) return;
    tr._animated = true;
    tr.style.opacity   = '0';
    tr.style.transform = 'translateX(-8px)';
    tr.style.transition= 'opacity .38s ease, transform .38s ease';
    setTimeout(() => {
      tr.style.opacity   = '1';
      tr.style.transform = 'translateX(0)';
    }, 200 + i * 60);
  });

  /* ══════════════════════════
     STAT COUNTER ANIMATION
  ══════════════════════════ */
  document.querySelectorAll('.stat-num[data-target]').forEach(el => {
    if (el._counted) return;
    el._counted = true;
    const target = parseInt(el.dataset.target, 10) || 0;
    const start  = performance.now();
    el.textContent = '0';
    const update = now => {
      const p = Math.min((now - start) / 1200, 1);
      el.textContent = Math.floor((1 - Math.pow(1 - p, 3)) * target);
      if (p < 1) requestAnimationFrame(update);
      else el.textContent = target;
    };
    requestAnimationFrame(update);
  });
}