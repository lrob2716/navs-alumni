'use strict';

// ─── Yearbook PDF preview ───────────────────────────────────────────────────
// Desktop: the browser's own PDF viewer in an iframe. Phones and embedded
// frames: pages drawn by PdfPages (public/js/pdf-pages.js), because those
// browsers can't show a PDF inside a page.
let pdfView = null;

window.openPdfPreview = function (viewUrl, downloadUrl, title) {
  const overlay = document.getElementById('alPdfModalOverlay');
  const frame   = document.getElementById('alPdfFrame');
  const pages   = document.getElementById('alPdfPages');
  const dlLink  = document.getElementById('alPdfDownloadLink');
  if (!overlay || !frame) return;

  pdfView?.destroy();
  pdfView = null;

  if (pages && window.PdfPages?.needed()) {
    frame.hidden = true;
    frame.src = 'about:blank';
    pages.hidden = false;
    pdfView = PdfPages.render(pages, viewUrl, { fallbackUrl: viewUrl, loadingText: 'Opening the yearbook…' });
  } else {
    if (pages) pages.hidden = true;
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
  if (overlay) overlay.classList.remove('open');
  if (frame) frame.src = 'about:blank'; // stop the PDF loading in the background
  pdfView?.destroy();
  pdfView = null;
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