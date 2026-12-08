# Security Requirements

## Authentication and sessions
- Use Laravel's supported authentication implementation from the selected starter kit.
- Use secure, HTTP-only, SameSite cookies and HTTPS in production.
- Protect state-changing requests with CSRF protection.
- Rate-limit login, registration, password reset, and ticket validation endpoints.

## Authorization
- Use Policies/Gates for event, registration, ticket, and check-in resources.
- Scope database queries to the authenticated actor's authorized resources.
- Test IDOR attempts by changing route identifiers.
- Staff permissions are event-scoped and least-privilege.

## Input and output
- Validate server-side with Form Requests.
- Escape/render user-generated content safely.
- Validate upload MIME type, extension, size, and storage path; do not trust client filename.
- Avoid mass assignment of ownership, status, role, and check-in fields from user input.

## QR and ticket security
- Use cryptographically secure random tokens.
- Prefer storing token hashes, not raw tokens.
- Never put PII in QR data.
- Avoid token leakage in URLs/referrers/logs; if a URL token is used, apply no-referrer policy and avoid third-party assets on ticket pages.
- Rate-limit invalid scans and consider audit/alerting for repeated abuse.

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
- Define data retention and account deletion process before production launch.
