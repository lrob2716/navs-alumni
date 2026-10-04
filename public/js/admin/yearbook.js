'use strict';

/*
 * Yearbook Builder
 *
 * Turbo re-runs this file every time the page is visited, so all state lives
 * inside this closure (fresh per visit) and document-level listeners are tied
 * to an AbortController that the next visit cancels.
 */
(function () {

if (!document.getElementById('step-1')) return;

window.__YB_ABORT__?.abort();
const abort  = window.__YB_ABORT__ = new AbortController();
const listen = (target, type, fn) => target.addEventListener(type, fn, { signal: abort.signal });

const $    = id => document.getElementById(id);
const meta = name => document.querySelector(`meta[name="${name}"]`)?.content || '';
const R    = JSON.parse(meta('yb-routes') || '{}');

const state = {
  gradCount:    0,
  selectedType: 'secretary_message',
  content:      null,   // text, fonts, messages and page pictures of the selected batch
  master:       {},     // master sections grouped by strand
  sectionRows:  0,
  staffRows:    0,
  previewUrl:   null,
};

const MESSAGE_TABS = {
  secretary_message: { label: "Secretary's Message",     sub: 'Congratulatory message from the DepEd Secretary',     who: 'secretary', role: 'the DepEd Secretary' },
  principal_message: { label: "Principal's Message",     sub: 'Congratulatory message from the School Principal',    who: 'principal', role: 'the School Principal' },
  mayor_message:     { label: "Mayor's Message",         sub: 'Congratulatory message from the Municipal Mayor',     who: 'mayor',     role: 'the Municipal Mayor of Culasi, Antique' },
  adviser_message:   { label: "Class Adviser's Message", sub: 'Congratulatory message from the Class Adviser',       who: 'adviser',   role: 'the Class Adviser' },
  cover_story:       { label: 'Cover Story',             sub: 'Reflective story printed on the Memories page. Leave empty to use the standard text.' },
  faculty_list:      { label: 'Faculty & Staff List',    sub: 'One person per line. Write each department name in CAPITALS on its own line.' },
};

// ─── Helpers ──────────────────────────────────────────────────────────────────

function esc(value) {
  return String(value ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

const getYear      = () => $('sharedBatchYear')?.value || '';
const getStrand    = () => $('sharedStrand')?.value || '';
const getTone      = () => $('sharedTone')?.value || 'formal';
const getPaperSize = () => $('sharedPaperSize')?.value || 'letter';
const getPrintMode = () => $('sharedPrintMode')?.value || 'duplex';
const val          = id => $(id)?.value ?? '';

function toast(message, type = 'info') {
  $('ybToast')?.remove();
  const icons = { error: 'circle-exclamation', success: 'circle-check', info: 'circle-info' };
  const el = document.createElement('div');
  el.id = 'ybToast';
  el.className = `yb-toast yb-toast-${icons[type] ? type : 'info'}`;
  el.setAttribute('role', type === 'error' ? 'alert' : 'status');
  el.innerHTML = `<span class="yb-toast-icon"><i class="fa fa-${icons[type] || icons.info}"></i></span>
    <span class="yb-toast-text"></span>
    <button type="button" class="yb-toast-close" aria-label="Dismiss"><i class="fa fa-xmark"></i></button>`;
  el.querySelector('.yb-toast-text').textContent = message;
  el.querySelector('.yb-toast-close').onclick = () => el.remove();
  document.body.appendChild(el);
  setTimeout(() => el.remove(), type === 'error' ? 7000 : 4000);
}
window.showYbToast = toast;

async function request(url, { method = 'GET', body = null, form = null } = {}) {
  const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': meta('csrf-token'), 'X-Requested-With': 'XMLHttpRequest' };
  let payload = form;
  if (body) {
    headers['Content-Type'] = 'application/json';
    payload = JSON.stringify(body);
  }

  let res;
  try {
    res = await fetch(url, { method, headers, body: payload });
  } catch (e) {
    throw new Error('Could not reach the server. Check your connection and try again.');
  }

  if (!res.ok) {
    const data  = await res.json().catch(() => ({}));
    const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
    const known = { 413: 'That file is too large to upload.', 419: 'Your session has expired. Reload the page and sign in again.' };
    throw new Error(first || data.error || data.message || known[res.status] || `The request failed (${res.status}).`);
  }
  return res;
}

async function api(url, options) {
  const res = await request(url, options);
  return res.json().catch(() => ({}));
}

const withQuery = (url, params) => url + '?' + new URLSearchParams(params).toString();

/** Run an async action while its button shows a spinner. */
async function busy(button, label, action) {
  const original = button ? button.innerHTML : '';
  if (button) { button.disabled = true; button.innerHTML = `<i class="fa fa-spinner fa-spin"></i> ${label}`; }
  try {
    return await action();
  } catch (e) {
    toast(e.message, 'error');
    return null;
  } finally {
    if (button) { button.disabled = false; button.innerHTML = original; }
  }
}

function requireYear() {
  if (getYear()) return true;
  toast('Please select a batch year first.', 'error');
  return false;
}

// ─── Picture slots ────────────────────────────────────────────────────────────
// Every picture in the builder is a "slot": click it to edit (or add) the
// picture, drop a file on it to replace it, drag it onto a sibling to swap.

function slotInner(url, label, icon) {
  return (url
      ? `<img src="${esc(url)}" alt="${esc(label)}" draggable="false">`
      : `<div class="yb-slot-empty"><i class="fa ${icon || 'fa-camera'}"></i><span>${esc(label)}</span></div>`)
    + `<span class="yb-slot-edit" aria-hidden="true"><i class="fa fa-pen"></i></span>`
    + `<span class="yb-slot-busy" aria-hidden="true"><i class="fa fa-spinner fa-spin"></i></span>`;
}

function slotHTML(o) {
  const attrs = [
    `class="yb-slot ${o.cls || ''} ${o.url ? 'has-photo' : ''}"`,
    `data-type="${o.type}"`,
    `data-params="${esc(JSON.stringify(o.params || {}))}"`,
    `data-label="${esc(o.label || 'Picture')}"`,
    o.icon     ? `data-icon="${o.icon}"` : '',
    o.resolver ? `data-resolver="${o.resolver}"` : '',
    o.swap     ? `data-swap="${o.swap}" draggable="true"` : '',
    o.add      ? 'data-add="1"' : '',
    o.style    ? `style="${o.style}"` : '',
    'tabindex="0" role="button"',
    `title="${o.add ? 'Click to add pictures, or drop them here' : 'Click to edit · drop a picture here to replace it'}"`,
  ].filter(Boolean).join(' ');

  return `<div ${attrs}>${slotInner(o.url, o.label || 'Picture', o.icon)}</div>`;
}

function setSlot(slot, url) {
  slot.classList.toggle('has-photo', !!url);
  slot.innerHTML = slotInner(url, slot.dataset.label, slot.dataset.icon);
}

// Some slots are keyed by a name typed elsewhere in their row.
const resolvers = {
  section(i) {
    const strand = val(`section-strand-${i}`);
    const name   = val(`section-name-${i}`).trim();
    if (!strand || !name) throw new Error('Choose the section first, then add its picture.');
    return { strand, name };
  },
  staff(i) {
    const name = document.querySelector(`.staff-name-input[data-idx="${i}"]`)?.value.trim();
    if (!name) throw new Error('Type the staff member’s name first, then add the photo.');
    return { name };
  },
};

function slotParams(slot) {
  const params = JSON.parse(slot.dataset.params || '{}');
  if (slot.dataset.resolver) {
    const [name, arg] = slot.dataset.resolver.split(':');
    Object.assign(params, resolvers[name](arg));
  }
  return params;
}

// Called after a slot's picture changes (uploaded = true, removed = false):
// keeps related state and labels in step.
const slotHooks = {
  graduate(slot, url) {
    const status = $(`grad-status-${slotParams(slot).alumni_id}`);
    if (status) {
      status.textContent = url ? 'Photo saved' : 'No photo yet';
      status.className   = 'ybw-grad-status' + (url ? ' saved' : '');
    }
  },
  person(slot, url) {
    if (state.content) state.content.person_photos[slotParams(slot).who] = url;
  },
  page(slot, url, custom) {
    const tag = slot.closest('.yb-page-card')?.querySelector('.yb-page-tag');
    if (tag) {
      tag.textContent = custom ? 'This batch only' : (url ? 'Shared default' : 'Not set');
      tag.className   = 'yb-page-tag' + (custom ? ' custom' : '');
    }
  },
};

/**
 * Shrink large photos in the browser before uploading: faster uploads, and
 * phone pictures stay within the server's upload limit.
 */
async function prepareImage(file) {
  const MAX_EDGE = 2000;
  if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
    throw new Error('Please choose a JPG, PNG or WebP image.');
  }

  let bitmap;
  try {
    bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
  } catch (e) {
    return file;
  }

  const scale = Math.min(1, MAX_EDGE / Math.max(bitmap.width, bitmap.height));
  if (scale === 1 && file.size <= 1.5 * 1024 * 1024) {
    bitmap.close?.();
    return file;
  }

  const canvas  = document.createElement('canvas');
  canvas.width  = Math.round(bitmap.width * scale);
  canvas.height = Math.round(bitmap.height * scale);
  canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
  bitmap.close?.();

  const keepPng = file.type === 'image/png';   // keeps transparency (frames, logos)
  const blob    = await new Promise(resolve => canvas.toBlob(resolve, keepPng ? 'image/png' : 'image/jpeg', 0.88));
  if (!blob) return file;

  const name = file.name.replace(/\.[^.]+$/, '') + (keepPng ? '.png' : '.jpg');
  return new File([blob], name, { type: blob.type });
}

async function uploadToSlot(slot, file, { quiet = false } = {}) {
  if (!requireYear()) return null;

  slot.classList.add('is-busy');
  try {
    const params   = slotParams(slot);
    const prepared = await prepareImage(file);

    const form = new FormData();
    form.append('type', slot.dataset.type);
    form.append('batch_year', getYear());
    Object.entries(params).forEach(([key, value]) => {
      if (value !== null && value !== undefined && value !== '') form.append(key, value);
    });
    form.append('photo', prepared, prepared.name);

    const data = await api(R.photo, { method: 'POST', form });

    if (!slot.dataset.add) {
      setSlot(slot, data.url);
      slotHooks[slot.dataset.type]?.(slot, data.url, true);
    }
    if (!quiet) toast(data.message || 'Picture saved.', 'success');
    return data;
  } catch (e) {
    toast(e.message, 'error');
    return null;
  } finally {
    slot.classList.remove('is-busy');
  }
}

/** Add several new pictures through a gallery's "add" tile, then redraw the gallery. */
async function addToGallery(tile, files) {
  const images = Array.from(files).filter(f => f.type.startsWith('image/'));
  if (!images.length) { toast('Please choose image files (JPG, PNG or WebP).', 'error'); return; }

  let added = 0;
  for (const file of images) {
    if (await uploadToSlot(tile, file, { quiet: true })) added++;
  }
  if (added) toast(`${added} picture${added === 1 ? '' : 's'} added.`, 'success');
  await refreshGallery(tile);
}

function refreshGallery(el) {
  const name = el.closest('[data-gallery]')?.dataset.gallery || '';
  if (name === 'words_heart') return renderGallery('words_heart');
  if (name === 'places')      return renderGallery('places');
  if (name.startsWith('event')) return loadEventsPanel();
  return null;
}

// One hidden file input serves every slot.
let pickTarget = null;
const picker = document.createElement('input');
picker.type = 'file';
picker.accept = 'image/jpeg,image/png,image/webp';
picker.hidden = true;
document.body.appendChild(picker);
picker.addEventListener('change', async () => {
  const files  = Array.from(picker.files);
  const target = pickTarget;
  picker.value = '';
  pickTarget   = null;
  if (!target || !files.length) return;

  if (target.dataset.add) await addToGallery(target, files);
  else                    await uploadToSlot(target, files[0]);
});

function pickFor(slot) {
  if (!requireYear()) return;
  try { slotParams(slot); } catch (e) { toast(e.message, 'error'); return; }
  pickTarget      = slot;
  picker.multiple = !!slot.dataset.add;
  picker.click();
}

async function removeSlotPhoto(slot) {
  if (!confirm(`Remove this picture (${slot.dataset.label})?`)) return false;

  slot.classList.add('is-busy');
  try {
    const data = await api(R.photoDelete, {
      method: 'POST',
      body:   { type: slot.dataset.type, batch_year: getYear(), ...slotParams(slot) },
    });
    toast(data.message || 'Picture removed.', 'success');

    if (slot.closest('[data-gallery]')) {
      await refreshGallery(slot);
    } else {
      setSlot(slot, data.url || null);
      slotHooks[slot.dataset.type]?.(slot, data.url || null, false);
    }
    return true;
  } catch (e) {
    toast(e.message, 'error');
    return false;
  } finally {
    slot.classList.remove('is-busy');
  }
}

const slotKey = slot => { const p = slotParams(slot); return p.slot ?? p.index ?? p.photo_id; };

async function swapSlots(from, to) {
  if (from === to || from.dataset.swap !== to.dataset.swap) return;

  from.classList.add('is-busy'); to.classList.add('is-busy');
  try {
    const data = await api(R.photoSwap, {
      method: 'POST',
      body:   { type: from.dataset.type, batch_year: getYear(), a: slotKey(from), b: slotKey(to) },
    });
    setSlot(from, data.urls?.a || null);
    setSlot(to,   data.urls?.b || null);
    toast('Pictures swapped.', 'success');
  } catch (e) {
    toast(e.message, 'error');
  } finally {
    from.classList.remove('is-busy'); to.classList.remove('is-busy');
  }
}

// ─── Picture editor (view, rotate, replace, remove) ───────────────────────────

let editor = null;

function openEditor(slot) {
  const img = slot.querySelector('img');
  if (!img) { pickFor(slot); return; }

  closeEditor();
  editor = { slot, angle: 0, src: img.src };

  const el = document.createElement('div');
  el.id = 'ybEditor';
  el.className = 'ybw-modal-backdrop yb-editor';
  el.innerHTML = `
    <div class="ybw-modal yb-editor-box" role="dialog" aria-modal="true" aria-label="Edit picture">
      <div class="ybw-modal-hd">
        <span><i class="fa fa-pen"></i> Edit picture — ${esc(slot.dataset.label)}</span>
        <button class="ybw-modal-close" data-ed="close" aria-label="Close"><i class="fa fa-xmark"></i></button>
      </div>
      <div class="yb-editor-stage"><img id="ybEditorImg" src="${esc(img.src)}" alt="${esc(slot.dataset.label)}"></div>
      <div class="ybw-modal-ft">
        <div class="yb-editor-tools">
          <button class="ybw-btn ybw-btn-outline ybw-btn-sm" data-ed="left"><i class="fa fa-rotate-left"></i> Rotate left</button>
          <button class="ybw-btn ybw-btn-outline ybw-btn-sm" data-ed="right"><i class="fa fa-rotate-right"></i> Rotate right</button>
          <button class="ybw-btn ybw-btn-outline ybw-btn-sm" data-ed="replace"><i class="fa fa-arrow-up-from-bracket"></i> Replace…</button>
          <button class="ybw-btn ybw-btn-danger ybw-btn-sm" data-ed="remove"><i class="fa fa-trash"></i> Remove</button>
        </div>
        <div class="yb-editor-tools">
          <button class="ybw-btn ybw-btn-outline ybw-btn-sm" data-ed="close">Close</button>
          <button class="ybw-btn ybw-btn-primary ybw-btn-sm" data-ed="save" disabled><i class="fa fa-floppy-disk"></i> Save rotation</button>
        </div>
      </div>
    </div>`;
  document.body.appendChild(el);

  el.addEventListener('click', async e => {
    if (e.target === el) { closeEditor(); return; }
    const action = e.target.closest('[data-ed]')?.dataset.ed;
    if (!action) return;

    if (action === 'close') closeEditor();
    if (action === 'left' || action === 'right') rotateEditor(action === 'left' ? -90 : 90);
    if (action === 'replace') { const target = editor.slot; closeEditor(); pickFor(target); }
    if (action === 'remove')  { const target = editor.slot; if (await removeSlotPhoto(target)) closeEditor(); }
    if (action === 'save')    await saveRotation(e.target.closest('[data-ed]'));
  });
}

function closeEditor() {
  $('ybEditor')?.remove();
  editor = null;
}

function rotateEditor(delta) {
  editor.angle = (editor.angle + delta + 360) % 360;

  const img   = $('ybEditorImg');
  const stage = img.parentElement;
  // A sideways picture must fit the stage with its width and height exchanged.
  const sideways = editor.angle % 180 !== 0;
  const scale    = sideways ? Math.min(1, stage.clientHeight / img.clientWidth, stage.clientWidth / img.clientHeight) : 1;
  img.style.transform = `rotate(${editor.angle}deg) scale(${scale})`;

  $('ybEditor').querySelector('[data-ed="save"]').disabled = editor.angle === 0;
}

async function saveRotation(button) {
  const { slot, angle, src } = editor;

  await busy(button, 'Saving…', async () => {
    const blob   = await (await fetch(src, { cache: 'reload' })).blob();
    const bitmap = await createImageBitmap(blob);
    const turned = angle % 180 !== 0;

    const canvas  = document.createElement('canvas');
    canvas.width  = turned ? bitmap.height : bitmap.width;
    canvas.height = turned ? bitmap.width : bitmap.height;
    const ctx = canvas.getContext('2d');
    ctx.translate(canvas.width / 2, canvas.height / 2);
    ctx.rotate(angle * Math.PI / 180);
    ctx.drawImage(bitmap, -bitmap.width / 2, -bitmap.height / 2);

    const png  = blob.type === 'image/png';
    const out  = await new Promise(resolve => canvas.toBlob(resolve, png ? 'image/png' : 'image/jpeg', 0.92));
    const file = new File([out], png ? 'picture.png' : 'picture.jpg', { type: out.type });

    if (await uploadToSlot(slot, file)) closeEditor();
  });
}

// ─── Slot events (delegated) ──────────────────────────────────────────────────

let dragSlot = null;
const hasFiles = e => Array.from(e.dataTransfer?.types || []).includes('Files');

listen(document, 'click', e => {
  const slot = e.target.closest('.yb-slot');
  if (!slot || slot.classList.contains('is-busy')) return;
  e.preventDefault();
  if (slot.dataset.add || !slot.classList.contains('has-photo')) pickFor(slot);
  else openEditor(slot);
});

listen(document, 'keydown', e => {
  if (e.key === 'Escape' && editor) { closeEditor(); return; }
  if ((e.key === 'Enter' || e.key === ' ') && e.target.classList?.contains('yb-slot')) {
    e.preventDefault();
    e.target.click();
  }
});

listen(document, 'dragstart', e => {
  const slot = e.target.closest?.('.yb-slot[data-swap]');
  if (!slot || !slot.classList.contains('has-photo')) { dragSlot = null; return; }
  dragSlot = slot;
  e.dataTransfer.effectAllowed = 'move';
  e.dataTransfer.setData('text/plain', slot.dataset.label);
  slot.classList.add('is-dragging');
});

listen(document, 'dragend', () => {
  dragSlot?.classList.remove('is-dragging');
  dragSlot = null;
  document.querySelectorAll('.drag-over').forEach(el => el.classList.remove('drag-over'));
});

function dropTarget(e) {
  const slot = e.target.closest?.('.yb-slot');
  if (dragSlot) {
    return slot && slot !== dragSlot && !slot.dataset.add && slot.dataset.swap === dragSlot.dataset.swap ? slot : null;
  }
  if (!hasFiles(e)) return null;
  return slot || e.target.closest?.('[data-gallery], .yb-dropzone, #graduatesGrid');
}

listen(document, 'dragover', e => {
  // Never let a stray file drop navigate away from the builder.
  if (hasFiles(e)) e.preventDefault();

  const target = dropTarget(e);
  document.querySelectorAll('.drag-over').forEach(el => { if (el !== target) el.classList.remove('drag-over'); });
  if (!target) return;
  e.preventDefault();
  e.dataTransfer.dropEffect = dragSlot ? 'move' : 'copy';
  target.classList.add('drag-over');
});

listen(document, 'drop', async e => {
  const target = dropTarget(e);
  if (hasFiles(e)) e.preventDefault();
  document.querySelectorAll('.drag-over').forEach(el => el.classList.remove('drag-over'));
  if (!target) return;
  e.preventDefault();

  if (dragSlot) {
    const from = dragSlot;
    dragSlot = null;
    await swapSlots(from, target);
    return;
  }

  const files = Array.from(e.dataTransfer.files);
  if (!files.length) return;

  if (target.classList.contains('yb-slot')) {
    if (target.dataset.add) await addToGallery(target, files);
    else                    await uploadToSlot(target, files[0]);
  } else if (target.dataset.gallery) {
    const tile = target.querySelector('.yb-slot[data-add]');
    if (tile) await addToGallery(tile, files);
  } else {
    await onBulkPhotosSelected(files);   // Step 2 drop zone / grid
  }
});

// ─── Steps ────────────────────────────────────────────────────────────────────

window.goToStep = function (step) {
  if (step > 1 && !requireYear()) return;

  for (let i = 1; i <= 4; i++) {
    const panel = $(`step-${i}`);
    if (panel) panel.style.display = i === step ? 'block' : 'none';
  }
  document.querySelectorAll('.ybw-step').forEach(el => {
    const n = parseInt(el.dataset.step, 10);
    el.classList.toggle('active', n === step);
    el.classList.toggle('done', n < step);
  });

  if (step === 2) loadGraduates();
  if (step === 3) {
    $('aiLabelBatch').textContent  = getYear() || '—';
    $('aiLabelStrand').textContent = getStrand() || 'All Strands';
    openTab(state.selectedType);
  }
  if (step === 4) loadBuildStep();

  $('step-' + step)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
};

async function loadContent() {
  state.content = null;
  if (!getYear()) return;
  try {
    state.content = await api(withQuery(R.content, { batch_year: getYear() }));
    const mode = $('sharedPrintMode');
    if (mode) mode.value = state.content.print_mode || 'duplex';
    updatePrintHint();
    markSavedTabs();
  } catch (e) {
    toast(e.message, 'error');
  }
}

async function ensureContent() {
  if (!state.content) await loadContent();
  return state.content;
}

window.onBatchYearChange = async function (year) {
  const info = $('step1BatchInfo');
  $('step1Next').disabled = !year;
  $('graduatesGrid').innerHTML = '';
  state.gradCount = 0;
  $('ybGradBulkBar')?.remove();

  if (info) info.style.display = year ? 'flex' : 'none';
  if (year) $('step1BatchInfoText').textContent = `Batch ${year} selected — everything you enter in the next steps is saved for this batch.`;

  await loadContent();
};

window.onStrandChange = function () {
  $('graduatesGrid').innerHTML = '';
  $('ybGradBulkBar')?.remove();
};

// ─── Step 2 — graduates ───────────────────────────────────────────────────────

async function loadMasterSections() {
  try {
    state.master = (await api(R.masterSections)).map || {};
  } catch (e) { /* keep whatever was loaded before */ }
}

// <option> list for a section <select>. A saved value that is no longer in the
// master list stays selectable so it is never silently dropped.
function sectionOptions(strand, selected) {
  const list = (state.master[strand] || []).slice();
  if (selected && !list.includes(selected)) list.unshift(selected);
  return '<option value="">— Section —</option>'
    + list.map(n => `<option value="${esc(n)}" ${n === selected ? 'selected' : ''}>${esc(n)}</option>`).join('');
}

async function loadGraduates() {
  const grid    = $('graduatesGrid');
  const loading = $('gradLoading');
  grid.innerHTML = '';
  $('ybGradBulkBar')?.remove();
  loading.style.display = 'block';

  try {
    const query = { batch_year: getYear() };
    if (getStrand()) query.strand = getStrand();
    const [data] = await Promise.all([api(withQuery(R.graduates, query)), loadMasterSections()]);

    const graduates = data.alumni || [];
    state.gradCount = graduates.length;

    if (!graduates.length) {
      grid.innerHTML = `<div class="yb-empty" style="grid-column:1/-1;">
        <i class="fa fa-user-slash"></i>
        <strong>No graduates found for Batch ${esc(getYear())}${getStrand() ? ' · ' + esc(getStrand()) : ''}</strong>
        Add them under Alumni Records first.
      </div>`;
      return;
    }

    grid.innerHTML = graduates.map(gradCardHTML).join('');
    renderGradBulkBar();
  } catch (e) {
    grid.innerHTML = `<div class="yb-empty" style="grid-column:1/-1;">${esc(e.message)}</div>`;
  } finally {
    loading.style.display = 'none';
  }
}

function gradCardHTML(a) {
  const id = a.id;
  return `
    <div class="ybw-grad-card" id="grad-card-${id}" data-name="${esc(a.name)}">
      <label class="ybw-grad-select" title="Select for bulk section assignment">
        <input type="checkbox" class="ybw-grad-check" value="${id}" onchange="ybUpdateGradBulk()">
      </label>
      ${slotHTML({ type: 'graduate', params: { alumni_id: id }, url: a.photo, label: a.name, icon: 'fa-user', cls: 'ybw-grad-photo-wrap' })}
      <div class="ybw-grad-name">${esc(a.name)}</div>
      <select class="ybw-grad-input" id="grad-section-${id}" aria-label="Section" onchange="saveGradInfo(${id})">
        ${sectionOptions(a.strand || '', a.section || '')}
      </select>
      <textarea class="ybw-grad-caption" id="grad-caption-${id}" maxlength="200" placeholder="Quote or motto…" onchange="saveGradInfo(${id})">${esc(a.motto)}</textarea>
      <div class="ybw-grad-extra-fields">
        <input type="date" class="ybw-grad-input" id="grad-birthdate-${id}" value="${esc(a.birthdate)}" title="Birthdate" onchange="saveGradInfo(${id})">
        <input type="text" class="ybw-grad-input" id="grad-address-${id}" value="${esc(a.address)}" maxlength="255" placeholder="Address" onchange="saveGradInfo(${id})">
        <input type="text" class="ybw-grad-input" id="grad-parent-${id}" value="${esc(a.parent_guardian)}" maxlength="255" placeholder="Parent / Guardian" onchange="saveGradInfo(${id})">
        <input type="text" class="ybw-grad-input" id="grad-ambition-${id}" value="${esc(a.ambition)}" maxlength="255" placeholder="Ambition" onchange="saveGradInfo(${id})">
      </div>
      <div class="ybw-grad-status${a.photo ? ' saved' : ''}" id="grad-status-${id}">${a.photo ? 'Photo saved' : 'No photo yet'}</div>
    </div>`;
}

window.saveGradInfo = async function (id) {
  const status = $(`grad-status-${id}`);
  try {
    await api(R.gradInfo, {
      method: 'POST',
      body: {
        alumni_id:       id,
        section:         val(`grad-section-${id}`),
        motto:           val(`grad-caption-${id}`),
        birthdate:       val(`grad-birthdate-${id}`),
        address:         val(`grad-address-${id}`),
        parent_guardian: val(`grad-parent-${id}`),
        ambition:        val(`grad-ambition-${id}`),
      },
    });
    if (status) { status.textContent = 'Details saved'; status.className = 'ybw-grad-status saved'; }
  } catch (e) {
    if (status) { status.textContent = 'Not saved'; status.className = 'ybw-grad-status error'; }
    toast(e.message, 'error');
  }
};

window.ybUpdateGradBulk = function () {
  const boxes   = document.querySelectorAll('.ybw-grad-check');
  const checked = document.querySelectorAll('.ybw-grad-check:checked').length;
  const count   = $('ybGradBulkCount');
  const all     = $('ybGradSelectAll');
  if (count) count.textContent = checked ? `${checked} selected` : 'Tick graduates to assign them to a section together';
  if (all)   all.checked = boxes.length > 0 && checked === boxes.length;
};

window.ybGradToggleAll = function (box) {
  document.querySelectorAll('.ybw-grad-check').forEach(c => { c.checked = box.checked; });
  ybUpdateGradBulk();
};

function renderGradBulkBar() {
  const grid = $('graduatesGrid');
  const bar  = document.createElement('div');
  bar.id = 'ybGradBulkBar';
  bar.className = 'yb-bulkbar';

  // With "All Strands" the batch mixes strands, so offer every section once.
  const strand   = getStrand();
  const sections = strand ? (state.master[strand] || []) : [...new Set(Object.values(state.master).flat())];

  bar.innerHTML = `
    <label class="yb-check-label"><input type="checkbox" id="ybGradSelectAll" onchange="ybGradToggleAll(this)"> Select all</label>
    <span id="ybGradBulkCount" class="yb-bulkbar-count"></span>
    <select id="ybGradBulkSection" class="ybw-grad-input" style="flex:0 0 200px;margin-left:auto;" aria-label="Section to assign">
      <option value="">— Section —</option>
      ${sections.map(n => `<option value="${esc(n)}">${esc(n)}</option>`).join('')}
    </select>
    <button class="ybw-btn ybw-btn-primary ybw-btn-sm" onclick="ybApplyBulkSection(this)">
      <i class="fa fa-layer-group"></i> Assign Section
    </button>`;
  grid.parentNode.insertBefore(bar, grid);
  ybUpdateGradBulk();
}

window.ybApplyBulkSection = async function (button) {
  const section = val('ybGradBulkSection');
  const ids     = Array.from(document.querySelectorAll('.ybw-grad-check:checked')).map(c => c.value);
  if (!section)    { toast('Pick a section to assign.', 'error'); return; }
  if (!ids.length) { toast('Tick at least one graduate.', 'error'); return; }

  await busy(button, 'Assigning…', async () => {
    const data = await api(R.bulkSection, { method: 'POST', body: { batch_year: getYear(), alumni_ids: ids, section } });
    ids.forEach(id => {
      const select = $(`grad-section-${id}`);
      if (select) {
        if (![...select.options].some(o => o.value === section)) select.add(new Option(section, section));
        select.value = section;
      }
      const box = document.querySelector(`.ybw-grad-check[value="${id}"]`);
      if (box) box.checked = false;
    });
    ybUpdateGradBulk();
    toast(data.message || 'Sections assigned.', 'success');
  });
};

const normalizeName = text => text.toLowerCase().replace(/\.[^/.]+$/, '').replace(/[_\-.]+/g, ' ').replace(/\s+/g, ' ').trim();

/** Match each file to a graduate by name and upload it to that graduate's card. */
window.onBulkPhotosSelected = async function (files) {
  const cards = Array.from(document.querySelectorAll('.ybw-grad-card'));
  if (!cards.length) { toast('Open Step 2 for a batch that has graduates first.', 'error'); return; }

  const unmatched = [];
  let uploaded = 0;

  for (const file of Array.from(files)) {
    if (!file.type.startsWith('image/')) { unmatched.push(file.name); continue; }

    const key  = normalizeName(file.name);
    const card = cards.find(c => normalizeName(c.dataset.name) === key)
              || cards.find(c => { const n = normalizeName(c.dataset.name); return n && (key.includes(n) || n.includes(key)); });
    if (!card) { unmatched.push(file.name); continue; }

    if (await uploadToSlot(card.querySelector('.yb-slot'), file, { quiet: true })) uploaded++;
  }

  if (!uploaded && unmatched.length) {
    toast('No photos matched. Name each file after the graduate, e.g. Juan_Dela_Cruz.jpg.', 'error');
  } else if (unmatched.length) {
    toast(`${uploaded} photo${uploaded === 1 ? '' : 's'} saved. Not matched: ${unmatched.slice(0, 3).join(', ')}${unmatched.length > 3 ? '…' : ''}`, 'info');
  } else if (uploaded) {
    toast(`${uploaded} photo${uploaded === 1 ? '' : 's'} matched and saved.`, 'success');
  }
};

// ─── Step 3 — tabs ────────────────────────────────────────────────────────────

const panel = name => $(`ybPanel-${name}`);

const TAB_LOADERS = {
  commencement: loadCommencementPanel,
  honors:       loadHonorsPanel,
  advisers:     loadSectionsPanel,
  words_heart:  () => loadGalleryPanel('words_heart'),
  staff:        loadStaffPanel,
  verses:       loadVersesPanel,
  events:       loadEventsPanel,
  page_text:    loadTextPanel,
  fonts:        loadFontsPanel,
  page_images:  loadPageImagesPanel,
};

window.selectSection = async function (button) {
  await saveMessageIfChanged();
  openTab(button.dataset.type);
};

function openTab(type) {
  state.selectedType = type;
  document.querySelectorAll('.ybw-tab').forEach(b => b.classList.toggle('active', b.dataset.type === type));
  document.querySelectorAll('.yb-tab-panel').forEach(p => { p.style.display = 'none'; });

  const isMessage = type in MESSAGE_TABS;
  $('messagePanel').style.display = isMessage ? '' : 'none';

  if (isMessage) {
    showMessageEditor(type);
    if (type === 'cover_story') { panel('places').style.display = 'block'; loadGalleryPanel('places'); }
    return;
  }

  panel(type).style.display = 'block';
  TAB_LOADERS[type]?.();
}

function markSavedTabs() {
  const messages = state.content?.messages || {};
  document.querySelectorAll('.ybw-tab').forEach(b => {
    if (b.dataset.type in MESSAGE_TABS) b.classList.toggle('saved', !!(messages[b.dataset.type] || '').trim());
  });
}

// ─── Step 3 — message editor ──────────────────────────────────────────────────

async function showMessageEditor(type) {
  const tab     = MESSAGE_TABS[type];
  const content = await ensureContent();
  if (!content || state.selectedType !== type) return;

  const messages = content.messages;
  $('contentSectionTitle').textContent = tab.label;
  $('contentSectionSub').textContent   = tab.sub;
  $('contentTextarea').value           = messages[type] || '';
  $('contentSaved').style.display      = (messages[type] || '').trim() ? 'flex' : 'none';
  $('genBtn').style.display            = type === 'faculty_list' ? 'none' : '';

  $('messageFields').style.display = tab.who ? 'flex' : 'none';
  if (tab.who) {
    $('messageNameInput').value  = messages[`${tab.who}_name`]  || '';
    $('messageTitleInput').value = messages[`${tab.who}_title`] || '';
    $('personPhotoSlot').innerHTML = slotHTML({
      type: 'person', params: { who: tab.who }, url: content.person_photos[tab.who],
      label: `${tab.label.replace(' Message', '')} photo`, icon: 'fa-user-tie', cls: 'yb-person-slot',
    });
  }
}

function messageDraft() {
  const type = state.selectedType;
  const tab  = MESSAGE_TABS[type];
  if (!tab || !state.content) return null;

  const draft = { [type]: $('contentTextarea').value.trim() };
  if (tab.who) {
    draft[`${tab.who}_name`]  = $('messageNameInput').value.trim();
    draft[`${tab.who}_title`] = $('messageTitleInput').value.trim();
  }
  return draft;
}

async function saveMessage(quiet) {
  const draft = messageDraft();
  if (!draft) return;

  await api(R.content, { method: 'POST', body: { batch_year: getYear(), messages: draft } });
  Object.assign(state.content.messages, draft);
  $('contentSaved').style.display = draft[state.selectedType] ? 'flex' : 'none';
  markSavedTabs();
  if (!quiet) toast(`${MESSAGE_TABS[state.selectedType].label} saved.`, 'success');
}

// Leaving a tab keeps what was typed.
async function saveMessageIfChanged() {
  const draft = messageDraft();
  if (!draft) return;
  const changed = Object.entries(draft).some(([key, value]) => (state.content.messages[key] || '') !== value);
  if (changed) {
    try { await saveMessage(true); } catch (e) { toast(e.message, 'error'); }
  }
}

window.saveSection = function () {
  if (!requireYear()) return;
  return busy($('saveSectionBtn'), 'Saving…', () => saveMessage(false));
};

window.copySection = function () {
  const text = $('contentTextarea').value;
  if (!text.trim()) return;
  navigator.clipboard.writeText(text).then(() => {
    $('copyBtnText').textContent = 'Copied!';
    setTimeout(() => { $('copyBtnText').textContent = 'Copy'; }, 2000);
  }).catch(() => toast('Copying is not available in this browser.', 'error'));
};

window.generateSection = function () {
  if (!requireYear()) return;
  const type   = state.selectedType;
  const tab    = MESSAGE_TABS[type];
  const strand = getStrand();
  const tone   = { formal: 'formal and professional', warm: 'warm and personal', inspirational: 'inspirational and motivational', celebratory: 'celebratory and joyful' }[getTone()];
  const batch  = `the NAVS Batch ${getYear()} graduates${strand ? ` of the ${strand} strand` : ''}`;

  const prompt = type === 'cover_story'
    ? `Write a "Cover Story" reflection for the NAVS Batch ${getYear()} yearbook${strand ? ` (${strand} strand)` : ''}.\nTone: ${tone}\nRequirements:\n- 1 to 2 short paragraphs, under 130 words total\n- Reflective theme about education, perseverance, and graduation\n- Speaks to the graduates' journey and their Alma Mater\n- No title heading, no name, no placeholder text\n- Reply with the story text only`
    : `Write a congratulatory message from ${tab.role} to ${batch}.\nTone: ${tone}\nRequirements:\n- Exactly 3 paragraphs\n- Each paragraph is 2 sentences maximum\n- Total must be under 120 words\n- No name or signature\n- No placeholder text\n- Reply with the message text only`;

  return busy($('genBtn'), 'Writing…', async () => {
    const data = await api(R.ai, { method: 'POST', body: { message: prompt } });
    const text = (data.reply || '').trim();
    if (!text || data.used_fallback) {
      throw new Error('The AI writer is not available right now. You can type the text yourself and click Save.');
    }
    if (state.selectedType !== type) return;
    $('contentTextarea').value = text;
    $('contentSaved').style.display = 'none';
    toast('Draft written — review it, then click Save.', 'info');
  });
};

// ─── Step 3 — commencement ────────────────────────────────────────────────────

const commSlot = (slot, url, ratio) => slotHTML({
  type: 'commencement', params: { slot }, url, label: `Photo ${slot}`, swap: 'commencement',
  cls: 'ybw-cb-photo-wrap', style: `aspect-ratio:${ratio};`,
});

async function loadCommencementPanel() {
  const el = panel('commencement');
  el.innerHTML = '<div class="yb-loading"><i class="fa fa-spinner fa-spin"></i> Loading…</div>';

  let data;
  try {
    data = await api(withQuery(R.programme, { batch_year: getYear() }));
  } catch (e) {
    el.innerHTML = `<div class="yb-empty">${esc(e.message)}</div>`;
    return;
  }

  const photos = data.photos || {};
  const extras = data.extras || {};
  const header = sub => `
    <div class="ybw-cb-header">
      <div class="ybw-cb-header-title"><em>${esc(data.title || 'Annual Commencement Exercises')}</em></div>
      <div class="ybw-cb-header-sub">${sub}</div>`;

  const rows = (data.items || []).map((item, i) => `
    <div class="ybw-cb-prog-row">
      <div class="ybw-cb-prog-left yb-prog-activity">
        <span class="ybw-cb-prog-num">${esc(item.number)}.</span>
        <input class="ybw-cb-prog-input" id="comm-activity-${i}" value="${esc(item.activity)}" maxlength="200" aria-label="Activity ${esc(item.number)}">
      </div>
      <textarea class="ybw-cb-prog-input" id="comm-presenter-${i}" maxlength="500" placeholder="Presenter…" aria-label="Presenter for ${esc(item.number)}">${esc(item.presenter)}</textarea>
    </div>`).join('');

  el.innerHTML = `
    <div class="ybw-cb-builder">
      <div class="ybw-cb-page-wrap">
        <div class="ybw-cb-page-label"><i class="fa fa-images"></i> Page 1 — Photo Collage</div>
        <div class="ybw-cb-page">
          ${header(`CLASS OF ${esc(getYear())}`)}
            <div class="ybw-cb-header-date-row">
              <i class="fa fa-calendar-days" style="opacity:.7;font-size:11px;"></i>
              <input class="ybw-cb-date-input" id="commDateTime" value="${esc(extras.date_time)}" maxlength="120"
                     placeholder="Date & time, e.g. March 28, 2024, 8:00 A.M." aria-label="Date and time">
            </div>
          </div>
          <div class="ybw-cb-collage-top">
            <div class="ybw-cb-collage-big">${commSlot(1, photos[1], '5/4')}</div>
            <div class="ybw-cb-collage-side">${commSlot(2, photos[2], '16/9')}${commSlot(3, photos[3], '16/9')}</div>
          </div>
          <div class="ybw-cb-collage-mid">${commSlot(4, photos[4], '16/9')}${commSlot(5, photos[5], '16/9')}</div>
          <div class="ybw-cb-collage-bot">${[6, 7, 8, 9].map(s => commSlot(s, photos[s], '4/3')).join('')}</div>
          <div class="ybw-cb-caption-wrap">
            <textarea class="ybw-cb-caption" id="commCaption" maxlength="500" placeholder="Caption under the photos…" aria-label="Caption">${esc(extras.caption)}</textarea>
          </div>
        </div>
      </div>

      <div class="ybw-cb-page-wrap">
        <div class="ybw-cb-page-label"><i class="fa fa-list-ol"></i> Page 2 — Programme</div>
        <div class="ybw-cb-page">
          ${header('PROGRAMME')}
          </div>
          <div class="ybw-cb-prog-main">
            <div class="ybw-cb-prog-sidebar">${[10, 11, 12, 13].map(s => commSlot(s, photos[s], '4/3')).join('')}</div>
            <div class="ybw-cb-prog-content">
              <div class="ybw-cb-prog-title">Programme</div>
              <div class="ybw-cb-prog-rows">${rows}</div>
              <div class="ybw-cb-emcee-wrap">
                <label class="ybw-cb-emcee-label" for="commEmceeName">Emcee</label>
                <input class="ybw-cb-emcee-input" id="commEmceeName" value="${esc(extras.emcee_name)}" maxlength="120" placeholder="Full name">
                <input class="ybw-cb-emcee-input" id="commEmceeTitle" value="${esc(extras.emcee_title)}" maxlength="120" placeholder="T-III, Emcee" aria-label="Emcee title">
              </div>
            </div>
          </div>
          <div class="ybw-cb-bottom-photos">${[14, 15, 16].map(s => commSlot(s, photos[s], '16/9')).join('')}</div>
        </div>
      </div>

      <div class="ybw-cb-save-bar">
        <span class="ybw-hint" style="margin:0;">Pictures save as soon as you add them. Text is saved with this button.</span>
        <button class="ybw-btn ybw-btn-primary" onclick="saveCommencementProgramme(this)">
          <i class="fa fa-floppy-disk"></i> Save Programme Text
        </button>
      </div>
    </div>`;
}

window.saveCommencementProgramme = function (button) {
  if (!requireYear()) return;
  const rows = Array.from({ length: 24 }, (_, i) => i);

  return busy(button, 'Saving…', async () => {
    const data = await api(R.programme, {
      method: 'POST',
      body: {
        batch_year: getYear(),
        activities: rows.map(i => val(`comm-activity-${i}`)),
        presenters: rows.map(i => val(`comm-presenter-${i}`)),
        extras: {
          date_time:   val('commDateTime'),
          caption:     val('commCaption'),
          emcee_name:  val('commEmceeName'),
          emcee_title: val('commEmceeTitle'),
        },
      },
    });
    toast(data.message || 'Commencement data saved.', 'success');
  });
};

// ─── Step 3 — honor students ──────────────────────────────────────────────────

async function loadHonorsPanel() {
  const el = panel('honors');
  el.innerHTML = '<div class="yb-loading"><i class="fa fa-spinner fa-spin"></i> Loading…</div>';

  let data;
  try {
    data = await api(withQuery(R.programme, { batch_year: getYear() }));
  } catch (e) {
    el.innerHTML = `<div class="yb-empty">${esc(e.message)}</div>`;
    return;
  }

  const rows = (data.honors || []).map((h, i) => `
    <div class="ybw-honor-row">
      <div class="ybw-honor-photo-col">
        ${slotHTML({ type: 'honor', params: { slot: i + 1 }, url: (data.honor_photos || {})[i + 1], label: `Honor photo ${i + 1}`, swap: 'honor', cls: 'ybw-honor-photo-wrap' })}
      </div>
      <div class="ybw-honor-fields">
        <div class="ybw-honor-field-row">
          <input class="ybw-honor-input" id="honor-name-${i}" value="${esc(h.name)}" maxlength="120" placeholder="Full name" aria-label="Honor student ${i + 1} name">
          <input class="ybw-honor-input" id="honor-title-${i}" value="${esc(h.title)}" maxlength="120" placeholder="Rank / title" aria-label="Honor student ${i + 1} rank">
        </div>
        <textarea class="ybw-honor-message" id="honor-message-${i}" maxlength="1500" placeholder="Honor student's message…" aria-label="Honor student ${i + 1} message">${esc(h.message)}</textarea>
      </div>
    </div>`).join('');

  el.innerHTML = `
    <div class="ybw-comm-section-title"><i class="fa fa-award"></i> Honor Students</div>
    <div class="ybw-cb-builder">
      <div class="ybw-honors-hint">Leave a name blank to skip that slot. Photos alternate left and right on the page; drag one photo onto another to swap them.</div>
      <div class="ybw-honors-list">${rows}</div>
      <div class="ybw-cb-save-bar">
        <button class="ybw-btn ybw-btn-primary" onclick="saveHonors(this)"><i class="fa fa-floppy-disk"></i> Save Honor Students</button>
      </div>
    </div>`;
}

window.saveHonors = function (button) {
  if (!requireYear()) return;
  const honors = [];
  for (let i = 0; $(`honor-name-${i}`); i++) {
    honors.push({ name: val(`honor-name-${i}`), title: val(`honor-title-${i}`), message: val(`honor-message-${i}`) });
  }

  return busy(button, 'Saving…', async () => {
    const data = await api(R.honors, { method: 'POST', body: { batch_year: getYear(), honors } });
    toast(data.message || 'Honor students saved.', 'success');
  });
};

// ─── Step 3 — sections & advisers ─────────────────────────────────────────────
// Each section has a strand, a name (shown in the parallelogram tab) and its own
// adviser. With a strand chosen in Step 1 the strand is fixed; with "All Strands"
// every section row gets its own strand picker.

function strandChoices() {
  return Array.from($('sharedStrand').options).map(o => o.value).filter(Boolean);
}

async function loadSectionsPanel() {
  const el     = panel('advisers');
  const strand = getStrand();
  el.innerHTML = '<div class="yb-loading"><i class="fa fa-spinner fa-spin"></i> Loading…</div>';

  let data;
  try {
    const query = { batch_year: getYear() };
    if (strand) query.strand = strand;
    [data] = await Promise.all([api(withQuery(R.sections, query)), loadMasterSections()]);
  } catch (e) {
    el.innerHTML = `<div class="yb-empty">${esc(e.message)}</div>`;
    return;
  }

  const note = strand
    ? `Building <strong>${esc(strand)}</strong> only — the tab shows the section name.`
    : 'Building <strong>All Strands</strong> — pick a strand per section; the tab shows <strong>STRAND-SECTION</strong>.';

  el.innerHTML = `
    <div class="ybw-comm-section-title"><i class="fa fa-layer-group"></i> Sections &amp; Advisers</div>
    <div class="ybw-cb-builder">
      <div class="ybw-honors-hint">
        Section names come from <strong>Settings &rarr; Sections</strong>. Each section&rsquo;s adviser appears at the end of that
        section&rsquo;s graduate pages, followed by the class group photo on its own page. ${note}
      </div>
      <div class="ybw-honors-list" id="sectionsList"></div>
      <div style="margin:10px 0;">
        <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="addSection()"><i class="fa fa-plus"></i> Add Section</button>
      </div>
      <div class="ybw-cb-save-bar">
        <button class="ybw-btn ybw-btn-primary" onclick="saveSections(this)"><i class="fa fa-floppy-disk"></i> Save Sections</button>
      </div>
    </div>`;

  state.sectionRows = 0;
  const sections = data.sections || [];
  (sections.length ? sections : [{}]).forEach(addSectionRow);
}

function addSectionRow(s = {}) {
  const i      = state.sectionRows++;
  const locked = getStrand();
  const strand = locked || s.strand || strandChoices()[0] || '';

  const strandField = locked
    ? `<input type="hidden" id="section-strand-${i}" value="${esc(locked)}">`
    : `<select class="ybw-honor-input" id="section-strand-${i}" style="flex:0 0 130px;" aria-label="Strand" onchange="onSectionStrandChange(${i})">
         ${strandChoices().map(c => `<option value="${esc(c)}" ${c === strand ? 'selected' : ''}>${esc(c)}</option>`).join('')}
       </select>`;

  $('sectionsList').insertAdjacentHTML('beforeend', `
    <div class="ybw-honor-row" id="sectionRow${i}" data-row="${i}">
      <div class="ybw-honor-photo-col">
        ${slotHTML({ type: 'section_adviser', resolver: `section:${i}`, url: s.photo, label: 'Adviser photo', icon: 'fa-user-tie', cls: 'ybw-honor-photo-wrap' })}
      </div>
      <div class="ybw-honor-fields">
        <div class="ybw-honor-field-row">
          ${strandField}
          <select class="ybw-honor-input" id="section-name-${i}" aria-label="Section">${sectionOptions(strand, s.name || '')}</select>
          <button class="ybw-btn ybw-btn-sm ybw-btn-danger" onclick="removeSection(${i})" aria-label="Remove section"><i class="fa fa-trash"></i></button>
        </div>
        <div class="ybw-honor-field-row">
          <input class="ybw-honor-input" id="section-adviser-name-${i}" value="${esc(s.adviser_name)}" maxlength="120" placeholder="Adviser full name">
          <input class="ybw-honor-input" id="section-adviser-title-${i}" value="${esc(s.adviser_title || 'Class Adviser')}" maxlength="120" placeholder="Title / position">
        </div>
        <textarea class="ybw-honor-message" id="section-adviser-message-${i}" maxlength="1500" placeholder="Adviser's message…">${esc(s.adviser_message)}</textarea>
        <div class="yb-class-photo">
          ${slotHTML({ type: 'section_class', resolver: `section:${i}`, url: s.class_photo, label: 'Class group photo', icon: 'fa-users', cls: 'yb-class-slot' })}
          <span><strong>Class group photo</strong> — the whole section&rsquo;s posed photo. It fills its own page right after this section&rsquo;s graduates.</span>
        </div>
      </div>
    </div>`);
}

window.addSection = () => addSectionRow();

window.removeSection = function (i) {
  $(`sectionRow${i}`)?.remove();
  toast('Section removed from the list — click Save Sections to confirm.', 'info');
};

window.onSectionStrandChange = function (i) {
  $(`section-name-${i}`).innerHTML = sectionOptions(val(`section-strand-${i}`), '');
};

window.saveSections = function (button) {
  if (!requireYear()) return;

  const sections = [];
  document.querySelectorAll('#sectionsList .ybw-honor-row').forEach(row => {
    const i      = row.dataset.row;
    const strand = val(`section-strand-${i}`);
    const name   = val(`section-name-${i}`).trim();
    if (!strand || !name) return;
    sections.push({
      strand, name,
      adviser_name:    val(`section-adviser-name-${i}`),
      adviser_title:   val(`section-adviser-title-${i}`),
      adviser_message: val(`section-adviser-message-${i}`),
    });
  });

  return busy(button, 'Saving…', async () => {
    const data = await api(R.sections, { method: 'POST', body: { batch_year: getYear(), scope_strand: getStrand(), sections } });
    toast(data.message || 'Sections saved.', 'success');
  });
};

// ─── Step 3 — picture galleries (Words From The Heart, Places to Remember) ────

const GALLERIES = {
  words_heart: {
    icon: 'fa-heart', title: 'Words From The Heart', item: 'Message', add: 'Add message photos',
    hint: 'Photos of the graduates’ handwritten messages. They are printed ten to a page inside the decorative border, after the last class photo, in the order shown here.',
  },
  places: {
    icon: 'fa-image', title: 'Places to Remember', item: 'Place', add: 'Add campus photos',
    hint: 'Campus photos stacked on the right side of the Memories page. The first six are printed, in the order shown here.',
  },
};

function loadGalleryPanel(type) {
  const g = GALLERIES[type];
  panel(type).innerHTML = `
    <div class="ybw-comm-section-title"><i class="fa ${g.icon}"></i> ${g.title}</div>
    <div class="ybw-cb-builder">
      <div class="ybw-honors-hint">${g.hint} Drag one picture onto another to swap their positions.</div>
      <div class="yb-gallery" data-gallery="${type}" id="ybGallery-${type}"></div>
    </div>`;
  return renderGallery(type);
}

async function renderGallery(type) {
  const el = $(`ybGallery-${type}`);
  if (!el) return;
  const g = GALLERIES[type];

  let photos = [];
  try {
    photos = (await api(withQuery(R.photoList, { type, batch_year: getYear() }))).photos || [];
  } catch (e) {
    toast(e.message, 'error');
  }

  el.innerHTML = photos.map(p => slotHTML({ type, params: { index: p.index }, url: p.url, label: `${g.item} ${p.index}`, swap: type })).join('')
    + slotHTML({ type, add: true, label: g.add, icon: 'fa-plus', cls: 'yb-slot-add' });
}

// ─── Step 3 — staff page ──────────────────────────────────────────────────────

async function loadStaffPanel() {
  const el = panel('staff');
  el.innerHTML = '<div class="yb-loading"><i class="fa fa-spinner fa-spin"></i> Loading…</div>';

  let data;
  try {
    data = await api(withQuery(R.staff, { batch_year: getYear() }));
  } catch (e) {
    el.innerHTML = `<div class="yb-empty">${esc(e.message)}</div>`;
    return;
  }

  el.innerHTML = `
    <div class="ybw-comm-section-title"><i class="fa fa-users"></i> Yearbook Staff Page</div>
    <div class="ybw-cb-builder">
      <div class="ybw-honors-hint">The poem, each staff member with a photo, and the two moderators with their shared photo.</div>
      <div class="ybw-field">
        <label class="ybw-label" for="staffPoemInput">Poem text</label>
        <textarea id="staffPoemInput" class="ybw-content-textarea yb-boxed" style="min-height:160px;" maxlength="5000" placeholder="Enter the poem shown beside the staff photos…">${esc(data.poem_text)}</textarea>
      </div>
      <div class="ybw-label" style="margin-top:18px;">Staff members</div>
      <div id="staffList" class="yb-staff-list"></div>
      <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="addStaffRow()"><i class="fa fa-plus"></i> Add Staff Member</button>

      <div class="ybw-label" style="margin-top:24px;">Moderators</div>
      <div class="yb-moderators">
        ${slotHTML({ type: 'moderators', url: data.moderators_photo, label: 'Moderators photo', icon: 'fa-user-group', cls: 'yb-class-slot' })}
        <div class="ybw-field-row" style="flex:1;margin:0;">
          <div class="ybw-field"><label class="ybw-label" for="staffMod1Input">Moderator 1</label>
            <input type="text" id="staffMod1Input" class="ybw-select" maxlength="120" value="${esc(data.moderator1_name)}" placeholder="Full name"></div>
          <div class="ybw-field"><label class="ybw-label" for="staffMod2Input">Moderator 2</label>
            <input type="text" id="staffMod2Input" class="ybw-select" maxlength="120" value="${esc(data.moderator2_name)}" placeholder="Full name"></div>
          <div class="ybw-field"><label class="ybw-label" for="staffModLabelInput">Label</label>
            <input type="text" id="staffModLabelInput" class="ybw-select" maxlength="120" value="${esc(data.moderator_label)}" placeholder="Handumanan Moderators"></div>
        </div>
      </div>

      <div class="ybw-cb-save-bar">
        <button class="ybw-btn ybw-btn-primary" onclick="saveStaffPage(this)"><i class="fa fa-floppy-disk"></i> Save Staff Page</button>
      </div>
    </div>`;

  state.staffRows = 0;
  const staff = data.staff || [];
  (staff.length ? staff : [{}]).forEach(s => addStaffRow(s.name, s.photo));
}

window.addStaffRow = function (name = '', photo = null) {
  const i = state.staffRows++;
  $('staffList').insertAdjacentHTML('beforeend', `
    <div class="yb-staff-row" data-idx="${i}">
      ${slotHTML({ type: 'staff', resolver: `staff:${i}`, url: photo, label: 'Photo', icon: 'fa-user', cls: 'yb-staff-slot' })}
      <input type="text" class="ybw-select staff-name-input" data-idx="${i}" value="${esc(name)}" maxlength="120" placeholder="Staff member name" aria-label="Staff member name">
      <button class="ybw-btn ybw-btn-danger ybw-btn-sm" onclick="this.closest('.yb-staff-row').remove()" aria-label="Remove staff member"><i class="fa fa-trash"></i></button>
    </div>`);
};

window.saveStaffPage = function (button) {
  if (!requireYear()) return;
  const staff = Array.from(document.querySelectorAll('.staff-name-input'))
    .map(input => ({ name: input.value.trim() }))
    .filter(s => s.name);

  return busy(button, 'Saving…', async () => {
    const data = await api(R.staff, {
      method: 'POST',
      body: {
        batch_year:      getYear(),
        staff,
        poem_text:       val('staffPoemInput'),
        moderator1_name: val('staffMod1Input').trim(),
        moderator2_name: val('staffMod2Input').trim(),
        moderator_label: val('staffModLabelInput').trim(),
      },
    });
    toast(data.message || 'Staff page saved.', 'success');
  });
};

// ─── Step 3 — verses ──────────────────────────────────────────────────────────

async function loadVersesPanel() {
  const el = panel('verses');
  el.innerHTML = '<div class="yb-loading"><i class="fa fa-spinner fa-spin"></i> Loading…</div>';

  let data;
  try {
    data = await api(withQuery(R.verses, { batch_year: getYear() }));
  } catch (e) {
    el.innerHTML = `<div class="yb-empty">${esc(e.message)}</div>`;
    return;
  }

  const column = (side, label) => `
    <div class="ybw-field" style="flex:1 1 280px;">
      <label class="ybw-label" for="verses${side}TitleInput">${label} title</label>
      <input type="text" id="verses${side}TitleInput" class="ybw-select" maxlength="120" value="${esc(data[`${side.toLowerCase()}_title`])}" placeholder="e.g. One Friend">
      <label class="ybw-label" for="verses${side}TextInput" style="margin-top:10px;">${label} text</label>
      <textarea id="verses${side}TextInput" class="ybw-content-textarea yb-boxed" style="min-height:220px;" maxlength="5000" placeholder="Lyrics, poem or verse…">${esc(data[`${side.toLowerCase()}_text`])}</textarea>
    </div>`;

  el.innerHTML = `
    <div class="ybw-comm-section-title"><i class="fa fa-music"></i> Verses Page</div>
    <div class="ybw-cb-builder">
      <div class="ybw-honors-hint">Two side-by-side text blocks, each with its own title, printed right after the staff page. The page is left out while both are empty.</div>
      <div class="ybw-field-row">${column('Left', 'Left')}${column('Right', 'Right')}</div>
      <div class="ybw-cb-save-bar">
        <button class="ybw-btn ybw-btn-primary" onclick="saveVerses(this)"><i class="fa fa-floppy-disk"></i> Save Verses</button>
      </div>
    </div>`;
}

window.saveVerses = function (button) {
  if (!requireYear()) return;
  return busy(button, 'Saving…', async () => {
    const data = await api(R.verses, {
      method: 'POST',
      body: {
        batch_year:  getYear(),
        left_title:  val('versesLeftTitleInput').trim(),
        left_text:   val('versesLeftTextInput'),
        right_title: val('versesRightTitleInput').trim(),
        right_text:  val('versesRightTextInput'),
      },
    });
    toast(data.message || 'Verses saved.', 'success');
  });
};

// ─── Step 3 — events album ────────────────────────────────────────────────────

async function loadEventsPanel() {
  const el = panel('events');
  if (!el.querySelector('#ybEventsList')) {
    el.innerHTML = `
      <div class="ybw-comm-section-title"><i class="fa fa-camera-retro"></i> Events Album ${esc(getYear())}</div>
      <div class="ybw-cb-builder">
        <div class="ybw-honors-hint">
          One document for the year with the pictures of every event. Add each event, then drop its pictures in.
          The album is a separate PDF: alumni of this batch can open it from <strong>My Yearbooks</strong>, and you can print it from here.
        </div>
        <div class="yb-event-new">
          <input type="text" id="ybEventTitle" class="ybw-select" maxlength="150" placeholder="Event name, e.g. Intramurals" aria-label="Event name">
          <input type="date" id="ybEventDate" class="ybw-select" aria-label="Event date">
          <button class="ybw-btn ybw-btn-primary" onclick="addEvent(this)"><i class="fa fa-plus"></i> Add Event</button>
          <span style="flex:1;"></span>
          <button class="ybw-btn ybw-btn-outline" onclick="openEventsAlbum(false)"><i class="fa fa-eye"></i> Preview Album</button>
          <button class="ybw-btn ybw-btn-outline" onclick="openEventsAlbum(true)"><i class="fa fa-download"></i> Download PDF</button>
        </div>
        <div id="ybEventsList"></div>
      </div>`;
  }

  const list = $('ybEventsList');
  let events = [];
  try {
    events = (await api(withQuery(R.events, { batch_year: getYear() }))).events || [];
  } catch (e) {
    list.innerHTML = `<div class="yb-empty">${esc(e.message)}</div>`;
    return;
  }

  if (!events.length) {
    list.innerHTML = '<div class="yb-empty"><i class="fa fa-camera-retro"></i><strong>No events yet</strong>Add the first event of the year above.</div>';
    return;
  }

  list.innerHTML = events.map(ev => `
    <div class="yb-event" data-id="${ev.id}">
      <div class="yb-event-fields">
        <input type="text" class="ybw-select yb-event-title" value="${esc(ev.title)}" maxlength="150" aria-label="Event name">
        <input type="date" class="ybw-select yb-event-date" value="${esc(ev.event_date)}" aria-label="Event date">
        <button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="saveEvent(${ev.id}, this)"><i class="fa fa-floppy-disk"></i> Save</button>
        <button class="ybw-btn ybw-btn-danger ybw-btn-sm" onclick="deleteEvent(${ev.id}, this)" aria-label="Delete event"><i class="fa fa-trash"></i></button>
      </div>
      <textarea class="ybw-honor-message yb-event-desc" maxlength="1000" placeholder="Short description (optional)…" aria-label="Event description">${esc(ev.description)}</textarea>
      <div class="yb-gallery" data-gallery="event-${ev.id}">
        ${ev.photos.map((p, n) => slotHTML({ type: 'event', params: { photo_id: p.id }, url: p.url, label: `${ev.title} — picture ${n + 1}`, swap: `event-${ev.id}` })).join('')}
        ${slotHTML({ type: 'event', params: { event_id: ev.id }, add: true, label: 'Add pictures', icon: 'fa-plus', cls: 'yb-slot-add' })}
      </div>
    </div>`).join('');
}

window.addEvent = function (button) {
  if (!requireYear()) return;
  const title = val('ybEventTitle').trim();
  if (!title) { toast('Type the event name first.', 'error'); $('ybEventTitle').focus(); return; }

  return busy(button, 'Adding…', async () => {
    const data = await api(R.events, { method: 'POST', body: { batch_year: getYear(), title, event_date: val('ybEventDate') || null } });
    $('ybEventTitle').value = '';
    $('ybEventDate').value  = '';
    toast(data.message || 'Event added.', 'success');
    await loadEventsPanel();
  });
};

window.saveEvent = function (id, button) {
  const card = button.closest('.yb-event');
  return busy(button, 'Saving…', async () => {
    const data = await api(`${R.events}/${id}`, {
      method: 'PUT',
      body: {
        title:       card.querySelector('.yb-event-title').value.trim(),
        event_date:  card.querySelector('.yb-event-date').value || null,
        description: card.querySelector('.yb-event-desc').value,
      },
    });
    toast(data.message || 'Event saved.', 'success');
  });
};

window.deleteEvent = function (id, button) {
  if (!confirm('Delete this event and all of its pictures?')) return;
  return busy(button, '', async () => {
    const data = await api(`${R.events}/${id}`, { method: 'DELETE' });
    toast(data.message || 'Event removed.', 'success');
    await loadEventsPanel();
  });
};

window.openEventsAlbum = async function (download) {
  if (!requireYear()) return;
  const query = { batch_year: getYear() };
  if (download) query.download = 1;
  const url = withQuery(R.eventsAlbum, query);

  if (download) { window.location.href = url; return; }

  showPreview(`Events Album ${getYear()}`, 'Compiling the event pictures…', false);
  try {
    const res = await request(url);
    setPreviewPdf(await res.blob());
  } catch (e) {
    closePreviewModal();
    toast(e.message, 'error');
  }
};

// ─── Step 3 — page text ───────────────────────────────────────────────────────

async function loadTextPanel() {
  const el      = panel('page_text');
  const content = await ensureContent();
  if (!content) return;

  const field = f => {
    const value = content.text[f.key] ?? '';
    const input = f.type === 'textarea'
      ? `<textarea class="ybw-content-textarea yb-boxed yb-text-input" data-key="${f.key}" rows="${Math.min(12, Math.max(3, value.split('\n').length + 1))}" maxlength="6000">${esc(value)}</textarea>`
      : `<input type="text" class="ybw-select yb-text-input" data-key="${f.key}" value="${esc(value)}" maxlength="300">`;
    return `
      <div class="yb-text-field">
        <div class="yb-text-label">
          <label>${esc(f.label)}</label>
          <button type="button" class="yb-link" onclick="resetTextField('${f.key}')" title="Put back the original wording">Reset</button>
        </div>
        ${input}
        ${f.help ? `<div class="ybw-hint" style="margin:4px 0 0;">${esc(f.help)}</div>` : ''}
      </div>`;
  };

  el.innerHTML = `
    <div class="ybw-comm-section-title"><i class="fa fa-font"></i> Page Text</div>
    <div class="ybw-cb-builder">
      <div class="ybw-honors-hint">
        Every heading, label and fixed paragraph in the yearbook can be reworded here.
        Write <code>{year}</code> where the batch year should appear and <code>{ordinal}</code> for the commencement number.
      </div>
      ${content.schema.map((group, n) => `
        <details class="yb-text-group" ${n === 0 ? 'open' : ''}>
          <summary><i class="fa ${esc(group.icon)}"></i> ${esc(group.group)}</summary>
          <div class="yb-text-fields">${group.fields.map(field).join('')}</div>
        </details>`).join('')}
      <div class="ybw-cb-save-bar">
        <button class="ybw-btn ybw-btn-primary" onclick="saveText(this)"><i class="fa fa-floppy-disk"></i> Save Page Text</button>
      </div>
    </div>`;
}

window.resetTextField = function (key) {
  const field = state.content.schema.flatMap(g => g.fields).find(f => f.key === key);
  const input = document.querySelector(`.yb-text-input[data-key="${key}"]`);
  if (field && input) { input.value = field.default; input.focus(); }
};

window.saveText = function (button) {
  if (!requireYear()) return;
  const text = {};
  document.querySelectorAll('.yb-text-input').forEach(input => { text[input.dataset.key] = input.value; });

  return busy(button, 'Saving…', async () => {
    await api(R.content, { method: 'POST', body: { batch_year: getYear(), text } });
    Object.assign(state.content.text, text);
    toast('Page text saved.', 'success');
  });
};

// ─── Step 3 — fonts & style ───────────────────────────────────────────────────

async function loadFontsPanel() {
  const el      = panel('fonts');
  const content = await ensureContent();
  if (!content) return;

  const { style, fonts } = content;
  const picker = (role, label, help) => `
    <div class="ybw-field" style="flex:1 1 240px;">
      <label class="ybw-label" for="ybFont-${role}">${label}</label>
      <select id="ybFont-${role}" class="ybw-select">
        ${Object.entries(fonts[role]).map(([key, name]) => `<option value="${esc(key)}" ${key === style[`font_${role}`] ? 'selected' : ''}>${esc(name)}</option>`).join('')}
      </select>
      <div class="ybw-hint" style="margin:4px 0 0;">${help}</div>
    </div>`;

  el.innerHTML = `
    <div class="ybw-comm-section-title"><i class="fa fa-palette"></i> Fonts &amp; Style</div>
    <div class="ybw-cb-builder">
      <div class="ybw-honors-hint">Choose the typefaces, text size and accent colour of the yearbook. Use <strong>Build &amp; Preview</strong> in Step 4 to see the result.</div>
      <div class="ybw-field-row">
        ${picker('script', 'Decorative headings', 'Cover title, page titles, section names.')}
        ${picker('serif', 'Names & quotations', 'Graduate names, poems, verses, cover story.')}
        ${picker('sans', 'Body text', 'Messages, programme, lists and captions.')}
      </div>
      <div class="ybw-field-row" style="margin-top:14px;">
        <div class="ybw-field" style="flex:1 1 240px;">
          <label class="ybw-label" for="ybFontScale">Reading text size — <strong id="ybFontScaleValue">${style.font_scale}%</strong></label>
          <input type="range" id="ybFontScale" min="90" max="110" step="1" value="${style.font_scale}"
                 oninput="document.getElementById('ybFontScaleValue').textContent = this.value + '%'">
          <div class="ybw-hint" style="margin:4px 0 0;">Applies to paragraphs and lists. Headings keep their size so pages stay within one sheet.</div>
        </div>
        <div class="ybw-field" style="flex:0 0 200px;">
          <label class="ybw-label" for="ybAccent">Accent colour</label>
          <div style="display:flex;gap:10px;align-items:center;">
            <input type="color" id="ybAccent" value="${esc(style.accent_color)}" style="width:54px;height:42px;padding:2px;border:1.5px solid var(--border);border-radius:10px;background:var(--surface);cursor:pointer;">
            <button type="button" class="yb-link" onclick="document.getElementById('ybAccent').value = '#9b1c1c'">School maroon</button>
          </div>
        </div>
      </div>
      <div class="ybw-cb-save-bar">
        <button class="ybw-btn ybw-btn-primary" onclick="saveFonts(this)"><i class="fa fa-floppy-disk"></i> Save Fonts &amp; Style</button>
      </div>
    </div>`;
}

window.saveFonts = function (button) {
  if (!requireYear()) return;
  const style = {
    font_script:  val('ybFont-script'),
    font_serif:   val('ybFont-serif'),
    font_sans:    val('ybFont-sans'),
    font_scale:   parseInt(val('ybFontScale'), 10),
    accent_color: val('ybAccent'),
  };

  return busy(button, 'Saving…', async () => {
    await api(R.content, { method: 'POST', body: { batch_year: getYear(), style } });
    Object.assign(state.content.style, style);
    toast('Fonts and style saved.', 'success');
  });
};

// ─── Step 3 — page pictures ───────────────────────────────────────────────────

async function loadPageImagesPanel() {
  const el = panel('page_images');
  el.innerHTML = '<div class="yb-loading"><i class="fa fa-spinner fa-spin"></i> Loading…</div>';

  // Always refetch: these pictures can change from this very panel.
  await loadContent();
  const content = state.content;
  if (!content) { el.innerHTML = ''; return; }

  el.innerHTML = `
    <div class="ybw-comm-section-title"><i class="fa fa-panorama"></i> Page Pictures</div>
    <div class="ybw-cb-builder">
      <div class="ybw-honors-hint">
        The cover, backgrounds and other artwork of the yearbook pages. A picture you add here is used for
        <strong>Batch ${esc(getYear())}</strong> only; removing it brings back the shared default.
      </div>
      <div class="yb-page-grid">
        ${content.page_images.map(p => `
          <div class="yb-page-card">
            ${slotHTML({ type: 'page', params: { slot: p.slot }, url: p.url, label: p.label, icon: 'fa-image', cls: 'yb-page-slot' })}
            <div class="yb-page-name">${esc(p.label)}</div>
            <div class="yb-page-hint">${esc(p.hint)}</div>
            <span class="yb-page-tag${p.custom ? ' custom' : ''}">${p.custom ? 'This batch only' : (p.url ? 'Shared default' : 'Not set')}</span>
          </div>`).join('')}
      </div>
    </div>`;
}

// ─── Step 4 — checklist, preview, print, publish ──────────────────────────────

function updatePrintHint() {
  const hint = $('printModeHint');
  if (!hint) return;
  hint.innerHTML = getPrintMode() === 'duplex'
    ? '<i class="fa fa-book-open"></i> Pages are arranged as left and right pages of a bound book and the PDF asks the printer to print on <strong>both sides, flipping on the long edge</strong>. A blank page is added at the end if needed so the book ends on a full sheet.'
    : '<i class="fa fa-file"></i> One page per sheet. Graduate pages simply alternate their left/right design.';
}

window.onPrintModeChange = async function (mode) {
  updatePrintHint();
  if (!getYear()) return;
  try {
    await api(R.content, { method: 'POST', body: { batch_year: getYear(), print_mode: mode } });
    if (state.content) state.content.print_mode = mode;
  } catch (e) {
    toast(e.message, 'error');
  }
};

async function loadBuildStep() {
  $('bsBatch').textContent  = getYear() || '—';
  $('bsStrand').textContent = getStrand() || 'All Strands';
  $('bsGrads').textContent  = '…';
  $('bsReady').textContent  = '…';
  updatePrintHint();

  const el = $('ybChecklist');
  el.innerHTML = '<div class="yb-loading"><i class="fa fa-spinner fa-spin"></i> Checking the yearbook contents…</div>';

  try {
    const query = { batch_year: getYear() };
    if (getStrand()) query.strand = getStrand();
    const [check, grads] = await Promise.all([
      api(withQuery(R.checklist, query)),
      api(withQuery(R.graduates, query)),
    ]);

    state.gradCount = grads.total || 0;
    $('bsGrads').textContent = `${state.gradCount} graduate${state.gradCount === 1 ? '' : 's'}`;

    const items = check.items || [];
    const done  = items.filter(i => i.status === 'ok').length;
    $('bsReady').textContent = `${done} / ${items.length}`;

    const icon = { ok: 'fa-circle-check', missing: 'fa-circle-exclamation', optional: 'fa-circle-minus' };
    el.innerHTML = `
      <div class="yb-checklist-hd">
        <span><i class="fa fa-list-check"></i> Contents checklist</span>
        <span class="yb-checklist-legend">
          <span class="ok"><i class="fa fa-circle-check"></i> ready</span>
          <span class="missing"><i class="fa fa-circle-exclamation"></i> needs attention</span>
          <span class="optional"><i class="fa fa-circle-minus"></i> optional page, left out</span>
        </span>
      </div>
      <div class="yb-checklist-grid">
        ${items.map(i => `
          <div class="yb-check ${i.status}">
            <i class="fa ${icon[i.status] || icon.optional}"></i>
            <div class="yb-check-text"><strong>${esc(i.label)}</strong><span>${esc(i.detail)}</span></div>
            ${i.status === 'ok' ? '' : `<button type="button" class="yb-link" onclick="ybFix('${esc(i.tab)}')">Fix</button>`}
          </div>`).join('')}
      </div>`;
  } catch (e) {
    el.innerHTML = `<div class="yb-empty">${esc(e.message)}</div>`;
    $('bsGrads').textContent = '—';
    $('bsReady').textContent = '—';
  }
}

// Jump from a checklist item to the place that fixes it.
window.ybFix = function (tab) {
  if (tab === 'step2') { goToStep(2); return; }
  state.selectedType = tab;
  goToStep(3);
};

const BUILD_STAGES = [
  ['fa-users', 'Compiling graduate records'],
  ['fa-images', 'Placing pictures'],
  ['fa-font', 'Applying text and fonts'],
  ['fa-layer-group', 'Laying out pages'],
  ['fa-file-pdf', 'Rendering PDF'],
];
let buildTicker = null;

function showPreview(title, subtitle, withStages) {
  const modal = $('previewModal');
  // Keep the modal a direct child of <body> so position:fixed is relative to the viewport.
  if (modal.parentElement !== document.body) document.body.appendChild(modal);

  const frame = $('previewFrame');
  frame.onload = null;
  frame.style.display = 'none';
  frame.src = 'about:blank';

  $('previewTitle').textContent     = title;
  $('previewActions').style.display = 'none';
  $('previewHint').innerHTML        = '<i class="fa fa-gear fa-spin"></i> Working…';
  modal.dataset.kind                = withStages ? 'yearbook' : 'album';

  const loading = $('previewLoading');
  loading.style.display = 'block';
  loading.innerHTML = `
    <div class="yb-build">
      <div class="yb-build-icon"><i class="fa fa-book-open"></i></div>
      <div class="yb-build-title">${esc(title)}</div>
      <div class="yb-build-sub">${esc(subtitle)}</div>
      ${withStages ? `<div class="yb-build-stages">${BUILD_STAGES.map(([icon, label], n) => `
        <div class="yb-build-stage" data-stage="${n}"><i class="fa ${icon}"></i><span>${label}</span></div>`).join('')}</div>` : ''}
      <div class="yb-build-bar"><div id="ybBuildFill"></div></div>
    </div>`;
  modal.style.display = 'flex';

  clearInterval(buildTicker);
  let pct = 0;
  buildTicker = setInterval(() => {
    pct = Math.min(pct + 2, 94);
    const fill = $('ybBuildFill');
    if (fill) fill.style.width = pct + '%';
    const active = Math.floor(pct / (100 / BUILD_STAGES.length));
    document.querySelectorAll('.yb-build-stage').forEach(row => {
      const n = parseInt(row.dataset.stage, 10);
      row.classList.toggle('done', n < active);
      row.classList.toggle('active', n === active);
    });
  }, 300);
}

function setPreviewPdf(blob) {
  clearInterval(buildTicker);
  if (state.previewUrl) URL.revokeObjectURL(state.previewUrl);
  state.previewUrl = URL.createObjectURL(blob);

  const frame    = $('previewFrame');
  const yearbook = $('previewModal').dataset.kind === 'yearbook';
  frame.onload = () => {
    $('previewLoading').style.display = 'none';
    frame.style.display               = 'block';
    $('previewActions').style.display = 'flex';
    $('publishBtn').style.display     = yearbook ? '' : 'none';
    $('previewHint').innerHTML        = yearbook
      ? '<i class="fa fa-circle-info"></i> Review the pages, then print or publish.'
      : '<i class="fa fa-circle-info"></i> The album is shared with this batch automatically.';
  };
  frame.src = state.previewUrl + '#toolbar=0&navpanes=0&view=FitH';
}

window.closePreviewModal = function () {
  clearInterval(buildTicker);
  $('previewModal').style.display = 'none';
  $('previewFrame').src = 'about:blank';
};

const buildPayload = () => ({ batch_year: getYear(), strand: getStrand(), paper_size: getPaperSize(), print_mode: getPrintMode() });

window.buildPreview = async function () {
  if (!requireYear()) return;

  showPreview(`Yearbook ${getYear()}${getStrand() ? ' – ' + getStrand() : ''}`, 'Assembling pages, pictures and text into the PDF', true);
  $('buildPreviewBtn').disabled = true;

  try {
    const res = await request(R.print, { method: 'POST', body: buildPayload() });
    setPreviewPdf(await res.blob());
  } catch (e) {
    closePreviewModal();
    toast(e.message, 'error');
  } finally {
    $('buildPreviewBtn').disabled = false;
  }
};

window.printFromPreview = function () {
  const frame = $('previewFrame');
  if (!state.previewUrl || frame.style.display === 'none') { toast('The preview is not ready yet.', 'error'); return; }

  try {
    frame.contentWindow.focus();
    frame.contentWindow.print();
    if (getPrintMode() === 'duplex') {
      toast('In the print dialog, keep “Print on both sides” on and choose “Flip on long edge”.', 'info');
    }
  } catch (e) {
    // Some browsers block printing an embedded PDF: open it in its own tab instead.
    window.open(state.previewUrl, '_blank');
  }
};

window.generateAndSave = async function () {
  if (!requireYear()) return;

  const progress = $('genProgress');
  const fill     = $('genProgressFill');
  progress.style.display = 'block';
  $('genProgressLabel').textContent = 'Publishing to the library…';
  fill.style.width = '40%';
  $('genResult').innerHTML = '';

  await busy($('publishBtn'), 'Publishing…', async () => {
    const data = await api(R.generate, { method: 'POST', body: buildPayload() });
    fill.style.width = '100%';

    upsertLibraryRow({ ...data, batch_year: getYear(), strand: getStrand() });
    $('genResult').innerHTML = `
      <div class="yb-result">
        <div class="yb-result-title"><i class="fa fa-circle-check"></i> ${data.updated ? 'Yearbook republished' : 'Yearbook published'}</div>
        <div class="yb-result-text"></div>
        <a href="${esc(data.download_url)}" class="ybw-btn ybw-btn-outline ybw-btn-sm" data-turbo="false"><i class="fa fa-download"></i> Download PDF</a>
      </div>`;
    $('genResult').querySelector('.yb-result-text').textContent = data.message;

    closePreviewModal();
    toast(data.updated ? 'Yearbook republished.' : 'Yearbook published. Alumni can now download it.', 'success');
  });

  progress.style.display = 'none';
};

// ─── Published yearbooks ──────────────────────────────────────────────────────

function libraryRowHTML(y) {
  const destroy = R.destroy.replace('__ID__', y.yearbook_id);
  return `
    <div class="ybw-lib-row" data-id="${y.yearbook_id}" data-title="${esc(y.title.toLowerCase())}">
      <input type="checkbox" class="ybw-lib-check" value="${y.yearbook_id}" onchange="ybUpdateBulk()" aria-label="Select ${esc(y.title)}">
      <div class="ybw-lib-icon"><i class="fa fa-file-pdf"></i></div>
      <div class="ybw-lib-info">
        <div class="ybw-lib-title">${esc(y.title)}</div>
        <div class="ybw-lib-meta">Batch ${esc(y.batch_year)} &middot; ${esc(y.size)} &middot; ${y.downloads} download${y.downloads === 1 ? '' : 's'} &middot; updated just now</div>
      </div>
      <div class="ybw-lib-actions">
        <button type="button" class="ybw-btn ybw-btn-sm ybw-btn-outline" onclick="editYearbook('${esc(y.batch_year)}', '${esc(y.strand)}')"><i class="fa fa-pen-to-square"></i> Edit</button>
        <a href="${esc(y.download_url)}" class="ybw-btn ybw-btn-sm ybw-btn-outline" data-turbo="false"><i class="fa fa-download"></i> Download</a>
        <form method="POST" action="${esc(destroy)}" onsubmit="return confirm('Delete this yearbook? Alumni will no longer be able to download it.')" style="display:inline">
          <input type="hidden" name="_token" value="${esc(meta('csrf-token'))}">
          <input type="hidden" name="_method" value="DELETE">
          <button type="submit" class="ybw-btn ybw-btn-sm ybw-btn-danger" aria-label="Delete ${esc(y.title)}"><i class="fa fa-trash"></i></button>
        </form>
      </div>
    </div>`;
}

// A republished yearbook replaces its row; a new one goes to the top.
function upsertLibraryRow(y) {
  const list = $('ybLibrary');
  list.querySelector('.ybw-lib-empty')?.remove();
  list.querySelector(`.ybw-lib-row[data-id="${y.yearbook_id}"]`)?.remove();
  list.insertAdjacentHTML('afterbegin', libraryRowHTML(y));
  ybUpdateBulk();
}

const libraryChecks = () => Array.from(document.querySelectorAll('#ybLibrary .ybw-lib-check'))
  .filter(c => c.closest('.ybw-lib-row').style.display !== 'none');

window.ybUpdateBulk = function () {
  const total   = document.querySelectorAll('#ybLibrary .ybw-lib-row').length;
  const boxes   = libraryChecks();
  const checked = boxes.filter(c => c.checked).length;

  $('ybLibraryCount').innerHTML   = `<i class="fa fa-book-open"></i> ${total} yearbook${total === 1 ? '' : 's'}`;
  $('ybBulkBar').style.display    = total ? 'flex' : 'none';
  $('ybBulkDelBtn').disabled      = checked === 0;
  $('ybSelCount').textContent     = checked ? `${checked} selected` : '';
  $('ybSelectAll').checked        = boxes.length > 0 && checked === boxes.length;
};

window.ybToggleAll = function (box) {
  libraryChecks().forEach(c => { c.checked = box.checked; });
  ybUpdateBulk();
};

window.filterYearbooks = function (query) {
  const q = query.toLowerCase().trim();
  document.querySelectorAll('#ybLibrary .ybw-lib-row').forEach(row => {
    const show = !q || row.dataset.title.includes(q);
    row.style.display = show ? '' : 'none';
    if (!show) row.querySelector('.ybw-lib-check').checked = false;
  });
  ybUpdateBulk();
};

window.ybBulkDelete = function () {
  const boxes = libraryChecks().filter(c => c.checked);
  if (!boxes.length) return;
  if (!confirm(`Delete ${boxes.length} selected yearbook${boxes.length === 1 ? '' : 's'}? This cannot be undone.`)) return;

  return busy($('ybBulkDelBtn'), 'Deleting…', async () => {
    const data = await api(R.bulkDestroy, { method: 'POST', body: { ids: boxes.map(c => c.value) } });
    boxes.forEach(c => c.closest('.ybw-lib-row').remove());
    if (!document.querySelector('#ybLibrary .ybw-lib-row')) {
      $('ybLibrary').innerHTML = '<div class="ybw-lib-empty"><i class="fa fa-book"></i><p>No yearbooks yet. Build one above and publish it.</p></div>';
    }
    ybUpdateBulk();
    toast(data.message || 'Yearbooks deleted.', 'success');
  });
};

// Reopen a published batch in the builder to change its pictures or text.
window.editYearbook = async function (year, strand) {
  const yearSelect = $('sharedBatchYear');
  if (![...yearSelect.options].some(o => o.value === String(year))) {
    toast(`Batch ${year} has no alumni records, so it cannot be opened in the builder.`, 'error');
    return;
  }

  yearSelect.value = String(year);
  const strandSelect = $('sharedStrand');
  strandSelect.value = [...strandSelect.options].some(o => o.value === strand) ? strand : '';

  await onBatchYearChange(String(year));
  goToStep(3);
  toast(`Editing Batch ${year}. Change any picture or text, then use Step 4 to publish again — the published copy is replaced.`, 'info');
};

// ─── Start-up ─────────────────────────────────────────────────────────────────

listen($('previewModal'), 'click', e => { if (e.target === $('previewModal')) closePreviewModal(); });

ybUpdateBulk();
updatePrintHint();

})();
