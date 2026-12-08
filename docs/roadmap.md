# Delivery Roadmap

## Phase 0 — Project foundation
- Confirm supported versions and starter kit.
- Create Laravel + React + TypeScript + Inertia project.
- Configure PostgreSQL and environment.
- Install Laravel Boost and connect OpenCode.
- Configure formatting, testing, CI, and repository rules.
Exit: clean install, app boots, tests/build pass.

## Phase 1 — Identity and access
- Authentication.
- Role/permission model.
- Organizer profile.
- Policies and authorization tests.
Exit: roles are enforced server-side.

## Phase 2 — Event lifecycle
- Categories.
- Event schema and migrations.
- Organizer event CRUD.
- Draft/publish/cancel lifecycle.
- Public event discovery and detail.
Exit: authorized organizer can publish a valid event and public visitor can discover it.

## Phase 3 — Registration and ticketing
- Registration eligibility.
- Capacity-safe registration transaction.
- Ticket issuance and ticket wallet.
- QR token generation and verification.
Exit: attendee can register and retrieve a valid ticket; duplicate registration/capacity tests pass.

## Phase 4 — Check-in operations
- Event staff assignment.
- QR scanner/manual fallback.
- Atomic check-in.
- Check-in history and duplicate result.
Exit: staff can check in only assigned event tickets; duplicate scan is rejected.

## Phase 5 — Organizer analytics and polish
- Dashboard metrics.
- Participant management and CSV export if retained.
- Notifications.
- Responsive/accessibility pass.
Exit: MVP acceptance criteria and quality gates pass.

## Phase 6 — Deployment
- Production environment and secrets.
- PostgreSQL backup/restore.
- Queue and scheduler.
- Monitoring and error reporting.
- Smoke tests and rollback plan.
Exit: production deployment verified.

## Post-MVP
Paid tickets, payment provider, refunds, waitlist, event reviews, organization teams, advanced analytics.
