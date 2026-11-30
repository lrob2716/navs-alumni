/**
 * A styled "Are you sure?" window in place of the browser's confirm() box.
 *
 *   if (!(await askConfirm('Delete this event?', { okText: 'Delete' }))) return;
 *
 * Options: title, okText, cancelText, tone ('danger' | 'success' | 'primary').
 * Without a tone it is picked from the button's words (Delete, Reject… red;
 * Approve, Publish… green).
 *
 * Forms written as <form onsubmit="return confirm('…')"> need no change: the
 * question is read from the form, shown in this window, and the form is sent
 * only when OK is chosen. The button that was pressed names the OK button.
 */
(function () {
  'use strict';
  if (window.__CONFIRM_READY__) return;
  window.__CONFIRM_READY__ = true;

  var DANGER  = /\b(delete|remove|reject|unpublish|clear|turn off|deactivate|disable|leave|discard|sign out|log out)\b/i;
  var SUCCESS = /\b(approve|publish|accept|activate|restore|send)\b/i;
  var open = null;   // the window on screen, if any

  function splitMessage(text) {
    // "Approve Ana? She can sign in…" → title "Approve Ana?", details "She can sign in…"
    var q = text.indexOf('?');
    if (q > 0 && q < text.length - 1 && q <= 110) {
      return { title: text.slice(0, q + 1).trim(), body: text.slice(q + 1).trim() };
    }
    if (text.length > 110) return { title: 'Are you sure?', body: text };
    return { title: text, body: '' };
  }

  function buttonLabel(button) {
    if (!button) return '';
    // The button's words; for an icon-only button (✕), its accessible name.
    var t = (button.textContent || button.value || '').replace(/\s+/g, ' ').trim()
         || (button.getAttribute('aria-label') || button.title || '').trim();
    return t.length > 0 && t.length <= 30 ? t : '';
  }

  window.askConfirm = function (message, opts) {
    opts = opts || {};
    if (open) open.cancel();
    var text  = String(message == null ? '' : message).trim() || 'Are you sure?';
    var parts = opts.title ? { title: opts.title, body: text } : splitMessage(text);
    var okText = opts.okText || 'OK';
    var tone = opts.tone || (DANGER.test(okText) ? 'danger' : SUCCESS.test(okText) ? 'success' : 'primary');
    var lastFocus = document.activeElement;

    return new Promise(function (resolve) {
      var overlay = document.createElement('div');
      overlay.className = 'cfm-overlay';

      var box = document.createElement('div');
      box.className = 'cfm-box cfm-' + tone;
      box.setAttribute('role', 'alertdialog');
      box.setAttribute('aria-modal', 'true');

      var icon = document.createElement('div');
      icon.className = 'cfm-icon';
      icon.innerHTML = '<i class="fa ' + (tone === 'danger' ? 'fa-triangle-exclamation' : tone === 'success' ? 'fa-circle-check' : 'fa-circle-question') + '" aria-hidden="true"></i>';

      var textWrap = document.createElement('div');
      textWrap.className = 'cfm-text';
      var title = document.createElement('h2');
      title.className = 'cfm-title';
      title.id = 'cfmTitle' + Date.now();
      title.textContent = parts.title;
      textWrap.appendChild(title);
      box.setAttribute('aria-labelledby', title.id);
      if (parts.body) {
        var body = document.createElement('p');
        body.className = 'cfm-body';
        body.id = title.id + 'b';
        body.textContent = parts.body;
        textWrap.appendChild(body);
        box.setAttribute('aria-describedby', body.id);
      }

      var actions = document.createElement('div');
      actions.className = 'cfm-actions';
      var cancel = document.createElement('button');
      cancel.type = 'button';
      cancel.className = 'cfm-btn cfm-btn-ghost';
      cancel.textContent = opts.cancelText || 'Cancel';
      var ok = document.createElement('button');
      ok.type = 'button';
      ok.className = 'cfm-btn cfm-btn-ok';
      ok.textContent = okText;
      actions.appendChild(cancel);
      actions.appendChild(ok);

      box.appendChild(icon);
      box.appendChild(textWrap);
      box.appendChild(actions);
      overlay.appendChild(box);
      document.body.appendChild(overlay);

      function finish(answer) {
        if (!overlay.isConnected) return;
        document.removeEventListener('keydown', onKey, true);
        overlay.classList.add('is-leaving');
        setTimeout(function () { overlay.remove(); }, 140);
        open = null;
        if (lastFocus && lastFocus.focus && document.contains(lastFocus)) {
          try { lastFocus.focus({ preventScroll: true }); } catch (e) { /* ignore */ }
        }
        resolve(answer);
      }
      function onKey(e) {
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); finish(false); }
        else if (e.key === 'Tab') {             // keep the keyboard inside the window
          e.preventDefault();
          (document.activeElement === ok ? cancel : ok).focus();
        }
      }
      ok.addEventListener('click', function () { finish(true); });
      cancel.addEventListener('click', function () { finish(false); });
      overlay.addEventListener('mousedown', function (e) { if (e.target === overlay) finish(false); });
      document.addEventListener('keydown', onKey, true);
      open = { cancel: function () { finish(false); } };

      // Something that cannot be undone starts on Cancel; otherwise on OK.
      setTimeout(function () { (tone === 'danger' ? cancel : ok).focus(); }, 0);
    });
  };

  // ── Forms with onsubmit="return confirm('…')" ──────────────────────────
  // Runs before the form's own handler (capture on document). The question
  // is read by running that handler once with a stand-in confirm(); the form
  // is then sent again with the answer already given.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!(form instanceof HTMLFormElement) || form._confirmPass) return;
    var attr = form.getAttribute('onsubmit') || '';
    if (!/\bconfirm\s*\(/.test(attr) || typeof form.onsubmit !== 'function') return;

    var asked = null;
    var realConfirm = window.confirm;
    window.confirm = function (m) { asked = String(m == null ? '' : m); return false; };
    try { form.onsubmit.call(form, e); } catch (err) { asked = asked || null; }
    finally { window.confirm = realConfirm; }
    if (asked === null) return;   // this time the form did not ask: let it go

    e.preventDefault();
    e.stopImmediatePropagation();
    var submitter = e.submitter && e.submitter.form === form ? e.submitter : null;

    window.askConfirm(asked, { okText: buttonLabel(submitter) || undefined }).then(function (yes) {
      if (!yes) return;
      // Sent again on the next turn: a browser ignores a second submit started
      // while it is still handling the first one (an OK pressed at once).
      setTimeout(function () {
        if (!form.isConnected) return;
        form._confirmPass = true;
        window.confirm = function () { return true; };   // the form's own check now passes
        try {
          if (form.requestSubmit) form.requestSubmit(submitter && submitter.isConnected ? submitter : undefined);
          else form.submit();
        } finally {
          window.confirm = realConfirm;
          form._confirmPass = false;
        }
      }, 0);
    });
  }, true);

  // A page left (Turbo visit) with the window open: close it.
  document.addEventListener('turbo:before-cache', function () { if (open) open.cancel(); });
})();
