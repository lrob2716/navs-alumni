'use strict';

function _strandInit() {
  var grid = document.getElementById('strandGrid');
  if (!grid || grid._strandReady) return;
  grid._strandReady = true;

  document.querySelectorAll('.stat-num[data-target]').forEach(function (el) {
    el._counted = false;
    var target = parseInt(el.dataset.target, 10) || 0;
    el.textContent = '0';
    if (target === 0) return;
    var start = performance.now();
    var step = function (ts) {
      var p = Math.min((ts - start) / 1200, 1);
      el.textContent = Math.floor(p * target);
      if (p < 1) requestAnimationFrame(step);
      else el.textContent = target;
    };
    requestAnimationFrame(step);
  });

  document.querySelectorAll('.strand-grad-num[data-target]').forEach(function (el) {
    el._counted = false;
    var target = parseInt(el.dataset.target, 10) || 0;
    el.textContent = '0';
    if (target === 0) return;
    var s = performance.now();
    var upd = function (now) {
      var p = Math.min((now - s) / 1400, 1);
      el.textContent = Math.floor((1 - Math.pow(1 - p, 4)) * target).toLocaleString();
      if (p < 1) requestAnimationFrame(upd);
      else el.textContent = target.toLocaleString();
    };
    requestAnimationFrame(upd);
  });

  document.querySelectorAll('.strand-card').forEach(function (card, i) {
    card.style.opacity = '0';
    card.style.transform = 'translateY(24px)';
    card.style.transition = 'opacity .5s ease, transform .5s ease';
    setTimeout(function () {
      card.style.opacity = '1';
      card.style.transform = 'translateY(0)';
    }, 80 + Math.min(i, 8) * 100);   // many strands: the rest appear together
  });

  document.querySelectorAll('.strand-progress-bar').forEach(function (bar) {
    var w = getComputedStyle(bar).getPropertyValue('--bar-width').trim();
    bar.style.width = '0%';
    bar.style.transition = 'width .8s cubic-bezier(.4,0,.2,1)';
    setTimeout(function () { bar.style.width = w; }, 400);
  });

  document.removeEventListener('click', _strandOutsideClick);
  document.addEventListener('click', _strandOutsideClick);

  // The whole card opens the strand details (the ⋮ menu keeps its own actions).
  grid.addEventListener('click', _strandCardClick);
}

function _strandCardClick(e) {
  if (e.target.closest('.strand-card-menu, .strand-view-btn, a, button, input, form')) return;
  var card = e.target.closest('.strand-card');
  if (!card) return;
  var sel = window.getSelection && window.getSelection();
  if (sel && !sel.isCollapsed && card.contains(sel.anchorNode)) return;   // selecting text, not clicking
  var btn = card.querySelector('.strand-view-btn');
  if (btn) openViewModal(btn);
}

function _strandOutsideClick(e) {
  if (!e.target.closest('.strand-card-menu')) {
    document.querySelectorAll('.strand-dropdown.open').forEach(function (d) {
      d.classList.remove('open');
    });
  }
}

function toggleMenu(id) {
  var el = document.getElementById('menu-' + id);
  if (!el) return;
  var isOpen = el.classList.contains('open');
  document.querySelectorAll('.strand-dropdown.open').forEach(function (d) {
    d.classList.remove('open');
  });
  if (!isOpen) el.classList.add('open');
}

// ── Strand details window ──────────────────────────────────────────────────
// Names come from alumni records (people type them when they register), so
// they are only ever set as text, never as HTML.

function _svInitials(name) {
  var parts = String(name || '').trim().split(/\s+/).filter(Boolean);
  if (!parts.length) return '?';
  var first = parts[0].charAt(0);
  var last  = parts.length > 1 ? parts[parts.length - 1].charAt(0) : '';
  return (first + last).toUpperCase();
}

function _svRow(a) {
  var li = document.createElement('li');
  li.className = 'sv-row';
  li.dataset.search = (String(a.name || '') + ' ' + (a.year || '')).toLowerCase();

  var avatar = document.createElement('span');
  avatar.className = 'sv-avatar';
  avatar.setAttribute('aria-hidden', 'true');
  avatar.textContent = _svInitials(a.name);

  var main = document.createElement('span');
  main.className = 'sv-row-main';
  var name = document.createElement('span');
  name.className = 'sv-row-name';
  name.textContent = a.name || 'Unnamed';
  var meta = document.createElement('span');
  meta.className = 'sv-row-meta';
  meta.textContent = a.year ? 'Batch ' + a.year : 'Batch not set';
  main.appendChild(name);
  main.appendChild(meta);

  li.appendChild(avatar);
  li.appendChild(main);

  if (a.account) {
    var tag = document.createElement('span');
    tag.className = 'sv-tag';
    tag.textContent = 'Has account';
    li.appendChild(tag);
  }
  return li;
}

function _svFilter() {
  var input = document.getElementById('vSearch');
  var q = input ? input.value.trim().toLowerCase() : '';
  var shown = 0;
  document.querySelectorAll('#vAlumniList .sv-row').forEach(function (row) {
    var match = !q || row.dataset.search.indexOf(q) !== -1;
    row.hidden = !match;
    if (match) shown++;
  });
  var none = document.getElementById('vNoMatch');
  if (none) none.hidden = shown !== 0 || !q;
}

var _svOpener = null;

function _svKey(e) {
  if (e.key === 'Escape') window.closeView(null);
}

if (!window.__STRAND_FORM_ESC__) {
  window.__STRAND_FORM_ESC__ = true;
  document.addEventListener('keydown', function (e) {
    var el = document.getElementById('modalOverlay');
    if (e.key === 'Escape' && el && el.style.display === 'flex') window.closeModal(null);
  });
}

function openViewModal(btn) {
  var el = document.getElementById('viewOverlay');
  if (!el || !btn || !btn.dataset) return;

  var d = btn.dataset;
  var alumni = [];
  try { alumni = JSON.parse(d.alumni || '[]'); } catch (err) { alumni = []; }
  if (!Array.isArray(alumni)) alumni = [];
  // Older pages sent names only.
  alumni = alumni.map(function (a) { return typeof a === 'string' ? { name: a, year: null, account: false } : a; });

  var set = function (id, text) { var n = document.getElementById(id); if (n) n.textContent = text; };
  set('vCode', d.code || '—');
  set('vName', d.name || '');
  set('vGrads', String(alumni.length));
  set('vAccounts', String(alumni.filter(function (a) { return a.account; }).length));
  var years = {};
  alumni.forEach(function (a) { if (a.year) years[a.year] = true; });
  set('vBatches', String(Object.keys(years).length));
  set('vListCount', String(alumni.length));
  set('vEmptyTitle', 'No graduates in ' + (d.code || 'this strand') + ' yet');

  var icon = document.getElementById('vIcon');
  if (icon) {
    var i = document.createElement('i');
    i.className = 'fa ' + (/^fa-[a-z0-9-]+$/.test(d.icon || '') ? d.icon : 'fa-graduation-cap');
    icon.replaceChildren(i);
  }

  var list = document.getElementById('vAlumniList');
  if (list) {
    list.replaceChildren.apply(list, alumni.map(_svRow));
    list.hidden = alumni.length === 0;
  }
  var empty = document.getElementById('vEmpty');
  if (empty) empty.hidden = alumni.length !== 0;

  var search = document.getElementById('vSearch');
  if (search) {
    search.value = '';
    search.hidden = alumni.length < 6;
    search.oninput = _svFilter;
  }
  _svFilter();

  var link = document.getElementById('vAlumniLink');
  if (link && link.dataset.base) {
    link.href = link.dataset.base + (d.code ? '?strand=' + encodeURIComponent(d.code) : '');
  }

  el.style.cssText = 'display:flex;position:fixed;inset:0;z-index:99999;background:rgba(15,23,42,.45);align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(2px);pointer-events:all;opacity:1;';
  document.removeEventListener('keydown', _svKey);
  document.addEventListener('keydown', _svKey);
  _svOpener = btn;
  var close = el.querySelector('.pr-modal-close');
  if (close) close.focus();
}

window.closeView = function (e) {
  if (e && e.target !== document.getElementById('viewOverlay')) return;
  var el = document.getElementById('viewOverlay');
  if (!el || el.style.display === 'none') return;
  el.style.cssText = 'display:none;';
  document.removeEventListener('keydown', _svKey);
  if (_svOpener && document.contains(_svOpener)) _svOpener.focus();
  _svOpener = null;
};

// ── Add / edit strand window ────────────────────────────────────────────

function _sfOverlayOpen() {
  var overlay = document.getElementById('modalOverlay');
  if (overlay) overlay.style.cssText = 'display:flex;position:fixed;inset:0;z-index:99999;background:rgba(15,23,42,.45);align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(2px);pointer-events:all;opacity:1;';
}

// The little card at the bottom shows how the strand will look.
function _sfPreview() {
  var form = document.getElementById('strandForm');
  if (!form) return;
  var code = document.getElementById('fCode');
  var name = document.getElementById('fName');
  var icon = form.querySelector('input[name="icon"]:checked');
  var pc = document.getElementById('fPreviewCode');
  var pn = document.getElementById('fPreviewName');
  var pi = document.getElementById('fPreviewIcon');
  if (pc) pc.textContent = (code && code.value.trim()) || 'CODE';
  if (pn) pn.textContent = (name && name.value.trim()) || 'Full name of the strand';
  if (pi) {
    var iconClass = icon ? icon.value : (form.dataset.keepIcon || 'fa-graduation-cap');
    var i = document.createElement('i');
    i.className = 'fa ' + (/^fa-[a-z0-9-]+$/.test(iconClass) ? iconClass : 'fa-graduation-cap');
    pi.replaceChildren(i);
  }
  var note = document.getElementById('fRenameNote');
  if (note) note.hidden = !(form.dataset.mode === 'edit' && code && code.value.trim() !== (form.dataset.oldCode || ''));
}

function _sfBind() {
  var form = document.getElementById('strandForm');
  if (!form || form._sfBound) return;
  form._sfBound = true;
  form.addEventListener('input', function (e) {
    if (e.target.id === 'fCode') {
      // Codes are written in capitals (STEM, ABM); keep the cursor where it was.
      var el = e.target, pos = el.selectionStart;
      el.value = el.value.toUpperCase();
      try { el.setSelectionRange(pos, pos); } catch (err) {}
    }
    _sfPreview();
  });
  form.addEventListener('change', _sfPreview);
}

function _sfFill(mode, id, code, name, icon) {
  var form = document.getElementById('strandForm');
  if (!form) return false;
  _sfBind();
  form.reset();
  form.dataset.mode = mode;
  form.dataset.oldCode = code || '';
  form.dataset.keepIcon = icon || '';
  document.getElementById('modalTitle').textContent = mode === 'edit' ? 'Edit strand' : 'New strand';
  document.getElementById('saveBtnText').textContent = mode === 'edit' ? 'Save changes' : 'Add strand';
  document.getElementById('formMethod').value = mode === 'edit' ? 'PUT' : 'POST';
  document.getElementById('strandId').value   = id || '';
  document.getElementById('fCode').value      = code || '';
  document.getElementById('fName').value      = name || '';
  var radios = form.querySelectorAll('input[name="icon"]');
  if (mode === 'edit') {
    // An icon that is not in the list is kept as it is (nothing is sent).
    radios.forEach(function (r) { r.checked = r.value === icon; });
  }
  var storeUrl = form.dataset.storeUrl || form.action;
  form.action = mode === 'edit' ? storeUrl.replace('/strands', '/strands/' + id) : storeUrl;
  _sfPreview();
  return true;
}

function openEditModal(id, code, name, graduates, icon) {
  if (!_sfFill('edit', id, code, name, icon)) return;
  _sfOverlayOpen();
}

window.strandOpenAdd = function () {
  if (!_sfFill('add')) return;
  _sfOverlayOpen();
  setTimeout(function () { var c = document.getElementById('fCode'); if (c) c.focus(); }, 50);
};

window.closeModal = function (e) {
  if (e && e.target !== document.getElementById('modalOverlay')) return;
  var el = document.getElementById('modalOverlay');
  if (el) el.style.cssText = 'display:none;';
};

if (!window.__STRANDS_LOAD_BOUND__) {
  window.__STRANDS_LOAD_BOUND__ = true;
  document.addEventListener('DOMContentLoaded', _strandInit);
  document.addEventListener('turbo:load',       _strandInit);
  document.addEventListener('turbo:render',     _strandInit);
}
// A page opened from the sidebar (Turbo) loads this script after Turbo's
// "page ready" event has already fired, so the setup also runs right away.
// The marker on the page element keeps it to once per page view.
if (document.readyState !== 'loading') _strandInit();