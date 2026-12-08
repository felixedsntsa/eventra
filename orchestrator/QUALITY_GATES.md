# Orchestrator Quality Gates

A task may proceed to human review only when:
1. The implementation stays within approved scope.
2. No secrets or generated artifacts were added accidentally.
3. Relevant tests were executed and outcomes captured.
4. Formatter/static checks/build were run where applicable.
5. Authorization and data exposure were reviewed.
6. Database changes are additive/reversible or explicitly approved.
7. `git diff` contains no unrelated edits.
8. Documentation and backlog reflect actual behavior.

A green test suite does not replace human review of business correctness, security, or UX.
