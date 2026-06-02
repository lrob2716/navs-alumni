/* ── Alumni Records JS ── */

(function () {

  /* ── Modal helpers ── */
  function showOverlay(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.style.display = 'flex';
    el.offsetHeight; // reflow
    el.style.opacity = '1';
    document.body.style.overflow = 'hidden';
  }

  function hideOverlay(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.style.display = 'none';
    document.body.style.overflow = '';
  }

  window.almCloseModal = function () { hideOverlay('modalOverlay'); };
  window.almCloseView  = function () { hideOverlay('viewOverlay'); };

  // Keep old names working too
  window.closeModal = function (e) {
    if (!e || e.target === document.getElementById('modalOverlay')) hideOverlay('modalOverlay');
  };
  window.closeView = function (e) {
    if (!e || e.target === document.getElementById('viewOverlay')) hideOverlay('viewOverlay');
  };

  // Backdrop click
  ['modalOverlay', 'viewOverlay'].forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    el.addEventListener('click', e => { if (e.target === el) hideOverlay(id); });
  });

  // ESC key
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') { hideOverlay('modalOverlay'); hideOverlay('viewOverlay'); }
  });

  /* ── Add / Edit Modal ── */
  const alumniForm = document.getElementById('alumniForm');
  const formMethod = document.getElementById('formMethod');

  function resetPhotoUI() {
    const preview   = document.getElementById('photoPreview');
    const removeBtn = document.getElementById('photoRemoveBtn');
    const fileInput = document.getElementById('photoFileInput');
    const flag      = document.getElementById('removePhotoFlag');
    if (preview)   { preview.innerHTML = '<i class="fa fa-user"></i>'; preview.style.background = ''; }
    if (removeBtn) removeBtn.style.display = 'none';
    if (fileInput) fileInput.value = '';
    if (flag)      flag.value = '0';
  }

  document.getElementById('openAddModal')?.addEventListener('click', () => {
    if (!alumniForm) return;
    alumniForm.reset();
    document.getElementById('alumniId').value = '';
    document.getElementById('modalTitle').innerHTML = '<i class="fa fa-user-plus"></i> Add Alumni';
    document.getElementById('saveBtnText').textContent = 'Save Alumni';
    formMethod.value  = 'POST';
    alumniForm.action = alumniForm.dataset.storeUrl;
    resetPhotoUI();
    showOverlay('modalOverlay');
  });

  window.openEditModal = function (id, name, strand, year, email, photoUrl) {
    if (!alumniForm) return;
    // Split full name into first/last
    const parts = name.trim().split(' ');
    const firstName = parts[0] || '';
    const lastName  = parts.slice(1).join(' ') || '';
    document.getElementById('alumniId').value   = id;
    document.getElementById('fFirstName').value = firstName;
    document.getElementById('fLastName').value  = lastName;
    document.getElementById('fStrand').value    = strand;
    document.getElementById('fYear').value      = year;
    document.getElementById('fEmail').value     = email;
    document.getElementById('modalTitle').innerHTML = '<i class="fa fa-pen-to-square"></i> Edit Alumni';
    document.getElementById('saveBtnText').textContent = 'Update Alumni';
    formMethod.value  = 'PUT';
    alumniForm.action = `/alumni/${id}`;

    const preview   = document.getElementById('photoPreview');
    const removeBtn = document.getElementById('photoRemoveBtn');
    if (photoUrl && photoUrl !== 'null' && photoUrl !== '') {
      if (preview)   preview.innerHTML = `<img src="${photoUrl}" alt="${name}" style="width:100%;height:100%;object-fit:cover;border-radius:50%"/>`;
      if (removeBtn) removeBtn.style.display = 'inline-flex';
    } else {
      resetPhotoUI();
    }
    document.getElementById('removePhotoFlag').value = '0';
    document.getElementById('photoFileInput').value  = '';
    showOverlay('modalOverlay');
  };

  /* ── Photo preview on file pick ── */
  document.getElementById('photoFileInput')?.addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
      const preview = document.getElementById('photoPreview');
      if (preview) preview.innerHTML = `<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;border-radius:50%"/>`;
      const btn = document.getElementById('photoRemoveBtn');
      if (btn) btn.style.display = 'inline-flex';
    };
    reader.readAsDataURL(file);
  });

  window.removePhoto = function () {
    resetPhotoUI();
    document.getElementById('removePhotoFlag').value = '1';
  };

  /* ── View Modal ── */
  window.openViewModal = function (id, name, strand, year, email, photoUrl) {
    const vAvatar = document.getElementById('vAvatar');
    if (!vAvatar) return;
    if (photoUrl && photoUrl !== 'null' && photoUrl !== '') {
      vAvatar.innerHTML = `<img src="${photoUrl}" alt="${name}" style="width:100%;height:100%;object-fit:cover;border-radius:50%"/>`;
      vAvatar.style.background = 'none';
    } else {
      vAvatar.innerHTML = name.charAt(0).toUpperCase();
      vAvatar.style.background = '';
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

  /* ── Filters ── */
  const rows       = Array.from(document.querySelectorAll('#alumniBody tr'));
  const emptyState = document.getElementById('emptyState');
  const tableCount = document.getElementById('tableCount');

  function applyFilters() {
    const strand = (document.getElementById('filterStrand')?.value || '').toLowerCase();
    const year   = document.getElementById('filterYear')?.value   || '';
    const name   = (document.getElementById('nameSearch')?.value  || '').trim().toLowerCase();
    let visible  = 0;
    rows.forEach(tr => {
      const show = (!strand || (tr.dataset.strand || '').toLowerCase() === strand)
                && (!year   || tr.dataset.year === year)
                && (!name   || (tr.dataset.name || '').includes(name));
      tr.style.display = show ? '' : 'none';
      if (show) visible++;
    });
    if (tableCount) tableCount.textContent = visible + ' record' + (visible !== 1 ? 's' : '');
    if (emptyState) emptyState.style.display = visible === 0 ? 'block' : 'none';
  }

  document.getElementById('filterStrand')?.addEventListener('change', applyFilters);
  document.getElementById('filterYear')?.addEventListener('change', applyFilters);
  document.getElementById('nameSearch')?.addEventListener('input', applyFilters);

  /* ── Export CSV ── */
  document.getElementById('exportBtn')?.addEventListener('click', () => {
    const headers = ['Name', 'Strand', 'Year Graduated', 'Email'];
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
    const a = document.createElement('a');
    a.href     = URL.createObjectURL(new Blob([csv.join('\n')], { type: 'text/csv' }));
    a.download = 'navs_alumni_records.csv';
    a.click();
  });

  /* ── Row entrance animation ── */
  rows.forEach((tr, i) => {
    tr.style.opacity   = '0';
    tr.style.transform = 'translateX(-8px)';
    tr.style.transition = 'opacity .35s ease, transform .35s ease';
    setTimeout(() => {
      tr.style.opacity   = '1';
      tr.style.transform = 'translateX(0)';
    }, 150 + i * 60);
  });

  /* ── Auto-dismiss flash messages ── */
  document.querySelectorAll('.alm-flash').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .5s ease';
      el.style.opacity    = '0';
      setTimeout(() => el.remove(), 500);
    }, 3500);
  });

  /* ── Stat number counters ── */
  document.querySelectorAll('.stat-num[data-target]').forEach(el => {
    const target = parseInt(el.dataset.target) || 0;
    if (target === 0) { el.textContent = '0'; return; }
    let current = 0;
    const step  = Math.max(1, Math.ceil(target / 40));
    const timer = setInterval(() => {
      current = Math.min(current + step, target);
      el.textContent = current.toLocaleString();
      if (current >= target) clearInterval(timer);
    }, 30);
  });

})();