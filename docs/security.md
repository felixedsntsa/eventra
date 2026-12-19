# Security Requirements

## Authentication and sessions
- Use Laravel's supported authentication implementation from the selected starter kit.
- Use secure, HTTP-only, SameSite cookies and HTTPS in production.
- Protect state-changing requests with CSRF protection.
- Rate-limit login, registration, password reset, and ticket validation endpoints.
  - Implemented: login (`5/min` per email + IP), account registration (`5/min` per IP), forgot/reset password (`5/min` per email + IP; separate buckets for request and submit), event registration (`10/min` per authenticated user), and check-in posts (`60/min` per user).
  - Ticket validation also allows only `10` invalid or wrong-event scans per minute per actor + event, returning `429` after the limit.
- Production session defaults: `SESSION_SECURE_COOKIE` defaults to true when `APP_URL` is HTTPS; `SESSION_HTTP_ONLY=true` and `SESSION_SAME_SITE=lax` remain the defaults. Production must use `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, and `SESSION_SECURE_COOKIE=true`.
- Only trust reverse-proxy addresses listed in `TRUSTED_PROXIES` (parsed via `config/trustedproxy.php`); leave it empty when directly exposed and never use `*` on shared infrastructure so forwarded headers cannot be spoofed.

## Authorization
- Use Policies/Gates for event, registration, ticket, and check-in resources.
- Scope database queries to the authenticated actor's authorized resources.
- Test IDOR attempts by changing route identifiers.
- Staff permissions are event-scoped and least-privilege.

## Input and output
- Validate server-side with Form Requests.
- Escape/render user-generated content safely.
- Validate upload MIME type, extension, size, and storage path; do not trust client filename. (No upload endpoint exists in the MVP yet; apply this when cover/logo upload is added.)
- Avoid mass assignment of ownership, status, role, and check-in fields from user input.

## QR and ticket security
- Use cryptographically secure random tokens.
- Derive each token from the ticket's random `public_reference` and the application key with HMAC-SHA-256, then persist only `sha256(token)`. Re-render the raw token for display instead of storing it.
- Never put PII in QR data.
- Avoid token leakage in URLs/referrers/logs; if a URL token is used, apply no-referrer policy and avoid third-party assets on ticket pages.
  - Implemented globally: `Referrer-Policy: no-referrer`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, and `Cache-Control: no-store, private`. Ticket pages use only local assets and a server-rendered QR data URI.
- Rate-limit invalid scans and consider audit/alerting for repeated abuse.
  - Implemented: repeated invalid scans emit a warning log containing only actor ID, event ID, and outcome (never the submitted code or token).
- Rotating `APP_KEY` invalidates existing ticket QR tokens; re-issue tickets after a key rotation.

## Database and secrets
- Least-privilege database credentials.
- No production secrets in Git, prompts, logs, screenshots, or frontend props.
- Back up PostgreSQL and test restore procedures.
- Use parameterized Eloquent/query-builder operations; never concatenate untrusted input into SQL.

## Operational security
- Keep dependencies patched.
- Configure production error reporting without exposing stack traces to users.
- Restrict admin account creation and protect privileged operations.
- Record sensitive administrative actions in audit logs.
- Enforce account suspension server-side at login and on active sessions; suspended accounts cannot authenticate or retain protected-page access.
- Moderation actions require server-side policy checks, protect administrator accounts from suspension, and record actor, reason, and timestamps in `activity_logs` without secrets.
- Define data retention and account deletion process before production launch. (Not automated in the current MVP; tracked in the deployment release checklist.)

## Admin bootstrap
- Provision platform administrators only with `php artisan eventra:create-admin {email}`. The command creates a verified user or promotes an existing account and is idempotent.
- `users.is_platform_admin` is never mass-assignable and no UI grants it.
- Prefer the interactive password prompt. Use `--password` only for automation where shell history exposure is acceptable.
