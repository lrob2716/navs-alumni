/**
 * After saving, stay where you were.
 *
 * A form that changes something (method POST, also PUT/PATCH/DELETE through
 * _method) reloads the page it came from. Before it is sent, the scroll
 * position is noted; when the same page comes back within a minute, it is
 * scrolled to that place again instead of the top. Works with Turbo and with
 * ordinary page loads (alumni portal, forms with data-turbo="false").
 *
 * Not for: search and filter forms (GET), forms that open a new tab, forms
 * marked data-keep-place="off", and forms whose confirm() was cancelled.
 */
(function () {
  'use strict';
  if (window.__KEEP_PLACE_READY__) return;
  window.__KEEP_PLACE_READY__ = true;

  var KEY = 'keepPlace';
  var MAX_AGE = 60000;

  function remember() {
    try {
      sessionStorage.setItem(KEY, JSON.stringify({
        path: location.pathname,
        // An open pop-up window locks the page (overflow: hidden), so read
        // both places the page can be scrolled in.
        y: Math.round(Math.max(
          document.body ? document.body.scrollTop : 0,
          (document.scrollingElement || document.documentElement).scrollTop || 0
        )),
        at: Date.now(),
      }));
    } catch (e) { /* private mode: just go to the top */ }
  }

  // Bubbling on document: runs after the form's own onsubmit (a cancelled
  // confirm() has already prevented it) and before Turbo takes the form over.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!(form instanceof HTMLFormElement) || e.defaultPrevented) return;
    if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
    if (form.dataset.keepPlace === 'off') return;
    var target = (e.submitter && e.submitter.getAttribute('formtarget')) || form.getAttribute('target');
    if (target && target !== '_self') return;
    remember();
  });

  function restore() {
    var saved = null;
    try {
      saved = JSON.parse(sessionStorage.getItem(KEY) || 'null');
      sessionStorage.removeItem(KEY);
    } catch (e) { return; }
    if (!saved || saved.path !== location.pathname || Date.now() - saved.at > MAX_AGE || !(saved.y > 0)) return;

    var y = saved.y;
    var go = function () {
      // Both places, because a form window that reopens with an error locks
      // the page (overflow: hidden) and the page then looks unscrollable.
      [document.body, document.scrollingElement || document.documentElement].forEach(function (el) {
        if (!el) return;
        el.style.scrollBehavior = 'auto';    // jump, do not glide
        el.scrollTop = y;
        el.style.scrollBehavior = '';
      });
    };
    go();
    // Again once pictures and fonts have settled the height of the page.
    requestAnimationFrame(go);
    setTimeout(go, 150);
    if (document.readyState !== 'complete') window.addEventListener('load', go, { once: true });
  }

  document.addEventListener('turbo:load', restore);
  document.addEventListener('DOMContentLoaded', restore);
  if (document.readyState !== 'loading') restore();
})();
