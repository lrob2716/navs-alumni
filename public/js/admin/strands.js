'use strict';

function _strandInit() {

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
    }, 80 + i * 100);
  });

  document.querySelectorAll('.strand-progress-bar').forEach(function (bar) {
    var w = getComputedStyle(bar).getPropertyValue('--bar-width').trim();
    bar.style.width = '0%';
    bar.style.transition = 'width .8s cubic-bezier(.4,0,.2,1)';
    setTimeout(function () { bar.style.width = w; }, 400);
  });

  document.removeEventListener('click', _strandOutsideClick);
  document.addEventListener('click', _strandOutsideClick);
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

function openViewModal(code, name, graduates, color, icon, alumni) {
  var el = document.getElementById('viewOverlay');
  if (!el) return;

  var vCode        = document.getElementById('vCode');
  var vName        = document.getElementById('vName');
  var vGrads       = document.getElementById('vGrads');
  var vIcon        = document.getElementById('vIcon');
  var vAlumniList  = document.getElementById('vAlumniList');
  var vAlumniCount = document.getElementById('vAlumniCount');

  if (vCode)  vCode.textContent  = code;
  if (vName)  vName.textContent  = name;
  if (vGrads) vGrads.textContent = graduates;
  if (vIcon)  vIcon.innerHTML    = '<i class="fa ' + icon + '"></i>';

  var alumniArr = Array.isArray(alumni) ? alumni : [];
  if (vAlumniCount) vAlumniCount.textContent = alumniArr.length;

  if (vAlumniList) {
    if (alumniArr.length === 0) {
      vAlumniList.innerHTML =
        '<div style="text-align:center;color:var(--muted);font-size:13px;padding:20px 0;">' +
        '<i class="fa fa-users" style="font-size:24px;display:block;margin-bottom:8px;opacity:.3;"></i>' +
        'No alumni registered yet.</div>';
    } else {
      vAlumniList.innerHTML = alumniArr.map(function (n, i) {
        var initial = n.charAt(0).toUpperCase();
        return '<div style="display:flex;align-items:center;gap:10px;padding:8px 12px;border-radius:10px;background:var(--surface2);border:1px solid var(--border);">' +
          '<div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--gold));color:#fff;font-size:12px;font-weight:700;display:grid;place-items:center;flex-shrink:0;">' + initial + '</div>' +
          '<span style="font-size:13px;font-weight:600;color:var(--text);">' + n + '</span>' +
          '<span style="margin-left:auto;font-size:11px;color:var(--muted);font-weight:500;">#' + (i + 1) + '</span>' +
          '</div>';
      }).join('');
    }
  }

  el.style.cssText = 'display:flex;position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,.55);align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(3px);pointer-events:all;opacity:1;';
}

window.closeView = function (e) {
  if (e && e.target !== document.getElementById('viewOverlay')) return;
  var el = document.getElementById('viewOverlay');
  if (el) el.style.cssText = 'display:none;';
};

function openEditModal(id, code, name, graduates, icon) {
  var form = document.getElementById('strandForm');
  if (!form) return;
  document.getElementById('modalTitle').innerHTML = '<i class="fa fa-pen-to-square"></i> Edit Strand';
  document.getElementById('formMethod').value  = 'PUT';
  document.getElementById('strandId').value    = id;
  document.getElementById('fCode').value       = code;
  document.getElementById('fName').value       = name;
  document.getElementById('fGraduates').value  = graduates;
  var storeUrl = form.dataset.storeUrl || '';
  form.action = storeUrl.replace('/strands', '/strands/' + id);
  var overlay = document.getElementById('modalOverlay');
  if (overlay) overlay.style.cssText = 'display:flex;position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,.55);align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(3px);pointer-events:all;opacity:1;';
}

window.strandOpenAdd = function () {
  var form = document.getElementById('strandForm');
  if (!form) return;
  document.getElementById('modalTitle').innerHTML = '<i class="fa fa-graduation-cap"></i> Add Strand';
  document.getElementById('formMethod').value = 'POST';
  document.getElementById('strandId').value   = '';
  document.getElementById('fCode').value      = '';
  document.getElementById('fName').value      = '';
  document.getElementById('fGraduates').value = '';
  form.action = form.dataset.storeUrl || form.action;
  var overlay = document.getElementById('modalOverlay');
  if (overlay) overlay.style.cssText = 'display:flex;position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,.55);align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(3px);pointer-events:all;opacity:1;';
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