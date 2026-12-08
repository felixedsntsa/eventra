# Eventra Design Specification

## 1. Design direction
Create a modern, trustworthy event platform. Visual direction: editorial event discovery paired with a clean SaaS organizer dashboard. Prioritize readability, hierarchy, fast scanning, and low-friction registration.

### Principles
1. Event content is the hero: title, date, venue, and CTA are immediately scannable.
2. Organizer workspace is information-dense but calm.
3. Status must never rely on color alone; pair color with text/icon.
4. Mobile-first attendee journey; desktop-optimized organizer operations.
5. Every async action has loading, success, empty, and error states.

## 2. Information architecture
### Public
- `/` — event discovery landing
- `/events` — browse/search/filter
- `/events/{slug}` — event detail
- `/login`, `/register`, password reset routes

### Attendee
- `/my/tickets` — ticket wallet
- `/my/tickets/{ticket}` — ticket detail

### Organizer
- `/organizer` — overview
- `/organizer/events` — event list
- `/organizer/events/create` — create event
- `/organizer/events/{event}/edit` — edit event
- `/organizer/events/{event}/attendees` — participants
- `/organizer/events/{event}/check-in` — check-in console
- `/organizer/events/{event}/analytics` — event analytics
- `/organizer/team` — staff assignments, if included

### Platform admin
- `/admin` — platform overview
- `/admin/categories` — category management
- `/admin/events` — event moderation
- `/admin/users` — user administration

Route names and exact URL structure may be adjusted to repository conventions, but preserve access boundaries.

## 3. Navigation
- Public header: logo, Explore events, organizer CTA, authentication actions.
- Attendee navigation: Discover, My tickets, Account.
- Organizer sidebar: Overview, Events, Attendees/Check-in (contextual), Team, Settings.
- Admin navigation: Overview, Events, Categories, Users.
- Mobile: compact header and accessible drawer/bottom navigation where appropriate.

## 4. Core screens and required states
### Event discovery
- Search input with clear action.
- Category and date filters.
- Event cards: cover, title, date, location/online label, availability.
- Loading skeleton, no results, failed request, populated list.

### Event detail
- Cover image, category, title, summary.
- Date/time with timezone-aware display.
- Venue/online label.
- Organizer information.
- Description and capacity/registration status.
- Primary CTA: Register for free / Registration closed / Sold out / Cancelled.
- Do not expose private online joining instructions before authorization.

### Organizer dashboard
- KPI cards: published/upcoming events, registrations, check-ins, utilization.
- Recent events table/list.
- Quick action to create event.
- Empty state with create-event CTA.

### Event editor
- Group fields into Basics, Schedule, Location, Registration & Capacity, Media.
- Inline validation and server validation errors.
- Draft save and publish actions are distinct.
- Warn before navigating away with unsaved changes if feasible.

### Attendee ticket wallet
- Upcoming and past tabs/filters.
- Ticket card with event, date, status.
- Detail view with QR code, ticket reference, attendee name, event details.
- Never show raw internal database IDs as public ticket references.

### Check-in console
- High contrast and large touch targets.
- Clear event context at all times.
- Scan action and manual token entry fallback.
- Result states: accepted, already checked in, invalid, revoked, wrong event.
- Display minimal attendee information needed for entry.
- Provide accessible manual operation if camera permission is denied.

## 5. Design tokens (initial proposal)
Use CSS variables/theme tokens and the project's component system rather than scattered hard-coded values.
- Primary: deep indigo/blue.
- Accent: warm amber for event highlights.
- Neutral surfaces: white/light gray with dark text.
- Success: green; warning: amber; danger: red; informational: blue.
- Radius: 8–12px for controls/cards; larger radius for hero panels.
- Spacing: consistent 4px base scale.
- Typography: readable sans-serif; clear display/body distinction.

Exact palette and font selection are a design decision to validate during implementation. Maintain WCAG AA contrast for text and controls.

### Brand assets
- Source files live in `public/images` and are served from stable absolute paths.
- Horizontal logo: `public/images/logo/eventra-horizontal-light.svg` for light surfaces and `eventra-horizontal-dark.svg` for dark surfaces.
- Favicons: `public/images/favicon/eventra-icon-indigo-16x16.png` for the light color scheme and `eventra-icon-white-16x16.png` for the dark color scheme, declared with `media="(prefers-color-scheme: ...)"`.
- Use `EventraLogo` from `resources/js/components/EventraLogo.tsx` instead of hard-coding asset paths in pages. `tone="auto"` follows the color scheme; pass `tone="on-light"` or `tone="on-dark"` on surfaces whose background intentionally ignores the theme.
- `public/favicon.ico` mirrors the indigo icon as a fallback for clients that ignore the media-aware links.

## 6. Components
- `Button` with primary/secondary/ghost/destructive variants.
- `Input`, `Textarea`, `Select`, `DateTimeField`.
- `FormField` with label, hint, and error.
- `Badge` for status.
- `EventCard`, `EventCover`.
- `StatCard`, `DataTable`, `EmptyState`, `Skeleton`.
- `ConfirmDialog`, `Toast`.
- `TicketCard`, `TicketQr`.
- `CheckInResult`, `ScannerPanel`.

Prefer the existing starter kit/shadcn components if present. Do not duplicate components without a clear need.

## 7. Interaction and accessibility
- All controls work with keyboard.
- Inputs have persistent labels; placeholders are not labels.
- Focus states are visible.
- Dialog focus is managed and returned on close.
- QR scanner has manual fallback.
- Avoid color-only statuses.
- Images have meaningful alt text; decorative images use empty alt.
- Respect reduced-motion preferences.
- Forms prevent accidental double submission and communicate pending state.

## 8. Responsive behavior
- Public discovery: 1 column on narrow mobile, 2 on tablet, 3 on wide desktop where content permits.
- Organizer tables: horizontal scroll or responsive row cards; never clip critical actions.
- Check-in: mobile-first full-screen operational layout.
- Forms: single column on mobile; grouped two-column layout only when it improves comprehension.
- Test at 360px, 768px, 1024px, and 1440px widths.

## 9. Content guidelines
Use concise, action-oriented language. Dates must include timezone context where ambiguity is possible. Use Indonesian as the initial product language unless localization becomes an approved requirement. Avoid fake urgency or misleading availability claims.
