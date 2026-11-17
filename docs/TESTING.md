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
| Browser compatibility | Chrome and Microsoft Edge (automated, every page); Firefox and Safari on iPhone (manual pass with the UAT script; not installed on the development PC) | `E2E_CHROME=…msedge.exe npm run test:e2e`; manual | Before go-live |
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
| PHPUnit | **71 tests, 375 assertions, all passed** (5 unit, 66 feature incl. 14 attack tests and 13 action tests) |
| Browser: pages checked | **54** (5 guest, 12 admin, 5 editor, 5 alumnus pages × desktop and phone) |
| Browser: script errors / CSP violations / phone overflow | **0 / 0 / 0** |
| Accessibility (axe WCAG 2.0/2.1/**2.2** A and AA, serious + critical) | **0** after fixes (contrast of muted text, badges, pills and approve/reject buttons; names for icon-only buttons; skip links; focus outlines; focused items kept clear of sticky bars) |
| Page load, Chrome (local server, busy PC) | median **0.65 s**, 90th percentile **0.93 s**, slowest **1.64 s**: all 54 under the 3 s target |
| Page load, **Microsoft Edge** | median **0.29 s**, slowest **1.98 s**; 0 errors, 0 CSP violations, 0 accessibility issues: all 54 passed |
| Page load, **low-end phone on slow mobile data** (Slow 4G ≈ 1.6 Mbps, 150 ms latency, CPU 4× slower) | content ready in a median **3.5 s**; **45 of 54** pages within the 6 s target; the 9 heaviest pages (yearbook editor, announcements, alumni list, home on phone) take 6.5–10 s. The test server does not compress files; production Apache compresses CSS/JS (≈ 70 % smaller), so real numbers are lower |
| Database queries per page | at most **17** (dashboard); no N+1 queries |
| Backup | 17.3 MB zip, 71 files, 31 tables, checksums verified |
| Restore test | users 8/8, alumni 4/4, yearbooks 1/1, messages 8/8, settings 9/9: all matched |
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
