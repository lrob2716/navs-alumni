/*
 * "This page has new updates" bar.
 *
 * A page that shows changing data carries a hidden #pageVersion element with
 * a fingerprint of that data (resources/views/partials/page-version.blade.php).
 * While the tab is in front, this asks the server every 30 s (alumni: 60 s)
 * whether the fingerprint changed, for example because another admin approved
 * a request or a yearbook was published. If it did, a bar offers "Refresh".
 *
 * The page is never reloaded on its own: a row moving under the pointer, or a
 * form being typed in disappearing, would be worse than a stale list.
 *
 * Loaded on every page of both layouts; with Turbo (admin) it runs once and
 * always looks at the page currently shown.
 */
(function () {
  if (window.__liveRefreshBound) return;
  window.__liveRefreshBound = true;

  var TICK_MS  = 15000;   // how often to see whether a check is due
  var MIN_GAP  = 5000;    // never two checks closer than this (tab switching)
  var busy     = false;

  function marker() { return document.getElementById('pageVersion'); }
  function bar()    { return document.getElementById('liveRefreshBar'); }
  function removeBar() { var b = bar(); if (b) b.remove(); }

  function showBar(el, version) {
    if (bar()) return;
    var b = document.createElement('div');
    b.id = 'liveRefreshBar';
    b.className = 'live-refresh';
    b.setAttribute('role', 'status');
    b.innerHTML =
        '<i class="fa fa-rotate" aria-hidden="true"></i>'
      + '<span class="live-refresh-text">This page has new updates.</span>'
      + '<button type="button" class="live-refresh-btn">Refresh</button>'
      + '<button type="button" class="live-refresh-x" aria-label="Dismiss" title="Dismiss">'
      +   '<i class="fa fa-xmark" aria-hidden="true"></i></button>';

    b.querySelector('.live-refresh-btn').addEventListener('click', function () {
      this.disabled = true;
      this.textContent = 'Refreshing…';
      window.location.reload();
    });
    // Dismissed: only a further change brings the bar back.
    b.querySelector('.live-refresh-x').addEventListener('click', function () {
      el.dataset.version = version;
      removeBar();
    });

    document.body.appendChild(b);
  }

  async function check(force) {
    var el = marker();
    if (!el || !el.dataset.url || busy || bar() || document.visibilityState !== 'visible') return;

    var now = Date.now();
    startClock();
    var since = now - parseInt(el.dataset.checked, 10);
    var every = (parseInt(el.dataset.interval, 10) || 30) * 1000;
    if (since < MIN_GAP || (!force && since < every)) return;

    el.dataset.checked = String(now);
    busy = true;
    try {
      var opts = { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' };
      if (window.AbortSignal && AbortSignal.timeout) opts.signal = AbortSignal.timeout(15000);
      var res = await fetch(el.dataset.url, opts);
      if (!res.ok) return;                 // signed out, no permission, server busy: try again later
      var data = await res.json();         // a sign-in page instead of JSON throws and is ignored
      // Still the same page (Turbo may have moved on meanwhile) and its data changed?
      if (marker() === el && data && data.version && data.version !== el.dataset.version) {
        showBar(el, data.version);
      }
    } catch (e) { /* offline or slow: the next tick tries again */ }
    finally { busy = false; }
  }

  // The page's own data is as fresh as the moment it was shown.
  function startClock() {
    var el = marker();
    if (el && !el.dataset.checked) el.dataset.checked = String(Date.now());
  }
  startClock();
  document.addEventListener('turbo:load', startClock);

  setInterval(function () { check(false); }, TICK_MS);
  // Back to the tab after a while: check straight away.
  document.addEventListener('visibilitychange', function () { check(true); });
  // Turbo keeps a copy of the page for the Back button; leave the bar out of it.
  document.addEventListener('turbo:before-cache', removeBar);
})();
