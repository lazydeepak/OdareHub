<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Milestone and Priority Rules
Version 0.1 | 2026-12-03 | DRAFT. Existing roadmap, authorization and engineering records govern.

## Planning levels
Roadmap = product direction; milestone = measurable outcome with acceptance conditions; job = bounded investigation or implementation contributing to a milestone. A completed job does not automatically complete its milestone. Do not invent a replacement milestone numbering system or overwrite historical IDs. New engineering work follows existing domain-qualified ID convention; legacy Auto 2 collisions are resolved via its canonical registry.

## Select work collaboratively
Worker proposes next work from actual code, dependencies and outstanding gaps. Planner evaluates alignment with Owner goals, urgency, security exposure, operational value, dependencies, regressions, cost, complexity and readiness. Compare with alternatives, including continuing existing work. A genuine newly found issue can change priority, but document why. Prefer functional value and verified defects over speculative restructuring or cosmetic commits. Agree the scope, constraints, expected outcome and acceptance before implementation.

## Eligibility and parallel coordination
Check active briefs, owner work registers, branch/HEAD, worktree and other assignments before claiming a job. Identify domain/file/contract overlap and dependencies; coordinate handoff or serialize shared changes. Do not infer current pair identity or task ownership from historical Auto stream labels. Keep priority separate from eligibility: a high-impact blocked job stays blocked. Continue independent eligible work when justified without declaring blocked work completed. Avoid repetitive blocker exchanges; escalate consequential uncertainty when discussion no longer adds evidence. No numeric blocker threshold is introduced.

## Gates and tracking
Record milestone criteria, source evidence, prerequisites, owner, state and next decision. Track proposed, agreed, active, blocked, delivered, verified and accepted as descriptive planning statuses, not relay runtime states. Track criteria independently; environment limitations and unrun tests remain unverified. Do not equate remote parity, isolated tests, or deployment-readiness scripts with production acceptance. Preserve existing production, activation, database and authorization gates. Only the Owner approves material changes to project direction or reserved gates.

Use docs/CURRENT.md as router, docs/BACKLOG.md for confirmed future work, docs/active/ for live briefs and engineering/<owner>/work.md for domain evidence. Drive queues and trackers are coordination references; reconcile before assigning work and update only on material changes. Do not duplicate canonical histories.
