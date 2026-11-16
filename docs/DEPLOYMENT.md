# Deployment guide

How to put the portal online and release updates safely.

## 1. What you need

| Item | Recommendation | Who arranges it |
|---|---|---|
| Domain | e.g. `alumni.navs.edu.ph` (ask DepEd/Division ICT for a sub-domain) or a `.com`/`.ph` domain (~₱700–1,500/year) | School |
| Hosting | **Option A:** Railway (already configured: `nixpacks.toml`) with a MySQL service and a **persistent volume**. **Option B:** PHP 8.2+ shared hosting with MySQL and SSH (e.g. Hostinger). **Option C:** a small VPS (1 vCPU / 1–2 GB RAM) with Apache or Nginx | School + developer |
| SSL certificate | Free Let's Encrypt (automatic on Railway and most hosts) with auto-renewal | Host |
| Database | MySQL 8, `utf8mb4`, a dedicated user (not root) | Host |
| Storage | At least 5 GB, **persistent** (photos, PDFs, backups) | Host |
| Gemini API key | Google AI Studio, free tier | School account |

PHP extensions: pdo_mysql, mbstring, xml, ctype, json, bcmath, fileinfo, gd, zip, intl.

## 2. Environments

| Environment | Where | Database | Purpose |
|---|---|---|---|
| Local | Laragon on the developer's PC | `navs_alumni` | Building and testing |
| Staging | Optional: a second Railway service / sub-domain such as `staging.` | Copy of production with fake passwords | Trying a release before the school sees it |
| Production | The live domain | `navs_alumni` on the host | Real use |

Each environment has its own `.env` ([ENVIRONMENT.md](ENVIRONMENT.md)). Production must have `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `LOG_LEVEL=warning`.

## 3. First installation

### Option A: Railway
1. Create a project, add **MySQL**, then add the GitHub repository as a service.
2. **Add a volume** mounted at `/app/storage` (otherwise uploaded photos, PDFs and backups disappear on every redeploy). For `public/images/yearbook`, add a second volume at `/app/public/images/yearbook`.
3. Set the variables from `.env.example` (DB values from the MySQL service, `APP_KEY` from `php artisan key:generate --show`, `ADMIN_INITIAL_EMAIL` / `ADMIN_INITIAL_PASSWORD`).
4. Deploy. The start command in `nixpacks.toml` migrates, creates the first admin only if none exists, caches config/routes/views, links storage, secures yearbook files and starts the server.
5. Add a **cron service** (or Railway cron) running `php artisan schedule:run` every minute.
6. Point the domain (CNAME) to Railway and wait for the certificate.

### Option B/C: shared hosting or VPS
```bash
git clone https://github.com/lord2703/navs-alumni.git && cd navs-alumni
composer install --no-dev --optimize-autoloader --classmap-authoritative
cp .env.example .env && nano .env          # production values
php artisan key:generate
php artisan migrate --force && php artisan db:seed --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
chmod -R 775 storage bootstrap/cache       # owned by the web server user
```
- Set the web root (document root) to the **`public/`** folder only.
- Cron: `* * * * * cd /path/to/navs-alumni && php artisan schedule:run >> /dev/null 2>&1`
- Apache: `public/.htaccess` already handles routing, compression, caching and blocks dotfiles. Nginx: use Laravel's standard server block and `try_files $uri $uri/ /index.php?$query_string;`.

## 4. Server and firewall

- Open only ports **80/443** (and 22 for SSH, limited to known IPs or key-only login). MySQL (3306) must **not** be reachable from the internet.
- Turn on automatic OS security updates (VPS).
- Upload limit: `upload_max_filesize = 50M`, `post_max_size = 55M`, `memory_limit = 512M`, `max_execution_time = 300` (yearbook PDFs are large).

## 5. Releasing an update

1. On `main`, all tests pass: `php artisan test` and `npm run test:e2e` against a copy of the database.
2. Run `composer audit`.
3. Make a fresh backup: `php artisan backup:run && php artisan backup:verify`.
4. `php artisan down --render="errors::503"` (shows the maintenance page).
5. `git pull`, `composer install --no-dev --optimize-autoloader`, `php artisan migrations:rename-legacy`, `php artisan migrate --force`, `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
6. `php artisan up`, then sign in as admin and as a test alumnus and open a yearbook.

On Railway, steps 4–6 happen automatically on deploy; do steps 1–3 first.

## 6. Rollback plan

If something is wrong after a release:
1. `php artisan down`.
2. Go back to the previous version: `git checkout <previous tag or commit>` (Railway: **Redeploy** the previous deployment).
3. If the release ran migrations that broke data: `php artisan migrate:rollback --step=1` (each migration has a `down()`), or restore the backup made in step 3 above ([OPERATIONS.md §2.4](OPERATIONS.md)).
4. `composer install --no-dev`, clear and re-cache (`php artisan optimize:clear && php artisan config:cache`), `php artisan up`.
5. Write down what happened and fix it on local/staging first.

Tag every release (`git tag v1.1.0 && git push --tags`) so there is always a known good version to return to.
