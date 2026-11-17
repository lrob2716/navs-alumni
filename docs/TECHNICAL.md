# Technical documentation

For developers who maintain the Digital Archive & NAVS Alumni Communication System.

## 1. Stack and why

| Part | Choice | Reason |
|---|---|---|
| Language / framework | PHP 8.2+, **Laravel 12** | Runs on common Philippine shared hosting and on Laragon for local work; built-in auth, validation, migrations, queues, scheduler |
| Database | **MySQL 8** (`utf8mb4`) | Available everywhere; full support for ñ, accents and emoji |
| Pages | **Blade** templates, plain CSS and JavaScript, **Turbo** (admin) | No build step; fast page changes in the admin portal |
| PDF | **DomPDF** (barryvdh/laravel-dompdf) | Yearbooks, events albums and reports as print-ready PDFs |
| Spreadsheets | **PhpSpreadsheet** | Alumni import (.xlsx/.xls/.csv) and Excel export |
| PDF on phones | **PDF.js** 3.11 (cdnjs) | Phones cannot show a PDF inside a page |
| AI | **Google Gemini** API (`app/Services/GeminiClient.php`) | Free tier; main model + fallback model |
| Tests | PHPUnit (SQLite in memory), Puppeteer + axe-core | Fast, safe tests plus real-browser, accessibility and speed checks |

Architecture: a single Laravel application (monolith) that serves HTML pages, plus a few JSON endpoints used by its own JavaScript (chat, yearbook editor). There is no public API.

## 2. Folder structure

```
app/
  Console/Commands/     backup:run, backup:verify, privacy:prune, yearbooks:secure, migrations:rename-legacy, data:mask
  Http/Controllers/     one controller per module (Alumni, Yearbook, YearbookGenerator, Chat, Staff, …)
    Alumnus/            the alumni portal
  Http/Middleware/      RoleMiddleware (roles + account status), SecurityHeaders, LogSlowRequests
  Models/               Eloquent models (User, Alumni, Yearbook, AuditLog, …)
  Services/             GeminiClient, YearbookBuilder (PDF), YearbookNotifier (chat notices)
  Support/              AlumniImport, YearbookPhotos, YearbookText
database/migrations/    the schema, in order (YYYY_MM_DD_HHMMSS names, as `php artisan make:migration` creates)
resources/views/
  admin/                admin portal pages (+ partials/, reports/)
  alumnus/              alumni portal pages
  layouts/              admin.blade.php, alumnus.blade.php
  errors/               friendly 403/404/419/429/500/503 pages
  legal/                privacy notice, terms of use
public/css, public/js   styles and scripts per page (cache-busted with ?v=filemtime)
public/fonts/yearbook   37 OFL fonts for the yearbook
tests/Unit, tests/Feature, tests/e2e
docs/                   this documentation
```

Coding standards: PSR-12 for PHP (`./vendor/bin/pint` formats it), Laravel naming (controllers `SomethingController`, routes named `module.action`), plain-language comments that say *why*, route names instead of hard-coded URLs, every user-visible message written for a non-technical reader. See [CONTRIBUTING.md](../CONTRIBUTING.md).

## 3. Roles and permissions

| Role | `users.role` | Can |
|---|---|---|
| Administrator | `admin` | Everything |
| Yearbook Editor | `editor` | Dashboard, yearbook editor and library, events, announcements, AI assistant, own settings. Publish / unpublish / delete **only** when `users.can_publish = 1` |
| Alumnus | `alumnus` | Alumni portal for their own batch |

Account status (`users.status`): `active`, `pending` (registered, waiting for approval), `rejected`, `inactive` (deactivated). Anything but `active` cannot sign in; `RoleMiddleware` also signs out an account that changes status mid-session.

Enforcement:
- Routes: `role:admin,editor` for the staff portal, nested `role:admin` group for admin-only pages (`routes/web.php`).
- Publishing: `Controller::requirePublishPermission()` → `User::canPublish()` in every publish/unpublish/delete action. Announcements by editors without permission are kept as drafts.
- Records: alumni may open only `Yearbook::visibleTo($alumni)`: published, same batch, and whole-batch or own-strand edition.

## 4. Database (ERD)

```mermaid
erDiagram
    users ||--o| alumni : "has record"
    users ||--o{ admin_ai_messages : "chats with AI"
    users ||--o{ audit_logs : "performed"
    users ||--o{ messages : "sent"
    alumni ||--o| alumnus_profiles : "profile"
    alumni ||--o| conversations : "support chat"
    alumni ||--o{ yearbook_requests : "requests"
    conversations ||--o{ messages : contains
    yearbook_events ||--o{ yearbook_event_photos : pictures
    strands ||--o{ sections : "has (by code)"

    users { bigint id PK
        string email UK
        string role "admin|editor|alumnus"
        string status "active|pending|rejected|inactive"
        bool can_publish
        timestamp privacy_consent_at
        timestamp last_login_at }
    alumni { bigint id PK
        bigint user_id FK
        string email UK
        string strand
        int year_graduated
        string section }
    yearbooks { bigint id PK
        int batch_year
        string strand "null = whole batch"
        string status "published|unpublished"
        string file_path "private disk"
        int downloads }
    messages { bigint id PK
        bigint conversation_id FK
        string sender_role "admin|alumnus"
        string sender_type "ai|system|null=person"
        string attachment_path "private disk"
        bool is_read }
    yearbook_events { bigint id PK
        int batch_year
        string category
        string status "draft|published" }
    audit_logs { bigint id PK
        bigint user_id FK
        string action "group.verb"
        string entity_type
        bigint entity_id
        json details
        string ip }
```

Yearbook content tables (`yearbook_contents`, `yearbook_sections`, `yearbook_advisers`, `yearbook_programmes`, `yearbook_staffs`, `yearbook_staff_pages`, `yearbook_verses`) are keyed by `batch_year` and hold the editor's drafts; `settings` is a key/value table (school contact, DPO, per-admin AI preference).

Indexes: unique `users.email`, `alumni.email`, `strands.code`; `yearbooks.status`; `audit_logs.action`, `audit_logs.created_at`, `(entity_type, entity_id)`; foreign keys as drawn. Multi-step writes (registration, import, strand rename, alumni edit) run in `DB::transaction`.

## 5. Data flow (DFD level 1)

```mermaid
flowchart LR
    A([Alumnus]) -- register / sign in --> P1[1 Accounts & approval]
    P1 -- pending accounts --> AD([Administrator])
    AD -- approve / reject --> P1
    ED([Yearbook editor]) -- photos, text, fonts --> P2[2 Yearbook editor]
    P2 -- draft content --> D1[(yearbook_* tables)]
    P2 -- preview / publish --> P3[3 PDF builder]
    P3 -- PDF --> D2[(private storage)]
    P3 -- notices --> P4[4 Support chat]
    A -- questions, photos --> P4
    P4 -- first name, strand, batch, message --> G([Google Gemini])
    G -- reply --> P4
    P4 --> D3[(conversations, messages)]
    A -- view / download --> P5[5 Yearbook access check]
    D2 --> P5
    AD -- import Excel / export / report --> P6[6 Alumni records]
    P6 --> D4[(alumni, users)]
    P1 & P3 & P6 -- sensitive actions --> D5[(audit_logs)]
```

## 6. Use cases

```mermaid
flowchart TB
    subgraph Alumnus
      U1(Register and give privacy consent)
      U2(Open / download batch yearbook and events album)
      U3(Ask a question or request a yearbook in chat)
      U4(Edit profile, change password)
    end
    subgraph Editor
      E1(Build yearbook pages)
      E2(Preview and print the book)
      E3(Record events with photos and captions)
      E4(Write announcements)
      E5(Publish, if allowed)
    end
    subgraph Administrator
      A1(Approve or reject new accounts)
      A2(Manage alumni records, import/export, directory report)
      A3(Answer support chats)
      A4(Publish / unpublish / delete content)
      A5(Manage staff and permissions)
      A6(Review the activity log)
      A7(Set school contact and DPO)
    end
```

## 7. Key flows

### Registration and approval
```mermaid
flowchart TD
    R[Register form + consent] --> V{Email already on the<br/>school's alumni records?}
    V -- yes --> S[Account active, signed in,<br/>strand/year from school record]
    V -- no --> P[Account pending] --> Q[Admin: Pending Requests → New accounts]
    Q -- approve --> W[Active + welcome message in chat]
    Q -- reject --> X[Told at sign-in; can still be approved later]
```

### Publishing a yearbook
```mermaid
flowchart TD
    E[Editor saves pages: drafts only] --> PV[Preview Book: PDF streamed, nothing saved]
    PV --> C{canPublish?}
    C -- no --> D[Draft only: an admin publishes]
    C -- yes --> G[Generate PDF → private disk<br/>status = published, audit log]
    G --> N[After the response: pending requests approved,<br/>batch or strand messaged in chat]
    G --> U[Admin can Unpublish later: hidden, file kept]
```

### Support chat
Each message is tagged: `sender_role` = who's side (`alumnus`/`admin`), `sender_type` = `ai`, `system` (automatic notice) or `null` (a person typed it). The AI answers unless a real admin replied in the last 15 minutes. Opening the chat marks the school's messages read. Asking about the yearbook files a request only when no yearbook is available yet.

## 8. Security design

- **Authentication:** optional TOTP two-step sign-in for staff; sign-ins, failures and lockouts logged with an admin alert; per-address limit against password spraying; register does not reveal existing emails; password changes end other sessions; passwords 12–128 characters (breached ones refused in production), stored with bcrypt; login lock after 5 failed tries (60 s); registration throttled; sessions regenerated on login; case-insensitive emails stored lowercase.
- **Authorization:** see §3. Every record access checks ownership (yearbook visibility, chat attachment owner).
- **Files:** yearbook PDFs and chat attachments on the private disk, served only through controllers; `yearbooks:secure` moves legacy public files. Uploads validated by type and size; photos re-encoded and resized (`YearbookPhotos::optimise`).
- **Headers:** `SecurityHeaders` middleware: CSP (self + cdnjs/jsDelivr for PDF.js), `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, HSTS on HTTPS.
- **Input/output:** Laravel validation on every form; Blade escaping; Eloquent parameter binding; CSRF tokens on every form and AJAX call.
- **Secrets:** only in `.env`; Gemini key used server-side only.
- **Audit:** `AuditLog::record()` on publishing, deleting, approvals, password resets, imports/exports, permission and settings changes.
- **Privacy:** minimal data to Gemini; retention clean-up; consent recorded; see [PRIVACY_COMPLIANCE.md](PRIVACY_COMPLIANCE.md).

## 9. Performance

- Server-side pagination (alumni list 25/page, activity log 30/page); eager loading on lists; indexes as above.
- Batch chat notices are written **after the response** (`dispatch(...)->afterResponse()`), so publishing returns fast without a queue worker.
- Static files cache-busted with `?v=filemtime`, compressed and cached by `.htaccess`; production runs `config:cache`, `route:cache`, `view:cache` and an optimised autoloader.
- Monitoring: slow requests (≥ `LOG_SLOW_REQUESTS_MS`) and, when enabled, slow queries are written to the daily log. Latest measurements: [TESTING.md](TESTING.md).

## 10. Scheduled jobs (`routes/console.php`)

| When | Job |
|---|---|
| Daily 01:30 | `backup:run`, then `backup:verify` |
| Sundays 02:30 | `privacy:prune` |

The server must run `php artisan schedule:run` every minute ([DEPLOYMENT.md](DEPLOYMENT.md)).
