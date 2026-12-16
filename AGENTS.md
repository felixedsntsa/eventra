<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>

# AGENTS.md — Eventra Engineering Contract

## Repo reality check
- Eventra is an event management + free QR-ticketing app. The installed majors are newer than most examples: Laravel 13, Inertia Laravel 3 / Inertia React 3, React 19, Tailwind 4, Vite 8, PHPUnit 12, PHP 8.3+. Verify in `composer.lock` and `package.json`; do not copy Laravel 10/11 or Inertia 1/2 APIs.
- `docs/` is the product source of truth; `README.md` is the stock Laravel readme. Start with `docs/PRD.md`, then `domain-rules.md` (lifecycle invariants), `database.md` (schema/indexes), `security.md`, `testing.md`, and `architecture.md`. ADRs live in `docs/adr/`.
- Code is still at backlog E0 (`docs/backlog.md`): skeleton + Inertia wiring only. No auth, events, registrations, tickets, or check-ins exist yet. Read the matching PRD/domain section before inventing schema.
- `.ai/rules/` does not exist. Project guidance is in `.ai/guidelines/eventra-domain.md` and `.ai/skills/eventra-implementation/SKILL.md`; Boost skills are in `.agents/skills/`.

## Commands
- `composer run dev` / `php artisan dev` — Pao (`laravel/pao`) runs `artisan serve`, `queue:listen`, and `npm run dev` together. Don't start three terminals manually.
- `npm run dev` / `npm run build` — Vite only.
- `php artisan test --compact` — full PHPUnit suite (this project does not use Pest).
- Single test: `php artisan test --compact --filter=testName`, or pass a file such as `php artisan test tests/Feature/FooTest.php`.
- `vendor/bin/pint --dirty --format agent` — format changed PHP after edits.
- `composer test` — clears config, then runs the suite.
- `composer run setup` — full bootstrap (install, `.env`, key, `migrate --force`, `npm install --ignore-scripts`, build).
- Local mail: Laragon Mailpit (SMTP `127.0.0.1:1025`, UI `http://localhost:8025`); `.env.example` defaults to it. Set `MAIL_MAILER=log` to write messages to `storage/logs/laravel.log` instead.
- `php artisan eventra:create-admin {email}` — create a verified platform administrator or promote an existing user; idempotent, never mass-assignable.
- No CI (`.github` absent), ESLint/Prettier, `tsconfig.json`, or JS typecheck exist. Do not claim those checks ran.

## Baseline and framework quirks
- The baseline suite is currently red: `GET /` returns 500 because `resources/views/welcome.blade.php` was deleted while `routes/web.php` still returns `view('welcome')`. Confirm the baseline before attributing a failure to your change.
- Local `.env` uses SQLite (`database/database.sqlite`); `phpunit.xml` forces in-memory SQLite; `docs/database.md` targets PostgreSQL. SQLite-passing tests do not prove `SELECT ... FOR UPDATE`/capacity concurrency behavior — those tests need a real PostgreSQL connection.
- Tests are PHPUnit classes in `tests/Feature` and `tests/Unit`; generate with `php artisan make:test --phpunit Name`. `tests/TestCase.php` does not enable `RefreshDatabase` by default.
- `resources/js/app.js` intentionally calls bare `createInertiaApp()`: the `@inertiajs/vite` plugin injects page imports. Do not add a manual `import.meta.glob` resolver.
- Put pages in `resources/js/pages` (lowercase). Vite also resolves `./Pages`, but Inertia's server-side lookup (used by `assertInertia`) only checks the lowercase path.
- `resources/views/app.blade.php` uses Inertia v3 Blade components `<x-inertia::head />` / `<x-inertia::app />`. Keep that pattern instead of v2 `@inertia`/`data-page` markup.
- Frontend is JS/JSX today; `docs/` require TypeScript but no TS toolchain is installed. Adding one is a foundation change — confirm with the human first.

## Non-negotiable rules (from `docs/`)
- Laravel owns validation, authorization, persistence, and workflow transitions. Inertia is transport only; React holds no authoritative business logic, and there is no separate REST API.
- Use Form Requests + Policies/Gates, thin controllers, and multi-step use cases in `app/Actions/*` wrapped in DB transactions. Derive the actor from `auth()`, never from request-supplied IDs.
- Registration: one active registration per attendee/event, capacity never exceeded under concurrency, ticket created in the same transaction. Check-in: atomic and exactly once; duplicate scans return `already_checked_in`.
- QR: cryptographically secure opaque token, store only the hash (`qr_token_hash`), no PII, never log raw tokens, no sequential public ticket IDs.
- Persist timestamps in UTC; store event timezone as an IANA string; render in the event timezone.
- Migrations must be additive/reversible; never edit an applied migration; no destructive production commands.
- Add feature tests for every workflow and authorization boundary; test IDOR by mutating route IDs.
- Free tickets only. Paid features require an approved ADR plus PRD change.
- Stay inside the assigned backlog slice; update `docs/backlog.md` and affected docs when behavior or invariants change.

## Verification and reporting
- Run focused tests after each change, the full suite before finishing, Pint on changed PHP, and `npm run build` for frontend changes. Inspect `git diff` for unrelated edits.
- Report exact commands and observed pass/fail results; never claim unexecuted checks.
- `orchestrator/` defines the external task contract and quality gates. Match its output shape: summary, files changed, decisions, commands + outcomes, risks, doc/backlog updates, blockers.

## Git Commit Attribution

When creating Git commits, always include the following co-author trailer:

`Co-authored-by: OpenCode <opencode-agent[bot]@users.noreply.github.com>`

Rules:
- Keep the current Git user as the primary author.
- Add OpenCode as a co-author.
- Do not change the Git user.name or user.email configuration.
- Do not add the trailer to commits that are not created with OpenCode.
