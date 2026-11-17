# Security testing

How the system is tested against attacks, and how to repeat it. Test only local or staging copies with masked data, never production, and only with the school's written permission (Cybercrime Prevention Act, RA 10175).

## 1. Automated (every change)
`php artisan test` runs the attack tests in `tests/Feature/SecurityTest.php` and `tests/Feature/SecurityAttackTest.php`:

| Area | What is attacked |
|---|---|
| Access control | Guests, alumni and editors opening admin pages and JSON endpoints; other batches' yearbooks; other people's chat files; editors publishing or granting themselves admin |
| Authentication | Skipping the two-step code, wrong/replayed codes, recovery codes, brute force on one account, password spraying across accounts from one address, account enumeration on register, deactivated accounts, case tricks in emails |
| Sessions | Other sessions ended after a password change; signed-in pages not cached (`no-store`) |
| Injection / XSS | Script and attribute payloads in names, titles, search; spreadsheet formula injection in exports |
| Uploads | `.php` files, PHP hidden in a `.jpg`, SVG with script, oversized files, 9000-px image bombs, double extensions, zip-bomb spreadsheets, GPS data in photos |
| Business logic | Mass assignment of role/status/permission, changing locked profile fields, publishing without permission |

GitHub Actions (`.github/workflows/tests.yml`) runs these plus `composer audit`, `php artisan security:scan-secrets` and `php artisan security:check-public` on every push. Turn on branch protection so failing code cannot be merged.

The browser suite (`npm run test:e2e`) also checks every page for content-security-policy violations.

## 2. OWASP ZAP baseline scan (before go-live and after major changes)
On a staging copy (masked data, `APP_DEBUG=false`), with Docker:
```bash
docker run --rm -v "%cd%:/zap/wrk" -t ghcr.io/zaproxy/zaproxy:stable \
  zap-baseline.py -t https://staging.your-domain -r zap-report.html
```
For an authenticated scan, add the session cookie of a test admin with `-z "-config replacer.full_list(0).matchtype=REQ_HEADER -config replacer.full_list(0).matchstr=Cookie -config replacer.full_list(0).replacement='laravel_session=…'"`. Review each alert: fix it, or record it below as a false positive with the reason.

| Date | Target | High | Medium | Notes / false positives |
|---|---|---|---|---|
| | | | | |

Expected, accepted findings: CSP contains `'unsafe-inline'` for scripts and styles (inline handlers; see [SECURITY_ASVS.md](SECURITY_ASVS.md)).

## 3. Manual testing with Burp Suite Community (key features)
Use two alumni (User A, User B), one editor and one admin on staging. Intercept and change requests:
1. Yearbook view/download: change the yearbook ID to another batch's → 403.
2. Chat attachment: open User B's attachment URL as User A → 403.
3. Profile update: add `role=admin`, `strand=…`, `email=…` → ignored.
4. Editor: replay an admin's `PATCH /yearbook/{id}/status` or `PUT /staff/{id}` → refused.
5. Two-step: after the password step, request `/dashboard` directly → back to sign-in.
6. Upload: rename a `.php` file to `.jpg`; change the `Content-Type` header → rejected.
7. Remove the CSRF token from any form → 419.
8. Change the `Host` header on production-like staging (`APP_ENV=production`) → request refused, links still use `APP_URL`.
Record results in the table in §2.

## 4. External checks once the site is live
- **securityheaders.com** on the home page: expect A (CSP with unsafe-inline keeps it from A+).
- **SSL Labs** (ssllabs.com/ssltest): expect A; TLS 1.2+ only.
- Port scan from outside (e.g. `nmap -Pn your-domain`): only 80/443 (and SSH if limited).
- `https://your-domain/.env`, `/.git/config`, `/storage/logs/laravel.log`, `/composer.json` → 403/404.
- `php artisan security:check-public` on the server after every deployment.

## 5. When to retest
After fixing any vulnerability (add a test for it), after major features, after framework/dependency upgrades (`composer update`), and at least once a year. A professional penetration test is recommended before the school relies on the system for large numbers of alumni, because it holds minors' data.
