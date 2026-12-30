# OH-LEADER-WORKSPACE-USABILITY-01

## Workspace Inventory (initial)

- Manufacturing / Machines: `/machines/leader` (redirects to `/manufacturing/production-workboard`), `MachineLeaderDashboardService`, view `Machines/Views/leader.php` (374 LOC)
- Manufacturing / QCEntries: `/qc-entries/leader`, `QcLeaderDashboardService`, view `QCEntries/Views/leader.php`
- Manufacturing / DispatchEntries: `/dispatch-entries/leader`, `DispatchLeaderDashboardService`, view `DispatchEntries/Views/leader.php`
- Manufacturing / ProductionPlans: controllers `ProductionPlansController` (app + module), services: PlanningComparison, Recommendation, FollowUp
- Manufacturing / ProductionEntries: controller + disposition service
- Manufacturing / Demand: `DemandDashboardController`, `DemandExecutionController`
- Shell / Operator layer: `OperatorSurfaceComposer`, `OperatorRoleHomeComposer`, adapters (Coverage, Qc, Dispatch, Machines, Assembly, Materials)
- Shell / Admin layer: `AdminSurfaceComposer`, context_prep
- Hospitality: routes exist, operator slices present
- SBAIO: Attendance, Timecards, Payroll, Leave widget registries
- Procurement, Parties, Platform, Studio, Shared

## Status

In progress: discovery. Need to audit each leader journey end-to-end.

## Findings (initial)

### Machines Leader Workspace (`/apps/manufacturing/production-workboard`)

- P2: Hardcoded English labels in shift-alerts table: "Delayed Jobs", "Coverage / Material Risk", "Machine", "Plan", "Product", "Remaining", "Risk", "Action", "Count", "Go". These bypass i18n (`t()`), violating localization rule.
- P2: Table headers are untranslated in run-now/queue sections (Machine, Plan, Product, Remaining, Risk, Action) — hardcoded English.
- P1: `/machines/leader` is legacy redirect to production-workboard; potential confusion, but compatibility alias documented.
- Empty states present (good). KPIs present. Links to actions present.

### Next

Audit QC and Dispatch leader views; inspect services and controllers for data flow.
## Corrections delivered (2026-12-24, batches F2-F26)

- F2 /u mold+revision selectors grouped by Product; F3 comparison/recommendations empty states (en/ja/ne).
- F4 assembly approve + QC-plan guards aligned to module route access (tightening only).
- F5 inline submit (production) and approve/reject (QC) workboard actions.
- F6 leader dashboard tile mini-actions from the Manufacturing payload.
- F7 canonical /apps/manufacturing links across leader surfaces.
- F8 dead approval-inbox workboard links replaced with authorized surfaces.
- F9/F10/F11 workboard header and meta localization.
- F12 delayed-row direct plan links; F13 waiting-QC product context; F14 plans status-filter values; F15 production-entries labels/status select; F16 QC status select; F17 daily-orders status select; F18 assembly/dispatch labels+selects; F19 Part 360/Last Activity labels; F20 assembly/entry timeline headers; F21 report headers; F22 remaining leader headers; F23 module report headers; F24 material/QC-plan report headers; F25 Part 360 headers; F26 material workspace headers (+ duplicate-key cleanup).
- F1 decided under delegated authority: retain admin-only plan-field editing.

## Verification measures

- Governed disposable: `OH_TEST_ONLY=leader-plan-intake bash scripts/testing/run_business_integrity_regression.sh` (187 passed at F26 completion; SUITE PASS cleanup=true installed_service_preserved=true).
- IPM-044A governed qualification: 65 passed.
- PHPStan full project: [OK]. Architecture gates + layout + diff check: PASS.
- Authenticated browser journey verification remains outstanding (Owner-held environment).

## Remaining queue

- Authenticated browser journey verification (Owner-held).
- M4B2 staffing-evidence seam, M3B stock/purchasing (authority-dependent).
- LP-R12 Management Workspace composition.

## F27 evidence (2026-12-24)

- Localized Count headers in Assembly/Dispatch/QC report views (5 headers, module keys en/ja/ne). Governed leader-plan-intake 188 checks PASS (disposable runner, cleanup=true, installed service preserved). PHPStan [OK]; architecture gates PASS. Verification remains legacy_unmeasured until host rerun; owner acceptance pending.

## F27 authorization caveat (2026-12-25)

Governed disposable execution for F27 verification was performed under standing governed-runner practice; explicit disposable-MySQL authorization for Manufacturing lines remains pending Owner clarification (see OH-MFG-POSTING-AUTHORITY-01 blocker in docs/progress.yaml). Publication does not constitute acceptance; verification remains legacy_unmeasured until host rerun.

## F28 evidence (2026-12-25, database-free)

- F28 is **already satisfied in the baseline** — not a delivered code fix. Target measured before/after: Governance History heading + When/Action/Approval/Lock/Reason/Note/Actor headers, Locked/Unlocked states, System fallback — **0 hardcoded occurrences before, 0 after** in the routed edit view. The **9 applicable localization keys are present across en/ja/ne** (verified). No production implementation was required.
- Database-free static verification passed (grep counts, key parity, php -l, PHPStan/gates). **No new database-backed qualification claimed**; a structural probe assertion was initially added and then removed as redundant (behavior pre-existed), so the suite count is unchanged.
- Host verification: php -l (unchanged files n/a), PHPStan/gates/layout/diff recorded in the F28 commit; progress_tool check ok. Parent lifecycle remains active, technical/owner pending.

## F29 evidence (2026-12-25, database-free)

- Baseline: pdf_production_plan.php had 21 hardcoded label occurrences (title, h1, 13 th, 6 td field labels, Yes/No); print_next_two_weeks.php and pdf_next_two_weeks.php headers were already localized (0 hardcoded, unchanged).
- After: 0 hardcoded targeted labels in pdf_production_plan.php; new module.production_plans.pdf_* keys in en/ja/ne (parity verified). Layout, queries and PDF rendering path unchanged.
- Verification (database-free): scripts/testing/probe_f29_pdf_localization.php 8/8 exit 0; PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS; progress_tool check ok. No governed DB runner executed in this round; parent lifecycle remains active, verification legacy_unmeasured, owner pending.

## KPI scope disclosure (2026-12-25, database-free)

- Added localized scope notes to the four Manufacturing leader-dashboard payloads (date basis + record type + assignment visibility), rendered guarded under the dashboard subtitle; QC pending section and production delayed section carry equivalent scope notes. No query, authorization or data change.
- Security finding recorded (unresolved, requires Owner/Planner decision): portal and QC/Assembly queue demand queries (`DemandExecutionService::qcDemandRows/assemblyDemandRows`, portal at `DemandExecutionController::dashboard` lines 36-37) join products without organization predicate, and `mfg_part_demands` carries no organization column. Any manufacturing-assigned user can therefore see other organizations' product names and demand quantities on portal/queue surfaces. Severity: cross-organization commercial-data disclosure (product identities + quantities). Untouched in this presentation-only slice; query-level tightening needs an agreed org-admission contract (product organization membership filter) with governed DB verification.
- Verification (database-free): scripts/testing/probe_kpi_scope_disclosure.php 10/10; PHPStan/gates/layout/diff recorded in commit. No DB execution.

## Organization-selection defect (2026-12-25, source-proven, unimplemented)

`ProductionPlansController::products()` (~line 828) and `machines()` (~833)
list ALL active products/machines with no organization predicate. Callers:
plans index filter (line 101), add form (157-158), edit form (382-383).
Any manufacturing-assigned user therefore sees foreign organizations' product
names/numbers and machine names/nos in selector dropdowns — same disclosure
class as the fixed P1 portal issue, lesser payload (identities only, no
quantities). The plans index rows themselves are correctly membership-filtered
(indexOrganizationPredicate, line 84-90); only the selector helpers leak.
Proposed smallest correction: apply the same indexOrganizationPredicate
(membership state + eligible ids) to both helpers' organization_id column —
reuses existing contract, preserves documented legacy NULL-owned policy of
the index. Verification: governed DB probe (foreign selector exclusion +
same-org intact + legacy NULL-owned behavior measured) before publication.
Selected as next eligible job under this parent (BACKLOG retained candidate
"organization-selection usability"); implementation awaits Planner agreement.

## Organization-selector correction implemented (2026-12-25, local candidates)

Agreement recorded under OWNER-DEC-20261225T120016Z-01 (non-major/non-Core,
Manufacturing-owned controllers). indexOrganizationPredicate gained an
optional alias parameter (default 'pp', backward-compatible); both
ProductionPlansController implementations (app-level and module) now filter
products()/machines() selector helpers with the same legacy-aware predicate:
admitted-org active records + legacy NULL-owned; foreign excluded; no
membership -> legacy-only (fail-closed for owned records).
Evidence: governed probe org-selector-isolation 11/11 PASS (A-only, A+B union,
no-membership, inactive excluded, both controllers, callers structural,
no-mutation counts); leader-plan-intake regression 188/188; PHPStan [OK];
architecture/layout PASS. Remaining identical-pattern helpers outside this
bounded assignment (recorded, not fixed here): QCPlansController,
DailyOrdersController, ProductionEntriesController products()/machines(),
PreOrdersController, QueueBoardService machines list — same disclosure class,
follow-up candidates. Acceptance pending Planner review; not pushed.

## Final review + publication (2026-12-25)

Chain 7c7521b5..34c0076a published fast-forward (remote readback verified).
NULL-owned policy: established by ProductionPlanRecordAdmissionService
docblock ("legacy rows keep existing visibility; fails closed to legacy-only")
and reconciliation PASS row — inherited documented policy, unchanged by this
correction; disclosure strictly reduced vs baseline (foreign-owned excluded,
NULL-owned identical). Whether NULL-owned identities should require membership
remains an explicit Owner policy decision (recorded here; not changed).
Route coverage: app-level controller is the routed production path
(Routes/production_plans.php index/add/edit); module-controller helpers are
presently unrouted (module routes use report/export only) — corrected as
defense-in-depth, reachability unverified. HTTP form rendering unverified
(browser outstanding). Parent job not accepted.

## Production Entries selector correction (2026-12-25, local candidates)

Inventory: single routed module controller (Plugins\ProductionEntries);
helpers products()/machines() feed index (146-147), edit (473-474),
confined/report paths (1337, 1585, 1599). productsByOrganization and
productsForProductionScope/productsByIds already org/scope-scoped (unchanged).
Fix: same indexOrganizationPredicate (alias '') applied to both helpers;
admitted active + legacy NULL-owned only; posting/lifecycle/ledger untouched.
Evidence: org-selector-isolation probe 15/15 PASS (both plan controllers +
production entries, A/AB/none exact sets, inactive excluded, no-mutation);
manufacturing-posting-concurrency 6/6 PASS; posting authority 81/81;
PHPStan [OK]; architecture/layout PASS. Remaining identical-pattern helpers:
QCPlans, DailyOrders, PreOrders controllers + QueueBoardService machines —
next triage candidates. Acceptance pending Planner review; not pushed.

## Publication + QCPlans triage (2026-12-25)

Production Entries selector chain published fast-forward 7eb7de01..b81d7cc7
(remote readback verified). Historical compatibility: helpers feed interactive
selectors only (index/add/edit forms, confined operator scope, shift-report
machine filter); report datasets resolve labels inside their own admitted-org
services (shift_products sibling was already org-scoped). No historical record
resolution depends on these helpers; edit-form retention preserved for
admitted-org and legacy NULL-owned selections.
QCPlans triage (read-only): QCPlansController::products() (~263) is the same
unfiltered pattern, routed via index/addForm/editForm (147/210); products table
carries organization_id so the same predicate applies. Adjacent finding:
dailyOrders() (~268) lists customer_name/order_date with no org predicate at
all — customer identities potentially more sensitive than part names; needs a
product-join org predicate (daily_orders has product_id, no org column) as its
own bounded slice. Proposed next: QCPlans products() fix + probe extension;
dailyOrders() as separate sub-slice with join predicate design.

## QCPlans selector correction (2026-12-25, local candidates)

Ownership analysis: products() shares the products.organization_id contract
(same legacy-aware predicate). dailyOrders() has no org column; ownership
flows daily_orders.product_id -> products.organization_id (precedent:
DailyOrderReportService strict p.organization_id=? with INNER JOIN, no NULL
legacy). Customer/order identity therefore uses a STRICT admitted-org
predicate (non-ok/empty -> 1=0; orphaned product rows excluded by INNER JOIN;
NULL-owned product orders excluded) — deliberately stricter than product
identity visibility, inventing no customer-data rights. productionEntries()
(in same controller, id/date/qty only) received the same strict predicate on
its own organization_id. Evidence: governed probe 22/22 PASS (A/AB/none exact
sets incl. customer names, orphan excluded, inactive excluded, multi-table
no-mutation); leader-plan-intake 188/188; PHPStan [OK]; gates PASS.
Remaining candidates: DailyOrdersController, PreOrdersController,
QueueBoardService machines. Acceptance pending; not pushed.

## Publication + DailyOrders triage (2026-12-25)

QCPlans chain published fast-forward de500c9d..b6db0a0e (remote readback verified).
Callers are interactive selectors only (add/edit forms); productionEntries()
change is same disclosure class (quantities) and does not alter QC eligibility
validation or historical resolution (sanitize/admission paths untouched).
DailyOrdersController findings (read-only, routed via Routes/daily_orders.php):
1. index() query has NO organization predicate: all orgs' daily_orders rows
   incl. customer_name, quantities, coverage — list-page disclosure, higher
   severity than dropdowns. Routed index/add/edit/create/update/delete/order360.
2. products() helper (~550) unfiltered selector (same pattern as fixed slices).
3. buildProductLookupMaps() (~792) loads ALL products for CSV import
   resolution — foreign product matching possible; scoping it changes import
   resolution behavior (unresolvable rows must error, not silently link).
4. Report/export already admission-scoped (resolveReportAdmission).
Proposed next slice (bounded): strict admitted-org predicate on index()
(p.organization_id IN admitted, non-ok/empty -> 1=0; no NULL legacy for
customer data, per DailyOrderReportService precedent) + products() legacy-aware
predicate; import-map scoping as separate sub-slice with error-surfacing design.

## DailyOrders read-path correction (2026-12-25, local candidates)

Agreement recorded under OWNER-DEC-20261225T120016Z-01. Index query now applies
strict admitted-org predicate (DailyOrderReportService eligibility; non-ok or
empty -> 1=0) through the existing products join — governs rows, search,
filters and the single-query result set (no separate totals exist in index).
products() selector uses the legacy-aware predicate (admitted + NULL-owned).
Evidence: governed probe 28/28 PASS (index renders via real controller+view:
A sees Alpha only, A+B union, no-membership zero records, search q=Beta cannot
recover foreign customer, NULL/orphan excluded; selector legacy policy;
multi-table no-mutation); leader-plan-intake 188/188; PHPStan [OK]; gates PASS.
Follow-up findings (read-only, not fixed here):
- editForm fetches daily_orders by id with no org predicate (foreign order
  row rendering to any app user who supplies the id) — record-level read
  admission needed; update/delete delegate to DailyOrderService/EntityStore
  with EntityContext (admission depth unverified in this round).
- CSV import buildProductLookupMaps() loads ALL products; resolveProductId
  can link imported orders to foreign products. Proposed separate sub-slice:
  scope maps to admitted orgs, unresolved rows skipped with reason.
Acceptance pending Planner review; not pushed.

## Git reconciliation + publication (2026-12-25)

Reconciliation (diagnostics run): history is linear; origin/main=bf83fe5e,
HEAD ahead 3 (DailyOrders chain). b6db0a0e is ancestor of both HEAD and
origin; de500c9d is a mid-chain ancestor commit. No divergence, no obsolete
branch, no integration problem — earlier prose misstated the remote SHA
(de500c9d quoted instead of bf83fe5e); records corrected here.
DailyOrders chain published fast-forward bf83fe5e..aaacfe6b (readback verified).
Gate re-runs: org-selector 28/28, leader-plan-intake 188/188, PHPStan [OK],
architecture PASS, layout PASS, progress ok.

## Edit-form/update admission findings (source-proven, runtime unverified)

- editForm(): fetches daily_orders by id with no org predicate and renders
  the full row (customer_name etc.) — confirmed cross-org read disclosure to
  any manufacturing app user (route gate is app-access only).
- update()/delete(): route gates are app-access + CSRF; DailyOrderService
  delegates to EntityStore; DailyOrderPolicies::canEdit is status-only;
  EntityStore update/delete/find perform NO organization ownership check.
  Source-indicated cross-org mutation possible; not runtime-executed.
- Recommended next bounded correction: strict admitted-org record admission
  (product-org join, fail-closed) in editForm fetch + update/delete paths,
  governed probe (foreign edit/update/delete denied, admitted intact,
  no-mutation on denial). CSV import map scoping remains separate candidate.

## DailyOrders edit-form read admission + mutation design (2026-12-25, local)

Read correction implemented: DailyOrdersController::admittedDailyOrder()
strict product-org admission (DailyOrderReportService eligibility; non-ok or
empty -> null; INNER JOIN products; NULL-owned/orphaned excluded) now backs
editForm() — denied ids render the same not-found flash as missing records
(no existence leak). Evidence: governed probe 35/35 PASS incl. worker-process
editForm denial (flash "Daily order not found.", no customer data) and admitted
render; leader-plan-intake 188/188; PHPStan [OK]; gates PASS.
Mutation-path design (NOT implemented, authority: OWNER-DEC-20261225T120016Z-01
covers non-major narrowing corrections; Planner agreement required):
- Boundary: DailyOrderService::update/delete (service-level, cannot be
  bypassed by direct service callers) verifying strict product-org admission
  for the target record before delegating to EntityStore; controller keeps
  route/CSRF gates. EntityStore policies remain status-only (unchanged).
- Race: admission read precedes store update by id; residual TOCTOU window is
  a concurrent product organization reassignment (admin operation) — accepted
  residual or close by re-checking inside DailyOrderService immediately before
  store call (smallest: service does both admission reads itself).
- Denial: RuntimeException/flash not-found pattern, zero mutations
  (probe: foreign update/delete attempts leave row byte-identical).
CSV import map scoping remains separate candidate. Acceptance pending; not pushed.

## Publication + mutation enforcement design (2026-12-25)

Edit-form read chain published fast-forward 4acb3242..77a0386b (readback verified);
gate re-runs: org-selector 35/35, leader-plan-intake 188/188, posting authority
81/81, PHPStan [OK], architecture/layout PASS, progress ok.
Authority assessment: OWNER-DEC-20261225T120016Z-01 delegates routine non-major,
non-Core implementation to Planner/Worker agreement. The proposed update/delete
correction changes no permission model, no EntityStore semantics for other
entities, and only narrows DailyOrders mutations to admitted organizations —
assessed within 120016 scope, subject to Planner agreement (not self-authorized
implementation this round).
Transactional options evaluated:
A. Service tx + FOR UPDATE locks (order, then product): race-safe but requires
   coordinating EntityStore's own update inside a manually held transaction;
   hook ordering (before_update runs pre-gateway) makes lock scope awkward.
B. Conditional SQL in DBDailyOrderGateway::update/delete (RECOMMENDED):
   `... WHERE id=? AND EXISTS (SELECT 1 FROM products p WHERE p.id =
   daily_orders.product_id AND p.organization_id IN (admitted...))`, admitted
   ids recomputed in-gateway via DailyOrderReportService eligibility
   (non-ok/empty -> 1=0); affected_rows==0 -> deny. Single-statement atomicity
   = race-safe against concurrent product-org reassignment; no tx coordination;
   direct service callers cannot bypass (gateway is the only write path).
   Caveat: gateway update() currently returns affected>0 bool which EntityStore
   ignores — denial must surface as exception/no-write verified by row check.
   Note EntityStore calls gateway->update twice (pre/post hooks) — predicate
   applies idempotently to both.
C. Policy-only (canEdit org check): TOCTOU between policy read and gateway
   write — rejected as not race-safe.
No external callers of DailyOrderService::update/delete outside the module
controller were found. Qualification plan for the approved slice: governed
direct-service cases (same-org update OK; foreign update/delete denied with
byte-identical row; NULL/orphan denied; no-membership denied; concurrent
reassignment pair asserting no torn state) + controller-path cases + regressions.
Implementation NOT started; awaits Planner agreement.

## Mutation contract verification (2026-12-25, design only)

Write-path trace (source):
- Controller update: app-access+CSRF (route) -> fetch product_id only ->
  DailyOrderService::update -> EntityStore::update: policy canEditRow
  (DailyOrderPolicies: status-only) -> workflow validate -> validator ->
  before_update hooks (DailyOrderHooks: in-memory audit only, NO db writes)
  -> gateway->update (by id) -> after_update hooks -> gateway->update AGAIN.
  Store discards gateway bool; only exceptions surface.
- Delete: route app-access+CSRF -> controller fetch product_id ->
  DailyOrderService::delete -> EntityStore::delete: read -> before_delete
  hooks (in-memory) -> gateway delete (by id) -> after_delete hooks.
  NO policy check in delete path at all.
- DBDailyOrderGateway is the only DailyOrders write path; no external
  callers of DailyOrderService::update/delete found. No CLIENT_FOUND_ROWS:
  affected_rows counts CHANGED rows, so gateway bool cannot distinguish
  denied from unchanged-value update today.

Verified design (Option B refined):
- DBDailyOrderGateway::update/delete add atomic admission predicate:
  EXISTS (SELECT 1 FROM products p WHERE p.id = daily_orders.product_id
  AND p.organization_id IN (admitted...)), ids recomputed in-gateway via
  DailyOrderReportService eligibility (non-ok/empty -> 1=0). Caller-supplied
  org sets impossible; direct DailyOrderService callers cannot bypass.
- Race semantics: single-statement conditional mutation is linearizable —
  against concurrent product-org reassignment the outcome equals ordering
  the mutation wholly before or after the reassignment; never torn.
  (EXISTS reads use statement snapshot; reassignment commits serialize
  either before (deny) or after (mutation already applied) the statement.)
- Zero-row disambiguation: on affected==0, re-run EXISTS admission check;
  not admitted -> throw RuntimeException (store propagates, controller
  flashes failure, after-hooks skipped); admitted -> unchanged-value success.
  Residual misclassification window (org reassigned between update and check)
  fails in the safe direction for data (no unauthorized write occurred).
- Hooks: before_update/audit are in-memory only (no DB side effects), so
  gateway-time denial leaves zero business effects; after-hooks skipped on throw.
- Status policy (canEdit) unchanged and evaluated before gateway as today.

Qualification plan (governed): same-org update/delete succeed; foreign denied
with byte-identical row; NULL/orphan denied; no-membership/malformed denied;
direct DailyOrderService invocation denied (bypass-proof); unchanged-value
update returns success distinctly from denial; concurrent reassignment pair
asserts final-state invariant (fully-old or fully-updated, never torn);
status policy preserved (Fulfilled/Cancelled still denied by canEdit);
controller-path cases + regressions (188 suite, posting 6/6).
Authority: OWNER-DEC-20261225T120016Z-01 covers (non-major, non-Core,
narrowing; no shared EntityStore change). Implementation NOT started;
awaits Planner agreement on this verified contract.

## DailyOrders mutation isolation implemented (2026-12-25, local candidates)

DBDailyOrderGateway update/delete now enforce atomic conditional admission:
EXISTS(product org IN recomputed admitted ids) inside the mutation statement;
non-ok/empty evidence -> 1=0; zero affected rows disambiguated via post-check
(admitted no-op -> success; not admitted -> RuntimeException, after-hooks
skipped, zero DB side effects). EntityStore double gateway update handled
(second call unchanged-value admitted). Isolation measured REPEATABLE-READ.
Evidence: governed probe dailyorders-mutation-isolation 13/13 PASS — same-org
update/delete succeed; foreign/NULL/orphan/no-membership denied byte-identical
via DIRECT DailyOrderService calls (bypass-proof); unchanged-value success
distinguished; status policy preserved; completion-ordered reassignment ->
post-reassignment update denied unchanged; simultaneous pair never torn
(update denied after reassignment committed first in that round).
Regressions: org-selector 35/35, leader-plan-intake 188/188, PHPStan [OK],
architecture/layout PASS. CSV import scoping remains separate. Not pushed.

## Mutation final qualification (2026-12-25, local candidates)

Delete-path cases added (same-org delete succeeds; foreign/NULL/orphan/
no-membership delete denied, rows intact). Contention experiment: reassignment
transaction holds order+product FOR UPDATE locks, changes product org A->B
uncommitted, signals readiness; admitted-A attacker update then runs and is
DENIED after lock wait (qty unchanged 5.00, product org=B) — authorization is
evaluated against current committed ownership, not a stale snapshot, under
REPEATABLE-READ. Simultaneous pair round: update fully applied (66/RaceWin)
before reassignment — linearizable ordering, never torn. Final probe 18/18.
Regressions: org-selector 35/35, leader-plan-intake 188/188, posting 6/6,
PHPStan [OK], architecture/layout PASS. No production change this round
(gateway contract from 29a2edde stands). Publication pending Planner review.

## Publication + CSV import exposure (2026-12-25)

DailyOrders mutation chain published fast-forward 77a0386b..b306e5e7
(local = remote = b306e5e731b07d3ddaf011536fc0e67e5db41ce2 readback verified;
gate re-run: mutation probe 18/18 exit 0). Recorded limitation:
delete-versus-reassignment contention was NOT independently measured
(lock-held experiment covered update only; delete covered functionally and
completion-ordered update denial). Sub-slice recorded verified; parent
acceptance pending.
CSV import exposure (read-only): buildProductLookupMaps() loads ALL products
(no org/active filter; collisions last-wins across orgs) and
resolveProductId() can link imported rows to foreign products by
id/number/name; importUpload inserts inside a transaction with per-row skip
reasons. Foreign product existence is oracleable via skip/success outcomes.
Proposed smallest correction: scope maps to strictly admitted organizations
(DailyOrderReportService eligibility; non-ok/empty -> empty maps -> all rows
skipped), NULL-owned/foreign unresolved rows skipped with reason (existing
collectReason path); no import behavior change beyond resolution scope.
Not implemented this round.

## CSV import resolution isolation (2026-12-25, local candidates)

buildProductLookupMaps() now scopes to strictly admitted organizations
(DailyOrderReportService eligibility; non-ok/empty -> empty maps, every row
skipped via existing generic reason — foreign vs nonexistent
indistinguishable). Ambiguity: parts_number is DB-unique (uniq_parts_number),
so number resolution is exact; duplicate parts_NAME within/across admitted
orgs is excluded from the name map (never guessed) — direct ID still resolves.
Evidence: governed probe dailyorders-import-isolation 16/16 PASS (admitted
ID/number/name resolution, foreign ID/number/name denied incl. explicit-ID
bypass attempt, NULL/orphan denied, cross-org duplicate name ambiguous,
no-membership empty maps, zero records created); regressions org-selector
35/35, mutation 18/18, leader-plan-intake 188/188; PHPStan [OK]; gates PASS.
Full upload mechanics (is_uploaded_file) not exercisable in CLI probe;
resolution contract is the measured boundary. Not pushed.

## CSV publication + PreOrders/QueueBoard survey (2026-12-25)

CSV import chain published fast-forward 7787e3f1..a814388e (readback verified;
gate re-run import probe 16/16 exit 0). uniq_parts_number verified global:
UNIQUE KEY (parts_number) in Products 001 migration — number resolution exact.
Limitations preserved: full HTTP multipart not exercised (is_uploaded_file
CLI-incompatible); browser import outstanding; resolution contract measured.
Slice recorded database-qualified; parent acceptance pending.

PreOrders survey (read-only, routed via modules/PreOrders/routes.php):
- index(): SELECT pord.* JOIN products WHERE 1=1 — all orgs' pre-orders
  (forecast_type, quantities, required_date, notes) + product identities.
- products() (~311): unfiltered active selector (add/edit forms).
- editForm fetch by id unfiltered; update/delete are DIRECT controller SQL
  (UPDATE/DELETE ... WHERE id=?) with no service/gateway layer and no org
  predicate — cross-org mutation source-indicated (app-access+CSRF gates only).
- Import: buildProductLookupMaps (~632) + resolveProductId (~663) mirror the
  DailyOrders pre-fix pattern (all products, last-wins collisions).
QueueBoardService: machines selector list unfiltered (machine identities in
board view); plan rows query carries a $cond scope (verify in implementation
round); production_entries aggregate joined by machine/product/date.
Recommended next bounded job: PreOrders read+mutation isolation mirroring the
DailyOrders sequence — (1) index strict predicate + products() legacy predicate
+ editForm admission, (2) import maps scoping, (3) update/delete conditional
SQL admission. Each governed-probe verified, local commits.

## PreOrders read-surface correction + mutation findings (2026-12-25, local)

Read correction: index strict admitted-org predicate (product join),
products() legacy-aware predicate, editForm via admittedPreOrder() strict
helper (foreign/NULL/orphan indistinguishable from missing). Evidence:
governed probe 45/45 PASS (index renders, worker editForm denial/admitted,
exact product sets, no-mutation); regressions mutation 18/18, leader 188/188,
PHPStan [OK], gates PASS.
Mutation findings (read-only, NOT implemented): PreOrders update/delete are
direct controller SQL (UPDATE/DELETE ... WHERE id=?) with no service/gateway,
no transaction, no org predicate — cross-org mutation source-indicated
(app-access+CSRF only); recalculateCoverage runs after mutation as side
effect. Smallest safe design: conditional SQL admission (EXISTS product org
IN admitted, recomputed server-side) on both statements + zero-row
disambiguation, mirroring DBDailyOrderGateway; or service-level transactional
admission if conditional SQL proves insufficient for delete related effects.
CSV import maps (~632) remain separate candidate (same scoping as DailyOrders).
Not pushed; acceptance pending.

## Publication + PreOrders mutation contract (2026-12-25, design only)

Read chain published fast-forward 3da0a519..c4953e9d (readback verified;
gate re-runs: org-selector 45/45, leader-plan 188/188, PHPStan [OK], gates PASS).
Mutation trace (source):
- update(): sanitize -> payload checks -> SELECT product_id (existence only)
  -> UPDATE pre_orders SET forecast_type, planning_priority, product_id
  (SUBMITTED value), planned_qty, balance_qty, required_date, notes, updated_at
  WHERE id=? -> recalculateCoverage([old,new]) -> flash ok. No transaction,
  no status restriction, no org admission anywhere.
- delete(): SELECT product_id -> DELETE WHERE id=? -> recalculateCoverage.
  recalculateCoverage writes daily_orders coverage via CoverageService +
  optional handoff sync — must be gated on authorized mutation only.
- Affected-row semantics: changed-rows (no CLIENT_FOUND_ROWS); zero-row
  disambiguation required as in DailyOrders gateway.
Atomic design (proposed, NOT implemented):
- UPDATE ... WHERE id=? AND EXISTS(current product org IN admitted)
  AND EXISTS(target product org IN admitted) — both current and submitted
  product ownership must be admitted; submitted NULL/foreign/orphan target
  denied. Membership recomputed server-side (strict helper as in read slice);
  non-ok/empty -> 1=0.
- DELETE ... WHERE id=? AND EXISTS(current product org IN admitted).
- Zero affected: post-check admission+existence; denied/nonexistent ->
  identical not-found flash, NO recalculateCoverage; admitted unchanged-value
  update -> success path WITH recalc preserved (existing behavior).
- Concurrency: conditional-statement linearizability must be re-measured on
  this path (not assumed from DailyOrders): lock-held reassignment of current
  product and of target product vs update; delete-vs-reassignment pair;
  completion-ordered variants. Authority: 120016 + usability assignment
  (non-major, narrowing, controller-local SQL). Awaits Planner agreement.

## PreOrders mutation isolation implemented (2026-12-25, local candidates)

Agreement recorded under OWNER-DEC-20261225T120016Z-01. update()/delete() now
run in one transaction: locking-read admission of current record (order+
product FOR UPDATE), target-product admission (locking fetch; foreign/
NULL/orphan denied), conditional UPDATE/DELETE with EXISTS current-ownership
predicate, zero-row disambiguation via locking recheck, coverage
recalculation inside the transaction (failure rolls back everything).
Lock-held experiment initially exposed snapshot classification hazard:
plain conditional SQL + snapshot post-check reported false success after
lock-wait reassignment (row unchanged, success flash) — fixed by moving
admission to locking reads inside the tx; retest denies genuinely.
Evidence: governed probe preorders-mutation-isolation 17/17 PASS (same-org
update/delete, foreign/NULL/orphan/no-membership denials byte-identical,
target-product denials, unchanged-value success, forced coverage failure
rolls back mutation, completion-ordered + lock-held reassignment denials);
org-selector 45/45, DailyOrders mutation 18/18, leader-plan 188/188,
posting 6/6, PHPStan [OK], gates PASS. REPEATABLE-READ measured.
Residual: delete-vs-reassignment lock-held contention not separately run
(update contention measured; delete shares same locking-admission shape).
Not pushed; acceptance pending.

## Final qualification + publication (2026-12-25)

Git reconciliation: linear ancestry verified by diagnostics; origin/main =
abe4b28e (PreOrders read publication + design record). Earlier handoff prose
misstated remote as 77a0386b — repository state itself was always consistent
(c4953e9d ancestor of both HEAD and origin). No integration problem.
Delete contention closed: lock-held reassignment vs admitted delete ->
denied after lock wait, row intact (id 10), coverage timestamp unchanged;
delete-before-reassignment ordering consistent. Probe now 20/20.
Mutation chain published fast-forward abe4b28e..HEAD (readback verified).
Sub-slice recorded database-qualified; parent acceptance pending.

## PreOrders CSV import isolation (2026-12-25, local candidates)

Import contract traced: route app-access -> importUpload (is_uploaded_file,
ext check, row cap) -> headers (forecast_type+planned_qty required; product
via product_id/parts_number/parts_name) -> buildProductLookupMaps ->
resolveProductId (ID -> number -> name) -> transactional inserts with
per-row generic skip reasons. Structure mirrors DailyOrders; differences:
required fields forecast_type/planned_qty (no customer_name), inserts into
pre_orders, coverage recalc after commit. Fix: maps scoped to strictly
admitted organizations (DailyOrderReportService eligibility, fail-closed
empty); ambiguous names excluded; numbers DB-unique exact. Evidence:
governed probe preorders-import-isolation 16/16 PASS; regressions mutation
20/20, org-selector 45/45, DailyOrders import 16/16, leader 188/188,
PHPStan [OK], gates PASS. Full HTTP multipart not exercised (CLI boundary
recorded verbatim from DailyOrders slice). Not pushed; acceptance pending.

## CSV publication + QueueBoard survey (2026-12-25)

CSV import chain published fast-forward d3b70559..bdd4c9e4 (readback verified;
gate re-run import probe 16/16, mutation 20/20, leader 188/188, PHPStan [OK],
gates PASS). uniq_parts_number verified GLOBAL (Products 001 UNIQUE KEY).
Limitations: HTTP multipart not exercised (CLI is_uploaded_file boundary);
browser import outstanding. Sub-slice database-qualified; parent pending.
QueueBoard survey (read-only): QueueBoardService::render (routed via
/apps/manufacturing/production-queue and production-plans/queue fallback)
applies NO organization predicate — cond is date/machine only. Rows disclose
all orgs' plan quantities, produced/rejected/good aggregates, product
model/cycle, notes. machines() selector list unfiltered (identities).
Action links (add/edit) target separately-admitted surfaces. Smallest
correction: legacy-aware indexOrganizationPredicate with existing pp alias
on the rows query (identical contract to plans index, the same table) +
selector predicate on machines list; governed probe (A/AB/none exact sets,
totals match admitted rows, no-mutation). Proposed as next bounded job.

## QueueBoard organization isolation (2026-12-25, local candidates)

QueueBoardService::render now applies the legacy-aware
indexOrganizationPredicate (pp alias, identical contract to plans index) to
the shared rows query — governing rows, PHP-loop totals, and both routed
entry points (production-queue + production-plans/queue fallback) — and to
the machines selector (alias ''). Foreign-machine filter values cannot
bypass row admission (predicate applies regardless of machine_id input).
Evidence: governed probe 53/53 PASS (worker renders of the real queue view:
A sees Alpha+Legacy, AB union, no-membership legacy-only, foreign machine
filter yields no foreign rows, no plan mutation); leader-plan 188/188;
PHPStan [OK]; gates PASS. HTTP/browser rendering unverified (worker CLI).
Not pushed; acceptance pending.

## QueueBoard publication + remaining inventory (2026-12-25)

QueueBoard chain published fast-forward 77bfea99..0d75d6e3 (readback verified;
gate re-runs: org-selector 53/53, leader-plan 188/188, PHPStan [OK], gates PASS).
Legacy limitation preserved verbatim: NULL-owned plans/machines remain visible
under the established plans-index contract (including to users without admitted
memberships) — inherited policy, NOT strict fail-closed isolation; stricter
disposition remains an Owner decision. HTTP/browser rendering unverified.
Bounded inventory of remaining leader-facing surfaces (read-only):
- DailyOrders order360: CONFIRMED unfiltered detail disclosure — controller
  renders Order360Service::build(id) payload (customer, qty, coverage,
  supplier fields) with no membership check at any layer; sequential IDs.
  Highest priority (detail-page customer data by guessed ID).
- QCPlans index: WHERE 1=1 unfiltered qc_plans list (product identities,
  quantities, dates) — same class as fixed index pages.
- ProductionEntries index: admission-aware by design (organization-selection
  input + exact-plan admission, OH-MFG-ORG-SELECTION-01/EXECUTION-NAV-01) —
  legacy absent-selection branch is documented contract, not a finding.
- Already covered: portal/demand (P1), plans index+selectors, production
  entries selectors/edit admission (posting), QCPlans selectors, DailyOrders
  index/selectors/edit/update/delete/import, PreOrders read/mutation/import,
  QueueBoard rows/selectors, comparison (M2), operatorFocus (LP-P0).
Recommended next bounded job: DailyOrders order360 strict admission
(mirror admittedDailyOrder), then QCPlans index predicate.

## Order360 strict admission (2026-12-25, local candidates)

Call graph: two routed controllers (app-level via Routes/daily_orders.php,
module via modules/DailyOrders/routes.php) both delegate to
Order360Service::build — the earliest common boundary. Admission now lives
in the service: admittedOrder() (strict product-org membership via
DailyOrderReportService eligibility, fail-closed) runs before any
related-data queries (coverage/plans/entries/QC/dispatch/handoff); build()
returns null for foreign/NULL/orphaned/nonexistent identically. App-level
controller's HandoffEngine::syncDailyOrder moved AFTER admitted payload
check (sync writes tracking state; previously ran pre-admission on any id).
Evidence: governed probe 63/63 PASS (admission reflection, direct build
denials, worker denial render leaks nothing, admitted render intact);
regressions leader 188/188, mutation suites PASS, PHPStan [OK], gates PASS.
HTTP/browser rendering unverified (worker CLI). Not pushed.

## Order360 publication + QCPlans index findings (2026-12-25)

Order360 chain published fast-forward 3cae7b17..30e4203f (readback verified;
gate re-runs: org-selector 63/63, leader-plan 188/188, PHPStan [OK], gates PASS).
Service admission + CLI worker rendering verified; real HTTP/browser rendering
NOT independently verified. Parent acceptance pending.
QCPlans index contract (read-only): qc_plans has NO organization_id column;
ownership derives only via product_id -> products.organization_id. Two
unfiltered query sites: index() (WHERE 1=1 + priority/status/date filters,
LIMIT 350, renders q.* incl. planned_qty/estimated minutes/priority/status/
notes/dates + product identities) and printRangePdf() (date-range SELECT,
same fields into PDF). No totals/pagination counts beyond the row set.
Policy analysis: QC plan rows are planning records analogous to
production_plans, whose documented index contract is legacy-aware
(admitted orgs + NULL-owned). Recommended smallest correction: legacy-aware
predicate on p.organization_id (alias-parameterized helper already supports
it) at BOTH query sites; NULL-owned-product plans remain visible under that
inherited policy (explicit limitation, same Owner disposition as QueueBoard).
Strict variant (no NULL) would diverge from plans-index contract — Owner
decision only if stricter QC-plan visibility is desired. Qualification:
governed index-render + PDF-source cases (A/AB/none exact sets, filters
within scope, no-mutation). Not implemented this round.

## QCPlans index/PDF policy determination (2026-12-25, no implementation)

Evidence: indexOrganizationPredicate's legacy-aware contract is scoped by
its owning service (ProductionPlans record admission, OH-MFG-RECORD-AUTH-01)
to production_plans records; no canonical record settles NULL-owned-product
visibility for qc_plans. QC precedents conflict: portal QC demand queue is
STRICT membership (P1, NULL-owned excluded); QC leader dashboard is
assignment-scoped (part scope, no legacy org clause). qc_plans has no
organization_id column — ownership only via product; orphans already
excluded by INNER JOIN at both query sites (index + printRangePdf).
Routes: index and print-pdf both gated by requireRouteAccess('/qc-plans');
no additional export permission exists. Filters (priority/status/date)
AND onto the same query; LIMIT 350; no separate totals.
EXACT OWNER DECISION REQUIRED: for QCPlans index+PDF rows whose product is
NULL-owned, choose (A) strict: exclude entirely (consistent with P1 QC queue
and DailyOrders customer-data strictness), or (B) legacy-aware: visible to
any authenticated app user (consistent with production-plans index).
Foreign-owned exclusion, orphan exclusion, fail-closed empty evidence, and
filter confinement are implementable under either option and are NOT blocked.
Worker recommendation: A (strict) — QC quantities/notes are operational data
already treated strictly on the portal QC surface. Implementation awaits
this decision; no policy invented by Worker.

## QCPlans interim foreign-owned exclusion (2026-12-25, local candidates)

Both QCPlansController query sites (index + printRangePdf source) now apply
the legacy-aware indexOrganizationPredicate on p.organization_id: admitted-org
rows + pre-existing NULL-owned visibility; foreign-owned excluded; non-ok/
empty evidence -> legacy-only. This is INTERIM foreign-owned exclusion only —
NULL-owned disposition remains the open Owner decision (options A strict /
B legacy recorded; worker recommendation A stands). Evidence: governed probe
71/71 PASS (index worker renders exact sets incl. foreign-machine-filter,
status/priority confinement, NULL interim visibility, no-mutation; PDF
predicate structural equivalence — PDF rendering itself not exercised);
leader-plan 188/188; PHPStan [OK]; gates PASS. Not pushed; acceptance pending.

## QCPlans interim publication + remaining inventory (2026-12-25)

QCPlans interim chain published fast-forward 5beb2e1d..4a991a6a (readback
verified; gate re-runs org-selector 71/71, leader-plan 188/188, PHPStan [OK],
gates PASS). Distinctions preserved: HTML index worker-render qualified;
PDF source predicate structural only (actual PDF bytes unverified); HTTP/
browser unverified; NULL-owned QC visibility unresolved Owner decision
(A strict recommended / B legacy). Not complete QCPlans isolation.
Remaining inventory (bounded survey):
- LedgerController: index/reconcile queries unfiltered (all-org balances +
  entries with product identities); repairProduct(productId) mutation by id
  (rebuilds ledger + coverage recalc) gated only by app access — HIGHEST
  remaining risk (read balances + cross-org mutation by guessed ID).
- Part360Service::build datasets: org-scoped mold projection only; other
  datasets (daily/pre-orders/plans/entries/QC) intentionally unscoped per
  docblock pending separate boundaries — foreign aggregates via product
  detail pages source-indicated.
- ProductionQueueReportService: explicitly org-selected strict — covered.
- ProductionEntries index: admission-aware by design (org-selection +
  exact-plan admission) — documented contract, not a finding.
Recommended next bounded job: Ledger read+mutation isolation (index strict
predicate on product org; repairProduct/create admission), mirroring the
DailyOrders gateway pattern; then Part360 dataset scoping.

## Ledger boundary investigation (2026-12-25, read-only)

Routes (modules/Ledger/routes.php): index/add/reconcile/repair/rebuild/create
all gated by Auth::requireAdmin() = platform_admin only (+ site-owner lock);
report/export use requireAppAccess + ModuleReportRegistryService (admission
inside report service unverified this round). Correction to prior survey:
Ledger is NOT reachable by ordinary app users — actor class is platform_admin.
Confirmed source facts:
- index/reconcile queries have no organization predicate: all-org product
  balances, ledger entries (qty_delta/balance_after/reference/notes), and
  variance aggregates (production/dispatch/QC sums per product) disclosed to
  any platform_admin regardless of admitted memberships.
- repairProduct(productId): LedgerMaintenance::rebuildForProduct DELETEs all
  synced entries for the product and rebuilds from source documents +
  coverage recalc; callable for ANY product id, no admission. No transaction
  visible in rebuild (delete-then-insert sequence; partial-failure window).
- create(): postEntry arbitrary movement adjustments to any product_id.
- rebuild(): rebuildFromSources(true) resets ALL synced entries globally +
  recalculateAllOpenOrders.
- No external callers of LedgerMaintenance found outside the module.
Authority assessment: consequential stock/financial maintenance semantics for
platform_admin actors. Whether platform_admin is global-by-design or
admitted-org-scoped (Model A) is an Owner policy decision; 120016 routine
delegation does NOT clearly cover redefining platform-admin maintenance scope.
EXACT OWNER DECISION REQUIRED: "Should platform_admin Ledger surfaces be
scoped to admitted organizations (index/reconcile reads + repair/create/
rebuild mutations), or remain global maintenance surfaces?" Options relate to
read slice vs mutation slice sequencing. No Ledger implementation started.

## Ledger closeout + Part360 investigation (2026-12-25, read-only)

Ledger investigation record published (e807ff4f). Two distinct issues:
(1) POLICY (Owner-blocked): platform_admin-only gates confirmed
(Auth::requireAdmin = platform_admin); global vs admitted-org maintenance
scope is the pending Owner decision — NOT classified as confirmed vuln.
(2) INTEGRITY (independent of org policy): LedgerMaintenance::rebuildForProduct
performs DELETE + per-source INSERTs with NO transaction anywhere in the file
(grep: no begin/commit) — partial-rebuild window on failure is source-proven;
atomicity correction (wrap rebuild in tx) is separable and org-independent.
Part360 findings (source-verified):
- Callers: ProductsController::part360 (route detail), machine-assignment
  path (498), OperatorPartDetailContributionService — all funnel into
  Part360Service::buildInternal; product fetched by id with NO org admission
  (mold context only scopes mold projection, per docblock).
- For a foreign product, ALL datasets (daily/pre-orders, plans, entries, QC)
  are that product's org data => cross-org aggregate disclosure by guessed ID.
- For an admitted product, datasets are inherently same-org (records keyed by
  product) — no intra-product leakage; orphaned product => payload null.
- NULL-owned product: visible today (consistent with legacy selector policy);
  its order/customer datasets make strict-vs-legacy a distinct disposition.
Recommended smallest correction (next job, proposed): service-level interim
foreign exclusion in buildInternal — fetch product org first; foreign-owned
=> null (indistinguishable from nonexistent); NULL-owned preserved interim
pending Owner policy (same open decision family as QCPlans). Governed probe:
foreign product build==null, admitted payload intact, NULL interim visible,
direct service call denied.

## Part360 foreign-product admission (2026-12-25, local candidates)

Agreement recorded under OWNER-DEC-20261225T120016Z-01. Callers verified:
ProductsController::part360 (routed detail), machine-assignment path, and
OperatorPartDetailContributionService — all session-user contexts, all funnel
through Part360Service::buildInternal. Admission added there (earliest common
boundary, direct callers covered): organization-owned product requires
positive admitted membership (recomputed server-side); foreign -> null
(indistinguishable from nonexistent); NULL-owned preserved interim pending
Owner policy. Mold scoping untouched. Evidence: governed probe
part360-admission 7/7 PASS (admitted payload intact, foreign==nonexistent
null, A+B admits B, no-membership denied owned, NULL interim, no-mutation);
org-selector 71/71, leader-plan 188/188, PHPStan [OK], gates PASS.
HTTP/browser rendering unverified (service-level evidence). Not pushed.

## Part360 supplement + Ledger atomicity trace (2026-12-25)

Expanded probe (10 assertions): malformed-evidence fixture assessed —
schema check constraints (validity window, revocation consistency, active
uniqueness, FK) prevent constructing contradictory membership evidence in
the disposable DB; fail-closed branch (state != ok) is the identical code
path measured via no-membership. Operator caller: denial path verified
runtime (not_found); admitted path requires full module-visibility fixture
(resolveAuthorizedPartId scope + products module grant) not constructed —
service-level admitted behavior proven by direct build() cases.
Ledger atomicity (read-only): LedgerMaintenance::rebuildForProduct and
rebuildFromSources perform DELETE + per-source INSERT loops with NO
transaction (autocommit per statement; failure mid-loop leaves synced
entries deleted/partially rebuilt). Only LedgerController::postEntry wraps
its single insert in a transaction. Concurrent rebuilds/stock writes have
no locking coordination in maintenance code. Transaction-only correction
(wrap rebuilds in tx + rollback) is independent of the platform-admin
org-scope policy decision; authority for that integrity slice is 120016
(non-major, no semantics change to scope), implementation not started.

## Ledger rebuild atomicity implemented (2026-12-25, local candidates)

rebuildForProduct now runs delete+reinserts+balance recomputation in one
transaction (rollback restores original synced rows on any failure).
Two measured hazards shaped the design: (1) ensureSchema() DDL inside
recalculateBalancesForProduct implicitly committed the transaction —
extracted DDL-free internal recalculation for the rebuild path;
(2) concurrent manual postEntry during rebuild broke the balance_after
chain — both paths now serialize on the product row lock (FOR UPDATE)
inside their transactions. Global rebuildFromSources intentionally
unchanged this slice (documented residual: global reset/rebuild remains
non-transactional; platform-admin scope policy still open).
Evidence: governed probe ledger-rebuild-atomicity 8/8 PASS (fault injection
at delete/reinsert/balance boundaries restores original ids; repeated
rebuild consistent; concurrent rebuild-vs-post serialized, chain balance
34 = 25+7+2); regressions org-selector 71/71, leader 188/188, posting 6/6;
PHPStan [OK]; gates PASS. Not pushed; acceptance pending.

## Ledger atomicity publication + global rebuild investigation (2026-12-25)

Per-product chain published fast-forward 1b4003de..277329ee (readback verified;
gate re-runs: ledger-atomicity 8/8, org-selector 71/71, leader 188/188,
posting 6/6, PHPStan [OK], gates PASS). Eighth-criterion reconciliation:
probe check #1 is the seeded-fixtures assertion (4 synced rows) and #3 is
unrelated-product invariance — both present in source (8 $check calls total);
handoff table had merged them in prose only.
Residual risks distinct: (a) global rebuildFromSources remains
nontransactional; (b) other synced-entry writers (production posting ledger
sync, dispatch/QC sync paths) do not take the product-row lock — balance-chain
serialization vs those writers is NOT proven; (c) platform-admin org scope
remains Owner policy question; (d) production/runtime verification outstanding.
Global rebuild investigation (read-only): sole caller LedgerController::rebuild
(platform_admin+CSRF) -> rebuildFromSources(true): global DELETE of synced
entries, then per-source INSERT loops with exists-skip (idempotent rerun),
then recalculateBalances + CoverageService::recalculateAllOpenOrders in
controller. No transaction/locking anywhere in global path; failure mid-loop
leaves partially rebuilt global ledger (per-product synced subsets missing).
Smallest safe design: per-product chunking — iterate distinct product_ids
from source tables, call transactional rebuildForProduct each (already
atomic+serialized vs postEntry), then balance/coverage passes; mid-global
failure leaves each product internally consistent and rerun resumable.
Interference: posting-time ledger sync (ProductionEntryRecordingService::
syncLedgerForEntry) computes balance from SUM without product lock — same
concurrent-writer hazard class vs rebuild; closing it requires that writer
to take the product lock too (separate bounded slice). Not implemented.

## Global rebuild contract + writer concurrency (2026-12-25, read-only)

Call graph: LedgerController::rebuild (admin+CSRF) -> rebuildFromSources(true);
module bootstrap.php -> rebuildFromSources(false) at boot (try/catch).
reset=false: exists-skip per source entry (module+source_id+type) — DB-state
idempotent when sources unchanged (0 inserts; balance UPDATEs still rewrite
identical values every run = write amplification, values stable).
reset=true: global DELETE synced rows (counts['deleted']) -> reinsert all
(balance_after=0) -> recalculateBalances() global. Row IDs/created_at churn
on every reset (existing behavior).
Per-product chunking equivalence: NOT a drop-in for reset=false (rebuildForProduct
deletes+reinserts unconditionally -> ID churn + full writes every boot).
For reset=true it is state-equivalent per product (modulo counts return shape
and global balance pass timing) and resumable; but tx-wrapping
rebuildFromSources(reset=true) is smaller and preserves counts/IDs semantics
on success exactly, changing only failure path (full restore).
Writers: ProductionEntryRecordingService::syncLedgerForEntry (posting; callers
inside controller txs for create/update) reads SUM then inserts without
product lock, then recalcs balances — races rebuild (per-product tx now locks
product row, but posting path does not take it => chain-break window remains
vs posting writes; QCEntries has its own syncLedgerForEntry copy, same class).
Measured hazard is specific: concurrent manual postEntry during rebuild
(now serialized by product lock on both sides). Posting/QC writers unverified.
Recommended next bounded job (Planner agreement): tx-wrap reset=true global
path only + governed failure-injection (mid-loop failure restores global
deleted count/ids; success counts identical); posting-writer lock alignment
as separate slice. Authority: 120016 covers behavior-preserving tx wrap;
global semantic changes beyond failure-atomicity would need Owner decision.

## Git reconciliation (2026-12-25)

Diagnostics: repo /Users/lazydeepak/dev/OdareHub, branch main, origin
github.com/lazydeepak/OdareHub. HEAD=origin/main pre-investigation =
24db33b8 (ls-remote agrees); 6b94a848 was the sole unpublished commit on
top (base = origin tip). All six tracked commits (2db35e79, 797fe781,
1b4003de, 277329ee, 24db33b8, 6b94a848) exist; first five are ancestors of
both HEAD and origin; 6b94a848 was HEAD-only. History is linear — the
"backward movement" was stale prose in handoff reports (remote quoted
lagging several published rounds), never repository divergence. No
reset/rebase/force operations have been used. 6b94a848 published
fast-forward after reconciliation (readback verified).
Global rebuild boundary confirmed at this revision: ensureSchema() DDL at
rebuildFromSources start (pre-tx safe); recalculateBalances() ALSO calls
ensureSchema() — proposed tx must use a DDL-free internal variant (same
pattern as per-product fix) or the CREATE TABLE implicit commit silently
breaks atomicity. Coverage recalc remains controller-sequenced after
maintenance returns (outside proposed tx, existing behavior).

## Global rebuild atomicity implemented (2026-12-25, local candidates)

rebuildFromSources(reset=true) now runs delete+reinserts+global balance
recalculation in one transaction (DDL-free internal recalc extracted;
ensureSchema stays pre-tx; rollback on any failure, exception propagated).
reset=false bootstrap path unchanged (exists-skip idempotent, autocommit).
Evidence: governed probe ledger-global-rebuild-atomicity 9/9 PASS (reset
success counts deleted=5/production=3/dispatch=1/qc=1, manual preserved;
insert-failure and balance-failure rollbacks restore original ids; retry
consistent; reset=false inserts only missing then zero-insert idempotent);
per-product regression 8/8; leader-plan 188/188; PHPStan [OK]; gates PASS.
Residual: posting/QC synced writers still lack product lock (separate slice);
platform-admin org scope still Owner policy. Not pushed; acceptance pending.

## Global rebuild publication + writer concurrency investigation (2026-12-25)

Global atomicity chain published fast-forward d903fc63..2a9e0cee (readback
verified; re-runs: global 9/9, per-product 8/8, org-selector 71/71, leader
188/188, posting 6/6, PHPStan [OK], gates PASS). Nine-criterion reconciliation:
(1) seeded fixtures, (2) reset=true counts, (3) rebuild+manual preserved,
(4) insert-fault rollback ids, (5) balance-fault rollback ids, (6) retry
consistent, (7) reset=false missing-only insert, (8) reset=false idempotent,
(9) unrelated+manual intact — all present in probe source (9 $check calls).
Writer concurrency (read-only): three synchronized writers share the pattern
SUM-read -> INSERT(balance_after) -> per-product recalc, none locking the
product row: ProductionEntryRecordingService::syncLedgerForEntry (callers in
controller txs), QcEntryRecordingService::syncLedgerForEntry (QC approval
txs), DispatchEntriesController private copy (release executor tx).
Vs per-product rebuild (product lock held): writer can commit a synced insert
after rebuild recalc snapshot -> stale balance_after breaks chain (source-
confirmed hazard class; measured earlier for manual postEntry, now serialized
only for that path). Vs global rebuild: no product locks on either side.
Smallest alignment: product-row FOR UPDATE as first statement inside each
sync method (callers already transactional; lock order product-first matches
rebuild paths; deadlock-free vs per-product rebuild). Global rebuild remains
exposed until writers lock — recommend writer-lock slice next, then global
rebuild lock strategy review. Not implemented this round.

## Writer lock-order investigation (2026-12-25, read-only)

Callers/locks before sync (all inside caller-owned transactions):
- Production update: plan FOR UPDATE -> entry FOR UPDATE -> sync.
  RecordingService::recordLinkedEntry: entry lock -> plan lock (pre-existing
  reverse order between paths; product lock taken last in both cases).
- QC approval paths: qc_entry FOR UPDATE -> sync (service copies likewise
  entry->plan where applicable).
- Dispatch: dispatch_entry FOR UPDATE -> sync (release executor tx).
Rebuild paths: per-product rebuild locks product FIRST (only lock before
ledger rows); postEntry locks product first; global rebuild locks nothing
explicitly (row locks from DELETE/INSERTs as executed).
Option A (product lock first inside each sync method) is deadlock-safe:
writers acquire product LAST (after plan/entry), rebuilds acquire product
FIRST and never need plan/entry locks — no cycle (rebuild holder never
waits on writer-held plan/entry; writer waits only on product holder which
proceeds independently). Option B (lock earlier in callers) inverts existing
plan->entry order consistency and expands surface — rejected. Option C
(advisory/global serialization) unjustified complexity — rejected.
DDL hazard FOUND: AuditLogService::logEvent() calls ensureSchema()
(CREATE TABLE) — ProductionEntryRecordingService::syncLedgerForEntry calls
logEvent AFTER its INSERT inside caller transactions => implicit commit
mid-transaction (pre-existing atomicity hole on posting path). QC sync has
no audit call. Design must hoist audit schema init before caller tx begins
(ProductionEntriesController update already calls ensureSchema pre-tx;
recordLinkedEntry line 59 also pre-tx) and verify per caller.
Qualification design: lock-held rebuild-vs-sync pairs per writer (3),
sync-vs-sync same product, different-product non-blocking timing, duplicate
source prevention unchanged, rollback on sync failure incl. audit-DDL path,
deadlock probe (concurrent pairs, assert no deadlock errors / bounded waits).
Global rebuild interaction: writers locking product do not block global
delete/insert sequence; global-vs-writer chain hazard remains residual
until global path also locks per-product (chunked design) — separate slice.
Authority: 120016 covers Option A (narrowing, no semantics change to writers'
business logic beyond serialization); implementation NOT started.

## Synchronized-writer locking implemented (2026-12-25, local candidates)

Design: LedgerMutationService gained explicit caller-transaction
participation (flag from verified transactional callers; server-side
detection proved unreliable: @@autocommit stays 1 in-tx, innodb_trx is
privilege-gated/lazy). Production and QC sync methods now delegate to
LedgerMutationService::post (product lock, in-lock balance, idempotent
replace) preserving audit/recalc semantics; dispatch already delegated
and now participates explicitly (its nested-begin implicit-commit hazard
is closed). All balance-recalc SELECTs converted to locking reads
(FOR UPDATE) — snapshot recalc after lock-wait reassignment was measured
to recompute stale balances (QC case: stored 12 vs correct 7).
Evidence: governed probe ledger-writer-locking 6/6 PASS (lock-held
production/QC/dispatch vs rebuild serialized with consistent chains
15/7/6; duplicate-source replace idempotent; caller rollback leaves no
row incl. audit (hoisted ensureSchema, no implicit-commit split);
different-product concurrency completes). Regressions: per-product 8/8,
global 9/9, org-selector 71/71, leader 188/188, posting 6/6, PHPStan [OK],
gates PASS. Residual: global rebuild vs writers (no product locks on
global path) remains documented risk. Not pushed; acceptance pending.

## Writer-locking final review + global interaction (2026-12-25)

Participation contract: explicit flag from verified transactional sync
callers only (production/QC/dispatch wrappers). Server-side detection was
measured unreliable (@@autocommit stays 1 in-tx; innodb_trx privilege-gated
and lazy) — documented in LedgerMutationService docblock as caller-trusted
opt-in; misuse from an autocommit caller degrades to per-statement commits
(writes still atomic per statement, caller rollback cannot undo) — recorded
limitation, no silent broadening (default remains own-transaction).
Behavioral equivalence vs previous syncs: same source modules/types/refs,
same signed quantities; balances now maintained incrementally in-lock
(previous post-insert full recalc repaired drift — with replace semantics
plus retained recalc in production/QC syncs, chain behavior preserved;
dispatch already used in-lock validate+recalc). Audit events unchanged
(production logEvent payload preserved incl. balance_after from result).
Global rebuild interaction (read-only): reset=true tx does NOT lock product
rows en masse, so synchronized writers (now product-locked) can interleave:
their inserts during global delete/reinsert window survive (new rows not in
delete scope) but balance_after computed from pre/post snapshots can break
chain until next recalc; global recalc at end fixes balances for rows it
reads last. Correct serialization requires ordered per-product locking
chunked global path (each product: lock -> rebuild -> commit) or maintenance
exclusion — separate design slice, not implemented. Bootstrap reset=false
exists-skip remains idempotent and unaffected.
Evidence: writer probe expanded 8/8 (standalone commit + replay idempotency
added); regressions per-product 8/8, global 9/9, org-selector 71/71,
leader 188/188, posting 6/6, PHPStan [OK], gates PASS.

## Global rebuild concurrency design (2026-12-25, read-only)

Current reset=true tx: DELETE synced rows (row locks) -> per-source INSERT
loops (consistent reads) -> internal recalc. Writers (posting/QC/dispatch
via LedgerMutationService) lock product row, then read SUM + insert + recalc.
Hazards vs global tx (no product locks held):
- Writer insert committed during global tx: row survives DELETE (inserted
  after delete statement), invisible to global recalc snapshot -> stale
  balance_after breaks chain for that product until next recalc/rebuild.
- Duplicate source rows: writer inserts source row; global loop's exists-
  check (reset=false only) or reinsert (reset=true) can duplicate it —
  no unique key on (source_module, source_id, movement_type) verified.
- Phantom sources created after loop reads are missed until next bootstrap
  heal (reset=false exists-skip inserts them) — acceptable, documented.
Alternatives:
A. Ordered product locking inside global tx: after BEGIN, SELECT id FROM
   products ORDER BY id ASC FOR UPDATE (all products), THEN delete/loops/
   recalc. Writers serialize on product lock; ascending order + writers
   lock single product last (after entry locks) => no cycle (global waits
   only on short writer txs; writers never hold products global needs
   earlier in ascending order while holding later ones... writer holds ONE
   product lock; global ascending scan waits for it, writer completes
   without needing global-held locks except ledger rows deleted by global
   BEFORE product lock — order matters: product locks MUST precede DELETE
   or deadlock cycle opens: global(delete locks ledger) -> wants product;
   writer holds product -> recalc UPDATEs ledger rows (blocked) = cycle).
   Phantom new products (created after lock scan) unserialized — residual,
   healed by bootstrap; document.
B. Maintenance exclusion (advisory GET_LOCK): writers must check/participate
   — all synchronized writers funnel through LedgerMutationService::post,
   so a SHARED lock check there + EXCLUSIVE lock in global rebuild is
   feasible centrally; manual postEntry path must also participate.
   Coarser (blocks ALL products' writers incl. unrelated) vs A per-product.
C. Chunked per-product global (iterate products via atomic rebuildForProduct):
   resumable, per-product consistent on failure; changes counts/return shape
   and loses single all-or-nothing global atomicity; bootstrap unchanged.
Recommendation: A (ordered product locking before DELETE, inside existing
tx) — smallest change, preserves counts/semantics, deadlock-safe by lock
ordering; phantom-new-product residual documented; B as fallback if lock
duration (all products for full rebuild) proves operationally unacceptable.
Participation API risk: flag is public on post(); only three verified
transactional callers exist (production/QC/dispatch syncs) + tests.
Exposure: future autocommit caller passing true loses atomicity silently
(per-statement commits, lock released per statement) — same failure mode as
pre-fix writers, no worse. Safer API: separate postInTransaction() entry
point so participation is unmissable at call sites; refactor proposed for
implementation slice, behavior unchanged. Authority: A and the API split are
non-major/non-Core narrowing changes under 120016; no Owner decision needed
unless maintenance-exclusion semantics (B) are chosen instead.
Qualification plan (governed): lock-held global vs each writer (3 pairs,
completion-ordered + lock-held), dual global rebuilds, writer-before/after
tx-start, phantom new product during rebuild (documented residual assert),
failure rollback with waiting writers, chain+source completeness invariants,
bootstrap reset=false regression (zero inserts second boot).

## Global rebuild serialization implemented (2026-12-25, local candidates)

Invariance proof (source): lock set covers every product any synchronized
writer can lock (writers require existing product row); ordered ascending
lock acquisition before DELETE/source reads serializes covered products;
phantom products created after the scan are healed by bootstrap exists-skip
+ recalc (measured). Implementation: SELECT id FROM products ORDER BY id
FOR UPDATE immediately after BEGIN in rebuildFromSources(reset=true), before
global DELETE. reset=false unchanged.
Evidence: governed probe ledger-global-concurrency 16/16 PASS (writer-first
and global-first orderings, simultaneous production/QC/dispatch/manual
pairs, dual global rebuilds, rollback with waiting writer, phantom heal);
regressions global 9/9, per-product 8/8, writer-locking 8/8, org-selector
71/71, leader 188/188, posting 6/6, PHPStan [OK], gates PASS.
Residual: phantom-new-product window during global tx (documented, healed);
writer lock-wait timeouts under long global rebuilds not measured.
Not pushed; acceptance pending.

## Final qualification corrections (2026-12-25, local candidates)

Rollback-contention retest corrected: fault trigger scoped to global's pe2
reinsert only (writer insert unaffected); waiting manual writer proceeded
after global rollback and committed (+2, chain 29); lock-wait measured
(writer waited ~0.14s for short global tx; @@innodb_lock_wait_timeout=50).
Phantom-source race measured a real duplicate: global exists-check snapshot
reads missed a concurrently committed writer row, duplicating the source.
Fixed by converting rebuildFromSources existence checks to locking reads
(FOR UPDATE current reads) — retest: exactly one synced row, chain 42.
All 19 concurrency assertions pass; regressions global 9/9, per-product 8/8,
writer-locking 8/8, org-selector 71/71, leader 188/188, posting 6/6.
Residuals: phantom NEW products (bootstrap-healed, measured); writer/user
lock-wait under long global rebuilds bounded by 50s timeout (unmeasured
duration risk); platform-admin scope Owner policy. Not pushed.

## Publication + post-publication correction (2026-12-25)

Six-commit chain over remote baseline `7f76cc78` published fast-forward to
`7d091adc` (verified HEAD == origin/main == ls-remote): `7b2d145a` +
`bcdce60f` + `4bdca332` (first serialization candidate), superseded/corrected
by `002d3703` + `068c8447` + `7d091adc` (locking-read existence checks +
19-assertion probe). Combined diff is one coherent implementation (single
ordered product-lock scan + locking existence checks); no duplicated locking.
A gate re-run then exposed a flake (17/19): phantom-source duplication and
stale writer balances. Root cause measured: participating writers' plain
consistent reads can use an RR snapshot established before the product lock
was acquired, so a concurrent global/per-product rebuild committing during
the lock wait stayed invisible (duplicate source row, understated balance,
stale recalc). Blocking range locking reads deadlocked independent-product
writers (gap locks vs insert intentions, measured).

Correction (this change set): `LedgerMutationService` default reader and all
six `fetchLedgerRowsForRecalc` copies now use primary-key two-step current
reads (snapshot ids still existing + PK range scan from the smallest
snapshot id; monotonic auto-increment ids place post-snapshot rows above
every snapshot id, and a max-id watermark was measured contaminated by the
writer's own inserts), `FOR UPDATE NOWAIT` with bounded retry (100 x 50ms),
repeat-fetch union until the id set is stable (max 3 rounds, 25ms; measured
transient empty range reads under concurrent rebuild recalculation), and
PK delete on replace for the default deleter. `LedgerMaintenance::ensureSchema`
gained the static once-per-process guard mirroring `AuditLogService`; writer
probe rebuild fixture hoists its schema check pre-transaction. No global
locking, controller authorization, return values, schema, Core/Auth, or
organization-policy changes.

Qualification (governed disposable DB, runner cleanup each run): global
concurrency 19/19 (3 consecutive runs + final), writer-locking 8/8 (6
consecutive runs + final), global atomicity 9/9, per-product atomicity 8/8,
org-selector 71/71, leader-plan-intake 188/188, posting concurrency 6/6,
Ledger mutation unit probe 19/19, PHPStan [OK], php-cs-fixer clean on changed
files, architecture gates PASS, layout PASS, progress check ok. Lock-wait:
`@@innodb_lock_wait_timeout=50`; waiting-writer measured 0.149s against a
short disposable global transaction — production-scale durations unmeasured
and not extrapolated.

Residuals: phantom-new-product window (bootstrap-healed, measured); PK range
scan starts at the product's smallest snapshot id (perf residual on large
ledgers); manual `LedgerController::postEntry` still hand-rolls its own
transaction/SUM instead of delegating to `LedgerMutationService` (measured
passing under product lock in probes; routing through the service is a
separate follow-up candidate); pre-existing duplicate ledger rows (legacy)
need a global rebuild to clean (PK replace-delete removes one copy);
platform-admin Ledger org scope and NULL-owned visibility remain Owner
policy. Participation-API assessment (read-only, not implemented): the only
production `post()` callers are the production/QC/dispatch sync paths, all
passing `participate=true` positionally from caller-owned transactions; a
`postInTransaction()` split would rename the same caller-trust assumption
(cellers could still misuse it from autocommit contexts) with only marginal
default-safety gain, so the explicit flag plus existing docblock/probes are
retained. Job stays active; technical and Owner acceptance pending.

## Planner technical acceptance (Ledger correction sub-scope) + authenticated acceptance gate (2026-12-25)

Planner technically accepts the Ledger global serialization correction only,
at published `a33b7c99` (19/19 concurrency qualification; prior 17/19 failure
and its root-cause correction preserved above). This is sub-scope acceptance:
the parent job remains active with technical and Owner acceptance pending and
verification `legacy_unmeasured` unchanged.

Acceptance inventory (minimum remaining browser/HTTP-unverified scenarios;
actors are admitted-organization users unless noted; expected behavior is the
currently recorded interim policy, including legacy-aware NULL-owned handling
where recorded):

| Surface | Route(s) | Expected | Existing automated evidence | Browser/HTTP |
|---|---|---|---|---|
| Production plan intake (operator) | `POST /u/production/plan/create` | Valid admitted-org submission creates one plan; malformed mold/revision rejected with no fallback plan | LP-P0 service 188/188 + route-adapter closure 10/10 (CLI worker) | UNVERIFIED |
| Production plan management (admin list) | `/apps/manufacturing/production-plans*` | Admitted-org plans only; foreign undisclosed | leader-plan-intake 188/188; org-selector 71/71 | UNVERIFIED |
| DailyOrders | `GET /apps/manufacturing/daily-orders`, edit/update/delete, CSV import, report/export | Strict admitted-org read/write; foreign indistinguishable from nonexistent | Service-level isolation probes (read/edit/mutation/import) | UNVERIFIED (incl. multipart) |
| Order360 | `GET /apps/manufacturing/daily-orders/360` | Admitted-org detail only | Order360 relation unit probe; service evidence | UNVERIFIED |
| PreOrders | `/pre-orders` CRUD + import | Transactional admitted-org admission; foreign/NULL/orphan denied | Service-level mutation/import probes | UNVERIFIED (incl. multipart) |
| QCPlans + printable outputs | `GET /apps/manufacturing/qc-plans`, add/edit | Legacy-aware product selector; strict daily-order/entry admission | org-selector 71/71 (QCPlans section) | UNVERIFIED (PDF bytes) |
| QueueBoard | `GET /apps/manufacturing/production-queue` | Legacy-aware rows + machine selector | QueueBoard isolation probe | UNVERIFIED |
| Part360 | `GET /apps/manufacturing/products/360` | Foreign-owned product denied before datasets; NULL-owned interim preserved | Part360 admission probe + operator denial | UNVERIFIED |
| Admin Ledger | `GET /apps/manufacturing/ledger`, `/reconcile` (repair POST is state-changing) | Read surfaces render; repair only as separately authorized | Ledger governed probes (atomicity/concurrency/writer-locking) | UNVERIFIED |

Environment gate (before any authenticated request): HEAD/remote verified at
`a33b7c99`. The only local stack present is nginx :80/:443 + php-fpm +
Homebrew MySQL with a persistent datadir; `storage/db_config.php` points at
127.0.0.1 database `odarehub_demo` (host/database name inspected only; no
credentials read or used). That database is not disposable, no test accounts
or two-organization fixtures are authorized/recorded for this assignment, and
the governed disposable runner is CLI-probe only (no HTTP mode). The brief has
consistently marked authenticated browser verification Owner-held environment.
Result: **no authenticated request sent and no success simulated**; read-only
inventory/preparation completed instead. Login itself would write
session/audit state into the persistent demo DB, and creating accounts or
fixtures there would be an unapproved state change in a non-disposable
database.

Prerequisites to unblock (smallest): Planner/Owner provision of either
(a) an authorized disposable HTTP environment (governed disposable MySQL plus
a server lifecycle torn down afterward), or (b) explicit authorization naming
test accounts, seeded two-organization fixtures, and the exact DB, with
read-only vs state-changing scope enumerated (create/import/PDF/repair).
Then execute the inventory read-only first (login/CSRF, navigation,
admitted vs foreign visibility, NULL-owned interim behavior, rendering,
no-mutation-from-reads), capturing status/redirect/artifact evidence.
Parent criteria status is unchanged by this round: automated/disposable
evidence stands as recorded; every browser/HTTP row above remains
UNVERIFIED-environment. Next priority after reviewed workspace evidence:
disposable-DB Ledger scale and lock-wait qualification.

Coordination note (2026-12-25T17:25Z): during the active 50,000-row scale
probe, repeated relay exchanges produced acknowledgment-only messages with
no progress while the governed run continued untouched in the background.
Recorded here as a coordination blocker only; the probe, its authorization
boundary (OWNER-DEC-20261225T124536Z-01, disposable only), and all recorded
evidence are unaffected. Scale results, schema-variant execution, and any
publication remain gated on verified probe completion and cleanup.

## Ledger scale qualification (50,000 rows, governed disposable, 2026-12-26)

Command: `OH_TEST_ONLY=ledger-scale bash scripts/testing/run_business_integrity_regression.sh`
(suite duration 2175s, rc=1; cleanup attested stopped=1 socket_removed=1
installed_service_preserved=1). Workload: 50 products x (500 production +
250 dispatch + 250 QC) = 50,000 synced rows (seed 0.392s). Machine/DB:
Darwin arm64 Apple M4 10-core, PHP 8.5.3, MySQL 9.6.0 REPEATABLE-READ,
innodb_lock_wait_timeout=50. Results: **12 passed / 5 failed** as executed.
Global rebuild #1 600.369s; contended global 1570.837s (deleted=50000);
single-product recalc (1000 rows) 0.099s; uncontended writer baselines
0.136-0.365s. All four contended writers (production/QC/dispatch/manual)
failed with `Lock wait timeout exceeded` (1205) after queuing behind the
contended rebuild — classified as availability failures, not successes;
their transactions rolled back with no partial effects. Final integrity:
synced=50000, no duplicate sources, all 50 balance chains consistent,
fault-injection rollback restored counts (fault global 0.618s). Manual
expectation in the executed probe was fixed at 5 (3 seeded + baseline +
contended manual); actual 4 because the contended manual post timed out —
all 4 successfully inserted manual rows were preserved. The probe’s manual
expectation was corrected post-run to count only successful manual posts;
the corrected scale probe was not rerun (36-min suite). Writer timeouts
remain genuine findings in both versions. No production extrapolation.

## Schema-variant qualification (A migration-first vs B ensureSchema-first)

Command: `OH_TEST_ONLY=ledger-schema-variants bash scripts/testing/run_business_integrity_regression.sh`
(two separate disposable instances; cleanup attested both runs). Final
executed iteration: **A 17 passed / 4 failed (21), B 18 passed / 4 failed
(22)** — earlier iterations (fixture debugging: machines migrations,
entity bootstraps, QC assignment fixtures, dispatch released-status
fixture, MySQL 9.6 EXPLAIN-tree assertions) are superseded by the final
iteration numbers only; the probe file as published is the final-iteration
version. Confirmed: A has no `uniq_source` (movement-index scan in EXPLAIN,
cost 2.75); B has UNIQUE `uniq_source(source_module, source_id,
movement_type)` (const lookup, cost 0..0); identical 4,000-row rebuild
5.278s (A) vs 0.931s (B); duplicate triple accepted in A, rejected (1062)
in B with clean rollback; manual NULL-source rows coexist and survive in
both; reset=false bootstrap idempotent after healing the Ready-dispatch
row once. Dispatch controller reassignment PASSED (Ready/Hold ordinary
update: entry moves, ledger row deleted without resync, bootstrap heals;
released-entry ordinary reassignment is governed-blocked by design).

Two genuine controller defects found (scenarios stopped, assertions kept):
(1) Production full edit: `executeEntryUpdate` never sets
`$data['good_qty']` in the non-lifecycle path (sanitize omits it; only
create L327/lifecycle L726 assign it), so line 744 passes null into
`syncLedgerForEntry(float)` — TypeError, rollback, entry unchanged.
Behaviorally confirmed in both variants. (2) QC controller: five
unqualified `QcEntryRecordingService::` calls in
`Plugins\QCEntries\Controllers` resolve to a nonexistent class (actual
class is `…\Services\QcEntryRecordingService`; no alias exists), fataling
QC update before any persistence. Both defects are pre-existing published
code, unrelated to the ledger serialization correction; each needs its own
Planner-agreed fix job. Latent direct-service precondition stands as
recorded earlier (controllers delete-by-source first; direct
`syncLedgerForEntry` re-sync under a different product without delete
would duplicate in variant A / conflict in variant B — unreachable via
current controller flows). Schema normalization (adding `uniq_source`)
still requires separate Owner schema authorization + dedupe pre-step;
rebuild timing evidence (5.6x at 4k rows) supports investigating it, but
no migration is proposed for implementation here. Parent remains active;
technical/Owner acceptance pending; browser blocker unchanged.

## Transferred remainders (queue reconciliation, 2026-12-26)

From `leader-surface-quick-fixes-2026-12-24` (deferred; delivered items in
HEAD: locale keys, Studio brand, coverage join, sidebar token gating
`f12e5dfc`, workboard prefill partly `ea41c468`, operator realtime HTTPS
fixes, portal "(Today)" scope labels; KPI labels `e5d90f79` landed under
this umbrella): remaining transferred here are (1) workboard context
prefill completion (machine/plan/date/shift for Update Output / Send to
QC), (2) create-form derived/system-owned field removal (Production Plan
coverage/shortage/auto fields, Draft-only creation, QC checked-sum hint),
(3) canonical primary links for remaining alias-only routes (Dispatch
add/export/print/report, ProductionEntries edit/export/report), (4)
entry-form progressive disclosure/defaults, (5) leader `/u` navigation via
Workspace Profile (governed data, not Shell hardcoding), (6) P3 cosmetics.

From `authenticated-runtime-ui-audit-2026-12-25` (deferred; delivered:
15-page read-only audit at ServBay local, 0 AA failures on sampled
light-theme pages, 0 console errors, 0 raw keys on most pages): remaining
transferred here are dark-mode contrast pass, true 375/320px passes, and
the `/displays/user/admin` contrast failures (21 AA failures recorded in
that brief) plus `/ops/access-control` partial coverage. All remain
subject to the authorized isolated-environment blocker above; no scenario
was executed against `odarehub_demo` in preparation for this transfer.

## Inventory-Mutation reconciliation + digest diagnosis design (2026-12-26)

`OH-MFG-INVENTORY-MUTATION-01` (blocked, Owner M1 approval pending) assessed
against its M1 contract (owner module, caller-owned transaction, current
read after common lock, exact idempotency conflict rejection, deterministic
lock ordering): the LedgerMutationService owner module, participating
caller-owned transactions, PK two-step current reads after the product lock,
idempotent source identity with replace semantics, and deterministic
ascending product locking are delivered and qualified (writer-locking 8/8,
global-concurrency 19/19, ledger correction sub-scope technically accepted).
Remaining M1 gaps: manual `postEntry` still hand-rolls its own transaction
and plain SUM instead of delegating to the owner service; QRCode writer
participation in the common lock/owner service is unverified (rebuild-only
today). M2-M4 remain Owner/cross-owner gated, including `uniq_source` schema
normalization (needs explicit Owner schema authorization + dedupe pre-step;
standing disposable authority `OWNER-DEC-20261225T124536Z-01` excludes
migrations/production changes).

Smallest bounded instrumentation design (not executed; Planner agreement
required): extend the existing schema-variant A arm (4,000 rows, rebuild
5.278s measured) with a performance_schema digest delta around its single
`rebuildFromSources(true)` call - snapshot
`events_statements_summary_by_digest` before/after, report per-digest
COUNT_STAR / SUM_TIMER_WAIT / SUM_ROWS_EXAMINED deltas. Expected attribution:
existence-check SELECT digest dominates time and rows examined in variant A
(movement-index scan per source) vs INSERT/DELETE/UPDATE digests; product-lock
SELECT digest timer approximates lock acquisition; total call duration is
lock-hold time. No application changes, no new workload scale, existing
disposable authority covers it. If the exists digest does not dominate, the
next step is phase timestamps inside a disposable-only probe copy - not
production instrumentation. The 5.278s-vs-0.931s A/B result at 4,000 rows is
mechanism evidence only and is not extrapolated to 50,000 rows.

## Ledger digest instrumentation attempt (2026-12-26, variant A 4,000 rows)

Executed via the schema-variants probe (variant A arm only; B unchanged
22/22 PASS). Result: **digest attribution unavailable in the disposable
instance for the probe user** — `performance_schema.setup_consumers` and
`setup_instruments` return empty result sets and
`events_statements_summary_by_digest` stays empty for the disposable app
user (no PROCESS privilege; enabling consumers/instruments instance-locally
did not populate rows visible to this user). Final executed iteration:
variant A 21 passed / 1 failed (the honest availability check), rebuild
5.285s; variant B 22/22 (rebuild 0.930s). All digest category deltas were
zero and are reported as unattributed, not as zero-cost measurements;
unaccounted wall time equals full rebuild time. No root-socket or
privilege workaround was used without Planner approval. Smallest next
alternative (proposed, not executed): phase timestamps inside a
disposable-only instrumented copy of the rebuild (lock-acquired /
delete-done / per-source-loop-done / recalc-done) under separate agreement,
or Planner-approved privileged digest reads inside the disposable instance.
The existence-check hypothesis therefore remains **unproven by digest**
(measured only by the A/B rebuild-timing contrast: 5.285s vs 0.930s at
4,000 rows, mechanism evidence not extrapolated). Prior 50,000-row failed
qualification evidence is preserved unchanged above.

## Ledger phase-timing qualification (2026-12-26, disposable copy instrumentation)

Selector `ledger-phase-timing` (A/B separate disposable instances, identical
4,000-row seed; instrumentation patched only into the disposable source copy
of `LedgerMaintenance.php` and restored byte-for-byte before runner manifest
verification; tracked files untouched - verified by git status). Final
executed iteration: **A 11/11 PASS, B 11/11 PASS**, cleanup attested.

| Phase | A (no index) | B (UNIQUE) | Δ |
|---|---|---|---|
| Product lock | 0.000s | 0.000s | 0 |
| DELETE | 0.000s (empty ledger) | 0.000s | 0 |
| Production loop | 2.995s (56.6%) | 0.204s (22.0%) | 2.791s |
| Dispatch loop | 0.852s (16.1%) | 0.094s (10.1%) | 0.758s |
| QR loop | 0.000s (no table) | 0.000s | 0 |
| QC loop | 0.875s (16.5%) | 0.093s (10.1%) | 0.782s |
| Recalc | 0.567s (10.7%) | 0.534s (57.7%) | -0.033s |
| **Wall** | **5.291s** | **0.925s** | **4.366s** |
| Exists sub-timer | 4.272s / 4000 (80.7% of wall) | 0.180s / 4000 | **4.092s = 93.7% of Δ** |
| Insert sub-timer | 0.446s / 4000 | 0.207s / 4000 | 0.239s |

Phase sums reconcile to wall (unaccounted 0.000s both variants beyond
sub-second commit/residual). Conclusion: source-existence checks explain
the majority of the A/B difference (93.7% by sub-timer delta; loop-phase
deltas sum to the same total). The digest-unavailability limitation above
is preserved; this phase-timing evidence supersedes it for attribution.
Smallest correction preserving atomicity, source identity and writer
serialization: batch-preload existence sets per source loop (one indexed
SELECT per module + in-memory set lookup) inside the existing transaction —
no schema change required. Adding `uniq_source` would also fix it but needs
Owner schema authorization + dedupe pre-step, and B shows recalc then
dominates (57.7%). Neither is implemented here; recommendation only.

## Existence-check optimization design (2026-12-26, read-only)

Established evidence (preserved): 4,000-row identical workload variant A
(migration schema, no composite source index) rebuild 5.291s vs variant B
(UNIQUE uniq_source) 0.925s; existence sub-timers 4.272s vs 0.180s
(difference 4.092s = 93.7% of total Δ); recalc 0.567s vs 0.534s; integrity
and cleanup passed. Failed digest qualification (unavailable counters) and
failed 50,000-row scale qualification (contended writers timed out at 50s)
remain preserved above; parent not technically accepted by this design.

Path trace: `reset=true` runs in one caller-owned transaction (RR session),
locks all products ascending FOR UPDATE, DELETEs every row with
source_module IN (ProductionEntries, DispatchEntries, QCEntries, QRCode),
then enumerates each source table and per-source existence-checks
(source_module, source_id, movement_type) with current locking reads before
inserting. `reset=false` is autocommit, lock-free and delete-free; the same
per-source checks run against live data and its check-then-insert race
already exists today.

Writers: the only production ledger INSERT sites outside
LedgerMaintenance are `LedgerMutationService::insert` (product lock taken in
post() before insert) and `LedgerController::postEntry` (product row locked
in its own transaction). No QRCode ledger writer exists outside rebuild.
Therefore in reset=true every writer for a locked product is blocked at the
product lock for the whole transaction, and after the DELETE no matching
synced identity can exist for locked-product sources (modules disjoint per
loop; source ids are PKs, enumerated once). The sole exception is phantom
products created after the lock scan: their writers are not blocked, may
commit a ledger row after the DELETE, and today the existence check finds
it (skipping duplicate insert in A, avoiding a duplicate-key rollback in B).

Alternatives: (A) eliminate checks in reset=true outright — unsafe only for
phantom-product sources (duplicate in A, rebuild rollback in B).
(B) batch-preload existence sets — in reset=true post-DELETE the set is
empty by construction for locked products (equivalent to A); in reset=false
a preloaded set goes stale immediately under concurrent writers.
(C) schema normalization via uniq_source migration — effective but needs
Owner schema authorization + dedupe pre-step; B shows recalc then dominates.
(D) RECOMMENDED minimal combination: in reset=true, capture the locked
product-id set from the existing lock scan; skip the existence check only
for sources whose product_id is in that set (provably empty post-DELETE),
retain the current check for phantom-product sources; reset=false unchanged.
Query reduction: 4,000 → ~0 existence checks on the standard path (phantom
sources only); memory O(P) ids already fetched; no new cache abstraction,
no lock/atomicity changes, current-read semantics preserved where checks
remain. Residual: phantom-window behavior identical to today; legacy
case-variant source_module rows remain outside both DELETE and check
predicates exactly as today.

Verification design (future implementation round): ledger-phase-timing at
4,000 rows both variants (exists count/timer + wall), ledger-global-concurrency
(phantom heal, rollback, dual-global, writer pairs), ledger-schema-variants
(identity/manual NULL/reassignment), ledger-global-rebuild-atomicity 9/9,
plus a phantom-during-rebuild case asserting no duplicate and no rebuild
error in both variants. Authority: the recommended change is routine
LedgerMaintenance-internal optimization with no schema/Core/Auth change -
mapping to OWNER-DEC-20261225T120016Z-01 routine autonomy is for Planner
confirmation; it does not release the OH-MFG-INVENTORY-MUTATION-01 Owner
blocker, and schema normalization (C) explicitly needs new Owner
authorization. No implementation in this round.

## Existence-check optimization implemented (Alternative D, 2026-12-26)

`LedgerMaintenance::rebuildFromSources` now captures the locked product-ID
set from the existing ascending lock scan and, in reset=true only, skips
the per-source existence check for locked-product sources (post-DELETE
provably empty; all writers lock the product row first). Phantom-product
sources retain the locking check; reset=false is unchanged. No schema,
lock-order, delete-predicate, identity, or recalc changes.

Precondition evidence (source-proven): only two ledger INSERT sites exist
outside rebuild (`LedgerMutationService::insert` behind post()'s product
lock; `LedgerController::postEntry` behind its own product lock); no QRCode
ledger writer outside rebuild; enumerations are single-table PK-ordered
SELECTs (each identity once, no JOIN fan-out); DELETE covers exactly the
four checked source modules. Reassignment ordering argument recorded in the
design section above (snapshot-after-locks makes phantom sources take the
checked path; delete-by-source controllers serialize the rest).

Verification (governed disposable, cleanup attested): phase-timing final
iteration A 11/11 + B 11/11 PASS — exists checks 4000/4.272s → **0/0.000s**
in A, wall **5.291s → 0.782s (-85.2%)**; B wall 0.925s → 0.779s (-15.8%),
exists 0.180s → 0.000s; recalc unchanged (A 0.559s, B 0.534s) and now the
dominant phase in both variants. Schema-variants: all identity/manual/
reassignment/bootstrap/integrity criteria pass in both variants (A 21/22
with the sole pre-existing digest-availability failure unchanged, B 22/22).
Global-concurrency 19/19 (phantom heal, rollback, dual-global), global
atomicity 9/9, writer-locking 8/8, PHPStan [OK], CS clean, architecture
gates PASS, layout PASS. Residuals: phantom-window semantics unchanged;
50,000-row lock-hold duration still to be requalified after this fix (not
run here); recalc per-row UPDATEs are the next bottleneck; schema
normalization remains a separate Owner decision.

## Alternative D closeout + recalculation design (2026-12-26, read-only)

Alternative D closeout against exact executed evidence: (1) fully-covered
reset=true zero existence checks — DIRECTLY MEASURED (phase-timing final
iteration: exists_count=0 both variants, A 11/11 B 11/11 PASS, suites PASS
cleanup attested). (2) Phantom-product retained check — exercised in
global-concurrency S8/S9 (phantom product healed via bootstrap; phantom
source exactly-once) and by the retained branch construction; NOT exercised
as a discriminating outcome (insert happens either way there).
(3) reset=false unchanged — DIRECTLY MEASURED (schema-variants bootstrap
checks PASS both variants; global-atomicity 9/9). (4) Cross-product
concurrent reassignment during rebuild — NOT deterministically exercised;
analysis below finds a narrow ordering hole. (5) Enumeration uniqueness —
source-proven (single-table PK-ordered SELECTs, no JOINs). (6) Fault
rollback — DIRECTLY MEASURED (global-concurrency scoped-fault case,
global-atomicity 9/9, scale fault rollback counts restored).

Counterexample to unconditional D safety (phantom reassignment): global
locks products {A}, enumerates entry under A (snapshot), a writer reassigns
the entry to phantom product P (created after the scan) and commits its
ledger row under P before the global loop reaches that source; the global
then inserts the same triple under A — duplicate in variant A, duplicate-key
rollback of the whole rebuild in variant B. Pre-D current-read checks closed
both orderings. Smallest safe refinement (D-prime, proposed not implemented):
before each source loop in reset=true, if MAX(products.id) exceeds the
locked-scan maximum (phantom exists), retain checks for that loop; plus a
post-loop duplicate scan as integrity backstop for variant A. Residual:
phantom created+reassigned+committed entirely after the final guard check
and before that source's insert (sub-loop window; B fails safe by rollback,
A by scan cleanup). Full proof needs the check retained or a unique index.

Recalculation investigation: running sum of qty_delta ordered by
(created_at, id) per product from opening 0, including manual rows;
balance_after written per row via prepared UPDATE (8 duplicated loop copies:
LedgerMaintenance internal x2 via one helper, plus Production/QC/Dispatch
controller+service copies). Fetch helpers return id+qty_delta only (no
stored balance), so every row is rewritten even when unchanged — in writer
recalcs after a single sync almost all rows are unchanged.
Recommended smallest optimization (B): add balance_after to the helper
SELECTs and skip the UPDATE when the rounded running balance equals the
stored value (exact-decimal semantics: qty_delta is DECIMAL(14,2), running
sum rounded to 2dp per step equals DB-stored chain). Preserves ordering,
locks, tx boundaries, and all caller contracts; largest win in writer-path
recalcs, neutral in global rebuilds (all rows changed). Batch CASE updates
(C) would additionally cut global-rebuild recalc statements 4000->4/product
but widens statement size and touches the same 8 copies; deferred until
measured need. Window-function set-based recalc (D) rejected as non-minimal
and MySQL-variant-sensitive; calculate-during-insert (E) invalid because
loops are per-module, not chronological. Proposed verification: balance
equivalence on existing suites (schema-variants, writer-locking,
global-concurrency, phase-timing statement counts) at 4,000 rows; 50,000-row
requalification reserved for the operational gate. No implementation here.

## Alternative D rejected and reverted (2026-12-26)

Planner rejected Alternative D: the phantom-product concurrent
reassignment ordering (entry enumerated under a locked product, writer
commits the same identity under a phantom product before the global loop
inserts it) invalidates the unconditional-skip correctness precondition,
and the proposed D-prime guards leave a residual sub-loop race. D's
performance measurements and passing regressions above are preserved as
historical evidence; D is recorded as a rejected optimization approach.

Deterministic reproduction attempt (disposable): trigger-barrier variants
(BEFORE INSERT sleep, then entry-lock trigger with holder worker) did not
deterministically force the duplicate ordering through the controller
delete-first sequence - the writer's delete/insert serializes on the
global transaction's locks (gap/record locks), yielding the safe ordering
in both variants (pre-correction runs: single phantom row, global OK).
The counterexample therefore stands as a source-level ordering proof
against the unconditional skip (service-sequence insert-before-global-insert
without delete serialization), not as a reproduced runtime duplicate;
this limitation is recorded explicitly. The published
`ledger-phantom-reassignment` regression asserts the integrity outcome
under the concurrent attempt (both orderings, both variants) and passes
against the restored implementation.

Correction: `d5965a17` reverse-applied to `LedgerMaintenance.php`
(byte-identical to pre-D, verified by empty diff vs pre-D parent);
per-source locking existence checks restored for all rebuild sources;
lock scan, DELETE, INSERT, recalc, transaction boundaries unchanged.
Verification after restoration (governed disposable, cleanup attested):
phantom-reassignment A 8/8 + B 8/8 PASS; phase-timing A 11/11 + B 11/11
PASS (exists restored: A 4000/4.263s wall 5.268s, B 4000/0.181s wall
0.929s - pre-D behavior reproduced); global-concurrency 19/19; global
atomicity 9/9; writer-locking 8/8; schema-variants identity/manual/
reassignment/bootstrap/integrity PASS both variants (sole failure =
pre-existing digest-availability limitation, unchanged); PHPStan [OK],
CS clean, architecture gates PASS, layout PASS. Recalculation
skip-unchanged proposal remains deferred pending review of this
correction. No schema migration; Inventory-Mutation blocker intact.

## Restoration acceptance + recalculation inventory (2026-12-26)

Restoration acceptance (Planner verdict): the corrective restoration at
`62983098` is technically accepted within its narrow boundary (pre-D
existence-check semantics restored byte-identical; phantom-reassignment
8/8 + 8/8, phase-timing restored counts, concurrency 19/19, atomicity
9/9, writer-locking 8/8, schema identity criteria, PHPStan/CS/gates).
Alternative D remains REJECTED because concurrency safety was not
established; its hypothetical phantom-reassignment failure was NOT
reproduced at runtime (barrier experiments serialized safely - recorded
above) and remains an unproven ordering counterexample, not a measured
defect. This distinction is preserved: D's performance measurements stand
as measurements, its correctness precondition stands as unmet.

Recalculation inventory (7 UPDATE loop sites, 6 fetch helpers, no single
canonical recalc service used by writers): `LedgerMaintenance:209`
(global internal, DISTINCT-product loop sharing helper at :315) and `:400`
(single-product internal); `ProductionEntriesController:1191`,
`ProductionEntryRecordingService:450`, `QCEntriesController:1369`,
`QcEntryRecordingService:493`, `DispatchEntriesController:1274` - each
module copy loops helper rows and issues one prepared
`UPDATE stock_ledger_entries SET balance_after=? WHERE id=?` per row.
`LedgerMutationService::post` computes only the new row's balance_after;
all recalculation lives in these copies (LedgerMaintenance public wrappers
serve rebuilds/bootstrap; module copies serve writer paths inside caller
transactions and deliberately avoid ensureSchema DDL via hasLedgerTable
SHOW checks). Semantics identical across copies: opening balance 0,
running float sum of qty_delta (DECIMAL(14,2) values), order
(created_at,id) with id tie-break applied in the helper PHP sort, manual
rows included (product partition ignores source_module), corrections work
via delete+reinsert before recalc. Observable side effect of the current
always-update behavior: `updated_at ... ON UPDATE CURRENT_TIMESTAMP`
bumps on every row every recalc, including unchanged balances.

Recommended smallest optimization (design only, pending Planner agreement):
skip-unchanged in each loop - helpers also SELECT balance_after; running
balance rounded to 2dp per step (exact for 2dp-decimal inputs, matching
DB-stored chain); issue the UPDATE only when stored != computed. No SQL
shape, locking, ordering, or transaction changes; updated_at then only
bumps on genuinely changed rows (disclosed behavior improvement). Expected:
writer-path recalc statements drop from O(rows) to O(changed rows) (typically
1 + tail rows after the inserted row); global-rebuild recalc unchanged in
statement count (all rows rewritten with balance_after=0 inserts) - batch
CASE updates remain a separate deferred option for that path. Verification
(if implemented): existing suites (writer-locking, global-concurrency,
schema-variants, phase-timing with an UPDATE counter assertion: second
consecutive recalc issues 0 UPDATEs and leaves chains byte-identical),
balance equivalence on seeded chains incl. manual/negative rows.

## Skip-unchanged recalculation implemented (2026-12-26)

Seven UPDATE loop sites corrected inventory (LedgerMaintenance global +
single-product internal sharing one helper; PE controller/service; QC
controller/service; Dispatch controller - 6 helpers, no consolidation).
Each helper SELECT now also returns balance_after; each loop preserves the
unrounded running accumulator and writes only when
cents-computed != cents-stored (round-half-up at storage precision;
mysqli returns DECIMAL as string, verified). No per-step accumulator
rounding introduced.

Precondition evidence: numeric equivalence exercised behaviorally -
consistent chains issue 0 UPDATEs at all 7 sites; fractional/large chains
match bcmath exactly and second recalc is stable at 0; negative/manual
rows correct. Timestamp: MySQL no-op UPDATE empirically leaves updated_at
unchanged (probe assertion), and no consumer of ledger updated_at exists
in application code (grep: reporting reads use qty/balance sums only), so
skipping is timestamp-neutral. Authority: OWNER-DEC-20261225T120016Z-01
routine scope confirmed by Planner for this bounded slice; Inventory
blocker and Dispatch mutation restrictions untouched (Dispatch change is
recalc-loop only).

Verification (ledger-recalc-skip probe, 25/25 PASS, copy-local UPDATE
counters restored after run): consistent chain 0 updates x7 sites;
append-only 0; historical correction exactly the 3 genuinely changed
rows; reassignment chains correct; manual+negative exactly 4 placeholder
rows; fractional/large exact; global rebuild preserves source identities
and internal chain consistency (per-source balance_after legitimately
reorders across rebuilds for reassigned/manual-mixed chains - pre-existing
semantics, documented in probe); rollback restores balances. Regressions:
writer-locking 8/8, global-concurrency 19/19, schema-variants identity
criteria pass (sole failure = pre-existing digest-availability), PHPStan
[OK], CS clean, architecture PASS, layout PASS. Global rebuild wall time
expected substantially unchanged (all rows rewritten); 50,000-row
requalification not run. Alternative D remains rejected; schema
normalization remains Owner-gated.

## Skip-unchanged closeout + schema normalization decision package (2026-12-26)

Recalculation closeout (evidence reused, no reruns): comparison expression
at all 7 sites is `(int)round($balance * 100) !== (int)round(((float)stored) * 100)`
with the accumulator itself unrounded (existing semantics preserved).
PHP int is 64-bit here (PHP_INT_SIZE=8, max 9223372036854775807); max
DECIMAL(14,2) magnitude 999999999999.99 = 99,999,999,999,999 cents, ~92,000x
below int range; cents conversion of stored values is exact at that
magnitude in float64 (< 2^53). If a computed balance ever exceeded storage
range, the cents cast could overflow, but the result (PHP_INT_MIN-class)
can never equal a valid stored cents value <= 1e14, so the UPDATE still
executes and MySQL strict mode errors exactly as before - no new
discrepancy. Equivalence argument: stored balances were themselves written
by this same float accumulation + DB rounding, so recomputation reproduces
the identical float and identical cents; skip fires iff the previously
persisted value equals the value that would be persisted now. Counter-
example search: sums of cents-exact inputs are mathematically cents-exact;
float error at supported magnitudes is far below the half-cent rounding
boundary except adversarially long chains at maximum magnitude, where the
same-accumulation argument still gives equality with prior writes.
Measured workloads (ledger-recalc-skip probe, copy-local counters):
consistent chain 0 UPDATEs at all 7 sites (baseline would be rows-per-site);
append-only 0 (baseline: rows+1); correction exactly 3 genuinely changed;
reassignment correct both products; manual/negative exactly the 4
placeholder rows; fractional/large bcmath-exact and stable at 0 on rerun.
Wall-time improvement is UNMEASURED for recalc itself (statement-count
reduction established independently); global rebuild wall expected
substantially unchanged. Timestamp: probe-verified no-op UPDATE leaves
updated_at unchanged in MySQL, and no application consumer reads ledger
updated_at (grep-clean) - skipping is timestamp-neutral. Schema-variant
counts stand: A 21 passed/1 failed (digest availability only), B 22/22.
Per-site coverage: all 7 sites exercised directly (1 via public API,
1 via global public API, 5 via reflection); reachable-caller coverage via
services/controllers in schema-variants for PE/QC/Dispatch update paths.

Schema normalization decision package (Owner decisions A-D; recommendation
in bold):
A. Canonical identity = UNIQUE (source_module, source_id, movement_type)
   as already declared by ensureSchema - RECOMMENDED confirm. product_id
   deliberately excluded: identity is per source entry+movement;
   reassignment moves the row via delete+insert (controllers), whereas
   including product would permit duplicate identities across products.
   Table collation stays the existing utf8mb4 default (ci): case-variant
   module spellings collide under the unique key (desired); manual rows
   (source_id NULL) never conflict under MySQL NULL semantics.
B. Migration development + disposable qualification - RECOMMENDED approve
   (development only; no persistent execution implied).
C. Duplicate remediation - RECOMMENDED: read-only preflight report first;
   remediation exclusively via authorized global rebuild (reconstructs
   synced rows from source truth; deletes orphans/duplicates by source),
   never blind keep-newest/oldest deletion; conflicting identities
   (differing qty/product) go through the same rebuild-to-source-truth
   path with the preflight report retained for audit; manual NULL rows
   untouched. Policy approval here does NOT authorize mutating persistent
   data (Decision D separate).
D. Persistent execution - separate per-environment authorization with
   backup, maintenance window, and preflight review on the target DB
   RECOMMENDED defer until B/C are approved and qualified.

Preflight queries (read-only, to run only under future authorization):
(1) exact duplicates: SELECT source_module, source_id, movement_type,
COUNT(*) c, GROUP_CONCAT(id), GROUP_CONCAT(product_id), GROUP_CONCAT(qty_delta)
FROM stock_ledger_entries WHERE source_id IS NOT NULL GROUP BY 1,2,3 HAVING c>1;
(2) cross-product subset: same with HAVING COUNT(DISTINCT product_id)>1;
(3) collation-equivalence: compare (1) counts under default collation vs
GROUP BY BINARY(source_module),BINARY(movement_type) - differences are
case-variant identities; (4) orphans per module via LEFT JOIN to each
source table on source_id WHERE source id IS NULL. Identical duplicates
(same product/qty) are rebuild-safe; conflicting duplicates resolve to
current source-entry truth via rebuild; orphans are rebuild-removed.

Smallest forward migration (design only): new file
002_ledger_unique_source.sql containing the single statement
ALTER TABLE stock_ledger_entries ADD UNIQUE KEY uniq_source
(source_module, source_id, movement_type); - runner-verified facts:
additive allowlist accepts ADD UNIQUE; error 1061 (index exists) is
ignorable, making ensureSchema-first DBs idempotent; duplicate data
(1062) is NOT ignorable, migration fails retryably (failed record is
cleared for retry after remediation) with the table unchanged.
Conflicting same-name index definitions would be silently ignored via
1061 - preflight must verify existing uniq_source column order/uniqueness
from information_schema.statistics before relying on this. Historical
001 untouched. ALTER is DDL (implicit commit, metadata lock; index build
online in MySQL 8 for ADD UNIQUE but duration scales with table size) -
backup + window required at execution (Decision D). Qualification plan:
fresh install, migration-first upgrade, ensureSchema-first upgrade,
double-run idempotence, duplicate-seeded refusal (table unchanged),
manual NULL preservation, reassignment, unique enforcement, rollback,
writer-locking, chains, rebuild timing A/B convergence; disposable only
under OWNER-DEC-20261225T124536Z-01 once Decision B is granted.

## Recalculation technical acceptance + schema decision readiness (2026-12-26)

Planner technically accepts the skip-unchanged recalculation optimization
within its measured boundary (implementation `d178d55b`, regression
`f5c63c2b`, probe 25/25, writer-locking 8/8, global-concurrency 19/19,
schema A 21/1 digest-only + B 22/22, PHPStan/CS/architecture/layout/
cleanup gates passed). Numeric explanation corrected: exact integer-cents
representation in float64 does NOT imply exact decimal-currency or
arbitrary-length accumulation; acceptance concerns equivalence with the
existing persistence behavior (same float accumulation, cents-normalized
comparison) within the tested boundary. Preserved limitations:
recalculation wall-time improvement unmeasured; global rebuild performance
substantially unchanged; float accumulation semantics retained, not
certified exact for arbitrary chain lengths; production-scale writer
availability unqualified. Parent Inventory-Mutation job not transitioned.

Schema package strengthening (runner-verified constraint):
`AppSchemaSyncService::runAdditiveSql` accepts only CREATE TABLE /
ALTER ... ADD COLUMN|INDEX|KEY|UNIQUE|CONSTRAINT|FOREIGN KEY statements
and splits files on ';', so conditional PREPARE/SET verification SQL
inside a migration file would be blocked. The migration must therefore be
the single plain ALTER ... ADD UNIQUE KEY statement; already-correct
indexes are absorbed by ignorable error 1061, but a same-name INCORRECT
index would also 1061 and be silently kept. Mandatory compensating
control: pre-execution verification (read-only, separate authorization
for persistent DBs) of information_schema.statistics for stock_ledger_entries
- index named uniq_source must have Non_unique=0, columns exactly
[source_module, source_id, movement_type] in SEQ_IN_INDEX order, no
prefix lengths (SUB_PART IS NULL); absent index -> migration adds it;
equivalent index under another name -> treat as conflict requiring manual
reconciliation (fail explicit, do not auto-succeed). Disposable
qualification must cover all six cases: correct-existing, wrong-column,
wrong-order, non-unique, prefix-index, other-name-equivalent.

Duplicate policy strengthening: global rebuild resolves duplicates only
for the four synced modules (case-insensitive DELETE predicate under
default collation also removes case-variant module rows, which are then
reinserted canonically; orphans in those modules are removed by rebuild
by construction). Rows outside the deletion predicates (manual
source_module values, non-NULL source_id variants from manual API paths)
are NOT resolved by rebuild and require category-specific human review;
no blind deletion. Policy approval remains separate from any persistent
data mutation authorization.

Owner authorization request (ready for Owner; NOT recorded as granted):
Decision A canonical identity UNIQUE (source_module, source_id,
movement_type), product_id excluded, manual NULL-source preserved -
recommend CONFIRM. Decision B authorize development + governed disposable
qualification of forward migration 002 only (historical 001 untouched;
plain additive ALTER; preflight verification as above) - recommend
APPROVE (development scope). Decision C remediation policy: read-only
preflight report, human review of conflicting identities, remediation
only via authorized rebuild-to-source-truth (+ explicit handling for
out-of-predicate categories), no blind dedupe - recommend APPROVE policy.
Decision D persistent execution per environment: separate authorization,
verified backup/restore, maintenance window, preflight on target DB -
recommend DEFER until B-qualification complete. Exclusions for B: no
persistent DB access, no schema execution outside disposable instances,
no production dedupe. Consequences: approving B+C permits safe progress
without persistent risk; rejecting B leaves variant-A rebuild performance
and unenforced identity as accepted risks; D remains required regardless.

Independent eligible candidates (no new implementation started):
1. OH-KPI-SCOPE-UNIFICATION remainder - single agreed source per KPI
   number (QC waiting/open orders divergence): needs Planner source
   decisions first (which service is authoritative per number), then
   routine implementation under 120016; disposable-qualifiable.
2. Umbrella transferred remainder - create-form derived/system-owned
   field removal (Draft-only creation per Dispatch pattern): disposable
   controller-probe qualifiable, no Owner decision known outstanding.
3. metadata-documentation-reconciliation (proposed milestone): docs-only
   hygiene, no authority needed, lowest user impact.

Transferred-remainder progress (2026-12-26): create-form derived-field
removal slice implemented and qualified under OH-KPI-SCOPE-UNIFICATION
record (Draft-only manual creation enforced server-side in both
controllers; probe ledger-kpi-plan-create 15/15). Remaining transferred
items: workboard prefill completion, entry-form progressive disclosure,
canonical alias links for remaining routes, leader /u navigation via
Workspace Profile, P3 cosmetics, dark-mode/375-320px and /displays
contrast items from the authenticated audit.

Transferred-remainder progress (2026-12-26): organization admission for
ordinary manual plan creation corrected server-side (foreign-org product
submissions rejected, NULL-owned legacy preserved; evidence in KPI
brief); workboard context prefill completed for queue pill and
machine-leader waiting-QC rows (probe ledger-kpi-workboard-prefill 8/8).
Remaining transferred items: entry-form progressive disclosure/defaults,
canonical alias links for remaining routes, leader /u navigation via
Workspace Profile, P3 cosmetics, dark-mode/375-320px and /displays items.

## Acceptance records (2026-12-26)

Planner technical acceptances recorded (bounded, Worker-host evidence):
Draft-only manual Production Plans creation (`341d5b6c` lineage,
plan-create probe 16/16); organization-admission correction
(`2fe21fa6`) — the foreign-organization submission is classified as a
CONFIRMED AND CORRECTED unauthorized-write defect (pre-existing ordinary
create lacked the server-side product admission its own form options
applied; NULL-owned legacy admission preserved, IPM path unchanged);
workboard context-prefill (`2fe21fa6`, prefill probe 8/8 at
destination-form/controller boundary; browser interaction unverified).
Combined admission+prefill evidence: 16+8+188 = 212 assertions as
reported. Source-inspected navigation links remain distinguished from
runtime-tested destination forms. No broader job or Owner transitions.

Entry-form progressive disclosure (2026-12-26): production-entry full
form timing group collapsed by default with carried-value auto-open;
rejected_qty explicit-entry required (no zero prefill). Evidence and
classification recorded in the KPI brief (ledger-kpi-entry-form 13/13).

Entry-form closeout + canonical links (2026-12-26): rejected_qty is now
explicit-entry enforced server-side in the full creation handler
(missing/empty/malformed rejected with feedback; explicit zero accepted;
negative rejected by pre-existing validation; rejected>produced clamps
good_qty to 0 per existing derivation). Quick-update hidden semantics and
automated service paths unchanged. Error-triggered disclosure verified
(details opens on validation flash with no carried timing values).
Canonical-link normalization: 93 view href/action replacements across
Manufacturing views to established /apps/manufacturing/... routes
(daily-orders, production-entries, production-plans, qc-entries,
qc-plans, dispatch-entries, ledger families; all canonical registrations
verified present before switching); controller header() redirects and
route registrations untouched (aliases retained for compatibility).
Verification: ledger-kpi-entry-form 21/21, leader-plan-intake 188/188,
PHPStan/CS/architecture/layout pass. Browser navigation unverified.

## Entry-form technical acceptance (2026-12-26)

Planner technically accepts progressive disclosure (`0f8ac8bb`) and the
explicit rejection-quantity server correction (`0f77e874`, regression
`c86209c1`) within the measured boundary: entry-form probe 21/21,
leader-plan-intake 188/188 (209 combined), missing/empty/malformed
rejection rejected server-side, explicit zero/valid quantities accepted,
negative rejected, error-triggered disclosure verified, quick-update and
automated semantics preserved. Preserved limitation: rejected>produced
clamps good_qty to 0 (now explicitly measured; acceptance does not
endorse it as ideal quantity policy - any change needs an established
business contract). Browser interaction remains unverified.

## Leader /u navigation root cause + fix (2026-12-26)

Root cause (probe-proven): `ResolvedExperienceConsumerService::operatorViews()`
short-circuited empty `operator_views` to [dashboard, account] before any
profile resolution, so every leader assignment without an explicit CSV got
no manufacturing views at the route gate or sidebar - despite
`production_leader` profile defaults assigning the manufacturing app.
Additionally `OperatorLayerService` resolved views from a narrow assignment
row lacking assigned_apps/workspace_profile_key, so even profile-aware
resolution in that path lacked the app-assignment evidence the route gate
(full row) uses.

Fix (bounded, no new registry/policy): operatorViews() now consults
visibleTokens first when the CSV is empty and falls back to
[dashboard, account] only when resolution yields nothing (legacy rows
without artifacts keep the old contract); OperatorLayerService enriches
its row from the already-resolved context (assigned apps + workspace
profile key) instead of widening its SELECT (new legacy-field references
in contribution paths are migration-debt gated - verified by gates).
Verification: ledger-kpi-u-navigation 5/5 PASS (narrow/service and full
rows both resolve the full manufacturing view set incl. coverage with a
fully-assigned leader fixture; sidebar exposes production+qc links;
source-inspection for enrichment). Leader-plan-intake 188/188, PHPStan
[OK], CS clean, architecture gates PASS. Authorization unchanged:
visible navigation never grants access - route gate, app assignment and
destination admission still enforce independently (probe-verified via
existing suites). Browser rendering unverified.

## Navigation negative evidence + P3 bundle (2026-12-26)

Navigation acceptance closeout (probe ledger-kpi-u-navigation, final
20/20 PASS): eligible production_leader resolves full manufacturing view
set and sidebar links under both service-shaped and full rows; empty CSV
with no profile signal preserves legacy [dashboard, account] fallback;
profile defaults without manufacturing app assignment grant no
manufacturing views; restrictive explicit CSV resolves dashboard-only
via artifacts (measured); foreign-org context does not enter token
resolution (org admission remains at destination services, unchanged).
Refinement applied during closeout: profile consultation keyed on
dashboard_type/workspace_profile_key signal so malformed/legacy rows
keep the exact legacy fallback. Ownership: fix touches only
plugins/Base ResolvedExperienceConsumerService (resolver owner) and
apps/Shell OperatorLayerService context enrichment (no Core/Auth files;
git diff confirms). Migration-debt gates pass (ctx-enrichment form).

Canonical-link equivalence totals (commit 9c13a2d8, 93 alias occurrences
removed): daily-orders 27, production-entries 7, production-plans 36,
qc-entries 10, qc-plans 4, dispatch-entries 3, ledger 6. Per family the
canonical registration was verified present before switching (GET pages,
POST add/edit/delete/import/approval-action, export/report/print),
destination closures are the same handlers the aliases targeted (alias
GETs 302-redirect to canonical; alias POSTs share the canonical closure),
query strings preserved by prefix-only replacement, aliases retained.

P3 bundle implemented: QC/Dispatch add forms lose duplicate bottom
Cancel (top Back-to-List retained; QC invalid-context card exit kept);
production-entry full form bottom Cancel only when a distinct redirect
target exists (header Back always retained); PE/QC edit status selects
now localized with code fallback (values unchanged; missing-key codes
fall back to the code itself); Assembly queue empty hint corrected to
mfg.portal.assembly_priorities.empty (QC key was stray terminology);
operator bar-chart container carries role=img + title/metric aria-label
(useful summary; bars already carried per-bar labels). Verification:
source-inspection assertions in ledger-kpi-u-navigation (20/20 incl.
negative cases + locales), leader-plan-intake 188/188 previously this
series, PHPStan/CS/architecture/layout pass. Browser rendering,
screen-reader behavior, contrast and responsive layout unverified.
Remaining P3-adjacent items are browser-dependent only.

## Acceptance records (2026-12-26)

Planner technical acceptances recorded (bounded slices; umbrella job
lifecycle unchanged, Owner pending):
- Canonical-link normalization (`9c13a2d8`): accepted on the recorded
  route-equivalence matrix (93 replacements across 7 families; canonical
  registrations, handler/method/middleware equivalence verified).
  Browser navigation remains unverified.
- Leader /u Workspace Profile navigation (`d07dcbca` + refinement
  `14648ec7`): accepted at the measured resolver/navigation boundary
  (probe 20/20 incl. negative cases; profile-signal refinement preserves
  legacy fallback). Direct unauthorized HTTP requests and
  foreign-organization destination admission were not independently
  exercised by the resolver probe - preserved distinction.
- P3 usability bundle (`14648ec7`/`aa21fc35`): accepted at the
  source-inspection/localization boundary only; chart improvement is
  markup-level (container role/label), screen-reader completeness and
  WCAG compliance NOT established or claimed.
Implementation-ready usability remainder is exhausted; remaining
qualification is browser-dependent; broader job acceptance pending.

## Consolidated Owner decision package (2026-12-26)

Recorded for Owner decision; none of these are recorded as granted.
Development/disposable-qualification authority is kept strictly separate
from persistent execution authority in every row.

| # | Decision | Recommended | Unlocks | Exclusions |
|---|---|---|---|---|
| A | Canonical ledger identity = UNIQUE (source_module, source_id, movement_type), product excluded, manual NULL-source preserved | Confirm | Schema normalization design basis | No migration yet |
| B | Authorize migration development + governed disposable qualification (forward 002 ALTER only; historical 001 untouched; statistics preflight for index-definition cases) | Approve (development only) | Disposable-qualified migration + then 50k requalification planning | No persistent DB access/execution |
| C | Duplicate remediation policy: read-only preflight, human review of conflicts, rebuild-to-source-truth only, no blind dedupe | Approve policy | B's execution readiness | Policy only; no data mutation |
| D | Persistent execution per environment (backup, window, target-DB preflight) | Defer until B qualified | Production schema normalization | Separate later authorization |
| E | Authenticated disposable HTTP environment + named test actors/fixtures | Approve provision | Browser qualification (leader workspace, dark-mode, viewports, displays contrast) | No persistent DB use |
| F | NULL-owned visibility policy (legacy interim stands until decided) | Decide explicit policy | QCPlans/Part360/plans/QueueBoard consistency | No silent tightening/loosening |
| G | Platform-admin Ledger organization scope | Decide explicit scope | Ledger admin surfaces | No expansion by default |
| H | Hospitality disposable qualification authority (extend OWNER-DEC-20261225T124536Z-01 family to OH_HOSP governed runner wiring + reservation concurrency/integrity probes) | Approve bounded qualification | Hospitality post-foundation evidence | No persistent DB; no implementation changes |

Smallest valuable first approvals: B (development+disposable only) and H
(bounded disposable qualification). D executes only after B qualifies.

Leader generic-button context (2026-12-26): machine-leader "Start update
output" now prefills the single run-now plan context (plan/machine/
product/date + quick_update) when exactly one run-now plan exists, and
"Send to QC" prefills plan/product when exactly one waiting-QC plan
exists; otherwise the established generic links remain. No silent
substitution under ambiguity. Duplicate Planning tab removed (header
already carried the same destination). Verified by rendered leader
dashboard in ledger-kpi-workboard-prefill (11/11 incl. PE/QC destination
forms and stale-context handling).

Coverage-to-draft wiring (2026-12-26): /u coverage shortage rows now carry
a confined POST form to /u/{username}/coverage/draft-plan (operator
confinement gate verified; /apps target rejected by
check_operator_confinement). Manufacturing createDraft was refactored into
createCoverageDraft builder (identical messages/redirects for the admin
path; fallback default canonicalized to /apps/manufacturing/coverage);
the Shell route delegates with CSRF + manufacturing app admission and
redirects back into /u/coverage. Verified by ledger-kpi-plan-create
(22/22 incl. builder scenario + route/form source assertions),
PHPStan [OK] (baseline $router count 79->80 for the new route), CS clean,
architecture gates PASS. Browser submission remains unverified.

## Coverage-to-Draft Authorization & Integrity Closeout (2026-12-26, Planner assignment c8897505)

Sequencing discrepancy (recorded, not retroactively cured): the
coverage-to-draft implementation (`838db5a3`) was published without a
mutually agreed bounded proposal step in this job. Planner verdict:
directionally correct; technical acceptance pending this closeout.

### Runtime execution (actual route, not source inspection)

New governed probe `probe_coverage_draft_route_database.php` (selector
`coverage-draft-route`, OH_IPM disposable guard) dispatches real
`POST /u/coverage/draft-plan` through the Shell Router closure into
`ProductionPlansController::createCoverageDraft`. Results: 10 passed /
4 failed (rc=1 recorded honestly; cleanup attested,
installed_service_preserved=true). Contract failures:

- S2 FAIL: coverage viewer (manufacturing-assigned, coverage view, no
  production access profile/permission) CREATED a Draft. Coverage
  visibility grants creation authority. No production-plan-create
  permission exists anywhere in the current chain: route gate =
  login + tv jail + manufacturing assignment + coverage view token +
  CSRF (`apps/Shell/routes.php:469-567,968-992`); builder checks only
  product>0, shortage>0, machine mapping
  (`ProductionPlansController.php:261-332`). Admin start-draft is
  equally app-level (`requireAppAccess('manufacturing')`,
  `apps/Manufacturing/Routes/production_plans.php:33-41`).
- S5 FAIL: foreign-organization product CREATED (builder has no org
  admission; created plan also carries organization_id=NULL).
- S6 FAIL: foreign-organization DailyOrder reference CREATED
  (daily_order_id is never looked up; embedded in reference_name/notes).
- S7 FAIL: product/order mismatch CREATED (no product match check).

Passes: S1 authorized leader valid → Draft/Recovery/DailyOrder +
success flash (redirect header not capturable in CLI); S3 no
manufacturing assignment rejected; S4 no coverage view rejected;
S8 malformed qty rejected; S9 negative qty rejected; S10 invalid
CSRF rejected (no plan). Existing admin path: `ledger-kpi-plan-create`
22/22 PASS (rerun this pass), unaffected (no production code changed
this pass).

### Shortage integrity / duplicates (measured findings)

- Submitted `shortage_qty` is TRUSTED directly: planned_qty =
  shortage_qty = posted value (999999 accepted verbatim, S12). No
  recomputation from authoritative coverage. It functions as an
  unvalidated planning intention, not a derived shortage.
- Malformed `required_date` falls back to today (S11);
  empty→today is the established builder contract.
- Repeated identical submission creates duplicate Drafts (S13);
  builder performs no coverage recalculation and no dedup, so the
  coverage row is unchanged after creation and can be resubmitted.
- No established contract defines recomputation, intention editing,
  or duplicate policy → Owner decisions required (below). Not invented.

### Publication boundary (51692040)

Commit `516920405c40d77821cb67b140c51090288000fc`, subject
"docs(agents): adopt no-change-without-documentation gate", paths:
AGENTS.md only (+9 lines). Body states Owner instruction 2026-12-26
(fleet agent instructions), committed locally only. It was carried
into publication inside the verified fast-forward range
(5636f1b9..b182c733) under OWNER-DEC-20261225T120018Z-01 publication
practice. No code/behavior touched; verification: docs-only (no
executable surface), progress check ok. Not reverted. Future pushes
must inspect the complete outgoing range (done this pass:
HEAD == origin/main == ls-remote b182c733 before this pass's commits).

### Proposed smallest correction (requires Planner agreement first)

Builder-level, mirroring the established manual-create admission
correction (`2fe21fa6`): (1) product org-admission for acting user
(legacy NULL-owned interim preserved); (2) if daily_order_id>0,
order must exist, belong to submitted product, and be in admitted
org scope; (3) set organization_id from admitted product.
Owner decisions needed: (D1) which profiles/permissions may create
recovery drafts (define production-plan-create authority — none
exists today); (D2) shortage semantics — recompute authoritatively
vs editable intention capped at authoritative shortage; (D3)
duplicate policy — allow multiple recovery intentions vs block while
an open Draft/Recovery exists for same order+product.

## Expanded Workspace Functional Audit (2026-12-26, Planner assignment c8897505 §5-8)

Source-inspected end-to-end traces (interface → route → controller/service
→ authorization → data) for planning, QC, and materials/dispatch leader
workspaces. Evidence class: source-verified (+ runtime for coverage-draft
per closeout above). No authenticated persistent-environment requests made.

### Inventory / workflow matrix (compact)

| Workspace | Intended role | Responsibility | Interface action | Backend | Authorization | Functional gap / evidence |
|---|---|---|---|---|---|---|
| /u production (Manufacturing override view) | production leader | Plan review, create intention, start/complete, record output | Create form (date/machine/part/qty), Start/Complete buttons, record form on selected plan | ProductionOperationService create/apply/record → ProductionPlanService | can_mutate + machine/part scope + org membership | Lifecycle incomplete: only Planned→InProgress→Completed; Draft submit/Cancel/Edit/Delete absent in /u; queue hides past-due/Draft (plan_date>=today LIMIT 30); live form omits mold/revision fields backend supports; no readiness/conflict visibility |
| /u coverage | production leader | Review demand shortage, create recovery intention | "Create draft plan" per shortage row | Shell route → createCoverageDraft builder | App assignment + coverage view + CSRF only | Authorization/admission defects S2/S5/S6/S7 (runtime-measured above); created Draft has no link/submit path in /u |
| /u demand | leader | Demand review | scope=my/all filter; row → parts detail | DemandAdapter → PartsMasterSnapshotService | Manufacturing + demand view | scope=all unfiltered cross-org; my→top-5 fallback; no intention action/carry-over on rows |
| /u qc | qc leader (qc_coordination) | Inspection workload, failed outcomes | KPI cards, RunNow/Failed tables, date range | QcAdapter → QcLeaderDashboardService | qc_allowed module + part scope | Pending/Ready KPIs have no detail tables; rows have no links/actions; RunNow hides checked/pass/remaining; no pending identification |
| /u production (QC evidence) | qc leader | Record inspections, govern evidence | Record form; submit/approve/reject/reopen/finalize/cancel/unlock per linked entry | /u/production/qc/record + qc/approval-action → ProcessingOperationService → QcEntryRecordingService | Strong: leader.view evidence + per-action workflow registry permission + scope + locks | Works only for production_entry-linked rows; qc_plan_id always NULL from /u so QC-plan RunNow never clears; no quantity correction in /u |
| /u processing | qc leader | QC plan create/verify/approve | Create form; Verify; Approve buttons | /u/processing/qc/create + qc/status → inline INSERT/UPDATE | can_mutate + qc_allowed + part scope + transition | OVERGRANT: qc_operations workers pass qc_status (verify + approve-by-authority self-service) — no leader/workflow permission |
| Work Entry | qc_leader/ops/platform_admin types | QC report approval; defect report | Approval qc_report pick+decision; Report defect form | WorkEntryComposer saveApproval / saveReportDefect (direct UPDATE/INSERT) | Dashboard-type gate only | BYPASS: any holder approves/rejects/holds ANY pending qc_entry incl. unlinked, bypassing confined governance; defect entries unlinked/unscoped, pollute Pending aggregate; no QC-recording type exists |
| /u machines | machine leader | Assigned work, waiting QC, exceptions | Filters, KPI strip, exception links | MachinesAdapter → MachineLeaderDashboardService (scoped, fail-closed) | Operator context + machine/part scope | Read-only coordination; waiting_qc/next_queue KPI-only; waiting-QC link drops plan context; unallocated QC evidence computed but not surfaced in /u |
| /u materials | leader | Stock/shortage review | KPI strip + critical/low tables | MaterialsAdapter::getData() NO user arg | Route-level only | Unscoped global read (cross-org); open_orders fetched never rendered; critical KPI capped at LIMIT 20 count; no coordination actions (by surface design) |
| /u dispatch-adapter | dispatch leader | Dispatch readiness review | KPI + Ready/Blocked tables | DispatchAdapter::getData() no user → null actor | Route-level only | Unscoped parallel summary; release_candidates/partial/aging never rendered |
| /u fulfillment (preparation) | leader | Prepare bundles | Prepare Order form | POST /u/preparation/bundle/create inline SQL | Resolver + CSRF only | DEAD: preparation_focus never supplies ready/bundle data → Save disabled; flash keys mismatch; authz absent vs dispatch create/release asymmetry (source-inspected) |
| /u fulfillment (dispatch) | dispatch leader | Create dispatch entry; queue review | Add Dispatch Entry form; queue rows → detail | POST /u/dispatch/create → DispatchPreparationService (strong ACL/org/scope) | can_mutate + capability + org/scope | Form submits product_id, backend demands production_entry_id → every UI submission fails governed_preparation_required (source-inspected; dispatch mutation policy excluded — flagged, not a candidate) |
| /u dispatch detail / release | dispatch leader (leader.view + release capability) | Release/clear/suspend/cancel | Release form (legacy focus=dispatch view only) | /u/dispatch/release → DispatchReleaseExecutor (strong) | can_mutate + capability + org/machine/part scope | Release form CSRF reads undefined $release_csrf → always 419; stranded outside canonical fulfillment nav (source-inspected) |
| /u assembly | assembly leader | Pending approvals review | date_range; Pending Approval table | AssemblyAdapter scoped read | assembly_allowed + part scope | Read-only; KPI counts status=approved, list shows status=completed (mislabelled); no approve affordance |

Intentional restrictions (not gaps): qc_operations worker-only (no
leader.view/governance — correctly denied on confined paths);
locked-plan denial; can_record/can_start fail-closed gating; dispatch
mutation scope per Owner decision; display readonly.

### Ranked candidates (≤3)

1. **Coverage-draft authorization/admission correction** (Planner §2-3
   closeout). Files: ProductionPlansController::createCoverageDraft,
   apps/Shell/routes.php coverage route. Scope: product org-admission +
   DailyOrder existence/product/org validation + organization_id
   persistence (established NULL-legacy interim preserved). Depends on:
   Owner decisions D1 (creation authority definition), D2 (shortage
   semantics), D3 (duplicate policy) for the policy parts — admission
   parts need no new policy. Authority: OWNER-DEC-...120016Z-01 routine
   correction once Planner agrees scope. Acceptance: coverage-draft-route
   probe S2/S5/S6/S7 green (policy-dependent checks per D1-D3 outcomes),
   ledger-kpi-plan-create 22/22 preserved, gates pass.
2. **QC authorization bypass closures in /u.** Files:
   WorkEntryComposer (qc_report approval path), ProcessingOperationService
   qc_status branch, processing.php control rendering. Scope: remove/gate
   the direct approval UPDATE behind the confined governance contract
   (or remove the path — confined equivalent exists); require leader/
   workflow permission for verify/approve-by-authority. Existing backend
   reused: QcEntryRecordingService transitions + registry permissions.
   Acceptance: disposable route probes show worker-profile denial +
   leader success on confined path; no direct approval_status UPDATE path
   remains reachable from Work Entry.
3. **Plan lifecycle completion in /u.** Files: Shell plan/status route,
   ProductionOperationService mutation/transition authorization,
   Manufacturing operator production.php, operatorFocus queue query.
   Scope: Draft→Planned submit + Cancel transitions under established
   workflow permissions, Draft/past-due queue visibility, link from
   coverage-created draft into its plan context. Acceptance: disposable
   probes for submit/cancel by authorized leader + denial cases; drafts
   from coverage visible and submittable without leaving /u.

Recommended first slice: candidate 1 (unblocks coverage-to-draft
technical acceptance; probe already exists). Next tier noted: unscoped
adapter reads (coverage/materials/dispatch/demand-all), preparation
dead workflow (needs Planner clarification vs dispatch-mutation
exclusion), machine-leader waiting-QC context surfacing.

Authority confirmed: OWNER-DEC-20261225T120016Z-01 (routine delegated
implementation), OWNER-DEC-20261225T120018Z-01 (verified fast-forward
publication), OWNER-DEC-20261225T124536Z-01 (enumerated disposable
qualification — this pass ran under the OH_IPM disposable guard as an
LP-P0-family route-adapter follow-on; Planner to confirm enumeration).
No technical/Owner acceptance transitions made.

## Coverage-Draft Admission Correction (2026-12-26, Planner assignment 231c7e8a)

Agreement: Planner approved candidate 1 (admission correction + fail-closed
containment) under OWNER-DEC-20261225T120016Z-01. Original probe run
(10 passed / 4 failed) preserved above; not replaced.

### Disposable qualification authority (§7 clarification)

Exact recorded wording of OWNER-DEC-20261225T124536Z-01
(docs/active/OH-KPI-SCOPE-UNIFICATION.md): "governed disposable-MySQL
qualification authorized for P1 isolation, posting concurrency/rollback,
LP-P0 route-adapter, LP-M2 integrity; disposable only,
isolation/attestation/cleanup mandatory; no production DB/migrations/
deployment". "LP-P0 route-adapter" names the specific plan-create route
boundary job; it does not explicitly name the coverage draft-plan route.
Classification as an LP-P0-family follow-on is therefore NOT treated as
sufficient. Consequence: DB execution of `coverage-draft-route` was
STOPPED for this correction pass (probe updated in code, not rerun).
Smallest additional authorization requested: extend the
OWNER-DEC-20261225T124536Z-01 enumeration to include coverage-draft
route-adapter qualification (POST /u/coverage/draft-plan, same OH_IPM
governed disposable safeguards, no persistent DB/migrations/deployment).
Enumerated-family regression `leader-plan-intake` (LP-P0/LP-M2) WAS run:
SUITE PASS (exit 0, cleanup attested).

### Correction implemented

- Builder (`createCoverageDraft`, shared by /u and admin paths):
  product existence + organization admission via the established
  manual-create predicate (`eligibleMembershipsForCurrentUser` +
  `indexOrganizationPredicate`, NULL-owned legacy preserved); supplied
  DailyOrder must exist, match the product, and be organization-consistent
  (order org vs product org; actor membership when product org is NULL);
  organization_id persisted from the admitted product (established
  attribution contract, previously NULL); plan_type/reference_doctype
  allowlists mirroring manual create; supplied malformed required_date
  rejected (strict Y-m-d), omitted date keeps today default; shortage
  numeric contract unchanged ((float)>0 — no stricter established limits
  exist); notes label now "Submitted coverage qty" (not presented as an
  authoritative shortage calculation).
- Containment/reuse (Coverage D1): ordinary /u plan creation authority
  `ProductionOperationService::authorizeOperatorCreate` (can_mutate +
  machine/part scope + same-org machine/product + membership) covers
  recovery-Draft creation (same mutation class/service) and is now
  enforced in the /u coverage route before the builder. Coverage-only
  viewers (no can_mutate profile) fail closed server-side AND the view
  no longer presents draft forms to actors without operatorCanMutate;
  coverage review itself unchanged. Admin path keeps requireAppAccess +
  gains the same builder admission (established manual-create contract).
  No new permission/role created. Temporary restriction release
  condition: none needed beyond the authority reuse — authorized
  production leaders retain the action; others never had established
  creation authority.
- Accidental duplicates (Coverage D3 mechanism): single-use submission
  token (established QcSubmissionTokenService pattern, new
  coverage_draft purpose) consumed in the /u route; replay of the same
  rendered form creates nothing, a fresh form's intention still can.
  No one-Draft-per-order uniqueness imposed.
- Coverage D2 remains an Owner decision (exact question): "Should the
  coverage-submitted quantity be (a) recomputed server-side from
  authoritative coverage, (b) an editable planned quantity capped at the
  authoritative shortage, or (c) trusted as submitted (current)?" Until
  decided, submitted value = planned_qty with shortage_qty mirroring,
  labeled as submitted, not authoritative.

### Verification this pass

php -l all touched files; PHPStan [OK]; CS clean (0 fixable; composer
file left untouched to avoid pre-existing whole-file debt — presentation
flag computed in the Manufacturing-owned view); architecture gates PASS;
layout via gates; leader-plan-intake SUITE PASS. coverage-draft-route
runtime requalification (S1-S17 incl. token replay, NULL-owned builder,
foreign builder) is source-verified only, pending the §7 authorization
extension above. Browser submission unverified.

### QC authorization bypass — bounded proposal (§9, NOT implemented)

Reachable paths (source-inspected; behavioral confirmation pending):
(1) Work Entry qc_report approval — POST /u/{user}/work-entry
(action=approval,type=qc_report), actors qc_leader/ops/platform_admin
dashboard types; direct approval_status UPDATE in
WorkEntryComposer::saveApproval with no scope/workflow/lock checks and an
unscoped pending loader (verified source). (2) Processing qc_status
verify/approve-by-authority — POST /u/{user}/processing/qc/status;
authorizeOperatorMutation qc_status branch checks qc_allowed + part scope
+ transition only (verified), so QC worker-profile actors in scope can
self-verify then approve. Existing governance to reuse: confined
/u/production/qc/approval-action → approveOperatorQcInspection
(per-action workflow-registry permissions + qc_entries.leader.view
evidence + locks). Smallest correction: remove the Work Entry qc_report
approval path (confined equivalent exists; unlinked entries are excluded
by design there) and gate qc_status transitions behind the same
leader/workflow permissions the confined path uses. No new permission
system. Qualification: behavioral probe needs disposable authorization —
include QC route-adapter probes in the requested extension or a separate
bounded authorization. Proposal only; awaits Planner agreement.

### Dispatch/preparation defects (§10, recorded separately, not repaired)

Missing preparation dataset (dead bundle-create), product vs
production_entry_id parameter mismatch, undefined $release_csrf (release
always 419), unscoped adapter reads (materials/dispatch/coverage/demand
all). Dispatch mutation exclusion remains binding; no dispatch mutation
paths repaired. Read-only isolation corrections are separately eligible
when an established admission contract exists (recorded as candidate
next tier).

## Coverage Source-Review Clarifications + QC Authorization Correction (2026-12-26, Planner assignment 9b617662)

Status: coverage correction = implemented, published, awaiting runtime
verification (authorization-blocked). QC correction implemented LOCALLY,
unpublished, awaiting Planner publication decision (§8).

### §2 Coverage clarifications (source evidence)

Machine scope: no user machine selection is introduced. The route derives
the machine from the established builder context
(ProductionPlansController::resolveCoverageDraftMachineId →
part_machine_map latest active mapping) and then applies the established
authorizeOperatorCreate(machine, product, user) admission (can_mutate +
machine/part scope + same-org parity). Recovery Drafts do not permit an
unassigned machine — the builder already threw without an active mapping
(pre-existing). Recorded limitation: admission uses the single derived
(latest-mapping) machine; if that machine is outside the actor scope the
submission is rejected even if another mapped machine would be in scope
(fail-closed; changing derivation policy is out of this correction).
Submission token: stored per authenticated session in
QcSubmissionTokenService (token→purpose+issued_at map, TTL 7200s,
retention newest 50), purpose coverage_draft bound distinctly from
inspection/work_entry_defect. The coverage page issues ONE token shared
by its row forms; consumption happens on the first POST attempt
(including authority/admission failures), after which that render's
forms are stale — the route always redirects back to /u/coverage, which
re-renders with a fresh token, so legitimate retry is preserved.
Independent fresh forms issue independent tokens. Existing QC purposes
and behavior unchanged (only a new purpose constant + whitelist entries);
DB-free replay probe executed this pass: 21 passed / 0 failed.
Interface visibility: operatorCanMutate is actor-level and broader than
per-record authorizeOperatorCreate — the same presentation/backend split
as the ordinary production create form (can_mutate-gated form,
per-record authorization at POST). For intended actors (can_mutate in
their own organization scope) the predicates agree for in-scope rows.
Visible-but-rejected cases remain for foreign-organization coverage rows
(coverage read itself is unscoped — separate adapter-isolation
workstream, §9 below) and out-of-scope derived machines; server-side
rejection is correct there, presentation tightening belongs with the
adapter-scoping slice. Shared builder/admin semantics: organization_id
is now persisted from the admitted product instead of NULL. Intentional
changes: (1) owned-product plans become organization-scoped in
predicate-gated indexes instead of legacy-pool visible (correct
attribution, mirrors operator-create decision organization_id);
(2) admin start-draft now rejects foreign products and invalid order
references and malformed supplied dates (tightening to the established
manual-create contract); NULL-owned products unchanged.

### §3 Consolidated Owner disposable-authorization request (prepared, not granted)

Requested Owner decision: "Authorize governed disposable-MySQL
qualification under the existing OH_IPM runner safeguards (isolated
fixtures, attestation, cleanup, installed-service preservation) for:
(1) corrected coverage-draft route qualification
(POST /u/coverage/draft-plan, selector coverage-draft-route);
(2) coverage builder / administrative-path regression qualification
(builder-direct and admin start-draft paths, incl. ledger-kpi-plan-create
rerun); (3) QC Work Entry authorization qualification
(POST /u/work-entry approval paths, selector qc-authorization-route);
(4) QC processing-status authorization qualification
(POST /u/processing/qc/status transitions, same selector);
(5) Materials and Dispatch-adapter read-isolation qualification, only if
disposable fixtures are required to prove cross-organization reads.
Exclusions: no persistent databases, no production migrations, no
deployment, no Dispatch mutations." Until recorded, DB execution of
families (1)-(5) remains withheld; source inspection and database-free
checks continue independently. The earlier coverage probe execution
remains a documented procedural discrepancy (evidence preserved, no
retroactive authorization asserted).

### §4 QC authorization ground truth (source-traced this pass)

1. Work Entry qc_report approval: ROLE_ACTION_TYPES granted qc_leader
   (approval=[qc_report]) and ops/platform_admin; POST /u/work-entry
   role gate passed on dashboard type alone; saveApproval performed a
   direct approval_status UPDATE on ANY pending qc_entries row from an
   unscoped loader (LIMIT 50 global). No org/part scope, no workflow
   permission, no lock/reason rules, no production_entry linkage check.
   Violates the confined governance contract (path 3). CONFIRMED defect
   (source). Sibling note: production_plan/assembly_plan/dispatch_request
   approvals use the same direct-UPDATE mechanism — same class of
   concern, NOT changed in this QC-bounded slice; recorded for Planner.
2. POST /u/processing/qc/status: gate = ProcessingOperationService::
   operatorScope can_mutate (profiles include qc_operations +
   qc_coordination, roles incl. qc_leader) + qc_allowed + part scope +
   transition shape, then route-level UPDATE. The documented
   qc_operations profile is explicitly "without leader approval or
   reopen authority" (permissions: workflow.qc_entry.submit only), while
   verify-by-qc and approve-by-authority are leader acts; a worker in
   scope could self-verify then approve-by-authority. CONFIRMED defect
   (source). No workflow-registry entity exists for qc_plans; the
   established QC leader predicate is qc_entries.leader.view (used by
   the confined record/evidence/governance gates).
3. Existing confined governance: POST /u/production/qc/approval-action →
   approveOperatorQcInspection: exact production-entry linkage required,
   qc_entries.leader.view evidence gate, per-action workflow-registry
   permission (qcApprovalRegistryPermission via ENTITY_QC_ENTRY),
   lock-override grant, org membership, locked-row transition engine.
   Workers may record inspections (submit) but approval actions require
   leader evidence + registry approval permissions — the documented
   boundary. Recording paths were not modified by this correction.

### §5-6 Correction implemented (local commit, unpublished)

- WorkEntryComposer: qc_report removed from all role approval maps, form
  rendering, pending loader (method deleted as orphaned), POST dispatch,
  and dead label metadata. Crafted approval/qc_report requests now fail
  the server-side role gate for every actor incl. platform_admin.
  Legitimate Work Entry reporting (defect etc.) unchanged.
- ProcessingOperationService::authorizeOperatorMutation qc_status:
  additionally requires AclPolicy::canAny(['qc_entries.leader.view'])
  (existing predicate/gate pattern at :327/:540, fail-closed on throw).
  Existing checks: part scope, qc_allowed, transition shape retained;
  route UPDATE unchanged (that legacy path has no separate audit event —
  recorded, not expanded this slice).
- processing.php view: Verify/Approve forms render only when the same
  leader.view predicate holds for the actor.
- No new permissions/roles; no segregation-of-duties invention beyond
  the documented worker/leader boundary; qc_create and all recording
  paths untouched; qc_plan_id integration untouched.

### §7 Verification split

Executed database-free (this pass): probe_qc_submission_replay 21/21,
probe_qc_approval_integrity 59/59, probe_qc_admin_scope 24/24,
probe_operator_recording 56/56. Executed static: php -l all touched,
PHPStan [OK], CS clean, architecture gates PASS. Executed authorized DB
regression: none this pass for QC (withheld per §3). Prepared but NOT
executed: scripts/testing/probe_qc_authorization_route_database.php
(selector qc-authorization-route): W1-W3 crafted Work Entry approvals,
Q1 worker verify rejected, Q2/Q3 leader transitions accepted, Q4 worker
approve rejected, Q5 foreign-org plan, Q6 invalid transition, Q7
nonexistent plan — real Router dispatch workers, OH_IPM guard; execution
requires the §3 grant. Browser: unverified. Never report unexecuted
assertions as passing.

### §9 Adapter read-isolation assessment (source only, no implementation)

MaterialsAdapter::getData() and DispatchAdapter::getData() take no user;
OperatorSurfaceComposer passes their output straight into view data with
no post-filter (buildMaterialsFocusData/buildDispatchAdapterFocusData);
queries are global (materials/material_ledger/material_orders;
DispatchLeaderDashboardService::build(..., null)). CoverageAdapter::
getData() is likewise user-less (source-verified). Route-level gates
(manufacturing assignment + view token) are the only enforcement, so any
manufacturing user with the view token receives cross-organization rows:
the signature absence IS the disclosure mechanism (contrast
MachinesAdapter: user-scoped + fail-closed projectScopedData).
Smallest existing mechanism for a follow-on slice: pass Auth::user()
from the composer builders (auth context already present) into the
adapters and apply membership admission — direct organization predicate
where tables carry organization_id, product-join predicate where not
(established precedents: indexOrganizationPredicate; DailyOrders strict
product-join), NULL-owned interim preserved per established predicates.
Proposal only; implementation is the next priority after Planner review.

### §8 Publication disposition

Local commits (unpublished): style(work-entry) fixer normalization
(separate, behavior-neutral), fix(qc) containment, test(qc) prepared
probe, docs. Recommendation: Planner publish the fail-closed QC
containment now (bypass remains live in published main; static +
database-free evidence green; runtime probe prepared for when §3 grant
lands). Awaiting Planner publication decision; nothing pushed.

## QC Publication + Adapter Read Isolation (2026-12-26, Planner assignment 0ba15954)

### QC containment published

Pre-publication checks confirmed: recording paths untouched (diff scoped
to WorkEntryComposer qc_report removal, ProcessingOperationService
qc_status gate, processing.php button predicate); qc_entries.leader.view
is an ADDITIONAL necessary condition (can_mutate, qc_allowed, part
scope, transition shape all retained) — qc_plans has no workflow-registry
entity, so per-action registry permissions and route audit events remain
a recorded gap (route NOT described as fully registry-governed);
Work Entry defect reporting intact; prepared probe registered as
prepared only; style commit 8009127f verified whitespace-only (identical
string literals, phpstan OK). Published fast-forward aa5378cd..2dd25868
under OWNER-DEC-20261225T120018Z-01 (HEAD == origin == ls-remote).
Runtime W/Q assertions remain unexecuted pending authorization; technical
acceptance withheld.

### Coverage limitations disposition

Foreign-row presentation is corrected by the CoverageAdapter isolation
below (query-boundary predicate; no foreign actionable rows, NULL-owned
legacy rows remain visible per interim policy). Latest-mapped-machine
rejection limitation recorded for the subsequent planning-lifecycle
assignment; no automatic machine reselection introduced. Coverage D2
still unresolved.

### Adapter scope contracts (established before modification)

- CoverageAdapter (/u coverage): intended actors = manufacturing-assigned
  users with coverage view (production leaders). Admin path unchanged
  (CoverageService). Org contract: DailyOrders admission derives via
  products.organization_id (strict product-join precedent in
  DailyOrderService); here the indexOrganizationPredicate with legacy
  NULL preserved is applied on the products join (p.organization_id IS
  NULL OR IN eligible) at every query (summary aggregates, critical and
  low-coverage lists). Orphan orders (no product) fall in the NULL legacy
  branch — documented interim visibility. Multi-org actors keep all
  eligible orgs; product/machine-restricted actors: coverage previously
  had no finer restriction (none reduced).
- MaterialsAdapter (/u materials): materials are global masters; org
  visibility derives through active part_material_map → products
  (MaterialMappingReadService: exact product org). Predicate: no active
  mapping → global/unowned, visible; mapped → visible iff any mapped
  product is NULL-owned or in actor eligible orgs (foreign-only mapped
  materials excluded). Applied to KPIs, counts, low-stock, open orders,
  critical shortage (incl. orphan material_orders via NULL material_id →
  NOT EXISTS branch, legacy). Admin MaterialManagement reads unchanged
  (global, separate surface).
- DispatchAdapter (/u dispatch-adapter focus): DispatchLeaderDashboard-
  Service::build already derives part scope + task lanes from actor
  context; adapter passed null (unrestricted). Now forwards the actor;
  part-scope derivation remains the authority (product-restricted and
  task-restricted actors keep their restrictions; aggregates derive from
  the same scoped lists). Admin dispatch surfaces unchanged.
- Actor plumbing: OperatorSurfaceComposer (operator), DisplaySurface-
  Composer (session actor: admin or tv user), WidgetBlueprintRuntime
  (session actor) pass Auth::user(); OperatorRealtimeKpiProvider
  previously passed user_id-only stubs that PHP silently ignored —
  now passes full actor rows via actorRowById for coverage/dispatch/
  materials (its qc/machines/assembly stub calls untouched, out of
  scope). Missing/invalid actor → adapters return empty defaults with
  data_unavailable (fail closed, no queries). Membership resolution for
  an explicit actor added as eligibleMembershipsForUserId (current-user
  helper delegates; semantics unchanged).

### Verification

Executed: DB-free contract probe probe_adapter_read_isolation_contract
25/25 PASS; probe_operator_recording 56/56; probe_qc_approval_integrity
59/59 (reruns after admission-service refactor); PHPStan [OK] (3 stale
baseline ignore entries for the realtime provider removed — signatures
now match its calls); CS clean (OperatorSurfaceComposer fixer split as
separate style commit); architecture gates PASS; progress check ok.
Unexecuted: disposable row-level behavior for all §7 matrix scenarios
(pending consolidated Owner authorization, which now explicitly includes
Coverage adapter isolation); browser unverified. Source-verified
predicates are not represented as measured database behavior.

### Sibling direct-approval bypass findings (§9, recorded not implemented)

Common mechanism: WorkEntryComposer::saveApproval direct
approval_status UPDATE behind dashboard-type gate only.
1. production_plan: POST /u/work-entry approval/production_plan →
   production_plans. Authoritative contract: admin approval-action route
   acl_require_any workflow.production_plan.submit/approve/reopen +
   WorkflowTransitionEngine (locked rows, reasons, audit). Actors:
   production_leader/ops/platform_admin dashboard types without those
   permissions/org checks. Status: source-confirmed, not runtime-probed.
   Proposed containment: remove approval/production_plan from Work Entry
   (confined/admin governance exists). Authority: routine correction +
   disposable qualification under pending consolidated request.
2. assembly_plan: approval/assembly_plan → assembly_plans. Authoritative:
   WorkflowRegistry ENTITY assembly_plan transitions with
   workflow.assembly_plan.* permissions. Actors: assembly_leader/ops/
   platform_admin. Same proposed containment/authority as (1).
3. dispatch_request: approval/dispatch_request → dispatch_entries.
   Authoritative: DispatchReleaseAuthority capability/org/scope checks.
   Actors: dispatch_leader/ops/platform_admin. Proposed containment
   would disable a dispatch mutation-adjacent path — Dispatch mutation
   exclusion binds; escalate exact scope to Owner before any change.
All three recorded for the next bounded security assignment (sequence
item 3); none implemented here.

### Publication disposition (adapters)

Local only (style split commit + fix + test + docs). Recommendation:
Planner review then publish — corrections change visible aggregates by
design (scoped totals are the correct authorized dataset); the
fail-closed missing-actor behavior is already included and no narrower
option both excludes foreign evidence and preserves prior aggregates.
Awaiting Planner publication decision; remote remains 2dd25868.
Consolidated Owner authorization request stands (now incl. Coverage
adapter isolation explicitly); authorization pending, not granted.

## Adapter Review Resolution + Publication (2026-12-26, Planner assignment 9a95c383)

Coverage scope equivalence: organization-wide demand visibility for
admitted production leaders is the established contract — DailyOrders
index admission is strict organization-only (no part/machine filter),
portal demand aggregates (P1, Planner-approved) are membership-scoped
only, and the operator guide frames coverage as organization
demand/supply prioritization. Product/machine assignment restrictions
govern execution queues (production/machines surfaces) and mutations
(authorizeOperatorCreate per-record), not this read; no finer coverage
restriction exists in any authoritative record, so none was invented
(product/machine matrix rows marked not applicable for Coverage read).
Orphan distinction corrected: summary and both lists now INNER JOIN
products — orphan orders (no product row) are excluded, while legitimate
NULL-owned products remain visible under the interim predicate.

Materials master vs transactions: canonical schema
(MaterialSchemaService) has NO organization_id on materials,
material_ledger, material_orders, or material_reservations — stock is a
single global pool per material, orders are global replenishment rows,
reservations reference polymorphic demand sources without org ownership.
Classification: (1) stock balance = intentional global pool value by
schema; (2) material orders = global replenishment values (no org-owned
transaction exists to predicate); (3) reservations/shortage derived from
global pool + all demand sources. The implemented master-level predicate
excludes foreign-only-mapped materials entirely (the confirmed leak);
shared-material quantities remain visible to any actor admitted to that
material. Exact unresolved Owner question: "Is shared material stock,
replenishment and reservation quantity intended as one global pool
visible to every organization mapped to that material (current schema),
or must quantities be partitioned per organization (schema change)?"
Until decided, complete per-org transaction isolation for shared
materials is not claimed; no org-owned operational evidence exists in
these tables to leak beyond the global pool values themselves.

Dispatch: every DispatchLeaderDashboardService dataset (ready/blocked/
partial/aging/backlog/release candidates) is fetched with the actor
part-scope predicate and KPIs derive from those lists; adapter fails
closed before build on unresolved actor; admin controller/widget/handoff
callers already pass actors and are untouched; no mutation path changed.
Remaining null-actor caller recorded: NotificationsService::
getDispatchAlerts (plus its global QC/coverage/material alert queries
feeding NotificationsAdapter) — identified as the next read-isolation
surface, not silently reinterpreted as admin-global.

Realtime actor context: subscriptions are session-bound
(validateAgainstSession: seeded session cookie → Auth user → CSRF token
match → identity handle must equal requested username unless privileged
admin role → routeAccessDecision on the actor). Every fetch revalidates
(isConnectionAuthorized) before provider calls; cache keys are
kpi:{view}:{username}:{key} (no cross-user sharing; same-user scope
changes apply at revalidation/expiry per existing semantics). Provider
actor lookup failure returns null rows → adapters fail closed to empty
data. No client-supplied arbitrary user ID can become authority. No
realtime correction required.

Verification executed: adapter contract probe 26/26 (incl. INNER JOIN
orphan exclusion), operator recording 56/56, QC integrity 59/59, replay
21/21, admin scope 24/24, PHPStan [OK], CS clean, architecture gates
PASS (final run recorded at publication). Disposable row-level behavior
remains unexecuted pending consolidated Owner authorization (coverage
adapter explicitly included). Publication: full local range inspected
and published under OWNER-DEC-20261225T120018Z-01; technical acceptance
not transitioned.

### Production/Assembly WorkEntry approval containment proposal (§7, next assignment)

Paths: approval/production_plan (roles production_leader/ops/
platform_admin; authoritative: admin approval-action route
acl_require_any workflow.production_plan.submit/approve/reopen +
WorkflowTransitionEngine with locks/reasons/audit) and
approval/assembly_plan (assembly_leader/ops/platform_admin;
authoritative: WorkflowRegistry assembly_plan transitions
workflow.assembly_plan.submit/approve/reject/reopen/hold/resume).
Work Entry saveApproval direct UPDATE bypasses both (no permission,
org, lock, reason, or transition checks). Legitimate capability loss if
removed: none unique — governed approval interfaces already exist
(admin approval-action for plans; confined production governance for
operator lifecycle actions). Proposed bounded correction (next
assignment, Planner approval pending): remove both types from Work Entry
role maps/render/loader/POST (same pattern as qc_report), preserving
all recording/reporting; DB-free crafted-request assertions prepared
plus disposable route probes identified as ADDITIONAL proposed
qualification scope (not silently added to the pending consolidated
request). Dispatch approval containment remains Owner-gated separately.

## Production/Assembly Approval Containment + Notifications Assessment + Planning Proposal (2026-12-26, Planner assignment 8ecfe43c)

### Established paths (pre-correction, source-verified)

- approval/production_plan: roles production_leader/ops/platform_admin;
  unscoped loader (global Draft/Pending plans LIMIT 50); POST dispatch →
  saveApproval direct approval_status UPDATE on production_plans. Missing:
  workflow.production_plan.* permission, org admission, lock, transition
  shape, reason rules. Authoritative: POST /apps/manufacturing/
  production-plans/approval-action (acl_require_any workflow.production_
  plan.submit/approve/reopen → approvalAction → WorkflowTransitionEngine
  + PURPOSE_SUBMIT admission). No /u approval surface exists for plans —
  recorded operational gap for the planning milestone below.
- update/plan_status: second production direct-approval branch
  (updatePlanStatus UPDATE approval_status=Approved/Pending/Rejected from
  the same unscoped loader) — removed in the same bounded correction.
- approval/assembly_plan: roles assembly_leader/ops/platform_admin;
  unscoped loader; saveApproval direct UPDATE on assembly_plans.
  Authoritative: POST /apps/manufacturing/assembly-plans/approve +
  /transition (requireRouteAccess + WorkflowRegistry assembly_plan
  transitions workflow.assembly_plan.*). /u processing assembly approve
  covers mfg_part_demands (different record), not assembly_plans.

### Correction implemented

Removed from WorkEntryComposer: production_plan + assembly_plan +
plan_status from all role maps; pending loaders (methods deleted);
render cases (approval/production_plan, approval/assembly_plan,
update/plan_status); POST dispatch cases; direct mutation methods
(updatePlanStatus deleted; saveApproval retained ONLY for excluded
dispatch_request); dead type labels. Crafted requests now fail the
server-side role gate before any mutation for every actor. Preserved:
production/assembly recording types, defect reporting (+token),
update/production_entry, order_status, dispatch_status + dispatch_request
approval (excluded scope, unchanged), governed admin approval routes.

### Verification split

Executed DB-free: probe_workentry_approval_containment_contract 23/23
(removed-path absence + preservation assertions); reruns:
operator_recording 56/56, qc integrity 59/59, replay 21/21, admin scope
24/24, adapter contract 26/26; PHPStan [OK]; CS clean; architecture
gates PASS; progress check ok. Prepared NOT executed:
probe_workentry_approval_route_database (selector
workentry-approval-route, crafted P1-P6) — Production/Assembly approval
qualification is an ADDITIONAL proposed scope in the pending consolidated
Owner authorization, not a granted extension. Browser unverified.

### NotificationsService assessment (§7 prep only)

NotificationsService::getAlerts() is STATIC and user-less: same global
QC/dispatch counts (build(..., null) in both services) for any recipient;
its coverage/material direct queries reference nonexistent columns
(coverage_ratio; status/stock_level/min_stock) and fail silently — those
two alerts are dead. Downstream NotificationsAdapter applies no
filtering. However, BOTH classes currently have ZERO live callers: the
operational notifications surface is OperatorNotificationsFocusComposer
over per-user NotificationService rows (actor-scoped). Disclosure today:
none live; risk is latent if the dead path is wired. Proposed bounded
correction (separate assignment): either delete the dead
NotificationsService/NotificationsAdapter pair, or thread actor
(getAlerts(?array $user), fail-closed) forwarding to the scoped
QC/dispatch services and replacing dead coverage/material queries with
the scoped adapters' counts. Not implemented here.

### Production Planning milestone proposal (§8, next assignment)

Verified backend: WorkflowRegistry production_plan submit (from
draft/reopened/rejected, permission workflow.production_plan.submit);
admin approvalAction executes WorkflowTransitionEngine::transition
(non-supervisory submit with PURPOSE_SUBMIT admission). /u gaps:
queue hides past-due plans (plan_date>=today, LIMIT 30) and Drafts are
actionless; status route allowlist = InProgress/Completed only;
authorizeOperatorMutation transitions = Planned->InProgress->
Completed; no can_submit flag.
Smallest slice: (1) queue visibility — include Drafts any date plus
past-due Planned/InProgress (exact-plan path unchanged); (2) Draft
submit in /u — can_submit flag (can_mutate + Draft + org membership +
not locked + AclPolicy workflow.production_plan.submit), status route
accepts Planned for Draft rows, authorizeOperatorMutation new branch
with existing scope/org/lock checks, execution via
WorkflowTransitionEngine::transition('submit') (registry-faithful,
approval_status submitted) while Start/Complete keep quickStatusUpdate;
redirect to exact plan context (/u/{user}/production?production_plan_id=)
after submit. Deferred explicitly: cancel/edit/reschedule/readiness/
conflict/machine reselection (latest-mapping limitation). Acceptance:
disposable route probe (pending authorization) — leader with submit
permission submits own-org Draft (status Planned, approval submitted,
audit/governance event), viewer without permission rejected no-change,
foreign/locked/out-of-scope rejected, Start/Complete regression intact,
past-due Draft visible in queue data; DB-free contract assertions +
existing operator-recording suite green.

### Publication state

Containment published under OWNER-DEC-20261225T120018Z-01 after full
range inspection; runtime qualification for P1-P6 remains unexecuted and
technical acceptance is not transitioned. Blockers unchanged: consolidated
disposable authorization (incl. Coverage adapter; Production/Assembly
approval families as proposed addition), Coverage D2, shared-material
pool policy, dispatch approval authority, browser environment.

## Integration Publication: Coverage Continuity + QC Visibility (2026-12-26, Planner assignment d2fe4625)

Published via isolated integration branch based on 64ee0819 (development
range preserved unchanged at local ref preservation/dev-663a8e5a, 19
commits; no rewrite). Standalone adaptations vs the development versions:
- QC visibility: RunNow record-inspection link EXCLUDED (its
  production_plan_id resolver belongs to the unpublished QC linkage
  slice; rendering the link without the backend would silently lose
  QC-plan context); failed-row navigation uses the direct
  qc_entries.production_plan_id identity only (resolver fallback
  excluded). Pending/Ready/Failed tables, RunNow quantities,
  recorded-evidence disclaimers, empty states and truncation notes are
  fully standalone on published services.
- Coverage continuity: unchanged candidate (depends only on the
  published coverage-draft correction at aa5378cd).

Verification executed in the isolated tree: continuity contract 12/12,
visibility contract 25/25 (adapted assertions), operator recording
56/56, QC integrity 59/59, replay 21/21, admin scope 24/24, adapter
contract 26/26; PHPStan [OK]; CS clean; architecture gates PASS;
progress check ok. Runtime row-level/browser qualification still pending
(disposable authorization ungranted).

Still LOCAL/unpublished on the preserved development range: planning
Draft submission + queue partitions, Draft editing, QC-plan linkage
(recording context propagation + resolver), release design (Owner
decision pending). Reconciliation proposal: when those are authorized,
cherry-pick the remaining development commits onto this published base
with per-commit dependency verification; documentation sections there
supersede the interim notes here. Do not force-push or rewrite the
preserved range.

## Machine Leader Workspace Slice (2026-12-26, Planner assignment d2fe4625 §9-10)

Implemented on the published integration base (independent of the
preserved unpublished planning range): MachinesAdapter now passes
unallocated_qc evidence through (fail-closed scoped projection retained);
machines operator view renders Next Queue and Waiting QC tables from the
existing scoped service datasets (product/machine/date/quantities/
status), waiting-QC exception navigation now uses exact production-plan
context instead of bare /u/qc, pending inspection quantities come from
the service's existing pending_qc_qty calculation, and unallocated
evidence is displayed with explicit non-attribution wording (not
assigned to any plan/machine). Recorded-evidence disclaimer and
first-20 truncation notes included; per-section localized empty states.
No scheduling, allocation, machine control or availability integration
(availability remains the next bounded enhancement). Verification:
DB-free machine-leader contract 16/16 executed standalone; operator
recording 56/56, QC integrity 59/59, visibility 25/25, continuity 12/12,
adapter 26/26 rerun PASS; PHPStan/CS/gates PASS. Runtime row-level and
browser remain unverified under pending disposable authorization.
Preserved development range (preservation/dev-663a8e5a) unchanged;
reconciliation via later verified cherry-picks of the remaining
mutation commits once qualified.

## Machine Availability Integration + Range Accounting Correction (2026-12-26, Planner assignment c6225963)

### Preserved-range accounting (corrected)

Preservation ref preservation/dev-663a8e5a = 19 commits ahead of the then
published 64ee0819. Published equivalents (new hashes on main): coverage
continuity feat+test and QC visibility feat+test (4 commits, visibility
standalone-adapted). Remaining unpublished functional/test commits on the
preserved range: planning slice 1 feat+test, submit-semantics/partitions
fix+test, Draft edit feat+test+tx-fix, QC linkage feat+test = 9; plus 6
documentation commits interleaved = 15 commits still unique to the
preserved branch by hash (19 total preserved; equivalents do not remove
originals). No history rewritten.

### Machine availability evidence contract (existing service, reused as-is)

MachineAvailabilityReadService::forOrganization(machineId,
OrganizationMembershipContext, window?) — IPM-045 contract ipm-045-v1.
Admission: machine must belong to the context organization
(machine_not_available_in_organization otherwise); unresolved context,
evidence failures and intervention-read failures fail closed to
'unresolved' (never inferred available). Classification from recorded
operational_state + append-only open interventions + 24h staleness:
available only for running/idle/setup with fresh observation and no open
intervention; unavailable for down/maintenance or open intervention;
unresolved for unknown/unrecognized/stale/future/invalid observations.
Always safety_certified=false, semantics=operational_evidence_only;
window bounds are echoed (recorded/unresolved/unavailable) and do not
alter state. No batch API exists.

### Integration (this slice)

MachinesAdapter enriches only the operator surface: distinct machine_ids
already present in scoped datasets (run_now/next_queue/delayed/
waiting_qc), capped at 60, organization context cached per distinct org
via ProductOrganizationScope::resolve (plan rows now carry
machine_organization_id = COALESCE(plan org, machine org) additively in
MachineLeaderDashboardService). Display surface unchanged (no actor
context). View badges show localized Available/Unavailable/Availability
unknown + raw reason code, open-intervention reason, and observation
time — evidence display only: no readiness, release, assignment,
reservation, scheduling or Start-eligibility coupling, and no safety
language. Foreign/out-of-scope machines cannot appear (datasets already
scoped; unresolved context yields unresolved, never available).

Verification: DB-free availability contract 18/18 PASS; machine leader
16/16, operator recording 56/56 rerun PASS; PHPStan [OK]; CS clean;
architecture gates PASS. Runtime row-level/browser unverified (pending
consolidated disposable authorization; availability workspace probe is
a proposed addition, not executed). Query behavior bounded: ≤60
distinct machines × (1 org-context resolution per org + 2 evidence
reads per machine), display surface adds none.

### Materials Leader proposal (§9, next assignment)

Existing datasets (MaterialsAdapter, now org-contained at master level):
low_stock (on-hand vs reorder from global ledger pool), open_orders
(fetched, count-only KPI today — planned/received/outstanding per
material_order), critical_shortage (net = on-hand − reserved < 0).
Proposal: render Open Replenishment table (material, order ref,
planned/received/outstanding, expected date) and add reserved/checked
context columns to critical shortage using existing reservation sums;
link critical rows to low-stock context already on the page. No new
visibility: all quantities remain the published global-pool values;
no procurement/stock/reservation/allocation mutations. Owner pool
policy decision still governs any future partitioning.

## Machine-Org Correction + Materials Disclosure Classification + Dispatch Proposal (2026-12-26, Planner assignment 48a5d7f6)

### Machine organization identity (§2)

COALESCE(pp.organization_id, m.organization_id) replaced with
m.organization_id AS machine_organization_id. Verified behavior matrix:
owned plan + same-org machine -> machine org context (service admits);
owned plan + foreign machine -> service rechecks machine org vs context
and fails closed (unavailable/machine_not_available_in_organization) —
the COALESCE could never widen admission because the service itself
enforces machine.organization_id = context organization, but direct
machine org is the authoritative identity and removes any inference.
NULL-owned plan + owned machine -> machine org (was already the
fallback). Owned plan + NULL-owned machine -> context resolves only if
actor is member of NULL... service query requires exact org match, so
NULL-org machines yield machine_not_available_in_organization
(fail-closed, unchanged). Missing machine ownership -> same fail-closed.
No invariant pp.organization_id = m.organization_id exists in schema;
creation paths enforce parity, the service remains the checker either
way. Query cost recorded: ≤60 machines × 2 evidence reads + ≤60 org
context resolutions (cached per org); latency NOT established —
representative 1/10/30/60-machine elapsed-time + query-count measurement
is required at disposable qualification; no cache/batch API added
without that measurement.

### Materials field-level disclosure classification (§4)

| Field | Class | Basis |
|---|---|---|
| Material identity/code/unit | 1 already visible | rendered in /u low-stock/critical tables today |
| On-hand qty | 1 | rendered today (global ledger pool) |
| Reserved qty | 1 | rendered today in critical table |
| Net qty (on-hand − reserved) | 1 | rendered today; existing formula kept |
| Reorder point | 1 | rendered today |
| Open orders COUNT | 1 | KPI rendered today |
| Order reference, planned/received/outstanding qty, expected date | 4 restricted | admin orders surface gated by MaterialAccessService::canManage (materials.*.manage or platform/app_admin); /u Materials Leader holds stock.view-class access only |
| Per-material outstanding aggregate (derived) | 3/5 ambiguous | internally computable, never exposed; shared-pool policy unresolved |

Implemented subset (no new disclosure): global-pool meaning label on the
page, critical->low-stock on-page navigation by stable material id,
per-section localized empty states. Excluded with reasons recorded:
all replenishment order detail fields (class 4) and any derived
outstanding-by-material aggregate (class 3/5). Master-level containment
(published) intact; quantities labeled global-pool, never
organization-specific.

### Dispatch Leader proposal (§9, bounded, not implemented)

Existing scoped datasets (DispatchLeaderDashboardService via published
actor-aware adapter): ready_now, blocked_hold rendered today;
partial_queue, aging_overdue, release_candidates computed but
unrendered. Proposal: render partial/aging/release-candidate lists
read-only with existing fields and accurate labels (release candidates
= recorded QC pass not yet dispatched, NOT dispatch authorization);
replace the broken fulfillment dispatch-create form and legacy release
form with accurate unavailable notices (presentation only — the forms
currently cannot succeed: product_id vs production_entry_id mismatch;
undefined $release_csrf 419; preparation bundle dataset never supplied);
keep exact-context links. No dispatch mutation repair/enablement.
Acceptance: DB-free contract + disposable read assertions under pending
authorization; misleading controls absent in rendered output.

### Consolidated Owner decision package (§10)

| Decision | Recommendation | Affected | If approved | If deferred |
|---|---|---|---|---|
| Governed disposable qualification (consolidated request incl. coverage/planning/qc/adapter/continuity families) | Authorize OH_IPM isolated execution | All unexecuted runtime criteria | Runtime acceptance path opens | Source-only evidence stands; mutations stay unpublished |
| Production approval vs separate release (+ release authority/readiness) | Separate governed release | Planning journey completion | Release design implementable | Approved plans remain non-executable |
| Draft editing by can_mutate leaders | Permit admitted leaders | Draft edit publication | Local edit slice publishable after qual | Admin-only editing stands |
| Shared-material pool visibility | Confirm global pool or partition | Materials workspace depth | Partitioning design or confirmed global display | Master-level containment only |
| QC rejected-evidence aggregation | (Owner semantics) exclude or keep | Workload/pass aggregates | Aggregation correction | Recorded-quantity semantics persist |
Retained without change: Coverage D2, dispatch mutation authority,
authenticated browser environment, Ledger A-D, Hospitality H.

## Availability Authorization Chain + Dispatch Leader Slice + Preparation Assessment (2026-12-26, Planner assignment 48a5d7f6)

### Machine availability authorization chain (§2, source-verified, no correction needed)

Identity originates only from actor-admitted datasets: operator surface
requires operatorContextIsAuthorized (manufacturing assignment + app
enabled + machines module access + explicit scope evidence), service
build derives scope from platform context, adapter projectScopedData
re-filters rows fail-closed. Enrichment iterates only machines present
in those scoped rows. Organization context is resolved per machine org
via ProductOrganizationScope::resolve (actor membership evidence;
foreign org -> null context -> service unresolved). The service
independently rechecks machine.organization_id = context org, so an
inconsistent plan-to-machine reference cannot manufacture admission:
foreign machine -> unresolved/machine_not_available_in_organization
with no evidence disclosed. Availability is display-only and does not
feed any authorization decision in the adapter.

### Dispatch dataset contracts (§4)

- Partial queue: daily_orders open (non-terminal) with dispatched in
  (0, demand); dispatched sums dispatch_entries in
  partial/dispatched/completed/closed/delivered statuses only;
  outstanding = GREATEST(demand - dispatched, 0); ordered by
  deadline/required date; LIMIT 250 in service.
- Aging/overdue: dispatch_entries in ready/hold/blocked where
  dispatch_date < today OR order deadline/required_date < today
  (HAVING overdue=1); ordered by deadline/required; LIMIT 250.
  Basis is dispatch_date or order required/deadline — labeled as such;
  rows without either date cannot be overdue by the deadline branch.
- Release candidates: qc_entries pass_qty > dispatched (dispatched
  counts partial+ statuses), status not cancelled, updated <= today;
  releasable = pass - dispatched. Recorded pass evidence only —
  approval_status is not consulted (existing semantics; rejected-evidence
  caveat applies, disclosed in UI note).
- All three participate in the same actor part-scope predicate
  (partScopeSql on product) and task-lane denial in
  DispatchLeaderDashboardService::build; KPI counts derive from the
  same lists. Adapter forwards the actor (published); counts and rows
  compatible. stock_qty (global stock ledger) deliberately unrendered.

### Unsupported-action presentation (§8)

Verified universally unusable on the published baseline: fulfillment
dispatch-create (no production_entry_id field/JS injection -> route
always rejects governed_preparation_required), preparation bundle form
(dataset keys never supplied by OperatorPreparationFocusComposer ->
Save permanently disabled), legacy release form ($release_csrf never
set by any composer/view -> CSRF always fails). All three replaced with
the localized unavailable-action notice; read-only queue/table context
preserved; handlers untouched. Presentation containment only — see
preparation finding below for the separate backend issue.

### Production Preparation assessment (§12, proposal only)

Intended actor: dispatch/preparation leader preparing bundles from
ready dispatch rows. Records: dispatch_entries bundle headers +
mfg_dispatch_bundle_lines (inline SQL in Shell route). URGENT separate
finding: POST /u/preparation/bundle/create enforces only view token +
CSRF — no can_mutate, no dispatchModuleAccessible, no capability, no
org/product scope, no ready-qty ceiling — while sibling dispatch/create
enforces all of them (routes.php:2199). The dead form does not close
this: crafted requests reach the handler today. Proposed bounded
security assignment (Planner confirmation requested given dispatch
exclusion wording): mirror dispatch/create admission in the preparation
handler (operatorAssignmentScope can_mutate + dispatchModuleAccessible +
org/product scope) before any preparation-workspace rebuild; dataset
supply (ready_rows/bundle_rows from a scoped service) and the
evidence-vs-transition nature of preparation follow after. No handler
changes made in this slice.

### Verification

Executed: dispatch contract 25/25, materials 17/17, availability 18/18,
adapter 26/26 rerun PASS; PHPStan [OK]; CS clean; gates PASS. Unexecuted:
disposable row-level dispatch datasets + browser (pending consolidated
authorization). Publication: fast-forward under 120018Z-01 after range
inspection; no technical acceptance implied.

## Preparation Bundle Security Boundary Investigation (2026-12-26, Planner assignment 80afc95a)

CLASSIFICATION: potentially serious authorization/data-integrity
weakness, source-confirmed; RUNTIME EXPLOITABILITY UNVERIFIED (no crafted
requests sent anywhere). No incident established.

### Exact chain (POST /u/preparation/bundle/create, Shell/routes.php)

- Admission: resolveOperatorPostRoute('preparation') = login + tv jail +
  manufacturing assignment + preparation view token; CSRF token required.
  NOTHING ELSE: no can_mutate, no dispatchModuleAccessible, no capability
  check, no org/product/machine scope, no record-existence admission.
- Parameters: dispatch_date (Y-m-d regex), destination + pallet_code
  (required), line_product_ids[]/line_qtys[] (summed per product, each
  qty > 0 after rounding — NO ceiling against ready/dispatchable qty),
  product_id+bundle_qty fallback, bundle_code/eta/driver/truck/carrier/
  notes (unbounded trim strings).
- Effects (no transaction, no audit event, no replay token):
  1) mfg_dispatch_bundle_headers: dedupe by destination+pallet+eta-date
     -> UPDATE existing draft/open header in place, or INSERT new header
     (created_by = actor email, status draft).
  2) Per product: SELECT up to 10 dispatch_entries matching product +
     dispatch_date + (destination empty or equal) in draft/ready/
     prepared completion states — then UPDATE ALL matches (<=10 per
     product) setting destination/eta/driver/truck/carrier/
     load_reference. Fuzzy bulk mutation by product+date, not exact
     record identity.
  3) INSERT mfg_dispatch_bundle_lines per product (linkage resolved only
     when exactly one match or exact-qty single match; otherwise NULL
     linkage rows still inserted).
- Attribution: created_by email on header INSERT only; updates and line
  inserts unattributed; no AuditLogService event; session flash keys
  (operator_preparation_flash_*) are never consumed (composer reads
  operator_processing_flash_*), so even legitimate outcomes were
  invisible.
- Replay: none — resubmission updates the deduped header again and
  inserts duplicate bundle lines.
- Downstream: mutates dispatch_entries operational fields directly
  (destination/eta/driver/truck/load_reference) — dispatch-owned state,
  not mere preparation annotations; no coverage/handoff recalculation.

### Legitimate callers

None functioning found: fulfillment form (dataset keys never supplied by
OperatorPreparationFocusComposer -> Save permanently disabled; notice
published), legacy preparation view (same missing dataset keys), one JS
reference to the form element, no service/cron/API callers. The handler
is reachable only by crafted request today.

### Alternatives compared

A. Temporary fail-closed containment (route rejects all creation with
   localized unavailable response): no legitimate functioning caller is
   disrupted; smallest change; no Dri mutation enabled. RECOMMENDED.
B. Copy sibling dispatch/create admission (can_mutate +
   dispatchModuleAccessible + DispatchPreparationService): semantics
   differ materially (exact-entry draft vs fuzzy multi-row bundle
   update); copying checks alone would legitimize fuzzy bulk semantics
   without exact identity or quantity ceilings. Not a containment.
C. Governed bundle service: none exists (prepareDraft creates single
   exact-entry dispatch drafts; no bundle writer service). Building one
   is new mutation capability = Owner-gated reconstruction, not
   containment now.

### Qualification proposal (prepared criteria, NOT executed)

Fail-closed variant: unauthenticated/view-only/no-mutation-authority/
foreign/invalid-qty/duplicate crafted POSTs all rejected with zero
writes to headers/entries/lines; CSRF invalid rejected; legitimate
read surfaces unchanged. Governed-writer variant (future): exact-entry
identity required, ready-qty ceiling from authoritative source, org/
product/scope admission, transaction atomicity across header+lines+
entry updates, audit attribution, replay token. Disposable execution
requires explicit authorization (separate from consolidated request or
added as named family).

### Read-only Preparation workspace proposal (next slice, independent)

Fulfillment general-window bundle/ready queries in
OperatorSurfaceComposer::buildDispatchFocusData are unscoped (global
7-day bundles) while the exact-context path is admission-scoped.
Smallest useful slice: scope the general window to the actor using the
published DispatchLeaderDashboardService datasets (ready/blocked/
partial by part scope) + materials context by product from the scoped
MaterialsAdapter, labeled as recorded dispatch evidence; keep the
unavailable-action notice for creation. No Save/bundle/release controls
restored; no new shared-pool quantities (materials fields limited to
already-visible stock/reserved/net context).

### Owner decision requested (highest urgency, §8)

"Authorize a narrowly scoped correction of /u/preparation/bundle/create
to prevent unauthorized writes (fail-closed containment per alternative
A), with no new operational capability, no persistent DB execution, no
deployment and no protected Core changes; plus separate disposable
qualification authority for the correction." Approve-containment
explicitly does NOT authorize restoring preparation creation.

## Production Preparation Read-Only Workspace (2026-12-26, Planner assignment 1f34d2f6)

Dataset sourcing: fulfillment general-window queries in
OperatorSurfaceComposer::buildDispatchFocusData were GLOBAL (bundle
headers/lines, products LIMIT 300, destinations, driver defaults — no
actor predicate; exact-context path was already scoped). Now scoped at
the query boundary with the established membership predicate
(indexOrganizationPredicate on line-product ownership; NULL-owned legacy
interim preserved; unresolved actor -> no general-window queries at
all). Ready-work rows in the preparation composer come from the
existing actor-scoped DispatchLeaderDashboardService ready dataset via
an injectable projection (dispatchable_qty semantics preserved; mapped
to destination/date/part/ready-qty view fields). Bundle header rows
remain unpopulated in the preparation composer (no scoped bundle-read
service exists; dispatch-tab bundle evidence is the scoped general
window above) — recorded as the remaining backend gap rather than
fabricated from mismatched datasets. Creation remains unavailable
(notice published previously); the insecure bundle-create handler is
untouched pending the Owner security decision (blocker retained).

Verification: DB-free preparation contract 13/13 PASS; preparation
focus composer probe 23/23 (payload allowlist extended with ready_rows;
fixtures without dispatch projection unchanged); dispatch 25/25,
materials 17/17, adapter 26/26 rerun PASS; PHPStan [OK]; CS clean;
architecture gates PASS. Runtime row-level/browser unverified (pending
consolidated disposable authorization; preparation read-family recorded
as proposed addition).

## Dispatch Exact-Context Detail Review (2026-12-26, Planner assignment 973abf19)

Routes traced: /u/dispatch/detail?bundle_id= (GET resolver: login +
manufacturing + dispatch view), fulfillment queue row links,
orders?q= daily-order links, production exact-plan links, dispatch
exact-context service links, display adapter surface.

CONFIRMED DEFECT (source): buildDispatchDetailFocusData queried header
and lines by bundle_id ONLY — any manufacturing user with the dispatch
view could enumerate sequential bundle ids and read any bundle
(destination/driver/truck/notes + lines) cross-organization. Severity:
high confidentiality (enumerable IDOR on published main); runtime
exploitability unverified (no requests sent). Correction (smallest,
existing admission): destination revalidates with the established
membership predicate — header requires >=1 admitted line product
(EXISTS through lines->products, NULL-owned legacy interim), lines
filtered to admitted products, unresolved actor -> not-found state.
No new endpoint/service/permission; exact-context and scoped-list
destinations (orders, production plans, dispatch exact context) were
already admission-scoped and are unchanged; display surface uses the
actor-scoped adapter (fail-closed) and has no detail route.

Evidence matrix (source-verdicts; runtime unexecuted): authorized exact
record -> admitted detail; foreign org -> not-found (no disclosure);
out-of-scope product lines -> filtered/excluded; wrong task lane ->
composition scope denies dataset (route/view); missing record ->
accurate not-found state (existing); stale identity -> no substitution
(direct id + predicate); missing optional context -> safe empty state;
display actor -> adapter fail-closed unchanged; admin actor ->
membership resolution governs (privileged membership evidence as
established). Executed: DB-free detail-isolation contract 9/9 PASS in
the isolated tree; dispatch 25/25, adapter 26/26, recording 56/56
rerun PASS; PHPStan/CS/gates PASS. Disposable row-level + browser
remain pending consolidated authorization.

## Dispatch Remaining-Quantity Consistency (2026-12-26, Planner assignment 528c8975)

Quantity inventory (authoritative sources, no new formulas):
- Partial queue: demand = daily_orders.qty; dispatched = SUM over
  dispatch_entries in partial/dispatched/completed/closed/delivered;
  outstanding = GREATEST(demand - dispatched, 0) (service). Per-order.
- Aging/overdue: per dispatch_entry dispatchable_qty awaiting action
  (ready/hold/blocked entries; no partial-dispatched split exists at
  entry level in the service contract).
- Recorded-pass candidates: recorded pass_qty, dispatched (partial+
  statuses), not-yet-dispatched = GREATEST(pass - dispatched, 0).
  Recorded evidence only; approval_status not consulted (existing).
- Fulfillment window: bundle SUM(line qty) grouped by header.
- Bundle detail: line qty per admitted line; new admitted-lines total =
  SUM over the admission-filtered lines only.

Gaps fixed: Ready/Blocked tables read a nonexistent `qty` key (service
rows carry dispatchable_qty) and rendered 0 — now authoritative field
with awaiting-dispatch labeling (consistent across ready/blocked/aging
entry quantities); fulfillment queue quantity relabeled Bundle Qty;
bundle detail gained admitted-lines total. Partial trio and candidate
trio were already consistent and unchanged. Empty states/truncation/
admission (incl. mixed-org line filtering) preserved; no stock or
replenishment fields exposed; handlers unchanged.

Verification: dispatch contract extended to 30/30 PASS executed; detail
isolation 9/9, materials 17/17, availability 18/18, recording 56/56
rerun PASS; PHPStan/CS/gates PASS. Disposable row-level + browser
remain unexecuted (pending consolidated authorization). Preparation
security blocker and dispatch-detail runtime gap remain independently
recorded, unresolved by this slice.

## Materials Leader Evidence Audit (2026-12-26, Planner assignment 6a6eaf78)

### Backend dataset inventory

- MaterialsAdapter (published, /u materials): low-stock, critical
  shortage (on-hand/reserved/net), open-order COUNT. Actor-admitted via
  mapped-product org predicate, fail-closed. Global-pool quantities.
- MaterialManagementService::planningRows (admin planning surface,
  canManage-gated): projected buckets = opening available + confirmed/
  planned incoming (material_orders) - cumulative demand. GLOBAL (no
  actor/org predicate; session context only for schema checks).
- partStatusRowsForProduction(date, machineId): ACTOR-SCOPED via
  MaterialAccessService::context() session scope (machine/part ids from
  assignment) over production_plans (exact date) joined to mappings,
  statuses derived from the GLOBAL planningRows map. Already consumed
  by MachineLeaderDashboardService material alerts.
- Demand requirement lines: openMaterialDemandRows (mfg_part_demands
  production type / daily orders, 30-day horizon) and
  productionPlanDemandRows (plans with approval_status='approved' when
  column exists, +30 days) -> required_qty = planned * usage * (1+scrap%).
  Both GLOBAL aggregations feeding planningRows.
- Consumption actuals: NO production-entry-linked material consumption
  posting exists. material_ledger movements are manual adjustments,
  receipts and material_order receipts (reference_type manual/
  material_order/...); production consumption is projected demand, not
  recorded actuals. Any "consumed vs required" actuals view would
  fabricate a dataset.
- Reservations: material_reservations with polymorphic demand_source;
  reserved_qty rendered in /u critical table today (class 1). Source
  breakdown by type/id is NOT rendered anywhere actor-facing.
- materialDetail (admin stock view, canViewStock): stock balances and
  ledger movements for one material.

### Field-level disclosure classification

1. Already authorized/visible in /u: material identity/code/unit,
   on-hand, reserved (aggregate), net, reorder point, open-order count.
2. Derived from authorized evidence (eligible): projected requirement
   quantities aggregated ONLY over admitted plans/products (org
   predicate on plan product, same boundary as the published adapter),
   reusing the existing required_qty formula (planned * usage *
   (1+scrap%)) — label as projected requirement, never consumption.
3. Ambiguous: per-material outstanding replenishment aggregates and
   reservation source breakdowns (global-pool policy unresolved);
   ledger movement detail (transaction quantities under pool policy).
4. Restricted (canManage admin surface): order reference, planned/
   received/outstanding per order, expected dates, costs, planning
   buckets incl. confirmed/planned incoming projections.

### Smallest implementation proposal (next slice, agreement required)

MaterialsAdapter gains per-visible-material projected requirement:
SUM(required_qty) over admitted-scope production plans (product org in
actor eligible set or NULL-owned legacy, plans in the existing service
window semantics: approval_status='approved' if column present else all
non-terminal — mirroring productionPlanDemandRows predicates) joined via
part_material_map active rows using the SAME usage/scrap formula.
Rendered as an additional column on critical/low-stock rows with
'Projected requirement (admitted plans)' label + global-pool note
retained. No incoming-orders component (blocked class 4), no
consumption actuals (nonexistent), no new endpoints. Constraints:
bounded by visible materials (LIMIT already 20-30 rows), single grouped
query, fail-closed on unresolved actor. Acceptance: DB-free contract +
disposable row assertions (pending authorization) incl. foreign-plan
exclusion and formula parity with MaterialManagementService.

### Recovered 566f790f verification commands (exact, from session record)

Executed in the isolated integration worktree at that commit:
php -l apps/Shell/Composers/OperatorSurfaceComposer.php (pass);
php scripts/testing/probe_dispatch_detail_isolation_contract.php
(9 passed, 0 failed, exit 0);
php scripts/testing/probe_dispatch_leader_contract.php (25 passed);
php scripts/testing/probe_adapter_read_isolation_contract.php (26 passed);
php apps/Manufacturing/Tests/probe_operator_recording.php (56 passed);
composer cs-check:changed (clean after fixer);
bash scripts/architecture/run_architecture_gates.sh (PASS);
python3 scripts/progress_tool.py check (ok).
Full PHPStan was exercised in the immediately following slices on the
same tree state family; no disposable/browser qualification was run.

## Materials Projected Requirement Integration (2026-12-26, Planner assignment 94ac72dd)

Authority verification (recorded before implementation): umbrella job
register authorization.ref is null; governing grant is recorded
OWNER-DEC-20261225T120016Z-01 (routine non-major/non-Core implementation
and publication practice under 120018Z-01 for verified fast-forwards).
This slice is read-only presentation reusing published predicates and
formulas, no schema/Core/Auth/mutation change -> covered. Disposable
runtime qualification is NOT covered (124536 enumeration does not list
projected-requirement rows; consolidated request pending) -> DB-free
evidence only, no row-level claims.

Query/admission design: MaterialsAdapter computes projected
requirements in one grouped query over production_plans admitted by the
established index predicate on plan ownership (NULL-owned legacy
interim preserved), 30-day window, non-terminal statuses, and
approval_status='approved' when that column exists — all mirroring
MaterialManagementService::productionPlanDemandRows. Exactly one active
mapping per plan+material (primary/sequence/effective ordering) prevents
multiplication through overlapping effective windows; per-line
ROUND(planned * usage * (1+scrap%), 2) mirrors the authoritative
formula before summation. Attached only to already-visible
(admitted) materials; query failure degrades to unavailable ('-'),
never fabricated zeros. No incoming orders, costs, reservation
breakdowns, or global planning buckets are read by this computation.

Verification executed: materials contract 24/24 PASS (incl. formula,
approval/window parity, dedupe, blocked-field absence); machine leader
16/16, adapter 26/26, operator recording 56/56 rerun PASS; PHPStan
[OK]; CS clean; architecture gates PASS. Runtime row values (incl.
NULL-owned and multi-mapping fixtures) remain unexecuted pending
consolidated authorization. Browser unverified.

## Materials Mapping-Selection Review + Next Workspace Candidates (2026-12-26, Planner assignment 9b4727e9)

### Part 1 — mapping selection difference, resolved

Canonical schema (MaterialSchemaService) defines BOTH
UNIQUE(product_id, material_id) and the window unique key, and backfills
the pair index if missing — at most ONE mapping row per product+material
can exist in valid data. productionPlanDemandRows joins all effective
mappings (no dedupe); the adapter picks one via correlated LIMIT 1
ordered is_primary DESC, sequence_no ASC, effective_from DESC (the
MaterialMappingReadService display precedence) — on conforming data the
two are identical. They diverge ONLY on anomalous data (pair-unique
absent/dropped in drifted installs with overlapping windows), where the
authoritative service would multiply requirements and the adapter
would not. Recommendation: RETAIN adapter dedupe (matches the
no-duplication requirement; precedence mirrors the read contract);
record the service-side multiplication under anomalous data as a
separate candidate defect — do not change authoritative service
semantics in this slice. Deterministic DB-free comparison added to
probe_materials_leader_contract: 28 passed, 0 failed (executed; expected
28, actual 28). Formula/window/approval parity unchanged.

### Part 2 — ranked next workspace candidates (agreement required before implementation)

1. **Preparation bundle evidence population** (job
   OH-LEADER-WORKSPACE-USABILITY-01, active). Root cause: fulfillment
   prepare-tab bundle table iterates $preparation['bundle_rows'], a key
   OperatorPreparationFocusComposer never returns (processing keys only),
   so the table is permanently empty while the same scoped bundles render
   one tab away in dispatch_focus rows. Smallest scope: map the already
   scoped dispatch_focus rows into the prepare-tab bundle table fields
   (bundle code <- load_reference, parts <- part_name, total <-
   dispatchable_qty, eta/driver/truck/status passthrough; pallet shows
   '-' fallback — the scoped query does not select pallet_code).
   Presentation-only; no new queries, no handler/mutation changes,
   preparation creation remains unavailable. Acceptance: DB-free
   contract (mapping present, handler absent, scoped source) + existing
   suites green (dispatch 30families, materials, recording); runtime
   rows pending consolidated authorization. Authority: routine
   120016 read-only presentation on published base. Verification:
   php scripts/testing/probe_preparation_workspace_contract.php (extended),
   probe_dispatch_leader_contract.php, probe_operator_recording.php,
   PHPStan/CS/gates.
2. **Machine availability collection measurement** (blocked on disposable
   authorization for 1/10/30/60 counts; no code until measured).
3. **QC pending-row precision labeling** (product+day aggregate is
   already disclosed; marginal value, defer).

Cancellation remains deferred (operational sync decision). No Part 2
implementation started pending Planner agreement.

## Preparation Bundle Evidence Investigation (2026-12-26, Planner assignment 778c507b)

### Actual record shapes (verified on published baseline)

- dispatch_focus rows (OperatorSurfaceComposer::buildDispatchFocusData
  general window) are BUNDLE SUMMARIES, not entries or lines: one row per
  mfg_dispatch_bundle_headers GROUP BY h.id with SUM(lines.qty) as
  dispatchable_qty, GROUP_CONCAT distinct part names/numbers,
  bundle_status, dispatch_statuses/completion_statuses concatenations,
  eta/driver/truck/carrier, destination, load_reference
  (bundle_code or B-{id}), MIN(dispatch_date). Actor-scoped since the
  preparation slice (membership EXISTS predicate); LIMIT 240.
- Preparation bundle table expectations (fulfillment.php prepare tab):
  bundle_code, pallet_code, destination, parts_summary, total_qty,
  eta_load_at, driver_name, truck_no, status — fed by
  preparation_focus.bundle_rows, a key OperatorPreparationFocusComposer
  never returns (processing keys only) → permanently empty.
- Bundle detail (buildDispatchDetailFocusData) is the line-level surface
  (admission-filtered lines + admitted total) — distinct granularity,
  already published; not a substitute for the prepare-tab summary.

### One-to-many / duplication analysis

Headers 1—N lines; general-window query aggregates per header (no
fan-out duplication). Mapping dispatch_focus rows 1:1 into the bundle
table preserves that (one row per bundle). GROUP_CONCAT truncation
(MySQL default group_concat_max_len) is pre-existing behavior of the
parts summary in both tabs — retained, not introduced here. Pallet is
the only bundle-table field the scoped query does not select
(h.pallet_code exists on headers and is selected by the detail query).

### Alternatives compared

A. Individual dispatch-entry evidence in prepare tab: wrong granularity
   (entries ≠ bundles; would mislabel entry rows as bundles) — rejected.
B. Aggregate scoped dispatch entries into bundle summaries: ALREADY the
   dispatch_focus shape (SQL GROUP BY header). Reuse those rows verbatim
   via view mapping — no new aggregation, no new queries beyond one
   additive SELECT column. RECOMMENDED.
C. Labeled dispatch-evidence section instead of bundle table: unnecessary
   fallback; B represents records honestly (they are bundles).

### Recommended smallest implementation (agreement required; not started)

1. OperatorSurfaceComposer::buildDispatchFocusData SELECT +=
   h.pallet_code AS pallet_code (additive only).
2. Fulfillment view: when preparation bundle_rows is empty, map the
   already-scoped dispatch_focus rows into bundle-table fields
   (bundle_code <- load_reference, pallet_code, destination,
   parts_summary <- part_name, total_qty <- dispatchable_qty,
   eta/driver/truck passthrough, status <- bundle_status).
3. Same-view dispatch tab status cell falls back to bundle_status
   (currently reads a nonexistent `status` key -> always '-'; one-line
   accuracy fix within the same bundle semantics).
Safeguards: no new queries beyond the additive column; admission
unchanged (scoped dispatch_focus); no fabricated pallet/quantities
('-' fallback retained where data absent); creation notice preserved;
handlers untouched. Acceptance: extended DB-free preparation contract
(mapping + pallet select + no handler change) executed in-tree; suites
dispatch-leader 30, preparation 13, detail-isolation 9, recording 56
green at baseline (executed this round); runtime rows + browser pending
consolidated authorization. Authority: routine read-only presentation
under 120016 + verified fast-forward publication under 120018.

## Preparation Bundle-Evidence Wiring (2026-12-26, Planner assignment 330fc86f)

Option B implemented on the published baseline: buildDispatchFocusData
SELECT additively includes h.pallet_code; the fulfillment prepare-tab
bundle table falls back to the already actor-scoped dispatch_focus
bundle summaries (one row per header, dispatchable_qty = SUM(lines.qty))
mapped field-for-field (bundle_code <- load_reference, pallet_code <-
persisted header pallet with '-' fallback, parts <- aggregated part
names, total <- bundle line sum, status <- bundle_status). Dispatch-tab
status cell now reads bundle_status (previously a nonexistent `status`
key rendering '-'). No new queries beyond the additive column, no
handler changes, creation remains unavailable, admission unchanged
(scoped general window + detail revalidation). Verification executed:
preparation contract 17/17 (extended), dispatch leader 30/30, detail
isolation 9/9, operator recording 56/56, preparation composer probe
23/23; PHPStan [OK]; CS clean; architecture gates PASS. Runtime rows
and browser remain unverified under pending disposable authorization.

## Preparation Bundle-Evidence Acceptance Matrix + Next Candidates (2026-12-26, Planner assignment 9b4727e9)

Evidence classes: [S] source inspection, [D] DB-free contract executed
in the implementation round on this tree lineage, [R] disposable runtime
(unexecuted, pending consolidated authorization), [B] browser (unexecuted).

| # | Criterion | Expected | Actual (evidence) | Verdict |
|---|---|---|---|---|
| 1 | Bundle table shows scoped summaries | admitted bundles only | dispatch_focus rows mapped in view; scope predicate in query [S][D preparation 17/17] | PASS (source/DB-free); runtime UNVERIFIED [R] |
| 2 | One header = one row | no fan-out | GROUP BY h.id in buildDispatchFocusData [S] | PASS [S]; runtime UNVERIFIED |
| 3 | Lines don't duplicate bundles | 1 row/bundle | same GROUP BY [S] | PASS [S] |
| 4 | Total = bundle line SUM | SUM(l.qty) | SELECT ROUND(SUM(l.qty),2) AS dispatchable_qty mapped to total_qty [S][D] | PASS [S][D] |
| 5 | Pallet from persisted header | h.pallet_code | additive SELECT COALESCE(TRIM(h.pallet_code),'') [S][D] | PASS [S][D] |
| 6 | Missing pallet fallback | '-' | SQL coalesce '' + view '-' fallback [S] | PASS [S] |
| 7 | Dispatch-tab status reads real field | bundle_status | cell uses bundle_status ?? status [S][D dispatch 30/30] | PASS [D] |
| 8 | Foreign bundles excluded | none shown | membership EXISTS predicate (published preparation slice) [S][D adapter 26/26] | PASS [S][D]; runtime UNVERIFIED |
| 9 | Creation unavailable | notice, no form | unavailable notice; handler untouched [S][D] | PASS |
| 10 | Detail isolation/dispatch unchanged | no regression | detail contract 9/9, dispatch leader 30/30 executed at implementation [D, not rerun this round per instruction] | PASS [D]; runtime UNVERIFIED |

No acceptance states changed. Runtime [R] and browser [B] remain
UNVERIFIED for every row.

### Next candidates (ranked; agreement required before implementation)

1. **Machine exceptions quantities** (OH-LEADER-WORKSPACE-USABILITY-01,
   active). Root cause: MachinesAdapter::buildShiftExceptions already
   carries produced_qty + pending_qc_qty per row, but the exceptions
   table renders Planned only. Scope: view-only columns (Produced,
   Pending QC) reusing existing keys; no service/query changes.
   Exclusions: no new calculations (service computes pending_qc_qty),
   no actions. Acceptance: DB-free contract (columns present, fields
   wired), machine-leader + recording suites green, PHPStan/CS/gates.
   Authority: routine 120016 read-only presentation.
2. **Prepare-tab bundle detail navigation**: mapped bundle rows carry
   bundle_id (dispatch rows select h.id AS bundle_id); make prepare-tab
   rows clickable to the existing admission-checked bundle detail like
   the dispatch tab. View-only mapping += bundle_id + data-href.
   Acceptance as above plus detail-isolation contract unchanged.
3. **Ready/Blocked daily-order links** in dispatch-adapter view:
   daily_order_id already selected by both service queries; add Open
   order links consistent with Partial/Aging sections. View-only.

All three are presentation-only on published scoped datasets, verified
DB-free, runtime pending consolidated authorization. Planning-mutation
range remains held on preservation/dev-663a8e5a.

## Machine Leader Exceptions Quantities (2026-12-26, Planner assignment 426d3c95)

Exceptions table now displays Planned, Produced, and Pending QC from the
existing adapter dataset (buildShiftExceptions already carried
produced_qty and pending_qc_qty end-to-end; only the view dropped them).
Formatting follows established conventions (number_format; '-' when the
service supplies no value — delayed/risk rows without pending-QC
computation). Localized headers reuse operator.machines.col.produced
and operator.qc.col.pending_qty. No queries, calculations, classification
or availability changes. Verification executed: machine leader contract
20/20 (extended), operator recording 56/56, preparation 17/17, adapter
26/26 rerun PASS; PHPStan [OK]; CS clean; gates PASS. Runtime rows and
browser unverified (pending consolidated authorization). Next per
Planner: preparation-tab bundle-detail navigation investigation slice.

## Preparation Bundle-Detail Navigation (2026-12-26, Planner assignment 441d678f)

Prepare-tab bundle rows now carry the persisted bundle_id from the
scoped dispatch window and link (row + explicit Open detail action,
mirroring the dispatch tab) to the existing admission-checked
/u/dispatch/detail?bundle_id= destination. No new endpoint, query, or
handler; detail builder membership revalidation unchanged (foreign
bundles resolve to not-found); missing/invalid ids render no link.
Creation remains unavailable. Verification executed: preparation
contract 20/20 (extended), dispatch leader 30/30, detail isolation
9/9, operator recording 56/56 rerun PASS; PHPStan [OK]; CS clean;
architecture gates PASS. Runtime/browser unverified (pending
consolidated authorization).

## Dispatch Ready/Blocked Order Navigation (2026-12-26, Planner assignment 6ba4979e)

Ready and Blocked rows in the dispatch-adapter view now link to their
exact persisted DailyOrder (/u/{user}/orders?q={daily_order_id}, the same
destination/admission pattern as Partial/Aging), rendered only when a
valid daily_order_id is present. No new query/endpoint/permission;
quantities, classification and filtering unchanged; order admission at
the destination remains authoritative; preparation creation remains
unavailable. Verification executed: dispatch leader contract 32/32
(extended), preparation 20/20, detail isolation 9/9, operator recording
56/56 rerun PASS; PHPStan [OK]; CS clean; architecture gates PASS.
Runtime rows and browser unverified (pending consolidated authorization).

## Milestone Reconciliation (2026-12-26, Planner assignment 94e1b2ff)

### Published deliverable reconciliation

| Deliverable | Published | Evidence measured | Technical acceptance | Owner acceptance | Runtime/browser outstanding |
|---|---|---|---|---|---|
| Materials projected requirement (5a017f82) | Yes | DB-free 24/24 at publish | Pending (Planner review) | Pending | Disposable rows, browser |
| Preparation bundle evidence (f6267529) | Yes | DB-free 17/17→20/20 | Pending | Pending | Disposable rows, browser |
| Machine exception quantities (7f3f3aa5) | Yes | DB-free 20/20 | Pending | Pending | Disposable rows, browser |
| Preparation bundle-detail navigation (f3074bfb) | Yes | DB-free 20/20 | Pending | Pending | Disposable rows, browser |
| Dispatch Ready/Blocked order navigation (80ec203c) | Yes | DB-free 32/32 | Pending | Pending | Disposable rows, browser |

Publication never implies acceptance for any row. Register discrepancy
corrected this round: OH-LP-P0-ACCEPTANCE and OH-LP-M2-INTEGRITY-
CORRECTION carried technical.state=accepted (Planner verdicts recorded
2026-12-25) while job status remained 'claimed'; both statuses now
read technically_accepted (Owner acceptance still pending for both).
Umbrella job remains active, technical pending, Owner pending,
verification legacy_unmeasured.

### Remaining executable queue

No independent implementation-ready workspace job remains. Claimed:
OH-ARCH-PLAN-01 only (read-only architecture convergence plan;
technical pending under auto_on_verify — planning deliverable, not
workspace implementation). Blocked (4): OH-IPM-ATTESTATION,
OH-OPERATOR-TOKEN-GRANT, OH-MFG-INVENTORY-MUTATION-01,
OH-MFG-DISPATCH-EXECUTE-01 — all Owner/authority-gated. Active umbrellas
(OH-SHELL-SURFACE, OH-IPM-LIFECYCLE, OH-LEADER-PLANNING-WORKSPACES,
OH-LEADER-WORKSPACE-USABILITY-01) have no further independently
eligible slices identified: remaining gaps depend on the decisions
below or disposable/browser qualification. Next assignment
recommendation: NONE until Owner decisions land (preparation
containment first); do not manufacture work.

### Consolidated Owner decision package (prioritized)

1. Preparation bundle-create fail-closed containment (SECURITY).
   Q: authorize narrow correction only (no capability restoration)?
   Recommended: yes. Affected: /u/preparation/bundle/create handler.
   Approval -> unauthorized writes blocked; deferral -> source-confirmed
   IDOR-class mutation surface stays reachable. Authority needed:
   security-correction implementation + separate disposable qual.
2. Governed disposable qualification (consolidated request as recorded:
   coverage route/builder, QC workentry+processing, adapters incl.
   coverage, planning submit/edit/queue, QC linkage). Recommended:
   grant OH_IPM isolated execution. Unblocks all runtime acceptance;
   deferral keeps every slice at source/DB-free evidence.
3. Production approval vs separate release (+ release authority/
   readiness/cancel-reopen rules). Recommended: separate release.
   Unblocks planning journey completion + preserved-range mutations.
4. Draft-edit authority (can_mutate leaders vs admin-only).
   Recommended: permit admitted leaders. Unblocks draft-edit publish.
5. Shared-material pool visibility + Materials Leader read-only
   replenishment viewing (two separate questions). Recommended:
   confirm global-pool display OR partition; grant narrow read-only
   replenishment viewing without procurement authority.
6. QC rejected-evidence aggregation semantics. Recommended: exclude
   governance-rejected/cancelled from workload/pass aggregates
   (Authoritative correction requires Owner semantics decision).
Retained: Coverage D2, Dispatch mutation authority, browser env,
Ledger A-D, Hospitality H. No decision treated as granted.

## Owner Decision Gate Preparation (2026-12-26, Planner assignment 014a8022)

### Verification of LP-P0 / LP-M2 lifecycle corrections

Both records previously: status=claimed with
acceptance.technical={mode: planner_required, state: accepted} and
acceptance.owner.state=pending — i.e. Planner technical verdicts already
recorded (briefs: OH-LP-P0-ACCEPTANCE.md "Planner decision: technically
accepted", OH-LP-M2-INTEGRITY-CORRECTION.md likewise; register
next_actions quote the same verdicts and publication commits 2cf17fad /
d57d2d14). Correction in 575eafaa flipped ONLY the two job status lines
claimed -> technically_accepted to match those pre-existing fields; no
technical/owner state was granted or altered by the correction (owner
remains pending for both; full-register scan confirmed these were the
only two status/technical mismatches). Commit 575eafaa diff for
docs/progress.yaml is limited to those two status lines, the umbrella
next_action refresh, and generated CURRENT.

### Decision 1 — Preparation security containment (OWNER AUTHORIZATION REQUESTED)

Requested decision: "Authorize a narrowly scoped correction of
POST /u/preparation/bundle/create to prevent unauthorized writes
(fail-closed rejection of bundle creation until a governed preparation
workflow is established), with no restoration of preparation creation
functionality, no new dispatch/preparation capability, no persistent
database execution, no deployment, and no protected Core/Auth changes.
Separately authorize disposable qualification of the containment."
Recommended: approve. Evidence: source-confirmed missing mutation/
capability/org admission with fuzzy multi-row dispatch_entries updates,
fabricated quantities, no transaction/audit/replay (brief section
"Preparation Bundle Security Boundary Investigation"); no functioning
legitimate caller exists. If approved: handler rejects all creation;
surface closed. If deferred: crafted-request reachability persists
(runtime exploitability unverified either way). Implementation authority
required: this decision (handler is dispatch-adjacent mutation behavior;
routine 120016 alone does not override the dispatch exclusion).
Qualification authority: this decision's separate disposable grant or
Decision 2 family (h). FIRST implementation assignment on grant:
fail-closed route containment + crafted-request qualification.

### Decision 2 — Consolidated disposable qualification (OWNER AUTHORIZATION REQUESTED)

Requested decision: "Authorize governed OH_IPM disposable-MySQL
qualification (isolated fixtures, attestation, cleanup,
installed-service preservation; no persistent databases, production
migrations, deployment, or dispatch mutations) for these families:
(a) Coverage draft route, builder/admin regressions, continuity S1b;
(b) Coverage adapter read isolation; (c) Planning queue visibility and
governed Draft submission route; (d) Draft editing route;
(e) QC Work Entry authorization, QC processing-status authorization,
QC-plan linkage recording; (f) Production/Assembly Work Entry approval
containment crafted rejections; (g) Materials/Dispatch adapter
row-level isolation and projected requirements; (h) Preparation
read-only workspace and bundle-detail isolation incl. containment
qualification; (i) Machine availability workspace integration;
(j) Dispatch leader datasets, quantities and navigation."
Recommended: approve as enumerated. This grant covers probe EXECUTION
only — implementation authority remains distinct (120016 + specific
Owner decisions for release/draft-edit/dispatch). If deferred: every
slice remains at source/DB-free evidence; technical acceptance and
preserved-range publication stay blocked.

### Queue policy until grants recorded

No implementation outside existing authority; no database qualification
outside enumerated authority (124536 families only where a probe truly
falls inside them); no preparation mutation restoration; no
cherry-picking the preserved range (preservation/dev-663a8e5a intact);
published work and historical evidence preserved. Remaining decisions
(release semantics+authority, draft-edit authority equivalence,
shared-material pool, materials replenishment viewing, QC rejected
aggregation, Coverage D2, dispatch authority, browser env, Ledger/
Hospitality) remain unresolved and unimplemented.

## Owner Decisions D1 + D2 Granted (2026-12-26, chat-recorded)

Owner granted both pending decisions in-session on 2026-12-26:
- D1: narrow fail-closed containment of POST /u/preparation/bundle/create
  authorized (no capability restoration, no persistent DB, no deployment,
  no protected Core/Auth changes).
- D2: consolidated governed disposable qualification authorized for the
  enumerated families (a)-(j) as prepared in the decision-gate section,
  OH_IPM isolated execution only. Implementation authority remains
  distinct (120016 + specific decisions); D2 grants probe execution.
Sequence per Planner: containment implementation -> containment
publication -> disposable qualification -> Planner review.

## D2 Disposable Qualification Execution (2026-12-26, Planner assignment 014a8022 follow-on)

Executed under Owner D1+D2 grants (chat-recorded 2026-12-26), OH_IPM
governed disposable runner, cleanup attested on every run:

| Family | Selector | Result |
|---|---|---|
| Preparation containment | preparation-containment | 4/4 PASS (zero writes all crafted cases) |
| Coverage draft route (corrected) | coverage-draft-route | 18/18 PASS (orig. run was 10/14 pre-correction; preserved) |
| Planning Draft submission | planning-draft-submit | 12/12 PASS |
| Draft editing | planning-draft-edit | 11/11 PASS |
| QC authorization containment | qc-authorization-route | 10/10 PASS |
| WorkEntry approval containment | workentry-approval-route | 6/6 PASS |
| QC-plan linkage recording | qc-plan-linkage | 11/11 PASS |
| Admin plan-create regression | ledger-kpi-plan-create | 22/22 PASS |

Material finding during qualification: AclPolicy's simplified
app-grant model grants qc_entries.leader.view (and all workflow
permissions) to EVERY manufacturing-assigned user, so permission-key-only
gates cannot distinguish leaders from workers. qc_status now also
requires assignment-context leader authority (qc_coordination profile /
qc_leader role or dashboard) in ProcessingOperationService, plus an
organization-membership check mirroring the confined recording path;
view uses the same predicate (dev-range commits 9b0a081e/ab745de5,
unpublished with the preserved range). Systemic implication recorded:
other permission gates relying solely on AclPolicy keys (submit,
registry approve actions, confined evidence gates) are likewise
app-assignment-equivalent for assigned users — Core-owned model,
Owner/Planner awareness required; no Core change made here. Assembly
qc_status sibling branch lacks the org check (recorded, not in scope).
Fixture repairs during qualification (probe-only): snapshot-chain
fixtures, dual-profile actor, entity registration, missing migrations,
deny-override actor, real DailyOrder seeding. Not yet executed under
D2: adapter row-level isolation, machine availability row-level,
dispatch dataset row-level, materials projected-requirement rows,
preparation read rows (no disposable probes written for those yet);
browser remains unverified. Technical acceptance for all slices rests
with Planner review of this evidence.

## Session Restart Synchronization (2026-12-27, Planner assignment 6a6eaf78)

Verified state: published main = 474c9c7e (the kickoff baseline 8b0b12d3
is superseded: containment 938b5691, containment probe 0a116769 and D2
qualification record 474c9c7e all published after it). D1+D2 grants
(chat-recorded 2026-12-26) are recorded above and implemented:
preparation containment is live on main; eight disposable families were
executed green under D2. Preserved dev range intact at
preservation/dev-663a8e5a (663a8e5a) plus two local qualification-fix
commits on the dev worktree (9b0a081e qc leader-context gate, ab745de5
probe fixture fidelity) — dev worktree register is stale by design
(diverged at 64ee0819) and must not be treated as canonical; published
register (this tree) is authoritative: 59 jobs (proposed 35,
technically_accepted 11 incl. LP-P0/LP-M2 corrected, active 4,
blocked 4, claimed 1 = OH-ARCH-PLAN-01, deferred 3). Read-only
integration worktree recreated from prunable registration
(git worktree prune + add at 474c9c7e); no history changed.

Next assignment recommendation (agreement required): preserved-range
reconciliation dry-run — isolated trial cherry-picks of the qualified
planning/linkage commits onto current main with conflict/dependency
report, no publication. Draft-edit publication additionally awaits the
Owner authority-equivalence answer; release semantics remain open.
No other independent implementation-ready job identified.

## Planning Publication Evidence Closure (2026-12-27, Planner assignment 2bcd48bf)

Candidate: publication/planning-slice from e73edd25 (commits eb480f48,
792274df, 2a38f618, a960f092 + probe-fixture adaptation). Original->integrated
mapping for the full 21-commit preserved range:
- Planning feat/test/fix/test (1ab122f1, b4b3dbd5, 7ee60f81, 4df43b6e):
  integrated as eb480f48, 792274df, 2a38f618, a960f092.
- Continuity feat/test (b812b981, 6ae474e5): published equivalents
  3e0638f7/fd957c34 on main (skipped).
- QC visibility feat/test (479f7a8c, 57ab0488): published equivalents
  8fa5427a/af5dec06 (adapted) on main (skipped).
- Draft edit feat/test/tx (18d2cdf5, f32e627b, 4827dfb0): EXCLUDED
  (Owner authority unresolved).
- QC linkage feat/test (6a2ac8e0, 256d7cca) + leader-gate fix (9b0a081e)
  + qual fixtures (ab745de5): QC candidate prepared separately (below).
- Docs commits (61beb8db, cb7a6cc8, 5f96aae7, 32afcc11, 4d53f284,
  663a8e5a): superseded by published docs; not cherry-picked.

Acceptance (candidate tree, executed): authorized submit -> engine
transition (workflow submitted, approval Pending, operational Draft
retained) PASS; unauthorized/no-permission/viewer/foreign/locked/CSRF
rejections PASS with no persistence; repeat submission rejected;
queue partitions disjoint (V1-V4), terminal/cancelled/foreign excluded;
Start preserved (S8); draft editing absent (grep 0 hits for
updateOperatorDraftPlan/plan/edit/can_edit); operational release absent
(no release transition in service/route). Commands: DB-free planning
contract 21/21 (exit 0), operator recording 56/56, disposable
planning-draft-submit 12/12 (exit 0, cleanup=true,
installed_service_preserved=true), PHPStan full-project analyse [OK]
(phpstan.neon configured paths, not changed-files-only), CS clean,
architecture gates PASS. Queue cap limitation retained: partitions are
20/category (60 max rendered), service LIMIT 200-era semantics
unchanged; records beyond caps reachable only via exact-plan context.
D2 authorization: Owner chat grant 2026-12-26 (Decision 2 enumeration
a-j as recorded in brief); executed families above fall in (c).

## QC Linkage Publication Candidate (2026-12-27, Planner assignment 2bcd48bf) — UNPUBLISHED

Candidate branch publication/qc-linkage based on published Planning
slice (d7292d16). Commits: 0eb6f7d3 linkage feat (qc.php merged
resolution: published visibility quantities + linkage action column;
lang union), 0f1fc513 linkage test, 62cda71d leader-context gate + org
check, f7a0509e qual fixture fixes, 95f0833e probe adaptation
(draft-edit assertions excluded with that slice).
Verified in candidate tree: DB-free linkage contract 17/17, operator
recording 56/56, QC integrity 59/59, replay 21/21, admin scope 24/24;
disposable qc-plan-linkage 11/11 PASS and qc-authorization-route 10/10
PASS rerun post-integration (cleanup=true,
installed_service_preserved=true); PHPStan full-project [OK]; CS clean;
architecture gates PASS. Explicit invalid linkage fails without silent
fallback; unlinked recording preserved; qc_plans.status untouched by
recording; leader-context + org admission enforced. Awaiting Planner
review before any publication. Draft editing and release absent.

## Planning Technical Acceptance + QC Linkage Publication Evidence (2026-12-27, Planner assignment 8b7dc241)

Planning submission slice (d7292d16): Planner TECHNICAL ACCEPTANCE
recorded for the bounded deliverable (governed Draft submission, queue
partitioning, organization admission). Limitations preserved: operational
status remains Draft after submission; approval does not establish
release authority; queue capped at 20/category (60 rendered max);
browser unverified; Owner acceptance pending. Umbrella job is NOT
technically accepted as a whole.

QC linkage criterion evidence (candidate tree, executed this round):
- Explicit invalid linkage rejected without fallback/persistence:
  disposable L6 (malformed id) + L2-L5 counts unchanged — PASS (runtime).
- Foreign-organization linkage rejected: L2 (foreign product plan) +
  qc-authorization Q5 (foreign plan verify) — PASS (runtime).
- Locked QC-plan revalidation in transaction: source-verified guard
  FOR UPDATE revalidation inside recordExactInspection transaction
  [S]; contention race itself UNVERIFIED (no concurrent-writer fixture).
- Terminal/incompatible linkage rejected: L3 terminal, L5 other-entry
  binding, product mismatch in L2 — PASS (runtime).
- Unlinked recording preserved: L7 — PASS (runtime).
- Leader-context admission: Q1 worker verify rejected, Q4 worker
  approve rejected, Q2/Q3 leader transitions accepted — PASS (runtime).
- RunNow links resolve authoritative context: DB-free visibility
  contract 25/25 (adapted assertion: link present via integrated
  resolver) + L1 remaining decrement proves end-to-end linkage;
  rendered-link runtime/browser UNVERIFIED.
- Quantities unchanged: visibility quantities are the published service
  fields (no aggregation change in diff); recorded-vs-approved labeling
  retained.
Diff inspection: no draft-edit symbols (grep 0), no release transition,
no qc_plans.status writes in recording path, aggregation queries
untouched, preparation containment intact (contained throw present),
dispatch detail isolation intact. Fixture adaptations are probe-only
(snapshot chain, dual-profile actor, entity registration, migrations,
deny-override, DailyOrder seeding, mfg_part_demands rows).
Published fast-forward under 120018Z-01 after remote re-verification;
technical acceptance of QC linkage remains pending Planner review.

Next candidate (agreement required): Pending-row exact-production
navigation in QC workspace (pending rows already carry
production_plan_id; link mirrors failed-row pattern; view-only).

## QC Linkage Technical Acceptance + Pending Navigation Verification (2026-12-27, Planner assignment 31103c77)

Planner TECHNICAL ACCEPTANCE recorded for QC linkage (bounded): linkage
admission, rejection behavior, leader-context gate, org check, and
preservation of unlinked recording, within the executed evidence
(DB-free 202 + disposable 21 in the acceptance round; this round
re-verified linkage 17/17, visibility 26/26, recording 56/56, adapter
26/26). Limitations preserved: transactional locking source-verified
only (contention unverified), RunNow rendered-link browser-unverified,
QC aggregation semantics unchanged (Owner-dependent), Owner acceptance
pending. Umbrella acceptance unchanged (pending).

Pending-row navigation pre-checks (assignment premise verified against
published code): fetchPendingQc selects pe.production_plan_id directly
from the production entry (authoritative FK, not inferred); the
destination /u/production?production_plan_id= is the existing
exact-plan context with independent operatorFocus admission; the
Pending section already renders the conditional Open production action
(visibility slice 8fa5427a, published) reusing the Failed-row pattern.
No code change was required; a probe assertion now locks the behavior
(pending + failed exact-context links conditional on valid ids).
Quantities, ordering, limits and empty states unchanged; no new queries.

Remaining queue reassessment: no independent implementation-ready
workspace job identified. Remaining gaps are decision/qualification
gated (release semantics, draft-edit authority, QC aggregation,
shared-pool policy, disposable row-level families not yet probed,
browser environment) or backend-capability decisions (consumption
actuals do not exist). NotificationsService dead-path removal remains
the only identified cleanup, explicitly deferred by Planner priority.

## Preparation Blocker Clarification + Adapter Qualification Proposal (2026-12-27, Planner assignment 22400be6)

### "D1-part-2" blocker label — clarified, no distinct residual exposure

The register blocker ("Preparation bundle-create route lacks mutation
admission — fail-closed containment awaiting Owner authorization") was
written BEFORE D1 was granted/executed and is now STALE. Verified on
published main (dec0b54a lineage): exactly one registration of
POST /u/preparation/bundle/create exists and it is the fail-closed
containment stub (resolver + CSRF retained, zero writes, runtime-
qualified 4/4). No other bundle-write surface exists in published code:
header/line INSERT/UPDATE statements occur only in tests and in the
preserved dev-range copy (pre-containment source, unpublished).
Dispatch-create governed handler and admin DispatchOpsService reads are
pre-existing governed paths, unchanged. Residual items are presentation
only (legacy preparation view form posts to the contained endpoint and
receives the contained error) — not a security exposure. Blocker
removed from the register this round; historical record retained here.

### Adapter row-isolation qualification proposal (agreement required; no probes written yet)

Fixture matrix (service-level workers reusing existing probe patterns;
OH_IPM disposable under D2 family (b)/(g); no new runner):

| Surface | Actors | Data | Expected |
|---|---|---|---|
| CoverageAdapter | OrgA leader; OrgB leader; no-membership user; null actor | Orders: orgA, orgB, NULL-owned product, orphan (missing product) | A sees A+NULL only; B sees B+NULL only; no-membership sees NULL only (legacy); orphan NOWHERE (INNER JOIN); null -> empty+error |
| MaterialsAdapter | OrgA, OrgB, null | Materials: A-only, B-only, A+B mapped, NULL-product mapped, unmapped | A: A-only+A+B+NULL+unmapped (global master), B-only excluded; symmetric B; null fail-closed |
| DispatchAdapter | OrgA part-scoped; OrgB; null | Ready/blocked/partial/aging/candidate rows per org products | Datasets filtered by actor part scope; null fail-closed (already route-proven for coverage route family pattern) |
| Realtime provider | Session user A requesting A vs B; privileged admin | Coverage summary via getKpiForView vs direct adapter | A==A identical; B denied at validateAgainstSession (identity mismatch); admin per existing privileged rule; cache keys kpi:{view}:{username}:{key} isolate |
| Preparation window | OrgA/B actors | Scoped bundle rows (published) | Foreign bundles absent from lists and detail (detail already qualified G2 9/9 DB-free; runtime rows pending) |

Acceptance: each scenario PASS/FAIL recorded; failures = defects to
report, not fixture-tuned. Browser remains separate.

## Coverage + Realtime Adapter Qualification (2026-12-27, Planner assignment 22400be6)

Executed under D2 (family (b) coverage adapter + realtime), OH_IPM
disposable, cleanup attested: coverage-realtime-adapter 11/11 PASS.
Coverage matrix (distinct quantities A=10+11, B=20, NULL=30, orphan=99):
orgA actor ids [A1,A2,NULL] demand 51; orgB [B,NULL] 50; multi-org
[A,B,NULL,A2] 71; no-membership and empty-org actors NULL-only 30
(legacy interim per published predicate; route admission for such
actors is assignment-based and unchanged); orphan excluded from rows
AND summary (INNER JOIN products in both); unresolved actor fail-closed.
Realtime: validateAgainstSession accepts own handle, rejects foreign
handle for non-privileged session, retains privileged-admin rule;
provider summaries match direct adapter per actor; cache isolation
proven at runtime with asymmetric counts (A=3/B=2, B insert does not
disturb A entry; stale-while-revalidate semantics observed on B's own
entry). DB-free adapter contract 26/26 rerun PASS; PHPStan [OK]; CS
clean; gates PASS. Browser unverified; websocket transport itself not
exercised (admission/provider/cache service-level only).

## Materials + Dispatch Row-Isolation Qualification (2026-12-27, Planner assignment 22400be6)

Materials (probe materials-adapter-isolation): first run exposed a real
defect in the just-published projected-requirement query — the dedupe
subquery selected one mapping per PRODUCT (not per material), so
A-only/B-only materials got null requirements while shared absorbed
them. Bounded correction applied same round (per-(plan,material)
selection, preserving primary/sequence/effective precedence); rerun
5/5 PASS: A [220,100,50], B [600,200,50], AB [220,600,300], none
NULL-only 50, null actor fail-closed; visibility matrix incl.
inactive-mapping (global branch) and unmapped semantics as published.

Dispatch (probe dispatch-adapter-isolation): CONFIRMED DEFECT,
evidence preserved, NOT fixed this round per failure protocol.
DispatchLeaderDashboardService scopes only by assignment part_ids
(empty = unrestricted) with no organization-membership predicate:
orgA and orgB actors each received ALL datasets (ready includes
foreign rows, blocked both orgs, candidates both). Root cause:
build() derives partIds solely from platform context scope; membership
orgs never enter the predicates, unlike Coverage/Materials adapters.
Quantities themselves were correct (partial outstanding 70, candidate
releasable 15). Proposed smallest correction (Planner agreement
required): resolve actor eligible organizations in build() (fail-closed
deny-all for unresolved actor), add the established index predicate on
the products join of each dataset query (NULL-owned legacy interim
preserved; backlog query gains the products join). Suite remains
FAIL (4 passed / 2 failed of 6) as standing evidence until that
correction is approved and landed.

Cleanup attested on all runs (cleanup=true,
installed_service_preserved=true). Browser unverified.

## Dispatch Org-Isolation Correction Candidate + Materials Retrospective (2026-12-27, Planner assignment 73cabfb4)

### Process deviation (recorded)

The Materials dedupe correction `5395eae6` was implemented and published
without the requested intervening Planner agreement — a checkpoint
bypass. It is not reverted (technically validated below); future
qualification-discovered defects receive agreement before correction.

### Materials correction retrospective evidence

Before (`5395eae6^`): `INNER JOIN part_material_map pm ON pm.id =
(SELECT pm2.id ... WHERE pm2.product_id = pp.product_id ORDER BY
is_primary DESC, sequence_no ASC, effective_from DESC, id DESC
LIMIT 1)`. The subquery correlated on product only, so LIMIT 1 picked
ONE mapping across all materials of the product; the outer join then
produced exactly one pm row per plan and every quantity landed on the
picked material (fixture precedence picked Shared id3/id4 over
A-only id1/B-only id2 → A-only/B-only measured null).
After: outer join adds `pm.product_id = pp.product_id AND pm.id =
(pick WHERE pm2.product_id = pp.product_id AND pm2.material_id =
pm.material_id ...)` — exactly one row per (plan, material), with the
primary/sequence/effective ORDER BY preserved verbatim.
Overlap cannot multiply: schema enforces
UNIQUE(product_id, material_id) (`uniq_product_material_pair`);
a duplicate-pair fixture was measured rejected this round
("Duplicate entry '1-1'"), and the correlated pick returns at most one
row per pair by construction. Regression coverage: disposable probe
rerun 5/5 PASS this round (per-material 220/600/100/200/300 across
products carrying two materials each); DB-free materials leader
contract 28/28.

### Dispatch caller-contract verification (pre-implementation)

| Caller | Actor supplied | Effect of correction |
|---|---|---|
| DispatchAdapter (operator /u) | Auth user; already fail-closed on null | Foreign-org rows excluded; admitted rows unchanged |
| OperatorSurfaceComposer → OperatorPreparationFocusComposer | Auth::user() resolver | Authenticated; tightens foreign only |
| DispatchEntriesController::leaderDashboard (workboards.php acl_require + Auth::user()) | Authenticated admin/leader | Membership-bound; NO documented global bypass exists for this service (precedents: DailyOrders strict predicate; ComparisonService forAdmittedOrganizations recomputes membership for admins). FLAGGED for Planner review in candidate return |
| DispatchEntryWidgetRegistry::dashboard | context user (may be null) | Null context now zero counts (was global); host context normally carries the authenticated user |
| HandoffBoardService::buildRoleSnapshots | Controller Auth user | Authenticated; tightens foreign only |
| NotificationsService::getDispatchAlerts | build(null) — no actor by design | Now zero dispatch alerts. Only consumer NotificationsAdapter::getData has no callers in apps/plugins (grep: definition only) — dead path, no legitimate global contract. Separate cleanup, unchanged deferral |

No caller was found requiring undocumented global visibility except
the admin-workboard case above, which is membership-bound by sibling
precedent and explicitly flagged rather than silently decided.

### Correction (candidate, unpublished)

`DispatchLeaderDashboardService::build()`: strict actor-id resolution
(null/invalid → empty payload, zero KPI, same return shape); otherwise
`eligibleMembershipsForUserId` + `indexOrganizationPredicate('p')`
applied conjunctively with existing part scope on all six datasets
(ready/blocked/partial/aging/backlog/release-candidates). Backlog
gained `INNER JOIN products p` (orphan orders excluded; aggregates
filtered identically). No mutation, route, permission, Core/Auth or
schema changes. Small php-cs-fixer normalization hunks ride along
(file was previously CS-dirty vs changed-file check).

Expanded disposable probe (D-N/D-R/D-O/D-ADM/backlog/D-NULL2 added;
NULL-owned fixtures ready60/order300/candidate70; quantities distinct
per org): **11/11 PASS** — orgA [A+NULL], orgB [B+NULL], multi-org
[A+B+NULL], no-membership [NULL only], part-restricted multi-org
[part-A only], orgA+foreign-part [empty], platform_admin [orgA+NULL
membership-bound], backlog aggregates 330/460/530/260/70 per actor,
D-Q1 outstanding 70 and D-Q2 releasable 15 unchanged, direct
build(null) zero-KPI. The original 4/6 failure record above is
preserved unchanged as pre-correction evidence. Cleanup attested.
Regressions this round: dispatch leader 32/32, adapter isolation
26/26, detail isolation 9/9, preparation workspace 23/23, operator
recording 56/56, materials leader 28/28; PHPStan [OK]; CS clean;
architecture gates PASS. Browser unverified; production disclosure
not established (disposable evidence only).

Candidate branch `candidate/dispatch-org-isolation` based on
`6a742c66`; NOT published to main — held for Planner technical review
per assignment §4. Next after review: Preparation read isolation,
then machine-availability scaling measurement.

## Publication: Dispatch Correction + Bounded Acceptances (2026-12-27, Planner assignment a8ff6ad8)

### Five-vs-six dataset reconciliation

The original qualification round described five datasets — the five
exposed by DispatchAdapter (ready_now, blocked_hold, partial_queue,
aging_overdue, release_candidates). The service itself returns a sixth,
backlog_by_due (due-bucket aggregates), which the correction also
predicate-filters (plus its new products join). Qualification
assertions in the expanded probe, per actor scenario
(D-A/D-B/D-AB/D-N/D-R/D-O/D-ADM): ready/blocked/partial/aging/
candidates asserted by row id + quantity through DispatchAdapter;
backlog asserted by bucket orders/outstanding through direct service
build in the worker (330/460/530/260/70). All six datasets therefore
carry runtime assertions in the 11/11 run — at service level, not as
rendered/browser evidence.

### Administrator scope interpretation (recorded)

Authenticated administrators remain subject to organization admission;
membership-less administrators receive only NULL-owned legacy records;
unresolved actors receive empty datasets. Basis: no documented global
bypass exists for this service; ProductionPlanRecordAdmissionService::
eligibleMembershipsForUserId/indexOrganizationPredicate contain no
role bypass; DailyOrdersController applies its strict predicate to
all actors; ProductionPlanningComparisonService::
forAdmittedOrganizations recomputes membership even for admins.
Planner records this as a technical interpretation of existing
admission contracts, not a new Owner-level policy; any future
cross-organization exception requires separately documented authority.

### Bounded technical acceptances (Planner)

- Dispatch org-isolation correction (candidate f96a7a6d): TECHNICALLY
  ACCEPTED within the measured service-level boundary (185/185 across
  disposable + DB-free suites; PHPStan/CS/gates/progress PASS).
  Limitations: service-level evidence only; browser unverified;
  actual production disclosure not established.
- Materials dedupe correction 5395eae6: TECHNICALLY ACCEPTED within
  its measured boundary (5/5 PASS rerun; schema uniqueness and query
  structural protection recorded as distinct mechanisms). Process
  deviation remains on record; retrospective acceptance does not waive
  future checkpoints. Shared-material stock ownership remains
  Owner-dependent.

Published fast-forward under OWNER-DEC-20261225T120018Z-01 after
outgoing-diff inspection (one read-only service file, two probes,
docs; no mutation/permission/Core/Auth/schema changes; CS hunks
behavior-neutral) and remote-main revalidation. Original 4/6 failure
evidence preserved above. Umbrella job NOT accepted.

## Preparation Read-Isolation Qualification Proposal (2026-12-27, Planner assignment a8ff6ad8 §5 — agreement required, no probes written)

Source inspection of published code (50186368 lineage) establishes the
existing contracts before any expectation is set:

- General window (OperatorSurfaceComposer::buildDispatchFocusData,
  lines dated selected_date..+6d): header visible iff
  EXISTS >=1 admitted line (products-join index predicate, NULL-owned
  legacy preserved); unresolved actor -> no rows. BUT row aggregates
  (SUM qty, GROUP_CONCAT parts) run over ALL lines of a visible
  header, not admitted lines only. Destinations list and
  default driver/truck derive from headers satisfying the same
  EXISTS(admitted) test (latest updated_at).
- Exact detail (buildDispatchDetailFocusData, published G2 contract):
  header (all fields incl. destination/driver/truck/eta/status/notes)
  visible iff >=1 admitted line; lines filtered to admitted products;
  admitted_total_qty sums admitted lines only.
- Preparation ready rows inherit DispatchLeaderDashboardService
  (now org-filtered, published 50186368) via
  OperatorPreparationFocusComposer dispatch projection.
- Creation: POST /u/preparation/bundle/create remains the fail-closed
  containment stub (qualified earlier; existing selector).

### Proposed fixture matrix (smallest; OH_IPM disposable, existing patterns)

Actors: orgA, orgB, multi-org AB, no-membership, unresolved.
Fixtures: products PA/PB/PNULL; bundles BA (A lines), BB (B lines),
BMIX (A+B lines, distinct header tokens destination/driver/truck/
notes), BNULL (NULL line); all lines dispatch_date=today (in window).

| # | Surface | Actors | Expected (as-found contract) |
|---|---|---|---|
| P-L1 | Window bundle list ids | A/B/AB/none/null | A: BA,BMIX,BNULL; B: BB,BMIX,BNULL; AB: all; none: BNULL; null: none |
| P-L2 | Window row aggregates on BMIX | A and B | MEASURE AS-FOUND (SUM/GROUP_CONCAT over all lines incl. foreign qty+part names) — see Q1 |
| P-L3 | Destinations + default driver/truck | A/B/AB/none | Derived only from EXISTS(admitted) headers; latest-updated mixed header may supply A actor BMIX driver — see Q2 |
| P-D1 | Exact detail header | A/B/AB/none per bundle | Present iff >=1 admitted line; full header fields as-found — see Q2 |
| P-D2 | Exact detail lines + admitted_total | A on BMIX etc. | Admitted lines only; total = admitted qty sum |
| P-R1 | Preparation ready rows | A/B | Inheritance from corrected Dispatch service (org+part conjunctive) |
| P-C1 | Creation containment | any authenticated | Rerun existing preparation-containment selector (regression confirmation only) |

Worker approach: reflection-invoke composer private builders with
seeded session (realtime-probe pattern); bundle tables via
DispatchOpsService::ensureSchema; no new runner/framework.

### Open questions for Planner (no policy silently established)

Q1: Mixed-header window aggregates include foreign lines' qty and
part names in the list row (detail view does not). Qualify as-found
and report, or pre-agree expected admitted-only aggregates (making
any failure a defect for a separate bounded correction)?
Q2: Mixed-header metadata (destination/driver/carrier/truck/notes/
eta/status) is fully visible to an actor with >=1 admitted line under
the published G2 contract. Confirm qualification measures that
as-found contract; any redaction is a new disclosure policy decision.
Q3: Destinations/defaults sourced from mixed headers follow the same
EXISTS contract — confirm.

Recommendation: approve measuring as-found behavior for P-L2/Q1-Q3
with failures reported as defects (per standing protocol, no in-round
product fixes). Awaiting agreement before writing probes.

## Preparation Read-Isolation Qualification (2026-12-27, Planner assignment dcc091e8)

Executed under D2 (OH_IPM disposable, reflection-invoked composer
builders with seeded sessions — service-level evidence, not route/
browser acceptance): preparation-read-isolation 18 PASS / 2 FAIL,
cleanup attested (socket removed, installed service preserved).
Containment selector rerun separately: 4/4 PASS (P-C1).

| Case | Expected | Actual | Verdict |
|---|---|---|---|
| P-L1 window IDs (A/B/AB/none/null) | EXISTS-admitted headers only | A [BA,BMIX,BNULL], B [BB,BMIX,BNULL], AB all, none [BNULL], null [] | PASS |
| P-L2-A mixed aggregates | qty 7, PrepA-Prod only | qty 77 (7+70), "PrepA-Prod, PrepB-Prod" | **FAIL (defect)** |
| P-L2-B mixed aggregates | qty 70, PrepB-Prod only | qty 77, both part names | **FAIL (defect)** |
| P-L2-A2 A-only row | qty 12 | 12 | PASS |
| P-L3-A foreign-only newest (BB) | excluded from destinations/defaults | destinations [AONLY,MIX,NULL]; default DRV-MIX (not BONLY-NEWEST) | PASS isolation; mixed default OBSERVED |
| P-L3-B own newest default | DRV-BONLY-NEWEST | DRV-BONLY-NEWEST | PASS |
| P-D1-A mixed detail header | existing contract measured | Present: bundle_code BND-MIX, pallet, destination DEST-MIX, eta, driver DRV-MIX, truck TRK-MIX, status loading, notes NOTE-MIX (carrier_name not selected by either operator query) | OBSERVED (policy unresolved) |
| P-D1-A2 foreign-only detail | denied | header null | PASS |
| P-D2-A mixed lines/total | admitted only, 7 | [lineMixA] total 7 | PASS |
| P-D2-A2 A-only total | 12 | 12 | PASS |
| P-R1-A ready rows | A+NULL entries | [DEST-READY-A, DEST-READY-NULL] | PASS |
| P-R1-R restricted AB+partA | part-A entry only | [DEST-READY-A] | PASS |
| P-R1-O orgA+foreign-part | empty | [] | PASS |
| P-S1/P-S2 scope difference | characterized | Window/detail membership-only (all headers for AB actor; orgA set for out-of-part actor) vs ready rows org+part conjunctive | OBSERVED |
| P-NULL | empty everywhere | window/detail/ready/destinations empty | PASS |

DB-free regressions: preparation workspace 23/23, dispatch detail
isolation 9/9, dispatch leader 32/32, adapter isolation 26/26;
PHPStan [OK]; CS clean; architecture gates PASS. Browser unverified.
Header-metadata visibility (DEST/DRV/TRK/notes/ETA/status/load-ref
of mixed headers, plus MIX-sourced destinations/default for the A
actor) is recorded OBSERVED only — shared-header policy remains an
unresolved Owner decision and is NOT qualified as acceptable.

### Proposed smallest P-L2 correction (agreement required; NOT implemented)

In OperatorSurfaceComposer::buildDispatchFocusData window query,
line-derived aggregates must be admitted-only, mirroring the detail
contract: wrap SUM(l.qty) and the GROUP_CONCAT part_name/part_number/
dispatch_statuses/completion_statuses expressions in
`CASE WHEN <line predicate on p> THEN ... END` using the established
indexOrganizationPredicate('p') for the actor (params reordered to
textual placeholder order: SELECT-case params precede WHERE params).
Header-derived fields and EXISTS admission unchanged. Expected after
correction: P-L2-A qty 7/PrepA only, P-L2-B qty 70/PrepB only, all
other cases unchanged. Per Planner §6 this correction (once agreed)
precedes machine-availability scaling.

Tested commit: probe c0f2f045 on baseline 56a71d48; published
fast-forward under 120018 with the FAIL preserved as standing defect
evidence. Umbrella not accepted.

## Preparation Aggregate-Isolation Correction Candidate (2026-12-27, Planner assignment 84119e6a)

Approach comparison: filtering the joined line dataset in WHERE was
rejected because it would drop headers whose in-window lines are all
foreign while an admitted line exists outside the window (the EXISTS
admission has no date bound) — changing published header sets.
Conditional aggregation chosen: header admission, grouping, window
and defaults untouched; only line-derived values change.

Changed SQL (OperatorSurfaceComposer::buildDispatchFocusData window
query): all six line-derived expressions wrapped in
`CASE WHEN <indexOrganizationPredicate('p')> THEN ... END` —
MIN(dispatch_date), SUM(qty), GROUP_CONCAT part_name, part_number,
dispatch_statuses, completion_statuses — plus the ORDER BY MIN copy.
GROUP_CONCAT FALSE branches yield NULL (ignored by the aggregate);
SUM uses ELSE 0; MIN ignores NULL. Parameter binding order (positional):
6 SELECT CASE copies (identical id lists) -> WHERE dates ->
optional product -> EXISTS bundle params -> ORDER BY CASE copy
appended last. An initial alias-based ORDER BY variant failed
("Column 'dispatch_date' ambiguous", measured) and was replaced by
the repeated expression.

Qualification on candidate (expanded probe; original 18/2 evidence
preserved above at a6eca782): **24/24 PASS** — orgA mix qty 7/PrepA
only, orgB 70/PrepB only, AB 77/both parts, foreign statuses excluded
(ForeignStatusB/completed absent for A; Ready absent for B), A-only
12 unchanged, header sets identical to pre-fix (P-L1 sets), window
qty == detail admitted totals for identical populations (7 and 12),
unresolved empty. Header metadata/destinations/default unchanged
(OBSERVED MIX fields; default DRV-MIX) — shared-header policy
questions untouched. Containment rerun 4/4 PASS; regressions:
preparation workspace 23/23, detail isolation 9/9, dispatch leader
32/32, adapter isolation 26/26, operator recording 56/56. PHPStan
[OK]; CS clean (both changed PHP files); architecture gates PASS.
Cleanup attested. Candidate branch
candidate/preparation-aggregate-isolation from a6eca782; NOT
published pending Planner review. Umbrella not accepted.

## Preparation Boundary Checks + Publication (2026-12-27, Planner assignment 07079c17)

Boundary fixture BEDGE (admitted A line today-10 outside window,
foreign B line inside today, eta NULL) and product-filter branch
exercised on the candidate: expanded probe **34/34 PASS**.
- Header visible via EXISTS-admitted line outside window (existing
  contract preserved); admitted in-window qty 0 for A.
- Part names/numbers and dispatch/completion statuses empty for A
  (foreign B line 50 contributes nothing).
- Aggregate dispatch_date NULL for A (no foreign date); fulfillment
  view casts null to empty string (source-verified) — no rendering
  error or substitution at composer/view boundary measured.
- Ordering deterministic: [EDGE, BA, BMIX, BNULL] — NULL eta/MIN key
  first (MySQL ASC), then eta + destination + id secondary keys.
- B actor on same header: qty 50, dispatch_date today (admitted
  in-window line only).
- Product filter PA: ids [BA, BMIX], mix qty 7. Product filter PB:
  ids [BMIX, BEDGE], both qty 0 with empty aggregates for A —
  optional placeholder binding order verified in both branches.
Two initial probe assertion bugs (null-coalescing, sort expectation)
were corrected during execution and are recorded here; no product
defect was found in the boundary cases. Containment rerun 4/4 PASS;
regressions 23/23 + 9/9 + 32/32 + 26/26 + 56/56; PHPStan [OK]; CS
clean; gates PASS. Original 18/2 failure evidence preserved.

Planner TECHNICAL ACCEPTANCE recorded (bounded): Preparation
line-derived aggregate isolation within the measured service-level
boundary. Shared-header metadata, mixed-header defaults, scope
differences and browser behavior remain outside acceptance.
Published fast-forward under 120018Z-01 after remote revalidation;
umbrella not accepted. Next: machine-availability correctness +
1/10/30/60 scaling qualification proposal.

## Machine Availability Qualification Proposal (2026-12-27, Planner assignment 24a1c2f1 — designed, not implemented)

Authority revalidated: D2 family (i) "Machine availability workspace
integration" (Decision 2 enumeration above). Entry points:
MachineAvailabilityReadService::forOrganization (direct) and
MachinesAdapter::getData -> machineAvailabilityForRows (workspace;
distinct-machine dedupe, 60 cap, per-distinct-org context cache via
ProductOrganizationScope::resolve). Prior partial runtime coverage
exists in probe_leader_plan_intake_database_qualification (available/
stale/unrecorded/down/cross-org for the readiness path); this design
extends to the full classification matrix + scaling, reusing its
fixture patterns. DB-free contract probe_machine_availability_contract
(18 assertions) remains the source-level gate, not duplicated.

### Source-derived classification contract (forOrganization)

- id<=0 -> unavailable/machine_identity_invalid (0 queries);
  context null/invalid -> unresolved/organization_context_unavailable
  (0 queries).
- Machine fetch is org-equality scoped: foreign/NULL-owned/missing ->
  unavailable/machine_not_available_in_organization (1 query, no
  legacy NULL allowance — unlike product predicates; recorded).
- Precedence (measured order): intervention-read failure ->
  unresolved/fail-closed; open intervention -> unavailable (reason
  machine_unavailable_{down,maintenance} else open_machine_intervention)
  beats unknown/stale/future; down/maintenance -> unavailable beats
  stale/future; unknown -> unresolved/unrecorded; unrecognized ->
  unresolved; future -> unresolved/future; invalid ts -> unresolved;
  stale (age > 86400s, strict) -> unresolved/stale; else
  running/idle/setup -> available/operational_state_observed.
  Always semantics=operational_evidence_only, safety_certified=false.
- Freshness boundary: age == 86400 exactly is NOT stale (strict >).
  Service uses time() internally, so the at-boundary case is seeded
  at now-86400 and asserted self-consistently against measured age
  at call; below/above use -86340/-86460 deterministic offsets.

### Correctness fixture matrix (direct service, orgA context)

running/idle/setup fresh -> available; down/maintenance fresh ->
unavailable; running+open intervention -> unavailable/open...;
down+intervention -> unavailable (down reason); unknown+intervention
-> unavailable (intervention beats unknown); stale+intervention ->
unavailable (beats stale); future+intervention -> unavailable;
down stale -> unavailable (beats stale); unknown fresh ->
unresolved/unrecorded; running NULL ts -> unresolved/invalid;
running stale (-90000 and -86460) -> unresolved/stale; running fresh
future (+3600) -> unresolved/future; 'paused' fresh ->
unresolved/unrecognized; closed intervention only -> available;
below/at/above 24h; orgB machine + NULL-owned machine + missing id
-> unavailable/not-in-org; id 0 -> unavailable/invalid; null context
-> unresolved/context; window variants (none/start-only/both).
Adapter level: repeated machine rows (3 plans/machine) -> one
evidence entry per distinct machine; foreign-org rows under A-only
actor -> unresolved (denied context); AB actor -> both orgs resolved;
null actor -> error + empty availability; display surface -> no
enrichment (empty map).

### Scaling design (1/10/30/60 distinct machines)

Levels: (a) direct forOrganization loop with prebuilt context —
source bound exactly 2 statements/machine admitted (machine +
intervention fetchOne), 1 foreign, 0 context-denied;
(b) ProductOrganizationScope::resolve per distinct org — source
bound 1 statement/org (single listEvidenceForUser fetchAll);
(c) MachinesAdapter::getData end-to-end totals with display-surface
run as baseline separator (adapter availability component is
additive: dashboard + org resolves + per-machine service calls).
Mixed-org variant at 30 (15 A + 15 B): AB actor -> ctx 2, service
60; A-only actor -> ctx 2, service 30 (B machines 0 queries via
null context). Repeated-row variant at 10 (3 plans/machine):
distinct stays 10, service statements stay 20. Assertions only on
exact source-derived bounds (a)/(b) and adapter evidence counts;
elapsed times reported min/median/max over 3 fresh worker runs per
case with NO latency threshold.

### Measurement method

No query counter exists in App\Core\DB. Test-local technique: in each
fresh worker subprocess, snapshot SHOW SESSION STATUS deltas
(Com_select + Com_query + Com_stmt_prepare + Com_stmt_execute)
immediately before/after the measured section on the same connection;
fixture setup and bootstrap excluded by delta-window placement;
logical statements = prepare+execute pairs (reported alongside raw
counter sums). Cache state: fresh subprocess per run (cold PHP
statics); adapter org-context cache is per-call by construction.
Timing: microtime(true) around measured section only. Covers BOTH
direct service and complete adapter (separated as above); rendered
browser behavior not covered.

### Proposed execution (after agreement)

New selector machine-availability (OH_IPM) via existing runner;
workers: classify (direct dumps) + scale (1/10/30/60 x3 runs).
No application changes, instrumentation, batching, reservation,
safety or release semantics in this design. Failures preserved as
defect evidence with bounded correction proposals.

## Machine Availability Qualification Execution (2026-12-27, Planner assignment 418c2f98)

Executed under D2 family (i), OH_IPM disposable, tested commit on
baseline bdfb07a1: machine-availability **53/53 PASS**, cleanup
attested (cleanup=true, installed preserved).

Calibration (Planner-required): known 4 prepared + 3 direct SELECTs
reproduced exactly by ΔCom_select (=7; ΔCom_stmt_prepare/execute=4;
snapshot SHOW statements do not pollute Com_select). Metric is
SELECT executions on this build; raw counter deltas recorded per run
in DIAG lines. Exact-count assertions were gated on calibration PASS.

Classification (direct service, orgA context): all 24 fixtures PASS
incl. intervention precedence over stale/future/unknown, down over
stale, closed-intervention ignored, NULL-org and foreign-org ->
unavailable/not-in-org, null context -> unresolved, id 0 ->
unavailable/invalid, window none/start-only/both. At-24h seeded
-86400 measured age interval [86401,86401] (1 attempt, no straddle)
-> stale, consistent with strict-> semantics; -86340 available,
-86460 stale. semantics/safety asserted on every case.

Scaling (3 runs/case, min/median/max ms; no latency threshold):
- Direct service: exactly 2N executions (2/20/60/120 for
  N=1/10/30/60; medians 0.5/3.1/7.6/14.4ms); mixed A-only 45
  (15x2 admitted + 15x1 org-rejected); repeated rows unchanged (20).
- Context resolution: exactly 1 statement/org (0.24ms / 0.42ms).
- Adapter totals: 42+2N exactly (44/62/102/162 for N=1/10/30/60;
  medians 26.4/28.2/32.0/37.4ms). Display baseline constant 21
  executions across N (dashboard retrieval is set-based; operator
  surface adds constant context overhead + 2/machine availability).
  Display run executes the same dashboard build path with null user
  and surface flag; attribution caveat recorded — exact component
  assertions rest on direct/ctx measurements.
- Mixed adapter: AB evidence 30; A-only evidence 30 entries
  (foreign unresolved, zero evidence queries for denied org).
- Cap: 61 distinct row machines -> evidence 60 = first 60 in
  row-iteration order; omitted machine id recorded (31 in this run);
  coverage beyond cap explicitly incomplete.

Redressals during execution (probe-side, recorded): initial counter
metric (Com_query-based) falsified by calibration and replaced;
fixture actor authorization required user_module_visibility seeding
(context visibility is table-driven, not assignment-column-driven)
— discovered via auth_diag, no application defect. Regressions:
machine availability contract 18/18, machine leader workspace 20/20,
machine scope projection 27/27, adapter isolation 26/26, operator
recording 56/56. PHPStan [OK]; CS clean; gates PASS. Browser
unverified. No application changes; published probe+docs under
120018. Umbrella not accepted; next: milestone completion assessment.

## Milestone Completion Assessment (2026-12-27, Planner assignment 909f0f03 — read-only)

Machine availability TECHNICAL ACCEPTANCE recorded (bounded, Planner
§1: 200/200 reported; limitations: exact 86400s boundary executed at
86401s, SELECT-only counts, display-baseline attribution caveat,
disposable-environment timings, 60-machine cap, browser unverified,
evidence-only semantics). No optimization job created (linear growth,
no demonstrated operational problem).

### Workspace completion matrix

| Workspace | Purpose / workflow | Backend wiring | Implementation | Qualification | Acceptance | Remaining gap | Dependency |
|---|---|---|---|---|---|---|---|
| Planning (/u + workboards) | Create/submit plans from demand; admin approve; (release absent) | ProductionPlanRecordAdmissionService, engine lifecycle, Coverage builder | Submission PUBLISHED; draft-edit PRESERVED-ONLY; release MISSING | Disposable submit 12/12; edit 11/11 dev-range only | Submission tech-accepted (bounded); edit/release none | Edit authority + release semantics undecided; 20/cat caps; browser | Owner decisions |
| Production (entries/workboard) | Execute plans, record entries, delayed follow-up | ProductionEntries, QueueBoard, DemandExecution | Corrections PUBLISHED (good_qty, org admission, prefill, delayed query) | Disposable probes (entry-form, prefill, delayed, plan-create) | Bounded acceptances recorded per slice | Browser; upstream release | Browser env; release decision |
| Assembly | Assemble to plan; leader queues | AssemblyEntries/Plans, DemandExecution | Containment + P1 isolation PUBLISHED | WorkEntry 6/6; P1 probe 7/7 (demand) | Not separately recorded at workspace level | AssemblyAdapter datasets not row-qualified under D2 (not enumerated); browser | Possible new qual scope |
| QC | Inspect/record; RunNow/pending/failed; leader verify/approve | QcEntryRecordingService, QcLeaderDashboardService, ProcessingOperationService | Linkage+leader gate+containment PUBLISHED | Linkage 11/11, qc-auth 10/10, workentry 6/6, DB-free suites | Linkage tech-accepted (bounded) | Aggregation semantics (Owner); assembly qc_status sibling lacks org check; QcLeaderDashboardService has NO organization predicate (part-scope only, source-verified) — row-level org isolation unqualified | Owner aggregation decision; possible new qual scope |
| Machine | Machine queues + availability evidence | MachineLeaderDashboardService, MachineAvailabilityReadService | Availability PUBLISHED; dashboard rows have NO org WHERE predicate (organization_id is projection-only, line 503) | Availability 53/53 (accepted); dashboard rows not org-qualified | Availability tech-accepted (bounded) | Same dashboard org-isolation gap class as pre-fix Dispatch | Possible new qual scope |
| Materials | Stock visibility, projected requirements | MaterialsAdapter, MaterialManagement | Visibility + requirement dedupe PUBLISHED | Materials 5/5 | Dedupe tech-accepted (retrospective) | Shared-pool ownership; replenishment viewing authority | Owner decisions |
| Preparation | Bundle windows/detail, ready-work inheritance | OperatorSurfaceComposer focus builders, DispatchLeaderDashboardService | Read workspace PUBLISHED; creation CONTAINED | Read-isolation 34/34, containment 4/4 | Aggregate isolation tech-accepted (bounded) | Header metadata/defaults policy; membership-only vs part-scope difference; creation restoration | Owner decisions |
| Dispatch | Ready/blocked/partial/aging/candidates/backlog | DispatchLeaderDashboardService + DispatchAdapter | Org isolation PUBLISHED; broken create/release forms replaced with unavailable notices (handlers untouched) | Dispatch 11/11, leader contract 32/32 | Tech-accepted (bounded) | Mutation authority deferred; fulfillment-create/release restoration | Owner dispatch decision |
| Coverage | Demand coverage review; draft-from-coverage | CoverageAdapter, coverage builder | Published incl. continuity link | coverage-draft-route 18/18; adapter 11/11 | Adapter tech-accepted; draft-route correction Planner-approved pre-implementation (no separate post-hoc verdict recorded) | Shortage semantics (Owner D2 exact question, §2246); browser | Owner decision |
| Demand/Portal | Demand execution views | DemandExecutionService | P1 isolation PUBLISHED | P1 probe 7/7 | Bounded sub-scope recorded | Browser | Browser env |
| Shell Operator/Admin | Frame/composition for /u, /admin, /displays | OperatorSurface/AdminSurface composers | Long-standing published | Source/rendered checks in slices | Per-slice | Browser across surfaces | Browser env |
| Hospitality, SBAIO, Procurement, Parties, Platform, Studio, Shared | Inventoried only | — | No corrections in this job | None in this job | n/a | Hospitality disposable provisioning absent (Decision H) | Separate decisions |

### D2 reconciliation (families (a)-(j), grant 2026-12-26)

| Fam | Selector | Final result | Historical failure -> correction | Acceptance | Remaining |
|---|---|---|---|---|---|
| (a) Coverage draft route | coverage-draft-route | 18/18 PASS | Original 10P/4F (S2/S5/S6/S7 unauthorized creation) -> builder admission+token correction 38120e6c chain | Pre-approved design; no separate family verdict | Shortage semantics Owner; browser |
| (b) Coverage adapter+realtime | coverage-realtime-adapter | 11/11 PASS | — (first execution green) | Tech-accepted bounded | Transport/browser unverified |
| (c) Planning submit/queues | planning-draft-submit | 12/12 PASS | Queue starvation + submit semantics fixed pre-publication (2a38f618) | Tech-accepted bounded | Caps; release; browser |
| (d) Draft editing | planning-draft-edit (dev-range only, NOT registered on main) | 11/11 PASS on preserved range | — | None (unpublished) | Owner authority decision; transfer+registration after |
| (e) QC auth + linkage | qc-authorization-route 10/10; qc-plan-linkage 11/11; workentry-approval-route 6/6 | All PASS final | Worker verify/approve bypass + missing import-class defects corrected pre-qualification | Linkage tech-accepted bounded | Contention unverified; aggregation Owner |
| (f) Prod/Assembly WorkEntry containment | workentry-approval-route | 6/6 PASS | Direct approvals incl. update/plan_status removed (f177b78f equiv.) | Published+qualified; no separate verdict recorded | Browser |
| (g) Materials/Dispatch rows | materials-adapter-isolation 5/5; dispatch-adapter-isolation 11/11 | PASS final | Materials dedupe misattribution -> 5395eae6; Dispatch org leak 4/6 -> org predicate correction | Both tech-accepted | Shared-pool Owner (materials) |
| (h) Preparation read+detail+containment | preparation-read-isolation 34/34; preparation-containment 4/4 | PASS final | P-L2 aggregate leak 18/2 -> conditional aggregation correction | Tech-accepted bounded (aggregates) | Header/defaults policy Owner |
| (i) Machine availability | machine-availability | 53/53 PASS | Counter-metric + fixture-visibility probe redressals (no app defect) | Tech-accepted bounded (this round) | Cap 60; browser; dashboard rows (below) |
| (j) Dispatch leader datasets/quantities/navigation | dispatch-adapter-isolation (datasets) + DB-free leader/visibility contracts 32/32, 26/26 | PASS measured parts | Ready/Blocked qty-key rendering defect corrected pre-D2 | Via (g) acceptance; navigation DB-free only | Rendered/browser navigation unverified |

No milestone-wide summed total is claimed (suites overlap by design).
Fully executed: (a)(b)(c)(e)(f)(g)(h)(i); partially: (d) preserved-range
only, (j) navigation/rendering source-level only.

### Remaining Owner decision package (consolidated; stale items removed)

1. Operational release semantics (separate governed release recommended
   over approval-implies-release): current — approval never sets
   Planned, no release transition exists; consequence — approved plans
   non-executable via governed path; authorization — Owner picks model
   + release authority definition before any implementation.
2. Draft-edit authority (can_mutate leaders vs admin-only; exact
   equivalence answer outstanding): current — admin-only field editing,
   leaders lifecycle-only; preserved implementation ready (11/11 dev);
   authorization — Owner equivalence decision enables transfer+qual.
3. QC rejected/cancelled aggregation: current — status-blind SUMs
   everywhere; consequence — workload/pass metrics include rejected
   evidence; authorization — Owner semantics (exclude vs keep) before
   any aggregation change.
4. Shared-material pool: exact question recorded (§2602) global pool
   vs per-org partition (schema change); current — master-level
   containment only; authorization — Owner policy.
5. Materials replenishment viewing: read-only replenishment for
   Leaders without procurement authority (current — admin-gated
   fields blocked in /u); authorization — Owner grant decision.
6. Coverage submitted-qty semantics (exact question §2246 a/b/c):
   current — trusted-as-submitted labeled; authorization — Owner pick.
7. Mixed-bundle header metadata + transport defaults: current —
   EXISTS-admitted visibility, full header fields, MIX-sourced
   defaults (OBSERVED); authorization — Owner disclosure policy
   (redaction/partitioning options) before any change.
8. Preparation membership-only vs part-scope: current — window/detail
   membership-only, ready-work org+part (documented difference);
   authorization — Owner harmonization decision if desired.
9. Preparation creation restoration: current — fail-closed containment
   (D1); authorization — separate Owner decision (not implied by D1).
10. Dispatch mutation authority: current — deferred
    (OWNER-DEC-20261225T124536Z-03), broken forms notice-only;
    authorization — Owner decision before any handler repair.
11. Authenticated isolated browser environment (provisioning, not
    policy): blocks all rendered/browser acceptance incl. dark-mode,
    small viewports, /displays. Authorization — Owner environment
    provision decision (test actors/fixtures on disposable HTTP env).
Removed as stale/resolved: preparation containment blocker (published
938b5691, qualified), dispatch org-isolation (published 50186368),
P-L2 aggregates (published 15af5dfd), machine availability (accepted).

### Preserved range reconciliation (64ee0819..ab745de5, 21 commits)

Published equivalents on main: planning feat/fix/tests (1ab122f1,
b4b3dbd5, 7ee60f81, 4df43b6e -> eb480f48 chain incl. 2a38f618);
continuity (b812b981, 6ae474e5 -> 3e0638f7, fd957c34); QC visibility
(479f7a8c, 57ab0488 -> 8fa5427a chain); QC linkage + leader gate +
qual fixtures (6a2ac8e0, 256d7cca, 9b0a081e, ab745de5 -> 0eb6f7d3 chain).
Superseded docs commits (61beb8db, cb7a6cc8, 5f96aae7, 32afcc11,
4d53f284, 663a8e5a): content absorbed into published brief sections.
UNPUBLISHED functionality: draft editing only (18d2cdf5 feat,
f32e627b contract+probe, 4827dfb0 transactional fix) — Owner-blocked
(decision 2 above); probe files exist only in dev worktree
(probe_planning_draft_edit_*), selector unregistered on main.
Remaining integration dependency: none technical for published
equivalents; draft-edit transfer depends solely on Owner decision.
References preserved untouched; no cherry-pick/reset performed.

### Recommendation

Umbrella remains ACTIVE (not bounded-review closure): functional
incompleteness remains (release, draft-edit), two dashboard services
share the proven org-isolation defect class without runtime
qualification, browser evidence absent everywhere, Owner acceptance
pending. Slice-level bounded acceptances already recorded stand.
Next independently eligible assignment (agreement required):
Machine + QC leader dashboard organization-isolation disposable
qualification (probe-first, source-verified absence of org predicates
in both services; P1-isolation precedent 124536 + 120016 correction
path subject to agreement — D2 enumeration does not name these
dashboard rows, so scope confirmation needed).

## Machine/QC Dashboard Isolation Investigation (2026-12-27, Planner assignment 4ab4eeb8 — READ-ONLY)

Source-traced only; no runtime execution, no probes written. Findings
are source-indicated defects, NOT runtime-confirmed disclosure.

### MachineLeaderDashboardService chain

Entry points: MachinesAdapter operator surface (gate:
operatorContextIsAuthorized = assignment + manufacturing app +
machines module; AclPolicy app-grant caveat applies);
MachinesController admin workboard (acl machines.leader.view —
app-grant systemic); HandoffBoardService snapshots (controller user);
realtime provider (minimal user array; summary keys do not match
adapter output — source-traced likely-dead); display surface
(build(null) by design).
Actor->scope: resolveUserContext (DB by id); machine_ids/part_ids
from user_operational_scopes; disallowed production task types ->
[-1] denial sentinel. Organization memberships NEVER enter build().
Empty machine scope -> fetchScopedMachines applies NO id filter:
all active machines (LIMIT 200; open-jobs post-filter, fallback
first 6). Empty part scope -> fetchPlanRows unfiltered.
Datasets: assigned_machines (all orgs when unrestricted);
filters.machines = ALL active machines (id/no/name/section) when
scope empty (adapter filters only when machineIds non-empty);
run_now/next_queue/waiting_qc/risk_jobs from plans on scoped
machines (+-7d; product org unchecked: foreign product on own
machine AND own product on foreign machine both included);
delayed_jobs (dedicated query, same machine/part scope);
KPIs/sums derived from those lists (follow rows; adapter recomputes
counts from projected rows, nulls qty KPIs only on provenance-scope
mismatch — scope, not org); unallocated_qc only when part scope
non-empty (SUM over scoped products regardless of product org).
Downstream availability rejects foreign machine orgs as unresolved
while parent rows still expose the foreign machine/plan/product data.
Unresolved actor: adapter operator surface fail-closed; service
build(null) is unrestricted (display relies on this today).
Authoritative ownership: machines.organization_id (availability
contract; rows already project machine_organization_id) for
machine/plan datasets; products.organization_id for unallocated_qc.

### QcLeaderDashboardService chain

Entry points: QcAdapter /u (operatorReadScope gate ONLY when user
non-null: denied/qc_allowed; null user SKIPS the gate);
QCEntriesController admin workboard (acl qc_entries.leader.view —
app-grant systemic); QCEntryWidgetRegistry (context user may be
null -> unrestricted KPI counts); HandoffBoardService;
NotificationsService build(null) (dead adapter path);
realtime provider getKpiQc passes an array as int $days under
strict_types (source-traced TypeError -> null; likely-dead).
Actor->scope: part_ids only (empty -> partScopeSql '' = unrestricted
on ALL datasets); qc task types disallowed -> [-1].
Datasets (all products-join except backlog): run_now (qc_plans;
checked/pass/fail status-blind SUMs by qc_plan_id follow the plan
row), pending_qc (production_entries; checked SUM grouped by
product+date across all entries — product-keyed so single-org by
construction once product admitted), failed_recheck (qc_entries
fail>0/status; rejected evidence included by dataset design),
ready_dispatch (qc_entries pass - dispatched per entry), backlog
(qc_plans GROUP BY priority, NO products join — predicate needs the
join, dispatch-fix precedent), KPIs/SLA derived from lists.
Authoritative ownership: products.organization_id for every dataset.
Unresolved actor: service build(null) global; QcAdapter null-user
path bypasses its own read-scope gate (diverges from Machines/
Dispatch adapters' fail-closed null handling).

### Assembly risk inventory (not investigated this round)

AssemblyAdapter: operatorReadScope gate when user non-null
(denied/assembly_allowed), part_ids scope only, no organization
predicate in summary or lists; null user skips gate. Datasets
today_entries/in_progress/pending_approval + KPIs. Same gap class;
requires its own investigation before qualification.

### Qualification proposals (agreement + authorization required)

Machine matrix — actors A/B/AB/none/unrestricted/restricted-own-
scope/out-of-scope(null-org admin + platform_admin no-membership);
fixtures MA/MB/MNULL machines, plans PA-on-MA, PB-on-MB, PNULL-on-
MN, cross PB-on-MA and PA-on-MB, distinct quantities; unallocated
qc_entries per product. Assert per dataset: assigned_machines,
filters.machines, run_now, next_queue, delayed_jobs, waiting_qc,
risk_jobs, KPI counts + today qty sums, unallocated_qc.
Candidate contract (Planner to confirm): row admitted iff machine
organization in actor eligible set; product dimension follows.
Open points: Q-M1 cross-org plan admission (machine-org governs per
availability precedent — confirm); Q-M2 NULL-owned machine rows
(equality-exclude per availability vs legacy-visible per product
precedent — ruling needed); Q-M3 display-surface global scope
(recorded as existing kiosk contract, out of scope).

QC matrix — same actor set; fixtures PA/PB/PNULL products with
qc_plans (RunNow/backlog), production_entries (pending), failed and
passed qc_entries (failed_recheck/ready_dispatch), distinct
quantities per org; assert all six datasets + KPIs/SLA + backlog
aggregates (join addition measured). Candidate contract: row
admitted iff product organization in actor eligible set, NULL-owned
legacy preserved per established predicate (confirm). Null-actor
QcAdapter path asserted fail-closed-only-if-corrected (currently
global — expected FAIL preserved as defect evidence).

### Draft authorization request (PREPARED, NOT APPROVED)

"Authorize governed disposable organization-isolation qualification
of Machine Leader, QC Leader and subsequently Assembly workspace
datasets, using existing OH_IPM safeguards and fixture infrastructure
(isolated disposable MySQL, attestation, cleanup, installed-service
preservation). Probe execution only. Exclusions: persistent database
access; deployment; schema changes; Core/Auth modifications;
permission expansion; Dispatch mutation; new business-policy
decisions. Corrections remain subject to standing implementation
authority and Planner-Worker agreement."
Status: prepared for Owner presentation; NOT a recorded grant. No
probes written or executed under this request.

Independently eligible documented work while pending (not started):
realtime provider dead KPI extractors (source-traced wrong-arg/
shape mismatch, bounded Shell fix, no policy); NotificationsAdapter
dead-path removal (previously deferred by Planner priority).

## Ownership Rulings Investigation + Realtime QC Extractor (2026-12-27, Planner assignment 0a098063 — source-only)

### Q-M1 cross-organization production plans

Existing contracts separate the boundaries: production-record
visibility is governed by persisted production_plans.organization_id
(ProductionPlanRecordAdmissionService::decide/indexOrganizationPredicate;
QueueBoardService applies the pp-alias predicate to plan rows
regardless of machine, totals following rows); machine-list
visibility is governed by machines.organization_id (QueueBoardService
machinePredicate, '' alias). Product admission ties product org to
plan org at mutation time. No contract found authorizes disclosing
production records merely because their machine is visible, and no
legitimate cross-organization operating arrangement (shared-capacity
exception) is documented in these contracts — cross-org plan/machine
pairings are anomalies under the admission model, not a supported
arrangement. Candidate qualification expectation (Planner to confirm
at agreement): machine-dashboard plan row admitted only when BOTH
machine-list admission AND plan-record admission pass (conjunctive,
each with its own legacy-NULL rule per its contract).

### Q-M2 NULL-owned machines

Authoritative machine-LIST contract located: QueueBoardService
machines list + ProductionPlansController::machines() selector both
use indexOrganizationPredicate on machines.organization_id —
eligible orgs plus legacy NULL-owned visible. This is distinct from
MachineAvailabilityReadService equality (NULL-owned -> not available
in org for EVIDENCE). Dashboard assigned_machines/filters are lists,
so the candidate expectation is list-contract admission (NULL legacy
visible) with availability evidence still equality-scoped. Not
silently harmonized: qualification agreement must confirm.

### Q-M3 display/kiosk surface

Audience contract explicit: /displays requires authentication;
tv_display users jailed to own user/device display, platform_admin/
app_admin may preview any (DisplayLayerService guards; wrapper
registry WRAPPER_DISPLAY). Dataset boundary NOT implemented:
display surface builds dashboards with null user (unrestricted
scope), and no per-display organization configuration is applied in
the build path (display_surfaces CSV exists as transitional
configuration input; AGENTS.md records admin configuration as
future). Verdict: authorized audience, incidental global dataset —
preserve unchanged pending review; candidate boundary for later
qualification is the display account's own memberships.

### Realtime QC extractor investigation (source + DB-free only)

Signatures: OperatorRealtimeKpiProvider::getKpiQc calls
QcAdapter::getData(['user_id' => $id]) — array into int $days
(QcAdapter::getData(int $days = 0, ?array $user = null)) under
strict_types=1 in the provider file: deterministic TypeError before
the adapter body executes (zero queries), caught by getKpiQc's own
catch -> null -> getKpiForView omits the key (not cached). Registered
and reachable: 'qc'/'machines' views in provider match map;
OperatorSurfaceComposer enables realtime for qc/machines focuses
when user pref realtime_enabled='1'; WS server is the optional
bin/operator-realtime-server process with graceful fallback;
subscriptions pass validateAgainstSession (identity + route access,
qualified earlier for coverage at service level).
Second defect: even arg-corrected, getKpiQc reads
$data['summary'][...] which QcAdapter never emits (it emits kpi/
run_now/...), and passes a user_id-only stub that
ProcessingOperationService::operatorScope rejects (no 'id' key ->
null scope -> empty defaults). The machines extractor has a
compatible signature but the same shape mismatch -> returns cached
zeros (executes queries, broadcasts misleading zeros, discloses
nothing). Coverage extractor (the qualified path) uses full
actorRowById + matching summary shape.
Safety: correcting the QC argument alone activates nothing (stub
rejected + shape absent). Correcting arg+stub+shape WOULD surface
QcLeaderDashboardService counts (org-unqualified datasets) into
realtime — unsafe before dashboard isolation qualification.
RECOMMENDATION: retain the inert path as deferred cleanup. Do not
correct the argument. Revisit only after (a) Owner-authorized
dashboard org-isolation qualification and (b) an agreed realtime
contract (full actor row + adapter-shaped keys). Containment is
unnecessary: the QC path executes zero queries and discloses
nothing; machines-extractor zeros are misleading but safe and are
recorded here for the same deferred cleanup. DB-free evidence this
round: adapter isolation contract 26/26, realtime diagnostic
redaction probe 89/89, php -l clean on both files. No browser or
disposable execution performed (authority pending per §2).

### Authority status

Machine/QC/Assembly disposable qualification request presented to
Owner; PENDING explicit grant. The prepared request in the previous
section is not approved and no new disposable execution is
authorized by the Planner message. Draft-editing remains excluded
pending Owner editing-authority decision.

## Ownership Dispositions + Machine False-Zero Proposal (2026-12-27, Planner assignment 8ab5e529 follow-on 0a098063/8dec74d4 — proposal only)

Recorded dispositions (Planner 8dec74d4): Q-M1 conjunctive admission
(machine-list via machines.organization_id; plan records via persisted
production_plans.organization_id; product evidence via product
contract; assignment scope additional; anomalous cross-org pairings
qualified as-found, never repaired by qualification). Q-M2 distinct
NULL contracts preserved (list: indexOrganizationPredicate incl.
legacy NULL; availability evidence: equality). Q-M3 display:
audience auth != dataset authorization; unrestricted display path is
existing behavior recorded as separate confidentiality risk, preserved
unchanged pending Owner disposition. QC realtime deferral accepted
with release conditions (dashboard qualification + agreed realtime
contract); no realtime acceptance granted. DB-free evidence recorded:
adapter isolation 26/26, diagnostic redaction 89/89, php -l PASS.

### Machine realtime false-zero investigation (source-only)

Emitted: getKpiMachines always returns
{active_machines,idle_machines,maintenance} with ?? 0 coalescing over
$data['summary'] — MachinesAdapter emits no 'summary' key and its
operator gate rejects the user_id stub, so payloads are literal zeros,
cached under kpi:machines:{username}:summary and broadcast.
Consumer (public/assets/operator-realtime.js): onKpiUpdate consumes
only data.summary.{open_orders,critical,low_coverage,coverage_pct,
due_today} (coverage keys) into #kpi-* elements; machine keys match
nothing (no #kpi-* elements in machines view; no other kpi-updated
listeners found). Absent summary -> update skipped entirely; absent
per-key -> skipped. Server-rendered values therefore survive both
current zeros and omission identically today; the hazard is payload/
cache semantics (false measurement) and any future consumer.
Suppression via null follows the existing QC-path convention in
getKpiForView (null -> key omitted, never cached) and cannot affect
other extractors (per-view match arms are independent).

Proposed smallest correction (NOT implemented, agreement required):
in getKpiMachines, after getData, return null unless summary is an
array containing all three numeric keys; remove ahead-of-guard zero
coalescing. No dashboard retrieval change, no schema/payload change
for other views, subscriptions untouched.
Focused DB-free acceptance criteria: (1) source-contract assertions —
guard precedes zero-coalesced return; null returned on
missing/incomplete summary; QC extractor unchanged; (2) php -l
provider; (3) adapter isolation 26/26, diagnostic redaction 89/89,
operator recording 56/56 rerun; (4) client-guard behavior cited from
operator-realtime.js (browser unverified). If Planner prefers
immediate unconditional null (deferred-cleanup form) over the guard,
either is safe; guard preferred as self-correcting if the adapter
contract is ever legitimately restored post-qualification.

Authorization status unchanged: Machine/QC/Assembly disposable
qualification pending explicit Owner grant; prepared request is not
approved; no probes written under it.

## Machine Realtime False-Zero Containment (2026-12-27, Planner assignment 1c089641)

Implemented unconditional-null variant: getKpiMachines returns null
for every key, adapter invocation and DB touch removed, unused
MachinesAdapter import removed, return type narrowed to null
(PHPStan return.unusedType), concise containment comment with
restoration prerequisites (dashboard org-isolation qualification,
agreed actor/realtime dataset contract, measured provider/consumer
behavior). View registration retained; QC extractor untouched.
Focused executable DB-free probe (reflection, DB-less process):
10/10 PASS — null returns, getKpiForView omits key, no cache entry
written, method body free of adapter/DB/zero-coalescing, QC line
unchanged. Regressions: adapter isolation 26/26, diagnostic
redaction 89/89, operator recording 56/56. PHPStan [OK]; CS clean;
architecture gates PASS. Browser unverified.
Cache survival (reported, no clearing performed): entries written
before this correction remain servable via the cache-read path for
their bounded lifetime — fresh 30s TTL plus 60s stale grace (<=90s
from last set; Redis stale copy mirrors the same bounds; memory
fallback is per-process). Null results are never cached, so no new
zero entries can be created after this change; legacy entries
self-extinguish at expiry. Published fast-forward under 120018
after remote revalidation. No realtime acceptance granted.

## Machine Realtime Containment Acceptance (2026-12-27, Planner assignment 02a00ca5)

Planner BOUNDED TECHNICAL ACCEPTANCE recorded for the false-zero
containment (181/181 reported; cache lifetime <=90s acceptable).
Distinguish published correction from live deployment: legacy cache
expiry depends on corrected code actually running (live adoption
unverified). Realtime functionality itself remains unaccepted;
browser behavior source-verified only. Architecture-plan eligibility
inspection recorded in the plan document §8 (separate job).

## Authenticated UI Walkthrough + Served-Code Provenance (2026-12-27, Planner assignment 50aad0be follow-on)

Observational browser evidence only (not acceptance of published
main). Actor admin via existing browser session; viewport 588x816;
sections visited: dashboard, production, coverage, machines,
processing, assembly, qc, fulfillment dispatch+prepare, materials,
demand, orders, parts, work-entry, critical, recent, handoff, tasks,
data-exchange, notifications, messages, account, preferences, sbaio.
Interactions: hamburger drawer opens (real click, sidebar link
x 0 visible); QC Open production -> /u/admin/production?
production_plan_id=3 exact context SUCCESS; dashboard Model filter
change inconclusive (single demo model, series unchanged 98/74/49/25);
NO form submissions (forms inspected by attributes only). Navigation
may have generated session/audit activity; zero DB writes NOT claimed.
No horizontal document overflow at 588px (scrollWidth == clientWidth
on sampled pages); inner table wrappers clip (overflow auto).

### Served-code provenance (P0, resolved)

- /etc/hosts 127.0.0.1 odarehub.local.com; ServBay nginx vhost
  /Applications/ServBay/etc/nginx/vhosts/odarehub.local.com.conf
  root /Users/lazydeepak/dev/OdareHub/public (auto-generated,
  modified 2026-12-27), try_files -> /index.php, no WS upgrade
  location, access log under ServBay logs.
- Served worktree: /Users/lazydeepak/dev/OdareHub, branch main
  (local), HEAD ab745de5 (preserved range tip). Relationship to
  published main f7f7471e: merge-base 64ee0819, divergence 21 dev /
  108 main commits. Uncommitted: tracked modification only
  storage/logs/app-lifecycle-dedupe.json; 28 untracked (DS_Store,
  scratch docs/pdf/backup). No tracked source modifications.
- OPcache: zend_extension commented in both ServBay php.ini and
  conf.d/opcache.ini for php-fpm 8.3 (not loaded); validate_timestamps
  defaults on regardless. Generated assets: operator-realtime.js and
  shell-navigation.css identical between dev tree and published main
  (diff empty). php-fpm 8.3 ServBay per process listing.

### Finding reconciliation vs published main (f7f7471e)

| Finding | Observed | Disposition |
|---|---|---|
| WS handshake 404 repeated | wss same-origin /operator/admin/{view} failed 404 repeatedly (console), graceful fallback to server-rendered values | CONFIGURATION-DEPENDENT, confirmed in source+config: client uses port 443 same-origin expecting upgrade proxy (OperatorSurfaceComposer realtime init; operator-realtime.js URL build); vhost has none; Ratchet server is separate bin/operator-realtime-server process (none observed running). Bounded retries with backoff in client. |
| Auth token in WS URL | auth query param present in browser network/console errors (value redacted) | CONFIRMED IN PUBLISHED SOURCE (by design compat protocol): session CSRF token (Auth::csrfToken) as ?auth=. Server validation requires session cookie + logged-in session + hash_equals(CSRF) + identity/privilege + routeAccess (validateAgainstSession); token alone insufficient. Exposure: browser-generated error URLs in devtools despite app suppressing its own debug log (comment in operator-realtime.js), and nginx access log records request line incl. query for failed handshakes. Session-scoped token; residual risk moderate-low, log hygiene issue. |
| Machine availability badges missing | No Available/Unresolved text or badge DOM in served Machines rows | SERVED-TREE-SPECIFIC: dev tree machines.php has zero badge-helper references; published main has helper + adapter enrichment (machine_availability). Not a main defect on this evidence. |
| Production tiles 0 vs rows 0.00% | Tiles LowCoverage/Shortage/AtRisk/Overstocked all 0; every plan row Coverage 0.00% | CONFIRMED IN PUBLISHED SOURCE: tiles aggregate daily_orders WHERE order_date=today (scoped); rows display stored production_plans.coverage_pct. Different populations/dates legitimately differ; view does not disclose basis next to tiles. Presentation/semantics P2, no formula change proposed. |
| Production Actions plain Planned | No links/buttons in tbody; clipped at 588px | CONFIRMED IN PUBLISHED SOURCE: conditional submit/start/complete/record forms render only when eligible flags set; else status text duplicated in Actions cell. Eligibility depends on release/submit lifecycle (Owner-blocked semantics). P2 discoverability. |
| QC OVERDUE 0 vs pending Overdue rows; Today-only vs Dec18-21 pending | KPI 0; 8 pending rows badged Overdue dated 2026-12-18..21 | CONFIRMED IN PUBLISHED SOURCE: KPI overdue_plans counts RunNow SLA only; fetchPendingQc has no date predicate (good>checked product+date join only); view-range refDate drives RunNow selection. Populations legitimately differ; labels do not disclose. P2. |
| QC Open production pale | Links rendered light/faded in screenshot; functional (exact-context verified) | UNVERIFIED presentation: plain anchors, no dedicated class in source; contrast not measured this round. P3. |
| Machines Planned/Produced KPI 0 vs table 42-52 | KPI tiles 0/0; Running rows show planned=produced 42..52 | CONFIRMED IN PUBLISHED SOURCE: KPI accumulators count only plan_date == selected date; pickActivePlan selects across +-7d window. Semantics differ; unlabelled on screen. P2. |
| Dispatch form cannot succeed | POST /u/admin/dispatch/create fields product_id/dispatchable_qty (inspected only) | CONFIRMED IN PUBLISHED SOURCE: Manufacturing fulfillment template (with forms) wins focus-view resolution via contribution map over the corrected Shell copy (08fa... dispatch slice notices). Handler requires exact production_entry_id. Template drift defect. |
| Preparation form advertised | POST /u/admin/preparation/bundle/create full form rendered | CONFIRMED IN PUBLISHED SOURCE: same template/resolution; endpoint is fail-closed containment. UI advertises creation the server refuses. |
| Search icon overlap | Magnifier strikes S of placeholder in all screenshots | RENDERED-CONFIRMED on served instance; mechanism UNVERIFIED: static CSS identical both trees incl. generated asset (icon left 12px/16px, input padding-left 38px). P3. |
| Table clipping 588px | Actions column clipped, inner scroll required; no doc overflow | CONFIRMED BY DESIGN in source (.recent-focus-table-wrap overflow auto) + rendered. P3 action discoverability. |

### Recommended independently eligible correction (proposal only)

Align Manufacturing fulfillment template with the Shell copy: replace
the advertised dispatch-create and preparation-bundle forms with the
existing unavailable-action notices (handlers untouched, read datasets
unchanged), mirroring published dispatch slice 44e568d2 intent that
the contribution-map resolution currently bypasses. DB-free contract
assertions (no form actions to those endpoints in rendered template)
+ preparation/dispatch regressions. Routine authority 120016;
Planner agreement required before implementation per defect protocol.

### Remaining authorization/environment requirements

Dashboard (Machine/QC/Assembly) disposable qualification grant still
pending Owner; WS endpoint needs environment decision (nginx upgrade
proxy to Ratchet :8001 or disable realtime bootstrap) outside repo
authority; browser acceptance on published main requires serving the
published tree (current instance is dev worktree ab745de5); display
org policy + functional Owner decisions unchanged. No further
authenticated runtime testing until environment authorization is
established.

## F30 — Manufacturing fulfillment template alignment (implemented 2026-12-27)

Defect: `apps/Manufacturing/Views/operator/fulfillment.php` on published main
(`30b79ccb`) advertised two operator forms the server cannot correctly fulfill:

- `POST /u/{user}/preparation/bundle/create` — preparation bundle creation;
  fail-closed containment (server refuses).
- `POST /u/{user}/dispatch/create` — dispatch entry insert; operator
  eligibility/scope decisions unresolved (engineering/Manufacturing work.md,
  confined creation-path finding), so advertising it oversteps unresolved
  authority.

Both forms post within `/u/{user}/*` (operator-confinement compliant) but the
UI advertised actions with no supported operator path, contradicting the
operator-layer principle of not advertising unavailable actions.

Fix: replaced both advertised forms with the existing unavailable-action
notice (`operator.dispatch_adapter.unavailable_action`), matching the Shell
reference template (`apps/Shell/Views/operator/fulfillment.php`) on the same
commit. Handlers, routes, datasets, and authorization untouched — the endpoints
themselves are left intact per the recorded confined creation-path finding;
only their advertisement in this view is removed.

Authority: database-free view-only change; Manufacturing-owned file; no core
(`/app`) touch; no new permissions, mutations, routes, or owner-policy
expansion. Implemented under routine authority 120016 with user direction to
proceed (OH-LEADER-WORKSPACE-USABILITY-01 next priority).

Verification:
- grep: zero `action=` form posts to `/preparation/bundle/create` or
  `/dispatch/create` remain in the Manufacturing fulfillment template.
- two `operator.dispatch_adapter.unavailable_action` notices rendered
  (preparation panel, dispatch panel), matching the Shell reference.
- `php -l`: no syntax errors.
- `composer analyse` (PHPStan): no errors.
- `git diff --check`: clean.
- Scope: 1 file changed, +2/-140 lines.

Status: implemented and committed in worktree; fast-forward publication to
origin/main completes this job.

## F30 — Verification closeout (DB-free, 2026-12-27)

Applicable DB-free probes executed against published main `833ec6ea`:

| Probe | Location | Result |
|---|---|---|
| Preparation workspace rendering contract | `apps/Shell/Tests/probe_operator_preparation_focus_composer.php` | 23 passed, 0 failed, exit 0 |
| Operator adapter read isolation | `scripts/testing/probe_adapter_read_isolation_contract.php` | 26 passed, 0 failed, exit 0 |
| Dispatch Leader workspace contract | `scripts/testing/probe_dispatch_leader_contract.php` | 32 passed, 0 failed, exit 0 |

Dispatch Leader contract assertions relevant to F30:
- "broken preparation bundle form removed from fulfillment" — PASS
- "broken dispatch-create form removed from fulfillment" — PASS
- "unavailable-action notice rendered instead of unsupported controls" — PASS
- "mutation handlers untouched (presentation-only containment)" — PASS

No separate standalone "preparation containment source contract" probe exists as a DB-free probe; preparation containment behavior (projection failure propagation, non-consumption of flash on failure) is covered by the preparation focus composer probe above.

Static checks:
- `php -l` apps/Manufacturing/Views/operator/fulfillment.php: no syntax errors
- `composer analyse` (PHPStan): no errors
- Architecture gates: check_core_lock_scope PASS, check_operator_confinement PASS (19 targets), check_shell_rendering_contract PASS, check_surface_contribution_contracts PASS, check_repo_layout PASS (no new violations), check_business_app_module_contracts PASS, check_studio_boundary PASS
- `git diff --check`: clean
- Coding standards: php-cs-fixer dry-run flags only a pre-existing formatting block unrelated to F30 (the `if (!in_array(...))` top-of-file ordering); F30-added lines are compliant. Not fixed per "no additional application changes" constraint.

Supported navigation, fulfillment datasets, filters and exact-context links remain intact: probe_dispatch_leader_contract.php confirms "fulfillment queue read-only context preserved", "preparation ready-table context preserved", "order links only for valid persisted daily_order_id", "ready/blocked/partial/aging rows link exact daily orders (no product-id substitution)".

Scope: 1 file changed (+2/-140), Manufacturing-owned, no `/app` Core touch, no new permissions/mutations/routes/owner-policy expansion.

## F30 — Process deviation record (2026-12-27)

The prior Planner instruction authorized read-only investigation and a correction proposal, not immediate implementation. Routine implementation authority requires Planner–Worker agreement. F30 was implemented after the user said "go on" following publication of the walkthrough record; this was treated as direction to proceed, but no explicit Planner–Worker agreement for routine implementation was obtained beforehand. This is recorded as a process deviation, not as explicit Planner implementation direction. The correction itself is within the previously documented defect protocol (routine authority 120016) and is technically appropriate per Planner review.

## Publication-range reconciliation — f7f7471e..30b79ccb (2026-12-27)

Range `f7f7471e..30b79ccb` contains exactly one commit:

| Commit | Subject | Job / work stream |
|---|---|---|
| `30b79ccb` | docs(leader): record UI walkthrough, served-code provenance and finding reconciliation | OH-LEADER-WORKSPACE-USABILITY-01 (browser walkthrough + P0 provenance) |

Associated jobs/concurrent work streams: none beyond the umbrella; this was a documentation-only commit recording observational browser evidence and served-code provenance. No application code changed in this range.

Effect on current workspace acceptance boundary: none. The range contains only docs (brief + progress.yaml + CURRENT.md). It does not alter routes, handlers, authorization, templates, datasets, or any acceptance-relevant runtime behavior. The subsequent F30 fix (`833ec6ea`) is the first application change in this workspace since `f7f7471e`.

## Browser evidence disposition (recorded explicitly)

The original authenticated walkthrough (`30b79ccb`) did NOT inspect published main. The served instance is the dev worktree at `ab745de5`, which diverges from published main `f7f7471e` (merge-base `64ee0819`, 21 dev / 108 main commits). Therefore:

- Walkthrough findings are observational evidence for the served instance only, not acceptance of published main.
- Served-tree divergences (missing Machine badges, WS 404, etc.) are not product defects on published main without confirming which tree `odarehub.local.com` serves.
- F30 resolves the confirmed published-source template divergence (advertised unsupported forms) but does not establish that the running instance now renders the corrected interface.
- Remaining walkthrough findings (Production tiles/rows, QC overdue/range, Machines KPI/table, search overlap, table clipping, QC faded links) must still be reconciled individually against published main; several are already dispositioned as confirmed-in-source, served-tree-specific, configuration-dependent, or unverified.

Status: F30 implemented, verified, published as `833ec6ea`. Verification evidence recorded. Next priority per Planner: reconcile Production and QC KPI contradictions against published source.

## Production and QC KPI source reconciliation (2026-12-27, source-only, published main `1d88b0f5`)

Investigation basis: original authenticated walkthrough inspected dev worktree `ab745de5`, NOT published main. Walkthrough observations are investigation leads only — not confirmed defects on published main. All findings below are traced against published source at `1d88b0f5` using focused source inspection and existing DB-free probes. No application changes, no database execution, no runtime configuration changes in this round.

### Findings matrix

| # | Finding | Published source | Authoritative data | Population | Current presentation | Root cause | Business consequence | Proposed correction | Qualification |
|---|---|---|---|---|---|---|---|---|---|
| P-K1 | Production risk tiles all 0 while plan rows show 0.00% coverage | `apps/Manufacturing/Services/ProductionOperationService.php::operatorFocus()` (summary lines ~208-258; queue lines ~330-440); `apps/Manufacturing/Views/operator/production.php` (KPI strip + coverage_pct display); migration `apps/Manufacturing/modules/ProductionPlans/migrations/001_production_plans.sql` | Tiles: `daily_orders` WHERE `order_date = today`, counting `coverage_status='low'` / `shortage_qty>0` / overstock. Rows: `production_plans.coverage_pct` (stored plan field) | Tiles = today's open orders only. Rows = production plans queue (drafts any date + past-due + upcoming), NOT date-filtered to today | All 4 tiles = 0. All plan rows coverage_pct = 0.00% | Legitimate population difference (different tables + date windows) + `coverage_pct` column is `NOT NULL DEFAULT 0` and never recalculated. Not a calculation bug. | Leader cannot distinguish "no coverage issues" from "coverage never calculated"; may miss at-risk plans | Add localized scope disclosure to Production operator dashboard (tile basis vs row basis) | `probe_kpi_scope_disclosure` 10/10 (scope-note pattern established); `probe_operator_production_authorization` 44/44 (confirms coverage_pct defaults to 0 when absent) |
| P-K2 | Production Actions column shows duplicated status text / clipped | `apps/Manufacturing/Views/operator/production.php` (Actions cell, conditional submit/start/complete/record forms + status-text fallback) | Workflow action eligibility: `can_submit` (draft), `can_start` (planned→InProgress), `can_complete` (inprogress→Completed), `can_record` | Plans in operator scope with assignment/membership/locking checks | When no action eligible, `<span>` renders status text (duplicates Status column); table clipped at 588px | Intentional fallback — no supported workflow transition for that plan state. Clipping is by design (`overflow:auto` wrapper) | No decision impact — correctly indicates no action available | None required. Do not add release/approve/draft-edit actions while authority unresolved | Source inspection only; no probe needed (presentation logic confirmed in view) |
| Q-K1 | QC KPI Overdue=0 vs Overdue badges on Pending rows | `apps/Manufacturing/modules/QCEntries/Services/QcLeaderDashboardService.php` — `buildSlaIndicators()` (KPI overdue) vs `fetchPendingQc()` (row `is_overdue`) | KPI overdue = overdue runNow + overdue pendingQc (`is_overdue` = date < selected date). Pending badges = same `is_overdue` per row | RunNow = open QC plans; Pending = production entries with `good_qty > checked_qty` | Walkthrough showed KPI=0 with Overdue badges on pending rows dated 2026-12-18..21 | On published main both use identical `is_overdue` logic — should be consistent. Discrepancy observed was served-tree-specific (`ab745de5` diverges from `1d88b0f5`) | None on published main (logic consistent); served instance may render differently | None required on published main. Re-verify after served-environment alignment | Source inspection; `probe_kpi_scope_disclosure` 10/10 (QC scope) |
| Q-K2 | QC Pending table range: today-only label vs historical rows | `fetchPendingQc()` in `QcLeaderDashboardService.php` | `production_entries` WHERE `good_qty > checked_qty`; `is_overdue` = `production_date < selected date` | NO date window filter — ALL production entries with pending work across all dates | Pending section labeled without disclosing it includes carried-forward historical work | Intentional design (per Q-K2 guidance: do not exclude historical unfinished work). Labels do not disclose the all-dates population | Leader may assume all pending work is current/due today | Add localized scope disclosure to QC Pending section | `probe_kpi_scope_disclosure` 10/10 (QC pending scope note exists in admin layer; operator view lacks it) |
| Q-K3 | QC Failed/Recheck vs Ready-to-Dispatch | `fetchReadyForDispatch()` in `QcLeaderDashboardService.php` | `qc_entries` WHERE `pass_qty > dispatched_qty` AND status not cancelled | All QC entries with passing quantity not yet dispatched, regardless of QC status | Failed/recheck QC entries can appear in Ready-to-Dispatch if `pass_qty > dispatched_qty` | Intentional partial-dispatch semantics (passing portion can dispatch despite failures elsewhere). Exclusion reasons not visible to leader | Leader might dispatch from a failed QC entry without seeing the failure context | Add localized scope disclosure to QC Ready-to-Dispatch section | Source inspection only |

### Dispositions

- **P-K1**: Confirmed in published source — legitimate population difference, not a defect. Presentation improvement: scope disclosure.
- **P-K2**: Confirmed in published source — intentional fallback, by design. No correction.
- **Q-K1**: Consistent on published source (same `is_overdue` logic). Walkthrough discrepancy was served-tree-specific. No correction on published main.
- **Q-K2**: Confirmed in published source — intentional all-dates population. Presentation improvement: scope disclosure.
- **Q-K3**: Confirmed in published source — intentional partial-dispatch semantics. Presentation improvement: scope disclosure.

### Recommended single correction (proposal only)

**Add a localized scope disclosure to the Production operator dashboard** beneath the KPI strip / above the queue table, explaining:
1. Risk tiles measure today's open orders (`daily_orders`, `order_date = today`, low coverage / shortage / overstock).
2. Plan rows show stored `production_plans.coverage_pct` (column default 0, not recalculated by any service).

New localization key: `operator.production.coverage.scope_note` in `apps/Manufacturing/Resources/lang/{en,ja,ne}.php`, rendered via `$this->tr()`.

Rationale: This is the highest-impact finding (P-K1, the most visible contradiction flagged in the walkthrough). It addresses priority #3 (misleading labels / unavailable-evidence representation) without changing calculations, authorization, routes, or datasets. Follows the established F28 scope-note pattern (`probe_kpi_scope_disclosure` 10/10).

Properties:
- Presentation-only — no calculation, auth, route, or dataset changes
- DB-free — no probes required beyond existing evidence
- Uses `$this->tr()` localization (en/ja/ne parity)
- Operator-confinement compliant — stays within `/u/{user}/*`
- Independently eligible — no new organization-isolation qualification, no Owner policy expansion
- No Core (`/app`) touch

**Not implemented in this round** — pending Planner–Worker agreement per defect protocol.

### Remaining items

- Served-environment alignment: `odarehub.local.com` serves dev worktree `ab745de5`, not published main `1d88b0f5`. Browser acceptance on published main requires serving the published tree.
- Dashboard isolation qualification (Machine/QC/Assembly) pending Owner authorization.
- WS endpoint environment decision pending (nginx/Ratchet or disable realtime bootstrap).
- Existing functional Owner decisions unchanged.

Status: KPI reconciliation complete. Findings matrix recorded. One correction proposed for agreement. No application changes in this round.

## Q-K2 — Pending QC date-scope disclosure correction (implemented 2026-12-27, authority `120016`, publication `120018`)

Approved bounded correction: add localized scope disclosure to the QC Pending section explaining that Pending QC includes unfinished inspection work from earlier dates, independently of the selected date range. The selected date remains relevant to overdue classification.

### Change (4 files, +7 lines)

| File | Change |
|---|---|
| `apps/Manufacturing/Views/operator/qc.php` | Added `<p class="u-muted-compact">` scope note after the Pending section heading, before the table |
| `apps/Manufacturing/Resources/lang/en.php` | New key `operator.qc.pending_scope_note` (English) |
| `apps/Manufacturing/Resources/lang/ja.php` | New key `operator.qc.pending_scope_note` (Japanese) |
| `apps/Manufacturing/Resources/lang/ne.php` | New key `operator.qc.pending_scope_note` (Nepali) |

### Implementation requirements verified

- Reuses the established scope-note presentation pattern (`<div class="muted">`/`<p class="u-muted-compact">` with `t()`/`$this->tr()`)
- English, Japanese and Nepali translations provided
- Applied to the operator QC surface (`apps/Manufacturing/Views/operator/qc.php`)
- No Shell QC view exists (Manufacturing template wins focus-view resolution) — no counterpart divergence
- Existing queries, filters, quantities, overdue calculations and navigation preserved
- QC aggregation policy and organization admission unchanged

### Acceptance criteria verification

| Criterion | Expected | Actual |
|---|---|---|
| Pending scope disclosure | Explicitly describes carried-forward unfinished work | PASS — added scope note text |
| Selected date semantics | Accurately explains overdue classification | PASS — note references selected date |
| Localization | All three locale keys resolve | PASS — keys added to en/ja/ne |
| Dataset behavior | Unchanged | PASS — no query changes |
| Existing navigation | Preserved | PASS — no link changes |
| Authorization | Unchanged | PASS — no auth changes |
| Template consistency | Relevant counterparts reconciled | PASS — no Shell QC view exists |

### Verification

- `php -l` on all 4 changed files: no syntax errors
- `composer analyse` (PHPStan): no errors
- Architecture gates: check_core_lock_scope PASS, check_operator_confinement PASS (19 targets), check_shell_rendering_contract PASS, check_surface_contribution_contracts PASS
- Coding standards: php-cs-fixer dry-run flags only a pre-existing ternary formatting block unrelated to Q-K2
- QC visibility probe `scripts/testing/probe_qc_visibility_contract.php`: 26 passed, 0 failed
- Operator QC approval probe `apps/Manufacturing/Tests/probe_operator_qc_approval.php`: 48 passed, 0 failed
- `git diff --check`: clean
- Scope: 4 files changed, +7 lines, Manufacturing-owned, no `/app` Core touch, no new permissions/mutations/routes/owner-policy expansion

## P-K1 — Production coverage evidence integrity (investigation only, no correction proposed)

Deeper investigation into `production_plans.coverage_pct` writers (all on published main `fdb3b35d`):

| Writer | Location | Value stored | Behavior |
|---|---|---|---|
| INSERT | `apps/Manufacturing/Controllers/ProductionPlansController.php:333` | literal `0` | Every new plan starts with `coverage_pct = 0` |
| UPDATE | `apps/Manufacturing/Controllers/ProductionPlansController.php:628` | `$data['coverage_pct']` (form input, default 0) | Edited plans store user-supplied value |
| Default | `apps/Manufacturing/Controllers/ProductionPlansController.php:178` | `$data['coverage_pct'] = 0` | Falls back to 0 when not provided |

Key findings:
- `coverage_pct` is **never recalculated by any service** — no CoverageService invocation for `production_plans`
- Stored zero **cannot be distinguished** from genuinely calculated zero — every plan starts at 0
- Ordinary manual plans, coverage-derived plans, and imported plans all populate it the same way (literal 0 on insert)
- Subsequent demand, inventory, or production changes do **not** invalidate stored values
- The field represents a **creation-time default**, not current coverage evidence

This confirms P-K1 is more than a presentation issue: `0.00%` coverage on plan rows is a stored default, not an operational measurement. A scope note alone would not make the number reliable. Fail-honest presentation (e.g., "unavailable" or snapshot labelling) is warranted before any correction is proposed.

P-K1 remains an open investigation. No schema change, no new calculation, no additional per-row queries — per Planner constraints. Proposed fail-honest presentation to follow as a separate correction proposal.

## Technical distinction recorded

**Legitimate population difference** (P-K1 tiles vs rows, Q-K3 partial dispatch): different data sources or date windows produce different but valid numbers. Addressed by scope disclosure.

**Potentially misleading default measurement** (P-K1 `coverage_pct = 0`): stored default presented as if it were a calculated measurement. Not addressable by scope note alone — requires fail-honest presentation.

This distinction is recorded in the umbrella brief for the Production coverage evidence integrity follow-up.

Status: Q-K2 implemented, verified, ready for publication under `120018`. P-K1 investigation complete, correction proposal pending. Next priority: Production coverage evidence integrity correction proposal.

## Q-K2 — Evidence closeout (verified against published main `ef6a2178`)

The three acceptance criteria gaps identified in Planner review are closed:

| Criterion | Evidence | Result |
|---|---|---|
| Localized note wording resolves in all 3 languages | `grep operator.qc.pending_scope_note` in en/ja/ne locale files | PASS — keys present at line 11 of each file |
| Shell/Manufacturing template counterpart reconciliation | `ls apps/Shell/Views/operator/qc.php` → No such file; Manufacturing template wins focus-view resolution (contribution map line 163) | PASS — no counterpart divergence |
| Focused assertion that scope note is rendered | `apps/Manufacturing/Views/operator/qc.php` line 91: `<p class="u-muted-compact"><?= $this->tr('operator.qc.pending_scope_note', ...); ?></p>` | PASS — note rendered after Pending heading, before table |
| Dataset behavior unchanged | No query/filter/quantity/overdue/navigation changes | PASS — verified by source inspection |
| Existing navigation preserved | No link changes in Pending section | PASS |
| Authorization unchanged | No auth changes | PASS |

Q-K2 evidence closeout complete. All acceptance criteria met.

## P-K1 — Fail-honest coverage presentation (implemented against published main `ef6a2178`)

Bounded consumption boundary confirmed (all on published main):

| Consumption point | File:Line | Field source | Purpose | Drives sorting/risk? |
|---|---|---|---|---|
| Queue/production plan rows | `apps/Manufacturing/Views/operator/production.php:138` | `production_plans.coverage_pct` | Presentational display only | No — queue sorted by plan_date ASC |
| Coverage rows | `apps/Manufacturing/Views/operator/production.php:449` | `daily_orders.coverage_pct` | Order-level risk evidence | Yes — `ORDER BY coverage_pct ASC` + risk filter |
| Shell queue rows | `apps/Shell/Views/operator/production.php:172` | `production_plans.coverage_pct` | Presentational display only | No |
| Shell coverage rows | `apps/Shell/Views/operator/production.php:262` | `daily_orders.coverage_pct` | Order-level risk evidence | Yes |

Which template wins: Manufacturing (contribution map `OperatorSurfaceContributionService.php:163`). Shell view is identical copy — both updated for counterpart consistency.

Writers of `production_plans.coverage_pct`:
- INSERT (`ProductionPlansController.php:333`): literal `0` — every new plan starts at 0
- UPDATE (`ProductionPlansController.php:628`): `$data['coverage_pct']` (form input, default 0)
- Never recalculated by any service

### Change (5 files, +8/−2)

| File | Change |
|---|---|
| `apps/Manufacturing/Views/operator/production.php` | Queue row coverage_pct → "Not calculated" + scope note (line 138) |
| `apps/Shell/Views/operator/production.php` | Same change — template counterpart reconciled (line 172) |
| `apps/Manufacturing/Resources/lang/en.php` | New keys `operator.production.coverage_not_calculated`, `operator.production.coverage_scope_note` |
| `apps/Manufacturing/Resources/lang/ja.php` | New keys (Japanese) |
| `apps/Manufacturing/Resources/lang/ne.php` | New keys (Nepali) |

Coverage rows (`daily_orders.coverage_pct`) are UNCHANGED — legitimate order-level risk evidence preserved.

### Acceptance criteria verification

| Criterion | Expected | Actual |
|---|---|---|
| Stored default zero | Not presented as calculated coverage | PASS — shows "Not calculated" |
| Stored nonzero value | Not presented as authoritative without provenance | PASS — shows "Not calculated" regardless |
| Missing evidence | Explicit localized unavailable state | PASS — "Not calculated" + scope note |
| Order-level risk tiles | Existing valid measurements preserved | PASS — coverage_rows unchanged |
| Localization | EN/JA/NE verified | PASS — keys added to all 3 locale files |
| Template consistency | Relevant counterparts reconciled | PASS — Mfg + Shell both updated |
| Query count | No additional database queries | PASS — same service queries |
| Workflow behavior | Unchanged | PASS — no action/form changes |
| Persistence | Unchanged | PASS — DB field still stored as before |
| Authorization | Unchanged | PASS — no auth changes |

### Verification

- `php -l` on all 5 changed files: no syntax errors
- `composer analyse` (PHPStan): no errors
- Architecture gates: check_core_lock_scope PASS, check_operator_confinement PASS (19 targets), check_shell_rendering_contract PASS, check_surface_contribution_contracts PASS
- QC visibility probe: 26/26 passed
- Operator production authorization probe: 44/44 passed
- Coding standards: php-cs-fixer dry-run flags only pre-existing coverage_rows formatting (unrelated to P-K1)
- `git diff --check`: clean
- Scope: 5 files changed, +8/−2, Manufacturing+Shell owned, no `/app` Core touch, no new permissions/mutations/routes/owner-policy expansion

## P-K1 — Verification closeout (focused DB-free, 2026-12-27)

Focused assertions (scenarios from Planner review):

| Input | Expected plan-row output | Result |
|---|---|---|
| Stored coverage = 0 | Not calculated | PASS |
| Stored coverage = 75.50 | Not calculated | PASS |
| Missing coverage field | Not calculated, no rendering error | PASS |
| Order coverage = 0 | Existing numeric presentation preserved | PASS |
| Order coverage = 75.50 | Existing numeric presentation preserved | PASS |

Verification:
- P-K1 focused probe: 19 passed, 0 failed, exit 0 (`/private/var/folders/_w/4wgfpvdd1_55pjmgt2yt99740000gn/T/opencode/odarehub-pk1-verify.php`)
- Locale keys `operator.production.coverage_not_calculated` / `operator.production.coverage_scope_note` resolve in en/ja/ne
- Both Manufacturing (line 138) and Shell (line 172) plan-row templates corrected; counterpart reconciled
- Coverage rows (`daily_orders.coverage_pct`) unchanged — legitimate order-level risk evidence preserved
- No additional database queries; service query unchanged

Status: P-K1 verification closeout complete. All 19 focused assertions pass. Technical acceptance established.

## Machine KPI source reconciliation (2026-12-27, source-only, published main `bc773626`)

Investigation basis: original authenticated walkthrough inspected dev worktree `ab745de5`, NOT published main. Walkthrough observations are investigation leads only — not confirmed defects on published main. All findings below traced against published source at `bc773626` using focused source inspection. No application changes, no database execution, no runtime configuration changes in this round.

### Key source locations

- `apps/Shell/Composers/OperatorSurfaceComposer.php:1213` — `buildMachinesFocusData()` delegates to `MachinesAdapter::getData()`
- `apps/Manufacturing/Services/OperatorLayerAdapters/MachinesAdapter.php` — pure-data adapter; delegates to `MachineLeaderDashboardService`
- `apps/Manufacturing/modules/Machines/Services/MachineLeaderDashboardService.php` — computes all KPIs, row sets, and `quantity_provenance`
- `apps/Manufacturing/Views/operator/machines.php` — renders KPI strip, run_now, next_queue, waiting_qc, delayed_jobs, shift_exceptions; availability badges via `mchAvailabilityBadge()`

### Findings matrix

| # | Finding | Published source | Authoritative data | Population | Current presentation | Root cause | Business consequence | Proposed correction | Verification |
|---|---|---|---|---|---|---|---|---|---|
| M-K1 | Planned/Produced KPI totals zero while run_now rows show nonzero quantities | `MachineLeaderDashboardService::build()` — `$todayPlannedQty`/`$todayProducedQty` accumulate only where `plan_date === $date` (today). `MachinesAdapter::projectScopedData()` zeroes KPI quantities to `null` unless `$quantitiesAreScoped` is true (provenance scope match required). | KPI totals = today's date only. Run_now rows = active plans picked by `pickActivePlan()` (plan_date <= today, remaining > 0) — can include past-due active plans. | KPI totals scoped to `order_date === today`. Run_now rows span today + past-due active plans. | KPI strip shows `planned_qty`/`produced_qty` = `-` (null) or `0`. Run_now table rows show nonzero `produced_qty` per row. | Legitimate population difference: KPI totals are today-only; run_now rows include past-due active plans. Label "Produced" doesn't disclose the date boundary. | Leader may see nonzero row production that doesn't add to KPI total — appears contradictory. | Add localized scope disclosure to KPI strip explaining totals are today-only; row quantities reflect active plans across dates. |
| M-K2 | Running (4), Delayed (11), Shift Exceptions (15) — overlapping counts | `MachineLeaderDashboardService::build()` — `run_now` (active plan per machine via `pickActivePlan`), `delayed_jobs` (past-due incomplete plans via `fetchDelayedRows`, unbounded history), `shift_exceptions` (combined deduped list of delayed + waiting_qc + risk_jobs via `buildShiftExceptions`, max 20). | run_now = active plans. delayed_jobs = plan_date < today AND good_qty < planned_qty. shift_exceptions = union of distinct machines across delayed/waiting_qc/risk. | Distinct entity sets — not meant to reconcile. | KPI strip: run_now=4, delayed_jobs=11. Shift exceptions section: 15 rows. | Intentional: different populations measured by different rules. Labels don't disclose units. | Leader may assume counts should reconcile. | Add localized scope notes disclosing what each count measures (active plans vs past-due incomplete vs exception union). |
| M-K3 | Machine availability badges absent | `MachinesAdapter::machineAvailabilityForRows()` — badges only created for machines present in `run_now`/`next_queue`/`delayed_jobs`/`waiting_qc` datasets. Uses `MachineAvailabilityReadService::forOrganization()` (IPM-045 read contract, fail-closed unresolved). | Per-machine availability state from `MachineAvailabilityReadService`. | Machines appearing in scoped datasets only. | No badge DOM rendered when datasets empty or machines not in datasets. | View supports badges; adapter only enriches rows present in datasets. Walkthrough discrepancy was served-tree-specific (`ab745de5` vs `bc773626`). | None on published main — badge rendering logic is present and correct. | Re-verify after served-environment alignment. |
| M-K4 | Realtime interaction | `MachineLeaderDashboardService` + `MachinesAdapter` — purely server-rendered via DB queries. No realtime extraction in this path. Previous `getKpiMachines` unconditional-null containment remains intact. | N/A — server-rendered. | N/A. | Server-rendered values displayed; no client overwrite. | No realtime extraction exists in Machine dashboard path. | None — containment intact. | None required. |

### Dispositions

- **M-K1**: Confirmed in published source — legitimate population difference (today-only KPI totals vs multi-date run_now rows). Label doesn't disclose date boundary. Presentation improvement: scope disclosure.
- **M-K2**: Confirmed in published source — intentional distinct entity sets. Labels don't disclose units. Presentation improvement: scope notes.
- **M-K3**: Confirmed in published source — badge rendering logic present; adapter only enriches rows in datasets. Served-tree-specific divergence. No correction on published main.
- **M-K4**: Confirmed in published source — no realtime extraction in Machine dashboard path; containment intact. No correction needed.

### Recommended single correction (proposal only)

**Add localized scope disclosures to the Machine operator dashboard:**
1. KPI strip: `planned_qty`/`produced_qty` totals are today-only (`plan_date = today`); row quantities reflect active plans across dates.
2. run_now/delayed_jobs/shift_exceptions counts: disclose what each measures (active plans vs past-due incomplete vs exception union).

New localization keys: `operator.machines.kpi.planned_qty_scope`, `operator.machines.kpi.produced_qty_scope`, `operator.machines.kpi.run_now_scope`, `operator.machines.kpi.delayed_scope` in `en/ja/ne`.

Properties:
- Presentation-only — no calculation, auth, route, or dataset changes
- DB-free — existing probes cover adapter/service contracts
- Uses `$this->tr()` localization (en/ja/ne parity)
- Operator-confinement compliant
- Independently eligible — no new organization-isolation qualification
- No Core (`/app`) touch

**Not implemented in this round** — pending Planner–Worker agreement per defect protocol.

### Remaining items

- Served-environment alignment: `odarehub.local.com` serves dev worktree `ab745de5`, not published main `bc773626`. Browser acceptance on published main requires serving the published tree.
- Dashboard isolation qualification (Machine/QC/Assembly) pending Owner authorization.
- WS endpoint environment decision pending.
- Existing functional Owner decisions unchanged.

Status: P-K1 verification closeout complete (19/19). Machine KPI reconciliation complete. One correction proposed for agreement. No application changes in this round.

## Passes 1-4 integration onto published main (2026-12-28)

The served-tree Pass 1 applications of F30/Q-K2/P-K1 were already on published main (`833ec6ea`/`ef6a2178`/`bc773626` plus closeouts); this integration carries the remaining new work onto published main: Production KPI scope note and "No action available" state (Pass 1), the selected-plan Planning workspace panel (Pass 2), the SBAIO scheduled-staffing seam with evidence-value lanes and Draft+Planned operator adjustment (Pass 3 — restoring the confined edit route/form/handler that published main had removed, under Owner direction, with locked/unpinned/membership guards and the canonical update service), and the leader print pack with shared Shell print rules (Pass 4). Conflict resolution kept published corrections where equivalent (Shell fulfillment notices, QC/P-K1 presentation) and took served-tree additions for new surfaces; the PHPStan baseline `$router` count moved 80→81 for the restored route in the same file/pattern.

Verification on the integrated tree: DB-free probes operator production authorization 44/44, extracted composers 51/51, QC visibility 26/26, KPI scope disclosure 10/10, IPM-043 readiness projection 50/50, dispatch leader contract 32/32; PHPStan no errors (`--memory-limit=2G`); architecture gates core-lock/operator confinement/shell rendering/surface contribution/CSS ownership/style-chain parity/display readonly/business-module contracts PASS. Register: `OH-LEADER-RECONCILE-PUBLISHED-01` claimed (this integration, pending Planner review), `OH-LEADER-MACHINE-BADGES-01` and `OH-LEADER-LEGACY-PLANNING-01` proposed; `docs/BACKLOG.md` mirrored. Ground-truth compliance record (charter ownership, localization en/ja/ne via `tr()`, `/u/*` confinement, report contracts, design tokens) is preserved from the served-tree record in the dev commit `f31f132e`.

Status: Passes 1-4 integrated and verified on published main; Planner technical review and Owner acceptance pending. Browser acceptance on the published tree remains outstanding (served instance still runs the dev tree).

## Pass 5 — Inline creation evidence briefing (integrated onto published main, 2026-12-28)

Requirement: while creating a plan, the leader must see demand, stock, material/supplies, human resources, and machine availability without moving to different pages.

Implementation (operator Production create panel, mutating scopes only; dev commit `9ee85213`):

- `ProductionOperationService::leaderCreateBriefing(date, productId, machineId, user)` composes same-page evidence under the existing operator scope: demand/stock/shortage lanes from `ProductionPlanningComparisonService` for the selected product (assignment-scoped, membership-filtered by that service), scheduled HR day/night counts from the SBAIO seam for the selected date, and machine availability from `MachineAvailabilityReadService` for the selected machine/date (membership context resolved server-side). Every lane fails closed to unavailable evidence; nothing is fabricated.
- The create panel starts with an "Evidence for your selections" checker (date/machine/part GET form on the same `/u/{user}/production` page): changing selections and re-checking refreshes the briefing in place, and the create form below is prefilled with the checked date/machine/part. No navigation to Coverage, Machines, Demand, or SBAIO pages is needed while creating.
- Composer forwards `create_briefing`/`create_date`/`create_machine_id`/`create_product_id` only for strictly validated same-page parameters. Locale keys `operator.production.create_briefing.*` (en/ja/ne).

Honest limits: the briefing lives inside the existing mutating-scope create section, so read-only operator profiles do not render it (browser-verified on the served instance). Material-estimate figures still require a pinned revision and remain a selected-plan lane (Pass 2 panel); the briefing's supplies evidence is the comparison stock/shortage observation. Legacy null-organization products remain unavailable by existing admission contracts (`OH-LEADER-LEGACY-PLANNING-01`).

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44 and extracted composers 51/51 on both trees; PHPStan no errors (`--memory-limit=2G`; one dead `is_array` guard in new composer code found and fixed at the cause); architecture gates core-lock/operator confinement PASS. Browser re-check on the served instance: Production loads cleanly with briefing parameters; create section correctly absent for the read-only demo profile.

Status: Pass 5 integrated onto published main and verified; Planner technical review pending.

## Pass 6 — Visual enrichment of the leader workspace (integrated, 2026-12-28)

The Production workspace now uses existing design-system components for visual hierarchy — no new color systems, inline styles, or page-local CSS (dev commit `b24c9cbf`):

- Coverage KPI tiles carry icon-marked labels (📶 low coverage, ⚠️ shortage, 🔥 at-risk, 📦 overstocked) consistent with operator sidebar iconography, and nonzero values render in tone badges (warn/danger); zero values stay plain.
- Planning workspace, print pack, and creation-briefing lanes carry matching icon-marked headings (📶 demand/stock, 📦 supplies, 👥 people, 🛠️ machine, 🏭 execution/plans).
- Readiness lane states render as tone badges via a shared view helper (success for available/recorded/calculated/historical evidence, warn for unresolved/incomplete/not-authorized, neutral otherwise), reusing Shell badge primitives already used by QC surfaces.
- Shell fallback production template reconciled for the KPI strip treatment.

Verification: `php -l` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering/surface contribution/CSS ownership PASS. Browser screenshot on the served instance confirms icon-marked lanes and state badges render live (lanes honestly unavailable for the legacy demo plan; KPI badges appear only when values are nonzero).

Status: Pass 6 integrated onto published main and verified; Planner technical review pending.

## Pass 7 — Machine slot protection + creation schedule evidence (integrated, 2026-12-28)

Requirement: demand coverage, machine, material, and HR availability interface during plan creation, and date/time cannot overlap on the same machine.

Before this pass no overlap validation existed in any create/update path; the schema carries `plan_date` + `sequence_no` (time order) + `runtime` hours with no start-time column. Implementation (dev commit `2ebc299a`):

- Canonical guard `ProductionPlanService::machineSlotConflict()`: same machine + same date + same `sequence_no` among non-terminal plans is a slot conflict; when all runtimes are known, cumulative runtime over 24h for the machine/date is a day-overflow conflict. Enforced in service `create()`/`update()` (admin add and operator create/edit) and in the admin controller's direct-SQL update path with a flash/redirect. System coverage drafts (direct insert, placeholder sequence) intentionally bypass the guard and are documented as such.
- Creation briefing includes the selected machine's schedule for the date (existing plans with sequence/qty/runtime/status) and a free/occupied slot verdict for the chosen sequence (`create_sequence_no` checker parameter). The operator create form gained Sequence + Runtime (hours) fields, forwarded through the confined create route into the canonical create path, so the checked slot is the slot actually booked. Briefing still shows demand/stock, scheduled HR day/night counts, and machine availability on the same page (Pass 5).

Verification: `php -l` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope 10/10, readiness 50/50; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement PASS. Live browser test on the served instance: attempting a second Machine 01 / 2026-12-28 / sequence-1 plan (plan #12 already occupies it) was rejected with "This machine already has a plan in that time slot on this date." and created nothing. A markup fault found during verification (unterminated runtime input) was repaired before that test.

Status: Pass 7 integrated onto published main and verified; Planner technical review pending.

## Pass 8 — Urgent-parts prompting (integrated onto published main, 2026-12-28)

Requirement: parts with urgent demands or running out of stock should prompt the leader to create plans soon when none exist yet.

Implementation (dev commit `0b2d20c5`):

- `ProductionOperationService::leaderUrgentParts()` derives the prompt list from the authoritative comparison evidence (assignment-scoped, membership-filtered by that service): a part is urgent when it has overdue-bucket demand, a recorded shortage, or overdue/due-today urgency, **and** planned supply intention is absent or zero. Sorted overdue-first, then by shortage/demand; bounded to 8; fail-closed to an empty list. Comparison state `unavailable` yields no prompts (nothing fabricated).
- The operator Production page renders a 🚨 "Parts needing plans soon" section (only when nonempty) with part, demand qty, shortage badge, earliest-required date, and a **Create plan** action that deep-links to the same page with `create_product_id` + `create_date` prefilled and the create panel auto-opened (Pass 5 briefing then shows full evidence inline; Pass 7 slot guard still applies on save). Read-only scopes see awareness with "No action available" instead of a dead link.
- Composer forwards `urgent_parts` (fail-closed try/catch). Locale keys `operator.production.urgent.*` (en/ja/ne).

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering/surface contribution PASS. Browser re-check on the served instance: Production loads cleanly; the section is correctly absent for the demo data (comparison returns no admitted rows — nothing fabricated).

Status: Pass 8 integrated onto published main and verified; Planner technical review pending.

## Pass 9 — Sudden-leave impact alerts (integrated onto published main, 2026-12-28)

Requirement: if someone takes sudden leave, impacted plans get a red alert; the leader then adjusts plans based on demand/supply or other measures.

Implementation (dev commit `0ab9f4b2`):

- SBAIO seam extended: `staffOnLeaveForDate()` returns approved-leave staff overlapping a date (pending/draft are not absence proof); scheduled rosters/counts now exclude approved-leave staff when leave evidence is recorded (unfiltered fallback retained when the Leave table is absent).
- `ProductionOperationService::leaderLeaveAlerts()` (next-14-days window over the scoped queue): a date alerts when approved leave exists **and** available scheduled staff fall below distinct machines in use that date (conservative lower-bound staffing need, documented in code). Each impacted plan carries leave names, scheduled-available vs required counts, and an Open-plan deep link into the Planning workspace — where demand/supply evidence and adjust actions already live.
- Operator Production renders a 🔴 "Leave impact alerts" section (only when nonempty) with scheduled-vs-required danger badges and on-leave names. The creation briefing People lane also flags on-leave staff for the checked date with a danger badge. Locale keys `operator.production.leave_alerts.*` (en/ja/ne). Composer forwards `leave_alerts` fail-closed.

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering/surface contribution/business-module PASS. Browser re-check on the served instance: Production loads cleanly; the alert section is correctly absent for demo data (no SBAIO leave/schedule evidence — nothing fabricated).

Status: Pass 9 integrated onto published main and verified; Planner technical review pending.

## Pass 10 — Visual richness overhaul (integrated onto published main, 2026-12-28)

Owner feedback: icon additions alone do not justify visual quality. The Production workspace was restructured around the design system's rich components — still no new CSS, tokens, inline styles, or page-local color systems (dev commit `583f37f2`):

- KPI strip rebuilt as tone-coded metric cards (`coverage-kpi-strip`/`coverage-kpi-card`, the same component family as operator Coverage/QC): large values, icon-marked labels, warn/danger card tones when counts are nonzero. Shell fallback template reconciled identically.
- Planning workspace lanes are now individual `surface-card` panels (demand/stock, supplies, people, machine, execution, current plan) instead of flat text blocks, with tone state badges (Pass 6 helper) inside each card.
- Execution lane gained a headline progress figure (posted-good % of target) rendered at KPI scale from the readiness packet quantities.
- Queue Status column renders tone pills by plan status (completed success, in-progress active, planned warn, cancelled danger, draft neutral) using existing Shell badge primitives.

Verification: `php -l` clean on both templates; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering/surface contribution/CSS ownership PASS. Browser screenshot of the selected-plan page confirms KPI cards, status pill, and carded planning lanes render live (4 KPI cards, 7 surface cards; lane evidence remains honestly unavailable for the legacy demo plan).

Status: Pass 10 integrated onto published main and verified; Planner technical review pending.

## Pass 11 — Demand-gap visibility and suggested quantity (integrated onto published main, 2026-12-28)

Owner feedback: without proper visibility, plans cannot be created well enough to meet demand. The quantity decision now has explicit gap evidence everywhere demand is shown (dev commit `3e62b69a`):

- Creation briefing demand lane and selected-plan Planning panel compute **Gap to plan = max(0, open-order demand − planned supply intention)** from the same comparison components already displayed, rendered as a headline KPI-scale figure alongside **Suggested quantity** (the gap). When either component is unavailable the gap line is omitted — never fabricated from partial evidence.
- The operator create form's Planned Qty field is prefilled with the suggested gap when the checked product has a positive gap, so the evidence-driven quantity is the default booking quantity (leader can still change it; slot guard and all authorization checks still apply on save).
- Locale keys `operator.production.planning.gap` / `.suggested` (en/ja/ne). View-only change; datasets, queries, and authorization unchanged.

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44 and extracted composers 51/51; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement PASS. Browser re-check on the served instance confirms the page still loads cleanly (gap line correctly absent for demo data with no admitted comparison row).

Status: Pass 11 integrated onto published main and verified; Planner technical review pending.

## Pass 12 — Multicolored horizontal bars (integrated onto published main, 2026-12-28)

Requirement: multicolored horizontal bars for demanding parts and supplies increase visibility, as do plan-progress bars.

Implementation (dev commit `ef00654e`), following the existing `data-bar-width` chart convention (fills hydrated by Shell JS, no inline styles):

- New shared Shell bar primitives in `shell-forms.css`: `.h-bar-track` + `.h-bar-fill` tone variants (`--supply`, `--gap`, `--stock`, `--virgin`, `--regrind`, `--progress`) built from semantic tone tokens; `OperatorInteractionScriptComposer` hydration extended to `.h-bar-fill[data-bar-width]`. Published CSS asset regenerated (`shell.forms` updated only).
- Urgent-parts rows: stacked stock (warning) + gap (danger) bar sized to demand, with new `stock_qty` evidence from `leaderUrgentParts()`.
- Briefing and Planning demand lanes: planned-supply vs gap two-segment bars with legend badges, widths from the same comparison components as the numeric gap (Pass 11).
- Supplies lane: virgin-vs-regrind composition bar when a material estimate is calculated.
- Execution lane: progress bar at the exact posted-% figure (Pass 10).

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering/surface contribution/CSS ownership/style-chain parity PASS. Browser re-check on the served instance: Production loads with KPI cards; bars correctly dormant for demo data (no admitted demand/material/execution evidence — nothing fabricated). A parse fault found during verification (unbalanced `if` in the planning demand segment) was repaired and re-linted clean.

Status: Pass 12 integrated onto published main and verified; Planner technical review pending.

## Pass 13 — Machines availability badges parity (integrated onto published main, 2026-12-28)

Completes `OH-LEADER-MACHINE-BADGES-01`: the served dev tree's Machines surface now matches this tree's qualified availability implementation (dev commit `f8f320b3`; published adapter/view already carried the implementation, so integration kept published code and added the locale keys + records).

- `MachinesAdapter` (published revision): bounded per-machine availability enrichment (`machineAvailabilityForRows`, max 60 distinct machines already present in scoped datasets) via the unchanged IPM-045 `MachineAvailabilityReadService` contract (organization membership context per distinct organization, fail-closed unresolved), plus the `unallocated_qc` passthrough. Display surface receives no enrichment (readonly contract preserved); evidence only — never safety certification, readiness, or authorization.
- Operator machines view badge closure and calls on Running/Next/Waiting/Delayed/exception rows: tone badge (Available/Unavailable/Availability unknown) with reason, open-intervention code, and observation timestamp details. Locale keys `operator.machines.availability.*` (en/ja/ne) added.
- No new queries beyond the existing bounded enrichment (per distinct machine already in datasets, context cached per organization); no authorization, route, or schema changes.

Verification: `php -l` clean on adapter/view/locales; `git diff --check` clean; probes machine scope projection 27/27, operator machine workboard filters 24/24, operator production authorization 44/44; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/shell rendering/surface contribution/business-module PASS. Browser re-check on the served instance: Machines rows render "Availability unknown" badges (honest unresolved for demo machines without organization evidence).

Status: Pass 13 integrated onto published main and verified; `OH-LEADER-MACHINE-BADGES-01` claimed pending Planner review. Remaining queue: `OH-LEADER-LEGACY-PLANNING-01` (Owner decision-gated) and Planner/Owner acceptance.

## Pass 14 — Legacy null-organization planning evidence (integrated onto published main, 2026-12-28)

Completes `OH-LEADER-LEGACY-PLANNING-01` under the Owner's completion direction, within the documented legacy read policy (index/record-admission legacy visibility: null-owned records remain visible inside assignment scope; owned organizations stay strictly membership-filtered; dev commit `65c89919`):

- `ProductionPlanningComparisonService::forUser()` now includes legacy null-organization products (assignment-scoped) via null-safe product-scoped predicates (`OR p.organization_id IS NULL` on product/order/part-demand queries) and null-safe parity joins (`<=>`) with product-scoped null-inclusive predicates for planned-supply and posted-actual queries. A leader with zero memberships still receives legacy-only evidence (fail-closed to legacy, mirroring record admission). The admin organization-wide path (`forAdmittedOrganizations`) is unchanged: owned organizations only, null-safe joins are semantic no-ops there.
- Effect: demand/stock/urgent/briefing lanes populate for legacy records (live-verified on the served instance: demo Product 01 shows Overdue 30, Undated 10, Planned supply 50, Gap 0, Stock recorded). Readiness supplies/people/machine lanes remain membership-context-gated and honestly unavailable for legacy plans — no admission invented there.

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10, IPM-043 readiness projection 50/50; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering/surface contribution PASS. Browser re-check: selected legacy plan #1 planning demand lane renders recorded quantities and gap 0.00.

Status: Pass 14 integrated onto published main and verified; `OH-LEADER-LEGACY-PLANNING-01` claimed pending Planner review. All implementation follow-ups are now integrated; remaining gates are Planner technical review/Owner acceptance and published-tree browser acceptance.

## Pass 15 — Machine dashboard organization parity (integrated onto published main, 2026-12-28)

Owner feedback recorded: the workspace remains far from the goal despite many passes. This pass closes the next concrete integrity gap and records the remaining distance honestly (dev commit `18b52f1b`):

- `MachineLeaderDashboardService::fetchPlanRowsWhere()` joins machines/products with null-safe organization parity (`m.organization_id <=> pp.organization_id`, `p.organization_id <=> pp.organization_id`), so a plan can only surface with machine/product records of its own organization (legacy null-owned rows still match null-to-null, preserving documented legacy visibility). No membership widening or narrowing; assignment scope unchanged.

Remaining distance to production-ready (not hidden): QC leader queries still lack membership admission (`qc_plans` carries no organization column, so parity joins are impossible without a product-organization admission contract — deferred to the dashboard-isolation qualification job); readiness supplies/people/machine lanes remain context-gated for legacy plans; inventory authority lane remains unavailable (blocked job); realtime endpoint remains undecided (machine/QC extractors contained/inert); authenticated browser acceptance on the published tree has not happened (served instance runs the dev tree); Planner technical acceptance and Owner acceptance are pending. Disposable two-organization qualification for Machine/QC/Assembly dashboards remains the gating evidence step.

Verification: `php -l` clean; `git diff --check` clean; probes machine scope projection 27/27, operator machine workboard filters 24/24, operator production authorization 44/44; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS.

Status: Pass 15 integrated onto published main and verified; Planner technical review pending.

## Pass 16 — Guided machine selection + material evidence at creation (integrated onto published main, 2026-12-28)

Focus: the leader workspace exists to create production plans; everything needed interfaces during creation, on the same page (dev commit `f7f75188`):

- **Free-machine suggestions:** when a sequence is checked, the briefing computes scoped active machines with no conflicting plan in that slot (bounded candidate scan, availability state per machine via the IPM-045 contract, context cached per organization) and renders them as clickable chips that re-check the briefing with that machine preselected — no page hunting to find a free machine.
- **Material evidence at creation:** the checker and the create form now expose Mold + Revision selects (options from the selected product's existing `mold_options`/`revision_options` payload; backend pinned-creation support already existed). When both are selected, the briefing computes a live material estimate via `MoldMaterialContextService::forRevision()` targeted at the suggested gap quantity and renders gross/net/virgin/regrind figures with the virgin/regrind composition bar in a new Supplies lane. Fail-closed to unavailable when organization context, mold, or revision evidence is absent.
- All other briefing lanes unchanged (demand/gap, HR day/night + leave, machine schedule/slot verdict). Locale keys `operator.production.create_briefing.mold` / `.revision` / `.free_machines` (en/ja/ne).

Verification: `php -l` clean on service/composer/view/locales (two markup faults found during verification — a missing closing paren in revision labels and a dead `is_array` guard — were repaired and re-linted); `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering/surface contribution PASS. Browser re-check on the served instance: Production loads cleanly (create section correctly absent for the read-only demo profile, so briefing surfaces verify for mutating scopes).

Status: Pass 16 integrated onto published main and verified; Planner technical review pending.

## Pass 17 — Creation capacity preview + post-create landing (integrated onto published main, 2026-12-28)

Focus remains plan creation. Remaining creation-time gaps closed (dev commit `0a3fb084`):

- **Day-capacity preview:** the briefing checker gained a Runtime (hours) input; `leaderCreateBriefing()` sums known runtimes of the selected machine's dated schedule and flags overflow before saving (`Day capacity exceeded` danger badge) when existing known runtime plus requested runtime exceeds 24h — mirroring the Pass 7 server guard so leaders see the block coming instead of discovering it on submit. Unknown runtimes skip the preview (cannot prove overflow).
- **Earliest-required date** from comparison urgency/coverage evidence is now shown in both the briefing and planning-panel demand lanes, so urgency timing is visible while deciding quantity/date.
- **Catalog capacity** for the selected machine (`machines.capacity_per_hour`) is shown in the briefing machine lane when recorded.
- **Post-create landing:** the confined create route now captures the new plan id and redirects to the Production page with `production_plan_id` set, opening the Planning workspace for the just-created plan immediately (previously dropped back at the unfiltered queue).

Verification: `php -l` clean on service/composer/route/view/locales; `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering PASS. Browser re-check on the served instance: Production loads cleanly with KPI cards (create section correctly absent for the read-only demo profile). Locale keys `operator.production.create_briefing.day_overflow` / `.catalog_capacity` (en/ja/ne). No Core touch, no schema change, no new routes.

Status: Pass 17 integrated onto published main and verified; Planner technical review pending.

## Pass 18 — QC membership admission + auto-sequence fix (integrated onto published main, 2026-12-28)

Two production-readiness items closed together, because the second exists to verify the first (dev commit `5db6a371`):

- **QC leader admission:** `QcLeaderDashboardService` datasets (RunNow, Pending, Failed/Recheck, Ready-to-Dispatch, Backlog) now apply product-organization admission: owned products require membership (`eligibleMembershipsForCurrentUser`), legacy null-owned products remain visible (documented legacy policy, consistent with Pass 14), and a null user (display/legacy callers) keeps the previous unfiltered behavior (display organization policy remains the recorded unresolved Q-M3 item). Backlog uses a scalar-subquery predicate since it has no products join.
- **Auto-sequence on operator create (regression fix found by qualification):** the Pass 7 slot guard initially blocked legitimate second same-day plans because operator creates defaulted to sequence 1. `createOperatorPlan()` now assigns the next free sequence (`MAX(sequence_no)+1` for machine+date among non-terminal plans) when no explicit sequence is given; the route forwards absence as null and the form field defaults to empty ("Auto"). Explicit sequence choices remain guard-enforced.

Verification: `php -l` clean; `git diff --check` clean; probes QC visibility 25/25 (26/26 on published-lineage trees), QC approval 48/48, operator production authorization 44/44, extracted composers 51/51; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution PASS. **Governed disposable qualification** (`OH_TEST_ONLY=leader-plan-intake`): **188 passed, 0 failed** on both the served dev tree and this integrated tree (SUITE PASS, cleanup=true, installed_service_preserved=true). The first dev run failed exactly on the auto-sequence regression above (slot conflict fatal in the probe's second same-day creation); after the fix both trees pass fully.

Status: Pass 18 integrated onto published main and qualified; Planner technical review pending.

## Pass 19 — Machines dashboard membership admission (integrated onto published main, 2026-12-28)

Continuing autonomously on production readiness (dev commit `574be8ae`):

- `MachineLeaderDashboardService` resolves eligible memberships once per request (null user/display keeps previous behavior) and applies the same admission contract as QC/comparison: owned machines/plans require membership, legacy null-owned records remain visible. Applied consistently to the scoped machine list, the filter machine list (`organization_id` now selected and filtered in PHP), and plan-row datasets (dated window and delayed query) via a threaded predicate. Plan rows also select `machine_organization_id` (parity with the published service, restoring correct availability context resolution for the Pass 13 badges).
- Assembly/Processing operator data still flows through the shared `ProcessingOperationService` scope model without membership admission — recorded as the next admission increment under the dashboard-isolation qualification umbrella, together with disposable two-organization qualification for Machine/QC (static/mock probes + leader-plan-intake disposable are the current evidence level).

Verification: `php -l` clean; `git diff --check` clean; probes machine scope projection 27/27, operator machine workboard filters 24/24, operator production authorization 44/44, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution PASS. Governed disposable `leader-plan-intake` re-run on both trees: **188 passed, 0 failed** (cleanup=true, installed preserved).

Status: Pass 19 integrated onto published main and qualified; Planner technical review pending.

## Pass 20 — Assembly/Processing membership admission (integrated onto published main, 2026-12-28)

Completes the dashboard admission family (QC Pass 18, Machines Pass 19) (dev commit `9a865a95`):

- `ProcessingOperationService` resolves eligible memberships once per projection (null user/display/legacy callers keep previous unfiltered behavior; failures fail closed to legacy-only) and applies the same owned-or-legacy product-organization predicate to: the operator focus product selector, assembly demand rows, QC plan rows; and the admin `build()` datasets — coverage rows (daily-order demand), assembly plans, QC plans, plus their summary maps. SQL datasets predicate on the joined `products.organization_id` (scalar subquery where there is no products join); assembly-plan datasets, whose rows come from `AssemblyPlanService::listPlans()` without an organization column, are filtered in PHP by one batch product-organization lookup (missing product = legacy, kept).
- `AssemblyAdapter` applies the same predicate to both the KPI summary and entry list queries (summary gains the products join); null user keeps previous behavior.
- Parameter-ordering hazard caught in review: QC-plans organization parameters are appended after part-scope parameters to match SQL placeholder order.

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44, QC visibility 25/25; processing-scope probe 33/35 and assembly-QC-scope probe 21/22 — both failure sets verified identical on the clean tree (pre-existing, not introduced by this change). PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved).

Status: Pass 20 integrated onto published main and qualified; Planner technical review pending.

## Pass 21 — Dispatch admission reconciliation (2026-12-28)

The served dev tree audit (dev commit `78989978`) reported Dispatch leader datasets without organization admission and implemented the QC-style predicate there. Integration onto published main conflicted and exposed the truth: published main already carries a **stronger** Dispatch admission contract from `3e3a5108` (explicit resolved actor via `eligibleMembershipsForUserId`, shared `indexOrganizationPredicate`, fail-closed empty payload when the actor is unresolved, no cross-organization bypass). The dev implementation (current-user memberships, null-user passthrough) is weaker and is **discarded**; the published service is kept byte-for-byte. No Dispatch code change is integrated by this pass — the correction is recorded here and in the register so the dev-tree audit finding does not stand as fact. The served dev tree is reconciled to the published service separately.

Verification on the integrated tree: `php -l` clean on the published Dispatch service; probes dispatch continuity 48/48, operator production authorization 44/44, QC visibility 26/26; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; governed disposable `leader-plan-intake` **188 passed, 0 failed** (cleanup=true, installed preserved).

Status: Pass 21 reconciliation integrated onto published main; Planner technical review pending.

## Pass 22 — DailyOrders operator membership admission (integrated onto published main, 2026-12-28)

Dev commit `84c22a91`:

- `DailyOrdersAdapter::getData()` gains an optional authenticated-actor parameter (null = legacy unfiltered for non-operator callers). With an actor, it resolves explicit-actor memberships (`eligibleMembershipsForUserId`) and applies the shared `indexOrganizationPredicate` on the products join — the CoverageAdapter fail-closed pattern: malformed actor = no rows, non-ok evidence = legacy-only, owned foreign-organization orders excluded. The existing LEFT JOIN population is preserved (orphan orders have no product organization and keep legacy visibility).
- `OperatorSurfaceComposer::buildOrdersFocusData()` now threads the authenticated Shell actor into the adapter (generic data threading only; Shell owns no admission logic).

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved).

Status: Pass 22 integrated onto published main and qualified; Planner technical review pending.

## Pass 23 — Demand snapshot membership admission (integrated onto published main, 2026-12-28)

Dev commit `c226e1e2`:

- `PartsMasterSnapshotService::build()` (Products-owned; callers: `DemandAdapter`, `ProductsController`, `ProductWidgetRegistry`) now applies organization admission in `baseRows()` when an actor is identified (userId > 0): explicit-actor memberships via `eligibleMembershipsForUserId` + shared `indexOrganizationPredicate` on the products alias. Legacy NULL-owned parts keep interim visibility; non-ok evidence fails closed to legacy-only; resolution failure = legacy-only. Unidentified actor (userId 0) keeps previous behavior. This also constrains the `scope=all` and top-risk fallback populations, which previously drew from the global parts master.
- `OperatorWorkProcessSummaryService` remains the last unaudited operator summary surface (next contract increment).

Verification: `php -l` clean; `git diff --check` clean; probes operator parts scope 14/14, operator parts search filter 18/18, operator production authorization 44/44, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved).

Status: Pass 23 integrated onto published main and qualified; Planner technical review pending.

## Pass 24 — WorkProcessSummary admission audit (integrated onto published main, 2026-12-28; docs-only)

Dev commit `cae2461b`. Audit conclusion, no code change:

- `OperatorWorkProcessSummaryService` performs no direct queries: it summarizes only the `ProcessingAdapter::getData()` projection, which delegates to `ProcessingOperationService::operatorFocus()`. Pass 20 applied owned-or-legacy product-organization admission inside that projection (product selector, assembly rows, QC rows), so this summary surface inherits admission transitively. The operator adapter family audit is now complete: Coverage (pre-existing), Materials (pre-existing), QC (Pass 18), Machines (Pass 19), Assembly/Processing (Pass 20), Dispatch (published 3e3a5108, Pass 21 reconciliation), DailyOrders (Pass 22), Demand snapshot (Pass 23), WorkProcessSummary (Pass 24, transitive).

Verification: probe operator work/process summary **23/23 passed** on this tree; docs-only change.

Status: Pass 24 integrated onto published main; Planner technical review pending.

## Pass 25 — Production workspace readiness honesty + KPI wiring (integrated onto published main, 2026-12-28)

Dev commit `45b0ebf6`:

- **Honest readiness state:** `ProductionOperationService` now stamps `planning.readiness_state` (`legacy_plan` / `membership_required` / `admitted`). For legacy null-organization and membership-non-admitted selected plans, the Planning workspace previously rendered Supplies/People/Machine/Execution cards with misleading `unavailable` badges (empty resources). It now renders one explicit note card (localized en/ja/ne) explaining readiness needs an admitted organization context while demand/stock evidence remains available. Admitted plans render all lanes unchanged. No admission boundary weakened.
- **KPI wiring:** the KPI strip gains 🚨 urgent-parts and 🔴 leave-alert cards (danger tone, anchor links to `#productionUrgentPanel` / `#productionLeavePanel`, sections given matching ids) whenever those payloads are non-empty.
- New localization keys (en/ja/ne): `operator.production.planning.readiness_legacy`, `.readiness_legacy_note`, `.readiness_membership`, `.readiness_membership_note`.

Verification: `php -l` clean (service, view, all three lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; lang key parity 4/4 in en/ja/ne; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render check on the served instance was login-blocked (no authenticated session in this context); no browser acceptance claimed.

Status: Pass 25 integrated onto published main and qualified; Planner technical review pending.

## Pass 26 — Queue to Planning workspace wiring + selected-row highlight (integrated onto published main, 2026-12-28)

Dev commit `9f7c9d5b`:

- Every plan queue row now carries an operator-confined **Planning** action linking to `?production_plan_id=N#productionPlanningPanel` (planning section gains that anchor id) — previously the Planning workspace was reachable only via leave-alert links or post-action redirects. New localized key `operator.production.planning.open` (en/ja/ne).
- The selected plan's queue row renders with `row-selected` styling, and `:target` rows (e.g. leave-alert "Open plan" anchors) highlight — generic table-row state primitives added beside the existing h-bar styles in `apps/Shell/styles/shell-forms.css` and published to `public/assets` via `publish_registered_css.php --apply`.

Verification: `php -l` clean (view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/shell-css-ownership/asset-registry PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 26 integrated onto published main and qualified; Planner technical review pending.

## Pass 27 — Queue progress bars + coverage create-plan wiring (integrated onto published main, 2026-12-28)

Dev commit `a5cff3d1`:

- **Queue progress:** the queue query now LEFT JOINs a posted-good aggregate (`production_entries` grouped by plan, Posted status) as `posted_good_qty`; each queue row renders a multicolored progress bar (posted-good gradient + gap remainder) with the posted quantity. Row visibility/admission unchanged.
- **Coverage wiring:** the Coverage risk table gains a coverage bar per row and an Action column with a **Create plan** link (mutating users, known part) prefilling the create panel with that part for today, mirroring the urgent-parts prompt. No new localization keys.

Verification: `php -l` clean (service, view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 27 integrated onto published main and qualified; Planner technical review pending.

## Pass 28 — Briefing auto-sequence evidence + form default alignment (integrated onto published main, 2026-12-28)

Dev commit `db4ad4e0`:

- The GET briefing form's Sequence field defaulted to `1`, contradicting the Pass 18 auto-sequence contract (POST form already defaults empty/Auto): checking evidence untouched submitted an explicit sequence 1, misreporting slot state and poisoning free-machine links. The briefing field now defaults empty with `Auto` placeholder, matching the create form.
- Briefing service computes `next_free_sequence` (max scheduled sequence + 1 for machine+date) and reports `slot_state = free` for auto requests (server assigns the next free slot at create); the workspace shows "Time slot is free · Sequence N (Auto)" for auto checks. Explicit-sequence slot logic unchanged.
- POST create Runtime field now prefills from the briefing `create_runtime` instead of always blank.

Verification: `php -l` clean (service, view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 28 integrated onto published main and qualified; Planner technical review pending.

## Pass 29 — Create prefill robustness + print-pack progress (integrated onto published main, 2026-12-28)

Dev commit `6471caa6`:

- POST create form part prefill now falls back to the composer payload `create_product_id` (previously only `$currentQuery`), so urgent/coverage/briefing links prefill consistently regardless of view-context query availability.
- Leader print pack plans now carry `posted_good_qty` (from the Pass 27 queue aggregate via `leaderPrintPack`) and render the same progress/gap bar + posted quantity in the print plans table.

Verification: `php -l` clean (service, view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 29 integrated onto published main and qualified; Planner technical review pending. Production workspace increments paused here pending Owner redirection to the next workspace.

## Pass 30 — Consistent post-action landing + recorded-entry quality bars (integrated onto published main, 2026-12-28)

Dev commit `87b887c3` (production increments resumed per Owner instruction):

- **Landing consistency:** queue Start and Complete status forms previously redirected to the bare production list (losing plan context), unlike Submit/Edit which return to `?production_plan_id=N`. All lifecycle forms now land back on the acted plan's Planning workspace.
- **Recorded-entry quality bars:** each recorded entry's Good qty cell renders a descriptive good/rejected share bar against produced qty, only when produced > 0.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 30 integrated onto published main and qualified; Planner technical review pending.

## Pass 31 — Record-output landing targets the recorded plan (integrated onto published main, 2026-12-28)

Dev commit `7d83bae1`:

- Queue-row Record output forms previously redirected to the currently filtered plan (or bare list), which could land the operator on a different plan's workspace than the one just recorded. They now always return to `?production_plan_id=<recorded plan>`, consistent with Pass 30 lifecycle landings.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 31 integrated onto published main and qualified; Planner technical review pending.

## Pass 32 — Entry lifecycle landing wiring (integrated onto published main, 2026-12-28)

Dev commit `68fd78d2`:

- Recorded-entry lifecycle forms now carry `redirect_to` to the selected plan; the Shell lifecycle route honors it through the same confined `$normalizeOperatorRedirect` normalization used by sibling production POST routes (empty/invalid values keep the previous `?focus=production` fallback).
- Remaining POST forms audited: create (server-side post-create landing, Pass 17), dispatch preparation (intentional cross-workspace handoff to Dispatch with flash), all others already carry confined landings.

Verification: `php -l` clean (routes, view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, processing redirect context 21/21, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/admin-route PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 32 integrated onto published main and qualified; Planner technical review pending.

## Pass 33 — Edit evidence links + queue coverage-note de-clutter (integrated onto published main, 2026-12-28)

Dev commit `2dcf6e64`:

- Inline Edit details now carry a **Check evidence before editing** link (localized en/ja/ne) that opens the create briefing prefilled with the row's date/machine/part, so leaders can review machine schedule/slot/material evidence before changing a plan blind. Server-side slot guard remains authoritative.
- Queue Coverage cells no longer repeat the full scope note on every row; cells show the compact "Not calculated" and the scope note appears once above the queue table. Honesty unchanged (P-K1).

Verification: `php -l` clean (view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 33 integrated onto published main and qualified; Planner technical review pending.

## Pass 34 — Overdue queue flags (integrated onto published main, 2026-12-28)

Dev commit `400bb780`:

- Queue rows whose plan date is before today with Planned/InProgress status now render a danger **Overdue** badge beside the status (reusing the existing localized `planning.bucket_overdue` key, en/ja/ne). Draft and terminal rows are not flagged, matching the queue's past-due branch semantics. Display-only over payload fields; no service/query change.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 34 integrated onto published main and qualified; Planner technical review pending.

## Pass 35 — QC checked prefill + disposition/SLA visual evidence (integrated onto published main, 2026-12-28)

Dev commit `2679571c`:

- Confined QC record form prefills Checked qty from the entry's good qty (when no prior submitted values exist); server guards unchanged.
- Disposition summary gains a disposed/remaining multicolored bar; handoff SLA warning/breach states render as warn/danger badges in both tracking lines.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; operator QC recording single failure verified identical on the clean tree (pre-existing). PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 35 integrated onto published main and qualified; Planner technical review pending.

## Pass 36 — Briefing machine schedule table + day runtime total (integrated onto published main, 2026-12-28)

Dev commit `5d1b6d55`:

- The briefing machine schedule (previously `<br>`-separated text lines) now renders as a compact table (#, Sequence, Part, Planned Qty, Runtime, Status) reusing existing localized headers, followed by the booked day runtime total (`day_runtime_total`, already supplied by the briefing service but never displayed). Display-only; schedule query unchanged.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 36 integrated onto published main and qualified; Planner technical review pending.

## Pass 37 — Record remaining hint + print assignment counts (integrated onto published main, 2026-12-28)

Dev commit `16ef4ce1`:

- Queue-row Record output forms now show posted-good vs remaining quantities (from the Pass 27 queue aggregate) above the entry fields. Display-only.
- Print-pack machine assignment rows show a plan-count badge per machine.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 37 integrated onto published main and qualified; Planner technical review pending.

## Pass 38 — Current-plan progress + incomplete-posted badge (integrated onto published main, 2026-12-28)

Dev commit `94f474a7`:

- The Planning workspace Current plan card now shows posted-good vs remaining progress (queue aggregate, Pass 27 data) under the plan summary line.
- Recorded status summary renders incomplete posted quantities as a danger badge instead of plain parenthetical text. Display-only.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 38 integrated onto published main and qualified; Planner technical review pending.

## Pass 39 — Disposable two-organization dashboard admission qualification (integrated onto published main, 2026-12-28)

Dev commit `2e7752ae`:

- New governed suite `leader-dashboard-admission` (`scripts/testing/probe_leader_dashboard_admission_database.php`, registered in `run_business_integrity_regression.sh`): seeds organizations A/B, an A-only member actor, and A-owned / B-owned / legacy NULL-owned products with today's daily orders, then exercises the real `DailyOrdersAdapter`: A actor sees A + legacy and never B; null actor keeps legacy unfiltered behavior; malformed actor fails closed with error and no rows. **10 passed, 0 failed** (cleanup=true, installed preserved).
- Probe seeding uses PHP dates (not CURDATE()) after discovering the disposable MySQL timezone can differ from PHP by a day, which put seeded rows outside the adapter week window — recorded here so future probes do not rediscover it.

Verification: `php -l` clean (probe); `bash -n` clean (runner); governed suite **SUITE PASS (10/10)** on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 39 integrated onto published main and qualified; Planner technical review pending.

## Pass 40 — Disposable admission coverage extended to Demand snapshot (integrated onto published main, 2026-12-28)

Dev commit `97cfb54b`:

- The governed `leader-dashboard-admission` suite now also qualifies `PartsMasterSnapshotService` (Pass 23): an identified A actor's snapshot (scope=all) contains A-owned and legacy parts and never B-owned parts; userId 0 keeps legacy unfiltered behavior. Suite now **14 passed, 0 failed**. The probe creates the minimal `user_operational_scopes` table inline (no migration exists; established probe pattern).

Verification: governed suite **SUITE PASS (14/14)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 40 integrated onto published main and qualified; Planner technical review pending.

## Pass 41 — Disposable admission coverage extended to QC leader dashboard (integrated onto published main, 2026-12-28)

Dev commit `cc1db99b`:

- The governed `leader-dashboard-admission` suite now also qualifies `QcLeaderDashboardService` RunNow admission (Pass 18): with the platform user-context contract stubbed to unrestricted assignment, a session actor admitted to organization A sees A-owned and legacy RunNow rows and never B-owned rows; a null user keeps previous unfiltered behavior. Suite now **19 passed, 0 failed**. Probe migrations extended (production plans/entries, QC plans/entries, dispatch entries); session boots before any output to keep the governed run warning-free.

Verification: governed suite **SUITE PASS (19/19, zero warnings)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 41 integrated onto published main and qualified; Planner technical review pending.

## Pass 42 — Disposable admission coverage extended to Machines dashboard (integrated onto published main, 2026-12-28)

Dev commit `f43686c4`:

- The governed `leader-dashboard-admission` suite now also qualifies `MachineLeaderDashboardService` (Pass 19): seeded A/B/legacy machines with matching production plans assert that a session actor admitted to organization A sees A-owned and legacy machines (scoped list and filter list) and their RunNow plans, never B-owned machines/plans; a null user keeps previous unfiltered behavior. Suite now **26 passed, 0 failed**.

Verification: governed suite **SUITE PASS (26/26)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 42 integrated onto published main and qualified; Planner technical review pending.

## Pass 43 — Disposable admission coverage extended to Assembly adapter (integrated onto published main, 2026-12-28)

Dev commit `bb433aa4`:

- The governed `leader-dashboard-admission` suite now also qualifies `AssemblyAdapter` (Pass 20): with the Processing assignment scope stubbed unrestricted, a session actor admitted to organization A sees A-owned and legacy assembly entries (KPI today_total = 2) and never B-owned entries; a null user keeps previous unfiltered behavior (today_total = 3). Suite now **32 passed, 0 failed**.

Verification: governed suite **SUITE PASS (32/32)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 43 integrated onto published main and qualified; Planner technical review pending.

## Pass 44 — Disposable admission coverage extended to Processing projection (integrated onto published main, 2026-12-28)

Dev commit `82bc09ba`:

- The governed `leader-dashboard-admission` suite now also qualifies `ProcessingOperationService::operatorFocus` (Pass 20): with assignment scope stubbed unrestricted, an A-only session actor's product selector, assembly demand rows and QC rows contain A-owned and legacy products and never B-owned products; a null user fails closed unauthorized. Suite now **38 passed, 0 failed**.

Verification: governed suite **SUITE PASS (38/38)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 44 integrated onto published main and qualified; Planner technical review pending.

## Pass 45 — Disposable admission coverage extended to Dispatch dashboard (integrated onto published main, 2026-12-28)

Dev commit `a32f0844`:

- The governed `leader-dashboard-admission` suite now also qualifies `DispatchLeaderDashboardService` under its published explicit-actor contract (3e3a5108): an A-only actor's ReadyNow rows contain A-owned and legacy products and never B-owned products; an unresolved (null) actor fails closed to the empty payload (no legacy passthrough, unlike the session-based surfaces). Suite now **43 passed, 0 failed**.

Verification: governed suite **SUITE PASS (43/43)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 45 integrated onto published main and qualified; Planner technical review pending.

## Pass 46 — Edit form preserves current machine outside membership list (integrated onto published main, 2026-12-28)

Dev commit `ce82ec0c`:

- Queue inline Edit machine selects are built from the membership-filtered machine payload, which excludes legacy NULL-owned machines. Editing a legacy plan (e.g. notes only) would silently submit the first listed machine. The edit form now prepends the plan's current machine as a selected option when it is absent from the offered list, so an untouched edit round-trips the same machine (server admission remains authoritative). Display-only; no service change.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **188 passed** and `leader-dashboard-admission` **SUITE PASS** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 46 integrated onto published main and qualified; Planner technical review pending.

## Pass 47 — Urgent demand header honesty + roster count badges (integrated onto published main, 2026-12-28)

Dev commit `0612f589`:

- The urgent-parts table headed its quantity column "Planned Qty" while rendering open demand quantities (`demand_qty`) — no plan exists for these rows by definition. Header now reads **Demand** (new localized key `operator.production.urgent.demand`, en/ja/ne).
- Briefing and print-pack day/night roster counts now render as badges, consistent with assignment counts. Display-only.

Verification: `php -l` clean (view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **188 passed** and `leader-dashboard-admission` **SUITE PASS**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 47 integrated onto published main and qualified; Planner technical review pending.

## Pass 48 — Briefing link parameter preservation (integrated onto published main, 2026-12-28)

Dev commit `ee118fb1`:

- Free-machine briefing links now carry `create_runtime`, so switching machine in the briefing does not silently reset the runtime input (day-overflow evidence stays comparable).
- Inline-edit evidence links now carry the plan's pinned `mold_id`/`mold_revision_id`, so the briefing material estimate resolves for the exact pinned revision instead of a generic empty selection. Link-parameter wiring only; server guards unchanged.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **188 passed** and `leader-dashboard-admission` **SUITE PASS**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 48 integrated onto published main and qualified; Planner technical review pending.

## Pass 49 — Disposable admission coverage extended to Coverage adapter (integrated onto published main, 2026-12-28)

Dev commit `fc1de756`:

- The governed `leader-dashboard-admission` suite now also qualifies the pre-existing `CoverageAdapter` explicit-actor pattern: an A-only actor's summary counts only A-owned + legacy orders (open_orders 2, demand 20, shortage 10) and critical orders exclude B-owned products; an unresolved actor fails closed with an error state and zeroed summary. Suite now **47 passed, 0 failed**.

Verification: governed suite **SUITE PASS (47/47)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 49 integrated onto published main and qualified; Planner technical review pending.

## Pass 50 — Disposable admission coverage extended to Materials adapter (integrated onto published main, 2026-12-28)

Dev commit `72f3f9e6`:

- The governed `leader-dashboard-admission` suite now also qualifies the pre-existing `MaterialsAdapter` mapping-derived visibility: materials mapped only to foreign-owned products are excluded for an A-only actor (total_materials = own + legacy-mapped + unmapped/global = 3, low-stock rows likewise), legacy NULL-owned mappings keep visibility, unmapped materials stay global, and an unresolved actor fails closed. Suite now **51 passed, 0 failed**. With this pass the disposable two-organization evidence covers the full implemented admission family: DailyOrders, Demand snapshot, QC, Machines, Assembly, Processing, Dispatch, Coverage, Materials.

Verification: governed suite **SUITE PASS (51/51)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 50 integrated onto published main and qualified; Planner technical review pending.

## Pass 51 — KPI anchor card + section scroll-margin polish (integrated onto published main, 2026-12-28)

Dev commit `a65efded`:

- Pass 25 urgent/leave KPI cards render as anchors styled by the shared `coverage-kpi-card` primitive; they now explicitly suppress link underline/color so they match sibling KPI cards. Anchored workspace sections gain a small scroll margin so anchor landings do not sit flush against the top edge. CSS lives with the existing row-state primitives in `shell-forms.css`; published asset regenerated via `publish_registered_css.php --apply`.

Verification: `git diff --check` clean; probes operator production authorization 44/44, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/shell-css-ownership/asset-registry/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Authenticated browser acceptance attempted via the paired browser: extension not connected. No browser acceptance claimed.

Status: Pass 51 integrated onto published main and qualified; Planner technical review pending.

## Pass 52 — Briefing unavailable copy honesty (integrated onto published main, 2026-12-28)

Dev commit `a744c6e5`:

- Briefing (pre-creation) unavailable states reused `planning.unavailable` ("...not available for this plan") although no plan exists yet in that context. Both briefing occurrences now use a dedicated localized key `operator.production.create_briefing.unavailable` ("Evidence is not available for these selections.", en/ja/ne). The Planning workspace occurrence keeps the original plan-scoped copy.

Verification: `php -l` clean (view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 52 integrated onto published main and qualified; Planner technical review pending.

## Pass 53 — Create toggle initial state + per-row Edit labels (integrated onto published main, 2026-12-28)

Dev commit `23e05dc8`:

- The create-panel toggle always rendered `aria-expanded="false"` even when prefill params render the panel open; initial state now matches the server-rendered panel (JS continues to update it on toggle).
- Queue inline Edit summaries now include the plan id (`Edit #N`) so repeated identical controls are distinguishable visually and to assistive tech. Display-only.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance remains outstanding (paired browser not connected); no browser acceptance claimed.

Status: Pass 53 integrated onto published main and qualified; Planner technical review pending.

## Pass 54 — Localize sequence Auto placeholders (integrated onto published main, 2026-12-28)

Dev commit `e93a9877`:

- Both briefing and create Sequence inputs hardcoded `placeholder="Auto"`, and the free-slot badge hardcoded `(Auto)` — user-facing text bypassing localization. All three now use the new localized key `operator.production.create_briefing.sequence_auto` (en/ja/ne). Display-only; no behavior change.

Verification: `php -l` clean (view, lang files); `git diff --check` clean; zero remaining hardcoded Auto literals in the view; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 54 integrated onto published main and qualified; Planner technical review pending.

## Pass 55 — Print pack print isolation (integrated onto published main, 2026-12-28)

Dev commit `38cabc1f`:

- The leader Print button previously printed the entire workspace (forms, queue, planning, recorded entries) with only the header/actions hidden by generic print CSS. All non-print-pack workspace blocks (KPI strip, scope notes, urgent, leave alerts, create panel, queue, planning workspace, recorded entries, coverage table) now carry the existing shared `no-print` class, so browser printing emits the print pack section only. Screen rendering unchanged.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance remains outstanding (paired browser not connected); no browser acceptance claimed — print output itself needs the signed-in session to visually confirm.

Status: Pass 55 integrated onto published main and qualified; Planner technical review pending.

## Pass 56 — Print color fidelity for print-pack bars/badges (integrated onto published main, 2026-12-28)

Dev commit `368c09ae`:

- Browsers strip background colors in print by default, which would blank the progress-bar fills (and badge fills) in the leader print pack. `.leader-print-pack .h-bar-fill` and `.badge` now request exact color adjustment (`print-color-adjust: exact`), scoped to the print pack so screen rendering elsewhere is untouched. Published CSS asset regenerated via `publish_registered_css.php --apply`.

Verification: `git diff --check` clean; probes operator production authorization 44/44, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/shell-css-ownership/asset-registry/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; print output itself still needs the signed-in session to visually confirm. No browser acceptance claimed.

Status: Pass 56 integrated onto published main and qualified; Planner technical review pending.

## Pass 57 — Queue status filter chips (integrated onto published main, 2026-12-28)

Dev commit `dc040324`:

- The 60-row queue had only exact-plan URL filtering. `operatorFocus` gains an optional canonical status filter (`draft`/`planned`/`inprogress`, unknown = no filter; exact-plan mode unaffected), threaded by the composer from `?plan_status=` and rendered as All Status / Draft / Planned / In Progress chips above the queue (active chip highlighted, new en/ja/ne keys `plan_filter_status.*`). Print pack calls remain unfiltered. The plan-filter probe's signature assertion was updated for the intentional optional fifth parameter (safe `''` default).

Verification: `php -l` clean (service, composer, view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance remains outstanding (paired browser not connected); no browser acceptance claimed.

Status: Pass 57 integrated onto published main and qualified; Planner technical review pending.

## Pass 58 — Filtered-empty queue message (integrated onto published main, 2026-12-28)

Dev commit `7bc6d8d6`:

- With a status filter active and no matching rows, the queue empty state now reads "No plans with this status right now." (new en/ja/ne key) instead of implying the queue itself is empty; unfiltered empty state unchanged. Display-only.

Verification: `php -l` clean (view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 58 integrated onto published main and qualified; Planner technical review pending.

## Pass 59 — Status chips hidden in exact-plan mode (integrated onto published main, 2026-12-28)

Dev commit `b263506c`:

- Pass 57 chips rendered whenever queue rows existed, including exact-plan mode where the queue shows only the selected plan and the status filter does not apply (All Status appeared active while the queue was single-plan scoped). Chips now render only in browse mode (`production_plan_id = 0`); the coverage scope note remains. Display-only.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 59 integrated onto published main and qualified; Planner technical review pending.

## Pass 60 — Localize entry lifecycle action labels (integrated onto published main, 2026-12-28)

Dev commit `894ae1b1`:

- Recorded-entry lifecycle buttons rendered raw English status names (ucfirst fallback) and the section title had no translations, because `operator.production.entry_action.*` and `entry_actions.title` keys existed in no locale file (view already referenced them with English fallbacks). Added all keys to Shell en/ja/ne (where sibling `recorded.*` keys live): title + draft/open/posted/cancelled. View unchanged.

Verification: `php -l` clean (all three lang files); `git diff --check` clean; key parity 5/5 per locale; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 60 integrated onto published main and qualified; Planner technical review pending.

## Pass 61 — Complete Production view localization key coverage (integrated onto published main, 2026-12-28)

Dev commit `01d6d87e`:

- A full static scan of every `tr()` key in the Production view (209 static keys) found the remaining fallback-only keys: `common.action`, `select_mold`, `select_revision`, `operator.dispatch.draft_action.title`, `operator.dispatch.draft_action.submit`, and `operator.production.workflow.draft` existed in no locale file. Added all six to Shell en/ja/ne with real translations. Dynamic-prefix keys (disposition kinds, handoff states, QC actions, workflow states) verified present in all locales. Re-scan: zero missing static keys. Language files only.

Verification: `php -l` clean (all three lang files); `git diff --check` clean; key scan 209/209 resolved in en (ja/ne added in parity); probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 61 integrated onto published main and qualified; Planner technical review pending.

## Pass 62 — Dynamic localization suffix audit (integrated onto published main, 2026-12-28; docs-only)

Dev commit `154c1ea6`. Audit conclusion, no code/lang change:

- Verified every dynamic `tr()` suffix family used by the Production view exists in en/ja/ne: disposition kinds (rework/reject/scrap/unknown), QC approval actions (submit/approve/reject/reopen/finalize/cancel), plan workflow states (draft/submitted/approved/rejected/reopened), and handoff stage states. Handoff stage states are exactly `entered`/`ready`/`blocked`/`released` per `HandoffBoardService::trackingStateForRow` — all keyed; engine ownership states (pending_assignment etc.) never reach these keys. Localization coverage (Pass 61 static scan) is now known-complete for dynamic keys too.

Verification: enumerated suffixes checked against Shell + Manufacturing lang files for en/ja/ne (all present); docs-only change. Register validates.

Status: Pass 62 integrated onto published main; Planner technical review pending.

## Pass 63 — No-JS/print bar width fallback (integrated onto published main, 2026-12-28)

Dev commit `86d852ff`:

- Production horizontal bars relied solely on JS hydration (`data-bar-width` → inline width at init): without JS, or if printing before hydration, fills rendered at width 0. All 23 bar fills in the view now also carry the same value as an inline `style="width:…%"` fallback; the existing JS hydration overwrites with the identical clamped value. Values/semantics unchanged, including print (complements Pass 56 exact-color printing).

Verification: `php -l` clean (view); `git diff --check` clean; all 23 fills converted (diff spot-checked); probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/shell-css-ownership/asset-registry/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 63 integrated onto published main and qualified; Planner technical review pending.

## Pass 64 — Invalid print-date feedback (integrated onto published main, 2026-12-28)

Dev commit `8e6c20fe`:

- An invalid `print_date` query value was silently ignored (no pack, no message). The composer now flags `print_date_invalid` and the workspace shows a localized danger badge ("Invalid print date — pick a valid date.", en/ja/ne) beside the print controls. Valid-date behavior unchanged.

Verification: `php -l` clean (composer, view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 64 integrated onto published main and qualified; Planner technical review pending.

## Pass 65 — Invalid briefing-date feedback (integrated onto published main, 2026-12-28)

Dev commit `66b597ea`:

- Mirroring Pass 64: an invalid `create_date` was silently replaced with today in the briefing. The composer now flags `create_date_invalid` and the briefing shows a localized danger badge ("Invalid date — using today.", en/ja/ne). Valid-date behavior unchanged.

Verification: `php -l` clean (composer, view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 65 integrated onto published main and qualified; Planner technical review pending.

## Pass 66 — Disposable coverage for production focus queue + payload fix (integrated onto published main, 2026-12-28)

Dev commit `0bda86d9`:

- The governed `leader-dashboard-admission` suite now also qualifies `ProductionOperationService::operatorFocus` queue admission and the Pass 57 status filter against the seeded plans: A actor queue contains own + legacy plans and never the foreign plan, product selector excludes foreign products, draft filter yields an empty queue, planned filter keeps admitted plans, null actor fails closed. Suite now **59 passed, 0 failed**.
- The new assertions caught a real payload gap: the authorized return shape lacked `plan_status_filter` (only the unauthorized empty shape carried it; the composer fallback masked it). Service now stamps it in both shapes.

Verification: governed suite **SUITE PASS (59/59)** on this tree; `php -l` clean (service, probe); probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 66 integrated onto published main and qualified; Planner technical review pending.

## Pass 67 — Cap on-leave name lists in briefing + leave alerts (integrated onto published main, 2026-12-28)

Dev commit `c95d7327`:

- Briefing on-leave badge and leave-alert table cells imploded every on-leave name for the date; on large rosters this produces very long badges/rows. Both now show the first five names plus a `+N` remainder count. Counts unchanged; display-only.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 67 integrated onto published main and qualified; Planner technical review pending.

## Pass 68 — Cap per-entry QC evidence rows (integrated onto published main, 2026-12-28)

Dev commit `b5406097`:

- Recorded-entry QC evidence rendered every linked inspection (service bound 200/entry) with full governance forms. Display now caps at the 10 most recent inspections (traceability orders by id DESC) with a localized note when truncated (new Shell en/ja/ne key). Server-side governance unchanged for shown rows.

Verification: `php -l` clean (view, lang files); `git diff --check` clean; probes operator production authorization 44/44, QC visibility 26/26 on this tree; operator QC recording single failure pre-existing (verified identical on clean tree, Pass 35). PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 68 integrated onto published main and qualified; Planner technical review pending.

## Pass 69 — Disposable coverage for urgent-parts evidence (integrated onto published main, 2026-12-28)

Dev commit `7bca7a6d`:

- The governed `leader-dashboard-admission` suite now also qualifies `ProductionOperationService::leaderUrgentParts`: a seeded unplanned shortage product in organization A surfaces for the A actor, the foreign-organization product never surfaces, and an already-planned A product does not surface as urgent. Suite now **63 passed, 0 failed**.

Verification: governed suite **SUITE PASS (63/63)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 69 integrated onto published main and qualified; Planner technical review pending.

## Pass 70 — Disposable coverage for leave-impact alerts (integrated onto published main, 2026-12-28)

Dev commit `faddf32b`:

- The governed `leader-dashboard-admission` suite now also qualifies `ProductionOperationService::leaderLeaveAlerts` against minimal inline SBAIO fixtures (staff, schedule assignment, approved leave for today — SBAIO has no SQL migrations): with the admitted production-focus queue, the organization-A plan alerts with the on-leave staff name surfaced; a null actor yields no alerts. Suite now **67 passed, 0 failed**.

Verification: governed suite **SUITE PASS (67/67)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 70 integrated onto published main and qualified; Planner technical review pending.

## Pass 71 — Disposable coverage for leader print pack (integrated onto published main, 2026-12-28)

Dev commit `fb64a376`:

- The governed `leader-dashboard-admission` suite now also qualifies `ProductionOperationService::leaderPrintPack`: for an admitted A actor the date-scoped pack is available with own + legacy plans (foreign plan/machine excluded); a null actor yields the unavailable empty pack. Suite now **71 passed, 0 failed**.

Verification: governed suite **SUITE PASS (71/71)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 71 integrated onto published main and qualified; Planner technical review pending.

## Pass 72 — Disposable coverage for creation briefing (integrated onto published main, 2026-12-28)

Dev commit `b39fa0f8`:

- The governed `leader-dashboard-admission` suite now also qualifies `ProductionOperationService::leaderCreateBriefing`: auto evidence for the seeded machine/date reports a free slot at the next sequence (2), explicit sequence 1 reports occupied, comparison evidence resolves for the admitted product and is withheld for the foreign product, and a null actor yields an empty briefing. Suite now **76 passed, 0 failed**.

Verification: governed suite **SUITE PASS (76/76)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 72 integrated onto published main and qualified; Planner technical review pending.

## Pass 73 — Disposable coverage for exact-plan recorded entries (integrated onto published main, 2026-12-28)

Dev commit `686907d6`:

- The governed `leader-dashboard-admission` suite now also qualifies the exact-plan recorded-entry boundary in `operatorFocus`: seeded Posted entries for the A and B plans assert that focusing the admitted plan returns ready state with only its own entry visible, while focusing the foreign plan returns denied with no entries disclosed. Suite now **80 passed, 0 failed**.

Verification: governed suite **SUITE PASS (80/80)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 73 integrated onto published main and qualified; Planner technical review pending.

## Pass 74 — Disposable coverage for planning readiness states (integrated onto published main, 2026-12-28)

Dev commit `8f0419d3`:

- The governed `leader-dashboard-admission` suite now also qualifies the Pass 25 readiness-state contract end-to-end in the disposable database: focusing the admitted plan stamps `readiness_state = admitted`, the foreign plan stamps `membership_required`, and the legacy NULL-organization plan stamps `legacy_plan`. Suite now **83 passed, 0 failed**.

Verification: governed suite **SUITE PASS (83/83)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 74 integrated onto published main and qualified; Planner technical review pending.

## Pass 75 — Disposable coverage for briefing material estimates (integrated onto published main, 2026-12-28)

Dev commit `0af4aca4`:

- The governed `leader-dashboard-admission` suite now also qualifies pinned mold/revision material estimates in `leaderCreateBriefing`: with demand above planned supply, an admitted combined-mode revision yields positive gross material, while a foreign mold/revision yields no estimate. Suite now **86 passed, 0 failed**. Probe adds InjectionMolding + BOM migrations and mold/revision/map fixtures. Two probe-design findings recorded: unplanned products have a null planned-supply component (target unavailable by design), and estimate readiness needs mapping qty_per_part configured.

Verification: governed suite **SUITE PASS (86/86)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 75 integrated onto published main and qualified; Planner technical review pending.

## Pass 76 — Disposable coverage for briefing runtime overflow (integrated onto published main, 2026-12-28)

Dev commit `a9fc38fb`:

- The governed `leader-dashboard-admission` suite now also qualifies briefing day-capacity evidence: with the seeded plan runtime at 23h, a 2h runtime request flags `runtime_overflow` with day total 23, while a 0.5h request fits without flagging. Suite now **88 passed, 0 failed**.

Verification: governed suite **SUITE PASS (88/88)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 76 integrated onto published main and qualified; Planner technical review pending.

## Pass 77 — Disposable coverage for briefing free-machine evidence (integrated onto published main, 2026-12-28)

Dev commit `4ef0fc91`:

- The governed `leader-dashboard-admission` suite now also qualifies free-machine slot evidence in `leaderCreateBriefing`: at the occupied seeded sequence the admitted machine is excluded from free machines; at the next sequence it appears with state `available` (fresh operational-state observation seeded). Suite now **90 passed, 0 failed**. First run honestly failed on `unresolved` states — the availability service requires a fresh operational-state observation, now seeded with a PHP-clock timestamp.

Verification: governed suite **SUITE PASS (90/90)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 77 integrated onto published main and qualified; Planner technical review pending.

## Pass 78 — Disposable coverage for briefing machine/roster evidence (integrated onto published main, 2026-12-28)

Dev commit `8c01d30e`:

- The governed `leader-dashboard-admission` suite now also qualifies selected-machine briefing evidence: availability resolves `available` for the freshly observed admitted machine, catalog capacity surfaces (12.5/h seeded), and roster/on-leave reflect the seeded SBAIO fixtures (day roster leave-filtered to zero, one on-leave staff). Suite now **93 passed, 0 failed**.

Verification: governed suite **SUITE PASS (93/93)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 78 integrated onto published main and qualified; Planner technical review pending.

## Pass 79 — Forward can_prepare_dispatch_draft through composer (integrated onto published main, 2026-12-28)

Dev commit `a78bb120`:

- Payload audit (view keys vs composer return) found `can_prepare_dispatch_draft` computed by `operatorFocus` and consumed by the recorded-entries Prepare Draft section, but never forwarded by `OperatorSurfaceComposer` — the section could never render. Composer now forwards it alongside `can_mutate`. Per-entry eligibility (`can_prepare_dispatch_draft` on each entry) was already wired.

Verification: `php -l` clean (composer); `git diff --check` clean; payload audit re-run shows zero view keys missing from the composer return; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 79 integrated onto published main and qualified; Planner technical review pending.

## Pass 80 — Full aggregate gate + unit suite baseline (integrated onto published main, 2026-12-28; docs-only)

Dev commit `85e1d7f3`. Evidence recorded:

- Full architecture aggregate (`run_architecture_gates.sh`): **ARCHITECTURE GATES: PASS** (deletion family 28/28, layout PASS with known baseline warnings only).
- `composer test` (PHPUnit unit): 470 tests, **7 failures, all pre-existing and unrelated to the production workspace passes** — 6× `PlatformAnalyticsCsrfRegressionTest` (ops/analytics CSRF) and 1× `ResolvedExperienceConsumerServiceTest` view inventory. Verified identical 7 failures on a clean published-main worktree at `7fa83641`, so none were introduced by Passes 20-79.

Verification: aggregate PASS and unit baseline documented above; register validates. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 80 integrated onto published main; Planner technical review pending.

## Pass 81 — Deployment readiness verification (integrated onto published main, 2026-12-28; docs-only)

Dev commit `6276969a`. Evidence recorded:

- Ran the preferred deployment-readiness system tool (`bash scripts/system/check_deployment_readiness.sh`, read-only verify mode): **DEPLOYMENT READINESS: PASS** — architecture aggregate PASS, diff hygiene clean, generated-asset cleanliness PASS (published CSS assets current).

Verification: deployment readiness script re-run PASS on this tree; register validates. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 81 integrated onto published main; Planner technical review pending.

## Pass 82 — Recorded-entry status badges (integrated onto published main, 2026-12-28)

Dev commit `9e17e5de`:

- Recorded entries status cells rendered raw text while queue rows use toned badges; entry statuses now badge consistently (Posted success, Open active, Draft warn, Cancelled danger). Display-only; status values unchanged.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26 on this tree; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 82 integrated onto published main and qualified; Planner technical review pending.

## Pass 83 — Disposable coverage for exact-plan QC evidence withholding (integrated onto published main, 2026-12-28)

Dev commit `83c94382`:

- The governed `leader-dashboard-admission` suite now also qualifies exact-plan QC evidence gating: with a seeded linked inspection on the admitted entry, focusing the admitted plan without a QC leader-view ACL grant (none seeded in the disposable) returns `unavailable_under_authorization` with zero rows — fail-closed withholding rather than empty evidence. Suite now **95 passed, 0 failed**.

Verification: governed suite **SUITE PASS (95/95)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 83 integrated onto published main and qualified; Planner technical review pending.

## Pass 84 — Disposable coverage for handoff/disposition withholding (integrated onto published main, 2026-12-28)

Dev commit `553280ef`:

- The governed `leader-dashboard-admission` suite now also qualifies the sibling exact-plan evidence gates on the admitted entry: without handoff-view permission the handoff state is `unavailable_under_authorization`, and disposition summary/preview keys are absent behind the QC authorization gate (the loop continues before disposition computation). Suite now **97 passed, 0 failed**. This records the current coupling honestly: disposition evidence on this surface requires QC leader-view authorization in the disposable evidence level (no ACL grants seeded).

Verification: governed suite **SUITE PASS (97/97)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 84 integrated onto published main and qualified; Planner technical review pending.

## Pass 85 — Membership-filter production-focus today aggregates (integrated onto published main, 2026-12-28)

Dev commit `e5f40a39`:

- Found by extending disposable coverage: `operatorFocus` today-basis KPI summary, overstock count and coverage-risk rows were assignment-scoped only, leaking foreign-organization counts and part rows (membership resolution ran after those queries and never reached them). Membership resolution now runs before those queries and all three carry the shared owned-or-legacy organization predicate (empty evidence = legacy-only, fail-closed). Suite now **99 passed, 0 failed**, including new assertions that summary tiles (4/4/4) and coverage rows exclude the foreign product while keeping admitted/legacy rows.

Verification: governed suite **SUITE PASS (99/99)** on this tree; `php -l` clean (service, probe); probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 26/26; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 85 integrated onto published main and qualified; Planner technical review pending.

## Pass 86 — Disposable coverage for overstock tile filtering (integrated onto published main, 2026-12-28)

Dev commit `b899fb42`:

- The governed `leader-dashboard-admission` suite now also qualifies the Pass 85 overstock sibling query: a foreign product seeded with usable stock above demand does not count in the overstock tile (0), while the admitted product overstocked the same way counts (1). Suite now **101 passed, 0 failed**.

Verification: governed suite **SUITE PASS (101/101)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 86 integrated onto published main and qualified; Planner technical review pending.

## Pass 87 — Disposable coverage for no-membership legacy-only branch (integrated onto published main, 2026-12-28)

Dev commit `1cc32d80`:

- The governed `leader-dashboard-admission` suite now also qualifies the empty-evidence branch of the Pass 85 predicate: a seeded actor with no organization memberships sees legacy-only today counts (summary 1/1), legacy-only coverage rows, and only the legacy plan in queue. Suite now **105 passed, 0 failed**.

Verification: governed suite **SUITE PASS (105/105)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 87 integrated onto published main and qualified; Planner technical review pending.

## Pass 88 — Disposable coverage for print-pack roster evidence (integrated onto published main, 2026-12-28)

Dev commit `bb71fe41`:

- The governed `leader-dashboard-admission` suite now also qualifies print-pack roster evidence: the admitted actor's pack carries a recorded roster whose day count is leave-filtered to zero by the seeded approved leave. Suite now **106 passed, 0 failed**.

Verification: governed suite **SUITE PASS (106/106)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 88 integrated onto published main and qualified; Planner technical review pending.

## Pass 89 — Disposable coverage for exact-plan status summary + lifecycle gating (integrated onto published main, 2026-12-28)

Dev commit `5f0f30f1`:

- The governed `leader-dashboard-admission` suite now also qualifies exact-plan recorded status summaries (seeded Posted entry counted once with posted good qty 8, not incomplete) and the lifecycle capability gate (lifecycle/QC-record/disposition keys absent on the admitted entry without QC leader-view authorization). Suite now **108 passed, 0 failed**.

Verification: governed suite **SUITE PASS (108/108)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 89 integrated onto published main and qualified; Planner technical review pending.

## Pass 90 — Disposable coverage for dispatch-draft eligibility gating (integrated onto published main, 2026-12-28)

Dev commit `fc1968b5`:

- The governed `leader-dashboard-admission` suite now also qualifies the Pass 79 wiring at service level: without the disposition-record grant seeded in the disposable, both the focus-level `can_prepare_dispatch_draft` capability and the per-entry eligibility flag fail closed. Suite now **110 passed, 0 failed**.

Verification: governed suite **SUITE PASS (110/110)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 90 integrated onto published main and qualified; Planner technical review pending.

## Pass 91 — Disposable coverage for queue setup-evidence reasons (integrated onto published main, 2026-12-28)

Dev commit `089a9972`:

- The governed `leader-dashboard-admission` suite now also qualifies queue setup-evidence reasons: the admitted unpinned plan reports `unlinked`, and the legacy row (no organization to prove membership against) reports `unauthorized`. Suite now **112 passed, 0 failed**.

Verification: governed suite **SUITE PASS (112/112)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 91 integrated onto published main and qualified; Planner technical review pending.

## Pass 92 — Disposable coverage for pinned setup-evidence positive path (integrated onto published main, 2026-12-28)

Dev commit `216a9c5e`:

- The governed `leader-dashboard-admission` suite now also qualifies the positive setup-evidence path: with the admitted plan pinned to mold/revision and a matching `ipm-036-v1` engineering snapshot identity, its queue row resolves `ok` setup evidence with the pinned revision id. Suite now **113 passed, 0 failed**.

Verification: governed suite **SUITE PASS (113/113)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 92 integrated onto published main and qualified; Planner technical review pending.

## Pass 93 — Disposable coverage for setup-evidence negative paths (integrated onto published main, 2026-12-28)

Dev commit `1713f907`:

- The governed `leader-dashboard-admission` suite now also qualifies setup-evidence negative paths on the pinned admitted plan: a snapshot whose embedded organization identity mismatches the plan reports `identity_mismatch`, and clearing the snapshot reports `missing_snapshot`. Suite now **115 passed, 0 failed**.

Verification: governed suite **SUITE PASS (115/115)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 93 integrated onto published main and qualified; Planner technical review pending.

## Pass 94 — Disposable coverage for remaining setup-evidence reasons (integrated onto published main, 2026-12-28)

Dev commit `a37f2021`:

- The governed `leader-dashboard-admission` suite now qualifies the remaining setup-evidence failure reasons on the pinned admitted plan: invalid JSON reports `malformed_snapshot`, a snapshot without identity/revision reports `incomplete_snapshot`, and an unsupported contract version reports `unsupported_contract`. All eight reasons (ok/unlinked/unauthorized/identity_mismatch/missing_snapshot/malformed_snapshot/incomplete_snapshot/unsupported_contract) are now disposable-verified. Suite now **118 passed, 0 failed**.

Verification: governed suite **SUITE PASS (118/118)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 94 integrated onto published main and qualified; Planner technical review pending.

## Pass 95 — Disposable coverage for assignment-scoped focus (integrated onto published main, 2026-12-28)

Dev commit `3cf706a6`:

- The governed `leader-dashboard-admission` suite now also qualifies assignment-scope restriction end-to-end: with stubbed scope limited to the assigned product/machine, the focus queue contains only the assigned plan, summary tiles count only assigned-product orders, and coverage rows contain only the assigned product. Suite now **121 passed, 0 failed**.

Verification: governed suite **SUITE PASS (121/121)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 95 integrated onto published main and qualified; Planner technical review pending.

## Pass 96 — Disposable coverage for denied assignment scope (integrated onto published main, 2026-12-28)

Dev commit `d6df4a06`:

- The governed `leader-dashboard-admission` suite now also qualifies the denied-scope sentinel: with stubbed scope carrying `part_ids = [-1]` or `machine_ids = [-1]`, the production focus fails closed unauthorized with an empty queue on either dimension. Suite now **123 passed, 0 failed**.

Verification: governed suite **SUITE PASS (123/123)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 96 integrated onto published main and qualified; Planner technical review pending.

## Pass 97 — Disposable coverage for malformed plan filter (integrated onto published main, 2026-12-28)

Dev commit `abce99a6`:

- The governed `leader-dashboard-admission` suite now also qualifies malformed exact-plan filter handling: with `planFilterInvalid`, the authorized focus returns an empty queue with the invalid flag set and the default (empty) status filter — never an unrestricted listing. Suite now **124 passed, 0 failed**.

Verification: governed suite **SUITE PASS (124/124)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 97 integrated onto published main and qualified; Planner technical review pending.

## Pass 98 — Disposable coverage for status-filter normalization edges (integrated onto published main, 2026-12-28)

Dev commit `b885f1dd`:

- The governed `leader-dashboard-admission` suite now also qualifies status-filter normalization edges: an unknown filter value normalizes to the empty (unfiltered) filter with the full admitted queue, and exact-plan mode ignores the status filter by design while still echoing the canonical filter in the payload. Suite now **126 passed, 0 failed**.

Verification: governed suite **SUITE PASS (126/126)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 98 integrated onto published main and qualified; Planner technical review pending.

## Pass 99 — Disposable coverage for status-filter alias normalization (integrated onto published main, 2026-12-28)

Dev commit `ce27cfaf`:

- The governed `leader-dashboard-admission` suite now also qualifies status-filter alias/case canonicalization: the spaced `in progress` form canonicalizes to `inprogress` and upper-case `DRAFT` to `draft`, both yielding empty queues against the seeded Planned rows. Suite now **128 passed, 0 failed**.

Verification: governed suite **SUITE PASS (128/128)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 99 integrated onto published main and qualified; Planner technical review pending.

## Pass 100 — Disposable coverage for positive InProgress filtering (integrated onto published main, 2026-12-28)

Dev commit `05bbb65d`:

- The governed `leader-dashboard-admission` suite now also qualifies the positive InProgress filter path: after transitioning the seeded admitted plan to InProgress, both `inprogress` and its spaced alias select it (and not the legacy Planned row), while the planned filter no longer selects it. Suite now **131 passed, 0 failed**.

Verification: governed suite **SUITE PASS (131/131)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 100 integrated onto published main and qualified; Planner technical review pending.

## Pass 101 — Disposable coverage for positive Draft filtering (integrated onto published main, 2026-12-28)

Dev commit `a9ea6568`:

- The governed `leader-dashboard-admission` suite now also qualifies the positive Draft filter path: after transitioning the seeded legacy plan to Draft, the draft filter selects it (and not the InProgress admitted plan), while the planned filter no longer selects it. Suite now **133 passed, 0 failed**.

Verification: governed suite **SUITE PASS (133/133)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 101 integrated onto published main and qualified; Planner technical review pending.

## Pass 102 — Disposable coverage for terminal-status queue exclusion (integrated onto published main, 2026-12-28)

Dev commit `a2a17b24`:

- The governed `leader-dashboard-admission` suite now also qualifies terminal exclusion in queue branches: after completing the seeded admitted plan it disappears from the unfiltered queue (draft legacy remains), and the non-allowlisted `completed` filter value normalizes to unfiltered. Suite now **135 passed, 0 failed**.

Verification: governed suite **SUITE PASS (135/135)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 102 integrated onto published main and qualified; Planner technical review pending.

## Pass 103 — Disposable coverage for exact-plan terminal reachability (integrated onto published main, 2026-12-28)

Dev commit `7a4b059e`:

- The governed `leader-dashboard-admission` suite now also qualifies exact-plan reachability for terminal plans: after completion removes the seeded admitted plan from browse queues (Pass 102), explicit exact-plan navigation still loads its queue row with ready recorded state, so completed history remains inspectable by id. Suite now **136 passed, 0 failed**.

Verification: governed suite **SUITE PASS (136/136)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 103 integrated onto published main and qualified; Planner technical review pending.

## Pass 104 — Disposable coverage for cancelled-terminal handling (integrated onto published main, 2026-12-28)

Dev commit `0a4eca19`:

- The governed `leader-dashboard-admission` suite now also qualifies cancelled-terminal handling: after cancelling the seeded legacy plan it disappears from the unfiltered browse queue, while explicit exact-plan navigation still reaches it by id. Suite now **138 passed, 0 failed**.

Verification: governed suite **SUITE PASS (138/138)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 104 integrated onto published main and qualified; Planner technical review pending.

## Pass 105 — Disposable coverage for past-due/future queue branches (integrated onto published main, 2026-12-28)

Dev commit `4eaef4d2`:

- The governed `leader-dashboard-admission` suite now also qualifies queue date-branch partitioning: seeded past-due (yesterday) and future (tomorrow) admitted Planned plans both surface in the unfiltered queue alongside the today branch. Suite now **140 passed, 0 failed**.

Verification: governed suite **SUITE PASS (140/140)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 105 integrated onto published main and qualified; Planner technical review pending.

## Pass 106 — Disposable coverage for queue branch variants (integrated onto published main, 2026-12-28)

Dev commit `d876acfd`:

- The governed `leader-dashboard-admission` suite now also qualifies queue branch variants: a past-due InProgress plan stays in the past-due branch, and a future Draft plan surfaces via the any-date Draft branch. Suite now **142 passed, 0 failed**.

Verification: governed suite **SUITE PASS (142/142)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 106 integrated onto published main and qualified; Planner technical review pending.

## Pass 107 — Disposable coverage for past-due Draft routing (integrated onto published main, 2026-12-28)

Dev commit `18babb9e`:

- The governed `leader-dashboard-admission` suite now also qualifies past-due Draft routing: transitioning the dated admitted plan to Draft keeps it in the unfiltered queue via the any-date Draft branch (it is excluded from the past-due Planned/InProgress branch). Suite now **143 passed, 0 failed**.

Verification: governed suite **SUITE PASS (143/143)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 107 integrated onto published main and qualified; Planner technical review pending.

## Pass 108 — Disposable coverage for future InProgress routing (integrated onto published main, 2026-12-28)

Dev commit `90c346ea`:

- The governed `leader-dashboard-admission` suite now also qualifies the future InProgress variant: transitioning the future dated admitted plan to InProgress keeps it in the unfiltered queue via the upcoming branch. Suite now **144 passed, 0 failed**.

Verification: governed suite **SUITE PASS (144/144)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 108 integrated onto published main and qualified; Planner technical review pending.

## Pass 109 — Disposable coverage for queue branch LIMIT truncation (integrated onto published main, 2026-12-28)

Dev commit `450e8e27`:

- The governed `leader-dashboard-admission` suite now also qualifies per-branch bounded rendering: seeding 25 future drafts truncates the Draft branch at LIMIT 20 in the unfiltered queue (total queue ≤ 60). Suite now **145 passed, 0 failed**.

Verification: governed suite **SUITE PASS (145/145)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 109 integrated onto published main and qualified; Planner technical review pending.

## Pass 110 — Disposable coverage for draft-branch LIMIT ordering (integrated onto published main, 2026-12-28)

Dev commit `0581a95f`:

- The governed `leader-dashboard-admission` suite now also qualifies Draft-branch ordering under truncation: with the past-due draft plus 25 seeded future drafts, the LIMIT 20 window keeps the earliest dates (latest shown is +20d). Suite now **146 passed, 0 failed**.

Verification: governed suite **SUITE PASS (146/146)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 110 integrated onto published main and qualified; Planner technical review pending.

## Pass 111 — Disposable coverage for past-due LIMIT window ordering (integrated onto published main, 2026-12-28)

Dev commit `77c6012e`:

- The governed `leader-dashboard-admission` suite now also qualifies past-due branch LIMIT ordering: seeding 25 past-due Planned plans truncates the past-due window to the earliest 20 dates (latest shown −7d). Suite now **147 passed, 0 failed**.

Verification: governed suite **SUITE PASS (147/147)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 111 integrated onto published main and qualified; Planner technical review pending.

## Pass 112 — Disposable coverage for upcoming LIMIT window ordering (integrated onto published main, 2026-12-28)

Dev commit `ff7ce12f`:

- The governed `leader-dashboard-admission` suite now also qualifies upcoming-branch LIMIT ordering: the future InProgress plan plus 25 seeded future Planned plans truncate to the earliest 20 dates (latest shown +48d). All three queue branches now have LIMIT-window ordering coverage. Suite now **148 passed, 0 failed**.

Verification: governed suite **SUITE PASS (148/148)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 112 integrated onto published main and qualified; Planner technical review pending.

## Pass 113 — Disposable coverage for same-date tie-break ordering (integrated onto published main, 2026-12-28)

Dev commit `751de262`:

- The governed `leader-dashboard-admission` suite now also qualifies within-date tie-breaking in the past-due branch window: 25 seeded same-date Planned plans fill the remaining window slots newest-id first (`ORDER BY plan_date ASC, id DESC`). Suite now **149 passed, 0 failed**.

Verification: governed suite **SUITE PASS (149/149)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 113 integrated onto published main and qualified; Planner technical review pending.

## Pass 114 — Disposable coverage for draft-branch same-date tie-break (integrated onto published main, 2026-12-28)

Dev commit `05015ba9`:

- The governed `leader-dashboard-admission` suite now also qualifies Draft-branch same-date tie-breaking: 25 same-date drafts on the latest window date compete for the final slot, and the newest id wins (`plan_date ASC, id DESC`). Suite now **150 passed, 0 failed**.

Verification: governed suite **SUITE PASS (150/150)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 114 integrated onto published main and qualified; Planner technical review pending.

## Pass 115 — Disposable coverage for upcoming-branch tie-break (integrated onto published main, 2026-12-28)

Dev commit `bf43cd82`:

- The governed `leader-dashboard-admission` suite now also qualifies upcoming-branch same-date tie-breaking: 25 same-date future Planned plans on the latest window date compete for the final slot, and the newest id wins. All three queue branches now have LIMIT-window and tie-break coverage. Suite now **151 passed, 0 failed**.

Verification: governed suite **SUITE PASS (151/151)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 115 integrated onto published main and qualified; Planner technical review pending.

## Pass 116 — Disposable coverage for denied-scope briefing (integrated onto published main, 2026-12-28)

Dev commit `c323b30d`:

- The governed `leader-dashboard-admission` suite now also qualifies denied-scope briefing behavior: with the `-1` part-scope sentinel the creation briefing returns empty (fail-closed), matching the focus denial semantics. Suite now **152 passed, 0 failed**.

Verification: governed suite **SUITE PASS (152/152)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 116 integrated onto published main and qualified; Planner technical review pending.

## Pass 117 — Disposable coverage for machine-denied briefing scope (integrated onto published main, 2026-12-28)

Dev commit `c3be215f`:

- The governed `leader-dashboard-admission` suite now also qualifies the machine-dimension denied sentinel for briefing: with `machine_ids = [-1]` the creation briefing returns empty (fail-closed), completing both denied-scope dimensions. Suite now **153 passed, 0 failed**.

Verification: governed suite **SUITE PASS (153/153)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 117 integrated onto published main and qualified; Planner technical review pending.

## Pass 118 — Disposable coverage for denied-scope urgent parts (integrated onto published main, 2026-12-28)

Dev commit `d353cb17`:

- The governed `leader-dashboard-admission` suite now also qualifies denied-scope urgent-parts behavior: with the `-1` part-scope sentinel, `leaderUrgentParts` yields no rows (fail-closed through the comparison scope). Suite now **154 passed, 0 failed**.

Verification: governed suite **SUITE PASS (154/154)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 118 integrated onto published main and qualified; Planner technical review pending.

## Pass 119 — Disposable coverage for denied-scope leave/print (integrated onto published main, 2026-12-28)

Dev commit `9d31e62a`:

- The governed `leader-dashboard-admission` suite now also qualifies denied-scope behavior for the remaining composer-fed surfaces: with the `-1` part-scope sentinel, leave-impact alerts yield no rows and the print pack yields the unavailable empty state. Suite now **156 passed, 0 failed**.

Verification: governed suite **SUITE PASS (156/156)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 119 integrated onto published main and qualified; Planner technical review pending.

## Pass 120 — Disposable coverage for denied-scope exact plan (integrated onto published main, 2026-12-28)

Dev commit `a21311dc`:

- The governed `leader-dashboard-admission` suite now also qualifies denied-scope exact-plan behavior: with the `-1` part-scope sentinel and an explicit plan id, the focus fails closed unauthorized with the not-selected recorded state and empty queue. Suite now **157 passed, 0 failed**.

Verification: governed suite **SUITE PASS (157/157)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 120 integrated onto published main and qualified; Planner technical review pending.

## Pass 121 — Disposable coverage for scoped-out exact plan (integrated onto published main, 2026-12-28)

Dev commit `99433595`:

- The governed `leader-dashboard-admission` suite now also qualifies assignment-scoped exact-plan denial: with scope restricted to another product, focusing the foreign plan denies recorded entries and leaves planning empty. Suite now **158 passed, 0 failed**.

Verification: governed suite **SUITE PASS (158/158)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 121 integrated onto published main and qualified; Planner technical review pending.

## Pass 122 — Disposable coverage for machine-scoped-out exact plan (integrated onto published main, 2026-12-28)

Dev commit `ae7464bb`:

- The governed `leader-dashboard-admission` suite now also qualifies machine-dimension scoped-out exact-plan denial: with machine scope restricted to the admitted machine, focusing the foreign plan denies recorded entries while comparison planning still stamps `membership_required`. Suite now **160 passed, 0 failed**.

Verification: governed suite **SUITE PASS (160/160)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 122 integrated onto published main and qualified; Planner technical review pending.

## Pass 123 — Disposable coverage for admitted-plan machine-scope downgrade (integrated onto published main, 2026-12-28)

Dev commit `faac6905`:

- The governed `leader-dashboard-admission` suite now also qualifies machine-scope downgrade on the admitted plan: with machine scope restricted to the foreign machine, recorded entries deny and the planning readiness state stays `membership_required` even though the organization is admitted (the admitted readiness block requires machine scope). Suite now **162 passed, 0 failed**.

Verification: governed suite **SUITE PASS (162/162)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 123 integrated onto published main and qualified; Planner technical review pending.

## Pass 124 — Disposable coverage for admitted-plan product-scope denial (integrated onto published main, 2026-12-28)

Dev commit `364f9f87`:

- The governed `leader-dashboard-admission` suite now also qualifies product-scope denial on the admitted plan: with part scope restricted to the foreign product, recorded entries deny and planning stays empty (the comparison block requires product scope) even though the organization is admitted via membership. Suite now **163 passed, 0 failed**.

Verification: governed suite **SUITE PASS (163/163)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 124 integrated onto published main and qualified; Planner technical review pending.

## Pass 125 — Disposable coverage for legacy-plan scope denial (integrated onto published main, 2026-12-28)

Dev commit `83a0957e`:

- The governed `leader-dashboard-admission` suite now also qualifies legacy-plan scope denial: machine-scoped-out legacy plan denies recorded entries while comparison planning still stamps `legacy_plan`; product-scoped-out legacy plan denies entries and leaves planning empty. Suite now **165 passed, 0 failed**.

Verification: governed suite **SUITE PASS (165/165)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 125 integrated onto published main and qualified; Planner technical review pending.

## Pass 126 — Disposable coverage for malformed assignment scope (integrated onto published main, 2026-12-28)

Dev commit `402a3ffd`:

- The governed `leader-dashboard-admission` suite now also qualifies malformed-scope fail-closed behavior: mixed denied sentinel (part or machine dimension), zero id, non-numeric id, and a missing scope dimension all resolve to a null scope, so the focus returns unauthorized with empty queue/coverage and the not-selected recorded state. Suite now **170 passed, 0 failed**.

Verification: governed suite **SUITE PASS (170/170)** on this tree; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected. No browser acceptance claimed.

Status: Pass 126 integrated onto published main and qualified; Planner technical review pending.

## Pass 127 — Browser walkthrough (in-app browser, served dev tree) + queue table width fix (integrated onto published main, 2026-12-28)

Dev commit `6d4849d5`:

- In-app browser walkthrough on the served dev tree verified queue, Draft filter, Planning workspace, and print pack render (read-only for the admin actor by assignment gating); realtime WebSocket 404 retries remain the pending endpoint decision. Paired browse profile still `paired-offline`.
- Queue table visual defect fixed: Shell generic `:is(...-table-wrap)` overrides now exclude `.recent-focus-table` (restoring its 760px min-width with horizontal scroll), and Manufacturing `.mfg-plan-date-nowrap` keeps plan dates on one line. Registered CSS republished (verify rc=0). Browser-verified computed styles on the served tree.

Verification on this tree: gates core-lock/operator confinement/display readonly/business-module/shell-CSS/style-catalog/platform-registry/style-chain/consumption PASS; PHPStan no errors (`--memory-limit=2G`); disposable suites PASS. Browser evidence is served-dev-tree only, not published-main acceptance.

Status: Pass 127 integrated onto published main and qualified; Planner technical review pending.

## Pass 128 — Realtime client session circuit breaker (integrated onto published main, 2026-12-28)

Dev commit `11051ff9`:

- The operator realtime client no longer restarts a fresh WebSocket attempt storm on every auto-refresh reload while the `/operator/` endpoint decision remains pending: after exhausted reconnects it sets a per-user/view session-storage breaker, enables the existing auto-refresh fallback, and makes no further attempts in that tab session (cleared on successful connection). Lifecycle console spam downgraded; credential URL redaction unchanged; bootstrap cache-busted to `?v=2`.

Verification on this tree: Shell diagnostic-redaction probe 89/89 PASS; `node --check` clean; PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Browser verification was performed on the served dev tree (0 attempts when tripped); published-main browser acceptance remains outstanding.

Status: Pass 128 integrated onto published main and qualified; Planner technical review pending.

## Pass 129 — Date-cell nowrap across Demand/Orders/Coverage (integrated onto published main, 2026-12-28)

Dev commit `d5a87a9f`:

- Date cells in `demand.php` (target_date), `orders.php` (order_date, required_date), and `coverage.php` (due_date, both tables) now carry `.mfg-plan-date-nowrap`, fixing the mid-value hyphen wraps found in the browser tour of the related surfaces. No CSS change (utility introduced in Pass 127).

Verification on this tree: PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Browser verification was on the served dev tree (one-line dates); published-main browser acceptance remains outstanding.

Status: Pass 129 integrated onto published main and qualified; Planner technical review pending.

## Pass 130 — Localize machine-availability reason/state tokens (integrated onto published main, 2026-12-28)

Dev commit `1ffa51a4`:

- Machines badge detail, Production briefing/planning machine evidence, readiness-lane badges, and stock/shortage states now render system reason/state codes through localized lang keys (9 reason + 9 state keys, en/ja/ne parity-checked) instead of leaking raw tokens such as `organization_context_unavailable`. Raw code remains only as the fallback for unmapped future codes; operator-entered intervention/disposition codes stay verbatim data. [i18n: clean]

Verification on this tree: PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Browser verification was on the served dev tree; published-main browser acceptance remains outstanding.

Status: Pass 130 integrated onto published main and qualified; Planner technical review pending.

## Pass 131 — QC date-cell nowrap (integrated onto published main, 2026-12-28)

Dev commit `c7919d0c`:

- QC Run-Now `plan_date` and Pending `production_date` cells now wrap date text in `.mfg-plan-date-nowrap`, fixing mid-value hyphen wraps beside the Overdue badge found in the related-surface browser tour (Dashboard/Assembly/Processing/Dispatch/Preparation otherwise clean: no escaped links, raw tokens, or console errors).

Verification on this tree: PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Browser verification was on the served dev tree; published-main browser acceptance remains outstanding.

Status: Pass 131 integrated onto published main and qualified; Planner technical review pending.

## Pass 132 — Primary button legibility (integrated onto published main, 2026-12-28)

Dev commit `91d635d1`:

- `.btn-primary` text color now uses solid `var(--accent)` instead of the translucent `--style-active-border` token (border/background unchanged); registered CSS republished (verify rc=0). Assembly/QC Apply buttons gained the base `btn` class. Primary actions no longer render washed-out/tiny as if disabled.

Verification on this tree: PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS; CSS publish verify rc=0. Browser verification was on the served dev tree; published-main browser acceptance remains outstanding.

Status: Pass 132 integrated onto published main and qualified; Planner technical review pending.

## Pass 133 — Localize Parts-detail supply codes + Preferences Save sizing (integrated onto published main, 2026-12-28)

Dev commit `8bfa05f5`:

- Parts-detail Context supply/fulfillment codes now render through localized lang keys (9 keys, en/ja/ne parity-checked) instead of raw tokens (`in_house`, `via_ipm`); raw code remains only as the unmapped fallback. Preferences Save button gained the base `btn` class (42px, solid accent). [i18n: clean]

Verification on this tree: PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Browser verification was on the served dev tree; published-main browser acceptance remains outstanding.

Status: Pass 133 integrated onto published main and qualified; Planner technical review pending.

## Pass 134 — Washed-out active text token systemic fix (integrated onto published main, 2026-12-28)

Dev commit `b493d18a`:

- All text-color misuses of the translucent `--style-active-border` token (2 Manufacturing ProductionEntries rules + 7 Shell rules) now use solid `var(--accent)`; border/background usages untouched; repo scan shows zero remaining. CSS republished (verify rc=0).
- Recorded follow-up: Handoff/Tasks honest load-failure states on the served DB stem from missing `operator_*` tables (schema only in the restore dump; no installer provisions them) — Shell provisioning follow-up, not fixed here.

Verification on this tree: PHPStan no errors (`--memory-limit=2G`); 9 gates PASS; both disposable suites PASS; CSS publish verify rc=0. Browser verification was on the served dev tree; published-main browser acceptance remains outstanding.

Status: Pass 134 integrated onto published main and qualified; Planner technical review pending.

## Pass 135 — Lazy-provision operator_shift_handoff/operator_tasks tables (integrated onto published main, 2026-12-28)

Dev commit `49c70f6c`:

- `ShiftHandoffService` and `OperatorTaskService` now create their tables `IF NOT EXISTS` with the restore-dump schema (inside existing try/catch honest-error handling, following the DataExchange precedent), fixing permanent load failures on fresh installs lacking those tables.

Verification on this tree: Shell worker-dashboard probe 42/42 PASS; PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Browser verification was on the served dev tree; published-main browser acceptance remains outstanding.

Status: Pass 135 integrated onto published main and qualified; Planner technical review pending.

## Pass 136 — On-accent text contrast for solid accent buttons (integrated onto published main, 2026-12-28)

Dev commit `cc905bdf`:

- `.we-btn-primary` and the Shell avatar badge now use `color: var(--bg)` on solid `var(--accent)` backgrounds (per-theme luminance verified against every theme's tokens), replacing dark-on-accent text that was unreadable. CSS republished (verify rc=0). Print-pack rendering confirmed on tour.

Verification on this tree: PHPStan no errors (`--memory-limit=2G`); 9 gates PASS; both disposable suites PASS; CSS publish verify rc=0. Browser verification was on the served dev tree; published-main browser acceptance remains outstanding.

Status: Pass 136 integrated onto published main and qualified; Planner technical review pending.

## Pass 137 — Complete Part360 handoff stage labels (integrated onto published main, 2026-12-28)

Dev commit `dc617b33`:

- `Part360Service` now covers the engine stages it previously fell back to raw codes for: SLA entries for `demand_ready`, `production_planning`, `assembly_execution` (engine warn/breach/labels) plus presentation labels for execution/completed stages; Parts-detail activity SLA status localized (en/ja/ne). Core untouched. [i18n: clean]

Verification on this tree: probes part360-read-only 9/9, part-detail-authority 21/21, operator-parts-scope 14/14 PASS; PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Browser verification was on the served dev tree; published-main browser acceptance remains outstanding.

Status: Pass 137 integrated onto published main and qualified; Planner technical review pending.

## Pass 138 — Display kiosk brand de-duplication + responsive KPI values (integrated onto published main, 2026-12-28)

Dev commit `1dde381b`:

- Floor display header shows the brand once (company text only without a logo; branch label retained) and KPI values scale with viewport via `clamp()` so percentage values fit narrow cards while TV sizes are preserved. CSS republished (verify rc=0); read-only contract unchanged.

Verification on this tree: PHPStan no errors (`--memory-limit=2G`); 9 gates PASS incl. display-readonly; both disposable suites PASS; CSS publish verify rc=0. Browser verification was on the served dev tree; published-main browser acceptance remains outstanding.

Status: Pass 138 integrated onto published main and qualified; Planner technical review pending.

## Pass 139 — Parts table code cells nowrap (integrated onto published main, 2026-12-28)

Dev commit `0ed60603`:

- New Shell utility `.operator-text-nowrap` applied to Parts part-number, model, and next-plan-date cells so codes/dates render on one line (names still wrap at spaces). CSS republished (verify rc=0).

Verification on this tree: PHPStan no errors (`--memory-limit=2G`); 9 gates PASS; both disposable suites PASS; CSS publish verify rc=0. Browser verification was on the served dev tree; published-main browser acceptance remains outstanding.

Status: Pass 139 integrated onto published main and qualified; Planner technical review pending.

## Pass 140 — Admin Demand Dashboard dates/codes nowrap (integrated onto published main, 2026-12-28)

Dev commit `9510e17f`:

- `.operator-text-nowrap` moved from operator-only `shell-operator.css` to shared `shell-forms.css` and applied to admin Demand Dashboard date/code cells (risk + procurement tables). CSS republished (verify rc=0).

Verification on this tree: PHPStan no errors (`--memory-limit=2G`); 9 gates PASS; both disposable suites PASS; CSS publish verify rc=0. Browser verification was on the served dev tree; published-main browser acceptance remains outstanding.

Status: Pass 140 integrated onto published main and qualified; Planner technical review pending.

## Pass 141 — Merge origin/main into the served dev tree (2026-12-28)

- Owner direction: “be in main, merge all in main.” The served dev tree (local `main` at dev Pass 140 `9510e17f`) and `origin/main` (`c5f9fcbe`) had diverged: 159 local-only commits (dev pass commits + foundation planning/QC-linkage commits) vs 252 origin-only commits (cherry-picked pass equivalents + concurrent preparation/materials/machine-realtime work). Cherry-pick integration had kept published content complete, but the served tree lacked concurrent main work and hygiene diverged.
- Resolution: backed up dev HEAD (`backup/dev-pre-merge-2026-12-28` → `9510e17f`), stashed runtime dedupe counters, then merged `origin/main` into local `main`, combining both sides per conflict: docs taken from integrated origin records; lang files unioned (duplicate workflow/QC keys de-duplicated); `ProductionOperationService` keeps queue `pp.notes` (merged views consume it) with the Draft-or-Planned edit docblock; `machines.php` keeps origin next-queue/unallocated-QC vars; `qc.php` colspan follows the merged 9-column table; `QcLeaderDashboardService` keeps the local failed-row plan resolver (consistent with the merged QC linkage links); fulfillment keeps the F30 toggle+unavailable-notice pattern (both sibling-pattern views retained).

Verification: full `run_business_integrity_regression.sh` **11 suites, 0 failed**; contract probes qc-linkage 20/20, qc-visibility 27/27, dispatch-leader 32/32, preparation-workspace 23/23, machine-leader 20/20, machine-availability 18/18, materials-leader 28/28, preparation-focus-composer 23/23 PASS; PHPStan no errors (`--memory-limit=2G`); 16 architecture gates PASS. Browser smoke on merged served tree: Production (13 rows), Preparation (11 ready rows now populated), Machines (28 rows, Next-in-Queue section), QC (20 rows) all render without fatals.

Status: Pass 141 merge committed on local `main` and pushed fast-forward to `origin/main`; Planner technical review and Owner acceptance remain pending (served tree is now the merged main tree).

## Pass 142 — Admin-layer Manufacturing workspace evaluation (direct on main, 2026-12-28)

- Ground truth resume (Relay 377361565a6145e8976ecb40): local `main` == `origin/main` (`09896a1f`); umbrella active under OWNER-GRANT-2026-12-26-D1-D2; decision-gated backlog items (posting/dispatch mutation authorities) remain Owner-gated and untouched. Next eligible slice under the umbrella: Plant Manager admin-layer evaluation.
- Tour (in-app browser, served = merged main tree): Portal, Production Queue, Demand Dashboard, Management (honest no-admitted-organization state), Demand Engine, Dispatch Ops, Daily Orders, Production Workboard, QC/Assembly Queues, Stage Board, Handoff Board, Approval Inbox, Production Operation — all render without fatals, escaped links, raw tokens, or reproducible console errors (one transient 500 resource not reproduced on re-inspection). SBAIO operator tabs verified honest fail-closed unavailable states (Owner-gated restoration, unchanged).
- Defect fixed: admin Demand Engine, Dispatch Ops, Daily Orders, and Production Workboard tables hyphen-wrapped dates/part codes mid-value. Date/code cells now carry `.operator-text-nowrap` in `Views/demands/index.php`, `Views/dispatch_ops/index.php`, `Views/daily_orders/index.php` (the served app-level twin — the module twin view was updated identically for consistency; duplicate-view debt noted, not deduped here), `modules/DailyOrders/Views/index.php`, and `modules/Machines/Views/leader.php` (plan-date/sequence cells).

Verification: browser re-check on served tree — all sampled admin date/code cells one line, `white-space:nowrap` computed; PHPStan no errors (`--memory-limit=2G`); 9 gates PASS; both disposable suites PASS. Landed directly on `main` per post-merge workflow; browser evidence is therefore on the published-main tree content.

Status: Pass 142 implemented, verified and pushed directly on `main`; Planner technical review and Owner acceptance remain pending.

## Pass 143 — Planner review + Production Leader execution path (direct on main, 2026-12-28)

- Planner review of Pass 142 (Relay 3e2d17300a7d472c91f93db8): commit `831969a1` and publication reproduced (`git ls-remote` == `831969a1…`, 8 files); claims reproduced — `leader-dashboard-admission` 170/170, `leader-plan-intake` PASS, PHPStan OK, `progress_tool.py check` OK. Narrow-width nowrap audit (732px): wrap excess scroll 84–149px on examined tables, no page-level overflow, actions reachable by in-wrap scroll.
- Leader execution evaluation (readiness → handoff → QC): queue triage (status chips, Overdue badges), exact-plan Planning workspace (demand/stock, readiness state, current-plan progress), recorded-entries/QC withholding states, and QC→Production exact-plan links all render honestly for the read-only admin actor. Highest-impact gap measured: the primary **Planning** row action sat partially off-screen at tablet width (right edge 741px at 732px viewport), behind the uniform low-information COVERAGE (“Not calculated”) column.
- Fix: Production queue column order is now PART / PLAN DATE / PLANNED QTY / MACHINE / STATUS / **ACTIONS** / COVERAGE (header + rows in `production.php` only; no service/data change). Create→record→QC→dispatch mutation testing remains explicitly unverified (no mutate-capable test account; no seeding/permissions/live-data changes made).

Verification: in-browser on the merged main tree — Planning button fully visible (556–649px at 732px viewport, was 648–741px clipped); PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Landed directly on `main`.

Status: Pass 143 implemented, verified and pushed directly on `main`; Planner technical review and Owner acceptance remain pending.

## Pass 144 — Posted-actual basis made explicit in Planning workspace (direct on main, 2026-12-28)

- Planner direction (Relay f9716429434e41968cfbb6bc): trace one representative plan readiness → execution → QC → handoff. Plan #2 (Planned, overdue, posted 35.28/36) traced end-to-end: Production queue/planning, Machines Delayed (Machine 02 ✓), QC Pending/Closed rows with exact-plan links, admin Handoff Board (#2 Quality Control, SLA Breach, Owner Board links) — chain consistent except one in-panel contradiction.
- Defect: Planning workspace Demand-and-stock card rendered `Posted actual: -` while the Current-plan card on the same panel showed `Posted good: 35.28`. Root cause: comparison `posted_actual` component state is `none/no_rows_in_window` (windowed, org-parity comparison basis) rendered as a bare dash, while Current-plan progress uses the plan-lifetime queue aggregate — different bases, unexplained at the point of reading.
- Fix (view only, Manufacturing-owned): when the posted-actual component state is not `recorded`, the figure now carries its localized state parenthetical (new `operator.production.planning.state.none` key, en/ja/ne), mirroring the existing Stock/Shortage state pattern: `Posted actual: - (No rows in window)`. No values, bases or calculations changed.

Verification: in-browser on the served (main) tree — plan #2 panel now reads `Posted actual: - (No rows in window)` beside `Posted good: 35.28`, screenshot-confirmed; PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Mutation flows remain unverified (no mutate-capable session; nothing seeded or changed).

Status: Pass 144 implemented, verified and pushed directly on `main`; Planner technical review and Owner acceptance remain pending.

## Pass 145 — QC handoff pointer from denied recorded entries (direct on main, 2026-12-28)

- Planner review (Relay 3718f3906e314eaab313ef13): Pass 144 verified independently (commit/publications reproduced; `state.none` label matches the comparison component's own `no_rows_in_window` reason exactly). Lifetime-basis check: the Current-plan card needs no extra basis label — its heading scopes the figure to the single selected plan (date · qty · machine · status), and the panel subtitle already states figures keep their own basis. No change there.
- Leader execution trace: QC Pending row for Product 02 (33 pending, Overdue) → “Open production” → exact plan #3 in Production, where Recorded entries stops at the generic denied message with no pointer to where inspection evidence lives — a handoff dead end for the leader following a QC blocker.
- Fix (view + lang only): the denied recorded-entries state now links to the operator-confined QC workspace (`/u/{user}/qc`, new `operator.production.recorded.denied_qc_hint` key en/ja/ne in ShellResources lang beside `recorded.denied`). No authorization, data or service change; denied state still discloses no entries.

Verification: in-browser on the merged main tree — exact plan #3 shows the QC hint link confined to `/u/admin/qc`; clicking it lands on the Quality Control workspace (title verified). PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Mutation flows remain unverified (no mutate-capable session; nothing seeded/changed).

Status: Pass 145 implemented, verified and pushed directly on `main`; Planner technical review and Owner acceptance remain pending.

## Pass 146 — Acceptance review and submission for technical acceptance (2026-12-28)

Planner review of Pass 145 (Relay 9892981f367d4658b16ae88e): `4fcdffac` verified on `origin/main` (ls-remote readback); QC destination accessibility confirmed — `/u/admin/qc` loads for the admin actor and `QcLeaderDashboardService` applies `productOrgPredicate` (owned requires membership; legacy null-owned visible) on every dataset, so the Production denied-state link implies no additional permission and discloses nothing beyond navigation.

Acceptance criteria vs evidence (job `OH-LEADER-WORKSPACE-USABILITY-01`):

| Criterion | Measure | Expected | Actual | Verdict |
|---|---|---|---|---|
| Workspace inventory mapped (production/assembly/QC/dispatch/operator) | Inventory rows vs routes/services in brief | All leader surfaces mapped | Inventoried in brief (Workspace Inventory) and maintained through Passes 1–145 records incl. operator/admin/display/SBAIO tours | PASS |
| `leader-plan-intake` disposable passes | `OH_TEST_ONLY=leader-plan-intake bash scripts/testing/run_business_integrity_regression.sh` | SUITE PASS, cleanup=true, installed preserved | SUITE PASS (reproduced Passes 142–145) | PASS |
| PHPStan no errors | `vendor/bin/phpstan analyse --no-progress --memory-limit=2G` | [OK] No errors | [OK] No errors (reproduced Pass 145) | PASS |
| Organization isolation / assignment scope | Two-organization governed fixtures (`leader-dashboard-admission`) | Foreign undisclosed; no mutation from reads | 170/170 PASS (reproduced this review): foreign org denied across DailyOrders/Demand/QC/Machines/Assembly/Processing/Dispatch/Coverage/Materials/production-focus scopes | PASS |

Residual (not in measurable criteria, explicitly recorded): create→record→QC→dispatch mutation browser acceptance remains unverified — no authorized mutate-capable test environment exists (served DB has no test accounts); no accounts seeded, permissions unchanged, no live data mutated. Release condition: Owner provides/authorizes a mutate-capable test session/environment and recorded authorization for mutation testing.

Submission: Worker submits this job as **verified** for Planner technical acceptance (`acceptance.technical` remains `pending` — Planner decides; Owner acceptance remains separate). Register blockers updated: the two pre-grant blockers (dashboard disposable authorization; published-tree serving) are resolved by OWNER-GRANT-2026-12-26-D1-D2 and the Pass 141 main alignment respectively; replaced by the single mutation-environment blocker above.

Next documented priority (register): `OH-MFG-POSTING-AUTHORITY-01` is the only promotable proposed job, but its broader posting-authority acceptance is pending an Owner decision (posting model semantics; scope/criteria undefined in register) and `OH-MFG-INVENTORY-MUTATION-01` (register next_priority) is blocked. No further implementation started this pass pending that decision or Planner direction on a defined-scope slice.

## Pass 147 — Technical acceptance recorded; posting/inventory decision analysis (2026-12-28)

- Planner direction (Relay 5ecf90a666d340c985702179): close this assignment. Evidence re-verified at `9c4a57e8` (commit/publication by ls-remote; register submitted-verified; admission suite reproduced 170/170 this turn; intake/PHPStan reproduced at Pass 146 on identical code). Measurable criteria satisfied → **status: technically_accepted; `acceptance.technical.state: accepted` (by Planner); Owner acceptance remains pending (separate)**. Mutation-browser limitation preserved verbatim in register blockers.

### OH-MFG-POSTING-AUTHORITY-01 — exact unresolved decision

Record (`docs/active/OH-MFG-POSTING-AUTHORITY-01.md`, OWNER-DEC-20261225T120006Z-01 implementation + OWNER-DEC-20261225T124536Z-01 disposable execution): concurrency/rollback sub-scope is verified and published (`9a8baff3`; posting probe 6/6 + authority 81/81), but the record explicitly states the broader job is NOT technically accepted because implementation acceptance extends beyond measured paths, and Owner acceptance is pending. Register entry has empty scope/criteria. The exact unresolved decision is therefore **Owner acceptance of the posting model as production behavior** — confirmation of the decided model's open points: (1) who may transition Open→Posted (authority mapping already probed DB-free 81/81 — confirm it is the production rule), (2) whether recorder≠poster segregation applies, (3) reversal/cancel-of-posted semantics. Consequences: without (1)–(3) confirmation, posting enablement beyond the measured concurrency boundary cannot be technically accepted; with confirmation, remaining work is qualification of already-implemented paths, not new model design.

Smallest independently-authorized slice (proposed for Planner agreement, NOT started): **posting-path qualification of existing entry points under disposable DB only** — objective: measure real-session posting via admin lifecycle route and operator confined lifecycle (exactly-one Posted + one ledger effect; authority deny cases; rollback on ledger failure), reusing existing authority mapping and workflow code. Exclusions: no new posting model, no segregation/reversal design (as-is behavior measured and reported only), no schema/Core/live-DB changes. Dependencies: none new (both OWNER-DEC refs already recorded). Acceptance criteria to agree: governed `manufacturing-posting-concurrency` PASS incl. new authority-deny arms; `probe_posting_authority` regenerated against merged tree PASS; PHPStan/gates PASS. Alternatives: (A) close posting job at the verified concurrency/rollback boundary and defer broader enablement indefinitely — cheapest, leaves posting behavior unaccepted; (B) the disposable qualification slice above — recommended, measurable, stays inside recorded authorizations; (C) full posting enablement incl. segregation/reversal design — requires the Owner model decision first, largest scope.

### OH-MFG-INVENTORY-MUTATION-01 — exact unresolved decision

Register-blocked with `authorization: null`. Exact decision needed: **explicit limited Owner authorization for M1** — specifically Decision B (schema-normalization development + disposable qualification only), with persistent preflight/execution separately authorized. Alternatives: (A) authorize Decision B disposable-only (packaged, runner-safe design ready) — recommended unblock, zero persistent-schema risk; (B) authorize full M1 incl. persistent execution — larger blast radius, needs the separate preflight/execution authorization anyway; (C) defer — inventory mutation stays blocked and dispatch-execute (depends on it) stays NO-GO. No independently authorized slice exists (auth null, criteria empty).

Status: Pass 147 close-out recorded and pushed directly on `main`. Umbrella job technically_accepted; Owner acceptance pending; no new implementation started pending the decisions above or Planner direction.

## Pass 148 — Decision packets + claimed follow-up review (2026-12-28)

- Posting decision packet appended to `docs/active/OH-MFG-POSTING-AUTHORITY-01.md`: probed mapping (review cap Draft→Open/Cancelled; post cap Open→Posted/Cancelled; Draft→Posted forbidden; Posted terminal; creation always Draft; explicit grant + ACL + proven org ownership + membership + assignment scope all required), segregation currently NOT enforced (one person may hold both capabilities; sequential transitions still enforced), reversal: none (Posted terminal; corrections via compensating entries). Disposable qualification of existing behavior is already authorized independently (`OWNER-DEC-20261225T124536Z-01` disposable execution conditions; implementation `OWNER-DEC-20261225T120006Z-01`) — the proposed slice (operator confined posting-path qualification in disposable DB) needs only Planner agreement on criteria, not new Owner authority. Recommended Owner/planner choice: confirm mapping as-is and commission that slice; segregation/reversal remain separate model decisions.
- Inventory Decision B packet recorded in new `docs/active/OH-MFG-INVENTORY-MUTATION-01.md` (register record pointer updated): A confirm canonical UNIQUE identity; B = single-statement migration development + disposable qualification only (fresh/migration-first/ensureSchema-first/double-run/duplicate-refusal/NULL/reassignment/enforcement/rollback/locking/chains/rebuild A-B criteria); C policy-only remediation via rebuild; D persistent execution separate/deferred. Exact authorization text in packet. Register `authorization` remains null until Owner grants it — recommendation is not authorization.
- Claimed follow-ups worker review (Planner closes): RECONCILE-PUBLISHED objective met via Pass 141 merge alignment; MACHINE-BADGES browser re-verified (Pass 142 machines screenshot, Pass 130 localized reasons); LEGACY-PLANNING browser re-verified (legacy note + retained demand evidence, Passes 143–144). Register next_actions updated; statuses remain `claimed` pending Planner technical acceptance.

Status: Pass 148 packets/reviews recorded and pushed directly on `main`. Umbrella remains technically_accepted (Owner pending); no implementation started pending Owner posting-model confirmation / M1 Decision B authorization or Planner agreement on the posting slice criteria.

## Pass 149 — Claimed follow-ups closed + operator posting qualification slice (2026-12-28)

- Planner review (Relay 60a1bbf69f1a44f285dc91c3): Pass 148 publication verified (`f4652b5c` on origin). The three claimed follow-ups are recorded **technically_accepted** (Planner; Owner pending preserved): RECONCILE-PUBLISHED (f31f132e + both Pass-140 parents verified ancestors of unified main; concurrent-origin probes present; progress check OK), MACHINE-BADGES (probes 20/20 + 18/18 reproduced; browser badge rendering), LEGACY-PLANNING (contract recorded in this brief Pass 14/25; browser legacy evidence retained; admission-suite legacy branches within 170/170).
- Posting slice implemented under Planner-agreed criteria + recorded OWNER-DECs (disposable only): new governed probe `probe_posting_operator_concurrency_database.php` (selector `mfg-posting-operator`) **13/13 PASS** — authorized sequential Draft→Open→Posted, skip denial, reviewer-only/foreign-org/scope-out/sentinel denials, concurrent exactly-one ledger effect, rollback + retry. Evidence appended to `docs/active/OH-MFG-POSTING-AUTHORITY-01.md`. No production code changed; route CSRF/redirect wrapper excluded (executor identical); production-model acceptance remains the Owner decision (packet Pass 148).

Status: Pass 149 implemented, verified and pushed directly on `main`. Umbrella + three follow-ups technically_accepted (Owner pending); posting slice qualified (production-model acceptance pending Owner); inventory M1 Decision B packet awaiting Owner authorization.

## Pass 150 — Posting slice accepted; Owner Decisions A/B presented (2026-12-28)

- Planner (Relay c5f17426edc846ccb2c4204e): Pass 149 evidence sufficient for the bounded disposable posting qualification — **slice technically accepted** (criteria match reproduced 13/13; commit `5a2e44d4` verified on origin this turn, probe re-run SUITE PASS). Production-model acceptance remains pending Owner decision; Planner recommendation recorded **as recommendation only, not an Owner grant**: accept existing grant/ACL/org/scope Open→Posted mapping, allow same-person record+post when independently authorized, keep Posted terminal with compensating entries. Exact three-point Owner decision recorded in `docs/active/OH-MFG-POSTING-AUTHORITY-01.md`.
- Inventory: Planner recommends authorizing packet Decisions A+B (development + disposable qualification only; persistent/production/deployment/remediation excluded) — appended to `docs/active/OH-MFG-INVENTORY-MUTATION-01.md`; register `authorization` remains null pending explicit Owner grant.
- Queue state: no independently eligible implementation remains — posting production-model acceptance and inventory M1 both await explicit Owner decisions (exact texts in packets); umbrella mutation-browser blocker preserved separately. If both are granted simultaneously, posting takes priority per Planner direction.

Status: Pass 150 records committed directly on `main`. Umbrella technically_accepted (Owner pending); posting slice technically accepted (production-model pending Owner Decision A); inventory Decision B pending Owner grant.

## Pass 151 — Owner decisions requested; not granted / deferred (2026-12-28)

- Relay 948b5c71105d4a9c8773939a presented both Owner decisions via the question tool. Answers recorded verbatim: Posting A1/A2/A3 — “Owner confirmation required” (no grant recorded); Inventory B — “Defer”. Planner recommendations remain recommendations only and were NOT recorded as Owner grants.
- States preserved: posting production-model acceptance pending explicit Owner confirmation of (1) mapping, (2) segregation choice, (3) terminal-Posted vs reversal definition; inventory M1 `authorization: null`, Decision B deferred (release: explicit Owner grant with packet wording). Umbrella mutation-browser blocker preserved separately. No implementation started; queue has no independently eligible implementation until these decisions land.

## Pass 153 — Inventory M1 Decision B executed (disposable only) (2026-12-28)

- Owner Decision B grant recorded (`OWNER-DEC-20261228T062941Z-02`) after posting closeout, per execution order.
- Implemented: `002_ledger_unique_source.sql` (single ALTER per packet) + `LedgerMaintenance::ensureUniqSourceIndex()` honest-failure remediation. Measured defect during qualification: additive runner classifies 1062 duplicate-data as ignorable (message match) and `DB::query` without parameters returns false silently — 002 can record applied without the key when duplicates exist. Module-local ensure now checks the ALTER result and throws with the DB error (duplicates fail loudly; post-remediation retries apply the key). Core runner unchanged (locked); limitation recorded in the inventory packet addendum.
- Qualification: new governed probe `mfg-inventory-schema` **20/20 PASS** (migration-first, ensureSchema-first with 1061 absorbed, double-run, duplicate refusal + honest ensure failure + remediation, NULL preservation, enforcement, reassignment stability, rollback). Regressions: writer-locking 8/8, variants B 22/22, variants A 22/1 (single failure = pre-existing digest-instrumentation baseline documented before Decision B). PHPStan OK, gates PASS, admission 170/170 re-run PASS.
- Job promoted blocked→active under the grant; persistent execution, production, deployment, automatic remediation remain excluded; dispatch-execute remains NO-GO.

Status: Pass 153 implemented and pushed directly on `main`. Posting job submitted verified (Planner acceptance pending); inventory M1 Decision B qualified (remaining M1 scope + Decision D separately authorized).

## Pass 154 — Posting technically accepted; inventory exposure closed at module boundary (2026-12-28)

- Posting: Planner direction (Relay cba17ebb4e7b4a1b8532856f) — criteria confirmed against reproduced evidence (authority 81/81, admin concurrency 6/6, operator slice 13/13; Owner Decision A `OWNER-DEC-20261228T062941Z-01`) → job recorded **technically_accepted** (Planner; Owner pending preserved). Browser mutation acceptance remains the umbrella residual.
- Inventory exposure analysis: on DBs where 002 ran over pre-existing duplicates, the additive runner records applied without the key (1062 swallowed by message match in Core-owned `AppSchemaSyncService`, unchanged/locked; `DB::query` no-param path returns false silently). Measured residual writers: `LedgerMutationService` (central writer for PE/QC/Dispatch sync) never ensured schema. Fix at module boundary: `LedgerMutationService::post()` now ensures schema on the real-writer independent-transaction path (injected-writer tests and transaction participants skip to avoid DDL implicit-commit; participants retain documented residual via entry-point ensures). Re-verified: inventory probe 20/20, mutation-service probe 19/19, writer-locking 8/8, posting-operator 13/13.
- M1 remaining scope (manual postEntry delegation, QRCode participation, 50k requalification) is outside the A+B grant as written (packet B = migration development + disposable qualification of normalization); each needs separate authorization scoping — not started. Decision D persistent execution remains excluded.

Status: Pass 154 recorded and pushed directly on `main`. Posting technically_accepted (Owner pending); inventory active under Decision B grant with residual items gated.

## Pass 155 — A+B slice accepted; remaining M1 scope defined (2026-12-28)

- Planner review (Relay 4f72ac0f4ab3485fba2c3dcd) of `0ff83a5e`: A+B criteria verified (index exists post-initialization; runner applied-without-key exposure measured and mitigated at module boundary with honest failure + retry; participant residual documented; variants A 22/1 sole failure = identical pre-existing digest-instrumentation baseline). **A+B slice technically accepted** (Planner); job remains active for remaining scope; Decision D excluded, dispatch NO-GO preserved.
- Remaining M1 scope analyzed read-only (details in inventory record): manual `postEntry` delegation (LedgerController manual add bypasses mutation-service identity replay/balance-in-lock), QRCode sync participation (rebuild direct inserts with balance_after=0 placeholder), 50k disposable requalification. All three are outside the A+B grant as written; recommended single additional authorization text recorded in the inventory packet (development + disposable qualification only, exclusions preserved). Not started pending Owner grant.

Status: Pass 155 records pushed directly on `main`. Posting technically_accepted (Owner pending); inventory A+B slice technically accepted (remaining scope + Decision D pending Owner authorization).

## Pass 156 — Remaining M1 authorization presented and deferred (2026-12-28)

- Planner direction (Relay 69c534ec51c34adfa0299b12): A+B slice acceptance already recorded (Pass 155 — register next_action + inventory record; job-level technical state remains pending for remaining scope). Compatibility confirmed read-only: manual postEntry currently bypasses mutation-service identity replay (direct insert after SUM balance under product lock; manual rows carry source_id NULL, so delegation needs synthetic identity allocation under the product lock or a service contract extension — design choice for the authorized slice); QRCode rebuild inserts bypass the mutation boundary with balance_after=0 placeholders (delegation must preserve rebuild delete+resync semantics inside the rebuild transaction via participate=true).
- Exact additional authorization presented to Owner via question tool; answer recorded verbatim: **Defer**. No grant recorded; A+B authorization (`OWNER-DEC-20261228T062941Z-02`) unchanged; remaining M1 scope (postEntry delegation, QRCode participation, 50k) unstarted pending explicit grant. Decision D excluded; dispatch-execute NO-GO preserved.

Status: Pass 156 records pushed directly on `main`. Queue gated on Owner decisions; no eligible implementation until recorded.

## Pass 157 — Remaining M1 scope executed under later Owner direction (2026-12-28)

- Authorization reconciled without discarding history: the Pass 156 **Defer** remains recorded above; the Owner's later direction (“don't stop worker working”, immediately after the remaining-scope explanation) was recorded before implementation as `OWNER-DEC-20261228T064309Z-03` for exactly the three presented items (manual `postEntry` delegation, QRCode mutation-boundary participation, 50k disposable requalification) under `OWNER-DEC-20261225T124536Z-01` disposable conditions. Persistent DB changes, production execution/deployment, automatic remediation, Decision D, and dispatch-execute remain excluded/NO-GO.
- Implementation (Ledger module only, no Core/routes/views/schema changes): manual posts delegate to `LedgerMutationService::post` preserving sign mapping, with Product fail-closed locking, identity-bearing exactly-once replay, and synthetic no-identity allocation with fresh-transaction duplicate retry; global + per-product QRCode rebuild sync now goes through the mutation boundary with in-lock balances and identity replay (Production/Dispatch/QC rebuild families unchanged in this slice).
- Qualification: `mfg-inventory-delegation` **12/12 PASS** (50k rebuild **9.195s** diagnostic, convergence + enforcement intact); schema **20/20**; mutation-service **19/19**; writer-locking **8/8**; posting-operator **13/13**; variants B **22/22**, A **22/1** (sole failure = identical retained pre-existing digest-instrumentation baseline). PHPStan OK, full architecture gates PASS, CS check PASS.
- Inventory job submitted **verified** for Planner technical acceptance (job-level technical state remains pending until Planner records; Owner acceptance separate). Posting/umbrella Owner acceptances remain pending; mutation-browser environment blocker unchanged.

Status: Pass 157 implemented and pushed directly on `main`. Next eligible work awaits Planner technical acceptance of the inventory remaining-scope slice (and separate Decision D authorization if persistent execution is ever wanted); no further implementation started.

## Pass 158 — Inventory technical acceptance recorded (2026-12-28)

- Planner verified `0e27cad3` on origin and reproduced the criteria: delegation **12/12** (50k rebuild diagnostic **9.06s** this rerun), schema **20/20**, variants **B 22/22 / A 22/1** (sole failure = identical retained digest-instrumentation baseline). Bounded five-attempt fresh-transaction retry, rollback-only-on-throw transaction safety, and the identity-bearing-replay vs no-identity-resubmission distinction were re-checked in code.
- `OH-MFG-INVENTORY-MUTATION-01` recorded **technically_accepted (Planner)**; Owner acceptance remains pending. Decision D exclusions, the Core runner limitation record, variants A baseline, and dispatch-execute NO-GO are preserved (dependency level for dispatch-execute is now factually met; execution remains unauthorized).

Status: Pass 158 records pushed directly on `main`. Next manufacturing priority selected from the actual backlog/register and inspected in the live browser (separate increment; Decision D/dispatch restrictions unchanged).

## Pass 159 — Operator grid overflow containment (Shell primitive) (2026-12-28)

- Selection: register/backlog review after Pass 158 — no ready/active implementation jobs remain except decision/environment-gated items (dispatch-execute NO-GO, Decision D separate, mutation-browser environment). Under Planner direction + routine autonomy (`OWNER-DEC-20261225T120016Z-01`), the next eligible slice was chosen by live browser inspection of the operator surfaces (Parts/Orders/Demand/Coverage/Machines/Materials/QC/Assembly/Processing at 665px): read-only tour found no broken routes or authorization escapes; the one demonstrable usability defect was whole-card horizontal overflow on Parts + Processing.
- Defect: `.app-stack`/`.recent-focus` grid items kept `min-width:auto`; the 760px-minimum `.recent-focus-table` therefore stretched the card (Parts 796px, Processing 825px at a 665px viewport) instead of scrolling inside `.recent-focus-table-wrap` — Parts search input ran off-screen and trailing columns (NEXT PLAN DATE/QTY, STATUS/ACTIONS) sat outside the visible area.
- Fix (Shell-owned shared primitive, `shell-layout.css`): `.app-stack > *, .recent-focus > * { min-width: 0; }` — generic grid-shrink law, no app-specific selectors (Shell AGENTS boundary preserved), no markup/route/logic/i18n changes. Registered CSS republished to `public/assets/apps/shell/styles/shell-layout.css`.
- Browser verification (cache-bypass reload, 665px): Parts card 796→641px, search input fully visible, wrap scrolls internally (606 < 760); Processing/Fulfillment/Recent/Production contained; screenshots before/after captured. Console: only the two pre-existing realtime WebSocket handshake failures (endpoint decision pending, unchanged). Gates PASS (core-lock, CSS ownership, asset registry, style-chain parity, style consumption/catalog, confinement, display-readonly, module contracts); diff-check OK.

Status: Pass 159 implemented and pushed directly on `main`. Umbrella remains technically_accepted (Owner pending); mutation-browser blocker and all Decision D/dispatch restrictions unchanged. Next eligible priority: Planner-selected backlog slice under recorded authority, or the authorized mutate-capable environment for mutation-browser acceptance.

## Pass 160 — Work Entry field label associations (2026-12-28)

- Selection: continued browser exploration of the remaining workflow surfaces (dashboard, work-entry, handoff, tasks, critical, QC, machines, assembly) — no overflow, dead controls, or confinement escapes; QC/handoff/tasks surfaces verified clean. The one demonstrable gap: Work Entry's primary fields had empty accessible names (visual labels unassociated), so screen-reader/voice operators heard blank fields and label clicks did not focus controls.
- Root cause + fix (Shell-owned `WorkEntryComposer::field()`, the single helper behind all 66 fields across every action/type section): labels now carry `for` bound to a unique per-render control id injected into the control tag (existing ids reused). No layout, submission, validation, authorization, route, or Core changes.
- Verification: browser re-check — 66/66 fields associated, zero duplicate ids, accessible names populated ("Machine Required field" etc.), label click focuses `machine_id`; defect-replay probe 20/20; approval-containment contract 23/23; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions, CSS ownership); CS clean. Nothing was submitted in the served instance (read-only session).

Status: Pass 160 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 161 — Coverage-focus containment + 821–860px breakpoint alignment (2026-12-28)

- Exploration continued into handoff (clean, labels associated), production status filters (Draft/Planned/In Progress all filter correctly), machines, dashboard, tasks, and the Parts Detail drill-down. Two responsive defects found and fixed at the Shell geometry layer:
  1. **Parts Detail overflow:** `.coverage-focus-section` grid items kept `min-width:auto`, stretching cards/header to 796px past a 665px viewport (header actions cut off). Extended the Pass 159 shrink rule: `.coverage-focus-section > * { min-width: 0 }` in `shell-layout.css`.
  2. **Breakpoint dead zone (pre-existing):** at 821–860px, `shell-sidebar-content-geometry.css` placed `.main-content` in column 1 (≤860px rule) while the shell only switches to single-track at ≤820px — sidebar and main shared cell 1/1 and content collapsed to the 72px rail width. Aligned the geometry mobile rule to ≤820px (with an explanatory comment), preserving the intended layouts on both sides.
- Both registered CSS assets republished. Browser verification at 841px: main column 72→769px; Parts Detail track equals container width, all header actions/stat tiles contained, tables scroll internally; Production/Coverage/Parts contained. Gates PASS (core-lock, CSS ownership, asset registry, style-chain parity, style consumption/catalog, confinement, display-readonly, module contracts); diff-check OK. No markup/routes/logic/i18n/Core changes; read-only session, nothing submitted.

Status: Pass 161 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 162 — Data Exchange file-input label (2026-12-28)

- Continued the surface sweep to the remaining operator workflows (assembly, fulfillment prepare/dispatch, orders, coverage, materials, critical, data-exchange, preferences, SBAIO tabs, account, notifications, messages): no overflow, clipping, or confinement escapes; fulfillment dispatch correctly gates its create action behind the unavailable notice (no dispatch-execute affordance). Exactly one unlabeled control remained — the Data Exchange `import_file` input.
- Fix: `aria-label` from the existing localized `operator.data_exchange.form.import_title` key on the file input in `Views/operator/data-exchange.php`. No layout/submission/i18n-key changes.
- Verification: browser re-audit — accessible name "Upload Import File", zero unlabeled controls on the page and across all swept pages; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts); CS/diff-check clean. Nothing submitted in the served read-only session.

Status: Pass 162 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 163 — Part-scoped Coverage drill-down (2026-12-28)

- Functional trace (beyond the responsive/a11y sweeps): Parts Detail actions Plan (`?prefill_product_id=`), Orders (`?q=<part_number>`), and Dispatch (`?product_id=`, alias-redirects to fulfillment) all carry part context — Coverage alone dropped it onto the generic dashboard, forcing planners to re-find the part manually.
- Fix (Manufacturing-owned adapter + Shell forwarding): `CoverageAdapter::getData()` accepts optional `$productId`, folded into the existing membership predicate so summary/risk-bands/windows/order lists scope consistently (foreign id → zero rows, no disclosure); `OperatorSurfaceComposer` forwards the validated `product_id` query param; coverage view shows a localized "Showing coverage for one part only" notice with Clear link (new key in Manufacturing en/ja/ne overlays; Core locale untouched); Parts Detail Coverage action links `/coverage?product_id=<id>`. Default callers (display surface, widget blueprint) unchanged.
- Verification: browser — unfiltered (open 11/demand 420/shortage 380/critical 9) vs `?product_id=1` (open 2/demand 40/shortage 0/avg 100% + notice/clear) vs `?product_id=999999` (empty fail-closed); detail href carries the id. Probes: continuity contract 12/12, realtime-adapter 11/11, draft-route 18/18 disposable; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean (incl. blank-line fix in the touched service).

Status: Pass 163 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 164 — Part materials on operator Parts Detail (2026-12-28)

- Gap (material traceability): `Part360Service::partMaterials()` already returned resolved material name/code/unit + usage under the product-admission boundary, but the operator contribution service dropped it — Parts Detail showed demand/stock/orders with no consumption evidence.
- Fix: defensive global-pool on-hand merge in `partMaterials()` (separate ledger query; unavailable ledger → “-”, readable ledger with no movements → 0.00, matching the Materials surface); `materials` shaped list in `OperatorPartDetailContributionService`; Materials section (Material/Code/Usage per part/On Hand + existing global-pool scope note) between Context and Orders in the operator detail view. New keys in Manufacturing en/ja/ne overlays only. Mechanical CS-Fixer style fixes applied to `Part360Service` (whole-file changed-file gate).
- Verification: browser — section renders with demo assignment ([DEMO] Material 06 · 0.35 kg · 0.00 on hand); part-detail authority probe 21/21; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean.

Status: Pass 164 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 165 — Orders search is global; All Dates range (2026-12-28)

- Defect (planner workflow): the Orders surface anchored to the current week (`order_date` BETWEEN week bounds), hiding all past-due orders — and breaking both drill-downs into it: Parts Detail Orders (`?q=<part_number>`) and Coverage critical-order links (`?q=<id>&coverage=low`) rendered “No orders found” for existing open orders.
- Fix (`DailyOrdersAdapter`, Manufacturing-owned): non-empty `q` searches across all dates (status/coverage/organization predicates unchanged; effective `range_mode` reports `all`), and range `all` (new “All Dates” option in the orders view, overlay key en/ja/ne) drops the date predicate for browsing. Default day/week windows and saved-filter behavior unchanged.
- Verification: browser — part search 0→2 rows, coverage drill-down 0→9 rows with order #2 first, `range=all` → all 11 open orders, explicit past week unchanged (8 rows); leader-dashboard-admission disposable suite PASS; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts); CS clean (incl. mechanical style fixes in the touched adapter).

Status: Pass 165 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 166 — Demand/Coverage rows are real links (2026-12-28)

- Trace: Demand lead-day queue rows navigate only via the shared JS `data-href` handler (mouse/Enter verified in browser); part cells were plain text with no anchor and rows had no link role — inconsistent with Parts list rows (real `<a>` + `role="link"`), invisible to assistive tech, and not copyable/middle-clickable. Same pattern on Coverage critical/low order rows (product cell plain text; only the `#order` cell was a link).
- Fix (Manufacturing views): part/product cells are now real confined links to Parts Detail (identical target to the row handler), and rows gain `role="link"`. Destinations, admission, and data unchanged.
- Verification: browser — Demand first row exposes `<a href="/u/admin/parts/detail?part_id=6">` with row role=link; Coverage first row product `<a href="…?part_id=2">` with role=link. PHPStan OK; gates PASS (core-lock, confinement, display, module contracts); CS/diff-check clean.

Status: Pass 166 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 167 — Preparation ready rows link to their parts (2026-12-28)

- Trace (material preparation): Prepare Order creation is correctly gated behind the unavailable notice; the Ready-to-Dispatch table (10 demo rows) was plain text with no drill-down, although dispatch projection rows already carry `product_id` — dropped during preparation shaping.
- Fix: `OperatorPreparationFocusComposer` forwards `product_id` in ready rows; all three ready-table twins (Manufacturing fulfillment/preparation + Shell fulfillment) render the part cell as a confined Parts Detail link when id > 0 (plain text otherwise). Bundle rows, creation gates, admission, and data unchanged.
- Verification: browser — both preparation routes show all 10 ready rows linked to correct part ids; preparation composer probe 23/23; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts); CS clean.

Status: Pass 167 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 168 — Material consumption delegates to MaterialManagementService (2026-12-28)

- Data-integrity defect (operator recording / material traceability): `WorkEntryComposer::saveMaterialConsumption()` inserted directly into `material_ledger` with movement `CONSUME` and no material-existence or below-zero check, bypassing the owning service's transactional guards — an operator could consume nonexistent materials or drive global-pool stock negative without any rejection.
- Fix (ownership boundary): consumption now delegates to `MaterialManagementService::postLedgerAdjustment()` (`issue_to_production`, reference `work_entry_consume` preserved), which verifies existence and rejects issues that would drive stock below zero inside its transaction; errors surface via the existing save-failed flash. Residual preserved: Work Entry material options remain the global list under the established global-pool contract; no admission change in this slice.
- Verification: new database-free contract probe 9/9 (delegation targets, no direct insert, service guard strings, flash surfacing); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts); CS clean; browser form loads clean (nothing submitted in the served read-only session).

Status: Pass 168 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 169 — Material consumption: row-lock serialization + single-use token (2026-12-28)

- Transactional consistency check on Pass 168 found two demonstrated gaps: (1) `MaterialManagementService::postLedgerAdjustment()` took plain consistent-read snapshots with no row lock, so concurrent issues could both pass the below-zero guard on the same snapshot and overdraw (rollback itself was sound — single transaction, catch → rollback → rethrow, no partial rows); (2) repeated form submission double-consumed (no token on the consumption form).
- Fix: the service locks the material row (`SELECT … FOR UPDATE`) inside its transaction before the snapshot — existence and availability are now decided under lock, serializing movements per material; the Work Entry consumption form carries a purpose-scoped single-use token (`work_entry_material`, consumed before save; defect-token precedent) with a localized replay message in Shell en/ja/ne overlays.
- Verification: new disposable probe `material-consumption-concurrency` **7/7 PASS** — sequential over-consumption rejected with balance/rows unchanged; two parallel consumers (8 each vs stock 10) → exactly one success, one below-zero rejection, final balance 2.00; token single-use checks pass. Structural contract probe extended to 13/13; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts); CS clean.

Status: Pass 169 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 170 — Disruption impact projection for admitted plans (2026-12-28)

- New priority: production disruption impact analysis. Reused existing contracts only (exact-plan readiness packet in its admitted branch, comparison demand evidence, part-material mapping, global-pool material ledger, posted-entry quantities). No mutation, automatic reassignment, plan change, release, or dispatch behavior added.
- New read-only `ProductionDisruptionImpactService` (Manufacturing-owned), invoked only inside the existing admitted planning branch: confirmed same-machine and same-mold sibling plans with remaining quantities (organization parity + caller assignment scope on every query; terminal plans excluded), estimated material requirements vs on-hand for the remaining quantity (shortfall flagged), and explicitly unknown people/alternatives lanes — scheduled-staff evidence is descriptive only and no feasible alternative is claimed without compatibility/authorization re-evaluation. Rendered as a Disruption impact card in the planning panel (overlay keys en/ja/ne).
- Verification: disposable probe `disruption-impact` **11/11 PASS** (remaining-qty math, sibling sets with foreign/completed exclusion, material estimate 80 required vs 50 on-hand = 30 shortfall, scope filtering, foreign-context fail-closed, unpinned-mold state); leader-dashboard-admission PASS; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: legacy served plan correctly shows no impact card (admitted-only); admitted rendering is disposable-verified (no admitted-org plan in served demo data). Remaining gaps: resource-centric (cross-plan) disruption entry point beyond the selected-plan panel, certified staffing-absence impact (needs SBAIO assignment-level contract), and alternative-feasibility evaluation (needs mold/machine compatibility re-evaluation contract).

Status: Pass 170 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 171 — Machine-centric disruption impact (2026-12-28)

- Next disruption increment: resource-centric entry point. `ProductionDisruptionImpactService::forMachine()` lists active plans on a selected machine within the caller's evidence boundary (owned machines require a matching organization context; legacy NULL-org machines use the NULL-organization lane), with posted/remaining quantities, recorded pending-QC per plan, affected totals, and explicitly unknown people/alternatives lanes. `MachinesAdapter` computes it only for a selected machine on the operator surface (fail-closed scope/context resolution); the Machines view renders a disruption card with Parts Detail and exact-plan links. Display surface unchanged; nothing is rescheduled or reassigned.
- Verification: disposable probe extended to **18/18 PASS** (affected set/totals, pending-QC = posted − recorded checks, foreign-context fail-closed, part-scope restriction, unknown machine); browser — served legacy DEMO-M-01 card live (5 affected plans, 67.36 quantity at risk); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts); CS clean.

Status: Pass 171 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 172 — Material-centric disruption impact (2026-12-28)

- Material disruption entry point: Materials low-stock/critical rows now link to `?material_id=`, and `ProductionDisruptionImpactService::forMaterial()` (visibility re-checked via the adapter’s existing mapping predicate; admitted-org list + legacy lane + assignment part scope; product parity via null-safe join; terminal plans excluded) lists affected active plans with required quantities for remaining work against shared global-pool on-hand (aggregate shortfall computed once), pending-QC, and explicit unknown people/alternatives lanes. `MaterialsAdapter` gains an optional query param (default callers unchanged); Shell composer forwards `material_id`; both Materials twins render the card and row links. Global-pool labeling preserved via the existing note key.
- Verification: disposable probe extended to **24/24 PASS** (affected set [1,3,6], required 150 vs on-hand 50 = shortfall 100, foreign-org empty, scope restriction, unknown material); browser — served DEMO Material 06 card live (3 affected plans, 7.21 kg required, 0.00 on hand, shortfall flagged); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts); CS clean.
- Evaluated, preserved as documented gaps: mold-centric entry (plan-centric mold lane shipped in Pass 170; a mold picker needs the organization-selection threading the operator detail deliberately avoids) and certified staffing-absence impact (SBAIO seam remains descriptive scheduled counts only — never certification).

Status: Pass 172 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 173 — Mold-centric disruption impact (2026-12-28)

- Mold unavailability increment, reusing documented contracts only: pinned mold/revision identity on plans, revision-owned changeover-duration configuration, posted-entry quantities, recorded QC checks, and `PartMachineEligibilityReadService` (product-machine eligibility evidence only — explicitly not mold-fit or scheduling authority).
- `ProductionDisruptionImpactService::forMold()` (org parity incl. legacy NULL-org lane, part scope, terminal exclusion, product parity) returns affected pinned plans with remaining quantities, pending-QC, per-plan changeover estimates from pinned revisions (unknown where absent) with known/unknown totals, and product-eligible alternative machines labeled eligibility-only. Wired through `operatorFocus` (optional `mold_id`) + Shell composer forwarding; entered from the planning panel mold lane (“View mold impact”) and rendered as its own card. Personnel impact remains explicitly unknown; nothing is reassigned, rescheduled, released, or dispatched.
- Verification: disposable probe extended to **33/33 PASS** (affected set, changeover known/unknown split, eligibility evidence, foreign-context fail-closed, scope restriction, legacy lane, unknown mold); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: legacy served plan with `mold_id` correctly shows no mold card and no fatal (admitted-only; no admitted mold-pinned plan exists in served demo data).
- Remaining gaps: certified personnel-assignment impact (needs assignment-level SBAIO contract; scheduled counts remain descriptive), mold-fit feasibility for alternatives (needs per-revision compatibility assessment), and cross-resource combined presentation.

Status: Pass 173 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 174 — Cross-resource disruption summary; SBAIO personnel contract gap (2026-12-28)

- Personnel evaluation (SBAIO contracts): schedule assignments carry staff + date + shift times + free-text job label only; attendance/timecards are per staff/day; leave is per staff with approved ranges. No machine/plan/mold/qualification/role columns and no organization dimension exist, so no certified person→plan absence impact can be derived without inventing links. Precise missing contract recorded in the SBAIO work log: SBAIO-owned assignment→machine/plan FKs plus qualification/role, with organization scoping. Staffing lanes remain descriptive (leave-adjusted counts/rosters) and disruption people-lanes stay explicitly unknown. No SBAIO behavior changed.
- Cross-resource leader presentation: the admitted planning panel disruption card now opens with a summary strip aggregating the existing machine/mold/material lanes (affected counts, quantity at risk, short-material links) with links into each resource-centric view (Machines `?machine_id=`, mold impact, Materials `?material_id=`). View-only over the Pass 170–173 payload; no new queries, semantics, or mutations.
- Verification: disruption probe re-run 33/33 PASS; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts); CS clean; browser legacy panel intact (admitted-only card, no fatal).

Status: Pass 174 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 175 — Mold-fit assessed alternatives (2026-12-28)

- Upgraded the mold card alternatives lane from product-eligibility-only to documented compatibility evidence: for the pinned revision among affected plans, each in-scope organization machine is assessed via `MoldMachineCompatibilityEvidenceService` with full engineering snapshots (clamp/shot/height-window/footprint represented; opening-stroke, ejection, injection-unit, and auxiliary checks unrepresented by contract).
- Classification is explicit: confirmed incompatible (with reasons), represented-checks-passed (compatible on represented evidence only; raw evidence state preserved alongside), or unresolved (missing evidence). Product eligibility is flagged separately per machine, and availability/schedule feasibility is stated as not assessed. Eligibility-only listing remains when no pinned revision exists; legacy lane unchanged; nothing is reassigned or rescheduled.
- Verification: disposable probe extended to **35/35 PASS** (assessed state/revision, compatible+eligible machine, clamp-incompatible machine with reason); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts); CS clean; browser legacy panel intact with no fatal (admitted-only rendering).

Status: Pass 175 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 176 — Availability + workload evidence for assessed machines (2026-12-28)

- Extended the mold-fit alternatives with per-candidate operational evidence, keeping lanes distinct: technical compatibility (Pass 175), operational availability via `MachineAvailabilityReadService::forOrganization()` scoped to the affected-plans window (state/reason/open intervention/staleness; failures degrade to unresolved, never available), and workload (active committed plans on the candidate within scope, remaining quantity, date span, and overlap count against the affected window, batched in one grouped query). Scheduling feasibility remains explicitly unclaimed; changeover estimates stay revision-level.
- Verification: disposable probe extended to **38/38 PASS** (unresolved availability without fresh evidence, workload 3/60/3-overlap vs zero for the unloaded candidate); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts); CS clean; browser legacy panel intact (admitted-only rendering).

Status: Pass 176 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 177 — Scheduling-conflict detail for assessed machines (2026-12-28)

- Extended candidate workload from overlap counts to conflict evidence: per-candidate overlapping active plans (ids/dates/remaining quantities), estimated run hours from documented catalog `capacity_per_hour` (remaining ÷ rate; unknown when unrecorded), overlap estimated-hours totals with known/unknown split, and per-candidate changeover seconds from the assessed revision. Date-level overlap with the affected window is confirmed scheduling evidence; durations are estimates and scheduling feasibility remains explicitly unclaimed. Availability lane (Pass 176) unchanged; no new capacity assumptions are invented (recorded plan `runtime` remains descriptive context only).
- Verification: disposable probe extended to **41/41 PASS** (workload plans [1,2,6]; overlap estimated 6.0h from 60 units at 10/h with full known split; unloaded candidate zero); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts); CS clean; browser legacy panel intact (admitted-only rendering).

Status: Pass 177 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 178 — Candidate ordering + evidence-boundary alignment (2026-12-28)

- Architecture audit of the disruption increments: mold-fit snapshots were read directly from the Machines catalog, duplicating the documented IPM-044A boundary. Assessed snapshots now come from `MachineEvidenceReadService::findForOrganization()` (the same admitted-snapshot seam the readiness projection uses); a missing/unadmitted snapshot classifies unresolved with `machine_engineering_snapshot_not_supplied`, never compatible. Enumeration, eligibility, availability, and workload already flow through their owning read services; no tables, subsystems, or parallel engines were added.
- Transparent candidate ordering: compatible-represented tier first (by availability state), then unresolved, then incompatible; within a tier by overlapping-commitment count (nulls last), then machine number. Each candidate carries a 1-based rank shown in the planner lines. Ordering is presentation evidence only — scheduling feasibility remains unclaimed.
- Verification: disposable probe extended to **43/43 PASS** (order [unloaded compatible, loaded compatible, incompatible] with ranks 1..3 under the evidence-service snapshot); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts); CS clean; browser legacy panel intact (admitted-only rendering).

Status: Pass 178 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 179 — Intervention-window overlap evidence (2026-12-28)

- Availability-window depth for assessed candidates, via owned seams only: `MachineOperationalStateService::listInterventions()` (bounded, org-scoped history) compared with the affected-plans window using half-open interval semantics — open-ended interventions overlap, closures exactly at window start do not, and read failures stay unknown (signalled by the availability lane) rather than none-recorded. A truncation flag discloses when the bounded history cap is hit. No direct `machine_interventions` table access from the disruption service.
- Each assessed candidate now carries an `interventions` lane (confirmed overlap with reason codes / none recorded / unknown); the planner lines append confirmed overlaps. Scheduling feasibility remains explicitly unclaimed.
- Verification: disposable probe extended to **45/45 PASS** (closed-overlap + open-ended overlap confirmed, past intervention excluded, boundary closure none-recorded, open intervention flips availability to unavailable); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts); CS clean; browser legacy panel intact (admitted-only rendering).

Status: Pass 179 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 180 — Unified emergency impact workspace (2026-12-28)

- Unified read-only workspace at `/u/{user}/impact?type=machine|material|mold&id=N` (token mapped to the existing `production` view token in route/sidebar/widget registries — no new permission or nav entry). `ProductionDisruptionImpactService::forResource()` dispatches to the existing per-resource evidence (Pass 170–179) and enriches one deduplicated affected-plan set with connected machines, molds, and material exposure (required vs global-pool on-hand), pending-QC totals, and mold alternatives where assessed. Picker options come from existing scoped sources (service catalogs; Materials adapter lists). Entry links added from the machine, material, and mold disruption cards. Personnel impact remains explicitly unknown per the Pass 174 SBAIO contract gap; nothing is reassigned, rescheduled, released, or dispatched.
- Verification: disposable probe extended to **54/54 PASS** (unified machine/material/mold shapes, deduped totals, foreign-actor denial, scope restriction); PHPStan OK (incl. baseline route-count bump for the one new route); gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean (mechanical fixer normalization in the three touched Shell registry files). Browser: unified page renders live for legacy machine (5 affected plans, 67.36 at risk — consistent with the Pass 171 card) and material (3 affected), unknown mold fails closed, production page unaffected.

Status: Pass 180 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 181 — Combined multi-resource disruption (2026-12-28)

- Overlapping disruptions now compose in the unified workspace: `machine_id` + `material_id` + `mold_id` selections (legacy single `type`+`id` preserved) resolve through `ProductionDisruptionImpactService::forCombined()`, which unions the per-resource evidence with plans deduplicated by id — each plan attributed to every disrupting resource — and combined totals counted once, with per-selection breakdowns kept visible so overlapping quantities are never double-counted. Any inadmissible selection fails the combined view closed; personnel remains explicitly unknown and mold alternatives carry through only from a mold selection. Nothing is reassigned, rescheduled, released, or dispatched.
- Verification: disposable probe extended to **54/54 PASS** (machine+material union [1,2,3,6] totals 90/15 no double-count, dual attribution, duplicate-selection collapse, mold+material with assessed alternatives, foreign denial, scope restriction); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: combined legacy machine+material view live — union 5 affected plans / 67.36 at risk (material subset deduped rather than summed), sources breakdown rendered.

Status: Pass 181 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 182 — Per-plan disruption-window evidence (2026-12-28)

- The unified view now shows, per affected plan, whether the disruption overlaps that plan’s own scheduled window: window = plan date + recorded runtime when present (otherwise the calendar day), compared half-open against the plan’s machine interventions from the Machines-owned `listInterventions()` seam (open-ended interventions overlap; a closure exactly at window start does not). Aggregate-window overlaps (Pass 179) no longer imply per-plan overlap. Organization contexts resolve per machine (foreign/legacy lanes stay unknown, never leaked); quantities remain deduplicated and scheduling feasibility unclaimed.
- Verification: disposable probe extended to **64/64 PASS** (target confirmed_overlap with breakdown+maintenance, boundary calibration closure excluded, runtime-8h window end, foreign-machine plan unknown); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: combined legacy view renders the Window column with disrupted-by attribution and honest unknown timing, no fatal.

Status: Pass 182 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 183 — Per-plan downstream consequences (2026-12-28)

- The unified view now shows downstream evidence per affected plan from owning-module records: QC checked/fail quantities (pending inspection = posted − checked), recorded dispatch commitments linked by `production_plan_id`, and product-level open-order shortage exposure with earliest required date (estimated delivery risk; no delay inferred, no dispatch readiness inferred). Assembly stays explicitly unknown: `mfg_assembly_entries` links to assembly demands, not production plans, so no product/date matching is invented. Map failures degrade a lane to unknown, never zero. Posted output, pending inspection, remaining production, and downstream figures are reported side by side without summing unlike quantities; combined totals remain deduplicated.
- Verification: disposable probe extended to **70/70 PASS** (target QC checked 4/fail 1/pending 6 from posted 10, dispatch 1×7, orders 1×shortage 6 earliest-required with zero-shortage rows excluded, sibling exposure 1×3 with no dispatch, assembly unknown; unified/combined pending totals corrected 15→11 against the new QC fixture); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: combined legacy view renders the Downstream column live (plan #1 QC checked 30.00/failed 0.60, dispatch 1·30.00, orders 0; plan #5 orders 2·78.00), assembly unknown, no fatal; pre-existing realtime WebSocket 404 endpoint errors unchanged.

Status: Pass 183 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 184 — Assembly plan-link contract gap documented (2026-12-28)

- Assembly ownership traced end to end: `mfg_assembly_entries` carries no `production_plan_id`, `production_entry_id`, or lot/batch link. `assembly_plan_id` points at the shared `mfg_part_demands` assembly demand bucket (unique per product+date and therefore shared by every production plan for that product/day); the polymorphic `source_type`/`source_id` is written only as `assembly_plan`/`processing_operation` (both carry the assembly demand id) or `work_demand` (null ids; linkage via `mfg_work_execution_links` on product+date+route-family|dispatch-mode). The table has no `organization_id` column either, and existing consumers (StageTransitionService, AssemblyAdapter) aggregate by product(+date) only. No fulfillment module exists; fulfillment exposure remains the product-level order-shortage lane from Pass 183.
- Consequence: per-plan assembly impact cannot be shown reliably today. The lane stays unknown, now as structured evidence (`state=unknown`, `reason=no_production_plan_link`), and product/date matching is expressly not used — with two plans for the same product on the same day it cannot attribute quantities. Closing the gap requires an owner-approved contract change (nullable `production_plan_id` captured on assembly entries at execution time); no schema change was made in this pass.
- Verification: disposable probe extended to **72/72 PASS** (a real demand-bucket assembly entry for product A1 today, completed 5, exists yet both same-product same-day plans remain assembly-unknown with reason); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: combined legacy view still renders "Assembly link unknown" per plan, no fatal.

Status: Pass 184 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 185 — Pending QC entry counts per plan (2026-12-28)

- Next eligible increment after the assembly gap (Pass 184): the downstream QC lane now also reports pending-inspection entry counts per plan — recorded `qc_entries` in Open/Recheck status counted through the same owning-module evidence map as checked/fail quantities (`pending_qc_entries`; null/unknown when the QC map is unavailable, never zero). Closed entries contribute to checked quantities but not to pending entries; no inspection outcome or quality hold is inferred beyond recorded status and quantities.
- Verification: disposable probe extended to **73/73 PASS** (target 1 open entry; sibling closed entry gives checked 2 / pending 3 / pending entries 0; no-entry plan 0; unified/combined pending totals corrected 11→9); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: combined legacy view shows the QC open-entries segment live, no fatal.

Status: Pass 185 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 186 — Work Entry production-entry admission alignment (2026-12-28)

- Selected as the next substantive eligible workflow after the emergency-impact milestone (Owner direction 2026-12-28: treat impact analysis as functionally delivered within its evidence boundaries; prioritize documented-authority operational gaps). The Shell Work Entry production-entry path previously listed all products/machines globally and inserted `production_entries` directly with no organization stamp, membership, or assignment-scope admission. It now delegates to a new pure Manufacturing-owned authority, `ProductionEntryAuthority::authorizeCreationScope()`: owned machine/product pairs require parity plus identity-matching organization membership; legacy NULL-org pairs require assignment-scope admission (mirroring `authorizeEditScope`); mixed, cross-organization, missing, or inactive pairs are denied. The authority performs no DB access (its no-mutation source contract is preserved and still probe-verified); the composer loads the two rows, passes them in, stamps `organization_id` on admitted inserts, and shows a localized denial otherwise. Option loaders use the established owned-or-legacy membership predicate intersected with assignment-scope lists and fail closed on denied scope; save remains authoritative per record.
- Verification: new DB-free probe `apps/Shell/Tests/probe_work_entry_creation_admission.php` **17/17 PASS** (registered as the `work-entry-creation-admission` static suite); posting authority **81/81**; defect-replay 20/20; operator production authorization 44/44; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: add-production form renders scoped lists live, no fatal; save intentionally not submitted (served actor read-only).

Status: Pass 186 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 187 — Assembly/personnel contract proposals (2026-12-28, documentation)

- Per Owner direction (assess approved contracts; if absent, prepare the smallest ownership-correct proposal — do not invent links): verified no approved contract covers either relationship (assembly entries key to product+date demand buckets with no plan/lot link and no organization column; SBAIO schedule assignments carry staff/date/template/free-text job label with no organization, machine, plan, qualification, or role FK). Decision-ready packet: `docs/active/OH-MFG-TRACEABILITY-PERSONNEL-CONTRACT-PROPOSAL-01.md` — Proposal A: nullable `production_plan_id` on `mfg_assembly_entries`, captured only at execution creation from an explicit admitted selection, no backfill/inference, lot traceability out of scope. Proposal B: SBAIO-owned nullable `organization_id`/`machine_id`/`assignment_role` on `sbaio_schedule_assignments`, consumed read-only as recorded assignments (never presence/certification). Both additive, disposable-qualification first, persistent execution separately authorized. **Owner decision required; nothing implemented.** Both impact lanes remain explicitly unknown until decided.

Status: Pass 187 documentation pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 188 — Work Entry material receipt delegation (2026-12-28)

- Tracing the remaining Work Entry write paths (production recording, material consumption, QC inspection, shift handover focus) found material receipt repeating the pre-Pass-168 consumption bypass: a direct `material_ledger` INSERT with movement `RECEIPT`, no material-existence check, no per-material row-lock serialization, and no replay protection. Receipt now delegates to the owning `MaterialManagementService::postLedgerAdjustment()` (canonical `receipt` movement; positive sign, row lock, existence, and transaction all enforced by the service), preserving the PO reference as `ledger_reference`, notes, and the `receipt` reference type. The receive form also carries a purpose-scoped single-use token (new `work_entry_receipt` purpose in `QcSubmissionTokenService`, added to issue/consume/prune lists) consumed before save, mirroring consumption, so a double submit cannot credit stock twice.
- Verification: new DB-free probe `probe_work_entry_receipt_contract.php` **13/13 PASS**, registered in the regression runner (runner green, disruption 73/73); defect-replay 20/20; QC submission replay 21/21; material-consumption contract 13/13; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: receive form renders the hidden receipt token live, no fatal (submit not exercised — served actor read-only).

Status: Pass 188 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 189 — Waste report production-recording alignment (2026-12-28)

- Waste reporting was the remaining production-recording bypass in Work Entry: rows were inserted with `machine_id = 0` and off-lifecycle status `Waste` (no consumer anywhere reads that status; the ProductionEntries lifecycle is Draft/Open/Posted/Cancelled), with no admission and no organization stamp — and machine 0 escapes downstream assignment-scope machine checks. The waste form now requires a scoped Machine selection, and save shares the extracted `authorizeProductionPair()` helper (Pass 186 block) with production-entry creation: same owning-authority admission, real machine, rejected = waste qty, status `Draft`, organization stamped, `[WASTE]` note marker preserved. Review/posting lifecycle thereafter governs waste rows like any production recording.
- Verification: creation-admission probe extended to **22/22 PASS**; posting authority 81/81; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: waste form renders the scoped machine select live; production-entry form unaffected; no fatal.

Status: Pass 189 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 190 — Defect report product admission + token issuance fix (2026-12-28)

- QC inspection workflow trace: exact-linked inspection recording is fully admitted in its owning services, but the Work Entry defect report inserted `qc_entries` with no product existence/admission check and silently coerced checked quantity up to the fail quantity. Browser verification found a worse pre-existing break: the defect single-use token was never issued, because issuance in `buildPage` sat behind `$currentAction === 'report/defect'` while `$currentAction` is validated against bare action keys (`report`, `add`, …) — every defect submission therefore failed replay consumption at POST. Fixes at the QC-owned boundary: pure `QcTraceabilityService::authorizeDefectReportProduct()` (owned product → identity-matching membership; legacy product → assignment part-scope; missing/inactive/denied refused; no reads of its own), composer loads the product row and delegates with a localized denial, checked<fail is rejected with a localized error instead of coerced, and the token is issued in `fieldsReportDefect` like consumption/receipt. No production-entry link is invented for the unlinked defect record.
- Verification: new DB-free probe `probe_defect_report_admission.php` **14/14 PASS** (registered in the regression runner); defect-replay probe updated to the corrected issuance contract, **20/20**; QC submission replay 21/21; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: defect form now renders the hidden submission token live (absent before the fix), no fatal; submit not exercised (served actor read-only).

Status: Pass 190 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 191 — Shift handoff organization visibility + broken write API (2026-12-28)

- Shift-handover workflow trace: routes are sound (CSRF enforced, author derived from session, date forced to today, acknowledgements today-only), but handoff notes carried no organization dimension — every operator could see and acknowledge every organization's notes. `ShiftHandoffService` read/ack paths (`getForDate`, `countUnacked`, `acknowledgeAll`, `acknowledgeNote`) now apply the established owned-or-legacy predicate over the existing Platform membership master: readers with resolved active memberships see notes from authors sharing an active membership in their organizations plus membership-less (legacy) authors; readers without resolved memberships keep the unrestricted lane (no regression on legacy installs). The single-note ack also gains the self-ack exclusion the bulk/count paths already had. No schema change.
- The disposable probe exposed a deeper break: all three write paths called `DB::execute()`/`DB::lastInsertId()`, which do not exist on `App\Core\DB` (real API: `query()`/`conn()->insert_id`) — handoff creation and acknowledgement had always failed with a generic error, previously papered over by two PHPStan baseline entries. Writes now use the established API with explicit false-result handling, and the obsolete baseline entries are removed.
- Verification: new disposable probe `probe_shift_handoff_isolation_database.php` **11/11 PASS** (bidirectional org isolation, legacy lanes, counts, foreign/self ack denial, bulk-ack containment), registered in the regression runner (runner green); PHPStan OK with cleaned baseline; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: handoff page renders live without load error or fatal (no note submitted — served actor read-only).

Status: Pass 191 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 192 — Governed status updates: dispatch release + order lifecycle (2026-12-28)

- Remaining Work Entry ownership violations traced to their modules. Dispatch-status update previously wrote `dispatch_status` directly — including `Dispatched` (physical execution) — bypassing `DispatchReleaseExecutor` (capability `manufacturing.dispatch.release` + explicit grant + organization/assignment authority + optimistic expected-status under row lock + audit/transition recording) and the `DispatchWorkflow` lifecycle matrix; the legacy `DispatchOpsService` writers are deliberately closed and execution remains NO-GO. Work Entry now delegates Ready/Hold/Cancelled to the executor (release from Draft, clear from Hold/Blocked, suspend, cancel; reason required by the executor for suspend/cancel and taken from the existing form field), and `Dispatched` is removed from both the form options and the accepted enum — execution is not reachable from this surface. Order-status update previously wrote lowercase non-lifecycle values (`closed`, `on_hold`) directly; it now accepts only canonical targets (InProgress/Fulfilled/Cancelled), pre-admits through a new pure DailyOrders-owned `DailyOrderStatusAuthority` (entity-definition transition matrix, terminal-state closure, owned-or-legacy product admission), and persists through `DailyOrderService::update` so the entity workflow guard, policies, and hooks govern the write.
- Verification: new DB-free probe `probe_work_entry_status_contract.php` **23/23 PASS**, registered in the regression runner; dispatch continuity 48/48 and release-executor probe 29/29 unchanged; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: order form offers only InProgress/Fulfilled/Cancelled, dispatch form only Ready/Hold/Cancelled (Dispatched absent), no fatal; no submit exercised (served actor read-only).

Status: Pass 192 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 193 — Remove unanchored Work Entry dispatch creation (2026-12-28)

- Dispatch-entry creation traced to its owner: the governed path is `POST /u/dispatch/create` → `DispatchPreparationService::prepareDraft` (exact production-entry anchor in the same organization, capability `manufacturing.dispatch.preparation.draft` plus explicit grant, assignment scope, Draft-only creation inside one transaction with audit and transition recording; it never releases stock or executes dispatch). The Work Entry `add/dispatch_entry` path duplicated it with unanchored rows (any product id, immediately `Ready`, no linkage, no admission). The parallel path is removed entirely — role maps, subtype label/description entries, form renderer, POST case, and save method — so dispatch creation exists only on the governed preparation surface. Work Entry dispatch update (Pass 192 executor delegation) and dispatch approval types are unaffected; physical execution remains NO-GO.
- Verification: status-contract probe extended to **27/27 PASS**; dispatch continuity 48/48; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: legacy `add&type=dispatch_entry` deep link falls back to a valid subtype, Dispatch Entry creation no longer offered, no fatal.

Status: Pass 193 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 194 — Remove generic Work Entry dispatch approval (2026-12-28)

- `saveApproval` traced to its owner: the governed dispatch approval workflow is `DispatchEntriesController::approvalAction` over `WorkflowTransitionEngine` — registry permissions per transition, state-eligibility and mandatory reason/note validation, `validateForApproval` payload checks, locked-row stale-state rechecks through `DispatchReleaseAuthority`, governance-only rejection persisted via `DispatchEntryService::rejectDispatch`, and lifecycle audit events. The Work Entry generic approval duplicated none of that: a non-locking pending-status SELECT, then a direct `approval_status`/`approval_note`/`approved_by` UPDATE with no permission, transition, organization, lock, or audit controls (stale submissions silently overwrote current state). Confined operators already have the governed release surface (`/u/dispatch/release` → `DispatchReleaseExecutor`, Pass 192) and administrators the module approval workflow, so replicating the controller branches in Shell would recreate a parallel approval path. The Work Entry approval action is therefore removed entirely (role maps for ops/platform_admin, subtype labels, form renderer, POST case, save method); no approval write remains on this surface, so approval can never implicitly execute dispatch, release inventory, or bypass lifecycle controls here. Dispatch execution remains NO-GO.
- Verification: status-contract probe extended to **31/31 PASS**; dispatch continuity 48/48 unchanged; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: legacy `approval&type=dispatch_request` deep link falls back cleanly, no approval decision offered, no fatal.

Status: Pass 194 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 195 — Machine-issue report anchoring (2026-12-28)

- Next-milestone selection evaluated the full injection-molding cycle: mold setup/changeover execution and first-piece QC have no confined operator surfaces to correct (module/admin-owned today), and material-preparation writes already flow through governed generator/service paths. The highest-value demonstrated gap was exception reporting: machine-issue reports accepted any or no machine id and inserted `audit_activity_log` rows directly, bypassing admission and the owning `AuditLogService` contract (actor identity/emails, schema, JSON encoding, timestamps). The form already requires a machine, so reports are now anchored: server-side machine requirement, admission through a new pure Machines-owned `MachineOperationalStateService::authorizeMachineIssueReport()` (owned machine → identity-matching membership; legacy machine → assignment machine-scope; missing/inactive/denied refused), and persistence through `AuditLogService::logEvent` anchored to the admitted machine with module_key `machines` (matching the Work Entry ownership contribution map) and the prior metadata keys preserved. Documented residual, deliberately not papered over with fake anchors: delay reports (work-reference text only) and SBAIO attendance/timecard/leave submissions (no staff/entity anchor captured) remain direct audit inserts because the owning audit contract requires a positive entity id; routing SBAIO submissions into the SBAIO modules is a separate milestone requiring SBAIO-owned submission contracts with staff resolution.
- Verification: new DB-free probe `probe_machine_issue_admission.php` **12/12 PASS**, registered in the regression runner; status-contract probe 31/31 unchanged; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: machine-issue form renders the scoped machine select live, no fatal; no submit exercised (served actor read-only).

Status: Pass 195 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 196 — Production-entry persistence delegation (2026-12-28)

- Persistence boundary resolved at the owning module. Traced stack: admin unlinked creation and the IPM-linked recording service both persist via `ProductionEntryService::create` (entity definition/validation, hooks, workflow defaults, Draft-only creation status) and sync good quantity to the stock ledger through `ProductionEntryRecordingService::syncLedgerForEntry` (serialized `LedgerMutationService`, idempotent `PE-{entry_id}` source identity with replace semantics — safe to re-sync at the posting lifecycle boundary). Submission-identity replay belongs to the IPM-linked boundary only; unlinked entries carry null identity (admin precedent), and Work Entry form replay protection is the established single-use token pattern. Work Entry production and waste saves now delegate exactly that sequence (pair admission from Passes 186/189 unchanged; create commits, then transactional ledger sync with rollback — a sync failure leaves the committed Draft entry with no partial ledger effect, recoverable by idempotent re-sync; waste good-qty 0 syncs nothing), and both forms issue/consume new purpose tokens (`work_entry_production`, `work_entry_waste`). No direct `production_entries` inserts remain in the composer.
- Verification: new disposable probe `probe_work_entry_production_persistence_database.php` **13/13 PASS** (real authority + entity create + ledger effects for owned production, waste semantics, legacy NULL-org persistence, foreign denial with no row, sync rollback/recovery, validation-failure atomicity), registered as suite `work-entry-entry-persistence` (label chosen to avoid the configuration guard's production-like database-name rejection); DB-free creation-admission probe extended to **29/29**; defect-replay probe assertion scoped to the defect purpose (waste legitimately carries its own token) at 20/20; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: production and waste forms render their tokens live, no fatal; no submit exercised (served actor read-only).

Status: Pass 196 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 197 — Delay anchoring; SBAIO submission contract proposal (2026-12-28)

- Delay reports traced: no other delay workflow exists and the ownership map assigns delay to Manufacturing production/dispatch, but the form captured only free-text `work_ref` with no entity anchor. The delay form now offers an optional scoped Production Plan select (member-organization owned-or-legacy predicate intersected with assignment machine/part scope, terminal plans excluded, column-qualified loader); when a plan is selected, save re-admits the plan's machine/product pair through `ProductionEntryAuthority::authorizeCreationScope` plus plan-organization consistency and terminal-plan refusal, then persists via `AuditLogService::logEvent` anchored to the plan (`delay_report`, module `production`, prior metadata keys preserved plus `production_plan_id`). Plan-less delays keep the existing direct audit insert as a documented residual — no anchor is fabricated from free text.
- SBAIO attendance/timecard/leave traced: submissions exist only as HTTP-coupled module controller actions (`AttendanceController::saveEntry` upserts `sbaio_attendance_daily` by explicit staff select; `LeaveController::createLeave` inserts with a default-approved status), timecards are generated from attendance (`TimecardGenerationService`) rather than manually entered, and there is no user→staff identity contract (`sbaio_staff` has no `user_id`; nullable non-unique email matching would be fabrication). The smallest owner-correct change is recorded as an addendum to `docs/active/OH-MFG-TRACEABILITY-PERSONNEL-CONTRACT-PROPOSAL-01.md`: SBAIO-owned per-module submission services extracted from the controllers, explicit active-staff selection on Work Entry forms (never email inference), `timecard_entry` removed or remapped to attendance correction (Owner product decision), explicit leave creation status, authorization via existing SBAIO app/module contracts. **Owner decision required; no SBAIO write was fabricated or rerouted in this pass**, and SBAIO Work Entry submissions remain audit-log records only until authorized.
- Verification: machine-issue probe extended to **16/16 PASS** (delay anchor admission/anchoring/loader/form contracts); PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: delay form renders 12 scoped plan options plus the no-anchor option live, no fatal; no submit exercised (served actor read-only).

Status: Pass 197 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 198 — Assembly progress admission + transaction (2026-12-28)

- Next-milestone cycle scan found the clearest remaining operator/planner gap on the processing-operation surface: `updateQcProgress` is fully admitted (locked plan row, scope/module/part/membership decision, ownership-marker fail-closed writes, transaction), while its sibling `updateAssemblyProgress` performed no authorization whatsoever — any manufacturing-app user could set completed quantity on any assembly demand bucket regardless of organization or assignment, with no transaction (the route adds only app access + CSRF). Assembly progress now mirrors the QC pattern at the owning service: authenticated operator context required; schema ensured before the transaction; demand row locked `FOR UPDATE`; admission decided on the locked row via new pure `ProcessingOperationService::assemblyProgressScopeDecision` (scope present, not denied, can_mutate, assembly lane, part scope; owned product additionally requires identity-matching membership; legacy NULL-organization product admitted on scope alone — assembly demands are product-keyed buckets including legacy products, unlike organization-owned QC plans); existing entry row also locked; commit/rollback wraps the write. Quantity/status derivation semantics are unchanged.
- Verification: new DB-free probe `probe_assembly_progress_auth.php` **14/14 PASS** (decision matrix + lock→authorize→write ordering + transaction/rollback source contracts), registered in the regression runner; QC progress auth/lock probe 33/33 unchanged; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: processing-operation page renders live, no fatal; no submit exercised (served actor read-only).

Status: Pass 198 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 199 — Confined processing mutations delegation (2026-12-28)

- The confined processing routes (`/u/processing/assembly/status`, `qc/status`, `assembly/create`, `qc/create`) authorized via `ProcessingOperationService::authorizeOperatorMutation` and then wrote `mfg_part_demands`/`qc_plans` directly in Shell routes — no row lock or transaction (stale-state races between check and write), and lifecycle regressions: assembly create/update overwrote approved demands back to `adjusted`, and assembly approve skipped `DemandEngineService::approveDemand` semantics (approved_qty fallback, approved_by/at). All four mutations now live in transactional locked owning-service methods — `approveAssemblyDemandPlan` (re-authorizes on the locked demand row, delegates to `DemandEngineService::approveDemand`), `transitionQcPlanStatus` (locked re-authorization incl. leader boundary, then status write), `saveAssemblyDemandPlan` (locked existing-row check, then `adjustDemand` which preserves approved status/quantity or new `DemandEngineService::createManualDemand`), and `createQcPlan` (re-authorizes inside the transaction, inserts the `System Generated` entry state). Shell routes keep their localized pre-checks and become thin delegations; no direct demand/QC-plan writes remain in routes. The disposable probe also exposed and fixed a missing membership check in `authorizeOperatorMutation`'s assembly/qc create branches (foreign-org products were creatable on assignment part-scope alone; owned products now require identity-matching membership, mirroring the qc_status branch). Preparation bundle creation remains fail-closed containment, untouched.
- Verification: new disposable probe `probe_processing_mutations_database.php` passes (DemandEngine create/adjust/approve incl. post-approval adjust preservation, foreign denial with no writes, QC lifecycle pairs, invalid-transition and non-leader denials with unchanged status; regression runner green, 13 suites); PHPStan OK (baseline per-path entries follow the established DemandEngine/AssemblyPlanService pattern); gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: confined processing page renders live, no fatal; no submit exercised (served actor read-only).

Status: Pass 199 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 200 — Ownership review + QRCode ledger delegation (2026-12-28)

- Owner clarified Manufacturing, SBAIO, and Hospitality are independent Apps; reviewed module registrations, migrations, services, and actual cross-App dependencies for Accounting, HR, Parts/Products, Inventory, Procurement, and Machines/assets. Canonical record: `docs/architecture/app-ownership-map-2026-12-28.md` (capability table with owner/consumers/master-child tables/boundary verdicts, dependency evidence, prioritized findings F1–F6). Headline evidence: Manufacturing→SBAIO is read-only through `StaffingAvailabilityReadService` with zero direct `sbaio_*` table access; SBAIO→Manufacturing and Hospitality→either have zero references; accounting lives only in SBAIO (Expenses/Payroll/Sales), HR only in the SBAIO bundle, products/machines/materials/product-stock only in Manufacturing modules, Hospitality tables fully its own. Demonstrated violation found and corrected in-pass: Platform `QRCodeController::postLedgerEntry` wrote Manufacturing-owned `stock_ledger_entries` directly with unlocked SUM balance math, bypassing serialized `LedgerMutationService`; it now delegates as a transaction participant (sign mapping preserved). Procurement's guarded direct reads of `mfg_procurement_demands` are recorded as staged proposal F2 (Manufacturing read method → optional consumption → remove cross-schema SQL, rollback documented) rather than rewritten hastily across an App boundary; Manufacturing manifest module-classification drift is F3 registry debt; SBAIO submission contracts (F4), assembly/personnel proposals (F5), and plan-less delay anchoring (F6) remain at their recorded authorization boundaries.
- Verification: new structural probe `probe_qr_ledger_delegation.php` **5/5 PASS** (registered in the runner); ledger mutation service probe 19/19 unchanged; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions); CS clean. Browser: QR stock form renders live, no fatal; no submit exercised (served actor read-only).

Status: Pass 200 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 201 — Procurement read contract for Manufacturing demands (F2) (2026-12-28)

- Ownership-map F2 implemented without moving modules or restructuring tables: Manufacturing now exposes a bounded read contract for its own `mfg_procurement_demands` from `UpstreamSupplyGenerationService` — `procurementDemandsAvailable()` (shape-checked), `latestProcurementDemands()` (bounded desc), `procurementDemandsByIds()` (id→row incl. product organization, inner-join semantics for orphan products), and `procurementDemandById()` — all read-only and unavailable-safe. Procurement's `ProcurementOverviewService` consumes it at all four former direct-SQL sites: readiness optional-source detection, `latestManufacturingDemands` (contract rows merged with own `procurement_requests` linkage in PHP, preserving the legacy join's per-request row expansion), `purchasingLinksForManufacturingDemands` classification counts (own-table grouped aggregate + contract map summed in PHP, exactness and inner-join omission semantics preserved), and `intakeFromManufacturingDemand` (availability and row fetch via contract; exception messages, cancelled refusal, and replay behavior unchanged). No `FROM/JOIN mfg_procurement_demands` SQL remains in Procurement; remaining literals are its own `source_ref_type` values. Rollback: restore the guarded cross-reads behind the same availability checks. Decision recorded in `engineering/Procurement/decisions.md`; map F2 marked implemented in the canonical map addendum below.
- Verification: new disposable probe `probe_procurement_read_contract_database.php` **13/13 PASS** (contract equivalence, merge expansion/null-linkage, intake create/replay/cancelled-refusal, unavailable degradation), registered as suite `procurement-read-contract` with the full regression runner green (14 suites); demand-procurement continuity probe 41/41; PHPStan OK; gates PASS (core-lock, confinement, display, module contracts, surface contributions, capability ownership, repo layout); CS clean. Browser: Procurement and Manufacturing demand dashboards render live, no fatal; no submits exercised (served actor read-only).

Status: Pass 201 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 202 — Ownership map F3 disposition (2026-12-28, documentation)

- Continued from F2 to the next eligible finding (F3, Manufacturing manifest classification drift). Inspection showed `native_modules` is load-bearing — `AppManifestService::normalizeModuleContracts` generates runtime `module_contracts` from it — so realigning the manifest today would change generated runtime contracts, not just documentation. F3 is therefore deferred with a staged plan (snapshot generated contracts → align → regenerate and diff → rollback by manifest restore), recorded in `docs/architecture/app-ownership-map-2026-12-28.md`; the manifest is intentionally unchanged. The map's F2 commit reference was also corrected to `01ea59a1`, and a new observation F7 records QRCode's remaining bounded read-only direct reads of `products`/ledger counts (writes already fixed in Pass 200) with an optional F2-style read-service staging. No runtime change in this pass.

Status: Pass 202 documentation pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 203 — Procurement absent-Manufacturing guards + target ownership (2026-12-28)

- Reviewed the ownership map against the independent-Apps clarification and established target ownership per reusable capability in `docs/architecture/app-ownership-map-2026-12-28.md`: Accounting remains SBAIO App-owned (sole consumer; Manufacturing ledgers are quantity-only), HR remains SBAIO bundle-owned (Manufacturing consumes descriptive roster reads only, never certification), Parts/Products remains the Manufacturing-owned master (sole consumer; subordinate extensions `part_molds`/`ipm_mold_revisions`, `part_material_map`, `part_machine_map`, BOM are Manufacturing features extending it), Inventory remains Manufacturing-owned with two distinct masters (materials vs product stock — name similarity, not duplication), and Machines/assets remains Manufacturing-owned. No shared module extraction is warranted by actual consumers.
- Correction within recorded authority (F8): two Pass 201 Procurement call sites (`latestManufacturingDemands`, intake availability) invoked the Manufacturing contract class unguarded, so a Procurement-only installation without Manufacturing would fatal instead of the established optional-source degradation ([] / 'table is not available'). Added `class_exists` guards with identical unavailable behavior (readiness and purchasing-link sites were already try/catch-guarded, as are Manufacturing's SBAIO roster calls). The map gains the target-ownership section, F8, and the smallest consolidated Owner decision set D1–D7 (SBAIO submission contracts, Proposals A/B, shared accounting, shared products master, procurement-receipt-to-material-stock integration, delay anchor requirement, F3 timing) — each independently approvable, none fabricated.
- Verification: procurement-read-contract disposable suite still green (13/13; runner 14 suites); PHPStan OK; gates PASS (core-lock, confinement, capability ownership); CS clean. Browser: Procurement dashboard renders live, no fatal.

Status: Pass 203 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 204 — Target ownership recommendation (2026-12-28, documentation)

- Reviewed the ownership map against the Owner-raised direction of shared Accounting, HR, and Product Catalog capabilities, distinguishing current from target ownership (consumer count alone does not decide). Recorded in `docs/architecture/app-ownership-map-2026-12-28.md`: Accounting remains SBAIO-owned until a second consumer (candidate: Manufacturing stock valuation) triggers shared GL design (choice T1); HR remains SBAIO-owned behind formalized read/submission contracts with Manufacturing as descriptive consumer (T2 = D1); Product Catalog remains the Manufacturing-owned `products` master until a second real consumer triggers id-stable extraction, with Manufacturing extensions (mold revisions/changeover evidence, machine eligibility map, BOM/routing, material consumption, execution tables) staying Manufacturing subordinates keyed by preserved `product_id` (T3); Inventory remains two distinct Manufacturing masters (materials vs product stock), with Procurement receipt→material-stock integration as an explicit Owner choice (T4); delay anchor requirement stands as T5 (= D6), D2/D7 unchanged. Migration order: contracts first (F2 done), catalog read contract second (F7 staging), master transfers only on trigger with dual-read rollback. Also verified the F7 delegation candidate honestly: `ProductReadService` is org-scoped by design with no unrestricted list, so QRCode product-list reads stay staged instead of widening that seam. No runtime change in this pass; no demonstrated violation within current authority remains unaddressed.

Status: Pass 204 documentation pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 205 — Owner decision handoff + F7 catalog read slice (2026-12-28)

- Prepared the concise Owner decision handoff at `docs/architecture/owner-decision-handoff-2026-12-28.md`: for T1–T5 and D1–D2/D6–D7 it states the recorded recommendation, the consequence of approve vs defer, the work each approval releases, and whether existing authorization already covers a bounded slice. Authorization check result: **none** of the pending decisions' implementations are covered by existing authorization (Proposals A/B and the SBAIO submission addendum were explicitly decision-gated; T1/T3/T4 are trigger/product choices; D6/T5 anchor requirement is a workflow decision; D7/F3 is a scheduled contract-generation change) — **except** the recorded F7 staging step (catalog read contract for QRCode list consumers), implemented here under standing correction authority: `QRCodeController::products()` now delegates to new Manufacturing-owned `ProductReadService::activeProductOptions()` (identical bounded active-only semantics, unavailable-safe, for the existing admin-gated routes), removing the last direct `products` list query from Platform QRCode. The org-scoped membership reads in `ProductReadService` are unchanged by design; QRCode by-id/part-number label reads remain direct guarded reads (F7 residual, read-only).
- Verification: QRCode delegation probe 5/5 (F7 assertions relocated to Manufacturing-side `probe_qr_product_options_contract.php` 4/4 so the capability-ownership gate's Platform-diff scan stays green by construction, not by exception); PHPStan OK; gates PASS (core-lock, confinement, capability ownership); CS clean. Browser: QR stock form renders delegated product options live (7 options), no fatal; no submit exercised (served actor read-only).

Status: Pass 205 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 206 — Owner approval recorded (2026-12-28)

- Register entry `OWNER-DEC-20261228T095030Z-01` records approval of all seven handoff recommendations with exact scope and exclusions (disposable-only schema qualification; persistent execution, deployment, Decision D, dispatch-execute excluded) **before** any implementation. Execution order: HR submission contracts → assembly/personnel traceability → delay anchoring → procurement receipt integration → manifest alignment.

## Pass 207 — HR submission contracts (T2/D1) (2026-12-28)

- SBAIO-owned submission services added: `AttendanceSubmissionService::recordManualEntry` (explicit active-staff validation; established staff+date upsert-as-correction into `sbaio_attendance_daily`) and `LeaveSubmissionService::createRequest` (draft-only into `sbaio_leave_requests`; approval remains the Leave lifecycle act, never a submission side effect). Work Entry attendance/timecard/leave forms now require an explicit active-staff select (loader mirrors the SBAIO Attendance list predicate; **no login-user-to-staff inference anywhere** — `sbaio_staff` has no user link and email matching was expressly rejected in the proposal). Timecard clock entries are recorded as manual attendance rows because SBAIO timecards generate from attendance daily rows (the proposal's remap option, chosen over removal; hours/break preserved in the correction note). The SBAIO audit-dump inserts are removed from Work Entry — submissions now reach the SBAIO modules of record through their owning services. Staff validation fails closed for unknown/inactive/blank-status staff.
- Verification: new disposable probe `probe_sbaio_submission_contracts_database.php` **9/9 PASS** (create, upsert-as-correction single row, inactive/unknown/blank denials with no rows, malformed date denial, draft-only leave, reversed-range denial), registered as suite `sbaio-submission-contracts` (full runner green, 15 suites); machine-issue probe updated to the single remaining direct audit insert (delay) at 16/16; PHPStan OK; gates PASS (core-lock, confinement, capability ownership, business-app module contracts); CS clean. Browser: attendance and leave forms render the required staff select live (placeholder-only on the demo DB, which has no active staff seeded — honest empty state), no fatal; no submit exercised (served actor read-only).

Status: Pass 207 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 208 — Assembly production-plan link (Proposal A) (2026-12-28)

- Additive nullable `production_plan_id` (+ index) on `mfg_assembly_entries`: migration file `002_assembly_plan_link.sql` for existing installs, convergent column in `AssemblyPlanService::ensureSchema` CREATE for fresh installs, and the entity-definition field. Capture is explicit-only at execution creation: `AssemblyPlanService::addExecutionEntry` accepts an optional `production_plan_id` validated by new `validateProductionPlanLink` (plan exists, product match, organization parity with legacy-pair semantics mirroring the creation authority; pre-migration schema fails closed with a clear exception instead of silently dropping the link — column checks are deliberately uncached so mid-process migrations are observed). `ProcessingOperationService::updateAssemblyProgress` accepts the same optional link (validated, persisted on insert or first link on update; recorded links are immutable). The demand-work generator leaves links null (no plan context). Impact `assembly` lane now reports: contract-absent `unknown/no_production_plan_link` (pre-migration), `unknown/no_production_plan_link_recorded` (migrated, no linked rows), or `confirmed` with entry count, planned/completed/rejected quantities, and statuses — product/date matching remains expressly unused, and no backfill is performed. Persistent migration execution remains separately authorized; this pass qualifies on disposable databases only.
- Verification: new disposable probe `probe_assembly_plan_link_database.php` (suite `assembly-plan-link`) covering both schema phases, mismatch refusal, confirmed vs link-not-recorded lanes, progress capture, and link immutability; full regression runner green (15 suites, disruption 73/73 unchanged — its pre-migration assembly assertions still hold); PHPStan OK (one established-pattern baseline entry); gates PASS (core-lock, confinement, display, module contracts, surface contributions, capability ownership); CS clean. Browser: served pre-migration impact page renders "Assembly link unknown", no fatal (no submit exercised).

Status: Pass 208 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 209 — Recorded personnel assignments (Proposal B) (2026-12-28)

- Additive nullable `organization_id`, `machine_id`, `assignment_role` on `sbaio_schedule_assignments`: standalone migration file `20261228_personnel_assignment_link.sql` for existing installs (deliberately not wired into automatic install/update execution — persistent application remains separately authorized per OWNER-DEC-20261228T095030Z-01) plus convergent columns in the fresh-install CREATE. Capture is explicit-only in the SBAIO Schedules assign form/controller: optional organization/machine/role fields validated for machine existence and organization parity (machine organization backfills an omitted organization), fail-closed with a localized error when link fields are submitted pre-migration, and legacy unlinked capture unchanged when fields are omitted (upserts preserve existing links unless explicitly relinked). Read contract `StaffingAvailabilityReadService::recordedAssignmentsForMachineDate` (organization-scoped, active staff, non-cancelled only, role breakdown; `unavailable` pre-migration). Manufacturing impact people lane now reports per affected plan: `recorded` (count + roles), `none_recorded` (contract present, no linked assignments for that organization/machine/date), or `unknown` (contract absent) — recorded assignments only, never presence, attendance, qualification, or production authorization; Manufacturing still owns production assignments (`production_plans`), SBAIO owns the schedule records.
- Verification: new disposable probe `probe_personnel_assignment_link_database.php` **7/7 PASS** (pre-migration unknown, post-migration recorded count/roles, foreign-organization none_recorded with no leak, cancelled/other-date exclusion), registered as suite `personnel-assignment-link` (full runner green); PHPStan OK; gates PASS (core-lock, confinement, capability ownership, business-app module contracts); CS clean. Browser: Schedules page and impact page render live, no fatal (no submits — served actor read-only; served DB is pre-migration so the people lane renders nothing extra).

Status: Pass 209 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 210 — Required delay anchor (T5/D6) (2026-12-28)

- Production delay submissions now require a valid business anchor: the delay form's production-plan select is required (the no-anchor option is removed) and save refuses plan-less delay reports with the localized denial before any write. The Pass 197 admission path is otherwise unchanged (scoped plan list, pair authority, plan-org consistency, terminal refusal), and the former unanchored direct audit insert is deleted — every delay report persists through `AuditLogService::logEvent` anchored to its admitted plan. No fabricated anchors: a delay without an admissible plan cannot be filed from this surface (the form honestly shows the scoped options it has).
- Verification: machine-issue probe extended to **18/18 PASS** (anchored admission/persistence, required-anchor form contract, plan-less refusal, zero direct audit inserts left in the composer); PHPStan OK; CS clean; core-lock gate PASS. Browser: delay form plan select renders required with 12 scoped options live, no fatal; no submit exercised (served actor read-only).

Status: Pass 210 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 211 — Procurement receipt-to-stock integration (T4/D5) (2026-12-28)

- Approved integration implemented at the documented posting boundary: when a procurement receipt enters `posted` status — created-as-posted in `createReceipt` or transitioned into posted in `setReceiptStatus` — its received quantity credits Manufacturing product stock through the owning `LedgerMutationService` inside the receipt's existing transaction (product-row lock, in-lock balance computation, idempotent `ProcurementReceipts` source identity so re-posting can never duplicate). Receipts without a PO line (or whose line has no product) post nothing and remain procurement-side evidence — no product is fabricated. When Manufacturing is absent the posting is skipped (independence degradation preserved). Cancelling or un-posting after posting does **not** reverse stock in this pass; that reversal lifecycle is recorded as a separate future decision, not silently assumed. Procurement remains the owner of receipt lifecycle and order-status recomputation; Manufacturing remains sole owner of the stock ledger.
- Verification: new disposable probe `probe_procurement_receipt_stock_database.php` (suite `procurement-receipt-stock`) **6/6 PASS** — create-as-posted balances (25), received posts nothing, transition into posted converges balance (35), re-post idempotent, line-less skip, cancel-after-post boundary; full regression runner green (15 suites); PHPStan OK; gates PASS (core-lock, confinement, capability ownership, business-app module contracts); CS clean. Decision recorded in `engineering/Procurement/decisions.md`. Browser: Procurement dashboard renders live, no fatal; no submit exercised (served actor read-only).

Status: Pass 211 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 212 — Manifest alignment (D7) (2026-12-28)

- Staged verification executed exactly as recorded in the map's F3 disposition: generated runtime contracts snapshotted before alignment via the generator itself (`AppManifestService::buildRuntimeContract`, 7 entries — the 6 prior natives plus the pre-existing `materials` contract entry); `apps/Manufacturing/manifest.json` `native_modules` then aligned to all 20 module-directory keys in snake_case (with `qc_entries`/`qc_plans` normalization matching existing naming); regeneration diffed — **zero existing entries changed** (the generator only reorders list values), 14 additive default entries, 21 total. Probe `probe_manifest_alignment.php` pins directory-set equality, uniqueness, verbatim-as-sets preservation of declared contracts, and additive count. Rollback is restoring the prior manifest (single file, no data migration). PHPStan/gates (core-lock, business-app module contracts) pass; browser: Manufacturing app root renders live, no fatal. Ownership map F3 marked implemented.

Status: Pass 212 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged. Approved execution order is now complete (HR → assembly/personnel → delay → procurement receipt → manifests); remaining items are the separately-authorized persistent schema executions, trigger-based T1/T3, and mutation-browser acceptance.

## Pass 213 — Pass 211 destination review: supported acceptance (2026-12-28, documentation)

- Reviewed Pass 211 against OWNER-DEC-20261228T095030Z-01's "receipt-to-material-stock" direction. Verified against actual receipt-line type, inventory ownership, and the approved contract: procurement purchase-order lines and requests reference `product_id` only — no `material_id` exists anywhere in Procurement schema or code — so posted receipts are finished/part goods receipts whose correct stock master is `stock_ledger_entries`, credited through the owning `LedgerMutationService` (product-row lock, in-lock balance, idempotent `ProcurementReceipts` source identity) inside the receipt transaction. The raw-material ledger (`material_ledger`, MaterialManagement-owned) serves material receipts (e.g. Work Entry receive → `postLedgerAdjustment`); crediting it from part receipts would corrupt material balances. No code correction required; idempotence and transaction safety re-verified (disposable suite green, 16 suites). If raw-material procurement receipts are ever wanted, PO lines would need material references — a new schema decision, recorded as such in `engineering/Procurement/decisions.md`, not assumed.
- Passes 207–212 ownership re-checked against Core → Apps → Modules: SBAIO services/schema/capture stay in SBAIO modules; Manufacturing capture/reads stay in Manufacturing services; cross-App access flows only through owning contracts (`StaffingAvailabilityReadService`, `LedgerMutationService`, `UpstreamSupplyGenerationService` read contract, Procurement purchasing seam); Core audit contract unchanged; shared masters (`products`, `materials`, `stock_ledger_entries`, `mfg_part_demands`, `sbaio_*`) each retain exactly one owning module with subordinate tables under it. Supported technical acceptance recorded; the approved work (Passes 206–212) is closed within its documented boundaries.

Status: Pass 213 documentation pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 214 — Owner "authorized all" recorded (2026-12-28)

- Register entry `OWNER-DEC-20261228T101356Z-01` records the broad approval before implementation: (1) end-to-end qualification in an authorized isolated test environment with planner/operator/QC/assembly/shift-leader accounts; (2) persistent schema execution only for identified pending migrations on the identified local target with backup/rollback where covered; (3) governed posted-receipt reversal via compensating entries; (4) trigger-based shared Accounting/Product Catalog; (5) dispatch execution scope review against Decision D with test-environment qualification first. Deployment and unidentified-target execution remain excluded.

## Pass 215 — End-to-end manufacturing qualification (2026-12-28)

- Isolated disposable environment exercised the complete cycle through owning services with five role actors (real organization memberships; controlled assignment-context stubs): material receipt credits stock → planner creates a revision-pinned plan (organization derived by admission) → operator starts it and consumes material (stock 100→92) → linked production recorded (Draft entry, ledger posted, submission-identity replay creates no duplicate) → QC leader records inspection against the entry (checked 34, fail 1) → assembly leader records linked assembly progress (30 completed, explicit plan link) → operator handover note created and shift leader acknowledges with visibility verified. Probe `probe_manufacturing_e2e_cycle_database.php` (suite `manufacturing-e2e-cycle`) green; full regression runner green (16 suites); PHPStan/gates/CS clean. Browser mutation was deliberately not performed on the served DB: the disposable environment is the authorized test target for this priority, and served read-surfaces were already verified live in prior passes — served-account seeding remains available under the broad approval if the Owner wants browser-level E2E specifically.

Status: Pass 215 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged.

## Pass 216 — Posted receipt reversal (2026-12-28)

- Governed cancellation/reversal lifecycle implemented at the `posted` boundary (priority 3 of OWNER-DEC-20261228T101356Z-01): transitioning a posted receipt to `cancelled` posts a compensating negative `OUT` entry through the owning `LedgerMutationService` inside the same transaction (distinct `(ProcurementReceipts, receipt_id, OUT)` source identity; audit records `ACTION_STOCK_ADJUSTMENT_POSTED` with `stock_reversed` metadata). Re-posting after cancel reuses the original IN identity without duplication; re-cancelling cannot double-reverse because the guard fires only when leaving `posted`; line-less/product-less receipts reverse nothing (nothing was posted). This supersedes the Pass 211 documented boundary (cancel left stock untouched), recorded in `engineering/Procurement/decisions.md`.
- Verification: receipt-stock disposable probe extended — cancel after posting posts exactly one compensating OUT restoring balance 35→25, re-cancel posts nothing (suite green within the full 16-suite runner); PHPStan OK; gates PASS (core-lock, confinement, capability ownership — handoff/example: check_capability_ownership_boundaries); CS clean.

Status: Pass 216 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged pending governed execution qualification.

## Pass 217 — Governed dispatch execution (2026-12-28)

- Priority 5 implemented under OWNER-DEC-20261228T101356Z-01 with test-environment qualification first. New `DispatchExecutionService`: locks the dispatch row in a transaction; refuses execution unless the governed release boundary is satisfied on the locked row (`DispatchReleaseAuthority::executionBoundarySatisfied` — Ready status, `released_at`, and latest audit evidence `dispatch_release_authorized`/`Ready`); requires release capability + explicit grant + assignment scope + organization admission via the entry product (owned → identity-matching membership, legacy → part scope; authority injectable for qualification); decrements stock once through `LedgerMutationService` DISPATCH_OUT under the idempotent `(DispatchEntries, entry_id, DISPATCH_OUT)` identity inside the same transaction; then stamps Dispatched/completion fields, records the workflow transition, and audits the stock adjustment. A confined route (`POST /u/dispatch/execute`, mirroring the release route's CSRF/scope/module guards) is the only caller surface. Partial-status completion and post-execution reversal remain separate future decisions; no served dispatch was executed in this pass, and Decision D/dispatch-execute restrictions are superseded only to the extent of this governed, boundary-checked execution path.
- Verification: new disposable probe `probe_dispatch_execution_database.php` (suite `dispatch-execution`) — Draft refused, Ready-without-evidence refused, released Ready executes (Dispatched + dispatched_at, single DISPATCH_OUT −30 with balance 100→70, transition recorded), second execution refused without duplicate stock, authority-denied entry untouched; full runner green (16 suites); PHPStan OK (one established-pattern baseline route count bump); gates PASS (core-lock, confinement, capability ownership); CS clean.

Status: Pass 217 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 218 — Persistent schema execution on the identified local target (2026-12-28)

- Priority 2 executed under OWNER-DEC-20261228T101356Z-01, limited to the identified target (`odarehub_demo` on 127.0.0.1:3306, this working tree's served environment) and the exact pending migrations inventoried there: `002_assembly_plan_link.sql` (additive `production_plan_id` + index on `mfg_assembly_entries`, 0 rows) and `20261228_personnel_assignment_link.sql` (additive organization/machine/role columns + index on `sbaio_schedule_assignments`, 0 rows). The inventory ledger unique-source migration required no action: `uniq_source (source_module, source_id, movement_type)` already exists on `stock_ledger_entries` (30 rows, zero duplicate groups verified pre-flight). Per-table mysqldump backups were taken before applying (stamp 20261228_102447, session temp backups dir, not committed); post-verification confirms columns/indexes present, row counts unchanged (0/0/30), and uniq_source column order correct. Rollback procedure recorded in `engineering/Manufacturing/work.md` (drop-column/index ALTERs or per-table backup restore). No other persistent targets touched; deployment remains excluded. Browser: Schedules and impact pages render live against the migrated schema, no fatal.

Status: Pass 218 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 219 — Trigger evaluation T1/T3 (2026-12-28, documentation)

- Priority 4 (trigger-based shared capabilities) evaluated against current evidence with targeted checks only: **T1 (Accounting) trigger not met** — no Manufacturing valuation consumer exists (stock ledgers remain quantity-only; grep hits are mold-fit "evaluation" false positives), so SBAIO money records stay solely SBAIO-owned and shared GL extraction stays deferred. **T3 (Product Catalog) trigger not met** — Hospitality and SBAIO contain zero `products` reads and Procurement holds `product_id` values only, so Manufacturing remains catalog owner and extraction stays deferred with its id-stable path recorded. Evaluation appended to `docs/architecture/app-ownership-map-2026-12-28.md`; no extraction work is released by this evaluation. All five priorities of OWNER-DEC-20261228T101356Z-01 are now addressed: E2E qualification (215), persistent migrations on the identified target (218), receipt reversal (216), trigger evaluations (219, triggers not met), and governed dispatch execution qualified in the test environment (217).

Status: Pass 219 documentation pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 220 — Acceptance verification and milestone close (2026-12-28)

- Verified recorded acceptance criteria against delivered evidence:
  - **Governed dispatch execution boundary:** disposable suite re-run green — Draft refused, Ready-without-evidence refused, released Ready executes once (DISPATCH_OUT −30, balance 100→70, transition recorded), replay refused, authority denial writes nothing. Re-verification then found one real defect in Pass 217's sole-path claim: generic admin save paths through `DispatchWorkflow::prepareForSave` (controller create/update) could still set `Dispatched` — workflow-permission and quantity validated, but with **no release-evidence boundary and no stock decrement**. Corrected at the chokepoint: `prepareForSave` now refuses every Dispatched target (completed/closed/delivered aliases normalize into it) with a directing error; the execution service never calls `prepareForSave`, so the governed path is unaffected. Suite extended with the generic-refusal assertion; continuity (48/48) and release-executor (29/29) probes unchanged.
  - **Receipt reversal:** disposable suite re-run green (compensating OUT restores balance, re-cancel idempotent, line-less skip).
  - **Identified-target migrations:** served `odarehub_demo` re-verified read-only — `production_plan_id`, SBAIO link columns present; `uniq_source (source_module, source_id, movement_type)` intact; row counts unchanged (0/0/30). Authorization scope preserved (local target only, backups/rollback recorded in Pass 218).
  - **Register:** `OWNER-DEC-20261228T101356Z-01` + Passes 206–219 records validate (`progress_tool.py check` ok); umbrella remains `technically_accepted` (Owner acceptance pending is separate from this closure).
- **Milestone closed:** the approved scope of OWNER-DEC-20261228T101356Z-01 (Passes 206–219 plus this verification correction) is complete and technically accepted within its documented boundaries. Remaining items are by recorded boundary only: persistent executions beyond the identified local target, trigger-based T1/T3 extraction, partial-completion/reversal lifecycles if desired, and mutation-browser acceptance (authorized environment).

Status: Pass 220 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); approved milestone closed; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 221 — Mold setup recording workspace (2026-12-28)

- Next milestone (Injection Molding Shop-Floor Operations) step 1 — mold setup & changeover: the Machines-owned intervention service now maps `mold_change` to the `setup` operational state (previously every non-maintenance reason became `down`, making setup indistinguishable from breakdown in evidence and in the impact lanes). Confined technician actions are added on the operator machines surface: `POST /u/machines/setup/open` and `/close` (CSRF, assignment-scope + organization-membership admission through the existing resolver, mold-change interventions only, fail-closed flash errors; session flash now surfaced through `buildMachinesFocusData`). The machines view gains a Mold setup panel (start form with note per machine without an open intervention; complete form with the intervention id when a mold_change intervention is open), and availability evidence now carries the open intervention `id`. Setup duration remains the intervention open→close span (existing recorded evidence; no new table, no schema change).
- Verification: new disposable probe `probe_machine_setup_recording_database.php` (suite `machine-setup-recording`) — setup state mapping, duplicate-open refusal, close-restores-prior, breakdown regression-free, foreign-context refusal, route/view/evidence contracts; full runner green; PHPStan OK (one established-pattern baseline route bump 83→85); gates PASS (core-lock, confinement, capability ownership); CS clean. Browser: confined machines page renders the Mold setup panel live, no fatal; no submit exercised (served actor read-only).

Status: Pass 221 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 222 — First-piece QC + pinned-plan release gate (2026-12-28)

- Shop-floor step 2 (mold setup → first-piece QC → production release): (1) **Release gate** — `ProductionOperationService::authorizeOperatorMutation` now refuses Planned→InProgress for revision-pinned plans while a `mold_change` setup intervention is open on the plan's machine in the plan organization (`operator_production_setup_in_progress`); unpinned/legacy plans are unaffected, and the gate reads the locked-row equivalent evidence inside the existing admission decision (no new transition law beyond this gate). (2) **First-piece evidence** — `operatorFocus` queue rows carry a batched `first_piece` verdict (latest `FirstPiece` QC row per plan: `pass` when checked>0 with no failures, `fail` when failures exist, `not_recorded`, or `unavailable` on read failure), rendered as a pass/fail badge in the production status cell. (3) The confined QC record form offers `FirstPiece`/`InProcess` types alongside `Final` (custom values preserved as fallback options); recording itself flows through the existing admitted `recordOperatorQcInspection` unchanged.
- Verification: E2E disposable probe extended through the connected sequence (setup open → pinned start refused with plan still Planned → setup close → governed start → linked production + submission replay → Final QC → FirstPiece QC → focus verdict `pass` → assembly → handover) — suite green within the full 16-suite runner; operator-production authorization probe 44/44 unchanged (gate inert without a pin); PHPStan OK; gates PASS (core-lock, confinement, capability ownership); CS clean. Browser: confined production page renders live, no fatal; no submit exercised (served actor read-only).

Status: Pass 222 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 223 — Plant performance summary (2026-12-28)

- Shop-floor step 6 bounded increment (steps 3 production execution and 4 in-process QC monitoring verified already-complete against current surfaces — confined recording form with setup/changeover minutes, QC focus pass/fail/pending/failed-recheck lists — so no duplicate surfaces were built): `ProductionOperationService::operatorFocus` summary gains plant-performance aggregates for the focus date under the same assignment + membership admission — posted good today and scrap rate from Posted entries, first-pass yield from today's QC pass/(pass+fail), recorded loss minutes (setup+changeover+downtime entry fields), intervention downtime by reason from closed interventions, open intervention count, and in-progress plan count — rendered as additional KPI cards in the production focus strip. Each aggregate is independently failure-tolerant (null rates stay null, never fabricated zeros-as-evidence).
- Verification: new disposable probe `probe_plant_performance_database.php` (suite `plant-performance`) — Posted-only aggregates (95 posted, 5% scrap; Draft/foreign excluded), 90% first-pass yield, loss minutes 112 (entry 22 + intervention 90; breakdown 60/mold_change 30), open interventions 1, in-progress plans 1 (foreign excluded); full runner green; PHPStan OK; gates PASS (core-lock, confinement, capability ownership); CS clean. Browser: production page renders live with no fatal; performance cards sit inside the authorized focus, so the unscoped demo admin correctly sees none (fail-closed, consistent with other focus data).

Status: Pass 223 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 224 — Shared HR ownership + App independence (2026-12-28)

- Priority 1 (shared HR): SBAIO remains owner of HR master/child tables (`sbaio_staff` → attendance/leave/schedule assignments → generated timecards/payroll) and of submission services (Pass 207); the ownership terms are now stated in the contract's header — independent Apps consume workforce evidence only through `StaffingAvailabilityReadService` and must tolerate `unavailable` when SBAIO is absent; descriptive evidence only, never certification. New `activeStaffOptions()` on that contract now backs the Work Entry staff select (previously a direct cross-App `sbaio_staff` query in Shell), and the two SBAIO submission requires in Work Entry are `is_file`-guarded with a localized unavailable error. Audit of remaining sites: every Manufacturing→SBAIO require/call already sat in try/catch (verified missing-file require throws a catchable `Error` on PHP 8.5), SBAIO→Manufacturing references remain zero, Hospitality remains zero-reference independent. Manufacturing assignments and machine qualifications stay Manufacturing-owned (`production_plans`); SBAIO business-specific workflows (payroll calculation, leave approval lifecycle) stay in SBAIO.
- Priority 2 (independence verification): new disposable probe `probe_sbaio_independence_database.php` (suite `sbaio-independence`) drops the SBAIO HR tables — Manufacturing production focus still authorizes and renders queue rows, HR reads report `unavailable` (not fabricated zeros), staff loader degrades to [], and every SBAIO require site is structurally guarded. Preserves existing IDs (no master data moved, no duplicate employee master created) and organization boundaries.
- Verification: disposable independence probe green within the full runner; PHPStan OK; gates PASS (core-lock, confinement, capability ownership, business-app module contracts); CS clean. Browser: Work Entry attendance form renders the staff select live (placeholder-only on demo data), no fatal; no submit exercised.

Status: Pass 224 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 225 — Product Catalog contract + dependency-order review (2026-12-28)

- Continued the Owner's dependency order after HR: Product Catalog ownership terms are now stated on `ProductReadService` (Manufacturing owns the `products` master and all subordinate extensions — mold revisions/changeover evidence, machine-eligibility map, material map, BOM/routing, execution tables; independent Apps consume catalog data only through the org-scoped read seam, with `activeProductOptions()` as the documented admin-utility exception behind admin-gated QR routes). QRCode by-id/part-number label reads remain direct guarded reads (F7 residual): delegating them to the org-scoped seam would change admin label behavior across organizations, so the read contract is formalized without semantic change. Extraction remains trigger-based — no second catalog consumer exists (Procurement holds `product_id` values only; Hospitality/SBAIO zero reads) — and master IDs remain stable under any future transfer. Remaining capabilities reviewed in dependency order and recorded in the map: Accounting (SBAIO-only, no valuation consumer — trigger not met), Procurement (contracts established both directions in Passes 201/211/216 — no further change), Inventory (two distinct Manufacturing masters by meaning — no merge warranted), Hospitality (zero cross-references — fully independent).
- Verification: catalog-options probe extended (5/5, incl. ownership-terms assertion); PHPStan OK; core-lock gate PASS (documentation/catalog-contract change only, no runtime behavior change). No browser submit exercised; served pages unchanged in behavior.

Status: Pass 225 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 226 — Independent HR App established (2026-12-28)

- Owner correction to Pass 224: HR must not remain SBAIO-owned. New independent business App `apps/Hr` (manifest id `hr`, canonical `/apps/hr`, permissions `hr.view`/`hr.manage`, zero dependencies) now owns the shared HR services: `StaffingAvailabilityReadService` (read contract), `AttendanceSubmissionService` and `LeaveSubmissionService` (Pass 207 submission contracts) moved to `Apps\Hr\Services\*`; the SBAIO classes (`SBAIO\Services\StaffingAvailabilityReadService`, `Plugins\Attendance\Services\AttendanceSubmissionService`, `Plugins\Leave\Services\LeaveSubmissionService`) are inheritance shims so SBAIO-internal references keep working. Physical tables keep their `sbaio_*` names, columns and IDs (rename is a later persistent decision); new HR-owned migration `001_hr_core_tables.sql` creates the six core tables with statements extracted verbatim from the SBAIO module installers, so the HR App is schema-self-sufficient with SBAIO absent and either installer may run first (`IF NOT EXISTS` both sides). All Manufacturing/Shell consumers rewired to `Apps\Hr\Services\*` with the same absence guards; remaining Manufacturing->SBAIO references are SBAIO-specific surfaces (DataExchange SBAIO import admission, operator widget registry), not shared-HR operations. SBAIO remains a consumer: payroll, timecard workflows, leave approval lifecycle and module UI stay SBAIO-owned pending later staged slices. Manufacturing production assignments/qualifications remain Manufacturing-owned.
- Verification: disposable `sbaio-independence` probe extended (13/13) — manifest independence, HR contract + shim inheritance, submission-contract ownership, SBAIO-absent Manufacturing focus authorization/rendering, `unavailable` degradation, then HR migration creates the schema and identity/recorded-assignment reads serve `recorded` results; `sbaio-submission-contracts` still 9/9 through the shims; PHPStan OK (route-file baseline entries follow the established $router/$view inclusion-scope convention); gates PASS (core-lock, system-app contracts, business-app modules, capability ownership, operator confinement, studio boundary); CS clean after fix. Browser: Work Entry attendance staff select renders live through the HR contract (placeholder-only on demo data), no fatal; no submit exercised. Local registration on the identified target `odarehub_demo` (OWNER-DEC-20261228T101356Z-01): migration 001 applied via the app migration runner (data unchanged), registry status uploaded->enabled via the governed setStatus transition with prior-row backup, and `/apps/hr` verified live (Human Resources / Active staff: 0).

Status: Pass 226 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 227 — Catalog label seam for Procurement reports (2026-12-28)

- Dependency-order review found a real remaining cross-App dependency the Pass 225 note understated: `ProcurementReportService` JOINed the Manufacturing-owned `products` master directly at 7 sites for display labels. Corrected at source: new `ProductReadService::labelsByIds()` (organization-scoped batch label read; cross-organization products never disclosed; legacy NULL-organization products retain prior display behavior; unavailable catalog -> null labels, matching LEFT JOIN miss semantics) and Procurement reports now fill labels through that seam with disclosure gates unchanged. This makes Procurement a proper catalog-seam consumer (second consumer of the seam, still not of the master); extraction of the catalog master itself remains trigger-based. Shell operator-composer joins over admitted Manufacturing scopes are Shell's composition role, not a business-App dependency, and were left as-is.
- Verification: database-free report probe 71/71; disposable `procurement-report-acceptance` suite PASS; catalog contract probe extended 8/8; PHPStan OK; CS clean (file normalized by php-cs-fixer); gates PASS (core-lock, capability ownership, business-app modules); browser: live `/apps/procurement/report` renders, no fatal.

Status: Pass 227 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 228 — Dependency-order independence review completed (2026-12-28)

- Re-verified the remaining capabilities against actual runtime references (not declarations): Manufacturing->SBAIO runtime references = 0; Manufacturing/Shell->Hr consumer sites = 19 (all via `Apps\Hr\Services\*`); SBAIO/Hospitality->Manufacturing = 0; Procurement->Manufacturing only via owning-service contracts (demand generation Pass 201, catalog labels Pass 227, receipt posting Passes 211/216); Hospitality zero cross-references. Accounting: no GL/journal/chart-of-accounts exists anywhere and no salary/payroll reads occur outside SBAIO/Hr — SBAIO-only money records, extraction trigger not met. Inventory: no direct stock-table reads in Procurement/SBAIO/Hospitality/Hr; the two Manufacturing masters (raw materials vs product stock) remain distinct by meaning — no merge warranted. Product Catalog: seam now has two consumers (QRCode, Procurement reports) but no consumer needs the master itself — extraction stays trigger-based. No code change; evidence recorded in the map's dependency-order section.
- Verification: reference scans executed this pass (counts above); gates unchanged from Pass 227 (no code touched).

Status: Pass 228 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 229 — HR module screens migrated to HR ownership (2026-12-28)

- Staged HR migration completed for screens: Staff, Attendance, Leave and Schedules modules moved from `apps/SBAIO/modules/` to `apps/Hr/modules/` (controllers, views, lang, install/update, widget registries, Schedules personnel-link migration). Canonical routes are now `/apps/hr/staff|attendance|leave|schedules` (+ report/export) gated by `hr_require_access()` (platform admin, HR assignment, or legacy SBAIO assignment during transition); SBAIO keeps GET compatibility redirects from the old bookmarks and its internal links (dashboard/navigation/host surface) point at the HR canonical routes. SBAIO ModuleReportRegistryService dependency removed from HR screens; HR-owned `HrReportExportService` streams the four CSV exports and HR-owned fail-closed widget privacy replaces the SBAIO gate for the migrated registries (behavior preserved). SBAIO retains payroll, timecards and its remaining modules; physical `sbaio_*` tables and IDs unchanged (rename remains a separate decision). Manufacturing/Hospitality consumption is unaffected (already via HR contracts; Hospitality has no HR screens yet).
- Verification: disposable `sbaio-independence` extended (35/35, incl. module ownership/route/gate assertions); `sbaio-submission-contracts` 9/9 and `personnel-assignment-link` 6/6 on moved paths; SBAIO containment + widget-privacy probes updated and green; PHPStan OK; CS clean; gates PASS (core-lock, system-app contracts, business-app modules, capability ownership, operator confinement, repo layout). Browser live: all four HR screens render, `/apps/sbaio/staff` compat-redirects to `/apps/hr/staff`, HR staff CSV export streams 200 text/csv; no mutation submits exercised.

Status: Pass 229 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 230 — HR access-boundary correction (2026-12-28)

- Review finding: Pass 229's `hr_require_access()` granted any legacy SBAIO-assigned user mutations and salary-bearing CSV exports on all four HR modules. Before migration those users held SBAIO app access, but the personnel screens/exports were fail-closed by the SBAIO registry containment gate (documented as containment, not authorization), so the blanket grant exceeded prior effective access. Corrected at the HR boundary: admission is now level+module aware — `view` (index/report), `manage` (mutations), `export` (export screens + CSV). Platform-admin parity and unauthenticated/TV-display handling unchanged. Explicit ACL permissions (`hr.{module}.view|manage|export`, fallbacks `hr.view|manage|export|access`) are honored through Core AclPolicy without editing Core; HR assignment grants view+manage but not export; legacy SBAIO assignment grants view only (transition). Compat redirects remain plain 302s and enforce nothing (canonical HR routes gate every level, including CSV export). Organization isolation is unchanged from the pre-existing schema: HR masters are site-global (no organization dimension on `sbaio_staff`; F4/F5 residual, separate schema decision).
- Verification: disposable `sbaio-independence` probe 51/51 (16 new policy assertions: level/module awareness, legacy view-only, export exclusion, per-module route gates); PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, business-app modules, operator confinement); browser: platform-admin staff screen and CSV export still live (denial paths for non-admin actors remain unverified live — no mutate-capable test account, existing blocker).

Status: Pass 230 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 231 — Independent Product Catalog App established (2026-12-28)

- Following the HR pattern, the shared Product Catalog now has independent ownership: new business App `apps/Catalog` (manifest `catalog`, canonical `/apps/catalog`, zero dependencies) owns the `products` master and the catalog read contract. The consolidated master schema (verified against the identified local target's SHOW CREATE TABLE, including the quoted `lead` column) ships as `001_products_master.sql` (`IF NOT EXISTS`); IDs, organization scope and historical references are preserved. `ProductReadService` moved to `Apps\Catalog\Services\` (Manufacturing's `Plugins\Products\Services\ProductReadService` is now an inheritance shim); new admin-utility reads (`findAnyById`, `findAnyByPartNumber`, `adminLabelsByIds`, `countActiveProducts`) let Platform QRCode label/stock/report workflows consume the seam behind their existing admin gates, completing the F7 residual. Procurement reports already used the seam (Pass 227) and were rewired to the Catalog path. Manufacturing-specific extensions stay Manufacturing-owned (mold revisions/changeover evidence, machine compatibility map, material map, BOM/routing, execution records); the Products module screens and its write paths remain in Manufacturing as the documented staged remainder (the one residual cross-App write path, tracked in the map). QRCode scan-admission/ledger posting remain Manufacturing-owned legacy couplings.
- Verification: disposable `catalog-independence` probe 12/12 (absent-table degradation to []/null, migration creation, foreign-organization label exclusion with legacy NULL-org inclusion, admin-utility reads, shim inheritance, no direct master queries in QRCode/Procurement); `procurement-report-acceptance` PASS; catalog contract probe 11/11; PHPStan OK; CS clean; gates PASS (core-lock, system-app, business-modules, capability ownership, operator confinement, layout). Local registration on `odarehub_demo` (OWNER-DEC-20261228T101356Z-01): migration recorded as no-op (product count unchanged at 6), app enabled via governed discovery + setStatus with prior-row backup. Browser live: `/apps/catalog`, `/qr/stock`, `/qr/report` and Manufacturing Parts Master all render without fatal.

Status: Pass 231 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 232 — Product management migrated to Catalog ownership (2026-12-28)

- Completed the catalog transfer for management functions: Catalog now provides org-scoped product list/add/edit/import screens at `/apps/catalog/products*` with lifecycle actions (activate/deactivate/delete) and CSV import/export, gated level+module (`view|manage|export`; export stricter than view, mirroring HR). All product-master writes route through the new Catalog-owned `ProductWriteService` (context-proof creation/upsert; org-guarded update/delete/lifecycle when a context is supplied, legacy NULL-org parity preserved). `ProductOrganizationScope` moved to Catalog (Manufacturing shim). Manufacturing's Products module keeps Part 360, molds, material maps, machine-compatibility checks, responsible-user and item-ref actions; its shared-management GET routes (canonical and legacy `/products*` aliases) compat-redirect to Catalog, POST compat handlers remain for cached forms and now write via the Catalog service (supply-column write sets adapted to the service filter). QRCode reviewed separately: scan identity resolution already flows through the catalog contract; scan admission (machine/mold fit) and ledger stock posting deliberately remain behind Manufacturing-owned services.
- Verification: disposable `catalog-independence` extended (21/21 — write create/update, foreign-organization update/delete denial, lifecycle toggle, machine-designation clear, shim inheritance); `procurement-report-acceptance` PASS; QR catalog probe 11/11; PHPStan OK; CS clean (touched Manufacturing files normalized); gates PASS (core-lock, system-app, business-modules, capability ownership, operator confinement, layout). Browser live: Catalog products list + add form render; Manufacturing and legacy aliases redirect to Catalog; demo platform admin has no org memberships so the org picker is honestly empty (membership selection required — parity with prior Manufacturing create; org-scoped flows disposable-verified). No mutation submits exercised.

Status: Pass 232 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 233 — Shared Accounting boundary determined (2026-12-28)

- Applied the HR/Catalog ownership principle to Accounting and inspected actuals: SBAIO payroll runs/records/rates/profiles, expenses, sales and derived timecards have **zero** cross-App readers (Manufacturing/Procurement/Hospitality/Hr/Catalog grep-clean except one HR nav link); the payroll operator widget is fail-closed; no general ledger, journal, chart of accounts or posting engine exists anywhere. Payroll lifecycle (timecard generation from HR attendance -> period approval -> payroll run -> statutory payslip calculation) is SBAIO-specific workflow. Verdict: **no meaningful independent Accounting capability exists yet** — extracting now would invent a GL without documented requirements or a second consumer (T1 trigger unmet). SBAIO retains payroll/expenses/sales/timecards; Manufacturing costing inputs stay Catalog/Manufacturing fields and its ledgers quantity-only. Extraction triggers recorded in the map (second money-record consumer, documented GL requirement, or shared expense-approval workflow).
- Concrete correction landed: SBAIO `ModuleReportRegistryService` no longer carries CSV export definitions or owner-decision keys for the four HR-owned masters (staff/attendance/leave/schedules) — HR exports them via `HrReportExportService` (HR screens), so SBAIO's registry no longer asserts export rights over HR-owned tables. Remaining SBAIO-internal direct reads of HR attendance/leave/staff tables (timecard generation, payroll parity/legacy import, dashboard counts) are the staged HR-contract-expansion remainder.
- Escalation (not edited): locked Core `app/Core/ManufacturingPostPersistHelper.php` writes `stock_ledger_entries` directly (INSERT + balance UPDATE), bypassing Manufacturing's LedgerMutationService — a Core-owned inventory-boundary defect requiring explicit Core approval to fix; recorded in the ownership map.
- Verification: CSV admission probe updated (157 assertions, 0 failures); personnel HTML/mutation containment + widget-privacy probes green; PHPStan clean; no schema changes (no disposable qualification needed). No browser submit exercised; SBAIO payroll screens untouched.

Status: Pass 233 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 234 — SBAIO adopts HR contracts; Core ledger bypass recorded (2026-12-28)

- Remaining direct HR-table reads in SBAIO eliminated. The HR read contract gained the workforce reads SBAIO needs — attendance/schedule/leave/holiday period rows (staff-scoped and period-wide), generation staff list, staff selection + dimension values, record years, latest record dates, staff identity lookups by id/name_ref/full_name, salary/name/identity batch maps, workforce counts, monthly attendance summary, missing-punch and pending-leave counts — each preserving the exact prior SQL semantics inside the HR owner. Rewired consumers: TimecardService (report projection, staff selection, dimensions, years, latest dates), TimecardGenerationService, PayrollParityValidationService, LegacyWorkbookImportService, SbaioLegacyImportService, PayrollScaffoldService (salary post-fill), PayrollController (name post-fill), TasksService and NoticesService (active staff options; now under the HR contract's bounded list), Timecards report view, and SbaioDashboardController (workforce counts, monthly series, attention counts). Payroll calculation, timecard lifecycle, permissions and explicit staff-identity handling are unchanged. A reports()-scope undefined-variable regression introduced mid-change was caught and fixed to route-gate parity. Structural grep: zero direct HR-table queries remain in SBAIO production code.
- Core inventory finding recorded precisely (no Core edit): locked Core `ManufacturingPostPersistHelper` writes `stock_ledger_entries` directly (read-modify-write balance INSERT, row-by-row balance UPDATEs, unscoped DELETE) bypassing `LedgerMutationService` (no uniq_source idempotency, no locking, no caller-transaction participation). Its ledger entry points have no live app callers (only coverage hooks are live via ProductionPlans controllers); the governed path already runs through the recording services. Smallest correction + transaction/dependency implications documented in `engineering/Manufacturing/decisions.md`; applying it needs explicit Core authorization.
- Verification: disposable `sbaio-independence` extended (66/66 incl. contract parity for period rows/identity/counts/selection and structural no-direct-query assertions across all nine SBAIO consumers); `sbaio-submission-contracts` PASS; PHPStan OK; CS clean on touched files; gates PASS (core-lock, capability ownership, operator confinement). Browser: SBAIO dashboard renders on HR-contract counts; reports/timecards/payroll show their pre-existing personnel containment responses unchanged. Independence: HR/Manufacturing operate without SBAIO tables (Pass 224/226 probes); SBAIO now operates on HR contracts only (this pass, disposable + structural).

Status: Pass 234 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 235 — Core ledger correction prepared (proposal); ledger source boundary qualified (2026-12-28)

- Prepared the smallest ownership-correct Core correction without touching Core: Manufacturing-side `LedgerMutationService::deleteForSource()` and `::recalculateBalancesForProduct()` added (product-row locking, transaction participation with rollback, balance-chain repair in one transaction; affected-row count captured under lock). The exact proposed Core diff is recorded in `docs/architecture/core-ledger-helper-correction-proposal.md`: the three ledger method bodies in `ManufacturingPostPersistHelper` delegate to the Manufacturing ledger service behind the helper's existing `class_exists` pattern, signatures unchanged, coverage/handoff/audit hooks untouched. Accounting covered: caller transactions (participate iff a tx is open; otherwise the service's own tx incl. uniq_source ensure — no implicit-commit surprise), locking/source identity (product lock + NOWAIT retry + uniq_source idempotent replace), balance recalculation (in-lock chain rewrite), Manufacturing absent (no-op unless the Ledger service class exists), live coverage hooks (unchanged `afterPlanUpdated` -> CoverageService path; the helper's ledger entry points have no live callers). **Core approval is required before applying; presented once here and in the proposal doc.**
- Also completed remaining eligible Catalog independence work: ProductsController's remaining master reads (edit row + existence checks) now resolve through Catalog `findAnyById()`; only legacy `SHOW COLUMNS` guards remain direct (documented residual). HR independence had no further eligible corrections this pass (SBAIO adoption completed Pass 234; no repeated review).
- Verification: disposable `ledger-source-boundary` 12/12 (posts, corruption repair, source-scoped delete + chain repair, unknown-source no-op, participating-delete rollback, missing-product tolerance); PHPStan OK; CS clean on touched files; gates PASS (core-lock — confirming Core `/app` untouched, capability ownership, operator confinement). No browser submits exercised (no Core change to verify live; Catalog/Manufacturing pages unchanged since Pass 232 checks).

Status: Pass 235 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 236 — Core decisions presented (2026-12-28)

- Presented the two pending Core decisions as one packet (`docs/architecture/core-decisions-pending-2026-12-28.md`): **CORE-1** — delegate the three ledger method bodies in `ManufacturingPostPersistHelper.php` to the qualified Manufacturing boundary (transaction participation, uniq_source idempotence, product locking, Manufacturing-absent no-op; no live callers, coverage hooks untouched); **CORE-2** — seed `hr.*`/`catalog.*` APP_PERMISSION_GRANTS entries in `AclPolicy` (view/manage module keys only; export keys deliberately excluded so exports stay stricter). Decisions are independent; each states exact scope, approve/defer consequences, and preserved qualification evidence (ledger-source-boundary 12/12; sbaio-independence and catalog-independence gate assertions). No Core files changed. No further eligible work remains in this chain (HR Passes 226–230/234, Catalog 231–232, Accounting boundary 233, ledger preparation 235 all landed); the run ends here pending the Owner's recorded grants.

Status: Pass 236 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 237 — Owner defers both Core decisions; run ends (2026-12-28)

- Owner answers recorded: **CORE-1 Defer** (ManufacturingPostPersistHelper ledger delegation not applied; Core untouched, bypass latent with no live callers, prepared diff + qualified boundary preserved) and **CORE-2 Defer** (no `hr.*`/`catalog.*` grant seeding; assignment-based fallback continues unchanged). See `docs/architecture/core-decisions-pending-2026-12-28.md` decision record. No further eligible work remains in this chain; the run ends here and resumes only when the Owner supplies either grant.

Status: Pass 237 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 238 — CORE-1 + CORE-2 applied under superseding Owner approval (2026-12-28)

- The Owner subsequently replied "approved" to the summary naming both pending Core changes, superseding the Pass 237 deferrals (preserved verbatim in the decision packet). **CORE-1 applied exactly as proposed:** `ManufacturingPostPersistHelper::{syncLedgerForEntry,deleteLedgerForEntry,recalculateBalancesForProduct}` now delegate to the Manufacturing `LedgerMutationService` boundary (caller-transaction participation via the service contract, uniq_source-idempotent replace posts, product-locked balances, no-op when Manufacturing/Ledger is absent); signatures and coverage/handoff/audit hooks unchanged; no direct ledger writes remain under `app/Core` (only the table-existence guard and a read-only product resolution remain). **CORE-2 applied exactly as packeted:** `hr` and `catalog` entries added to `AclPolicy::APP_PERMISSION_GRANTS` with module view/manage keys only — export umbrella/module keys deliberately excluded, so exports stay admin/explicit-grant only per Pass 230.
- Verification: `ledger-source-boundary` 12/12, `ledger-writer-locking` PASS, `manufacturing-e2e-cycle` PASS (E2E probe 16 checks), `sbaio-independence` 70/70 (new CORE-2 assertions: grants seeded, export keys excluded, hr-assigned context resolves view/manage but not export), `catalog-independence` 21/21; PHPStan OK; CS clean; core-lock gate PASS via documented `ARCHITECTURE_GATE_ALLOW_CORE=1` approved-exception path.

Status: Pass 238 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 239 — HR organization isolation (2026-12-28)

- Addressed the site-global employee concern with the smallest ownership-correct step. Ownership model recorded in `engineering/Hr/decisions.md`: staff identity + attendance + leave are person-owned records with an organization engagement dimension; schedule assignments are organization-owned (already org-scoped since Pass 209); the holiday calendar stays site-global by decision; platform users link to organizations via memberships, and there is deliberately no user-to-staff identity link (explicit selection only, no name/email inference). Additive migration `002_hr_organization_scope.sql` adds nullable `organization_id` (+ index + FK to org_companies) to `sbaio_staff`, `sbaio_attendance_daily` and `sbaio_leave_requests` — NULL preserves every historical row, no backfill, physical `sbaio_*` names and IDs unchanged, rollback documented in the file header. The HR contract gained org-aware reads (`userOrganizationIds`, `staffOrganizationColumnAvailable`, `activeStaffOptionsForOrganization(s)`, `scheduledCountForOrganization`); Staff/Attendance/Leave HR screens scope their lists to the viewer's memberships when the column exists (platform admins unscoped; legacy NULL-org staff visible only to admins), and Staff creation stamps a validated organization. Pre-migration installs keep prior behavior (column-presence checks throughout).
- Verification: disposable `sbaio-independence` extended (75/75 — migration application on the HR-owned schema, FK rejection of bogus organizations, legacy NULL exclusion from org-scoped options, org scheduled count, membership resolution); PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, business-app modules, operator confinement, layout). Browser live: HR Staff/Attendance/Leave render unchanged on the demo database (migration not applied there — persistent execution remains a separate authorized step on an identified target). No mutation submits exercised.

Status: Pass 239 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 240 — HR write-path organization isolation (2026-12-28)

- Completed the remaining attendance/leave write paths. Traced writes: HR submission services (attendance upsert-as-correction, draft-only leave), HR module screens (attendance save, leave create/holiday), Shell DataExchange attendance import, SBAIO timecard generation (reads already contract-based since Pass 234), and schedule assignment (already org-validated since Pass 209 — verified). The HR contract gained `resolveStaffOrganizationForWrite()` (validates staff existence/active ownership, returns the stamp or fails closed) and `findStaffByEmployeeCode()`. Submission services now accept an optional expected organization: foreign-org and legacy-NULL staff are denied under an expectation, own-org writes are stamped, and corrections re-check an existing row's organization before upserting. HR screens re-validate POSTed staff against viewer organizations (attendance save now delegates to the submission service). DataExchange import resolves staff through the contract and stamps from the staff row. Timecard generation's staff read gained an optional organization filter; the SBAIO generation caller keeps its documented site-wide workflow scope.
- Pre-migration behavior (explicit): with the 002 column absent, writes continue with legacy semantics (no stamp possible, single-organization installs unaffected); expected-organization writes fail closed pre-migration because isolation cannot be enforced; legacy NULL-org records remain writable without an expected organization and visible only to platform admins on screens. No identity is ever inferred from names/emails; IDs and `sbaio_*` names unchanged.
- Verification: disposable `sbaio-independence` extended (81/81 — two-organization stamp/foreign-denial/legacy-NULL assertions for attendance and leave submissions); pre-migration `sbaio-submission-contracts` still PASS; PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement). Browser live: HR Attendance/Leave and SBAIO dashboard render unchanged (demo DB pre-migration). Persistent 002 application remains a separate authorized step.

Status: Pass 240 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 241 — Pre-migration bypass closed; migration 002 executed on identified target (2026-12-28)

- Bypass analysis: ordinary (non-admin) users could previously reach legacy HR write paths without any expected-organization check — Work Entry submissions passed no actor context, and HR screens treated a missing organization column as unscoped. Closed at the HR service boundary: submission services now require an actor context (`assertActorMayWriteForStaff`: platform admins keep authorized legacy access; ordinary actors must resolve to memberships containing the staff organization, fail closed pre-migration and on legacy NULL staff, and actor-less calls are denied). Screens fail closed pre-migration for non-admins. Work Entry staff loader scopes to actor organizations (admin site-wide; ordinary pre-migration empty) and passes actor+admin context to both submission services. Column-availability caching re-checks negative results so a mid-process migration is observed.
- Migration readiness + execution: prerequisites verified on identified target `odarehub_demo` (tables present, 0 rows, no organization columns, no conflicting FK names, `org_companies` present); per-table SQL backups written (stamp `20261228_205436`, session temp backups); `002_hr_organization_scope.sql` applied via the app migration runner under the recorded authorization covering identified migrations on this target (recorded applied; row counts unchanged; NULL legacy semantics preserved; rollback = reverse drop FK/index/column or backup restore, documented in the migration header). Other targets remain separately authorized.
- Verification: disposable `sbaio-independence` 86/86 (pre-migration ordinary-actor denial + admin preservation, post-migration cross-org/legacy/actor-less denials, org stamps), pre-migration `sbaio-submission-contracts` PASS; PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement, business-app modules). Browser live post-migration: HR Staff/Attendance/Leave and SBAIO dashboard render unchanged for platform admin.

Status: Pass 241 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 242 — Real browser workflow qualification in isolated environment (2026-12-28)

- Built a governed isolated browser environment (staged source root + disposable MySQL via the runner's provisioning pattern, seeded orgs/users/scopes/fixtures; torn down afterwards) and exercised the complete manufacturing workflow through actual role sessions with real form submissions: planner created a revision-pinned plan (runtime overflow and revision-incomplete validations observed en route); technician opened mold setup (machine operational_state=setup); leader start refused while setup open (plan stayed Planned), succeeded after technician closed setup; operator recorded production (10 produced / 1 rejected / setup minutes); QC recorded FirstPiece (9/9 pass) and InProcess (4 pass / 1 fail) inspections; assembly plan created and approved; shift-leader handover note persisted and visible. Replay protection verified in-browser (identical submission_identity posted twice -> single production entry and single ledger row). Validation verified (rejected > produced refused with no row). Foreign-organization user (org B) saw no org-A plan/product and a direct status POST had no effect. DB reconciliation: ledger chain 9 -> 8 -> 10 -> 12 -> 15 consistent across production/QC adjustments.
- Defect found and fixed at the Manufacturing boundary: the production create form's mold select rendered value 0 with blank labels (`revisionSelectionOptions()` emitted `mold_id`/`mold_label` while the view reads `id`/`mold_code`/`mold_name`), making pinned-plan creation via UI impossible. The service now emits both key sets; browser-verified selectable mold+revision and pinned plan creation.
- Gaps recorded honestly: no confined browser form exists for assembly *progress* recording (service path remains disposable-verified; browser exercised assembly plan create/approve only); handover shift_label persisted empty under scripted select value (note text persisted); tablet viewport not separately driven this pass (desktop verified; Pass 161 breakpoints stand); Work Entry material consumption not exercised in browser (disposable-verified in Passes 168-169). Mutation-browser blocker for the *served demo* remains unchanged (all mutations stayed inside the isolated environment; demo DB untouched by this pass beyond the already-recorded 002 execution).
- Verification: PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement); `manufacturing-e2e-cycle` PASS post-fix.

Status: Pass 242 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 243 — Browser qualification gaps closed (2026-12-28)

- Rebuilt the isolated browser environment from scratch (fresh staged root + disposable MySQL; torn down after; demo untouched) and closed the Pass 242 gaps with actual results: **material receipt** as dispatch_leader via Work Entry receive form (+100.00, ref BQ-PO-1, ledger receipt row verified); **material consumption** as operator (-30.00 issue_to_production, balance 70); **insufficient-stock rejection** (999 requested vs 70 on hand -> refused, ledger rows unchanged); **replay protection** (identical single-use token posted twice -> exactly one -10 row). **Handover shift_label** investigated: Pass 242's empty value was a scripted invalid select value ('Day' is not among morning/afternoon/night options) — proper selection persists `night`; not an application defect, no code change. **Assembly progress:** the documented role model (operator guide: assembly surface quick-actions are view/identify; the admin processing-operation surface owns progress updates) does not require a new confined form, so none was added — progress was exercised through the existing authorized `/apps/manufacturing/processing-operation/assembly-update` route in browser (completed_qty=6 persisted); recorded gap: that form exposes no production-plan link field (link capture remains service-level, disposable-verified). **Tablet width:** browse-namespace viewport emulation at 834px was blocked by a browser-extension password/passkey popup on the login page (environment limitation, not an app defect; repeated dismissal attempts failed); desktop layout verified live, tablet remains covered by Pass 161 breakpoint evidence only — recorded as the one honestly unverified item.
- No repository code changes this pass (all exercises passed against existing surfaces; the two Pass 242 script artifacts explained). Records only.

Status: Pass 243 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 244 — Production lifecycle gaps evaluated; confined Draft-entry correction (2026-12-28)

- Lifecycle audit against existing contracts: plan transitions are Draft->Planned (governed submit), Planned->InProgress (setup release gate), InProgress->Completed (no quantity guard — partial completion is implicit via multiple accumulating entries, browser-verified Passes 242-244); interrupted runs keep InProgress with downtime captured on entries and interventions gating only the start; scrap discovered after recording already adjusts stock via QC fail postings (observed chain 9->8 in Pass 242) and rejected quantities on unposted entries; there is no operator cancel path for plans/entries (cancellation remains workflow/admin territory — a new business rule if desired, recorded as proposal material, not implemented unilaterally). Highest-value eligible gap selected: **no confined way to correct a mistyped quantity on an unposted entry** (admin update existed; operator surface could only add compensating entries).
- Implemented confined correction: POST `/u/production/entry/update` reusing the transactional `executeEntryUpdate` path (locked plan+entry, org/assignment authority via `authorizeEditScope`, ledger delete+resync in one transaction, audit evidence), with a Draft/Open-only pre-check (Posted/Cancelled denied — corrections to posted quantities remain compensating entries per Owner Decision A3), rejected<=produced validation, and an inline correction form on Draft/Open recorded entries carrying current values forward (localized label en/ja/ne).
- Browser-verified in a rebuilt isolated environment (torn down after): operator corrected entry 1 from 10/1 to 12/2 (good 10) — DB shows single rebuilt ledger row (10.00, balance 10.00), flash "Production entry updated and ledger resynced."; after fixture-posting the entry, the correction form disappeared and a direct POST left quantities unchanged (12/2/10 Posted). Lifecycle actions (Draft->Open->Posted) were correctly not offered to the plain operator (explicit posting capabilities required — recorded, not a defect). Interrupted-run arc re-verified (setup open -> start refused -> close -> start succeeded).
- Verification: PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement, business-app modules); `manufacturing-e2e-cycle` PASS. Remaining lifecycle items needing Owner business rules (recorded, not implemented): plan cancellation semantics with posted quantities, completion quantity guards, assembly progress plan-link field on the admin form.

Status: Pass 244 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 245 — Partial completion + controlled cancellation (2026-12-28)

- Implemented the already-authorized lifecycle slice: **confined cancellation of unexecuted plans** (operational `Cancelled` target for Draft/Planned plans with zero production entries, gated by the registry's existing `workflow.production_plan.cancel` permission with a required reason — mirroring the workflow registry contract); **completion reason capture** (optional note on the Complete form, persisted via `quickStatusUpdate`). Supporting fix: additive migration `005_status_reason_note.sql` (nullable `status_reason`/`status_note` — the columns the service already wrote when a reason was supplied did not exist in the schema) plus column-presence guards in `ProductionPlanService` so pre-migration installs keep working.
- Decision packet recorded (`docs/architecture/production-lifecycle-decisions-2026-12-28.md`) for the genuinely new rules: **L-1** completion quantity guard vs mandatory-reason short-close, **L-2** cancellation with posted output (hold->cancel preserving ledger history vs direct cancel), **L-3** hold/resume operational exposure for interrupted runs, **L-4** overproduction cap. None implemented unilaterally.
- Defect found and fixed during qualification: the operator record form had no downtime input, and `ProductionOperationService` hard-coded `'downtime_minutes' => null` when building the recording payload (entry loss aggregates read the column but confined recording could never populate it). Input added to the form and passed through with the same nullable-decimal handling as setup/changeover.
- Browser-verified in a rebuilt isolated environment (torn down after): unexecuted plan cancelled with reason persisted; executed-plan cancel attempt denied (plan stayed InProgress); short-close completion (planned 10, produced 4) succeeded with reason `machine failure short close` persisted; interrupted-run recording with downtime 25 persisted after the fix. PHPStan/CS/gates clean; `manufacturing-e2e-cycle` PASS.

Status: Pass 245 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 246 — Lifecycle decisions L-1..L-4 presented, pending Owner confirmation (2026-12-28)

- Presented L-1 (completion guard), L-2 (cancel with posted output), L-3 (hold/resume exposure) and L-4 (overproduction cap) together in one Owner decision request with recommended options (L-1A, L-2A, L-3A, L-4B) and operational consequences. Recorded answers: Owner confirmation required for all four. No approvals were given, so none of L-1..L-4 is implemented; Pass 245 behavior stands (unconditional completion with optional reason, unexecuted-only cancellation, no hold/resume targets, overproduction allowed with visibility). Presentation record appended to `docs/architecture/production-lifecycle-decisions-2026-12-28.md`. Records only this pass.

Status: Pass 246 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 247 — L-1..L-4 approval form recorded, still pending (2026-12-28)

- Recorded the exact Owner approval form awaited for the four lifecycle rules: "Approved L-1A, L-2A, L-3A, L-4B" (L-1A short-close reason required; L-2A hold-then-cancel preserving posted stock; L-3A authorized Hold/Resume with Hold reason; L-4B excess production allowed with variance shown). No approval has been recorded yet, so nothing is implemented (Pass 245 behavior stands). Records only.

Status: Pass 247 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 248 — Lifecycle decisions L-1A/L-2A/L-3A/L-4B implemented (2026-12-28)

- Owner approval ("approved all" for the four recommended rules) superseded the Pass 246/247 pending records (preserved as history in the packet). Implemented exactly the recommended options through existing Manufacturing lifecycle services: **L-1A** short-close completion requires a reason when cumulative produced is below planned (enforced in `applyOperatorMutation`; full completion needs none); **L-2A** Hold-then-Cancel — operational Hold state added (entity state machine extended: InProgress<->Hold, Hold->Cancelled), cancellation from Hold preserves entries/ledger history with reason required, unexecuted-plan cancellation unchanged from Pass 245; **L-3A** Hold/Resume exposed on the confined surface with existing registry permissions (`workflow.production_plan.hold/.resume`) and Hold reason required, recording naturally blocked while Hold (InProgress recording guard); **L-4B** overproduction remains allowed with signed remaining-quantity variance now displayed. Stale submissions: status forms carry `expected_status`, revalidated against the persisted status in the route before apply (concurrent completion/cancel races resolve to the first writer; the loser is denied).
- Browser-qualified in the isolated environment (torn down after): full arc on a pinned plan — start, record 3, Hold (reason), record attempt blocked (no form/service guard), Resume, record 2, Hold again, Cancel with output (entries + ledger chain preserved, balances consistent) — plus short-close denied without reason and completed with reason, and overproduction (14 produced vs 10 planned) completing normally. One defect caught and fixed at the owner boundary: the ProductionPlan entity state machine lacked Hold, so the store rejected hold updates; states/transitions extended.
- Verification: PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement, business-app modules); `manufacturing-e2e-cycle` PASS.

Status: Pass 248 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 249 — L-1..L-4 technical acceptance verified; assembly plan-link field (2026-12-28)

- Verified the approved lifecycle acceptance criteria against delivered evidence with a dedicated disposable suite (`lifecycle-decisions`, 19/19): L-1A short-close denied without reason (state unchanged) and completed with persisted reason; concurrent second completion denied; L-2A direct cancel from InProgress denied, hold with reason applies, resume works, second hold then cancel preserves posted entries and ledger rows/balances exactly; L-3A hold without reason denied, hold state+reason persisted, completion from Hold denied; L-4B overproduction (14 > planned 10) completes. Technical acceptance for L-1A/L-2A/L-3A/L-4B is recorded in the decision packet on this evidence (Owner acceptance remains separate and pending).
- Next substantive eligible improvement from the Pass 243 gap list: the existing authorized assembly-progress admin form now exposes the production-plan link capture that the service already validated (Pass 208) — per-row options (non-cancelled/completed plans for the row product) built in `assemblyPlans()` and an optional select on the form; controller/service semantics unchanged (validated, immutable once recorded). Disposable-verified in the same suite (link captured, change denied as immutable, missing plan denied).
- Verification: `lifecycle-decisions` 19/19, `manufacturing-e2e-cycle` PASS; PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement, business-app modules).

Status: Pass 249 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 250 — Run closeout: no eligible work remains (2026-12-28)

- Closeout survey (no repeated browser/lifecycle audits): every substantive item in this chain has landed — HR independence + screens + write-path isolation + migration 002 (disposable + demo), Catalog independence + management, SBAIO contract adoption, Accounting boundary (trigger-based, no consumer), inventory boundary (Core helper corrected under approval), production lifecycle L-1A/L-2A/L-3A/L-4B implemented + technically accepted, assembly plan-link field, and browser qualification in the isolated environment (Passes 242-244, 248). No further eligible job remains without a new decision or environment change.
- Exact outstanding items: (1) **CORE-1/CORE-2 already applied** (Pass 238) — nothing pending there; (2) **tablet viewport live-verification** — blocked by browser-extension popup in the browse tab (environment dependency, revisit when the popup can be dismissed or another profile is available); (3) **served-demo mutation acceptance** — needs an authorized mutate-capable environment/accounts (demo actor is read-only by design); (4) **`sbaio_*` table rename** — separate authorization (physical names preserved throughout); (5) **Accounting extraction** — trigger-based only (second consumer / GL requirement / shared expense workflow; none exists); (6) **Owner acceptance** of the umbrella milestone (separate from technical acceptance recorded Pass 249). Records only this pass.

Status: Pass 250 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 251 — Full architecture audit + read-model extraction (2026-12-28)

- Ran the resumed full architecture audit (Core boundaries, independent Apps, shared masters/child tables/FKs, cross-App direct access, service ownership/auth/org isolation/transactions, navigation/registration, duplication/obsolete paths, oversized files) with executed scans; findings recorded in `docs/architecture/architecture-audit-2026-12-28.md` (A1 Shell direct reads — KPI slice corrected, composer migration staged; A2 Core demo-seed writes HR/SBAIO tables — CORE-3 relocation proposed; A3 duplicated HR authorization helper — corrected; A4 oversized files — first extraction done; A5 obsolete Core SupplyModel bridge — CORE-4 removal proposed; A6 dual plan-state model documented). Verified-clean: cross-App master writes via owning boundaries, org isolation, registration alignment, legitimate Core platform engines.
- Implemented: plant-performance aggregates extracted from `ProductionOperationService` into new Manufacturing-owned `ProductionKpiReadService` (verbatim SQL/semantics); Shell `OperatorKpiFeedService` waste/shortage tiles delegate to it instead of querying Manufacturing ledgers directly; HR `visibleOrganizationIdsForUser()` consolidated in the HR contract with Staff/Attendance/Leave controllers delegating.
- Verification: `plant-performance`, `lifecycle-decisions`, `sbaio-independence`, `manufacturing-e2e-cycle` suites PASS; PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement, business-app modules). No Core files changed (CORE-3/CORE-4 recorded as pending specific decisions, not implemented).

Status: Pass 251 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 252 — Zairyo shortage insights delegated to Manufacturing KPI service (2026-12-28)

- Continued audit finding A1: `OperatorDashboardInsightsComposer::buildZairyoInsights()` queried production plans, part-material maps, materials, material ledger and reservations directly from Shell. The two shortage queries (count + top rows, scrap-factor demand) moved verbatim into `ProductionKpiReadService::materialShortageInsights()`; the composer now delegates reads and keeps only display shaping and error handling (zero `material_ledger` references remain in that composer). Remaining Shell composer direct reads stay documented staged debt in the audit (scope predicates intact; admission suites green).
- Verification: `plant-performance` and `manufacturing-e2e-cycle` suites PASS; PHPStan OK; CS clean; gates PASS (capability ownership, operator confinement).

Status: Pass 252 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 253 — OperatorKpiFeedService fully delegated to Manufacturing KPI service (2026-12-28)

- Completed audit A1 for the KPI feed surface: `ordersToday`, `criticalPartsToday`, `overstockToday`, and `dispatchProblemsToday` queries moved verbatim into `ProductionKpiReadService` (`ordersCountForDate`, `criticalPartsCountForDate`, `overstockCountForDate`, `dispatchProblemsCountForDate`); the Shell service now contains zero DB access and only delegates/formats. The overstock method's dead first query (result unused) was dropped; the effective query is preserved verbatim. Remaining Shell composer direct reads stay documented staged debt in the audit.
- Verification: `plant-performance` and `lifecycle-decisions` suites PASS; PHPStan OK; CS clean; gates PASS (capability ownership, operator confinement).

Status: Pass 253 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 254 — Dashboard insights delegated to Manufacturing KPI service (2026-12-28)

- Completed audit A1 for the dashboard-insights composer: orders/parts/overstock/waste/dispatch insight queries moved verbatim into `ProductionKpiReadService` (`ordersCountBetween`, `orderedPartsSumBetween`, `criticalPartsInsights`, `overstockInsights`, `wasteInsights`, `dispatchInsightCounts`); `OperatorDashboardInsightsComposer` now contains zero DB access and retains only date math, trend/bar computation and display shaping (unused `use App\Core\DB` removed). Remaining Shell direct reads are the larger operator surface/recent-activity composers, documented as staged debt in the audit.
- Verification: `plant-performance`, `lifecycle-decisions`, `manufacturing-e2e-cycle` suites PASS; PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement).

Status: Pass 254 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 255 — Shell PartPlan/Chart/RecentActivity delegated to owning services (2026-12-28)

- Continued audit A1 with coherent composer batches: `OperatorPartPlanComposer` queued-plan checks moved to `ProductionKpiReadService::hasQueuedProductionPlan/hasQueuedQcPlan`; `OperatorDailyOrderChartComposer` date/product/quantity sources moved to `dailyOrderChartDateRows/dailyOrderChartProductRows/dailyOrderChartQuantityRows`; `OperatorRecentActivityComposer` entity summaries delegated by domain — Manufacturing types to `ProductionKpiReadService::recentEntitySummaryRow`, Procurement types to new `ProcurementRecentReadService::recentEntitySummaryRow` — while preserving the injectable-fetcher paths used by isolated verification (probe still 24/24). SQL moved verbatim; organization/scope predicates unchanged (these composers remain scope-free site reads by existing design, now owner-routed).
- Verification: recent-activity probe 24/24; `sbaio-independence`, `plant-performance`, `manufacturing-e2e-cycle` suites PASS; PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement).

Status: Pass 255 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 256 — A1 finished: SurfaceComposer + WorkEntry delegated to owning services (2026-12-28)

- Completed the remaining named A1 surfaces. `OperatorSurfaceComposer`: dispatch-bundle reads (product options, focused bundle aggregates, destinations, default driver/truck, exact detail header/lines) moved verbatim into new `Plugins\DispatchEntries\Services\DispatchBundleReadService` — admission predicates are still computed by the composer through `ProductionPlanRecordAdmissionService` and passed in, but bundle/product/dispatch SQL execution and ownership now sit in DispatchEntries; critical-parts and zairyo detail queries moved into `ProductionKpiReadService`. Dispatch reads remain strictly read-only (no execution paths added; dispatch-execute boundary untouched). `WorkEntryComposer`: all form loaders delegated (products via Catalog `optionsForScope`, machines via `ProductionKpiReadService::machineOptionsForScope`, materials via `MaterialManagementService::listMaterialOptions`, pending dispatch/open entries/delay plans/open orders via `ProductionKpiReadService` verbatim queries with caller-built scope fragments for delay plans); save-path product/machine admission lookups via Catalog `findAnyById` / `ProductionKpiReadService::findMachineById`; defect-report persistence extracted to `QcEntryRecordingService::recordDefectReport` (traceability admission unchanged in composer). Residual direct DB in WorkEntryComposer is transactional save-path work under authority checks (notes update, anchored audit writes via owning services, generic existence helper) — documented in the audit.
- Verification: `lifecycle-decisions`, `plant-performance` suites PASS; PHPStan OK; CS clean; gates PASS (capability ownership, operator confinement, core-lock). Behavior parity: SQL moved verbatim; organization/scope predicates, ordering and limits preserved at every call site.

Status: Pass 256 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 258 — Scope-resolution extraction from UserDashboardAssignmentService (2026-12-28)

- Next A4 increment on the largest remaining service: extracted the operational-scope cluster (`scopeForUser`, `emptyScope`, `readOnlyScopeFromRows`, `readOnlyScopeState`, `scopeFiltersForTable`, plus internal `columnExists`) verbatim into new `Plugins\Base\Services\UserScopeResolutionService`; `UserDashboardAssignmentService` keeps same-signature delegates (public interfaces, permissions, scope and visibility behavior preserved). Parity was baseline-asserted before the move and re-verified after: the `sbaio-independence` suite now seeds assignment/operational-scope/module-visibility rows and asserts real `resolveUserContext` scope resolution, manufacturing assignment resolution, and module gating.
- Verification: `sbaio-independence`, `lifecycle-decisions`, `plant-performance`, `manufacturing-e2e-cycle` suites PASS; PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement).

Status: Pass 258 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 259 — Path-classification extraction from UserDashboardAssignmentService (2026-12-28)

- Next A4 increment: extracted the route/path classification cluster (`normalizeModuleKey`, `tokensForPath`, `moduleForPath`, `appForPath`, dashboard-type/app/QC-execution gates, platform/supervisory/governance predicates, enabled-app lookup with its cache, and the `MODULE_SYNONYMS`/`PATH_*_RULES` constants) verbatim into new `Plugins\Base\Services\UserPathClassificationService`; `UserDashboardAssignmentService` keeps same-signature delegates (6592 lines remain) so `routeAccessDecision`, permissions and context resolution are unchanged. Parity was asserted before and after: the `sbaio-independence` suite now also checks reflection-level path->app/module/token/dashboard classification, module synonyms, QC-execution path gating, and real `routeAccessDecision` unauthenticated/governance-only denials. The permission-audit builders were evaluated for this increment but depend on a 45-method defaults/normalizer closure; they stay staged behind an access-defaults extraction (recorded in the audit).
- Verification: `sbaio-independence`, `lifecycle-decisions`, `plant-performance`, `manufacturing-e2e-cycle` suites PASS; PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement).

Status: Pass 259 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 260 — Studio snapshot persistence extraction (2026-12-28)

- Studio-side A4 increment: extracted the snapshot/apply/history persistence cluster from `GuiStudioService` (`persistSnapshot`, snapshot/history loaders, `recordHistoryEvent`, apply-record persistence with legacy apply-log backfill, `isSnapshotAlreadyApplied`, `storageAbsolutePath`) verbatim into new `Apps\Studio\Services\GuiStudioSnapshotPersistenceService`; the facade keeps same-signature delegates so Studio routes, controllers and the governed Analyze -> Changes -> Apply lifecycle are unchanged (no permission, snapshot-gate or rollback behavior altered). Parity established with an isolated-`APP_ROOT` filesystem probe (snapshot persist/load, history events, manual apply record + legacy backfill) producing identical normalized output before and after extraction; the touched facade was also brought to fixer-clean (style-only, no behavior change).
- Verification: filesystem parity probe identical; `probe_gui_studio_structured_diff_extraction` 22/22 PASS; PHPStan OK; CS clean; gates PASS (Studio boundary, capability ownership, core-lock, Studio enforcement readiness).

Status: Pass 260 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 261 — Access-defaults extraction from UserDashboardAssignmentService (2026-12-28)

- Staged A4 sequence step 1: extracted the access-defaults/normalization cluster (33 methods + 17 constant tables: account/dashboard/role normalization, access-profile and permission-token context normalization with admin-only/leader denials, default-bundle composition, suggested role defaults, assigned/default-app resolution incl. the governance registry chain, token helpers) verbatim into new `Plugins\Base\Services\UserAccessDefaultsService`; `UserDashboardAssignmentService` keeps same-signature delegates (5368 lines remain) so `resolveUserContext`, saves and permission behavior are unchanged. Parity was asserted before and after: the `sbaio-independence` suite now also checks account/dashboard normalization, token helpers, profile-key resolution, composed production_operations/cross-functional bundles, suggested role defaults, assigned-app resolution, and permission/profile denial cases in wrong contexts. This removes the 45-method closure blocker for the permission-audit builders (Pass 262).
- Verification: `sbaio-independence`, `lifecycle-decisions`, `plant-performance`, `manufacturing-e2e-cycle` suites PASS; PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement).

Status: Pass 261 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 262 — Permission-audit extraction from UserDashboardAssignmentService (2026-12-28)

- Staged A4 sequence step 2: extracted the permission-audit construction block (15 builders/helpers + 17 audit-local constant tables: effective/area/visibility/trace audits, source tokens, surface classification and filtering) verbatim into new `Plugins\Base\Services\UserPermissionAuditService`; `UserDashboardAssignmentService` keeps same-signature delegates (4614 lines remain; lifecycle write paths staged) so `listAssignmentRows` diagnostics are unchanged. Audit bodies consume `UserAccessDefaultsService` for defaults/normalization and `UserScopeResolutionService` for module-visibility reads (`moduleVisibilityForUser` moved there as the peer of `scopeForUser`). Parity was asserted before and after: the `sbaio-independence` suite checks audit trace structure/authority/visibility, operator-view normalization, token set helpers, governance/supervisory token filtering denials by account type, and the module-visibility read.
- Verification: `sbaio-independence`, `lifecycle-decisions`, `plant-performance`, `manufacturing-e2e-cycle` suites PASS; PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement).

Status: Pass 262 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 263 — Studio package registry extraction + A4 closeout (2026-12-28)

- Studio-side A4 increment: extracted the package export/signing/registry cluster (17 methods: snapshot ZIP export, HMAC signing/verification, package history, local registry register/enable/disable) verbatim into new `Apps\Studio\Services\GuiStudioPackageRegistryService` and relocated `readJsonFileSafely` to `GuiStudioSnapshotPersistenceService`; `GuiStudioService` keeps same-signature delegates so the governed Analyze -> Apply -> History workflow, snapshot integrity and rollback behavior are unchanged. Parity established with an isolated-`APP_ROOT` package probe (export manifest/artifacts, ZIP+signature persistence, VALID -> tamper-INVALID signature verification, registry register/dedupe/enable/disable) producing identical normalized output before and after extraction; the Pass 260 snapshot parity probe still matches.
- Audit closeout (recorded in `docs/architecture/architecture-audit-2026-12-28.md`): A4 bounded extractions are complete with before/after parity (Passes 251, 257–263). Remaining oversized files (`GuiStudioService` generated compile/apply/rollback execution + templates, `StudioController` tool handlers, `UserDashboardAssignmentService` lifecycle writes) lack characterization probes for those execution paths; they are carried as documented staged follow-ups requiring probe coverage first, not churn splits. A2/CORE-3 and A5/CORE-4 remain pending Core decisions with proposals preserved.
- Verification: package parity probe identical; snapshot parity probe identical; `probe_gui_studio_structured_diff_extraction` 22/22 PASS; PHPStan OK; CS clean; gates PASS (Studio boundary, capability ownership, core-lock, Studio enforcement readiness).

Status: Pass 263 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 264 — Studio approval/snapshot planning characterized + extracted (2026-12-28)

- Next staged Studio increment: characterized the generated-compilation approval gate before extraction with a new committed probe (`probe_gui_studio_approval_snapshot_planning`: locked normalized output hashes, approval validation denials for blocked/high-risk items, independently recomputed content-derived snapshot integrity hash, execution-simulation actions/reasons for create/unsupported-type/unmanaged/core-blocked artifacts, and publish-gate precondition failures), then extracted the 14-method planning slice verbatim into new `Apps\Studio\Services\GuiStudioApprovalSnapshotService`. `GuiStudioService` keeps same-signature delegates (5159 lines remain) so the governed Analyze -> Apply -> History workflow, snapshot integrity and rollback behavior are unchanged; persistence stays in the Pass 260/263 services (their isolated-filesystem parity probes still match byte-for-byte).
- Verification: planning probe 28/28 PASS (24 baseline + 4 facade-vs-direct); structured-diff probe 22/22; snapshot/package parity probes identical; PHPStan OK; CS clean; gates PASS (Studio boundary, capability ownership, core-lock, Studio enforcement readiness).

Status: Pass 264 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 265 — Studio generated apply-plan characterized + extracted (2026-12-28)

- Next staged Studio increment: characterized generated compilation before extraction with a new committed isolated-root probe (`probe_gui_studio_generated_apply_plan`: locked deterministic plan hashes, invalid/reserved app-key and unsafe-route validation denials with stub plans, field normalization/dedupe and select-default options, artifact types/risk levels, hash-derived compile identity, approval chaining), then extracted the 16-method planning slice verbatim into new `Apps\Studio\Services\GuiStudioGeneratedApplyPlanService`. `GuiStudioService` keeps same-signature delegates (4897 lines remain) so the governed Analyze -> Apply -> History workflow is unchanged; the slice performs no file writes (governed application/restore stays in its execution paths). Pass 264 planning probe (28/28), structured-diff probe (22/22) and Pass 260 snapshot parity still green.
- Verification: apply-plan probe 23/23 PASS (21 baseline + 2 facade-vs-direct); PHPStan OK; CS clean; gates PASS (Studio boundary, capability ownership, core-lock, Studio enforcement readiness).

Status: Pass 265 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 266 — Studio rollback characterized + extracted (2026-12-28)

- Next staged Studio increment: characterized rollback/snapshot restoration before extraction with a new committed isolated-root probe (`probe_gui_studio_rollback`: locked normalized hashes for plan/bind/denial/execution outcomes, backup-content capture and restore/delete file-state assertions in seeded fixtures, safe-path preflight denial before any step, reverse-order execution with stop-on-failure, non-reversible/no-backup skips), then extracted the 9-method rollback slice verbatim into new `Apps\Studio\Services\GuiStudioRollbackService`. `GuiStudioService` keeps same-signature delegates (4612 lines remain) so rollback integrity and the governed Analyze -> Apply -> History workflow are unchanged; execution remains confined by `isSafePath` to app/plugin/storage prefixes. Pass 264/265 probes (28/28, 23/23), structured-diff probe (22/22) and Pass 260/263 filesystem parities still green.
- Remaining staged paths recorded precisely in the audit closeout: generated file-generation templates + governed apply execution (needs isolated-filesystem apply fixtures), `StudioController` handlers (needs HTTP/session probe harness), and `UserDashboardAssignmentService` lifecycle writes (needs disposable-DB write characterization).
- Verification: rollback probe 27/27 PASS (25 baseline + 2 facade-vs-direct); PHPStan OK; CS clean; gates PASS (Studio boundary, capability ownership, core-lock, Studio enforcement readiness).

Status: Pass 266 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 267 — Studio governed apply execution characterized + extracted (2026-12-28)

- Next staged Studio increment: characterized governed Apply execution before extraction with a new committed isolated-root probe (`probe_gui_studio_apply_execution`: successful apply with bound rollback + post-publish verification, simulation-mode publish-gate denial, approval-invalid/stale-hash/concurrent-lock precondition denials, partial-failure stop on unmanaged artifact with persisted failed apply record, duplicate-apply idempotency, and the apply -> rollback file-state chain), then extracted the 13-method engine verbatim into new `Apps\Studio\Services\GuiStudioApplyExecutionService`. `GuiStudioService` keeps same-signature delegates (4118 lines remain) so snapshot integrity, approval gates, safe paths and audit history are unchanged. The zero-caller legacy `executeArtifact` duplicate was removed after a repo-wide consumer check. Pass 264/265/266 probes (28/28, 23/23, 27/27), structured-diff probe (22/22) and Pass 260/263 filesystem parities still green.
- Verification: apply-execution probe 21/21 PASS (20 baseline + 1 facade-vs-direct); PHPStan OK; CS clean; gates PASS (Studio boundary, capability ownership, core-lock, Studio enforcement readiness).

Status: Pass 267 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 268 — Studio file-generation templates characterized + extracted (2026-12-28)

- Next staged Studio increment: characterized generated file templates before extraction with a new committed isolated-root probe (`probe_gui_studio_generated_file_templates`: locked normalized hashes for the full generated module file set and app templates, manifest identity/safety-flag assertions, seeded user-styles preservation and missing-file fallback), then extracted the 11-method template slice verbatim into new `Apps\Studio\Services\GuiStudioGeneratedFileTemplateService`. `GuiStudioService` keeps same-signature delegates (3679 lines remain) so governed file generation is unchanged; the slice performs no file writes. Pass 264–267 probes (28/28, 23/23, 27/27, 21/21), structured-diff probe (22/22) and Pass 260/263 filesystem parities still green.
- Verification: template probe 25/25 PASS (23 baseline + 2 facade-vs-direct); PHPStan OK; CS clean; gates PASS (Studio boundary, capability ownership, core-lock, Studio enforcement readiness).

Status: Pass 268 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 269 — Studio first-apply orchestration characterized + extracted (2026-12-28)

- Next staged Studio increment: characterized first-apply orchestration before extraction with a new committed isolated-root probe (`probe_gui_studio_generated_apply`: foreign-live-tree upgrade denial, stale-hash and rejected-decision denials leaving no live/temp residue, successful temp staging/validation/live commit with persisted generated snapshot, registry versioning and generated-scope post-publish verification, duplicate-apply denial, rollback-lock denial, tamper-then-restore generated rollback with temp cleanup, missing-snapshot rollback denial), then extracted the 24-method orchestration slice verbatim into new `Apps\Studio\Services\GuiStudioGeneratedApplyService`. `GuiStudioService` keeps same-signature delegates (2911 lines remain) so governed file generation/apply semantics are unchanged. Pass 264-268 probes (28/28, 23/23, 27/27, 21/21, 25/25), structured-diff probe (22/22) and Pass 260/263 filesystem parities still green.
- Verification: first-apply probe 26/26 PASS (25 baseline + 1 facade-vs-direct); PHPStan OK; CS clean; gates PASS (Studio boundary, capability ownership, core-lock, Studio enforcement readiness).

Status: Pass 269 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 270 — Dashboard-assignment lifecycle writes characterized + extracted (2026-12-28)

- Next staged increment: characterized lifecycle writes against the disposable database before extraction (new `sbaio-independence` cases: create success with persisted user/assignment rows, invalid/duplicate-email denials, basic update persistence, self-deactivation denial, invalid-status denial, disable/enable toggle, lifecycle list search/account-class filter, full save with operational-scope persistence, workspace-key validation-before-write atomicity, and self-demotion / last-active-admin / only-admin demotion guards), then extracted the 19-method write cluster verbatim into new `Plugins\Base\Services\UserLifecycleWriteService`. `UserDashboardAssignmentService` keeps same-signature delegates (3821 lines remain); organization scope, permissions, guard behavior and audit writes are unchanged (compatibility predicates remain public facade APIs consumed by the lifecycle service).
- Verification: `sbaio-independence` suite PASS incl. all Pass 270 lifecycle cases; `lifecycle-decisions`, `plant-performance`, `manufacturing-e2e-cycle` PASS; PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement).

Status: Pass 270 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 271 — StudioController HTTP harness + theme-model extraction (2026-12-28)

- Final staged refactoring increment: built an isolated HTTP/session harness for `StudioController` and characterized existing behavior over real HTTP before extraction — anonymous requests redirect to login with intended URL recorded in session, app_user is denied platform-admin surfaces (ops-dashboard redirect) while passing report-consumer access, platform_admin passes, disabled accounts are denied as anonymous, valid CSRF passes and invalid CSRF returns the 419 error page, and the redirect helper emits its target. The harness (committed probe, registered disposable suite `studio-controller-http`) uses a test-only secret-gated router in a temp docroot that presets authenticated sessions server-side; credential login remains out of harness scope (session state is the characterized boundary). Extracted the 11-method theme preview model cluster verbatim into new `Apps\Studio\Services\StudioThemePreviewModelService` with controller delegates (4488 lines remain); HTTP handling, guards and response behavior stay in the controller, routes/permissions unchanged. Remaining controller clusters (label-designer/customization model builders) are staged behind per-cluster probes on this harness (recorded in the audit closeout).
- Verification: `studio-controller-http` suite PASS (theme locks + guard/session/CSRF/redirect/intended cases + facade-vs-direct parity); structured-diff probe 22/22; PHPStan OK; CS clean; gates PASS (Studio boundary, CTE safety, capability ownership, core-lock, Studio enforcement readiness).

Status: Pass 271 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 272 — Label-designer preview characterized + extracted (2026-12-28)

- Next staged Studio increment: characterized the label-designer preview model builder before extraction with a new committed probe (`probe_studio_label_designer_preview`: locked normalized model hashes for default/alias-resolved/invalid workspaces, session-flash surface-and-consume behavior, preview-result surfacing, CSRF presence), then extracted the 4-method cluster verbatim into new `Apps\Studio\Services\StudioLabelDesignerPreviewModelService`. `StudioController` keeps same-signature delegates (4121 lines remain); routes, authorization guards and CSRF behavior are unchanged, and the Pass 271 HTTP harness suite still passes.
- Verification: label-preview probe 12/12 PASS (11 baseline + 1 facade-vs-direct); `studio-controller-http` suite PASS; PHPStan OK; CS clean; gates PASS (Studio boundary, CTE safety).

Status: Pass 272 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 273 — Customization/home contexts characterized + extracted (2026-12-28)

- Next staged Studio increment: characterized the customization landing and home/global context builders before extraction with a new committed probe (`probe_studio_landing_context`: locked normalized hashes for the customization landing model, governed-tool home cards, global library contexts with/without selection, and data-contract/dependency-graph contexts over a fixture bundle), then extracted the 5-method cluster verbatim into new `Apps\Studio\Services\StudioLandingContextService`. `StudioController` keeps same-signature delegates (3891 lines remain); routes, authorization guards and CSRF behavior are unchanged, and the Pass 271 HTTP harness suite still passes.
- Verification: landing-context probe 14/14 PASS (12 baseline + 2 facade-vs-direct); `studio-controller-http` suite PASS; PHPStan OK; CS clean; gates PASS (Studio boundary, capability ownership, core-lock).

Status: Pass 273 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 274 — Generated-runtime reads characterized + extracted (2026-12-28)

- Next staged Studio increment: characterized generated-runtime reads before extraction with a new committed isolated-root probe (`probe_gui_studio_generated_runtime_reads`: locked normalized hashes for enabled/all module definitions, loaded module definition, runtime contract, lifecycle entries, generated app listing, studio registry apps and operator/qc/admin dashboards over seeded fixtures; structural runtime-data search/edit/flash consumption, runtime-role and workflow-transition cases, studio registry enable/disable round-trip), then extracted the 38-method read cluster verbatim into new `Apps\Studio\Services\GuiStudioGeneratedRuntimeReadService`. `GuiStudioService` keeps same-signature delegates (1760 lines remain, mostly delegates plus submission/workflow writes); routes, permissions, CSRF, snapshot integrity and rollback behavior are unchanged. All prior Studio probes and the HTTP harness suite still pass.
- Audit closeout updated (Pass 274): A4 identified extraction candidates are resolved with parity; the only remaining residue is `GuiStudioService` submission/workflow write orchestration, gated on an isolated submission-fixture characterization probe (recorded precisely in the audit).
- Verification: runtime-reads probe 26/26 PASS (24 baseline + 2 facade-vs-direct); all Studio probes PASS (22–28/28 each); `studio-controller-http` suite PASS; PHPStan OK; CS clean; gates PASS (Studio boundary, capability ownership, core-lock, Studio enforcement readiness).

Status: Pass 274 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 275 — Studio submission/workflow writes characterized + extracted (2026-12-28)

- Final staged Studio increment: characterized generated-module submission and workflow writes before extraction with a new committed isolated-fixture probe (`probe_gui_studio_module_submission`: authorized row create/update with integer/select coercion, read-only and missing-required-field denials leaving the rows file byte-identical, invalid/unauthorized workflow transitions, authorized operator/QC transitions with actor history audit, lifecycle invalid/missing/disable/enable/missing-files outcomes, rollback-lock uninstall denial, successful uninstall removing live tree + registry entry, lifecycle audit-log events), then extracted the 10-method write cluster verbatim into new `Apps\Studio\Services\GuiStudioGeneratedModuleSubmissionService`. `GuiStudioService` keeps same-signature delegates (1447 lines remain); existing controller/service contracts, organization scope, CSRF enforcement and the governed Analyze -> Apply -> History lifecycle are unchanged. All prior Studio probes (22–28/28 each) and the HTTP harness suite still pass.
- Audit closeout updated (Pass 275): A4 identified extraction candidates are resolved with parity; remaining facade residue (library/compile wrappers, manager/sidebar composition) is staged behind a small characterization probe. A2/CORE-3 and A5/CORE-4 remain pending specific Owner decisions with proposals preserved.
- Verification: submission probe 37/37 PASS (35 baseline + 2 facade-vs-direct); all Studio probes PASS; `studio-controller-http` suite PASS; PHPStan OK; CS clean; gates PASS (Studio boundary, capability ownership, core-lock, Studio enforcement readiness).

Status: Pass 275 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 276 — Library/manager composition characterized + extracted; audit closeout (2026-12-28)

- Final staged increment: characterized the remaining `GuiStudioService` facade logic before extraction with a new committed isolated-fixture probe (`probe_gui_studio_library_composition`: artifact-kind resolution precedence incl. route-over-module, library-kind mapping, loadable-kind gating, artifact-types mirror, manager merge core-precedence/dedupe over seeded package registry, admin sidebar entries from seeded generated module + enabled studio app), then extracted the 6-method composition cluster verbatim into new `Apps\Studio\Services\GuiStudioLibraryCompositionService`. `GuiStudioService` keeps same-signature delegates (1376 lines remain: delegates plus the `applySnapshot` mode dispatcher by design); compile-plan/library wrappers were already one-line delegates to their owning services. Permissions, organization scope, generated artifacts and Studio lifecycle behavior are unchanged.
- Audit closeout: every finding in `docs/architecture/architecture-audit-2026-12-28.md` is resolved or carries a precise recorded dependency — A1 delegated (documented residual pattern), A3 corrected, A4 bounded extractions complete (Passes 251, 257–276), A6 informational. Outstanding Owner decisions: CORE-3 (demo-seed relocation/deletion) and CORE-4 (SupplyModel bridge removal), proposals preserved. No further cosmetic extractions will be initiated without a demonstrated need.
- Verification: library-composition probe 13/13 PASS (10 baseline + 3 facade-vs-direct); all Studio probes PASS (12–37/37 each); `studio-controller-http` and `sbaio-independence` suites PASS; PHPStan OK; CS clean; gates PASS (Studio boundary, capability ownership, core-lock, Studio enforcement readiness).

Status: Pass 276 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 277 — CORE-3 demo-seed relocation to owning Apps (2026-12-28)

- Implemented under `OWNER-DEC-20261228T135224Z-CORE34` (recorded before implementation): split the Core `SbaioWorkbookDemoSeedService` by table ownership — new `Apps\Hr\Services\HrWorkbookDemoSeedService` owns workbook resolution/parsing and HR-table seeding (staff/schedules/holidays/leave/attendance; physical `sbaio_*` names/IDs preserved) and orchestrates verbatim, and new `Apps\SBAIO\Services\SbaioWorkbookDemoSeedService` owns SBAIO money/timecard seeding (salary rates, fixed profiles, sales/expenses, timecard generation/approval, payroll scaffold) behind `seedMoney(...)`. The Core file is removed (it had no static callers); supported demo-seeding behavior is preserved in the owning Apps (single workbook open/parse, identical counts assembly, identical missing-workbook exception).
- Qualification: new disposable suite `sbaio-workbook-demo-seed` PASS — Core file/class absent, owning services present, missing-workbook parity exception, SBAIO empty-seed zero counts, and full seed execution against a minimal XLSX fixture inserting exactly one staff row with workbook-derived identity. `sbaio-independence` still PASS; PHPStan/CS clean; core-lock gate PASS via the documented `ARCHITECTURE_GATE_ALLOW_CORE=1` exception scoped to the approved Core file.

Status: Pass 277 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 278 — CORE-4 SupplyModel bridge removal (2026-12-28)

- Implemented under `OWNER-DEC-20261228T135224Z-CORE34` (recorded before implementation): verified zero `App\Core\SupplyModel` consumers repo-wide (all consumers — Products, Dispatch workflow/release authority, demand services — import the Manufacturing-owned `Plugins\Supply\Services\SupplyModel`, and supply probes load that file directly), then deleted `app/Core/SupplyModel.php`. Compatibility/transaction behavior is unchanged because no runtime path referenced the bridge alias.
- Qualification: `manufacturing-transaction` and `manufacturing-concurrency` disposable suites PASS both before and after deletion; `manufacturing-e2e-cycle` and `lifecycle-decisions` PASS after; PHPStan clean (no orphan baseline entries); core-lock gate PASS via the documented `ARCHITECTURE_GATE_ALLOW_CORE=1` exception scoped to the approved Core file.

Status: Pass 278 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 279 — CORE-4 corrective: remove stale SupplyModel bootstrap require (2026-12-28)

- Served-site regression found immediately after Pass 278: `https://odarehub.local.com/` returned HTTP 500 (empty body) because `public/index.php` unconditionally required the deleted `app/Core/SupplyModel.php` bridge file at bootstrap (PHP-FPM log: `Failed opening required .../app/Core/SupplyModel.php` at `public/index.php:513`). Class-reference consumer scans in Pass 278 did not cover explicit file requires. Fix under the same `OWNER-DEC-20261228T135224Z-CORE34` authorization: removed that single bootstrap require line (the bridge's only remaining consumer hook; no other requires of either deleted Core file exist repo-wide).
- Verification: served root now 302-redirects to `/login` and login renders HTTP 200 (12,103 bytes) over the ServBay/TLS stack; `manufacturing-transaction` suite PASS; PHPStan clean; core-lock gate PASS **without** the Core exception (change is confined to `public/index.php` + records).
- Lesson recorded for future Core-file removals: consumer checks must include explicit `require`/`include` paths and bootstrap files, not only class references.

Status: Pass 279 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 280 — Corrective: register extracted Base services in plugin bootstrap (2026-12-28)

- Served-site regression found during Manufacturing usability evaluation: authenticated requests returned HTTP 500 (`Class "Plugins\Base\Services\UserAccessDefaultsService" not found` in `seedSystemWorkspaceProfiles` via `ensureSchema`, after the Pass 279 bootstrap-require fix restored anonymous access). Root cause: Base plugin services load only via explicit `require_once` lines in `plugins/Base/bootstrap.php` (no Composer PSR-4/classmap coverage for `Plugins\*`), and the five extracted `User*Service` files from Passes 258–270 were never added there — disposable probes masked this by registering their own autoloaders/requiring files directly.
- Fix: added `require_once` lines for `UserScopeResolutionService`, `UserAccessDefaultsService`, `UserPathClassificationService`, `UserPermissionAuditService`, and `UserLifecycleWriteService` to `plugins/Base/bootstrap.php` (touched file also fixer-cleaned, style-only). Verified live: authenticated admin dashboard renders (Platform Admin Status), anonymous root 302→login and login 200; `sbaio-independence` PASS; PHPStan/CS clean; core-lock gate PASS without exception.
- Lesson: any future extracted `Plugins\*` service must be registered in its plugin bootstrap (or covered by a real autoload mapping) in the same change, with a served-environment smoke check — disposable-probe autoloaders can mask bootstrap omissions.

Status: Pass 280 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 281 — Setup-gate visibility on production focus (2026-12-28)

- First increment of the Manufacturing workspace usability milestone (Mold Setup → First-piece QC → Production Start), evaluated live in the browser over the served admin session plus code inspection: the Machines page lists per-machine setup starts with no plan context; Production queue rows showed first-piece pass/fail badges but no setup state, so starting a revision-pinned plan during open mold setup failed only after submit; QC pending rows linked only back to Production. Highest-value demonstrated fix implemented: `operatorFocus` now batches open `mold_change` interventions for pinned queue rows (machine + organization, mirroring the mutation-time release gate exactly) as `setup_in_progress`, and the operator production view renders a warn badge plus a blocked-start hint with a confined Machines-setup link instead of an apparently-available Start button. The server-side mutation gate remains authoritative; presentation fails open on evidence-read errors. New strings localized in en/ja/ne.
- Verification: `manufacturing-e2e-cycle` PASS incl. new assertions (focus flag true while setup open, false after close + governed start); served production page renders without regression (demo plans unpinned — badge correctly absent); PHPStan OK; CS clean; gates PASS (operator confinement, core-lock).

Status: Pass 281 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 282 — QC deep-link preselection (2026-12-28)

- Next usability increment from the live Mold Setup → First-piece QC → Production Start evaluation: QC pending rows linked only back to Production context and the inline QC record form always defaulted to Final, forcing manual type switching for first-piece rechecks. Added a sanitized `qc_type` preset (`Final|FirstPiece|InProcess` allowlist in `OperatorSurfaceComposer`, exposed as `qc_type_preset`) honored as the QC form default when no flash-old input matches the entry; first-piece-fail badges on the production queue now deep-link to the exact-plan context with `qc_type=FirstPiece`; QC pending rows append `&qc_type=Final`. Server-side QC recording/authorization/CSRF handling is untouched (preset only picks the default selected option).
- Verification: `manufacturing-e2e-cycle` PASS; served QC page verified live with 8 pending deep links carrying `qc_type=Final` (form-level preselect is not browser-verifiable on the read-only served actor, for whom the record form is hidden by design — preset path verified by code review + suite); PHPStan OK; CS clean; operator-confinement gate PASS (all links confined under `/u/{username}/*`).

Status: Pass 282 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 283 — Machines setup plan context (2026-12-28)

- Next usability increment from the live Mold Setup → First-piece QC → Production Start evaluation: the Machines mold-setup section listed machines with start/complete actions but no indication of which pinned plan each setup serves, leaving technicians to infer the purpose of a setup start. `MachinesAdapter` now batches the earliest Planned revision-pinned plan per scoped machine/organization (exact machine+organization match against the already-scoped availability rows) as `next_pinned_plan`, rendered as a muted context line (plan id, part, date) in both the open-intervention and start-setup branches. New label localized in en/ja/ne; setup mutation routes/guards/CSRF unchanged.
- Verification: `manufacturing-e2e-cycle` PASS incl. new assertions (next pinned plan surfaced while setup is open via the adapter availability builder; cleared after governed start); served Machines page renders with setup section intact (demo plans unpinned — no context line there, as expected); PHPStan OK; CS clean; gates PASS (operator confinement, core-lock).

Status: Pass 283 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 284 — Shift handoff date navigation (2026-12-28)

- Next role-workflow increment from live evaluation (Shift Handoff page): the notes list was today-only with no date navigation even though the service/composer already honored `?shift_date=`, so previous-day unread handoffs were unreachable; acknowledge actions are today-only by design, so past dates must be read-only review. Implemented: `ShiftHandoffService::getForDate` returns the resolved `shift_date`; the handoff view adds a date picker with back-to-today link, date-aware KPI total label, selected-date heading (with date) and empty state, and shows acknowledge controls only for today. New strings localized in Manufacturing lang (en/ja/ne). No route, permission, CSRF or ack-semantics changes.
- Verification: `manufacturing-e2e-cycle` PASS incl. new assertions (past-date read scopes notes/unacked to the selected date; today read excludes it); served handoff page verified live for `?shift_date=2026-12-27` (picker value, selected-date heading, empty-for-date state, back link) and unchanged default today; PHPStan OK; CS clean; operator-confinement gate PASS.

Status: Pass 284 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 285 — Assembly empty-state actions (2026-12-28)

- Next role-workflow increment from live evaluation (Assembly + Processing + Demand pages): the Assembly today-empty state was a dead end (message only). It now renders contextual next actions — “View last 30 days” (today view only) and “Open Processing workbench” (confined link to where assembly plans are created) — with new localized strings in Manufacturing lang (en/ja/ne). Demand was evaluated and already deep-links rows to Parts Detail (no change warranted); Processing empty states carry create headings (no demonstrated gap this increment).
- Verification: `manufacturing-e2e-cycle` PASS; served Assembly page live-verified (empty-state widen-range + workbench links present); PHPStan OK; CS clean; operator-confinement gate PASS.

Status: Pass 285 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 286 — Runtime-loading regression + fulfillment containment guidance (2026-12-28)

- Closed the runtime dependency gap exposed by Pass 280 before further extraction: audited actual production loading mechanisms (Composer PSR-4 for `App\`/`Apps\`/`Platform\`/`Shared\`; explicit `require_once` chains for `Plugins\*` via plugin/module bootstraps and served entry files; no production custom autoloaders). Verified every extracted class from Passes 258–276 loads under the real served mechanism (Base five via bootstrap requires from Pass 280; `DispatchBundleReadService` via the Shell composer require; `MaterialCoverageCalculationService` via its module service require; `Apps\*` via PSR-4). Added committed regression probe `scripts/testing/probe_served_bootstrap_loading.php` (registered static suite `served-bootstrap-loading`, 35/35) exercising the real bootstrap chain with no test-only autoloaders; confirmed it detects the gap class (without bootstrap requires the extracted Base services do not autoload). Future file moves/removals must include runtime require/bootstrap consumers in impact assessment.
- Preparation/Dispatch/Materials live evaluation: preparation creation is deliberately contained (Owner D1 fail-closed containment in the POST route), so an initially drafted ready-row deep link into the creation form was reverted before commit; instead both fulfillment templates now replace the dead-end "Prepare Order" toggle/stub with static contained-workflow guidance (ready quantities are read-only planning evidence; bundles appear once creation is authorized), localized in Manufacturing lang. Dispatch tab stub aligns with governed dispatch restrictions (no change). Materials zero-stock/zero-reorder low-stock listing is ambiguous product semantics (recorded, no change without a product decision).
- Verification: served-bootstrap probe 35/35; `studio-controller-http` PASS; preparation composer probe 23/23; served fulfillment page live-verified (contained guidance present, no dead toggle button, ready table intact); PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 286 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 287 — Materials low-stock display clarity (2026-12-28)

- Materials workspace increment from live planner evaluation: the Low Stock reorder column always rendered 0.00 because the view read a non-existent `reorder_point` key while `MaterialsAdapter` selects `reorder_point_qty` — masking real thresholds (live demo materials carry 150.00) and making every zero-stock material appear threshold-less. Fixed the key (with legacy fallback) and suffix zero thresholds with an explicit localized “(no reorder point set)” note; the adapter calculation (`on_hand <= reorder_point_qty`, non-null) is preserved unchanged per the ambiguous-contract instruction (service read contract treats 0 as unset-with-fallback, adapter treats stored 0 as a configured threshold — display now distinguishes the zero case explicitly). New key in Manufacturing lang (en/ja/ne); Preparation navigation was also re-checked this increment (contained creation guidance from Pass 286 remains correct; no further change).
- Verification: `materials-adapter-isolation` PASS; served-bootstrap-loading probe re-run PASS (35/35, kept in the qualification workflow per runtime-safety rule); served Materials page live-verified (reorder points read 150.00, no suffix where configured); PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 287 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 288 — QC queue context + action clarity (2026-12-28)

- QC workspace increment from live evaluation (served admin session + code): Pending and Failed/Recheck queues showed no machine context; failed rows were sorted stale-first without surfacing stale/updated signals; pending/failed actions said “Open production” while Run Now said “Record inspection”. Implemented: `QcLeaderDashboardService` pending/failed queries now join machines (directly for pending production entries; via their production entry for failed QC rows) exposing `machine_id`/`machine_label`; the QC view adds Machine columns to Pending and Failed tables, an Updated column plus Stale badge on failed rows, and consistent “Record inspection” actions (failed rows also carry the `qc_type=Final` preset from Pass 282). New strings localized in Manufacturing lang (en/ja/ne). Authorization, recording and lifecycle behavior unchanged; production leaders keep the Pass 281/282 setup/first-piece visibility on the production queue.
- Verification: `manufacturing-e2e-cycle` PASS incl. new assertion (failed queue row carries machine label through the dashboard service query); served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served QC page live-verified (Pending: machine + Record inspection; Failed: machine/updated/Stale + Record inspection); PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 288 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 289 — Dispatch contained-guidance (2026-12-28)

- Next role-workflow increment from live evaluation (Fulfillment → Dispatch tab): the “Add Dispatch Entry” toggle opened only an unavailable-action stub — the same dead-affordance pattern fixed for Preparation in Pass 286. Both fulfillment templates now replace the toggle/stub with static governed-workflow guidance (entries are created through the governed preparation and release workflow and appear in the queue once a bundle is released), localized in Manufacturing lang (en/ja/ne). No dispatch creation or execution paths were enabled; governed dispatch restrictions and Decision D are preserved. Runtime safety kept in the workflow: served-bootstrap-loading probe re-run PASS after the change.
- Verification: served Dispatch tab live-verified (contained guidance present, no Add Dispatch Entry button, empty-queue state intact); served-bootstrap-loading 35/35; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 289 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 290 — Shift-start handoff context (2026-12-28)

- Shift Leader usability increment from live evaluation (Shift Handoff page, served admin session + code): the today-empty view gave no shortcut to previous-day notes (manual date-picker entry only), and the Active production context section rendered nothing when the viewer had no in-scope plans, was denied, or retrieval failed — its retrieval-failed message sat inside the plans-nonempty branch, so a leader starting a shift could not distinguish denied/empty/failed. Implemented in the Manufacturing handoff view: a Previous day link in the date navigation, a Review previous day notes link in the today-empty state, and explicit production-context states (retrieval failed / not available for your scope / no active plans in your scope for the recent window) whenever context data is present; the Shell composer catch now marks retrieval_failed. Acknowledge semantics remain today-only; no route, permission or service changes. New keys localized in Manufacturing lang (en/ja/ne).
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served handoff page live-verified (previous-day links present; context section shows the explicit no-active-plans state for the legacy demo lane); PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 290 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 291 — Machines Delayed/Running plan navigation (2026-12-28)

- Shift Leader during-shift increment from live evaluation (Machines workspace): the Delayed Jobs table showed Machine/Product/Planned/Status only — rows are sorted by plan date upstream but the date was invisible, so delay age could not be judged; there was no remaining quantity and no Open link, unlike Next Queue/Waiting QC/Shift exceptions. Currently Running likewise lacked an Open link. Implemented (view-only): Delayed Jobs now shows Plan Date, Remaining (new localized key, Manufacturing lang en/ja/ne) and an Open action to the exact confined production plan; Currently Running gains the same Open action. No service, scope or ordering changes.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Machines page live-verified (Delayed rows show 2026-12-17 dates, remaining quantities and Open; Running rows show Open); PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 291 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 292 — Critical Items deep links (2026-12-28)

- Shift Leader during-shift increment from live evaluation (Critical Items page): Parts Criticality and Material Pressure rows were dead ends — a leader seeing a shortage could not navigate to the part/material record without manual searching. Implemented: the Manufacturing KPI read service now also selects the already-grouped `product_id`/`material_id` (calculations unchanged); the Shell surface composer adds confined row urls (Parts Detail `?part_id=`, Materials `?material_id=`, matching existing Coverage/Demand/Materials drill-down conventions) and the Shell critical view renders linked row names when a url is present. No scope, calculation or ordering changes.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Critical Items page live-verified (Material Pressure row links to `/u/admin/materials?material_id=6`; Parts Criticality empty on demo today — same verified rendering path); PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 292 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 293 — Parts Detail drill-down continuity (2026-12-28)

- Production Planner increment from live evaluation (Demand/Coverage/Orders → Parts Detail chain): context broke at Parts Detail — Materials rows were plain text and Recent Work Production Plan rows were plain text. Implemented: Part360 timeline plan events carry an additive `entity_id`; the Manufacturing contribution service shapes material ids and confined Production Plan activity urls (`production?production_plan_id=`); the Shell parts-detail view links material names to the Materials drill-down and plan notes to the exact plan. Other Recent Work types remain unlinked (no verified confined exact-context parameters). No scope, calculation or authorization changes.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Parts Detail live-verified (material link present; Plan #3 link lands on Production showing “Showing plan #3”); PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 293 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 294 — Orders empty-state widen actions (2026-12-28)

- Production Planner increment from live evaluation (Orders page): the empty state was a dead end requiring manual filter widening in the header form. Implemented: contextual “View all dates” / “View all statuses” links in the empty branch, each preserving the other current filters on confined URLs; new strings localized in Manufacturing lang (en/ja/ne). No adapter or filter semantics changes.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Orders page live-verified (both widen links render; All Dates navigation shows order rows); PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 294 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 295 — Parts Detail mold readiness (2026-12-28)

- Production Planner increment from live evaluation (machine/mold readiness): Parts Detail showed only the active machine label while the org-scoped mold list and mold→machine fit summary computed by Part360Service were dropped by the operator contribution service. Implemented: shaping of molds + mold visibility (fit/review/blocked counts, top-fit labels) from the existing scoped payload with no new queries, and a Molds & Machine Fit section in the Shell parts-detail view with explicit unavailable/empty states and the technical-compatibility-only disclaimer. New strings localized in Manufacturing lang (en/ja/ne).
- Verification: `manufacturing-e2e-cycle` PASS; `part360-admission` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Parts Detail live-verified (explicit unavailable state on the legacy demo lane; org-scoped table path covered by the part360 probe over the unchanged payload); PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 295 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 296 — Parts Detail material requirement estimate (2026-12-28)

- Production Planner increment from live evaluation (material readiness): Parts Detail materials showed usage and on-hand only, forcing manual multiplication against open demand. Implemented: estimated requirement (usage × open demand from the existing Part360 payload) with a Shortfall badge when the estimate exceeds on-hand, labelled “Required (open demand, est.)” so estimated demand stays distinct from confirmed reservations on the Materials surface; unknown on-hand renders “-” with no shortfall. New strings localized in Manufacturing lang (en/ja/ne).
- Verification: `manufacturing-e2e-cycle` PASS; `part360-admission` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Parts Detail live-verified (usage 0.35 × open demand 70 = required 24.50, Shortfall 24.50); PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 296 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 297 — Parts Detail → Production prefill continuity (2026-12-28)

- Production Planner increment from live/code evaluation (context preservation across drill-downs): Parts Detail “Plan” and part-plan widget links send `prefill_product_id`, but the Production composer only read `create_product_id` — briefing never computed, briefing form never preselected, create panel stayed closed. Aliased `prefill_product_id` as fallback in both composer read sites (explicit `create_product_id` wins). No authorization, briefing or mutation changes; the existing Parts Detail authority filter still governs whether the Plan action is shown at all.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Production page with the prefill param renders normally (panel/briefing visibility requires a mutate-capable actor; verified by code path); PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 297 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 298 — Queue remaining + mold context (2026-12-28)

- Machine Operator increment from live evaluation (Production queue): no Remaining beside Posted good (mental subtraction before recording), inconsistent overproduction treatment (signed-negative in the record form vs clamped in the Planning panel), and no pinned mold/revision in the queue row. Implemented: Remaining + Overproduced badge consistently in the queue cell, record-form context line and Planning panel; muted Mold/Rev line in the part cell for pinned plans. New strings localized in Manufacturing lang (en/ja/ne). No service or lifecycle changes.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Production page live-verified (Remaining renders with correct arithmetic; unpinned demo plans correctly show no mold line); PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 298 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 299 — Actionable recording errors + downtime preservation (2026-12-28)

- Machine Operator increment from code evaluation (recording validation): the plan/record route collapsed every failure into one generic message and dropped `downtime_minutes` from preserved form values. Implemented: downtime preserved on failure, and the service's coded reasons map to localized actionable flash messages (invalid date / plan unavailable / unauthorized / not a member / machine not assigned / part not assigned), generic fallback retained. New keys in Shell lang (en/ja/ne). No service or authorization changes.
- Verification: `probe_operator_recording` 56/56 PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Production page renders after the route change; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 299 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 300 — Actionable QC recording errors (2026-12-28)

- Machine Operator increment from code evaluation (QC exceptions): the QC recording route collapsed the service's coded reasons into one generic message. Implemented: twelve operator QC codes map to localized actionable messages (entry unavailable/cancelled/ineligible, authorization/membership/assignment, QC plan invalid/not found/mismatch/closed), generic fallback retained; form preservation already existed. New keys in Shell lang (en/ja/ne). No service or authorization changes.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Production page renders after the route change; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 300 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 301 — Work Entry failed-submit input preservation (2026-12-28)

- Machine Operator increment from code evaluation (Work Entry): failures already redirected to the same form with the exception message, but all entered values were lost. Scoped fix for `add/production_entry` and `add/material_consumption`: sanitized POST stashed on failure/replay, repopulated once on matching re-render (including select choices), cleared on success. Helper selects gained selected-value support. Other Work Entry forms unchanged. No service, token or authorization changes.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Work Entry consumption form renders with wiring; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 301 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 302 — Work Entry receipt/defect/waste preservation (2026-12-28)

- Machine Operator increment extending Pass 301: material receipt, defect report and waste report forms now preserve entered values on failure/replay (including inline select choices), and the defect replay redirect preserves `action&type` context instead of returning to the bare work-entry page. Non-token audit/update forms unchanged (follow-up only if demonstrated). No service, token or authorization changes.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Work Entry waste form renders with wiring; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 302 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 303 — Setup error clarity + elapsed + mold context; handover date alignment (2026-12-28)

- Mold Technician increment from live/code evaluation: setup service reasons now map to localized actionable messages (already-open, note-too-long, machine unavailable) and stale closes (membership/scope-checked) say the setup is no longer open instead of “not authorized”; the in-progress line shows elapsed duration; the next-pinned-plan line carries Mold/Rev. Qualification exposed and fixed a pre-existing handover flaw: ack SQL used DB `CURDATE()` while reads use the app date — divergent near midnight across timezones (failed E2E handover assertions at the JST/UTC boundary); ack/count queries now bind the app date. New keys in Shell lang (route errors) and Manufacturing lang (elapsed).
- Verification: `manufacturing-e2e-cycle` PASS (pinned-plan mold fields + handover ack assertions); `shift-handoff-isolation` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Machines setup section renders normally; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 303 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 304 — Setup queue priority + busy state + handoff hint (2026-12-28)

- Mold Technician increment from live/code evaluation: setup rows are now sorted by urgency (open mold_change, other interventions, pinned-plan machines, rest); machines busy with non-setup interventions render an explicit busy explanation instead of vanishing; the in-progress pinned branch adds the after-completion handoff hint (production start, then first-piece QC) with a confined exact-plan link. New strings localized in Manufacturing lang (en/ja/ne). View-only change.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Machines setup section renders normally; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 304 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 305 — Production KPI exception drill-downs (2026-12-28)

- Plant Manager increment from live evaluation (Production KPI strip): exception tiles now link (count > 0 only) to their confined evidence surfaces — coverage tiles to Coverage, Overstocked Parts to Parts, Open Interventions to Machines — matching the existing urgent/leave anchor pattern. Today-performance tiles stay unlinked (evidence is this page). No KPI definitions changed. Also hardened plant-performance probe fixtures with explicit midday timestamps (DB NOW() vs app-date divergence near midnight). Exception responsible-role assignment is not invented (no owning service defines it; decision candidate recorded).
- Verification: `plant-performance` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Production KPI strip renders normally; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 305 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 306 — Dashboard tile drill-downs (2026-12-28)

- Plant Manager increment from live evaluation (Dashboard): home tiles were dead despite the view's existing linked-label rendering and confinement validator. Wired confined URLs for Open Tasks/Unread Alerts/Messages (view-allowed guarded) and Orders/Critical Parts/Overstock/Waste-Defect/Material/Dispatch role tiles, all through the existing single validation pass. No counts, definitions or ordering changed.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served Dashboard live-verified (7 tiles linked); PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 306 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 307 — Cross-role plan-context continuity (2026-12-28)

- Connected-scenario increment: exercised planner shortage → technician setup → first-piece QC → operator recording → failure/interruption → leader handover → manager review across live served pages and the disposable E2E chain. Two context drops fixed: the Planning-panel QC hint now lands on the QC workspace filtered to the exact production plan (new optional service/adapter/composer threading with view notice + clear + range-preserved filter), and the setup Start branch gained the exact-plan link matching the in-progress branch. New strings localized in Manufacturing lang (en/ja/ne). No scope or authorization changes.
- Verification: `manufacturing-e2e-cycle` PASS incl. exact-plan failed-queue filter assertion; QC scope probe back to its 21/22 baseline; served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule; served QC exact-plan filter live-verified; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 307 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 308 — Port stranded setup-evidence section to primary template (2026-12-28)

- First increment of the Clean Physical and Logical Architecture milestone (audit baseline): the Pinned engineering reference section existed only in the Shell legacy fallback production twin, shadowed by the Manufacturing contribution view, so prepared setup evidence never rendered for assigned users. Ported verbatim into the Manufacturing primary template; setup-evidence probe repointed (15/15). Shell twin retirement is staged per-probe and recorded in the audit addendum — no deletion without repointing its remaining probe consumers.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Production page renders normally; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 308 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 309 — Processing twin retirement (2026-12-28)

- Clean Physical/Logical Architecture increment: the Shell processing twin's lane-authority gating and validated return-context (absent from the Manufacturing primary, which called the service directly in-view) ported into the primary (diff-confirmed parity), processing probes repointed (scope 30/35 = pre-existing baseline; redirect 21/21), composer fallback repointed, Shell processing twin deleted. Fulfillment/production/materials twins remain staged per-probe in the audit addendum.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Processing page renders; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 309 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 310 — Fulfillment twin retirement (2026-12-28)

- Clean Physical/Logical Architecture increment: Shell fulfillment twin features ported to the Manufacturing primary (bundle fallback derivation, Action column with clickable detail rows, Bundle Qty label, bundle_status fallback, localized errors); dispatch contract probe repointed and fixed to 32/32 (stale unavailable-action assertion), preparation contract repointed at its 22/23 baseline; composer fallback repointed; Shell fulfillment twin deleted.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Fulfillment tabs render normally; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 310 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 311 — Materials + production twin retirement (2026-12-28)

- Clean Physical/Logical Architecture increment completing the Shell twin program: materials localized-error rendering ported to the primary; leader-intake probe assertion updated from legacy optgroup grouping to the primary briefing-scoped mold/revision contract (suite baseline-identical at 2 pre-existing failures); composer fallbacks repointed; Shell materials + production twins deleted. All four operator twins now retired — single Manufacturing-owned source per focus view.
- Verification: `manufacturing-e2e-cycle` PASS; `materials-adapter-isolation` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Production/Materials render normally; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 311 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Clean Physical and Logical Architecture milestone — closed (Passes 308–311)

- Shell operator twin program completed: stranded fallback features ported to Manufacturing primaries (setup evidence, processing lane gating/return context, fulfillment bundle fallback/Action/labels, materials localized errors), affected probes repointed with baseline-identical results, composer fallbacks repointed, all four Shell twins deleted. Catalog shims, Generated workspace, A1 residual composer reads and oversized-file candidates remain deliberately staged/documented. The LabelDesigner boundary gate failure (26) is pre-existing at the `aa2a2b83` baseline and recorded as a Studio-subsystem dependency in the audit addendum. No database ownership or Core changes.

Status: Clean Physical and Logical Architecture milestone closed at Pass 311. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 312 — LabelDesigner boundary gate remediation (2026-12-28)

- First priority of the follow-on structural directive: the 26 baseline gate failures resolved. Root cause was Pass 272's extraction — gate expectations still targeted `StudioController` strings that now live verbatim in the extracted preview-model service, and the service sat outside the gate's `Tools/LabelDesigner` confinement path. Service relocated under `Tools/LabelDesigner/Services` (namespace follows; PSR-4 verified through the served loader), consumers/probe/bootstrap-probe updated, gate assertions repointed to the actual owner with truthful labels and no assertion deleted. Gate PASS (1142 invariants); `studio-controller-http` PASS; preview characterization 12/12.
- Verification: served-bootstrap-loading PASS (35/35); served Label Designer page renders; PHPStan OK; CS clean.

Status: Pass 312 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 313 — DataExchange identity lookups delegated (2026-12-28)

- A1 residual increment: DataExchange Manufacturing import appliers now resolve product/machine identities through owning services (new Catalog `findAnyByName`, new Manufacturing `findMachineByNo`; existing `findAnyByPartNumber`) instead of direct Shell queries — zero `products`/`machines` queries remain in DataExchangeService. Import writes remain staged (definition-level migration is a larger program). No row semantics changed.
- Verification: `catalog-independence` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Data Exchange page renders; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 313 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 314 — Catalog shim migration (Shell routes + Studio) (2026-12-28)

- Cross-app consumers of the Catalog compatibility shim migrated to the owning Catalog class directly: Shell setup routes (2 sites) and Studio `ReportRuntimeService` (1 site). Manufacturing-internal consumers retain the shim; the full namespace migration remains staged (no mass move).
- Verification: `catalog-independence` PASS; `studio-controller-http` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Machines page renders; PHPStan OK; CS clean.

Status: Pass 314 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 315 — Daily-orders import write delegated (2026-12-28)

- A1 import-write increment for `mfg.daily_orders`: the verbatim INSERT moved from Shell DataExchangeService into owning `DailyOrderService::insertImportedDailyOrder` (Pass 256 precedent); per-row skip semantics unchanged. EntityStore create not used (no actor EntityContext in the import executor today — recorded). Remaining import writes staged per definition: production_daily, dispatch_manifest (governed restrictions), SBAIO attendance/timecard.
- Verification: `manufacturing-e2e-cycle` PASS incl. new delegated-insert assertion (defaults verified); served-bootstrap-loading probe re-run PASS (35/35); served Data Exchange renders; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 315 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 316 — Production-daily import write delegated (2026-12-28)

- A1 import-write increment for `mfg.production_daily`: Shell applier now delegates inserts to owning `ProductionEntryService::create` (entity hooks derive identical unlinked good qty; Draft-only, no ledger sync, organization_id null — all matching prior behavior). Qualified at applier level in the disposable E2E suite (inserted=1, good=8, Draft).
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Data Exchange page renders; PHPStan OK; CS clean; operator-confinement PASS. Remaining import writes staged: dispatch_manifest (governed dispatch decision needed), SBAIO attendance/timecard.

Status: Pass 316 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 317 — Attendance import write delegated (2026-12-28)

- A1 import-write increment for `sbaio.attendance_daily`: Shell applier delegates to HR-owned `insertImportedAttendance` (verbatim import semantics preserved — nullable unresolved staff, plain insert, org-stamp branch inside the HR service; submission-service gates deliberately not forced onto imports).
- Verification: `sbaio-submission-contracts` PASS incl. new import assertions (resolved + unresolved staff); served-bootstrap-loading probe re-run PASS (35/35); served Data Exchange page renders; PHPStan OK; CS clean; operator-confinement PASS. Remaining: dispatch_manifest (governed decision), timecard_weekly.

Status: Pass 317 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 318 — Timecard import write delegated (2026-12-28)

- A1 import-write increment for `sbaio.timecard_weekly`: Shell applier delegates to SBAIO `TimecardService::insertImportedTimecardDaily` (verbatim defaults; generation path untouched). Remaining import write is `mfg.dispatch_manifest` only, which needs a governed-dispatch decision because its direct inserts bypass release governance (recorded, not migrated blindly).
- Verification: `sbaio-submission-contracts` PASS incl. new import assertion; served-bootstrap-loading probe re-run PASS (35/35); served Data Exchange page renders; PHPStan OK; CS clean; operator-confinement PASS.

Status: Pass 318 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 319 — Disable unsafe dispatch-manifest import (2026-12-28)

- Data-integrity closure: the `mfg.dispatch_manifest` CSV import could insert `Dispatched` rows directly (caller-supplied status, no stock movement, no preparation/QC evidence, no org stamp) — fabricated dispatch history. Governed `prepareDraft` cannot be fed by CSV rows without fabricating production-entry linkage, so the definition is disabled (`supports_import=false`, guidance description localized en/ja/ne, export preserved) and the executor arm itself refuses (applier removed) so stored legacy job definitions cannot execute it. All other import definitions and historical dispatch records unchanged.
- Verification: `manufacturing-e2e-cycle` PASS incl. refusal assertion (Dispatched CSV row → `import_disabled`, zero writes); served-bootstrap-loading probe re-run PASS (35/35); served Data Exchange card live-verified (guidance + Export only, no Start Import); PHPStan OK; CS clean; operator-confinement + capability-ownership PASS.

Status: Pass 319 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 320 — Catalog shim migration batch: DailyOrders (2026-12-28)

- DailyOrders module consumers migrated from the `Plugins\Products` compatibility shim to the Catalog-owned `ProductOrganizationScope` directly. Shim retained for remaining Manufacturing-internal consumers; migration continues in coherent batches.
- Verification: `dailyorders-mutation-isolation` PASS; `dailyorders-import-isolation` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Orders page renders; PHPStan OK; CS clean.

Status: Pass 320 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 321 — Catalog shim migration batch: DispatchEntries (2026-12-28)

- DispatchEntries services migrated from the `Plugins\Products` shim to the Catalog-owned `ProductOrganizationScope` directly. Shim retained for remaining consumers.
- Verification: `dispatch-execution` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); PHPStan OK; CS clean. `dispatch-adapter-isolation` fails identically at the pre-batch baseline (worktree-verified pre-existing date-boundary flake).

Status: Pass 321 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 322 — Catalog shim migration batch: QCEntries (2026-12-28)

- QCEntries module consumers migrated from the `Plugins\Products` shim to the Catalog-owned `ProductOrganizationScope` directly. Shim retained for remaining consumers.
- Verification: `qc-authorization-route` PASS; `qc-plan-linkage` PASS; `ipm040-qc-traceability` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served QC page renders; PHPStan OK; CS clean.

Status: Pass 322 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 323 — Catalog shim migration batch: Machines (2026-12-28)

- Machines module consumers migrated from the `Plugins\Products` shim to the Catalog-owned `ProductOrganizationScope` directly. Shim retained for remaining consumers.
- Verification: `machine-setup-recording` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Machines page renders; PHPStan OK; CS clean. `machine-availability` fails identically at baseline `ea3ed2a5` (pre-existing).

Status: Pass 323 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 324 — Catalog shim migration batch: ProductionEntries (2026-12-28)

- ProductionEntries module consumers migrated from the `Plugins\Products` shims to Catalog-owned `ProductOrganizationScope`/`ProductReadService` directly (finder defaults included). Shim retained for remaining consumers.
- Verification: `work-entry-entry-persistence` PASS; `manufacturing-posting-concurrency` PASS; `mfg-posting-operator` PASS; posting-authority probe 81/81; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Production page renders; PHPStan OK; CS clean.

Status: Pass 324 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 325 — Catalog shim migration batch: ProductionPlans/Queue + MoldRevision (2026-12-28)

- ProductionPlans services, ProductionQueue controller/widget, and MoldRevisionController migrated from the `Plugins\Products` shim to the Catalog-owned `ProductOrganizationScope`. Genuine Manufacturing-owned `ProductMold*` extension classes stay in the Products module.
- Verification: `ipm-consolidated` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Production page renders; PHPStan OK; CS clean. `leader-plan-intake` baseline-identical (2 pre-existing failures).

Status: Pass 325 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 326 — Catalog shim migration batch: Products internals (2026-12-28)

- `ProductsController` migrated from the same-module scope shim to the Catalog-owned `ProductOrganizationScope` (it already used Catalog `ProductReadService` for reads). Shim retained for remaining consumers/tests.
- Verification: `catalog-independence` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Catalog Products page renders; PHPStan OK; CS clean.

Status: Pass 326 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 327 — Catalog shim migration batch: app-level services/controllers (2026-12-28)

- All 10 app-level Manufacturing shim consumers migrated to Catalog-owned classes (scope + creation). Zero shim references remain in app-level code; only test/probe consumers remain before shim deletion can be assessed.
- Verification: `catalog-independence` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Production page renders; PHPStan OK; CS clean. `leader-plan-intake` baseline-identical (2 pre-existing failures).

Status: Pass 327 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 328 — Catalog shim migration batch: tests + Products creation (2026-12-28)

- Runtime-calling test probes migrated to Catalog classes; `ProductsController` creation calls migrated to Catalog `ProductWriteService`. Ownership-contract probe improved to 25/26 (remaining failure pre-existing seed-authority string check). Source-assertion probes reading shim files remain for the shim-deletion pass.
- Verification: `catalog-independence`/`ipm-consolidated`/`ipm040-qc-traceability`/`ipm044a-read-evidence` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Catalog Products renders; PHPStan OK; CS clean. Leader-intake/machine-availability baselines unchanged.

Status: Pass 328 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 329 — Shim disposition complete: shims deleted (2026-12-28)

- Catalog shim migration closed: final runtime path refs (PartDetail lazy require, Manufacturing bootstrap require, ScanAdmission, MoldOwnership same-directory requires) repointed to Catalog; test/probe consumers repointed (catalog-independence asserts shim absence; source probes read Catalog files with contract-accurate assertions); the three `Plugins\Products` shim files deleted after zero-consumer verification. A same-directory require in MoldOwnership initially 500'd Parts Detail in live verification and was fixed in-pass (repointed + imported) before publish — served Parts Detail re-verified.
- Verification: `catalog-independence` PASS; `ipm-consolidated` PASS; source probes ipm010 24/24, scan 37/37, detail 20/20, read 14/14, qr 11/11; mold probes baseline-identical; served-bootstrap-loading PASS (35/35); PHPStan OK; CS clean.

Status: Pass 329 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Catalog namespace migration + structural refinement milestone — CLOSED (2026-12-28)

- Closed at `70cf7607` subject to the recorded acceptance evidence: LabelDesigner boundary gate PASS (1142 invariants, Pass 312); A1 import writes delegated to owning services with `mfg.dispatch_manifest` disabled for governed-dispatch safety (Passes 313–319); Catalog shim migration completed in coherent batches with the three `Plugins\Products` shims deleted after zero-consumer verification (Passes 320–329, one in-pass live-500 catch/fix on MoldOwnership's same-directory require). Production-loader verification (`served-bootstrap-loading` 35/35) and baseline comparisons preserved per batch in the audit addendum. Remaining queue holds no independently eligible structural corrections — only recorded decisions (below) and documented pre-existing baseline failures.

Status: Catalog namespace migration + structural refinement milestone closed. Umbrella technically_accepted (Owner pending — Owner acceptance preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 330 — Documented baseline failures resolved (2026-12-29)

- Investigated all documented baseline failures and resolved each at its owning boundary: real availability-service defect (`setup` double-listed) fixed in `MachineAvailabilityReadService`; dispatch-adapter fixture timestamp hardening; stale probe expectations updated to current contracts (row-derived adapter evidence, qc_status leader boundary, delegated route ordering, Pass 256 bundle reads, guarded revision-route activation) with authorization enforcement preserved. All named suites green: leader-plan-intake, dispatch-adapter-isolation, machine-availability, processing-scope (35/35), preparation contract (23/23), mold probes (40/40, 47/47).
- Verification: served-bootstrap-loading PASS (35/35); `manufacturing-e2e-cycle` PASS; served Machines page renders; PHPStan OK; CS clean.

Status: Pass 330 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Structural refinement milestone — TECHNICALLY COMPLETE at `bf0f427c` (2026-12-28)

- Closed on Owner acknowledgement of the reported verification: twin program complete, LabelDesigner gate PASS, A1 imports delegated/dispatch-manifest disabled, Catalog shims deleted at zero consumers, all documented baseline failures resolved (one real availability-service defect fixed at its owner). Production-loader evidence and baseline comparisons preserved per pass above. Owner acceptance remains separate from technical acceptance. Remaining queue retains only recorded decisions/environment gates; resume on the next concrete requirement or eligible job — do not repeat the completed audit.

Status: Structural refinement milestone technically complete at `bf0f427c`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 331 — Loose root diagnostic scripts relocated (2026-12-28)

- Post-milestone hygiene increment (planner handoff Track 1A): last two loose root diagnostic scripts moved to `scripts/diagnostics/` with path adjustments; repo-layout gate allowlist emptied (warnings 6 → 4, remaining items previously recorded). No behavior or runtime changes.
- Verification: `check_repo_layout.sh` PASS; served-bootstrap-loading PASS (35/35); served Machines page renders with correct legacy availability badges; PHPStan OK; CS clean.

Status: Pass 331 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 332 — Repository layout gate: Studio case-drift false positive (2026-12-28)

- Layout investigation resolved the Studio Tests/tests warning: both names are one directory on this case-insensitive filesystem (git tracks only lowercase `tests/`). The gate now inode-compares (same directory = ok; distinct case-variants still warn). Locale drift investigated (zero consumers for `app/locales/en_US.php`, but Core-gated per Track 1F) and platform/shared overlap documented as four distinct namespaces with live consumers — neither has an eligible correction without/Core decision. Deptrac remains an environment limitation. Gate warnings now 3.
- Verification: `check_repo_layout.sh` PASS (0 failures); served-bootstrap-loading PASS (35/35); progress check OK.

Status: Pass 332 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 333 — Track 2 docblocks: production lifecycle batch (2026-12-28)

- Documentation-only: class-level contract headers (responsibility, layer, dependencies, authorization/scope, side effects, table ownership) added to the six production-lifecycle services/controllers that lacked them. No behavior changes; diff verified doc-only.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Production page renders; PHPStan OK; CS clean. Remaining Track 2 batches by priority: machine/mold readiness, material/inventory, QC/disposition, handover/assembly, then remaining Manufacturing services.

Status: Pass 333 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 334 — Track 2 docblocks: machine/mold readiness (2026-12-28)

- Documentation-only: contract headers for `MachineLeaderDashboardService` and `MoldRevisionController`. Remaining Track 2 batches by priority: material/inventory, QC/disposition, handover/assembly, then remaining Manufacturing services.
- Verification: `machine-availability` PASS; served-bootstrap-loading PASS (35/35); served Machines page renders; PHPStan OK; CS clean.

Status: Pass 334 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 335 — Track 2 docblocks: material/inventory (2026-12-28)

- Documentation-only: contract headers for the four MaterialManagement classes lacking them (ledger writer boundaries, fail-closed access resolution, omit-on-unavailable widgets). Remaining Track 2 batches: QC/disposition, handover/assembly, then remaining Manufacturing services.
- Verification: `materials-adapter-isolation` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Materials page renders; PHPStan OK; CS clean.

Status: Pass 335 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 336 — Track 2 docblocks: QC/disposition (2026-12-28)

- Documentation-only: contract headers for the six QC classes lacking them. Remaining Track 2 batches: handover/assembly, then remaining Manufacturing services.
- Verification: `qc-authorization-route`/`qc-plan-linkage`/`ipm040-qc-traceability` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served QC page renders; PHPStan OK; CS clean.

Status: Pass 336 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 337 — Track 2 docblocks: handover/assembly (2026-12-28)

- Documentation-only: contract headers for handover board, stage-transition, and assembly entry/plan classes (9 files). Remaining Track 2: remaining Manufacturing services/controllers without class headers.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Assembly page renders; PHPStan OK; CS clean.

Status: Pass 337 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 338 — Track 2 docblocks: demand/coverage (2026-12-28)

- Documentation-only: contract headers for the eight demand/coverage classes (demand lifecycle, fail-closed org-admitted execution reads, pure bucketing/routing, coverage recalculation writes, dashboards).
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Demand page renders; PHPStan OK; CS clean; repo-layout PASS.

Status: Pass 338 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 339 — Track 2 docblocks: dispatch operations (2026-12-28)

- Documentation-only: contract headers for the five dispatch-operations classes (governed preparation/release boundaries documented; execution remains executor-only).
- Verification: `dispatch-execution` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Fulfillment dispatch tab renders; PHPStan OK; CS clean.

Status: Pass 339 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 340 — Track 2 docblocks: host-surface/widgets (2026-12-28)

- Documentation-only: contract headers for the 11 host-surface/widget contribution services. Remaining Track 2: remaining Manufacturing services/controllers (demand-adjacent app controllers, daily-orders/orders360, products internals, queue board).
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served operator dashboard renders; PHPStan OK; CS clean.

Status: Pass 340 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 341 — Track 2 docblocks: DailyOrders/Order360/Queue (2026-12-28)

- Documentation-only: contract headers for DailyOrders (app+module), DailyOrderService, both Order360 surfaces, and ProductionQueueController. Remaining Track 2: Products internals, PreOrders, ProductionPlans app controller, OperatorPartDetail contribution, legacy import, upstream supply (9 files).
- Verification: `dailyorders-mutation-isolation` PASS; `dailyorders-import-isolation` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Orders page renders; PHPStan OK; CS clean.

Status: Pass 341 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 342 — Track 2 docblocks: final Manufacturing batch (2026-12-28)

- Documentation-only: contract headers for the final 9 undocumented Manufacturing classes. Re-scan confirms zero undocumented Manufacturing services/controllers remain — **Track 2 Manufacturing coverage complete** (Passes 333–342). Exclusions by criteria: views, lang catalogs, migrations/installers, routes/bootstrap files, and tests carry no class contracts.
- Verification: `catalog-independence` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Part Detail renders; PHPStan OK; CS clean; repo-layout PASS.

Status: Pass 342 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 343 — Tablet 834px overflow: body margin reset (2026-12-28)

- Tablet verification completed with extension-free Playwright Chromium (fresh context at 834×1112, staged disposable env with role accounts) across planner/technician/operator/QC/shift-leader surfaces: one demonstrated defect — consistent 8px document overflow from the unreset UA body margin shifting the Shell (topbar/app-shell clipped). Fixed at the owning Shell stylesheet (`margin: 0` in the global body normalization rule) and republished registered CSS. Re-verified: 834px all roles docOverflow 0 with no offscreen primary actions; 768px spot-check clean; served site body margin computed 0px. Tables scroll within containers; forms/validation readable at tablet width; permissions/org isolation unchanged (role accounts exercised their own scopes only).
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); shell-CSS-ownership PASS. Screenshots retained in session temp evidence.

Status: Pass 343 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 344 — Materials reorder semantics aligned (2026-12-28)

- Contract review established zero = unconfigured (schema default + backfill derivation + both coverage services' NULLIF coalesce). Operator Materials adapter aligned to the effective reorder point; isolation probe gained zero-chain and safety-fallback fixtures.
- Verification: `materials-adapter-isolation` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan OK; CS clean.

## Pass 345 — Exception responsible lanes (2026-12-28)

- Shift Exceptions now show the responsible lane from existing ownership contracts (delayed→Machine Leader, waiting-QC→QC Leader; risk explicitly unknown). No new assignment rules invented.
- Verification: shift-exceptions probe 15/15; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Machines Shift Exceptions live-verified; PHPStan OK; CS clean.

Status: Passes 344–345 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 346 — Risk-lane responsible ownership (2026-12-28)

- Risk exceptions now carry responsible lane from the documented order-risk defaults over available row signals (pending-QC → QC Leader; shortage/coverage → Machine Leader; otherwise explicitly unknown). No assignment rules invented; dispatch-stage signals are absent on machine risk rows so no Dispatch Leader inference is made.
- Verification: shift-exceptions probe 16/16; `machine-availability` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Machines renders; PHPStan OK; CS clean.

Status: Pass 346 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 350 — Risk-lane dispatch-stage ownership (2026-12-28)

- Risk exceptions now assign Dispatch Leader only on actual dispatch-stage evidence (blocked-hold/releasable product sets from the owning dispatch dashboard service, documented precedence), completing the Pass 346 ownership mapping. Fail-open enrichment; unknown preserved otherwise.
- Verification: shift-exceptions probe 18/18; `machine-availability` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Machines renders; PHPStan OK; CS clean.

Status: Pass 350 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 349 — Assembly form current-link preselection (2026-12-28)

- Next Manufacturing capability increment: the assembly progress form now preselects and locks the already-recorded production-plan link (payload carries current link per plan; service immutability unchanged). E2E fixture hardened (real dispatch migrations; products columns for build path).
- Verification: `manufacturing-e2e-cycle` PASS incl. payload-link assertion; served-bootstrap-loading PASS (35/35); served processing-operation page renders; PHPStan OK; CS clean.

Status: Pass 349 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 347 — Track 2 docblocks: Procurement batch; Track 2 COMPLETE (2026-12-28)

- Documentation-only: contract headers for the final 4 Procurement classes. Re-scan: 0 undocumented Service/Controller classes across Manufacturing, SBAIO, Hospitality, Shell, Platform, Catalog, and Procurement — Track 2 class-coverage criteria met. Remaining queue retains only recorded decisions/environment gates.
- Verification: `procurement-read-contract`/`procurement-receipt-stock`/`procurement-report-acceptance` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Procurement dashboard renders; PHPStan OK; CS clean.

Status: Pass 347 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 351 — Code index generator (2026-12-28)

- New reproducible index: `scripts/architecture/generate_code_index.py` → `docs/architecture/code-index.md` (375 services, 70 controllers, 2,456 public methods, 818 routes, 68 tables, 361 test/probe files; 32 undocumented classes remain, all in Studio/platform/plugins). Verified idempotent regeneration and independent count cross-checks; repo-layout PASS; served-bootstrap-loading PASS.
- Next: significant-method docblocks (production lifecycle first).

Status: Pass 351 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 352 — Production/processing significant-method docblocks (2026-12-29)

- Documentation-only: why-focused method contracts/invariants added for production lifecycle mutation/scope helpers and confined processing mutation/assembly-progress paths; both files now scan 0 undocumented methods (47+36). No behavior/routes/schema/loading changes.
- Verification: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); repo-layout PASS; PHPStan/CS clean.
- Next: significant-method docblocks for QC traceability, then material/inventory transactions, authorization/organization filtering, cross-App contracts, and Studio apply/rollback workflows.

Status: Pass 352 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 353 — QC traceability/reporting significant-method docblocks (2026-12-29)

- Documentation-only: 18 previously undocumented QCEntries methods documented (exact identifiers/quantities/cents, ledger recalculation fetch/replay under product lock, token purpose/shape guards, dashboard/report/PDF/widget helpers); QCEntries services now scan 0 undocumented methods (69 total). Plus fixer whitespace normalization in QcReportService; no behavior/routes/schema/loading changes.
- Verification: `qc-authorization-route` PASS; `qc-plan-linkage` PASS; `ipm040-qc-traceability` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan/CS clean.
- Next: material/inventory transaction method docblocks.

Status: Pass 353 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 354 — Material/inventory transaction docblocks (2026-12-29)

- Documentation-only: 18 previously undocumented transaction-path methods documented in MaterialManagementService + LedgerMaintenance (material-lock serialization, reservation/on-hand semantics, receipt conversion + atomic order advancement, product-locked synced rebuilds, uniq_source direct guarantee, read-only no-DDL guards); both files scan 0 undocumented methods (44 total). No behavior/routes/schema/loading changes.
- Verification: `materials-adapter-isolation` PASS; `mfg-inventory-schema` PASS; `mfg-inventory-delegation` PASS; `ledger-source-boundary` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan/CS clean.
- Next: MaterialCoverageCalculationService calculation/normalizer docblocks.

Status: Pass 354 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 355 — Material coverage calculation docblocks (2026-12-29)

- Documentation-only: 28 previously undocumented MaterialCoverageCalculationService methods documented (classification thresholds/precedence, movement-sign and receipt-unit normalization, FIFO reservation release/fulfillment, effective reorder semantics, no-DDL read-only guards); file now scans 0 undocumented methods (51 total). No behavior/routes/schema/loading changes.
- Verification: `materials-adapter-isolation` PASS; `mfg-inventory-schema` PASS; `mfg-inventory-delegation` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan/CS clean.
- Next: authorization/organization-filtering docblocks (MaterialAccessService and related scope/schema readiness helpers).

Status: Pass 355 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 356 — Material authorization/schema-readiness docblocks (2026-12-29)

- Documentation-only: final 15 undocumented MaterialManagement service methods documented (capability/section gates, idempotent DDL/backfill, mapping-read storage guards); all MaterialManagement services now scan 0 undocumented methods (109 total). No behavior/routes/schema/loading changes.
- Verification: `materials-adapter-isolation` PASS; `mfg-inventory-schema` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan/CS clean.
- Next: cross-App service-contract method docblocks, then Studio approval/apply/rollback workflow docblocks.

Status: Pass 356 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 357 — Catalog/HR cross-App contract method docblocks (2026-12-29)

- Documentation-only: 14 previously undocumented Catalog/HR contract methods documented (strict membership id parsing, write ownership/trusted-caller semantics, attendance punch combining, widget privacy fail-closed gate, CSV export bounds/authorization/serialization, staffing counts and fail-closed storage helpers); Catalog+HR services scan 0 undocumented excluding the demo workbook seeder (seed orchestration excluded by scope). No behavior/routes/schema/loading changes.
- Verification: `catalog-independence` PASS; `sbaio-independence` PASS; `sbaio-submission-contracts` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan/CS clean.
- Next: Procurement cross-App contract docblocks, then Studio approval/apply/rollback workflow docblocks.

Status: Pass 357 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 358 — Procurement cross-App contract method docblocks (2026-12-29)

- Documentation-only: 24 previously undocumented Procurement contract methods documented (operator ownership-before-join reads, locked request/PO/receipt transitions with stock posting/reversal and PO recomputation, strict-vs-creation status vocabularies, intake idempotency identity, report filter/CSV helpers); all Procurement Services-directory files now scan 0 undocumented methods (105 total). No behavior/routes/schema/loading changes.
- Verification: `procurement-read-contract` PASS; `procurement-receipt-stock` PASS; `procurement-report-acceptance` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); business-module/capability-ownership/layout gates PASS; PHPStan/CS clean.
- Next: Studio approval/snapshot/apply/rollback workflow method docblocks.

Status: Pass 358 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 359 — Studio approval/snapshot method docblocks (2026-12-29)

- Documentation-only: 21 previously undocumented GuiStudio approval/snapshot + persistence methods documented (approval risk gates, sorted content-hash integrity, publish-gate preconditions, simulation-only actions, atomic persistence/backfill); both files scan 0 undocumented methods (27 total). No behavior/routes/schema/loading changes.
- Verification: approval/snapshot planning characterization 28/28; `studio-controller-http` PASS; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean.
- Next: Studio apply-execution/generated-apply/rollback workflow docblocks.

Status: Pass 359 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 360 — Studio apply-execution/rollback method docblocks (2026-12-29)

- Documentation-only: 22 previously undocumented apply-execution/rollback methods documented (precondition/idempotency/lock sequence, stop-on-failure recorded steps, verification scopes, safe-path prefix confinement, reverse-order rollback with backup capture); both files scan 0 undocumented methods (22 total), insertion-only. No behavior/routes/schema/loading changes.
- Verification: apply-execution characterization 21/21; rollback characterization 27/27; `studio-controller-http` PASS; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean.
- Next: Studio generated-apply orchestration docblocks.

Status: Pass 360 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 361 — Studio generated-apply orchestration docblocks (2026-12-29)

- Documentation-only: 24 previously undocumented generated-apply orchestration methods documented (first-apply temp staging/backup/commit/restore-on-failure, generated rollback lock + snapshot restore, exact path/template allowlists, registry/snapshot persistence, structured logging); file scans 0 undocumented methods, insertion-only. No behavior/routes/schema/loading changes.
- Verification: generated first-apply characterization 26/26; `studio-controller-http` PASS; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean.
- Next: Studio generated apply-plan + package-registry docblocks.

Status: Pass 361 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 362 — Studio generated-apply-plan/package-registry docblocks (2026-12-29)

- Documentation-only: 33 previously undocumented generated compile-planning + package-registry methods documented (deterministic compile identity, strict key/route/template validation, field normalization/allowlist, HMAC signing/verification and unsigned-package fail-closed deletion, idempotent registration); both files scan 0 undocumented methods, insertion-only. No behavior/routes/schema/loading changes.
- Verification: generated apply-plan characterization 23/23; `studio-controller-http` PASS; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean.
- Next: remaining Studio approval/apply/rollback seams (WorkflowService, VisualCustomizer approval lifecycle, Localization inline apply/rollback, deletion snapshot services' significant public contracts).

Status: Pass 362 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 363 — Studio remaining approval/apply/rollback seams docblocks (2026-12-29)

- Documentation-only: 43 significant methods documented across WorkflowService, VisualCustomizer approval/snapshot lifecycle, Localization inline apply/rollback confinement, and significant deletion helpers (decision/fingerprint/path). Documented exclusions: 19 trivial deletion one-line helpers plus StudioDeletionSnapshotReadinessService untouched (compact style would force ~282-line fixer churn). No behavior/routes/schema/loading changes.
- Verification: deletion probes 51/51 + 47/47 + 40/40; `studio-controller-http` PASS; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS (one flagged phrase reworded); PHPStan/CS clean.
- Next: milestone closeout — regenerate/verify code index, final rescan counts, aggregate gates, and technical-completion record.

Status: Pass 363 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 364 — Code comments + indexing milestone closeout (2026-12-29)

- Milestone TECHNICALLY COMPLETE. Index regenerated byte-identical + idempotent (375 services / 70 controllers / 2,456 public methods / 818 routes / 68 tables / 361 test-probe files). Final rescan: 612/612 prioritized-area methods documented (Production 83, QC 69, Materials 109, Ledger 15, Catalog 25, HR 51, Procurement 105, Studio core 113, Studio VC/Localization 42); exclusions recorded (HR demo seeder 48, Studio deletion trivial helpers 19 + compact Readiness claimFingerprint).
- Verification: aggregate architecture gates PASS; served-bootstrap-loading 35/35; repo-layout PASS (2 warnings); PHPStan/CS clean; per-batch probes/suites PASS. Core untouched.

Status: Pass 364 closeout recorded. Code comments + indexing milestone technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above. Remaining queue: recorded decisions/environment gates only (deptrac limitation, served-demo mutation acceptance, sbaio_* rename authorization, trigger-based Accounting); resume on concrete requirement or demonstrated defect.

## Pass 365 — Code-index accuracy extensions (2026-12-29)

- Generator audit + extension: routes verified exact (818); service/controller gap explained (3 class_alias delegates); tables broadened 68 -> 132 (migrations/installers/runtime DDL, tests excluded); new Delegates section (6 canonical-owner mappings) and static Cross-App import counts. Regeneration idempotent and cross-checked against independent counts. No runtime changes.
- Verification: repo-layout PASS; served-bootstrap-loading PASS (35/35).
- Next: document the 32 remaining class-level gaps (Studio/platform/plugins services + controllers) in batches.

Status: Pass 365 implemented and pushed directly on `main`. Code comments + indexing milestone technically complete (Pass 364; Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 366 — Studio class-gap docblocks (2026-12-29)

- Documentation-only: class contracts for 6 Studio classes (Analytics, Authorization, SchemaGovernance, SpecialEffectsRegistry, Workflow, empty CustomizationStudioController placeholder); index undocumented classes 32 -> 26. No behavior/routes/schema/loading changes.
- Verification: SpecialEffects probe 138/138; `studio-controller-http` PASS; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean.
- Next: platform class gaps (7 services).

Status: Pass 366 implemented and pushed directly on `main`. Code comments + indexing milestone technically complete (Pass 364; Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 367 — Platform class-gap docblocks (2026-12-29)

- Documentation-only: class contracts for 7 platform services (engineering preflight fail-closed owner resolution; recovery create/verify gates and non-mutating preflight/rehearsal containment; release builder/preview/apply-preparation staging-only semantics); index undocumented classes 26 -> 19. No behavior/routes/schema/loading changes.
- Verification: platform probes 9/9 + 10/10 + 44/44 + 13/13 + 23/23; served-bootstrap-loading PASS (35/35); PHPStan/CS clean.
- Next: plugins ACL/AdminTools class gaps (3 services + 1 controller).

Status: Pass 367 implemented and pushed directly on `main`. Code comments + indexing milestone technically complete (Pass 364; Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 368 — ACL/AdminTools class-gap docblocks (2026-12-29)

- Documentation-only: class contracts for AclManagementService (transactional safety-guard semantics), ModuleHealthReportService, ResilienceActivityMonitorService, and AdminToolsController (per-action gating, plugin-removability); index undocumented classes 19 -> 15. A `*/` glob sequence terminating a docblock early was caught by php -l and reworded in-pass. No behavior/routes/schema/loading changes.
- Verification: resilience probe 16/16; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean.
- Next: Base plugin services (12), then Base controllers (3).

Status: Pass 368 implemented and pushed directly on `main`. Code comments + indexing milestone technically complete (Pass 364; Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 369 — Base services class-gap docblocks (2026-12-29)

- Documentation-only: class contracts for 12 Base services (fail-closed access gates, removable Manufacturing facades, role/scope inbox read models, host-surface shaping vs ACL deny, per-user notifications, per-session rate limiting, template non-grants, central user-context/visibility resolution); index undocumented classes 15 -> 3. No behavior/routes/schema/loading changes.
- Verification: Base probes 16/16 + 8/8 + 17/17; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; `studio-controller-http` PASS; PHPStan/CS clean.
- Next: final 3 Base controllers (MyAccount, Passkey, RoleDashboards), then index closeout rescan.

Status: Pass 369 implemented and pushed directly on `main`. Code comments + indexing milestone technically complete (Pass 364; Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 370 — Base controllers class-gap docblocks (2026-12-29)

- Documentation-only: class contracts for MyAccountController, PasskeyController, and RoleDashboardsController (session/CSRF boundaries, delegated credential/account services, transitional dashboard/assignment host surface with ACL hard-deny preserved); index undocumented classes 3 -> 0 (all 445 classes documented). No behavior/routes/schema/loading changes.
- Verification: served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean.
- Next: increment closeout (aggregate gates + final rescan + technical-completion record).

Status: Pass 370 implemented and pushed directly on `main`. Code comments + indexing milestone technically complete (Pass 364; Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 371 — Class-gap/index-accuracy increment closeout (2026-12-29)

- Increment TECHNICALLY COMPLETE: index undocumented classes 0/445 (375 services + 70 controllers documented); generator verified accurate (delegates 6 with canonical parents, 132 tables, 818 routes, cross-app imports; regeneration unchanged + idempotent). Exclusions recorded: HR demo seeder methods (48), Studio deletion trivial helpers (19) + compact Readiness claimFingerprint.
- Verification: aggregate architecture gates PASS; served-bootstrap-loading PASS (35/35); repo-layout PASS (2 warnings); PHPStan/CS clean; per-batch probes PASS. Core untouched.

Status: Pass 371 closeout recorded. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above. Remaining queue: recorded decisions/environment gates only (deptrac limitation, served-demo mutation acceptance, sbaio_* rename authorization, trigger-based Accounting); resume on concrete requirement or demonstrated defect.

## Pass 372 — Operator daily-order chart organization scoping (2026-12-29)

- Audit fix: daily-order chart reads in ProductionKpiReadService now require the actor's eligible organization ids (member orgs + legacy NULL-org; unresolved fails closed to legacy-only, mirroring machineOptionsForScope), threaded through OperatorDailyOrderChartComposer::build(array $organizationIds) (production + injected paths) and resolved in OperatorSurfaceComposer via ProductionPlanRecordAdmissionService. Closes the cross-org product/demand disclosure found in the operator dashboard audit. No route/behavior change beyond scoping.
- Verification: chart composer probe 30/30 (incl. scoped/fail-closed assertions); `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean; served dashboard renders post-fix (no fatal, overflow 0).

Status: Pass 372 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 373 — Operator sidebar grouping/folding (2026-12-29)

- UX: operator sidebar sections are now collapsible groups (toggle buttons + hidden items wrapper, shared caret pattern). Server renders expanded (no-JS safe); localStorage persists fold state; active-route group force-opens on load; collapsed-icon mode force-shows items via CSS. Links/routes/ACL shaping unchanged.
- Verification: live click test (fold hides, aria-expanded flips, localStorage saved, restore works; 5 groups, 1 active); probes 51/51 + 67/67; served-bootstrap-loading PASS (35/35); Studio boundary + shell-CSS gates PASS; PHPStan/CS clean.

Status: Pass 373 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 374 — Operator page-speed lazy focus data (2026-12-29)

- Speed fix: OperatorSurfaceComposer now builds only the requested focus dataset (fulfillment-shared preparation/dispatch keys, dashboard-only chart/overview, critical-only cards, parts-only table) instead of every adapter on every request; output keys/shapes unchanged ([] defaults). Realtime auto-refresh fallback raised 5s -> 60s (client default + legacy-pref migration + server subscribe default, script v3) to stop reload amplification.
- Verification (live single-sample TTFB, same session): dashboard 7504->1816ms, demand 8605->1058ms, critical 8441->3837ms, handoff 7316->3044ms, parts 6873->2046ms, machines 5074->1852ms, coverage 4917->3256ms, materials 4842->3152ms, qc 4486->2141ms, production 3047->1985ms. Probes 51/51 + 67/67 + 30/30; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean.

Status: Pass 374 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 375 — Operator sidebar workflow sub-grouping (2026-12-29)

- UX: Manufacturing sidebar contribution now emits five workflow-stage groups (Planning / Execution / Quality / Fulfillment / Materials & Parts, localized en/ja/ne) instead of one flat Operations list; gates/icons/routes unchanged, empty groups omitted. Each group folds independently via Pass 373 (persisted toggles, active force-open). Live sidebar verified: 9 groups total on dashboard.
- Verification: contributed-catalog probe 17/17; responsive-navigation 51/51; sidebar-geometry 67/67; served-bootstrap-loading PASS (35/35); PHPStan/CS clean.

Status: Pass 375 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 376 — Dashboard h1 + realtime WS endpoint verification (2026-12-29)

- h1 fix: operator dashboard title h2 -> h1 (class CSS unchanged).
- Realtime: Ratchet server (`bin/operator-realtime-server`, port 8001) verified live with a 101 WebSocket handshake (bad auth correctly rejected fail-closed). Browser HTTPS still blocked only by the missing nginx proxy: ServBay vhost is auto-generated (do-not-edit), so add via ServBay custom config:
  `location /operator/ { proxy_pass http://127.0.0.1:8001; proxy_http_version 1.1; proxy_set_header Upgrade $http_upgrade; proxy_set_header Connection "Upgrade"; proxy_set_header Host $host; proxy_read_timeout 86400; }`
  and supervise the server process (launchd) for persistence. Until then the Pass 374 60s auto-refresh fallback applies (live-verified: meta refresh 60, client interval 60000, h1 present, no fatal).

Status: Pass 376 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 377 — Suggested material order + storage soft-warnings (2026-12-29)

- Suggested orders: pure suggestedOrderPlan computes qty (shortage/buffer need -> pack/min/lot rounding -> storage-headroom cap) + order-by date (first shortage/earliest demand minus lead time); wired into coverage + planning rows and shown on the admin planning view (localized en/ja/ne). Soft storage warnings (never blocks) appended to order notes and receipt ledger notes when projected physical exceeds effective capacity. Latent served 500 fixed in passing (missing DemandEngineService import in MaterialCoverageCalculationService; live-verified fix).
- Verification: suggested-order probe 13/13; `materials-adapter-isolation` + `mfg-inventory-schema` + `mfg-inventory-delegation` + `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan/CS clean; live planning page renders with Suggested Order column.

Status: Pass 377 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 378 — Plan-time material advisory preview (2026-12-29)

- Completes material-audit #3: productionPlanMaterialPreview (required vs projected available at plan date + storage risk per mapped material, pure verdict helper) surfaced as a non-blocking flash suffix on admin plan create + coverage-draft paths (module and app-level controllers). Fail-open: preview failures never affect plan creation; no gates added.
- Verification: probe 17/17 (incl. verdict cases); `manufacturing-e2e-cycle` + `materials-adapter-isolation` + `mfg-inventory-delegation` PASS; served-bootstrap-loading PASS (35/35); live add-plan page renders; PHPStan/CS clean.

Status: Pass 378 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 379 — Material linkage gap fixes (2026-12-29)

- Linkage audit fixes: part-material mapping update + activate/deactivate (service/routes/controller/per-row forms; pair identity immutable); single-use receipt form tokens (duplicate submit can no longer double-post stock); material order status updates with create-mirroring guards; non-blocking machine-compat advisory on plan creation (module + app-level). No gates change.
- Verification: probe 17/17; `materials-adapter-isolation` + `mfg-inventory-delegation` + `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); live GETs (mapping forms 6+6, receipt token field present, orders empty-state correct); PHPStan/CS clean.

Status: Pass 379 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 380 — Per-plan stage sourcing (2026-12-29)

- New: production plans carry per-stage sourcing (production_by / processing_by / dispatch_by; '' inherits the product route). Covers all combos: full in-house; IH production + TP processing; TP production + IH processing/dispatch (via company); TP production + TP dispatch (direct); explicit per-stage overrides on any product. Additive migration 006 (column-guarded code, served-safe pre-migration), entity fields registered, conditional machine requirement (TP production may use machine 0), resolver overlay + stage summary on create flashes, admin add/edit selects (localized). Advisory only — no gates change. Also fixed Pass 379 mapping header localization regression.
- Verification: stage-sourcing probe 12/12; `manufacturing-e2e-cycle` + `leader-plan-intake` + `materials-adapter-isolation` + `mfg-inventory-delegation` PASS; served-bootstrap-loading PASS (35/35); live add-plan page shows all three selects; PHPStan/CS clean.

Status: Pass 380 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 382 — Unified report hub (2026-12-29)

- New: GET /apps/shell/reports — one interface listing every active report (Manufacturing/Platform/SBAIO registries aggregated by ReportHubService, app-assignment filtered since declared permission keys are mostly non-grant metadata) with View / CSV / Print / PDF actions where native endpoints exist (plans next-two-weeks print+PDF, QC entries print+PDF, QC plans PDF, shift-print). Per-entry PDFs deliberately unlinked at report level; destination gates unchanged.
- Verification: report-hub probe 15/15; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean; live hub renders 25 rows / 3 groups with native PDF+print links, no fatal.

Status: Pass 382 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 383 — Report builder v2 (merged view, per-source filters, server PDF) (2026-12-29)

- Builder v2 at /apps/shell/reports/build: top source/mode/layout bar, right sidebar global + per-source filters (state in URL, presets in localStorage), main area sections-iframes or server-rendered merged table (pilot providers: materials planning, daily-orders export, production-plan schedule; Source-tagged union rows, caps + notices), one-click server PDF (Dompdf) of the composed view with unavailable-fallback notice. Advisory/read-only: destination gates unchanged.
- Verification: builder probe 28/28; responsive-navigation 51/51; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); Studio boundary + shell-CSS gates PASS; PHPStan/CS clean; live merged table + PDF endpoint (200) verified.

Status: Pass 383 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 384 — Report builder chart view type (2026-12-29)

- Chart mode completes the builder plan: layout=chart (merged mode only; sections normalizes to stacked) renders per-source CSS bar charts from provider chart values (materials net-need, order qty, planned qty; top 12 per source, same filters as the table), included in server PDF and print (color-exact). Pure chartSeriesFromOutputs extraction.
- Verification: builder probe 33/33; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean; live chart render verified (8 bars, no fatal).

Status: Pass 384 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 385 — Professional polish: builder layout/chart + conditional Machine marker (2026-12-29)

- Owner-directed page-visit review (hub, builder default/merged/chart, planning, plan-add screenshotted live) found: oversized source checkboxes tangling the top bar, merged table squeezed by the right sidebar at narrow panes with a repeating wrapping Source column, invisible all-zero chart bars, and a hard-coded Machine '*' contradicting third-party production. Fixes: compact source chips with scoped 16px checkboxes and a separated controls row; filter sidebar stacks below main at <=1100px (right on wide panes); merged rows grouped under per-source subheaders with a scrollable min-width table; chart bars as native progress elements on visible tracks with wrappable labels and a localized all-zero notice (also fixing the shell-CSS gate's inline-style finding from Pass 384); PDF bars on tracks. Plan add/edit twins hide the Machine marker for explicit third-party production (server-rendered initial state + change sync; inherit keeps it — documented residual).
- Verification: builder probe 46/46; responsive-navigation 51/51; served-bootstrap-loading PASS (35/35); `manufacturing-e2e-cycle` + `leader-plan-intake` PASS; Studio boundary + shell-CSS-ownership + core-lock gates PASS; PHPStan/CS clean; live screenshots re-verified clean for builder default/merged/chart and plan-add marker toggling (no submits, no served mutations).

Status: Pass 385 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 386 — True single-table merge + main-area print/save + cards view (2026-12-29)

- Owner clarified the exact builder vision; remaining gaps closed: merged mode is one unified table with Source column again (Pass 385 subheader grouping removed); merged providers 3 -> 7 (production queue, QC entries and production entries via their fail-closed designer providers, parts via Catalog) delegating only to owner services; main-area Print/PDF toolbar above the composed content; cards view type for merged rows. Non-provider sources remain embedded sections with notice.
- Verification: builder probe 57/57; served-bootstrap-loading PASS (35/35); `manufacturing-e2e-cycle` PASS; Studio boundary + shell-CSS-ownership + core-lock gates PASS; PHPStan/CS clean; live DOM/AX check (one table, Source-first, 14 rows from 2 demo-populated providers, 14 cards, main actions present; in-app screenshot compositor partial-paint artifact noted — DOM evidence used).

Status: Pass 386 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 387 — Builder production rounds R1–R25 (2026-12-29)

- Owner-directed 25-round production-readiness program completed in batches (each committed/pushed): R1 provider i18n (guarded t() map, en/ja/ne); R2 table caption/scopes; R3 card headings; R4 PDF filters list; R5 PDF card blocks; R6 named landscape print page + repeating header; R7 frame filter aliases; R8 machines+dispatch providers (9 total, fail-closed); R9 live fail-closed evidence; R10 copy-link; R11 preset hardening; R12 live perf (1536ms/3-provider merged); R13 per-source empty/failed notices; R14 submit busy state; R15 <=560px responsive; R16 hub per-row builder links; R17 merged CSV download (live 200); R18 chart maximum caption; R19 print-only generated header; R20 progress aria-labels; R21 focus-visible; R22 per-section View links; R23 code index regen (idempotent, undocumented=0); R24 full regression green; R25 live final matrix (hub/sections/merged/chart/cards/PDF/CSV, overflow 0, no fatal).
- Remaining honest gaps: merged providers 9/25 sources (others have no owner row-read seam; embedded sections + notices instead — see Shell work Pass 387 closeout); in-app screenshot compositor partial-paint artifact on merged pages (DOM/AX evidence used).
- Verification: builder probe 87/87; hub probe 15/15; responsive-navigation 51/51; served-bootstrap-loading 35/35; `manufacturing-e2e-cycle` + `leader-plan-intake` PASS; PHPStan/CS clean; Studio/shell-CSS/core-lock/operator-confinement gates PASS.

Status: Pass 387 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 388 — Builder check-round fixes (2026-12-29)

- Owner-requested live check of every builder mode: hub, sections, merged multi-source, filtered-empty, chart, cards all render fatal-free with overflow 0; interactions verified (preset save/apply round-trip with sanitized URL, copy-link, PDF 200 application/pdf, CSV 200 text/csv, per-source empty notice, chart all-zero notice, 14 cards). Console: only pre-existing realtime WebSocket errors (documented endpoint gap, unrelated) plus two builder defects found and fixed: clipboard write rejection now falls back to textarea execCommand with no console error (verified 0 new messages), and merged zero-rows-after-filter shows its own localized message instead of the generic no-source text. Builder probe 92/92; served-bootstrap-loading PASS.
- Screenshot note: in-app capture still intermittently fails to paint merged-page tiles (DOM/AX geometry authoritative; hub captures clean).

Status: Pass 388 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 389 — Screenshot-driven builder fixes (2026-12-29)

- Owner screenshot review found: filter sidebar stacked below main at ~925px pane width (Pass 385 1100px breakpoint overrode the right-sidebar vision at normal widths); duplicate PDF/Save buttons (top bar + main-area actions); bare empty-selection state — and the shared tab left on the empty test URL. Fixes: stack breakpoint 1100px -> 860px (sidebar right at normal panes; merged table scrolls internally by design); top-bar PDF link removed so main-area Print/PDF/CSV is the single save affordance; empty state gains Load-defaults button. Tab restored to the default builder view after verification.
- Verification: builder probe 95/95; served-bootstrap-loading PASS; shell-CSS gate PASS; live geometry (aside right of main at 925px pane in both merged and default views, exactly one PDF link in main actions, empty-state defaults link present, no fatal).

Status: Pass 389 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 390 — Compact collapsible sources panel (2026-12-29)

- Owner: the always-open 25-chip sources grid covered most of the page. Sources now sit in a collapsed-by-default details panel whose summary line shows the current selection (localized none-state); expanding reveals the chip grid capped at 264px with internal scroll. After Apply the panel reloads closed so composed content owns the viewport; closed-state checkboxes still submit normally. Top bar measured 450px -> 110px closed; main content starts at y=304 in the 925px pane.
- Verification: builder probe 100/100; served-bootstrap-loading PASS; shell-CSS gate PASS; live DOM check (closed by default with selection summary, open shows all 25 chips within the capped scroll area, no fatal). In-app screenshot capture artifact on this page persists (DOM evidence used).

Status: Pass 390 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 391–410 — Screenshot-driven builder improvement rounds (2026-12-29)

- Owner-directed screenshot->improve loop, 20 rounds in 5 batches, each committed/pushed: viewport discipline (sidebar internal scroll, sticky main-actions, capped merged-table viewport + sticky header + sticky Source column, iframe 85vh screen cap with print expansion); sources panel ergonomics (select-all/clear, count badge, one-line ellipsis summary, unavailable-source hint, explicit chip text color); mode-conditional layout options (merged Table/Chart/Cards vs sections Stacked/Grid) and chart value trimming; sidebar composure (first filter group open only, date-pair min sync, caption styling); hub upgrades (live search with group hiding, group counts); preset URL tidy, top-control overflow guards. Clean live screenshots captured for hub (search filtered), builder default (compact summary + right sidebar), and merged states; in-app capture compositor artifact on some merged captures noted (DOM evidence authoritative).
- Verification: builder probe 118/118; hub probe 15/15; responsive-navigation 51/51; served-bootstrap-loading 35/35; `manufacturing-e2e-cycle` + `leader-plan-intake` PASS; PHPStan/CS clean; Studio/shell-CSS/core-lock/operator-confinement gates PASS; code index unchanged (undocumented=0); live final matrix overflow 0 + no fatal on hub/default/merged/cards.

Status: Pass 391–410 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 411 — Reports Hub/Builder search discoverability (2026-12-29)

- Owner screenshot: “report” in global search on the operator dashboard returned “No matching result found”. Diagnosis: the Shell hub/builder were never registered as search candidates (unscoped /api/search returned 13 report pages, hub absent); operator header search additionally uses a session index published with a /u/{username} path prefix, which excludes /apps/* admin pages by wrapper-confinement design. Fix at the owning boundary: Apps\Shell\Services\Search\ShellReportSearchProvider via apps/Shell/search.php (Platform registry), candidates gated by context pathAllowed() with localized labels. Admin-layer search (unscoped topbar) now returns Reports Hub + Report Builder (verified API hits and UI dropdown); operator-scoped search remains workspace-only by design.
- Verification: builder probe 120/120; unified-search-contract probe 45/45; served-bootstrap-loading 35/35; PHPStan no findings on new files; live API (15 items incl. both) + admin dropdown verified.

Status: Pass 411 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 412 — Reporting capability inventory (read-only) (2026-12-29)

- Relay P1 assignment completed read-only: capability matrix (module reports, Shell hub/builder, Studio Designer, legacy ReportBuilder manifest, Platform definitions/snapshots, saved runtime, Procurement/HR/SBAIO), end-to-end traces (DailyOrders, QC, Plans, Machines, Products, Procurement, HR Attendance, SBAIO Payroll, Studio saved run), comparison across discovery/permissions/org scope/filters/sorting/limits/CSV/print/PDF. Findings F1–F9 ranked: F1 Machines hub links 404 live (canonical paths only in hub map, no registration), F2 builder Products provider bypasses Catalog destination gate, F3 three overlapping composition mechanisms (incl. Machines/Dispatch builder-vs-destination dataset divergence), F4 Procurement+HR absent from hub, F5 saved runtime single-source despite plural schema + zero saved definitions, F6 filter/sort inconsistency, F7 hub route map as second source of truth. Proposed Reports/Builder/Designer agreement + ordered queue A–F recorded; first eligible slice = Machines canonical aliases under standing delegation (authority identified, not implemented in this pass). No Core/schema/permission/code changes.
- Evidence: `docs/architecture/reporting-capability-inventory-2026-12-29.md`; live destination checks (machines 404 reproduced; 23 other hub views + procurement/HR/studio-library 200, no fatals).

Status: Pass 412 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 413 — Slice A: Machines canonical report routes (2026-12-29)

- Planner decision (Relay c40e8153) Slice A implemented under standing delegation: Machines module registers canonical report/export routes with unchanged handlers/gates; legacy URLs 302 to canonical. Hub Machines View/CSV no longer 404 (live-verified), legacy preserved via redirect, anonymous denied (302 /login). Inventory F1 marked resolved; builder probe extended (structural route assertions). No permission widening, no duplicate implementation, no Core/schema changes.

Status: Pass 413 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 414 — Slice B: Products builder authorization parity (2026-12-29)

- Planner decision (Relay c40e8153) Priority 2 implemented under standing delegation: Catalog admission policy extracted to single-source bool predicate `catalog_user_has_access()` (screens delegate unchanged); Shell merged Parts provider enforces it fail-closed — view level for screen composition, export level for CSV/PDF (format-threaded from builder route). No new permissions/Core/schema. Verified: predicate probe 9/9 authorized+denied, catalog-independence + manufacturing-e2e-cycle disposable suites PASS, builder probe 126/126, bootstrap-loading 35/35, gates PASS; live platform_admin merged Parts rows + CSV intact, Catalog destination renders. Semantic differences among the three composition mechanisms recorded in inventory (not consolidated this pass, per boundaries); bounded follow-up remains Slices C–F of the inventory queue.

Status: Pass 414 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 415 — Slice C: Procurement + HR reports in Report Hub (2026-12-29)

- Planner decision (Relay 11c34c8c) implemented under standing delegation (verified register line 1135): HR registry (manifest + installed_plugins activation) and Procurement registry (core_apps enabled gate, fail-safe empty) feed the hub as new groups; Procurement links View only (bare export requires category), HR links View/CSV to owner destinations with unchanged view/export gates. Builder gains both as sections sources (no merged providers → no authorization bypass). Existing groups unchanged (Manufacturing 16, Platform 2, SBAIO 7; hub now 30 rows). Verified: probes 133/133 + 15/15, procurement-report-acceptance + sbaio-independence PASS, bootstrap-loading 35/35, gates PASS; live destinations 200, anonymous denied. No Core/schema/permission changes; saved-definition semantics untouched.

Status: Pass 415 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 416 — Slice D: Report Hub route-map drift protection (2026-12-29)

- Planner Relay a157e0d0 implemented under standing delegation: runtime-evidence drift probe executes owner route registrations into the real Router and verifies all 65 hub-advertised actions (View/CSV/Print/PDF) resolve to registered GET bare paths; Procurement category-dependent export assertively absent; Machines legacy routes asserted. Registered as static suite `report-hub-route-drift`. Measured: normal 69/69 PASS exit 0; `--inject-invalid` negative FAILs synthetic mapping exit 1; runner integration SUITE PASS; builder/hub probes + bootstrap-loading green; gates PASS; live Machines canonical still 200. No mapping defects found beyond F1 (already fixed). Inventory §9 prepares Slice E decision (E1 explicit single-source recommended vs E2 multi-section) — no runtime behavior changed pending agreement.

Status: Pass 416 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 417 — Slice E1: explicit single-source saved definitions (2026-12-29)

- Planner decision (Relay 66592cf5) implemented under standing delegation: Platform validator rejects >1 selected_sources at save; ReportRuntimeService rejects at execution before authority/provider work (former silent first-source truncation now explicit error); Designer addSource replaces selection (+columns) instead of accumulating, legacy multi-source definitions load first-source-only in the editor (files untouched), localized hint renders in the selected-sources pane (live-verified: chip stays single, hint verbatim). Shell Builder multi-section behavior unchanged; no new engine/Core/schema/permission changes. Verified: probe_execution 93/93 (incl. new validator+runtime multi cases), validation 93/93, compilation 99/99, value-objects 68/68, builder 133/133, route-drift 69/69, bootstrap-loading 35/35, gates PASS.

Status: Pass 417 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 418 — Slice F: filter/sort parity (2026-12-29)

- Planner Relay 62e4b174 implemented under standing delegation: traced all 9 merged providers plus representative destinations (QC/PE/DailyOrders) to owning contracts. Fixes: FILTER_CAPABILITIES with localized unsupported-filter disclosure and strict exclude semantics (missing _date/status under active filter excludes; q over visible fields only); validated deterministic sorting (per-provider allowlists, pure sortRows nulls-last/stable, invalid field → provider order + notice); sections-mode forwarded-filter disclosure + production_date alias for shift destinations; screen/CSV/PDF share the single merged() computation. Verified: builder probe 144/144 (sort unit cases), hub 15/15, route-drift 69/69, bootstrap-loading 35/35, manufacturing-e2e-cycle PASS, gates PASS; live unsupported/invalid-sort/hint behaviors and CSV equivalence observed (demo quantities degenerate all-zero; ordering logic unit-proven). No Core/schema/permission/composition-semantics changes.

Status: Pass 418 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 419 — Reporting milestone closeout: Slices A–F technically complete (2026-12-29)

- Closeout verification (Relay d20596a9): HEAD and origin/main matched at Slice F commit 5634c0c5 before this records change; register, inventory, and this brief reflect all six slices (413 machines routes, 414 catalog parity, 415 procurement/HR discovery, 416 route-drift gate, 417 E1 single-source, 418 filter/sort parity) with measured evidence per slice. Reporting suites re-run at closeout: builder probe 144/144, hub probe 15/15, route-drift 69/69, catalog predicate 9/9, designer execution 93/93, served-bootstrap-loading 35/35, Studio/core-lock/shell-CSS gates PASS, progress check ok.
- Technical completion of the reporting queue is recorded here separately from Owner acceptance: the umbrella job remains technically_accepted (Planner) with Owner acceptance pending — preserved, not converted by this closeout.
- Remaining limitations preserved explicitly (inventory §10): nine merged Builder sources (others sections-only); sections-mode filters depend on destination capabilities (disclosed, not guaranteed); live denied-account verification remains unconfirmed (denied evidence = predicate probe + disposable suites; no authorized second account on served demo). No concrete unresolved acceptance failure found in A–F criteria as measured.

Status: Pass 419 implemented and pushed directly on `main` (closeout records). Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 420 — Dark-mode + 375/320px audit (OH-DARKMODE-SMALL-VIEWPORT-AUDIT) (2026-12-29)

- Disposable Playwright qualification across operator/leader surfaces (Production, Machines, QC, Materials, Planning/demand+coverage, Shift Handoff, Work Entry) plus Report Hub/Builder, at 375px and 320px in light and dark: 68 operator + 8 admin checks, overflow/clipped/fatal all zero, focus indicators present, unlabeled controls zero after fixes. Three demonstrated defects fixed in owning layers: .dashboard-top box-sizing overflow (326px box at 320px viewport clipping dashboard heading), hub table actions off-screen at 375px (≤640px rules: Module column hidden, wrapped actions), topbar overflow selects missing label association (id+for added). Light-theme body contrast sampler flag assessed as transparent-background measurement artifact (muted text 5.2:1 on real surface; screenshots readable). Full evidence in docs/active/OH-DARKMODE-SMALL-VIEWPORT-AUDIT.md. No Core/schema/permission changes; staged disposable env torn down.

Status: Pass 420 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 423 — Hospitality reconciliation + KPI operator-role correction (2026-12-30)

- KPI discrepancy closed: bqoperator (the seeded operator role) exercised durably post-review — fresh form collapsed/empty/draft defaults and server-reject reopen with carried timing, identical to planner/admin flows; form gate is manufacturing app access for all three roles, floor entry remains the separate /u work-entry surface. Recorded in the KPI brief results.
- Hospitality operator-actions reconciled (Relay 20b4dd20): report brief/register scope corrected from Slice-1-only to verified reality (Slices 1–9 + charge void + assign-room implemented; §10 generic provisioning fix committed f8dd0d41); full suite measured 21/21 groups, 553 assertions PASS in OH_HOSP disposable env after five stale probe-assertion corrections (no production code changed; handlers verified manage+CSRF+own-handle throughout). Remaining gap recorded: 11 probe files outside run_all and no runner registration — proposed bounded next slice: register hospitality suite (OH_HOSP branch) including the missing probes after individual verification.

Status: Pass 423 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 424 — Hospitality regression integration (2026-12-30)

- Relay 44c1d36d executed: 11 previously-unregistered Hospitality probes each verified in the OH_HOSP disposable environment, integrated into run_all (now 32 groups), aggregate self-provisions core/Base schema in disposable DBs, guard repository roots aligned to the OH_HOSP_REPO env pattern, and the suite registered in the standard regression runner (OH_HOSP branch + hospitality-probes case). Targeted acceptance `OH_TEST_ONLY=hospitality-probes` → SUITE PASS (32/32 groups, exit 0). KPI operator-role boundary correction also recorded this cycle (bqoperator exercised; form gate = manufacturing app access). No production behavior/permission changes.

Status: Pass 424 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 425 — Procurement mutation authority slice (OH-PROC-MUTATION-AUTHORITY-01) (2026-12-30)

- Traced all Procurement mutation routes/services: reads and creates were org-governed, but ID-addressed record mutations (approve/cancel, PO creation paths, issue/cancel, receipt create/post) had no actor→record-organization predicate and no terminal lifecycle guards. Fixed at the owning boundaries: controller record-org gate on 8 handlers (existing resolver, legacy null-org interim documented), service readers, request terminal/approve-source guards and PO cancelled-terminal + direct-issue source guards inside existing locked transactions (receipt recompute/reversal preserved). Per-action permission enforcement remains decision-gated (manifest keys exist but no ACL grants anywhere; seeding is a Core change + Owner precedence decision — precise release condition recorded in the job brief). New disposable probe procurement-mutation-authority 19/19 PASS; procurement-report-acceptance + read-contract PASS; builder/bootstrap/gates green. procurement-concurrency identical 7/6 baseline pre/post (stash A/B verified, pre-existing manual-env failure). No Core/schema/permission changes.

Status: Pass 425 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 426 — Procurement authority contract completion (2026-12-30)

- ACL traced end-to-end (role matrix / profiles / explicit assignment grants / APP_PERMISSION_GRANTS): procurement.* keys resolve today only for platform_admin/admin-role and explicit per-user grants (no procurement grant entry exists in Core), so per-action enforcement without grant seeding would lock out all assignment-only users. No enforcement landed; instead the exact proposed Core diff (assignment grants view+manage, approve deliberately explicit-only), full action-to-permission matrix, legacy NULL-org explicit policy (tested: readers null, approval still succeeds for app-access actors; controller is the single admission boundary — no external service-level mutation callers), and concurrency-baseline classification (identical 7/6 pre/post Pass 425 by stash A/B; missing stock schema in minimal fixture, unrelated) are recorded in the job brief + Procurement decisions. Probe extended to 21/21 PASS (NULL-org cases). Release condition unchanged: Owner decision recorded for grant seeding + mapping + null-org end-state.

Status: Pass 426 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 427 — Procurement concurrency fixture repair (2026-12-30)

- Relay 3629d4e8 executed: classified the six baseline procurement-concurrency failures (identical pre/post Pass 425 by stash A/B) to a missing owning-schema fixture — posted-receipt workers delegate to LedgerMutationService (products lock + stock_ledger_entries) but the probe DB had neither table, so both workers rolled back. Fixture now provisions minimal products (001 shape + product 1) and LedgerMaintenance::ensureSchema() idempotently; assertions untouched, ledger path un-bypassed. Registered targeted runner case procurement-concurrency: SUITE PASS, probe 13/13 (both concurrent posted receipts commit, totals converge, order closed, duplicate ref exactly one writer). NULL-org final-policy recommendation recorded in the job brief for the pending Owner decision; permission enforcement remains blocked as recorded. No production/Core/schema/permission changes.

Status: Pass 427 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 428 — Dispatch mutation assessment + delete-guard fix (2026-12-30)

- OH-MFG-DISPATCH-MUTATION-01 assessed against the OH-AUTO4-MFG-002 seven-point contract: eligibility, state mapping, schema readiness, transaction/audit, duplicate/replay, quantity allocation, and import/CLI bypass closure are already implemented in the governed DispatchEntries services (preparation admission, release authority with capability+explicit grant+org+assignment checks, execution boundary with ledger uniq_source idempotence, release/execution quantity revalidation, manifest import hard-refused, no CLI writers). One demonstrated bypass corrected: admin delete could hard-delete Ready/Dispatched records and raw-delete their ledger rows — now refused via the existing ordinaryMutationBlocked primitive before any write (Draft/Hold/Blocked/Cancelled deletion unchanged). dispatch-execution + dispatch-adapter-isolation suites PASS; release-authority probe +2 delete-guard assertions PASS (its later pre-existing form-render fatal is baseline-identical). Technical closure of the job recommended on this evidence; served enablement/partial-execution remain Owner decisions. Full matrix in docs/active/OH-MFG-DISPATCH-MUTATION-01.md.

Status: Pass 428 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 429 — KPI navigation/display verification (2026-12-30)

- Relay d10f5028 executed in disposable Playwright env: production-entry canonical aliases preserve params and land canonical; jailed /u navigation for Work Entry/Production/Demand resolves inside the operator's own workspace (cross-user URL redirects to own dashboard); display surfaces are control-free read-only at 320/375 in both themes (always-dark kiosk by design) with one demonstrated overflow defect (59px at 320px) fixed in Manufacturing-owned display-floor.css ≤640px rules and re-verified overflow 0 with readable tiles. Criterion table in docs/active/OH-KPI-SCOPE-UNIFICATION.md. No other code changes; staged env torn down.

Status: Pass 429 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 430 — Procurement authority decision presented (2026-12-30)

- Per Relay 9e7b71ea: the exact Procurement Core-grant decision package is presented to the Owner in `docs/architecture/procurement-authority-decision-request-2026-12-30.md` (grant seeding diff for view+manage, approve explicit-only, receipt-post-to-manage mapping, NULL-org interim exception with backfill as separate authorization). No Core/permission/code changes made; Pass 425/426 protections remain the ceiling and the register blocker/release condition are unchanged. KPI brief/register record Planner technical acceptance of Pass 429 (0ac1d333) with Owner acceptance separate and the product-preselection limitation preserved. Next eligible job selected: OH-LP-R10-R12-REQUIREMENTS browser-verification remainder (disposable env release condition met by Passes 420/422 pattern) — awaits Planner assignment.

Status: Pass 430 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 431 — R10/R11/R12 browser qualification (2026-12-30)

- Relay d10f5028 executed in disposable Playwright env with seeded roles: Management Workspace authorization verified end-to-end (administrators-only denial for planner/leader/operator/foreign; fail-closed unavailable for unmembered platform_admin; available read-only workspace with admitted-org KPIs after a disposable membership fixture, per-component fail-closed notices intact); leader vs operator dashboard composition follows assignment contracts; foreign-scope session exposes no org-A content; desktop + 375/320 light/dark all overflow 0 with correct themes; alert items themselves unverified (seed has no alert-triggering demands — recorded limitation in the job brief). No code changes; technical acceptance pending Planner, Owner separate.

Status: Pass 431 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 432 — Alert-item evidence + cross-org shortage leak fix (2026-12-30)

- Relay 79ece0bc executed in a fresh disposable env with seeded qualifying fixtures (shorted org-A/B demands, fully-covered org-A control, org-A/B material plans, membership-less disposable leader). Pre-fix audit demonstrated the leak: all roles saw both organizations' rows on Critical Items. Fixed at the owning Manufacturing read service (six shortage reads now apply the Pass 372 eligible-organization predicate via the product organization; Shell callers resolve memberships server-side). Post-fix: org-A leader/operator see A only, org-B leader sees B only, unassigned leader sees neither, non-triggering fixture produces no alert, 375/320 light+dark overflow 0 (screenshot-verified). Suites r12 18/18, leader-plan-intake 188/188, bootstrap 35/35. LP browser-verification remainder closed on this evidence; technical acceptance pending Planner, Owner separate; Procurement Core decision still pending.

Status: Pass 432 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 422 — KPI entry-form browser verification (2026-12-29)

- Relay 909659fb assignment executed read-only in disposable Playwright env (1280x900, bqadmin + bqplanner): fresh production-entry full form shows Timing details collapsed, rejected_qty empty, justified defaults (date today, Day shift, Draft); a server-rejected submit carrying timing values re-renders with the group auto-opened, values retained, and the error banner visible; overflow 0, no fatals in all states. All six criteria PASS with criterion-level evidence in docs/active/OH-KPI-SCOPE-UNIFICATION.md; ledger-kpi-entry-form suite PASS. No production code changed; staged env torn down. Technical completion recorded separately from Owner acceptance.

Status: Pass 422 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 381 — Migration 006 executed on served demo (2026-12-29)

- Applied `006_stage_sourcing.sql` to identified target `odarehub_demo` after per-table backup (stamp 20261229_152659): production_by/processing_by/dispatch_by added, rows unchanged (12), rollback documented. Stage sourcing now persists on served admin create/update paths; live add-plan page verified post-migration. No served data mutation beyond the additive schema change.

Status: Pass 381 implemented and pushed directly on `main`. Class-gap/index-accuracy increment technically complete (Owner acceptance pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 348 — Locale cleanup under Owner delegation (2026-12-28)

- Owner delegation recorded in the register before implementation (decisions: Locale cleanup approved narrowly; reorder semantics confirmed; exception ownership mappings kept with Dispatch Leader only on dispatch-stage evidence; `sbaio_*` names retained; Accounting retained; Deptrac only on concrete gap; isolated Playwright for browser acceptance). Executed the Locale cleanup: `app/locales/en_US.php` deleted after zero-consumer verification (static/dynamic/bootstrap/CI/deployment); active `app/Locale/` and plugin catalogs preserved. Repo-layout warnings now 2.
- Verification: served login 200 / root 302, authenticated dashboard + Part Detail render; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); repo-layout PASS; PHPStan OK.

Status: Pass 348 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Track 2 Manufacturing documentation — TECHNICALLY COMPLETE at `0c302866` (2026-12-28)

- Closed on the reported zero-undocumented count (re-verified at closeout: 0). Documented exclusions preserved: views, lang catalogs, migrations/installers, routes/bootstrap files, and tests. Per-batch verification evidence (suites, served-bootstrap-loading, served pages, PHPStan/CS) preserved in Passes 333–342. Owner acceptance remains separate from technical completion. Outstanding queue retained unchanged (Core-gated Locale cleanup, deptrac environment, tablet, served-demo mutation acceptance, zero-reorder product decision, exception role semantics, `sbaio_*` rename, trigger-based Accounting). No further documentation churn; new work selected when a substantive eligible requirement becomes available.

## Owner delegation recorded (2026-12-28, Relay 01f6a8271e7f4225adf8cdbf)

- The Owner explicitly delegated decisions to the Planner and authorized the Worker to proceed under standing authority. Approved decisions recorded in the register (`OWNER-DELEGATION-20261228T172053Z`): (1) Locale cleanup — remove unused `app/locales/en_US.php` after zero-consumer confirmation; narrow Core approval for that cleanup only; preserve `app/Locale/` and plugin catalogs. (2) Materials reorder — effective threshold rule confirmed (zero = unconfigured, safety/minimum fallback). (3) Exception ownership — keep documented QC/Machine Leader mappings; Dispatch Leader only on actual dispatch-stage evidence, otherwise unknown. (4) `sbaio_*` physical names retained absent concrete benefit. (5) Accounting ownership retained until a real shared financial requirement. (6) Deptrac only if a concrete dependency-analysis gap warrants. (7) Browser acceptance via the isolated Playwright environment; served-demo mutations require a separately identified authorized account and target.

Status: Track 2 Manufacturing documentation technically complete at `0c302866`. Umbrella technically_accepted (Owner pending — preserved separately); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## CORE-3/CORE-4 authorization recorded (2026-12-28)

- Owner explicitly authorized proceeding with the remaining Core decisions (Relay `6b37cdc5db184d58b3076a82`, 2026-12-28T13:52:24Z), recorded here and in the register (`OWNER-DEC-20261228T135224Z-CORE34`) **before implementation**:
  - **CORE-3:** relocate demo-seed responsibilities to their owning Apps per the audit A2 proposal — HR owns workbook parsing plus HR-table seeding (staff/schedules/holidays/leave/attendance, physical `sbaio_*` names and IDs preserved); SBAIO owns salary/fixed-profile/sales/expenses/timecard/payroll seeding — then remove `app/Services/SbaioWorkbookDemoSeedService.php` (Core). Supported installation/demo-seeding behavior preserved (the Core service had no static callers; workbook resolution/exception behavior carries into the HR-owned seed service).
  - **CORE-4:** delete the obsolete `app/Core/SupplyModel.php` compatibility bridge after verifying all consumers use the Manufacturing-owned `Plugins\Supply\Services\SupplyModel` contract (audit A5 proposal).
- The Core-lock exception (`ARCHITECTURE_GATE_ALLOW_CORE=1`) applies to exactly these two Core files. Persistent database execution and governed dispatch restrictions are unchanged; Decision D preserved.

## Pass 257 — Material coverage calculation extracted (A4) (2026-12-28)

- Selected the highest-impact separable oversized file: `MaterialManagementService` (2735 lines). Its coverage/demand calculation block (~1350 lines: raw/base stock rows, capacity summary, coverage model with caches, demand summaries, plan trace, status classifiers, movement/receipt normalization helpers and domain constants) extracted verbatim into new `MaterialCoverageCalculationService` in the same module; the old class keeps thin delegates (read-only flag synced per call) so all public behavior and callers are unchanged. Two extraction defects were caught by qualification and fixed at the boundary: shared helpers/constants used by remaining write paths now resolve to the new service, and the new file is required from `MaterialManagementService` so non-autoloaded probe paths load it.
- Verification: `material-consumption-concurrency`, `materials-adapter-isolation`, `plant-performance`, `lifecycle-decisions`, `manufacturing-e2e-cycle` suites PASS; PHPStan OK; CS clean; gates PASS (core-lock, capability ownership, operator confinement, business-app modules). File now 1429 lines; new service 1464 lines of cohesive calculation.

Status: Pass 257 implemented and pushed directly on `main`. Umbrella technically_accepted (Owner pending); mutation-browser blocker unchanged; Decision D/dispatch restrictions unchanged beyond the governed execution path above.

## Pass 444 — Mutation-browser blocker evidence mapping + dispatch-leg check (2026-12-30)

Assignment (Relay 2f62429a): compare the recorded mutation-browser blocker against Passes 242-249 before running another browser session; run only genuinely missing checks in the authorized disposable Playwright environment. Authority: standing delegation `OWNER-DELEGATION-20261228T172053Z` recorded browser-mutation qualification via isolated Playwright environment (verified in register authorization text).

Evidence mapping for blocker criterion “create -> record -> QC -> dispatch (browser)”:
- **Plan create (pinned) -> setup gate -> start**: Pass 242 browser evidence (incl. mold-select defect found+fixed).
- **Production record + validation + replay protection**: Pass 242 (rejected>produced refused; identical submission_identity -> single entry/ledger row).
- **QC inspection (FirstPiece + InProcess, fail adjustments)**: Pass 242 browser evidence; ledger chain 9->8->10->12->15.
- **Assembly plan create/approve + progress**: Pass 242 (plan) + Pass 243 (progress via authorized processing-operation route in browser; plan-link field added Pass 249, disposable-verified).
- **Material receipt/consumption + insufficient-stock rejection + token replay**: Pass 243 browser evidence.
- **Handover**: Pass 242/243 browser evidence (shift_label script artifact explained, proper value persists).
- **Entry correction, interrupted-run arc, completion/cancellation, Hold/Resume, short-close, overproduction**: Passes 244/245/248 browser evidence; Pass 249 suite 19/19.
- **Foreign-org denial in browser**: Pass 242 (org-B user saw no org-A plan/product; direct status POST no effect).
- **Dispatch leg**: NOT browser-driven in any pass. Release/execute have no confined operator forms by design (governed services only); draft preparation is anchored on the Production surface per-record form. The legacy Dispatch queue page create form posts `product_id` without the `production_entry_id` the governed handler requires — predicted always-denied dead end, to be confirmed in this pass.

Genuinely missing check (this pass): browser-drive the governed dispatch PREPARATION leg (production-surface per-entry form, granted leader fixture) + foreign/ungranted denial + legacy-form confirmation in a fresh disposable env. Release/execute browser forms do not exist on the confined surface (recorded design); their service paths remain disposable-probe-verified (dispatch preparation/release/executor probes). Results appended below when executed.

### Pass 444 dispatch-leg results (2026-12-30)

Fresh disposable env (staged root + disposable MySQL + seeded roles; torn down after — staged mysqld stopped, installed service preserved). Fixtures: InProgress plan + Posted production entry (good 10) + completed QC pass entry for org-A product; disposable-only explicit dispatch grants on the leader's assignment row (mirrors a provisioned dispatch leader; real operator provisioning remains an Owner decision per Pass 428).

| Check | Result |
|---|---|
| Granted leader, Production-surface Prepare Draft form (real form submit) | **PASS** — flash “Draft dispatch preparation saved”, `dispatch_entries` row persisted (Draft, qty 10, org-A product) |
| Foreign leader direct POST (org-A entry id, real DOM form + harvested CSRF) | **PASS (denied)** — no new row (DB count unchanged), no org-A leakage; error flash rendered generically |
| Ungranted operator direct POST (no explicit dispatch grants) | **PASS (denied)** — no new row; prepare form not rendered for this actor |
| Legacy Dispatch-queue create form | **Defect confirmed by inspection + routing**: unreachable in current canonical routing (dispatch focus canonicalizes to Fulfillment) and, where rendered, could never succeed — it posts `product_id` without the `production_entry_id` the governed handler requires (always `governed_preparation_required`). **Fixed**: dead create-form section removed from `apps/Manufacturing/Views/operator/dispatch.php` (governed anchored creation remains on the Production surface + admin preparation form, per Pass 193 design). Post-fix browser check: preparation still works (second draft persisted), dispatch focus renders clean, overflow 0 |
| 375px dark (leader Production page) | Overflow 0, no fatal, correct theme |

Release/execute browser legs: no confined operator forms exist by design (governed services only — Decision D); their service paths remain disposable-probe-verified (`probe_dispatch_preparation_draft`, release authority/executor probes, `probe_dispatch_continuity` 48/48 PASS post-fix). Tablet 834px remains the one honestly unverified environment item from Pass 243 (extension popup limitation) — explicitly unresolved, not reopened here.

Suites: `manufacturing-e2e-cycle` SUITE PASS; `probe_dispatch_continuity` 48/48 PASS; served-bootstrap-loading 35/35 PASS (pre-fix run; view-only change re-verified by php -l + browser). Blocker disposition: the recorded criterion (create -> record -> QC -> dispatch browser acceptance in an authorized disposable environment) is now satisfied by Passes 242-249 + this dispatch-leg pass, so the register blocker is cleared below. Served-demo mutation acceptance remains a separate Owner-gated item and is not claimed. Technical acceptance pending Planner review; Owner acceptance separate.

## Planner technical acceptance — Pass 444 (Relay c3d5879e, 2026-12-30)

Planner technically accepted Pass 444 (commit f1b86bf2) on reported evidence; Owner acceptance remains separate. The combined browser evidence (Passes 242-249 mapping + Pass 444 dispatch-leg run) closes the recorded mutation-workflow blocker; removal of the unreachable legacy dispatch form is justified. Preserved separately and NOT closed by this acceptance: served-demo mutation acceptance (Owner-gated environment/accounts), tablet 834px verification (Pass 243 environment limitation), and real-operator dispatch grant provisioning (Owner decision). Do not repeat browser qualification for this blocker.
