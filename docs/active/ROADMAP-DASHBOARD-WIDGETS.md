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

## Planner technical acceptance (Relay c2710bd7, 2026-12-30)

Planner technically accepted Pass 434 (commit 2b3cfb2b) on reported evidence; Owner acceptance remains separate. Preserved: the actor-scoping correction and sidebar badge fix are justified; the kiosk's separate authorized display behavior is preserved. Two-org, assignment-denial, missing-actor, and published-tile evidence above stands. No production blueprint seeding and no revival of the unused legacy widget registries.

## Remaining dashboard KPI scope assignment (Relay c2710bd7, recorded before implementation)

"Investigate that concrete risk within the existing dashboard ownership boundary." Scope: trace the operator dashboard orders tile through its actual provider and authorization contract; determine whether the displayed count exposes foreign-organization or out-of-assignment records; if demonstrated, correct the owning read service using existing scope contracts; verify org-A/org-B/restricted/membership-less actors against exact expected counts; preserve explicitly authorized site-wide administrator and kiosk behavior. Boundaries: no Core changes, persistent DB mutations, permission expansion, deployment, or new widget subsystem; disposable fixtures only. If already correctly scoped, report evidence without changing production code. Do not expand into a general audit of other tiles. Results recorded below when executed.

## Remaining dashboard KPI scope results (Pass 435, 2026-12-30)

Trace: the operator dashboard Orders tile (`data-dashboard-key="orders"`) is fed by `OperatorDashboardInsightsComposer::buildOrdersInsights()` -> `ordersCountBetween()`/`orderedPartsSumBetween()`, and the live KPI feed (`GET /u/kpi-feed`) orders value by `OperatorKpiFeedService::ordersToday()` -> `ordersCountForDate()`. All three reads in `ProductionKpiReadService` were global `daily_orders` aggregates with no actor/organization contract (docblocks even said "site-wide KPI feed"). No admin or display caller uses these three functions (repo-wide caller search: only the two Shell operator callers above), so no explicitly authorized site-wide administrator/kiosk behavior depends on them; admin plant performance and display adapters use their own scoped reads and are unchanged.

Demonstration (disposable env; fixtures: org-A orders x2 incl. assignment-unscoped product, org-B orders x3, legacy NULL-org product order x1): pre-fix every actor — planner, part-restricted operator, foreign leader, membership-less leader — saw Orders tile **6** and KPI-feed orders **6**, i.e. the full global volume including other organizations' orders.

Fix (owning read service, existing Pass 372/432 predicate): `ordersCountForDate`, `ordersCountBetween`, and `orderedPartsSumBetween` now accept eligible organization ids and restrict via the ordered product's organization (legacy NULL-organization products keep the documented interim visibility); Shell callers (`OperatorDashboardInsightsComposer` orders wrappers, `OperatorKpiFeedService::ordersToday`) resolve memberships server-side fail-closed, as in Passes 432/434. Calculation/date-window/status semantics otherwise unchanged. Demand-review reads (orders, coverage) remain organization-wide within admitted memberships per the established CoverageAdapter contract — part assignment restricts execution queues/mutations, not these aggregates; the part-restricted operator therefore matches the org-A leader count, with no foreign data.

Post-fix exact counts (tile == KPI feed for every actor): planner (org-A leader) **3** (A2 orders + 1 legacy), part-restricted operator **3**, foreign (org-B leader) **4** (B3 + legacy), membership-less **1** (legacy NULL-organization only — the documented interim exception, no owned-organization data). Planner at 375px dark: Orders tile readable (screenshot), overflow 0, no fatal, correct theme. Published widgets/existing dashboard tiles/navigation unaffected (bootstrap-loading proves the loader path; dashboard rendered normally in all browser cases).

Suites: served-bootstrap-loading 35/35; report-hub-builder 144/144; r12-management-workspace 18/18 SUITE PASS; leader-plan-intake 188/188 SUITE PASS; business-module-contract + operator-confinement gates PASS. Staged env torn down. Remaining limitations (not expanded per assignment): other dashboard tiles retain their pre-existing contracts — the orders-adjacent overstock/waste/dispatch tile reads were not audited or changed in this slice; legacy NULL-organization order visibility remains the documented interim policy pending the separate backfill decision. Technical acceptance pending Planner review; Owner acceptance separate. Procurement Core decision still pending explicit Owner approval.

## Planner technical acceptance — Pass 435 (Relay ac7ba17b, 2026-12-30)

Planner technically accepted Pass 435 (commit aacf9e29) on reported evidence; Owner acceptance remains separate. Preserved explicitly: the documented legacy NULL-org exception (membership-less users still see legacy counts — an unresolved policy limitation, not full denial).

## Remaining dashboard KPI assignment (Relay ac7ba17b, recorded before implementation)

Objective: check the existing Overstock, Waste and Dispatch dashboard tiles (and KPI-feed equivalents) for the same cross-organization exposure demonstrated in Orders. Trace each tile to its owning read service and existing organization/assignment/permission contracts; reproduce actual exposure with disposable two-org fixtures; correct only demonstrated violations using existing owning predicates; preserve explicitly authorized admin/display behavior; document legacy NULL-org behavior without changing its policy. Boundaries: no Core changes, schema migrations, persistent DB mutations, deployments, permission expansion, or new KPI engine; do not change business definitions of the metrics. Authority: standing delegation OWNER-DELEGATION-20261228T172053Z (verified in register). Results recorded below when executed.

## Remaining dashboard KPI results (Pass 436, 2026-12-30)

Trace: Overstock tile/feed -> `overstockInsights()` + `overstockCountForDate()`; Waste tile/feed -> `wasteInsights()` + `rejectedQuantityForDate()`; Dispatch tile/feed -> `dispatchInsightCounts()` + `dispatchProblemsCountForDate()`. All six reads in `ProductionKpiReadService` were global (no organization predicate); only callers are `OperatorDashboardInsightsComposer` (tiles) and `OperatorKpiFeedService` (feed). No admin/display caller uses them; display/admin paths unchanged.

Pre-fix demonstration (disposable two-org fixtures; distinct overstocked products per org, rejected quantities A=5+3/B=7/legacy=2, dispatch signals per org + legacy): every actor (foreign leader and membership-less included) received Waste total **17** naming all organizations' products, overstock feed **4**, and — after applying existing migration 002 columns to the disposable staged DB only (the browser-seed subset lacks `status_reason`/`status_note`, which previously made dispatch reads fail to 0) — Dispatch Delayed 3/Postponed 2/Cancelled 1 on every actor. Cross-organization exposure demonstrated for all three tiles.

Fix (owning read service, existing Pass 372/432/435 predicate on the record's product organization; metric definitions unchanged): all six reads accept eligible organization ids; `OperatorDashboardInsightsComposer` overstock/waste/dispatch builders and `OperatorKpiFeedService` overstock/waste/dispatch helpers pass server-resolved memberships (fail-closed to legacy NULL-org only). Legacy NULL-org behavior documented and unchanged: membership-less actors see only legacy-product records (counts below include them); this remains the unresolved interim policy, not full denial.

Post-fix exact results (browser tile == KPI feed == per-process insights probe for every actor):
- Overstock: planner count **3** (BQ Widget, BQ Widget Two, BQ Legacy), foreign **2** (BQ Foreign Widget, BQ Legacy), unassigned **1** (legacy only). Note: the overstock tile element is not rendered for the seeded profiles (must-have tile selection), so tile-level evidence for overstock is the provider probe + feed; both exact.
- Waste: planner **10** (5+3+2), foreign **9** (7+2), unassigned **2** (legacy). Operator (part-restricted) feed **10** with no foreign names.
- Dispatch tile items: planner Delayed 2/Postponed 2/Cancelled 0 (total 4), foreign Delayed 1/Postponed 1/Cancelled 1 (total 3), unassigned Delayed 0/Postponed 1 (legacy remarks signal; total 1). Feed dispatch values: planner/operator **2**, foreign **1**, unassigned **0** (feed signal definition counts hold/delay plus reason-based postpon/cancel only — preserved verbatim).
- Unsupported-evidence note: in the seed-subset schema without migration-002 columns the dispatch queries fail and the feed presents 0; that schema gap is a disposable-seed artifact (production migrations define the columns) and was not changed in production code — the scoped queries keep the prior fail-to-0 behavior on missing columns rather than presenting partial authorized counts from a broken query.
- 375px dark (planner): tiles readable, overflow 0, no fatals, correct theme.

Suites: served-bootstrap-loading 35/35; report-hub-builder 144/144; r12-management-workspace SUITE PASS; leader-plan-intake 188/188 SUITE PASS; business-module-contract + operator-confinement gates PASS. Staged env torn down (incl. the disposable-only migration-002 column addition, which lived only in the staged DB). Remaining limitations: legacy NULL-org interim visibility as above; no other tiles audited beyond Orders (Pass 435) and this slice — the six dashboard tiles + KPI feed are now all organization-scoped. Technical acceptance pending Planner review; Owner acceptance separate. Procurement Core decision still pending explicit Owner approval.

## Planner technical acceptance — Pass 436 (Relay 57fc0d88, 2026-12-30)

Planner technically accepted Pass 436 (commit 35640764) on reported evidence; Owner acceptance remains separate. Preserved: the Overstock/Waste/Dispatch scope corrections are justified; the documented legacy NULL-org exception and the Overstock browser-coverage limitation (tile element not rendered for seeded profiles; provider+feed evidence) stand. Before/after counts and the disposable-only migration-002 staged-DB evidence are preserved above. The assigned dashboard scoping increment (Passes 434-436) is complete; do not repeat completed qualification.
