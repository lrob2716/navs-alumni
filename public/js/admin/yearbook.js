'use strict';

const META = k => document.querySelector(`meta[name="${k}"]`)?.content || '';
const CSRF         = () => META('csrf-token');
const AI_URL       = () => META('ai-chat-url')         || '/admin/ai-chat';
const PREVIEW_URL  = () => META('yb-preview-url')      || '/yearbook/preview';
const GENERATE_URL = () => META('yb-generate-url')     || '/yearbook/generate';
const BULK_URL     = () => META('yb-bulk-photos-url')  || '/yearbook/bulk-photos';
const BATCH_URL    = () => META('yb-alumni-batch-url') || '/yearbook/alumni-for-batch';
const MOTTO_URL    = () => META('yb-save-motto-url')   || '/yearbook/save-motto';

let currentStep    = 1;
let gradCount      = 0;
const bulkPhotos   = {};
const savedContent = {};
let selectedType   = 'foreword';
let ybPreviewData  = null;

const TYPE_LABELS = {
  foreword:        "Foreword / Principal's Message",
  batch_summary:   'Batch Summary',
  dedication:      'Dedication Page',
  class_will:      'Class Will & Testament',
  closing_message: 'Closing / Farewell Message',
};

window.showYbToast = function (msg, type = 'info') {
  document.getElementById('ybToast')?.remove();
  const t = document.createElement('div');
  t.id = 'ybToast';
  const bg = type === 'error' ? '#9b1c1c' : type === 'success' ? '#15803d' : '#1d4ed8';
  const ic = type === 'error' ? 'circle-exclamation' : type === 'success' ? 'circle-check' : 'circle-info';
  t.style.cssText = `position:fixed;bottom:28px;right:28px;z-index:99999;
    padding:12px 20px;border-radius:12px;font-size:13px;font-weight:600;
    font-family:inherit;box-shadow:0 8px 28px rgba(0,0,0,.16);
    display:flex;align-items:center;gap:9px;color:#fff;background:${bg};
    transform:translateY(16px);opacity:0;transition:all .28s ease;`;
  t.innerHTML = `<i class="fa fa-${ic}"></i> ${msg}`;
  document.body.appendChild(t);
  requestAnimationFrame(() => requestAnimationFrame(() => {
    t.style.transform = 'translateY(0)';
    t.style.opacity = '1';
  }));
  setTimeout(() => {
    t.style.opacity = '0';
    t.style.transform = 'translateY(16px)';
    setTimeout(() => t.remove(), 300);
  }, 3800);
};

window.goToStep = function (step) {
  if (step >= 2 && !getSelectedYear()) {
    showYbToast('Please select a batch year first.', 'error');
    return;
  }
  for (let i = 1; i <= 4; i++) {
    const panel = document.getElementById(`step-${i}`);
    if (panel) panel.style.display = (i === step) ? 'block' : 'none';
  }
  document.querySelectorAll('.ybw-step').forEach(el => {
    const s = parseInt(el.dataset.step);
    el.classList.toggle('active', s === step);
    el.classList.toggle('done', s < step);
  });
  currentStep = step;
  if (step === 2) loadGraduatesForStep2();
  if (step === 3) syncAiLabels();
  if (step === 4) syncBuildSummary();
};

function getSelectedYear()   { return document.getElementById('sharedBatchYear')?.value || ''; }
function getSelectedStrand() { return document.getElementById('sharedStrand')?.value    || ''; }
function getSelectedTone()   { return document.getElementById('sharedTone')?.value      || 'formal'; }

window.onBatchYearChange = function (year) {
  const infoBox    = document.getElementById('step1BatchInfo');
  const infoText   = document.getElementById('step1BatchInfoText');
  const uploadBatch = document.getElementById('uploadBatchYear');
  if (uploadBatch) uploadBatch.value = year;
  if (year && infoBox && infoText) {
    infoBox.style.display = 'flex';
    infoText.textContent = `Batch ${year} selected — proceed to upload graduate photos.`;
  } else if (infoBox) {
    infoBox.style.display = 'none';
  }
  Object.keys(bulkPhotos).forEach(k => delete bulkPhotos[k]);
  const grid = document.getElementById('gradGrid');
  if (grid) grid.innerHTML = '';
};

async function loadGraduatesForStep2() {
  const year    = getSelectedYear();
  const strand  = getSelectedStrand();
  const grid    = document.getElementById('gradGrid');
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
        <br><a href="/alumni" style="color:#9b1c1c;font-weight:700;margin-top:10px;display:inline-block;">Go to Alumni Records</a>
      </div>`;
      return;
    }
    const infoBar = document.createElement('div');
    infoBar.style.cssText = 'grid-column:1/-1;display:flex;align-items:center;gap:10px;padding:10px 14px;background:rgba(22,163,74,.07);border:1px solid rgba(22,163,74,.22);border-radius:10px;font-size:13px;color:var(--text);margin-bottom:4px;';
    infoBar.innerHTML = `<i class="fa fa-circle-check" style="color:#16a34a;"></i>
      <strong>${alumni.length} graduates</strong> found for Batch ${year}${strand ? ' · ' + strand : ''}.
      Click any portrait card to upload their photo, then edit the caption below.`;
    grid.appendChild(infoBar);
    alumni.forEach(a => grid.appendChild(buildGradCard(a)));
  } catch (err) {
    if (loading) loading.style.display = 'none';
    grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:40px;color:#9b1c1c;font-size:13px;">
      <i class="fa fa-circle-exclamation"></i> Failed to load graduates. Please try again.
    </div>`;
  }
}

function buildGradCard(alumni) {
  const id    = alumni.id;
  const name  = alumni.name;
  const motto = alumni.motto || '';
  const wrap  = document.createElement('div');
  wrap.className = 'ybw-grad-card';
  wrap.id = `grad-card-${id}`;
  const photoSrc = alumni.photo
    ? `<img src="${alumni.photo}" alt="${name}" style="width:100%;height:100%;object-fit:cover;">`
    : `<div class="ybw-grad-initials">${(name[0] || '?').toUpperCase()}</div>`;
  wrap.innerHTML = `
    <div class="ybw-grad-photo-wrap ${alumni.photo ? 'has-photo' : ''}" id="grad-photo-${id}"
         onclick="document.getElementById('grad-input-${id}').click()" title="Click to upload photo">
      ${photoSrc}
      <div class="ybw-grad-upload-overlay">
        <i class="fa fa-camera" style="font-size:20px;"></i>
        <span>Upload Photo</span>
      </div>
      <input type="file" accept="image/*" class="ybw-grad-photo-input"
             id="grad-input-${id}" onchange="handleGradPhoto(${id}, this)">
    </div>
    <div class="ybw-grad-name">${name}</div>
    <textarea class="ybw-grad-caption" id="grad-caption-${id}"
              placeholder="Add quote or caption…"
              onblur="saveMotto(${id}, this.value)">${motto}</textarea>
    <div class="ybw-grad-status" id="grad-status-${id}">
      ${alumni.photo ? 'Photo uploaded' : 'No photo yet'}
    </div>`;
  return wrap;
}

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
  if (!year)                            { showYbToast('No batch year selected.', 'error'); return; }
  if (!Object.keys(bulkPhotos).length)  { showYbToast('No photos to save.', 'error'); return; }
  saveBtn.disabled  = true;
  saveBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving…';
  const fd = new FormData();
  fd.append('batch_year', year);
  Object.entries(bulkPhotos).forEach(([id, file]) => fd.append(`photos[${id}]`, file));
  try {
    const res  = await fetch(BULK_URL(), {
      method:  'POST',
      headers: { 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' },
      body:    fd,
    });
    const data = await res.json();
    if (result) {
      result.style.cssText = 'margin-top:12px;';
      result.innerHTML = `<div style="padding:16px;border-radius:12px;font-size:13px;
        background:rgba(22,163,74,.08);border:1px solid rgba(22,163,74,.25);color:#15803d;
        display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
        <span><i class="fa fa-circle-check"></i> <strong>${data.message}</strong><br>
          <span style="font-size:12px;opacity:.85;">Photos saved. You can add more or go ahead and generate the yearbook.</span>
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

window.saveMotto = async function (alumniId, motto) {
  try {
    await fetch(MOTTO_URL(), {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF(), 'Accept': 'application/json' },
      body:    JSON.stringify({ alumni_id: alumniId, motto }),
    });
  } catch (e) { console.error('Motto save error:', e); }
};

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
  const ta      = document.getElementById('contentTextarea');
  const wrap    = document.getElementById('contentEditorWrap');
  const label   = document.getElementById('contentEditorLabel');
  const savedEl = document.getElementById('contentSaved');
  if (savedContent[selectedType]) {
    if (ta)      ta.value = savedContent[selectedType];
    if (wrap)    wrap.style.display = 'block';
    if (savedEl) savedEl.style.display = 'flex';
  } else {
    if (ta)      ta.value = '';
    if (wrap)    wrap.style.display = 'none';
    if (savedEl) savedEl.style.display = 'none';
  }
  if (label) label.textContent = TYPE_LABELS[selectedType] || selectedType;
};

window.generateSection = async function () {
  const year   = getSelectedYear();
  const strand = getSelectedStrand() || 'All Strands';
  const tone   = getSelectedTone();
  const label  = TYPE_LABELS[selectedType] || selectedType;
  const toneMap = {
    formal:        'formal and professional',
    warm:          'warm and personal',
    inspirational: 'inspirational and motivational',
    celebratory:   'celebratory and joyful',
  };
  if (!year) { showYbToast('Please go back and select a batch year.', 'error'); return; }
  const prompt = `Generate a ${label} for the NAVS (Northern Antique Vocational School) Yearbook.
Batch Year: ${year}
Strand: ${strand}
Tone: ${toneMap[tone] || tone}
Requirements:
- Specific to NAVS and relevant to ${strand === 'All Strands' ? 'all strands' : `the ${strand} strand`}
- Batch year is ${year}
- Length: 2-4 paragraphs
- ${toneMap[tone] || tone} tone
- Include references to academic excellence, NAVS values, and future aspirations
- Ready to copy-paste directly into a yearbook
- Do not use emojis
Generate the ${label} now:`;
  const loadEl   = document.getElementById('aiLoading');
  const wrap     = document.getElementById('contentEditorWrap');
  const ta       = document.getElementById('contentTextarea');
  const savedEl  = document.getElementById('contentSaved');
  const genBtn   = document.getElementById('aiGenBtn');
  const regenBtn = document.getElementById('aiRegenBtn');
  const labelEl  = document.getElementById('contentEditorLabel');
  if (loadEl)  loadEl.style.display = 'flex';
  if (wrap)    wrap.style.display = 'none';
  if (genBtn)  genBtn.disabled  = true;
  if (regenBtn) regenBtn.disabled = true;
  try {
    const res  = await fetch(AI_URL(), {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() },
      body:    JSON.stringify({ message: prompt, history: [] }),
    });
    const data = await res.json();
    if (loadEl)  loadEl.style.display = 'none';
    if (ta)      ta.value = data.reply || 'No content generated. Try again.';
    if (labelEl) labelEl.textContent = `${label} — Batch ${year}${strand !== 'All Strands' ? ' · ' + strand : ''}`;
    if (wrap)    wrap.style.display = 'block';
    if (savedEl) savedEl.style.display = 'none';
    wrap?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  } catch (err) {
    if (loadEl) loadEl.style.display = 'none';
    if (ta)     ta.value = 'Error generating content. Please try again.';
    if (wrap)   wrap.style.display = 'block';
  } finally {
    if (genBtn)   genBtn.disabled  = false;
    if (regenBtn) regenBtn.disabled = false;
  }
};

window.saveSection = function () {
  const ta      = document.getElementById('contentTextarea');
  const savedEl = document.getElementById('contentSaved');
  const tabBtn  = document.querySelector(`.ybw-tab[data-type="${selectedType}"]`);
  const ssItem  = document.getElementById(`ss-${selectedType}`);
  if (!ta?.value.trim()) { showYbToast('Nothing to save. Generate content first.', 'error'); return; }
  savedContent[selectedType] = ta.value.trim();
  if (savedEl) savedEl.style.display = 'flex';
  if (tabBtn)  tabBtn.classList.add('saved');
  if (ssItem) {
    ssItem.classList.add('saved');
    ssItem.innerHTML = `<i class="fa fa-circle-check"></i> ${ssItem.textContent.trim()}`;
  }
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

function syncBuildSummary() {
  const year        = getSelectedYear();
  const strand      = getSelectedStrand() || 'All Strands';
  const saved       = Object.keys(savedContent).length;
  const uploadBatch = document.getElementById('uploadBatchYear');
  const bsBatch     = document.getElementById('bsBatch');
  const bsStrand    = document.getElementById('bsStrand');
  const bsGrads     = document.getElementById('bsGrads');
  const bsSections  = document.getElementById('bsSections');
  if (bsBatch)    bsBatch.textContent    = year   || '—';
  if (bsStrand)   bsStrand.textContent   = strand;
  if (bsGrads)    bsGrads.textContent    = gradCount > 0 ? `${gradCount} graduates` : '—';
  if (bsSections) bsSections.textContent = `${saved} / ${Object.keys(TYPE_LABELS).length} generated`;
  if (uploadBatch) uploadBatch.value = year;
}

window.previewYearbook = async function () {
  const year   = getSelectedYear();
  const strand = getSelectedStrand();
  if (!year) { showYbToast('Please select a batch year first.', 'error'); return; }
  const btn      = document.getElementById('previewBtn');
  const progress = document.getElementById('genProgress');
  const fillEl   = document.getElementById('genProgressFill');
  const labelEl  = document.getElementById('genProgressLabel');
  const resultEl = document.getElementById('genResult');
  if (btn)      { btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Generating…'; }
  if (progress)   progress.style.display = 'block';
  if (resultEl)   resultEl.innerHTML = '';
  let pct = 0;
  const ticker = setInterval(() => {
    pct = Math.min(pct + 8, 85);
    if (fillEl)  fillEl.style.width  = pct + '%';
    if (labelEl) labelEl.textContent = pct < 40 ? 'Compiling graduates…' : pct < 70 ? 'Building pages…' : 'Finalising PDF…';
  }, 400);
  try {
    const payload = { batch_year: year, strand };
    if (Object.keys(savedContent).length) payload.ai_overrides = savedContent;
    const res  = await fetch(PREVIEW_URL(), {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() },
      body:    JSON.stringify(payload),
    });
    const data = await res.json();
    clearInterval(ticker);
    if (fillEl)   fillEl.style.width = '100%';
    if (progress) setTimeout(() => { progress.style.display = 'none'; }, 400);
    if (data.error) { showYbToast(data.error, 'error'); return; }
    ybPreviewData = { batch_year: year, strand: strand || '', ai_content: data.ai_content || {} };
    const modal = document.getElementById('previewModal');
    const frame = document.getElementById('previewFrame');
    if (modal) modal.style.display = 'flex';
    if (frame && data.html) frame.srcdoc = data.html;
  } catch (err) {
    clearInterval(ticker);
    if (progress) progress.style.display = 'none';
    showYbToast('Failed to generate preview. Please try again.', 'error');
  } finally {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa fa-eye"></i> Preview &amp; Generate'; }
  }
};

window.closePreview = function () {
  const modal = document.getElementById('previewModal');
  if (modal) modal.style.display = 'none';
};

window.saveYearbook = async function () {
  const saveBtn  = document.getElementById('saveYbBtn');
  const resultEl = document.getElementById('genResult');
  if (!ybPreviewData) { showYbToast('No preview data. Generate a preview first.', 'error'); return; }
  if (saveBtn) { saveBtn.disabled = true; saveBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving…'; }
  try {
    const res  = await fetch(GENERATE_URL(), {
      method:  'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF() },
      body:    JSON.stringify(ybPreviewData),
    });
    const data = await res.json();
    closePreview();
    if (data.error) { showYbToast(data.error, 'error'); return; }
    showYbToast('Yearbook published. Alumni can now download it.', 'success');
    if (resultEl) {
      resultEl.style.marginTop = '12px';
      resultEl.innerHTML = `<div style="padding:16px;border-radius:12px;font-size:13px;
        background:rgba(22,163,74,.08);border:1px solid rgba(22,163,74,.25);color:#15803d;">
        <div style="font-weight:700;margin-bottom:8px;"><i class="fa fa-circle-check" style="color:#16a34a;"></i> Yearbook published</div>
        <div>${data.message || 'Alumni matching this batch can now download their yearbook.'}</div>
        <div style="display:flex;gap:10px;margin-top:12px;flex-wrap:wrap;">
          ${data.download_url ? `<a href="${data.download_url}" target="_blank"
            style="display:inline-flex;align-items:center;gap:6px;padding:7px 14px;
            background:#16a34a;color:#fff;border-radius:8px;font-weight:700;font-size:12px;text-decoration:none;">
            <i class="fa fa-download"></i> Download to verify
          </a>` : ''}
          <button onclick="openLibrary()" style="display:inline-flex;align-items:center;gap:6px;
            padding:7px 14px;background:#1d4ed8;color:#fff;border-radius:8px;
            font-weight:700;font-size:12px;border:none;cursor:pointer;font-family:inherit;">
            <i class="fa fa-book-open"></i> View Library
          </button>
        </div>
      </div>`;
    }
    setTimeout(() => location.reload(), 3000);
  } catch (err) {
    showYbToast('Failed to save yearbook. Please try again.', 'error');
  } finally {
    if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = '<i class="fa fa-floppy-disk"></i> Save &amp; Publish to Alumni'; }
  }
};

window.openLibrary = function () {
  const modal = document.getElementById('libraryModal');
  if (modal) modal.style.display = 'flex';
};

window.closeLibrary = function () {
  const modal = document.getElementById('libraryModal');
  if (modal) modal.style.display = 'none';
};

window.filterLibraryModal = function (q) {
  const rows = document.querySelectorAll('#libModalList .ybw-lib-row');
  q = q.toLowerCase().trim();
  rows.forEach(r => { r.style.display = (!q || r.dataset.title.includes(q)) ? '' : 'none'; });
};

window.filterYearbooks = function (q) {
  const rows = document.querySelectorAll('#ybLibrary .ybw-lib-row');
  q = q.toLowerCase().trim();
  rows.forEach(r => { r.style.display = (!q || r.dataset.title.includes(q)) ? '' : 'none'; });
};

window.onFileSelected = function (input) {
  const file    = input.files[0];
  const selInfo = document.getElementById('uploadSelInfo');
  const fname   = document.getElementById('uploadFileName');
  if (!file) return;
  if (selInfo) selInfo.style.display = 'flex';
  if (fname)   fname.textContent = file.name;
};

document.addEventListener('DOMContentLoaded', () => {
  const zone = document.getElementById('uploadZone');
  if (zone) {
    zone.addEventListener('dragover',  e => { e.preventDefault(); zone.classList.add('drag-over'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
    zone.addEventListener('drop', e => {
      e.preventDefault();
      zone.classList.remove('drag-over');
      const fi = document.getElementById('fileInput');
      if (fi && e.dataTransfer.files.length) {
        fi.files = e.dataTransfer.files;
        onFileSelected(fi);
      }
    });
  }
  document.getElementById('previewModal')?.addEventListener('click', function (e) {
    if (e.target === this) closePreview();
  });
  document.getElementById('libraryModal')?.addEventListener('click', function (e) {
    if (e.target === this) closeLibrary();
  });
});