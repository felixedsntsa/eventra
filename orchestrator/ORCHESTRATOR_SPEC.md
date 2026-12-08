# External Orchestrator Specification — Eventra

## 1. Purpose
The orchestrator coordinates development tasks and delegates implementation to OpenCode. It is not the source of product truth; repository documents and human-approved ADRs are.

## 2. Recommended architecture
Developer/UI
  -> Orchestrator API and task store
  -> Planner/Policy layer
  -> OpenCode execution adapter
  -> OpenCode session
  -> repository working tree
  -> verification pipeline
  -> human review

Keep the first orchestrator version single-agent and sequential. Add parallel agents only after task isolation and merge controls are reliable.

## 3. Components
- Task API: create, approve, pause, cancel, and inspect tasks.
- Task store: task status, prompt, document references, session ID, logs, verification evidence.
- Planner: converts approved backlog item into bounded execution plan.
- OpenCode adapter: starts/resumes sessions, sends prompts, collects events/results using the supported OpenCode interface.
- Policy engine: allowed paths, commands, approval requirements, token/time limits.
- Verifier: runs tests, formatter, static checks, build, and diff inspection.
- Human approval gate: required for schema-destructive actions, secrets, production, dependency major upgrades, and scope changes.

## 4. OpenCode integration
Use the currently documented OpenCode server/SDK interface rather than shelling out to undocumented internals. Before implementation:
- verify installed OpenCode version and official server/SDK docs;
- determine supported session creation, prompt submission, event streaming, and permission controls;
- keep OpenCode process/session identifiers in task records;
- handle timeouts, cancellation, partial output, and process failure;
- do not assume one universal API schema across versions.

## 5. Task lifecycle
`draft -> approved -> planning -> executing -> verifying -> review_required -> completed`
Failure paths: `blocked`, `failed`, `cancelled`.
A task cannot become completed unless verification evidence is recorded and human review policy is satisfied.

## 6. Input contract
Each task includes:
- task_id
- title and goal
- backlog reference
- requirement/document references
- scope and explicit non-goals
- acceptance criteria
- allowed directories
- required tests
- prohibited actions
- approval policy

## 7. Output contract
OpenCode must return:
- summary
- files changed
- implementation decisions
- tests/commands executed
- exact pass/fail outcomes
- unresolved risks
- documentation/backlog updates
- questions/blockers

## 8. Safety and permissions
- Start with read/write limited to the project workspace.
- Deny production credentials and production database access.
- Require approval for destructive shell commands and migrations that drop/alter data.
- Require approval before dependency upgrades that change major versions.
- Never allow agent to commit/push/release automatically by default.
- Keep secrets out of logs and model prompts.
- Use branch/worktree isolation before parallel execution.
- Verify `git diff` and test results before merge.

## 9. MVP implementation sequence
1. Build a CLI orchestrator that accepts one approved task.
2. Add OpenCode adapter using official supported interface.
3. Persist task state and execution logs.
4. Add verifier command pipeline.
5. Add approval gate and cancellation.
6. Add simple web UI only after CLI workflow is stable.
7. Add multi-agent/parallel work only with isolated worktrees and conflict resolution.

## 10. Non-goals for orchestrator MVP
- Autonomous production deployment.
- Autonomous database destruction/reset.
- Unbounded self-planning.
- Automatic merge of unreviewed changes.
- Multiple agents editing the same working tree concurrently.
