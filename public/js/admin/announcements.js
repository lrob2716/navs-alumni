'use strict';

if (!window.__ANNOUNCEMENTS_CLICK_BOUND__) {
  window.__ANNOUNCEMENTS_CLICK_BOUND__ = true;
  document.addEventListener('click', function (e) {
    if (e.target.closest('#openAddModal')) {
      const annForm    = document.getElementById('annForm');
      const formMethod = document.getElementById('formMethod');
      if (!annForm) return;
      annForm.reset();
      document.getElementById('annId').value = '';
      annForm.dataset.mode = 'add';
      document.getElementById('modalTitle').textContent = 'New announcement';
      formMethod.value  = 'POST';
      annForm.action    = annForm.dataset.storeUrl || annForm.action;
      annRefresh();
      showAnnOverlay();
      setTimeout(() => document.getElementById('fTitle')?.focus(), 50);
    }
  });
}

// Tick the radio button with this value (category, visibility).
function annSetRadio(name, value) {
  const form = document.getElementById('annForm');
  if (!form) return;
  const radio = [...form.querySelectorAll(`input[name="${name}"]`)].find(r => r.value === value && !r.disabled);
  if (radio) radio.checked = true;
}

// The save button says what will happen; the title shows how much room is left.
function annRefresh() {
  const form = document.getElementById('annForm');
  if (!form) return;
  const status  = form.querySelector('input[name="status"]:checked')?.value || 'draft';
  const editing = form.dataset.mode === 'edit';
  const text = document.getElementById('saveBtnText');
  const icon = document.getElementById('saveBtnIcon');
  if (text) text.textContent = status === 'published'
    ? (editing ? 'Save and publish' : 'Publish announcement')
    : (editing ? 'Save changes' : 'Save draft');
  if (icon) icon.className = 'fa ' + (status === 'published' ? 'fa-paper-plane' : 'fa-floppy-disk');
  const title = document.getElementById('fTitle');
  const count = document.getElementById('fTitleCount');
  if (title && count) count.textContent = title.value.length + ' / ' + (title.maxLength > 0 ? title.maxLength : 255);
}

function showAnnOverlay() {
  const overlay = document.getElementById('modalOverlay');
  if (!overlay) return;
  if (overlay.parentElement !== document.body) {
    document.body.appendChild(overlay);
  }
  overlay.setAttribute('style', [
    'display:flex', 'position:fixed', 'top:0', 'left:0',
    'width:100vw', 'height:100vh', 'z-index:99999',
    'background:rgba(15,23,42,0.45)',
    'align-items:center', 'justify-content:center',
    'padding:20px', 'box-sizing:border-box',
    'backdrop-filter:blur(2px)', '-webkit-backdrop-filter:blur(2px)',
    'pointer-events:all', 'opacity:1', 'visibility:visible',
  ].join(';'));

  const box = overlay.querySelector('.pr-modal');
  if (box) {
    box.style.setProperty('position',       'relative',           'important');
    box.style.setProperty('width',          '100%',               'important');
    box.style.setProperty('max-height',     'calc(100vh - 80px)', 'important');
    box.style.setProperty('display',        'flex',               'important');
    box.style.setProperty('flex-direction', 'column',             'important');
    box.style.setProperty('overflow',       'hidden',             'important');
    box.style.setProperty('pointer-events', 'all',                'important');
    box.style.setProperty('z-index',        '100000',             'important');
    box.style.setProperty('opacity',        '1',                  'important');
    box.style.setProperty('visibility',     'visible',            'important');
    box.style.setProperty('transform',      'none',               'important');
  }
  const body = overlay.querySelector('.pr-modal-body');
  if (body) {
    body.style.setProperty('flex',           '1 1 auto', 'important');
    body.style.setProperty('overflow-y',     'auto',     'important');
    body.style.setProperty('pointer-events', 'all',      'important');
    body.style.setProperty('opacity',        '1',        'important');
    body.style.setProperty('visibility',     'visible',  'important');
  }
  // (Radio buttons are hidden inside their chips, so they are left alone.)
  overlay.querySelectorAll('input:not([type="radio"]),select,textarea,button,a').forEach(el => {
    el.style.setProperty('pointer-events', 'all',      'important');
    el.style.setProperty('opacity',        '1',        'important');
    el.style.setProperty('visibility',     'visible',  'important');
    el.style.setProperty('position',       'relative', 'important');
    el.style.setProperty('z-index',        '100001',   'important');
  });
  document.body.style.overflow = 'hidden';
}

function hideAnnOverlay() {
  const overlay = document.getElementById('modalOverlay');
  if (overlay) overlay.setAttribute('style', 'display:none');
  document.body.style.overflow = '';
}

window.closeModal = function (e) {
  if (e === null || e.target === document.getElementById('modalOverlay')) hideAnnOverlay();
};

window.openEditModal = function (id, title, category, status, content) {
  const annForm    = document.getElementById('annForm');
  const formMethod = document.getElementById('formMethod');
  if (!annForm) return;
  annForm.reset();
  annForm.dataset.mode = 'edit';
  document.getElementById('annId').value    = id;
  document.getElementById('fTitle').value   = title;
  document.getElementById('fContent').value = content;
  annSetRadio('category', category);
  annSetRadio('status', status);
  document.getElementById('modalTitle').textContent = 'Edit announcement';
  formMethod.value = 'PUT';
  annForm.action   = annForm.dataset.updateUrl.replace('__ID__', id);
  annRefresh();
  showAnnOverlay();
};

if (!window.__ANNOUNCEMENTS_LOAD_BOUND__) {
  window.__ANNOUNCEMENTS_LOAD_BOUND__ = true;
  document.addEventListener('DOMContentLoaded', initAnnouncements);
  document.addEventListener('turbo:load',       initAnnouncements);
  document.addEventListener('turbo:render',     initAnnouncements);
}
// A page opened from the sidebar (Turbo) loads this script after Turbo's
// "page ready" event has already fired, so the setup also runs right away.
// The marker on the page element keeps it to once per page view.
if (document.readyState !== 'loading') initAnnouncements();

function initAnnouncements() {
  // Only on the Announcements page, once per page view (other pages have
  // filter buttons with the same class).
  const annTable = document.getElementById('annTable');
  if (!annTable || annTable._annReady) return;
  annTable._annReady = true;

  const annForm = document.getElementById('annForm');
  if (annForm) {
    annForm.addEventListener('input', annRefresh);
    annForm.addEventListener('change', annRefresh);
  }

  const overlay = document.getElementById('modalOverlay');
  if (overlay) {
    overlay.addEventListener('click', e => {
      if (e.target === overlay) hideAnnOverlay();
    });
  }

  if (!window._annEscBound) {
    window._annEscBound = true;
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') hideAnnOverlay();
    });
  }

  const filterBtns = document.querySelectorAll('.pr-filter-btn');
  const rows       = document.querySelectorAll('#annTable tbody tr[data-status]');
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

  rows.forEach((tr, i) => {
    tr.style.opacity   = '0';
    tr.style.transform = 'translateX(-8px)';
    tr.style.transition = 'opacity .35s ease, transform .35s ease';
    setTimeout(() => {
      tr.style.opacity   = '1';
      tr.style.transform = 'translateX(0)';
    }, 150 + Math.min(i, 8) * 60);   // long lists: the rest appear together
  });

  document.querySelectorAll('.ann-flash').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .5s ease';
      el.style.opacity    = '0';
      setTimeout(() => el.remove(), 500);
    }, 3500);
  });

  document.querySelectorAll('.stat-num[data-target]').forEach(el => {
    const target = parseInt(el.dataset.target, 10) || 0;
    el.textContent = '0';
    if (target === 0) return;
    const start = performance.now();
    const update = now => {
      const p = Math.min((now - start) / 1200, 1);
      el.textContent = Math.floor((1 - Math.pow(1 - p, 3)) * target);
      if (p < 1) requestAnimationFrame(update);
      else el.textContent = target;
    };
    requestAnimationFrame(update);
  });
}