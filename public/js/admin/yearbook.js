'use strict';

/*
 * Yearbook Builder
 *
 * Turbo re-runs this file every time the page is visited, so all state lives
 * inside this closure (fresh per visit) and document-level listeners are tied
 * to an AbortController that the next visit cancels.
 */
(function () {

if (!document.getElementById('ybEditorApp')) return;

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
  if (type === 'error') state.errorCount = (state.errorCount || 0) + 1;
  else if (state.autoSaving || state.batchSaving) return;   // one message per Save; automatic saves only change the label
  else if (type === 'success' && state.dirty && !$('ybApp')?.hidden) setSaveState('saved');
  // The same top-centre pop-up as the rest of the portal (js/notice.js).
  window.notify?.(message, type, { id: 'ybToast' });
}
window.showYbToast = toast;

// Building PDFs (whole book, print copy, page preview, events album) can take minutes.
const SLOW_ROUTES = () => [R.generate, R.print, R.previewPage, R.eventsAlbum].filter(Boolean);
// Requests that change nothing in the yearbook (previews, the AI writer).
const NO_STATUS_REFRESH = () => [R.print, R.previewPage, R.ai].filter(Boolean);

// After a save, upload or removal the page dots, "ready" count and checklist
// update by themselves (once, shortly after a burst of changes).
let statusTimer = null;
function refreshStatusSoon() {
  clearTimeout(statusTimer);
  statusTimer = setTimeout(() => { if (!$('ybApp')?.hidden) loadBuildStep(); }, 700);
}

async function request(url, { method = 'GET', body = null, form = null, timeout = null } = {}) {
  const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': meta('csrf-token'), 'X-Requested-With': 'XMLHttpRequest' };
  let payload = form;
  if (body) {
    headers['Content-Type'] = 'application/json';
    payload = JSON.stringify(body);
  }
  const limit = timeout ?? (SLOW_ROUTES().some(r => url.startsWith(r)) ? 300000 : 60000);

  let res;
  try {
    res = await fetch(url, { method, headers, body: payload, signal: AbortSignal.timeout(limit) });
  } catch (e) {
    if (e.name === 'TimeoutError') {
      throw new Error('The server is taking too long to answer. Check your connection and try again; your saved work is safe.');
    }
    throw new Error('Could not reach the server. Check your connection and try again.');
  }

  if (res.ok && method !== 'GET' && !NO_STATUS_REFRESH().some(r => url.startsWith(r))) refreshStatusSoon();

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
    o.caption !== undefined ? `data-caption="${esc(o.caption)}"` : '',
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
    // The page design is drawn again from the loaded content when you come back
    // to the page; without this the new picture "vanished" until a reload.
    const entry = state.content?.page_images.find(p => p.slot === slotParams(slot).slot);
    if (entry) { entry.url = url; entry.custom = !!custom; }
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
      if (slot === selected) selectSlot(slot);   // refresh Photo Settings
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
  clearSelection();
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
  if (!(window.askConfirm ? await askConfirm(`Remove this picture (${slot.dataset.label})?`, { okText: 'Remove' }) : confirm(`Remove this picture (${slot.dataset.label})?`))) return false;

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
    if (from.dataset.type === 'event') await loadEventsPanel();   // captions move with their pictures
  } catch (e) {
    toast(e.message, 'error');
  } finally {
    from.classList.remove('is-busy'); to.classList.remove('is-busy');
  }
}

// ─── Picture editor (crop, rotate, brightness, filters, caption) ──────────────
// Edits are applied in the browser and the result replaces the slot's picture.
// Saving only changes the draft: nothing reaches the alumni until the yearbook
// (Step 4) or the event is published.

let editor = null;

const ED_PRESETS = {
  none:  { label: 'Original', ops: [] },
  bw:    { label: 'B & W',    ops: [['grayscale', 1]] },
  sepia: { label: 'Sepia',    ops: [['sepia', 0.85]] },
  vivid: { label: 'Vivid',    ops: [['saturate', 1.35], ['contrast', 1.08]] },
  warm:  { label: 'Warm',     ops: [['sepia', 0.25], ['saturate', 1.15]] },
  fade:  { label: 'Faded',    ops: [['contrast', 0.88], ['brightness', 1.06], ['saturate', 0.75]] },
};

const ED_RATIOS = { free: null, '1:1': 1, '4:3': 4 / 3, '3:4': 3 / 4, '16:9': 16 / 9 };

/** Every adjustment as an ordered list of CSS-filter-style operations. */
function editorOps(e) {
  return [
    ['brightness', e.brightness / 100],
    ['contrast',   e.contrast / 100],
    ['saturate',   e.saturation / 100],
    ...ED_PRESETS[e.preset].ops,
  ].filter(([name, v]) => !(v === 1 && name !== 'grayscale' && name !== 'sepia') && !(v === 0 && (name === 'grayscale' || name === 'sepia')));
}

const opsToCss = ops => ops.map(([n, v]) => `${n}(${v})`).join(' ') || 'none';

/** The same operations as one colour matrix (W3C filter-effects definitions). */
function opsToMatrix(ops) {
  // 3x4 affine matrix on 0-255 channels: [r g b offset] per row.
  let m = [[1, 0, 0, 0], [0, 1, 0, 0], [0, 0, 1, 0]];
  const mul = (a, b) => a.map(row => [
    row[0] * b[0][0] + row[1] * b[1][0] + row[2] * b[2][0],
    row[0] * b[0][1] + row[1] * b[1][1] + row[2] * b[2][1],
    row[0] * b[0][2] + row[1] * b[1][2] + row[2] * b[2][2],
    row[0] * b[0][3] + row[1] * b[1][3] + row[2] * b[2][3] + row[3],
  ]);
  for (const [name, v] of ops) {
    let op;
    if (name === 'brightness') op = [[v, 0, 0, 0], [0, v, 0, 0], [0, 0, v, 0]];
    if (name === 'contrast')   { const o = 127.5 * (1 - v); op = [[v, 0, 0, o], [0, v, 0, o], [0, 0, v, o]]; }
    if (name === 'saturate')   op = [
      [0.213 + 0.787 * v, 0.715 - 0.715 * v, 0.072 - 0.072 * v, 0],
      [0.213 - 0.213 * v, 0.715 + 0.285 * v, 0.072 - 0.072 * v, 0],
      [0.213 - 0.213 * v, 0.715 - 0.715 * v, 0.072 + 0.928 * v, 0]];
    if (name === 'grayscale')  { const a = 1 - v; op = [
      [0.2126 + 0.7874 * a, 0.7152 - 0.7152 * a, 0.0722 - 0.0722 * a, 0],
      [0.2126 - 0.2126 * a, 0.7152 + 0.2848 * a, 0.0722 - 0.0722 * a, 0],
      [0.2126 - 0.2126 * a, 0.7152 - 0.7152 * a, 0.0722 + 0.9278 * a, 0]]; }
    if (name === 'sepia')      { const a = 1 - v; op = [
      [0.393 + 0.607 * a, 0.769 - 0.769 * a, 0.189 - 0.189 * a, 0],
      [0.349 - 0.349 * a, 0.686 + 0.314 * a, 0.168 - 0.168 * a, 0],
      [0.272 - 0.272 * a, 0.534 - 0.534 * a, 0.131 + 0.869 * a, 0]]; }
    if (op) m = mul(op, m);
  }
  return m;
}

function applyMatrix(ctx, w, h, m) {
  const img = ctx.getImageData(0, 0, w, h);
  const d = img.data;
  const [r, g, b] = m;
  for (let i = 0; i < d.length; i += 4) {
    const R = d[i], G = d[i + 1], B = d[i + 2];
    d[i]     = R * r[0] + G * r[1] + B * r[2] + r[3];
    d[i + 1] = R * g[0] + G * g[1] + B * g[2] + g[3];
    d[i + 2] = R * b[0] + G * b[1] + B * b[2] + b[3];
  }
  ctx.putImageData(img, 0, 0);   // Uint8ClampedArray clamps to 0-255
}

/** Draw the bitmap turned by the editor's angle and flips. */
function drawTurned(bitmap, e, maxEdge = Infinity) {
  const sideways = e.angle % 180 !== 0;
  const w0 = sideways ? bitmap.height : bitmap.width;
  const h0 = sideways ? bitmap.width : bitmap.height;
  const scale = Math.min(1, maxEdge / Math.max(w0, h0));
  const canvas = document.createElement('canvas');
  canvas.width  = Math.round(w0 * scale);
  canvas.height = Math.round(h0 * scale);
  const ctx = canvas.getContext('2d');
  ctx.translate(canvas.width / 2, canvas.height / 2);
  ctx.rotate(e.angle * Math.PI / 180);
  ctx.scale(e.flipH ? -1 : 1, e.flipV ? -1 : 1);
  const dw = bitmap.width * scale, dh = bitmap.height * scale;
  ctx.drawImage(bitmap, -dw / 2, -dh / 2, dw, dh);
  return canvas;
}

const editorDirty = e => e.angle !== 0 || e.flipH || e.flipV || e.brightness !== 100 || e.contrast !== 100
  || e.saturation !== 100 || e.preset !== 'none' || e.crop.x > 0.001 || e.crop.y > 0.001 || e.crop.w < 0.999 || e.crop.h < 0.999;

function openEditor(slot, tool = 'crop') {
  const img = slot.querySelector('img');
  if (!img) { pickFor(slot); return; }

  closeEditor();
  const isEventPhoto = slot.dataset.type === 'event' && !slot.dataset.add;
  editor = {
    slot, src: img.src, bitmap: null, tool, startTool: tool,
    angle: 0, flipH: false, flipV: false,
    brightness: 100, contrast: 100, saturation: 100, preset: 'none',
    crop: { x: 0, y: 0, w: 1, h: 1 }, ratio: 'free',
    caption: slot.dataset.caption ?? '', captionEditable: isEventPhoto,
  };

  const el = document.createElement('div');
  el.id = 'ybEditor';
  el.className = 'ybw-modal-backdrop yb-editor';
  el.innerHTML = `
    <div class="ybw-modal yb-ed" role="dialog" aria-modal="true" aria-labelledby="ybEdTitle">
      <div class="ybw-modal-hd">
        <span id="ybEdTitle"><i class="fa fa-pen"></i> Edit Photo <small>${esc(slot.dataset.label)}</small></span>
        <button class="ybw-modal-close" data-ed="close" aria-label="Close"><i class="fa fa-xmark"></i></button>
      </div>
      <div class="yb-ed-body">
        <div class="yb-ed-stage" id="ybEdStage">
          <div class="yb-ed-canvas-wrap" id="ybEdWrap">
            <canvas id="ybEdCanvas"></canvas>
            <div class="yb-ed-crop" id="ybEdCrop" hidden>
              <div class="yb-ed-crop-box" id="ybEdCropBox" data-drag="move">
                <span class="yb-ed-grid"></span>
                ${['nw', 'ne', 'sw', 'se', 'n', 's', 'w', 'e'].map(h => `<span class="yb-ed-handle h-${h}" data-drag="${h}"></span>`).join('')}
              </div>
            </div>
          </div>
          <div class="yb-ed-loading" id="ybEdLoading"><i class="fa fa-spinner fa-spin"></i> Loading picture…</div>
        </div>
        <div class="yb-ed-side">
          <div class="yb-ed-tools" role="tablist" aria-label="Editing tools">
            <button class="yb-ed-tool active" data-tool="crop" role="tab" aria-selected="true"><i class="fa fa-crop-simple"></i><span>Crop</span></button>
            <button class="yb-ed-tool" data-tool="rotate" role="tab" aria-selected="false"><i class="fa fa-rotate-right"></i><span>Rotate</span></button>
            <button class="yb-ed-tool" data-tool="light" role="tab" aria-selected="false"><i class="fa fa-sun"></i><span>Brightness</span></button>
            <button class="yb-ed-tool" data-tool="filters" role="tab" aria-selected="false"><i class="fa fa-wand-magic-sparkles"></i><span>Filters</span></button>
          </div>

          <div class="yb-ed-pane" data-pane="crop">
            <div class="yb-ed-label">Shape</div>
            <div class="yb-ed-chips">
              ${Object.keys(ED_RATIOS).map(r => `<button class="yb-ed-chip ${r === 'free' ? 'active' : ''}" data-ratio="${r}">${r === 'free' ? 'Free' : r}</button>`).join('')}
            </div>
            <p class="yb-ed-hint">Drag the box to move it, or drag its corners and edges to resize. The darker area is cut off.</p>
            <button class="ybw-btn ybw-btn-outline ybw-btn-sm" data-ed="crop-reset"><i class="fa fa-expand"></i> Reset crop</button>
          </div>

          <div class="yb-ed-pane" data-pane="rotate" hidden>
            <div class="yb-ed-label">Turn &amp; flip</div>
            <div class="yb-ed-grid2">
              <button class="ybw-btn ybw-btn-outline ybw-btn-sm" data-ed="left"><i class="fa fa-rotate-left"></i> Left</button>
              <button class="ybw-btn ybw-btn-outline ybw-btn-sm" data-ed="right"><i class="fa fa-rotate-right"></i> Right</button>
              <button class="ybw-btn ybw-btn-outline ybw-btn-sm" data-ed="flip-h"><i class="fa fa-arrows-left-right"></i> Flip</button>
              <button class="ybw-btn ybw-btn-outline ybw-btn-sm" data-ed="flip-v"><i class="fa fa-arrows-up-down"></i> Flip</button>
            </div>
          </div>

          <div class="yb-ed-pane" data-pane="light" hidden>
            ${[['brightness', 'Brightness', 50, 150], ['contrast', 'Contrast', 50, 150], ['saturation', 'Saturation', 0, 200]].map(([key, label, min, max]) => `
              <label class="yb-ed-slider">
                <span>${label} <b id="ybEdVal-${key}">100%</b></span>
                <input type="range" min="${min}" max="${max}" value="100" data-adjust="${key}">
              </label>`).join('')}
            <button class="ybw-btn ybw-btn-outline ybw-btn-sm" data-ed="light-reset"><i class="fa fa-arrow-rotate-left"></i> Reset</button>
          </div>

          <div class="yb-ed-pane" data-pane="filters" hidden>
            <div class="yb-ed-filters" id="ybEdFilters">
              ${Object.entries(ED_PRESETS).map(([key, p]) => `
                <button class="yb-ed-filter ${key === 'none' ? 'active' : ''}" data-preset="${key}">
                  <img alt="" style="filter:${opsToCss(p.ops)}"><span>${p.label}</span>
                </button>`).join('')}
            </div>
          </div>

          ${editor.captionEditable ? `
          <label class="yb-ed-caption">
            <span class="yb-ed-label">Caption</span>
            <input type="text" id="ybEdCaption" class="ybw-select" maxlength="200" placeholder="e.g. School Days, Best Days" value="${esc(editor.caption)}">
          </label>` : ''}

          <div class="yb-ed-publish">
            <i class="fa fa-shield-halved"></i>
            <div>
              <strong>Publishing is separate</strong>
              <span>${slot.dataset.type === 'event'
                ? 'Saved changes stay in the draft. Alumni see this picture once its event is published.'
                : 'Saved changes stay in the draft. Alumni see them after you publish the yearbook in Step 4.'}</span>
            </div>
          </div>
        </div>
      </div>
      <div class="ybw-modal-ft">
        <div class="yb-editor-tools">
          <button class="ybw-btn ybw-btn-outline ybw-btn-sm" data-ed="replace"><i class="fa fa-arrow-up-from-bracket"></i> Replace…</button>
          <button class="ybw-btn ybw-btn-danger ybw-btn-sm" data-ed="remove"><i class="fa fa-trash"></i> Remove</button>
        </div>
        <div class="yb-editor-tools">
          <button class="ybw-btn ybw-btn-outline ybw-btn-sm" data-ed="close">Cancel</button>
          <button class="ybw-btn ybw-btn-primary ybw-btn-sm" data-ed="save" disabled><i class="fa fa-floppy-disk"></i> Save Changes</button>
        </div>
      </div>
    </div>`;
  document.body.appendChild(el);

  el.addEventListener('click', async e => {
    if (e.target === el) { closeEditor(); return; }
    const tool = e.target.closest('[data-tool]')?.dataset.tool;
    if (tool) { setEditorTool(tool); return; }
    const ratio = e.target.closest('[data-ratio]')?.dataset.ratio;
    if (ratio) { setEditorRatio(ratio); return; }
    const preset = e.target.closest('[data-preset]')?.dataset.preset;
    if (preset) { editor.preset = preset; el.querySelectorAll('.yb-ed-filter').forEach(b => b.classList.toggle('active', b.dataset.preset === preset)); renderEditor(); return; }

    const action = e.target.closest('[data-ed]')?.dataset.ed;
    if (!action) return;
    if (action === 'close') closeEditor();
    if (action === 'left' || action === 'right') turnEditor(action === 'left' ? -90 : 90);
    if (action === 'flip-h') { editor.flipH = !editor.flipH; renderEditor(); }
    if (action === 'flip-v') { editor.flipV = !editor.flipV; renderEditor(); }
    if (action === 'crop-reset') { editor.crop = { x: 0, y: 0, w: 1, h: 1 }; setEditorRatio('free'); }
    if (action === 'light-reset') {
      Object.assign(editor, { brightness: 100, contrast: 100, saturation: 100 });
      el.querySelectorAll('[data-adjust]').forEach(input => { input.value = 100; });
      renderEditor();
    }
    if (action === 'replace') { const target = editor.slot; closeEditor(); pickFor(target); }
    if (action === 'remove')  { const target = editor.slot; if (await removeSlotPhoto(target)) closeEditor(); }
    if (action === 'save')    await saveEditor(e.target.closest('[data-ed]'));
  });

  el.addEventListener('input', e => {
    const key = e.target.dataset?.adjust;
    if (key) { editor[key] = parseInt(e.target.value, 10); renderEditor(); }
    if (e.target.id === 'ybEdCaption') updateEditorSave();
  });

  bindCropDrag();
  loadEditorImage();
}

async function loadEditorImage() {
  const ed = editor;
  try {
    const blob = await (await fetch(ed.src, { cache: 'reload' })).blob();
    ed.type   = blob.type;
    ed.bitmap = await createImageBitmap(blob);
  } catch (e) {
    if (editor === ed) { toast('The picture could not be loaded for editing.', 'error'); closeEditor(); }
    return;
  }
  if (editor !== ed) { ed.bitmap.close?.(); return; }

  $('ybEdLoading')?.remove();
  // Small thumbnails for the filter buttons.
  const thumb = drawTurned(ed.bitmap, { angle: 0 }, 120).toDataURL('image/jpeg', 0.8);
  document.querySelectorAll('#ybEdFilters img').forEach(i => { i.src = thumb; });
  renderEditor();
  setEditorTool(ed.startTool || 'crop');
}

function setEditorTool(tool) {
  if (!editor) return;
  editor.tool = tool;
  const el = $('ybEditor');
  el.querySelectorAll('.yb-ed-tool').forEach(b => { const on = b.dataset.tool === tool; b.classList.toggle('active', on); b.setAttribute('aria-selected', on); });
  el.querySelectorAll('.yb-ed-pane').forEach(p => { p.hidden = p.dataset.pane !== tool; });
  renderEditor();
}

function setEditorRatio(ratio) {
  editor.ratio = ratio;
  $('ybEditor').querySelectorAll('[data-ratio]').forEach(b => b.classList.toggle('active', b.dataset.ratio === ratio));
  const target = ED_RATIOS[ratio];
  if (target && editor.bitmap) {
    // Largest centred box of that shape inside the current picture.
    const canvas = $('ybEdCanvas');
    const imgRatio = canvas.width / canvas.height;
    let w = 1, h = imgRatio / target;
    if (h > 1) { h = 1; w = target / imgRatio; }
    editor.crop = { x: (1 - w) / 2, y: (1 - h) / 2, w, h };
  }
  renderEditor();
}

function turnEditor(delta) {
  editor.angle = (editor.angle + delta + 360) % 360;
  editor.crop  = { x: 0, y: 0, w: 1, h: 1 };   // the old box no longer matches the picture
  if (editor.ratio !== 'free') setEditorRatio(editor.ratio);
  renderEditor();
}

function renderEditor() {
  const e = editor;
  if (!e?.bitmap) return;
  const stage  = $('ybEdStage');
  const canvas = $('ybEdCanvas');

  const turned = drawTurned(e.bitmap, e, 1400);
  canvas.width  = turned.width;
  canvas.height = turned.height;
  canvas.getContext('2d').drawImage(turned, 0, 0);
  canvas.style.filter = opsToCss(editorOps(e));

  // Fit the canvas inside the stage.
  const maxW = stage.clientWidth - 32, maxH = stage.clientHeight - 32;
  const fit  = Math.min(maxW / canvas.width, maxH / canvas.height, 1);
  const wrap = $('ybEdWrap');
  wrap.style.width  = `${Math.round(canvas.width * fit)}px`;
  wrap.style.height = `${Math.round(canvas.height * fit)}px`;

  const cropped = e.crop.x > 0.001 || e.crop.y > 0.001 || e.crop.w < 0.999 || e.crop.h < 0.999;
  const crop = $('ybEdCrop');
  crop.hidden = !(e.tool === 'crop' || cropped);
  crop.classList.toggle('is-locked', e.tool !== 'crop');
  const box = $('ybEdCropBox');
  box.style.left   = `${e.crop.x * 100}%`;
  box.style.top    = `${e.crop.y * 100}%`;
  box.style.width  = `${e.crop.w * 100}%`;
  box.style.height = `${e.crop.h * 100}%`;

  ['brightness', 'contrast', 'saturation'].forEach(k => { const v = $(`ybEdVal-${k}`); if (v) v.textContent = `${e[k]}%`; });
  updateEditorSave();
}

function updateEditorSave() {
  const button = $('ybEditor')?.querySelector('[data-ed="save"]');
  if (!button || !editor) return;
  const captionChanged = editor.captionEditable && ($('ybEdCaption')?.value.trim() ?? '') !== editor.caption.trim();
  button.disabled = !editor.bitmap || !(editorDirty(editor) || captionChanged);
}

function bindCropDrag() {
  const area = $('ybEdCrop');
  let drag = null;

  area.addEventListener('pointerdown', ev => {
    const kind = ev.target.closest('[data-drag]')?.dataset.drag;
    if (!kind || editor.tool !== 'crop') return;
    ev.preventDefault();
    const rect = area.getBoundingClientRect();
    drag = { kind, rect, start: { x: ev.clientX, y: ev.clientY }, crop: { ...editor.crop } };
    area.setPointerCapture(ev.pointerId);
  });

  area.addEventListener('pointermove', ev => {
    if (!drag) return;
    const dx = (ev.clientX - drag.start.x) / drag.rect.width;
    const dy = (ev.clientY - drag.start.y) / drag.rect.height;
    const c  = { ...drag.crop };
    const MIN = 0.06;

    if (drag.kind === 'move') {
      c.x = Math.min(Math.max(0, c.x + dx), 1 - c.w);
      c.y = Math.min(Math.max(0, c.y + dy), 1 - c.h);
    } else {
      if (drag.kind.includes('w')) { const nx = Math.min(Math.max(0, c.x + dx), c.x + c.w - MIN); c.w += c.x - nx; c.x = nx; }
      if (drag.kind.includes('e')) { c.w = Math.min(Math.max(MIN, c.w + dx), 1 - c.x); }
      if (drag.kind.includes('n')) { const ny = Math.min(Math.max(0, c.y + dy), c.y + c.h - MIN); c.h += c.y - ny; c.y = ny; }
      if (drag.kind.includes('s')) { c.h = Math.min(Math.max(MIN, c.h + dy), 1 - c.y); }

      // Keep a fixed shape: derive the height from the width (in pixels).
      const target = ED_RATIOS[editor.ratio];
      if (target) {
        const pxRatio = drag.rect.width / drag.rect.height;
        let h = c.w * pxRatio / target;
        if (drag.kind.includes('n')) {
          const bottom = c.y + c.h;
          h = Math.min(h, bottom);
          c.y = bottom - h;
        } else {
          h = Math.min(h, 1 - c.y);
        }
        c.h = h;
        c.w = h * target / pxRatio;
        if (drag.kind.includes('w')) c.x = drag.crop.x + drag.crop.w - c.w;
      }
    }
    editor.crop = c;
    renderEditor();
  });

  const end = () => { drag = null; };
  area.addEventListener('pointerup', end);
  area.addEventListener('pointercancel', end);
}

function closeEditor() {
  editor?.bitmap?.close?.();
  $('ybEditor')?.remove();
  editor = null;
}

async function saveEditor(button) {
  const ed = editor;
  const caption = ed.captionEditable ? ($('ybEdCaption')?.value.trim() ?? '') : null;
  const captionChanged = ed.captionEditable && caption !== ed.caption.trim();

  await busy(button, 'Saving…', async () => {
    if (editorDirty(ed)) {
      // Full-resolution render: turn, crop, then apply the colour adjustments.
      const turned = drawTurned(ed.bitmap, ed);
      const sx = Math.round(ed.crop.x * turned.width),  sy = Math.round(ed.crop.y * turned.height);
      const sw = Math.max(1, Math.round(ed.crop.w * turned.width)), sh = Math.max(1, Math.round(ed.crop.h * turned.height));
      const out = document.createElement('canvas');
      out.width = sw; out.height = sh;
      const ctx = out.getContext('2d');
      ctx.drawImage(turned, sx, sy, sw, sh, 0, 0, sw, sh);
      const ops = editorOps(ed);
      if (ops.length) applyMatrix(ctx, sw, sh, opsToMatrix(ops));

      const png  = ed.type === 'image/png';
      const blob = await new Promise(resolve => out.toBlob(resolve, png ? 'image/png' : 'image/jpeg', 0.92));
      const file = new File([blob], png ? 'picture.png' : 'picture.jpg', { type: blob.type });
      if (!(await uploadToSlot(ed.slot, file, { quiet: captionChanged }))) return;
    }

    if (captionChanged) {
      const photoId = slotParams(ed.slot).photo_id;
      const data = await api(R.eventCaption.replace('__ID__', photoId), { method: 'PATCH', body: { caption } });
      ed.slot.dataset.caption = data.caption;
      const fig = ed.slot.closest('.yb-event-photo')?.querySelector('figcaption');
      if (fig) { fig.textContent = data.caption || 'No caption yet'; fig.classList.toggle('is-empty', !data.caption); }
      toast(editorDirty(ed) ? 'Picture and caption saved.' : 'Caption saved.', 'success');
    }
    closeEditor();
  });
}

// ─── Slot events (delegated) ──────────────────────────────────────────────────

let dragSlot = null;
const hasFiles = e => Array.from(e.dataTransfer?.types || []).includes('Files');

// Click a picture to select it (its settings show on the right); double-click,
// or click its pen badge, to open the photo editor. Empty slots open the file picker.
listen(document, 'click', e => {
  const slot = e.target.closest('.yb-slot');
  if (!slot || slot.classList.contains('is-busy')) return;
  e.preventDefault();
  if (slot.dataset.add || !slot.classList.contains('has-photo')) { pickFor(slot); return; }
  if (e.target.closest('.yb-slot-edit')) { openEditor(slot); return; }
  selectSlot(slot);
});

listen(document, 'dblclick', e => {
  const slot = e.target.closest('.yb-slot.has-photo:not([data-add])');
  if (slot && !slot.classList.contains('is-busy')) openEditor(slot);
});

listen(document, 'keydown', e => {
  if (e.key === 'Escape' && $('ybLightbox')) { closeLightbox(); return; }
  if (e.key === 'Escape' && editor) { closeEditor(); return; }
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's' && !$('ybApp').hidden) {
    e.preventDefault();
    saveCurrent();
    return;
  }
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

// ─── Editor: pages, navigation, page preview ──────────────────────────────────
// The yearbook is edited page by page. Each page lists the builder panel that
// edits it, the sections of the print template it previews, and the page
// pictures / wording that belong to it ("design").

const MSG_DESIGN = { images: ['messages_bg'], text: ['messages_banner'] };

const PAGES = [
  { group: 'Front Pages' },
  { id: 'cover', label: 'Cover', icon: 'fa-book', sub: 'Front cover picture and title', sections: ['cover'],
    design: { images: ['cover'], text: ['cover_title', 'cover_year_line'] } },
  { id: 'vision', label: 'Vision & Mission', icon: 'fa-bullseye', sub: 'Vision, mission and core values', sections: ['vm'],
    design: { images: ['vm_bg'], text: ['vm_vision_title', 'vm_vision_text', 'vm_mission_title', 'vm_mission_text', 'vm_values_title', 'vm_values'] } },
  { id: 'hymn', label: 'School Hymn', icon: 'fa-music', sub: 'Printed once the lyrics are entered', sections: ['hymn'],
    design: { images: ['hymn_bg'], text: ['hymn_title_small', 'hymn_title_script', 'hymn_attribution', 'hymn_text'] } },

  { group: 'Messages' },
  { id: 'secretary_message', label: "Secretary's Message", icon: 'fa-landmark', tab: 'secretary_message', sections: ['messages'], design: MSG_DESIGN },
  { id: 'principal_message', label: "Principal's Message", icon: 'fa-user-tie', tab: 'principal_message', sections: ['messages'], design: MSG_DESIGN },
  { id: 'mayor_message', label: "Mayor's Message", icon: 'fa-building-columns', tab: 'mayor_message', sections: ['messages'], design: MSG_DESIGN },
  { id: 'adviser_message', label: "Class Adviser's Message", icon: 'fa-person-chalkboard', tab: 'adviser_message', sections: ['messages'], design: MSG_DESIGN },

  { group: 'Programme & Honors' },
  { id: 'commencement', label: 'Commencement', icon: 'fa-graduation-cap', tab: 'commencement', sub: 'Ceremony photos and programme', sections: ['comm'],
    design: { text: ['comm_title', 'comm_subtitle', 'programme_title'] } },
  { id: 'honors', label: 'Honor Students', icon: 'fa-award', tab: 'honors', sub: 'Honor students, their photos and messages', sections: ['honors'],
    design: { images: ['honor_footer', 'grad_footer'] } },

  { group: 'Graduates' },
  { id: 'graduates', label: 'Our Class', icon: 'fa-user-graduate', tab: 'graduates', sub: 'Portraits, sections and details of every graduate', sections: ['grads'],
    design: { images: ['grad_bg_left', 'grad_bg_right'], text: ['grad_side_text', 'grad_quote'] } },
  { id: 'advisers', label: 'Sections & Advisers', icon: 'fa-layer-group', tab: 'advisers', sub: 'Class photos, advisers and their messages', sections: ['grads', 'secov'],
    design: { text: ['classphoto_title', 'classphoto_adviser_label', 'sections_verse'] } },

  { group: 'Memories' },
  { id: 'words_heart', label: 'Words From The Heart', icon: 'fa-heart', tab: 'words_heart', sub: 'Handwritten message photos', sections: ['wfth'],
    design: { images: ['wfth_border'] } },
  { id: 'cover_story', label: 'Cover Story & Places', icon: 'fa-scroll', tab: 'cover_story', sections: ['memories'],
    design: { images: ['cover_story'], text: ['memories_title', 'memories_lines', 'places_title', 'cover_story_title'] } },
  { id: 'staff', label: 'Staff', icon: 'fa-users', tab: 'staff', sub: 'Yearbook staff, poem and moderators', sections: ['staff'],
    design: { text: ['staff_title', 'staff_subtitle', 'staff_poem_title'] } },
  { id: 'verses', label: 'Verses', icon: 'fa-feather', tab: 'verses', sub: 'Two side-by-side poems or songs', sections: ['verses'] },
  { id: 'faculty_list', label: 'Faculty & Staff List', icon: 'fa-chalkboard-user', tab: 'faculty_list', sections: ['faculty'],
    design: { images: ['faculty'], text: ['faculty_label', 'faculty_title', 'footer_text'] } },

  { group: 'Extras' },
  { id: 'events', label: 'Events Album', icon: 'fa-camera-retro', tab: 'events', sub: 'Its own PDF; each event is shared once published', album: true },
];

// Reached from "Add Content": whole-book views that are not a single page.
const TOOL_PAGES = {
  page_text:   { id: 'page_text', label: 'All Page Text', icon: 'fa-font', tab: 'page_text', sub: 'Every heading, label and fixed paragraph in the book' },
  page_images: { id: 'page_images', label: 'Backgrounds & Artwork', icon: 'fa-panorama', tab: 'page_images', sub: 'Every cover, background and frame picture' },
};

const findPage = id => PAGES.find(p => p.id === id) || TOOL_PAGES[id] || null;

state.page    = 'cover';
state.mode    = 'edit';
state.gradKey = '';

// Pages are grouped (Front Pages, Messages, ...); a group folds open and closed,
// and the group of the page being edited is always open.
function pageGroups() {
  const groups = [];
  PAGES.forEach(p => { if (p.group) groups.push({ name: p.group, pages: [] }); else groups[groups.length - 1].pages.push(p); });
  return groups;
}

const groupOf = id => pageGroups().find(g => g.pages.some(p => p.id === id))?.name || null;

function renderPages() {
  if (!state.openGroups) {
    let saved = null;
    try { saved = JSON.parse(localStorage.getItem('yb_open_groups') || 'null'); } catch (e) { /* ignore */ }
    state.openGroups = new Set(Array.isArray(saved) ? saved : []);
  }
  const active = groupOf(state.page);
  if (active) state.openGroups.add(active);

  $('ybPages').innerHTML = pageGroups().map(g => {
    const open = state.openGroups.has(g.name);
    return `
      <div class="yed-group${open ? ' open' : ''}" data-group="${esc(g.name)}">
        <button type="button" class="yed-group-hd" onclick="toggleGroup(this.parentElement.dataset.group)" aria-expanded="${open}">
          <i class="fa fa-chevron-right yed-group-chev" aria-hidden="true"></i>
          <span class="yed-group-name">${esc(g.name)}</span>
          <span class="yed-group-count">${g.pages.length}</span>
          <span class="yed-dot yed-group-dot"></span>
        </button>
        <div class="yed-group-body">
          ${g.pages.map(p => `
            <button type="button" class="yed-page-item${p.id === state.page ? ' active' : ''}" data-page="${p.id}" onclick="openPage('${p.id}')">
              <i class="fa ${p.icon}"></i><span>${esc(p.label)}</span><span class="yed-dot" id="ybDot-${p.id}"></span>
            </button>`).join('')}
        </div>
      </div>`;
  }).join('');
}

function rememberGroups() {
  try { localStorage.setItem('yb_open_groups', JSON.stringify([...state.openGroups])); } catch (e) { /* ignore */ }
}

window.toggleGroup = function (name, forceOpen = false) {
  const el = document.querySelector(`.yed-group[data-group="${CSS.escape(name)}"]`);
  if (!el) return;
  const open = forceOpen || !el.classList.contains('open');
  el.classList.toggle('open', open);
  el.querySelector('.yed-group-hd').setAttribute('aria-expanded', open);
  open ? state.openGroups.add(name) : state.openGroups.delete(name);
  rememberGroups();
};

// ── Right panel tabs: Style · Setup · Checklist ──────────────────────────────
window.setRightTab = function (tab) {
  document.querySelectorAll('.yed-rtabs [data-rtab]').forEach(b => {
    const on = b.dataset.rtab === tab;
    b.classList.toggle('active', on);
    b.setAttribute('aria-selected', on);
  });
  document.querySelectorAll('.yed-rpane').forEach(p => { p.hidden = p.dataset.rpane !== tab; });
  try { localStorage.setItem('yb_right_tab', tab); } catch (e) { /* ignore */ }
};

window.openPage = async function (id) {
  const page = findPage(id);
  if (!page) return;
  await saveMessageIfChanged();
  if (state.richMode && state.page !== id) { state.richMode = false; state.openFontList = null; }
  // Leaving a page with unsaved edits saves them rather than dropping them.
  if (state.dirty && state.page !== id) await saveCurrent({ quiet: true });
  clearSelection();

  state.page = id;
  syncUrl();
  document.querySelectorAll('.yed-page-item').forEach(b => b.classList.toggle('active', b.dataset.page === id));
  const group = groupOf(id);
  if (group) toggleGroup(group, true);
  $('ybPageTitle').textContent = page.label;
  $('ybPageSub').textContent   = page.sub || (MESSAGE_TABS[page.tab]?.sub ?? '');

  if (page.tab === 'graduates') {
    document.querySelectorAll('.yb-tab-panel').forEach(p => { p.style.display = 'none'; });
    $('messagePanel').style.display = 'none';
    panel('graduates').style.display = 'block';
    const key = `${getYear()}|${getStrand()}`;
    if (state.gradKey !== key) { state.gradKey = key; loadGraduates(); }
  } else if (page.tab) {
    openTab(page.tab);
  } else {
    document.querySelectorAll('.yb-tab-panel').forEach(p => { p.style.display = 'none'; });
    $('messagePanel').style.display = 'none';
  }

  renderPageStatus();
  await renderDesign(page);
  $('ybCanvas').scrollTop = 0;
  // Stacked layout (tablet/phone): bring the page itself into view.
  if (getComputedStyle(document.querySelector('.yed-body')).display !== 'grid') document.querySelector('.yed-canvas-bar')?.scrollIntoView({ block: 'start' });
  if (state.mode === 'preview') renderPagePreview();
};

// ─── Page design: the pictures and wording printed on the current page ───────

// The saved wording may still hold the old {year} / {ordinal} placeholders (the
// shipped defaults use them). They are shown, and saved, as the real values of
// the open batch, e.g. "CLASS OF 2024", so what you read is what prints.
function printsAs(value) {
  const map = state.content?.placeholders || { '{year}': getYear() };
  return String(value).replace(/\{(year|ordinal)\}/g, m => map[m] ?? m);
}

async function renderDesign(page) {
  const el = panel('design');
  if (!page.design) { el.style.display = 'none'; el.innerHTML = ''; return; }

  const content = await ensureContent();
  if (!content || state.page !== page.id) return;

  const fields = content.schema.flatMap(g => g.fields);
  const images = (page.design.images || []).map(slot => content.page_images.find(p => p.slot === slot)).filter(Boolean);
  const texts  = (page.design.text || []).map(key => fields.find(f => f.key === key)).filter(Boolean);
  const onlyDesign = !page.tab;

  const field = f => {
    const value = printsAs(content.text[f.key] ?? '');
    const input = f.type === 'textarea'
      ? `<textarea class="ybw-content-textarea yb-boxed yed-design-input" data-key="${f.key}" rows="${Math.min(10, Math.max(3, value.split('\n').length + 1))}" maxlength="6000">${esc(value)}</textarea>`
      : `<input type="text" class="ybw-select yed-design-input" data-key="${f.key}" value="${esc(value)}" maxlength="300">`;
    return `
      <div class="yb-text-field">
        <div class="yb-text-label">
          <label>${esc(f.label)}</label>
          <button type="button" class="yb-link" onclick="resetDesignField('${f.key}')" title="Put back the original wording">Reset</button>
        </div>
        ${input}
        ${f.help ? `<div class="ybw-hint" style="margin:4px 0 0;">${esc(f.help)}</div>` : ''}
      </div>`;
  };

  el.innerHTML = `
    ${onlyDesign ? '' : `<div class="yed-design-hd"><i class="fa fa-pen-ruler"></i> Page design <span>Pictures and wording printed on this page</span></div>`}
    ${images.length ? `
      <div class="yed-design-images">
        ${images.map(p => `
          <div class="yb-page-card">
            ${slotHTML({ type: 'page', params: { slot: p.slot }, url: p.url, label: p.label, icon: 'fa-image', cls: 'yb-page-slot' })}
            <div class="yb-page-name">${esc(p.label)}</div>
            <div class="yb-page-hint">${esc(p.hint)}</div>
            <span class="yb-page-tag${p.custom ? ' custom' : ''}">${p.custom ? 'This batch only' : (p.url ? 'Shared default' : 'Not set')}</span>
          </div>`).join('')}
      </div>` : ''}
    ${texts.length ? `
      <div class="yed-design-fields">${texts.map(field).join('')}</div>
      <div class="ybw-cb-save-bar">
        <button class="ybw-btn ybw-btn-primary" data-save onclick="saveDesign(this)"><i class="fa fa-floppy-disk"></i> Save Wording</button>
      </div>` : ''}`;
  el.classList.toggle('is-only', onlyDesign);
  el.style.display = 'block';
}

window.resetDesignField = function (key) {
  const field = state.content.schema.flatMap(g => g.fields).find(f => f.key === key);
  const input = document.querySelector(`.yed-design-input[data-key="${key}"]`);
  if (field && input) { input.value = printsAs(field.default); input.focus(); markDirty(); }
};

window.saveDesign = function (button) {
  if (!requireYear()) return;
  const text = {};
  document.querySelectorAll('#ybPanel-design .yed-design-input').forEach(input => { text[input.dataset.key] = input.value; });

  return busy(button, 'Saving…', async () => {
    await api(R.content, { method: 'POST', body: { batch_year: getYear(), text } });
    Object.assign(state.content.text, text);
    toast('Page wording saved.', 'success');
  });
};

// ─── Edit / Page Preview ──────────────────────────────────────────────────────

window.setMode = async function (mode) {
  state.mode = mode;
  $('ybModeEdit').classList.toggle('active', mode === 'edit');
  $('ybModePreview').classList.toggle('active', mode === 'preview');
  $('ybModeEdit').setAttribute('aria-selected', mode === 'edit');
  $('ybModePreview').setAttribute('aria-selected', mode === 'preview');
  $('ybSheet').hidden        = mode === 'preview';
  $('ybPagePreview').hidden  = mode !== 'preview';

  if (mode === 'preview') {
    clearSelection();
    if (state.dirty) await saveCurrent({ quiet: true });   // the preview shows what is saved
    renderPagePreview();
  }
};

let previewSeq = 0;

async function renderPagePreview() {
  const page    = findPage(state.page);
  const frame   = $('ybPagePreviewFrame');
  const loading = $('ybPagePreviewLoading');
  const seq     = ++previewSeq;

  const pagesBox = $('ybPagePreviewPages');
  state.pageView?.destroy();
  state.pageView = null;
  frame.hidden   = true;
  if (pagesBox) pagesBox.hidden = true;
  loading.hidden = false;

  if (!page?.sections && !page?.album) {
    loading.innerHTML = '<i class="fa fa-circle-info"></i> This view covers the whole book. Use <strong>Preview</strong> at the top to see every page.';
    return;
  }
  loading.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Rendering this page as it will print…';

  try {
    const res = page.album
      ? await request(withQuery(R.eventsAlbum, { batch_year: getYear() }))
      : await request(R.previewPage, { method: 'POST', body: { ...buildPayload(), sections: page.sections } });
    const blob = await res.blob();
    if (seq !== previewSeq) return;

    if (state.pageUrl) URL.revokeObjectURL(state.pageUrl);
    state.pageUrl = URL.createObjectURL(blob);

    // Phones: draw the page(s) ourselves; the browser can't show a PDF here.
    if (pagesBox && window.PdfPages?.needed()) {
      loading.hidden  = true;
      pagesBox.hidden = false;
      state.pageView  = PdfPages.render(pagesBox, blob, { fallbackUrl: state.pageUrl, loadingText: 'Drawing this page…' });
      return;
    }
    frame.onload = () => { if (seq === previewSeq) { loading.hidden = true; frame.hidden = false; } };
    frame.src = state.pageUrl + '#toolbar=0&navpanes=0&view=Fit';
  } catch (e) {
    if (seq === previewSeq) loading.innerHTML = `<i class="fa fa-circle-exclamation"></i> ${esc(e.message)}`;
  }
}

// ─── Save state ───────────────────────────────────────────────────────────────

state.dirty = false;

function setSaveState(kind) {
  const el = $('ybSaveState');
  if (!el) return;
  state.dirty = kind === 'dirty';
  if (kind !== 'dirty') state.sheetDirty = false;
  const time = new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
  const look = {
    dirty:  ['is-dirty', 'fa-circle-dot', 'Unsaved changes on this page'],
    saving: ['is-saving', 'fa-spinner fa-spin', 'Saving…'],
    saved:  ['is-saved', 'fa-circle-check', `All changes saved · ${time}`],
  }[kind];
  el.className = `yed-save-state ${look[0]}`;
  el.innerHTML = `<i class="fa ${look[1]}"></i> ${look[2]}`;

  // The one Save button (top of the page): Save -> Saving... -> Saved.
  const btn = $('ybSaveBtn');
  if (btn) {
    btn.disabled = kind === 'saving';
    btn.classList.toggle('is-saved', kind === 'saved');
    btn.innerHTML = {
      dirty:  '<i class="fa fa-floppy-disk"></i> <span>Save</span>',
      saving: '<i class="fa fa-spinner fa-spin"></i> <span>Saving…</span>',
      saved:  '<i class="fa fa-circle-check"></i> <span>Saved</span>',
    }[kind];
  }
}

function markDirty() { if (!state.dirty) setSaveState('dirty'); }

// ─── Autosave ─────────────────────────────────────────────────────────────────
// Every edit saves by itself 2 s after the last keystroke or style change, and
// straight away when you switch browser tab or leave the editor. Edits made
// while a save is running stay "unsaved" and are saved next.

const AUTOSAVE_MS = 2000;
state.editSeq = 0;
let autosaveTimer = null;

function noteEdit() {
  state.editSeq++;
  markDirty();
  clearTimeout(autosaveTimer);
  autosaveTimer = setTimeout(autosave, AUTOSAVE_MS);
}

const hasUnsaved = () => state.dirty || styleDirty();
const editorOpen = () => !!$('ybApp') && !$('ybApp').hidden && !!getYear();

async function autosave() {
  clearTimeout(autosaveTimer);
  autosaveTimer = null;
  if (!editorOpen() || !hasUnsaved()) return;
  if (state.saving) { autosaveTimer = setTimeout(autosave, AUTOSAVE_MS); return; }
  state.autoSaving = true;
  try { await saveCurrent({ quiet: true }); }
  finally { state.autoSaving = false; }
}

// Switching to another browser tab or window.
listen(document, 'visibilitychange', () => { if (document.visibilityState === 'hidden') autosave(); });

// Leaving through the sidebar (Turbo): save first, then go.
listen(document, 'turbo:before-visit', async e => {
  if (!editorOpen() || !hasUnsaved()) return;
  e.preventDefault();
  await autosave();
  window.Turbo ? Turbo.visit(e.detail.url) : (window.location.href = e.detail.url);
});

// Reloading or closing the tab: a save cannot be counted on to finish, so the
// unsaved typing is kept in this browser and put back (and saved) when the
// editor opens again. Only when that is impossible does the browser ask first.
listen(window, 'beforeunload', e => {
  if (!editorOpen() || !hasUnsaved()) return;
  autosave();
  if (keepDraft()) return;
  e.preventDefault();
  e.returnValue = '';
});
listen(window, 'pagehide', () => { if (editorOpen() && hasUnsaved()) keepDraft(); });

// ─── Surviving a reload ───────────────────────────────────────────────────────
// The address bar always names the open batch and page (?batch=2024&tab=hymn),
// so a refresh, even a hard one, opens the editor right where you were.

function syncUrl() {
  const url = new URL(window.location.href);
  ['batch', 'strand', 'tab'].forEach(k => url.searchParams.delete(k));
  if (editorOpen()) {
    url.searchParams.set('batch', getYear());
    if (getStrand()) url.searchParams.set('strand', getStrand());
    if (state.page) url.searchParams.set('tab', state.page);
  }
  if (url.href !== window.location.href) history.replaceState(history.state, '', url.href);   // keeps Turbo's own history state
}

// Unsaved typing: the fields edited since the last save, by id or data-key.
const DRAFT_KEY       = 'yb_unsaved_draft';
const DRAFT_MAX_AGE   = 2 * 60 * 60 * 1000;   // older leftovers are dropped, never put back
state.editedFields    = new Set();
const fieldSelector   = el => el.id ? `#${CSS.escape(el.id)}` : el.dataset?.key ? `[data-key="${CSS.escape(el.dataset.key)}"]` : null;
const isTick          = el => el.type === 'checkbox' || el.type === 'radio';

/** Store the unsaved edits; true when every one of them can be put back. */
function keepDraft() {
  try {
    let complete = true;
    const fields = [];
    state.editedFields.forEach(el => {
      if (!el.isConnected) return;
      const sel = fieldSelector(el);
      if (!sel || document.querySelectorAll(`#ybSheet ${sel}`).length !== 1) { complete = false; return; }
      fields.push({ sel, value: isTick(el) ? el.checked : el.value });
    });
    const style = styleDirty() ? { ...state.styleDraft } : null;
    if (!fields.length && !style) return false;
    localStorage.setItem(DRAFT_KEY, JSON.stringify({ year: getYear(), strand: getStrand(), page: state.page, at: Date.now(), fields, style }));
    return complete;
  } catch (e) {
    return false;   // storage blocked: the browser asks before leaving instead
  }
}

function readDraft() {
  try {
    const d = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null');
    if (!d) return null;
    if (!(Date.now() - d.at < DRAFT_MAX_AGE)) { localStorage.removeItem(DRAFT_KEY); return null; }
    return d.year === getYear() && (d.strand || '') === getStrand() && findPage(d.page) ? d : null;
  } catch (e) {
    return null;
  }
}

/** Everything is saved: forget the edits (and this batch's stored draft). */
function clearDraft() {
  state.editedFields.clear();
  try {
    const d = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null');
    if (d && d.year === getYear() && (d.strand || '') === getStrand()) localStorage.removeItem(DRAFT_KEY);
  } catch (e) { /* ignore */ }
}

/** Put stored edits back into their fields; the normal autosave then saves them. */
async function restoreDraft(draft) {
  if (!draft) return;
  if (draft.style && state.styleDraft) {
    Object.assign(state.styleDraft, draft.style);
    styleChanged();
  }
  const wait = ms => new Promise(r => setTimeout(r, ms));
  for (const { sel, value } of draft.fields || []) {
    // Panels draw their fields after loading; one may also be redrawn once its data arrives.
    for (let attempt = 0; attempt < 3; attempt++) {
      let el = null;
      for (let i = 0; i < 40 && !(el = document.querySelector(`#ybSheet ${sel}`)); i++) await wait(200);
      if (!el || state.page !== draft.page) break;
      if (isTick(el)) el.checked = !!value; else el.value = value;
      el.dispatchEvent(new Event('input', { bubbles: true }));
      await wait(800);
      const now = document.querySelector(`#ybSheet ${sel}`);
      if (now && (isTick(now) ? now.checked === !!value : now.value === value)) break;
    }
  }
}

// Typing anywhere on the page (except graduate details, which save themselves) marks it unsaved.
listen(document, 'input', e => {
  if ($('ybApp')?.hidden) return;
  if (!e.target.closest('#ybSheet, #ybPanel-design')) return;
  if (e.target.closest('#ybPanel-graduates, .ybw-grad-details')) return;
  if (e.target.matches?.('input, textarea, select') && e.target.type !== 'file') state.editedFields.add(e.target);
  state.sheetDirty = true;
  noteEdit();
});

/** Save everything on the current page: presses each visible Save button in turn. */
window.saveCurrent = async function ({ quiet = false } = {}) {
  if (!getYear()) return;
  if (state.saving) return state.saving;   // already saving: wait for that save
  const seq = state.editSeq;
  state.saving = saveCurrentNow(quiet, seq);
  try { return await state.saving; }
  finally { state.saving = null; }
};

async function saveCurrentNow(quiet, seq) {
  const errorsBefore = state.errorCount || 0;
  state.batchSaving = true;
  try { await saveParts(); }
  finally { state.batchSaving = false; }
  const failed = (state.errorCount || 0) > errorsBefore;
  if (!quiet && !failed) toast('All changes on this page are saved.', 'success');
  finishSave(errorsBefore, seq);
}

// The parts of a page each keep their own (hidden) save action; the one Save
// button at the top runs those of the parts on screen.
async function saveParts() {
  if (styleDirty()) await saveFonts();
  const onScreen = b => (b.closest('.ybw-cb-save-bar') || b).parentElement?.offsetParent != null;
  const buttons = Array.from(document.querySelectorAll('#ybSheet [data-save], #ybSheet .ybw-cb-save-bar .ybw-btn-primary'))
    .filter((b, i, all) => onScreen(b) && !b.disabled && all.indexOf(b) === i);

  if (!buttons.length) return;

  setSaveState('saving');
  for (const button of buttons) {
    // Handlers look like saveHonors(this) or saveEvent(12, this): call them and wait.
    const call = (button.getAttribute('onclick') || '').match(/^\s*(\w+)\(([^)]*)\)\s*;?\s*$/);
    if (!call || typeof window[call[1]] !== 'function') { button.click(); continue; }
    const args = call[2].split(',').map(a => a.trim()).filter(Boolean).map(a =>
      a === 'this' ? button : /^-?\d+(\.\d+)?$/.test(a) ? Number(a) : a.replace(/^['"]|['"]$/g, ''));
    await window[call[1]](...args);
  }
}

function finishSave(errorsBefore, seq) {
  if ((state.errorCount || 0) > (errorsBefore || 0)) setSaveState('dirty');   // shown as an error; saved again on the next edit
  else if (state.editSeq !== seq) { setSaveState('dirty'); autosaveTimer = setTimeout(autosave, AUTOSAVE_MS); }   // typed meanwhile
  else { setSaveState('saved'); clearDraft(); }
}

// ─── Photo Settings (the selected picture) ───────────────────────────────────

let selected = null;

function selectSlot(slot) {
  clearSelection();
  selected = slot;
  slot.classList.add('is-selected');

  const img = slot.querySelector('img');
  const box = $('ybInspectPhoto');
  $('ybInspectImg').src = img ? img.src : '';
  $('ybInspectImg').parentElement.classList.toggle('is-empty', !img);
  $('ybInspectName').textContent = slot.dataset.label;
  box.querySelectorAll('[onclick*="crop"], [onclick*="adjust"], [onclick*="remove"]').forEach(b => { b.disabled = !img; });

  const captionable = slot.dataset.type === 'event' && slot.dataset.caption !== undefined;
  $('ybInspectCaptionWrap').hidden = !captionable;
  if (captionable) $('ybInspectCaption').value = slot.dataset.caption || '';

  // A graduate's details move into the inspector while their portrait is selected.
  if (slot.dataset.type === 'graduate') {
    const card    = slot.closest('.ybw-grad-card');
    const details = card?.querySelector('.ybw-grad-details');
    if (details) { details.dataset.home = card.id; $('ybInspectGrad').appendChild(details); }
  }

  box.hidden = false;
  box.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
}

function clearSelection() {
  selected?.classList.remove('is-selected');
  const details = $('ybInspectGrad')?.querySelector('.ybw-grad-details');
  if (details) {
    const card = $(details.dataset.home);
    if (card) card.appendChild(details); else details.remove();
  }
  selected = null;
  if ($('ybInspectPhoto')) $('ybInspectPhoto').hidden = true;
}

window.selectGraduate = function (id) {
  const slot = $(`grad-card-${id}`)?.querySelector('.yb-slot');
  if (slot) selectSlot(slot);
};

// ─── Full-size photo viewer ───────────────────────────────────────────────────

/** Show the selected picture (or any image URL) at full size over the page. */
window.viewFullSize = function (src, title) {
  src   = src   || selected?.querySelector('img')?.src;
  title = title || selected?.dataset.label || 'Photo';
  if (!src) { toast('This picture box is empty. Add a photo first.', 'info'); return; }

  closeLightbox();
  const el = document.createElement('div');
  el.id = 'ybLightbox';
  el.className = 'yed-lightbox';
  el.setAttribute('role', 'dialog');
  el.setAttribute('aria-modal', 'true');
  el.setAttribute('aria-label', `Full size: ${title}`);
  el.innerHTML = `
    <div class="yed-lb-bar">
      <div class="yed-lb-title"><strong>${esc(title)}</strong><span id="ybLbSize">Loading…</span></div>
      <button type="button" class="yed-lb-btn" data-lb="zoom"><i class="fa fa-magnifying-glass-plus"></i> <span>Actual size</span></button>
      <a class="yed-lb-btn" href="${esc(src)}" target="_blank" rel="noopener"><i class="fa fa-up-right-from-square"></i> Open original</a>
      <button type="button" class="yed-lb-btn yed-lb-close" data-lb="close" aria-label="Close"><i class="fa fa-xmark"></i></button>
    </div>
    <div class="yed-lb-stage" data-lb="close"><img src="${esc(src)}" alt="${esc(title)}"></div>`;
  document.body.appendChild(el);

  const img = el.querySelector('img');
  img.addEventListener('load', () => { $('ybLbSize').textContent = `${img.naturalWidth} × ${img.naturalHeight} px`; });

  el.addEventListener('click', e => {
    const action = e.target.closest('[data-lb]')?.dataset.lb;
    if (e.target === img || action === 'zoom') toggleActualSize(el);   // click the photo to zoom
    else if (action === 'close') closeLightbox();
  });
  el.querySelector('[data-lb="close"].yed-lb-btn').focus();
};

function toggleActualSize(el) {
  const actual = el.classList.toggle('is-actual');
  const btn = el.querySelector('[data-lb="zoom"]');
  btn.innerHTML = actual
    ? '<i class="fa fa-magnifying-glass-minus"></i> <span>Fit to screen</span>'
    : '<i class="fa fa-magnifying-glass-plus"></i> <span>Actual size</span>';
}

function closeLightbox() { $('ybLightbox')?.remove(); }

window.inspectAction = async function (action) {
  const slot = selected;
  if (!slot) return;
  if (action === 'crop')    openEditor(slot, 'crop');
  if (action === 'adjust')  openEditor(slot, 'light');
  if (action === 'replace') pickFor(slot);
  if (action === 'remove' && await removeSlotPhoto(slot)) clearSelection();
};

listen(document, 'change', async e => {
  if (e.target.id !== 'ybInspectCaption' || !selected) return;
  const slot    = selected;
  const caption = e.target.value.trim();
  try {
    const data = await api(R.eventCaption.replace('__ID__', slotParams(slot).photo_id), { method: 'PATCH', body: { caption } });
    slot.dataset.caption = data.caption;
    const fig = slot.closest('.yb-event-photo')?.querySelector('figcaption');
    if (fig) { fig.textContent = data.caption || 'No caption yet'; fig.classList.toggle('is-empty', !data.caption); }
    toast('Caption saved.', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
});

// ─── Add Content ──────────────────────────────────────────────────────────────

window.addContent = function (kind) {
  if (kind === 'text')        { openPage('page_text'); return; }
  if (kind === 'backgrounds') { openPage('page_images'); return; }
  if (kind === 'fonts') {
    // Fonts live in the Text Settings panel on the right: bring it into view with the font list open.
    const box = $('ybTextSettings');
    setRightTab('style');
    state.contextRole  = state.contextRole || 'script';
    state.openFontList = state.contextRole;
    loadFontsPanel(true).then(() => {
      box.scrollIntoView({ behavior: 'smooth', block: 'start' });
      box.classList.remove('yed-flash'); void box.offsetWidth; box.classList.add('yed-flash');
    });
    return;
  }

  // Photos: the current page's "add" tile, the graduates' bulk upload, or this page's pictures.
  if (state.mode === 'preview') setMode('edit');
  const tile = Array.from(document.querySelectorAll('#ybSheet .yb-slot[data-add]')).find(t => t.offsetParent !== null);
  if (tile) { pickFor(tile); return; }
  if (state.page === 'graduates') { $('bulkPhotoInput').click(); return; }
  const slots = Array.from(document.querySelectorAll('#ybSheet .yb-slot:not([data-add])')).filter(s => s.offsetParent !== null);
  if (slots.length) {
    slots[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
    slots.forEach(s => { s.classList.remove('yed-flash'); void s.offsetWidth; s.classList.add('yed-flash'); });
    toast('Click a picture box on this page to add or change its photo.', 'info');
    return;
  }
  toast('This page has no pictures. Try Our Class, Commencement or Words From The Heart.', 'info');
};

// ─── Open / leave the editor ──────────────────────────────────────────────────

window.enterEditor = async function () {
  if (!requireYear()) return;
  $('ybTitle').textContent = `Yearbook ${getYear()}${getStrand() ? ' · ' + getStrand() : ''}`;
  $('ybStart').hidden = true;
  $('ybApp').hidden   = false;
  document.body.classList.add('yed-open');
  window.scrollTo(0, 0);

  renderPages();
  let tab = 'style';
  try { tab = localStorage.getItem('yb_right_tab') || 'style'; } catch (e) { /* ignore */ }
  setRightTab(['style', 'setup', 'check'].includes(tab) ? tab : 'style');
  setSaveState('saved');
  await ensureContent();
  await loadFontsPanel();
  loadBuildStep();
  const draft = readDraft();   // edits not yet saved when the page was last reloaded or closed
  await openPage(draft ? draft.page : findPage(state.page) ? state.page : 'cover');
  await restoreDraft(draft);
};

window.leaveEditor = async function () {
  await saveMessageIfChanged();
  if (hasUnsaved()) await saveCurrent({ quiet: true });
  // Only when saving failed (the error is shown): ask before dropping the edits.
  if (state.dirty && !(window.askConfirm ? await askConfirm('Some changes on this page could not be saved. Leave the editor anyway?', { okText: 'Leave anyway' }) : confirm('Some changes on this page could not be saved. Leave the editor anyway?'))) return;
  clearSelection();
  setMode('edit');
  $('ybApp').hidden   = true;
  $('ybStart').hidden = false;
  document.body.classList.remove('yed-open');
  syncUrl();
};

window.publishFlow = async function () {
  if (state.dirty) await saveCurrent({ quiet: true });
  await buildPreview();
};

// Old step links (checklist "Fix", bookmarks) still land on the right place.
window.goToStep = function (step) {
  if (step <= 1) { leaveEditor(); return; }
  enterEditor().then(() => {
    if (step === 2) openPage('graduates');
    if (step === 4) buildPreview();
  });
};

async function loadContent() {
  state.content = null;
  state.messageLoaded = null;
  state.styleDraft = null;   // another batch: its own style, never the last one's draft
  if (!getYear()) return;
  try {
    state.content = await api(withQuery(R.content, { batch_year: getYear() }));
    const mode = $('sharedPrintMode');
    if (mode) mode.value = state.content.print_mode || 'duplex';
    updatePrintHint();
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
  state.gradKey   = '';
  $('ybGradBulkBar')?.remove();

  if (info) info.style.display = year ? 'flex' : 'none';
  if (year) $('step1BatchInfoText').textContent = `Batch ${year} selected. Open the editor to work on its pages.`;

  await loadContent();
};

window.onStrandChange = function () {
  $('graduatesGrid').innerHTML = '';
  $('ybGradBulkBar')?.remove();
  state.gradKey = '';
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
      <button type="button" class="ybw-grad-name" onclick="selectGraduate(${id})" title="Edit ${esc(a.name)}'s details">${esc(a.name)}</button>
      <select class="ybw-grad-input ybw-grad-section" id="grad-section-${id}" aria-label="Section of ${esc(a.name)}" onchange="saveGradInfo(${id})">
        ${sectionOptions(a.strand || '', a.section || '')}
      </select>
      <div class="ybw-grad-status${a.photo ? ' saved' : ''}" id="grad-status-${id}">${a.photo ? 'Photo saved' : 'No photo yet'}</div>
      <div class="ybw-grad-details">
        <div class="yed-grad-title"><i class="fa fa-user-graduate"></i> ${esc(a.name)}</div>
        <label class="yed-field"><span class="form-label">Quote or motto</span>
          <textarea class="form-control" id="grad-caption-${id}" rows="2" maxlength="200" placeholder="Quote or motto…" onchange="saveGradInfo(${id})">${esc(a.motto)}</textarea></label>
        <label class="yed-field"><span class="form-label">Birthdate</span>
          <input type="date" class="form-control" id="grad-birthdate-${id}" value="${esc(a.birthdate)}" onchange="saveGradInfo(${id})"></label>
        <label class="yed-field"><span class="form-label">Address</span>
          <input type="text" class="form-control" id="grad-address-${id}" value="${esc(a.address)}" maxlength="255" onchange="saveGradInfo(${id})"></label>
        <label class="yed-field"><span class="form-label">Parent / Guardian</span>
          <input type="text" class="form-control" id="grad-parent-${id}" value="${esc(a.parent_guardian)}" maxlength="255" onchange="saveGradInfo(${id})"></label>
        <label class="yed-field"><span class="form-label">Ambition</span>
          <input type="text" class="form-control" id="grad-ambition-${id}" value="${esc(a.ambition)}" maxlength="255" onchange="saveGradInfo(${id})"></label>
        <div class="yed-muted">Changes save automatically.</div>
      </div>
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

  if (panel(type)) panel(type).style.display = 'block';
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
  state.messageLoaded = null;   // the boxes still hold another message until filled below
  const content = await ensureContent();
  if (!content || state.selectedType !== type) return;

  const messages = content.messages;
  $('contentSectionTitle').textContent = tab.label;
  $('contentSectionSub').textContent   = tab.sub;
  richLoad(messages[type] || '');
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
  state.messageLoaded = `${getYear()}|${type}`;
}

function messageDraft() {
  const type = state.selectedType;
  const tab  = MESSAGE_TABS[type];
  if (!tab || !state.content) return null;
  // Only a message whose boxes were filled for this batch and page. Otherwise the
  // empty (or another page's) boxes were saved over it: opening the editor wiped
  // the Secretary's message, and one batch's message could land in another.
  if (state.messageLoaded !== `${getYear()}|${type}`) return null;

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
  const text = richEditor()?.innerText ?? $('contentTextarea').value;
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
    richLoad(text);
    $('contentSaved').style.display = 'none';
    toast('Draft written — review it, then click Save.', 'info');
  });
};

// ─── Formatted message text ───────────────────────────────────────────────────
// The four messages and the cover story are edited like in Word: highlight words,
// then pick a font, size, colour, bold / italic / underline or an alignment in
// Text Settings, and only those words change. The editor (#contentEditor) keeps
// #contentTextarea up to date with what is saved: plain text until something is
// formatted, then the small HTML described in app/Support/YearbookRichText.php.

const RICH_KEYS   = ['secretary_message', 'principal_message', 'mayor_message', 'adviser_message', 'cover_story'];
const RICH_SIZES  = [70, 80, 90, 100, 110, 125, 150, 175, 200];
const RICH_COLORS = [['#1f2937', 'Black'], ['#9b1c1c', 'Maroon'], ['#1e3a8a', 'Navy'], ['#166534', 'Green'], ['#a16207', 'Gold'], ['#6b21a8', 'Purple'], ['#c2410c', 'Orange'], ['#0e7490', 'Teal']];
const richEditor    = () => $('contentEditor');
const richCanFormat = () => RICH_KEYS.includes(state.selectedType);
state.richMode = false;
let richRange   = null;
let richSyncing = false;

const richFontOf = el => ((el.getAttribute?.('face') || el.style?.fontFamily || '').match(/ybf-([a-z0-9-]+)/) || [])[1] || null;
const richHex = value => {
  const v = String(value || '').trim().toLowerCase();
  if (/^#[0-9a-f]{6}$/.test(v)) return v;
  const m = v.match(/^rgba?\((\d+),\s*(\d+),\s*(\d+)/);
  return m ? '#' + m.slice(1, 4).map(n => (+n).toString(16).padStart(2, '0')).join('') : null;
};

/** Show stored text (plain or formatted) in the editor. */
function richLoad(value) {
  const ed = richEditor();
  if (!ed) return;
  value = String(value ?? '');
  if (value.trimStart().startsWith('<div data-yb-rich')) {
    const doc  = new DOMParser().parseFromString(value, 'text/html');
    const from = doc.body.querySelector('[data-yb-rich]') || doc.body;
    ed.replaceChildren(...[...from.childNodes].map(richCleanNode).filter(Boolean));
  } else {
    ed.innerHTML = value.split(/\r?\n/).map(line => `<div>${line ? esc(line) : '<br>'}</div>`).join('');
  }
  ed.querySelectorAll('div').forEach(d => { if (!d.firstChild) d.innerHTML = '<br>'; });
  richSync(false);
}

/** Stored markup → editor markup (allowed elements only; formatting as inline styles). */
function richCleanNode(node) {
  if (node.nodeType === 3) return document.createTextNode(node.nodeValue);
  if (node.nodeType !== 1) return null;
  const tag  = node.tagName.toLowerCase();
  const kids = () => [...node.childNodes].map(richCleanNode).filter(Boolean);
  if (['script', 'style', 'template', 'iframe', 'object', 'svg'].includes(tag)) return null;
  if (tag === 'br') return document.createElement('br');
  if (['b', 'strong', 'i', 'em', 'u'].includes(tag)) {
    const el = document.createElement({ strong: 'b', em: 'i' }[tag] || tag);
    el.append(...kids());
    return el;
  }
  if (tag === 'div' || tag === 'p') {
    const el = document.createElement('div');
    const align = node.getAttribute('data-align');
    if (['left', 'center', 'right', 'justify'].includes(align)) el.style.textAlign = align;
    el.append(...kids());
    return el;
  }
  if (tag === 'span') {
    const el = document.createElement('span');
    const font = node.getAttribute('data-font'), color = richHex(node.getAttribute('data-color')), size = parseInt(node.getAttribute('data-size'), 10);
    if (font && /^[a-z0-9-]+$/.test(font)) el.style.fontFamily = `'ybf-${font}'`;
    if (color) el.style.color = color;
    if (size >= 70 && size <= 200) el.style.fontSize = `${size}%`;
    el.append(...kids());
    if (el.getAttribute('style')) return el;
    const plain = document.createDocumentFragment();
    plain.append(...el.childNodes);
    return plain;
  }
  const f = document.createDocumentFragment();
  f.append(...kids());
  return f;
}

/** What to save: plain text, or the formatted HTML when anything is formatted. */
function richSerialize() {
  const ed = richEditor();
  if (!ed) return '';
  const blocks = [];
  let cur = null;
  const start = align => { cur = { align, html: '', text: '' }; blocks.push(cur); };
  const alignOf = el => { const a = el.style?.textAlign || el.getAttribute?.('align') || ''; return ['left', 'center', 'right', 'justify'].includes(a) ? a : ''; };

  const inline = node => {
    if (node.nodeType === 3) return { html: esc(node.nodeValue), text: node.nodeValue };
    if (node.nodeType !== 1) return { html: '', text: '' };
    const tag = node.tagName.toLowerCase();
    if (tag === 'br') return { html: '<br>', text: '\n' };
    let html = '', text = '';
    node.childNodes.forEach(c => { const r = inline(c); html += r.html; text += r.text; });
    const st = node.style || {};
    if (['b', 'strong'].includes(tag) || /^(bold|[6-9]00)$/.test(st.fontWeight || '')) html = `<b>${html}</b>`;
    if (['i', 'em'].includes(tag) || st.fontStyle === 'italic') html = `<i>${html}</i>`;
    if (tag === 'u' || /underline/.test(st.textDecoration || st.textDecorationLine || '')) html = `<u>${html}</u>`;
    if (tag === 'font' || tag === 'span') {
      let attrs = '';
      const font  = richFontOf(node);
      const color = richHex(node.getAttribute('color') || st.color);
      const size  = parseInt((String(st.fontSize || '').match(/^(\d+)%$/) || [])[1], 10);
      if (font) attrs += ` data-font="${font}"`;
      if (color) attrs += ` data-color="${color}"`;
      if (size >= 70 && size <= 200) attrs += ` data-size="${size}"`;
      if (attrs) html = `<span${attrs}>${html}</span>`;
    }
    return { html, text };
  };

  const collect = (parent, align) => {
    parent.childNodes.forEach(n => {
      if (n.nodeType === 1 && /^(DIV|P)$/.test(n.tagName)) {
        const a = alignOf(n) || align;
        start(a);
        collect(n, a);
        cur = null;
      } else {
        if (!cur) start(align);
        const r = inline(n);
        cur.html += r.html;
        cur.text += r.text;
      }
    });
  };
  collect(ed, '');

  blocks.forEach(b => { b.html = b.html.replace(/(<br>)+$/, ''); b.text = b.text.replace(/\n+$/, ''); });
  while (blocks.length && !blocks[0].text.trim()) blocks.shift();
  while (blocks.length && !blocks[blocks.length - 1].text.trim()) blocks.pop();

  const formatted = blocks.some(b => b.align || /<(?!br>)/.test(b.html));
  if (!formatted || !richCanFormat()) return blocks.map(b => b.text).join('\n');
  return '<div data-yb-rich>' + blocks.map(b => `<div${b.align ? ` data-align="${b.align}"` : ''}>${b.html}</div>`).join('') + '</div>';
}

/** Keep the saved value (and the "empty" placeholder) up to date. */
function richSync(fromUser = true) {
  const ed = richEditor(), ta = $('contentTextarea');
  if (!ed || !ta) return;
  ta.value = richSerialize();
  ed.classList.toggle('is-empty', !ed.textContent.trim());
  if (fromUser) {
    richSyncing = true;
    ta.dispatchEvent(new Event('input', { bubbles: true }));   // unsaved → autosave, and kept over a refresh
    richSyncing = false;
  }
}

// Typing in the editor; a value put back after a refresh comes in through the textarea.
listen(document, 'input', e => {
  if (e.target.id === 'contentEditor') richSync(true);
  else if (e.target.id === 'contentTextarea' && !richSyncing) richLoad(e.target.value);
});

// Pasted text comes in as plain text (no web page or Word formatting).
listen(document, 'paste', e => {
  if (!e.target.closest?.('#contentEditor')) return;
  e.preventDefault();
  document.execCommand('insertText', false, e.clipboardData?.getData('text/plain') || '');
});
listen(document, 'drop', e => { if (e.target.closest?.('#contentEditor')) e.preventDefault(); });

// Remember the highlighted words, so picking a font in the panel (which takes
// the focus) still formats them; keep them visibly highlighted meanwhile.
listen(document, 'selectionchange', () => {
  const ed = richEditor(), sel = document.getSelection();
  if (!ed || !sel?.rangeCount) return;
  const r = sel.getRangeAt(0);
  if (!ed.contains(r.commonAncestorContainer)) return;
  richRange = r.cloneRange();
  if (state.richMode) richUpdateTools();
});
const richShowRange = on => {
  if (!window.CSS?.highlights || typeof Highlight === 'undefined') return;
  if (on && richRange && !richRange.collapsed) CSS.highlights.set('yb-rich', new Highlight(richRange));
  else CSS.highlights.delete('yb-rich');
};
listen(document, 'focusout', e => { if (e.target.id === 'contentEditor') richShowRange(true); });

// The panel formats the message while you work in it; any other text box
// switches it back to the whole-yearbook fonts.
listen(document, 'focusin', e => {
  if (e.target.id === 'contentEditor') {
    richShowRange(false);
    if (!state.richMode) { state.richMode = true; state.openFontList = null; loadFontsPanel(true); }
  } else if (state.richMode && e.target.closest?.('#ybSheet') && e.target.matches('input:not([type="file"]), textarea, select, [contenteditable="true"]')) {
    state.richMode = false;
    state.openFontList = null;
    richShowRange(false);
    loadFontsPanel(true);
  }
});

window.leaveRichMode = function () {
  state.richMode = false;
  state.openFontList = null;
  richShowRange(false);
  loadFontsPanel(true);
};

function richRestore() {
  const ed = richEditor();
  if (!ed) return false;
  ed.focus({ preventScroll: true });
  if (richRange && ed.contains(richRange.commonAncestorContainer)) {
    const sel = document.getSelection();
    sel.removeAllRanges();
    sel.addRange(richRange);
  }
  return true;
}

function richCommand(cmd, value = null) {
  if (!richCanFormat() || !richRestore()) return false;
  document.execCommand('styleWithCSS', false, false);
  document.execCommand(cmd, false, value);
  return true;
}

function richDone() {
  richSync(true);
  const sel = document.getSelection();
  if (sel?.rangeCount && richEditor()?.contains(sel.getRangeAt(0).commonAncestorContainer)) richRange = sel.getRangeAt(0).cloneRange();
  richUpdateTools();
}

window.richFont = function (key) {
  state.openFontList = null;
  loadFontsPanel(true);
  if (richCommand('fontName', `ybf-${key}`)) richDone();
};

window.richSize = function (value) {
  const ed = richEditor();
  if (!ed) return;
  // Only the words just sized carry size 7 afterwards; earlier ones are moved off it first.
  ed.querySelectorAll('font[size="7"]').forEach(f => f.setAttribute('size', '3'));
  if (!richCommand('fontSize', '7')) return;
  ed.querySelectorAll('font[size="7"]').forEach(f => {
    f.style.fontSize = `${value}%`;
    f.querySelectorAll('font, span').forEach(x => { if (x.style.fontSize) x.style.fontSize = ''; });
  });
  richDone();
};

window.richColor = function (hex) { if (richCommand('foreColor', hex)) richDone(); };
window.richToggle = function (cmd) { if (richCommand(cmd)) richDone(); };
window.richClear = function () {
  if (!richCommand('removeFormat')) return;
  richDone();
};

/** Bold / italic / underline / alignment buttons and the font and size shown for the words at the cursor. */
function richUpdateTools() {
  const box = document.querySelector('#ybTextSettings .yts[data-mode="rich"]');
  if (!box) return;
  box.querySelectorAll('[data-rich-state]').forEach(b => {
    let on = false;
    try { on = document.queryCommandState(b.dataset.richState); } catch (e) { /* ignore */ }
    b.classList.toggle('active', on);
    b.setAttribute('aria-pressed', on);
  });
  const node = richRange?.startContainer;
  const el   = node?.nodeType === 3 ? node.parentElement : node;
  let key = null, size = null;
  for (let x = el; x && x.id !== 'contentEditor'; x = x.parentElement) {
    key  ??= richFontOf(x);
    size ??= parseInt((String(x.style?.fontSize || '').match(/^(\d+)%$/) || [])[1], 10) || null;
  }
  const btn = box.querySelector('.yts-font-btn span');
  if (btn) {
    const f = RICH_FONTS().find(x => x.key === key);
    btn.textContent = f ? f.name : 'Normal';
    btn.style.fontFamily = f ? `'ybf-${f.key}'` : '';
  }
  const sel = box.querySelector('.yts-size');
  if (sel) sel.value = String(size || 100);
}

/** Every font once, for highlighted words. */
const RICH_FONTS = () => {
  const out = [], seen = new Set();
  for (const role of ['script', 'serif', 'sans']) {
    for (const key of Object.keys(state.content?.fonts?.[role] || {})) {
      if (key === 'classic' || seen.has(key)) continue;
      seen.add(key);
      out.push({ key, role, name: fontName(role, key), note: fontNote(role, key) });
    }
  }
  return out;
};

/** Text Settings while working in a message: it formats the highlighted words. */
function richPanelHTML() {
  const can  = richCanFormat();
  const open = state.openFontList === 'rich';
  const groups = { script: 'Script & display', serif: 'Serif', sans: 'Sans serif' };
  const fonts = RICH_FONTS();
  const tool = (cmd, icon, label, stateful = true) =>
    `<button type="button" class="yts-tool" onmousedown="event.preventDefault()" onclick="richToggle('${cmd}')" title="${label}" aria-label="${label}"${stateful ? ` data-rich-state="${cmd}" aria-pressed="false"` : ''}><i class="fa ${icon}"></i></button>`;
  return `
    <div class="yts" data-mode="rich">
      <div class="yts-title">Text Settings</div>
      <div class="yts-mode"><i class="fa fa-i-cursor"></i><span>Highlighted words</span><button type="button" onclick="leaveRichMode()">Whole yearbook</button></div>
      ${can
        ? '<p class="yts-hint">Highlight words in the text, then pick a font, size or colour. Only those words change.</p>'
        : '<p class="yts-hint">The faculty list is laid out in two columns by itself, so its words cannot be formatted. Its font follows <strong>Body</strong> in the whole-yearbook settings.</p>'}
      <fieldset class="yts-rich" ${can ? '' : 'disabled'}>
        <div class="yts-label">Font</div>
        <div class="yts-row">
          <div class="yts-font${open ? ' open' : ''}">
            <button type="button" class="yts-font-btn" onclick="toggleFontList('rich')" aria-haspopup="listbox" aria-expanded="${open}" aria-label="Font of the highlighted words">
              <span>Normal</span><i class="fa fa-chevron-down"></i>
            </button>
            <div class="yts-font-pop" ${open ? '' : 'hidden'}>
              <label class="yts-search"><i class="fa fa-magnifying-glass"></i>
                <input type="search" placeholder="Search ${fonts.length} fonts" aria-label="Search fonts" autocomplete="off" oninput="filterFonts(this.value)" onkeydown="fontListKeys(event)">
              </label>
              <div class="yts-font-list" role="listbox" aria-label="Fonts">
                ${Object.entries(groups).map(([role, title]) => `
                  <div class="yts-group" data-group="${role}">${title}</div>
                  ${fonts.filter(f => f.role === role).map(f => `
                    <button type="button" role="option" class="yts-font-opt" data-group="${role}" data-search="${esc(`${f.name} ${f.note}`.toLowerCase())}" onclick="richFont('${esc(f.key)}')" onkeydown="fontListKeys(event)">
                      <span style="font-family:'ybf-${esc(f.key)}'">${esc(f.name)}</span><small>${esc(f.note)}</small>
                    </button>`).join('')}`).join('')}
                <div class="yts-empty" hidden>No font matches that.</div>
              </div>
            </div>
          </div>
          <select class="yts-size" aria-label="Size of the highlighted words" title="Size of the highlighted words" onchange="richSize(this.value)">
            ${RICH_SIZES.map(v => `<option value="${v}"${v === 100 ? ' selected' : ''}>${v}%</option>`).join('')}
          </select>
        </div>

        <div class="yts-tools" role="toolbar" aria-label="Formatting">
          ${tool('bold', 'fa-bold', 'Bold')}${tool('italic', 'fa-italic', 'Italic')}${tool('underline', 'fa-underline', 'Underline')}
          <span class="yts-tool-sep"></span>
          ${tool('justifyLeft', 'fa-align-left', 'Align left')}${tool('justifyCenter', 'fa-align-center', 'Centre')}${tool('justifyRight', 'fa-align-right', 'Align right')}${tool('justifyFull', 'fa-align-justify', 'Justify')}
          <span class="yts-tool-sep"></span>
          <button type="button" class="yts-tool" onmousedown="event.preventDefault()" onclick="richClear()" title="Clear formatting" aria-label="Clear formatting"><i class="fa fa-text-slash"></i></button>
        </div>

        <div class="yts-label">Colour <span>Of the highlighted words</span></div>
        <div class="yts-colors">
          ${RICH_COLORS.map(([hex, name]) => `<button type="button" class="yed-swatch" style="--sw:${hex}" title="${name}" aria-label="${name}" onmousedown="event.preventDefault()" onclick="richColor('${hex}')"></button>`).join('')}
          <label class="yed-swatch-custom" title="Pick any colour"><input type="color" value="#9b1c1c" aria-label="Custom colour" onchange="richColor(this.value)"><i class="fa fa-eye-dropper"></i></label>
        </div>
      </fieldset>
    </div>`;
}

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
          One document for the year with the pictures of every event. Add each event, drop its pictures in and give them captions.
          <strong>New events are drafts.</strong> Alumni of this batch only see an event in their <strong>My Yearbooks</strong> album after you press <strong>Publish</strong>.
        </div>
        <div class="yb-event-new">
          <input type="text" id="ybEventTitle" class="ybw-select" maxlength="150" placeholder="Event name, e.g. Intramurals" aria-label="Event name">
          <input type="date" id="ybEventDate" class="ybw-select" aria-label="Event date">
          <select id="ybEventCategory" class="ybw-select" aria-label="Event category"></select>
          <button class="ybw-btn ybw-btn-primary" onclick="addEvent(this)"><i class="fa fa-plus"></i> Add Event</button>
          <span style="flex:1;"></span>
          <button class="ybw-btn ybw-btn-outline" onclick="openEventsAlbum(false)" title="Every event, drafts included"><i class="fa fa-eye"></i> Preview Album</button>
          <button class="ybw-btn ybw-btn-outline" onclick="openEventsAlbum(false, true)" title="Exactly what the alumni receive"><i class="fa fa-user-graduate"></i> Alumni Copy</button>
          <button class="ybw-btn ybw-btn-outline" onclick="openEventsAlbum(true)"><i class="fa fa-download"></i> Download PDF</button>
        </div>
        <div id="ybEventsList"></div>
      </div>`;
  }

  const list = $('ybEventsList');
  let events = [];
  try {
    const data = await api(withQuery(R.events, { batch_year: getYear() }));
    events = data.events || [];
    state.eventCategories = data.categories || {};
  } catch (e) {
    list.innerHTML = `<div class="yb-empty">${esc(e.message)}</div>`;
    return;
  }

  const categoryOptions = selected => '<option value="">Category…</option>'
    + Object.entries(state.eventCategories).map(([key, label]) => `<option value="${esc(key)}" ${key === selected ? 'selected' : ''}>${esc(label)}</option>`).join('');
  const newCategory = $('ybEventCategory');
  if (newCategory && !newCategory.options.length) newCategory.innerHTML = categoryOptions('');

  if (!events.length) {
    list.innerHTML = '<div class="yb-empty"><i class="fa fa-camera-retro"></i><strong>No events yet</strong>Add the first event of the year above.</div>';
    return;
  }

  const canPublish = window.__CAN_PUBLISH__ !== false;
  list.innerHTML = events.map(ev => {
    const published = ev.status === 'published';
    const lock = '<span class="yb-perm-inline" title="An administrator publishes events"><i class="fa fa-lock"></i> Admin publishes</span>';
    return `
    <div class="yb-event ${published ? 'is-published' : 'is-draft'}" data-id="${ev.id}">
      <div class="yb-event-status">
        ${published
          ? `<span class="yb-status yb-status-pub"><i class="fa fa-circle-check"></i> Published${ev.published_at ? ' · ' + esc(ev.published_at) : ''}</span>
             ${canPublish ? `<button class="ybw-btn ybw-btn-outline ybw-btn-sm" onclick="setEventStatus(${ev.id}, 'draft', this)"><i class="fa fa-eye-slash"></i> Unpublish</button>` : lock}`
          : `<span class="yb-status yb-status-draft"><i class="fa fa-pen-to-square"></i> Draft — not visible to alumni</span>
             ${canPublish ? `<button class="ybw-btn ybw-btn-primary ybw-btn-sm" onclick="setEventStatus(${ev.id}, 'published', this)" ${ev.photos.length ? '' : 'disabled title="Add a picture first"'}><i class="fa fa-upload"></i> Publish</button>` : lock}`}
      </div>
      <div class="yb-event-fields">
        <input type="text" class="ybw-select yb-event-title" value="${esc(ev.title)}" maxlength="150" aria-label="Event name">
        <input type="date" class="ybw-select yb-event-date" value="${esc(ev.event_date)}" aria-label="Event date">
        <select class="ybw-select yb-event-category" aria-label="Event category">${categoryOptions(ev.category)}</select>
        <button class="ybw-btn ybw-btn-outline ybw-btn-sm" data-save onclick="saveEvent(${ev.id}, this)"><i class="fa fa-floppy-disk"></i> Save</button>
        ${canPublish ? `<button class="ybw-btn ybw-btn-danger ybw-btn-sm" onclick="deleteEvent(${ev.id}, this)" aria-label="Delete event"><i class="fa fa-trash"></i></button>` : ''}
      </div>
      <textarea class="ybw-honor-message yb-event-desc" maxlength="1000" placeholder="Short description (optional)…" aria-label="Event description">${esc(ev.description)}</textarea>
      <div class="yb-gallery" data-gallery="event-${ev.id}">
        ${ev.photos.map((p, n) => `
          <figure class="yb-event-photo">
            ${slotHTML({ type: 'event', params: { photo_id: p.id }, url: p.url, label: `${ev.title} — picture ${n + 1}`, swap: `event-${ev.id}`, caption: p.caption ?? '' })}
            <figcaption class="${p.caption ? '' : 'is-empty'}">${esc(p.caption || 'No caption yet')}</figcaption>
          </figure>`).join('')}
        ${slotHTML({ type: 'event', params: { event_id: ev.id }, add: true, label: 'Add pictures', icon: 'fa-plus', cls: 'yb-slot-add' })}
      </div>
    </div>`;
  }).join('');
}

window.addEvent = function (button) {
  if (!requireYear()) return;
  const title = val('ybEventTitle').trim();
  if (!title) { toast('Type the event name first.', 'error'); $('ybEventTitle').focus(); return; }

  return busy(button, 'Adding…', async () => {
    const data = await api(R.events, { method: 'POST', body: { batch_year: getYear(), title, event_date: val('ybEventDate') || null, category: val('ybEventCategory') || null } });
    $('ybEventTitle').value    = '';
    $('ybEventDate').value     = '';
    $('ybEventCategory').value = '';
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
        category:    card.querySelector('.yb-event-category').value || null,
        description: card.querySelector('.yb-event-desc').value,
      },
    });
    toast(data.message || 'Event saved.', 'success');
  });
};

// Publishing is a separate, deliberate action: saving never publishes.
window.setEventStatus = async function (id, status, button) {
  if (status === 'draft' && !(window.askConfirm ? await askConfirm('Unpublish this event? Alumni will no longer see it in their events album.', { okText: 'Unpublish' }) : confirm('Unpublish this event? Alumni will no longer see it in their events album.'))) return;
  return busy(button, status === 'published' ? 'Publishing…' : 'Unpublishing…', async () => {
    const data = await api(`${R.events}/${id}/status`, { method: 'PATCH', body: { status } });
    toast(data.message, 'success');
    await loadEventsPanel();
  });
};

window.deleteEvent = async function (id, button) {
  if (!(window.askConfirm ? await askConfirm('Delete this event and all of its pictures?', { okText: 'Delete' }) : confirm('Delete this event and all of its pictures?'))) return;
  return busy(button, '', async () => {
    const data = await api(`${R.events}/${id}`, { method: 'DELETE' });
    toast(data.message || 'Event removed.', 'success');
    await loadEventsPanel();
  });
};

window.openEventsAlbum = async function (download, publishedOnly = false) {
  if (!requireYear()) return;
  const query = { batch_year: getYear() };
  if (download) query.download = 1;
  if (publishedOnly) query.published = 1;
  const url = withQuery(R.eventsAlbum, query);

  if (download) { window.location.href = url; return; }

  showPreview(`Events Album ${getYear()} — ${publishedOnly ? 'alumni copy' : 'staff preview'}`, 'Compiling the event pictures…', false);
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
    const value = printsAs(content.text[f.key] ?? '');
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
        Every heading, label and fixed paragraph in the yearbook can be reworded here. The wording is saved for
        <strong>Batch ${esc(getYear())}</strong> only.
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
  if (field && input) { input.value = printsAs(field.default); input.focus(); }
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

// ─── Text Style (right panel) ─────────────────────────────────────────────────
// Word-style: the fonts, sizes and colour sit beside the page you are editing.
// Click into any text box and the card of the font it prints in lights up.
// A change shows at once in the page's text boxes and saves itself quietly
// half a second later: no Apply button, no message.

// Browser copies of the yearbook fonts, so every sample is drawn in its font.
function injectFontFaces(samples) {
  if ($('ybFontFaces')) return;
  const rules = [];
  // ybf-<key>: one name per font, whatever its role, for highlighted words.
  const aliased = new Set();
  Object.values(samples).forEach(role => Object.entries(role).forEach(([key, f]) => {
    if (aliased.has(key)) return;
    aliased.add(key);
    if (f.url) {
      rules.push(`@font-face { font-family: 'ybf-${key}'; src: url('${f.url}') format('truetype'); font-display: swap; }`);
      if (f.italic_url) rules.push(`@font-face { font-family: 'ybf-${key}'; src: url('${f.italic_url}') format('truetype'); font-style: italic; font-display: swap; }`);
    } else {
      const local = (f.stack.match(/'[^']+'|[^,\s][^,]*/g) || []).map(n => n.replace(/'/g, '').trim()).filter(n => !/^(serif|sans-serif)$/.test(n));
      if (local.length) rules.push(`@font-face { font-family: 'ybf-${key}'; src: ${local.map(n => `local('${n}')`).join(', ')}; }`);
    }
  }));
  Object.values(samples).forEach(role => Object.values(role).forEach(f => {
    if (f.family && f.url) rules.push(`@font-face { font-family: '${f.family}'; src: url('${f.url}') format('truetype'); font-display: swap; }`);
    if (f.family && f.italic_url) rules.push(`@font-face { font-family: '${f.family}'; src: url('${f.italic_url}') format('truetype'); font-style: italic; font-display: swap; }`);
  }));
  const style = document.createElement('style');
  style.id = 'ybFontFaces';
  style.textContent = rules.join('\n');
  document.head.appendChild(style);
}

const FONT_ROLES = [
  { role: 'script', short: 'Headings', title: 'Headings',           hint: 'Titles and section names', scale: 'heading_scale' },
  { role: 'serif',  short: 'Names',    title: 'Names & quotations', hint: 'Graduate names, poems, verses', scale: 'name_scale' },
  { role: 'sans',   short: 'Body',     title: 'Body text',          hint: 'Messages, lists, captions', scale: 'font_scale' },
];

const SCALE_LIMITS = { font_scale: [90, 110], heading_scale: [85, 115], name_scale: [90, 112] };

const STYLE_SWATCHES = [['#9b1c1c', 'School maroon'], ['#1e3a8a', 'Navy'], ['#166534', 'Green'], ['#a16207', 'Gold'], ['#6b21a8', 'Purple'], ['#111827', 'Black']];

// Ready-made pairings for people who are not sure which fonts go together.
const STYLE_PRESETS = [
  { name: 'Classic',  font_script: 'classic',     font_serif: 'dejavu-serif', font_sans: 'dejavu-sans', accent_color: '#9b1c1c' },
  { name: 'Elegant',  font_script: 'great-vibes', font_serif: 'spectral',     font_sans: 'lato',        accent_color: '#9b1c1c' },
  { name: 'Modern',   font_script: 'cinzel',      font_serif: 'spectral',     font_sans: 'fira-sans',   accent_color: '#1e3a8a' },
  { name: 'Formal',   font_script: 'pinyon',      font_serif: 'cardo',        font_sans: 'pt-sans',     accent_color: '#111827' },
  { name: 'Playful',  font_script: 'playball',    font_serif: 'alice',        font_sans: 'poppins',     accent_color: '#166534' },
];

const STYLE_KEYS = ['font_script', 'font_serif', 'font_sans', 'font_scale', 'heading_scale', 'name_scale', 'accent_color'];

function fontStack(role, key) {
  const f = state.content?.font_samples?.[role]?.[key];
  if (!f) return 'inherit';
  return f.family ? `'${f.family}', ${f.stack}` : f.stack;
}

const fontName  = (role, key) => (state.content?.fonts?.[role]?.[key] || key).replace(/\s*\((.*)\)$/, '');
const fontNote  = (role, key) => ((state.content?.fonts?.[role]?.[key] || '').match(/\((.*)\)$/) || [])[1] || '';
const styleDirty = () => !!state.styleDraft && !!state.content && STYLE_KEYS.some(k => String(state.styleDraft[k]) !== String(state.content.style[k] ?? ''));

/** Draw the whole Text Style panel from the current draft. */
async function loadFontsPanel(keepDraft = false) {
  const el      = $('ybTextSettings');
  const content = await ensureContent();
  if (!content || !el) return;
  injectFontFaces(content.font_samples || {});

  if (!keepDraft || !state.styleDraft) {
    state.styleDraft = Object.fromEntries(STYLE_KEYS.map(k => [k, content.style[k] ?? (k.endsWith('scale') ? 100 : '')]));
  }
  if (state.richMode && richEditor()) {
    el.innerHTML = richPanelHTML();
    if (state.openFontList === 'rich') el.querySelector('.yts-search input')?.focus({ preventScroll: true });
    richUpdateTools();
    applyStyleToSheet();
    return;
  }

  const d    = state.styleDraft;
  const role = FONT_ROLES.find(r => r.role === state.contextRole) || FONT_ROLES[0];
  const key  = d[`font_${role.role}`];
  const size = Number(d[role.scale]) || 100;
  const [min, max] = SCALE_LIMITS[role.scale];
  const sizes = [...new Set([...Array.from({ length: Math.floor((max - min) / 5) + 1 }, (_, i) => min + i * 5), max, size])].sort((a, b) => a - b);
  const open = state.openFontList === role.role;
  const looksOn = p => ['font_script', 'font_serif', 'font_sans', 'accent_color'].every(k => String(d[k]).toLowerCase() === String(p[k]).toLowerCase());

  // Like Canva's text settings: one kind of text at a time (it follows the text
  // box you click into), a searchable font list, a size list and colours.
  el.innerHTML = `
    <div class="yts" data-role="${role.role}">
      <div class="yts-title">Text Settings</div>

      <div class="yts-seg" role="radiogroup" aria-label="Which text">
        ${FONT_ROLES.map(r => `<button type="button" role="radio" aria-checked="${r.role === role.role}" class="${r.role === role.role ? 'active' : ''}" onclick="setTextRole('${r.role}')">${esc(r.short)}</button>`).join('')}
      </div>
      <p class="yts-hint">${esc(role.hint)}, across the whole yearbook. Changes save by themselves.</p>

      <div class="yts-label">Font</div>
      <div class="yts-row">
        <div class="yts-font${open ? ' open' : ''}">
          <button type="button" class="yts-font-btn" onclick="toggleFontList('${role.role}')" aria-haspopup="listbox" aria-expanded="${open}" aria-label="${esc(role.title)} font: ${esc(fontName(role.role, key))}">
            <span style="font-family:${esc(fontStack(role.role, key))}">${esc(fontName(role.role, key))}</span>
            <i class="fa fa-chevron-down"></i>
          </button>
          <div class="yts-font-pop" ${open ? '' : 'hidden'}>
            <label class="yts-search"><i class="fa fa-magnifying-glass"></i>
              <input type="search" placeholder="Search fonts" aria-label="Search fonts" autocomplete="off" oninput="filterFonts(this.value)" onkeydown="fontListKeys(event)">
            </label>
            <div class="yts-font-list" role="listbox" aria-label="${esc(role.title)} fonts">
              ${Object.keys(content.fonts[role.role]).map(k => `
                <button type="button" role="option" class="yts-font-opt${k === key ? ' active' : ''}" aria-selected="${k === key}" data-search="${esc(`${fontName(role.role, k)} ${fontNote(role.role, k)}`.toLowerCase())}" onclick="chooseFont('${role.role}', '${esc(k)}')" onkeydown="fontListKeys(event)">
                  <span style="font-family:${esc(fontStack(role.role, k))}">${esc(fontName(role.role, k))}</span>
                  <small>${esc(fontNote(role.role, k))}</small>
                </button>`).join('')}
              <div class="yts-empty" hidden>No font matches that.</div>
            </div>
          </div>
        </div>
        <select class="yts-size" aria-label="${esc(role.title)} size" title="Text size (kept within safe limits so pages do not overflow)" onchange="setScale('${role.scale}', this.value)">
          ${sizes.map(v => `<option value="${v}"${v === size ? ' selected' : ''}>${v}%</option>`).join('')}
        </select>
      </div>

      <div class="yts-label">Colour <span>Headings and lines</span></div>
      <div class="yts-colors">
        ${STYLE_SWATCHES.map(([hex, name]) => `<button type="button" class="yed-swatch${hex.toLowerCase() === String(d.accent_color).toLowerCase() ? ' active' : ''}" style="--sw:${hex}" title="${name}" aria-label="${name}" onclick="pickAccent('${hex}')"></button>`).join('')}
        <label class="yed-swatch-custom" title="Pick any colour"><input type="color" value="${esc(d.accent_color)}" aria-label="Custom colour" onchange="pickAccent(this.value)"><i class="fa fa-eye-dropper"></i></label>
      </div>

      <div class="yts-label">Quick looks <span>Sets every font at once</span></div>
      <div class="yts-looks">
        ${STYLE_PRESETS.map((p, i) => `<button type="button" class="yts-look${looksOn(p) ? ' active' : ''}" onclick="applyPreset(${i})" style="--acc:${p.accent_color}" title="${p.name}">
          <span class="yts-look-aa" style="font-family:${esc(fontStack('script', p.font_script))}">Aa</span><span>${p.name}</span>
        </button>`).join('')}
      </div>
    </div>`;

  if (open) {
    const list = el.querySelector('.yts-font-list');
    const on   = list?.querySelector('.active');
    if (on) list.scrollTop = on.offsetTop - list.clientHeight / 2;
    el.querySelector('.yts-search input')?.focus({ preventScroll: true });
  }
  applyStyleToSheet();
}

// A style change: show it in the text boxes now, save it quietly in a moment.
function styleChanged() {
  applyStyleToSheet();
  loadFontsPanel(true);
  if (styleDirty()) scheduleStyleSave();
}

let styleTimer = null;
function scheduleStyleSave() {
  clearTimeout(styleTimer);
  styleTimer = setTimeout(() => { if (styleDirty()) saveFonts(); }, 600);
}

// Like Word: every text box on the page shows the font, size and colour its
// text prints in, and follows the style panel while you change it.
const ROLE_SCALE = { script: 'heading_scale', serif: 'name_scale', sans: 'font_scale' };
function applyStyleToSheet() {
  const d    = state.styleDraft;
  const root = document.querySelector('.yed-body');
  if (!d || !root) return;
  Object.entries(ROLE_SCALE).forEach(([role, scale]) => {
    root.style.setProperty(`--yb-font-${role}`, fontStack(role, d[`font_${role}`]));
    root.style.setProperty(`--yb-size-${role}`, String((parseInt(d[scale], 10) || 100) / 100));
  });
  root.style.setProperty('--yb-accent', d.accent_color || '#9b1c1c');
  tagTextRoles();
}

function tagTextRoles() {
  document.querySelectorAll('#ybSheet textarea, #ybSheet input[type="text"], #ybSheet input:not([type]), #ybSheet [contenteditable="true"], #ybInspectGrad textarea, #ybInspectGrad input[type="text"]')
    .forEach(el => {
      const role = fieldRole(el);
      if (role && el.dataset.ybRole !== role) el.dataset.ybRole = role;
      if (printsItalic(el)) { if (!('ybItalic' in el.dataset)) el.dataset.ybItalic = ''; }
      else if ('ybItalic' in el.dataset) delete el.dataset.ybItalic;
      // The messages and the cover story print justified.
      if (el.id === 'contentEditor') el.classList.toggle('is-justified', richCanFormat());
    });
}

// Poems and verses print in italic (headings always do; see the stylesheet).
const ITALIC_KEYS = new Set(['sections_verse', 'memories_lines']);
const printsItalic = el => ITALIC_KEYS.has(el.dataset?.key) || el.id === 'staffPoemInput' || /^verses\w+TextInput$/.test(el.id)
  || (el.id === 'contentEditor' && /_message$/.test(state.selectedType || ''));   // the four messages

// Panels draw their text boxes later; give new ones their font too.
let tagTimer = null;
const tagObserver = new MutationObserver(() => { clearTimeout(tagTimer); tagTimer = setTimeout(tagTextRoles, 50); });
['ybSheet', 'ybInspectGrad'].forEach(id => { const el = $(id); if (el) tagObserver.observe(el, { childList: true, subtree: true }); });
abort.signal.addEventListener('abort', () => tagObserver.disconnect());

window.toggleFontList = function (role) {
  state.openFontList = state.openFontList === role ? null : role;
  loadFontsPanel(true);
};

/** Headings / Names / Body: which kind of text the panel sets. */
window.setTextRole = function (role) {
  state.contextRole  = role;
  state.openFontList = null;
  loadFontsPanel(true);
};

// The font search: filters the list as you type (no redraw, so typing goes on).
window.filterFonts = function (query) {
  const list = document.querySelector('#ybTextSettings .yts-font-list');
  if (!list) return;
  const words = String(query).toLowerCase().trim().split(/\s+/).filter(Boolean);
  let shown = 0;
  list.querySelectorAll('.yts-font-opt').forEach(o => {
    const hit = words.every(w => o.dataset.search.includes(w));
    o.hidden = !hit;
    if (hit) shown++;
  });
  list.querySelector('.yts-empty').hidden = shown > 0;
  list.querySelectorAll('.yts-group').forEach(g => {
    g.hidden = !list.querySelector(`.yts-font-opt[data-group="${g.dataset.group}"]:not([hidden])`);
  });
};

// Arrow keys move through the list, Enter in the search picks the first match.
window.fontListKeys = function (e) {
  const pop = e.target.closest('.yts-font-pop');
  if (!pop) return;
  const opts = [...pop.querySelectorAll('.yts-font-opt:not([hidden])')];
  const i = opts.indexOf(document.activeElement);
  if (e.key === 'ArrowDown') { e.preventDefault(); (opts[i + 1] || opts[0])?.focus(); }
  else if (e.key === 'ArrowUp') { e.preventDefault(); i <= 0 ? pop.querySelector('.yts-search input').focus() : opts[i - 1].focus(); }
  else if (e.key === 'Enter' && e.target.matches('input')) { e.preventDefault(); opts[0]?.click(); }
};

window.chooseFont = function (role, key) {
  state.styleDraft[`font_${role}`] = key;
  state.openFontList = null;
  styleChanged();
};

window.applyPreset = function (i) {
  const p = STYLE_PRESETS[i];
  ['font_script', 'font_serif', 'font_sans', 'accent_color'].forEach(k => { state.styleDraft[k] = p[k]; });
  state.openFontList = null;
  styleChanged();
};

window.setScale = function (key, value) {
  const [min, max] = SCALE_LIMITS[key];
  state.styleDraft[key] = Math.max(min, Math.min(max, parseInt(value, 10) || 100));
  styleChanged();
};

window.pickAccent = function (hex) {
  state.styleDraft.accent_color = hex;
  styleChanged();
};

// Style saves run one after another, so an older save can never land after
// (and overwrite) a newer one.
let styleSaveChain = Promise.resolve();
window.saveFonts = function () {
  clearTimeout(styleTimer);
  const run = styleSaveChain.then(saveFontsNow);
  styleSaveChain = run.catch(() => {});
  return run;
};

async function saveFontsNow() {
  if (!getYear() || !styleDirty()) return;   // nothing new since the last save
  const content = state.content;
  const style = Object.fromEntries(STYLE_KEYS.map(k => [k, k.endsWith('scale') ? parseInt(state.styleDraft[k], 10) : state.styleDraft[k]]));
  try {
    await api(R.content, { method: 'POST', body: { batch_year: getYear(), style } });
    Object.assign(content.style, style);   // a newer change made meanwhile is saved by its own timer
    if (state.mode === 'preview') renderPagePreview();
  } catch (e) {
    toast(e.message, 'error');
    setSaveState('dirty');                 // the Save button tries again
  }
}

// ─── Which font does the focused text print in? ───────────────────────────────

const HEADING_KEYS = new Set(['cover_title', 'vm_vision_title', 'vm_mission_title', 'vm_values_title', 'hymn_title_script', 'messages_banner',
  'comm_title', 'grad_quote', 'classphoto_adviser_label', 'memories_title', 'places_title', 'cover_story_title', 'staff_title', 'staff_poem_title']);
const NAME_KEYS = new Set(['grad_side_text', 'classphoto_title', 'sections_verse', 'memories_lines']);

function fieldRole(el) {
  if (!el?.closest?.('#ybSheet, #ybInspectGrad')) return null;
  const key = el.dataset?.key;
  if (key) return HEADING_KEYS.has(key) ? 'script' : NAME_KEYS.has(key) ? 'serif' : 'sans';
  if (el.id === 'contentTextarea' || el.id === 'contentEditor') return state.page === 'cover_story' ? 'serif' : 'sans';
  if (el.id === 'staffPoemInput' || el.closest('.ybw-grad-details, #ybPanel-verses, #ybPanel-graduates')) return 'serif';
  return 'sans';
}

// Clicking into a text box switches the panel to the kind of text it prints in.
function highlightContextRole(role) {
  if (state.contextRole === role) return;
  state.contextRole = role;
  if (!state.openFontList) loadFontsPanel(true);
}

listen(document, 'focusin', e => {
  if (!e.target.matches?.('input[type="text"], input:not([type]), textarea')) return;
  const role = fieldRole(e.target);
  if (role) highlightContextRole(role);
});

listen(document, 'keydown', e => {
  if (e.key === 'Escape' && state.openFontList) {
    state.openFontList = null;
    loadFontsPanel(true).then(() => document.querySelector('#ybTextSettings .yts-font-btn')?.focus());
  }
});

listen(document, 'click', e => {
  if (state.openFontList && !e.target.closest('.yts-font') && !e.target.closest('.yed-tool')) {
    state.openFontList = null;
    loadFontsPanel(true);
  }
});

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

// Which editor page fixes a checklist item.
const CHECK_PAGE_BY_LABEL = { 'Front cover': 'cover', 'Vision & Mission background': 'vision', 'School hymn': 'hymn' };
const checkPage = item => CHECK_PAGE_BY_LABEL[item.label] || (item.tab === 'step2' ? 'graduates' : item.tab);

/** The "Ready to Publish" checklist on the right, and the status dot of every page. */
let checkSeq = 0;
async function loadBuildStep() {
  updatePrintHint();
  const el = $('ybChecklist');
  if (!el || !getYear()) return;
  if (!el.querySelector('.yed-check')) el.innerHTML = '<div class="yed-muted"><i class="fa fa-spinner fa-spin"></i> Checking the yearbook…</div>';
  const seq = ++checkSeq;

  try {
    const query = { batch_year: getYear() };
    if (getStrand()) query.strand = getStrand();
    const items = (await api(withQuery(R.checklist, query))).items || [];
    if (seq !== checkSeq) return;   // a newer check is on its way

    const done = items.filter(i => i.status === 'ok').length;
    $('bsReady').textContent    = `${done}/${items.length}`;
    $('ybProgress').textContent = `${done}/${items.length} ready`;

    // A page shows its worst status: needs attention > optional > ready.
    const rank = { ok: 0, optional: 1, missing: 2 };
    const pageStatus = {};
    items.forEach(i => {
      const page = checkPage(i);
      if (!(page in pageStatus) || rank[i.status] > rank[pageStatus[page]]) pageStatus[page] = i.status;
    });
    const label = { ok: 'Ready', missing: 'Needs work', optional: 'Optional (left out if empty)' };
    // What is still missing on each page, for the tooltips and the chip by Save.
    state.pageStatus = {};
    items.forEach(i => {
      const page  = checkPage(i);
      const entry = state.pageStatus[page] ||= { status: pageStatus[page], todo: [] };
      if (i.status !== 'ok') entry.todo.push(`${i.label}: ${i.detail}`);
    });
    document.querySelectorAll('.yed-page-item .yed-dot').forEach(dot => {
      const page   = dot.id.replace('ybDot-', '');
      const status = pageStatus[page];
      dot.className = 'yed-dot' + (status ? ` is-${status}` : '');
      dot.title     = [label[status], ...(state.pageStatus[page]?.todo || [])].filter(Boolean).join('\n');
    });
    renderPageStatus();
    // Each folded group shows the most urgent status of its pages.
    document.querySelectorAll('.yed-group').forEach(group => {
      const statuses = [...group.querySelectorAll('.yed-page-item .yed-dot')].map(d => (d.className.match(/is-(\w+)/) || [])[1]).filter(Boolean);
      const worst = statuses.sort((a, b) => rank[b] - rank[a])[0];
      const dot = group.querySelector('.yed-group-dot');
      dot.className = 'yed-dot yed-group-dot' + (worst ? ` is-${worst}` : '');
      dot.title = label[worst] || '';
    });
    const missing = items.filter(i => i.status === 'missing').length;
    $('ybCheckBadge').hidden = !missing;
    $('ybCheckBadge').textContent = missing;

    const icon = { ok: 'fa-circle-check', missing: 'fa-circle-exclamation', optional: 'fa-circle-minus' };
    const row  = i => `
      <button type="button" class="yed-check is-${i.status}" data-tab="${esc(i.tab)}" data-label="${esc(i.label)}" onclick="ybFix(this.dataset.tab, this.dataset.label)">
        <i class="fa ${icon[i.status] || icon.optional}"></i>
        <span><strong>${esc(i.label)}</strong><small>${esc(i.detail)}</small></span>
        <i class="fa fa-chevron-right yed-check-go" aria-hidden="true"></i>
      </button>`;
    const group = (status, title, open) => {
      const list = items.filter(i => i.status === status);
      if (!list.length) return '';
      return `
        <details class="yed-check-group is-${status}" ${open ? 'open' : ''}>
          <summary><span>${title}</span><span class="yed-check-count">${list.length}</span></summary>
          ${list.map(row).join('')}
        </details>`;
    };
    const pct = items.length ? Math.round(done / items.length * 100) : 0;

    el.innerHTML = `
      <div class="yed-check-progress" title="${done} of ${items.length} ready">
        <div class="yed-check-bar"><span style="width:${pct}%"></span></div>
        <span>${pct}% ready</span>
      </div>
      ${group('missing', 'Needs attention', true)}
      ${group('optional', 'Optional pages (left out if empty)', true)}
      ${group('ok', 'Ready', false)}`;
  } catch (e) {
    el.innerHTML = `<div class="yed-muted">${esc(e.message)}</div>`;
  }
}

function renderPageStatus() {
  const chip = $('ybPageStatus');
  if (!chip) return;
  const info = state.pageStatus?.[state.page];
  chip.hidden = !info?.status;
  if (!info?.status) return;
  const text = {
    ok:       '<i class="fa fa-circle-check"></i> Ready',
    missing:  '<i class="fa fa-circle-exclamation"></i> Needs work',
    optional: '<i class="fa fa-circle-minus"></i> Optional',
  }[info.status];
  const todo = info.todo.map(t => t.split(': ').slice(1).join(': '));
  chip.className = `yed-page-status is-${info.status}`;
  chip.innerHTML = text + (todo.length ? ` <span>· ${esc(todo.join(' · '))}</span>` : '');
  chip.title     = info.todo.join('\n') || 'Everything this page needs is in place.';
}

// Jump from a checklist item to the page that fixes it.
window.ybFix = function (tab, label = '') {
  const page = checkPage({ tab, label });
  if ($('ybApp').hidden) { state.page = findPage(page) ? page : state.page; enterEditor(); return; }
  openPage(findPage(page) ? page : 'cover');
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
  state.bookView?.destroy();
  state.bookView = null;
  $('previewPages').hidden = true;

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
  const ready = () => {
    $('previewLoading').style.display = 'none';
    $('previewActions').style.display = 'flex';
    $('publishBtn').style.display     = yearbook && window.__CAN_PUBLISH__ !== false ? '' : 'none';
    $('previewHint').innerHTML        = yearbook
      ? '<i class="fa fa-circle-info"></i> Review the pages, then print or publish.'
      : '<i class="fa fa-circle-info"></i> The album is shared with this batch automatically.';
  };

  // Phones: draw the pages ourselves; the browser can't show a PDF in the modal.
  if (window.PdfPages?.needed()) {
    const box = $('previewPages');
    box.hidden = false;
    ready();
    state.bookView = PdfPages.render(box, blob, { fallbackUrl: state.previewUrl, loadingText: 'Drawing the pages…' });
    return;
  }

  frame.onload = () => { ready(); frame.style.display = 'block'; };
  frame.src = state.previewUrl + '#toolbar=0&navpanes=0&view=FitH';
}

window.closePreviewModal = function () {
  clearInterval(buildTicker);
  $('previewModal').style.display = 'none';
  $('previewFrame').src = 'about:blank';
  state.bookView?.destroy();
  state.bookView = null;
  $('previewPages').hidden = true;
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
  // Drawn pages (phones): open the PDF itself so the phone's viewer can print it.
  if (state.previewUrl && state.bookView) {
    window.open(state.previewUrl, '_blank', 'noopener');
    toast('The PDF opened in a new tab. Print it from there.', 'info');
    return;
  }
  if (!state.previewUrl || frame.style.display === 'none') { toast('The preview is not ready yet.', 'error'); return; }

  try {
    frame.contentWindow.focus();
    frame.contentWindow.print();
    if (getPrintMode() === 'duplex') {
      toast('In the print dialog, keep “Print on both sides” on and choose “Flip on long edge”.', 'info');
    }
  } catch (e) {
    // Some browsers block printing an embedded PDF: open it in its own tab instead.
    window.open(state.previewUrl, '_blank', 'noopener');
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
        <div class="ybw-lib-title">${esc(y.title)} <span class="ybw-status ybw-status-pub" title="Alumni of this batch can open it"><i class="fa fa-circle-check"></i> Published</span></div>
        <div class="ybw-lib-meta">Batch ${esc(y.batch_year)} &middot; ${esc(y.size)} &middot; ${y.downloads} download${y.downloads === 1 ? '' : 's'} &middot; updated just now</div>
      </div>
      <div class="ybw-lib-actions">
        <button type="button" class="ybw-btn ybw-btn-sm ybw-btn-outline" onclick="editYearbook('${esc(y.batch_year)}', '${esc(y.strand)}')"><i class="fa fa-pen-to-square"></i> Edit</button>
        <a href="${esc(y.download_url)}" class="ybw-btn ybw-btn-sm ybw-btn-outline" data-turbo="false"><i class="fa fa-download"></i> Download</a>
        <form method="POST" action="${esc(R.status.replace('__ID__', y.yearbook_id))}" onsubmit="return confirm('Unpublish this yearbook? Alumni will stop seeing it, but it stays here and you can publish it again any time.')" style="display:inline">
          <input type="hidden" name="_token" value="${esc(meta('csrf-token'))}">
          <input type="hidden" name="_method" value="PATCH">
          <button type="submit" class="ybw-btn ybw-btn-sm ybw-btn-outline" title="Hide from alumni without deleting"><i class="fa fa-eye-slash"></i> Unpublish</button>
        </form>
        <form method="POST" action="${esc(destroy)}" onsubmit="return confirm('Delete this yearbook for good? The PDF is removed. To only hide it from alumni, use Unpublish instead.')" style="display:inline">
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

window.ybBulkDelete = async function () {
  const boxes = libraryChecks().filter(c => c.checked);
  if (!boxes.length) return;
  if (!(window.askConfirm ? await askConfirm(`Delete ${boxes.length} selected yearbook${boxes.length === 1 ? '' : 's'}? This cannot be undone.`, { okText: 'Delete' }) : confirm(`Delete ${boxes.length} selected yearbook${boxes.length === 1 ? '' : 's'}? This cannot be undone.`))) return;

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
    // Taken off Settings → Batch years: its published yearbook can still be edited.
    yearSelect.add(new Option(String(year), String(year)));
  }

  yearSelect.value = String(year);
  const strandSelect = $('sharedStrand');
  strandSelect.value = [...strandSelect.options].some(o => o.value === strand) ? strand : '';

  await onBatchYearChange(String(year));
  await enterEditor();
  toast(`Editing Batch ${year}. Change any page, then press Publish to replace the published copy.`, 'info');
};

// ─── Start-up ─────────────────────────────────────────────────────────────────

listen($('previewModal'), 'click', e => { if (e.target === $('previewModal')) closePreviewModal(); });

ybUpdateBulk();
updatePrintHint();

// Deep link (e.g. from the Event Archive): /yearbook?batch=2024&tab=events
// opens that batch straight on the requested page. The editor keeps this in
// the address bar, so a refresh comes back here too.
(async function openFromLink() {
  const params = new URLSearchParams(window.location.search);
  const year   = params.get('batch');
  if (!/^\d{4}$/.test(year || '')) return;

  const yearSelect = $('sharedBatchYear');
  if (![...yearSelect.options].some(o => o.value === year)) {
    // A school year can have events before it is on Settings → Batch years.
    yearSelect.add(new Option(year, year));
  }
  yearSelect.value = year;
  const strand = params.get('strand');
  const strandSelect = $('sharedStrand');
  if (strand && strandSelect && [...strandSelect.options].some(o => o.value === strand)) strandSelect.value = strand;
  await onBatchYearChange(year);

  const tab = params.get('tab');
  if (tab && findPage(tab)) state.page = tab;
  await enterEditor();
})();

})();
