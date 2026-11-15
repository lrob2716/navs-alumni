'use strict';

// ─── Yearbook PDF preview ───────────────────────────────────────────────────
// Desktop browsers show the PDF in their own viewer (iframe). Phones can't:
// Android Chrome won't show a PDF inside a page, iPhone Safari shows only the
// first page, and Chrome blocks its viewer inside embedded frames (device
// simulators). There the pages are drawn with PDF.js instead.
const PDFJS_URL    = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
const PDFJS_WORKER = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
const PDFJS_FONTS  = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/standard_fonts/';

let pdfjsPromise = null;
let pdfSession   = 0;     // bumps on every open/close so stale renders stop
let pdfDoc       = null;
let pdfObserver  = null;

function drawPagesInstead() {
  let embedded = false;
  try { embedded = window.self !== window.top; } catch (e) { embedded = true; }
  return embedded || window.matchMedia('(max-width: 768px), (pointer: coarse)').matches;
}

function loadPdfJs() {
  if (window.pdfjsLib) return Promise.resolve(window.pdfjsLib);
  if (!pdfjsPromise) {
    pdfjsPromise = new Promise((resolve, reject) => {
      const s = document.createElement('script');
      s.src = PDFJS_URL;
      s.onload = () => { window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER; resolve(window.pdfjsLib); };
      s.onerror = () => { pdfjsPromise = null; s.remove(); reject(new Error('PDF.js failed to load')); };
      document.head.appendChild(s);
    });
  }
  return pdfjsPromise;
}

function pdfStatus(box, icon, html) {
  box.innerHTML = `<div class="al-pdf-status"><i class="fa ${icon}"></i>${html}</div>`;
}

function stopPdfPages() {
  pdfSession++;
  pdfObserver?.disconnect();
  pdfObserver = null;
  pdfDoc?.destroy();
  pdfDoc = null;
}

async function renderPdfPages(url, downloadUrl) {
  const box = document.getElementById('alPdfPages');
  const session = ++pdfSession;
  pdfStatus(box, 'fa-spinner fa-spin', 'Opening the yearbook…');
  box.scrollTop = 0;

  try {
    const pdfjsLib = await loadPdfJs();
    if (session !== pdfSession) return;
    const doc = await pdfjsLib.getDocument({ url, withCredentials: true, standardFontDataUrl: PDFJS_FONTS }).promise;
    if (session !== pdfSession) { doc.destroy(); return; }
    pdfDoc = doc;

    const first = await doc.getPage(1);
    const base  = first.getViewport({ scale: 1 });
    box.innerHTML = '';

    // One placeholder per page, sized like the page, drawn when scrolled near.
    const holders = [];
    for (let n = 1; n <= doc.numPages; n++) {
      const holder = document.createElement('div');
      holder.className = 'al-pdf-page';
      holder.style.aspectRatio = `${base.width} / ${base.height}`;
      holder.dataset.page = n;
      holder.innerHTML = `<span class="al-pdf-page-no">${n} / ${doc.numPages}</span>`;
      box.appendChild(holder);
      holders.push(holder);
    }

    const draw = async holder => {
      if (holder.dataset.drawn) return;
      holder.dataset.drawn = '1';
      const page = await doc.getPage(Number(holder.dataset.page));
      if (session !== pdfSession) return;
      const vp1   = page.getViewport({ scale: 1 });
      holder.style.aspectRatio = `${vp1.width} / ${vp1.height}`;
      const dpr   = Math.min(window.devicePixelRatio || 1, 2);
      const scale = (holder.clientWidth * dpr) / vp1.width;
      const vp    = page.getViewport({ scale });
      const canvas = document.createElement('canvas');
      canvas.width  = Math.floor(vp.width);
      canvas.height = Math.floor(vp.height);
      await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
      if (session !== pdfSession) return;
      holder.prepend(canvas);
      page.cleanup();
    };

    pdfObserver = new IntersectionObserver(entries => {
      entries.forEach(e => { if (e.isIntersecting) draw(e.target).catch(() => { delete e.target.dataset.drawn; }); });
    }, { root: box, rootMargin: '600px 0px' });
    holders.forEach(h => pdfObserver.observe(h));
  } catch (err) {
    if (session !== pdfSession) return;
    pdfStatus(box, 'fa-file-circle-exclamation',
      `The preview could not be shown on this device.<br>You can still open or download the file.
       <br><a href="${url}" target="_blank" rel="noopener">Open the PDF</a>`);
  }
}

window.openPdfPreview = function (viewUrl, downloadUrl, title) {
  const overlay = document.getElementById('alPdfModalOverlay');
  const frame   = document.getElementById('alPdfFrame');
  const pages   = document.getElementById('alPdfPages');
  const dlLink  = document.getElementById('alPdfDownloadLink');
  if (!overlay || !frame) return;

  if (pages && drawPagesInstead()) {
    frame.hidden = true;
    frame.src = 'about:blank';
    pages.hidden = false;
    renderPdfPages(viewUrl, downloadUrl);
  } else {
    if (pages) { pages.hidden = true; stopPdfPages(); }
    frame.hidden = false;
    frame.src = viewUrl;
  }

  if (dlLink) dlLink.href = downloadUrl;
  const titleEl = document.getElementById('alPdfTitle');
  if (titleEl) titleEl.textContent = title || 'Yearbook Preview';
  overlay.classList.add('open');
};

window.closePdfPreview = function () {
  const overlay = document.getElementById('alPdfModalOverlay');
  const frame   = document.getElementById('alPdfFrame');
  const pages   = document.getElementById('alPdfPages');
  if (overlay) overlay.classList.remove('open');
  if (frame) frame.src = 'about:blank'; // stop the PDF loading in the background
  stopPdfPages();
  if (pages) pages.innerHTML = '';
};

document.addEventListener('keydown', e => {
  if (e.key === 'Escape' && document.getElementById('alPdfModalOverlay')?.classList.contains('open')) window.closePdfPreview();
});

window.openYearbookModal = function (year) {
  const overlay = document.getElementById('ybModalOverlay');
  const content = document.getElementById('ybModalContent');
  if (!overlay || !content) return;

  const data = (window.__YEARBOOKS__ || {})[year];
  if (!data) {
    content.innerHTML = `<div class="al-modal-body"><p>No graduate records found for Batch ${year}.</p></div>`;
    overlay.classList.add('open');
    return;
  }

  let html = `
    <div class="al-modal-cover">
      <div class="al-modal-cover-year">${data.year}</div>
      <div class="al-modal-cover-title">Graduates Directory</div>
      <div class="al-modal-cover-sub">Browse your batch, grouped by strand</div>
    </div>
    <div class="al-modal-body">`;

  const strands = data.strands || {};
  Object.keys(strands).forEach(strand => {
    const members = strands[strand] || [];
    html += `
      <div class="al-strand-section">
        <div class="al-strand-heading"><h3>${strand} (${members.length})</h3></div>
        <hr class="al-strand-divider">
        <div class="al-graduates-grid">`;
    members.forEach(m => {
      html += `
          <div class="al-grad-card">
            ${m.photo
              ? `<img src="${m.photo}" alt="${m.name}" style="width:52px;height:52px;border-radius:50%;object-fit:cover;margin:0 auto 8px;display:block;">`
              : `<div style="width:52px;height:52px;border-radius:50%;background:var(--primary-lt);color:var(--primary);display:grid;place-items:center;font-weight:800;margin:0 auto 8px;">${m.initials || '?'}</div>`
            }
            <div style="font-size:12.5px;font-weight:600;color:var(--text);">${m.name}</div>
          </div>`;
    });
    html += `</div></div>`;
  });

  html += `</div>`;
  content.innerHTML = html;
  overlay.classList.add('open');
};

document.getElementById('ybModalClose')?.addEventListener('click', () => {
  document.getElementById('ybModalOverlay')?.classList.remove('open');
});
document.getElementById('ybModalOverlay')?.addEventListener('click', function (e) {
  if (e.target === this) this.classList.remove('open');
});

// ─── Bridge into the shared chat widget for the "request your yearbook" link
// in the empty state. openChat()/requestYearbook() are defined in chat.js,
// which is always loaded before this file via the shared layout. ─────────────
window.requestYearbookAndOpen = function (event) {
  event?.preventDefault();
  openChat();
  requestYearbook();
};