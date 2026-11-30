(function () {

  function showOverlay(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.style.display = 'flex';
    el.offsetHeight; 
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

  window.closeModal = function (e) {
    if (!e || e.target === document.getElementById('modalOverlay')) hideOverlay('modalOverlay');
  };
  window.closeView = function (e) {
    if (!e || e.target === document.getElementById('viewOverlay')) hideOverlay('viewOverlay');
  };

  ['modalOverlay', 'viewOverlay'].forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    el.addEventListener('click', e => { if (e.target === el) hideOverlay(id); });
  });

  if (!window.__ALUMNI_ESC_BOUND__) {
    window.__ALUMNI_ESC_BOUND__ = true;
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') { hideOverlay('modalOverlay'); hideOverlay('viewOverlay'); }
    });
  }

  const alumniForm = document.getElementById('alumniForm');
  const formMethod = document.getElementById('formMethod');

  // ── Add / edit window: the photo box ──────────────────────────────────
  const MAX_PHOTO = 2 * 1024 * 1024;

  function setPreview(src, alt) {
    const preview = document.getElementById('photoPreview');
    if (!preview) return;
    preview.classList.toggle('is-empty', !src);
    if (src) {
      const img = document.createElement('img');
      img.src = src;
      img.alt = alt || '';
      preview.replaceChildren(img);
    } else {
      const icon = document.createElement('i');
      icon.className = 'fa fa-user';
      icon.setAttribute('aria-hidden', 'true');
      preview.replaceChildren(icon);
    }
    const removeBtn = document.getElementById('photoRemoveBtn');
    if (removeBtn) removeBtn.hidden = !src;
    const btnText = document.getElementById('photoBtnText');
    if (btnText) btnText.textContent = src ? 'Change photo' : 'Upload photo';
  }

  function photoError(message) {
    const el = document.getElementById('photoError');
    if (!el) return;
    el.textContent = message || '';
    el.hidden = !message;
  }

  function resetPhotoUI() {
    setPreview(null);
    photoError('');
    const fileInput = document.getElementById('photoFileInput');
    const flag      = document.getElementById('removePhotoFlag');
    if (fileInput) fileInput.value = '';
    if (flag)      flag.value = '0';
  }

  document.getElementById('openAddModal')?.addEventListener('click', () => {
    if (!alumniForm) return;
    alumniForm.reset();
    document.getElementById('alumniId').value = '';
    document.getElementById('modalTitle').textContent = 'New alumni record';
    document.getElementById('saveBtnText').textContent = 'Add alumni';
    formMethod.value  = 'POST';
    alumniForm.action = alumniForm.dataset.storeUrl;
    resetPhotoUI();
    showOverlay('modalOverlay');
    setTimeout(() => document.getElementById('fFirstName')?.focus(), 50);
  });

  window.openEditModal = function (id, name, strand, year, email, photoUrl) {
    if (!alumniForm) return;
    alumniForm.reset();
    const parts = name.trim().split(' ');
    const firstName = parts[0] || '';
    const lastName  = parts.slice(1).join(' ') || '';
    document.getElementById('alumniId').value   = id;
    document.getElementById('fFirstName').value = firstName;
    document.getElementById('fLastName').value  = lastName;
    document.getElementById('fStrand').value    = strand;
    document.getElementById('fYear').value      = year;
    document.getElementById('fEmail').value     = email;
    document.getElementById('modalTitle').textContent = 'Edit alumni record';
    document.getElementById('saveBtnText').textContent = 'Save changes';
    formMethod.value  = 'PUT';
    alumniForm.action = alumniForm.dataset.updateUrl.replace('__ID__', id);

    resetPhotoUI();
    if (photoUrl && photoUrl !== 'null' && photoUrl !== '') setPreview(photoUrl, name);
    showOverlay('modalOverlay');
  };

  document.getElementById('photoFileInput')?.addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
      this.value = '';
      photoError('Choose a JPG, PNG or WebP picture.');
      return;
    }
    if (file.size > MAX_PHOTO) {
      this.value = '';
      photoError('That picture is ' + (file.size / 1048576).toFixed(1) + ' MB. The limit is 2 MB.');
      return;
    }
    photoError('');
    const reader = new FileReader();
    reader.onload = e => {
      setPreview(e.target.result, '');
      document.getElementById('removePhotoFlag').value = '0';
    };
    reader.readAsDataURL(file);
  });

  window.removePhoto = function () {
    resetPhotoUI();
    document.getElementById('removePhotoFlag').value = '1';
  };

  window.openViewModal = function (id, name, strand, year, email, photoUrl) {
    const vAvatar = document.getElementById('vAvatar');
    if (!vAvatar) return;
    // A photo when one was uploaded, otherwise a plain "no photo" face.
    // (Names are set as text, never as HTML.)
    const hasPhoto = photoUrl && photoUrl !== 'null' && photoUrl !== '';
    vAvatar.classList.toggle('is-empty', !hasPhoto);
    if (hasPhoto) {
      const img = document.createElement('img');
      img.src = photoUrl;
      img.alt = name;
      vAvatar.replaceChildren(img);
    } else {
      const icon = document.createElement('i');
      icon.className = 'fa fa-user';
      icon.setAttribute('aria-hidden', 'true');
      const label = document.createElement('span');
      label.className = 'sr-only';
      label.textContent = 'No photo yet';
      vAvatar.replaceChildren(icon, label);
    }
    document.getElementById('vName').textContent  = name;
    document.getElementById('vYear').textContent  = year;
    document.getElementById('vEmail').textContent = email;
    const vPhoto = document.getElementById('vPhoto');
    if (vPhoto) {
      vPhoto.textContent = hasPhoto ? 'Uploaded' : 'Not uploaded yet';
      vPhoto.classList.toggle('is-missing', !hasPhoto);
    }

    const colors = { STEM:'#1d4ed8', ABM:'#15803d', HUMSS:'#b45309', GAS:'#be185d', TVL:'#7c3aed' };
    const c = colors[strand] || '#9b1c1c';
    const pill = document.createElement('span');
    pill.style.cssText = `background:${c}18;color:${c};border:1px solid ${c}33;padding:3px 11px;border-radius:20px;font-size:11px;font-weight:800`;
    pill.textContent = strand;
    document.getElementById('vStrand').replaceChildren(pill);

    showOverlay('viewOverlay');
  };

  const rows = Array.from(document.querySelectorAll('#alumniBody tr'));

  // Filters are a GET form: the server searches and pages the list, and the
  // filters stay in the address bar (shareable, Back works).
  const filterForm = document.getElementById('almFilterForm');
  if (filterForm) {
    filterForm.querySelectorAll('select').forEach(sel => sel.addEventListener('change', () => filterForm.requestSubmit()));
    let typing = null;
    document.getElementById('nameSearch')?.addEventListener('input', () => {
      clearTimeout(typing);
      typing = setTimeout(() => filterForm.requestSubmit(), 450);   // wait until typing pauses
    });
  }

  rows.forEach((tr, i) => {
    tr.style.opacity   = '0';
    tr.style.transform = 'translateX(-8px)';
    tr.style.transition = 'opacity .35s ease, transform .35s ease';
    setTimeout(() => {
      tr.style.opacity   = '1';
      tr.style.transform = 'translateX(0)';
    }, 150 + Math.min(i, 8) * 60);   // long lists: the rest appear together
  });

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