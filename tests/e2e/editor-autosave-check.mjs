/**
 * Yearbook Editor autosave and page pictures, in a real browser, against a COPY
 * of the database (docs/TESTING.md).
 *
 *   1. A page picture (School Hymn background) uploaded, then another page
 *      opened and the hymn page opened again: the picture is still there.
 *   2. Wording typed without pressing Save is saved by itself (quietly).
 *   3. Typing again while that save runs: the later text is saved too.
 *   4. Typing and leaving at once through the sidebar: saved before leaving.
 *   5. Only one Save button on every page, at the top of the page; it turns
 *      green ("Saved"); the message appears at the top centre.
 *   6. Page dots update by themselves: lyrics typed -> School Hymn turns green,
 *      lyrics cleared -> orange, with the reason beside Save.
 *   7. Text Settings: it follows the text box you click into; choosing a size
 *      shows no message and does not mark the page unsaved; the font dropdown
 *      has a search (type, Enter picks); the text boxes change at once (like
 *      Word); every change is saved by itself.
 *   8. Refresh and hard refresh: the editor opens again on the same page (the
 *      address bar names it), text typed just before is put back and saved,
 *      no "leave site?" question; after leaving the editor, refresh shows the start.
 *   0. (first) Opening the editor keeps the stored Secretary's message (it was
 *      saved over with the empty box), and switching batch does not copy one
 *      batch's message into another. Uses E2E_OTHER_BATCH (default 2020) too.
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
const OTHER  = process.env.E2E_OTHER_BATCH || '2020';

const own = () => readdirSync('public/images/yearbook').filter(f => f.startsWith(`hymn-bg-${BATCH}.`));
if (own().length) { console.error(`Batch ${BATCH} already has its own hymn background (${own()}); pick another E2E_BATCH.`); process.exit(2); }

let failed = 0;
const ok = (c, l, d = '') => { console.log(`${c ? 'PASS' : 'FAIL'}  ${l}${d ? '  — ' + d : ''}`); if (!c) failed++; };
const pause = ms => new Promise(r => setTimeout(r, ms));

const browser = await puppeteer.launch({ executablePath: CHROME, headless: true });
const tmp = mkdtempSync(join(tmpdir(), 'yb-autosave-'));
let page, original = null, originalLyrics = null, originalStyle = null, uploaded = false;
const dialogs = [];

const savedKey = key => page.evaluate(async (b, k) =>
  (await (await fetch(`/yearbook/content?batch_year=${b}`, { headers: { Accept: 'application/json' } })).json()).text[k], BATCH, key);
const saved = () => savedKey(KEY);
const lyrics = '#ybPanel-design .yed-design-input[data-key="hymn_text"]';
const dot  = () => page.$eval('#ybDot-hymn', d => (d.className.match(/is-(\w+)/) || [])[1] || '');
const chip = () => page.$eval('#ybPageStatus', c => c.hidden ? '' : c.textContent.replace(/\s+/g, ' ').trim()).catch(() => '');
const visibleSaves = () => page.$$eval('#ybApp button, #ybApp a', els => els
  .filter(e => e.offsetParent !== null && /\bsave/i.test(e.textContent) && !e.closest('.yb-editor, [data-ed]'))
  .map(e => e.id || e.textContent.replace(/\s+/g, ' ').trim()));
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
  page.on('dialog', d => { dialogs.push(d.type()); d.accept(); });
  page.on('pageerror', e => ok(false, 'script error', e.message));
  await page.goto(BASE + '/login', { waitUntil: 'networkidle2' });
  await page.type('#email', ADMIN); await page.type('#passwordInput', PASS);
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), page.click('#loginBtn')]);

  await page.goto(BASE + '/yearbook', { waitUntil: 'networkidle2' });

  // ── 0. Opening the editor and switching batch keep the messages ──────────
  const messagesOf = b => page.evaluate(async y =>
    (await (await fetch(`/yearbook/content?batch_year=${y}`, { headers: { Accept: 'application/json' } })).json()).messages, b);
  await page.evaluate(async b => {
    await fetch('/yearbook/content', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
      body: JSON.stringify({ batch_year: b, messages: { secretary_message: 'Keep this message.', secretary_name: 'Keep Name', secretary_title: 'Keep Title' } }) });
  }, BATCH);
  const otherBefore = JSON.stringify(await messagesOf(OTHER));
  await page.select('#sharedBatchYear', BATCH);
  await pause(800);
  await page.click('#step1Next');
  await page.waitForSelector('#ybApp:not([hidden])');
  await pause(2500);
  const kept = await messagesOf(BATCH);
  ok(kept.secretary_message === 'Keep this message.' && kept.secretary_name === 'Keep Name',
    "opening the editor keeps the Secretary's message", JSON.stringify(kept));
  await openPage('secretary_message');
  await pause(800);
  ok(await page.$eval('#contentEditor', t => t.innerText.trim()) === 'Keep this message.', 'and shows it on its page');
  await page.evaluate(() => leaveEditor());
  await page.select('#sharedBatchYear', OTHER);
  await pause(800);
  await page.click('#step1Next');
  await page.waitForSelector('#ybApp:not([hidden])');
  await pause(2500);
  ok(JSON.stringify(await messagesOf(OTHER)) === otherBefore, `switching to Batch ${OTHER} does not copy Batch ${BATCH}'s message into it`);
  await page.evaluate(() => leaveEditor());
  await page.select('#sharedBatchYear', BATCH);
  await pause(800);
  await page.click('#step1Next');
  await page.waitForSelector('#ybApp:not([hidden])');
  await openPage('hymn');
  original = await saved();
  originalLyrics = await savedKey('hymn_text');

  // ── 5. One Save button, at the top of the page ───────────────────────────
  const counts = [];
  for (const id of ['cover', 'secretary_message', 'honors', 'advisers', 'staff', 'verses', 'events', 'hymn']) {
    await openPage(id);
    await pause(500);
    const saves = await visibleSaves();
    counts.push(`${id}:${saves.length === 1 && saves[0] === 'ybSaveBtn' ? 1 : saves.join('+') || 0}`);
  }
  ok(counts.every(c => c.endsWith(':1')), 'only one Save button on every page', counts.join(' '));
  ok(await page.$eval('#ybSaveBtn', b => !!b.closest('.yed-canvas-bar') && !b.closest('.yed-top')),
    'it sits at the top of the page, not in the header');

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
  ok(await page.$eval('#ybSaveBtn', b => b.classList.contains('is-saved') && /Saved/.test(b.textContent)),
    'the Save button turns green: "Saved"');

  // Pressing Save: one message, at the top centre.
  await page.click('#ybSaveBtn');
  await page.waitForSelector('#ybToast', { timeout: 10000 });
  const t = await page.$eval('#ybToast', el => {
    const r = el.getBoundingClientRect();
    return { text: el.textContent.trim(), top: Math.round(r.top), off: Math.round(Math.abs(r.left + r.width / 2 - innerWidth / 2)) };
  });
  ok(/All changes on this page are saved/.test(t.text) && t.top < 60 && t.off < 4, 'Save shows one message at the top centre', JSON.stringify(t));

  // ── 6. Page dots update by themselves ────────────────────────────────────
  await page.focus(lyrics);
  await page.keyboard.down('Control'); await page.keyboard.press('KeyA'); await page.keyboard.up('Control');
  await page.keyboard.type('Test verse for the autosave check');
  await pause(5000);
  ok((await dot()) === 'ok' && /Ready/.test(await chip()), 'lyrics typed: School Hymn turns green by itself', `${await dot()} | ${await chip()}`);
  await page.focus(lyrics);
  await page.keyboard.down('Control'); await page.keyboard.press('KeyA'); await page.keyboard.up('Control');
  await page.keyboard.press('Backspace');
  await pause(5000);
  ok((await dot()) === 'missing' && /Needs work/.test(await chip()) && /lyrics/i.test(await chip()),
    'lyrics cleared: orange by itself, with the reason beside Save', `${await dot()} | ${await chip()}`);

  // ── 7. Text style: live, quiet, saved ────────────────────────────────────
  const styleOf = () => page.evaluate(async b =>
    (await (await fetch(`/yearbook/content?batch_year=${b}`, { headers: { Accept: 'application/json' } })).json()).style, BATCH);
  originalStyle = await styleOf();
  await page.evaluate(() => setRightTab('style'));
  await pause(400);
  // Text Settings follows the text box you click into.
  await page.focus(lyrics);
  await pause(400);
  ok(await page.$eval('#ybTextSettings .yts', p => p.dataset.role) === 'sans', 'clicking into the lyrics switches Text Settings to Body');
  await page.focus(field);
  await pause(400);
  ok(await page.$eval('#ybTextSettings .yts', p => p.dataset.role) === 'script', 'clicking into the title switches it to Headings');

  await page.evaluate(() => setTextRole('sans'));
  await pause(400);
  const sizeOf = sel => page.$eval(sel, el => parseFloat(getComputedStyle(el).fontSize));
  const before = await sizeOf(lyrics);
  const scaleBefore = parseInt(originalStyle.font_scale || 100, 10);
  const sizes = await page.$$eval('#ybTextSettings .yts-size option', os => os.map(o => Number(o.value)));
  const next = sizes.find(v => v > scaleBefore) ?? sizes.filter(v => v < scaleBefore).pop();
  await page.select('#ybTextSettings .yts-size', String(next));
  await pause(250);
  const after = await sizeOf(lyrics);
  ok(next > scaleBefore ? after > before : after < before, 'choosing a size changes the body text at once', `${scaleBefore}% -> ${next}%: ${before}px -> ${after}px`);
  ok(!(await page.$('#ybToast')) && !/Unsaved/i.test(await label()), 'no message, the page is not marked unsaved', await label());
  await pause(1500);
  ok(parseInt((await styleOf()).font_scale, 10) === next, 'the new size is saved by itself', `${scaleBefore} -> ${(await styleOf()).font_scale}`);
  ok(!(await page.$('#ybToast')), 'still no message after it saved');

  // The font dropdown has a search: type, Enter picks the first match.
  const content = await page.evaluate(async b =>
    (await fetch(`/yearbook/content?batch_year=${b}`, { headers: { Accept: 'application/json' } })).json(), BATCH);
  const other = Object.keys(content.fonts?.script || {}).find(k => k !== content.style.font_script && content.font_samples?.script?.[k]?.family);
  if (other) {
    const word = content.fonts.script[other].replace(/\s*\(.*$/, '');
    await page.evaluate(() => setTextRole('script'));
    await pause(300);
    await page.click('#ybTextSettings .yts-font-btn');
    await page.waitForSelector('#ybTextSettings .yts-font-pop:not([hidden]) .yts-search input');
    ok(await page.evaluate(() => document.activeElement?.matches('.yts-search input')), 'the font list opens with the search box ready');
    await page.keyboard.type(word);
    await pause(200);
    const shown = await page.$$eval('#ybTextSettings .yts-font-opt:not([hidden]) span', s => s.map(x => x.textContent.trim()));
    ok(shown.length >= 1 && shown.every(n => n.toLowerCase().includes(word.toLowerCase())), `searching "${word}" shows only matching fonts`, shown.join(', '));
    await page.keyboard.press('Enter');
    await pause(300);
    const fam  = await page.$eval(field, el => getComputedStyle(el).fontFamily);
    const want = content.font_samples.script[other].family;
    ok(fam.includes(want), 'Enter picks it and the heading box changes at once', `${other}: ${fam}`);
    ok(!(await page.$('#ybTextSettings .yts-font-pop:not([hidden])')), 'and the list closes');
    await pause(1500);
    ok((await styleOf()).font_script === other, 'and it is saved by itself');
  }

  // ── 3. Typing while a save runs ──────────────────────────────────────────
  await typeAt('Hymn autosave two');
  await pause(2050);                       // the save starts about now
  await page.keyboard.type(' plus more');
  await pause(5000);
  ok((await saved()) === 'Hymn autosave two plus more' && /All changes saved/.test(await label()),
    'text typed during a save is saved too', `${await saved()} | ${await label()}`);

  // ── 8. Refresh / hard refresh: back on the same page, nothing lost ───────
  const params = () => Object.fromEntries(new URL(page.url()).searchParams);
  const editorUp = async () => {
    await page.waitForSelector('#ybApp:not([hidden])', { timeout: 20000 });
    await page.waitForFunction(() => document.querySelector('.yed-page-item.active'), { timeout: 20000 });
    await pause(2500);
    return page.$eval('.yed-page-item.active', b => b.dataset.page);
  };
  const hardReload = async () => {
    const cdp = await page.createCDPSession();
    await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), cdp.send('Page.reload', { ignoreCache: true })]);
  };
  const draftLeft = () => page.evaluate(() => localStorage.getItem('yb_unsaved_draft'));
  ok(params().batch === BATCH && params().tab === 'hymn', 'the address bar names the batch and page', page.url());

  await page.reload({ waitUntil: 'domcontentloaded' });
  ok(await page.$eval('#ybStart', s => s.hidden) && !(await page.$eval('#ybApp', a => a.hidden)),
    'refresh: the batch picker is never shown, the editor is drawn straight away');
  ok((await editorUp()) === 'hymn', 'refresh: the editor opens again on the same page, not the start screen', page.url());

  dialogs.length = 0;
  await typeAt('Hymn reload four');
  await hardReload();                      // well before autosave's 2 seconds
  ok(await page.$eval('#ybStart', s => s.hidden), 'hard refresh: the batch picker is never shown either');
  ok(dialogs.length === 0, 'no "leave site?" question on refresh', dialogs.join());
  ok((await editorUp()) === 'hymn', 'hard refresh: same page again');
  ok(await page.$eval(field, el => el.value) === 'Hymn reload four', 'the text typed just before the refresh is back in its box');
  await pause(4000);
  ok((await saved()) === 'Hymn reload four' && /All changes saved/.test(await label()), 'and it is saved', `${await saved()} | ${await label()}`);
  ok((await draftLeft()) === null, 'nothing left over in the browser once saved');

  await openPage('secretary_message');
  await pause(1200);
  await page.focus('#contentEditor');
  await page.keyboard.down('Control'); await page.keyboard.press('KeyA'); await page.keyboard.up('Control');
  await page.keyboard.type('Message typed right before a refresh.');
  await page.reload({ waitUntil: 'domcontentloaded' });
  ok((await editorUp()) === 'secretary_message', "refresh on the Secretary's Message: same page");
  await pause(4000);
  ok((await messagesOf(BATCH)).secretary_message === 'Message typed right before a refresh.', 'the message typed before the refresh is saved',
    (await messagesOf(BATCH)).secretary_message);

  await page.evaluate(() => leaveEditor());
  await pause(800);
  ok(!params().batch, 'leaving the editor clears the address bar', page.url());
  await page.reload({ waitUntil: 'networkidle2' });
  await pause(1500);
  ok(await page.$eval('#ybApp', a => a.hidden), 'refresh after leaving shows the start screen');
  await page.select('#sharedBatchYear', BATCH);
  await pause(800);
  await page.click('#step1Next');
  await editorUp();
  await openPage('hymn');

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
      if (originalStyle) {
        await page.evaluate(async (b, style) => {
          await fetch('/yearbook/content', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify({ batch_year: b, style }) });
        }, BATCH, originalStyle);
      }
      if (original !== null) {
        await page.$eval(field, (el, v) => { el.value = v; }, original);
        if (originalLyrics !== null) await page.$eval(lyrics, (el, v) => { el.value = v; }, originalLyrics);
        await page.evaluate(() => saveCurrent({ quiet: true }));
      }
      if (uploaded) {
        await page.click(`${slot}.has-photo`);
        await page.click('#ybInspectPhoto [onclick*="remove"]');
        // "Remove this picture?" is the portal's own window (js/confirm-dialog.js), not the browser's.
        await page.waitForSelector('.cfm-btn-ok', { timeout: 5000 }).then(() => page.click('.cfm-btn-ok')).catch(() => {});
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
