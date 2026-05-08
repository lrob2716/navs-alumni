/* ═══════════════════════════════════════════════════
   NAVS Admin — Academic Strands
   public/js/admin/strands.js
   Turbo-safe: all functions global, no DOMContentLoaded wrap
═══════════════════════════════════════════════════ */

/* ══════════════════════════════════════════════════
   MODAL ENGINE
   Uses setAttribute('style') to override ALL CSS
   including dashboard.css opacity:0 !important rules.
   Functions are GLOBAL so Blade onclick="" can reach them.
══════════════════════════════════════════════════ */

function _strandShowOverlay(el) {
  if (!el) return;

  // Move to <body> — escapes every stacking context
  if (el.parentElement !== document.body) {
    document.body.appendChild(el);
  }

  // setAttribute replaces the ENTIRE style attribute,
  // beating any CSS class rule. opacity:1 explicitly
  // overrides dashboard.css { opacity:0 }
  el.setAttribute('style',
    'display:flex !important;' +
    'position:fixed !important;' +
    'top:0 !important;' +
    'left:0 !important;' +
    'width:100vw !important;' +
    'height:100vh !important;' +
    'z-index:999999 !important;' +
    'background:rgba(0,0,0,0.60) !important;' +
    'align-items:center !important;' +
    'justify-content:center !important;' +
    'padding:20px !important;' +
    'box-sizing:border-box !important;' +
    'backdrop-filter:blur(4px) !important;' +
    '-webkit-backdrop-filter:blur(4px) !important;' +
    'pointer-events:all !important;' +
    'opacity:1 !important;' +
    'visibility:visible !important;'
  );

  // Style the modal box — only structural, NO color/background overrides
  // so CSS variables (--surface, --text, --muted, etc.) still apply
  var box = el.querySelector('.pr-modal');
  if (box) {
    box.style.setProperty('position',        'relative',              'important');
    box.style.setProperty('border-radius',   '18px',                  'important');
    box.style.setProperty('width',           '100%',                  'important');
    box.style.setProperty('max-width',       '480px',                 'important');
    box.style.setProperty('max-height',      'calc(100vh - 80px)',    'important');
    box.style.setProperty('display',         'flex',                  'important');
    box.style.setProperty('flex-direction',  'column',                'important');
    box.style.setProperty('box-shadow',      '0 32px 80px rgba(0,0,0,0.32)', 'important');
    box.style.setProperty('overflow',        'hidden',                'important');
    box.style.setProperty('pointer-events',  'all',                   'important');
    box.style.setProperty('z-index',         '1000000',               'important');
    box.style.setProperty('opacity',         '1',                     'important');
    box.style.setProperty('visibility',      'visible',               'important');
    box.style.setProperty('transform',       'none',                  'important');
  }

  // Scrollable body
  var body = el.querySelector('.pr-modal-body');
  if (body) {
    body.style.setProperty('flex',                      '1 1 auto',  'important');
    body.style.setProperty('overflow-y',                'auto',       'important');
    body.style.setProperty('overflow-x',                'hidden',     'important');
    body.style.setProperty('padding',                   '24px',       'important');
    body.style.setProperty('pointer-events',            'all',        'important');
    body.style.setProperty('opacity',                   '1',          'important');
    body.style.setProperty('visibility',                'visible',    'important');
    body.style.setProperty('-webkit-overflow-scrolling','touch',      'important');
  }

  // Header — only layout, no background override
  var header = el.querySelector('.pr-modal-header');
  if (header) {
    header.style.setProperty('display',          'flex',                        'important');
    header.style.setProperty('align-items',      'center',                      'important');
    header.style.setProperty('justify-content',  'space-between',               'important');
    header.style.setProperty('padding',          '16px 20px',                   'important');
    header.style.setProperty('border-bottom',    '1px solid rgba(0,0,0,0.08)', 'important');
    header.style.setProperty('flex-shrink',      '0',                           'important');
    header.style.setProperty('opacity',          '1',                           'important');
    header.style.setProperty('visibility',       'visible',                     'important');
    header.style.setProperty('pointer-events',   'all',                         'important');
  }

  // Footer — only layout, no background override
  var footer = el.querySelector('.pr-modal-footer');
  if (footer) {
    footer.style.setProperty('display',         'flex',                        'important');
    footer.style.setProperty('align-items',     'center',                      'important');
    footer.style.setProperty('justify-content', 'flex-end',                    'important');
    footer.style.setProperty('gap',             '10px',                        'important');
    footer.style.setProperty('padding',         '14px 20px',                   'important');
    footer.style.setProperty('border-top',      '1px solid rgba(0,0,0,0.08)', 'important');
    footer.style.setProperty('flex-shrink',     '0',                           'important');
    footer.style.setProperty('pointer-events',  'all',                         'important');
    footer.style.setProperty('opacity',         '1',                           'important');
    footer.style.setProperty('visibility',      'visible',                     'important');
  }

  // Every interactive element — only pointer/visibility, no color overrides
  var children = el.querySelectorAll('input, select, textarea, button, label, a');
  for (var i = 0; i < children.length; i++) {
    var c = children[i];
    c.style.setProperty('pointer-events', 'all',      'important');
    c.style.setProperty('opacity',        '1',        'important');
    c.style.setProperty('visibility',     'visible',  'important');
    c.style.setProperty('z-index',        '1000001',  'important');
    c.style.setProperty('position',       'relative', 'important');
  }

  document.body.style.setProperty('overflow', 'hidden', 'important');
}

function _strandHideOverlay(el) {
  if (!el) return;
  el.setAttribute('style', 'display:none !important;');
  document.body.style.overflow = '';
}

/* ══════════════════════════
   PUBLIC FUNCTIONS
   Called by Blade onclick="" attributes
══════════════════════════ */

// Called by the + Add Strand button
function strandOpenAdd() {
  var form   = document.getElementById('strandForm');
  var method = document.getElementById('formMethod');
  var ov     = document.getElementById('modalOverlay');
  if (!form || !ov) return;

  form.reset();
  var sid = document.getElementById('strandId');
  var fi  = document.getElementById('fIcon');
  var mt  = document.getElementById('modalTitle');
  var sb  = document.getElementById('saveBtnText');
  if (sid) sid.value    = '';
  if (fi)  fi.value     = 'fa-graduation-cap';
  if (mt)  mt.innerHTML = '<i class="fa fa-graduation-cap"></i> Add Strand';
  if (sb)  sb.textContent = 'Save Strand';
  if (method) method.value = 'POST';
  form.action = form.dataset.storeUrl || form.action;

  _strandShowOverlay(ov);
}

function openEditModal(id, code, name, graduates, icon) {
  var form   = document.getElementById('strandForm');
  var method = document.getElementById('formMethod');
  var ov     = document.getElementById('modalOverlay');
  if (!form || !ov) return;

  document.getElementById('strandId').value    = id;
  document.getElementById('fCode').value       = code;
  document.getElementById('fName').value       = name;
  document.getElementById('fGraduates').value  = graduates;
  document.getElementById('fIcon').value       = icon || 'fa-graduation-cap';
  document.getElementById('modalTitle').innerHTML = '<i class="fa fa-pen-to-square"></i> Edit Strand';
  document.getElementById('saveBtnText').textContent = 'Update Strand';
  method.value  = 'PUT';
  form.action   = '/strands/' + id;

  _strandShowOverlay(ov);
}

function closeModal(e) {
  var ov = document.getElementById('modalOverlay');
  if (e === null || !e || e.target === ov) _strandHideOverlay(ov);
}

function openViewModal(code, name, graduates, color, icon) {
  var ov = document.getElementById('viewOverlay');
  if (!ov) return;

  var vCode  = document.getElementById('vCode');
  var vName  = document.getElementById('vName');
  var vGrads = document.getElementById('vGrads');
  var vIcon  = document.getElementById('vIcon');

  if (vCode)  vCode.textContent  = code;
  if (vName)  vName.textContent  = name;
  if (vGrads) vGrads.textContent = Number(graduates).toLocaleString() + ' graduates';

  var colorMap = { stem:'#2563eb', abm:'#16a34a', humss:'#d97706', gas:'#ec4899', tvl:'#7c3aed' };
  var c = colorMap[color] || '#9b1c1c';
  if (vIcon) {
    vIcon.innerHTML        = '<i class="fa ' + icon + '"></i>';
    vIcon.style.background = 'linear-gradient(135deg,' + c + ',' + c + '99)';
    vIcon.style.boxShadow  = '0 6px 24px ' + c + '44';
  }

  _strandShowOverlay(ov);
}

function closeView(e) {
  var ov = document.getElementById('viewOverlay');
  if (e === null || !e || e.target === ov) _strandHideOverlay(ov);
}

function toggleMenu(id) {
  var all = document.querySelectorAll('.strand-dropdown.open');
  for (var i = 0; i < all.length; i++) {
    if (all[i].id !== 'menu-' + id) all[i].classList.remove('open');
  }
  var menu = document.getElementById('menu-' + id);
  if (menu) menu.classList.toggle('open');
}

/* ══════════════════════════
   INIT — runs on every page load including Turbo
══════════════════════════ */
function _strandInit() {
  // Bind Add Strand button
  var addBtn = document.getElementById('openAddModal');
  if (addBtn && !addBtn._strandBound) {
    addBtn._strandBound = true;
    addBtn.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      strandOpenAdd();
    });
  }

  // Close on backdrop click (re-bind after overlay moves to body)
  ['modalOverlay','viewOverlay'].forEach(function(id) {
    var ov = document.getElementById(id);
    if (ov && !ov._backdropBound) {
      ov._backdropBound = true;
      ov.addEventListener('click', function(e) {
        if (e.target === ov) _strandHideOverlay(ov);
      });
    }
  });

  // ESC key
  if (!window._strandEscBound) {
    window._strandEscBound = true;
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        _strandHideOverlay(document.getElementById('modalOverlay'));
        _strandHideOverlay(document.getElementById('viewOverlay'));
      }
    });
  }

  // Close dropdown on outside click
  if (!window._strandDropBound) {
    window._strandDropBound = true;
    document.addEventListener('click', function(e) {
      if (!e.target.closest('.strand-card-menu')) {
        document.querySelectorAll('.strand-dropdown.open').forEach(function(d) {
          d.classList.remove('open');
        });
      }
    });
  }

  // Stat counter animation
  document.querySelectorAll('.stat-num[data-target]').forEach(function(el) {
    if (el._counted) return;
    el._counted = true;
    var target = parseInt(el.dataset.target, 10) || 0;
    var start = 0;
    var step = function(ts) {
      if (!start) start = ts;
      var p = Math.min((ts - start) / 1200, 1);
      el.textContent = Math.floor(p * target);
      if (p < 1) requestAnimationFrame(step);
      else el.textContent = target;
    };
    requestAnimationFrame(step);
  });

  // Graduate counter animation
  document.querySelectorAll('.strand-grad-num[data-target]').forEach(function(el) {
    if (el._counted) return;
    el._counted = true;
    var target = parseInt(el.dataset.target, 10) || 0;
    var s = performance.now();
    var upd = function(now) {
      var p = Math.min((now - s) / 1400, 1);
      el.textContent = Math.floor((1 - Math.pow(1 - p, 4)) * target).toLocaleString();
      if (p < 1) requestAnimationFrame(upd);
      else el.textContent = target.toLocaleString();
    };
    requestAnimationFrame(upd);
  });

  // Card entrance animation
  document.querySelectorAll('.strand-card').forEach(function(card, i) {
    if (card._animated) return;
    card._animated = true;
    card.style.opacity   = '0';
    card.style.transform = 'translateY(24px)';
    card.style.transition= 'opacity .5s ease, transform .5s ease';
    setTimeout(function() {
      card.style.opacity   = '1';
      card.style.transform = 'translateY(0)';
    }, 80 + i * 100);
  });

  // Progress bars
  document.querySelectorAll('.strand-progress-bar').forEach(function(bar) {
    if (bar._animated) return;
    bar._animated = true;
    var w = getComputedStyle(bar).getPropertyValue('--bar-width').trim();
    bar.style.width = '0%';
    setTimeout(function() { bar.style.width = w; }, 400);
  });
}

// Run on normal load AND Turbo navigation
document.addEventListener('DOMContentLoaded', _strandInit);
document.addEventListener('turbo:load',       _strandInit);
document.addEventListener('turbo:render',     _strandInit);