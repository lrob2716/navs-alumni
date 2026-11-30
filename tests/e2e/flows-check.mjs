/**
 * Walks through the flows changed on 2026-11-27 in a real browser, against a
 * COPY of the database (see docs/TESTING.md). Touches database rows only:
 * no file is uploaded, replaced or deleted.
 *
 *   1. An editor without publishing permission sees live announcements locked
 *      and no Delete button.
 *   2. A yearbook is unpublished, an alumnus requests it, an admin approves it
 *      (and a second, stale tab cannot approve it twice), the yearbook is
 *      published again and the alumnus gets the "now available" message.
 *
 * Env: E2E_BASE, E2E_CHROME, E2E_ADMIN, E2E_EDITOR, E2E_ALUMNUS, E2E_PASSWORD,
 *      E2E_YEARBOOK_ID (a published yearbook the alumnus's batch can open).
 *
 * E2E_ALUMNUS must have no pending or approved request for their batch yet
 * (on the copy, delete that alumnus's rows in yearbook_requests first);
 * otherwise the site rightly answers "already approved" and the check stops.
 * If it stops part-way, the yearbook is published again before it exits.
 */
import puppeteer from 'puppeteer-core';

const BASE   = process.env.E2E_BASE || 'http://127.0.0.1:8123';
const CHROME = process.env.E2E_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const PASS   = process.env.E2E_PASSWORD || 'Passw0rd!';
const ADMIN  = process.env.E2E_ADMIN || 'uitest-admin@example.test';
const EDITOR = process.env.E2E_EDITOR || 'uitest-editor@example.test';
const ALUMNUS = process.env.E2E_ALUMNUS || 'testing@gmail.com';
const YB_ID  = process.env.E2E_YEARBOOK_ID;
if (!YB_ID) { console.error('Set E2E_YEARBOOK_ID'); process.exit(2); }

let failed = 0;
const ok = (cond, label, detail = '') => {
  console.log(`${cond ? 'PASS' : 'FAIL'}  ${label}${detail ? '  — ' + detail : ''}`);
  if (!cond) failed++;
};
const pause = ms => new Promise(r => setTimeout(r, ms));

// The portal's "Are you sure?" window (js/confirm-dialog.js) replaces the browser's
// confirm() box: press its OK as soon as it opens, as d.accept() did before.
const acceptConfirms = page => page.evaluateOnNewDocument(() => {
  new MutationObserver(() => document.querySelector('.cfm-btn-ok')?.click())
    .observe(document, { childList: true, subtree: true });
});

async function signIn(browser, email) {
  const ctx  = await browser.createBrowserContext();
  const page = await ctx.newPage();
  await page.setViewport({ width: 1366, height: 900 });
  page.on('dialog', d => d.accept());   // the confirm() boxes before Approve / Publish
  await acceptConfirms(page);
  await page.goto(BASE + '/login', { waitUntil: 'networkidle2' });
  await page.type('#email', email);
  await page.type('#passwordInput', PASS);
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), page.click('#loginBtn')]);
  if (page.url().includes('/login')) throw new Error(`Sign-in failed for ${email}`);
  return page;
}

const flash = page => page.$eval('#noticeHost .notice:last-child', el => el.className + ' | ' + el.innerText.trim()).catch(() => '(no message)');

async function submitAndWait(page, selector) {
  await page.bringToFront();   // Chrome holds back confirm() boxes in a background tab
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), page.click(selector)]);
}

const browser = await puppeteer.launch({ executablePath: CHROME, headless: true });
let restore = null;   // set while the yearbook is unpublished by this check
try {
  // ── 1. Editor without publishing permission ──────────────────────────────
  const editor = await signIn(browser, EDITOR);
  await editor.goto(BASE + '/announcements', { waitUntil: 'networkidle2' });
  const ann = await editor.evaluate(() => ({
    rowsLive: [...document.querySelectorAll('.ann-status-published')].length,
    locked:   document.querySelectorAll('.ann-locked').length,
    deletes:  document.querySelectorAll('.ann-btn-delete').length,
  }));
  ok(ann.locked === ann.rowsLive, 'editor: every live announcement shows "Live" instead of Edit', JSON.stringify(ann));
  ok(ann.deletes === 0, 'editor: no Delete buttons');
  await editor.screenshot({ path: 'storage/logs/flows-editor-announcements.png' });

  // ── 2. Hide → request → approve (twice) → publish again ─────────────────
  const admin = await signIn(browser, ADMIN);
  const toggle = `.ybw-lib-row[data-id="${YB_ID}"] form[action$="/yearbook/${YB_ID}/status"] button`;

  await admin.goto(BASE + '/yearbook', { waitUntil: 'networkidle2' });
  await submitAndWait(admin, toggle);
  ok(/unpublished/i.test(await flash(admin)), 'admin: yearbook unpublished', await flash(admin));
  restore = async () => {
    await admin.goto(BASE + '/yearbook', { waitUntil: 'networkidle2' });
    await submitAndWait(admin, toggle);
    console.log('      (clean-up) yearbook published again:', await flash(admin));
  };

  const alumnus = await signIn(browser, ALUMNUS);
  await alumnus.goto(BASE + '/alumnus/dashboard', { waitUntil: 'networkidle2' });
  await alumnus.click('#alChatFab');
  await pause(800);
  const reqResponse = alumnus.waitForResponse(r => r.url().includes('/chat/request-yearbook'));
  await alumnus.click('#alYbReqBtn');
  const reqJson = await (await reqResponse).json();
  ok(/submitted/i.test(reqJson.message || ''), 'alumnus: yearbook request submitted while it is hidden', reqJson.message);
  if (reqJson.already_exists) {
    throw new Error(`${ALUMNUS} already has a request for their batch (${reqJson.status}); delete it on the copy and run again.`);
  }

  const tab1 = admin;
  const tab2 = await admin.browserContext().newPage();
  tab2.on('dialog', d => d.accept());
  await acceptConfirms(tab2);
  await tab1.goto(BASE + '/pending', { waitUntil: 'networkidle2' });
  await tab2.goto(BASE + '/pending', { waitUntil: 'networkidle2' });   // stale copy of the same page

  const approveBtn = 'form[action*="/pending/"][action$="/approve"] button';
  await submitAndWait(tab1, approveBtn);
  ok(/approved/i.test(await flash(tab1)) && (await flash(tab1)).includes('success'), 'admin: request approved', await flash(tab1));
  await submitAndWait(tab2, approveBtn);
  const second = await flash(tab2);
  ok(second.includes('error') && /already approved/i.test(second), 'admin: second tab cannot approve it again', second);

  await tab1.goto(BASE + '/yearbook', { waitUntil: 'networkidle2' });
  await submitAndWait(tab1, toggle);
  const back = await flash(tab1);
  restore = null;
  ok(/published again/i.test(back) && /1 alumnus gets a message/i.test(back), 'admin: published again, 1 alumnus told', back);

  await pause(1500);   // the messages are written right after the response
  const chat = await alumnus.evaluate(async () => {
    const r = await fetch('/alumnus/chat/get', { headers: { Accept: 'application/json' } });
    return (await r.json()).messages.map(m => m.body);
  });
  const last = chat.slice(-3).join(' || ');
  ok(/now available/i.test(last), 'alumnus: gets the "now available" message', last.slice(0, 220));
  ok(chat.filter(b => /has been approved/i.test(b)).length === 1, 'alumnus: the approval message arrived exactly once');
} catch (e) {
  ok(false, 'flow stopped', e.message);
} finally {
  if (restore) await restore().catch(e => ok(false, 'clean-up: publish the yearbook again', e.message));
  await browser.close();
}

console.log(failed ? `\n${failed} check(s) failed` : '\nAll flow checks passed');
process.exit(failed ? 1 : 0);
