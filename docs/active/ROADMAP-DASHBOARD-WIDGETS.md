# ROADMAP-DASHBOARD-WIDGETS — Widget blueprint dataset actor scoping

Job: `ROADMAP-DASHBOARD-WIDGETS` (bounded slice). Authority: standing delegation
`OWNER-DELEGATION-20261228T172053Z` (verified in `docs/progress.yaml` umbrella
authorization text) + Planner assignment Relay 04a3449e (2026-12-30).

## Assignment (Relay 04a3449e, recorded before implementation)

"Proceed with the bounded organization-scoping correction. The reported null-actor path is a concrete data-isolation risk."

Scope:
1. Pass the authenticated actor to QC, assembly and machine widget datasets through `WidgetBlueprintRuntimeContributionService`.
2. Verify each adapter applies existing organization and assignment scope; correct demonstrated gaps at the owning service boundary.
3. Confirm missing actors and membership-less users cannot receive unrestricted dashboard data.
4. Preserve explicitly authorized display behavior; keep dashboard requests distinct from display requests.
5. Prove the complete published-blueprint -> runtime -> dashboard path using disposable fixtures.

Boundaries: no Core changes, schema migrations, permission expansion, new widget subsystem or blueprint CRUD; no persistent DB writes or deployment; disposable fixtures only; preserve existing authorization and organization semantics.

Acceptance: org-A/org-B exactly-permitted QC/assembly/machine aggregates; membership-less actors get no protected values; assignment-restricted actors see no out-of-scope records within their organization; published coverage + QC tiles show correct values through the real dashboard; missing actor never activates unrestricted reads; dashboard overflow 0 at 375px; bootstrap-loading 35/35, R12 workspace, leader intake, reporting and architecture checks pass.

## Evidence basis for the slice (inspection, Pass 433)

- Live path: Platform `platform_widget_blueprints` (published rows) -> Shell `PlatformWidgetBlueprintRuntimeService::resolveDashboardTiles()` -> Manufacturing `WidgetBlueprintRuntimeContributionService::loadDataset(datasetKey)` -> operator adapters.
- `loadDataset()` passes `Auth::user()` for coverage/dispatch/materials but null/no actor for `qc.status` (`QcAdapter::getData(0)`), `assembly.execution` (`AssemblyAdapter::getData(0)`), and `machines.workboard` (`MachinesAdapter::getData(null, 'display')`).
- Qc/Assembly adapters gate assignment scoping on non-null user (`if ($user !== null) { operatorReadScope }`); MachinesAdapter null-user/display paths skip assignment scope. Same defect class as the Pass 432 Critical Items leak.

## Results (recorded after execution below)

## Results (Pass 434, 2026-12-30)

Code changes (owning boundaries only):
- `WidgetBlueprintRuntimeContributionService::loadDataset()` now resolves the authenticated actor once and fails closed to null for every dataset when the actor is missing/invalid; QC receives `QcAdapter::getData(0, $actor)`, assembly `AssemblyAdapter::getData(0, $actor)`, machines `MachinesAdapter::getData($actor, 'operator')` (dashboard requests no longer reuse the display surface; `DisplaySurfaceComposer` keeps its authorized `null/'display'` kiosk path unchanged). Coverage/dispatch/materials pass the same actor as before.
- Demonstrated gap found during verification and fixed at the owning boundary: the Shell sidebar Critical Items badge counted shortage parts globally in `OperatorLayerSidebarService::countCriticalItems()` (direct Shell query over Manufacturing tables). It now delegates to the new Manufacturing-owned `ProductionKpiReadService::criticalShortagePartsCountForDate()` with the actor's eligible organizations (Pass 372/432 predicate, fail-closed to legacy NULL-only).

Adapter verification (existing semantics, no adapter code changed): QcAdapter/AssemblyAdapter gate on `operatorReadScope` + product-organization predicates; MachineLeaderDashboardService applies machine/part assignment scope + membership predicates on the operator surface and fails closed when the profile lacks the machines module. Machines fixture note: seeded profiles do not grant the `machines` module, so a disposable machines-authorized user pair (explicit `user_module_visibility` rows, staged DB only) proved the permitted aggregates.

Disposable evidence (staged env + seed + fixtures: shorted A/A2/B demands, A/A2/B QC plans + pending entries, A/A2/B assembly entries, A/A2/B machine plans, membership-less leader, machines-authorized A/B users, two published blueprint rows created via the owning `WidgetBuilderService::ensureTables()`):
- Dataset probe (real Platform/Base contracts, session-switched actors): 16/16 PASS exact — planner QC run_now=2/pending=2 (A2 excluded by part assignment), foreign QC 3/3, unassigned QC 0/0; planner assembly in_progress=2/total=3, foreign 4/4, unassigned 0; machA machines waiting_qc=2/planned=20, machB waiting_qc=3/planned=30, profile-denied planner machines 0 (fail closed), unassigned 0; coverage planner open=2, foreign open=1, unassigned 0; missing actor returns null for all six datasets.
- Browser (real dashboard, published coverage+QC blueprint tiles): planner Coverage Summary=15/open 2, Quality Control Status=2; foreign Coverage=5/open 1 (demand 80, shortage 40 — org-B values only), QC=3; unassigned both tiles 0. Sidebar badge after fix: planner 2, foreign 1, unassigned none. Planner at 375px dark: tiles readable (screenshot), overflow 0, theme applied, no fatals. Desktop overflow 0 for all roles.

Suites: served-bootstrap-loading 35/35; report-hub-builder 144/144; r12-management-workspace SUITE PASS (18 checks); leader-plan-intake 188/188 SUITE PASS; architecture gates PASS (business-module contracts, shell CSS ownership, operator confinement, surface contributions). Staged env torn down. Remaining limitations: blueprint tiles depend on admin-published `platform_widget_blueprints` rows (none seeded by the product — fixture rows were disposable-only); the 17 legacy module widget registries remain unconsumed (separate decision, untouched); other pre-existing site-wide KPI tile counts (e.g. orders) were out of this assignment's scope and unchanged. Technical acceptance pending Planner review; Owner acceptance separate.

