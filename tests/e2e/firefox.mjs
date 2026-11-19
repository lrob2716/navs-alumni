/**
 * Firefox compatibility check: every page of every role loads (no error page,
 * no bounce to sign-in), with no script errors, no Content-Security-Policy
 * blocks and no sideways scrolling at phone width.
 *
 *   npx @puppeteer/browsers install firefox@stable     (once; prints the path)
 *   E2E_FIREFOX=/path/to/firefox npm run test:e2e:firefox
 *
 * Same settings as run.mjs: E2E_BASE (use a COPY of the database), E2E_ADMIN,
 * E2E_EDITOR, E2E_ALUMNUS, E2E_PASSWORD. Exits 1 when a page fails.
 */
import puppeteer from 'puppeteer-core';

const BASE = process.env.E2E_BASE || 'http://127.0.0.1:8123';
const FIREFOX = process.env.E2E_FIREFOX;
const PASS = process.env.E2E_PASSWORD || 'Passw0rd!';
if (!FIREFOX) {
  console.error('Set E2E_FIREFOX to firefox.exe (get one with: npx @puppeteer/browsers install firefox@stable)');
  process.exit(2);
}
const sleep = ms => new Promise(r => setTimeout(r, ms));
const ROLES = {
  guest:   { pages: ['/', '/login', '/register', '/privacy', '/terms'] },
  admin:   { email: process.env.E2E_ADMIN || 'uitest-admin@example.test',
             pages: ['/dashboard', '/announcements', '/pending', '/yearbook', '/events', '/alumni', '/alumni/import', '/strands', '/chat', '/activity', '/staff', '/settings'] },
  editor:  { email: process.env.E2E_EDITOR || 'uitest-editor@example.test',
             pages: ['/dashboard', '/yearbook', '/events', '/announcements', '/settings'] },
  alumnus: { email: process.env.E2E_ALUMNUS || 'testing@gmail.com',
             pages: ['/alumnus/dashboard', '/alumnus/yearbooks', '/alumnus/announcements', '/alumnus/profile', '/alumnus/settings'] },
};

const browser = await puppeteer.launch({ browser: 'firefox', executablePath: FIREFOX, headless: true });
let fails = 0, total = 0;
try {
  for (const [role, cfg] of Object.entries(ROLES)) {
    for (const width of [1366, 390]) {
      const ctx = await browser.createBrowserContext();
      const page = await ctx.newPage();
      page.setDefaultTimeout(90000);
      await page.setViewport({ width, height: width > 500 ? 900 : 844 });
      const errors = [];
      page.on('pageerror', e => errors.push(e.message));
      page.on('console', m => { const t = m.text(); if (m.type() === 'error' || /Content.Security.Policy/i.test(t)) errors.push(t.slice(0, 160)); });

      if (cfg.email) {
        await page.goto(BASE + '/login', { waitUntil: 'load' });
        await page.evaluate((email, pass) => {
          document.querySelector('#email').value = email;
          document.querySelector('#passwordInput').value = pass;
          document.querySelector('#email').form.submit();
        }, cfg.email, PASS);
        await page.waitForNavigation({ waitUntil: 'load' }).catch(() => {});
        await sleep(500);
      }

      for (const path of cfg.pages) {
        errors.length = 0;
        await page.goto(BASE + path, { waitUntil: 'load' }).catch(e => errors.push('navigation: ' + e.message));
        await sleep(700);
        const s = await page.evaluate(() => ({
          url: location.pathname,
          title: document.title,
          overflow: document.documentElement.scrollWidth > window.innerWidth + 1,
        }));
        const problems = [];
        if (cfg.email && s.url.startsWith('/login')) problems.push('bounced to sign-in');
        if (/not found|server error|forbidden|expired/i.test(s.title)) problems.push('error page: ' + s.title);
        if (s.overflow && width < 500) problems.push('sideways scroll on a phone');
        const real = errors.filter(e => !/status of 40[34]/.test(e));
        if (real.length) problems.push('errors: ' + [...new Set(real)].join(' | ').slice(0, 200));
        total++;
        if (problems.length) fails++;
        console.log(`${problems.length ? 'FAIL' : 'ok  '} ${role.padEnd(7)} ${String(width).padEnd(5)} ${path.padEnd(24)} ${problems.join('; ')}`);
      }
      await ctx.close();
    }
  }
} finally {
  await browser.close();
}
console.log(`\nFirefox: ${total - fails}/${total} page checks passed`);
process.exit(fails ? 1 : 0);
