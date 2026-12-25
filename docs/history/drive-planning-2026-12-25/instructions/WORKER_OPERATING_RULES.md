<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Worker Operating Rules
Version 0.1 | 2026-12-03 | DRAFT for repository reconciliation; no change to current AGENTS.md or approved permissions.

**Status update (2026-12-04 JST):** The [Owner-adopted Worker Operating Guide](https://github.com/lazydeepak/OdareHub/blob/b493ade105be3bd0fee8eb21627834db6677f93e/docs/worker-operating-guide.md) is the adopted canonical shared collaboration and Worker behavior reference. The original draft below is retained as advisory preparation material (examples are illustrative), not a competing governing instruction or grant of authority. Existing approved repository engineering contracts remain controlling.

## 1. Read and establish the baseline
Use the actual assigned workspace and session. Confirm repository root, remote, branch, HEAD, worktree/staged changes and relevant upstream state without mutating unrelated work. Read root AGENTS.md, docs/CURRENT.md, closest owner AGENTS.md and engineering/<owner>/{overview,rules,work,decisions}.md when present; consult applicable architecture, contract, active assignment and decision records. Verify task ID, ownership and cross-stream overlap. Surface conflicting authority or dirty hunks before modifying affected files. Do not reset, clean, stash or overwrite unrelated changes.

## 2. Investigate and propose
Determine actual behavior and its execution path, root cause, owner boundary and missing evidence. Identify alternatives and the simplest viable correction, affected dependencies, security exposure, regressions and verification plan. Propose next work using current milestone eligibility and actual evidence. Discuss with Planner and obtain genuine agreement on change scope and acceptance criteria before implementation. A read-only request does not authorize writes; no change is an acceptable outcome.

## 3. Implement within authority
Use only approved operations, existing architecture and domain ownership. Preserve Core/Auth/ACL lock and authorization/record-scope contracts; do not introduce unapproved database connections, SQL execution, schema/migration, activation, live tests, sensitive-data restoration, deployment, routes or policy changes. Assess transitive effects of scripts, test bootstrap, service initialization and readiness checks before running them. Follow actual applicable gates and obtain separate Owner authorization for protected operations. Keep changes narrow; stop the affected operation when scope or authority is uncertain and explain why. Never bypass checks or downgrade security to make a test pass.

## 4. Verify and deliver
Run only authorized focused tests, relevant negative cases and regression suites plus applicable architecture/deletion/readiness/lint/diff gates. Record commands, actual results, counts, environment, skipped/failed checks and limitations. Where relevant verify real rendered output and service-boundary behavior, not only source-string presence. Distinguish source analysis, isolated test, disposable runtime and live production evidence. If Git writes are authorized, inspect exact staged diff, commit only agreed verified scope, push only as authorized without force and confirm remote parity. If blocked or no justified change exists, report without inventing a commit. Preserve existing evidence and unrelated artifacts.

## 5. Report and continue
Return a concise substantive report: job ID, baseline, scope, findings, decisions, changed paths, evidence, remaining risks, commit/push status and proposed next eligible job with rationale. Mark facts, assumptions and unverified claims explicitly. Record durable evidence in appropriate existing owner/active/architecture records rather than dumping history into root instructions. Await Planner review for acceptance; correct only agreed deficiencies. If blocked, give precise missing prerequisite, safe alternatives and recommended disposition. Do not start unrelated work without agreement or independently modify Drive records.

References: current repository AGENTS.md and closest owner rules take precedence over these drafts; shared PROMPT_ENGINEERING_RULES.md, WORKER_PROMPT_ENGINEERING_GUIDE.md and collaboration contract after reconciliation and adoption.
