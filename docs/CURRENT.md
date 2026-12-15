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

IPM-025 prepared and qualified the Products-owned organization-scoped mold
projection (**18/18** static, **14/14** disposable). IPM-026 integrated that
projection into authenticated admin/operator Part 360 flows and passed
**27/27** disposable controller acceptance. Cross-organization and NULL-owned
molds remain hidden; IPM-027 corrected disabled-gate mutation fallbacks and
qualified active behavior through a test-only source overlay (**32/32**).
Runtime mold ownership activation and revision workflows remain disabled.
Production activation is READY WITH CONDITIONS pending target-schema,
legacy-data, rollback, and explicit activation evidence.

IPM-028 defined the proposed mold revision lifecycle and reconciled the
owner's broader Manufacturing direction against the existing app/module
inventory. IPM-029 added and qualified the bounded draft create/edit workflow
through the existing Products ownership and membership seams. IPM-030
qualified release, atomic supersession, and superseded archival. IPM-030A
added the forward schema correction allowing abandoned drafts to archive with
NULL release evidence while preserving released/superseded evidence. IPM-031
added the bounded organization-scoped revision workspace, and IPM-032 added
the read-only mold/machine compatibility assessment boundary without new
persistence. Runtime activation, shared machine-catalog authorization,
planning/allocation, and execution linkage remain deferred.

IPM-033 is constrained to revision-owned production engineering fields and
deterministic theoretical calculations. It does not add a second approval
lifecycle, machine-specific operating settings, material/BOM master
integration, scheduling, allocation, execution, or safety limits.
Its database-free process probe passed **17/17**; governed disposable
qualification passed fresh/replay migration checks and **41/41** assertions;
IPM-029 and IPM-030 controller acceptance passed **45/45** and **73/73**.
Browser acceptance remains environment-bound, and IPM-024 qualification,
commit-failure injection, operational machine compatibility confirmation, and
IPM-027 activation prerequisites remain outstanding.

IPM-034 is complete (delivered on the former `ipm` branch, since consolidated
into `main`). It adds one nullable
live Product material-mapping reference to each mold revision, explicit
combined/decomposed loss semantics, and deterministic material requirements with
regrind as a source split rather than an added quantity. Material and BOM reads
remain owner-controlled, read-only, and scoped through the organization-owned
Product; material-master ownership and inventory remain unavailable. Released
revision immutability and the disabled runtime mutation gate are unchanged.
Final revalidation passed database-free coverage **44/44**, qualification
contract **37/37**, governed disposable qualification **55/55**, authenticated
IPM-029 acceptance **50/50**, architecture gates, deletion gates **28/28**, and
read-only deployment readiness. Browser acceptance remains environment-bound;
operational material movement, procurement, reservation, stock issue,
adjustment, and ledger transactions are not authorized. The existing
`sbaio-sales-status` and `manufacturing-bom` disposable dispatches remain blocked
by pre-entry repository-identity mismatch; no guard boundary was weakened.

IPM-035 adds pure, side-effect-free production capacity and resource
calculations. Its database-free probe passed **111/111**. IPM-035A verified
that ProductionPlans currently has no organization ownership, released mold
revision pin, or historical calculation snapshot. The future pin boundary is
the existing ProductionPlans create operation plus InjectionMolding's exact
released-revision read seam; generic reference fields are insufficient.
Machine, material-stock, staffing, scheduling, allocation, and operational
feasibility remain unresolved and are not production readiness. See
`docs/architecture/ipm/ipm-035a-production-plans-integration-readiness-2026-12-01.md`.

IPM-036A independently reviewed and corrected the bounded integration: pinned
plans also keep Product identity and planned good-part target immutable so they
cannot diverge from the IPM-035 snapshot. Existing approval remains a generic
planning transition, not production-order release. See
`docs/architecture/ipm/ipm-036a-production-plans-second-pass-closeout-2026-12-01.md`.

IPM-037B corrected the linked ProductionEntry admission race at source level:
the authoritative plan row is locked and revalidated inside the existing
transaction before entry/ledger commit. Focused coverage is **53/53**. The
consolidated owner package at
`docs/architecture/ipm/ipm-037b-production-monitoring-prerequisites-and-owner-decisions-2026-12-01.md`
provided the bounded policy basis for IPM-038. IPM-038 now implements explicit
linked submission identity, organization-scoped monitoring, Posted-only
achievement, incomplete-data disclosure, and existing queue/index/report/export
extensions. Release, cancellation/deletion correction, material, machine,
staff, scheduling, procurement, reservation, and cross-organization policy
remain excluded. Disposable qualification remains blocked by missing
owner-controlled `OH_IPM_*` evidence. IPM-038A corrected incomplete Posted
quantity projection so monitoring and queue surfaces no longer present missing
quantities as zero. See
`docs/architecture/ipm/ipm-038-production-monitoring-submission-identity-closeout-2026-12-02.md`.

IPM-040 implemented the bounded QC traceability foundation: nullable exact
QC-entry-to-ProductionEntry linkage, canonical admission through the persisted
organization and IPM snapshot chain, and a read-only organization-scoped
projection with explicit lifecycle and incomplete historical-attribution
states. Legacy/unlinked QC rows remain unattributed; no quality KPI,
disposition, scrap, defect, or production-control semantics were added.
Disposable migration/transaction/concurrency/authenticated-path qualification
remains blocked by missing owner-controlled `OH_IPM_*` evidence. See
`engineering/Manufacturing/QCEntries/decisions.md`.

IPM-042 implemented the owner-approved, detail-only ProductionEntries consumer
of that read model. The existing edit/detail surface displays exact linked QC
identity/type/lifecycle, checked/pass/fail quantities, historical attribution,
and production-quantity completeness after persisted organization admission
and independent `qc_entries.leader.view` authorization. Multiple inspections
remain individual under the existing deterministic bounded read order. No QC
navigation, metric, mutation, route, permission, report, export, dashboard,
widget, schema, or ProductionPlans behavior was added. IPM-040 qualification
and authenticated/browser acceptance remain blocked or unexecuted.

IPM-043 now implements the bounded, read-only ProductionPlans readiness packet
on the existing detail surface. It is organization-admitted and separates
planning, historical engineering, Posted execution, unresolved resources, and
production-release authority. `InProgress`, planning references, and pinned
revision snapshots remain insufficient to claim release authorization. See
`docs/architecture/ipm/ipm-043-production-control-readiness-boundary-closeout-2026-12-04.md`.

IPM-044 completed the repository-backed machine compatibility and availability
authority assessment. Machines and PartMachineMap remain global/unscoped in
current runtime paths; Product–Machine mappings are eligibility evidence, not
mold/revision compatibility, and no authoritative machine maintenance,
scheduling, reservation, allocation, or availability source exists. The
recommended next slice is an owner-approved organization-admitted read-only
machine evidence seam consumed by the existing ProductionPlans packet. See
`docs/architecture/ipm/ipm-044-machine-compatibility-availability-authority-assessment-2026-12-06.md`.

The IPM-044A owner decision package is prepared at
`docs/architecture/ipm/ipm-044a-machine-evidence-read-boundary-owner-decisions-2026-12-12.md`.
Its six decisions were approved 2026-12-12 and the bounded source
implementation is complete with database-free coverage **59/59**, including a
descriptive mold-changeover estimate (`engineering_estimate_only`). Operational
qualification remains blocked on `OH_IPM_*` attestation; machine availability,
maintenance, scheduling, allocation, and release remain unavailable authorities.

The 2026-12-15 Manufacturing development cycle is closed at source level
(database-free verification; authenticated/database qualification deferred):
confined production recording, exact QC recording and governance,
disposition, record-linked handoff visibility, exact dispatch context,
and organization-admitted QC reporting/export are delivered through
`ebd6f3d`. ProductionEntry posting authority and confined Dispatch
mutation remain Owner/contract decisions, so the confined workflow is
navigable and recordable but not fully executable end-to-end. The
cross-domain reconciliation and ranked queue are recorded in
`docs/architecture/oh-ops-domain-reconciliation-2026-12-15.md`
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
  `docs/architecture/oh-auto2-hosp-004-runtime-acceptance-2026-10-21.md`.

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

- `docs/architecture/oh-auto1-067-read-only-release-authenticity-preview-2026-10-15.md`
- `docs/architecture/oh-auto1-068-database-isolation-requalification-2026-10-15.md`

## Next Product Focus

- OH-AUTO1-095 — the read-only work/process-area authority inventory is
  complete. It found no independent area authorization dimension.
- OH-AUTO1-096 — the bounded Manufacturing-owned scope-safe work/process
  presentation projection is complete for existing Assembly/QC Processing
  lanes. Machine/production and broad My Work sources remain excluded pending
  equivalent scope evidence.
- OH-AUTO1-097 — the broad My Work projection now fails closed before limited
  queue collection for restricted operational scopes. Explicit empty scope
  retains its existing owner-defined unrestricted meaning; Core remains
  unchanged.
- OH-AUTO1-098 — the restricted-scope state is forwarded through Shell `/me`
  composition and rendered as a localized unavailable state. Notifications and
  role links remain suppressed because their current providers do not provide
  an independently proven, non-mutating, scope-safe read contract.
- OH-AUTO2-100 — restricted My Work now performs a read-only assignment/scope
  preflight before legacy schema/bootstrap paths. Restricted, malformed,
  denied, and unavailable evidence remains contained; explicit unrestricted
  scope preserves the established path. Unrestricted notification/escalation
  safety and parallel `/me` provider mutation remain deferred.
- OH-AUTO2-101 — My Work notification summary and recent-list reads no longer
  initialize notification schema or invoke escalation. Missing notification
  storage is surfaced as unavailable to the My Work projection. Explicit
  escalation service entry points remain separate; no scheduler or route was
  added.
- OH-AUTO2-104 — Material Management `/me` summaries now use a non-mutating
  read path with missing/incompatible storage suppression; ordinary setup and
  mutation consumers retain schema authority.
- OH-AUTO2-105 — Manufacturing host providers now require existing Platform
  app/module authority before operational collection. SBAIO personnel/payroll
  summaries and watchlists remain suppressed because no record-level
  authorization contract is available; route-authorized navigation remains.
  Implementation acceptance is provisional: OH-AUTO2-105R is open because an
  existing DB-backed SBAIO probe was accidentally run against the repository's
  configured local development target. No cleanup or further DB operation is
  authorized until the target and impact are independently assessed.
- OH-AUTO2-105S — the unguarded SBAIO DB-backed probe now requires the existing
  disposable entry-point attestation before any application autoload/bootstrap;
  the isolated source-root inventory contains 29 governed DB entry points.
- OH-AUTO2-106 — the independent, non-database host-provider capability
  governance design audit was accepted by Planner. Its findings authorize the
  bounded OH-AUTO2-107 implementation; OH-AUTO2-105B remains blocked.
- OH-AUTO2-107 — the bounded Platform-owned `/me` provider admission
  foundation is implemented. Six navigation-only providers are admitted from
  version-controlled app manifests; unsupported operational callbacks fail
  closed before provider loading. No Core or database change was made.
- OH-AUTO2-108 — suppressed operational providers were inventoried against
  their actual callbacks and read-safety evidence. No operational provider met
  the complete admission contract, so none was restored; Material Management
  read safety remains proven but its composite summary callback lacks complete
  record-scope evidence. SBAIO sensitive providers remain suppressed.
- OH-AUTO2-109 — extracted and admitted one bounded Manufacturing Material
  Management aggregate summary provider. It uses existing module authority and
  `summaryReadOnly()` only; the composite callback, monitoring providers, and
  SBAIO sensitive providers remain suppressed.
- OH-AUTO2-110 — record-scope audit proved that the Material aggregate ignores
  restricted scope and must not be admitted on module authority alone.
- OH-AUTO2-111 — the unsafe Material aggregate hook and descriptor are removed
  from executable Manufacturing `/me` metadata. The provider source and
  `summaryReadOnly()` remain preserved but inactive; six navigation providers
  remain admitted.
- OH-AUTO2-112 — the read-only record-scope investigation is complete and
  classified **OPTION C — BLOCKED**. Existing part/machine query filters do not
  map consistently to all Material aggregate sources; no whole-domain authority
  was found. OH-AUTO2-111 containment remains in force.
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
- `docs/discussions/` for useful non-official discussion notes that have not graduated into architecture law or active implementation
- `docs/architecture/markdown-freshness-authority-audit.md` before any doc move/archive/marking work — it classifies markdown authority buckets and lists review-required stale candidates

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
- `docs/history/` preserves archived session logs (`agents-session-log.md`, `compliance-checklist-log.md`) as evidence only; it is never authority for rules or current state.

Do not create a generic `Memory.md`. Put information where it belongs by meaning.

Discussion notes may preserve uncertain ideas, but they must say what is confirmed, what is tentative, and what would make the note official.

## Working Safety

- Keep changes scoped to the active objective.
- Do not reorganize large documentation trees during product implementation unless the task is explicitly documentation migration.
- Do not move or delete historical docs without a reviewed migration map.
- Record validation evidence in the relevant active task or owner `work.md`.
- Treat Core changes as locked unless a current task explicitly authorizes them and the Core lock gate is run.
