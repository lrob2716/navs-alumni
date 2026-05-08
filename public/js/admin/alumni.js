/* ═══════════════════════════════════════════════════
   NAVS Admin — Alumni Records
   public/js/admin/alumni.js
═══════════════════════════════════════════════════ */

document.addEventListener('DOMContentLoaded', initAlumni);
document.addEventListener('turbo:load',       initAlumni);

function initAlumni() {

  /* ════════════════════════════════════════════════
     MODAL ENGINE
     Uses inline styles exclusively — zero CSS class
     conflicts. No .open class, no !important fights.
  ════════════════════════════════════════════════ */

  const OVERLAY_STYLE = [
    'position:fixed',
    'top:0', 'left:0',
    'width:100vw', 'height:100vh',
    'z-index:99999',
    'background:rgba(0,0,0,0.55)',
    'display:flex',
    'align-items:center',
    'justify-content:center',
    'padding:16px',
    'box-sizing:border-box',
    'backdrop-filter:blur(3px)',
    '-webkit-backdrop-filter:blur(3px)',
    'opacity:1',
    'pointer-events:all',
    'transition:opacity 0.22s ease',
  ].join(';');

  function showOverlay(id) {
    const el = document.getElementById(id);
    if (!el) return;

    // Move to body to escape ALL stacking contexts
    if (el.parentElement !== document.body) {
      document.body.appendChild(el);
    }

    // Remove the blade onclick="" attribute — we handle clicks via addEventListener
    el.removeAttribute('onclick');

    // Apply all styles inline — cannot be overridden by any CSS
    el.setAttribute('style', OVERLAY_STYLE);
    document.body.style.overflow = 'hidden';

    // Style the inner .pr-modal box
    const box = el.querySelector('.pr-modal');
    if (box) {
      box.style.cssText = [
        'position:relative',
        'background:#fff',
        'border-radius:18px',
        'width:100%',
        'max-width:540px',
        'max-height:calc(100vh - 80px)',
        'display:flex',
        'flex-direction:column',
        'box-shadow:0 32px 80px rgba(0,0,0,0.30)',
        'overflow:hidden',
        'pointer-events:all',
        'animation:almIn 0.25s cubic-bezier(0.22,1,0.36,1) both',
      ].join(';');
    }

    // Make body scrollable
    const body = el.querySelector('.pr-modal-body');
    if (body) {
      body.style.cssText = [
        'flex:1 1 auto',
        'overflow-y:auto',
        'overflow-x:hidden',
        'padding:20px',
        'pointer-events:all',
        'overscroll-behavior:contain',
        '-webkit-overflow-scrolling:touch',
      ].join(';');
    }

    // Make footer stick to bottom
    const footer = el.querySelector('.pr-modal-footer');
    if (footer) {
      footer.style.cssText = [
        'display:flex',
        'align-items:center',
        'justify-content:flex-end',
        'gap:10px',
        'padding:12px 20px',
        'border-top:1px solid rgba(0,0,0,0.08)',
        'background:#f9fafb',
        'flex-shrink:0',
        'pointer-events:all',
      ].join(';');
    }

    // Make ALL inputs/selects/textareas fully interactive
    el.querySelectorAll('input, select, textarea, button, label').forEach(inp => {
      inp.style.pointerEvents = 'all';
      if (inp.tagName === 'INPUT' || inp.tagName === 'SELECT') {
        inp.style.cursor = 'auto';
      }
      if (inp.tagName === 'TEXTAREA') {
        inp.style.cursor = 'text';
      }
      if (inp.tagName === 'BUTTON' || inp.tagName === 'LABEL') {
        inp.style.cursor = 'pointer';
      }
    });
  }

  function hideOverlay(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.style.opacity      = '0';
    el.style.pointerEvents = 'none';
    document.body.style.overflow = '';
    setTimeout(() => {
      el.style.display = 'none';
    }, 230);
  }

  // Backdrop click — only close when clicking the dark area
  ['modalOverlay', 'viewOverlay'].forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    el.addEventListener('mousedown', (e) => {
      if (e.target === el) hideOverlay(id);
    });
  });

  // ESC
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      hideOverlay('modalOverlay');
      hideOverlay('viewOverlay');
    }
  });

  // Expose for blade onclick=""
  window.closeModal = (e) => {
    if (!e || e.target === document.getElementById('modalOverlay')) {
      hideOverlay('modalOverlay');
    }
  };
  window.closeView = (e) => {
    if (!e || e.target === document.getElementById('viewOverlay')) {
      hideOverlay('viewOverlay');
    }
  };

  // Inject animation keyframe once
  if (!document.getElementById('almModalKeyframe')) {
    const style = document.createElement('style');
    style.id = 'almModalKeyframe';
    style.textContent = '@keyframes almIn { from{opacity:0;transform:scale(.93) translateY(22px)} to{opacity:1;transform:none} }';
    document.head.appendChild(style);
  }

  /* ════════════════════════════════════════════
     FILTERS
  ════════════════════════════════════════════ */
  const rows       = document.querySelectorAll('#alumniBody tr');
  const emptyState = document.getElementById('emptyState');
  const tableCount = document.getElementById('tableCount');

  function applyFilters() {
    const strand = document.getElementById('filterStrand')?.value.toLowerCase() || '';
    const year   = document.getElementById('filterYear')?.value || '';
    const name   = document.getElementById('nameSearch')?.value.trim().toLowerCase() || '';
    let visible  = 0;
    rows.forEach(tr => {
      const show = (!strand || tr.dataset.strand?.toLowerCase() === strand)
                && (!year   || tr.dataset.year === year)
                && (!name   || tr.dataset.name?.includes(name));
      tr.style.display = show ? '' : 'none';
      if (show) visible++;
    });
    if (tableCount) tableCount.textContent = visible + ' record' + (visible !== 1 ? 's' : '');
    if (emptyState) emptyState.style.display = visible === 0 ? 'flex' : 'none';
  }

  document.getElementById('filterStrand')?.addEventListener('change', applyFilters);
  document.getElementById('filterYear')?.addEventListener('change',   applyFilters);
  document.getElementById('nameSearch')?.addEventListener('input',    applyFilters);

  /* ════════════════════════════════════════════
     PHOTO UPLOAD
  ════════════════════════════════════════════ */
  document.getElementById('photoFileInput')?.addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
      const prev = document.getElementById('photoPreview');
      if (prev) {
        prev.innerHTML = `<img src="${e.target.result}" alt="Preview" style="width:100%;height:100%;object-fit:cover;border-radius:50%"/>`;
      }
      const btn = document.getElementById('photoRemoveBtn');
      if (btn) btn.style.display = 'inline-flex';
      const flag = document.getElementById('removePhotoFlag');
      if (flag) flag.value = '0';
    };
    reader.readAsDataURL(file);
  });

  window.removePhoto = function () {
    const prev = document.getElementById('photoPreview');
    if (prev) prev.innerHTML = '<i class="fa fa-user"></i>';
    const inp = document.getElementById('photoFileInput');
    if (inp) inp.value = '';
    const flag = document.getElementById('removePhotoFlag');
    if (flag) flag.value = '1';
    const btn = document.getElementById('photoRemoveBtn');
    if (btn) btn.style.display = 'none';
  };

  function resetPhotoUI() {
    const prev = document.getElementById('photoPreview');
    if (prev) prev.innerHTML = '<i class="fa fa-user"></i>';
    const inp = document.getElementById('photoFileInput');
    if (inp) inp.value = '';
    const flag = document.getElementById('removePhotoFlag');
    if (flag) flag.value = '0';
    const btn = document.getElementById('photoRemoveBtn');
    if (btn) btn.style.display = 'none';
  }

  /* ════════════════════════════════════════════
     ADD MODAL
  ════════════════════════════════════════════ */
  const alumniForm = document.getElementById('alumniForm');
  const formMethod = document.getElementById('formMethod');

  document.getElementById('openAddModal')?.addEventListener('click', () => {
    if (!alumniForm || !formMethod) return;
    alumniForm.reset();
    const alumniId = document.getElementById('alumniId');
    if (alumniId) alumniId.value = '';
    const modalTitle = document.getElementById('modalTitle');
    if (modalTitle) modalTitle.innerHTML = '<i class="fa fa-user-plus"></i> Add Alumni';
    const saveBtn = document.getElementById('saveBtnText');
    if (saveBtn) saveBtn.textContent = 'Save Alumni';
    formMethod.value  = 'POST';
    alumniForm.action = alumniForm.dataset.storeUrl;
    resetPhotoUI();
    showOverlay('modalOverlay');
  });

  /* ════════════════════════════════════════════
     EDIT MODAL
  ════════════════════════════════════════════ */
  window.openEditModal = function (id, name, strand, year, email, photoUrl) {
    if (!alumniForm || !formMethod) return;
    document.getElementById('alumniId').value       = id;
    document.getElementById('fName').value          = name;
    document.getElementById('fStrand').value        = strand;
    document.getElementById('fYear').value          = year;
    document.getElementById('fEmail').value         = email;
    document.getElementById('fAchievements').value  = '';
    document.getElementById('modalTitle').innerHTML = '<i class="fa fa-pen-to-square"></i> Edit Alumni';
    document.getElementById('saveBtnText').textContent = 'Update Alumni';
    formMethod.value  = 'PUT';
    alumniForm.action = `/alumni/${id}`;

    const preview = document.getElementById('photoPreview');
    const removeBtn = document.getElementById('photoRemoveBtn');
    if (photoUrl && photoUrl !== 'null' && photoUrl !== '') {
      if (preview) preview.innerHTML = `<img src="${photoUrl}" alt="${name}" style="width:100%;height:100%;object-fit:cover;border-radius:50%"/>`;
      if (removeBtn) removeBtn.style.display = 'inline-flex';
    } else {
      if (preview) preview.innerHTML = '<i class="fa fa-user"></i>';
      if (removeBtn) removeBtn.style.display = 'none';
    }
    document.getElementById('removePhotoFlag').value = '0';
    document.getElementById('photoFileInput').value  = '';
    showOverlay('modalOverlay');
  };

  /* ════════════════════════════════════════════
     VIEW MODAL
  ════════════════════════════════════════════ */
  window.openViewModal = function (id, name, strand, year, email, photoUrl) {
    const vAvatar = document.getElementById('vAvatar');
    if (!vAvatar) return;
    if (photoUrl && photoUrl !== 'null' && photoUrl !== '') {
      vAvatar.innerHTML        = `<img src="${photoUrl}" alt="${name}" style="width:100%;height:100%;object-fit:cover;border-radius:50%"/>`;
      vAvatar.style.background = 'none';
      vAvatar.style.fontSize   = '0';
    } else {
      vAvatar.innerHTML        = name.charAt(0).toUpperCase();
      vAvatar.style.background = '';
      vAvatar.style.fontSize   = '';
    }
    document.getElementById('vName').textContent  = name;
    document.getElementById('vYear').textContent  = year;
    document.getElementById('vEmail').textContent = email;

    const colors = { STEM:'#1d4ed8', ABM:'#15803d', HUMSS:'#b45309', GAS:'#be185d', TVL:'#7c3aed' };
    const c = colors[strand] || '#9b1c1c';
    document.getElementById('vStrand').innerHTML =
      `<span style="background:${c}18;color:${c};border:1px solid ${c}33;padding:3px 11px;border-radius:20px;font-size:11px;font-weight:800">${strand}</span>`;

    showOverlay('viewOverlay');
  };

  /* ════════════════════════════════════════════
     EXPORT CSV
  ════════════════════════════════════════════ */
  document.getElementById('exportBtn')?.addEventListener('click', () => {
    const headers = ['Name','Strand','Year Graduated','Email'];
    const csv = [headers.join(',')];
    rows.forEach(tr => {
      if (tr.style.display === 'none') return;
      const cols = tr.querySelectorAll('td');
      csv.push([
        `"${cols[0]?.querySelector('.alm-name-text')?.textContent.trim() ?? ''}"`,
        cols[1]?.textContent.trim() ?? '',
        cols[2]?.textContent.trim() ?? '',
        `"${cols[3]?.textContent.trim() ?? ''}"`,
      ].join(','));
    });
    const a    = document.createElement('a');
    a.href     = URL.createObjectURL(new Blob([csv.join('\n')], { type:'text/csv' }));
    a.download = 'navs_alumni_records.csv';
    a.click();
  });

  /* ════════════════════════════════════════════
     TABLE ENTRANCE ANIMATION
  ════════════════════════════════════════════ */
  document.querySelectorAll('#alumniBody tr').forEach((tr, i) => {
    tr.style.opacity   = '0';
    tr.style.transform = 'translateX(-8px)';
    tr.style.transition= 'opacity .38s ease, transform .38s ease';
    setTimeout(() => {
      tr.style.opacity   = '1';
      tr.style.transform = 'translateX(0)';
    }, 200 + i * 80);
  });

  /* ════════════════════════════════════════════
     FLASH AUTO-DISMISS
  ════════════════════════════════════════════ */
  document.querySelectorAll('.alm-flash').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .5s ease';
      el.style.opacity    = '0';
      setTimeout(() => el.remove(), 500);
    }, 3500);
  });
}