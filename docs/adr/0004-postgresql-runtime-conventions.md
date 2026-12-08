# ADR 0004: PostgreSQL runtime conventions

- Status: Accepted
- Date: 2026-12-08
- Supersedes: none

## Context

Eventra targets PostgreSQL, but the initial skeleton used SQLite for local development and
in-memory SQLite for tests. The local PostgreSQL 17.6 server defaults to the `Asia/Bangkok`
session timezone and the Windows-era `English_Indonesia.1252` libc collation. The product
requires UTC persistence, portable test behavior, and PostgreSQL-only features such as row
locking for capacity enforcement.

## Decision

1. **PostgreSQL is the database for development, testing, and CI.** SQLite is not a project
   database. It may only be used by isolated unit tests that do not depend on database
   behavior.
2. **Databases are created with ICU collation.** `eventra` and `eventra_test` are created from
   `template0` with `ENCODING 'UTF8'`, `LOCALE_PROVIDER icu`, `ICU_LOCALE 'und'`,
   `LC_COLLATE 'C'`, and `LC_CTYPE 'C'`.
3. **UTC is enforced at the connection level.** The `pgsql` connection sets
   `timezone` from `DB_TIMEZONE` (default `UTC`), and Laravel issues
   `set time zone 'UTC'` for every connection. Domain instants are stored with
   `timestamp with time zone`.
4. **Tests use a separate database.** `eventra_test` is configured in `phpunit.xml`; tests
   refuse to run unless the connection is PostgreSQL and the database name ends with `_test`.
   Credentials live in the gitignored `.env.testing` locally and in CI secrets/variables.
5. **Email uniqueness is case-insensitive by convention.** Emails are normalized to lowercase
   before storage and protected by a unique index on `lower(email)`. `citext` is not required
   for the MVP.
6. **Search uses `ILIKE` for the MVP.** Add a `pg_trgm` GIN index only when data volume
   justifies it; prefix btree indexes that rely on C ordering are not assumed.

## Consequences

- ICU collation provides portable, linguistically reasonable ordering but is slower than `C`
  and does not support prefix `LIKE` btree indexing; use trigram indexes for search.
- Raw `psql` sessions still inherit the server timezone (`Asia/Bangkok`); application data is
  unambiguous because instants use `timestamptz` and the application session is UTC.
- Recreating a database is required to change its collation; do it before data exists.
- Tests now require a reachable PostgreSQL server. CI provides a PostgreSQL 17 service.
- The empty pre-ICU `eventra` database is kept temporarily as `eventra_pre_icu`; it can be
  dropped once the ICU database is confirmed.

## Alternatives considered

- **C collation for everything plus application-level sorting.** Deterministic and fast, but
  user-facing ordering would need an explicit collation or PHP `intl` handling in every list.
- **`citext` for email uniqueness.** Adds an extension; a lowercase column convention plus a
  functional unique index is simpler.
- **SQLite for tests.** Rejected because it cannot prove row locking, check constraints, or
  PostgreSQL-specific behavior.
