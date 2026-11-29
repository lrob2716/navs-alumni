/**
 * Formatted message text in the Yearbook Editor, in a real browser, against a
 * COPY of the database (docs/TESTING.md).
 *
 *   Highlight words in a message, then in Text Settings pick a font (through
 *   the search), a size, a colour, bold and an alignment: only those words
 *   change, the rest of the message stays as it was. It saves by itself, comes
 *   back after a refresh, and prints in the PDF with the chosen font. Clicking
 *   another text box returns Text Settings to the whole-yearbook fonts; the
 *   faculty list (laid out by line) cannot be formatted.
 *   Afterwards the Principal's message of the batch is put back.
 *
 * Env: E2E_BASE, E2E_CHROME, E2E_ADMIN, E2E_PASSWORD, E2E_BATCH (default 2022).
 */
import puppeteer from 'puppeteer-core';

const BASE   = process.env.E2E_BASE || 'http://127.0.0.1:8123';
const CHROME = process.env.E2E_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const PASS   = process.env.E2E_PASSWORD || 'Passw0rd!';
const ADMIN  = process.env.E2E_ADMIN || 'uitest-admin@example.test';
const BATCH  = process.env.E2E_BATCH || '2022';

let failed = 0;
const ok = (c, l, d = '') => { console.log(`${c ? 'PASS' : 'FAIL'}  ${l}${d ? '  — ' + d : ''}`); if (!c) failed++; };
const pause = ms => new Promise(r => setTimeout(r, ms));

const browser = await puppeteer.launch({ executablePath: CHROME, headless: true });
let page, original = null;
const errors = [];

const messages = () => page.evaluate(async b =>
  (await (await fetch(`/yearbook/content?batch_year=${b}`, { headers: { Accept: 'application/json' } })).json()).messages, BATCH);
const post = (url, body) => page.evaluate(async (u, bd) => {
  const r = await fetch(u, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json, application/pdf',
    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify(bd) });
  const buf = new Uint8Array(await r.arrayBuffer());
  let s = ''; for (let i = 0; i < buf.length; i++) s += String.fromCharCode(buf[i]);
  return { status: r.status, body: s };
}, url, body);
// Highlight a word in the message, as a person would by dragging over it.
const highlight = word => page.evaluate(w => {
  const ed = document.getElementById('contentEditor');
  ed.focus();
  const walk = document.createTreeWalker(ed, NodeFilter.SHOW_TEXT);
  for (let n; (n = walk.nextNode());) {
    const i = n.nodeValue.indexOf(w);
    if (i < 0) continue;
    const r = document.createRange();
    r.setStart(n, i); r.setEnd(n, i + w.length);
    const s = getSelection(); s.removeAllRanges(); s.addRange(r);
    return true;
  }
  return false;
}, word);
// The style the word is drawn in.
const styleOf = word => page.evaluate(w => {
  const ed = document.getElementById('contentEditor');
  const walk = document.createTreeWalker(ed, NodeFilter.SHOW_TEXT);
  for (let n; (n = walk.nextNode());) {
    if (!n.nodeValue.includes(w)) continue;
    const c = getComputedStyle(n.parentElement);
    const block = n.parentElement.closest('#contentEditor > div') || n.parentElement;
    return { font: c.fontFamily, size: parseFloat(c.fontSize), color: c.color, weight: c.fontWeight, align: getComputedStyle(block).textAlign };
  }
  return null;
}, word);
const mode = () => page.$eval('#ybTextSettings .yts', p => p.dataset.mode || 'yearbook').catch(() => null);

try {
  page = await browser.newPage();
  await page.setViewport({ width: 1600, height: 950 });
  page.on('dialog', d => d.accept());
  page.on('pageerror', e => errors.push(e.message));
  await page.goto(BASE + '/login', { waitUntil: 'networkidle2' });
  await page.type('#email', ADMIN); await page.type('#passwordInput', PASS);
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), page.click('#loginBtn')]);

  await page.goto(`${BASE}/yearbook?batch=${BATCH}&tab=principal_message`, { waitUntil: 'networkidle2' });
  await page.waitForSelector('#ybApp:not([hidden])');
  await page.waitForFunction(() => document.querySelector('.yed-page-item.active')?.dataset.page === 'principal_message');
  await pause(2500);
  original = (await messages()).principal_message ?? '';

  // Type a message (two paragraphs).
  await page.focus('#contentEditor');
  await page.keyboard.down('Control'); await page.keyboard.press('KeyA'); await page.keyboard.up('Control');
  await page.keyboard.type('Dear graduates of Batch 2022.');
  await page.keyboard.press('Enter');
  await page.keyboard.type('We are proud of every one of you.');
  await pause(400);
  ok((await mode()) === 'rich', 'clicking into the message switches Text Settings to the highlighted words');
  const plainBefore = await styleOf('every');

  // Font, through the search, for one word only.
  ok(await highlight('proud'), 'a word can be highlighted');
  await page.click('#ybTextSettings .yts-font-btn');
  await page.waitForSelector('#ybTextSettings .yts-font-pop:not([hidden]) .yts-search input');
  const count = await page.$$eval('#ybTextSettings .yts-font-opt', o => o.length);
  ok(count >= 45, 'the font list offers every font (more fonts)', `${count} fonts`);
  await page.keyboard.type('lobster');
  await pause(150);
  ok(await page.$$eval('#ybTextSettings .yts-font-opt:not([hidden])', o => o.length) === 1, 'the search finds it');
  await page.keyboard.press('Enter');
  await pause(500);
  const proud = await styleOf('proud');
  ok(/ybf-lobster/.test(proud?.font || ''), 'only the highlighted word changes font', proud?.font);
  ok((await styleOf('every'))?.font === plainBefore.font, 'the rest of the message keeps its font', (await styleOf('every'))?.font);
  ok(await page.evaluate(() => !!document.getElementById('contentEditor').textContent.includes('proud')), 'the highlighted words are still there (not lost)');

  // Size
  await highlight('proud');
  await page.select('#ybTextSettings .yts-size', '150');
  await pause(400);
  const big = await styleOf('proud');
  ok(big.size > plainBefore.size * 1.3, 'size: the word gets bigger', `${plainBefore.size}px -> ${big.size}px`);
  ok((await styleOf('every')).size === plainBefore.size, 'the rest keeps its size');

  // Colour and bold
  await highlight('graduates');
  await page.click('#ybTextSettings .yts-colors .yed-swatch[title="Maroon"]');
  await pause(300);
  ok((await styleOf('graduates')).color === 'rgb(155, 28, 28)', 'colour: the word turns maroon', (await styleOf('graduates')).color);
  ok((await styleOf('Batch')).color !== 'rgb(155, 28, 28)', 'the words beside it do not');
  await highlight('Dear');
  await page.click('#ybTextSettings .yts-tool[data-rich-state="bold"]');
  await pause(300);
  ok(Number((await styleOf('Dear')).weight) >= 700, 'bold: the word is bold');
  ok(await page.$eval('#ybTextSettings .yts-tool[data-rich-state="bold"]', b => b.classList.contains('active')), 'and the B button shows it');

  // Centre the second paragraph
  await highlight('every');
  await page.click('#ybTextSettings .yts-tool[data-rich-state="justifyCenter"]');
  await pause(300);
  ok((await styleOf('every')).align === 'center', 'alignment: the paragraph is centred');
  ok((await styleOf('Dear')).align !== 'center', 'the first paragraph is not');

  // Saved by itself
  await pause(3500);
  const saved = (await messages()).principal_message || '';
  ok(saved.startsWith('<div data-yb-rich>') && saved.includes('data-font="lobster"') && saved.includes('data-size="150"')
    && saved.includes('data-color="#9b1c1c"') && /<b>Dear<\/b>/.test(saved) && saved.includes('data-align="center"'),
    'the formatting is saved by itself', saved.slice(0, 220));
  ok(!/<(script|font|style)/i.test(saved), 'only the allowed markup is stored');

  // Back after a refresh
  await page.reload({ waitUntil: 'networkidle2' });
  await page.waitForFunction(() => document.querySelector('.yed-page-item.active')?.dataset.page === 'principal_message');
  await pause(2500);
  const back = await styleOf('proud');
  ok(/ybf-lobster/.test(back?.font || '') && back.size > plainBefore.size * 1.3, 'after a refresh the formatting is still there', back?.font);

  // Printed with the font
  const pdf = await post('/yearbook/preview-page', { batch_year: BATCH, sections: ['messages'] });
  const fonts = [...new Set([...pdf.body.matchAll(/\/BaseFont\s*\/([A-Za-z0-9+\-_,]+)/g)].map(m => m[1].replace(/^[A-Z]{6}\+/, '')))];
  ok(pdf.status === 200 && fonts.some(f => /Lobster/.test(f)), 'the printed page uses the chosen font', fonts.join(' '));

  // Another text box: back to the whole-yearbook fonts
  await page.click('#messageNameInput');
  await pause(400);
  ok((await mode()) === 'yearbook', 'clicking the name box returns Text Settings to the whole yearbook');

  // The faculty list cannot be formatted
  await page.evaluate(() => openPage('faculty_list'));
  await pause(1500);
  await page.click('#contentEditor');
  await pause(400);
  ok((await mode()) === 'rich' && await page.$eval('#ybTextSettings .yts-rich', f => f.disabled), 'the faculty list: formatting is switched off (it is laid out by line)');
} catch (e) {
  ok(false, 'check stopped', e.stack);
} finally {
  if (page && original !== null) {
    await post('/yearbook/content', { batch_year: BATCH, messages: { principal_message: original } }).catch(() => {});
    ok(((await messages()).principal_message ?? '') === original, 'clean-up: the message is put back');
  }
  ok(errors.length === 0, 'no script errors', errors.slice(0, 3).join(' | '));
  await browser.close();
}

console.log(failed ? `\n${failed} check(s) failed` : '\nAll formatted-text checks passed');
process.exit(failed ? 1 : 0);
