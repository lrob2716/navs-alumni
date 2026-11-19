# Digital Archive & NAVS Alumni Communication System

A web system for **Northern Antique Vocational School (NAVS), Culasi, Antique** that builds and preserves the school's yearbooks, keeps a yearly archive of school events, and lets graduates open their batch yearbook and talk with the school.

Built with Laravel 12 (PHP 8.2+), MySQL 8, Blade, Turbo and DomPDF. Google Gemini powers the optional AI assistant.

---

## What it does

| For | Features |
|---|---|
| **Alumni** | Register (instant if the school has your email, otherwise approved by an admin) · open and download your batch yearbook and events album · read school news · support chat with an AI assistant and the school · edit your profile · bottom navigation on phones |
| **Yearbook editors** | 3-pane yearbook editor (photos, text, fonts, crop/rotate/filters, drag-and-drop) · per-page preview · print-ready PDF with duplex layout · event archive with captions · announcements · AI writing help · publishing only when an admin allows it |
| **Administrators** | Everything editors do, plus: alumni records with import/export (Excel/CSV) and a printable directory · account approval and deactivation · yearbook requests · unpublish/publish yearbooks · staff and roles · activity (audit) log · school contact and privacy settings |

Security and privacy: role-based access on every route, private storage for yearbook PDFs and chat attachments, security headers, rate limiting, audit log, daily verified backups, data retention, and a privacy notice aligned with the Data Privacy Act of 2012 (RA 10173).

---

## Quick start (Windows + Laragon)

```bash
git clone https://github.com/lord2703/navs-alumni.git
cd navs-alumni
composer install
npm install                     # only needed for the browser tests
copy .env.example .env          # then edit DB_* and GEMINI_API_KEY
php artisan key:generate
php artisan migrate --seed      # creates the tables, strands and the first admin
php artisan storage:link
```

Open `http://localhost/navs-alumni/public/`. The seeder prints the first admin's email and password **once** (set `ADMIN_INITIAL_EMAIL` / `ADMIN_INITIAL_PASSWORD` in `.env` to choose them). Change the password after signing in.

Everything in `.env` is explained in [docs/ENVIRONMENT.md](docs/ENVIRONMENT.md).

---

## Everyday commands

| Command | What it does |
|---|---|
| `php artisan test` | Unit and feature tests (in-memory SQLite, safe to run any time) |
| `npm run test:e2e` | Browser tests: every page as guest/alumnus/editor/admin on desktop and phone, accessibility (axe) and page speed. Run against a **copy** of the database, see [docs/TESTING.md](docs/TESTING.md) |
| `php artisan backup:run` / `backup:verify` | Back up the database and all uploaded files; check a backup |
| `php artisan privacy:prune` | Delete chat messages and log entries past the retention period |
| `php artisan yearbooks:secure` | Move any yearbook PDF left in public storage to private storage |
| `php artisan migrations:rename-legacy` | Update old counter-style migration names (`…_000001_…`) in a database that ran them before they were renamed to real timestamps; run before `migrate` (done automatically on deploy) |
| `php artisan schedule:work` | Run scheduled jobs locally (daily backup, weekly retention clean-up) |
| `php artisan data:mask` | Replace personal data with fake values in a test/staging copy (refuses on production) |
| `php artisan sessions:revoke --all` | Sign everyone out immediately (incident response); `--user=email` for one person |
| `php artisan security:scan-secrets` | Look for API keys and passwords in the code and the whole Git history |
| `php artisan security:check-public` | Find unexpected scripts, backups or secrets under `public/` (web shells) |
| `php artisan security:file-integrity --record` | Fingerprint the code after deploying; without `--record` (daily) it reports changed, added or removed files |
| `php artisan deploy:check --http` | Production readiness report on the live server (settings, database, backups, accounts, HTTPS, hidden files) |
| `composer security` | All of the above checks plus `composer audit` |
| `composer audit` | Check PHP dependencies for known vulnerabilities |

---

## Documentation

| Document | For |
|---|---|
| [docs/USER_MANUAL.md](docs/USER_MANUAL.md) | Alumni: how to use the portal |
| [docs/ADMIN_GUIDE.md](docs/ADMIN_GUIDE.md) | Administrators and yearbook editors |
| [docs/TECHNICAL.md](docs/TECHNICAL.md) | Developers: architecture, database (ERD), data flow, key logic, security design |
| [docs/ENVIRONMENT.md](docs/ENVIRONMENT.md) | Every `.env` setting |
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) | Putting the system online, release and rollback |
| [docs/OPERATIONS.md](docs/OPERATIONS.md) | Backups and restore, monitoring, logs, updates, incidents |
| [docs/TESTING.md](docs/TESTING.md) | Test strategy, latest results, UAT script, bug reporting |
| [docs/PROJECT_PLAN.md](docs/PROJECT_PLAN.md) | Problem, stakeholders, requirements, scope, timeline, budget, sign-off |
| [docs/PRIVACY_COMPLIANCE.md](docs/PRIVACY_COMPLIANCE.md) | RA 10173: data inventory, retention, DPO, breach response, PIA |
| [docs/HANDOVER.md](docs/HANDOVER.md) | Handover to the school: ownership, credentials, costs, training, acceptance, support |
| [docs/THIRD_PARTY_LICENSES.md](docs/THIRD_PARTY_LICENSES.md) | Licence review of every dependency, font and library |
| [docs/SECURITY_POLICY.md](docs/SECURITY_POLICY.md) | Information security, acceptable use and access control policy |
| [docs/SECURITY_ASVS.md](docs/SECURITY_ASVS.md) | OWASP ASVS Level 1 review |
| [docs/SECURITY_TESTING.md](docs/SECURITY_TESTING.md) | Attack tests, OWASP ZAP, manual testing, external checks |
| [docs/DATA_GOVERNANCE.md](docs/DATA_GOVERNANCE.md) | Data ownership, classification, residency, cross-border transfer, test-data masking |
| [docs/CHILD_PROTECTION.md](docs/CHILD_PROTECTION.md) | Protecting minors' data and photos |
| [docs/RECORDS_MANAGEMENT.md](docs/RECORDS_MANAGEMENT.md) | Records schedule (RA 9470), DepEd and DICT compliance |
| [docs/TRAINING.md](docs/TRAINING.md) | Training plans for administrators, editors and alumni helpers |
| [CONTRIBUTING.md](CONTRIBUTING.md) | Branches, commit messages, code review, environments |

---

## Licence

The application code belongs to its authors and Northern Antique Vocational School under the terms in [docs/HANDOVER.md](docs/HANDOVER.md). Third-party components keep their own licences; see [docs/THIRD_PARTY_LICENSES.md](docs/THIRD_PARTY_LICENSES.md).
