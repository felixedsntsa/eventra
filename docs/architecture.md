# Technical Architecture

## 1. Stack baseline
- Backend: Laravel (select a currently supported release at project bootstrap)
- Server/client bridge: Inertia.js
- Frontend: React + TypeScript
- Database: PostgreSQL
- Styling/components: Tailwind CSS and starter-kit component system
- Testing: Pest/PHPUnit on backend; frontend test tooling selected from starter kit
- Queue/cache: Laravel-supported driver appropriate to deployment
- File storage: Laravel filesystem abstraction
- QR generation: server-side SVG via `bacon/bacon-qr-code` (already installed with Fortify); the ticket page embeds it as a data URI, and only the token hash is stored.

Do not pin package versions in this document. The actual lockfiles are authoritative.

## 2. Request lifecycle
Browser → Laravel route/middleware → Form Request validation → Policy authorization → Controller → Action/Service → Eloquent/PostgreSQL → Inertia response → React page.

For async jobs: application action → queue dispatch → job → mail/notification/storage provider.

## 3. Application boundaries
### Presentation
- Inertia page controllers and React pages.
- Shared layouts and UI components.
- No authorization decisions based solely on frontend state.

### Application
- Use-case actions: create event, publish event, register attendee, issue ticket, check in ticket, cancel registration.
- Orchestration of transactions and domain services.
- Dispatch jobs after commit where appropriate.

### Domain
- Event lifecycle rules.
- Registration eligibility and capacity.
- Ticket validity and check-in state transitions.
- Authorization policies.

### Infrastructure
- Eloquent models and migrations.
- Mail, queue, filesystem, QR generation.
- External integrations, if later approved.

Avoid creating interfaces for every class. Introduce abstractions when there is a real boundary, variability, or testing need.

## 4. Suggested Laravel structure
- `app/Models/`
- `app/Http/Controllers/Public/`
- `app/Http/Controllers/Organizer/`
- `app/Http/Controllers/Attendee/`
- `app/Http/Controllers/Admin/`
- `app/Http/Requests/`
- `app/Policies/`
- `app/Actions/Events/`
- `app/Actions/Registrations/`
- `app/Actions/Tickets/`
- `app/Actions/CheckIns/`
- `app/Jobs/`
- `app/Notifications/`
- `app/Enums/`
- `resources/js/pages/`
- `resources/js/components/`
- `resources/js/layouts/`
- `resources/js/types/`
- `resources/js/hooks/`

Adapt to the starter kit conventions; do not force this layout if the generated app already has a coherent structure.

## 5. Inertia conventions
- Use named routes and the project's route helper if installed.
- Validate all mutations on the server.
- Share only minimal global props (authenticated user, flash messages, app metadata).
- Paginate large collections server-side.
- Avoid serializing entire Eloquent models when a focused resource/DTO is sufficient.
- Use partial reloads/deferred props only when justified and supported by installed Inertia version.

## 6. Transaction boundaries
Transactions are required for:
- registration + capacity allocation + ticket issuance;
- check-in state transition + check-in audit record;
- cancellation + registration/ticket state changes;
- organizer/team assignment changes.

Use row-level locking or a safe atomic strategy to avoid overselling capacity. Verify behavior under PostgreSQL concurrency with tests.

## 7. Background processing
Queue:
- registration confirmation email;
- event reminder email (later MVP enhancement);
- CSV export for large datasets;
- image processing if needed.

The attendee ticket wallet must remain the reliable source of ticket access if email delivery fails.

## 8. Deployment topology
Browser → HTTPS reverse proxy → Laravel application → PostgreSQL.
Optional queue worker and scheduler run as separate processes. Store uploaded media in durable object storage or persistent disk. Use managed PostgreSQL or a secured database host with backups.

## 9. Architecture constraints
- No direct database access from React.
- No secrets in frontend props.
- No public sequential ticket IDs.
- No cross-tenant data leakage.
- No payment gateway in MVP.
- No premature microservices; start with a modular monolith.
