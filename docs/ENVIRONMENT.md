# Environment settings (`.env`)

Copy `.env.example` to `.env` and adjust. `.env` holds secrets and is **never committed** (it is in `.gitignore`). After changing `.env` on a server where config is cached, run `php artisan config:cache` again.

## Application

| Key | Local | Production | Notes |
|---|---|---|---|
| `APP_NAME` | `"NAVS Alumni"` | same | Shown in browser titles and logs |
| `APP_ENV` | `local` | `production` | `production` forces HTTPS links |
| `APP_KEY` | generated | generated | `php artisan key:generate`. Keep it secret and **keep the same key** when moving servers (it encrypts sessions) |
| `APP_DEBUG` | `true` | **`false`** | `true` shows stack traces; never in production |
| `APP_URL` | `http://localhost/navs-alumni/public` | `https://your-domain` | Used for links in messages and PDFs |
| `APP_TIMEZONE` | `Asia/Manila` | `Asia/Manila` | All dates are shown in Philippine time |

## First administrator (seeder)

| Key | Notes |
|---|---|
| `ADMIN_INITIAL_EMAIL` | Email of the first admin, created only if **no** admin exists yet (default `admin@gmail.com`) |
| `ADMIN_INITIAL_PASSWORD` | Its password. If empty, a random one is printed once by `php artisan db:seed`. Remove it from `.env` after the first sign-in |

## Database

| Key | Value |
|---|---|
| `DB_CONNECTION` | `mysql` |
| `DB_HOST`, `DB_PORT` | `127.0.0.1`, `3306` (or the host's values) |
| `DB_DATABASE` | `navs_alumni` |
| `DB_USERNAME`, `DB_PASSWORD` | A dedicated user with rights on this database only (not `root`) in production |
| `DB_CHARSET`, `DB_COLLATION` | `utf8mb4`, `utf8mb4_unicode_ci` (supports ñ, accents and emoji) |

## Sessions and security

| Key | Local | Production |
|---|---|---|
| `SESSION_DRIVER` | `database` | `database` |
| `SESSION_LIFETIME` | `120` | `120` (minutes of inactivity) |
| `SESSION_ENCRYPT` | unset (off) | unset: **on** automatically in production |
| `SESSION_SECURE_COOKIE` | unset (off) | unset: **on** automatically in production (cookie only over HTTPS) |
| `FORCE_HTTPS` | — | `true` (default): plain HTTP is redirected to the HTTPS `APP_URL`. Set `false` only if the host already redirects |
| `SESSION_SAME_SITE` | `lax` | `lax` |
| `BCRYPT_ROUNDS` | `12` | `12` |
| `CHECK_BREACHED_PASSWORDS` | `false` | `true` (refuse passwords found in data breaches; sends only a 5-character hash prefix to Have I Been Pwned) |

## Logs and performance monitoring

| Key | Default | Notes |
|---|---|---|
| `LOG_STACK` | `daily` | One file per day in `storage/logs/laravel-YYYY-MM-DD.log` |
| `LOG_DAILY_DAYS` | `14` | Older log files are deleted automatically |
| `LOG_LEVEL` | `debug` | Use `warning` in production |
| `LOG_SLOW_REQUESTS_MS` | `2000` | Requests slower than this are logged with their route and query count. `0` = off |
| `LOG_SLOW_QUERIES_MS` | `0` | While testing, e.g. `300` logs every query slower than 300 ms |

## AI (Google Gemini)

| Key | Notes |
|---|---|
| `GEMINI_API_KEY` | From Google AI Studio. **Secret.** Empty = the portal uses built-in offline replies |
| `GEMINI_MODEL` | Main model (default `gemini-3.8-flash`) |
| `GEMINI_FALLBACK_MODEL` | Used when the main model is busy or over quota (default `gemini-3.5-flash-lite`) |

Each person may send 20 AI messages per minute (`throttle:ai`). Only the alumnus's first name, strand and batch are sent with chat messages, never email, phone, address or ID numbers.

## Backups and retention

| Key | Default | Notes |
|---|---|---|
| `BACKUP_KEEP_DAYS` | `30` | Backups older than this are deleted after each new backup |
| `BACKUP_OFFSITE_DISK` | empty | `offsite-s3` or `offsite-folder`: copy every backup off the server ([OPERATIONS.md §2.3](OPERATIONS.md)) |
| `BACKUP_OFFSITE_KEEP_DAYS` | `90` | Off-site copies older than this are deleted |
| `BACKUP_OFFSITE_PATH` | empty | `offsite-folder`: mounted network drive / NAS path |
| `BACKUP_S3_KEY`, `BACKUP_S3_SECRET`, `BACKUP_S3_BUCKET`, `BACKUP_S3_REGION`, `BACKUP_S3_ENDPOINT` | empty | `offsite-s3`: S3, Backblaze B2 or Wasabi bucket (write-only key recommended) |
| `BACKUP_PASSWORD` | empty | When set, backup zips are AES-256 encrypted. Store the password in the school's password manager; without it a backup cannot be restored |
| `DATA_RETENTION_YEARS` | `5` | Chat messages and log entries older than this are deleted weekly |
| `MASK_PROTECTED_DATABASES` | `navs_alumni` | `data:mask` refuses to run on these database names (comma-separated). Add the production database name on every server |

## Other

| Key | Value | Notes |
|---|---|---|
| `QUEUE_CONNECTION` | `database` | Batch notifications run after the response, so no queue worker is required |
| `CACHE_STORE` | `database` | |
| `FILESYSTEM_DISK` | `local` | Yearbook PDFs and chat attachments use the private `local` disk; photos use the `public` disk |
| `MAIL_MAILER` | `log` | Email is not used; all notices go through the portal chat |
