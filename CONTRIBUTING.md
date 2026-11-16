# Working on the code

## Branches
- `main` is always releasable and is what production runs.
- Work on a short-lived branch: `feature/alumni-import`, `fix/chat-badge`, `docs/admin-guide`.
- Merge into `main` through a pull request after the checks below. Tag releases: `v1.2.0`.

## Commit messages
One line, imperative, ≤ 72 characters, with a type prefix; add a body when the *why* is not obvious.

```
feat: import alumni from Excel with a row-by-row preview
fix: clear the alumni chat badge when the chat is opened
docs: add the restore procedure
refactor | test | style | chore | security: …
```

Avoid messages like "initial commit" or "update" for real changes; they make it impossible to find when something changed.

## Before merging (self-review checklist)
- [ ] `php artisan test` passes; new behaviour has a test
- [ ] Pages you touched work on a phone (390 px wide) and on desktop
- [ ] Every route and record you added checks the role and ownership
- [ ] User-facing text is plain language; no stack traces or technical words
- [ ] No secrets, `.env`, uploads or `node_modules` in the commit
- [ ] Sensitive actions call `AuditLog::record()`
- [ ] `./vendor/bin/pint` (code style) and `composer audit` are clean
- [ ] Docs updated when behaviour changed

## Environments
Local (Laragon), optional staging, production: see [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md). Never test against the production database; use a copy.

## Code style
PSR-12 (Laravel Pint). Route names instead of hard-coded URLs. Comments explain *why*. CSS and JS files are per page under `public/`, linked with `?v={{ filemtime(...) }}` so browsers pick up changes.
