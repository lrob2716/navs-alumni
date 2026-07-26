'use strict';

if (!window.__YBW_INIT__) {
  window.__YBW_INIT__     = true;
  window.__META           = k => document.querySelector(`meta[name="${k}"]`)?.content || '';
  window.__CSRF           = () => window.__META('csrf-token');
  window.__AI_URL         = () => window.__META('ai-chat-url')        || '/admin/ai-chat';
  window.__PREVIEW_URL    = () => window.__META('yb-preview-url')     || '/yearbook/preview';
  window.__GENERATE_URL   = () => window.__META('yb-generate-url')    || '/yearbook/generate';
  window.__PRINT_URL      = () => window.__META('yb-print-url')       || '/yearbook/print';
  window.__BULK_URL       = () => window.__META('yb-bulk-photos-url') || '/yearbook/bulk-photos';
  window.__BATCH_URL      = () => window.__META('yb-alumni-batch-url')|| '/yearbook/alumni-for-batch';
  window.__MOTTO_URL      = () => window.__META('yb-save-motto-url')  || '/yearbook/save-motto';
  window.__YBW_STATE__    = { currentStep:1, gradCount:0, bulkPhotos:{}, savedContent:{}, selectedType:'foreword' };
  window.__TYPE_LABELS__  = {
    foreword:          'Foreword',
    dedication:        'Dedication',
    secretary_message: "Secretary's Message",
    principal_message: "Principal's Message",
    mayor_message:     "Mayor's Message",
    adviser_message:   "Class Adviser's Message",
    faculty_list:      'Faculty & Staff List',
    cover_story:       'Cover Story',
    class_will:        'Class Will',
    staff:             'Staff Page',
    verses:            'Verses',
  };
  window.__TYPE_SUBS__ = {
    foreword:          'Opening message for the yearbook',
    dedication:        'Who this yearbook is dedicated to',
    secretary_message: "Congratulatory message from the DepEd Secretary",
    principal_message: "Congratulatory message from the School Principal",
    mayor_message:     "Congratulatory message from the Municipal Mayor",
    adviser_message:   "Congratulatory message from the Class Adviser",
    faculty_list:      'List of faculty and staff, grouped by department',
    cover_story:       "Reflective opening story for the yearbook",
    class_will:        'A fun, collective class will/legacy message',
  };
  window.__MESSAGE_TYPES__ = ['secretary_message', 'principal_message', 'mayor_message', 'adviser_message'];
  window.__YBW_STATE__.savedMeta = {};
}

const META         = window.__META;
const CSRF         = window.__CSRF;
const AI_URL       = window.__AI_URL;
const PREVIEW_URL  = window.__PREVIEW_URL;
const GENERATE_URL = window.__GENERATE_URL;
const PRINT_URL    = window.__PRINT_URL;
const BULK_URL     = window.__BULK_URL;
const BATCH_URL    = window.__BATCH_URL;
const MOTTO_URL    = window.__MOTTO_URL;
const PERSON_PHOTO_URL = () => window.__META('yb-person-photo-url')   || '/yearbook/person-photo';
const COMM_PHOTO_URL   = () => window.__META('yb-commencement-photo-url') || '/yearbook/commencement-photo';
const HONOR_PHOTO_URL  = () => window.__META('yb-honor-photo-url') || '/yearbook/honor-photo';
const PROGRAMME_URL    = () => window.__META('yb-programme-url')       || '/yearbook/programme';
const ADVISERS_URL       = () => window.__META('yb-advisers-url')      || '/yearbook/advisers';
const ADVISER_PHOTO_URL  = () => window.__META('yb-adviser-photo-url') || '/yearbook/adviser-photo';
const SECTIONS_GET_URL   = () => window.__META('yb-sections-get-url')  || '/yearbook/sections';
const SECTIONS_SAVE_URL  = () => window.__META('yb-sections-save-url') || '/yearbook/sections';
const SECTION_PHOTO_URL  = () => window.__META('yb-section-photo-url') || '/yearbook/section-photo';
const SECTION_CLASS_PHOTO_URL = () => window.__META('yb-section-class-photo-url') || '/yearbook/section-class-photo';
const MASTER_SECTIONS_URL = () => window.__META('yb-master-sections-url') || '/sections/all';
const BULK_SECTION_URL = () => window.__META('yb-bulk-section-url') || '/yearbook/bulk-section';
const WORDS_HEART_URL = () => window.__META('yb-words-heart-url') || '/yearbook/words-heart-photo'; 
const WORDS_HEART_LIST_URL   = () => window.__META('yb-words-heart-list-url')   || '/yearbook/words-heart-photos';
const WORDS_HEART_DELETE_URL = () => window.__META('yb-words-heart-delete-url') || '/yearbook/words-heart-photo/delete';
const PLACES_URL        = () => window.__META('yb-places-url')        || '/yearbook/places-photo';
const PLACES_LIST_URL   = () => window.__META('yb-places-list-url')   || '/yearbook/places-photos';
const PLACES_DELETE_URL = () => window.__META('yb-places-delete-url') || '/yearbook/places-photo/delete';
const STAFF_GET_URL          = () => window.__META('yb-staff-get-url')              || '/yearbook/staff';
const STAFF_SAVE_URL         = () => window.__META('yb-staff-save-url')             || '/yearbook/staff';
const STAFF_PHOTO_URL        = () => window.__META('yb-staff-photo-url')            || '/yearbook/staff-photo';
const STAFF_MODERATORS_PHOTO_URL = () => window.__META('yb-staff-moderators-photo-url') || '/yearbook/moderators-photo';
const VERSES_GET_URL  = () => window.__META('yb-verses-get-url')  || '/yearbook/verses';
const VERSES_SAVE_URL = () => window.__META('yb-verses-save-url') || '/yearbook/verses';
// Master sections grouped by strand, e.g. { ABM: ['Biotic','Abiotic'], ... }
window.__YBW_MASTER_SECTIONS__ = window.__YBW_MASTER_SECTIONS__ || {};
const TYPE_LABELS    = window.__TYPE_LABELS__;
const TYPE_SUBS      = window.__TYPE_SUBS__;
const MESSAGE_TYPES  = window.__MESSAGE_TYPES__;

let currentStep    = window.__YBW_STATE__.currentStep;
let gradCount      = window.__YBW_STATE__.gradCount;
const bulkPhotos   = window.__YBW_STATE__.bulkPhotos;
const savedContent = window.__YBW_STATE__.savedContent;
const savedMeta    = window.__YBW_STATE__.savedMeta;
let selectedType   = window.__YBW_STATE__.selectedType;

// ─── Toast ────────────────────────────────────────────────────────────────────
window.showYbToast = function (msg, type = 'info') {
  document.getElementById('ybToast')?.remove();
  const t  = document.createElement('div');
  t.id     = 'ybToast';
  const bg = type === 'error' ? '#9b1c1c' : type === 'success' ? '#15803d' : '#1d4ed8';
  const ic = type === 'error' ? 'circle-exclamation' : type === 'success' ? 'circle-check' : 'circle-info';
  t.style.cssText = `position:fixed;bottom:24px;left:50%;transform:translateX(-50%);
    background:${bg};color:#fff;padding:11px 20px;border-radius:10px;font-size:13px;
    font-weight:600;font-family:inherit;z-index:99999;display:flex;align-items:center;
    gap:9px;box-shadow:0 6px 24px rgba(0,0,0,.22);max-width:420px;text-align:center;
    animation:ybToastIn .25s ease;`;
  t.innerHTML = `<i class="fa fa-${ic}"></i><span>${msg}</span>`;
  document.head.insertAdjacentHTML('beforeend',
    `<style>@keyframes ybToastIn{from{opacity:0;transform:translateX(-50%) translateY(12px)}to{opacity:1;transform:translateX(-50%) translateY(0)}}</style>`);
  document.body.appendChild(t);
  setTimeout(() => t.remove(), 4000);
};

// ─── Steps ────────────────────────────────────────────────────────────────────
window.goToStep = function (step) {
  const year = getSelectedYear();
  if (!year && step > 1) { showYbToast('Please select a batch year first.', 'error'); return; }
  for (let i = 1; i <= 4; i++) {
    const p = document.getElementById(`step-${i}`);
    if (p) p.style.display = (i === step) ? 'block' : 'none';
  }
  document.querySelectorAll('.ybw-step').forEach(el => {
    const s = parseInt(el.dataset.step);
    el.classList.toggle('active', s === step);
    el.classList.toggle('done',   s < step);
  });
  currentStep = step;
  if (step === 2) loadGraduatesForStep2();
  if (step === 3) {
    syncAiLabels();
    const panel = document.getElementById('advisersPanel');
    if (selectedType === 'advisers' && panel && panel.style.display !== 'none') {
      loadAdvisersPanel();
    }
  }
  if (step === 4) syncBuildSummary();
};

function getSelectedYear()     { return document.getElementById('sharedBatchYear')?.value  || ''; }
function getSelectedStrand()   { return document.getElementById('sharedStrand')?.value     || ''; }
function getSelectedTone()     { return document.getElementById('sharedTone')?.value       || 'formal'; }
function getSelectedPaperSize(){ return document.getElementById('sharedPaperSize')?.value  || 'letter'; }

window.onBatchYearChange = function (year) {
  const infoBox     = document.getElementById('step1BatchInfo');
  const infoText    = document.getElementById('step1BatchInfoText');
  const uploadBatch = document.getElementById('uploadBatchYear');
  const step1Next   = document.getElementById('step1Next');
  if (uploadBatch) uploadBatch.value = year;
  if (year && infoBox && infoText) {
    infoBox.style.display = 'flex';
    infoText.textContent  = `Batch ${year} selected — proceed to upload graduate photos.`;
  } else if (infoBox) {
    infoBox.style.display = 'none';
  }
  if (step1Next) step1Next.disabled = !year;
  Object.keys(bulkPhotos).forEach(k => delete bulkPhotos[k]);
  const grid = document.getElementById('graduatesGrid');
  if (grid) grid.innerHTML = '';
};

window.onStrandChange = function () {
  Object.keys(bulkPhotos).forEach(k => delete bulkPhotos[k]);
  const grid = document.getElementById('graduatesGrid');
  if (grid) grid.innerHTML = '';
  // If the Sections tab is open, reload it so the strand lock/dropdown reflects the new choice.
  const panel = document.getElementById('advisersPanel');
  if (selectedType === 'advisers' && panel && panel.style.display !== 'none') {
    loadAdvisersPanel();
  }
};

// ─── Step 2 graduates ─────────────────────────────────────────────────────────
// ─── Master sections (defined in Settings) ────────────────────────────────────
async function loadMasterSections() {
  try {
    const res  = await fetch(MASTER_SECTIONS_URL(), { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF() } });
    const data = await res.json();
    window.__YBW_MASTER_SECTIONS__ = data.map || {};
  } catch (e) { window.__YBW_MASTER_SECTIONS__ = window.__YBW_MASTER_SECTIONS__ || {}; }
  return window.__YBW_MASTER_SECTIONS__;
}

function masterSectionsFor(strand) {
  return (window.__YBW_MASTER_SECTIONS__ && window.__YBW_MASTER_SECTIONS__[strand]) || [];
}

// Build <option> list for a section <select>. Keeps the current value selected even
// if it isn't in the master list (so saved data is never silently dropped).
function sectionOptionsFor(strand, selected) {
  const list = masterSectionsFor(strand).slice();
  if (selected && !list.includes(selected)) list.unshift(selected);
  let html = `<option value="">— Section —</option>`;
  html += list.map(n => `<option value="${esc(n)}" ${n === selected ? 'selected' : ''}>${esc(n)}</option>`).join('');
  return html;
}

async function loadGraduatesForStep2() {
  const year    = getSelectedYear();
  const strand  = getSelectedStrand();
  const grid    = document.getElementById('graduatesGrid');
  const loading = document.getElementById('gradLoading');
  const saveBar = document.getElementById('gradSaveBar');
  if (!year || !grid) return;
  grid.innerHTML = '';
  Object.keys(bulkPhotos).forEach(k => delete bulkPhotos[k]);
  if (saveBar) saveBar.style.display = 'none';
  if (loading) loading.style.display = 'block';
  try {
    let url = `${BATCH_URL()}?batch_year=${encodeURIComponent(year)}`;
    if (strand) url += `&strand=${encodeURIComponent(strand)}`;
    const res  = await fetch(url, { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF() } });
    const data = await res.json();
    if (loading) loading.style.display = 'none';
    const alumni = Array.isArray(data) ? data : (data.alumni || []);
    gradCount = alumni.length;
    if (!alumni.length) {
      grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:48px 24px;color:var(--muted);font-size:13px;">
        <i class="fa fa-user-slash" style="font-size:32px;display:block;margin-bottom:12px;opacity:.35;"></i>
        <strong style="display:block;margin-bottom:6px;color:var(--text);">No graduates found for Batch ${year}${strand ? ' · ' + strand : ''}</strong>
        Make sure alumni records exist with year_graduated = ${year}.
      </div>`;
      return;
    }
    const step1Next = document.getElementById('step1Next');
    if (step1Next) step1Next.disabled = false;
    await loadMasterSections();
    alumni.forEach(a => grid.appendChild(buildGradCard(a)));
    renderGradBulkBar();
    ybUpdateGradBulk();
    populateSectionDatalist(year);
  } catch (e) {
    if (loading) loading.style.display = 'none';
    grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:32px;color:var(--muted);font-size:13px;">Failed to load graduates. Please try again.</div>`;
  }
}

function buildGradCard(alumni) {
  const id        = alumni.id;
  const name      = alumni.name;
  const motto     = alumni.motto || '';
  const birthdate = alumni.birthdate || '';
  const address   = alumni.address || '';
  const parent    = alumni.parent_guardian || '';
  const ambition  = alumni.ambition || '';
  const wrap      = document.createElement('div');
  wrap.className  = 'ybw-grad-card';
  wrap.id         = `grad-card-${id}`;
  const photoSrc  = alumni.photo
    ? `<img src="${alumni.photo}" alt="${name}" style="width:100%;height:100%;object-fit:cover;">`
    : `<div class="ybw-grad-initials">${(name[0] || '?').toUpperCase()}</div>`;
  wrap.innerHTML = `
    <div class="ybw-grad-select">
      <input type="checkbox" class="ybw-grad-check" value="${id}" onchange="ybUpdateGradBulk()" onclick="event.stopPropagation()">
    </div>
    <div class="ybw-grad-photo-wrap ${alumni.photo ? 'has-photo' : ''}" id="grad-photo-${id}"
         onclick="document.getElementById('grad-input-${id}').click()" title="Click to upload photo">
      ${photoSrc}
      <div class="ybw-grad-upload-overlay"><i class="fa fa-camera" style="font-size:20px;"></i><span>Upload Photo</span></div>
      <input type="file" accept="image/*" class="ybw-grad-photo-input" id="grad-input-${id}" onchange="handleGradPhoto(${id}, this)">
    </div>
    <div class="ybw-grad-name">${name}</div>
    <textarea class="ybw-grad-caption" id="grad-caption-${id}" placeholder="Add quote or caption…" onblur="saveGradInfo(${id})">${motto}</textarea>
    <div class="ybw-grad-extra-fields">
      <input type="date"  class="ybw-grad-input" id="grad-birthdate-${id}" value="${birthdate}" title="Birthdate" onblur="saveGradInfo(${id})">
      <input type="text"  class="ybw-grad-input" id="grad-address-${id}"   value="${address}"   placeholder="Address"          title="Address"          onblur="saveGradInfo(${id})">
      <input type="text"  class="ybw-grad-input" id="grad-parent-${id}"    value="${parent}"    placeholder="Parent / Guardian" title="Parent / Guardian" onblur="saveGradInfo(${id})">
      <input type="text"  class="ybw-grad-input" id="grad-ambition-${id}"  value="${ambition}"  placeholder="Ambition"          title="Ambition"          onblur="saveGradInfo(${id})">
    </div>
    <div class="ybw-grad-status" id="grad-status-${id}">${alumni.photo ? 'Photo uploaded' : 'No photo yet'}</div>`;
  return wrap;
}

// ─── Bulk section assignment (Step 2) ─────────────────────────────────────────
window.ybUpdateGradBulk = function () {
  const checked = document.querySelectorAll('.ybw-grad-check:checked').length;
  const total   = document.querySelectorAll('.ybw-grad-check').length;
  const bar     = document.getElementById('ybGradBulkBar');
  const count   = document.getElementById('ybGradBulkCount');
  const all     = document.getElementById('ybGradSelectAll');
  if (bar)   bar.style.display = checked > 0 ? 'flex' : 'none';
  if (count) count.textContent = `${checked} selected`;
  if (all)   all.checked = total > 0 && checked === total;
};

window.ybGradToggleAll = function (cb) {
  document.querySelectorAll('.ybw-grad-check').forEach(c => { c.checked = cb.checked; });
  ybUpdateGradBulk();
};

function renderGradBulkBar() {
  const grid = document.getElementById('graduatesGrid');
  if (!grid || document.getElementById('ybGradBulkBar')) return;
  const strand = getSelectedStrand() || '';
  const opts   = sectionOptionsFor(strand, '');
  const bar = document.createElement('div');
  bar.id = 'ybGradBulkBar';
  bar.style.cssText = 'display:none;align-items:center;gap:12px;flex-wrap:wrap;margin:0 0 16px;padding:12px 16px;border-radius:12px;background:rgba(155,28,28,.06);border:1px solid rgba(155,28,28,.18);';
  bar.innerHTML = `
    <label style="display:flex;align-items:center;gap:7px;font-size:13px;font-weight:600;color:var(--text);cursor:pointer;">
      <input type="checkbox" id="ybGradSelectAll" onchange="ybGradToggleAll(this)"> Select all
    </label>
    <span id="ybGradBulkCount" style="font-size:12.5px;color:var(--muted);font-weight:600;"></span>
    <select id="ybGradBulkSection" class="ybw-grad-input" style="flex:0 0 200px;">${opts}</select>
    <button class="ybw-btn ybw-btn-primary ybw-btn-sm" onclick="ybApplyBulkSection()">
      <i class="fa fa-layer-group"></i> Assign Section
    </button>`;
  grid.parentNode.insertBefore(bar, grid);
}

window.ybApplyBulkSection = async function () {
  const year    = getSelectedYear();
  const section = document.getElementById('ybGradBulkSection')?.value || '';
  const ids     = Array.from(document.querySelectorAll('.ybw-grad-check:checked')).map(c => c.value);
  if (!year)       { showYbToast('Please select a batch year first.', 'error'); return; }
  if (!section)    { showYbToast('Pick a section to assign.', 'error'); return; }
  if (!ids.length) { showYbToast('Select at least one graduate.', 'error'); return; }

  const btn = document.querySelector('[onclick="ybApplyBulkSection()"]');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Assigning…'; }

  try {
    const res  = await fetch(BULK_SECTION_URL(), {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' },
      body:    JSON.stringify({ batch_year: year, alumni_ids: ids, section }),
    });
    const data = await res.json();
    if (data.success) {
      ids.forEach(id => {
        const sel = document.getElementById(`grad-section-${id}`);
        if (sel) {
          if (![...sel.options].some(o => o.value === section)) {
            sel.insertAdjacentHTML('beforeend', `<option value="${esc(section)}">${esc(section)}</option>`);
          }
          sel.value = section;
        }
        const cb = document.querySelector(`.ybw-grad-check[value="${id}"]`);
        if (cb) cb.checked = false;
      });
      ybUpdateGradBulk();
      showYbToast(data.message || 'Sections assigned.', 'success');
    } else {
      showYbToast(data.error || 'Failed to assign.', 'error');
    }
  } catch (e) {
    showYbToast('Failed to assign. Please try again.', 'error');
  } finally {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-layer-group"></i> Assign Section'; }
  }
};

window.handleGradPhoto = function (alumniId, input) {
  if (!input.files[0]) return;
  const file = input.files[0];
  bulkPhotos[alumniId] = file;
  const photoWrap = document.getElementById(`grad-photo-${alumniId}`);
  const status    = document.getElementById(`grad-status-${alumniId}`);
  if (photoWrap) {
    const reader = new FileReader();
    reader.onload = e => {
      photoWrap.classList.add('has-photo');
      const existing = photoWrap.querySelector('img, .ybw-grad-initials');
      if (existing) existing.remove();
      const img = document.createElement('img');
      img.src = e.target.result;
      img.style.cssText = 'width:100%;height:100%;object-fit:cover;';
      photoWrap.insertBefore(img, photoWrap.querySelector('.ybw-grad-upload-overlay'));
    };
    reader.readAsDataURL(file);
  }
  if (status) { status.textContent = 'Ready to save'; status.className = 'ybw-grad-status ready'; }
  updateSaveBar();
};

function normalizeName(str) {
  return str.toLowerCase().replace(/\.[^/.]+$/, '').replace(/[_\-\.]+$/, '').replace(/[_\-\.]/g, ' ').replace(/\s+/g, ' ').trim();
}

window.onBulkPhotosSelected = function (input) {
  const files = Array.from(input.files);
  if (!files.length) return;
  let matched = 0, unmatched = [];
  files.forEach(file => {
    const fileKey = normalizeName(file.name);
    const cards   = document.querySelectorAll('.ybw-grad-card');
    let found     = false;
    cards.forEach(card => {
      if (found) return;
      const nameEl = card.querySelector('.ybw-grad-name');
      if (!nameEl) return;
      const cardKey = normalizeName(nameEl.textContent);
      if (fileKey === cardKey || fileKey.includes(cardKey) || cardKey.includes(fileKey)) {
        const idMatch = card.id.match(/grad-card-(\d+)/);
        if (!idMatch) return;
        const alumniId = idMatch[1];
        bulkPhotos[alumniId] = file;
        found = true;
        matched++;
        const photoWrap = document.getElementById(`grad-photo-${alumniId}`);
        const status    = document.getElementById(`grad-status-${alumniId}`);
        if (photoWrap) {
          const reader = new FileReader();
          reader.onload = e => {
            photoWrap.classList.add('has-photo');
            const existing = photoWrap.querySelector('img, .ybw-grad-initials');
            if (existing) existing.remove();
            const img = document.createElement('img');
            img.src = e.target.result;
            img.style.cssText = 'width:100%;height:100%;object-fit:cover;';
            photoWrap.insertBefore(img, photoWrap.querySelector('.ybw-grad-upload-overlay'));
          };
          reader.readAsDataURL(file);
        }
        if (status) { status.textContent = 'Ready to save'; status.className = 'ybw-grad-status ready'; }
      }
    });
    if (!found) unmatched.push(file.name);
  });
  updateSaveBar();
  const btn = document.getElementById('bulkUploadBtn');
  if (btn && Object.keys(bulkPhotos).length > 0) btn.style.display = 'inline-flex';
  if (matched > 0 && unmatched.length === 0) {
    showYbToast(`${matched} photo${matched !== 1 ? 's' : ''} matched and ready to save.`, 'success');
  } else if (matched > 0) {
    showYbToast(`${matched} matched. ${unmatched.length} not matched: ${unmatched.slice(0, 3).join(', ')}${unmatched.length > 3 ? '…' : ''}`, 'info');
  } else {
    showYbToast('No photos matched. Make sure filenames contain the alumni name (e.g. Juan_Dela_Cruz.jpg).', 'error');
  }
  input.value = '';
};

window.uploadBulkPhotos = function () { window.submitBulkPhotos(); };

function updateSaveBar() {
  const bar   = document.getElementById('gradSaveBar');
  const count = document.getElementById('gradSaveCount');
  const n     = Object.keys(bulkPhotos).length;
  if (!bar) return;
  bar.style.display = n > 0 ? 'flex' : 'none';
  if (count) count.textContent = `${n} photo${n !== 1 ? 's' : ''}`;
}

window.clearAllPhotos = function () {
  Object.keys(bulkPhotos).forEach(k => delete bulkPhotos[k]);
  updateSaveBar();
  showYbToast('Cleared pending photos.', 'info');
};

window.submitBulkPhotos = async function () {
  const year    = getSelectedYear();
  const saveBtn = document.getElementById('bulkUploadBtn');
  const result  = document.getElementById('bulkResult');
  if (!year)                           { showYbToast('No batch year selected.', 'error'); return; }
  if (!Object.keys(bulkPhotos).length) { showYbToast('No photos to save.', 'error'); return; }
  saveBtn.disabled  = true;
  saveBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving…';
  const fd = new FormData();
  fd.append('batch_year', year);
  Object.entries(bulkPhotos).forEach(([id, file]) => fd.append(`photos[${id}]`, file));
  try {
    const res  = await fetch(BULK_URL(), { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' }, body: fd });
    const data = await res.json();
    if (result) {
      result.style.cssText = 'margin-top:12px;';
      result.innerHTML = `<div style="padding:16px;border-radius:12px;font-size:13px;
        background:rgba(22,163,74,.08);border:1px solid rgba(22,163,74,.25);color:#15803d;
        display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
        <span><i class="fa fa-circle-check"></i> <strong>${data.message}</strong><br>
          <span style="font-size:12px;opacity:.85;">Photos saved.${data.failed?.length ? ' Failed: ' + data.failed.join(', ') : ''}</span>
        </span>
        <button onclick="goToStep(4)" style="margin-left:auto;padding:9px 16px;
          background:linear-gradient(135deg,#9b1c1c,#c41e1e);color:#fff;border:none;
          border-radius:8px;font-size:12.5px;font-weight:700;font-family:inherit;cursor:pointer;
          display:inline-flex;align-items:center;gap:6px;">
          <i class="fa fa-wand-magic-sparkles"></i> Build Yearbook Now
        </button>
      </div>`;
    }
    Object.keys(bulkPhotos).forEach(k => delete bulkPhotos[k]);
    updateSaveBar();
    showYbToast(data.message + ' You can now go to Step 4 to generate the yearbook.', 'success');
  } catch (e) {
    showYbToast('Upload failed. Please try again.', 'error');
  } finally {
    saveBtn.disabled  = false;
    saveBtn.innerHTML = '<i class="fa fa-cloud-arrow-up"></i> Save All Photos';
  }
};

window.saveGradInfo = async function (alumniId) {
  const motto     = document.getElementById(`grad-caption-${alumniId}`)?.value ?? '';
  const birthdate = document.getElementById(`grad-birthdate-${alumniId}`)?.value ?? '';
  const address   = document.getElementById(`grad-address-${alumniId}`)?.value ?? '';
  const parent    = document.getElementById(`grad-parent-${alumniId}`)?.value ?? '';
  const ambition  = document.getElementById(`grad-ambition-${alumniId}`)?.value ?? '';
  try {
    await fetch(MOTTO_URL(), {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' },
      body:    JSON.stringify({ alumni_id: alumniId, motto, birthdate, address, parent_guardian: parent, ambition }),
    });
  } catch (e) { console.error('Grad info save error:', e); }
};

// ─── Step 3 — Section tabs ────────────────────────────────────────────────────
function syncAiLabels() {
  const bEl = document.getElementById('aiLabelBatch');
  const sEl = document.getElementById('aiLabelStrand');
  if (bEl) bEl.textContent = getSelectedYear()   || '—';
  if (sEl) sEl.textContent = getSelectedStrand() || 'All Strands';
}

window.selectSection = function (btn) {
  document.querySelectorAll('.ybw-tab').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  selectedType = btn.dataset.type;

  const commPanel     = document.getElementById('commPanel');
  const honorsPanel   = document.getElementById('honorsPanel');
  const advisersPanel = document.getElementById('advisersPanel');
  const wordsHeartPanel = document.getElementById('wordsHeartPanel');
  const placesPanel = document.getElementById('placesPanel');
  const staffPanel = document.getElementById('staffPanel');
  const versesPanel = document.getElementById('versesPanel');
  const contentArea   = document.querySelector('.ybw-content-area');
  const sectionSumm   = document.getElementById('sectionsSummary');

  if (commPanel)     commPanel.style.display     = 'none';
  if (honorsPanel)   honorsPanel.style.display   = 'none';
  if (advisersPanel) advisersPanel.style.display = 'none';
  if (wordsHeartPanel) wordsHeartPanel.style.display = 'none';
  if (placesPanel) placesPanel.style.display = 'none';
  if (staffPanel) staffPanel.style.display = 'none';
  if (versesPanel) versesPanel.style.display = 'none';

  if (selectedType === 'commencement') {
    if (commPanel)   commPanel.style.display   = 'block';
    if (contentArea) contentArea.style.display = 'none';
    if (sectionSumm) sectionSumm.style.display = 'none';
    loadCommencementPanel();
    return;
  }
  if (selectedType === 'honors') {
    if (honorsPanel) honorsPanel.style.display = 'block';
    if (contentArea) contentArea.style.display = 'none';
    if (sectionSumm) sectionSumm.style.display = 'none';
    loadHonorsPanel();
    return;
  }
  if (selectedType === 'advisers') {
    if (advisersPanel) advisersPanel.style.display = 'block';
    if (contentArea)   contentArea.style.display   = 'none';
    if (sectionSumm)   sectionSumm.style.display   = 'none';
    loadAdvisersPanel();
    return;
  }
  if (selectedType === 'words_heart') {
    if (wordsHeartPanel) wordsHeartPanel.style.display = 'block';
    if (contentArea)     contentArea.style.display     = 'none';
    if (sectionSumm)     sectionSumm.style.display     = 'none';
    loadWordsHeartPanel();
    return;
  }
  if (selectedType === 'staff') {
    if (staffPanel)   staffPanel.style.display = 'block';
    if (contentArea)  contentArea.style.display = 'none';
    if (sectionSumm)  sectionSumm.style.display = 'none';
    loadStaffPanel();
    return;
  }
  if (selectedType === 'verses') {
    if (versesPanel)  versesPanel.style.display = 'block';
    if (contentArea)  contentArea.style.display = 'none';
    if (sectionSumm)  sectionSumm.style.display = 'none';
    loadVersesPanel();
    return;
  }
  if (contentArea) contentArea.style.display = '';
  if (sectionSumm) sectionSumm.style.display = '';
  if (selectedType === 'cover_story') { if (placesPanel) placesPanel.style.display = 'block'; loadPlacesPanel(); }

  const ta       = document.getElementById('contentTextarea');
  const savedEl  = document.getElementById('contentSaved');
  const fields   = document.getElementById('messageFields');
  const nameIn   = document.getElementById('messageNameInput');
  const titleIn  = document.getElementById('messageTitleInput');
  const isMsg    = MESSAGE_TYPES.includes(selectedType);

  if (savedContent[selectedType]) {
    const bad = /navs ai assistant|i can help with alumni|what do you need/i;
    const val = savedContent[selectedType];
    if (bad.test(val)) {
      delete savedContent[selectedType];
      if (ta)      ta.value = '';
      if (savedEl) savedEl.style.display = 'none';
    } else {
      if (ta)      ta.value = val;
      if (savedEl) savedEl.style.display = 'flex';
    }
  } else {
    if (ta)      ta.value = '';
    if (savedEl) savedEl.style.display = 'none';
  }

  if (fields) fields.style.display = isMsg ? 'block' : 'none';
  if (isMsg) {
    const meta = savedMeta[selectedType] || {};
    if (nameIn)  nameIn.value  = meta.name  || '';
    if (titleIn) titleIn.value = meta.title || '';
    const PERSON_LABELS = { secretary: "Secretary's", principal: "Principal's", mayor: "Mayor's", adviser: "Adviser's" };
    const personType = selectedType.replace('_message', '');
    const btnLabel = document.getElementById('personPhotoBtnLabel');
    const status   = document.getElementById('personPhotoStatus');
    if (btnLabel) btnLabel.textContent = `Upload ${PERSON_LABELS[personType] || personType} Photo`;
    if (status)   status.textContent = '';
  }

  const titleEl = document.getElementById('contentSectionTitle');
  const subEl   = document.getElementById('contentSectionSub');
  if (titleEl) titleEl.textContent = TYPE_LABELS[selectedType] || selectedType;
  if (subEl)   subEl.textContent   = TYPE_SUBS[selectedType] || 'Edit this section\u2019s text before building the PDF';
};

// ─── Commencement visual builder ──────────────────────────────────────────────

function commOrdinal(batchYear) {
  const n      = 69 + (parseInt(batchYear) - 2014);
  const mod100 = n % 100, mod10 = n % 10;
  let sfx = 'th';
  if (![11, 12, 13].includes(mod100)) {
    if (mod10 === 1) sfx = 'st';
    else if (mod10 === 2) sfx = 'nd';
    else if (mod10 === 3) sfx = 'rd';
  }
  return { n, sfx };
}

function esc(str) {
  if (!str) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function buildPhotoSlotHTML(slot, url, aspect) {
  const ar = aspect || '4/3';
  return `<div class="ybw-cb-slot-wrap">
    <div class="ybw-cb-photo-wrap ${url ? 'has-photo' : ''}" id="commPhotoWrap${slot}"
         style="aspect-ratio:${ar};"
         onclick="document.getElementById('commPhotoInput${slot}').click()"
         title="Click to upload photo ${slot}">
      ${url
        ? `<img src="${url}" alt="Photo ${slot}">`
        : `<div class="ybw-cb-photo-empty"><i class="fa fa-camera"></i><span>Photo ${slot}</span></div>`
      }
      <div class="ybw-cb-photo-overlay"><i class="fa fa-camera"></i><span>Upload</span></div>
      <input type="file" accept="image/*" id="commPhotoInput${slot}"
             style="display:none" onchange="onCommencementPhotoSelected(this,${slot})">
    </div>
    <div class="ybw-cb-photo-status" id="commPhotoStatus${slot}"
         style="color:${url ? '#16a34a' : 'var(--muted)'};">${url ? '✓ Uploaded' : ''}</div>
  </div>`;
}

function buildPage1HTML(n, sfx, photos, extras) {
  const dateTime = esc(extras.date_time || '');
  const caption  = esc(extras.caption  || 'Graduation is a time for reflection on the labor of the past, the accomplishment of the present, and the possibilities of the future.');
  const big   = buildPhotoSlotHTML(1, photos[1], '5/4');
  const side2 = buildPhotoSlotHTML(2, photos[2], '16/9');
  const side3 = buildPhotoSlotHTML(3, photos[3], '16/9');
  const mid4  = buildPhotoSlotHTML(4, photos[4], '16/9');
  const mid5  = buildPhotoSlotHTML(5, photos[5], '16/9');
  const bot   = [6,7,8,9].map(s => buildPhotoSlotHTML(s, photos[s], '4/3')).join('');
  return `
    <div class="ybw-cb-page-wrap">
      <div class="ybw-cb-page-label"><i class="fa fa-images"></i> Page 1 — Photo Collage</div>
      <div class="ybw-cb-page">
        <div class="ybw-cb-header">
          <div class="ybw-cb-header-title">
            <em>The</em>
            <span class="ybw-cb-header-num">${n}<sup>${sfx}</sup></span>
            <em>Annual Commencement Exercises</em>
          </div>
          <div class="ybw-cb-header-sub">CLASS OF ${esc(getSelectedYear())}</div>
          <div class="ybw-cb-header-date-row">
            <i class="fa fa-calendar-days" style="opacity:.7;font-size:11px;"></i>
            <input class="ybw-cb-date-input" id="commDateTime" value="${dateTime}"
                   placeholder="e.g. March 28, 2024, 8:00 A.M.">
          </div>
        </div>
        <div class="ybw-cb-collage-top">
          <div class="ybw-cb-collage-big">${big}</div>
          <div class="ybw-cb-collage-side">${side2}${side3}</div>
        </div>
        <div class="ybw-cb-collage-mid">${mid4}${mid5}</div>
        <div class="ybw-cb-collage-bot">${bot}</div>
        <div class="ybw-cb-caption-wrap">
          <textarea class="ybw-cb-caption" id="commCaption" placeholder="Caption quote…">${caption}</textarea>
        </div>
      </div>
    </div>`;
}

function buildPage2HTML(n, sfx, items, photos, extras) {
  const sideSlots   = [10,11,12,13].map(s => buildPhotoSlotHTML(s, photos[s], '4/3')).join('');
  const bottomSlots = [14,15,16].map(s => buildPhotoSlotHTML(s, photos[s], '16/9')).join('');
  const emceeName   = esc(extras.emcee_name  || '');
  const emceeTitle  = esc(extras.emcee_title || 'T-III, Emcee');

  const progRows = items.map((item, i) => `
    <div class="ybw-cb-prog-row">
      <div class="ybw-cb-prog-left">
        <span class="ybw-cb-prog-num">${esc(item.number)}.</span>
        <span class="ybw-cb-prog-act">${esc(item.activity)}</span>
      </div>
      <textarea class="ybw-cb-prog-input" id="comm-presenter-${i}"
        placeholder="Presenter…">${esc(item.presenter || '')}</textarea>
    </div>`).join('');

  return `
    <div class="ybw-cb-page-wrap">
      <div class="ybw-cb-page-label"><i class="fa fa-list-ol"></i> Page 2 — Programme</div>
      <div class="ybw-cb-page">
        <div class="ybw-cb-header">
          <div class="ybw-cb-header-title">
            <em>The</em>
            <span class="ybw-cb-header-num">${n}<sup>${sfx}</sup></span>
            <em>Annual Commencement Exercises</em>
          </div>
          <div class="ybw-cb-header-sub">PROGRAMME</div>
        </div>
        <div class="ybw-cb-prog-main">
          <div class="ybw-cb-prog-sidebar">${sideSlots}</div>
          <div class="ybw-cb-prog-content">
            <div class="ybw-cb-prog-title">Programme</div>
            <div class="ybw-cb-prog-rows">${progRows}</div>
            <div class="ybw-cb-emcee-wrap">
              <label class="ybw-cb-emcee-label">Emcee</label>
              <input class="ybw-cb-emcee-input" id="commEmceeName"  value="${emceeName}"  placeholder="Full name">
              <input class="ybw-cb-emcee-input" id="commEmceeTitle" value="${emceeTitle}" placeholder="T-III, Emcee">
            </div>
          </div>
        </div>
        <div class="ybw-cb-bottom-photos">${bottomSlots}</div>
      </div>
    </div>`;
}

function buildHonorsHTML(honors, honorPhotos) {
  const rows = (honors || []).map((h, i) => {
    const slot  = i + 1;
    const url   = (honorPhotos || {})[slot];
    const photo = `
      <div class="ybw-honor-photo-wrap ${url ? 'has-photo' : ''}" id="honorPhotoWrap${slot}"
           onclick="document.getElementById('honorPhotoInput${slot}').click()" title="Upload honor photo ${slot}">
        ${url ? `<img src="${url}" alt="Honor ${slot}">` : `<div class="ybw-honor-photo-empty"><i class="fa fa-camera"></i><span>Photo</span></div>`}
        <div class="ybw-honor-photo-overlay"><i class="fa fa-camera"></i></div>
        <input type="file" accept="image/*" id="honorPhotoInput${slot}"
               style="display:none" onchange="onHonorPhotoSelected(this,${slot})">
      </div>
      <div class="ybw-honor-photo-status" id="honorPhotoStatus${slot}" style="color:${url ? '#16a34a' : 'var(--muted)'};">${url ? '✓' : ''}</div>`;
    return `
      <div class="ybw-honor-row">
        <div class="ybw-honor-photo-col">${photo}</div>
        <div class="ybw-honor-fields">
          <div class="ybw-honor-field-row">
            <input class="ybw-honor-input" id="honor-name-${i}"  value="${esc(h.name  || '')}" placeholder="Full name">
            <input class="ybw-honor-input" id="honor-title-${i}" value="${esc(h.title || '')}" placeholder="Rank / title">
          </div>
          <textarea class="ybw-honor-message" id="honor-message-${i}" placeholder="Honor student's message…">${esc(h.message || '')}</textarea>
        </div>
      </div>`;
  }).join('');

  return `
    <div class="ybw-cb-page-wrap">
      <div class="ybw-cb-page-label"><i class="fa fa-award"></i> Honor Students (Valedictorian, Salutatorian, Honorable Mentions)</div>
      <div class="ybw-honors-hint">Leave a slot's name blank to skip it in the yearbook. Photos alternate left/right automatically.</div>
      <div class="ybw-honors-list">${rows}</div>
    </div>`;
}

async function loadCommencementPanel() {
  const year      = getSelectedYear();
  const builderEl = document.getElementById('commBuilder');
  const loading   = document.getElementById('commLoading');

  if (!year) { showYbToast('Please select a batch year first.', 'error'); return; }
  if (loading)  loading.style.display = 'block';
  if (builderEl) builderEl.innerHTML = '';

  const { n, sfx } = commOrdinal(year);

  try {
    const res  = await fetch(`${PROGRAMME_URL()}?batch_year=${encodeURIComponent(year)}`, {
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF() },
    });
    const data = await res.json();
    if (loading) loading.style.display = 'none';

    const items       = data.items        || [];
    const photos      = data.photos       || {};
    const extras      = data.extras       || {};
    const honors      = data.honors       || [];
    const honorPhotos = data.honor_photos || {};

    if (builderEl) {
      builderEl.innerHTML = `
        <div class="ybw-cb-builder">
          ${buildPage1HTML(n, sfx, photos, extras)}
          ${buildPage2HTML(n, sfx, items, photos, extras)}
          <div class="ybw-cb-save-bar">
            <button class="ybw-btn ybw-btn-primary" onclick="saveCommencementProgramme()">
              <i class="fa fa-floppy-disk"></i> Save All Changes
            </button>
          </div>
        </div>`;
    }
  } catch (e) {
    if (loading) loading.style.display = 'none';
    showYbToast('Failed to load Commencement data. Please try again.', 'error');
  }
}

window.saveCommencementProgramme = async function () {
  const year = getSelectedYear();
  if (!year) { showYbToast('Please select a batch year first.', 'error'); return; }

  const presenters = [];
  for (let i = 0; i < 24; i++) {
    presenters.push(document.getElementById(`comm-presenter-${i}`)?.value || '');
  }

  const extras = {
    date_time:   document.getElementById('commDateTime')?.value   || '',
    caption:     document.getElementById('commCaption')?.value    || '',
    emcee_name:  document.getElementById('commEmceeName')?.value  || '',
    emcee_title: document.getElementById('commEmceeTitle')?.value || '',
  };

  const btn = document.querySelector('[onclick="saveCommencementProgramme()"]');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving…'; }

  try {
    const res  = await fetch(PROGRAMME_URL(), {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() },
      body:    JSON.stringify({ batch_year: year, presenters, extras }),
    });
    const data = await res.json();
    if (data.success) {
      showYbToast(data.message || 'Commencement data saved.', 'success');
    } else {
      showYbToast(data.error || 'Failed to save.', 'error');
    }
  } catch (e) {
    showYbToast('Failed to save. Please try again.', 'error');
  } finally {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-floppy-disk"></i> Save All Changes'; }
  }
};

window.onCommencementPhotoSelected = async function (input, slot) {
  const file = input.files[0];
  if (!file) return;
  const year     = getSelectedYear();
  if (!year)     { showYbToast('Please select a batch year first.', 'error'); return; }
  const statusEl = document.getElementById(`commPhotoStatus${slot}`);
  const wrapEl   = document.getElementById(`commPhotoWrap${slot}`);
  if (statusEl)  { statusEl.textContent = 'Uploading…'; statusEl.style.color = 'var(--muted)'; }

  const fd = new FormData();
  fd.append('batch_year', year);
  fd.append('slot', slot);
  fd.append('photo', file);

  try {
    const res  = await fetch(COMM_PHOTO_URL(), { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' }, body: fd });
    const data = await res.json();
    if (data.success) {
      if (statusEl) { statusEl.textContent = '✓ Uploaded'; statusEl.style.color = '#16a34a'; }
      if (wrapEl && data.url) {
        wrapEl.classList.add('has-photo');
        const existing = wrapEl.querySelector('img, .ybw-cb-photo-empty');
        if (existing) existing.remove();
        const img = document.createElement('img');
        img.src = data.url;
        img.alt = `Photo ${slot}`;
        wrapEl.insertBefore(img, wrapEl.querySelector('.ybw-cb-photo-overlay'));
      }
      showYbToast(data.message, 'success');
    } else {
      if (statusEl) { statusEl.textContent = 'Upload failed.'; statusEl.style.color = '#9b1c1c'; }
      showYbToast(data.message || 'Upload failed.', 'error');
    }
  } catch (e) {
    if (statusEl) { statusEl.textContent = 'Upload failed.'; statusEl.style.color = '#9b1c1c'; }
    showYbToast('Upload failed. Please try again.', 'error');
  }
  input.value = '';
};

window.onHonorPhotoSelected = async function (input, slot) {
  const file = input.files[0];
  if (!file) return;
  const year = getSelectedYear();
  if (!year) { showYbToast('Please select a batch year first.', 'error'); return; }
  const statusEl = document.getElementById(`honorPhotoStatus${slot}`);
  const wrapEl   = document.getElementById(`honorPhotoWrap${slot}`);
  if (statusEl) { statusEl.textContent = 'Uploading…'; statusEl.style.color = 'var(--muted)'; }

  const fd = new FormData();
  fd.append('batch_year', year);
  fd.append('slot', slot);
  fd.append('photo', file);

  try {
    const res  = await fetch(HONOR_PHOTO_URL(), { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' }, body: fd });
    const data = await res.json();
    if (data.success) {
      if (statusEl) { statusEl.textContent = '✓'; statusEl.style.color = '#16a34a'; }
      if (wrapEl && data.url) {
        wrapEl.classList.add('has-photo');
        const existing = wrapEl.querySelector('img, .ybw-honor-photo-empty');
        if (existing) existing.remove();
        const img = document.createElement('img');
        img.src = data.url;
        img.alt = `Honor ${slot}`;
        wrapEl.insertBefore(img, wrapEl.querySelector('.ybw-honor-photo-overlay'));
      }
      showYbToast(data.message, 'success');
    } else {
      if (statusEl) { statusEl.textContent = 'Upload failed.'; statusEl.style.color = '#9b1c1c'; }
      showYbToast(data.message || 'Upload failed.', 'error');
    }
  } catch (e) {
    if (statusEl) { statusEl.textContent = 'Upload failed.'; statusEl.style.color = '#9b1c1c'; }
    showYbToast('Upload failed. Please try again.', 'error');
  }
  input.value = '';
};

// ─── AI content (Step 3 non-commencement tabs) ────────────────────────────────
window.onPersonPhotoSelected = async function (input) {
  const file = input.files[0];
  if (!file) return;
  const personType = selectedType.replace('_message', '');
  if (!MESSAGE_TYPES.includes(selectedType)) return;
  const status = document.getElementById('personPhotoStatus');
  if (status) { status.textContent = 'Uploading…'; status.style.color = 'var(--muted)'; }
  const fd = new FormData();
  fd.append('type', personType);
  fd.append('photo', file);
  try {
    const res  = await fetch(PERSON_PHOTO_URL(), { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' }, body: fd });
    const data = await res.json();
    if (data.success) {
      if (status) { status.textContent = 'Updated! Will appear in next preview/build.'; status.style.color = '#16a34a'; }
      showYbToast(data.message, 'success');
    } else {
      if (status) { status.textContent = 'Upload failed.'; status.style.color = '#9b1c1c'; }
      showYbToast(data.message || 'Upload failed.', 'error');
    }
  } catch (e) {
    if (status) { status.textContent = 'Upload failed.'; status.style.color = '#9b1c1c'; }
    showYbToast('Upload failed. Please try again.', 'error');
  }
  input.value = '';
};

window.generateSection = async function (regen = false) {
  const year   = getSelectedYear();
  const strand = getSelectedStrand() || 'All Strands';
  const tone   = getSelectedTone();
  const label  = TYPE_LABELS[selectedType] || selectedType;
  const toneMap = { formal: 'formal and professional', warm: 'warm and personal', inspirational: 'inspirational and motivational', celebratory: 'celebratory and joyful' };
  if (!year) { showYbToast('Please go back and select a batch year.', 'error'); return; }
  let prompt;
  if (selectedType === 'secretary_message') {
    prompt = `Write a congratulatory message from the DepEd Secretary to the NAVS Batch ${year} graduates${strand !== 'All Strands' ? ' of the ' + strand + ' strand' : ''}.\nTone: ${toneMap[tone]||tone}\nRequirements:\n- Exactly 3 paragraphs\n- Each paragraph is 2 sentences maximum\n- Total must be under 120 words\n- Formal but warm\n- No name or signature\n- No placeholder text`;
  } else if (selectedType === 'principal_message') {
    prompt = `Write a congratulatory message from the School Principal to the NAVS Batch ${year} graduates${strand !== 'All Strands' ? ' of the ' + strand + ' strand' : ''}.\nTone: ${toneMap[tone]||tone}\nRequirements:\n- Exactly 3 paragraphs\n- Each paragraph is 2 sentences maximum\n- Total must be under 120 words\n- Personal, proud, encouraging\n- No name or signature\n- No placeholder text`;
  } else if (selectedType === 'mayor_message') {
    prompt = `Write a congratulatory message from the Municipal Mayor of Culasi, Antique to the NAVS Batch ${year} graduates${strand !== 'All Strands' ? ' of the ' + strand + ' strand' : ''}.\nTone: ${toneMap[tone]||tone}\nRequirements:\n- Exactly 3 paragraphs\n- Each paragraph is 2 sentences maximum\n- Total must be under 120 words\n- Civic-minded, proud of community\n- No name or signature\n- No placeholder text`;
  } else if (selectedType === 'adviser_message') {
    prompt = `Write a congratulatory message from the Class Adviser to the NAVS Batch ${year} graduates${strand !== 'All Strands' ? ' of the ' + strand + ' strand' : ''}.\nTone: ${toneMap[tone]||tone}\nRequirements:\n- Exactly 3 paragraphs\n- Each paragraph is 2 sentences maximum\n- Total must be under 120 words\n- Personal and warm\n- No name or signature\n- No placeholder text`;
  } else if (selectedType === 'cover_story') {
    prompt = `Write a "Cover Story" reflection for the NAVS Batch ${year} yearbook${strand !== 'All Strands' ? ' (' + strand + ' strand)' : ''}.\nTone: ${toneMap[tone]||tone}\nRequirements:\n- 1 to 2 short paragraphs, under 130 words total\n- Reflective theme about education, perseverance, and graduation\n- Speaks to the graduates' journey and their Alma Mater\n- No title heading, no name, no placeholder text\n- Complete paragraphs`;
  } else if (selectedType === 'foreword') {
    prompt = `Write the "Foreword" opening page for the NAVS Batch ${year} yearbook${strand !== 'All Strands' ? ' (' + strand + ' strand)' : ''}.\nTone: ${toneMap[tone]||tone}\nRequirements:\n- 2 to 3 paragraphs, under 180 words total\n- Introduces the yearbook and welcomes the reader\n- Reflects on the graduates' time at NAVS\n- No title heading, no name or signature, no placeholder text\n- Complete paragraphs`;
  } else if (selectedType === 'dedication') {
    prompt = `Write a short "Dedication" page for the NAVS Batch ${year} yearbook${strand !== 'All Strands' ? ' (' + strand + ' strand)' : ''}.\nTone: ${toneMap[tone]||tone}\nRequirements:\n- 1 short paragraph, under 80 words\n- Dedicates the yearbook to the faculty, staff, parents, and friends who supported the graduates\n- Heartfelt and sincere\n- No title heading, no name or signature, no placeholder text`;
  } else if (selectedType === 'class_will') {
    prompt = `Write a fun, collective "Class Will" for the NAVS Batch ${year} graduates${strand !== 'All Strands' ? ' of the ' + strand + ' strand' : ''}, in the classic yearbook "last will and testament" style.\nTone: ${toneMap[tone]||tone}\nRequirements:\n- 2 to 3 paragraphs, under 160 words total\n- Playful and lighthearted, written as "We, the graduating class of ${year}, being of sound mind..."\n- Leaves behind traits like camaraderie, school spirit, and lessons learned to future students\n- No title heading, no name or signature, no placeholder text\n- Complete paragraphs`;
  } else {
    prompt = `Generate a ${label} for the NAVS Yearbook.\nBatch Year: ${year}\nStrand: ${strand}\nTone: ${toneMap[tone]||tone}\nRequirements:\n- Specific to NAVS\n- Appropriate length for printed yearbook\n- No placeholder text\n- Complete paragraphs`;
  }
  const genBtn   = document.getElementById('generateBtn');
  const regenBtn = document.getElementById('regenBtn');
  const wrap     = document.getElementById('contentEditorWrap');
  const ta       = document.getElementById('contentTextarea');
  const savedEl  = document.getElementById('contentSaved');
  if (genBtn)   { genBtn.disabled   = true; genBtn.innerHTML   = '<i class="fa fa-spinner fa-spin"></i> Generating…'; }
  if (regenBtn) { regenBtn.disabled = true; }
  if (wrap)       wrap.style.display = 'none';
  try {
    const res  = await fetch(AI_URL(), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() }, body: JSON.stringify({ message: prompt, context: 'yearbook_generation' }) });
    const data = await res.json();
    const text = data.reply || data.message || '';

    if (!text.trim() || /navs ai assistant|i can help with alumni|what do you need/i.test(text)) {
      showYbToast('AI generation failed. Make sure the Groq API key is configured in Settings.', 'error');
      if (genBtn) genBtn.innerHTML = '<i class="fa fa-wand-magic-sparkles"></i> Generate with AI';
      return;
    }
    if (ta)      ta.value = text;
    if (wrap)    wrap.style.display = 'block';
    if (savedEl) savedEl.style.display = 'none';
    if (genBtn)  genBtn.innerHTML = '<i class="fa fa-wand-magic-sparkles"></i> Generate';
  } catch (e) {
    showYbToast('Generation failed. Please try again.', 'error');
    if (wrap) wrap.style.display = 'block';
  } finally {
    if (genBtn)   genBtn.disabled   = false;
    if (regenBtn) regenBtn.disabled = false;
  }
};

window.saveSection = function () {
  const ta      = document.getElementById('contentTextarea');
  const savedEl = document.getElementById('contentSaved');
  const tabBtn  = document.querySelector(`.ybw-tab[data-type="${selectedType}"]`);
  const ssItem  = document.getElementById(`ss-${selectedType}`);
  const isMsg   = MESSAGE_TYPES.includes(selectedType);
  if (!ta?.value.trim()) { showYbToast('Nothing to save. Generate content first.', 'error'); return; }
  savedContent[selectedType] = ta.value.trim();
  if (isMsg) {
    const nameIn  = document.getElementById('messageNameInput');
    const titleIn = document.getElementById('messageTitleInput');
    const prefix  = selectedType.replace('_message', '');
    const name    = nameIn?.value.trim()  || '';
    const title   = titleIn?.value.trim() || '';
    savedMeta[selectedType] = { name, title };
    if (name)  savedContent[`${prefix}_name`]  = name;
    if (title) savedContent[`${prefix}_title`] = title;
  }
  if (savedEl) savedEl.style.display = 'flex';
  if (tabBtn)  tabBtn.classList.add('saved');
  if (ssItem)  { ssItem.classList.add('saved'); ssItem.innerHTML = `<i class="fa fa-circle-check"></i> ${ssItem.textContent.trim()}`; }
  showYbToast(`${TYPE_LABELS[selectedType]} saved.`, 'success');
};

window.copySection = function () {
  const ta = document.getElementById('contentTextarea');
  if (!ta?.value.trim()) return;
  navigator.clipboard.writeText(ta.value).then(() => {
    const btn = document.getElementById('copyBtnText');
    if (btn) { btn.textContent = 'Copied!'; setTimeout(() => btn.textContent = 'Copy', 2200); }
  });
};

// ─── Step 4 ────────────────────────────────────────────────────────────────────
function syncBuildSummary() {
  const year        = getSelectedYear();
  const strand      = getSelectedStrand() || 'All Strands';
  const saved       = Object.keys(savedContent).length;
  const uploadBatch = document.getElementById('uploadBatchYear');
  if (document.getElementById('bsBatch'))    document.getElementById('bsBatch').textContent    = year || '—';
  if (document.getElementById('bsStrand'))   document.getElementById('bsStrand').textContent   = strand;
  if (document.getElementById('bsGrads'))    document.getElementById('bsGrads').textContent    = gradCount > 0 ? `${gradCount} graduates` : '—';
  if (document.getElementById('bsSections')) document.getElementById('bsSections').textContent = `${saved} / ${Object.keys(TYPE_LABELS).length} generated`;
  if (uploadBatch) uploadBatch.value = year;
}

function addYearbookToLibrary(data) {
  const title       = data.title || ('Yearbook ' + (data.batch_year || ''));
  const downloadUrl = data.download_url || '#';
  const yearbookId  = data.yearbook_id  || data.id || '';
  const batch       = data.batch_year   || '';
  const destroyBase = document.querySelector('meta[name="yb-destroy-url"]')?.content || '/yearbook';
  const destroyUrl  = destroyBase.replace('__ID__', yearbookId);
  const csrfToken   = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const rowHtmlMain = `<div class="ybw-lib-row" data-title="${title.toLowerCase()}">
    <input type="checkbox" class="ybw-lib-check" value="${yearbookId}" onchange="ybUpdateBulk()"
           title="Select" style="width:16px;height:16px;cursor:pointer;flex:0 0 auto;margin-right:4px;">
    <div class="ybw-lib-icon"><i class="fa fa-file-pdf"></i></div>
    <div class="ybw-lib-info">
      <div class="ybw-lib-title">${title}</div>
      <div class="ybw-lib-meta">Batch ${batch} · just now · 0 downloads</div>
    </div>
    <div class="ybw-lib-actions">
      <a href="${downloadUrl}" class="ybw-btn ybw-btn-sm ybw-btn-outline" target="_blank"><i class="fa fa-download"></i> Download</a>
      <form method="POST" action="${destroyUrl}" onsubmit="return confirm('Delete ${title}?')" style="display:inline">
        <input type="hidden" name="_token" value="${csrfToken}">
        <input type="hidden" name="_method" value="DELETE">
        <button type="submit" class="ybw-btn ybw-btn-sm ybw-btn-danger"><i class="fa fa-trash"></i></button>
      </form>
    </div>
  </div>`;
  // The library MODAL intentionally has no bulk-select checkboxes (matches the
  // server-rendered #libModalList rows), so it gets a checkbox-free variant.
  const rowHtmlModal = `<div class="ybw-lib-row" data-title="${title.toLowerCase()}">
    <div class="ybw-lib-icon"><i class="fa fa-file-pdf"></i></div>
    <div class="ybw-lib-info">
      <div class="ybw-lib-title">${title}</div>
      <div class="ybw-lib-meta">Batch ${batch} · just now · 0 downloads</div>
    </div>
    <div class="ybw-lib-actions">
      <a href="${downloadUrl}" class="ybw-btn ybw-btn-sm ybw-btn-outline" target="_blank"><i class="fa fa-download"></i> Download</a>
      <form method="POST" action="${destroyUrl}" onsubmit="return confirm('Delete ${title}?')" style="display:inline">
        <input type="hidden" name="_token" value="${csrfToken}">
        <input type="hidden" name="_method" value="DELETE">
        <button type="submit" class="ybw-btn ybw-btn-sm ybw-btn-danger"><i class="fa fa-trash"></i></button>
      </form>
    </div>
  </div>`;
  const el1 = document.getElementById('ybLibrary');
  if (el1) { el1.querySelector('.ybw-lib-empty')?.remove(); el1.insertAdjacentHTML('afterbegin', rowHtmlMain); }
  const el2 = document.getElementById('libModalList');
  if (el2) { el2.querySelector('.ybw-lib-empty')?.remove(); el2.insertAdjacentHTML('afterbegin', rowHtmlModal); }
  // Keep the "Select all" checkbox and bulk-delete button state consistent
  // now that a new (unchecked) row has been added to the list.
  if (typeof ybUpdateBulk === 'function') ybUpdateBulk();
  document.querySelectorAll('.ybw-library-count, #libModalCount').forEach(el => {
    const n = (parseInt(el.textContent.match(/\d+/)?.[0]) || 0) + 1;
    el.innerHTML = `<i class="fa fa-book-open"></i> ${n} yearbook${n !== 1 ? 's' : ''}`;
  });
  const fabBadge = document.querySelector('#libFab span');
  if (fabBadge) {
    fabBadge.textContent = (parseInt(fabBadge.textContent) || 0) + 1;
  } else {
    const fab = document.getElementById('libFab');
    if (fab) {
      const b = document.createElement('span');
      b.style.cssText = 'position:absolute;top:-4px;right:-4px;background:#9b1c1c;color:#fff;font-size:10px;font-weight:800;width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-family:inherit;border:2px solid var(--surface);';
      b.textContent = '1'; fab.style.position = 'relative'; fab.appendChild(b);
    }
  }
}

function buildSuccessResult(downloadUrl, message) {
  return `<div style="padding:16px;border-radius:12px;font-size:13px;
    background:rgba(22,163,74,.08);border:1px solid rgba(22,163,74,.25);color:#15803d;">
    <div style="font-weight:700;margin-bottom:8px;"><i class="fa fa-circle-check" style="color:#16a34a;"></i> Yearbook published</div>
    <div>${message || 'Alumni matching this batch can now download their yearbook.'}</div>
    <div style="display:flex;gap:10px;margin-top:12px;flex-wrap:wrap;">
      ${downloadUrl ? `<a href="${downloadUrl}" target="_blank" class="ybw-btn ybw-btn-outline ybw-btn-sm"><i class="fa fa-download"></i> Download PDF</a>` : ''}
    </div>
  </div>`;
}

// ─── Build overlay ─────────────────────────────────────────────────────────────
function injectSkeletonStyles() {
  if (document.getElementById('ybSkeletonStyles')) return;
  const s = document.createElement('style');
  s.id = 'ybSkeletonStyles';
  s.textContent = `@keyframes ybShimmer{0%{background-position:-700px 0}100%{background-position:700px 0}}
    .yb-sk{border-radius:4px;background:linear-gradient(90deg,rgba(255,255,255,.07) 25%,rgba(255,255,255,.15) 50%,rgba(255,255,255,.07) 75%);background-size:700px 100%;animation:ybShimmer 1.6s infinite linear;}
    @keyframes ybOverlayIn{from{opacity:0}to{opacity:1}}
    @keyframes ybPulse{0%,100%{transform:scale(1)}50%{transform:scale(1.08)}}
    .yb-pulse{animation:ybPulse 1.6s ease-in-out infinite;}`;
  document.head.appendChild(s);
}

function showBuildOverlay(year, strand) {
  injectSkeletonStyles();
  document.getElementById('ybBuildOverlay')?.remove();
  const o = document.createElement('div');
  o.id = 'ybBuildOverlay';
  o.style.cssText = 'position:fixed;inset:0;z-index:9999;background:rgba(10,10,15,.88);backdrop-filter:blur(6px);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:0;padding:24px 16px;animation:ybOverlayIn .3s ease;';
  o.innerHTML = `
    <div style="width:100%;max-width:480px;text-align:center;margin-bottom:6px;">
      <div style="font-size:15px;font-weight:700;color:#fff;font-family:inherit;margin-bottom:18px;">
        <i class="fa fa-file-pdf" style="margin-right:8px;color:#ef4444;"></i>Building Yearbook ${year}${strand ? ' – ' + strand : ''}
      </div>
    </div>
    <div style="width:100%;max-width:480px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:14px;overflow:hidden;">
      <div style="padding:14px 16px;border-bottom:1px solid rgba(255,255,255,.08);">
        <div class="yb-sk" style="height:9px;width:35%;margin-bottom:10px;border-radius:99px;"></div>
        <div class="yb-sk" style="height:7px;width:100%;margin-bottom:6px;"></div>
        <div class="yb-sk" style="height:7px;width:50%;"></div>
      </div>
      <div style="padding:14px 16px;border-bottom:1px solid rgba(255,255,255,.08);">
        <div class="yb-sk" style="height:9px;width:28%;margin-bottom:10px;border-radius:99px;"></div>
        <div class="yb-sk" style="height:7px;width:100%;margin-bottom:6px;"></div>
        <div class="yb-sk" style="height:7px;width:76%;"></div>
      </div>
      <div style="padding:14px 16px;">
        <div class="yb-sk" style="height:9px;width:22%;margin-bottom:10px;border-radius:99px;"></div>
        <div class="yb-sk" style="height:7px;width:100%;margin-bottom:6px;"></div>
        <div class="yb-sk" style="height:7px;width:83%;"></div>
      </div>
    </div>
    <div style="width:100%;max-width:480px;margin-top:20px;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:7px;">
        <span id="ybSkLabel" style="font-size:12.5px;color:rgba(255,255,255,.65);font-family:inherit;">Compiling graduates…</span>
        <span id="ybSkPct"   style="font-size:12px;color:rgba(255,255,255,.4);font-family:inherit;">0%</span>
      </div>
      <div style="height:4px;background:rgba(255,255,255,.12);border-radius:99px;overflow:hidden;">
        <div id="ybSkFill" style="height:100%;width:0%;border-radius:99px;background:linear-gradient(90deg,#9b1c1c,#ef4444);transition:width .4s ease;"></div>
      </div>
    </div>`;
  document.body.appendChild(o);
}

function updateBuildOverlay(pct, label) {
  const fill  = document.getElementById('ybSkFill');
  const lbl   = document.getElementById('ybSkLabel');
  const pctEl = document.getElementById('ybSkPct');
  if (fill)  fill.style.width  = pct + '%';
  if (lbl)   lbl.textContent   = label;
  if (pctEl) pctEl.textContent = pct + '%';
}

function hideBuildOverlay() {
  const o = document.getElementById('ybBuildOverlay');
  if (o) { o.style.opacity = '0'; o.style.transition = 'opacity .3s ease'; setTimeout(() => o.remove(), 300); }
}

// ─── Generate & publish ───────────────────────────────────────────────────────
// NOTE: by the time this runs, the PDF has already been assembled once for the
// Preview modal. We reuse the exact AI content that build used (cached in
// window.__YBW_LAST_BUILD__) so the published PDF matches what was reviewed
// word-for-word, instead of asking the AI to write it again from scratch.
// A small inline progress bar is enough to show the save is in progress.
window.generateAndSave = async function () {
  const year      = getSelectedYear();
  const strand    = getSelectedStrand();
  const paperSize = getSelectedPaperSize();
  if (!year) { showYbToast('Please select a batch year first.', 'error'); return; }

  const btn      = document.querySelector('[onclick="generateAndSave()"]');
  const progress = document.getElementById('genProgress');
  const progLbl  = document.getElementById('genProgressLabel');
  const progFill = document.getElementById('genProgressFill');
  const resultEl = document.getElementById('genResult');

  if (btn)      { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Publishing…'; }
  if (resultEl)   resultEl.innerHTML = '';
  if (progress)   progress.style.display = 'block';
  if (progLbl)    progLbl.textContent = 'Saving to library…';
  if (progFill)   progFill.style.width = '35%';

  try {
    const cached = window.__YBW_LAST_BUILD__;
    const cacheMatches = cached
      && cached.batch_year === year
      && (cached.strand || '') === (strand || '')
      && cached.paper_size === paperSize;

    let aiContent;

    if (cacheMatches) {
      // Fast path: reuse exactly what the admin just previewed. No extra AI call.
      aiContent = cached.ai_content;
      if (progFill) progFill.style.width = '70%';
    } else {
      // Fallback (e.g. cache missing/stale): resolve content the old way.
      const payload = { batch_year: year, strand, paper_size: paperSize };
      if (Object.keys(savedContent).length) payload.ai_overrides = savedContent;

      const previewRes  = await fetch(PREVIEW_URL(), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() }, body: JSON.stringify(payload) });
      const previewData = await previewRes.json().catch(() => ({}));

      if (!previewRes.ok || previewData.error) {
        if (progress) progress.style.display = 'none';
        showYbToast(previewData.error || 'Failed to prepare yearbook content.', 'error');
        return;
      }
      aiContent = previewData.ai_content || {};
      if (progFill) progFill.style.width = '70%';
    }

    const savePayload = { batch_year: year, strand: strand || '', ai_content: aiContent, paper_size: paperSize };
    const saveRes  = await fetch(GENERATE_URL(), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() }, body: JSON.stringify(savePayload) });
    const saveData = await saveRes.json();
    if (progFill) progFill.style.width = '100%';
    if (progLbl)  progLbl.textContent = 'Done!';

    setTimeout(() => {
      if (progress) progress.style.display = 'none';
      if (saveData.error) { showYbToast(saveData.error, 'error'); return; }
      showYbToast('Yearbook published. Alumni can now download it.', 'success');
      addYearbookToLibrary({ ...saveData, batch_year: year });
      if (resultEl) { resultEl.style.marginTop = '12px'; resultEl.innerHTML = buildSuccessResult(saveData.download_url, saveData.message); }
      window.__YBW_LAST_BUILD__ = null;
      closePreviewModal();
    }, 500);
  } catch (err) {
    if (progress) progress.style.display = 'none';
    showYbToast('Failed to generate yearbook. Please try again.', 'error');
  } finally {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-file-pdf"></i> Generate &amp; Publish'; }
  }
};

window.printYearbook = async function () {
  const year   = getSelectedYear();
  const strand = getSelectedStrand();
  if (!year) { showYbToast('Please select a batch year first.', 'error'); return; }
  const btn   = document.querySelector('[onclick="printYearbook()"]');
  const frame = document.getElementById('printFrame');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Preparing…'; }
  try {
    const payload = { batch_year: year, strand, paper_size: getSelectedPaperSize() };
    if (Object.keys(savedContent).length) payload.ai_overrides = savedContent;
    const res = await fetch(PRINT_URL(), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() }, body: JSON.stringify(payload) });
    if (!res.ok) { const d = await res.json().catch(() => ({})); showYbToast(d.error || 'Failed to generate PDF.', 'error'); return; }
    const blob = await res.blob();
    if (window.__YBW_PRINT_BLOB_URL__) URL.revokeObjectURL(window.__YBW_PRINT_BLOB_URL__);
    window.__YBW_PRINT_BLOB_URL__ = URL.createObjectURL(blob);
    if (frame) {
      frame.onload = () => { try { frame.contentWindow.focus(); frame.contentWindow.print(); } catch (e) { showYbToast('Unable to open print dialog.', 'error'); } };
      frame.src = window.__YBW_PRINT_BLOB_URL__;
    }
  } catch (err) {
    showYbToast('Failed to load the PDF. Please try again.', 'error');
  } finally {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-print"></i> Print'; }
  }
};

// ─── Build & Preview (Step 4: build, review inline, then print or publish) ────
const YB_BUILD_STAGES = [
  { icon: 'fa-users',               label: 'Compiling graduate records' },
  { icon: 'fa-images',              label: 'Placing photos' },
  { icon: 'fa-wand-magic-sparkles', label: 'Writing AI sections' },
  { icon: 'fa-layer-group',         label: 'Laying out pages' },
  { icon: 'fa-file-pdf',            label: 'Rendering PDF' },
  { icon: 'fa-check-double',        label: 'Finalising document' },
];

function renderPreviewBuildAnimation(year, strand) {
  injectSkeletonStyles();
  const loading = document.getElementById('previewLoading');
  if (!loading) return;
  loading.style.display = 'block';

  const rows = YB_BUILD_STAGES.map((s, i) => `
    <div class="yb-stage-row" data-stage="${i}" style="display:flex;align-items:center;gap:12px;padding:9px 4px;opacity:.4;transition:opacity .3s ease;">
      <div class="yb-stage-icon" style="width:30px;height:30px;flex:0 0 auto;border-radius:50%;background:var(--surface2);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;color:var(--muted);font-size:13px;transition:all .3s ease;">
        <i class="fa ${s.icon}"></i>
      </div>
      <div style="flex:1;font-size:13px;color:var(--text);font-family:inherit;">${s.label}</div>
      <div class="yb-stage-status" style="width:18px;text-align:center;font-size:13px;"></div>
    </div>`).join('');

  loading.innerHTML = `
    <div style="width:100%;max-width:440px;margin:0 auto;text-align:center;">
      <div style="width:64px;height:64px;margin:0 auto 16px;border-radius:16px;background:linear-gradient(135deg,#9b1c1c,#ef4444);display:flex;align-items:center;justify-content:center;box-shadow:0 8px 24px rgba(155,28,28,.35);">
        <i class="fa fa-book-open yb-pulse" style="font-size:26px;color:#fff;"></i>
      </div>
      <div style="font-size:15px;font-weight:700;color:var(--text);font-family:inherit;margin-bottom:4px;">
        Building Yearbook ${year}${strand ? ' \u2013 ' + strand : ''}
      </div>
      <div style="font-size:12.5px;color:var(--muted);margin-bottom:18px;">Assembling pages, photos, and text into your final PDF</div>
    </div>
    <div id="ybStageList" style="width:100%;max-width:440px;margin:0 auto;text-align:left;">${rows}</div>
    <div style="width:100%;max-width:440px;margin:18px auto 0;">
      <div style="height:4px;background:var(--border);border-radius:99px;overflow:hidden;">
        <div id="previewSkFill" style="height:100%;width:0%;border-radius:99px;background:linear-gradient(90deg,#9b1c1c,#ef4444);transition:width .4s ease;"></div>
      </div>
      <div style="text-align:right;margin-top:6px;">
        <span id="previewSkPct" style="font-size:11.5px;color:var(--muted);font-family:inherit;">0%</span>
      </div>
    </div>`;
}

function updatePreviewBuildProgress(pct, activeStage) {
  const fill  = document.getElementById('previewSkFill');
  const pctEl = document.getElementById('previewSkPct');
  if (fill)  fill.style.width  = pct + '%';
  if (pctEl) pctEl.textContent = pct + '%';

  document.querySelectorAll('#ybStageList .yb-stage-row').forEach(row => {
    const i        = parseInt(row.dataset.stage, 10);
    const iconWrap = row.querySelector('.yb-stage-icon');
    const status    = row.querySelector('.yb-stage-status');
    if (!iconWrap || !status) return;
    if (i < activeStage) {
      row.style.opacity = '1';
      iconWrap.style.background   = 'rgba(22,163,74,.12)';
      iconWrap.style.borderColor  = 'rgba(22,163,74,.35)';
      iconWrap.style.color        = '#16a34a';
      status.innerHTML = '<i class="fa fa-check" style="color:#16a34a;"></i>';
    } else if (i === activeStage) {
      row.style.opacity = '1';
      iconWrap.style.background   = 'rgba(155,28,28,.10)';
      iconWrap.style.borderColor  = 'rgba(155,28,28,.35)';
      iconWrap.style.color        = '#9b1c1c';
      status.innerHTML = '<i class="fa fa-spinner fa-spin" style="color:#9b1c1c;"></i>';
    } else {
      row.style.opacity = '.4';
      iconWrap.style.background   = 'var(--surface2)';
      iconWrap.style.borderColor  = 'var(--border)';
      iconWrap.style.color        = 'var(--muted)';
      status.innerHTML = '';
    }
  });
}

// Cache of the exact AI content used for the most recent Build & Preview, so
// that Publish (generateAndSave) reuses it instead of re-rolling the AI call.
// Without this, the LLM (temperature 0.8) can return different wording on a
// second call, so what gets published could read differently from what was
// just reviewed in the preview.
window.__YBW_LAST_BUILD__ = null;

window.buildPreview = async function () {
  const year       = getSelectedYear();
  const strand     = getSelectedStrand();
  const paperSize  = getSelectedPaperSize();
  if (!year) { showYbToast('Please select a batch year first.', 'error'); return; }

  const modal       = document.getElementById('previewModal');
  const frame       = document.getElementById('previewFrame');
  const actions     = document.getElementById('previewActions');
  const readyHint   = document.getElementById('previewReadyHint');
  const buildingHint = document.getElementById('previewBuildingHint');

  // Guarantee the modal is a direct child of <body> so its fixed positioning
  // is always relative to the real viewport, never a transformed/scrolling ancestor.
  if (modal && modal.parentElement !== document.body) document.body.appendChild(modal);

  if (modal) modal.style.display = 'flex';
  // IMPORTANT: clear any onload handler left over from a previous build before
  // resetting src — otherwise resetting to 'about:blank' fires the STALE handler
  // from the last run (which hides the animation and reveals a blank frame early).
  if (frame) { frame.onload = null; frame.style.display = 'none'; frame.src = 'about:blank'; }
  if (actions)      actions.style.display = 'none';
  if (readyHint)     readyHint.style.display = 'none';
  if (buildingHint)  buildingHint.style.display = 'inline';

  // Invalidate any previous build cache up front — if anything below fails,
  // Publish must not reuse stale content from an earlier batch/strand.
  window.__YBW_LAST_BUILD__ = null;

  renderPreviewBuildAnimation(year, strand);
  updatePreviewBuildProgress(0, 0);

  const btn = document.querySelector('[onclick="buildPreview()"]');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Building\u2026'; }

  const stageThresholds = [8, 24, 42, 58, 76, 90];
  let pct = 0, stageIdx = 0;
  const ticker = setInterval(() => {
    pct = Math.min(pct + 3, 92);
    if (stageIdx < stageThresholds.length - 1 && pct >= stageThresholds[stageIdx + 1]) stageIdx++;
    updatePreviewBuildProgress(pct, stageIdx);
  }, 350);

  try {
    // Step 1: resolve the AI content ONCE (respecting any manual overrides the
    // admin saved), so we know exactly what text is going into this build.
    const previewPayload = { batch_year: year, strand, paper_size: paperSize };
    if (Object.keys(savedContent).length) previewPayload.ai_overrides = savedContent;

    const previewRes  = await fetch(PREVIEW_URL(), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() }, body: JSON.stringify(previewPayload) });
    const previewData = await previewRes.json().catch(() => ({}));

    if (!previewRes.ok || previewData.error) {
      clearInterval(ticker);
      showYbToast(previewData.error || 'Failed to build preview.', 'error');
      if (modal) modal.style.display = 'none';
      return;
    }

    const resolvedAiContent = previewData.ai_content || {};

    // Step 2: render the actual PDF, forcing it to use that exact same content
    // (passed back in as overrides) rather than letting the server generate
    // fresh AI text a second time.
    const printPayload = { batch_year: year, strand, paper_size: paperSize, ai_overrides: resolvedAiContent };
    const res = await fetch(PRINT_URL(), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() }, body: JSON.stringify(printPayload) });
    clearInterval(ticker);
    if (!res.ok) {
      const d = await res.json().catch(() => ({}));
      showYbToast(d.error || 'Failed to build preview.', 'error');
      if (modal) modal.style.display = 'none';
      return;
    }
    updatePreviewBuildProgress(100, YB_BUILD_STAGES.length);
    const blob = await res.blob();
    if (window.__YBW_PREVIEW_BLOB_URL__) URL.revokeObjectURL(window.__YBW_PREVIEW_BLOB_URL__);
    window.__YBW_PREVIEW_BLOB_URL__ = URL.createObjectURL(blob);

    // Cache exactly what this build used so Publish can reuse it verbatim.
    window.__YBW_LAST_BUILD__ = {
      batch_year: year,
      strand:     strand || '',
      paper_size: paperSize,
      ai_content: resolvedAiContent,
    };

    if (frame) {
      frame.onload = () => {
        const loading = document.getElementById('previewLoading');
        if (loading) loading.style.display = 'none';
        frame.style.display = 'block';
        if (actions)      actions.style.display = 'flex';
        if (readyHint)     readyHint.style.display = 'inline';
        if (buildingHint)  buildingHint.style.display = 'none';
      };
      frame.src = window.__YBW_PREVIEW_BLOB_URL__ + '#toolbar=0&navpanes=0&scrollbar=1&view=FitH';
    }
  } catch (err) {
    clearInterval(ticker);
    showYbToast('Failed to build preview. Please try again.', 'error');
    if (modal) modal.style.display = 'none';
  } finally {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-eye"></i> Build &amp; Preview'; }
  }
};

window.closePreviewModal = function () {
  const modal = document.getElementById('previewModal');
  if (modal) modal.style.display = 'none';
};

window.printFromPreview = function () {
  const frame = document.getElementById('previewFrame');
  if (!frame || !frame.src || frame.src === 'about:blank') { showYbToast('Preview not ready yet.', 'error'); return; }
  try { frame.contentWindow.focus(); frame.contentWindow.print(); }
  catch (e) { showYbToast('Unable to open print dialog.', 'error'); }
};

// ─── Library ──────────────────────────────────────────────────────────────────
window.openLibrary  = function () { const m = document.getElementById('libraryModal'); if (m) m.style.display = 'flex'; };
window.closeLibrary = function () { const m = document.getElementById('libraryModal'); if (m) m.style.display = 'none'; };
window.filterLibraryModal = function (q) {
  q = q.toLowerCase().trim();
  document.querySelectorAll('#libModalList .ybw-lib-row').forEach(r => { r.style.display = (!q || r.dataset.title.includes(q)) ? '' : 'none'; });
};
window.filterYearbooks = function (q) {
  q = q.toLowerCase().trim();
  document.querySelectorAll('#ybLibrary .ybw-lib-row').forEach(r => {
    const show = (!q || r.dataset.title.includes(q));
    r.style.display = show ? '' : 'none';
    if (!show) { const c = r.querySelector('.ybw-lib-check'); if (c) c.checked = false; }
  });
  ybUpdateBulk();
};

// ─── Published Yearbooks bulk delete ──────────────────────────────────────────
const BULK_DESTROY_URL = () => window.__META('yb-bulk-destroy-url') || '/yearbook-bulk-destroy';

function ybVisibleChecks() {
  return Array.from(document.querySelectorAll('#ybLibrary .ybw-lib-check'))
    .filter(c => (c.closest('.ybw-lib-row')?.style.display !== 'none'));
}

window.ybUpdateBulk = function () {
  const boxes   = ybVisibleChecks();
  const checked = boxes.filter(c => c.checked);
  const btn     = document.getElementById('ybBulkDelBtn');
  const count   = document.getElementById('ybSelCount');
  const all     = document.getElementById('ybSelectAll');
  if (btn) { btn.disabled = checked.length === 0; btn.style.opacity = checked.length ? '1' : '.55'; }
  if (count) count.textContent = checked.length ? `${checked.length} selected` : '';
  if (all)  all.checked = boxes.length > 0 && checked.length === boxes.length;
};

window.ybToggleAll = function (cb) {
  ybVisibleChecks().forEach(c => { c.checked = cb.checked; });
  ybUpdateBulk();
};

window.ybBulkDelete = async function () {
  const ids = ybVisibleChecks().filter(c => c.checked).map(c => c.value);
  if (!ids.length) return;
  if (!confirm(`Delete ${ids.length} selected yearbook${ids.length === 1 ? '' : 's'}? This cannot be undone.`)) return;

  const btn = document.getElementById('ybBulkDelBtn');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Deleting…'; }

  try {
    const res  = await fetch(BULK_DESTROY_URL(), {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' },
      body:    JSON.stringify({ ids }),
    });
    const data = await res.json();
    if (data.success) {
      showYbToast(data.message || 'Yearbooks deleted.', 'success');
      setTimeout(() => location.reload(), 600);
    } else {
      showYbToast(data.error || 'Failed to delete.', 'error');
      if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-trash"></i> Delete Selected'; }
    }
  } catch (e) {
    showYbToast('Failed to delete. Please try again.', 'error');
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-trash"></i> Delete Selected'; }
  }
};
window.onFileSelected = function (input) {
  const file = input.files[0]; if (!file) return;
  const selInfo = document.getElementById('uploadSelInfo');
  const fname   = document.getElementById('uploadFileName');
  if (selInfo) selInfo.style.display = 'flex';
  if (fname)   fname.textContent = file.name;
};

document.addEventListener('DOMContentLoaded', () => {
  const zone = document.getElementById('uploadZone');
  if (zone) {
    zone.addEventListener('dragover',  e => { e.preventDefault(); zone.classList.add('drag-over'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
    zone.addEventListener('drop', e => {
      e.preventDefault(); zone.classList.remove('drag-over');
      const fi = document.getElementById('fileInput');
      if (fi && e.dataTransfer.files.length) { fi.files = e.dataTransfer.files; onFileSelected(fi); }
    });
  }
  document.getElementById('libraryModal')?.addEventListener('click', function (e) { if (e.target === this) closeLibrary(); });
  document.getElementById('previewModal')?.addEventListener('click', function (e) { if (e.target === this) closePreviewModal(); });
});

async function loadHonorsPanel() {
  const year      = getSelectedYear();
  const builderEl = document.getElementById('honorsBuilder');
  const loading   = document.getElementById('honorsLoading');

  if (!year) { showYbToast('Please select a batch year first.', 'error'); return; }
  if (loading)  loading.style.display = 'block';
  if (builderEl) builderEl.innerHTML = '';

  try {
    const res  = await fetch(`${PROGRAMME_URL()}?batch_year=${encodeURIComponent(year)}`, {
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF() },
    });
    const data = await res.json();
    if (loading) loading.style.display = 'none';

    const honors      = data.honors       || [];
    const honorPhotos = data.honor_photos || {};

    if (builderEl) {
      builderEl.innerHTML = `
        <div class="ybw-cb-builder">
          ${buildHonorsHTML(honors, honorPhotos)}
          <div class="ybw-cb-save-bar">
            <button class="ybw-btn ybw-btn-primary" onclick="saveHonors()">
              <i class="fa fa-floppy-disk"></i> Save Honor Students
            </button>
          </div>
        </div>`;
    }
  } catch (e) {
    if (loading) loading.style.display = 'none';
    showYbToast('Failed to load honor students. Please try again.', 'error');
  }
}

window.saveHonors = async function () {
  const year = getSelectedYear();
  if (!year) { showYbToast('Please select a batch year first.', 'error'); return; }

  const honors = [];
  for (let i = 0; i < 10; i++) {
    if (document.getElementById(`honor-name-${i}`) === null) break;
    honors.push({
      name:    document.getElementById(`honor-name-${i}`)?.value    || '',
      title:   document.getElementById(`honor-title-${i}`)?.value   || '',
      message: document.getElementById(`honor-message-${i}`)?.value || '',
    });
  }

  const btn = document.querySelector('[onclick="saveHonors()"]');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving…'; }

  try {
    const res  = await fetch(window.__META('yb-honors-url'), {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() },
      body:    JSON.stringify({ batch_year: year, honors }),
    });
    const data = await res.json();
    if (data.success) showYbToast(data.message || 'Honor students saved.', 'success');
    else              showYbToast(data.error || 'Failed to save.', 'error');
  } catch (e) {
    showYbToast('Failed to save. Please try again.', 'error');
  } finally {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-floppy-disk"></i> Save Honor Students'; }
  }
};

// ─── Sections (per batch; addable; each has its own adviser) ──────────────────
// Internal tab type stays 'advisers' (panel id #advisersPanel) but this manages
// SECTIONS: each section has a strand, an editable name (parallelogram tab) and
// its own adviser. When a specific strand is chosen in Step 1, the strand is
// locked; when "All Strands" is chosen, each section gets a strand dropdown.

window.__YBW_SECTIONS__ = window.__YBW_SECTIONS__ || { rows: 0, strands: [], cache: [] };

const STRAND_CHOICES = ['STEM', 'ABM', 'HUMSS', 'GAS', 'TVL'];

function sectionStrandOptions(selected) {
  const opts = STRAND_CHOICES.map(s =>
    `<option value="${s}" ${s === selected ? 'selected' : ''}>${s}</option>`).join('');
  return opts;
}

// Pulls section names already saved/known so the Step 2 grad cards can autosuggest.
async function populateSectionDatalist(year) {
  const dl = document.getElementById('ybSectionOptions');
  if (!dl || !year) return;
  try {
    const res  = await fetch(`${SECTIONS_GET_URL()}?batch_year=${encodeURIComponent(year)}`, {
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF() },
    });
    const data = await res.json();
    const names = [...new Set((data.sections || []).map(s => s.name).filter(Boolean))];
    dl.innerHTML = names.map(n => `<option value="${esc(n)}">`).join('');
  } catch (e) { /* suggestions are optional */ }
}

async function loadAdvisersPanel() {            // called by selectSection (type 'advisers')
  const year      = getSelectedYear();
  const strand    = getSelectedStrand();        // '' = All Strands
  const builderEl = document.getElementById('advisersBuilder');
  const loading   = document.getElementById('advisersLoading');

  if (!year) { showYbToast('Please select a batch year first.', 'error'); return; }
  if (loading)  loading.style.display = 'block';
  if (builderEl) builderEl.innerHTML = '';

  await loadMasterSections();
  try {
    let url = `${SECTIONS_GET_URL()}?batch_year=${encodeURIComponent(year)}`;
    if (strand) url += `&strand=${encodeURIComponent(strand)}`;
    const res  = await fetch(url, { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF() } });
    const data = await res.json();
    if (loading) loading.style.display = 'none';

    window.__YBW_SECTIONS__.strands = data.strands || [];
    let sections = data.sections || [];
    // When a specific strand is chosen, show only that strand's sections.
    if (strand) sections = sections.filter(s => s.strand === strand);

    window.__YBW_SECTIONS__.rows = 0;
    const lockNote = strand
      ? `Building <strong>${esc(strand)}</strong> only — sections are added under ${esc(strand)}, and the tab shows the section name only.`
      : `Building <strong>All Strands</strong> — pick a strand per section; the tab shows <strong>STRAND-SECTION</strong>.`;

    if (builderEl) {
      builderEl.innerHTML = `
        <div class="ybw-cb-builder">
          <div class="ybw-honors-hint">
            Pick a section and set its adviser. Section names come from
            <strong>Settings &rarr; Sections</strong>; add new ones there if a section is missing.
            The section name shows in the parallelogram tab, and its adviser appears at the end of that
            section's graduate pages. Assign each student to a section in Step 2. ${lockNote}
          </div>
          <div class="ybw-honors-list" id="sectionsList"></div>
          <div style="margin:10px 0;">
            <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="addSection()">
              <i class="fa fa-plus"></i> Add Section
            </button>
          </div>
          <div class="ybw-cb-save-bar">
            <button class="ybw-btn ybw-btn-primary" onclick="saveSections()">
              <i class="fa fa-floppy-disk"></i> Save Sections
            </button>
          </div>
        </div>`;
    }

    const listEl = document.getElementById('sectionsList');
    if (listEl) {
      if (!sections.length) {
        // Seed one empty row to start
        listEl.insertAdjacentHTML('beforeend', buildSectionHTML({}, window.__YBW_SECTIONS__.rows++, strand));
      } else {
        sections.forEach(s => {
          listEl.insertAdjacentHTML('beforeend', buildSectionHTML(s, window.__YBW_SECTIONS__.rows++, strand));
        });
      }
    }
  } catch (e) {
    if (loading) loading.style.display = 'none';
    showYbToast('Failed to load sections. Please try again.', 'error');
  }
}

function buildSectionHTML(s, i, lockedStrand) {
  const url      = s.photo || '';
  const classUrl = s.class_photo || '';
  const strand   = lockedStrand || s.strand || (window.__YBW_SECTIONS__.strands[0] || 'STEM');
  const name     = s.name || '';

  // When a specific strand is chosen in Step 1, the strand is implicit — show the
  // section dropdown only (kept in a hidden input). For All Strands, show a strand
  // dropdown that repopulates the section choices when changed.
  const strandField = lockedStrand
    ? `<input type="hidden" id="section-strand-${i}" value="${esc(lockedStrand)}">`
    : `<div style="flex:0 0 130px;"><select class="ybw-honor-input" id="section-strand-${i}" onchange="onSectionStrandChange(${i})">${sectionStrandOptions(strand)}</select></div>`;

  const photo = `
    <div class="ybw-honor-photo-wrap ${url ? 'has-photo' : ''}" id="sectionPhotoWrap${i}"
         onclick="document.getElementById('sectionPhotoInput${i}').click()" title="Upload adviser photo">
      ${url ? `<img src="${url}" alt="Adviser">` : `<div class="ybw-honor-photo-empty"><i class="fa fa-camera"></i><span>Adviser</span></div>`}
      <div class="ybw-honor-photo-overlay"><i class="fa fa-camera"></i></div>
      <input type="file" accept="image/*" id="sectionPhotoInput${i}"
             style="display:none" onchange="onSectionPhotoSelected(this, ${i})">
    </div>
    <div class="ybw-honor-photo-status" id="sectionPhotoStatus${i}" style="color:${url ? '#16a34a' : 'var(--muted)'};">${url ? '✓' : ''}</div>`;

  // Wide class group photo box (renders on the full class page after this section's graduates)
  const classPhotoBox = `
    <div class="ybw-honor-field-row" style="align-items:center;gap:12px;margin-top:10px;">
      <div class="ybw-honor-photo-wrap ${classUrl ? 'has-photo' : ''}" id="sectionClassPhotoWrap${i}"
           onclick="document.getElementById('sectionClassPhotoInput${i}').click()"
           title="Upload class group photo"
           style="width:160px;height:104px;flex:0 0 auto;border-radius:8px;">
        ${classUrl
          ? `<img src="${esc(classUrl)}" alt="Class photo" style="width:100%;height:100%;object-fit:cover;">`
          : `<div class="ybw-honor-photo-empty"><i class="fa fa-users"></i><span>Class Group Photo</span></div>`}
        <div class="ybw-honor-photo-overlay"><i class="fa fa-camera"></i></div>
        <input type="file" accept="image/*" id="sectionClassPhotoInput${i}"
               style="display:none" onchange="onSectionClassPhotoSelected(this, ${i})">
      </div>
      <span style="font-size:12px;color:var(--muted);line-height:1.45;">
        <strong style="color:var(--text);">Class group photo</strong> — the whole section&rsquo;s posed photo.
        Shows on its own page right after this section&rsquo;s graduates, like the &ldquo;The Class of YYYY&rdquo; page.
        Save the section first, then upload.
        <span id="sectionClassPhotoStatus${i}" style="color:${classUrl ? '#16a34a' : 'var(--muted)'};font-weight:700;"> ${classUrl ? '✓ Uploaded' : ''}</span>
      </span>
    </div>`;

  return `
    <div class="ybw-honor-row" id="sectionRow${i}" data-row="${i}">
      <div class="ybw-honor-photo-col">${photo}</div>
      <div class="ybw-honor-fields">
        <div class="ybw-honor-field-row">
          ${strandField}
          <select class="ybw-honor-input" id="section-name-${i}">${sectionOptionsFor(strand, name)}</select>
          <button class="ybw-btn ybw-btn-sm ybw-btn-danger" onclick="removeSection(${i})" title="Remove section">
            <i class="fa fa-trash"></i>
          </button>
        </div>
        <div class="ybw-honor-field-row">
          <input class="ybw-honor-input" id="section-adviser-name-${i}"  value="${esc(s.adviser_name  || '')}" placeholder="Adviser full name">
          <input class="ybw-honor-input" id="section-adviser-title-${i}" value="${esc(s.adviser_title || 'Class Adviser')}" placeholder="Title / position">
        </div>
        <textarea class="ybw-honor-message" id="section-adviser-message-${i}" placeholder="Adviser's message…">${esc(s.adviser_message || '')}</textarea>
        ${classPhotoBox}
      </div>
    </div>`;
}

window.addSection = function () {
  const listEl = document.getElementById('sectionsList');
  if (!listEl) return;
  const strand = getSelectedStrand(); // lock when specific
  listEl.insertAdjacentHTML('beforeend',
    buildSectionHTML({}, window.__YBW_SECTIONS__.rows++, strand));
};

window.removeSection = function (i) {
  const row = document.getElementById(`sectionRow${i}`);
  if (row) row.remove();
};

// When the strand of a section row changes (All Strands mode), refill its section dropdown.
window.onSectionStrandChange = function (i) {
  const strand = document.getElementById(`section-strand-${i}`)?.value || '';
  const sel    = document.getElementById(`section-name-${i}`);
  if (sel) sel.innerHTML = sectionOptionsFor(strand, '');
};

function collectSections() {
  const sections = [];
  document.querySelectorAll('#sectionsList .ybw-honor-row').forEach(row => {
    const i = row.dataset.row;
    const strand = document.getElementById(`section-strand-${i}`)?.value || '';
    const name   = document.getElementById(`section-name-${i}`)?.value?.trim() || '';
    if (!strand || !name) return; // skip incomplete rows
    sections.push({
      strand,
      name,
      adviser_name:    document.getElementById(`section-adviser-name-${i}`)?.value    || '',
      adviser_title:   document.getElementById(`section-adviser-title-${i}`)?.value   || '',
      adviser_message: document.getElementById(`section-adviser-message-${i}`)?.value || '',
    });
  });
  return sections;
}

window.saveSections = async function () {
  const year = getSelectedYear();
  if (!year) { showYbToast('Please select a batch year first.', 'error'); return; }

  const sections = collectSections();
  const scope    = getSelectedStrand(); // only replace this strand's sections when set

  const btn = document.querySelector('[onclick="saveSections()"]');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving…'; }

  try {
    const res  = await fetch(SECTIONS_SAVE_URL(), {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' },
      body:    JSON.stringify({ batch_year: year, scope_strand: scope, sections }),
    });
    const data = await res.json();
    if (data.success) {
      showYbToast(data.message || 'Sections saved.', 'success');
      populateSectionDatalist(year);
    } else {
      showYbToast(data.error || 'Failed to save.', 'error');
    }
  } catch (e) {
    showYbToast('Failed to save. Please try again.', 'error');
  } finally {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-floppy-disk"></i> Save Sections'; }
  }
};

window.onSectionPhotoSelected = async function (input, i) {
  const file = input.files[0];
  if (!file) return;
  const year   = getSelectedYear();
  const strand = document.getElementById(`section-strand-${i}`)?.value || '';
  const name   = document.getElementById(`section-name-${i}`)?.value?.trim() || '';
  if (!year)   { showYbToast('Please select a batch year first.', 'error'); input.value = ''; return; }
  if (!strand || !name) {
    showYbToast('Enter the strand and section name, then click "Save Sections" before uploading the photo.', 'error');
    input.value = ''; return;
  }

  const statusEl = document.getElementById(`sectionPhotoStatus${i}`);
  const wrapEl   = document.getElementById(`sectionPhotoWrap${i}`);
  if (statusEl) { statusEl.textContent = 'Uploading…'; statusEl.style.color = 'var(--muted)'; }

  const fd = new FormData();
  fd.append('batch_year', year);
  fd.append('strand', strand);
  fd.append('name', name);
  fd.append('photo', file);

  try {
    const res  = await fetch(SECTION_PHOTO_URL(), { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' }, body: fd });
    const data = await res.json();
    if (data.success) {
      if (statusEl) { statusEl.textContent = '✓'; statusEl.style.color = '#16a34a'; }
      if (wrapEl && data.url) {
        wrapEl.classList.add('has-photo');
        const existing = wrapEl.querySelector('img, .ybw-honor-photo-empty');
        if (existing) existing.remove();
        const img = document.createElement('img');
        img.src = data.url;
        img.alt = `Adviser ${name}`;
        wrapEl.insertBefore(img, wrapEl.querySelector('.ybw-honor-photo-overlay'));
      }
      showYbToast(data.message, 'success');
    } else {
      if (statusEl) { statusEl.textContent = 'Upload failed.'; statusEl.style.color = '#9b1c1c'; }
      showYbToast(data.message || 'Upload failed.', 'error');
    }
  } catch (e) {
    if (statusEl) { statusEl.textContent = 'Upload failed.'; statusEl.style.color = '#9b1c1c'; }
    showYbToast('Upload failed. Please try again.', 'error');
  }
  input.value = '';
};

window.onSectionClassPhotoSelected = async function (input, i) {
  const file = input.files[0];
  if (!file) return;
  const year   = getSelectedYear();
  const strand = document.getElementById(`section-strand-${i}`)?.value || '';
  const name   = document.getElementById(`section-name-${i}`)?.value?.trim() || '';
  if (!year)   { showYbToast('Please select a batch year first.', 'error'); input.value = ''; return; }
  if (!strand || !name) {
    showYbToast('Enter the strand and section name, then click "Save Sections" before uploading the class photo.', 'error');
    input.value = ''; return;
  }

  const statusEl = document.getElementById(`sectionClassPhotoStatus${i}`);
  const wrapEl   = document.getElementById(`sectionClassPhotoWrap${i}`);
  if (statusEl) { statusEl.textContent = ' Uploading…'; statusEl.style.color = 'var(--muted)'; }

  const fd = new FormData();
  fd.append('batch_year', year);
  fd.append('strand', strand);
  fd.append('name', name);
  fd.append('photo', file);

  try {
    const res  = await fetch(SECTION_CLASS_PHOTO_URL(), { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' }, body: fd });
    const data = await res.json();
    if (data.success) {
      if (statusEl) { statusEl.textContent = ' ✓ Uploaded'; statusEl.style.color = '#16a34a'; }
      if (wrapEl && data.url) {
        wrapEl.classList.add('has-photo');
        const existing = wrapEl.querySelector('img, .ybw-honor-photo-empty');
        if (existing) existing.remove();
        const img = document.createElement('img');
        img.src = data.url;
        img.alt = `Class photo ${name}`;
        img.style.cssText = 'width:100%;height:100%;object-fit:cover;';
        wrapEl.insertBefore(img, wrapEl.querySelector('.ybw-honor-photo-overlay'));
      }
      showYbToast(data.message, 'success');
    } else {
      if (statusEl) { statusEl.textContent = ' Upload failed.'; statusEl.style.color = '#9b1c1c'; }
      showYbToast(data.message || 'Upload failed.', 'error');
    }
  } catch (e) {
    if (statusEl) { statusEl.textContent = ' Upload failed.'; statusEl.style.color = '#9b1c1c'; }
    showYbToast('Upload failed. Please try again.', 'error');
  }
  input.value = '';
};

async function loadWordsHeartPanel() {
  const panel = document.getElementById('wordsHeartPanel');
  if (!panel) return;
  panel.innerHTML =
    '<div class="ybw-comm-section-title"><i class="fa fa-heart"></i> Words From The Heart (add the graduates\u2019 messages one by one \u2014 each appears inside the decorative border frame after the last section\u2019s class photo)</div>' +
    '<div class="ybw-honors-hint">Add each message photo individually. They appear in the order you add them, inside the <strong>Words From The Heart</strong> border. Select the batch year in Step 1 first.</div>' +
    '<div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-top:14px;">' +
      '<input type="file" id="wordsHeartInput" accept="image/*" style="display:none" onchange="onWordsHeartSelected(this)">' +
      '<button class="ybw-btn ybw-btn-outline" onclick="document.getElementById(\'wordsHeartInput\').click()"><i class="fa fa-plus"></i> Add Message Photo</button>' +
      '<button class="ybw-btn ybw-btn-primary" onclick="saveWordsHeart()"><i class="fa fa-floppy-disk"></i> Save</button>' +
      '<span id="wordsHeartStatus" style="font-size:12px;color:var(--muted);"></span>' +
    '</div>' +
    '<div id="wordsHeartList" class="ybw-grads-grid" style="margin-top:16px;"></div>';
  await renderWordsHeartList();
}

async function renderWordsHeartList() {
  const year = getSelectedYear();
  const list = document.getElementById('wordsHeartList');
  if (!list) return;
  if (!year) { list.innerHTML = '<div style="font-size:12.5px;color:var(--muted);">Select a batch year in Step 1 to manage messages.</div>'; return; }
  try {
    const res  = await fetch(WORDS_HEART_LIST_URL() + '?batch_year=' + encodeURIComponent(year), { headers: { 'Accept': 'application/json' } });
    const data = await res.json();
    const photos = (data && data.photos) || [];
    if (!photos.length) { list.innerHTML = '<div style="font-size:12.5px;color:var(--muted);">No messages added yet.</div>'; return; }
    list.innerHTML = photos.map(function (p) {
      return '<div style="position:relative;border:1px solid var(--border);border-radius:10px;overflow:hidden;">' +
        '<img src="' + p.url + '" alt="Message ' + p.index + '" style="width:100%;height:170px;object-fit:cover;display:block;">' +
        '<button class="ybw-btn ybw-btn-danger ybw-btn-sm" onclick="deleteWordsHeartPhoto(' + p.index + ')" style="position:absolute;top:6px;right:6px;padding:4px 8px;"><i class="fa fa-trash"></i></button>' +
        '</div>';
    }).join('');
  } catch (e) {
    list.innerHTML = '<div style="font-size:12.5px;color:#9b1c1c;">Failed to load messages.</div>';
  }
}

window.onWordsHeartSelected = async function (input) {
  const file = input.files[0];
  if (!file) return;
  const year = getSelectedYear();
  if (!year) { showYbToast('Please select a batch year first.', 'error'); input.value = ''; return; }

  const statusEl = document.getElementById('wordsHeartStatus');
  if (statusEl) { statusEl.textContent = 'Uploading\u2026'; statusEl.style.color = 'var(--muted)'; }

  const fd = new FormData();
  fd.append('batch_year', year);
  fd.append('photo', file);

  try {
    const res  = await fetch(WORDS_HEART_URL(), { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' }, body: fd });
    const data = await res.json();
    if (data.success) {
      if (statusEl) statusEl.textContent = '';
      showYbToast(data.message || 'Message added.', 'success');
      await renderWordsHeartList();
    } else {
      if (statusEl) { statusEl.textContent = 'Upload failed.'; statusEl.style.color = '#9b1c1c'; }
      showYbToast(data.message || 'Upload failed.', 'error');
    }
  } catch (e) {
    if (statusEl) { statusEl.textContent = 'Upload failed.'; statusEl.style.color = '#9b1c1c'; }
    showYbToast('Upload failed. Please try again.', 'error');
  }
  input.value = '';
};

window.deleteWordsHeartPhoto = async function (index) {
  const year = getSelectedYear();
  if (!year) return;
  try {
    const res  = await fetch(WORDS_HEART_DELETE_URL(), {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' },
      body:    JSON.stringify({ batch_year: year, index: index }),
    });
    const data = await res.json();
    if (data.success) { showYbToast(data.message || 'Message removed.', 'success'); await renderWordsHeartList(); }
    else              showYbToast(data.message || 'Failed to remove.', 'error');
  } catch (e) {
    showYbToast('Failed to remove. Please try again.', 'error');
  }
};

window.saveWordsHeart = async function () {
  const year = getSelectedYear();
  if (!year) { showYbToast('Please select a batch year first.', 'error'); return; }

  const btn = document.querySelector('[onclick="saveWordsHeart()"]');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving\u2026'; }

  await renderWordsHeartList();

  const list  = document.getElementById('wordsHeartList');
  const count = list ? list.querySelectorAll('img').length : 0;
  if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-floppy-disk"></i> Save'; }

  if (count) showYbToast(count + ' message' + (count === 1 ? '' : 's') + ' saved \u2014 they will appear in the yearbook PDF.', 'success');
  else       showYbToast('No messages added yet. Add at least one message photo.', 'error');
};

async function loadPlacesPanel() {
  const panel = document.getElementById('placesPanel');
  if (!panel) return;
  panel.innerHTML =
    '<div class="ybw-comm-section-title"><i class="fa fa-image"></i> Places to Remember (campus photos shown on the right side of the Memories page)</div>' +
    '<div class="ybw-honors-hint">Add each campus photo one by one. They stack on the right side of the Memories page, in the order you add them. Select the batch year in Step 1 first.</div>' +
    '<div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-top:14px;">' +
      '<input type="file" id="placesInput" accept="image/*" style="display:none" onchange="onPlacesSelected(this)">' +
      '<button class="ybw-btn ybw-btn-outline" onclick="document.getElementById(\'placesInput\').click()"><i class="fa fa-plus"></i> Add Place Photo</button>' +
      '<span id="placesStatus" style="font-size:12px;color:var(--muted);"></span>' +
    '</div>' +
    '<div id="placesList" class="ybw-grads-grid" style="margin-top:16px;"></div>';
  await renderPlacesList();
}

async function renderPlacesList() {
  const year = getSelectedYear();
  const list = document.getElementById('placesList');
  if (!list) return;
  if (!year) { list.innerHTML = '<div style="font-size:12.5px;color:var(--muted);">Select a batch year in Step 1 to manage places.</div>'; return; }
  try {
    const res  = await fetch(PLACES_LIST_URL() + '?batch_year=' + encodeURIComponent(year), { headers: { 'Accept': 'application/json' } });
    const data = await res.json();
    const photos = (data && data.photos) || [];
    if (!photos.length) { list.innerHTML = '<div style="font-size:12.5px;color:var(--muted);">No places added yet.</div>'; return; }
    list.innerHTML = photos.map(function (p) {
      return '<div style="position:relative;border:1px solid var(--border);border-radius:10px;overflow:hidden;">' +
        '<img src="' + p.url + '" alt="Place ' + p.index + '" style="width:100%;height:150px;object-fit:cover;display:block;">' +
        '<button class="ybw-btn ybw-btn-danger ybw-btn-sm" onclick="deletePlacesPhoto(' + p.index + ')" style="position:absolute;top:6px;right:6px;padding:4px 8px;"><i class="fa fa-trash"></i></button>' +
        '</div>';
    }).join('');
  } catch (e) {
    list.innerHTML = '<div style="font-size:12.5px;color:#9b1c1c;">Failed to load places.</div>';
  }
}

window.onPlacesSelected = async function (input) {
  const file = input.files[0];
  if (!file) return;
  const year = getSelectedYear();
  if (!year) { showYbToast('Please select a batch year first.', 'error'); input.value = ''; return; }

  const statusEl = document.getElementById('placesStatus');
  if (statusEl) { statusEl.textContent = 'Uploading\u2026'; statusEl.style.color = 'var(--muted)'; }

  const fd = new FormData();
  fd.append('batch_year', year);
  fd.append('photo', file);

  try {
    const res  = await fetch(PLACES_URL(), { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' }, body: fd });
    const data = await res.json();
    if (data.success) {
      if (statusEl) statusEl.textContent = '';
      showYbToast(data.message || 'Place added.', 'success');
      await renderPlacesList();
    } else {
      if (statusEl) { statusEl.textContent = 'Upload failed.'; statusEl.style.color = '#9b1c1c'; }
      showYbToast(data.message || 'Upload failed.', 'error');
    }
  } catch (e) {
    if (statusEl) { statusEl.textContent = 'Upload failed.'; statusEl.style.color = '#9b1c1c'; }
    showYbToast('Upload failed. Please try again.', 'error');
  }
  input.value = '';
};

window.deletePlacesPhoto = async function (index) {
  const year = getSelectedYear();
  if (!year) return;
  try {
    const res  = await fetch(PLACES_DELETE_URL(), {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' },
      body:    JSON.stringify({ batch_year: year, index: index }),
    });
    const data = await res.json();
    if (data.success) { showYbToast(data.message || 'Place removed.', 'success'); await renderPlacesList(); }
    else              showYbToast(data.message || 'Failed to remove.', 'error');
  } catch (e) {
    showYbToast('Failed to remove. Please try again.', 'error');
  }
};

// ─── Staff Page (poem, individual staff, moderators) ──────────────────────────

window.__YBW_STAFF__ = window.__YBW_STAFF__ || { rows: 0 };

async function loadStaffPanel() {
  const panel = document.getElementById('staffPanel');
  if (!panel) return;
  panel.innerHTML =
    '<div class="ybw-comm-section-title"><i class="fa fa-users"></i> Staff Page (poem, staff photos &amp; moderators for the Handumanan Staff page)</div>' +
    '<div class="ybw-honors-hint">Add each staff member with a name and photo, edit the poem text, and set the two moderators with their combined photo. Select the batch year in Step 1 first.</div>' +
    '<div class="ybw-field" style="margin-top:14px;">' +
      '<label class="ybw-label">Poem / &ldquo;Thanks To You&rdquo; Text</label>' +
      '<textarea id="staffPoemInput" class="ybw-content-textarea" style="min-height:160px;" placeholder="Enter the poem shown beside the staff photos..."></textarea>' +
    '</div>' +
    '<div id="staffList" class="ybw-grads-grid" style="margin-top:16px;"></div>' +
    '<div style="margin-top:10px;">' +
      '<button class="ybw-btn ybw-btn-outline" onclick="addStaffRow()"><i class="fa fa-plus"></i> Add Staff Member</button>' +
    '</div>' +
    '<div class="ybw-comm-section-title" style="margin-top:24px;"><i class="fa fa-user-group"></i> Handumanan Moderators</div>' +
    '<div class="ybw-field-row">' +
      '<div class="ybw-field"><label class="ybw-label">Moderator 1 Name</label>' +
        '<input type="text" id="staffMod1Input" class="ybw-select" placeholder="e.g. Romeo M. Valdez"></div>' +
      '<div class="ybw-field"><label class="ybw-label">Moderator 2 Name</label>' +
        '<input type="text" id="staffMod2Input" class="ybw-select" placeholder="e.g. Maida Kristine M. Basa\u00f1es"></div>' +
      '<div class="ybw-field"><label class="ybw-label">Label</label>' +
        '<input type="text" id="staffModLabelInput" class="ybw-select" placeholder="Handumanan Moderators"></div>' +
    '</div>' +
    '<div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-top:10px;">' +
      '<input type="file" id="staffModPhotoInput" accept="image/*" style="display:none" onchange="onModeratorsPhotoSelected(this)">' +
      '<button class="ybw-btn ybw-btn-outline" onclick="document.getElementById(\'staffModPhotoInput\').click()"><i class="fa fa-camera"></i> Upload Moderators Photo</button>' +
      '<span id="staffModPhotoStatus" style="font-size:12px;color:var(--muted);"></span>' +
    '</div>' +
    '<div id="staffModPhotoPreviewWrap" style="margin-top:12px;display:none;">' +
      '<img id="staffModPhotoPreview" src="" alt="Moderators" style="max-width:220px;width:100%;border:1px solid var(--border);border-radius:10px;display:block;">' +
    '</div>' +
    '<div style="margin-top:20px;">' +
      '<button class="ybw-btn ybw-btn-primary" onclick="saveStaffPage()"><i class="fa fa-floppy-disk"></i> Save Staff Page</button>' +
    '</div>';

  const year = getSelectedYear();
  if (!year) {
    const list = document.getElementById('staffList');
    if (list) list.innerHTML = '<div style="font-size:12.5px;color:var(--muted);">Select a batch year in Step 1 to manage the staff page.</div>';
    return;
  }

  try {
    const res  = await fetch(STAFF_GET_URL() + '?batch_year=' + encodeURIComponent(year), { headers: { 'Accept': 'application/json' } });
    const data = await res.json();

    const poemEl  = document.getElementById('staffPoemInput');
    const mod1El  = document.getElementById('staffMod1Input');
    const mod2El  = document.getElementById('staffMod2Input');
    const labelEl = document.getElementById('staffModLabelInput');
    if (poemEl)  poemEl.value  = data.poem_text       || '';
    if (mod1El)  mod1El.value  = data.moderator1_name || '';
    if (mod2El)  mod2El.value  = data.moderator2_name || '';
    if (labelEl) labelEl.value = data.moderator_label || 'Handumanan Moderators';

    if (data.moderators_photo) {
      const wrap = document.getElementById('staffModPhotoPreviewWrap');
      const img  = document.getElementById('staffModPhotoPreview');
      if (wrap && img) { img.src = data.moderators_photo; wrap.style.display = 'block'; }
    }

    window.__YBW_STAFF__.rows = 0;
    const list = document.getElementById('staffList');
    if (list) list.innerHTML = '';
    const staff = data.staff || [];
    if (staff.length) staff.forEach(s => addStaffRow(s.name, s.photo));
    else               addStaffRow();
  } catch (e) {
    showYbToast('Failed to load staff page.', 'error');
  }
}

window.addStaffRow = function (name, photoUrl) {
  name     = name     || '';
  photoUrl = photoUrl || '';
  const list = document.getElementById('staffList');
  if (!list) return;
  const idx = window.__YBW_STAFF__.rows++;
  const row = document.createElement('div');
  row.className = 'ybw-staff-row';
  row.dataset.idx = idx;
  row.style.cssText = 'position:relative;border:1px solid var(--border);border-radius:10px;padding:10px;display:flex;gap:10px;align-items:center;';
  row.innerHTML =
    '<div class="ybw-staff-photo-wrap" onclick="document.getElementById(\'staffPhotoInput_' + idx + '\').click()" ' +
      'style="width:64px;height:64px;flex:0 0 auto;border-radius:8px;overflow:hidden;background:var(--surface2);display:flex;align-items:center;justify-content:center;cursor:pointer;">' +
      '<i id="staffPhotoIcon_' + idx + '" class="fa fa-camera" style="color:var(--muted);' + (photoUrl ? 'display:none;' : '') + '"></i>' +
      '<img id="staffPhotoImg_' + idx + '" src="' + photoUrl + '" style="width:100%;height:100%;object-fit:cover;' + (photoUrl ? 'display:block;' : 'display:none;') + '">' +
    '</div>' +
    '<input type="file" id="staffPhotoInput_' + idx + '" accept="image/*" style="display:none" onchange="onStaffPhotoSelected(this, ' + idx + ')">' +
    '<input type="text" class="ybw-select staff-name-input" data-idx="' + idx + '" value="' + esc(name) + '" placeholder="Staff member name" style="flex:1;">' +
    '<button class="ybw-btn ybw-btn-danger ybw-btn-sm" onclick="removeStaffRow(' + idx + ')" title="Remove"><i class="fa fa-trash"></i></button>';
  list.appendChild(row);
};

window.removeStaffRow = function (idx) {
  document.querySelector('.ybw-staff-row[data-idx="' + idx + '"]')?.remove();
};

window.onStaffPhotoSelected = async function (input, idx) {
  const file = input.files[0];
  if (!file) return;
  const year = getSelectedYear();
  const nameInput = document.querySelector('.staff-name-input[data-idx="' + idx + '"]');
  const name = nameInput ? nameInput.value.trim() : '';
  if (!year) { showYbToast('Please select a batch year first.', 'error'); input.value = ''; return; }
  if (!name) { showYbToast('Enter the staff member\u2019s name before uploading a photo.', 'error'); input.value = ''; return; }

  const fd = new FormData();
  fd.append('batch_year', year);
  fd.append('name', name);
  fd.append('photo', file);

  try {
    const res  = await fetch(STAFF_PHOTO_URL(), { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' }, body: fd });
    const data = await res.json();
    if (data.success) {
      const img  = document.getElementById('staffPhotoImg_' + idx);
      const icon = document.getElementById('staffPhotoIcon_' + idx);
      if (img)  { img.src = data.url; img.style.display = 'block'; }
      if (icon) icon.style.display = 'none';
      showYbToast(data.message || 'Photo uploaded.', 'success');
    } else {
      showYbToast(data.message || 'Upload failed.', 'error');
    }
  } catch (e) {
    showYbToast('Upload failed. Please try again.', 'error');
  }
  input.value = '';
};

window.onModeratorsPhotoSelected = async function (input) {
  const file = input.files[0];
  if (!file) return;
  const year = getSelectedYear();
  if (!year) { showYbToast('Please select a batch year first.', 'error'); input.value = ''; return; }

  const status = document.getElementById('staffModPhotoStatus');
  if (status) { status.textContent = 'Uploading\u2026'; status.style.color = 'var(--muted)'; }

  const fd = new FormData();
  fd.append('batch_year', year);
  fd.append('photo', file);

  try {
    const res  = await fetch(STAFF_MODERATORS_PHOTO_URL(), { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' }, body: fd });
    const data = await res.json();
    if (data.success) {
      if (status) status.textContent = '';
      const wrap = document.getElementById('staffModPhotoPreviewWrap');
      const img  = document.getElementById('staffModPhotoPreview');
      if (wrap && img) { img.src = data.url; wrap.style.display = 'block'; }
      showYbToast(data.message || 'Moderators photo updated.', 'success');
    } else {
      if (status) { status.textContent = 'Upload failed.'; status.style.color = '#9b1c1c'; }
      showYbToast(data.message || 'Upload failed.', 'error');
    }
  } catch (e) {
    if (status) { status.textContent = 'Upload failed.'; status.style.color = '#9b1c1c'; }
    showYbToast('Upload failed. Please try again.', 'error');
  }
  input.value = '';
};

window.saveStaffPage = async function () {
  const year = getSelectedYear();
  if (!year) { showYbToast('Please select a batch year first.', 'error'); return; }

  const staff = Array.from(document.querySelectorAll('.staff-name-input'))
    .map(inp => ({ name: inp.value.trim() }))
    .filter(s => s.name !== '');

  const payload = {
    batch_year:      year,
    staff:           staff,
    poem_text:       document.getElementById('staffPoemInput')?.value || '',
    moderator1_name: document.getElementById('staffMod1Input')?.value.trim() || '',
    moderator2_name: document.getElementById('staffMod2Input')?.value.trim() || '',
    moderator_label: document.getElementById('staffModLabelInput')?.value.trim() || 'Handumanan Moderators',
  };

  const btn = document.querySelector('[onclick="saveStaffPage()"]');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving\u2026'; }

  try {
    const res  = await fetch(STAFF_SAVE_URL(), {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' },
      body:    JSON.stringify(payload),
    });
    const data = await res.json();
    if (data.success) showYbToast(data.message || 'Staff page saved.', 'success');
    else              showYbToast(data.message || 'Failed to save.', 'error');
  } catch (e) {
    showYbToast('Failed to save. Please try again.', 'error');
  } finally {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-floppy-disk"></i> Save Staff Page'; }
  }
};

// ─── Verses Page (two side-by-side custom text blocks) ────────────────────────

async function loadVersesPanel() {
  const panel = document.getElementById('versesPanel');
  if (!panel) return;
  panel.innerHTML =
    '<div class="ybw-comm-section-title"><i class="fa fa-music"></i> Verses (two side-by-side text blocks &mdash; each with its own title, placed right after the Staff page)</div>' +
    '<div class="ybw-honors-hint">Type or paste whatever text you want on each side. Select the batch year in Step 1 first.</div>' +
    '<div class="ybw-field-row" style="margin-top:14px;">' +
      '<div class="ybw-field"><label class="ybw-label">Left Title</label>' +
        '<input type="text" id="versesLeftTitleInput" class="ybw-select" placeholder="e.g. One Friend"></div>' +
      '<div class="ybw-field"><label class="ybw-label">Right Title</label>' +
        '<input type="text" id="versesRightTitleInput" class="ybw-select" placeholder="e.g. Go the Distance"></div>' +
    '</div>' +
    '<div class="ybw-field-row" style="margin-top:10px;">' +
      '<div class="ybw-field" style="flex:1 1 50%;"><label class="ybw-label">Left Text</label>' +
        '<textarea id="versesLeftTextInput" class="ybw-content-textarea" style="min-height:220px;" placeholder="Enter the left column text..."></textarea></div>' +
      '<div class="ybw-field" style="flex:1 1 50%;"><label class="ybw-label">Right Text</label>' +
        '<textarea id="versesRightTextInput" class="ybw-content-textarea" style="min-height:220px;" placeholder="Enter the right column text..."></textarea></div>' +
    '</div>' +
    '<div style="margin-top:20px;">' +
      '<button class="ybw-btn ybw-btn-primary" onclick="saveVerses()"><i class="fa fa-floppy-disk"></i> Save Verses</button>' +
    '</div>';

  const year = getSelectedYear();
  if (!year) return;

  try {
    const res  = await fetch(VERSES_GET_URL() + '?batch_year=' + encodeURIComponent(year), { headers: { 'Accept': 'application/json' } });
    const data = await res.json();

    const lt = document.getElementById('versesLeftTitleInput');
    const lx = document.getElementById('versesLeftTextInput');
    const rt = document.getElementById('versesRightTitleInput');
    const rx = document.getElementById('versesRightTextInput');
    if (lt) lt.value = data.left_title  || '';
    if (lx) lx.value = data.left_text   || '';
    if (rt) rt.value = data.right_title || '';
    if (rx) rx.value = data.right_text  || '';
  } catch (e) {
    showYbToast('Failed to load verses.', 'error');
  }
}

window.saveVerses = async function () {
  const year = getSelectedYear();
  if (!year) { showYbToast('Please select a batch year first.', 'error'); return; }

  const payload = {
    batch_year:  year,
    left_title:  document.getElementById('versesLeftTitleInput')?.value.trim()  || '',
    left_text:   document.getElementById('versesLeftTextInput')?.value          || '',
    right_title: document.getElementById('versesRightTitleInput')?.value.trim() || '',
    right_text:  document.getElementById('versesRightTextInput')?.value         || '',
  };

  const btn = document.querySelector('[onclick="saveVerses()"]');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving\u2026'; }

  try {
    const res  = await fetch(VERSES_SAVE_URL(), {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' },
      body:    JSON.stringify(payload),
    });
    const data = await res.json();
    if (data.success) showYbToast(data.message || 'Verses saved.', 'success');
    else              showYbToast(data.message || 'Failed to save.', 'error');
  } catch (e) {
    showYbToast('Failed to save. Please try again.', 'error');
  } finally {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-floppy-disk"></i> Save Verses'; }
  }
};