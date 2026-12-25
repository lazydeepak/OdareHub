# OdareHub OS Current Context

This file is the current-state router for agents working in OdareHub OS. Keep it short, factual, and updated when the active milestone or architectural baseline changes.

## Current State

OdareHub OS is a modular business operations platform built around a Core -> Apps -> Modules architecture. Plugins are extension/provider mechanisms, not primary business applications.

The active product direction is:

- workflow-first operations instead of static data-entry screens
- role-shaped work surfaces, especially the operator layer under `/u/{username}` and the canonical admin surface `/admin/{username}` (`/me` is kept only as a legacy alias)
- assignment-driven access and dashboard visibility
- app-owned modules and owner-declared capabilities
- Shell, Platform, Studio, Manufacturing, SBAIO, Procurement, and Plugin boundaries kept explicit

Repository baseline (2026-12-12): one branch (`main`, matching `origin/main`)
and one worktree (the repository root). Retired branch tips remain reachable
from `main` history and must not be recreated. Two preserved stashes remain
untouched and unused: `stash@{0}` (`OH-OPS-A7-reviewed-2026-12-09`) and
`stash@{1}` (`stashed-unrelated-session-c-d-artifacts`).

The disposable release/update foundation is complete through OH-AUTO1-080.
Production installation, update, and apply remain unauthorized. Product
development has resumed on the Shell worker surface; OH-AUTO1-096 is the
completed scope-safe work/process summary milestone and OH-AUTO1-097 is the
completed restricted-scope My Work containment milestone.

2026-12-25 usability pass (see `docs/active/leader-surface-quick-fixes-2026-12-24.md`
and `docs/active/authenticated-runtime-ui-audit-2026-12-25.md`): canonical
`/apps/manufacturing/...` routes completed for Dispatch, QC, ProductionEntries,
Ledger, and QCPlans entries (aliases retained); operator navigation emission is
now gated by the same resolved view tokens as the route gate (no more
dead-link bounces); operator realtime works over HTTPS via an nginx TLS proxy
plus worker session/autoload fixes; authenticated contrast audit is clean on
14/15 sampled pages (floor-display muted token brightened to pass AA;
Studio tool descriptions fixed). Open: granting operator view tokens needs a
Workspace Profile/diagnostics-baseline decision (a profile pin alone yields
only dashboard/account), dark-mode/small-viewport authenticated passes remain
unverified, and KPI scope unification sits with the Manufacturing M3/M4 lane.

The active Manufacturing/IPM lifecycle implementation is complete through
IPM-043. IPM-044A is implemented at source level: organization-admitted
machine and Product–Machine evidence, explicit-snapshot compatibility, and a
descriptive changeover estimate. Machine availability, maintenance, staffing,
inventory, and production release remain unavailable authorities, and database
qualification is blocked by missing owner-controlled `OH_IPM_*` attestation.
IPM-035 remains a bounded
theoretical calculation dependency;
IPM-036 pins an explicitly selected released revision and immutable
release-time snapshots only for opt-in new ProductionPlans. Governed
disposable application acceptance remains blocked by missing owner-controlled
`OH_IPM_*` evidence. Earlier owner-authorized disposable PluginManager
fresh-install and upgrade acceptance passed for Base, Products, and
InjectionMolding.
Runtime mold ownership enforcement remains disabled; production activation,
target-schema evidence, and legacy NULL-owned mold disposition remain
separately authorized decisions.

Completed Manufacturing/IPM milestone narratives (`IPM-025` through `IPM-044A`)
are archived verbatim at `docs/history/current-state-milestones-2026-12.md`.

The 2026-12-15 Manufacturing development cycle is closed at source level
(database-free verification; authenticated/database qualification deferred):
confined production recording, exact QC recording and governance,
disposition, record-linked handoff visibility, exact dispatch context,
and organization-admitted QC reporting/export are delivered through
`ebd6f3d`. ProductionEntry posting authority and confined Dispatch
mutation remain Owner/contract decisions, so the confined workflow is
navigable and recordable but not fully executable end-to-end. The
cross-domain reconciliation and ranked queue are recorded in
`docs/architecture/archive/audits/oh-ops-domain-reconciliation-2026-12-15.md`
(OH-OPS-DOMAIN-RECONCILIATION-01). Since that reconciliation,
Procurement reporting/trace and the Hospitality operational-continuity
cycle (exact lookup continuity, first room assignment, housekeeping
handoff) have been delivered at source level, and the shared-workspace
integration cycle has delivered operational home tiles with confined
navigation (through `c1bff3f`). Procurement administrative-scope and
mutation decisions remain pending Owner approval. The business-continuity
assessment and recommended next increment (Manufacturing
demand→Procurement request read continuity) are recorded in
`docs/architecture/oh-ops-business-continuity-assessment-2026-12-15.md`
(OH-OPS-BUSINESS-CONTINUITY-01; implementation pending agreement).

OH-AUTO2 assignment history is reconciled in
`docs/active/oh-auto2-assignment-registry.md`. Legacy numeric IDs remain
historical aliases; new assignments must use domain-qualified identifiers.

Recent cross-owner workstreams are routed rather than duplicated here:
SBAIO containment and personnel-surface hardening (`OH-AUTO3-*`) in
`engineering/SBAIO/`; Procurement purchase-order ownership recovery
(`OH-AUTO4-PROC-006`, complete) in `engineering/Procurement/`; and the
cross-owner readiness/dependency reconciliations (`OH-AUTO4-*`) in
`engineering/auto4-product-readiness-reconciliation.md` plus the owning
workspaces.

## Active Focus

- **OH-AUTO2-HOSP-004 — Hospitality runtime acceptance is complete in a
  runner-owned disposable development database.** Reservation lifecycle
  **27/27**, Front Desk/folio **26/26**, reservation-lock concurrency **3/3**,
  and independent current-connection identity separation passed. Authenticated
  browser/HTTP acceptance remains unverified because no approved local HTTP
  executor was available; production deployment remains separate. See
  `docs/architecture/archive/oh-auto2/oh-auto2-hosp-004-runtime-acceptance-2026-10-21.md`.

Completed execution milestone:

- Release/update foundation — isolated installation, signed update,
  post-update verification, and recovery proof. OH-AUTO1-080 final disposable
  safety closure is complete; production apply remains blocked.

Completed current product milestone:

- OH-AUTO1-093 — scoped the operator Processing projection to authorized parts
  and gated all four existing Processing mutations through Manufacturing-owned
  product, module, profile, and transition authority.
- OH-AUTO1-094 — preserved read-only denial on every Processing POST authority,
  separated existing Assembly/QC module authority, and suppressed unauthorized
  lane actions before Processing record lookup or writes. The existing
  caller-owned Base context resolver's transitive schema initialization remains
  unresolved and unchanged.

Approved execution sequence:

1. OH-AUTO1-067 — completed read-only release-signature diagnostics;
2. OH-AUTO1-068 — completed bounded disposable database requalification;
3. OH-AUTO1-069 — current governance reconciliation;
4. release authority, trust, installed build identity, and controlled migration
   integration;
5. isolated signed update, post-update verification, and recovery proof; then
6. broader business-feature expansion — now resumed with the worker surface;
   production installation/update remains blocked.

Evidence for the completed milestones is recorded in:

- `docs/architecture/archive/oh-auto1/oh-auto1-067-read-only-release-authenticity-preview-2026-10-15.md`
- `docs/architecture/archive/oh-auto1/oh-auto1-068-database-isolation-requalification-2026-10-15.md`

## Next Product Focus

Completed `OH-AUTO1-095` through `OH-AUTO2-112` milestone details are archived
verbatim at `docs/history/current-state-milestones-2026-12.md`.

- OH-AUTO2-113 — closed the blocked Material workstream administratively and
  selected the next executable milestone: a bounded Shell
  `OperatorSurfaceComposer` account-panel data extraction. No runtime change is
  included in this selection record.

After the release/update cycle is proven, resume the product roadmap focus from
`README.md`:

- worker-focused `/me` composition with current work first and queue next
- role-shaped execution surfaces for worker, leader, admin, read-only, and display modes
- computed-scope aware worker UI for machines, parts, work areas, and process areas
- display-safe read-only surfaces
- dynamic worker navigation from effective access
- task-to-action navigation for specific assigned work on `/u/*`
- exact selected-task identity and existing status actions on `/u/*`

## Deferred Product Work

The Hospitality App Foundation remains complete and validated
(`docs/architecture/hospitality-foundation-release-readiness.md`). The
2026-12-15 operational-continuity cycle then delivered exact reservation
continuity, authoritative checkout, descriptive housekeeping handoff, and
first room assignment at source level (database-free verification;
authenticated/database acceptance deferred). Remaining Hospitality items
are lifecycle decisions (automatic dirty-on-checkout, reassignment/date
modification, mandatory assignment), not missing plumbing. See
`engineering/Hospitality/work.md`.

Before implementation, verify whether a more recent active task exists under `docs/active/` or the relevant Engineering Workspace `work.md`.

## Context Routing

Use this file only to find the right context. Do not expand it into a full PRD, memory log, or session transcript.

Read these files first for broad context:

- `README.md` for product vision, architecture summary, status, and roadmap
- `ARCHITECTURE.md` for terminology and architecture rules
- `docs/architecture/ODAREHUB-OS-ARCHITECTURE-CHARTER-V1.md` for the mandatory OS charter
- `docs/architecture/CORE-LOCK-POLICY.md` before touching Core
- `docs/architecture/APP-CONTRACT.md` and `docs/architecture/MODULE-CONTRACT.md` before app/module boundary work
- `docs/BACKLOG.md` for queued future work
- `docs/active/planner-worker-partnership-flow.md` for the Planner–Worker partner (`Discuss → Agree → Implement`), Always-Working HOLD-avoidance flow, and compact `/goal` template
- `docs/discussions/` for useful non-official discussion notes that have not graduated into architecture law or active implementation
- `docs/architecture/archive/audits/markdown-freshness-authority-audit.md` before any doc move/archive/marking work — it classifies markdown authority buckets and lists review-required stale candidates

For owner-specific changes, use:

- Shell: `apps/Shell/AGENTS.md`, `engineering/Shell/`
- Platform: `apps/Platform/AGENTS.md`, `engineering/Platform/`
- Studio: `apps/Studio/AGENTS.md`, `engineering/Studio/`
- Manufacturing: `apps/Manufacturing/AGENTS.md`, `engineering/Manufacturing/`
- SBAIO: `apps/SBAIO/AGENTS.md`, `engineering/SBAIO/`
- Plugins: `plugins/AGENTS.md`, `engineering/Plugin/`
- Packages: `packages/AGENTS.md`

## Documentation Rules

- `AGENTS.md` is for rules and startup routing.
- `docs/CURRENT.md` is for current project state and context routing.
- `docs/active/` is for live task briefs and handoffs.
- `docs/discussions/` is for useful planning notes that are not yet official decisions.
- `docs/BACKLOG.md` is for future work that is not yet active.
- `engineering/<owner>/work.md` is for owner-specific active status and evidence.
- `engineering/<owner>/decisions.md` is for durable owner decisions.
- `docs/architecture/` is for cross-owner architecture contracts.
- `docs/runtime/`, `audit/`, and `docs/migration-cleanup/` preserve historical and validation material.
- `docs/history/` preserves archived session logs (`agents-session-log.md`, `compliance-checklist-log.md`, `current-state-milestones-2026-12.md`) as evidence only; it is never authority for rules or current state.

Do not create a generic `Memory.md`. Put information where it belongs by meaning.

Discussion notes may preserve uncertain ideas, but they must say what is confirmed, what is tentative, and what would make the note official.

## Working Safety

- Keep changes scoped to the active objective.
- Do not reorganize large documentation trees during product implementation unless the task is explicitly documentation migration.
- Do not move or delete historical docs without a reviewed migration map.
- Record validation evidence in the relevant active task or owner `work.md`.
- Treat Core changes as locked unless a current task explicitly authorizes them and the Core lock gate is run.
