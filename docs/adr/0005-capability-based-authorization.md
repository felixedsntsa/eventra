# ADR 0005: Capability-based identity and access

- Status: Accepted
- Date: 2026-12-09
- Supersedes: none

## Context

The MVP has three kinds of actors: attendees, organizers, and platform administrators.
Organizer teams, event-scoped staff, and multi-organization membership are not part of the
free-ticket MVP. A separate roles/permissions table would add joins and administration
surface before the product has a use for them.

## Decision

1. **Authentication uses Laravel Fortify** with registration, password reset, and email
   verification enabled. Two-factor authentication, passkeys, and profile/password update
   endpoints are disabled until their product slices are approved.
2. **Organizer capability is derived from data, not a role column.** A user is an organizer
   when they own an `organizer_profiles` row. Ownership is enforced by policies and by
   scoping queries through the authenticated user.
3. **Platform administration is a boolean flag.** `users.is_platform_admin` is never
   mass-assignable and is not settable through registration or profile forms. Admin
   bootstrap is an explicit operational step outside the UI.
4. **Authorization is expressed with Policies and Gates**, evaluated from `auth()`. The
   frontend only reflects authorization decisions; it never makes them.
5. **Event-scoped staff assignments arrive with the check-in epic.** They will be modeled as
   their own relation and checked by policies rather than by extending this flag.

## Consequences

- Adding organizer teams later means introducing organizations/members and migrating the
  profile ownership; policies isolate most of that change.
- No role administration UI is needed for the MVP.
- Privileged access is limited to accounts provisioned deliberately by operators.
- Every authorization boundary needs a feature test, including IDOR attempts against route
  identifiers.

## Alternatives considered

- **A roles/permissions package or role table.** Rejected for the MVP because it models
  capabilities the product does not yet have and adds query overhead to every request.
- **Treating every authenticated user as an organizer.** Rejected because organizer surfaces
  publish public event content and must be scoped to their owner.
