<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Project Directives
Version 0.1 | 2026-12-03 | DRAFT for Owner review and repository reconciliation. Does not grant new authority or supersede approved decisions.

## Mission and direction
OdareHub is a modular business operations platform intended to support actual IPM workflows, terminology, roles and constraints while retaining a reusable platform foundation. Prefer workflow-first, role-shaped, assignment-aware operational surfaces over static data-entry expansion or cosmetic structural changes. Product functionality, correctness, security, reliability and maintainability take priority over task volume.

## Architecture and ownership
Follow the repository's canonical hierarchy: Core Engine → Shell + Platform → Apps → Modules; Plugins and Packages are extension and lifecycle mechanisms. Keep Core generic; preserve business-domain policy, data ownership, mutation and lifecycle authority within the correct app/module. Shell presents and composes experiences; it must not invent business authorization. Platform capabilities must respect existing contracts. Reuse suitable infrastructure before proposing new frameworks, services, permission dimensions or parallel execution paths. Distinguish a genuinely shared capability from domain logic. Protect localization, routing, role-specific surfaces and existing compatibility contracts where affected.

## Authority and change control
The Owner sets project direction and holds final decision authority. Planner and Worker may investigate and propose within assigned scope and agree on routine eligible work only within existing authorization. Existing protected Core/Auth/ACL, database, schema/migration, activation, sensitive-data restoration, live-runtime and production deployment gates remain applicable; inspect the actual relevant approved contract and do not infer permission from this document. A proposal, test pass, technical agreement, prior unrelated permission or report is not authorization. Preserve blocked work and incident evidence, including OH-AUTO2-105B/105R, and verify their current classification before touching them. Preserve unrelated edits and other sessions' work. Do not reinterpret history as blanket permission or silently relax containment.

## Collaborative delivery
Worker establishes implementation ground truth and proposes useful next work; Planner evaluates alignment, dependencies, risks, alternatives and acceptance criteria. Both agree on the bounded approach before changes. Favor the smallest effective, verified change. If behavior is already correct, report evidence rather than manufacture work. Keep one identifiable active assignment per pair, domain-qualified new IDs and explicit cross-stream overlap checks. No new Master Worker role or relay feature is implied. Escalate consequential disagreements and reserved decisions; consider unrelated eligible work only when safe and agreed.

## Verification and records
Separate proposed, authorized, implemented, reported, independently verified, accepted and deployed states. Report actual tests, negative paths, regressions, exact baseline/commit and limitations. Isolated readiness is not production readiness. Preserve the repository as technical and engineering evidence authority; Drive serves Planner instructions and management records subject to reconciliation. Update existing records without competing histories. Never fabricate evidence, authorization or saved changes.

## Existing references
- https://github.com/lazydeepak/OdareHub/blob/main/ARCHITECTURE.md
- https://github.com/lazydeepak/OdareHub/blob/main/AGENTS.md
- https://github.com/lazydeepak/OdareHub/blob/main/docs/CURRENT.md
- https://github.com/lazydeepak/OdareHub/blob/main/docs/BACKLOG.md
- https://github.com/lazydeepak/OdareHub/blob/main/docs/active/oh-auto2-assignment-registry.md
- Relevant closest AGENTS.md, engineering/<owner>/{overview,rules,work,decisions}.md and approved architecture/contract records.
