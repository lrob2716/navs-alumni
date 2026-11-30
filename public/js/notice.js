/**
 * Pop-up messages at the top centre of the page, for both portals.
 *
 *   notify('Settings saved.', 'success')
 *   notify('That did not work.', 'error')
 *   notify('Temporary password:', 'success', { sticky: true, code: 'Ab12Cd34' })
 *
 * kind: 'success' | 'error' | 'info'. Success and info close after 4 s,
 * errors after 7 s; a sticky message stays until it is closed (it holds
 * something to copy). Hovering a message keeps it open.
 *
 * Messages from the server (after saving, deleting, a failed check…) are put
 * in the page as <script type="application/json" data-notice> by the layout
 * and shown from here, once.
 */
(function () {
  'use strict';
  if (window.__NOTICE_READY__) return;
  window.__NOTICE_READY__ = true;

  var ICONS = { success: 'fa-circle-check', error: 'fa-circle-exclamation', info: 'fa-circle-info' };
  var LIFETIME = { success: 4000, info: 4000, error: 7000 };
  var MAX = 3;

  function host() {
    var h = document.getElementById('noticeHost');
    if (!h) {
      h = document.createElement('div');
      h.id = 'noticeHost';
      h.className = 'notice-host';
      document.body.appendChild(h);
    }
    return h;
  }

  function close(el) {
    if (!el || el._closing) return;
    el._closing = true;
    clearTimeout(el._timer);
    el.classList.add('is-leaving');
    setTimeout(function () { el.remove(); }, 180);
  }

  function arm(el, ms) {
    clearTimeout(el._timer);
    if (ms > 0) el._timer = setTimeout(function () { close(el); }, ms);
  }

  window.notify = function (text, kind, opts) {
    text = String(text == null ? '' : text).trim();
    if (!text) return null;
    kind = ICONS[kind] ? kind : 'info';
    opts = opts || {};

    var h = host();
    // The same message twice in a row: show it once.
    Array.prototype.forEach.call(h.children, function (c) {
      if (c._text === text && c._kind === kind) close(c);
    });
    if (opts.id) { var old = document.getElementById(opts.id); if (old) old.remove(); }

    var el = document.createElement('div');
    el.className = 'notice notice-' + kind + (opts.sticky ? ' notice-sticky' : '');
    if (opts.id) el.id = opts.id;
    el.setAttribute('role', kind === 'error' ? 'alert' : 'status');
    el._text = text;
    el._kind = kind;

    var icon = document.createElement('span');
    icon.className = 'notice-icon';
    icon.innerHTML = '<i class="fa ' + (opts.icon && /^fa-[a-z0-9-]+$/.test(opts.icon) ? opts.icon : ICONS[kind]) + '" aria-hidden="true"></i>';

    var body = document.createElement('span');
    body.className = 'notice-text';
    body.textContent = text;
    if (opts.code) {
      var code = document.createElement('code');
      code.className = 'notice-code';
      code.title = 'Click to select';
      code.textContent = opts.code;
      body.appendChild(document.createTextNode(' '));
      body.appendChild(code);
    }

    var x = document.createElement('button');
    x.type = 'button';
    x.className = 'notice-close';
    x.setAttribute('aria-label', 'Close message');
    x.innerHTML = '<i class="fa fa-xmark" aria-hidden="true"></i>';
    x.addEventListener('click', function () { close(el); });

    el.appendChild(icon);
    el.appendChild(body);
    el.appendChild(x);
    h.appendChild(el);

    // Only the newest few stay on screen.
    var open = Array.prototype.filter.call(h.children, function (c) { return !c._closing; });
    open.slice(0, Math.max(0, open.length - MAX)).forEach(close);

    var ms = opts.sticky ? 0 : (opts.duration || LIFETIME[kind]);
    arm(el, ms);
    el.addEventListener('mouseenter', function () { clearTimeout(el._timer); });
    el.addEventListener('mouseleave', function () { arm(el, ms ? 2500 : 0); });
    return el;
  };

  // Messages the server left in the page.
  function showServerMessages() {
    document.querySelectorAll('script[data-notice]').forEach(function (node) {
      var data = null;
      try { data = JSON.parse(node.textContent || 'null'); } catch (e) { data = null; }
      node.remove();   // once only, also when the page comes back from the cache
      if (data && data.text) window.notify(data.text, data.kind, data);
    });
  }

  // Pages kept by Turbo for the Back button should not keep old messages.
  document.addEventListener('turbo:before-cache', function () {
    var h = document.getElementById('noticeHost');
    if (h) h.remove();
  });

  document.addEventListener('DOMContentLoaded', showServerMessages);
  document.addEventListener('turbo:load', showServerMessages);
  if (document.readyState !== 'loading') showServerMessages();
})();
