'use strict';

function _strandInit() {

  // ── Stat counters ────────────────────────────────────────────────────────
  document.querySelectorAll('.stat-num[data-target]').forEach(function (el) {
    el._counted = false; // always reset on each init
    var target = parseInt(el.dataset.target, 10) || 0;
    el.textContent = target === 0 ? '0' : '0';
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

  // ── Strand card graduate counters ────────────────────────────────────────
  document.querySelectorAll('.strand-grad-num[data-target]').forEach(function (el) {
    el._counted = false; // always reset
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

  // ── Strand card entrance animation ──────────────────────────────────────
  document.querySelectorAll('.strand-card').forEach(function (card, i) {
    card._animated = false; // always reset
    card.style.opacity = '0';
    card.style.transform = 'translateY(24px)';
    card.style.transition = 'opacity .5s ease, transform .5s ease';
    setTimeout(function () {
      card.style.opacity = '1';
      card.style.transform = 'translateY(0)';
    }, 80 + i * 100);
  });

  // ── Progress bar animation ───────────────────────────────────────────────
  document.querySelectorAll('.strand-progress-bar').forEach(function (bar) {
    bar._animated = false; // always reset
    var w = getComputedStyle(bar).getPropertyValue('--bar-width').trim();
    bar.style.width = '0%';
    bar.style.transition = 'width .8s cubic-bezier(.4,0,.2,1)';
    setTimeout(function () { bar.style.width = w; }, 400);
  });

  // ── Dropdown close on outside click ────────────────────────────────────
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

function openViewModal(code, name, graduates, color, icon) {
  var el = document.getElementById('viewModal');
  if (!el) return;
  document.getElementById('vmCode').textContent      = code;
  document.getElementById('vmName').textContent      = name;
  document.getElementById('vmGraduates').textContent = graduates;
  document.getElementById('vmIcon').className        = 'fa ' + icon;
  el.style.display = 'flex';
}

function openEditModal(id, code, name, graduates, icon) {
  var form = document.getElementById('strandForm');
  if (!form) return;
  document.getElementById('modalTitle').innerHTML =
    '<i class="fa fa-pen-to-square"></i> Edit Strand';
  document.getElementById('formMethod').value  = 'PUT';
  document.getElementById('strandId').value    = id;
  document.getElementById('fCode').value       = code;
  document.getElementById('fName').value       = name;
  document.getElementById('fGraduates').value  = graduates;
  var storeUrl = form.dataset.storeUrl || '';
  form.action  = storeUrl.replace('/strands', '/strands/' + id);
  document.getElementById('modalOverlay').style.display = 'flex';
}

function strandOpenAdd() {
  var form = document.getElementById('strandForm');
  if (!form) return;
  document.getElementById('modalTitle').innerHTML =
    '<i class="fa fa-graduation-cap"></i> Add Strand';
  document.getElementById('formMethod').value = 'POST';
  document.getElementById('strandId').value   = '';
  document.getElementById('fCode').value      = '';
  document.getElementById('fName').value      = '';
  document.getElementById('fGraduates').value = '';
  form.action = form.dataset.storeUrl || form.action;
  document.getElementById('modalOverlay').style.display = 'flex';
}

function closeModal(e) {
  if (e && e.target !== document.getElementById('modalOverlay')) return;
  document.getElementById('modalOverlay').style.display = 'none';
  var viewModal = document.getElementById('viewModal');
  if (viewModal) viewModal.style.display = 'none';
}

document.addEventListener('DOMContentLoaded', _strandInit);
document.addEventListener('turbo:load',       _strandInit);
document.addEventListener('turbo:render',     _strandInit);