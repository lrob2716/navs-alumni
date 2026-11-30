/**
 * The "This page has new updates" bar in a real browser, against a COPY of the
 * database (docs/TESTING.md). Changes are made the way people make them, in a
 * second browser; database rows only, no files.
 *
 *   1. Admin watches Pending Requests; an alumnus requests a yearbook; the bar
 *      appears (accessible), Refresh shows the new row and the bar is gone.
 *   2. Admin watches Announcements; an editor saves a draft; the bar appears;
 *      Dismiss keeps it away while nothing else changes.
 *   3. After several Turbo page changes the page checks only its own data, on
 *      the timer, with no doubled timers.
 *   3b. An alumnus signs in and downloads; the admin dashboard shows no bar.
 *   4. An alumnus on a phone watches My Yearbooks; the admin unpublishes their
 *      yearbook; the bar appears without sideways scrolling. (The yearbook is
 *      published again at the end.)
 *
 * Env: E2E_BASE, E2E_CHROME, E2E_PASSWORD, E2E_ADMIN, E2E_EDITOR,
 *      E2E_ALUMNUS (batch with a published yearbook), E2E_ALUMNUS2 (batch without one),
 *      E2E_YEARBOOK_ID (the published yearbook of E2E_ALUMNUS's batch).
 *
 * E2E_ALUMNUS2 must have no pending or approved yearbook request yet (each run
 * files one; on the copy, delete that alumnus's rows in yearbook_requests
 * before running again). If the check stops after unpublishing the yearbook,
 * it publishes it again before it exits.
 */
import puppeteer from 'puppeteer-core';
import { createRequire } from 'module';
const require = createRequire(import.meta.url);

const BASE     = process.env.E2E_BASE || 'http://127.0.0.1:8123';
const CHROME   = process.env.E2E_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const PASS     = process.env.E2E_PASSWORD || 'Passw0rd!';
const ADMIN    = process.env.E2E_ADMIN || 'uitest-admin@example.test';
const EDITOR   = process.env.E2E_EDITOR || 'uitest-editor@example.test';
const ALUMNUS  = process.env.E2E_ALUMNUS || 'testing@gmail.com';
const ALUMNUS2 = process.env.E2E_ALUMNUS2 || 'testing1@gmail.com';
const YB_ID    = process.env.E2E_YEARBOOK_ID;
if (!YB_ID) { console.error('Set E2E_YEARBOOK_ID'); process.exit(2); }

let failed = 0;
const ok = (cond, label, detail = '') => {
  console.log(`${cond ? 'PASS' : 'FAIL'}  ${label}${detail ? '  — ' + detail : ''}`);
  if (!cond) failed++;
};
const pause = ms => new Promise(r => setTimeout(r, ms));
const launch = () => puppeteer.launch({ executablePath: CHROME, headless: true });

// The portal's "Are you sure?" window (js/confirm-dialog.js) replaces the browser's
// confirm() box: press its OK as soon as it opens, as d.accept() did before.
const acceptConfirms = page => page.evaluateOnNewDocument(() => {
  new MutationObserver(() => document.querySelector('.cfm-btn-ok')?.click())
    .observe(document, { childList: true, subtree: true });
});

async function signIn(browser, email, viewport = { width: 1366, height: 900 }) {
  const page = await (await browser.createBrowserContext()).newPage();
  await page.setViewport(viewport);
  page.on('dialog', d => d.accept());
  await acceptConfirms(page);
  page.on('pageerror', e => { ok(false, `script error on ${page.url()}`, e.message); });
  await page.goto(BASE + '/login', { waitUntil: 'networkidle2' });
  await page.type('#email', email);
  await page.type('#passwordInput', PASS);
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), page.click('#loginBtn')]);
  if (page.url().includes('/login')) throw new Error(`Sign-in failed for ${email}`);
  return page;
}

const waitForBar = (page, ms = 45000) =>
  page.waitForSelector('#liveRefreshBar', { visible: true, timeout: ms }).then(() => true).catch(() => false);

// Watchers and actors in separate browsers, so every window counts as "in front".
const watch = await launch();
const act   = await launch();
let restore = null;   // set while the yearbook is unpublished by this check
try {
  // ── 1. Pending Requests ─────────────────────────────────────────────────
  const admin = await signIn(watch, ADMIN);
  const versionCalls = [];
  admin.on('request', r => { if (r.url().includes('/page-version/')) versionCalls.push({ t: Date.now(), url: r.url() }); });
  await admin.goto(BASE + '/pending', { waitUntil: 'networkidle2' });
  const rowsBefore = await admin.$$eval('form[action$="/approve"][action*="/pending/"]', f => f.length);
  ok(!(await admin.$('#liveRefreshBar')), 'pending: no bar while nothing changed');

  const grad = await signIn(act, ALUMNUS2);
  await grad.goto(BASE + '/alumnus/dashboard', { waitUntil: 'networkidle2' });
  await grad.click('#alChatFab');
  await pause(800);
  const req = grad.waitForResponse(r => r.url().includes('/chat/request-yearbook'));
  await grad.click('#alYbReqBtn');
  const reqJson = await (await req).json();
  ok(/submitted/i.test(reqJson.message || ''), 'another person files a yearbook request', reqJson.message);
  if (reqJson.already_exists) {
    throw new Error(`${ALUMNUS2} already has a request for their batch (${reqJson.status}); delete it on the copy and run again.`);
  }

  const t0 = Date.now();
  ok(await waitForBar(admin), 'pending: bar appears on its own', `${Math.round((Date.now() - t0) / 1000)} s after the change`);
  const barText = await admin.$eval('#liveRefreshBar', el => el.innerText.replace(/\s+/g, ' ').trim());
  ok(/new updates/i.test(barText) && /Refresh/.test(barText), 'pending: bar says what happened and offers Refresh', barText);

  await admin.addScriptTag({ path: require.resolve('axe-core') });
  const axe = await admin.evaluate(async () => (await window.axe.run('#liveRefreshBar', { runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'] }))
    .violations.map(v => `${v.id} (${v.impact})`));
  ok(axe.length === 0, 'pending: bar passes the accessibility check', axe.join(', '));
  await admin.screenshot({ path: 'storage/logs/live-refresh-pending.png' });

  await Promise.all([admin.waitForNavigation({ waitUntil: 'networkidle2' }), admin.click('.live-refresh-btn')]);
  const rowsAfter = await admin.$$eval('form[action$="/approve"][action*="/pending/"]', f => f.length);
  ok(rowsAfter === rowsBefore + 1, 'pending: Refresh shows the new request', `${rowsBefore} → ${rowsAfter} waiting`);
  ok(!(await admin.$('#liveRefreshBar')), 'pending: no bar after refreshing');

  // ── 2. Announcements: Dismiss ───────────────────────────────────────────
  await admin.goto(BASE + '/announcements', { waitUntil: 'networkidle2' });
  const editor = await signIn(act, EDITOR);
  await editor.goto(BASE + '/announcements', { waitUntil: 'networkidle2' });
  await editor.evaluate(() => {
    const f = document.createElement('form');
    f.method = 'POST'; f.action = '/announcements';
    const add = (n, v) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; f.appendChild(i); };
    add('_token', document.querySelector('meta[name="csrf-token"]').content);
    add('title', 'Live refresh check (test copy)'); add('category', 'Notice'); add('content', 'Draft from the browser test.'); add('status', 'draft');
    document.body.appendChild(f); f.submit();
  });
  await editor.waitForNavigation({ waitUntil: 'networkidle2' });

  ok(await waitForBar(admin), 'announcements: bar appears after an editor saves a draft');
  await admin.click('.live-refresh-x');
  ok(!(await admin.$('#liveRefreshBar')), 'announcements: Dismiss hides it');
  await pause(33000);   // at least one more check
  ok(!(await admin.$('#liveRefreshBar')), 'announcements: stays hidden while nothing else changes');

  // ── 3. Turbo page changes: one timer, own data only ─────────────────────
  for (const href of ['/dashboard', '/pending', '/announcements', '/dashboard']) {
    await Promise.all([admin.waitForNavigation({ waitUntil: 'networkidle2' }).catch(() => {}),
      admin.evaluate(h => (window.Turbo ? Turbo.visit(h) : (location.href = h)), href)]);
    await pause(700);
  }
  const marker = await admin.$eval('#pageVersion', el => el.dataset.url);
  versionCalls.length = 0;
  await pause(46000);
  const scopes = [...new Set(versionCalls.map(c => c.url.split('/page-version/')[1]))];
  ok(marker.endsWith('/dashboard') && scopes.join() === 'dashboard', 'turbo: checks only the page shown', `asked for: ${scopes.join(', ') || 'nothing'}`);
  ok(versionCalls.length >= 1 && versionCalls.length <= 2, 'turbo: about one check per 30 s, no doubled timers', `${versionCalls.length} checks in 46 s`);

  // ── 3b. Signing in and downloading are not "updates" ────────────────────
  // The dashboard reads accounts and yearbooks; a sign-in (last sign-in time)
  // or a download (download count) must not offer Refresh to every admin.
  const reader = await signIn(act, ALUMNUS);
  const dl = await reader.evaluate(async id => {
    const r = await fetch(`/alumnus/yearbook/${id}/download`, { credentials: 'same-origin' });
    return { status: r.status, type: r.headers.get('content-type') };
  }, YB_ID);
  ok(dl.status === 200 && /pdf/i.test(dl.type || ''), 'an alumnus signs in and downloads their yearbook', JSON.stringify(dl));
  versionCalls.length = 0;
  await pause(40000);
  ok(versionCalls.length >= 1 && !(await admin.$('#liveRefreshBar')), 'dashboard: no bar after a sign-in and a download',
    `${versionCalls.length} check(s), bar ${(await admin.$('#liveRefreshBar')) ? 'shown' : 'not shown'}`);

  // ── 4. Alumnus on a phone, My Yearbooks ─────────────────────────────────
  const phone = await signIn(watch, ALUMNUS, { width: 390, height: 844, isMobile: true, hasTouch: true, deviceScaleFactor: 2 });
  await phone.goto(BASE + '/alumnus/yearbooks', { waitUntil: 'networkidle2' });

  const adminAct = await signIn(act, ADMIN);
  const toggle = `.ybw-lib-row[data-id="${YB_ID}"] form[action$="/yearbook/${YB_ID}/status"] button`;
  await adminAct.goto(BASE + '/yearbook', { waitUntil: 'networkidle2' });
  await Promise.all([adminAct.waitForNavigation({ waitUntil: 'networkidle2' }), adminAct.click(toggle)]);
  restore = async () => {
    await adminAct.goto(BASE + '/yearbook', { waitUntil: 'networkidle2' });
    await Promise.all([adminAct.waitForNavigation({ waitUntil: 'networkidle2' }), adminAct.click(toggle)]);
  };

  const phoneBar = await waitForBar(phone, 100000);
  ok(phoneBar, 'alumnus: bar appears when their yearbook is unpublished (60 s checks)');
  if (phoneBar) {
    const fit = await phone.evaluate(() => {
      const r = document.getElementById('liveRefreshBar').getBoundingClientRect();
      return { inside: r.left >= 0 && r.right <= innerWidth, noSideScroll: document.documentElement.scrollWidth <= innerWidth };
    });
    ok(fit.inside && fit.noSideScroll, 'alumnus: bar fits a phone screen', JSON.stringify(fit));
    await phone.screenshot({ path: 'storage/logs/live-refresh-phone.png' });
  }

} catch (e) {
  ok(false, 'check stopped', e.message);
} finally {
  // Put the yearbook back.
  if (restore) await restore().catch(e => ok(false, 'clean-up: publish the yearbook again', e.message));
  await watch.close();
  await act.close();
}

console.log(failed ? `\n${failed} check(s) failed` : '\nAll live-refresh checks passed');
process.exit(failed ? 1 : 0);
