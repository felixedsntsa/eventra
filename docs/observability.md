# Observability and Operations

## Logging
- Use structured application logs where practical.
- Include correlation/request identifiers if supported by the chosen stack.
- Never log passwords, session cookies, API keys, raw QR tokens, or full payment data.
- Log important domain events: event published/cancelled, registration created/cancelled, ticket issued/revoked, check-in accepted/rejected (without token).

## Monitoring
Track:
- HTTP 5xx rate and latency.
- Queue backlog and failed jobs.
- Database availability, connection saturation, slow queries.
- Registration and ticket issuance failures.
- Check-in validation latency and rejection categories.
- Storage and email delivery failures.

## Recovery
- Automated PostgreSQL backups.
- Document restore test cadence.
- Queue retry/backoff and failed-job inspection.
- Deployment rollback procedure.
- Incident procedure for leaked/revoked ticket tokens.
