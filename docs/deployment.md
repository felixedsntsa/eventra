# Deployment Guide

## Environments
- Local: developer machine, local PostgreSQL, local mail catcher if configured.
- Staging: production-like configuration and isolated data.
- Production: HTTPS, managed/persistent PostgreSQL, durable storage, queue worker, scheduler.

## Environment
Configure through environment variables. Never commit `.env`.
Required categories:
- APP name/environment/key/url
- database connection/host/port/database/user/password
- session/cache/queue drivers
- mail transport
- filesystem disk and object storage credentials if used
- logging/error reporting credentials
- trusted proxy/HTTPS configuration

Do not copy secrets into AI prompts or issue descriptions.

## Release checklist
- [ ] Dependencies installed from lockfiles.
- [ ] Frontend production build succeeds.
- [ ] Tests and static checks pass.
- [ ] Migrations reviewed and backed up.
- [ ] Production APP_ENV=production and APP_DEBUG=false.
- [ ] HTTPS and secure cookies configured (`SESSION_SECURE_COOKIE=true`).
- [ ] Data retention and account deletion procedure approved.
- [ ] Queue worker and scheduler configured.
- [ ] Storage permissions and persistence verified.
- [ ] PostgreSQL backup and restore procedure tested.
- [ ] Health/smoke tests pass.
- [ ] Rollback procedure documented.

## Database migration safety
Review generated SQL and migration behavior before production. Never run destructive commands on production as an AI-agent convenience action. Production migrations require explicit human approval and backup verification.
