# Test Strategy

## Backend feature tests (Pest/PHPUnit)
- Authentication and protected routes.
- Public discovery excludes draft/cancelled events.
- Organizer can CRUD own event; cannot access another organizer's event.
- Organizer participant list is scoped to the event, searchable by attendee name/email, and excludes QR token secrets; staff cannot access it.
- Event analytics is scoped to the requested event, reports persisted registration/capacity/ticket/check-in metrics with an empty state, and is limited to the event owner or a platform admin; staff, other organizers, guests, and unverified users are rejected.
- Staff can access assigned check-in; cannot access unassigned event.
- Attendee can view own ticket; cannot view another user's ticket; cancelled events are marked in the wallet list and ticket detail.
- Event publish validation and lifecycle transitions.
- Registration open/closed/full/cancelled conditions.
- Duplicate registration prevention.
- Ticket issuance after successful registration.
- Check-in valid/invalid/revoked/wrong-event/duplicate cases.
- Admin-only category and moderation actions.
- Platform admin category management lists categories with event counts and recent audit activity, creates/updates with validated unique slugs, preserves event links through deactivation, and writes `activity_logs` entries; non-admin users, guests, and unverified admins are denied.
- Event moderation lists/filters events with organizer and registration data, cancels draft/published events only with a required reason and `event.cancelled` audit metadata, rejects terminal events and unknown IDs, and denies guests, unverified admins, and non-admin users.
- User moderation lists/filters accounts with role/verification/organizer/suspension flags, suspends with a required reason and audit log, reinstates suspended accounts with previous-state audit metadata, protects self/other platform admins, denies non-admins/guests/unverified admins, returns 404 for unknown users, and keeps moderation fields non-mass-assignable.
- Suspended accounts cannot authenticate with valid credentials, are logged out on the next request with an active session, cannot use protected pages, and can authenticate again after reinstatement.
- Registration success queues a confirmation notification with event-timezone details and a ticket link, without QR secrets or the online join URL; rejected registration sends none.
- CSV export authorization, event scoping, search filtering, data minimization (no QR secrets), and spreadsheet formula neutralization.
- Security review coverage: global security headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy: no-referrer`) and `no-store, private` caching, login/account-registration/password-reset/event-registration rate limits, per-actor/event invalid check-in rate limiting, and repeated-abuse warning logging without raw codes.
- Operational readiness coverage: `GET /up` reports `up` when PostgreSQL and cache respond, `schedule:list` includes queue monitoring and pruning tasks, `QueueBusy` events log warning context, and `RegistrationConfirmed` configures retries/backoff. No production deployment, backup, or restore was executed by the test suite.

## Database/concurrency tests
- Run PostgreSQL-backed tests for capacity allocation under concurrent requests.
- Assert capacity is never exceeded.
- Assert one ticket per registration.
- Assert one successful check-in per ticket.
- Validate foreign keys, unique constraints, and check constraints.
- Concurrency coverage lives in `PostgresRegistrationConcurrencyTest` and `PostgresCheckInConcurrencyTest`: both start several real PHP processes that synchronize on a shared start time. They use `DatabaseTruncation` (not a wrapping transaction) so child processes can see committed fixtures, and truncate again on teardown. The check-in test asserts exactly one winner and one `check_ins` row for concurrent scans of the same token.
- Check-in HTTP coverage is split: `CheckInPageTest` (console access, staff/admin/guest boundaries, manual reference), `CheckInOutcomeTest` (revoked/cancelled/tampered/foreign reference, duplicate keeps the first actor and timestamp, request cannot override persisted state), `CheckInAuthorizationTest` (cross-event staff, organizer IDOR, unassigned user, staff cannot manage staff, admin check-in).

## Local PostgreSQL test database
- Create a separate `eventra_test` database with the same ICU settings as `eventra`.
- Copy `.env` to `.env.testing`, set `APP_ENV=testing` and `DB_DATABASE=eventra_test`, and use array/sync drivers for cache, queue, mail, and sessions.
- Run `php artisan migrate --env=testing` once before running tests.
- Tests refuse to run against any database whose name does not end with `_test`.

## Frontend tests
- Form validation and error rendering.
- Loading/disabled states.
- Event card and status rendering.
- Ticket wallet empty/populated states.
- Check-in result states.
- Keyboard interaction for dialogs, menus, forms, and scanner fallback.
- No automated frontend test runner, browser E2E, ESLint, or Prettier is installed. The responsive/accessibility review (E6.3) is a code-level audit plus contrast calculation, `npm run typecheck`, and `npm run build`; manual browser click-through and screen-reader checks are not implied and must be reported separately if performed.

## End-to-end tests
Automated HTTP-level acceptance coverage lives in `tests/Feature/AcceptanceJourneyTest.php` (PHPUnit with Laravel's HTTP test client; this is not a browser E2E runner):
- Organizer creates and publishes an event through `/organizer/events`, and the published detail is publicly reachable.
- The owning organizer assigns event staff through `/organizer/events/{event}/staff`.
- A verified attendee registers through `/events/{slug}/register`, receives one valid ticket, and sees only safe wallet/detail props (rendered QR data URI; no raw token or token hash).
- Staff assigned to the event checks in with the QR token; the audit row records the actor, event, ticket, and method.
- A second scan returns `already_checked_in`, keeps one `check_ins` row, and the check-in console shows the duplicate result.
- Unauthorized and IDOR cases are denied: another organizer (editor, update, publish, cancel, staff, participants, export, analytics, check-in), assigned staff beyond check-in (editor, update, cancel, staff, participants, export, analytics), staff assigned to a different event, another attendee viewing a ticket, attendees on organizer/admin routes, and guest/unverified redirects.

Verified locally on 2026-12-20 (PostgreSQL test database): `php artisan test --compact tests/Feature/AcceptanceJourneyTest.php` passed 3 tests with 248 assertions; full suite `php artisan test --compact` passed 327 tests with 2517 assertions. CI runs the full suite on PostgreSQL 17. No browser click-through, screen-reader test, or standalone E2E runner was executed.

## Quality gates
- Run formatter.
- Run static analysis if configured.
- Run focused tests after each task.
- Run full test suite before milestone completion.
- Build frontend production bundle.
- Inspect browser console and Laravel logs.
- Record exact commands and outcomes; do not claim unexecuted checks passed.
