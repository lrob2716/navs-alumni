# OWASP ASVS review (Level 1)

Review of the application against the OWASP Application Security Verification Standard (version 4.0.3), **Level 1** (the baseline for all web applications), done November 16, 2026. "Met" items are backed by code and, where noted, automated tests (`tests/Feature/SecurityTest.php`, `GovernanceTest.php`).

| Chapter | Requirement (summary) | Status | How |
|---|---|---|---|
| V2 Authentication | Passwords at least 12 characters, up to 128, any characters, no composition rules (2.1.1–2.1.9) | **Met** (fixed in this review; was 8) | `Password::defaults()` in `AppServiceProvider`, used by registration and both password-change forms |
| | Breached passwords refused (2.1.7) | **Met in production** | `CHECK_BREACHED_PASSWORDS=true` → Have I Been Pwned range API (k-anonymity) |
| | Password strength shown; paste allowed (2.1.8, 2.1.11) | Met | Strength meter on register; no paste blocking |
| | Brute-force protection (2.2.1) | Met | 5 failures → 60 s lock per email+IP; registration throttled |
| | Credentials never shown in plain text, stored with bcrypt (2.4) | Met | `hashed` cast, `BCRYPT_ROUNDS=12` |
| | Secure recovery without hints/questions (2.5) | Met | Admin issues a random temporary password, shown once, logged; identity check required (Admin guide) |
| | Multi-factor authentication available (2.8, Level 2) | **Met** | TOTP two-step sign-in for staff (`TwoFactorController`, RFC 6238, replay protection, rate-limited, recovery codes, encrypted secrets) |
| | Other sessions ended on password change (3.3.3) | **Met** | `User::signOutOtherSessions()` |
| | Generic sign-in errors | Met | "Invalid email or password"; status messages only after a correct password |
| V3 Session management | New session id on sign-in, invalidated on sign-out (3.2, 3.3) | Met | `session()->regenerate()` / `invalidate()` |
| | Cookies `Secure`, `HttpOnly`, `SameSite` (3.4) | Met in production | `SESSION_SECURE_COOKIE=true`, Laravel HttpOnly default, `SameSite=lax` |
| | Idle timeout | Met | 120 minutes |
| | Deactivated users lose access at once | Met | `RoleMiddleware` signs them out on the next request (test) |
| V4 Access control | Server-side enforcement, deny by default, least privilege (4.1) | Met | Route groups `role:admin,editor` / `role:admin`; `requirePublishPermission()` (tests) |
| | Record-level checks / no IDOR (4.2.1) | Met | `Yearbook::isVisibleTo()`, chat attachment owner check (tests) |
| | CSRF protection (4.2.2) | Met | Laravel CSRF on all forms and AJAX |
| | Admin interfaces protected | Met | Admin pages need the admin role |
| V5 Validation & output | Input validated server-side (5.1) | Met | Laravel validation on every controller |
| | Output escaped / XSS (5.3) | Met | Blade escaping; JS uses `textContent`/`escHtml` |
| | SQL injection (5.3.4) | Met | Eloquent/bindings; no raw user input in SQL |
| | No dangerous deserialisation / eval | Met | None used |
| V7 Errors & logging | No stack traces to users (7.4) | Met in production | `APP_DEBUG=false`, custom error pages |
| | Security events logged without secrets (7.1) | Met | Activity Log; passwords never logged |
| V8 Data protection | Sensitive data not cached by browsers; minimal data to third parties | Met | `Cache-Control: no-store` on every signed-in page and private file; minimal AI prompts (`DATA_GOVERNANCE.md §4`); photo EXIF/GPS removed on upload |
| V9 Communications | TLS for all traffic, HSTS (9.1) | **At deployment** | HTTPS host, `URL::forceScheme('https')`, HSTS header on HTTPS |
| V10 Malicious code | No backdoors; dependencies from trusted sources | Met | Composer/npm lock files; `composer audit` clean |
| V12 Files | Upload size/type limits, stored outside web root, served with `nosniff` (12.1–12.5) | Met | Validation rules incl. 8000-px dimension limit; private disk for PDFs and chat files; non-images download instead of opening; `X-Content-Type-Options`; zip-bomb check on spreadsheet imports |
| V7 Logging | Authentication events logged (7.2) | **Met** | Sign-ins, failures, lockouts, two-step failures, password changes in the Activity Log; admin alert on bursts |
| V13 API | JSON endpoints authenticated, CSRF-protected, rate-limited | Met | Same session auth; `throttle:ai` |
| V14 Configuration | Security headers (CSP, X-Frame-Options, Referrer-Policy) (14.4) | Met | `SecurityHeaders` middleware (test) |
| | Debug off, components up to date (14.1, 14.2) | Met | `.env` production values; dependency updates Nov 2026 |

## Open items
- **TLS/HSTS** depend on the production host (see [DEPLOYMENT.md §4](DEPLOYMENT.md)).
- **CSP allows `'unsafe-inline'`** because many pages use inline handlers; moving them to script files would allow a stricter policy (Level 2 improvement).
- A **professional penetration test** is Level 2/3 and is planned in `security-audit-checklist.md`.
