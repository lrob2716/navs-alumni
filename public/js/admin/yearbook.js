document.addEventListener('turbo:load', function () {

  /* ══════════════════════════════════════
     DRAG & DROP UPLOAD ZONE
  ══════════════════════════════════════ */
  const zone      = document.getElementById('uploadZone');
  const fileInput = document.getElementById('fileInput');
  const selFile   = document.getElementById('selectedFile');
  const selName   = document.getElementById('selectedFileName');

  if (zone) {
    ['dragenter', 'dragover'].forEach(ev =>
      zone.addEventListener(ev, e => {
        e.preventDefault();
        zone.classList.add('drag-over');
      })
    );
    ['dragleave', 'drop'].forEach(ev =>
      zone.addEventListener(ev, e => {
        e.preventDefault();
        zone.classList.remove('drag-over');
      })
    );
    zone.addEventListener('drop', e => {
      const file = e.dataTransfer.files[0];
      if (file && file.type === 'application/pdf') setFile(file);
      else showToast('Please drop a PDF file.', 'error');
    });
  }

  if (fileInput) {
    fileInput.addEventListener('change', () => {
      if (fileInput.files[0]) setFile(fileInput.files[0]);
    });
  }

  function setFile(file) {
    if (!selName || !selFile) return;
    selName.textContent = file.name;
    selFile.style.display = 'flex';
    // transfer to hidden file input
    const dt = new DataTransfer();
    dt.items.add(file);
    fileInput.files = dt.files;
  }

  /* ══════════════════════════════════════
     UPLOAD FORM — validate batch year
  ══════════════════════════════════════ */
  const uploadForm = document.getElementById('uploadForm');
  if (uploadForm) {
    uploadForm.addEventListener('submit', function (e) {
      const batchYear = document.getElementById('batchYear')?.value?.trim();
      if (!batchYear) {
        e.preventDefault();
        showToast('Please enter a batch year before uploading.', 'error');
        document.getElementById('batchYear')?.focus();
        return;
      }
      const yr = parseInt(batchYear, 10);
      if (isNaN(yr) || yr < 1990 || yr > new Date().getFullYear()) {
        e.preventDefault();
        showToast('Please enter a valid batch year (1990 – ' + new Date().getFullYear() + ').', 'error');
        return;
      }
      if (!fileInput?.files?.length) {
        e.preventDefault();
        showToast('Please select a PDF file to upload.', 'error');
        return;
      }
    });
  }

  /* ══════════════════════════════════════
     YEARBOOK LIBRARY — SEARCH FILTER
  ══════════════════════════════════════ */
  const searchInput = document.getElementById('yearbookSearch');
  const cards       = document.querySelectorAll('.yb-card');
  const ybEmpty     = document.getElementById('ybEmpty');
  const ybCount     = document.getElementById('ybCount');

  if (searchInput) {
    searchInput.addEventListener('input', function () {
      const q = this.value.trim().toLowerCase();
      let visible = 0;
      cards.forEach(card => {
        const title = (card.dataset.title || '').toLowerCase();
        const show  = !q || title.includes(q);
        card.style.display = show ? '' : 'none';
        if (show) visible++;
      });
      if (ybCount) ybCount.textContent = visible + ' file' + (visible !== 1 ? 's' : '');
      if (ybEmpty) ybEmpty.style.display = visible === 0 ? 'flex' : 'none';
    });
  }

  /* ══════════════════════════════════════
     CARD ENTRANCE ANIMATION
  ══════════════════════════════════════ */
  document.querySelectorAll('.yb-card').forEach((card, i) => {
    card.style.animationDelay = (0.08 + i * 0.10) + 's';
  });

  /* ══════════════════════════════════════
     AI GENERATOR — type selector
     (selectType is also called inline from blade,
      but we expose it globally here as a fallback)
  ══════════════════════════════════════ */
  if (typeof window.selectType === 'undefined') {
    window.selectType = function (btn) {
      document.querySelectorAll('.yb-ai-type-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
    };
  }

  /* ══════════════════════════════════════
     AUTO-DISMISS FLASH ALERTS
  ══════════════════════════════════════ */
  document.querySelectorAll('.yb-alert').forEach(alert => {
    setTimeout(() => {
      alert.style.transition = 'opacity .5s ease';
      alert.style.opacity    = '0';
      setTimeout(() => alert.remove(), 500);
    }, 3500);
  });

  /* ══════════════════════════════════════
     STAT COUNTER ANIMATION
     data-format="plain" = no thousands comma (used for years)
     default = toLocaleString with commas
  ══════════════════════════════════════ */
  document.querySelectorAll('.stat-num[data-target]').forEach(el => {
    const target   = parseFloat(el.dataset.target) || 0;
    const isFloat  = target % 1 !== 0;
    const isPlain  = el.dataset.format === 'plain'; // e.g. batch year → "2023" not "2,023"
    const duration = 1200;
    const step     = 16;
    const steps    = Math.ceil(duration / step);
    let count      = 0;

    const timer = setInterval(() => {
      count++;
      const current = target * (count / steps);
      if (isFloat) {
        el.textContent = current.toFixed(1);
      } else if (isPlain) {
        el.textContent = Math.floor(current).toString();
      } else {
        el.textContent = Math.floor(current).toLocaleString();
      }

      if (count >= steps) {
        clearInterval(timer);
        if (isFloat)       el.textContent = target.toFixed(1);
        else if (isPlain)  el.textContent = target.toString();
        else               el.textContent = target.toLocaleString();
      }
    }, step);
  });

  /* ══════════════════════════════════════
     TOAST UTILITY
  ══════════════════════════════════════ */
  function showToast(msg, type = 'info') {
    const existing = document.getElementById('ybToast');
    if (existing) existing.remove();

    const t = document.createElement('div');
    t.id = 'ybToast';
    t.style.cssText = `
      position:fixed; bottom:28px; right:28px; z-index:9999;
      padding:12px 20px; border-radius:12px;
      font-size:13px; font-weight:600; font-family:inherit;
      box-shadow:0 8px 28px rgba(0,0,0,.16);
      display:flex; align-items:center; gap:9px;
      transform:translateY(16px); opacity:0;
      transition:all .28s ease;
      background: ${type === 'error' ? '#9b1c1c' : type === 'success' ? '#15803d' : '#1d4ed8'};
      color:#fff;
    `;
    t.innerHTML = `<i class="fa fa-${type === 'error' ? 'circle-exclamation' : type === 'success' ? 'circle-check' : 'circle-info'}"></i> ${msg}`;
    document.body.appendChild(t);

    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        t.style.transform = 'translateY(0)';
        t.style.opacity   = '1';
      });
    });
    setTimeout(() => {
      t.style.opacity   = '0';
      t.style.transform = 'translateY(16px)';
      setTimeout(() => t.remove(), 300);
    }, 3500);
  }

  // Expose for inline use
  window.__ybShowToast = showToast;

}); // end turbo:load