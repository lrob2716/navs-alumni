/**
 * Browser tests: UI smoke, accessibility (axe-core) and page speed.
 *
 *   npm run test:e2e
 *
 * Settings (environment variables):
 *   E2E_BASE        http://127.0.0.1:8123        site to test (use a COPY of the database)
 *   E2E_CHROME      C:/Program Files/Google/Chrome/Application/chrome.exe
 *   E2E_ADMIN       admin email      E2E_EDITOR  editor email     E2E_ALUMNUS  alumnus email
 *   E2E_PASSWORD    password shared by the three test accounts
 *   E2E_THROTTLE=1  emulate a low-end phone on slow mobile data (Slow 4G, 4× slower CPU)
 *   E2E_BROWSER     label for the report (e.g. "edge" when E2E_CHROME points to msedge.exe)
 *
 * Writes storage/logs/e2e-report.json and prints a summary. Exits 1 when a
 * page has errors, a content-security-policy violation, horizontal scrolling
 * on a phone, a serious/critical accessibility issue, or is slower than 3 s.
 */
import puppeteer from 'puppeteer-core';
import { readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const AXE = readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');

const BASE   = process.env.E2E_BASE || 'http://127.0.0.1:8123';
const CHROME = process.env.E2E_CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const PASS   = process.env.E2E_PASSWORD || 'Passw0rd!';
const THROTTLE = process.env.E2E_THROTTLE === '1';
const TARGET_MS = THROTTLE ? 6000 : 3000;   // slow 4G + slow CPU gets a looser target
const MAX_QUERIES = 40;                     // more than this on one page means an N+1 problem

const ROLES = {
  guest:   { pages: ['/', '/login', '/register', '/privacy', '/terms'] },
  admin:   { email: process.env.E2E_ADMIN || 'uitest-admin@example.test',
             pages: ['/dashboard', '/announcements', '/pending', '/yearbook', '/events', '/alumni', '/alumni/import', '/strands', '/chat', '/activity', '/staff', '/settings'] },
  editor:  { email: process.env.E2E_EDITOR || 'uitest-editor@example.test',
             pages: ['/dashboard', '/yearbook', '/events', '/announcements', '/settings'] },
  alumnus: { email: process.env.E2E_ALUMNUS || 'testing@gmail.com',
             pages: ['/alumnus/dashboard', '/alumnus/yearbooks', '/alumnus/announcements', '/alumnus/profile', '/alumnus/settings'] },
};
const VIEWPORTS = {
  desktop: { width: 1366, height: 900 },
  phone:   { width: 390, height: 844, isMobile: true, hasTouch: true, deviceScaleFactor: 2 },
};

const results = [];
let failed = 0;

async function signIn(page, email) {
  await page.goto(BASE + '/login', { waitUntil: 'networkidle2' });
  await page.type('#email', email);
  await page.type('#passwordInput', PASS);
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), page.click('#loginBtn')]);
  if (page.url().includes('/login')) throw new Error(`Sign-in failed for ${email}`);
}

async function check(page, role, vpName, path) {
  const errors = [], csp = [];
  const onConsole = m => {
    const t = m.text();
    if (/Content Security Policy|Refused to (load|execute|connect|frame)/i.test(t)) csp.push(t);
    else if (m.type() === 'error' && !/status of 40[34]/.test(t)) errors.push(t);
  };
  const onError = e => errors.push(e.message);
  page.on('console', onConsole);
  page.on('pageerror', onError);

  const res = await page.goto(BASE + path, { waitUntil: 'networkidle2', timeout: 90000 });
  const queries = Number(res?.headers()['x-query-count'] ?? NaN);
  await page.evaluate(() => document.getElementById('loginSplash')?.remove());
  const timing = await page.evaluate(() => {
    const n = performance.getEntriesByType('navigation')[0];
    const dcl = Math.round(n.domContentLoadedEventEnd);
    // Under heavy throttling "networkidle" can arrive before the load event;
    // then the content-ready time (DOMContentLoaded) is what the visitor saw.
    return { ttfb: Math.round(n.responseStart), dcl, load: Math.round(n.loadEventEnd) || dcl };
  });
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);

  let axe = [];
  if (vpName === 'desktop') {
    // Panels and rows fade in; measured mid-fade their colours look washed out
    // and the contrast check fails at random. Wait for the entrance animations
    // (not looping ones such as spinners), at most 3 s.
    await page.evaluate(() => Promise.race([
      Promise.all(document.getAnimations()
        .filter(a => a.effect?.getTiming().iterations !== Infinity)
        .map(a => a.finished.catch(() => {}))),
      new Promise(r => setTimeout(r, 3000)),
    ]));
    await page.evaluate(AXE);
    axe = await page.evaluate(async () => {
      const r = await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'], resultTypes: ['violations'] });
      return r.violations.filter(v => ['serious', 'critical'].includes(v.impact))
        .map(v => ({ id: v.id, impact: v.impact, help: v.help, nodes: v.nodes.length, sample: v.nodes[0]?.target?.join(' ') }));
    });
  }

  page.off('console', onConsole);
  page.off('pageerror', onError);

  const problems = [];
  if (!res || res.status() >= 400) problems.push(`HTTP ${res?.status()}`);
  if (errors.length) problems.push(`${errors.length} script error(s)`);
  if (csp.length) problems.push(`${csp.length} CSP violation(s)`);
  if (vpName === 'phone' && overflow > 1) problems.push(`scrolls sideways by ${overflow}px`);
  if (timing.load > TARGET_MS) problems.push(`slow: ${timing.load} ms`);
  if (axe.length) problems.push(`${axe.length} accessibility issue type(s)`);
  if (queries > MAX_QUERIES) problems.push(`${queries} database queries`);
  if (problems.length) failed++;

  results.push({ role, viewport: vpName, path, status: res?.status(), ...timing, queries, overflow, errors, csp, axe, problems });
  console.log(`${problems.length ? 'FAIL' : 'ok  '} ${role.padEnd(7)} ${vpName.padEnd(7)} ${path.padEnd(24)} ${String(timing.load).padStart(5)} ms ${String(isNaN(queries) ? '-' : queries).padStart(3)} q  ${problems.join('; ')}`);
}

const browser = await puppeteer.launch({ executablePath: CHROME, headless: true });
// Warm up the browser and server once so the first measured page is not
// penalised by browser start-up (not part of what a visitor experiences).
{ const w = await browser.newPage(); await w.goto(BASE + '/login', { waitUntil: 'networkidle2' }); await w.close(); }
try {
  for (const [role, cfg] of Object.entries(ROLES)) {
    for (const [vpName, vp] of Object.entries(VIEWPORTS)) {
      const ctx = await browser.createBrowserContext();
      const page = await ctx.newPage();
      await page.setViewport(vp);
      if (THROTTLE) {
        const cdp = await page.createCDPSession();
        await cdp.send('Network.emulateNetworkConditions', { offline: false, latency: 150, downloadThroughput: 1.6 * 1024 * 1024 / 8, uploadThroughput: 750 * 1024 / 8 });
        await cdp.send('Emulation.setCPUThrottlingRate', { rate: 4 });
      }
      if (cfg.email) await signIn(page, cfg.email);
      for (const path of cfg.pages) await check(page, role, vpName, path);
      await ctx.close();
    }
  }
} finally {
  await browser.close();
}

const loads = results.map(r => r.load).sort((a, b) => a - b);
const summary = {
  run_at: new Date().toISOString(), base: BASE, browser: process.env.E2E_BROWSER || 'chrome', throttled: THROTTLE,
  pages_checked: results.length, failed,
  queries: { max: Math.max(...results.map(r => r.queries).filter(n => !isNaN(n))) },
  load_ms: { median: loads[Math.floor(loads.length / 2)], p90: loads[Math.floor(loads.length * 0.9)], max: loads.at(-1) },
};
writeFileSync(`storage/logs/e2e-report${THROTTLE ? '-throttled' : ''}${process.env.E2E_BROWSER ? '-' + process.env.E2E_BROWSER : ''}.json`, JSON.stringify({ summary, results }, null, 2));
console.log('\n' + JSON.stringify(summary, null, 2));
process.exit(failed ? 1 : 0);
