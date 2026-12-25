<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Git and Repository Rules
Version 0.1 | 2026-12-03 | DRAFT for Worker reconciliation. Proposed workflow preserves existing Git authority; not a universal branch policy or permission to write.

## Baseline and coordination
Canonical repository: https://github.com/lazydeepak/OdareHub. Before work, Worker verifies local Git root, expected remote, branch, HEAD, remote tracking freshness, staged/unstaged/untracked state and assignment scope. Report material differences and overlapping work. Planner checks available remote evidence but cannot infer local state from GitHub. Coordinate shared files and cross-owner changes across streams; stop the conflicting slice rather than overwrite another agent's work. Never assume Bot's branch/worktree rules apply here; confirm approved OdareHub workflow.

## Scoped delivery
When the agreed assignment authorizes Git writes, review exact diff and stage only authorized files/hunks, including relevant owner records where required. Preserve unrelated edits, backups, caches, logs and incident evidence. No `git add -A` on an unreviewed dirty tree; no destructive reset, clean, rebase, forced push, branch deletion, or history rewrite without separate explicit authorization. Do not create branches/worktrees or switch existing sessions without scope agreement. Run appropriate verification and diff hygiene before committing. No cosmetic commit if a read-only investigation establishes no change needed.

## Publish and verify
Follow the assignment's agreed destination and branch. Where an assignment explicitly authorizes local main and non-force push to origin/main, use that scope only. Recheck concurrent remote changes before publishing; if divergence or conflicts arise, report and coordinate rather than overwrite. State exact commit SHA, changed paths, checks and results, remaining worktree state, push status and independently observed remote revision. Do not equate a local commit with publication or publication with acceptance. Report blocked push accurately and preserve evidence. Do not commit or push drafts from Drive directly over a potentially active Worker tree.

## Sources and reconciliation
- [AGENTS.md](https://github.com/lazydeepak/OdareHub/blob/main/AGENTS.md), nearest owner AGENTS.md and engineering rules.
- [Current-state router](https://github.com/lazydeepak/OdareHub/blob/main/docs/CURRENT.md), active brief and applicable Owner decision.
- [Architecture gate guide](https://github.com/lazydeepak/OdareHub/blob/main/scripts/architecture/README.md).
Historical Git deliveries demonstrate particular authorized scopes, not blanket authorization. A comprehensive Git policy audit is still needed before permanent adoption.
