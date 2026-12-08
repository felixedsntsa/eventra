# Eventra Domain Guidelines

- Read `docs/domain-rules.md` before changing event, registration, ticket, or check-in behavior.
- Capacity allocation and check-in must be transactional and concurrency-safe.
- Enforce ownership and staff assignment with Laravel Policies.
- Use UTC persistence and event IANA timezone for presentation.
- Never put personal data or raw token secrets in QR payloads.
- Do not add paid ticket functionality without an approved ADR and updated PRD.
- Update domain/database/testing documentation when invariants change.
