# Domain Rules and Invariants

## Event lifecycle
- `draft` is private and editable by authorized organizer.
- `published` is publicly discoverable if start/status rules allow.
- Public discovery lists `published` events whose `ends_at` is still in the future; drafts, cancelled, and completed events are excluded.
- `cancelled` is not registrable and must show cancellation state.
- A cancelled event that had been published keeps a public detail page so direct links explain the cancellation; it never appears in discovery. An event cancelled before it was ever published is not publicly reachable.
- `completed` is not registrable.
- Allowed transitions: `draft → published`, `draft → cancelled`, `published → cancelled`. `cancelled` and `completed` are terminal for organizers.
- Publishing requires valid title, description, schedule, timezone, registration window, capacity, and location/online details appropriate to event type.
- End time must be after start time.
- Registration open must be before or equal to registration close; both must be consistent with event schedule.
- A published event should not silently change material details after registrations exist. Require explicit policy/confirmation and notify affected attendees when appropriate.

## Registration
- Only authenticated eligible attendees can register.
- Registration window is inclusive/exclusive according to one documented convention; recommended: open at `registration_opens_at`, closed at `registration_closes_at` (registration allowed when now < close).
- Event must be published, not cancelled/completed, and capacity must remain.
- Registration is rejected after the event has ended, even if the registration window still appears open.
- One active registration per attendee/event.
- MVP decision: there is at most one registration record per attendee/event, enforced by a unique `(event_id, attendee_id)` constraint. Cancelling a registration does not permit re-registration; reactivation requires a future explicit decision.
- Capacity must never be exceeded, including concurrent requests.
- Cancelled registrations do not consume capacity; only `confirmed` registrations count against capacity.
- The public event detail reports registration as closed once the event has ended or confirmed registrations reach capacity.
- Ticket is issued in the same transaction that creates the registration.

## Ticket
- Ticket is associated with exactly one registration.
- Public reference is non-sequential and safe to display.
- QR token is unguessable and contains no personal information.
- Only the QR token hash is stored; the raw token is re-derived for display (see ADR 0006).
- The wallet lists only the authenticated attendee's tickets and uses the public reference, not the database ID, in URLs.
- Cancelled events are visibly marked in the attendee wallet list and ticket detail, separate from the ticket status badge.
- Revoked/cancelled tickets cannot check in.

## Check-in
- Only assigned event staff, organizer authorized for the event, or platform admin may check in.
- A valid ticket can be checked in once.
- Check-in is an atomic state transition.
- A repeated scan returns `already_checked_in` and does not create a second check-in.
- Wrong-event, invalid, revoked, and cancelled ticket states are rejected.
- Store actor and timestamp for every successful check-in.

## Moderation
- Platform administrators can review events and users and take moderation actions; these privileges are enforced server-side via policy/gate checks, not UI visibility.
- Event moderation can cancel only `draft` or `published` events with a required reason (max 500 characters). `completed` and already-`cancelled` events are terminal and cannot be moderated.
- A moderation cancellation preserves `published_at`, sets `cancelled_at`, and writes an `event.cancelled` audit log with actor, reason, previous status, and resulting status. Organizer-initiated cancellations also record an `event.cancelled` audit log with actor and status metadata, without a moderation reason.
- A suspended account (`suspended_at` non-null) cannot sign in and is logged out on its next request; reinstate clears `suspended_at` and `suspension_reason` and restores access.
- Platform administrators cannot suspend or reinstate themselves or another platform administrator through moderation. Suspension requires a reason (max 500 characters); suspension and reinstatement write audited `activity_logs` entries with safe metadata.

## Authorization
- Organizer can access only owned/assigned organizer resources.
- Event staff can access only explicitly assigned event check-in operations.
- Attendee can access only own registrations and tickets.
- Platform admin privileges are enforced server-side.
- Hiding a button is not authorization.

## Time
- Persist timestamps in UTC.
- Store event timezone as an IANA timezone string.
- Interpret organizer-entered schedule and registration datetimes as wall time in the event timezone, then convert to UTC at the request boundary.
- Render event schedule in event timezone.
- Define and test daylight-saving behavior for supported timezones.
