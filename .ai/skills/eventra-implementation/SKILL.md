# Skill: Eventra Implementation

## When to use
For any task that implements or changes Eventra application behavior.

## Procedure
1. Read `AGENTS.md`.
2. Read the relevant PRD requirement and domain rules.
3. Inspect existing code and installed package versions.
4. Search version-matched Laravel/package docs using Boost/Context7 when available.
5. Write a short implementation plan with affected files and tests.
6. Implement the smallest vertical slice.
7. Add/update backend and frontend tests.
8. Run focused tests, formatter, and frontend build as applicable.
9. Inspect diff for security, authorization, data leakage, and unrelated edits.
10. Update docs/backlog and report actual verification results.

## Stop conditions
Stop and ask the human if:
- requirements conflict;
- a schema change risks data loss;
- a task requires production access or destructive actions;
- payment, personal data retention, or legal/compliance scope changes;
- package compatibility cannot be verified;
- authorization boundaries are unclear.
