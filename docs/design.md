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

## 5. Design tokens
Use CSS variables/theme tokens and the project's component system rather than scattered hard-coded values. Tokens and base styles live in `resources/css/app.css`; Tailwind utilities resolve through `@theme inline`.

- Primary: deep indigo (`--brand`, `--brand-solid`, `--brand-soft`); text links use `--brand` with a darker hover token.
- Accent: warm amber (`--accent-soft`, `--accent-ink`, `--accent-line`) for event highlights and workflow steps.
- Neutral surfaces: `--canvas`, `--surface`, `--panel`, `--panel-strong`, `--line`, `--line-strong`, `--ink`, `--ink-soft`, `--muted`, `--subtle`.
- Semantic tones: `success`, `warning`, `danger`, `info`, and `neutral` each provide soft background, ink, and border tokens.
- Light mode is the default; dark mode overrides the same tokens under `:root[data-theme='dark']`. Components use semantic utilities such as `bg-surface`, `text-muted`, `border-line`, and `focus:ring-brand-line` instead of hard-coded `slate`/`indigo`/`dark:` pairs.
- Theme preference is managed by `components/ui/ThemeToggle.tsx` and `lib/theme.ts`. On first visit the inline script in `app.blade.php` follows `prefers-color-scheme`; toggling stores the choice in `localStorage` under `eventra-theme` before paint to avoid a theme flash. `ThemeToggle` updates `color-scheme` and `meta[name="theme-color"]` alongside the `data-theme` attribute.
- Radius: 8px (`rounded-lg`) for controls, 12px (`rounded-xl`) for cards, larger radius for hero/auth panels.
- Spacing: consistent 4px base scale; interactive controls use a 44px minimum height (`min-h-11`).
- Typography: Instrument Sans with readable body copy and tight tracking for display headings.
- Focus: `--focus` drives visible `focus-visible` outlines and input focus rings. Shared buttons/links use the same 2px offset outline from `focusRingClassName`.
- Controls: field, secondary-button, and checkbox boundaries use `--control-line` (at least 3:1 against surfaces in both themes); `--subtle` is reserved for secondary copy that still meets AA contrast. Mobile form controls use 16px text to avoid iOS focus zoom.
- `color-scheme` and light/dark `theme-color` metadata are declared in `resources/views/app.blade.php`.

Maintain WCAG AA contrast for text and controls in both color schemes.

### Brand assets
- Source files live in `public/images` and are served from stable absolute paths.
- Horizontal logo: `public/images/logo/eventra-horizontal-light.svg` for light surfaces and `eventra-horizontal-dark.svg` for dark surfaces.
- Favicons: `public/images/favicon/eventra-icon-indigo-16x16.png` for the light color scheme and `eventra-icon-white-16x16.png` for the dark color scheme, declared with `media="(prefers-color-scheme: ...)"`.
- Use `EventraLogo` from `resources/js/components/EventraLogo.tsx` instead of hard-coding asset paths in pages. `tone="auto"` follows the color scheme; pass `tone="on-light"` or `tone="on-dark"` on surfaces whose background intentionally ignores the theme.
- `public/favicon.ico` mirrors the indigo icon as a fallback for clients that ignore the media-aware links.

## 6. Components
Implemented shared primitives live in `resources/js/components/ui`:
- `Button` with `primary`, `secondary`, `ghost`, and `destructive` variants; `buttonClassName()` is used for styled links.
- `Input`, `Textarea`, `Select` with shared field tokens and invalid states.
- `FormField` with label, hint, and error wiring.
- `Alert` with `success`, `error`, and `info` tones and live-region roles.
- `Badge` with `neutral`, `primary`, `success`, `info`, `warning`, and `danger` tones; status labels always include text.
- `Card` (`cardClassName`), `StatCard`, `EmptyState`, and `Pagination`.
- Shared link/focus/page-intro helpers live in `resources/js/lib/styles.ts`; `resources/js/lib/focus.ts` provides `isFinePointer()` so page-load `autoFocus` is desktop-only.

Domain components:
- `PublicEventCard`, `EventStatusBadge`, `EventContextNav`, `EventForm`, `EventLifecycleActions`.
- `AdminNav`, `CategoryForm`.

Planned/unbuilt components from the original proposal (not yet needed by implemented slices): `DateTimeField`, `EventCover`, `DataTable`, `Skeleton`, `ConfirmDialog`, `Toast`, `TicketCard`, `TicketQr`, `CheckInResult`, `ScannerPanel`. Prefer existing components; do not duplicate without a clear need.

## 7. Interaction and accessibility
- All controls work with keyboard.
- Public, app, and auth shells provide a skip-to-content link and a single main landmark. `#main-content` is programmatically focusable (`tabIndex={-1}`), `html` sets `scroll-padding-top` for the sticky header, and the app header is sticky only at `lg` and above so it does not cover content on narrow screens.
- Inputs have persistent labels; placeholders are not labels; hints and errors are wired through `aria-describedby`.
- Focus states are visible via `focus-visible` outlines or input focus rings using the `--focus` token.
- The theme toggle is available in public, app, and auth headers; it is a labeled, keyboard-operable icon button with `aria-pressed` and a dynamic action tooltip.
- Dialog focus is managed and returned on close. Simple destructive confirmations use the native `window.confirm` dialog; inline admin reason forms focus the textarea on open, close on Escape, and return focus to the triggering button when cancelled. The page-load `autoFocus` attribute is limited to fine-pointer devices.
- Standalone links (for example `Forgot password?` and `Back to sign in`) use 44px minimum targets; links embedded in sentences remain inline.
- QR scanner has manual fallback.
- Avoid color-only statuses; badges pair tone with text.
- Images have meaningful alt text; decorative images use empty alt.
- Respect reduced-motion preferences (`prefers-reduced-motion` base rule).
- Forms prevent accidental double submission and communicate pending state.
- Loading states use an ellipsis character and buttons disable while processing.

## 8. Responsive behavior
- Public discovery: 1 column on narrow mobile, 2 on tablet, 3 on wide desktop where content permits.
- Organizer tables: horizontal scroll or responsive row cards; never clip critical actions.
- Check-in: mobile-first full-screen operational layout.
- Forms: single column on mobile; grouped two-column layout only when it improves comprehension.
- Test at 360px, 768px, 1024px, and 1440px widths.

### Accessibility review checklist
- Toggle light and dark themes and confirm focus outlines, control borders, and text remain visible.
- Tab through each shell; the skip link must move focus to `#main-content` without landing under the header.
- Submit forms with validation errors and confirm labels, hints, and `aria-describedby` wiring.
- Open and cancel inline admin forms with keyboard only (Escape returns focus to the trigger).
- Check 360px layouts for overflow, especially long titles, emails, refs, and QR images.
- Automated browser/screen-reader tooling is not currently installed; record any manual browser checks separately rather than assuming them.

## 9. Content guidelines
Use concise, action-oriented language. Dates must include timezone context where ambiguity is possible. Use Indonesian as the initial product language unless localization becomes an approved requirement. Avoid fake urgency or misleading availability claims.
