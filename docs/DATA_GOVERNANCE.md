# Data governance

Who owns which data, how sensitive it is, where it is stored, and how it is protected outside production. Approved by the principal and the Data Protection Officer (DPO); reviewed every year.

## 1. Data ownership per module

The **owner** decides who may see and change the data and answers for its accuracy; the **custodian** runs it day to day.

| Module | Data | Owner | Custodian |
|---|---|---|---|
| Alumni records | `alumni`, `alumnus_profiles`, imports/exports | Principal (through the Alumni Office) | System administrator |
| Portal accounts | `users` (alumni and staff), approvals, roles | Principal | System administrator |
| Yearbooks | `yearbook_*` drafts, yearbook PDFs, yearbook photos | Yearbook adviser | Yearbook editors |
| Event archive | `yearbook_events`, event photos, events albums | Yearbook adviser / School Activities coordinator | Editors |
| Announcements | `announcements` | Principal | Editors / administrators |
| Support chat | `conversations`, `messages`, attachments | DPO (personal data) | Administrators |
| AI assistant history | `admin_ai_messages` | Each staff member (own chat) | System administrator |
| Activity Log | `audit_logs` | DPO | System administrator (read-only) |
| Settings | `settings`, strands, sections | Principal | System administrator |
| Backups | `storage/app/backups`, off-site copies | DPO | System administrator |

## 2. Data classification

| Level | Meaning | Handling |
|---|---|---|
| **Public** | May be seen by anyone | No restriction |
| **Internal** | For signed-in users with a reason (batchmates, staff) | Sign-in required; role and batch checks |
| **Confidential** | Personal information; staff with a need only | Administrators only; logged; never sent to outside services except as listed in §4 |
| **Restricted** | Could cause serious harm if exposed (secrets, minors' consent records, backups) | Administrators/DPO only; encrypted where possible; never in tickets, chats or test copies |

| Data | Level |
|---|---|
| Titles and years of published yearbooks, names/dates of published events, school contact, privacy notice | Public |
| Published yearbook PDFs and events albums, graduates list (name, photo if allowed), announcements | Internal |
| Alumni records and profiles (email, birth date, address, mobile, parent/guardian, employment), chat messages and attachments, Activity Log, unpublished drafts, staff list | Confidential |
| Passwords (hashed), `APP_KEY`, database password, `GEMINI_API_KEY`, `BACKUP_PASSWORD`, guardian consent records of minors, backup files | Restricted |

New fields or tables must be given a level before release (see the review checklist in [CONTRIBUTING.md](../CONTRIBUTING.md)).

## 3. Master data and quality

- **Single source of truth:** a graduate is one `alumni` row (unique email); the portal account links to it. Strands and sections are master lists managed by administrators and referenced everywhere.
- **Quality checks:** form validation on every field; the spreadsheet import checks each row (name, email format, strand, year, duplicates) and shows problems before saving; emails stored lowercase and trimmed; registrations from unknown emails are reviewed by an administrator.

## 4. Data residency and cross-border transfer

| Data | Where it is stored or processed | Decision |
|---|---|---|
| Database, files, daily backups | The chosen host. **Use a Philippine or Singapore (asia-southeast) region** (e.g. Railway `asia-southeast1`, or a Philippine host) | Keeps data in or near the country; latency stays low |
| Weekly off-site backup | The school's Google Drive (school account) | Under the school's own Google Workspace terms |
| Alumni chat messages for AI replies | Google Gemini (outside the Philippines) | Only first name, strand, batch and the message. **An administrator can switch it off** (Settings → School Contact → *AI in the alumni chat*); then nothing leaves the server |
| Staff AI assistant | Google Gemini | Counts and drafts only; no names or contact details are sent |
| PDF viewer on phones | Library downloaded from cdnjs/jsDelivr | No personal data is sent |
| Breached-password check (production) | Have I Been Pwned range API | Only the first 5 characters of a password hash |

The Data Privacy Act allows transfers abroad when the school stays accountable and the recipient protects the data. These transfers are listed in the privacy notice (§4–5) and the [Privacy Impact Assessment](PRIVACY_COMPLIANCE.md).

## 5. Data masking outside production

Test and staging copies must not contain real personal data.

```bash
mysqldump navs_alumni | mysql navs_alumni_staging
DB_DATABASE=navs_alumni_staging php artisan migrate --force
DB_DATABASE=navs_alumni_staging php artisan data:mask --keep=tester@example.test --password="Test-Password-2026"
```

`data:mask` replaces names, emails, addresses, birth dates, phone numbers, ID numbers, guardian names, chat text, AI chat text, request notes and log details with fake values, clears photo paths and sessions, and gives every account the test password. It refuses to run in production or on a protected database (`MASK_PROTECTED_DATABASES`, default `navs_alumni`). Upload folders are **shared** with the live system on the same server, so test copies never delete or replace files.

## 6. Retention

See [PRIVACY_COMPLIANCE.md §3](PRIVACY_COMPLIANCE.md) and the records schedule in [RECORDS_MANAGEMENT.md](RECORDS_MANAGEMENT.md).
