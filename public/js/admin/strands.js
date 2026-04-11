document.addEventListener('turbo:load', function() {
/* ══════════════════════════
   GRADUATE COUNTER ANIMATION
   (for strand cards specifically)
══════════════════════════ */
const gradObs = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      animateGrad(e.target);
      gradObs.unobserve(e.target);
    }
  });
}, { threshold: 0.4 });

document.querySelectorAll('.strand-grad-num[data-target]').forEach(el => gradObs.observe(el));

function animateGrad(el) {
  const target   = parseInt(el.dataset.target, 10);
  const duration = 1400;
  const start    = performance.now();
  const update   = now => {
    const p = Math.min((now - start) / duration, 1);
    const e = 1 - Math.pow(1 - p, 4);
    el.textContent = Math.floor(e * target).toLocaleString();
    if (p < 1) requestAnimationFrame(update);
    else el.textContent = target.toLocaleString();
  };
  requestAnimationFrame(update);
}

/* ══════════════════════════
   PROGRESS BARS ANIMATE IN
══════════════════════════ */
const barObs = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.style.width = e.target.style.getPropertyValue('--bar-width') ||
                             getComputedStyle(e.target).getPropertyValue('--bar-width');
      barObs.unobserve(e.target);
    }
  });
}, { threshold: 0.3 });

document.querySelectorAll('.strand-progress-bar').forEach(bar => {
  const w = getComputedStyle(bar).getPropertyValue('--bar-width').trim();
  bar.style.setProperty('--bar-width', w);
  bar.style.width = '0%';
  barObs.observe(bar);
});

// trigger bars on load too
window.addEventListener('load', () => {
  document.querySelectorAll('.strand-progress-bar').forEach(bar => {
    setTimeout(() => {
      const w = getComputedStyle(bar).getPropertyValue('--bar-width').trim();
      bar.style.width = w;
    }, 400);
  });
});

/* ══════════════════════════
   STRAND CARD ENTRANCE
══════════════════════════ */
document.querySelectorAll('.strand-card').forEach((card, i) => {
  card.style.opacity   = '0';
  card.style.transform = 'translateY(24px)';
  card.style.transition= 'opacity .5s ease, transform .5s ease, box-shadow .32s, border-color .32s';
  setTimeout(() => {
    card.style.opacity   = '1';
    card.style.transform = 'translateY(0)';
  }, 80 + i * 100);
});

/* ══════════════════════════
   KEBAB DROPDOWN MENU
══════════════════════════ */
function toggleMenu(id) {
  // close all other open dropdowns
  document.querySelectorAll('.strand-dropdown.open').forEach(d => {
    if (d.id !== `menu-${id}`) d.classList.remove('open');
  });
  document.getElementById(`menu-${id}`)?.classList.toggle('open');
}

// close dropdown on outside click
document.addEventListener('click', e => {
  if (!e.target.closest('.strand-card-menu')) {
    document.querySelectorAll('.strand-dropdown.open').forEach(d => d.classList.remove('open'));
  }
});

/* ══════════════════════════
   MODAL — ADD
══════════════════════════ */
const overlay    = document.getElementById('modalOverlay');
const strandForm = document.getElementById('strandForm');
const formMethod = document.getElementById('formMethod');

document.getElementById('openAddModal')?.addEventListener('click', () => {
  strandForm.reset();
  document.getElementById('strandId').value      = '';
  document.getElementById('fIcon').value         = 'fa-graduation-cap';
  document.getElementById('modalTitle').innerHTML = '<i class="fa fa-graduation-cap"></i> Add Strand';
  document.getElementById('saveBtnText').textContent = 'Save Strand';
  formMethod.value  = 'POST';
  strandForm.action = strandForm.dataset.storeUrl || strandForm.action;
  overlay.classList.add('open');
});

/* ══════════════════════════
   MODAL — EDIT
══════════════════════════ */
function openEditModal(id, code, name, graduates, icon) {
  document.getElementById('strandId').value    = id;
  document.getElementById('fCode').value       = code;
  document.getElementById('fName').value       = name;
  document.getElementById('fGraduates').value  = graduates;
  document.getElementById('fIcon').value       = icon;
  document.getElementById('modalTitle').innerHTML = '<i class="fa fa-pen-to-square"></i> Edit Strand';
  document.getElementById('saveBtnText').textContent = 'Update Strand';
  formMethod.value  = 'PUT';
  strandForm.action = `/strands/${id}`;
  overlay.classList.add('open');
}

function closeModal(e) {
  if (e === null || e.target === overlay) overlay.classList.remove('open');
}

/* ══════════════════════════
   MODAL — VIEW
══════════════════════════ */
const viewOverlay = document.getElementById('viewOverlay');

function openViewModal(code, name, graduates, color, icon) {
  document.getElementById('vCode').textContent  = code;
  document.getElementById('vName').textContent  = name;
  document.getElementById('vGrads').textContent = Number(graduates).toLocaleString() + ' graduates';

  // update icon and color
  const colorMap = {
    stem:'#2563eb', abm:'#16a34a', humss:'#d97706', gas:'#ec4899', tvl:'#7c3aed'
  };
  const c = colorMap[color] || 'var(--primary)';
  const iconEl = document.getElementById('vIcon');
  iconEl.innerHTML = `<i class="fa ${icon}"></i>`;
  iconEl.style.background = `linear-gradient(135deg,${c},${c}99)`;
  iconEl.style.boxShadow  = `0 6px 24px ${c}44`;

  viewOverlay.classList.add('open');
}

function closeView(e) {
  if (e === null || e.target === viewOverlay) viewOverlay.classList.remove('open');
}

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    overlay.classList.remove('open');
    viewOverlay.classList.remove('open');
  }
});
});