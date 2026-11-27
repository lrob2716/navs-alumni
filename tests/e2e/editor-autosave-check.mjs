/**
 * Yearbook Editor autosave and page pictures, in a real browser, against a COPY
 * of the database (docs/TESTING.md).
 *
 *   1. A page picture (School Hymn background) uploaded, then another page
 *      opened and the hymn page opened again: the picture is still there.
 *   2. Wording typed without pressing Save is saved by itself (quietly).
 *   3. Typing again while that save runs: the later text is saved too.
 *   4. Typing and leaving at once through the sidebar: saved before leaving.
 *   Afterwards the wording is put back and the picture removed again.
 *
 * Uses a batch WITHOUT its own hymn background (E2E_BATCH, default 2022):
 * uploads land in the shared public/images/yearbook folder, so the check
 * refuses to start if that batch already has one, and removes its own at the end.
 *
 * Env: E2E_BASE, E2E_CHROME, E2E_ADMIN, E2E_PASSWORD, E2E_BATCH.
 */
import puppeteer from 'puppeteer-core';
import { readdirSync, writeFileSync, mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const BASE   = process.env.E2E_BASE || 'http://127.0.0.1:8123';
const CHROME = process.env.E2E_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const PASS   = process.env.E2E_PASSWORD || 'Passw0rd!';
const ADMIN  = process.env.E2E_ADMIN || 'uitest-admin@example.test';
const BATCH  = process.env.E2E_BATCH || '2022';
const KEY    = 'hymn_title_script';

const own = () => readdirSync('public/images/yearbook').filter(f => f.startsWith(`hymn-bg-${BATCH}.`));
if (own().length) { console.error(`Batch ${BATCH} already has its own hymn background (${own()}); pick another E2E_BATCH.`); process.exit(2); }

let failed = 0;
const ok = (c, l, d = '') => { console.log(`${c ? 'PASS' : 'FAIL'}  ${l}${d ? '  — ' + d : ''}`); if (!c) failed++; };
const pause = ms => new Promise(r => setTimeout(r, ms));

const browser = await puppeteer.launch({ executablePath: CHROME, headless: true });
const tmp = mkdtempSync(join(tmpdir(), 'yb-autosave-'));
let page, original = null, uploaded = false;

const saved = () => page.evaluate(async (b, k) =>
  (await (await fetch(`/yearbook/content?batch_year=${b}`, { headers: { Accept: 'application/json' } })).json()).text[k], BATCH, KEY);
const label = () => page.$eval('#ybSaveState', e => e.textContent.trim()).catch(() => '');
const field = `#ybPanel-design .yed-design-input[data-key="${KEY}"]`;
const slot  = '#ybPanel-design .yb-slot[data-type="page"]';
const openPage = async id => { await page.evaluate(i => openPage(i), id); await pause(600); };
const typeAt = async text => {   // replace the field's text, as a person would
  await page.focus(field);
  await page.keyboard.down('Control'); await page.keyboard.press('KeyA'); await page.keyboard.up('Control');
  await page.keyboard.type(text);
};

try {
  page = await (await browser.createBrowserContext()).newPage();
  await page.setViewport({ width: 1366, height: 900 });
  page.on('dialog', d => d.accept());
  page.on('pageerror', e => ok(false, 'script error', e.message));
  await page.goto(BASE + '/login', { waitUntil: 'networkidle2' });
  await page.type('#email', ADMIN); await page.type('#passwordInput', PASS);
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), page.click('#loginBtn')]);

  await page.goto(BASE + '/yearbook', { waitUntil: 'networkidle2' });
  await page.select('#sharedBatchYear', BATCH);
  await pause(800);
  await page.click('#step1Next');
  await page.waitForSelector('#ybApp:not([hidden])');
  await openPage('hymn');
  original = await saved();

  // ── 1. Page picture survives moving to another page ──────────────────────
  const png = await page.evaluate(() => {
    const c = document.createElement('canvas'); c.width = 600; c.height = 400;
    const g = c.getContext('2d'); g.fillStyle = '#7a1515'; g.fillRect(0, 0, 600, 400);
    g.fillStyle = '#f5c542'; g.fillRect(150, 100, 300, 200);
    return c.toDataURL('image/png').split(',')[1];
  });
  const file = join(tmp, 'hymn-test.png');
  writeFileSync(file, Buffer.from(png, 'base64'));
  const [chooser] = await Promise.all([page.waitForFileChooser(), page.click(slot)]);
  await chooser.accept([file]);
  await page.waitForSelector(`${slot}.has-photo`, { timeout: 20000 });
  uploaded = true;
  const tag = () => page.$eval('#ybPanel-design .yb-page-tag', e => e.textContent.trim());
  ok((await tag()) === 'This batch only', 'picture uploaded', await tag());

  await openPage('vision');
  await openPage('hymn');
  ok(!!(await page.$(`${slot}.has-photo`)) && (await tag()) === 'This batch only',
    'picture still there after opening another page and coming back', await tag());

  // ── 2. Autosave ──────────────────────────────────────────────────────────
  await typeAt('Hymn autosave one');
  ok(/Unsaved/i.test(await label()), 'typing marks the page unsaved', await label());
  await pause(4000);
  ok(/All changes saved/.test(await label()), 'saved by itself, no Save button pressed', await label());
  ok((await saved()) === 'Hymn autosave one', 'the server has the new wording', await saved());
  ok(!(await page.$('#ybToast')), 'no pop-up for an automatic save');

  // ── 3. Typing while a save runs ──────────────────────────────────────────
  await typeAt('Hymn autosave two');
  await pause(2050);                       // the save starts about now
  await page.keyboard.type(' plus more');
  await pause(5000);
  ok((await saved()) === 'Hymn autosave two plus more' && /All changes saved/.test(await label()),
    'text typed during a save is saved too', `${await saved()} | ${await label()}`);

  // ── 4. Leaving through the sidebar straight after typing ─────────────────
  await typeAt('Hymn autosave three');
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }).catch(() => {}),
    page.click('a.nav-item[href$="/dashboard"]')]);
  ok(/\/dashboard$/.test(page.url()), 'the sidebar link still works', page.url());
  ok((await saved()) === 'Hymn autosave three', 'saved before leaving', await saved());
} catch (e) {
  ok(false, 'check stopped', e.message);
} finally {
  // Put things back: wording and picture.
  try {
    if (page && (original !== null || uploaded)) {
      await page.goto(BASE + '/yearbook', { waitUntil: 'networkidle2' });
      await page.select('#sharedBatchYear', BATCH); await pause(800);
      await page.click('#step1Next'); await page.waitForSelector('#ybApp:not([hidden])');
      await openPage('hymn');
      if (original !== null) {
        await page.$eval(field, (el, v) => { el.value = v; }, original);
        await page.evaluate(() => saveCurrent({ quiet: true }));
      }
      if (uploaded) {
        await page.click(`${slot}.has-photo`);
        await page.click('#ybInspectPhoto [onclick*="remove"]');
        await page.waitForSelector(`${slot}:not(.has-photo)`, { timeout: 15000 });
      }
    }
  } catch (e) { ok(false, 'clean-up', e.message); }
  ok(own().length === 0, `clean-up: no hymn-bg-${BATCH} file left in the shared folder`, own().join());
  await browser.close();
  rmSync(tmp, { recursive: true, force: true });
}

console.log(failed ? `\n${failed} check(s) failed` : '\nAll autosave checks passed');
process.exit(failed ? 1 : 0);
