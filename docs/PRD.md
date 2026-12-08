# Product Requirements Document (PRD)
## Eventra — Event Management & Digital Ticketing Platform

- Status: Draft baseline for MVP
- Product type: Responsive web application
- Primary market assumption: community, campus, and small-to-medium event organizers
- Release target: MVP

## 1. Product vision
Eventra enables organizers to publish events, manage registrations, issue digital tickets, and validate attendee entry through QR-based check-in. Attendees can discover events, register for free tickets, and access their tickets from one account.

## 2. Problem statement
Event organizers often manage event pages, registrations, participant lists, and attendance through disconnected tools or spreadsheets. This creates duplicated data, manual validation, poor visibility, and slow check-in. Attendees may also lose confirmation details or have difficulty retrieving tickets.

## 3. Goals
1. Allow authorized organizers to create, edit, publish, cancel, and monitor events.
2. Allow attendees to discover public events and register for free tickets.
3. Issue a unique digital ticket after successful registration.
4. Validate ticket authenticity and prevent duplicate check-in.
5. Provide organizers with participant lists and attendance metrics.
6. Provide a clear, accessible, responsive user experience.

## 4. Non-goals for MVP
- Paid ticket checkout, payment gateway, payouts, and refunds.
- Native mobile applications.
- Seating maps and reserved seating.
- Waitlists and ticket resale.
- Complex recurring events.
- Public event reviews and ratings.
- Multi-currency support.
- Advanced marketing automation.

## 5. Personas
### P1 — Platform administrator
Needs to oversee users, event listings, categories, and reported/abusive content.

### P2 — Organizer
Needs to create and publish events, define capacity and registration windows, manage attendees, and understand attendance.

### P3 — Event staff
Needs limited access to scan/validate tickets for assigned events without access to unrelated organizer data.

### P4 — Attendee
Needs to find relevant events, register quickly, retrieve tickets, and enter an event with minimal friction.

## 6. Roles and permissions
- `platform_admin`: platform-level administration.
- `organizer`: manage events they own or are explicitly assigned to.
- `event_staff`: check-in operations for explicitly assigned events.
- `attendee`: browse events, register, view/cancel eligible own registrations.

A user may hold more than one role only if the authorization model explicitly supports it. Do not infer privilege from frontend visibility.

## 7. MVP functional requirements

### FR-001 Authentication
Users can register, log in, log out, request password reset, and verify email if enabled by the selected starter kit/configuration.
Acceptance:
- Unauthenticated users cannot access protected pages.
- Authenticated users can log out.
- Validation errors are displayed accessibly.
- Sensitive account actions are rate-limited where appropriate.

### FR-002 Public event discovery
Visitors can browse published, upcoming events and view event details.
Acceptance:
- Draft, cancelled, and unpublished events are not publicly discoverable.
- Search/filter by title, category, date range, and location if implemented in the MVP iteration.
- Event detail shows title, description, schedule, venue/online details, organizer display name, capacity/availability, and registration status.

### FR-003 Organizer event management
Authorized organizers can create, edit, preview, publish, unpublish where allowed, and cancel events.
Event fields:
- title, slug, summary, description
- category
- cover image (optional)
- event type: `in_person` or `online`
- venue name/address or online joining instructions (private until registration if needed)
- starts_at, ends_at, timezone
- registration_opens_at, registration_closes_at
- capacity
- status: `draft`, `published`, `cancelled`, `completed`
Acceptance:
- End time must be after start time.
- Registration close must not be before registration open.
- Capacity must be positive.
- Published event must satisfy required fields.
- Only authorized organizer can modify event.

### FR-004 Free registration
An attendee can register for an available event during its registration window.
Acceptance:
- Registration requires authentication and verified email if verification is enabled as a product rule.
- Registration is rejected for unpublished/cancelled/completed events, outside registration window, or full capacity.
- Duplicate active registration for the same attendee/event is prevented by a database unique constraint or equivalent invariant.
- Capacity allocation is atomic under concurrent requests.
- Successful registration creates one ticket.

### FR-005 Digital ticket
Each successful registration creates one ticket with a unique opaque QR token.
Acceptance:
- Ticket belongs to one registration and one event.
- QR token is generated server-side using cryptographically secure randomness.
- QR content contains only an opaque token or signed opaque URL, not personal data.
- Ticket page is accessible only to its owner and authorized event staff.
- Token is never exposed in application logs.

### FR-006 Check-in
Authorized staff can scan or manually enter a ticket token and validate it.
Acceptance:
- Valid, unused ticket changes to checked-in exactly once.
- Already checked-in ticket returns a clear duplicate-entry result.
- Invalid, revoked, or wrong-event ticket is rejected.
- Check-in action records actor, event, ticket, and timestamp.
- Concurrent scan attempts cannot create multiple successful check-ins.

### FR-007 Attendee ticket wallet
Attendees can list upcoming/past registrations and open ticket details.
Acceptance:
- Users see only their own tickets.
- Ticket status and event information are clear.
- Cancelled events are visibly marked.

### FR-008 Organizer dashboard
Organizer sees event totals, registration totals, capacity utilization, and check-in totals.
Acceptance:
- Metrics are scoped to events the organizer can access.
- Empty states are handled.
- Counts are derived from persisted data, not hard-coded values.

### FR-009 Participant management
Organizer can view and search participants for an owned event and export a CSV if included in MVP.
Acceptance:
- Participant data is access-controlled.
- Export is scoped to authorized events.
- Export excludes secrets and QR token values.

### FR-010 Platform administration
Platform admin can manage categories and review event/user status.
Acceptance:
- Platform-only actions require server-side authorization.
- Administrative actions are auditable.

## 8. Core user journeys
### Organizer
Register/login → enter organizer area → create draft event → complete details → preview → publish → monitor registrations → assign event staff → run check-in → review attendance.

### Attendee
Browse events → open event detail → login/register → request free ticket → receive confirmation → open ticket wallet → show QR at venue.

### Event staff
Login → open assigned event check-in screen → scan QR → receive valid/duplicate/invalid result → continue scanning.

### Platform admin
Login → review platform dashboard → manage categories → review events/users → audit administrative actions.

## 9. Business success metrics
- Event publication completion rate.
- Registration completion rate.
- Ticket issuance success rate.
- Check-in validation latency and success rate.
- Duplicate check-in prevention rate.
- Organizer task completion and support burden.

Do not fabricate target percentages until baseline usage data exists.

## 10. Risks and mitigations
- Capacity overselling: transactional registration and row-level locking/atomic capacity strategy.
- Duplicate QR entry: atomic check-in transition and unique constraints.
- Unauthorized event access: policies and feature tests.
- QR token leakage: opaque tokens, no token logging, restricted ticket page.
- Timezone errors: IANA timezone per event and UTC persistence.
- Email delivery failures: queue/retry strategy and visible ticket wallet fallback.

## 11. MVP release criteria
- All critical FR acceptance criteria pass.
- Authorization tests cover organizer, staff, attendee, and admin boundaries.
- Capacity and duplicate registration concurrency behavior is tested.
- Check-in is atomic and duplicate-safe.
- Responsive layouts and keyboard-accessible forms are verified.
- Deployment, backups, logging, and environment configuration are documented.
