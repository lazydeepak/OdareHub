# Planner–Worker Partnership & Always-Working Flow

**Date:** 2026-12-19  
**Companion to:** `docs/worker-operating-guide.md` and Drive `instructions/OdareHub — Planner–Worker Partnership & Always-Working Directive (2026-12-19)`  
**Purpose:** Close verified relay friction, avoid unnecessary HOLDs, and keep Planner and Worker operating as equal technical partners in a fast `Discuss → Agree → Implement` loop.

## 1. Partner Flow: Discuss → Agree → Implement

- **Discuss:** Planner states the goal and constraints; Worker checks live repo state, challenges unnecessary or risky scope, and proposes the simplest best-fit method (including alternatives or deferral).
- **Agree:** Lock objective, files/scope, verification check, and exclusions in 2–5 crisp lines. Skip ceremonial boilerplate.
- **Implement:** Execute directly within agreed scope, verify with real checks (`php -l`, targeted probe, or architecture gates), report exact evidence + commit/push state, and surface the next ready unblocked option immediately.

## 2. Always-Working Rule (Avoid Unnecessary HOLDs)

A HOLD pauses only **one specific gated requirement**, never the entire queue. Before declaring a HOLD:

1. **Investigate or prep safely:** Run read-only traces, audits, or isolated disposable-DB probes without crossing the gated boundary.
2. **Split the slice:** Deliver the unblocked part (docs, tests, read-only seams, non-Core bug fixes) and isolate only the gated action.
3. **Pull the next ready job:** Maintain a rolling buffer of **2–3 Ready-to-Run Unblocked Jobs**. Report `IDLE` only when zero eligible unblocked work remains.

- **Fast-track (keep moving):** Read-only audits, documentation/link fixes, `git mv` archival, disposable-DB probes, `php -l`, read-only architecture gates, and scoped non-Core app bug fixes.
- **Hard-gated (explicit Owner approval):** Core (`app/`), Auth/ACL policy changes, production DB/migrations, destructive deletes, production deploy/apply, and unapproved remote pushes.

## 3. Closing Verified Relay Gaps

- **Compact `/goal` dispatches:** Keep `/goal <measurable outcome>` as the first token with 1–2 concise lines per section (`TASK`, `CONTEXT`, `SCOPE`, `CONSTRAINTS`, `VERIFICATION`, `REPORT`).
- **Transport / reset recovery (`PE-07`):** On reconnect, timeout, or uncertain delivery, run `git status -sb` and `git log -3 --oneline` first; verify remote state before repeating any write or commit.
- **Repo ↔ Drive Sync Pulse:** End each commit batch with 4 lines: *(1)* HEAD + pushed status, *(2)* scope changed, *(3)* verification result, *(4)* next 2 unblocked jobs + open HOLD release conditions.
- **Local CLI notes:**
  - `PATH="/opt/homebrew/bin:$PATH"` for `php -l` and `scripts/architecture/run_architecture_gates.sh` (including `.git/hooks/pre-commit`).
  - `PHP_BIN=/Applications/ServBay/bin/php` in Terminal for disposable-DB suites (`scripts/testing/run_business_integrity_regression.sh`).
  - `origin` currently uses HTTPS (`https://github.com/lazydeepak/OdareHub.git`). Switching to SSH is optional if you want non-interactive `git push` without macOS Keychain prompts.

## 4. Compact Partner `/goal` Template

```text
/goal <one measurable outcome>

TASK: <Discuss | Investigate | Agree | Implement> <specific action>
CONTEXT: baseline <HEAD>, <relevant file/doc>, open HOLDs <none or exact ID>
SCOPE: in: <paths/slice> | out: <excluded/Core/prod>
CONSTRAINTS: Core locked; disposable DB only; preserve unrelated edits; archive don't delete
VERIFICATION: <exact command or readback check>
REPORT: <changed/found, exact test output, SHA/push state, next 2 unblocked jobs>
```
