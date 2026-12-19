# PostgreSQL Data Model

## 1. Modeling conventions
- Primary keys: bigint or UUID/ULID according to the starter project's convention. Choose one consistently; public identifiers must not expose sensitive sequential IDs.
- Timestamps: store UTC; event timezone stored as IANA string.
- Use foreign keys and explicit delete behavior.
- Use unique constraints for invariants.
- Add indexes based on actual query patterns; verify with query plans before speculative indexing.
- Prefer normalized relational data. JSONB is for flexible metadata, not core relationships.

## 2. Core entities
### users
`id`, `name`, `email`, `password`, `email_verified_at`, `is_platform_admin` (default false), `suspended_at` nullable, `suspension_reason` nullable, timestamps.
Email is stored lowercase and protected by a unique index on `lower(email)`. `is_platform_admin`,
`suspended_at`, and `suspension_reason` are not mass-assignable; see ADR 0005. `suspended_at` is
indexed for moderation listing/filtering. A non-null `suspended_at` marks the account as suspended
and blocks authentication and active sessions until an administrator reinstates it.

### organizer_profiles
`id`, `user_id` (unique FK), `display_name`, `description` nullable, `logo_path` nullable, timestamps.
Future path: replace/extend with organizations and organization_members when multi-user organizer teams are required.

### categories
`id`, `name`, `slug` (unique), `description` nullable, `is_active`, timestamps.

### events
`id`, `organizer_profile_id` FK (cascade delete), `category_id` FK nullable (set null on delete), `title`, `slug` (globally unique), `summary` nullable, `description` nullable, `cover_image_path` nullable, `event_type`, `venue_name` nullable, `venue_address` nullable, `online_url` nullable/private, `starts_at`, `ends_at`, `timezone` (IANA), `registration_opens_at`, `registration_closes_at`, `capacity`, `status` default `draft`, `published_at` nullable, `cancelled_at` nullable, timestamps.
Schedule, timezone, registration window, and capacity are nullable so a draft can be created incrementally; publishing validates that they are present. Domain instants use `timestamptz`.
Constraints: `ends_at > starts_at` when both are present; `registration_closes_at >= registration_opens_at` when both are present; `capacity > 0` when present; `status` and `event_type` limited to their enum values; unique slug globally.

### event_staff
`id`, `event_id` FK, `user_id` FK, `assigned_by` FK users, timestamps.
Unique `(event_id, user_id)`.

### registrations
`id`, `event_id` FK, `attendee_id` FK users, `status` (`confirmed`, `cancelled`), `registered_at`, `cancelled_at` nullable, timestamps.
Unique `(event_id, attendee_id)` for one registration record per attendee/event; re-registration policy must be explicitly decided. For MVP, cancelled registrations do not automatically permit a second registration unless the implementation intentionally supports reactivation.
MVP decision: the unique constraint is unconditional, so a cancelled registration still blocks a second registration; there is no reactivation flow yet.

### tickets
`id`, `registration_id` FK unique, `public_reference` unique, `qr_token_hash` unique, `status` (`valid`, `checked_in`, `revoked`), `issued_at`, `checked_in_at` nullable, timestamps.
Store a hash of the raw random token where feasible. Show raw token only at issuance/QR rendering time; verification hashes submitted token and compares securely.
MVP implementation: `public_reference` is a random 10-character non-ambiguous code. The QR token is `v1.` plus an HMAC-SHA-256 of the reference using `APP_KEY`; only `sha256(token)` is stored in `qr_token_hash`, and the raw token is re-derived for rendering (see ADR 0006).

### check_ins
`id`, `ticket_id` FK unique, `event_id` FK, `checked_in_by` FK users, `checked_in_at`, `method` (`qr`, `manual`), timestamps.
Unique ticket_id guarantees at most one successful check-in record.

### activity_logs
`id`, `actor_id` FK nullable, `event_id` FK nullable, `action`, `subject_type`, `subject_id`, `metadata` JSONB nullable, `created_at`.
Do not store passwords, raw QR tokens, access tokens, or unnecessary personal data.
Category administration writes `category.created`/`category.updated`; event cancellation writes `event.cancelled`
(with `reason` only for moderation cancellations); user moderation writes `user.suspended`/`user.reinstated`
with safe reason and timestamp metadata.

## 3. Relationships
- User has one organizer profile (MVP assumption).
- Organizer profile has many events.
- Category has many events.
- Event has many registrations, event staff, and check-ins.
- User has many registrations as attendee.
- Registration has one ticket.
- Ticket has zero or one check-in.
- User can be assigned as staff to many events.

## 4. Critical indexes
- `events(status, starts_at)`
- `events(category_id, starts_at)`
- `events(organizer_profile_id, starts_at)`
- `events(slug)` unique
- `registrations(event_id, status)`
- `registrations(attendee_id, created_at)`
- unique `registrations(event_id, attendee_id)`
- unique `tickets(public_reference)`
- unique `tickets(qr_token_hash)`
- unique `check_ins(ticket_id)`
- `event_staff(event_id, user_id)` unique

## 5. Capacity correctness
Registration must run in a transaction. Lock the event row (`SELECT ... FOR UPDATE`) or use a proven atomic capacity counter strategy. Re-check publication status, registration window, and capacity inside the transaction. Create registration and ticket before commit. Add concurrency tests using PostgreSQL in CI/staging; SQLite tests alone do not prove PostgreSQL locking behavior.

## 6. QR token lifecycle
- Generate cryptographically secure random token server-side.
- Persist only token hash where practical.
- QR payload contains opaque token or signed opaque URL.
- Verification hashes submitted token and looks up ticket.
- Never log QR token or include it in analytics.
- Revoke token/ticket when registration is cancelled or event policy requires it.

## 7. Decisions requiring confirmation
- Re-registration after cancellation: disallow or reactivate existing registration.
- Whether event staff can be users without attendee accounts.
- Whether one user can manage multiple organizer organizations.
- Data retention and deletion policy.
