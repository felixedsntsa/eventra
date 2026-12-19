# Observability and Operations

## Logging
- Use structured application logs where practical (`LOG_CHANNEL=stack` with a rotating `daily` stack or container `stderr`).
- Include correlation/request identifiers if supported by the chosen stack.
- Never log passwords, session cookies, API keys, raw QR tokens, or full payment data.
- Log important domain events: event published/cancelled, registration created/cancelled, ticket issued/revoked, check-in accepted/rejected (without token).
- Current warning logs: repeated invalid ticket scans (actor ID, event ID, outcome only — never the submitted code/token) and queue backlog threshold breaches (connection, queue name, size only). Auto-generated token-bearing URLs must not be logged.

## Monitoring
Track:
- HTTP 5xx rate and latency (reverse proxy/APM).
- Queue backlog and failed jobs: `GET /up` checks app boot + PostgreSQL + cache; scheduler runs `queue:monitor default --max=1000` every 5 minutes and logs a warning on breach; inspect with `php artisan queue:monitor default --max=1000 --json`, `php artisan queue:failed`, and `php artisan about`.
- Database availability, connection saturation, slow queries.
- Registration and ticket issuance failures.
- Check-in validation latency and rejection categories.
- Storage and email delivery failures.

The health endpoint `GET /up` returns `200 {"status":"up"}` only when the app boots and database/cache checks pass, and `500 {"status":"down"}` otherwise (when `Accept: application/json` is sent); point uptime monitoring at it.

## Recovery
- Automated PostgreSQL backups: see `docs/deployment.md` for backup retention, custom-format `pg_dump`, and restore steps.
- Restore test cadence: at least monthly into an isolated/staging database, and before relying on a backup after a schema change; record the date and result.
- Queue retry/backoff: confirmation notifications retry 3 times with 60s/300s backoff and land in `failed_jobs` after exhaustion. Inspect with `php artisan queue:failed`, retry reviewed jobs with `php artisan queue:retry <id>`, and restart workers with `php artisan queue:restart` after deploys.
- Deployment rollback procedure: documented in `docs/deployment.md` (maintenance mode, previous artifact, cache rebuild, queue restart, health/smoke verification, database restore only with approval).
- Incident procedure for leaked/revoked ticket tokens:
  1. Do not paste or log the raw token. Preserve the report and check `activity_logs`/application logs for abuse without reproducing secrets.
  2. Revoke the affected ticket in a controlled operator database session by setting its `tickets.status` to `revoked` (check-in rejects revoked tickets with the `revoked` outcome; no self-service revocation UI exists in the MVP). Confirm the ticket owner and event before changing the row.
  3. If an account is compromised, suspend it from `/admin/users` with a reason (audited, active sessions invalidated) and require a password reset/email verification.
  4. Rotate `APP_KEY` only for systemic key compromise; note that it invalidates all existing QR tokens and requires coordinated ticket re-issuance.
  5. If credentials or logs leaked, rotate the affected secrets and review access logs.
