/*
 * PdfPages — draws a PDF as page images when the browser's own PDF viewer
 * cannot be used inside the page:
 *   - Android Chrome never shows a PDF inside a frame,
 *   - iPhone Safari shows only the first page,
 *   - Chrome blocks its viewer inside embedded frames (device simulators).
 * Desktop browsers keep their normal viewer (zoom, search, print).
 *
 *   if (PdfPages.needed()) {
 *     const view = PdfPages.render(container, urlOrBlob, { fallbackUrl });
 *     ...later: view.destroy();
 *   }
 * Pages are drawn as they scroll into view, so long yearbooks open fast.
 */
(function () {
  'use strict';
  if (window.PdfPages) return;

  const LIB    = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
  // Subresource Integrity: the browser refuses the file if the CDN copy was changed.
  const LIB_SRI = 'sha384-/1qUCSGwTur9vjf/z9lmu/eCUYbpOTgSjmpbMQZ1/CtX2v/WcAIKqRv+U1DUCG6e';
  const WORKER = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
  const FONTS  = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/standard_fonts/';

  let libPromise = null;

  function needed() {
    let embedded = false;
    try { embedded = window.self !== window.top; } catch (e) { embedded = true; }
    return embedded || window.matchMedia('(max-width: 768px), (pointer: coarse)').matches;
  }

  function load() {
    if (window.pdfjsLib) return Promise.resolve(window.pdfjsLib);
    if (!libPromise) {
      libPromise = new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = LIB;
        s.integrity = LIB_SRI;
        s.crossOrigin = 'anonymous';
        s.referrerPolicy = 'no-referrer';
        s.onload = () => { window.pdfjsLib.GlobalWorkerOptions.workerSrc = WORKER; resolve(window.pdfjsLib); };
        s.onerror = () => { libPromise = null; s.remove(); reject(new Error('PDF.js failed to load')); };
        document.head.appendChild(s);
      });
    }
    return libPromise;
  }

  function status(box, icon, html) {
    box.innerHTML = `<div class="pdfp-status"><i class="fa ${icon}"></i><div>${html}</div></div>`;
  }

  function render(box, source, opts = {}) {
    let alive = true, doc = null, observer = null;
    const view = {
      destroy() {
        alive = false;
        observer?.disconnect();
        doc?.destroy();
        box.innerHTML = '';
      },
    };

    box.classList.add('pdfp');
    box.scrollTop = 0;
    status(box, 'fa-spinner fa-spin', opts.loadingText || 'Opening the document…');

    (async () => {
      try {
        const lib  = await load();
        const data = source instanceof Blob ? { data: new Uint8Array(await source.arrayBuffer()) } : { url: source, withCredentials: true };
        if (!alive) return;
        const loaded = await lib.getDocument({ ...data, standardFontDataUrl: FONTS }).promise;
        if (!alive) { loaded.destroy(); return; }
        doc = loaded;

        const first = (await doc.getPage(1)).getViewport({ scale: 1 });
        box.innerHTML = '';
        const holders = [];
        for (let n = 1; n <= doc.numPages; n++) {
          const h = document.createElement('div');
          h.className = 'pdfp-page';
          h.style.aspectRatio = `${first.width} / ${first.height}`;
          h.dataset.page = n;
          h.innerHTML = `<span class="pdfp-no">${n} / ${doc.numPages}</span>`;
          box.appendChild(h);
          holders.push(h);
        }

        const draw = async h => {
          if (h.dataset.drawn) return;
          h.dataset.drawn = '1';
          const page = await doc.getPage(Number(h.dataset.page));
          if (!alive) return;
          const base  = page.getViewport({ scale: 1 });
          h.style.aspectRatio = `${base.width} / ${base.height}`;
          const scale = (h.clientWidth * Math.min(window.devicePixelRatio || 1, 2)) / base.width;
          const vp    = page.getViewport({ scale });
          const canvas = document.createElement('canvas');
          canvas.width  = Math.floor(vp.width);
          canvas.height = Math.floor(vp.height);
          await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
          if (!alive) return;
          h.prepend(canvas);
          page.cleanup();
        };

        observer = new IntersectionObserver(entries => {
          entries.forEach(e => { if (e.isIntersecting) draw(e.target).catch(() => { delete e.target.dataset.drawn; }); });
        }, { root: box, rootMargin: '600px 0px' });
        holders.forEach(h => observer.observe(h));
        opts.onReady?.(doc.numPages);
      } catch (err) {
        if (!alive) return;
        const link = opts.fallbackUrl ? `<a href="${opts.fallbackUrl}" target="_blank" rel="noopener">Open the PDF</a>` : '';
        status(box, 'fa-file-circle-exclamation', `The preview could not be shown on this device.${link ? '<br>' + link : ''}`);
        opts.onError?.(err);
      }
    })();

    return view;
  }

  window.PdfPages = { needed, render, load };
})();
