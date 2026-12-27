# OdareHub Backlog

This file tracks confirmed future work that is not the current active task. Keep speculative ideas out unless they have a clear owner or reason.

## Cross-domain development queue — reconciled 2026-12-15

From `docs/architecture/archive/audits/oh-ops-domain-reconciliation-2026-12-15.md`
(OH-OPS-DOMAIN-RECONCILIATION-01):

1. **OH-OPS-BUSINESS-CONTINUITY-01** — Bounded read-only demand→request
   continuity on the administrative Demand Workspace (per-demand exact
   procurement linkage with parity classification and membership-gated
   disclosure). **Delivered with integrity closeout** (`4e5bede`,
   follow-up corrections in the same cycle; see
   `docs/architecture/oh-ops-business-continuity-assessment-2026-12-15.md`).
   OH-OPS-WORKSPACE-INTEGRATION-01 is **delivered** (operational home
   tiles + closeout); OH-PROC-REPORT-01 is **delivered** (reporting,
   trace, integrity closeouts through `c05c200`).
2. **OH-PROC-MUTATION-AUTHORITY-01** — Record-level organization
   predicate and per-action actor mapping for Procurement mutations.
   **Decision-gated** (narrows OH-AUTO4-PROC-001; tenant source resolved
   by OH-AUTO4-PROC-006, mutation authority not).
3. **OH-MFG-POSTING-AUTHORITY-01** — ProductionEntry review/posting
   implementation. **Decision-gated** (pending Owner posting decision).
4. **OH-MFG-DISPATCH-MUTATION-01** — Confined dispatch recording and
   lifecycle. **Decision-gated** (OH-AUTO4-MFG-002 seven-point contract).
5. **OH-MFG-TRACKING-SEMANTICS-01** — Governance-aware handoff tracking
   semantics. **Deferred candidate.**

Retained candidates: organization-selection usability, durable QC
submission identity, SBAIO personnel-authorization restoration
(Owner decisions D-01–D-04 pending), Hospitality disposable
qualification of post-foundation increments.

## Product Roadmap

From `README.md` short-term roadmap:

- Finalize widget-based dashboard system.
- Remove cockpit-style pages.
- Normalize routing between `/manufacturing` and `/apps/manufacturing`.
- Clean `/me` into a true command center.
- Build worker-perspective UI surfaces.

From `README.md` mid-term roadmap:

- App packaging through ZIP install/export.
- Migration runner and schema sync improvements.
- Plugin widget registry.
- API layer for integrations.

From `README.md` long-term roadmap:

- Marketplace for apps/plugins.
- Multi-tenant deployment support.
- Advanced analytics and forecasting.
- Mobile-first dashboards.

## Manufacturing Development Direction — Reconciled IPM-028

The existing Manufacturing roadmap is extended by the canonical IPM-028
reconciliation record, not by a second roadmap system:
`docs/architecture/ipm/ipm-028-mold-revision-lifecycle-and-manufacturing-roadmap-2026-11-29.md`.

The dependency order is mold revision lifecycle → mold/machine compatibility
and process configuration → BOM/material requirements and capacity →
production planning/scheduling → execution/QC/dispatch/reconciliation →
procurement, staff, inventory, containers, pallets, storage, and logistics
reservations → OEE, cost, traceability, and end-to-end acceptance.

Existing Products, BOM, Machines, PartMachineMap, MaterialManagement,
ProductionPlans, ProductionEntries, Assembly, QC, Dispatch, Procurement, and
SBAIO Staff/scheduling capabilities remain authoritative. Hako/box, pallet,
space/storage, maintenance, and telemetry are deferred candidates requiring
owner and boundary decisions; no new app, module, schema, or parallel master
data is approved by IPM-028.

### IPM-040 Quality Control traceability foundation

Implemented the owner-approved bounded foundation from the IPM-039 assessment:
nullable exact `qc_entries.production_entry_id` linkage, canonical admission
through the persisted ProductionEntry → ProductionPlan organization and
historical snapshot chain, and a read-only organization-scoped projection with
explicit QC lifecycle and incomplete-attribution states. Legacy/unlinked rows
remain unattributed and are not backfilled. No quality KPI, defect,
disposition, scrap, corrective-action, route, report, export, dashboard, or
IPM-041 behavior was added. Mandatory second-pass review and governed
qualification remain pending; qualification is blocked by missing
owner-controlled `OH_IPM_*` attestation.

IPM-040 second-pass review and qualification preparation are complete. Governed
database qualification remains blocked by missing owner-controlled
`OH_IPM_*` attestation. IPM-042 subsequently added the approved,
detail-only ProductionEntries consumer; its source contract passed **57/57**.

The existing regression backlog retains two unrelated default-runner blockers:
Procurement concurrency lacks its `procurement_requests` fixture table, and
SBAIO sales-status rejects staged repository identity. They were not
investigated or corrected by IPM-041/IPM-042.

### Proposed next milestone — IPM-043 Production Control Readiness Boundary

Recommend one bounded functional increment on the existing ProductionPlans
detail surface: a read-only, organization-admitted readiness packet for an
exact pinned plan before execution. It should show planning identity and target
completeness, exact revision/snapshot status, recorded execution evidence, and
explicit `unavailable`/`not_authorized` states for machine availability,
material/inventory, staffing, and release authority. It must not create a
release action, reinterpret `InProgress`, allocate resources, reserve stock,
assign staff, or mutate production records.

This is preferred over further isolated QC work because QC traceability is now
available to its approved consumer, while the plan-to-execution control gap
still blocks a trustworthy production workflow. Essential owner decisions are
the release owner/state/permission, readiness blocker policy, machine shared
catalog authority, and material inventory-read authority. No IPM-043
implementation has started.

**Disposition (2026-12-15):** IPM-043 has since been implemented at source
level as the bounded ProductionPlans readiness packet recorded in
`docs/CURRENT.md`; the proposal above is preserved as its historical
rationale. Its essential owner decisions and qualification dependencies
remain as recorded there and in the IPM-043 closeout.

## Proposed Qualification Milestone (not approved)

Manufacturing production-control readiness qualification is a Planner–Worker
proposal (2026-12-15), not an Owner-approved roadmap change and not a
replacement for the IPM-028 dependency order.

- Intended outcome: qualify the delivered Manufacturing planning, execution,
  quality, disposition, machine-evidence and handover capabilities as one
  coherent operational journey.
- Exit criteria: record and report access model enforced; outstanding
  migrations qualified in an authorized disposable environment; one
  authenticated journey demonstrated (leader exceptions -> readiness ->
  entry recording -> exact QC traceability -> disposition -> handover);
  negative authorization cases pass; unavailable machine, staffing, inventory
  and release authority remain explicit; deployment restrictions retained.
- Prerequisites: Owner decisions on record/report access and legacy records;
  renewed `OH_IPM_*` disposable qualification authorization; an authenticated
  browser/HTTP acceptance executor.
- Qualification references remain `scripts/testing/README.md` and
  `docs/architecture/ipm/ipm-020-consolidated-database-qualification-readiness.md`.

## Leader workspace follow-ups — reconciled 2026-12-28

From the Pass 1-4 production-leader/planner workspace upgrades on the served
dev tree (`ab745de5`, uncommitted; canonical record:
`docs/active/OH-LEADER-WORKSPACE-USABILITY-01.md` and
`docs/progress.yaml`):

1. **OH-LEADER-RECONCILE-PUBLISHED-01** — Reconcile the diverged served range
   (Passes 1-4: honest coverage/KPI disclosure, planning workspace, SBAIO
   staffing seam, planned-plan adjustment, leader print pack) onto published
   main via reviewed cherry-pick/file-level integration with re-verification.
2. **OH-LEADER-MACHINE-BADGES-01** — Machines availability badge parity in the
   served tree (adapter enrichment + badge rendering reusing the IPM-045 read
   contract unchanged).
3. **OH-LEADER-LEGACY-PLANNING-01** — Decision-gated: admission contract for
   planning evidence on legacy null-organization plans/products, consistent
   with the documented legacy index policy without widening disclosure.

Retained blockers: dashboard (Machine/QC/Assembly) isolation disposable
qualification pending explicit Owner authorization; inventory authority lane
blocked under OH-MFG-INVENTORY-MUTATION-01; authenticated browser acceptance
requires serving the published tree.

## Documentation Backlog

- ~~Convert the long session-history block currently inside root `AGENTS.md` into a reviewed historical archive when there is a dedicated docs-cleanup task.~~ Done 2026-12-12: root `AGENTS.md` history archived to `docs/history/agents-session-log.md` (7,453 lines, 304 blocks); `AGENTS.md` is now 514 lines of rules.
- Add or update active task briefs under `docs/active/` only when a task is truly live.
- Keep owner workspace docs synchronized with completed implementation evidence.
- ~~Run the reviewed markdown archive/marking pass defined by `docs/architecture/archive/audits/markdown-freshness-authority-audit.md`: resolve the `AGENT-COMPLIANCE-CHECKLIST.md` naming collision, extract root session logs into a historical archive, and add in-place status headers to confirmed superseded/stale candidates (grep gates/probes for doc references before any change).~~ Done 2026-12-12: root checklist archived to `docs/history/compliance-checklist-log.md` with a pointer stub left behind; 15 stale docs marked in place. See `docs/migration-cleanup/maps/batch-22-markdown-freshness-map.md` and `batch-23-root-session-log-extraction-map.md`.
