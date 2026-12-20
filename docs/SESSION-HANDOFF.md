# Session Handoff

Context untuk session OpenCode baru. Dokumen ini merangkum **apa yang sudah ada di repo**, bukan rencana. Baca ini dulu sebelum membuka file lain.

- Status terakhir: Epic **E0–E6 selesai di repo**, termasuk **E6.6 acceptance suite HTTP + release checklist (repo-side selesai; item khusus produksi di checklist tetap pending aksi manusia)**. Rincian: **E4.1–E4.5 selesai**, **E5.1–E5.5 selesai**, **E6.1 category administration**, **E6.2 event/user moderation**, **E6.3 responsive/accessibility review**, **E6.4 security review**, **E6.5 deployment/operations configuration**, **UI consistency + light mode**, **E6.6 penandaan event cancelled di wallet/detail + HTTP acceptance journey + release checklist**.
- PR #13 (E6.5) sudah di-merge ke `main` (`ab764f9`). PR #14 (langkah pertama E6.6: penandaan event cancelled di ticket wallet/detail) sudah di-merge (`e5be3d4`). PR #16 (E6.6 acceptance suite HTTP: `AcceptanceJourneyTest`) sudah di-merge ke `main` (`554c8c7`). Perubahan dokumen release checklist/backlog/testing/handoff ini di-merge lewat PR terpisah setelahnya; working tree lokal bersih dan sinkron dengan `origin/main`.
- Status release: item `docs/deployment.md` yang bisa dibuktikan di repo/local/CI sudah dicentang dengan bukti; item khusus produksi (deployment, migration backup, HTTPS/secure cookie, trusted proxy, retensi/penghapusan akun, queue worker/scheduler/monitoring produksi, storage permission, backup/restore PostgreSQL, secrets produksi, smoke staging/produksi, konfirmasi rollback) tetap `[ ]` dan wajib aksi manusia. Tidak ada klaim verifikasi produksi.
- Dokumen produk tetap sumber kebenaran: `docs/PRD.md`, `docs/domain-rules.md`, `docs/database.md`, `docs/security.md`, `docs/testing.md`, `docs/architecture.md`, `docs/adr/*`.

> Peringatan: `AGENTS.md` bagian "Baseline and framework quirks" sudah **stale** (menyebut SQLite, baseline merah, "No CI", "JS/JSX"). Kondisi nyata: PostgreSQL, baseline hijau, CI ada, frontend TypeScript. Jangan percaya klaim lama itu.

## 1. Overview & tech stack

Eventra = manajemen event + tiket QR gratis (MVP tanpa pembayaran).

| Lapisan | Versi terpasang |
| --- | --- |
| PHP | ^8.3 |
| Laravel | ^13.17 |
| Inertia Laravel / React | ^3.8 / ^3.11 |
| React | ^19.3 |
| Tailwind CSS | ^4 |
| Vite | ^8 |
| TypeScript | ^7 (typecheck aktif) |
| PHPUnit | ^12.5 |
| Database | PostgreSQL (dev `eventra`, test `eventra_test`, CI `postgres:17`) |

Paket domain: `laravel/fortify` (auth), `inertiajs/inertia-laravel`. QR memakai `bacon/bacon-qr-code` yang sudah ikut terpasang lewat Fortify — **jangan tambah dependency baru** tanpa persetujuan.

Arsitektur: modular monolith, Inertia sebagai transport (tanpa REST API terpisah), logika bisnis di `app/Actions/*`.

## 2. Fitur yang sudah selesai

- **E0 Foundation** — Inertia+React+TS, PostgreSQL/UTC, Pint, PHPUnit, CI (`.github/workflows/ci.yml`), brand assets.
- **E1 Identity** — Fortify (register, reset password, email verification), organizer onboarding/dashboard/profile, capability authorization, admin bootstrap command.
- **E2 Event lifecycle** — kategori, event CRUD organizer, draft→publish→cancel, halaman publik `/events` (search/filter/pagination) dan detail `/events/{slug}`.
- **E3 Registration & ticketing** — registrasi aman kapasitas, tiket otomatis, token QR HMAC, wallet tiket `/my/tickets` + detail QR, hardening status publik, test konkurensi PostgreSQL.
- **E4.1 Event staff assignments** — organizer/platform admin dapat assign user terdaftar per event lewat `/organizer/events/{event}/staff`, unique `(event_id, user_id)`, aktor assignment dari `auth()`.
- **E4.2 Ticket verification** — action read-only `VerifyTicket` mengubah raw token menjadi outcome `valid`, `already_checked_in`, `invalid`, `revoked`, `wrong_event`, atau `cancelled`; belum mengubah status atau menulis `check_ins`.
- **E4.3 Atomic check-in** — `CheckInTicket` melakukan lock baris tiket, transisi `valid → checked_in`, dan menulis audit `check_ins` (aktor, event, timestamp, method `qr|manual`) dalam satu transaksi. Test konkurensi PostgreSQL membuktikan hanya satu scan yang menang.
- **E4.4 Check-in console** — `GET|POST /organizer/events/{event}/check-in` merender halaman scanner + input referensi manual. Otorisasi `EventPolicy::checkIn` (organizer pemilik, platform admin, staff yang di-assign). Hasil check-in dikirim sebagai flash `check_in_result`; tiket event lain (`wrong_event`) tidak membocorkan referensi/nama attendee.
- **E4.5 Outcome & authorization tests** — `CheckInOutcomeTest` (revoked, cancelled, token dimodifikasi, referensi event lain, duplikat oleh staff berbeda tetap memakai aktor/timestamp pertama, field status/method/actor tidak bisa di-override dari request) dan `CheckInAuthorizationTest` (staff event lain, organizer lain, user tanpa assignment, staff tidak boleh kelola staff, admin bisa check-in).
- **E5.1 Organizer dashboard metrics** — `/organizer` menampilkan total event/published, registrasi confirmed, total check-in, dan kapasitas terpakai. Semua angka dihitung dari data tersimpan dan di-scope ke event milik profil organizer (bukan event organizer lain). Utilisasi = registrasi confirmed pada event non-cancelled yang punya `capacity` dibagi total `capacity` event tersebut; `null` jika belum ada kapasitas. Empty state tampil saat belum punya event.
- **E5.2 Participant list and search** — `/organizer/events/{event}/participants` menampilkan peserta per event untuk owner/platform admin, dengan pencarian nama/email case-insensitive, pagination, waktu timezone event, dan payload tiket aman tanpa token/hash QR.
- **E5.3 Authorized CSV export** — `/organizer/events/{event}/participants/export` mengunduh CSV event-scoped dengan filter pencarian yang sama, field aman, dan netralisasi formula spreadsheet.
- **E5.4 Confirmation notification** — registrasi sukses mengantrekan `RegistrationConfirmed` setelah commit; email memuat waktu event dalam timezone event, lokasi atau label online, referensi tiket, dan tautan tiket, tanpa token/hash QR atau `online_url`. Registrasi yang ditolak tidak mengirim notifikasi.
- **E5.5 Event analytics** — `/organizer/events/{event}/analytics` menampilkan metrik per event dari data tersimpan (registrasi confirmed/cancelled, utilisasi kapasitas, jumlah tiket per status, total dan rate check-in) untuk owner/platform admin lewat `EventPolicy::viewAnalytics`; empty state dan progres kapasitas/check-in tersedia, tanpa token/hash QR atau `online_url`.
- **E6.1 Category administration** – `/admin/categories` (index, create, edit, update) untuk platform admin: daftar kategori dengan jumlah event dan aktivitas terbaru, form dengan slug opsional yang dibuat unik otomatis, aktivasi/deaktivasi tanpa menghapus (event lama tetap tertaut), serta audit `activity_logs` untuk create/update dengan aktor dan metadata before/after. Kategori aktif tetap menjadi sumber filter publik dan form event organizer.
- **E6.2 Event/user moderation** – `/admin/events` untuk platform admin: daftar event dengan organizer, jadwal, jumlah registrasi, filter pencarian/status, dan aktivitas pembatalan terbaru; cancel hanya untuk draft/published dengan alasan wajib (maks 500 karakter), event terminal ditolak, `published_at` dipertahankan, dan audit `event.cancelled` mencatat aktor, alasan, status sebelum/sesudah. `/admin/users` untuk platform admin: daftar akun dengan flag admin/organizer/unverified/suspended, filter pencarian/status, suspend dengan alasan wajib dan reinstate dengan audit `user.suspended`/`user.reinstated`; suspend/reinstate terhadap diri sendiri atau platform admin lain ditolak. Akun suspended ditolak saat login dan di-logout dari sesi aktif; reinstate memulihkan akses. Field moderasi tidak mass-assignable.
- **E6.3 Responsive/accessibility review** – audit seluruh shell/halaman publik, auth, tiket, organizer, dan admin: kontras token AA di light/dark (`--subtle` light `#5b677a`, `--control-line` untuk border field/button/checkbox, hover primary dark `#5f5ff0`), skip target `main` fokusable + `scroll-padding-top`, header app sticky hanya `lg+`, input mobile 16px + `min-w-0`, `aria-describedby` search events, focus ring seragam untuk button/link, target 44px untuk link auth standalone, `autoFocus` hanya fine pointer (`lib/focus.ts`), dan inline form cancel/suspend mengelola fokus awal/Escape/return focus. Tanpa dependency atau browser E2E baru.

- **E6.4 Security review** — middleware global `SecurityHeaders` (`X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `Cache-Control: no-store, private`); rate limit login, registrasi akun, forgot/reset password, registrasi event, dan validasi check-in (invalid/wrong-event 10/menit per aktor+event + warning log tanpa kode/token); sesi `secure` default mengikuti `APP_URL` HTTPS; dokumentasi flag produksi, retensi/penghapusan akun, dan keterbatasan upload. `SecurityReviewTest` mencakup header, throttling, dan log abuse.
- **E6.5 Deployment/operations configuration** — `docs/deployment.md` dan `docs/observability.md` mencakup environment/secrets produksi, build/release, queue worker Supervisor, cron scheduler, monitoring `/up`, backup/restore PostgreSQL, rollback, dan insiden; `routes/console.php` menjadwalkan `queue:monitor default --max=1000` tiap 5 menit serta prune failed jobs/batches harian; `AppServiceProvider` mengecek PostgreSQL + cache saat `DiagnosingHealth` dan mencatat warning `QueueBusy` (connection/queue/size); `RegistrationConfirmed` memakai 3 tries + backoff 60s/300s; `config/trustedproxy.php` + `TRUSTED_PROXIES` di `.env.example`. `OperationalReadinessTest` mencakup health endpoint, daftar schedule, log backlog, dan atribut retry. Tidak ada deployment/backup/restore produksi yang dijalankan.
- **E6.6 Acceptance suite & release checklist (repo-side)** — gap acceptance FR-007 ditutup: payload ticket wallet list dan ticket detail membawa status event (`event_status`/`event.status`), dan UI menampilkan badge teks **`Event cancelled`** terpisah dari badge status tiket (`TicketWalletTest::test_cancelled_events_are_marked_in_the_wallet_and_ticket_detail`). Acceptance suite HTTP-level ada di `tests/Feature/AcceptanceJourneyTest.php` (3 test, 248 assertion): organizer membuat dan mempublikasikan event, assign staff, attendee terverifikasi mendaftar dan mendapat tiket dengan payload wallet/detail aman, staff yang di-assign check-in, scan kedua `already_checked_in` dengan satu baris `check_ins`, serta penolakan batas otorisasi/IDOR organizer/staff/attendee/guest/unverified. `docs/deployment.md` release checklist diisi dengan bukti local/CI dan status jujur; item khusus produksi tetap `[ ]` pending aksi manusia, jadi tidak ada klaim deployment, backup/restore, HTTPS/cookie, atau secrets produksi sudah diverifikasi.

## 3. Lokasi file penting

### Events
- `app/Actions/Events/CreateEvent.php`, `UpdateEvent.php`, `PublishEvent.php`, `CancelEvent.php`
- `app/Actions/Categories/CreateCategory.php`, `UpdateCategory.php` — transaksi create/update + audit `activity_logs`
- `app/Http/Controllers/Organizer/EventController.php` (termasuk `EventAnalyticsController.php` untuk analytics per event)
- `app/Http/Controllers/Admin/CategoryController.php` – index/create/store/edit/update kategori untuk platform admin
- `app/Http/Controllers/Admin/EventModerationController.php`, `app/Http/Controllers/Admin/UserModerationController.php` – moderasi event/user untuk platform admin
- `app/Actions/Users/{SuspendUser,ReinstateUser}.php` – transaksi moderasi akun + audit `activity_logs`
- `app/Actions/Fortify/EnsureAccountIsNotSuspended.php`, `app/Http/Middleware/EnsureAccountIsActive.php` – penolakan login dan invalidasi sesi akun suspended
- `app/Policies/UserPolicy.php` – aturan suspend/reinstate (bukan diri sendiri/platform admin)
- `app/Models/ActivityLog.php` — log aktivitas administratif (`actor_id`, `event_id`, `action`, `subject_type`, `subject_id`, `metadata`)
- `app/Http/Requests/StoreEventRequest.php`, `UpdateEventRequest.php`, `Concerns/ValidatesEventInput.php`
- `app/Policies/EventPolicy.php`
- `app/Models/Event.php`, `app/Enums/EventStatus.php`, `app/Enums/EventType.php`

### Registrasi & tiket
- `app/Actions/Registrations/RegisterForEvent.php` — lock baris event, cek window/kapasitas/duplikat, buat registrasi + tiket dalam satu transaksi, lalu antrekan notifikasi konfirmasi setelah commit
- `app/Notifications/RegistrationConfirmed.php` — notifikasi mail queued dengan waktu timezone event, lokasi/online label, referensi tiket, dan tautan wallet; tanpa token/hash QR atau `online_url`
- `app/Actions/Tickets/IssueTicket.php`, `TicketToken.php`, `RenderTicketQrCode.php`
- `app/Http/Controllers/Public/RegistrationController.php`
- `app/Http/Controllers/Attendee/TicketController.php`
- `app/Policies/TicketPolicy.php`
- `app/Models/Registration.php`, `app/Models/Ticket.php`

### Public discovery
- `app/Http/Controllers/Public/EventController.php` (index + show + `registrationStatus()`)
- `app/Http/Requests/BrowseEventsRequest.php`

### Event staff
- `app/Actions/EventStaff/AssignEventStaff.php`
- `app/Http/Controllers/Organizer/EventStaffController.php`
- `app/Http/Requests/AssignEventStaffRequest.php`
- `app/Policies/EventPolicy.php` (`manageStaff`)
- `app/Models/EventStaff.php`

### Check-in
- `app/Actions/CheckIn/VerifyTicket.php` — read-only token verification + shared `classify()`
- `app/Actions/CheckIn/CheckInTicket.php` — atomic lock, status transition, audit insert; menerima token QR atau `public_reference` (manual fallback)
- `app/Http/Controllers/Organizer/EventCheckInController.php` + `app/Http/Requests/CheckInTicketRequest.php` — halaman console + aksi check-in
- `app/Enums/TicketVerificationOutcome.php`, `app/Enums/CheckInMethod.php`
- `app/Models/CheckIn.php`
- `tests/Fixtures/check_in_ticket.php`, `tests/Feature/PostgresCheckInConcurrencyTest.php`, `tests/Feature/CheckInPageTest.php`, `tests/Feature/CheckInOutcomeTest.php`, `tests/Feature/CheckInAuthorizationTest.php`

### Security & operations
- `app/Http/Middleware/SecurityHeaders.php` — header keamanan global + `no-store, private`
- `app/Http/Middleware/ThrottleAuthRequests.php` — rate limit Fortify register/forgot/reset via named limiter
- `app/Providers/FortifyServiceProvider.php`, `app/Providers/AppServiceProvider.php` — definisi limiter (`login`, `register`, `password-reset-request`, `password-reset`, `event-registration`), health check PostgreSQL/cache, dan warning `QueueBusy`
- `config/session.php`, `config/trustedproxy.php`, `.env.example` — default cookie `secure` untuk HTTPS, trusted proxies, dan catatan konfigurasi produksi
- `routes/console.php` — scheduled queue monitoring dan pruning
- `app/Notifications/RegistrationConfirmed.php` — retry 3x + backoff 60s/300s
- `docs/deployment.md`, `docs/observability.md` — runbook deployment, backup/restore, monitoring, rollback, insiden
- `tests/Feature/SecurityReviewTest.php`, `tests/Feature/OperationalReadinessTest.php` — test header/rate limit/log abuse dan kesiapan operasi
- `tests/Feature/AcceptanceJourneyTest.php` — acceptance journey HTTP-level inti + batas otorisasi/IDOR (3 test, 248 assertion)
- `docs/deployment.md` §Release checklist — status bukti local/CI vs item produksi yang belum diverifikasi (tetap `[ ]` sampai aksi manusia)

### Identity & organizer
- `app/Actions/Fortify/{CreateNewUser,ResetUserPassword,PasswordValidationRules}.php`
- `app/Providers/FortifyServiceProvider.php`, `config/fortify.php`
- `app/Http/Controllers/Organizer/{Dashboard,Onboarding,Profile}Controller.php`
- `app/Policies/OrganizerProfilePolicy.php`
- `app/Console/Commands/CreatePlatformAdmin.php` → `php artisan eventra:create-admin {email}`
- `app/Http/Middleware/HandleInertiaRequests.php` — shared props `auth.user`, `flash`

### Frontend entry
- `resources/js/app.tsx` — **sengaja** memanggil `createInertiaApp()` tanpa resolver manual; `@inertiajs/vite` menyuntik import halaman
- `resources/views/app.blade.php` — memakai `<x-inertia::head />` dan `<x-inertia::app />`
- `vite.config.js`, `tsconfig.json`, `resources/css/app.css`

## 4. Database

Semua timestamp `timestampTz`, disimpan UTC. Timezone event disimpan sebagai string IANA di `events.timezone` dan dipakai saat render.

| Migration | Tabel |
| --- | --- |
| `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions` |
| `2026_12_08_133339_create_organizer_profiles_table.php` | `organizer_profiles` |
| `2026_12_08_133342_add_is_platform_admin_to_users_table.php` | kolom `users.is_platform_admin` |
| `2026_12_08_133343_add_lower_email_unique_index_to_users_table.php` | unique index `lower(email)` |
| `2026_12_09_005629_create_categories_table.php` | `categories` |
| `2026_12_09_010549_create_events_table.php` | `events` |
| `2026_12_10_050704_create_registrations_table.php` | `registrations` |
| `2026_12_10_050705_create_tickets_table.php` | `tickets` |
| `2026_12_15_040112_create_event_staff_table.php` | `event_staff` |
| `2026_12_15_042340_create_check_ins_table.php` | `check_ins` |
| `2026_12_17_141721_create_activity_logs_table.php` | `activity_logs` |
| `2026_12_19_024413_add_moderation_fields_to_users_table.php` | kolom `users.suspended_at`, `users.suspension_reason`, index `suspended_at` |

**Relasi**
- `users` 1–1 `organizer_profiles` (cascade delete), 1–N `registrations` (`attendee_id`)
- `organizer_profiles` 1–N `events` (cascade delete)
- `categories` 1–N `events` (`nullOnDelete`), `events` 1–N `registrations` (cascade), `registrations` 1–1 `tickets` (cascade)
- `events` 1–N `event_staff` (cascade), `users` 1–N `event_staff` sebagai staff dan sebagai `assigned_by`
- `events` 1–N `check_ins` (cascade), `tickets` 1–1 `check_ins` (cascade), `users` 1–N `check_ins` sebagai `checked_in_by`
- `activity_logs`: `actor_id` FK nullable (`nullOnDelete` users), `event_id` FK nullable (`nullOnDelete` events), `action`, `subject_type`, `subject_id` nullable, `metadata` JSONB nullable, `created_at`; index `(subject_type, subject_id)` dan `(actor_id, created_at)`

**Kolom penting**
- `events`: `organizer_profile_id`, `category_id`, `title`, `slug` (unique), `summary`, `description`, `cover_image_path`, `event_type`, `venue_name`, `venue_address`, `online_url`, `starts_at`, `ends_at`, `timezone`, `registration_opens_at`, `registration_closes_at`, `capacity`, `status`, `published_at`, `cancelled_at`. Index: `(status, starts_at)`, `(category_id, starts_at)`, `(organizer_profile_id, starts_at)`.
- `registrations`: `event_id`, `attendee_id`, `status`, `registered_at`, `cancelled_at`. **Unique `(event_id, attendee_id)`** (unconditional), index `(event_id, status)`, `(attendee_id, created_at)`, CHECK `status IN ('confirmed','cancelled')`.
- `tickets`: `registration_id` (unique), `public_reference` (unique, 32), `qr_token_hash` (unique, 64), `status`, `issued_at`, `checked_in_at`, CHECK `status IN ('valid','checked_in','revoked')`.
- `organizer_profiles`: `user_id` (unique), `display_name`, `description`, `logo_path`.
- `event_staff`: `event_id`, `user_id`, `assigned_by` (users), timestamps. Unique `(event_id, user_id)`, index `user_id`.
- `check_ins`: `ticket_id` (**unique**), `event_id`, `checked_in_by` (users), `checked_in_at`, `method`, timestamps. Index `(event_id, checked_in_at)`, CHECK `method IN ('qr','manual')`.

**Enum values** (`app/Enums/`)
- `EventStatus`: `draft`, `published`, `cancelled`, `completed`
- `EventType`: `in_person`, `online`
- `RegistrationStatus`: `confirmed`, `cancelled`
- `TicketStatus`: `valid`, `checked_in`, `revoked`
- `TicketVerificationOutcome`: `valid`, `already_checked_in`, `invalid`, `revoked`, `wrong_event`, `cancelled`
- `CheckInMethod`: `qr`, `manual`

**Factory states** (pakai ini di test, jangan set manual)
- `EventFactory`: `->published()`, `->online()`
- `RegistrationFactory`: `->cancelled()`
- `TicketFactory`: `->checkedIn()`, `->revoked()`
- `UserFactory`: `->unverified()`, `->platformAdmin()`, `->suspended()`
- `CategoryFactory`, `OrganizerProfileFactory`, `EventStaffFactory`, `CheckInFactory` (`->manual()`)

## 5. Route (`routes/web.php` + Fortify)

Publik:
- `GET /` → `home`
- `GET /events` → `events.index`
- `GET /events/{event:slug}` → `events.show`

Grup `auth` + `verified`:
- `POST /events/{event:slug}/register` → `events.register`
- `GET /my/tickets` → `tickets.index` (`?filter=upcoming|past`)
- `GET /my/tickets/{ticket:public_reference}` → `tickets.show` (owner-only via `TicketPolicy`)

Organizer:
- `GET /organizer` → `organizer.dashboard`
- `GET|POST /organizer/onboarding` → `organizer.onboarding[.store]`
- `GET /organizer/profile/{organizerProfile}/edit`, `PUT /organizer/profile/{organizerProfile}` → `organizer.profile.*`
- `GET /organizer/events`, `GET /organizer/events/create`, `POST /organizer/events`, `GET /organizer/events/{event}/edit`, `PUT /organizer/events/{event}`, `POST .../publish`, `POST .../cancel`
- `GET /organizer/events/{event}/analytics` → `organizer.events.analytics` (owner/platform admin via `EventPolicy::viewAnalytics`)
- `GET /organizer/events/{event}/participants` → `organizer.events.participants.index` (`?q=`; owner/platform admin via `EventPolicy::viewParticipants`)
- `GET /organizer/events/{event}/participants/export` → `organizer.events.participants.export` (`?q=`; CSV download, otorisasi dan scoping sama)
- `GET|POST /organizer/events/{event}/staff` → `organizer.events.staff.index|store`
- `DELETE /organizer/events/{event}/staff/{eventStaff}` → `organizer.events.staff.destroy`
- `GET|POST /organizer/events/{event}/check-in` → `organizer.events.check-in.index|store` (POST di-throttle `60,1` + batas invalid scan `10/menit` per aktor+event)

Admin (gate `access-platform-admin`):
- `GET /admin` → `admin.dashboard`
- `GET /admin/categories` → `admin.categories.index`
- `GET /admin/categories/create`, `POST /admin/categories` → `admin.categories.create|store`
- `GET /admin/categories/{category}/edit`, `PUT /admin/categories/{category}` → `admin.categories.edit|update`
- `GET /admin/events` -> `admin.events.index`
- `POST /admin/events/{event}/cancel` -> `admin.events.cancel`
- `GET /admin/users` -> `admin.users.index`
- `POST /admin/users/{user}/suspend` -> `admin.users.suspend`
- `POST /admin/users/{user}/reinstate` -> `admin.users.reinstate`

Fortify (tanpa prefix, `config/fortify.php`): `/login`, `/logout`, `/register`, `/forgot-password`, `/reset-password/{token}`, `/email/verify`, `/email/verify/{id}/{hash}`, `/email/verification-notification`, `/user/confirm-password`, `/user/confirmed-password-status`. Hanya `registration`, `resetPasswords`, `emailVerification` aktif.

Catatan: route organizer sengaja **tidak** dibatasi middleware role; otorisasi lewat Policy/Gate. Route publik dan tiket memakai slug/public reference; route organizer internal memakai ID event (mis. edit, staff, check-in, participants) dan tetap diotorisasi server-side.

## 6. Frontend yang bisa dipakai ulang

- Layout: `resources/js/layouts/AppLayout.tsx` (prop `title`, `children`; nav auth-aware; render `flash.success/error`; skip link), `AuthLayout.tsx`.
- Primitif UI: `components/ui/{Alert,Badge,Button,Card,EmptyState,FormField,Input,Pagination,Select,StatCard,Textarea,ThemeToggle}.tsx`; helper kelas bersama di `lib/styles.ts`; helper `isFinePointer()` di `lib/focus.ts`; tema di `lib/theme.ts` (`localStorage` key `eventra-theme`, fallback `prefers-color-scheme`, sinkron ke `data-theme` + `theme-color`).
- Events: `components/events/{EventContextNav,EventForm,EventLifecycleActions,EventStatusBadge,PublicEventCard}.tsx`.
- Lain: `components/EventraLogo.tsx` (`tone="auto"` mengikuti color scheme), `lib/cn.ts`, `types/index.ts` (semua tipe props Inertia ada di sini — tambahkan tipe baru di file ini).
- Halaman: `pages/Home.tsx`, `pages/auth/*`, `pages/events/{Index,Show}.tsx`, `pages/organizer/*`, `pages/tickets/{Index,Show}.tsx`, `pages/admin/Dashboard.tsx`, `pages/admin/categories/{Index,Create,Edit}.tsx`, `pages/admin/events/Index.tsx`, `pages/admin/users/Index.tsx`, `pages/organizer/events/{Analytics,Participants,Staff,CheckIn}.tsx`.
- Komponen admin: `components/admin/AdminNav.tsx`, `components/admin/CategoryForm.tsx`.

Konvensi halaman: folder `resources/js/pages` **lowercase**; nama prop Inertia harus cocok dengan `Inertia::render('tickets/Index', [...])`. Komponen memakai default export. Styling Tailwind 4 memakai token CSS semantik di `resources/css/app.css`; light mode default dan dark mode memakai override `:root[data-theme='dark']`, diatur oleh `ThemeToggle` (tersedia di header publik, app, dan auth) dengan inisialisasi awal mengikuti `prefers-color-scheme`. Jangan menambah kelas `dark:` atau palet `slate`/`indigo` hard-coded baru di halaman. Komponen interaktif wajib punya `focus-visible` state dan target minimal 44px; form field/button/checkbox memakai border `--control-line` (bukan `--line-strong`); teks sekunder memakai `--muted`/`--subtle`; `autoFocus` hanya untuk primary input di fine-pointer (`isFinePointer()`); inline form wajib return focus ke pemicu saat ditutup.

## 7. Konvensi & keputusan arsitektur

- Controller tipis; multi-step logic di `app/Actions/*` dibungkus `DB::transaction`.
- Validasi di Form Request; otorisasi di Policy/Gate; aktor selalu dari `auth()`/`$request->user()`, tidak pernah dari input.
- Model memakai atribut `#[Fillable]` / `#[Hidden]` (bukan `$fillable`). Field kepemilikan/status/timestamp tidak mass-assignable.
- Enum PHP untuk status; label UI di method `label()`.
- PHPDoc array shapes untuk payload controller/action; deskriptif naming.
- Format: `vendor/bin/pint --dirty --format agent`. Test: PHPUnit class (bukan Pest), `php artisan test --compact`.
- Free tickets only. Tidak ada REST API.
- ADR: `docs/adr/0002` (Inertia, no separate API), `0004` (PostgreSQL/UTC), `0005` (capability authorization), `0006` (token tiket HMAC).

**Aturan domain yang sudah diterapkan**
- Registrasi hanya jika `now >= registration_opens_at`, `now < registration_closes_at`, event `published`, `now < ends_at`, kapasitas belum penuh; hanya `confirmed` yang dihitung.
- Duplikat per `(event_id, attendee_id)`; pelanggaran unique dipetakan ke error validasi `registration` yang sama.
- Tiket selalu dibuat dalam transaksi registrasi.
- Token QR: `v1.` + base64url HMAC-SHA-256 dari `v1:ticket:{public_reference}` dengan `APP_KEY`; **hanya `sha256(token)`** yang disimpan; token di-render ulang saat dibuka wallet. Rotasi `APP_KEY` membatalkan token lama.
- `online_url` tidak pernah dikirim ke halaman publik maupun wallet.
- Detail event publik: status registrasi `open | not_open | closed | cancelled`; `closed` dipakai untuk event berakhir, kapasitas penuh, window tutup/tidak ada.
- Staff assignment: hanya organizer pemilik event atau platform admin (`EventPolicy::manageStaff`); staff harus user terdaftar, unik per `(event_id, user_id)`, `assigned_by` diambil dari `auth()`.
- Verifikasi tiket check-in dilakukan per event: lookup hanya lewat `sha256(token)`, event dicek sebelum status tiket, lalu urutan hasil `invalid → wrong_event → revoked → already_checked_in → cancelled → valid`. `VerifyTicket` tidak menulis apa pun.
- Check-in atomik: `CheckInTicket` mengunci baris tiket (`lockForUpdate`) di dalam transaksi, memakai ulang `VerifyTicket::classify()`, lalu mengisi `tickets.status/checked_in_at` dan `check_ins` (unique `ticket_id`) dalam transaksi yang sama. Pemindaian kedua menghasilkan `already_checked_in`; unique constraint menjadi pengaman terakhir.
- Input check-in menerima token QR `v1.*` (method `qr`) atau `public_reference` 10 karakter yang di-uppercase (method `manual`). Otorisasi `/organizer/events/{event}/check-in` lewat `EventPolicy::checkIn`; staff hanya bisa event yang di-assign, dan halaman editor tetap hanya untuk organizer/admin.
- Payload hasil check-in tidak pernah memuat `online_url`, token mentah, atau detail tiket event lain.
- Participant list per event: hanya organizer pemilik atau platform admin (`EventPolicy::viewParticipants`); staff check-in, organizer lain, user tanpa profil, guest, dan akun belum terverifikasi ditolak. Mencakup registrasi `confirmed` dan `cancelled`. Pencarian case-insensitive pada nama/email attendee dengan wildcard `%`/`_` di-escape dan `q` maks 100 karakter. Payload hanya memuat field aman (nama, email, status/waktu registrasi dalam timezone event, `public_reference` tiket, status tiket, waktu check-in) tanpa token QR, hash token, atau `online_url`.
- CSV participant export memakai `EventPolicy::viewParticipants`, query event yang sama, dan filter `q` yang sama; output streamed `text/csv; charset=UTF-8` dengan header aman, field tanpa token/hash QR atau `online_url`, timestamp timezone event, serta sel yang diawali `=`, `+`, `-`, `@`, tab, atau CR dinetralkan dengan apostrof di depan.
- Event analytics: hanya owner event atau platform admin (`EventPolicy::viewAnalytics`); semua angka dihitung dari baris tersimpan yang di-scope ke `event_id` (registrasi confirmed/cancelled, kapasitas, status tiket, check-in), rate check-in = check-in / registrasi confirmed (`null` bila belum ada confirmed), utilisasi kapasitas `null` bila event tanpa kapasitas; payload tidak memuat token/hash QR atau `online_url`.
- Category administration: hanya platform admin (middleware `access-platform-admin` + `StoreCategoryRequest`/`UpdateCategoryRequest::authorize`). Slug opsional; bila kosong dibuat dari nama dan diberi suffix unik saat bentrok, sedangkan update dengan slug kosong mempertahankan slug lama. Kategori tidak dihapus, hanya dinonaktifkan (`is_active=false`) sehingga event lama tetap tertaut; kategori nonaktif tidak muncul di filter publik maupun form event organizer. Setiap create/update menulis `activity_logs` (`category.created`/`category.updated`, aktor dari `auth()`, metadata before/after tanpa rahasia) dalam transaksi yang sama.
- Moderation: hanya platform admin (middleware `access-platform-admin` + Policy/Form Request). Event moderation hanya membatalkan `draft`/`published` dengan alasan wajib (maks 500), menolak event terminal, mempertahankan `published_at`, dan menulis `event.cancelled` (aktor, alasan, status sebelum/sesudah) dalam transaksi; pembatalan organizer juga dicatat tanpa alasan. `UserPolicy` menolak suspend/reinstate diri sendiri atau platform admin lain; suspend/reinstate menulis `user.suspended`/`user.reinstated` dengan metadata aman. `users.suspended_at`/`suspension_reason` tidak mass-assignable. Login menolak akun suspended lewat pipeline Fortify (`EnsureAccountIsNotSuspended`), dan middleware web `EnsureAccountIsActive` me-logout serta menginvalidasi sesi akun suspended pada request berikutnya. Reinstate menghapus `suspended_at`/`suspension_reason` dan memulihkan login.
- Notifikasi konfirmasi registrasi dikirim sebagai mail queued setelah transaksi registrasi commit. Email hanya memuat data event/tiket yang aman (waktu dalam timezone event, lokasi atau label online, `public_reference`, tautan wallet) dan tidak memuat token QR mentah, hash token, atau `online_url`. Registrasi yang gagal tidak mengirim notifikasi; wallet tetap menjadi sumber akses tiket jika email gagal.
- Wallet tiket: event berstatus `cancelled` ditandai jelas di daftar dan detail tiket (payload membawa status event; UI menampilkan badge teks `Event cancelled`) tanpa mengubah status tiket.

## 8. Keterbatasan & pekerjaan tersisa

- **E4.1–E4.5, E5.1–E5.5, E6.1–E6.6 sudah ada di repo** (check-in lengkap dengan audit, test outcome/otorisasi; dashboard organizer dengan metrics nyata; participant list/search per event dengan akses owner/admin; CSV export terotorisasi dengan data minimal; notifikasi konfirmasi registrasi queued dengan data aman; event analytics per event dengan akses owner/admin; category administration dengan audit log; event/user moderation dengan audit dan enforcement suspend; responsive/accessibility review; security review; konfigurasi deployment/backup/queue/scheduler/monitoring; penandaan event cancelled di wallet/detail; acceptance suite HTTP `AcceptanceJourneyTest`; release checklist dengan status bukti). Item khusus produksi di checklist tetap belum diverifikasi dan butuh aksi manusia — itu bukan berarti deployment sudah dilakukan.
- Rate limiting: login, registrasi akun, forgot/reset password, registrasi event, dan check-in sudah di-throttle; invalid scan check-in dibatasi per aktor+event. Halaman tiket, participant list, dan CSV export (read-only) belum di-throttle.
- Email tiket & notifikasi konfirmasi baru dikirim lewat queue; email verifikasi/reset tetap via Fortify. Pengiriman aktual bergantung pada queue worker dan konfigurasi mail.
- E6.5/E6.6 hanya mengonfigurasi kode/dokumen, menguji health endpoint/schedule/retry/acceptance HTTP secara lokal + CI; belum ada deployment produksi, backup, atau restore yang benar-benar dijalankan. E6.4 adalah security review kode/konfigurasi + test, belum ada audit penetrasi eksternal; E6.3 adalah review kode/statis, belum ada klik-through browser atau pengujian screen reader yang diklaim. Data retention/account deletion dan upload validation tetap prasyarat sebelum produksi/fitur upload; item tersebut dan item produksi lain ada di `docs/deployment.md` release checklist dan tetap `[ ]`.
- Test konkurensi (`tests/Feature/PostgresRegistrationConcurrencyTest.php` + fixture registrasi, `tests/Feature/PostgresCheckInConcurrencyTest.php` + `tests/Fixtures/check_in_ticket.php`) butuh PostgreSQL, `PHP_BINARY`, dan menambah ~5–10 detik per test; memakai `DatabaseTruncation` karena `RefreshDatabase` membungkus transaksi.
- Tidak ada automated frontend test, ESLint, atau Prettier. Jangan klaim menjalankannya. Acceptance suite E6.6 adalah HTTP-level Laravel feature test, bukan browser E2E; tidak ada browser click-through, screen reader, atau E2E runner yang dijalankan.
- `tests/TestCase.php` tidak mengaktifkan `RefreshDatabase` global — trait dipilih per test.
- `docs/database.md` menargetkan PostgreSQL; SQLite tidak dipakai di mana pun.
- Baseline `HomePageTest`/suite hijau; jika ada kegagalan, itu regresi baru.

## 9. Untuk session berikutnya

1. Baca `docs/backlog.md`, lalu `docs/PRD.md` (§7 FR dan §11 MVP release criteria), `docs/testing.md`, `docs/deployment.md` (release checklist), `docs/domain-rules.md`, `docs/security.md`, dan `docs/architecture.md` sebelum memulai pekerjaan baru.
2. E6.6 sudah selesai di repo: PR #14 menutup gap FR-007, PR #16 menambah `tests/Feature/AcceptanceJourneyTest.php` (3 test, 248 assertion) untuk journey inti HTTP + batas otorisasi/IDOR, dan `docs/deployment.md` release checklist sudah diisi dengan bukti local/CI serta status jujur. Item khusus produksi (deployment, backup/restore PostgreSQL, migration backup, HTTPS/secure cookie, trusted proxy, secrets, retensi/penghapusan akun, queue worker/scheduler/monitoring produksi, storage permission, smoke staging/produksi, konfirmasi rollback) tetap `[ ]` dan wajib aksi manusia; jangan centang atau klaim terverifikasi tanpa aksi manusia. Untuk pekerjaan berikutnya, mulai dari `origin/main` di branch fitur baru lalu PR; pertahankan pola controller tipis + Form Request + Policy/Gate.
3. Migration baru harus additive/reversible; **jangan edit migration yang sudah dijalankan**.
4. Perintah penting:
   - `composer run dev` (serve + queue + vite)
   - `php artisan test --compact` / `php artisan test --compact --filter=...` (full suite terakhir: 327 passed, 2517 assertions)
   - `php artisan test --compact tests/Feature/AcceptanceJourneyTest.php` (3 passed, 248 assertions)
   - `vendor/bin/pint --dirty --format agent`
   - `npm run typecheck`, `npm run build`
   - `php artisan eventra:create-admin {email}` (opsional `--name=` / `--password=`; membuat atau mempromosikan user terverifikasi; belum ada akun admin di DB dev)
5. Mail lokal lewat Mailpit (`127.0.0.1:1025`, UI `http://localhost:8025`); test memakai `MAIL_MAILER=array`.
6. Setiap perubahan perilaku: update `docs/backlog.md` + dokumen terkait, tambah feature test (termasuk batas otorisasi/IDOR), lalu commit kecil per slice.
7. Laporkan hasil nyata: perintah yang dijalankan, jumlah test lulus/gagal, dan risiko. Jangan mengklaim pengecekan yang tidak dijalankan.
