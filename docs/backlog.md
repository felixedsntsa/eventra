# Implementation Backlog

Work in small vertical slices. Each task must have tests and acceptance evidence.

## EPIC E0 — Foundation
- [x] E0.1 Bootstrap Laravel React TypeScript Inertia starter.
- [x] E0.2 Configure PostgreSQL and verify migrations. (ICU databases `eventra` and `eventra_test`; migrations verified)
- [x] E0.3 Configure formatter, test runner, frontend build, CI. (Pint, PHPUnit on PostgreSQL, `tsc`, Vite build, GitHub Actions)
- [x] E0.4 Install Laravel Boost and verify OpenCode MCP connection.
- [x] E0.5 Add AGENTS.md and project-specific AI guidelines.

## EPIC E1 — Identity and access
- [x] E1.1 Configure authentication and email verification policy. (Fortify: register, reset, verify; 2FA/passkeys/profile updates disabled)
- [x] E1.2 Add organizer profile model/migration/factory.
- [x] E1.3 Define roles and permission strategy. (Capability model: organizer profile ownership + `is_platform_admin`; ADR 0005)
- [x] E1.4 Add policies and authorization feature tests. (`OrganizerProfilePolicy`, `access-platform-admin` gate, IDOR tests)
- [x] E1.5 Build organizer onboarding. (Onboarding, dashboard, profile editor, auth-aware navigation)
- [x] E1.6 Configure local Mailpit and post-registration verification redirect. (Mailpit SMTP defaults, `/email/verify` redirect, friendly resend status)
- [x] E1.7 Add platform admin bootstrap command. (`eventra:create-admin`, verified admin, idempotent promote)

## EPIC E2 — Event lifecycle
- [x] E2.1 Add category model/migration/seeder. (Category model, unique slug, active flag, factory, 10 seeded defaults)
- [x] E2.2 Add event model, enum/status strategy, migration, constraints. (`EventStatus`/`EventType` enums, FK + check constraints, draft-nullable schedule fields, slug global unique)
- [x] E2.3 Implement organizer event create/update actions. (`CreateEvent`/`UpdateEvent`, `EventPolicy`, Form Requests, store/update routes; editor UI follows in E2.5)
- [x] E2.4 Implement publish/cancel transitions. (`PublishEvent`/`CancelEvent` with row locks, publish completeness validation, transition policies)
- [x] E2.5 Build event editor UI. (Event list, create/edit form with event-timezone datetime handling, publish/cancel actions, dashboard event summary)
- [x] E2.6 Build public event listing/search/filter. (Public `/events`, published + not ended, ILIKE search across title/summary/description/venue, category/format/date filters, pagination)
- [x] E2.7 Build event detail page. (`/events/{slug}`, timezone-aware schedule, venue/online rules, organizer info, registration status)
- [x] E2.8 Add lifecycle and authorization tests. (IDOR coverage across edit/update/publish/cancel, guest/no-profile/unverified boundaries, unknown IDs, published/completed update rules, admin publish/cancel limits, forged status timestamps, double cancel)

## EPIC E3 — Registration and tickets
- [x] E3.1 Add registration and ticket schema. (`registrations`, `tickets`, enums, constraints, factories, relations)
- [x] E3.2 Implement capacity-safe registration action. (`RegisterForEvent` locks the event row, re-checks status/window/capacity, issues a ticket in the same transaction; `POST /events/{slug}/register`)
- [x] E3.3 Implement duplicate registration protection. (Pre-check under the event lock plus `UniqueConstraintViolationException` mapped to a duplicate validation error; scoped per event)
- [x] E3.4 Implement opaque QR token issuance and hash storage. (HMAC-derived `v1.` token, SHA-256 hash only, wallet re-render, ADR 0006)
- [x] E3.5 Build attendee ticket wallet/detail. (`/my/tickets` with upcoming/past filters, `/my/tickets/{public_reference}` owner-only detail with server-rendered QR code)
- [x] E3.6 Add registration/ticket feature tests. (Capacity/window boundaries, atomic ticket issuance, forged attendee/timestamp ignored, cascades, wallet authorization/ordering/route-key security, revoked state, and public full/ended status consistency)
- [x] E3.7 Add PostgreSQL concurrency test. (Multiple real PHP processes race on the same event against the PostgreSQL test database; capacity, one-ticket-per-registration, and duplicate-attendee races are asserted)

## EPIC E4 — Check-in
- [x] E4.1 Add event staff assignments.
- [x] E4.2 Implement ticket verification action. (`VerifyTicket` resolves a raw token by SHA-256 hash and reports `valid`, `already_checked_in`, `invalid`, `revoked`, `wrong_event`, or `cancelled` without mutating the ticket)
- [x] E4.3 Implement atomic check-in action and audit record. (`CheckInTicket` locks the ticket row with `SELECT ... FOR UPDATE`, transitions it to `checked_in`, and inserts a unique `check_ins` audit row with actor/event/timestamp/method; a PostgreSQL concurrency test proves exactly one winner)
- [x] E4.4 Build check-in UI and manual fallback. (`GET|POST /organizer/events/{event}/check-in`, `EventPolicy::checkIn` for owner/admin/assigned staff, scanner + reference form, flash result payload that hides other events' ticket details, `throttle:60,1`; `CheckInPageTest` covers access and outcomes)
- [x] E4.5 Add duplicate/invalid/wrong-event/unauthorized tests. (`CheckInOutcomeTest` covers revoked/cancelled/tampered/foreign manual reference, duplicate scans by another staff member keeping the first actor/timestamp, and request tampering with status/method/actor; `CheckInAuthorizationTest` covers cross-event staff, organizer IDOR, unassigned users, staff management boundaries, and admin check-in)

## EPIC E5 — Organizer operations
- [x] E5.1 Build organizer dashboard metrics. (`/organizer` aggregates owned-event totals, confirmed registrations, check-ins, and capacity utilization from persisted rows, scoped to the organizer profile; empty state handled; `OrganizerDashboardMetricsTest` covers scoping, cancelled/uncapped events, and zero state)
- [x] E5.2 Build participant list and search. (`GET /organizer/events/{event}/participants` lists registrations scoped to that event for its owner or a platform admin via `EventPolicy::viewParticipants`; case-insensitive name/email search with escaped wildcards, 15-per-page pagination, event-timezone timestamps, and only safe ticket fields (no QR token or hash); `OrganizerParticipantListTest` covers event scoping, search, wildcard escaping, access/IDOR, guest/unverified redirects, validation, and admin access)
- [x] E5.3 Add authorized CSV export if retained. (`GET /organizer/events/{event}/participants/export` streams a CSV download for the same owner/platform-admin `EventPolicy::viewParticipants` boundary, event-scoped and respecting `?q=`; columns include safe participant/ticket fields with event-timezone timestamps, excluding QR tokens/hashes and `online_url`; spreadsheet formula cells are neutralized. `OrganizerParticipantExportTest` covers scoping, filtering, sanitization, access/IDOR, admin, guest/unverified, validation, and filename/content headers)
- [x] E5.4 Add confirmation notifications. (`RegisterForEvent` queues `App\Notifications\RegistrationConfirmed` after commit; the mail includes event time in the event timezone, venue or an online label, ticket reference, and a link to the attendee ticket, without exposing the QR token/hash or `online_url`; rejected registrations send nothing. `RegistrationConfirmationNotificationTest` covers queued delivery, timezone/content, online URL suppression, and a full-event rejection)
- [x] E5.5 Add event analytics page. (`GET /organizer/events/{event}/analytics` renders per-event persisted analytics for the event owner or platform admin via `EventPolicy::viewAnalytics`: confirmed/cancelled registrations, capacity utilization, ticket status counts, check-in total and rate, event-timezone schedule, empty state, and links to participants/check-in/settings, without QR token/hash or `online_url`; `EventAnalyticsTest` covers event scoping, metrics, empty state, access/IDOR, admin, and guest/unverified redirects)

## EPIC E6 — Admin and release
- [x] E6.1 Build category administration. (`/admin/categories` lists categories with event counts and recent activity for platform admins; create/edit forms validate name, optional slug, description, and active flag, generate unique slugs when omitted, and deactivate instead of deleting so existing events keep their category. Category create/update run in transactions and write `activity_logs` entries (`category.created`/`category.updated`) with actor and safe before/after metadata; active categories remain the source for public filters and organizer event forms. `AdminCategoryManagementTest` covers listing, slug generation/uniqueness, validation, update/audit, event link preservation, deactivation filtering, platform-only access, guest/unverified redirects, and unknown category 404s)
- [x] E6.2 Build event/user moderation. (`/admin/events` lists events with organizer, schedule, registration counts, search/status filters, and recent cancellation activity for platform admins; cancelling a draft or published event requires a reason, rejects terminal statuses, preserves `published_at`, and writes `activity_logs` (`event.cancelled`) with actor, reason, and previous/current status. `/admin/users` lists accounts with role/verification/organizer/suspension flags, search/status filters, and recent suspension activity; suspend/reinstate require a reason where applicable, protect self and other platform admins, and write `activity_logs` (`user.suspended`/`user.reinstated`) with safe metadata. Suspended users are rejected at login and logged out of active sessions; reinstatement restores access. `AdminEventModerationTest`, `AdminUserModerationTest`, and `SuspendedAccountAccessTest` cover listing, filters, validation, audit metadata, terminal-state protections, authorization/IDOR, unknown IDs, login/session enforcement, reinstate, and non-mass-assignable moderation fields).
- [x] E6.3 Complete responsive/accessibility review. (Code-level review across public, auth, attendee, organizer, and admin surfaces plus `resources/css/app.css`: semantic color tokens pass WCAG AA contrast in light/dark (`--subtle` light changed to `#5b677a`, new `--control-line` `#7c8a9e`/`#64748b` at ≥3.2:1 for field/secondary/checkbox borders, dark primary hover `#5f5ff0` keeps white text ≥4.79:1); skip-link targets are focusable (`tabIndex={-1}`) with `scroll-padding-top` and the app header is sticky only on `lg+`; mobile form controls use 16px text and `min-w-0`; events search is wired to `q-hint` via `aria-describedby`; buttons share the `focusRingClassName` focus outline and secondary/checkbox borders use `--control-line`; standalone auth links get 44px targets; `autoFocus` is limited to fine-pointer devices via `lib/focus.ts`; inline admin cancel/suspend forms focus the reason field on open, close on Escape, name their form, and return focus to the trigger when cancelled; native `window.confirm` remains for simple dialogs. Verified with `npm run typecheck`, `npm run build`, and existing PHPUnit suite; no browser/E2E or screen-reader tooling is installed, so no click-through was claimed.)
- [x] E6.4 Complete security review. (`SecurityHeaders` middleware adds `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, and `Cache-Control: no-store, private` globally; `ThrottleAuthRequests` plus named limiters cover account registration (`5/min` per IP), forgot-password request and reset submit (`5/min` per email + IP), event registration (`10/min` per user), and login (`5/min` per email + IP); check-in keeps `throttle:60,1` and adds per actor + event invalid/wrong-event scan limiting (`10/min`, `429` with `Retry-After`) plus a warning log with actor/event/outcome only (no raw code/token); session `secure` defaults to true when `APP_URL` is HTTPS, `.env.example` documents production flags, and deployment checklist tracks retention/account deletion approval. `SecurityReviewTest` covers headers/no-store, auth/registration/check-in throttles, and abuse logging. Reviewed policy/IDOR, QR hash-only storage, token logging, CSV formula neutralization, suspension enforcement, and absence of upload endpoints; no dependency changes.)
- [x] E6.5 Configure deployment, backups, queue, scheduler, monitoring. (`docs/deployment.md` documents prerequisites, production env/secrets, build/release steps, Supervisor queue worker, cron scheduler, `/up`/smoke checks, backup/restore, rollback, release checklist, and migration safety; `docs/observability.md` documents logging, monitoring, recovery, and incident handling. `routes/console.php` schedules `queue:monitor default --max=1000` every five minutes and daily `queue:prune-failed --hours=168` / `queue:prune-batches --hours=48`; `AppServiceProvider` checks PostgreSQL and cache on `DiagnosingHealth` and logs `QueueBusy` warnings with connection/queue/size; `RegistrationConfirmed` configures 3 tries with 60s/300s backoff; `config/trustedproxy.php` + `.env.example` document optional `TRUSTED_PROXIES`. `OperationalReadinessTest` covers health, scheduler tasks, queue warning log, and notification retry/backoff. Documentation/configs only — no live deployment, backup, or restore was executed.)
- [ ] E6.6 Run full acceptance suite and release checklist.

## Task completion template
- Requirement/document references:
- Scope:
- Acceptance criteria:
- Files expected:
- Tests required:
- Risks/dependencies:
- Actual implementation:
- Commands and test results:
- Documentation updates:
