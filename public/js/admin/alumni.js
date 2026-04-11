document.addEventListener('turbo:load', function() {
/* ══════════════════════════
   FILTER — STRAND + YEAR + NAME
══════════════════════════ */
const rows       = document.querySelectorAll('#alumniBody tr');
const emptyState = document.getElementById('emptyState');
const tableCount = document.getElementById('tableCount');

function applyFilters() {
  const strand = document.getElementById('filterStrand').value.toLowerCase();
  const year   = document.getElementById('filterYear').value;
  const name   = document.getElementById('nameSearch').value.trim().toLowerCase();

  let visible = 0;
  rows.forEach(tr => {
    const matchStrand = !strand || tr.dataset.strand?.toLowerCase() === strand;
    const matchYear   = !year   || tr.dataset.year === year;
    const matchName   = !name   || tr.dataset.name?.includes(name);
    const show = matchStrand && matchYear && matchName;
    tr.style.display = show ? '' : 'none';
    if (show) visible++;
  });

  tableCount.textContent = visible + ' record' + (visible !== 1 ? 's' : '');
  if (emptyState) emptyState.style.display = visible === 0 ? 'flex' : 'none';
}

document.getElementById('filterStrand')?.addEventListener('change', applyFilters);
document.getElementById('filterYear')?.addEventListener('change', applyFilters);
document.getElementById('nameSearch')?.addEventListener('input', applyFilters);

/* ══════════════════════════
   PHOTO UPLOAD — PREVIEW
══════════════════════════ */
document.getElementById('photoFileInput')?.addEventListener('change', function () {
  const file = this.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = e => {
    document.getElementById('photoPreview').innerHTML =
      `<img src="${e.target.result}" alt="Preview"/>`;
    document.getElementById('photoRemoveBtn').style.display = 'inline-flex';
    document.getElementById('removePhotoFlag').value = '0';
  };
  reader.readAsDataURL(file);
});

function removePhoto() {
  document.getElementById('photoPreview').innerHTML = '<i class="fa fa-user"></i>';
  document.getElementById('photoFileInput').value   = '';
  document.getElementById('removePhotoFlag').value  = '1';
  document.getElementById('photoRemoveBtn').style.display = 'none';
}

function resetPhotoUI() {
  document.getElementById('photoPreview').innerHTML = '<i class="fa fa-user"></i>';
  document.getElementById('photoFileInput').value   = '';
  document.getElementById('removePhotoFlag').value  = '0';
  document.getElementById('photoRemoveBtn').style.display = 'none';
}

/* ══════════════════════════
   MODAL — ADD
══════════════════════════ */
const overlay    = document.getElementById('modalOverlay');
const alumniForm = document.getElementById('alumniForm');
const formMethod = document.getElementById('formMethod');

document.getElementById('openAddModal')?.addEventListener('click', () => {
  alumniForm.reset();
  document.getElementById('alumniId').value          = '';
  document.getElementById('modalTitle').innerHTML    = '<i class="fa fa-user-plus"></i> Add Alumni';
  document.getElementById('saveBtnText').textContent = 'Save Alumni';
  formMethod.value  = 'POST';
  alumniForm.action = alumniForm.dataset.storeUrl;
  resetPhotoUI();
  overlay.classList.add('open');
});

/* ══════════════════════════
   MODAL — EDIT
══════════════════════════ */
function openEditModal(id, name, strand, year, email, photoUrl) {
  document.getElementById('alumniId').value          = id;
  document.getElementById('fName').value             = name;
  document.getElementById('fStrand').value           = strand;
  document.getElementById('fYear').value             = year;
  document.getElementById('fEmail').value            = email;
  document.getElementById('fAchievements').value     = '';
  document.getElementById('modalTitle').innerHTML    = '<i class="fa fa-pen-to-square"></i> Edit Alumni';
  document.getElementById('saveBtnText').textContent = 'Update Alumni';
  formMethod.value  = 'PUT';
  alumniForm.action = `/alumni/${id}`;

  // Restore photo preview
  const preview = document.getElementById('photoPreview');
  if (photoUrl && photoUrl !== 'null' && photoUrl !== '') {
    preview.innerHTML = `<img src="${photoUrl}" alt="${name}"/>`;
    document.getElementById('photoRemoveBtn').style.display = 'inline-flex';
  } else {
    preview.innerHTML = '<i class="fa fa-user"></i>';
    document.getElementById('photoRemoveBtn').style.display = 'none';
  }
  document.getElementById('removePhotoFlag').value = '0';
  document.getElementById('photoFileInput').value  = '';

  overlay.classList.add('open');
}

function closeModal(e) {
  if (e === null || e.target === overlay) overlay.classList.remove('open');
}

/* ══════════════════════════
   MODAL — VIEW
══════════════════════════ */
const viewOverlay = document.getElementById('viewOverlay');

function openViewModal(id, name, strand, year, email, photoUrl) {
  // Avatar — show photo or initial
  const vAvatar = document.getElementById('vAvatar');
  if (photoUrl && photoUrl !== 'null' && photoUrl !== '') {
    vAvatar.innerHTML = `<img src="${photoUrl}" alt="${name}"
      style="width:100%;height:100%;object-fit:cover;border-radius:50%"/>`;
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

  const strandColors = {
    STEM:'#1d4ed8', ABM:'#15803d', HUMSS:'#b45309', GAS:'#be185d', TVL:'#7c3aed'
  };
  const c = strandColors[strand] || 'var(--primary)';
  document.getElementById('vStrand').innerHTML =
    `<span style="background:${c}18;color:${c};border:1px solid ${c}33;
      padding:3px 11px;border-radius:20px;font-size:11px;font-weight:800">${strand}</span>`;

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

/* ══════════════════════════
   EXPORT — CSV
══════════════════════════ */
document.getElementById('exportBtn')?.addEventListener('click', () => {
  const headers = ['Name', 'Strand', 'Year Graduated', 'Email'];
  const csvRows = [headers.join(',')];

  rows.forEach(tr => {
    if (tr.style.display === 'none') return;
    const cols = tr.querySelectorAll('td');
    const name   = cols[0]?.querySelector('.alm-name-text')?.textContent.trim() ?? '';
    const strand = cols[1]?.textContent.trim() ?? '';
    const year   = cols[2]?.textContent.trim() ?? '';
    const email  = cols[3]?.textContent.trim() ?? '';
    csvRows.push([`"${name}"`, strand, year, `"${email}"`].join(','));
  });

  const blob = new Blob([csvRows.join('\n')], { type: 'text/csv' });
  const url  = URL.createObjectURL(blob);
  const a    = document.createElement('a');
  a.href = url; a.download = 'navs_alumni_records.csv'; a.click();
  URL.revokeObjectURL(url);
});

/* ══════════════════════════
   TABLE ROW ENTRANCE
══════════════════════════ */
document.querySelectorAll('#alumniBody tr').forEach((tr, i) => {
  tr.style.opacity    = '0';
  tr.style.transform  = 'translateX(-8px)';
  tr.style.transition = 'opacity .38s ease, transform .38s ease';
  setTimeout(() => {
    tr.style.opacity   = '1';
    tr.style.transform = 'translateX(0)';
  }, 380 + i * 80);
});

/* ══════════════════════════
   FLASH AUTO-DISMISS
══════════════════════════ */
  document.querySelectorAll('.alm-flash').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .5s ease';
      el.style.opacity    = '0';
      setTimeout(() => el.remove(), 500);
    }, 3500);
  });
});