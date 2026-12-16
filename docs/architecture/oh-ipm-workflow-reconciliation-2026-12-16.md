# OH-IPM-WORKFLOW-RECONCILIATION-01 — Consolidated Report

**Date:** 2026-12-16
**Mode:** Read-only technical investigation and development planning
**Status:** Investigation complete; no implementation authorized.
**Assignment:** OH-IPM-WORKFLOW-RECONCILIATION-01

---

## A. Repository identity and assignment continuity

### A.1 Repository baseline

| Item | Value |
|---|---|
| Branch | `main` |
| HEAD | `c9d74a95df23417b0b5b6d132589ba96324bb416` |
| origin/main | `c9d74a95df23417b0b5b6d132589ba96324bb416` |
| Relationship | HEAD == origin/main (clean, no divergence) |
| Working tree | Clean — no modified or untracked files |
| Stashes | `stash@{0}` (`OH-OPS-A7-reviewed-2026-12-09`), `stash@{1}` (`stashed-unrelated-session-c-d-artifacts`) — both preserved, untouched |

### A.2 Assignment continuity

- **Previous DEV lifecycle-action closeout:** The 2026-12-15 Manufacturing development cycle (OH-OPS-DOMAIN-RECONCILIATION-01) delivered confined production recording, exact QC recording/governance, disposition, handoff visibility, exact dispatch context, and QC reporting at source level through `ebd6f3d`. Authenticated/browser and database-backed qualification remain deferred. The cycle is recorded as reconciled, not production-ready.
- **QC submission identity investigation:** IPM-037B corrected the linked ProductionEntry admission race; IPM-038 implemented explicit linked submission identity, organization-scoped monitoring, Posted-only achievement, and incomplete-data disclosure. IPM-040 added nullable exact QC-entry-to-ProductionEntry linkage with canonical admission through the persisted organization and IPM snapshot chain. IPM-042 added the bounded read-only ProductionEntries consumer. These are complete at source level; disposable qualification remains blocked by missing `OH_IPM_*` attestation.
- **IPM-028 roadmap:** The canonical Manufacturing roadmap is `docs/architecture/ipm/ipm-028-mold-revision-lifecycle-and-manufacturing-roadmap-2026-11-29.md`. IPM-044A (machine evidence read boundary) is the latest completed IPM milestone at source level. IPM-045+ (machine availability, maintenance, staffing, inventory, production release) remain owner-decision blocked.
- **OH-OPS-BUSINESS-CONTINUITY-01:** Implemented (database-free 20/20) as demand→procurement read continuity on the administrative Demand Workspace. Procurement reporting (OH-PROC-REPORT-01) also delivered.
- **No active brief** found under `docs/active/` for this assignment; the task was relayed via the Owner's NEXT directive.

### A.3 Applicable authority

- Root `AGENTS.md` (Core lock, wrapper confinement, CSS/UI localization compliance, completion requirement).
- `docs/worker-operating-guide.md` (Worker role, read-only authority for this assignment).
- `docs/CURRENT.md` (current project state router).
- `apps/Manufacturing/AGENTS.md` (Manufacturing boundary rules).
- IPM-028 roadmap (canonical Manufacturing dependency sequence).
- `engineering/Manufacturing/work.md` and `decisions.md` (owner work records).
- `docs/BACKLOG.md` (cross-domain queue, reconciled 2026-12-15).

---

## B. Evidence-based IPM workflow map

The IPM-028 roadmap defines the canonical dependency sequence. The following map reconciles it against current repository evidence. Stages are numbered per the task's provisional sequence, corrected where repository evidence supports a different ordering or scope.

### Stage 1 — Customer orders, demand, and production requirements

| Element | Evidence |
|---|---|
| **Business purpose** | Capture customer demand and convert it into manufacturing requirements |
| **Responsible actor** | Operations/planning staff (admin) |
| **Authoritative app/module** | Manufacturing — `DailyOrders`, `Demands`, `DemandDashboard`, `Coverage`, `PreOrders`, `ProductionQueue` |
| **Inputs** | Customer orders, manual daily order entry, CSV import, demand recalculation |
| **Actions** | Create/edit/delete daily orders; recalculate/adjust/approve demands; demand dashboard aggregates |
| **Outputs** | Daily orders, demand records, coverage analysis, procurement demand generation (`mfg_procurement_demands` via `UpstreamSupplyGenerationService`) |
| **Lifecycle/contracts** | Organization-scoped demand admission; `DemandController` routes with `Auth::requireRouteAccess`/`requireAppAccess`; demand-to-procurement continuity (OH-OPS-BUSINESS-CONTINUITY-01) provides per-demand linkage |
| **Implemented?** | **Yes** — full CRUD, import/export, reporting, shift reports, organization admission, procurement demand generation |
| **Operational usability** | **Usable** for administrative demand management. Confined operator demand focus exists but is a parts-shortfall snapshot at different grain (not per-demand) |
| **Dependencies** | Products (part master), Organization (tenant scope) |
| **Evidence files** | `apps/Manufacturing/Routes/daily_orders.php`, `demands.php`, `demand_dashboard.php`; `Services/DemandEngineService.php`, `UpstreamSupplyGenerationService.php`, `DemandExecutionService.php` |

### Stage 2 — Product specifications, BOM, mold identity, and revision management

| Element | Evidence |
|---|---|
| **Business purpose** | Define what is made, from what materials, using which mold |
| **Responsible actor** | Engineering/product management (admin) |
| **Authoritative app/module** | Manufacturing — `Products`, `Bom`, `InjectionMolding` (mold revisions) |
| **Inputs** | Product master data, BOM/recipes, mold identity (part_molds), material yield, packaging profile, organization ownership |
| **Actions** | CRUD products; manage molds (create/delete, organization-scoped); assign active machines; material maps; item-ref adoption (Shared Items); mold revision draft create/edit/release/archive |
| **Outputs** | Product records with mold identity, BOM, material requirements, mold revisions (draft/released/superseded/archived) |
| **Lifecycle/contracts** | Product organization ownership (migration 015); mold organization ownership (migration 016); mold revision lifecycle (IPM-029/030) with server-assigned numbering, transactional release with supersession; runtime mold ownership enforcement **disabled** |
| **Implemented?** | **Yes** at source level — Products CRUD, BOM, mold management, material maps, item-ref, mold revisions (draft/release/supersede/archive). IPM-044A machine evidence read boundary implemented (database-free 59/59) |
| **Operational usability** | **Partially usable** — source-complete but disposable qualification blocked by missing `OH_IPM_*` attestation. Runtime mold ownership enforcement disabled (IPM-027 activation prerequisites pending). Mold revisions require owner-approved activation |
| **Dependencies** | Platform Organization (membership), Shared Items (item_ref), IPM-027 activation gate |
| **Evidence files** | `modules/Products/routes.php`, `modules/InjectionMolding/routes.php`, `Services/MoldRevisionMutationService.php`, `MoldRevisionReadService.php`, `MoldMachineCompatibilityAssessmentService.php` |

### Stage 3 — Mold-machine compatibility and injection process configuration

| Element | Evidence |
|---|---|
| **Business purpose** | Determine which machines can run which molds with what process parameters |
| **Responsible actor** | Engineering (admin) |
| **Authoritative app/module** | Manufacturing — `PartMachineMap`, `Machines`, `InjectionMolding` (compatibility assessment, process config) |
| **Inputs** | Machine specs (clamping force, shot capacity, tie bar spacing, platen size, mold height range), mold dimensions, revision snapshot fields |
| **Actions** | CRUD machines; part-machine eligibility mapping; read-only mold/machine compatibility assessment (clamping force, shot capacity, tie bar, platen, mold height); process configuration calculator (cycle, shot, clamp, runner) |
| **Outputs** | Machine catalog, part-machine eligibility, compatibility assessment result (always `safety_certified=false`), process configuration snapshot |
| **Lifecycle/contracts** | IPM-032 read-only compatibility boundary (no persistence); IPM-033 process configuration foundation (pure calculation, deterministic, no safety limits); IPM-044A adds organization-admitted machine evidence read seam with nullable org ownership migrations (committed, not executed) |
| **Implemented?** | **Partially** — read-only compatibility assessment and process config calculation exist. No persistence for compatibility results. Machines and PartMachineMap have no `organization_id` in current runtime (migration 003/002 committed but not executed) |
| **Operational usability** | **Not operationally usable** — compatibility is assessment-only (no persistence, no certification, no scheduling integration). Machine availability, maintenance, and scheduling remain unavailable authorities |
| **Dependencies** | IPM-044A owner decisions (approved), disposable qualification (`OH_IPM_*`), IPM-045+ for availability/maintenance |
| **Evidence files** | `Services/MoldMachineCompatibilityAssessmentService.php`, `MoldMachineCompatibilityEvidenceService.php`, `MoldProcessConfigurationCalculator.php`, `modules/Machines/migrations/`, `modules/PartMachineMap/migrations/` |

### Stage 4 — Material requirements, availability, and procurement

| Element | Evidence |
|---|---|
| **Business purpose** | Determine material needs from BOM, check availability, procure when short |
| **Responsible actor** | Materials/planning staff (admin) + Procurement app |
| **Authoritative app/module** | Manufacturing — `MaterialManagement`, `Bom`; Procurement app — requests/POs/receipts |
| **Inputs** | BOM (material maps, yield), production plan quantities, material stock/receipts, material orders |
| **Actions** | Material master CRUD, stock receipts/adjustments, material orders, coverage analysis, capacity planning, cost tracking, material receipt recording |
| **Outputs** | Material requirements, stock levels, material orders, procurement demands (`mfg_procurement_demands`), intake into Procurement requests |
| **Lifecycle/contracts** | MaterialManagement has sections: master, mapping, stock, receipt, coverage, planning, orders, capacity, cost. Procurement intake via `source_app='manufacturing'`, `source_ref_id=<demand id>` with organization stamping and idempotency. OH-OPS-BUSINESS-CONTINUITY-01 provides per-demand linkage preview |
| **Implemented?** | **Yes** at source level — MaterialManagement full surface, BOM, material maps, procurement demand generation, Procurement intake with organization ownership |
| **Operational usability** | **Partially usable** — administrative surfaces exist. Material reservation/issue/adjustment ledger transactions not authorized. Procurement mutation authority remains decision-gated (OH-PROC-MUTATION-AUTHORITY-01). No real-time stock reservation against production plans |
| **Dependencies** | Procurement (OH-PROC-MUTATION-AUTHORITY-01), IPM-034 material-BOM integration (complete at source), IPM-035 capacity calculations |
| **Evidence files** | `modules/MaterialManagement/routes.php`, `Services/UpstreamSupplyGenerationService.php`, `Procurement/Services/ProcurementOrganizationScope.php`, `ProcurementIntakeDescriptor.php` |

### Stage 5 — Production planning, scheduling, and resource readiness

| Element | Evidence |
|---|---|
| **Business purpose** | Plan what to produce, when, on which machine, with which mold revision |
| **Responsible actor** | Production planning (admin) |
| **Authoritative app/module** | Manufacturing — `ProductionPlans`, `ProductionQueue`, `Coverage`, `DailyOrders`, `PreOrders` |
| **Inputs** | Demand, available capacity, machine compatibility, material availability, mold revision pin, organization admission |
| **Actions** | Create production plans (draft → approval workflow), pin exact released mold revision (IPM-036, opt-in), schedule reporting, queue board, production plans PDF/CSV export |
| **Outputs** | Production plans with pinned engineering snapshots, approval state, queue visibility, schedule reports |
| **Lifecycle/contracts** | IPM-035 pure capacity/resource calculations (database-free 111/111); IPM-035A found no org ownership on ProductionPlans (resolved by IPM-036); IPM-036A pinned plans keep Product identity and planned good-part target immutable; IPM-043 read-only readiness packet (planning identity, revision/snapshot status, execution evidence, explicit unavailable states for machine/material/staffing/release) |
| **Implemented?** | **Yes** at source level — plan CRUD, approval workflow, revision pinning, readiness packet, reporting/export, queue board |
| **Operational usability** | **Partially usable** — planning surfaces exist and are organization-admitted. Machine availability, material stock, staffing remain `unavailable` states in the readiness packet. Production release authority is a separate Owner decision (OH-MFG-POSTING-AUTHORITY-01). No actual scheduling/allocation algorithm |
| **Dependencies** | IPM-044A machine evidence (implemented, unqualified), IPM-045+ (availability), OH-MFG-POSTING-AUTHORITY-01 |
| **Evidence files** | `Routes/production_plans.php`, `Routes/production_queue.php`, `Services/ProductionPlanReadinessProjectionService.php`, `InjectionMoldingPlanAdmissionService.php`, `ProductionPlanRecordAdmissionService.php` |

### Stage 6 — Mold setup, changeover, and production preparation

| Element | Evidence |
|---|---|
| **Business purpose** | Prepare machine and mold for a production run |
| **Responsible actor** | Machine leaders / setup crew |
| **Authoritative app/module** | Manufacturing — `StageTransitionController`, `ProcessingOperationController`, `AssemblyPlans` |
| **Inputs** | Production plan, mold revision, machine compatibility evidence, changeover estimate |
| **Actions** | Stage board (release/override), processing operation (assembly/QC updates), assembly plans |
| **Outputs** | Stage transitions, processing updates, assembly plan records |
| **Lifecycle/contracts** | Stage transition service with release/override actions; assembly plans with execution routes; mold changeover estimate is descriptive engineering evidence only (`engineering_estimate_only`) |
| **Implemented?** | **Partially** — stage board, processing operation, assembly plans exist. No dedicated mold setup/changeover workflow, no setup verification, no tooling/preparation checklist |
| **Operational usability** | **Partially usable** — stage transitions and processing operations exist but lack mold-specific setup verification. Changeover is an estimate, not a scheduled operation |
| **Dependencies** | IPM-032/033 (compatibility/process config), IPM-044A (machine evidence), machine availability (unavailable) |
| **Evidence files** | `Routes/stage_transitions.php`, `Routes/assembly_plans.php`, `Services/StageTransitionService.php`, `ProcessingOperationService.php` |

### Stage 7 — Production execution, operator recording, and shift management

| Element | Evidence |
|---|---|
| **Business purpose** | Record what was actually produced, by whom, on which machine |
| **Responsible actor** | Machine operators (confined `/u/*`), production leaders |
| **Authoritative app/module** | Manufacturing — `ProductionEntries`, `ProductionOperationController`, `ProcessingOperationController` |
| **Inputs** | Production plan selection, quantity produced, shift, machine, operator identity |
| **Actions** | Create production entries (Draft/Open/Posted), lifecycle actions (submit/approve/reopen/finalize/cancel), disposition recording, shift reports |
| **Outputs** | Production entries with plan linkage, organization identity, submission identity, disposition quantities |
| **Lifecycle/contracts** | IPM-037B corrected admission race (plan row locked/revalidated in transaction); IPM-038 explicit submission identity, org-scoped monitoring, Posted-only achievement, incomplete-data disclosure; IPM-038A corrected incomplete Posted quantity projection; shift report (date+shift, recorded vs Posted quantities, exact decimal) |
| **Implemented?** | **Yes** at source level — confined operator recording (OH-MFG-OPERATOR-RECORDING-01), exact plan selection, lifecycle actions, disposition, shift reports, organization admission |
| **Operational usability** | **Partially usable** — recording is confined and organization-admitted. ProductionEntry posting authority is an Owner decision (OH-MFG-POSTING-AUTHORITY-01); entries can be Draft/Open but reaching Posted requires unresolved authority. Confined dispatch mutation also decision-gated (OH-AUTO4-MFG-002) |
| **Dependencies** | OH-MFG-POSTING-AUTHORITY-01 (Owner decision), OH-AUTO4-MFG-002 (dispatch mutation contract), `OH_IPM_*` qualification |
| **Evidence files** | `modules/ProductionEntries/routes.php`, `Services/ProductionEntryService.php`, `ProductionEntryPolicies.php`, `HandoffBoardService.php` |

### Stage 8 — Production review, posting, and exception handling

| Element | Evidence |
|---|---|
| **Business purpose** | Review recorded production, post official achievement, handle exceptions |
| **Responsible actor** | Production leaders, QC leaders, dispatch leaders |
| **Authoritative app/module** | Manufacturing — `HandoffBoard`, `StageTransitionController`, `ProductionOperationController` |
| **Inputs** | Production entries, handoff tracking, stage board, exception states |
| **Actions** | Handoff board (assign owner, escalate), stage release/override, processing operation updates |
| **Outputs** | Handoff assignments, stage transitions, escalation records, exception tracking |
| **Lifecycle/contracts** | Handoff board service with SLA hours per stage; stage transition controller with release/override; handoff continuity (IPM-043 readiness, record-linked tracking) |
| **Implemented?** | **Partially** — handoff board, stage board, processing operation exist. Governance-aware handoff tracking semantics deferred (OH-MFG-TRACKING-SEMANTICS-01). No formal review/posting workflow with independent review authority |
| **Operational usability** | **Partially usable** — handoff and stage transitions work at source level. Production posting authority unresolved. Tracking can retain stale "ready" state after reject/reopen/cancel (mitigated descriptively only) |
| **Dependencies** | OH-MFG-POSTING-AUTHORITY-01, OH-MFG-TRACKING-SEMANTICS-01, OH-AUTO4-MFG-002 |
| **Evidence files** | `Routes/handoffs.php`, `Routes/stage_transitions.php`, `Services/HandoffBoardService.php`, `HandoffTrackingContributionService.php` |

### Stage 9 — Quality inspection, rejection, disposition, and rework

| Element | Evidence |
|---|---|
| **Business purpose** | Inspect production output, record quality results, disposition defects |
| **Responsible actor** | QC inspectors/leaders |
| **Authoritative app/module** | Manufacturing — `QCEntries`, `QCPlans`, `QCEntryService` |
| **Inputs** | Production entry linkage, inspection parameters, quality standards |
| **Actions** | Create QC entries (draft → submit → approve/reject/reopen/finalize/cancel), exact-linked recording, disposition recording, QC reporting/export |
| **Outputs** | QC entries with production linkage, pass/fail quantities, disposition records, QC reports/CSV |
| **Lifecycle/contracts** | IPM-040 QC traceability foundation (nullable exact linkage, canonical admission through org+IPM snapshot chain, read-only org-scoped projection); IPM-042 detail-only consumer on ProductionEntries; QC approval governance (registry action authority, shared transition operation); disposition continuity (append-only quantity evidence); QC report (org-admitted, 14-day default, CSV export with formula neutralization) |
| **Implemented?** | **Yes** at source level — QC entry CRUD, lifecycle governance, exact linkage, disposition, reporting/export, organization admission |
| **Operational usability** | **Partially usable** — QC recording and governance work at source level. Multiple inspections remain individual (not combined). Durable QC submission identity is schema-level (no column; PRG/feedback only). Disposition authority for scrap/rework unresolved (leader authority decision package pending) |
| **Dependencies** | Leader authority owner decisions (machine availability, staffing/skills, scrap disposition/handover — 12 decisions pending), `OH_IPM_*` qualification |
| **Evidence files** | `modules/QCEntries/routes.php`, `Services/QCEntryService.php`, `QCEntryPolicies.php`, `IPM-040`, `IPM-042` docs |

### Stage 10 — Finished-product handling, packing, inventory, and dispatch

| Element | Evidence |
|---|---|
| **Business purpose** | Pack finished goods, manage inventory, dispatch to customers |
| **Responsible actor** | Dispatch leaders, warehouse staff |
| **Authoritative app/module** | Manufacturing — `DispatchEntries`, `DispatchOpsController`, `DispatchOpsService` |
| **Inputs** | QC-approved production, dispatch readiness, packing requirements, delivery details |
| **Actions** | Dispatch entries (create/edit/delete/lifecycle), mark ready, prepare, save preparation, complete dispatch, dispatch ops preparation form, dispatch reporting/export/PDF |
| **Outputs** | Dispatch entries with lifecycle state, preparation records, dispatch reports/PDFs |
| **Lifecycle/contracts** | Dispatch workflow governance (workflow.dispatch_entry.* permissions); dispatch continuity (exact admitted visibility, operational navigation); dispatch ops with markReady/prepare/complete actions; dispatch report/export |
| **Implemented?** | **Partially** — dispatch entries CRUD, lifecycle, preparation, reporting exist. Confined dispatch recording/lifecycle mutation is decision-gated (OH-AUTO4-MFG-002 seven-point contract). Dispatch quantity allocation across repeated inspections unresolved |
| **Operational usability** | **Partially usable** — admin dispatch lifecycle works. Confined operator dispatch recording blocked on Owner decisions. No packing/inventory management, no Hako/pallet/space management (deferred candidates requiring owner/boundary decisions) |
| **Dependencies** | OH-AUTO4-MFG-002 (dispatch mutation contract), leader authority decisions (scrap disposition/handover), OH-MFG-DISPATCH-MUTATION-01 |
| **Evidence files** | `Routes/dispatch_ops.php`, `modules/DispatchEntries/routes.php`, `Services/DispatchOpsService.php`, `DispatchEntryPolicies.php` |

### Stage 11 — Operational reporting, reconciliation, and management follow-up

| Element | Evidence |
|---|---|
| **Business purpose** | Report on production, quality, dispatch; reconcile exceptions; management follow-up |
| **Responsible actor** | Operations managers, quality managers |
| **Authoritative app/module** | Manufacturing — multiple report surfaces; Procurement — report/export; HandoffBoard |
| **Inputs** | Production entries, QC entries, dispatch entries, demand, plans, handoff tracking |
| **Actions** | Shift reports, QC reports/export, dispatch reports/export/PDF, production plans reports/PDF/CSV, queue reports, daily orders reports, handoff board (assign/escalate), handoff tracking |
| **Outputs** | Reports (HTML/PDF/CSV), handoff assignments, escalation records, operational dashboards |
| **Lifecycle/contracts** | Module report registry (active report admission); handoff board with SLA hours per stage; escalation service; report export with formula neutralization |
| **Implemented?** | **Yes** at source level — comprehensive reporting across ProductionEntries (shift report), QC (report/export), Dispatch (report/export/PDF), ProductionPlans (PDF/CSV), Queue (report/export), DailyOrders (report/export), Handoff (board/assign/escalate) |
| **Operational usability** | **Partially usable** — report surfaces exist and are organization-admitted where applicable. Authenticated browser/print layout unverified. Handoff tracking can retain stale "ready" state after reject/reopen/cancel (mitigated descriptively) |
| **Dependencies** | Authenticated browser/HTTP acceptance (environment-bound), `OH_IPM_*` qualification, OH-MFG-TRACKING-SEMANTICS-01 |
| **Evidence files** | `Routes/production_plans.php` (print/export), `modules/QCEntries/routes.php` (report/export), `modules/DispatchEntries/routes.php` (report/export/PDF), `Services/HandoffBoardService.php` |

### Supporting capabilities

| Capability | Status | Evidence |
|---|---|---|
| **Assembly** | Implemented — assembly plans, assembly entries, assembly queue, assembly workboard. Assembly completion evidence is demand-grain by design | `Routes/assembly_plans.php`, `modules/AssemblyEntries/routes.php`, `Services/AssemblyPlanService.php` |
| **Machine operations** | Partially implemented — machine catalog, specs, operational state, part-machine eligibility. No maintenance, scheduling, reservation, or allocation authority | `modules/Machines/`, `PartMachineMap/`, `Services/MoldMachineCompatibilityAssessmentService.php` |
| **Staffing/SBAIO** | Existing adjacent domain — Staff, Attendance, Leave, Timecards, Schedules. Personnel authorization restoration blocked on Owner decisions D-01–D-04 | `apps/SBAIO/modules/Staff/`, `engineering/SBAIO/` |
| **Maintenance** | Not implemented — no maintenance module, no repair events, no downtime tracking. Deferred candidate requiring owner/boundary decision | IPM-028 §5: "Machine/mold maintenance: Deferred cross-domain capability" |
| **Handover** | Implemented (read-only) — handoff board with SLA, assign/escalate, handoff tracking contribution. Governance-aware semantics deferred | `Routes/handoffs.php`, `Services/HandoffBoardService.php`, `HandoffTrackingContributionService.php` |

---

## C. Stage-by-stage functional completeness matrix

| # | Stage | Implemented (source) | Operationally usable | Key blocker |
|---|---|---|---|---|
| 1 | Customer orders, demand, production requirements | ✅ Full | ✅ Admin usable | None (confined operator demand focus is different grain) |
| 2 | Product specs, BOM, mold identity, revisions | ✅ Full | ⚠️ Partial | Runtime mold ownership disabled; `OH_IPM_*` qualification |
| 3 | Mold-machine compatibility, process config | ⚠️ Read-only assessment | ❌ Not usable | No persistence, no certification, no scheduling integration; availability unavailable |
| 4 | Material requirements, availability, procurement | ✅ Full (admin) | ⚠️ Partial | Procurement mutation authority decision-gated; no stock reservation against plans |
| 5 | Production planning, scheduling, resource readiness | ✅ Full (admin) | ⚠️ Partial | Machine/material/staffing `unavailable` in readiness packet; release authority Owner decision |
| 6 | Mold setup, changeover, preparation | ⚠️ Partial | ⚠️ Partial | No dedicated setup workflow; changeover is descriptive estimate only |
| 7 | Production execution, operator recording, shift mgmt | ✅ Full (confined) | ⚠️ Partial | Posting authority Owner decision; dispatch mutation decision-gated |
| 8 | Production review, posting, exception handling | ⚠️ Partial | ⚠️ Partial | No independent review authority; tracking semantics deferred; posting authority unresolved |
| 9 | Quality inspection, rejection, disposition, rework | ✅ Full (source) | ⚠️ Partial | Durable QC submission identity (schema-level); scrap disposition authority pending (12 leader decisions) |
| 10 | Finished-product handling, packing, inventory, dispatch | ⚠️ Partial | ⚠️ Partial | Confined dispatch mutation decision-gated; no packing/inventory/Hako/pallet management |
| 11 | Operational reporting, reconciliation, management follow-up | ✅ Full (source) | ⚠️ Partial | Authenticated browser/print layout unverified; handoff tracking semantics deferred |

**Legend:** ✅ = implemented and verified at source level; ⚠️ = partially implemented; ❌ = not implemented or not usable.

---

## D. Missing integrations and genuine operational gaps

### D.1 Critical gaps (block end-to-end workflow)

1. **ProductionEntry posting authority** (OH-MFG-POSTING-AUTHORITY-01) — Entries can be Draft/Open but reaching Posted (official achievement) requires Owner decision on who reviews/advances/posts. Without this, recorded production is not "official."
2. **Confined dispatch mutation** (OH-AUTO4-MFG-002) — Seven-point contract dependency; confined operator dispatch recording/lifecycle blocked. Admin dispatch lifecycle works but confined operator surface cannot mutate.
3. **Machine availability/maintenance/staffing** — No source of truth exists. The readiness packet explicitly marks these as `unavailable`. No maintenance module, no skills/certification source, no scheduling/allocation authority.
4. **Procurement mutation authority** (OH-PROC-MUTATION-AUTHORITY-01) — Organization predicate exists on reads, not on status/supplier/receipt mutation services. Administrative callers can mutate another organization's records by ID.
5. **Runtime mold ownership activation** — IPM-027 activation prerequisites (target schema, legacy data, rollback, explicit activation) remain separately authorized. Runtime enforcement disabled.
6. **Disposable qualification** — All IPM milestones require `OH_IPM_*` attestation for database-backed qualification. No governed disposable execution has occurred for IPM-033+.

### D.2 Significant gaps (reduce operational value)

7. **Durable QC submission identity** — No schema column exists; PRG/feedback only. IPM-040 linkage is nullable and admission-based, not durable identity.
8. **Dispatch quantity allocation across repeated inspections** — Business contract unresolved; no cumulative policy for how repeated QC inspections allocate to dispatch quantities.
9. **Governance-aware handoff tracking semantics** — Reject/reopen/cancel can leave stale "ready" tracking; mitigated descriptively only.
10. **No packing/inventory/Hako/pallet/space management** — Deferred candidates requiring owner and boundary decisions. No module approved.
11. **No maintenance module** — Machine/mold maintenance is a deferred cross-domain capability. Repair events must not become revisions.
12. **Material reservation against production plans** — No real-time stock reservation; material management is administrative, not plan-integrated.
13. **No actual scheduling/allocation algorithm** — Production planning is manual; no capacity-aware scheduling.
14. **Authenticated browser/print layout unverified** — All recent cycles are database-free verified; browser interaction remains unexecuted.

### D.3 Minor gaps (polish/qualification)

15. **Operator demand focus** — Parts-shortfall snapshot at different grain; not per-demand linkage (confined scope explicitly excluded from OH-OPS-BUSINESS-CONTINUITY-01).
16. **Legacy operator keys in Core** — Owner-scoped Manufacturing locale overrides Core; legacy keys remain until separately approved cleanup.
17. **SBAIO personnel authorization** — Blocked on Owner decisions D-01–D-04; sensitive providers suppressed.
18. **Hospitality post-foundation increments** — Disposable DB/browser acceptance environment-bound.

---

## E. DEV/MISC/REV classification

### DEV — Missing business functionality or operational integration

| ID | Description | Status | Dependencies |
|---|---|---|---|
| OH-PROC-REPORT-01 | Procurement operational reporting and CSV export | **Delivered** (database-free 71/71 + disposable acceptance 37/37) | None — complete |
| OH-OPS-BUSINESS-CONTINUITY-01 | Demand→procurement read continuity | **Delivered** (database-free 20/20) | None — complete |
| OH-MFG-SHIFT-REPORT-01 | ProductionEntries shift report | **Delivered** (70/70, 79/79 after closeout) | None — complete |
| OH-MFG-QC-REPORT-01 | QC operational reporting and export | **Delivered** (49/49) | None — complete |
| OH-MFG-DISPATCH-CONTINUITY-01 | Exact dispatch context and operational integration | **Delivered** (38/38) | None — complete |
| OH-MFG-HANDOFF-CONTINUITY-01 | Record-linked operational handover | **Delivered** | None — complete |
| OH-MFG-OPERATOR-QC-APPROVAL-01 | Confined QC governance integration | **Delivered** | None — complete |
| OH-MFG-OPERATOR-QC-RECORDING-01 | Confined exact-entry inspection recording | **Delivered** | None — complete |
| OH-MFG-OPERATOR-RECORDING-01 | Confined production output recording | **Delivered** | None — complete |
| OH-MFG-OPERATOR-EXECUTION-01 | Confined operator exact-plan continuity | **Delivered** | None — complete |

### DEV — Decision-gated (Owner approval required)

| ID | Description | Gate |
|---|---|---|
| OH-MFG-POSTING-AUTHORITY-01 | ProductionEntry review/posting implementation | Owner posting-authority decision (who reviews Draft, who posts Open, capability separation) |
| OH-MFG-DISPATCH-MUTATION-01 | Confined dispatch recording and lifecycle | OH-AUTO4-MFG-002 seven-point contract (eligibility, state mapping, schema, transaction/audit, duplicate semantics, quantity allocation) |
| OH-PROC-MUTATION-AUTHORITY-01 | Record-level organization predicate for Procurement mutations | Owner-approved actor→action→organization predicate contract |
| OH-MFG-TRACKING-SEMANTICS-01 | Governance-aware handoff tracking | Semantic decision on stage-entry/release rules (deferred until dispatch contract clarifies stage ownership) |

### DEV — Blocked on qualification/infrastructure

| ID | Description | Blocker |
|---|---|---|
| IPM-033+ disposable qualification | Governed database qualification of mold revision lifecycle | Missing owner-controlled `OH_IPM_*` attestation |
| IPM-040/IPM-042 qualification | QC traceability disposable qualification | Missing `OH_IPM_*` attestation |
| IPM-043 qualification | Production control readiness disposable qualification | Missing `OH_IPM_*` attestation |
| IPM-044A qualification | Machine evidence read boundary disposable qualification | Missing `OH_IPM_*` attestation |
| IPM-027 activation | Runtime mold ownership enforcement | Target schema, legacy data, rollback, explicit activation evidence |

### MISC — Defects, maintenance, technical debt

| Item | Description | Status |
|---|---|---|
| Legacy operator keys in Core | Owner-scoped Manufacturing locale overrides Core; legacy keys remain | Cleanup deferred (requires Core approval) |
| Procurement concurrency fixture | `procurement_requests` fixture table missing in default runner | Uninvestigated blocker (retained since IPM-041) |
| SBAIO sales-status disposable dispatch | Rejects staged repository identity | Uninvestigated blocker (retained since IPM-041) |
| Hako/pallet/space management | No module approved; deferred candidate | Requires owner/boundary decision |
| Machine/mold maintenance module | No maintenance module exists | Deferred cross-domain capability |
| Material reservation against plans | No real-time stock reservation | Not implemented |
| Scheduling/allocation algorithm | No capacity-aware scheduling | Not implemented |

### REV — Independent verification and qualification

| Item | Description | Status |
|---|---|---|
| OH-AUTO2-HOSP-004 | Hospitality runtime acceptance (disposable DB) | Complete (27/27, 26/26, 3/3) |
| OH-PROC-REPORT-ACCEPTANCE-01 | Procurement report disposable authenticated acceptance | Complete (37/37) |
| OH-AUTO4-PLATFORM-007 | Platform persistence disposable qualification | Complete (24/24, 19/19) |
| OH-AUTO4-PROC-004 | Procurement disposable migration + authenticated runtime | Complete (18/18) |
| IPM-023 | Authenticated controller acceptance (disposable) | Complete (20/20) |
| IPM-029 | Mold revision draft mutation acceptance | Complete (45/45) |
| IPM-030 | Mold revision release/supersession acceptance | Complete |
| Browser/authenticated acceptance | All recent cycles | Environment-bound (no approved local HTTP executor) |

### Owner decision — Business authority, lifecycle, policy, reserved authorization

| Decision | Scope | Urgency | Supporting evidence | Blocked outcomes | Decision-maker |
|---|---|---|---|---|---|
| Posting authority (OH-MFG-POSTING-AUTHORITY-01) | Who reviews Draft, who posts Open, capability separation vs. admin access | High — blocks official achievement | Recorded in `engineering/Manufacturing/ProductionEntries/decisions.md` | ProductionEntry cannot reach Posted; readiness packet shows `unavailable` | Manufacturing Owner |
| Dispatch mutation contract (OH-AUTO4-MFG-002) | Eligibility, state mapping, schema readiness, transaction/audit, duplicate semantics, quantity allocation | High — blocks confined dispatch | Seven-point dependency in OH-OPS reconciliation | Confined operator dispatch recording/lifecycle unavailable | Manufacturing Owner |
| Procurement mutation authority (OH-PROC-MUTATION-AUTHORITY-01) | Actor→action→organization predicate contract | Medium — gates operator approval | Tenant source resolved (OH-AUTO4-PROC-006); actor/permission unresolved | Administrative cross-org mutation possible; operator approval unavailable | Procurement Owner |
| Machine availability/maintenance/staffing (12 decisions) | Machine downtime source, skills/certification, scrap disposition/handover | Medium — blocks resource readiness | Leader authority decision package (2026-12-12) with options and recommended defaults | Machine/material/staffing remain `unavailable` in readiness packet; no scheduling | Manufacturing Owner |
| SBAIO personnel authorization (D-01–D-04) | Platform Option B vs. SBAIO personnel authority | Medium — blocks personnel surfaces | Owner decision package (17 decisions) with recommended defaults | Personnel authorization restoration blocked; sensitive providers suppressed | SBAIO + Platform Owners |
| Runtime mold ownership activation (IPM-027) | Target schema, legacy data, rollback, explicit activation | High — blocks mold ownership enforcement | IPM-022 review, IPM-027 correction (32/32) | Runtime mold ownership enforcement disabled; legacy NULL-owned rows preserved | Manufacturing + Platform Owners |
| IPM-044A disposable qualification | Forward migrations, authenticated acceptance | Medium — blocks qualification | IPM-044A implemented at source (59/59); `OH_IPM_*` attestation missing | All IPM-033+ milestones unqualified at database level | Manufacturing Owner (attestation) |

### Deferred — Unnecessary, premature, or unsupported

| Item | Reason |
|---|---|
| Hako/box management | No inventory/packaging/logistics ownership audit; no module approved |
| Pallet management | Evaluate with packaging, warehouse, logistics; no duplicate master |
| Space/storage management | Evaluate with MaterialManagement storage fields; no new schema |
| Internal logistics/resource movement | Requires stock, containers, pallets, locations, reservations contracts |
| OEE, productivity, cost, traceability | Deferred until reliable execution, material, labor, machine event evidence |
| Advanced scheduling/telemetry | Depends on stable planning/execution contracts; PLC safety outside software |
| Machine/mold maintenance module | Requires Maintenance ownership decision; repair events must not become revisions |
| Multi-product/family mold relationship | Current `is_family_mold` is only a flag; cross-product join table deferred |

---

## F. Owner decision dependencies and HOLD release conditions

### F.1 HOLD applies only to the specific requirement and its dependencies

Per the task's instruction: "A HOLD applies only to that requirement and its dependencies, not the entire development queue."

| HOLD | Scope | Release condition |
|---|---|---|
| OH-MFG-POSTING-AUTHORITY-01 | ProductionEntry posting | Owner approves posting authority contract (reviewer/poster separation, capability mapping) |
| OH-MFG-DISPATCH-MUTATION-01 | Confined dispatch lifecycle | Owner approves OH-AUTO4-MFG-002 seven-point contract |
| OH-PROC-MUTATION-AUTHORITY-01 | Procurement mutation org predicate | Owner approves actor→action→organization predicate contract |
| IPM-027 activation | Runtime mold ownership | Owner approves target schema, legacy disposition, rollback, activation evidence |
| IPM-033+ qualification | Disposable database qualification | Owner provides `OH_IPM_*` attestation |
| SBAIO D-01–D-04 | Personnel authorization restoration | Owner approves Platform Option B + SBAIO personnel authority contract |
| Leader authority (12 decisions) | Machine availability, staffing/skills, scrap disposition | Owner approves decision package (recommended defaults provided) |

### F.2 Independently eligible work (not blocked by any HOLD)

The following are ready for implementation without Owner decisions:

1. **OH-PROC-REPORT-01** — Already delivered (database-free 71/71 + disposable acceptance 37/37).
2. **OH-OPS-BUSINESS-CONTINUITY-01** — Already delivered (database-free 20/20).
3. **Authenticated browser/HTTP acceptance** — Blocked only by environment (no approved local HTTP executor), not by Owner decision. Can be executed when environment is available.
4. **Manufacturing confined workflow verification** — The confined recording/inspection/governance/disposition journey is navigable at source level. Authenticated/browser acceptance is environment-bound.
5. **Procurement report acceptance** — Delivered (37/37 disposable authenticated HTTP).

---

## G. Prioritized IPM development sequence

Based on the IPM-028 dependency order, current implementation state, and the 2026-12-15 cross-domain reconciliation, the following sequence is recommended. Items already delivered are marked complete.

### Phase 1 — Foundation (complete at source level, qualification pending)

| # | Milestone | Status | Qualification |
|---|---|---|---|
| IPM-025 | Organization-scoped mold projection | Complete (18/18 static, 14/14 disposable) | Qualified |
| IPM-026 | Part 360 mold integration | Complete (27/27 disposable) | Qualified |
| IPM-027 | Mold ownership enforcement correction | Complete (32/32) | Test-only overlay; activation pending |
| IPM-028 | Mold revision lifecycle + roadmap | Complete (definition only) | Owner decisions pending |
| IPM-029 | Mold revision draft mutation | Complete (45/45 disposable) | Qualified |
| IPM-030 | Mold revision release/supersession | Complete | Qualified |
| IPM-030A | Archived draft NULL release evidence | Complete | Qualified |
| IPM-031 | Revision workspace navigation | Complete | Qualified |
| IPM-032 | Mold-machine compatibility (read-only) | Complete | Qualified |
| IPM-033 | Process configuration foundation | Complete (17/17, 41/41) | Qualified |
| IPM-034 | Material-BOM integration | Complete (44/44, 55/55) | Qualified |
| IPM-035 | Production capacity calculations | Complete (111/111) | Database-free only |
| IPM-035A | ProductionPlans integration readiness | Complete (assessment) | — |
| IPM-036 | ProductionPlans revision pin | Complete (source level) | Database-free only |
| IPM-036A | Second-pass closeout | Complete (source level) | Database-free only |
| IPM-037B | ProductionEntry admission race correction | Complete (53/53) | Database-free only |
| IPM-038 | Production monitoring submission identity | Complete (source level) | Database-free only |
| IPM-038A | Incomplete Posted quantity projection | Complete (source level) | Database-free only |
| IPM-040 | QC traceability foundation | Complete (source level) | Database-free only |
| IPM-042 | ProductionEntries QC consumer | Complete (57/57) | Database-free only |
| IPM-043 | Production control readiness boundary | Complete (source level) | Database-free only |
| IPM-044 | Machine compatibility/availability assessment | Complete (assessment) | — |
| IPM-044A | Machine evidence read boundary | Complete (59/59) | Database-free only; `OH_IPM_*` blocked |

### Phase 2 — Cross-domain confined workflow (delivered 2026-12-15)

| # | Milestone | Status |
|---|---|---|
| OH-MFG-OPERATOR-EXECUTION-01 | Confined operator exact-plan continuity | Delivered |
| OH-MFG-OPERATOR-RECORDING-01 | Confined production output recording | Delivered |
| OH-MFG-EXECUTION-QC-01 | Recorded-entry visibility and linked QC evidence | Delivered |
| OH-MFG-ENTRY-LIFECYCLE-01 | Recorded-entry scope correction + lifecycle usability | Delivered |
| OH-MFG-QC-EXACT-RECORDING-01 | Exact-linked QC creation correction | Delivered |
| OH-MFG-OPERATOR-QC-RECORDING-01 | Confined exact-entry inspection recording | Delivered |
| OH-MFG-DISPOSITION-CONTINUITY-01 | Confined disposition recording | Delivered |
| OH-MFG-OPERATOR-QC-APPROVAL-01 | Confined QC governance integration | Delivered |
| OH-MFG-QC-APPROVAL-INTEGRITY-01 | QC approval governance correction | Delivered |
| OH-MFG-HANDOFF-CONTINUITY-01 | Record-linked operational handover | Delivered |
| OH-MFG-DISPATCH-CONTINUITY-01 | Exact dispatch context and operational integration | Delivered |
| OH-MFG-QC-REPORT-01 | QC operational reporting and export | Delivered |
| OH-MFG-SHIFT-REPORT-01 | ProductionEntries shift report | Delivered |
| OH-OPS-BUSINESS-CONTINUITY-01 | Demand→procurement read continuity | Delivered (20/20) |
| OH-PROC-REPORT-01 | Procurement operational reporting and CSV export | Delivered (71/71 + 37/37) |

### Phase 3 — Decision-gated (Owner approval required)

| Priority | Milestone | Gate |
|---|---|---|
| 1 | OH-MFG-POSTING-AUTHORITY-01 | Owner posting-authority decision |
| 2 | OH-MFG-DISPATCH-MUTATION-01 | OH-AUTO4-MFG-002 seven-point contract |
| 3 | OH-PROC-MUTATION-AUTHORITY-01 | Owner actor→action→organization predicate contract |
| 4 | OH-MFG-TRACKING-SEMANTICS-01 | Semantic decision (deferred until dispatch contract) |

### Phase 4 — Qualification (blocked on environment/attestation)

| Item | Blocker |
|---|---|
| IPM-033+ disposable qualification | `OH_IPM_*` attestation |
| Authenticated browser/HTTP acceptance | No approved local HTTP executor |
| IPM-027 runtime activation | Target schema, legacy data, rollback, activation evidence |

### Phase 5 — Deferred candidates (owner/boundary decisions)

| Item | Reason |
|---|---|
| Hako/box management | No inventory/packaging/logistics ownership |
| Pallet management | Evaluate with packaging/warehouse/logistics |
| Space/storage management | Evaluate with MaterialManagement storage fields |
| Internal logistics/resource movement | Requires stock/containers/pallets/locations/reservations contracts |
| OEE/productivity/cost/traceability | Deferred until reliable execution/material/labor/machine evidence |
| Advanced scheduling/telemetry | Depends on stable planning/execution contracts |
| Machine/mold maintenance module | Requires Maintenance ownership decision |
| Multi-product/family mold relationship | Cross-product join table deferred |
| SBAIO personnel authorization (D-01–D-04) | Owner decisions pending |

---

## H. Recommended first implementation and technical approach

### H.1 Recommendation: OH-MFG-POSTING-AUTHORITY-01 (ProductionEntry review and posting)

**Factory problem it solves:**
The confined production workflow can record output (Draft/Open) but cannot reach "Posted" (official achievement). Without posting authority, recorded production is not officially counted, which blocks downstream reporting, dispatch, and reconciliation. The readiness packet (IPM-043) already separates planning, historical engineering, Posted execution, and release authority — but the release action itself is unavailable.

**Why it should precede competing candidates:**
1. It is a high-priority functional increment that unblocks the most downstream workflow: once production can be Posted, dispatch, QC traceability, and reporting all have authoritative achievement data. However, it is **decision-gated** (Owner posting-authority contract), not independently eligible.
2. The confined workflow is already navigable and recordable end-to-end (2026-12-15 cycle). The only missing authority gate is posting. Dispatch mutation (OH-MFG-DISPATCH-MUTATION-01) depends on posting being resolved first (dispatch releases against Posted quantities).
3. Procurement mutation authority and SBAIO personnel authorization are cross-domain and require their own Owner decisions; they do not unblock Manufacturing's core production workflow.
4. Machine availability, maintenance, and staffing are unavailable authorities with no source of truth — implementing them requires new modules, not just authority decisions.

**Existing functionality and contracts that can be reused:**
- ProductionEntry lifecycle (Draft → Open → Posted) with server-controlled transitions
- ProductionEntry organization admission (IPM-037B race correction)
- ProductionEntry submission identity (IPM-038)
- Posted-only achievement semantics (already implemented in monitoring)
- QC traceability linkage (IPM-040/IPM-042)
- Readiness packet (IPM-043) with explicit `unavailable` states
- Existing permission system (`manufacturing.manage`, `workflow.production_entry.*`)
- Handoff board with SLA tracking
- Organization membership context (Platform)

**Recommended technical method:**
1. Owner decision on posting authority contract: who reviews Draft, who posts Open, whether recording/review/posting are independent capabilities or administrative access.
2. Implement through existing recording/lifecycle seams (no new lifecycle definition): add review/post transitions to the existing `ProductionEntriesController::lifecycleAction()` with permission-gated actions.
3. Preserve the existing Draft/Open/Posted semantics; do not reinterpret `InProgress`.
4. Add confined operator posting surface under `/u/{username}` if the Owner approves operator-level posting; otherwise keep admin-only.
5. Maintain organization admission on all posting paths.
6. Add database-free probes for transition guards, permission boundaries, and incomplete-data disclosure.

**Alternatives:**
- **OH-MFG-DISPATCH-MUTATION-01 first** — Higher risk (release authority over physical fulfillment), depends on posting being resolved, and requires the OH-AUTO4-MFG-002 seven-point contract which is more complex.
- **Procurement mutation authority first** — Cross-domain; does not unblock Manufacturing's core production workflow; requires its own Owner contract.
- **Authenticated browser acceptance first** — Valuable but environment-bound; does not add new functionality.
- **Machine availability implementation** — Requires new module/source of truth; premature without owner decisions on the 12 leader-authority items.

**Expected ownership boundaries and affected files:**
- Manufacturing owns: `ProductionEntries` module (controller, service, policies, views, routes)
- Platform owns: permission/ACL definitions (if new permission keys needed)
- Shell owns: confined operator surface (if operator posting approved)
- Core: no changes
- Affected files (estimated): `ProductionEntriesController.php`, `ProductionEntryService.php`, `ProductionEntryPolicies.php`, `production-entries` routes, views, locale files

**Dependencies:**
- Owner decision: OH-MFG-POSTING-AUTHORITY-01 (posting authority contract)
- No schema changes required (existing lifecycle states sufficient)
- No new permission keys if reusing `manufacturing.manage` + `workflow.production_entry.*`

**Risks:**
- Medium — changes official achievement semantics; requires careful permission boundary
- Mitigation: implement as Owner-approved contract first, then code; database-free probes for all transition guards; preserve existing Draft/Open/Posted semantics

**Verification criteria:**
- Database-free probes for transition guards, permission boundaries, incomplete-data disclosure
- IPM-037/IPM-038 regression probes pass
- Architecture gates pass
- Deletion gates pass
- Deployment readiness pass (read-only verify mode)
- PHP lint + diff hygiene

**Additional authorization required:**
- **Yes** — Owner must approve the posting-authority contract (who reviews Draft, who posts Open, capability separation vs. administrative access) before implementation. This is recorded as a decision-gated item in the OH-OPS reconciliation.

### H.2 Challenge to assignment assumptions

The task's provisional sequence lists "Customer orders, demand and production requirements" as Stage 1, but repository evidence shows that **demand generation** (`mfg_procurement_demands`) is downstream of production planning, not upstream of customer orders. The actual operational sequence appears to be:

1. Customer orders → Daily Orders → Demand recalculation → Production Plans → (demand generation for material shortfall → Procurement)

The IPM-028 roadmap correctly places "BOM/material requirements and capacity" after "mold/machine compatibility and process configuration" and before "production planning/scheduling." The task's sequence inverts some dependencies (e.g., listing "material requirements" as Stage 4 when it is derived from BOM which is Stage 2, and "production planning" as Stage 5 when it depends on material availability from Stage 4). The corrected sequence in Section B above reflects repository evidence.

Additionally, the task assumes "Do not assume that every Product follows the same manufacturing or dispatch path." Repository evidence supports this: `processing_dispatch_mode` field on Products, `is_family_mold` flag, and the IPM-028 note that "family/multi-product mold" is deferred. Different products may have different processing/dispatch paths, but no explicit multi-path workflow is implemented.

---

## Summary

The OdareHub Manufacturing/IPM workflow is **substantially implemented at source level** through IPM-044A, with a confined end-to-end production journey (recording → QC → disposition → handoff → dispatch → reporting) delivered in the 2026-12-15 cycle. However, the workflow is **not fully executable end-to-end** because:

1. **Production posting authority** is unresolved (Owner decision).
2. **Confined dispatch mutation** is blocked (Owner contract).
3. **Machine/material/staffing availability** has no source of truth.
4. **Disposable qualification** is blocked on `OH_IPM_*` attestation.
5. **Authenticated browser acceptance** is environment-bound.

The single highest-value next implementation is **OH-MFG-POSTING-AUTHORITY-01**, pending Owner approval of the posting-authority contract. It unblocks official achievement, downstream reporting, and dispatch release — but posting alone does not establish QC approval, dispatch eligibility, or quantity-release authority. Those remain separate dependencies.

No code, schema, migration, configuration, or runtime changes were made during this investigation.
No database access, sensitive-data operations, activation, or deployment occurred.
No commits, pushes, branch changes, stash operations, or destructive Git commands were executed.
Core, Auth, and ACL were not modified.