# Deployment Guide

## Environments
- Local: developer machine, local PostgreSQL, local mail catcher if configured.
- Staging: production-like configuration and isolated data.
- Production: HTTPS behind a reverse proxy, managed/persistent PostgreSQL, durable storage, queue worker, scheduler, and log/metrics collection.

## Environment
Configure through environment variables. Never commit `.env`.
Required categories:
- APP name/environment/key/url
- database connection/host/port/database/user/password
- session/cache/queue drivers
- mail transport
- filesystem disk and object storage credentials if used
- logging/error reporting credentials
- trusted proxy/HTTPS configuration

Production baseline:
- `APP_ENV=production`
- `APP_DEBUG=false` so stack traces are never exposed to users; send errors to logs/error reporting instead.
- `APP_URL=https://...` and `SESSION_SECURE_COOKIE=true` (session cookies also default to secure when `APP_URL` is HTTPS).
- `APP_KEY` generated once and kept secret. Rotating it invalidates existing ticket QR tokens; coordinate re-issuance before rotating.
- `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database` (or equivalent managed services).
- `LOG_CHANNEL=stack`, `LOG_STACK=daily` (or `stderr` on container hosts), `LOG_LEVEL=warning` or `info`.
- `DB_TIMEZONE=UTC` and a least-privilege PostgreSQL role using TLS where the provider supports it (`DB_SSLMODE=require`).
- `TRUSTED_PROXIES` set to the comma-separated IPs/CIDRs of the reverse proxy that terminates TLS. Leave empty when there is no proxy; never use `*` on shared infrastructure.
- Production mail credentials and queue/error-reporting credentials kept only in the host secret manager.

Do not copy secrets into AI prompts or issue descriptions.

## Deployment prerequisites
- PHP 8.3 with the extensions used in CI (`pdo_pgsql`, `intl`, `gd`, `mbstring`, `zip`) and Composer 2.
- Node 22 only if frontend assets are built on the host; otherwise ship the CI build artifact.
- Web server document root pointed at `public/`, with persistent writable `storage/` and `bootstrap/cache/`.
- TLS terminated at the reverse proxy; configure `TRUSTED_PROXIES` when a proxy is present.

## Build and release
1. Deploy the reviewed release artifact/commit with `.env` already present and private.
2. Install production dependencies: `composer install --no-dev --optimize-autoloader --no-interaction`.
3. Build frontend assets from lockfiles: `npm ci` then `npm run build` (or ship the matching CI build artifact).
4. Cache framework metadata: `php artisan optimize` (includes `config:cache`, `events:cache`, `route:cache`, and `views:cache`). Rerun after changing `.env`.
5. Back up PostgreSQL and verify the backup before migrating. Review migration SQL and run `php artisan migrate --force`; never run destructive production commands without human approval.
6. Restart workers after deployment: `php artisan queue:restart`.
7. Provision the first platform administrator once if none exists: `php artisan eventra:create-admin {email}` (interactive password prompt).
8. Verify `/up` and run smoke checks: home, events listing, login/register pages, and an authenticated wallet/check-in flow on staging.

Use maintenance mode (`php artisan down` / `php artisan up`) if a release requires it; `/up` remains reachable during maintenance.

## Queue
Registration confirmation emails are queued (`App\Notifications\RegistrationConfirmed`) and use the `jobs`/`failed_jobs` tables. The notification retries up to 3 times with 60s and 300s backoff. The attendee ticket wallet remains the reliable fallback if mail delivery fails.

Run a supervised worker as a separate process, for example with Supervisor:
```ini
[program:eventra-queue]
command=php /var/www/eventra/artisan queue:work --sleep=3 --tries=3 --backoff=60 --max-time=3600
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/log/eventra/queue.log
stopwaitsecs=120
```
Keep `DB_QUEUE_RETRY_AFTER` (default 90s) greater than the worker timeout (default 60s). After every deploy, run `php artisan queue:restart` so workers load new code. Inspect failed jobs with `php artisan queue:failed`; retry a reviewed job with `php artisan queue:retry <id>`.

## Scheduler
Run the scheduler every minute from cron (preferred):
```cron
* * * * * cd /var/www/eventra && php artisan schedule:run >> /dev/null 2>&1
```
Alternatively run `php artisan schedule:work` under Supervisor. Verify tasks with `php artisan schedule:list`; configured tasks are:
- `queue:monitor default --max=1000` every 5 minutes (logs a warning via the `QueueBusy` event when the queue reaches the threshold);
- `queue:prune-failed --hours=168` daily (remove failed jobs older than 7 days);
- `queue:prune-batches --hours=48` daily (remove completed batches older than 48 hours).

## Monitoring and error reporting
- Point uptime monitoring at `GET /up` with `Accept: application/json`. It returns `200 {"status":"up"}` when the app boots and PostgreSQL and cache are reachable, and `500` otherwise.
- Ship application logs to the hosting log collector; keep `APP_DEBUG=false` in production and alert on `ERROR`/`CRITICAL` entries.
- Watch reverse-proxy HTTP 5xx rate and latency, PostgreSQL availability/slow queries, failed jobs, queue backlog, and email delivery failures. See `docs/observability.md` for signals and log rules.

## Backups and restore
- Schedule automated PostgreSQL custom-format backups (for example nightly plus before migrations) to encrypted storage off the database host. Authenticate with `PGSERVICE`/libpq environment variables and `PGPASSFILE` from the host secret store so passwords never appear in process arguments. Example: `pg_dump --format=custom --no-owner --no-acl --file=/backups/eventra-<timestamp>.dump "$PGDATABASE"`. Write a SHA-256 checksum, verify the archive with `pg_restore --list <backup.dump>`, then copy both off-host.
- Retain at least 7 daily and 4 weekly backups (or the provider's point-in-time recovery equivalent), with access restricted to operators.
- Test restore at least monthly into a disposable or staging database: `createdb --template=template0 ...`, `pg_restore --no-owner --no-acl --dbname=<restore-db> <backup.dump>`, and confirm the restored database serves smoke checks. Record the test date and result.
- Production restore procedure: put the app in maintenance mode, take a safety snapshot, restore with operator approval into a verified database, run `php artisan migrate:status`, verify `/up` and smoke checks, then exit maintenance mode. Never run production backups/restores as an unreviewed agent action.

## Rollback
- Keep the previous release artifact/commit and environment configuration.
- Prefer a forward fix; migrations are additive/reversible but do not run `migrate:rollback` on production without explicit approval and a verified backup.
- Rollback steps: `php artisan down`, restore the previous code/build artifact, rerun `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build` (or restore the previous build), `php artisan optimize`, `php artisan queue:restart`, verify `/up`, then `php artisan up`. Restore the database from backup only if the release changed data incompatibly, with human approval.

## Release checklist
Status basis (2026-12-20): verified locally and by CI run #55 (PR #16). Production-only items stay unchecked until a human performs and records them on the target environment; this repository contains no evidence of a production deployment, backup/restore, HTTPS/cookie setup, or production secrets.

### Verified in repository, local checks, and CI
- [x] Dependencies installed from lockfiles. (`composer.lock` and `package-lock.json`; CI runs `composer install` and `npm ci`.)
- [x] Frontend production build succeeds. (`npm run build` passed locally and in CI.)
- [x] Tests and static checks pass. (`php artisan test --compact`: 327 passed, 2517 assertions; `AcceptanceJourneyTest`: 3 passed, 248 assertions; `npm run typecheck`; `vendor/bin/pint --dirty --format agent` locally and `vendor/bin/pint --test` in CI.)
- [x] Migrations apply cleanly to a fresh PostgreSQL 17 database. (`php artisan migrate --force` in CI; migrations are additive/reversible in the repo, but production migration review and pre-migration backup remain unchecked below.)
- [x] Operational/security configuration behavior is covered by tests. (`OperationalReadinessTest` covers `/up`, scheduler tasks, `QueueBusy` warning, and notification retries/backoff; `SecurityReviewTest` covers headers, rate limits, and abuse logging. This is code/test evidence only, not live infrastructure verification.)

### Requires human action in the production environment
- [ ] Migration SQL reviewed and production backup taken before running `php artisan migrate --force`. (No production access or backup was performed.)
- [ ] Production environment uses `APP_ENV=production` and `APP_DEBUG=false`. (Documented baseline only; production environment was not inspected.)
- [ ] HTTPS and secure cookies are configured and verified (`APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`). (Code default exists in `config/session.php`, but live TLS/cookie behavior was not verified.)
- [ ] `TRUSTED_PROXIES` is set for the production reverse proxy (or intentionally left empty). (Configuration file exists; production value was not inspected.)
- [ ] Data retention and account deletion procedure is approved. (Not automated; requires human/legal approval before launch.)
- [ ] Queue worker and scheduler are configured and running in production. (Supervisor/cron templates are documented; not installed or verified in production.)
- [ ] Monitoring and health checks are configured in production (`/up`, queue backlog, failed jobs, log alerts). (Endpoint and log signals were tested locally only; external monitoring was not configured.)
- [ ] Storage permissions and persistent `storage/`/`bootstrap/cache/` are verified. (Not performed on a production host.)
- [ ] PostgreSQL backup schedule is configured and a restore has been tested. (Documented procedure only; no scheduled backup, backup, or restore was executed.)
- [ ] Production secrets are stored in the host secret manager and absent from Git. (`.env.example` is committed; the production secret store was not inspected.)
- [ ] Health/smoke checks pass on staging and production. (Local HTTP acceptance tests pass; no live staging/production smoke test was executed.)
- [ ] Rollback procedure is confirmed with the release owner. (Documented in this guide; not drilled or confirmed for a live release.)

## Database migration safety
Review generated SQL and migration behavior before production. Never run destructive commands on production as an AI-agent convenience action. Production migrations require explicit human approval and backup verification.
