document.addEventListener('turbo:load', function() {
/* ══════════════════════════
   DRAG & DROP UPLOAD ZONE
══════════════════════════ */
const zone      = document.getElementById('uploadZone');
const fileInput = document.getElementById('fileInput');
const selFile   = document.getElementById('selectedFile');
const selName   = document.getElementById('selectedFileName');

if (zone) {
  ['dragenter','dragover'].forEach(ev =>
    zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.add('drag-over'); })
  );
  ['dragleave','drop'].forEach(ev =>
    zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.remove('drag-over'); })
  );
  zone.addEventListener('drop', e => {
    const file = e.dataTransfer.files[0];
    if (file && file.type === 'application/pdf') setFile(file);
  });
}

if (fileInput) {
  fileInput.addEventListener('change', () => {
    if (fileInput.files[0]) setFile(fileInput.files[0]);
  });
}

function setFile(file) {
  selName.textContent = file.name;
  selFile.style.display = 'flex';
  // transfer to the real input
  const dt = new DataTransfer();
  dt.items.add(file);
  fileInput.files = dt.files;
}

/* ══════════════════════════
   SEARCH FILTER
══════════════════════════ */
const searchInput = document.getElementById('yearbookSearch');
const cards       = document.querySelectorAll('.yb-card');
const ybEmpty     = document.getElementById('ybEmpty');
const ybCount     = document.getElementById('ybCount');

if (searchInput) {
  searchInput.addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    let visible = 0;
    cards.forEach(card => {
      const title = card.dataset.title || '';
      const show  = !q || title.includes(q);
      card.style.display = show ? '' : 'none';
      if (show) visible++;
    });
    ybCount.textContent = visible + ' file' + (visible !== 1 ? 's' : '');
    if (ybEmpty) ybEmpty.style.display = visible === 0 ? 'flex' : 'none';
  });
}

/* ══════════════════════════
   CARD ENTRANCE ANIMATION
══════════════════════════ */
document.querySelectorAll('.yb-card').forEach((card, i) => {
  card.style.animationDelay = (0.08 + i * 0.10) + 's';
});

/* ══════════════════════════
   AUTO-DISMISS FLASH ALERTS
══════════════════════════ */
document.querySelectorAll('.yb-alert').forEach(alert => {
  setTimeout(() => {
    alert.style.transition = 'opacity .5s ease';
    alert.style.opacity = '0';
    setTimeout(() => alert.remove(), 500);
  }, 3500);
});
});