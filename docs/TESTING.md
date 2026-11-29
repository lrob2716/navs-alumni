# Testing

## 1. Strategy

| Kind | What | Tool / where | When |
|---|---|---|---|
| Unit | Business rules without a database: who may publish, which yearbook an alumnus sees, log colours | `tests/Unit` (PHPUnit) | Every change |
| Feature / integration | Whole requests through routes, middleware, controllers and the database: registration and approval, publishing, unpublishing, chat rules, import/export, staff, privacy consent; every data-changing action (approve/reject, announcements, strands and sections, chat, AI history, password resets, two-step sign-in, events, yearbook editor saves, photo upload/swap/delete, preview/print/generate, bulk delete) in `ActionsTest` with fake disks and a temporary public folder | `tests/Feature` (PHPUnit, SQLite in memory) | Every change |
| Security | Guests, alumni and editors kept out of the wrong pages; private files; publish permission; security headers; deactivated accounts; case-insensitive login | `tests/Feature/SecurityTest.php` | Every change |
| UI / mobile / regression | Every page as guest, alumnus, editor and admin at **1366×900** and **390×844 (phone)**: loads, no script errors, no content-security-policy violations, no sideways scrolling | `npm run test:e2e` (Puppeteer, Chrome) | Before each release |
| Accessibility | axe-core WCAG 2.0/2.1/2.2 A and AA scan of every page; serious/critical issues fail | same run | Before each release |
| Performance | Page load time and database queries of every page; target **< 3 s** (and ≤ 40 queries) on each page; with `E2E_THROTTLE=1` a low-end phone on slow 4G, target **< 6 s** | same run (`storage/logs/e2e-report*.json`) | Before each release |
| Backup / restore | `backup:run`, `backup:verify`, restore into a scratch database and compare | [OPERATIONS.md §2.5](OPERATIONS.md) | Every 3 months |
| Browser compatibility | **Chrome**, **Microsoft Edge** (full suite) and **Firefox** (every page: loads, no script errors, no CSP blocks, no sideways scrolling) automated; Safari on iPhone in the UAT pass (no Safari engine on Windows) | `npm run test:e2e`; `E2E_CHROME=…msedge.exe npm run test:e2e`; `E2E_FIREFOX=… npm run test:e2e:firefox`; manual | Before each release |
| User acceptance (UAT) | Real users follow the script in §4 | school staff + alumni volunteers | Before go-live |

## 2. Running the tests

```bash
php artisan test                         # safe: uses an in-memory SQLite database
```

Browser tests need a running copy of the site on a **copy** of the database (they sign in and click around; uploads are shared with the real folders, so never point them at production):

```bash
# 1. copy the database
mysqldump -uroot navs_alumni | mysql -uroot navs_alumni_test
DB_DATABASE=navs_alumni_test php artisan migrate --force
# 2. create the three test accounts (admin, editor, alumnus) with one password, e.g. in tinker
# 3. serve the copy
cd public && DB_DATABASE=navs_alumni_test GEMINI_API_KEY= php -S 127.0.0.1:8123 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
# 4. run
E2E_ADMIN=... E2E_EDITOR=... E2E_ALUMNUS=... E2E_PASSWORD=... npm run test:e2e
```

## 3. Latest results (November 15–16, 2026)

| Suite | Result |
|---|---|
| PHPUnit | **104 tests, 572 assertions, all passed** (5 unit, 99 feature incl. 14 attack tests, 21 action tests, 6 "new updates" bar tests, 6 batch-year tests, 5 formatted-text tests (only the allowed markup survives saving, scripts and unknown fonts are removed; the faculty list stays plain; formatting without words counts as missing; the PDF embeds the font of highlighted words) and 8 production tests: HTTPS redirect behind a proxy, forged host, secure cookies, code-integrity detection, system alerts, deploy check) |
| Browser: "This page has new updates" bar (`npm run test:e2e:live`, needs `E2E_YEARBOOK_ID`, and `E2E_ALUMNUS2` without a yearbook request yet; database rows only, no files) | **16 / 16** checks (November 27, 2026): the bar appears on Pending Requests after another person's request (22 s), passes the accessibility check, Refresh shows the new row; Dismiss keeps it away; after Turbo page changes only the shown page is checked, once per 30 s; an alumnus signing in and downloading does **not** bring it up; on a phone (My Yearbooks, 60 s checks) it fits without sideways scrolling |
| Browser: Yearbook Editor autosave (`npm run test:e2e:autosave`; uploads one picture to the shared folder for a batch without its own hymn background, default 2022, and removes it) | **43 / 43** (November 29, 2026): Text Settings follows the text box clicked into, its font dropdown searches (type, Enter picks) and its size list saves by itself; refresh and hard refresh draw the editor straight away (the batch picker is never shown) on the same page (the address bar names the batch and page), text typed just before the refresh is put back and saved, with no "leave site?" question, and leaving the editor then refreshing shows the start screen; choosing a size or a font changes the text boxes at once and saves by itself with no message and no "unsaved" mark; opening the editor keeps the stored Secretary's message and switching batch does not copy a message into another batch (both failed before: the empty box was saved over it); one Save button on every page, at the top of the page, turning green; the message at the top centre; page dots turn green / orange by themselves; a page picture is still there after opening another page and coming back; wording saves by itself with no pop-up; text typed during a save is saved too; typing and leaving through the sidebar saves first; nothing left behind |
| Browser: formatted message text (`npm run test:e2e:richtext`; changes one message of a batch, default 2022, and puts it back) | **23 / 23** (November 29, 2026): clicking into a message switches Text Settings to the highlighted words; a highlighted word gets a font found through the search (49 fonts), a size, a colour, bold, and its paragraph an alignment, while the rest of the message stays as it was and no words are lost; it saves by itself with only the allowed markup, is still there after a refresh and prints with the chosen font; another text box returns Text Settings to the whole yearbook; the faculty list cannot be formatted |
| Browser: changed flows (`npm run test:e2e:flows`, needs `E2E_YEARBOOK_ID`, and `E2E_ALUMNUS` without a yearbook request yet; database rows only, no files) | **9 / 9**: editor sees live announcements locked; unpublish → alumnus requests → approve (a stale second tab cannot approve twice) → publish again → the alumnus is told (November 27, 2026) |
| Browser: Firefox 160 | **54 / 54** pages passed (November 19, 2026) |
| Browser: pages checked | **54** (5 guest, 12 admin, 5 editor, 5 alumnus pages × desktop and phone) |
| Browser: script errors / CSP violations / phone overflow | **0 / 0 / 0** |
| Accessibility (axe WCAG 2.0/2.1/**2.2** A and AA, serious + critical) | **0** after fixes (contrast of muted text, badges, pills and approve/reject buttons; names for icon-only buttons; skip links; focus outlines; focused items kept clear of sticky bars) |
| Page load, Chrome (local server, busy PC) | median **0.65 s**, 90th percentile **0.93 s**, slowest **1.64 s**: all 54 under the 3 s target |
| Page load, **Microsoft Edge** | median **0.29 s**, slowest **1.98 s**; 0 errors, 0 CSP violations, 0 accessibility issues: all 54 passed |
| Page load, **low-end phone on slow mobile data** (Slow 4G ≈ 1.6 Mbps, 150 ms latency, CPU 4× slower) | server answers in ~0.26 s; most pages ready in 3–6 s on the test server, a few slightly over the 6 s target, varying between runs with the PC's load. The test server sends files **uncompressed**; the live server compresses them (`public/.htaccess`), which brings a first visit to ≈ 430 KB and later visits much lower (fonts, icons and scripts are cached). Reduced on November 19, 2026: Inter font subset to Latin (341 → 104 KB), logo 80 → 16 KB, splash font WOFF2 (123 → 48 KB) |
| Database queries per page | at most **17** (dashboard); no N+1 queries |
| Backup | 17.3 MB zip, 71 files, 31 tables, checksums verified |
| Restore test | users 8/8, alumni 4/4, yearbooks 1/1, messages 8/8, settings 9/9: all matched. Repeated November 19, 2026 from an **encrypted** backup copied off-site: all 31 tables and 71 file checksums matched |
| Production mode (APP_ENV=production on a copy) | http → 301 to https; HTTPS behind proxy 200 with HSTS; cookies `secure; httponly; samesite=lax`; forged Host → 400; error pages show no code or paths |
| `composer audit` | no vulnerabilities |
| Secrets scan (code + full Git history) | none found |
| `public/` web-shell check | clean |

## 4. User acceptance test (UAT) script

Tester writes ✔ or ✘ and a note. Done on a phone **and** a computer.

**Alumnus**
1. Register with an email the school has on record → signed in straight away.
2. Register with a new email → told to wait; cannot sign in yet.
3. (Admin approves) → can sign in; welcome message in the chat.
4. Open Yearbooks → View → all pages readable; Download works.
5. Open the Events Album.
6. Chat: ask "where is my yearbook?" → correct answer; the reply is labelled as automatic.
7. Profile: add a photo, save; the locked fields explain how to correct them.
8. Change password; sign out; sign in with the new password.

**Editor (without publishing permission)**
9. Open the yearbook editor, change a photo and a text, see the page preview.
10. Preview Book → the PDF shows the change; Publish is shown as *Draft only*.
11. Add an event with two pictures and captions; it stays a draft.
12. Alumni, Pending Requests, Staff and Activity Log are not in the menu.

**Administrator**
13. Approve and reject new accounts; handle a yearbook request.
14. Publish the yearbook; the batch gets a chat notice; the alumnus can open it.
15. Unpublish it → the alumnus no longer sees it; Publish again → visible.
16. Import the sample graduate list; check the preview; add; export to Excel; print the directory.
17. Reset an alumnus's password; deactivate and reactivate the account.
18. Add an editor and give them *Can publish*; check the Activity Log shows all of the above.
19. Print a test copy of the yearbook double-sided.

Sign-off: name, role, date, result (accepted / accepted with notes / not accepted).

## 5. Reporting bugs

Use GitHub Issues → **Bug report** template (`.github/ISSUE_TEMPLATE/bug_report.md`): what you did, what you expected, what happened, page link, device and browser, screenshot. Each bug gets a label (`bug`, `ui`, `security`, `data`) and a priority (P1 blocks use, P2 important, P3 minor). P1 bugs are fixed and released within 2 school days during the warranty period ([HANDOVER.md](HANDOVER.md)). A bug is closed only when a test covers it or the UAT step passes again.
