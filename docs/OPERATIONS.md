# Operations: backups, monitoring and maintenance

## 0. Service targets

| Target | Value |
|---|---|
| Availability | **99.5 % per month** (about 3.5 hours of unplanned downtime), measured by the uptime monitor on `/up` |
| Planned maintenance | Announced at least **3 days ahead** with the maintenance notice; preferably Saturdays 7–10 PM; does not count against availability |
| Recovery time (RTO) | Back online within **1 day** after a serious failure |
| Recovery point (RPO) | At most **1 day** of data lost (daily backups) |
| Support response | See [HANDOVER.md §7](HANDOVER.md) |

### Announcing maintenance
1. Settings → School Contact → **Scheduled maintenance notice**: set start, end and a short message. A banner appears on every page (sign-in, home, alumni and admin portal) from 7 days before until the end.
2. Optionally also post an announcement.
3. At the start, `php artisan down --render="errors::503"`; afterwards `php artisan up` and clear the times.

## 1. Schedule at a glance

| How often | Task | How |
|---|---|---|
| Every day 01:30 | Backup + verification | Automatic (`backup:run`, `backup:verify`) |
| Every day | Look at Pending Requests and Messages | Admin |
| Every day 01:30 | Off-site copy of that backup | Automatic when `BACKUP_OFFSITE_DISK` is set (§2.3) |
| Every day 03:00 | Code fingerprint check | Automatic (`security:file-integrity`), alert in the bell |
| Every day 03:15 | Unexpected files in `public/` | Automatic in production (`security:check-public`), alert in the bell |
| Every week (Sun 02:30) | Retention clean-up | Automatic (`privacy:prune`) |
| Every Monday | Tests and vulnerability scan; Dependabot update proposals | Automatic (GitHub Actions) |
| Every month | Check logs for errors and slow pages; review the Activity Log | Admin / developer |
| Every month | `composer audit`; apply security patches | Developer (§4) |
| Every 3 months | **Restore test** (§2.5) | Developer |
| Every year | Review staff accounts, privacy notice and this document | Admin + DPO |

## 2. Backups

### 2.1 What is backed up
`php artisan backup:run` makes one zip in `storage/app/backups/navs-backup-YYYY-MM-DD_HHMMSS.zip` with:
- `database.sql`: every table (structure and data);
- `files/storage-public/`: alumni photos, yearbook photos;
- `files/storage-private/`: yearbook PDFs, chat attachments, yearbook working files;
- `files/public-images-yearbook/`: yearbook artwork;
- `manifest.json`: SHA-256 checksum of every file.

Backups older than `BACKUP_KEEP_DAYS` (30) are deleted automatically. With `BACKUP_PASSWORD` set, zips are AES-256 encrypted.

### 2.2 Checking a backup
`php artisan backup:verify` (newest) or `php artisan backup:verify navs-backup-….zip` re-reads every file and compares checksums, and checks that every table is in the SQL. It runs automatically after the nightly backup; failures are written to the daily log.

### 2.3 Off-site copy
A backup on the same server is lost if the server is. After every backup, `backup:run` copies the zip to the off-site disk named in `BACKUP_OFFSITE_DISK`, checks the copy is complete, and deletes off-site copies older than `BACKUP_OFFSITE_KEEP_DAYS` (90). A failed copy shows as **System problem** in the administrators' bell and in Activity Log → System & backups.

| Target | Settings |
|---|---|
| S3-compatible storage (Backblaze B2, Wasabi, Amazon S3) — recommended | `BACKUP_OFFSITE_DISK=offsite-s3`, `BACKUP_S3_KEY`, `BACKUP_S3_SECRET`, `BACKUP_S3_BUCKET`, `BACKUP_S3_REGION`, `BACKUP_S3_ENDPOINT`; once: `composer require league/flysystem-aws-s3-v3`. Use a key that can only write to that bucket, and turn on the bucket's object lock/versioning so the server cannot delete old copies |
| Network drive / NAS mounted on the server | `BACKUP_OFFSITE_DISK=offsite-folder`, `BACKUP_OFFSITE_PATH=/mnt/nas/navs` |

Always set `BACKUP_PASSWORD` first: backups leaving the server must be encrypted. `php artisan deploy:check` fails until both are set. If the host offers neither, download the newest zip once a week into the school's restricted Google Drive folder *NAVS Alumni Backups* (admin and DPO only) and keep the last 8.

### 2.4 Restore procedure
1. `php artisan down`.
2. Unzip the backup (with `BACKUP_PASSWORD` if set).
3. Database: create an empty database (`utf8mb4_unicode_ci`) or empty the old one, then `mysql -u USER -p navs_alumni < database.sql`.
4. Files: copy `files/storage-public/*` → `storage/app/public/`, `files/storage-private/*` → `storage/app/private/`, `files/public-images-yearbook/*` → `public/images/yearbook/`.
5. `php artisan storage:link && php artisan optimize:clear && php artisan config:cache`.
6. `php artisan up`. Sign in, open a yearbook and a chat to confirm.

### 2.5 Restore test (every 3 months)
Restore the newest backup into a **scratch** database (`navs_restore_test`) and compare row counts with the live database for `users`, `alumni`, `yearbooks`, `messages`, `settings`; then drop the scratch database. Last done: **November 19, 2026** on a copy of the data — an encrypted backup (71 files, 31 tables) was copied off-site, decrypted, restored into an empty database: every table matched and every file checksum was correct (see [TESTING.md](TESTING.md)). Repeat it on the live server after go-live.

### 2.6 Disaster recovery
| Situation | Action | Target time |
|---|---|---|
| Server or host lost | New host ([DEPLOYMENT.md](DEPLOYMENT.md)), restore the newest off-site backup | Back online within 1 day; at most 1 week of data lost (1 day if the server's own backups survive) |
| Data deleted by mistake | Restore that table/file from the newest backup into a scratch DB and copy back | Same day |
| Account misused | Deactivate it (Staff / Alumni page), reset passwords, review the Activity Log, follow §5 if personal data was exposed | Immediately |

## 3. Monitoring

| What | Where |
|---|---|
| Errors | `storage/logs/laravel-YYYY-MM-DD.log` (kept 14 days). Search for `ERROR` |
| Slow pages | Same log: `Slow request: … took N ms (Q queries)` (threshold `LOG_SLOW_REQUESTS_MS`) |
| Slow queries (testing) | Set `LOG_SLOW_QUERIES_MS=300`, look for `Slow query` |
| Backups | `Backup created` / `Backup verified` / `Backup verification failed` lines |
| Health check | `GET /up` returns 200 when the app runs. Point a free uptime monitor (e.g. UptimeRobot) at `https://your-domain/up` for e-mail alerts |
| Sensitive actions | Admin → **Activity Log** |
| Sign-ins | Activity Log → **Sign-ins** (successful, failed, lockouts, two-step failures). Administrators see a red alert in the bell after 10 failed sign-ins or any lockout within an hour |
| Code tampering | `security:file-integrity` compares every code file with the fingerprints recorded at deployment; changes show as **System problem** in the bell |
| Production settings | `php artisan deploy:check` (add `--http` to test the live site from outside): debug off, HTTPS, secure cookies, database user, backups, test accounts, two-step sign-in for admins, hidden files |

## 4. Updates and security patches

```bash
composer audit            # known vulnerabilities in PHP packages
npm audit                 # test tools (never deployed)
composer update           # within the version limits in composer.json (locked to PHP 8.2 so the server can install it)
php artisan test && npm run test:e2e
```
Dependabot (`.github/dependabot.yml`) proposes updates as pull requests every week; GitHub Actions runs the tests and audits on each one and every Monday.
Release as in [DEPLOYMENT.md §6](DEPLOYMENT.md). Patch releases (security fixes) should go out within a week; major upgrades (e.g. Laravel 13) are planned separately.

Status on November 19, 2026: `composer audit` and `npm audit` both report **no** vulnerabilities (Laravel 12.73, Symfony 7.4, Guzzle 7.16, DomPDF 3.1.6; Puppeteer 25.16 for the browser tests). `composer.json` pins the platform to PHP 8.2 (`config.platform.php`), so `composer update` never picks a package the PHP 8.2 server cannot run.

## 5a. Rotating secrets and ending sessions

| Secret | How to rotate | Side effects |
|---|---|---|
| **Everyone's sessions** | `php artisan sessions:revoke --all` (one person: `--user=email`) | Everyone signs in again |
| **Gemini API key** | Google AI Studio → create a new key → put it in `.env` (`GEMINI_API_KEY`) → `php artisan config:cache` → delete the old key | None |
| **Database password** | Change it at the host / `ALTER USER … IDENTIFIED BY …` → update `DB_PASSWORD` → `php artisan config:cache` | Brief errors until both match |
| **Backup password** | Set a new `BACKUP_PASSWORD`; keep the old one in the password manager until old backups expire (30 days) | Older backups need the old password |
| **`APP_KEY`** | Put the current key in `APP_PREVIOUS_KEYS`, then `php artisan key:generate --force` → `php artisan config:cache`. Laravel still decrypts old values with the previous key. After a week, ask staff with two-step sign-in to turn it off and on again (Settings), then remove `APP_PREVIOUS_KEYS` | All sessions end; never rotate without `APP_PREVIOUS_KEYS`, or two-step secrets become unreadable |
| **Staff passwords** | Staff & Roles → reset; or `sessions:revoke --user=` | — |

Record every rotation in the DPO's incident register.

## 5. Incident and personal-data breach response

1. **Contain:** deactivate affected accounts, `php artisan sessions:revoke --all`, `php artisan down` if needed, rotate exposed secrets (§5a), run `php artisan security:check-public` and `php artisan security:scan-secrets`.
2. **Assess:** Activity Log, daily logs; what data, how many people.
3. **Notify:** if personal data was exposed, the DPO notifies the National Privacy Commission and the affected alumni **within 72 hours** (see [PRIVACY_COMPLIANCE.md §6](PRIVACY_COMPLIANCE.md)).
4. **Recover:** fix, restore from backup if needed, test.
5. **Learn:** write a short report and update this document.
