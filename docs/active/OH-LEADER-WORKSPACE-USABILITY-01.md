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

## Production Planning Slice 1 — Draft Visibility + Governed Submit (2026-12-26, Planner assignment e4d7d0b8)

### Workflow-state contract (resolved before implementation)

Dual state on production_plans: operational `status`
(Draft/Planned/InProgress/Completed) governs /u execution actions
(can_start requires Planned), while the workflow registry governs
`workflow_state` + `approval_status` via WorkflowTransitionEngine.
Engine submit (draft/reopened/rejected -> submitted) sets
workflow_state=submitted, approval_status=Pending Approval, and does
NOT change operational status. Therefore submission alone does NOT make
a Draft executable: it becomes "submitted — awaiting approval";
approval (supervisory, admin engine approve: workflow approved +
approval Approved + plan locked) is a separate governed transition, and
operational Planned status remains reachable via creation paths/admin.
The /u interface labels the action "Submit" and displays the workflow
state (submitted/approved/rejected/reopened) under the operational
status — no approval/release/scheduling claim is made.

### Implemented (LOCAL, unpublished per assignment §10)

- Queue visibility (operatorFocus): predicate now admits upcoming
  plans (existing), Drafts on any date, and past-due Planned/InProgress;
  Completed/Cancelled excluded from the actionable queue (exact-plan
  context unreachable-by-list but still resolvable by id); single query
  (no duplicates by construction), existing LIMIT 30 and
  plan_date ASC/id DESC ordering retained (oldest first surfaces
  overdue/drafts). Org/product/machine assignment filters unchanged.
  Performance qualification of the broader predicate is recorded as a
  measurement requirement for the disposable authorization round (no
  new pagination framework introduced).
- Governed submit: Shell status route allowlist += Planned;
  authorizeOperatorMutation Planned branch (Draft operationally +
  workflow-draft + workflow.production_plan.submit permission, on top
  of existing scope/org-membership/lock checks);
  applyOperatorMutation executes WorkflowTransitionEngine submit
  (registry permission, state, compatibility approval fields, audit +
  governance events) — no direct approval_status update, no parallel
  transition logic. Start/Complete quick path untouched.
- Interface: can_submit projection (can_mutate + Draft + workflow draft
  + unlocked + membership-or-NULL-legacy + submit permission); Submit
  form in queue actions with exact-plan redirect
  (?production_plan_id=); workflow-state display under status.
  Coverage-created Draft -> this queue is now the continuity path; the
  coverage creation response still does not deep-link to the created
  plan (recorded next continuity improvement, §6).

### Verification split

Executed: DB-free contract probe_planning_draft_lifecycle_contract
20/20; operator_recording 56/56; adapter contract 26/26; WorkEntry
containment 23/26-family rerun (23/23); PHPStan [OK]; CS clean;
architecture gates PASS. Prepared NOT executed:
probe_planning_draft_submit_route_database (selector
planning-draft-submit): V1-V4 visibility, S1 engine submit state
accuracy, S5 repeat rejection, S2 no-permission, S3 viewer, S4 foreign,
S6 locked, S7 CSRF, S8 Start preserved. Required additional
qualification scope: planning draft-submit route + operatorFocus queue
visibility families under OH_IPM disposable (proposed addition to the
pending consolidated Owner authorization; not granted). Browser
unverified. Publication withheld per assignment §10 pending Planner
review of the local range.

## Slice 1 Review Resolution: Submit Semantics, Queue Partitions, Supervisory Trace (2026-12-26, Planner assignment ea4599b6)

### §2 Submission semantics corrected (local)

The submitted form previously sent new_status=Planned (overloaded). Now:
route dispatches explicit action=submit separately from operational
new_status targets (InProgress/Completed only); ProductionOperationService
applyOperatorMutation('submit') → authorizeOperatorMutation(
'production_submit') branch → WorkflowTransitionEngine submit.
canonicalOperatorStatus no longer maps Planned, so a crafted
new_status=Planned cannot invoke governance. View form posts
action=submit. DB-free contract updated and passing (21/21).

### §3 Queue-limit accessibility findings + correction

Findings: LIMIT 30 was previously global over ascending dates with no
count/truncation communication, no user-selectable queue filters
(date param does not shift the queue window; machine/part filters are
assignment-derived), so >30 past-due/Draft backlog could hide all
upcoming plans; exact-plan context (production_plan_id) remained the
only reachability path. Correction: disjoint bounded partitions in one
query — Drafts (any date) LIMIT 20, past-due Planned/InProgress
LIMIT 20, upcoming non-terminal LIMIT 20 (max 60 rows, existing
bounded-render pattern, deterministic plan_date/id ordering inside
each partition, branch order Drafts -> overdue -> upcoming).
Performance qualification of the expanded predicate remains required
at disposable execution time.

### §5 Supervisory approval contract (traced)

Admin path: POST /apps/manufacturing/production-plans/approval-action
(acl_require_any submit/approve/reopen at route; controller denies
supervisory actions to authority_role=app_user) → engine transition.
Engine approve (submitted -> approved): workflow_state=approved,
approval_status=Approved, approved_by/at set, plan LOCKED
(locked_by/at), audit + governance events; operational status is NOT
changed (compatibility fields for production_plan sync approval only —
unlike dispatch/assembly which sync operational status). Reject/hold/
resume/reopen/cancel/finalize exist in registry with per-action
permissions. Approvers today: non-app_user authority (app_admin/
platform_admin) holding workflow.production_plan.approve (profile
levels exist; submit-only profiles e.g. production_coordination hold
submit without approve). No self-approval prohibition exists in engine
or controller (submitter with approve permission + supervisory authority
could self-approve in admin today). Post-approval executability: NONE
established — approved plan remains status=Draft AND locked; /u Start
denies locked rows; admin edit denies locked rows ("Reopen before
editing"); reopening unlocks but returns workflow to reopened. There is
no established release/scheduling transition from Approved to Planned.

### §6 Proposed supervisory completion (decision-first, NOT implemented)

Exact Owner/Planner decision required: "On workflow approval of a
production plan, should operational status automatically become Planned
(engine compatibility sync, with lock semantics adjusted so execution
can start), or should a separate governed release/profile step set
Planned after approval?" Options: (A) engine approve syncs
status=Planned (only from Draft) and does not lock (or lock clears on
execution start) — smallest completion, changes approve lock semantics;
(B) separate release transition (new registry action — governance
design, larger); (C) preserve admin separation + documented
reopen-edit workaround with /u->admin deep links for submitted rows
(continuity only, journey remains awkward). Recommendation: decide
(A) vs (B) policy first; then implement approve exposure in the
appropriate workspace reusing engine + PURPOSE_SUPERVISORY admission
(admin pattern) with acceptance criteria: supervisory actor approves
submitted plan -> exact resulting states asserted; submitter-only actor
cannot approve; foreign/locked/invalid transitions rejected; audit
event present; Start eligibility matches decided semantics. No
supervisory mutation implemented before mutual agreement.

### Publication state

Local range now: 1ab122f1, b4b3dbd5, 61beb8db (Slice 1, unpublished per
Planner §8) + semantics/queue-partition fix + test + docs commits.
Remote remains 64ee0819. Runtime qualification (V/S series + new
action=submit posts) remains prepared-unexecuted pending consolidated
Owner authorization (planning families recorded as proposed additions).

## Release Contract Investigation (Option B) + Coverage Continuity (2026-12-26, Planner assignment 6355a7de)

### Exact Owner decision (prepared, not granted)

"Should supervisory approval of a production plan immediately authorize
production execution, or should an approved plan require a separate
operational release before becoming executable?" (Planner recommended
answer: separate operational release.) Sub-decisions if release is
chosen: who may release; which readiness conditions are mandatory;
whether release sets operational status Planned; which approved fields
stay locked; whether Start/Complete may run without reopening;
cancel/reopen effects on released plans. No permissions, role mappings,
or transition definitions were created.

### Minimal release design findings (read-only investigation)

Existing mechanisms: readiness projection already carries a `release`
lane fixed at state=not_authorized /
production_release_authority_not_established (ProductionPlanReadiness-
ProjectionService) — release authority is an anticipated-but-unbuilt
concept, not a new invention. Evidence lanes exist (machine
compatibility/availability, mold identity/changeover, material
requirements, capacity; inventory/staffing unavailable) but NOTHING
gates Start on them today; mold/revision identity is pinned and
admission-checked at creation. Candidate lifecycle maps onto existing
columns with NO new state/column (workflow_state + approval_status +
operational status): Draft/Draft -> Submitted/Draft (awaiting
approval) -> Approved/Draft (approved, locked, not released) ->
Approved/Planned (RELEASED: operational status-only transition to
Planned, approval fields preserved) -> Approved/InProgress ->
Approved/Completed. Smallest implementation shape (for agreement):
a governed release action in the /u status route
(authorize: workflow approved derived, operational Draft, can_mutate +
scope/org admission as existing, release permission per Owner decision;
execute: status-only store update preserving approval_status/
workflow_state/locked_at) plus Start/Complete adjusted to preserve
approval fields on approved plans (today quickStatusUpdate rewrites
approval_status from its status map, which would clobber Approved).
Conflicts identified: registry cancel excludes approved (released-plan
cancellation needs reopen-first or registry change); finalize from
approved/in_progress/completed overlaps operational Completed;
reopen unlocks and returns approval to Reopened (released plans
reopening would need operational rollback rules). Self-release/
self-approval: no segregation prohibition exists anywhere today.

### Lock semantics (distinction established)

locked_at (set by approve) currently: blocks /u status ops (blanket
authorize check) and admin editing; does NOT block production recording
(actuals path uses transaction row locks, not the flag) and does NOT
block engine governance transitions. Existing APIs can express the
needed distinction without Core changes: WorkflowPolicy::isLocked /
canOverrideLock for planning-input protection, while operational
transitions (release/start/complete/record) key on workflow state +
scope/permission in Manufacturing's authorize layer. Global lock
removal is NOT proposed; planning-input edits on locked plans remain
denied (admin behavior preserved).

### Queue limitation recorded

Each partition is bounded at 20; a leader with >20 records in one
category still cannot discover all of them in the default queue.
Exact-plan navigation (by id/link from other surfaces) remains the
only beyond-limit path; no counts/truncation notice exists. Retained
as bounded usability follow-up; no queue redesign in this assignment.
Performance qualification of the partitioned predicate remains a
disposable-round measurement requirement.

### Coverage continuity implemented (local, separate commits)

POST /u/coverage/draft-plan now captures the builder-returned persisted
draft id and stores it server-side in session
(operator_coverage_created_plan_id, success only); the next coverage
render consumes it exactly once and renders a localized
"View created plan" link to the exact-plan production context
(/u/{user}/production?production_plan_id={id}, existing
admission-scoped filter). Coverage flash ok/err are now also rendered
on the coverage page (previously only consumed on the production page,
where stale success could surface later). No client-supplied identity
is trusted; foreign ids remain excluded by conversation admission;
created plan remains workflow Draft; no auto-submit/approval/release;
shortage/duplicate semantics unchanged; admin createDraft redirect
untouched. Verification: DB-free continuity contract 12/12 PASS;
planning contract 21/21, adapter contract 26/26, operator recording
56/56 rerun PASS; PHPStan/CS/gates PASS. Runtime route assertion S1b
added to the prepared coverage probe (unexecuted, pending consolidated
authorization). Publication: local only, separate from the unpublished
planning range; remote remains 64ee0819.

## Draft Editing Slice + Cancellation Findings + QC Coordination Proposal (2026-12-26, Planner assignment dfa91422)

### Draft editing contract (established, then implemented locally)

Store policy (ProductionPlanPolicies::canEdit) permits row edits except
Completed/Closed/Cancelled; ProductionPlanService::update enforces
pinned-field immutability (IPM-pinned: product/planned_qty/org/mold
immutable) and hooks. No dedicated edit permission exists in the ACL
catalog; the established /u mutation authority is operatorScope
can_mutate + record scope/org/lock (same authority family as create/
status/record). Admin controller additionally gates by roleSlug=admin —
a UI/controller restriction, not the service contract. Slice eligibility
(Planner-agreed): operational Draft + workflow draft + unlocked +
unpinned (mold_revision_id empty) — submitted/approved/released/
execution-stage and IPM-pinned plans excluded. Permitted fields:
plan_date (strict Y-m-d), planned_qty (>0, 2dp — service pinned guard
still applies), machine_id (change requires authorizeOperatorCreate
admission for the new machine against the plan product), notes
(<=1000 chars). Protected: workflow/approval/org/coverage/shortage/
actuals/release — service builds the update array itself from the
whitelist only. Persistence via ProductionPlanService::update with
lifecycle audit (ACTION_UPDATED diff), CoverageService recalculation,
HandoffEngine sync (mirrors admin update). Route POST
/u/production/plan/edit (resolver+CSRF+exact redirect; old input
preserved in session on failure, repopulated in the row edit form).
Editing never transitions workflow/operational state.

Verification: DB-free draft-edit contract 33/33 PASS; planning contract
21/21, operator recording 56/56 rerun PASS; PHPStan [OK]; CS clean;
architecture gates PASS. Prepared NOT executed:
probe_planning_draft_edit_route_database (selector planning-draft-edit;
E1-E11 incl. crafted governance fields, foreign machine, locked,
submitted, pinned, CSRF) — proposed addition to pending consolidated
authorization. Browser unverified.

### Cancellation findings (§8, not implemented)

Registry cancel exists (from draft/submitted/hold, permission
workflow.production_plan.cancel, approval_required) and the engine
writes workflow_state=cancelled + approval Draft (compatibility
default) — but operational status is NOT synced (remains Draft), so a
workflow-cancelled plan would still surface in the Draft queue partition
(inert: can_submit false). Cancellation is therefore only partly
independent of the release decision: workflow-side contract exists,
operational consequence (status Cancelled sync + queue exclusion +
started-plan effects) needs the same sync decision class as release.
Recommended subsequent bounded assignment after Owner release decision:
engine cancel + operational status sync for Draft/Submitted only,
approved/released excluded until lifecycle decision covers them.

### QC coordination proposal (§9, bounded, not implemented)

Facts: QcEntryRecordingService::recordExactInspection already persists
qc_plan_id when supplied (>0 → linked, else NULL); the operator path
hardcodes 0. QcLeader RunNow remaining = planned − SUM(checked_qty by
qc_plan_id) over ALL linked entries (exact or admin-contextual), so a
linked exact recording legitimately decrements remaining with NO status
invention. Admin updateQcProgress is a separate contextual mode
(production_entry NULL + ownership markers + qc_plans status writes) —
not to be reused for operator recording. Proposal (one coherent slice):
propagate validated qc_plan context — /u/qc RunNow row links to the
exact production-entry recording surface carrying qc_plan_id; record
route validates plan exists, product matches the entry product, org
matches via product, actor part scope (existing guard), plan not
terminal; recordOperatorQcInspection passes the validated id into the
existing recording service. qc_plans.status is NOT auto-changed by
exact recording (verify/approve lifecycle remains the gated qc_status
actions). Acceptance: disposable probe (pending authorization) —
linked recording decrements RunNow remaining, foreign/mismatched plan
rejected, unlinked recording behavior unchanged, governance path
preserved. Alternative rejected: reusing admin contextual writer in /u
(creates entry-less records, bypasses exact-entry traceability).

### State

All planning/continuity/edit commits remain LOCAL and unpublished
(remote 64ee0819); release implementation remains Owner-blocked
(exact decision recorded previously); consolidated disposable
authorization still pending (additions: planning submit, queue
visibility, draft edit; QC linkage when proposed slice is agreed).

## Draft-Edit Clarifications + QC Plan Linkage (2026-12-26, Planner assignment 95720729)

### Draft editing authorization equivalence (source clarification)

can_mutate (operatorScope: production_operations/coordination/planning/
admin profiles or production_leader role) is the established /u mutation
authority for plan creation, status ops, submission and recording;
store policy canEdit is status-based with no permission dimension; the
admin controller's roleSlug=admin gate is an admin-surface restriction,
not a service contract. No capability-catalog entry distinguishes Draft
editing from those sibling mutations. Remaining ambiguity recorded as
exact Owner question: "Should production leaders holding operator
mutation authority edit unsubmitted Draft plans in /u, or is plan
editing reserved to admin-role actors as in the admin controller?"
Implementation retained LOCAL/unpublished pending that answer; no
published privilege broadening occurred.

### Draft editing transactional integrity (hardened locally)

updateOperatorDraftPlan now re-reads the row FOR UPDATE inside a
transaction (eligibility + validation under lock, recording-service
pattern), commits before audit/coverage/handoff, and logs post-commit
follow-up failures without flipping the response to failure (previously
an audit failure after persistence would report failure for a committed
edit). Residual gap recorded: cooperating writers that do not take the
row lock (engine transitions fetch-then-update without FOR UPDATE)
cannot be fully serialized against; eligibility is re-read under lock
immediately before write, narrowing the window. Concurrent-submit
runtime behavior remains a disposable-qualification scenario.

### QC-plan linkage contract (implemented locally)

Relationships: qc_plans.product_id (NOT NULL) is the authoritative
product identity (org derives via product, matching
MaterialMappingReadService/DailyOrders contracts); qc_plans also carries
daily_order_id and production_entry_id contextual identities (both
nullable). Linkage admission (fail-closed, evaluated in targeting read
AND revalidated under qc_plans row lock inside the recording
transaction): plan exists; plan product == locked entry product;
plan.production_entry_id empty or == recording entry; plan not terminal
(closed/completed/cancelled excluded, mirroring RunNow); when
daily_order_id set, locked production plan must reference that DailyOrder
(bench reference contract). Explicit invalid linkage throws — never
silently records unlinked. Absent qc_plan_id preserves legacy unlinked
recording exactly. Recording never writes qc_plans.status (no implicit
verify/approve/complete); workload change is purely the existing
aggregation: remaining = planned - SUM(checked_qty by qc_plan_id) over
ALL linked entries regardless of inspection status (existing semantics,
recorded defects: governance-rejected entries still count; cumulative
checked may exceed plan target and remaining floors at 0 in display;
multiple inspections per entry permitted subject to submission-token
replay protection). Interface: RunNow rows resolve a production plan
(pinned entry -> latest linked entry -> daily-order referencing plan)
and link with qc_plan_id context; production record form carries the
hidden context with a localized label; composer passes validated-int
qc_plan_id; route preserves it in failure old-input. Multi-tab note:
session token map is per-session; created-plan/QC context values are
server-side session data, links remain admission-checked at use.

Verification: DB-free QC linkage contract 20/20 PASS (incl. draft-edit
transaction assertions); existing operator-recording probe updated for
the superseded no-contextual-action assertion and passing 56/56; QC
integrity 59/59, replay 21/21, admin scope 24/24 rerun PASS; planning
21/21, continuity 12/12, adapter 26/26 rerun PASS; PHPStan [OK]; CS
clean; gates PASS. Prepared NOT executed:
probe_qc_plan_linkage_route_database (L1-L8: linked persistence +
remaining decrement, unrelated-plan isolation, foreign/mismatch/
terminal/missing/other-entry/malformed rejection, unlinked preserved,
replay) — proposed addition to pending consolidated authorization.
Browser unverified.

### QC coordination workspace proposal (§10, next milestone)

From the audit + this slice: (1) render Pending detail rows (currently
KPI-only; service already computes pending product+date aggregates);
(2) Ready-to-Dispatch detail rows (service computes ready set);
(3) remaining-qty + checked/pass/fail visibility on RunNow rows
(service already computes them; view hides them); (4) failed-row
contextual links into exact production context (recorded-entry/QC
evidence surfaces exist). One bounded slice: detail tables +
remaining visibility + record-inspection links on RunNow/Pending rows
reusing existing service fields — no new dashboard, no status changes.

## QC Coordination Visibility + Aggregation Research + Proposals (2026-12-26, Planner assignment 1d58e565)

### Dataset contracts (existing services, now rendered)

- RunNow (fetchRunNow): qc_plans open (non-terminal) with planned_qty;
  checked/pass/fail = SUM over qc_entries grouped by qc_plan_id with NO
  status filter (all recorded evidence counts); remaining =
  max(0, planned-checked). Columns now rendered: Planned, Checked,
  Remaining, Pass, Fail + status/date + record-inspection link (linked
  slice). Zero remaining is explicitly NOT labelled approved anywhere.
- Pending (fetchPendingQc): production_entries with good_qty > checked
  aggregated by product+production_date (all qc_entries statuses);
  fields production_entry_id/plan id/date/good/checked/pending/overdue.
  Rendered with exact-production-context link when plan identity exists;
  no qc_plan linkage implied (pending is entry-based, not plan-based).
- Ready-to-Dispatch (fetchReadyForDispatch): qc_entries with recorded
  pass_qty > dispatched_qty (dispatch_entries grouped by qc_entry_id),
  status not cancelled; approval_status is NOT consulted — meaning is
  exactly "recorded QC pass not yet dispatched"; rendered with that
  label note and daily-order navigation only. No dispatch action implied.
- Failed (fetchFailedQueue): qc_entries fail>0 or status recheck/failed/
  hold; now carries resolved production_plan_id (direct column first,
  then qc-plan resolution) for exact-context navigation; unresolved rows
  render without link rather than a product-matched guess.
- Counts/KPIs derive from the same datasets (KPI = dataset counts,
  service LIMIT 200; view displays first 20 with explicit truncation
  note). Empty states per section distinguish no-work from the global
  unavailable/error branch.

### Rejected-evidence aggregation research (§2)

No existing authoritative aggregation excludes governance-rejected or
cancelled inspections: DemandExecutionService pass sums (by day),
qcCheckedQty, MachineLeader qc_agg (by plan) and RunNow checked sums
ALL aggregate qc_entries without status/approval filters. Recorded
quantities are the codebase-wide convention; governance approval is a
separate state dimension never folded into quantity sums. Correction
candidate recorded (exclude approval-rejected/cancelled entries from
workload/pass aggregates) as separate Owner/semantics decision — NOT
changed here; UI labels now state recorded-vs-approved accurately.

### Draft-edit residual risks (§3, recorded)

Admin update has the same post-commit follow-up pattern (direct UPDATE,
then audit, coverage recalc, handoff — no transaction; recalc failure
flashes err after persistence; audit failure would surface as error
post-commit). Reconciliation: coverage recalculation is recomputed from
sources (idempotent, rerunnable); handoff sync derives from plan state
(rerunnable); audit log is append-only (a lost event is not
auto-recreated — gap is detectable via updated_at/state diff, not
self-healing). Operation is therefore NOT fully atomic in either path;
concurrent-writer serialization holds only among row-lock participants.
Qualification scenarios recorded: edit-vs-submit race, edit-vs-approve
race, audit failure, coverage failure, handoff failure after commit.

### Machine Leader proposal (§11, next assignment)

Service already returns next_queue[20], waiting_qc[20] (with
pending_qc_qty/qc_checked computed), run_now/delayed/risk rows and
unallocated_qc evidence (qty + record count, dropped by MachinesAdapter
today). Bounded slice: (1) adapter passes unallocated_qc through;
(2) machines view renders Next Queue and Waiting QC tables from existing
fields (product/machine/qty/date/status/pending quantities);
(3) waiting-QC rows link to exact production context
(production_plan_id) instead of bare /u/qc; (4) unallocated QC evidence
line with recorded-vs-linked wording. Phase 2 candidate: per-machine
availability evidence via existing MachineAvailabilityReadService
(read-only display; not a scheduling gate). Acceptance: DB-free
contract assertions + disposable row checks under pending authorization.

### Git integration proposal (§12, proposal only — no restructuring executed)

Unpublished range: 16 commits (planning slice1 x6 incl. semantics/
partitions, continuity x3, draft edit x3, qc linkage x4) on published
64ee0819; plus this visibility slice (3 commits) = 19. Dependency map:
- Independently publishable now (Planner review): coverage continuity
  (depends only on published coverage correction) and QC visibility
  (read-only rendering; RunNow record link degrades gracefully without
  the linkage commit's resolver). Style prerequisites already published.
- Blocked by disposable qualification: planning submit route, draft
  edit route, QC linkage route, continuity runtime S1b.
- Blocked by Owner decisions: draft editing (authorization equivalence),
  any release/approve exposure (release semantics), dispatch approval.
Smallest safe strategy: publish continuity, then QC visibility, as
separate reviewed fast-forwards extracted by cherry-pick onto the
published base (Planner-executed in a dedicated integration step);
hold planning-mutation commits until authorization + decisions land.
No cherry-pick/rebase/publication executed in this assignment.

## Pass 1 — Production leader workspace upgrade (served dev tree `ab745de5`, 2026-12-28)

Lens: a production leader working the daily queue at `/u/admin/production` (and the linked Machines/QC/Fulfillment tabs), with a read-only browser re-check and no form submissions. The served tree is the diverged dev worktree, so corrections already accepted on published main were applied to the served templates, with counterpart templates reconciled to prevent recurrence of the F30 divergence.

Findings fixed (presentation-only; no queries, authorization, routes, workflow, or persistence changes; no Core (`/app`) touch):

- Production plan rows showed the stored-default `0.00%` coverage as if calculated. Now a localized "Not calculated" indicator plus scope note in both Manufacturing and Shell production views. Coverage-risk rows (legitimate `daily_orders.coverage_pct`) are unchanged.
- Coverage KPI tiles carried no basis. Added `operator.production.kpi_scope_note` under the KPI strip (tiles = today's open orders; queue = all active plans).
- The Actions cell duplicated Status text when no transition was eligible. Now shows localized "No action available" (`operator.production.action.none`).
- QC Pending implied today-only scope. Added `operator.qc.pending_scope_note`: Pending includes carried-forward unfinished inspection work; the selected date still drives overdue classification.
- Machines Planned/Produced totals appeared to contradict row quantities. Added `operator.machines.kpi_scope_note`: totals are today-only; Running/Delayed/Shift-exception counts are defined.
- Fulfillment advertised Preparation/Dispatch create forms with no supported operator path. Replaced with the existing unavailable-action notices in the winning Manufacturing template and the Shell counterpart; handlers and routes untouched.

Localization: six new keys in `apps/Manufacturing/Resources/lang/{en,ja,ne}.php` (`operator.production.coverage_not_calculated`, `operator.production.coverage_scope_note`, `operator.production.kpi_scope_note`, `operator.production.action.none`, `operator.qc.pending_scope_note`, `operator.machines.kpi_scope_note`).

Verification (served dev tree):

- `php -l` clean on all 9 changed PHP files; `git diff --check` clean.
- Grep assertions: zero plan-row `coverage_pct` percentage displays in both production views; zero Preparation/Dispatch create form actions in both fulfillment views; all new locale keys present.
- DB-free probes: operator production authorization 44/44; QC visibility contract 25/25; KPI scope disclosure 10/10.
- `vendor/bin/phpstan analyse --memory-limit=2G`: no errors (the default 128M worker limit crashes in this tree — pre-existing environment limit, not a code error).
- Architecture gates: operator confinement PASS (19 targets), shell rendering PASS, surface contribution PASS. The Core-lock gate FAILs only on the pre-existing untracked `app/.DS_Store`; there are no tracked `app/` changes in this diff, and the file was left untouched.
- Browser re-check (read-only navigation to Production/QC/Machines/Fulfillment prepare+dispatch): "Not calculated", KPI scope note, and "No action available" present; `0.00%` absent from Production; QC Pending scope note present; Machines KPI scope note present; both Fulfillment tabs show the unavailable notice with zero create forms.

Status: Pass 1 implemented and browser-verified on the served dev tree; changes are uncommitted in the working tree (9 files; the pre-existing `storage/logs/app-lifecycle-dedupe.json` modification is untouched). Reconciliation of the diverged range with published main remains a separate integration step. Next passes: Machines availability badges in the served tree, narrow-viewport action discoverability, and authenticated acceptance once the published tree is served.

## Pass 2 — Interactive planning workspace for the selected plan (served dev tree `ab745de5`, 2026-12-28)

Lens: a production planner selecting a plan at `/u/admin/production?production_plan_id={id}` needs demand, stock, supplies, people, and machine evidence in one place to decide, then adjust the plan without leaving the workspace.

Surface-contribution intent (Manufacturing modules AGENTS.md): no new widget contribution or route is registered. The existing Production operator focus (`view_kind` queue/table, contribution-owned by Manufacturing; Manufacturing template wins resolution) gains one in-view panel: `widget_type` informative, `placement_zone` primary_work, `interaction_profiles` leader/planner operator. Mutation remains exclusively through the pre-existing `can_edit`-gated inline row editor (draft-only authority unchanged). Admin/display contributions and canonical module routes are unchanged.

Implementation:

- `ProductionOperationService::operatorFocus()` composes a `planning` payload only when an exact plan is selected: demand/stock/supply evidence from `ProductionPlanningComparisonService::forUser()` (assignment-scoped, membership-filtered; computed whenever the selected product is in assignment scope, including legacy plans) merged with the `ProductionPlanReadinessProjectionService::build()` packet when organization membership context exists (material requirements + live estimate, inventory lane, staffing lane, production capacity, machine availability/compatibility, execution/release). Read-only; grants nothing; failures fail closed to an unavailable panel note.
- `OperatorSurfaceComposer::buildProductionFocusData()` forwards the `planning` key (found during verification: the composer rebuilds the payload key-by-key).
- Operator Production view renders a "Planning workspace" panel for the selected plan: Demand and stock (overdue/in-window/later/undated buckets, planned supply, posted actual, stock/shortage observations, order coverage), Supplies and materials, People, Machine, Execution — each lane showing its authoritative state, never fabricated zeroes — plus a Current plan line and an "Adjust this plan" anchor to the queue row's existing inline editor (`plan-row-{id}` anchors added). Unselected queue view is unchanged.
- 18 new locale keys (`operator.production.planning.*`) in en/ja/ne.

Verification (served dev tree): `php -l` clean on changed files; `git diff --check` clean; DB-free probes — operator production authorization 44/44, extracted composers 51/51, QC visibility 25/25, KPI scope disclosure 10/10; PHPStan no errors (`--memory-limit=2G`; one dead `is_array` guard in the new code found and fixed at the cause); architecture gates operator confinement/shell rendering/surface contribution PASS (core-lock still fails only on the pre-existing untracked `app/.DS_Store`). Browser re-check (read-only): selected-plan panel renders all lanes; for legacy null-organization demo plans the lanes honestly report unavailable with `-` quantities (comparison returns no admitted product row; readiness requires membership context) and adjustment shows "No action available" (operator edit is draft-only) — no values fabricated. Temporary debug instrumentation used during diagnosis was removed and its log deleted.

Status: Pass 2 implemented and browser-verified on the served dev tree (uncommitted). Known limits: supplies/people/machine lanes populate only for organization-admitted plans; staffing and inventory authority lanes remain unavailable by their existing contracts; operator plan adjustment remains draft-only (planned-plan adjustment stays on the admin Production Plans workspace). Next: reconcile diverged range with published main; Machines availability badges in served tree.

## Pass 3 — Backend completion for the planning workspace (served dev tree `ab745de5`, 2026-12-28)

Missing backend/supportive work completed behind the Pass 2 panel. Presentation lanes now carry real evidence values; no Core (`/app`) changes; canonical module routes unchanged; surface intent unchanged from Pass 2 (existing Production focus, informative/primary_work, leader-planner operator).

- SBAIO staffing seam: new SBAIO-owned `StaffingAvailabilityReadService::scheduledForDate()` returns fail-closed scheduled active-staff counts (`sbaio_schedule_assignments` joined to active `sbaio_staff`, cancelled assignments excluded). SBAIO carries no organization dimension, so the count is site workforce evidence for the date — descriptive only, never sufficiency or authorization. Readiness `build()` merges a recorded count/date into `resources.staffing`; otherwise the unavailable stub stands unchanged.
- Panel evidence values: Supplies lane renders material-estimate figures (gross/net/virgin/regrind + unit) when calculated; People lane renders workforce requirement (operators/machine, operator hours from the capacity lanes) plus scheduled-staff count when recorded; Machine lane renders availability reason, observation timestamp, and open-intervention code; Execution lane renders posted-good and remaining-target quantities.
- Plan adjustment backend: operator edit extended from Draft-only to Draft + Planned (workflow draft/approved), with the same locked/unpinned/organization-membership/scope guards revalidated under the existing `FOR UPDATE` lock and canonical `ProductionPlanService::update()`. InProgress, submitted, rejected, locked, and pinned plans remain non-editable through this path. Adjustment still requires a mutating operator scope: the demo admin operator profile is read-only (`can_mutate=false`), so the demo instance correctly shows "No action available"; mutating planner scopes gain Planned adjustment, and the admin Production Plans workspace remains the planned-edit surface for admins.

Verification: `php -l` clean on all changed files; `git diff --check` clean; DB-free probes — operator production authorization 44/44, extracted composers 51/51, QC visibility 25/25, KPI scope disclosure 10/10, IPM-043 readiness projection 50/50; PHPStan no errors (`--memory-limit=2G`); architecture gates operator confinement/shell rendering/surface contribution/business-app-module PASS (core-lock still fails only on the pre-existing untracked `app/.DS_Store`). Browser re-check (read-only, no submission): panel lanes render; legacy demo plans remain honestly unavailable; planned-adjustment affordance correctly absent under the read-only demo profile.

Remaining by existing contracts (not fabricated): inventory authority lane unavailable (blocked inventory-mutation job); organization admission for legacy null-org records unchanged (strict fail-closed); SBAIO scheduled count is site-level because the SBAIO schema has no organization dimension.

Status: Pass 3 implemented and verified on the served dev tree (uncommitted, alongside Passes 1-2). Next: reconcile the diverged range with published main, then Machines availability badges in the served tree.

## Pass 4 — Leader print pack: stock, HR day/night shifts, machine assignments, production plans (served dev tree `ab745de5`, 2026-12-28)

Ground truth read first: `docs/architecture/report-resource-contract.md`, `report-runtime-contract.md`, and `report-validation-contract.md` establish that reports are module-declared `ReportResource`s (plugin.json, 8-field declarations compiled by `ModuleReportRegistryService`) consumed under ACL/wrapper confinement, with Studio ReportDesigner as governed authoring tooling only — never runtime. Existing print surfaces are admin-wrapper module views (`ProductionEntries/shift_print.php`, `ProductionPlans/print_next_two_weeks.php`, PDF plan views) with local `@page` A4-landscape styles. Design-system ground truth (`docs/identity/design-token-stabilization.md`, runtime-style contracts): Shell owns shared tokens/components and print primitives; no page-local color systems or new inline style blocks; wrapper chrome is route-driven. Because production leaders work inside the confined operator layer (`/u/*`), the pack is implemented as an operator-confined, Manufacturing-owned print section rather than a duplicate admin report route (no duplicate dashboards/routes).

Implementation (presentation + read composition only; no new routes, permissions, or Core changes):

- SBAIO: `StaffingAvailabilityReadService::scheduledStaffForDate()` returns the day/night roster for a date (name, shift time, job label) split by start hour (night = 18:00-04:59, or night-indicating shift/job label), fail-closed to unavailable. Site-level evidence only (SBAIO schema has no organization dimension).
- Manufacturing: `ProductionOperationService::leaderPrintPack(date, user)` reuses `operatorFocus()` scope/admission and assembles date-exact production plans, machine assignments grouped by machine, coverage-risk rows with their today basis, and the SBAIO roster. Read-only.
- Shell composer forwards `print_pack`/`print_date` only for a strictly validated `?print_date=` (composition only; business logic stays in Manufacturing/SBAIO).
- Operator Production view: print toolbar (date picker + Show print pack + Print button, `no-print`) and a Leader print pack section (Production plans / Machine assignments / Stock and coverage / Human resources by shift with Day/Night tables). 16 new `operator.production.print.*` locale keys (en/ja/ne).
- Shell print CSS (chrome ownership only): shared `@media print` rules hide operator chrome/toolbars (`.no-print`, `.u-header`, `.operator-subnav`, `.sidebar-toggle`), expand table wrappers, and avoid splitting cards. Published asset regenerated via `publish_registered_css.php --apply` (shell-layout only).

Verification: `php -l` clean on all changed files; `git diff --check` clean; DB-free probes — operator production authorization 44/44, extracted composers 51/51, QC visibility 25/25, KPI scope disclosure 10/10, IPM-043 readiness projection 50/50; PHPStan no errors (`--memory-limit=2G`; two dead `is_array` guards in new code found and fixed at the cause); architecture gates operator confinement/shell rendering/surface contribution/shell CSS ownership/style-chain parity/display readonly PASS (business-app-module PASS in Pass 3 run; core-lock still fails only on the pre-existing untracked `app/.DS_Store`). Browser re-check (read-only, print dialog not triggered): `?print_date=2026-12-17` renders dated plans + machine assignments + stock/HR sections with Print button; today renders honest empty states; unselected Production unchanged.

Limits (by contract/data, not fabricated): HR roster is empty for demo dates without SBAIO assignments; coverage-risk rows keep their today basis (labelled in the pack); production plans are bounded by the existing operator queue partitions; inventory authority lane remains unavailable (blocked job).

Status: Pass 4 implemented and browser-verified on the served dev tree (uncommitted, alongside Passes 1-3). Next: reconcile the diverged range with published main; consider registering the pack as a module ReportResource for the admin surface only if a second, governed print path is ever required (not duplicated by default).

## Documentation & job-queue reconciliation (Owner notice, 2026-12-28)

Ground-truth compliance for Passes 1-4 (recorded per `docs/architecture/AGENT-COMPLIANCE-CHECKLIST.md`):

- Core touched? **NO** — no `/app` changes; the core-lock gate failure recorded in Passes 1-3 was the pre-existing untracked macOS metadata file `app/.DS_Store`, now removed, and `check_core_lock_scope.sh` PASSes.
- AGENTS.md followed? **YES** — nearest owner AGENTS + engineering workspace files read before changes; Charter v1 ownership respected (Manufacturing/SBAIO own business evidence, Shell composition only, Studio untouched); Experience Composition pipeline preserved (ACL authorization unchanged, apps/modules own runtime meaning, no new ACL experience fields); Operator confinement `/u/*` preserved (all new navigation/forms stay in `/u/{user}/*`); Wrapper confinement unchanged (route-driven chrome).
- Routing: all business routes unchanged; no new routes added (print pack reuses the existing operator Production route with a validated query parameter).
- UI localization: every new user-facing string goes through `tr()` with en/ja/ne keys (Pass 1: 6 keys, Pass 2: 18 keys, Pass 3: 9 keys, Pass 4: 16 keys); no hardcoded labels added.
- Server-side security: no authorization weakened or expanded; staffing roster is exposed only inside the already-authorized operator scope and fails closed; legacy null-organization admission unchanged (fail-closed).
- Cleanup: temporary debug instrumentation removed; no orphan code added (SBAIO seam is consumed by readiness + print pack).
- Reports/design system: pack follows Report Resource/Runtime contracts (module-owned evidence, registry compilation untouched, no duplicate admin report) and design-token rules (semantic/shared Shell primitives, no page-local color systems; Shell CSS limited to print chrome rules).

Job queue (`docs/progress.yaml`) updated: umbrella blockers recorded (diverged-range reconciliation, dashboard isolation qualification authorization, published-tree browser acceptance) and three proposed follow-up jobs registered — `OH-LEADER-RECONCILE-PUBLISHED-01`, `OH-LEADER-MACHINE-BADGES-01`, `OH-LEADER-LEGACY-PLANNING-01` — mirrored in `docs/BACKLOG.md`. Register validated and `CURRENT.md` regenerated with the canonical generator.

Status: documentation and job queue reconciled to ground truths. Implementation remains uncommitted in the served dev tree pending the reconciliation job.

## Pass 5 — Inline creation evidence briefing (served dev tree, 2026-12-28)

Requirement: while creating a plan, the leader must see demand, stock, material/supplies, human resources, and machine availability without moving to different pages.

Implementation (operator Production create panel, mutating scopes only):

- `ProductionOperationService::leaderCreateBriefing(date, productId, machineId, user)` composes same-page evidence under the existing operator scope: demand/stock/shortage lanes from `ProductionPlanningComparisonService` for the selected product (assignment-scoped and membership-filtered by that service), scheduled HR day/night counts from the SBAIO seam for the selected date, and machine availability from `MachineAvailabilityReadService` for the selected machine/date (organization membership context resolved server-side; fail-closed unavailable otherwise). Every lane fails closed to unavailable evidence; nothing is fabricated.
- The create panel now starts with an "Evidence for your selections" checker (date/machine/part GET form on the same `/u/{user}/production` page): changing selections and re-checking refreshes the briefing in place, and the create form below is prefilled with the checked date/machine/part. No navigation to Coverage, Machines, Demand, or SBAIO pages is needed while creating.
- Composer forwards `create_briefing`/`create_date`/`create_machine_id`/`create_product_id` only for strictly validated same-page parameters. New locale keys `operator.production.create_briefing.*` (en/ja/ne).

Honest limits: the briefing lives inside the existing mutating-scope create section, so read-only operator profiles (including the current demo admin) do not render it — verified by browser check (page loads cleanly, section correctly absent). Material-estimate figures still require a pinned revision and therefore remain a selected-plan lane (Pass 2 panel), not a create-time lane; the briefing's supplies evidence is the comparison stock/shortage observation. Legacy null-organization products remain unavailable by the existing admission contracts (`OH-LEADER-LEGACY-PLANNING-01`).

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10; PHPStan no errors (`--memory-limit=2G`; one dead `is_array` guard in new composer code found and fixed at the cause); architecture gates core-lock/operator confinement/shell rendering/surface contribution PASS. Browser re-check (read-only navigation): Production loads cleanly with briefing parameters; create section correctly absent for the read-only demo profile.

Status: Pass 5 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 6 — Visual enrichment of the leader workspace (served dev tree, 2026-12-28)

The Production workspace now uses the existing design-system components for visual hierarchy — no new color systems, inline styles, or page-local CSS:

- Coverage KPI tiles carry icon-marked labels (📶 low coverage, ⚠️ shortage, 🔥 at-risk, 📦 overstocked) consistent with the operator sidebar iconography, and nonzero values render in tone badges (warn/danger) instead of plain numerals; zero values stay plain.
- Planning workspace, print pack, and creation-briefing lanes carry matching icon-marked headings (📶 demand/stock, 📦 supplies, 👥 people, 🛠️ machine, 🏭 execution/plans).
- Readiness lane states render as tone badges via a shared view helper (success for available/recorded/calculated/historical evidence, warn for unresolved/incomplete/not-authorized, neutral otherwise), reusing Shell badge primitives (`badge--success/warn/danger`) already used by QC surfaces.
- Shell fallback production template reconciled for the KPI strip treatment; Manufacturing template remains the resolved operator surface.

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering/surface contribution/CSS ownership PASS. Browser screenshot of selected plan #12 confirms icon-marked lanes and state badges render live (lanes honestly unavailable for the legacy demo plan; KPI badges appear only when values are nonzero).

Status: Pass 6 implemented and browser-verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 7 — Creation-time evidence interface + machine slot protection (served dev tree, 2026-12-28)

Requirement: during plan creation the leader sees demand coverage, machine, material, and HR availability together — without moving pages — and date/time cannot overlap on the same machine.

Findings before this pass: Pass 5's briefing showed lanes during creation, but nothing prevented double-booking a machine; no overlap validation existed in any create/update path, and the schema carries `plan_date` + `sequence_no` (time order) + `runtime` hours with no start-time column.

Implementation:

- Canonical guard `ProductionPlanService::machineSlotConflict()`: same machine + same date + same `sequence_no` among non-terminal plans is a slot conflict; when all runtimes are known, cumulative runtime over 24h for the machine/date is a day-overflow conflict. Enforced in service `create()`/`update()` (covering admin add and operator create/edit) and in the admin controller's direct-SQL update path with a flash/redirect. System coverage drafts (direct insert, placeholder sequence) intentionally bypass the guard and are documented as such.
- Creation briefing now includes the selected machine's schedule for the date (existing plans with sequence/qty/runtime/status) and a free/occupied slot verdict for the chosen sequence (`create_sequence_no` checker parameter). The operator create form gained Sequence + Runtime (hours) fields, forwarded through the confined create route into the canonical create path, so the checked slot is the slot actually booked.
- Admin add/edit already carried sequence/runtime fields and now enforce the same guard server-side.

Verification: `php -l` clean on all changed files; `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope 10/10, readiness 50/50; PHPStan no errors (`--memory-limit=2G`); gates core-lock/confinement/rendering/contribution PASS. Live browser test: attempting a second Machine 01 / 2026-12-28 / sequence-1 plan (plan #12 already occupies it) was rejected with "This machine already has a plan in that time slot on this date." and created nothing. A markup fault found during verification (unterminated runtime input) was repaired before this test.

Status: Pass 7 implemented and live-verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 8 — Urgent-parts prompting (served dev tree, 2026-12-28)

Requirement: parts with urgent demands or running out of stock should prompt the leader to create plans soon when none exist yet.

Implementation:

- `ProductionOperationService::leaderUrgentParts()` derives the prompt list from the authoritative comparison evidence (assignment-scoped, membership-filtered by that service): a part is urgent when it has overdue-bucket demand, a recorded shortage, or overdue/due-today urgency, **and** planned supply intention is absent or zero. Sorted overdue-first, then by shortage/demand; bounded to 8; fail-closed to an empty list. Comparison state `unavailable` yields no prompts (nothing fabricated).
- The operator Production page renders a 🚨 "Parts needing plans soon" section (only when nonempty) with part, demand qty, shortage badge, earliest-required date, and a **Create plan** action that deep-links to the same page with `create_product_id` + `create_date` prefilled and the create panel auto-opened (Pass 5 briefing then shows the full evidence inline). Read-only scopes see awareness with "No action available" instead of a dead link.
- Composer forwards `urgent_parts` (fail-closed try/catch). Locale keys `operator.production.urgent.*` (en/ja/ne).

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering/surface contribution PASS. Browser re-check on the served instance: Production loads cleanly; the section is correctly absent for the demo data (comparison returns no admitted rows — nothing fabricated).

Status: Pass 8 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 9 — Sudden-leave impact alerts (served dev tree, 2026-12-28)

Requirement: if someone takes sudden leave, impacted plans get a red alert; the leader then adjusts plans based on demand/supply or other measures.

Implementation:

- SBAIO seam extended: `staffOnLeaveForDate()` returns approved-leave staff overlapping a date (pending/draft are not absence proof); scheduled rosters/counts now exclude approved-leave staff when leave evidence is recorded (unfiltered fallback retained when the Leave table is absent).
- `ProductionOperationService::leaderLeaveAlerts()` (next-14-days window over the scoped queue): a date alerts when approved leave exists **and** available scheduled staff fall below distinct machines in use that date (conservative lower-bound staffing need, documented in code). Each impacted plan carries leave names, scheduled-available vs required counts, and an Open-plan deep link into the Planning workspace — where demand/supply evidence and adjust actions already live.
- Operator Production renders a 🔴 "Leave impact alerts" section (only when nonempty) with scheduled-vs-required danger badges and on-leave names. The creation briefing People lane also flags on-leave staff for the checked date with a danger badge. Locale keys `operator.production.leave_alerts.*` (en/ja/ne). Composer forwards `leave_alerts` fail-closed.

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering/surface contribution/business-module PASS. Browser re-check on the served instance: Production loads cleanly; the alert section is correctly absent for demo data (no SBAIO leave/schedule evidence — nothing fabricated).

Status: Pass 9 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 10 — Visual richness overhaul (served dev tree, 2026-12-28)

Owner feedback: icon additions alone do not justify visual quality. The Production workspace was restructured around the design system's rich components — still no new CSS, tokens, inline styles, or page-local color systems:

- KPI strip rebuilt as tone-coded metric cards (`coverage-kpi-strip`/`coverage-kpi-card`, the same component family as operator Coverage/QC): large values, icon-marked labels, warn/danger card tones when counts are nonzero. Shell fallback template reconciled identically.
- Planning workspace lanes are now individual `surface-card` panels (demand/stock, supplies, people, machine, execution, current plan) instead of flat text blocks, with tone state badges (Pass 6 helper) inside each card.
- Execution lane gained a headline progress figure (posted-good % of target) rendered at KPI scale from the readiness packet quantities.
- Queue Status column renders tone pills by plan status (completed success, in-progress active, planned warn, cancelled danger, draft neutral) using existing Shell badge primitives.

Verification: `php -l` clean on both templates; `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering/surface contribution/CSS ownership PASS. Browser screenshot of the selected-plan page confirms KPI cards, status pill, and carded planning lanes render live (4 KPI cards, 7 surface cards on the page; lane evidence remains honestly unavailable for the legacy demo plan).

Status: Pass 10 implemented and browser-verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 11 — Demand-gap visibility and suggested quantity (served dev tree, 2026-12-28)

Owner feedback: without proper visibility, plans cannot be created well enough to meet demand. The leader's quantity decision now has explicit gap evidence everywhere demand is shown:

- Creation briefing demand lane and selected-plan Planning panel now compute **Gap to plan = max(0, open-order demand − planned supply intention)** from the same comparison components already displayed, rendered as a headline KPI-scale figure alongside **Suggested quantity** (the gap). When either component is unavailable the gap line is omitted — never fabricated from partial evidence.
- The operator create form's Planned Qty field is prefilled with the suggested gap when the checked product has a positive gap, so the evidence-driven quantity is the default booking quantity (leader can still change it; slot guard and all authorization checks still apply on save).
- Locale keys `operator.production.planning.gap` / `.suggested` (en/ja/ne). View-only change; datasets, queries, and authorization unchanged.

Verification: `php -l` clean on both templates/locales; `git diff --check` clean; probes operator production authorization 44/44 and extracted composers 51/51; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement PASS. Browser re-check on the served instance confirms the page still loads cleanly (gap line correctly absent for demo data with no admitted comparison row).

Status: Pass 11 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 12 — Multicolored horizontal bars for demand, supplies, and plan progress (served dev tree, 2026-12-28)

Requirement: multicolored horizontal bars for demanding parts and supplies increase visibility, as do plan-progress bars.

Implementation (following the existing `data-bar-width` chart convention — fills hydrated by Shell JS, no inline styles):

- New shared Shell bar primitives in `shell-forms.css`: `.h-bar-track` + `.h-bar-fill` tone variants (`--supply`, `--gap`, `--stock`, `--virgin`, `--regrind`, `--progress`) built from semantic tone tokens; `OperatorInteractionScriptComposer` hydration extended to `.h-bar-fill[data-bar-width]`. Published CSS asset regenerated (`shell.forms` updated only).
- Urgent-parts rows (Pass 8): stacked stock (warning) + gap (danger) bar sized to demand, with the new `stock_qty` evidence from `leaderUrgentParts()`.
- Briefing and Planning demand lanes: planned-supply vs gap two-segment bars with legend badges, widths from the same comparison components as the numeric gap (Pass 11).
- Supplies lane: virgin-vs-regrind composition bar when a material estimate is calculated.
- Execution lane: progress bar at the exact posted-% figure (Pass 10).

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering/surface contribution/CSS ownership/style-chain parity PASS. Browser re-check on the served instance: Production loads with 4 KPI cards; bars correctly absent for demo data (no admitted demand/material/execution evidence — nothing fabricated). A parse fault found during verification (unbalanced `if` in the planning demand segment) was repaired and re-linted clean before this check.

Status: Pass 12 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 13 — Machines availability badges parity (served dev tree, 2026-12-28)

Completes `OH-LEADER-MACHINE-BADGES-01`: the served dev tree's Machines surface now matches published main's qualified availability implementation.

- `MachinesAdapter` ported to the published revision: bounded per-machine availability enrichment (`machineAvailabilityForRows`, max 60 distinct machines already present in scoped datasets) via the unchanged IPM-045 `MachineAvailabilityReadService` contract (organization membership context per distinct organization, fail-closed unresolved), plus the `unallocated_qc` passthrough. Display surface receives no enrichment (readonly contract preserved); evidence only — never safety certification, readiness, or authorization.
- Operator machines view gained the published badge closure and calls on Running, Delayed, and Shift-exception rows: tone badge (Available/Unavailable/Availability unknown) with reason, open-intervention code, and observation timestamp details. Locale keys `operator.machines.availability.*` (en/ja/ne).
- No new queries beyond the existing bounded enrichment (per distinct machine already in datasets, context cached per organization); no authorization, route, or schema changes.

Verification: `php -l` clean on adapter/view/locales; `git diff --check` clean; probes machine scope projection 27/27, operator machine workboard filters 24/24, operator production authorization 44/44; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/shell rendering/surface contribution/business-module PASS. Browser re-check on the served instance: Machines rows now render "Availability unknown" badges (honest unresolved for demo machines without organization evidence).

Status: Pass 13 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow. Remaining queue: `OH-LEADER-LEGACY-PLANNING-01` (Owner decision-gated) and Planner/Owner acceptance.

## Pass 14 — Legacy null-organization planning evidence (served dev tree, 2026-12-28)

Completes `OH-LEADER-LEGACY-PLANNING-01` under the Owner's completion direction, within the documented legacy read policy (index/record-admission legacy visibility: null-owned records remain visible inside assignment scope; owned organizations stay strictly membership-filtered):

- `ProductionPlanningComparisonService::forUser()` now includes legacy null-organization products (assignment-scoped) via null-safe product-scoped predicates (`OR p.organization_id IS NULL` on product/order/part-demand queries) and null-safe parity joins (`<=>`) with product-scoped null-inclusive predicates for planned-supply and posted-actual queries. A leader with zero memberships still receives legacy-only evidence (fail-closed to legacy, mirroring record admission). The admin organization-wide path (`forAdmittedOrganizations`) is unchanged: owned organizations only, null-safe joins are semantic no-ops there.
- Effect: demand/stock/urgent/briefing lanes populate for legacy records (live-verified on the served instance: demo Product 01 shows Overdue 30, Undated 10, Planned supply 50, Gap 0, Stock recorded). Readiness supplies/people/machine lanes remain membership-context-gated and honestly unavailable for legacy plans — no admission invented there.

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10, IPM-043 readiness projection 50/50; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering/surface contribution PASS. Browser re-check: selected legacy plan #1 planning demand lane renders recorded quantities and gap 0.00.

Status: Pass 14 implemented and verified on the served dev tree; `OH-LEADER-LEGACY-PLANNING-01` claimed pending Planner review. To be committed and integrated onto published main with the standing publish flow.

## Pass 15 — Machine dashboard organization parity (served dev tree, 2026-12-28)

Owner feedback recorded: the workspace remains far from the goal despite many passes. This pass closes the next concrete integrity gap and records the remaining distance honestly.

Closed now: `MachineLeaderDashboardService::fetchPlanRowsWhere()` joins machines/products with null-safe organization parity (`m.organization_id <=> pp.organization_id`, `p.organization_id <=> pp.organization_id`), so a plan can only surface with machine/product records of its own organization (legacy null-owned rows still match null-to-null, preserving documented legacy visibility). No membership widening or narrowing; assignment scope unchanged.

Remaining distance to production-ready (not hidden): QC leader queries still lack membership admission (`qc_plans` carries no organization column, so parity joins are impossible without a product-organization admission contract — deferred to the dashboard-isolation qualification job); readiness supplies/people/machine lanes remain context-gated for legacy plans; inventory authority lane remains unavailable (blocked job); realtime endpoint remains undecided (machine/QC extractors contained/inert); authenticated browser acceptance on the published tree has not happened (served instance runs this dev tree); Planner technical acceptance and Owner acceptance are pending. Disposable two-organization qualification for Machine/QC/Assembly dashboards remains the gating evidence step.

Verification: `php -l` clean; `git diff --check` clean; probes machine scope projection 27/27, operator machine workboard filters 24/24, operator production authorization 44/44; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS.

Status: Pass 15 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 16 — Guided machine selection + material evidence at creation (served dev tree, 2026-12-28)

Requirement (focus): the leader workspace exists to create production plans; everything needed must interface during creation.

Implementation:

- **Free-machine suggestions:** when a sequence is checked, the briefing computes scoped active machines with no conflicting plan in that slot (bounded candidate scan, availability state per machine via the IPM-045 contract, context cached per organization) and renders them as clickable chips that re-check the briefing with that machine preselected — no page hunting to find a free machine.
- **Material evidence at creation:** the checker and the create form now expose Mold + Revision selects (options from the selected product's existing `mold_options`/`revision_options` payload; backend pinned-creation support already existed). When both are selected, the briefing computes a live material estimate via `MoldMaterialContextService::forRevision()` targeted at the suggested gap quantity and renders gross/net/virgin/regrind figures with the virgin/regrind composition bar in a new Supplies lane. Fail-closed to unavailable when organization context, mold, or revision evidence is absent.
- All other briefing lanes unchanged (demand/gap, HR day/night + leave, machine schedule/slot verdict). Locale keys `operator.production.create_briefing.mold` / `.revision` / `.free_machines` (en/ja/ne).

Verification: `php -l` clean on service/composer/view/locales (two markup faults found during verification — a missing closing paren in revision labels and a dead `is_array` guard — were repaired and re-linted); `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering/surface contribution PASS. Browser re-check on the served instance: Production loads cleanly (create section correctly absent for the read-only demo profile, so briefing surfaces verify for mutating scopes).

Status: Pass 16 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 17 — Creation capacity preview + earliest-required + post-create landing (served dev tree, 2026-12-28)

Focus remains plan creation. Remaining creation-time gaps closed:

- **Day-capacity preview:** the briefing checker gained a Runtime (hours) input; `leaderCreateBriefing()` now sums known runtimes of the selected machine's dated schedule and flags overflow before saving (`Day capacity exceeded` danger badge) when existing known runtime plus requested runtime exceeds 24h — mirroring the Pass 7 server guard so leaders see the block coming instead of discovering it on submit. Unknown runtimes skip the preview (cannot prove overflow).
- **Earliest-required date** from comparison urgency/coverage evidence is now shown in both the briefing and planning-panel demand lanes, so urgency timing is visible while deciding quantity/date.
- **Catalog capacity** for the selected machine (`machines.capacity_per_hour`) is shown in the briefing machine lane when recorded.
- **Post-create landing:** the confined create route now captures the new plan id and redirects to the Production page with `production_plan_id` set, opening the Planning workspace for the just-created plan immediately (previously dropped back at the unfiltered queue).

Verification: `php -l` clean on service/composer/route/view/locales; `git diff --check` clean; probes operator production authorization 44/44, extracted composers 51/51, KPI scope disclosure 10/10; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/shell rendering PASS. Browser re-check on the served instance: Production loads cleanly with KPI cards (create section correctly absent for the read-only demo profile). Locale keys `operator.production.create_briefing.day_overflow` / `.catalog_capacity` (en/ja/ne). No Core touch, no schema change, no new routes.

Status: Pass 17 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 18 — QC membership admission + governed disposable qualification (served dev tree, 2026-12-28)

Two production-readiness items closed together, because the second exists to verify the first (and caught a real regression):

- **QC leader admission:** `QcLeaderDashboardService` datasets (RunNow, Pending, Failed/Recheck, Ready-to-Dispatch, Backlog) now apply product-organization admission: owned products require membership (`eligibleMembershipsForCurrentUser`), legacy null-owned products remain visible (documented legacy policy, consistent with Pass 14), and a null user (display/legacy callers) keeps the previous unfiltered behavior (display organization policy remains the recorded unresolved Q-M3 item). Backlog uses a scalar-subquery predicate since it has no products join.
- **Auto-sequence on operator create (regression fix found by qualification):** the Pass 7 slot guard initially blocked legitimate second same-day plans because operator creates defaulted to sequence 1. `createOperatorPlan()` now assigns the next free sequence (`MAX(sequence_no)+1` for machine+date among non-terminal plans) when no explicit sequence is given; the route forwards absence as null and the form field defaults to empty ("Auto"). Explicit sequence choices remain guard-enforced.

Verification: `php -l` clean; `git diff --check` clean; DB-free probes QC visibility 25/25, QC approval 48/48, production authorization 44/44, extracted composers 51/51; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution PASS. **Governed disposable qualification:** `OH_TEST_ONLY=leader-plan-intake bash scripts/testing/run_business_integrity_regression.sh` — **188 passed, 0 failed** (SUITE PASS, cleanup=true, installed_service_preserved=true). The first run failed exactly on the auto-sequence regression above (slot conflict fatal in the probe's second same-day creation); after the fix the suite passes fully. Browser re-check on the served instance: Production loads cleanly (QC admission is server-side; demo legacy QC rows remain visible via the null-owned predicate).

Status: Pass 18 implemented and qualified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 19 — Machines dashboard membership admission (served dev tree, 2026-12-28)

Continuing autonomously on production readiness (recorded after the QC admission pass):

- `MachineLeaderDashboardService` now resolves eligible memberships once per request (null user/display keeps previous behavior) and applies the same admission contract as QC/comparison: owned machines/plans require membership, legacy null-owned records remain visible. Applied consistently to the scoped machine list, the filter machine list (`organization_id` now selected and filtered in PHP), and plan-row datasets (dated window and delayed query) via a threaded predicate. Plan rows also select `machine_organization_id` (parity with the published service, restoring correct availability context resolution for the Pass 13 badges).
- Assembly/Processing operator data still flows through the shared `ProcessingOperationService` scope model without membership admission — recorded as the next admission increment under the dashboard-isolation qualification umbrella, together with disposable two-organization qualification for Machine/QC (static/mock probes + leader-plan-intake disposable are the current evidence level).

Verification: `php -l` clean; `git diff --check` clean; probes machine scope projection 27/27, operator machine workboard filters 24/24, operator production authorization 44/44, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution PASS. Governed disposable `leader-plan-intake` re-run: **188 passed, 0 failed** (cleanup=true, installed preserved).

Status: Pass 19 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 20 — Assembly/Processing membership admission (served dev tree, 2026-12-28)

Completes the dashboard admission family (QC Pass 18, Machines Pass 19):

- `ProcessingOperationService` resolves eligible memberships once per projection (null user/display/legacy callers keep previous unfiltered behavior; failures fail closed to legacy-only) and applies the same owned-or-legacy product-organization predicate to: the operator focus product selector, assembly demand rows, QC plan rows; and the admin `build()` datasets — coverage rows (daily-order demand), assembly plans, QC plans, plus their summary maps. SQL datasets predicate on the joined `products.organization_id` (scalar subquery where there is no products join); assembly-plan datasets, whose rows come from `AssemblyPlanService::listPlans()` without an organization column, are filtered in PHP by one batch product-organization lookup (missing product = legacy, kept).
- `AssemblyAdapter` applies the same predicate to both the KPI summary and entry list queries (summary gains the products join); null user keeps previous behavior.
- Parameter-ordering hazard caught in review: QC-plans organization parameters are appended after part-scope parameters to match SQL placeholder order.

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44, QC visibility 25/25; processing-scope probe 33/35 and assembly-QC-scope probe 21/22 — both failure sets verified identical on the clean tree (pre-existing, not introduced by this change). PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved).

Status: Pass 20 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 21 — Dispatch leader membership admission (served dev tree, 2026-12-28)

Operator-adapter audit after Pass 20 found the Dispatch leader dataset still without organization admission (Coverage and Materials already had it; DailyOrders/Demand/WorkSummary remain unaudited/under their own contracts and are recorded below):

- `DispatchLeaderDashboardService` datasets (ReadyNow, BlockedHold, PartialQueue, AgingOverdue, BacklogByDueDate, TodayReleaseCandidates) now apply the same owned-or-legacy product-organization predicate as QC (Pass 18): owned products require membership, legacy null-owned products remain visible, null user (display/legacy callers) unchanged. Backlog uses a scalar-subquery predicate since it has no products join. Organization parameters are appended after part-scope parameters in every fetcher to match SQL placeholder order (SELECT-clause date placeholders precede the WHERE scope predicates in fetcher params).
- Remaining unaudited operator surfaces recorded, not silently included: `DailyOrdersAdapter` (no user parameter at all; caller is `OperatorSurfaceComposer`), `DemandAdapter`/`PartsMasterSnapshotService`, and `OperatorWorkProcessSummaryService` — each needs its own contract decision (identity threading + legacy policy) before admission. Disposable two-organization qualification for the dashboard family remains queued.

Verification: `php -l` clean; `git diff --check` clean; probes dispatch continuity 48/48, operator production authorization 44/44, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved).

Status: Pass 21 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 22 — DailyOrders operator membership admission (served dev tree, 2026-12-28)

- `DailyOrdersAdapter::getData()` gains an optional authenticated-actor parameter (null = legacy unfiltered for non-operator callers). With an actor, it resolves explicit-actor memberships (`eligibleMembershipsForUserId`) and applies the shared `indexOrganizationPredicate` on the products join — the CoverageAdapter fail-closed pattern: malformed actor = no rows, non-ok evidence = legacy-only, owned foreign-organization orders excluded. The existing LEFT JOIN population is preserved (orphan orders have no product organization and keep legacy visibility).
- `OperatorSurfaceComposer::buildOrdersFocusData()` now threads the authenticated Shell actor into the adapter (generic data threading only; Shell owns no admission logic).

Verification: `php -l` clean; `git diff --check` clean; probes operator production authorization 44/44, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved).

Status: Pass 22 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 23 — Demand snapshot membership admission (served dev tree, 2026-12-28)

- `PartsMasterSnapshotService::build()` (Products-owned; callers: `DemandAdapter`, `ProductsController`, `ProductWidgetRegistry`) now applies organization admission in `baseRows()` when an actor is identified (userId > 0): explicit-actor memberships via `eligibleMembershipsForUserId` + shared `indexOrganizationPredicate` on the products alias. Legacy NULL-owned parts keep interim visibility; non-ok evidence fails closed to legacy-only; resolution failure = legacy-only. Unidentified actor (userId 0) keeps previous behavior. This also constrains the `scope=all` and top-risk fallback populations, which previously drew from the global parts master.
- `OperatorWorkProcessSummaryService` remains the last unaudited operator summary surface (next contract increment).

Verification: `php -l` clean; `git diff --check` clean; probes operator parts scope 14/14, operator parts search filter 18/18, operator production authorization 44/44, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved).

Status: Pass 23 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 24 — WorkProcessSummary admission audit (served dev tree, 2026-12-28; docs-only)

- `OperatorWorkProcessSummaryService` performs no direct queries: it summarizes only the `ProcessingAdapter::getData()` projection, which delegates to `ProcessingOperationService::operatorFocus()`. Pass 20 applied owned-or-legacy product-organization admission inside that projection (product selector, assembly rows, QC rows), so this summary surface inherits admission transitively. No code change in this pass; the audit conclusion is recorded so the surface is not listed as unaudited. The operator adapter family audit is now complete: Coverage (pre-existing), Materials (pre-existing), QC (Pass 18), Machines (Pass 19), Assembly/Processing (Pass 20), Dispatch (published 3e3a5108, Pass 21 reconciliation), DailyOrders (Pass 22), Demand snapshot (Pass 23), WorkProcessSummary (Pass 24, transitive).

Verification: probe operator work/process summary **23/23 passed**; no code files changed (`git diff --stat` docs only).

Status: Pass 24 recorded on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 25 — Production workspace readiness honesty + KPI wiring (served dev tree, 2026-12-28)

Functional/visual improvement pass on the leader Production workspace:

- **Honest readiness state:** `ProductionOperationService` now stamps `planning.readiness_state` (`legacy_plan` / `membership_required` / `admitted`). For legacy null-organization and membership-non-admitted selected plans, the Planning workspace previously rendered Supplies/People/Machine/Execution cards with misleading `unavailable` badges (empty resources). It now renders one explicit note card (localized en/ja/ne) explaining readiness needs an admitted organization context while demand/stock evidence remains available. Admitted plans render all lanes unchanged. No admission boundary weakened: readiness projection still requires organization membership context.
- **KPI wiring:** the KPI strip gains 🚨 urgent-parts and 🔴 leave-alert cards (danger tone, anchor links to `#productionUrgentPanel` / `#productionLeavePanel`, sections given matching ids) whenever those payloads are non-empty — previously these only appeared as mid-page sections with no at-a-glance count.
- New localization keys (en/ja/ne): `operator.production.planning.readiness_legacy`, `.readiness_legacy_note`, `.readiness_membership`, `.readiness_membership_note`.

Verification: `php -l` clean (service, view, all three lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; lang key parity 4/4 keys in en/ja/ne; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render check attempted via fetch: served instance requires authenticated session (login page returned); no browser acceptance claimed.

Status: Pass 25 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 26 — Queue to Planning workspace wiring + selected-row highlight (served dev tree, 2026-12-28)

- Every plan queue row now carries an operator-confined **Planning** action linking to `?production_plan_id=N#productionPlanningPanel` (planning section gains that anchor id) — previously the Planning workspace was reachable only via leave-alert links or post-action redirects. New localized key `operator.production.planning.open` (en/ja/ne).
- The selected plan's queue row renders with `row-selected` styling, and `:target` rows (e.g. leave-alert "Open plan" anchors) highlight — generic table-row state primitives added beside the existing h-bar styles in `apps/Shell/styles/shell-forms.css` and published to `public/assets` via `publish_registered_css.php --apply`. CSS ownership gate passes.

Verification: `php -l` clean (view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution/shell-css-ownership/asset-registry PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 26 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 27 — Queue progress bars + coverage create-plan wiring (served dev tree, 2026-12-28)

- **Queue progress:** the queue query now LEFT JOINs a posted-good aggregate (`production_entries` grouped by plan, Posted status) as `posted_good_qty`; each queue row renders a multicolored progress bar (posted-good gradient + gap remainder) with the posted quantity. Row visibility/admission unchanged (aggregate rides the already-admitted queue rows; no entry rows disclosed).
- **Coverage wiring:** the bottom Coverage risk table gains a coverage bar per row (supply/gap fills from `coverage_pct`) and an Action column with a **Create plan** link (mutating users, known part) prefilling the create panel with that part for today — the coverage basis date — mirroring the urgent-parts prompt. Empty-state colspan updated. No new localization keys (existing `posted_good`, `common.coverage`, `common.action`, `urgent.create` reused).

Verification: `php -l` clean (service, view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution/shell-css-ownership PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 27 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 28 — Briefing auto-sequence evidence + form default alignment (served dev tree, 2026-12-28)

- The GET briefing form's Sequence field defaulted to `1`, contradicting the Pass 18 auto-sequence contract (POST form already defaults empty/Auto): checking evidence untouched submitted an explicit sequence 1, misreporting slot state and poisoning free-machine links. The briefing field now defaults empty with `Auto` placeholder, matching the create form.
- Briefing service computes `next_free_sequence` (max scheduled sequence + 1 for machine+date) and reports `slot_state = free` for auto requests (server assigns the next free slot at create); the workspace shows "Time slot is free · Sequence N (Auto)" for auto checks. Explicit-sequence slot logic unchanged.
- POST create Runtime field now prefills from the briefing `create_runtime` instead of always blank.

Verification: `php -l` clean (service, view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 28 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 29 — Create prefill robustness + print-pack progress (served dev tree, 2026-12-28)

- POST create form part prefill now falls back to the composer payload `create_product_id` (previously only `$currentQuery`), so urgent/coverage/briefing links prefill consistently regardless of view-context query availability. Machine/mold/revision already used the payload.
- Leader print pack plans now carry `posted_good_qty` (from the Pass 27 queue aggregate via `leaderPrintPack`) and render the same progress/gap bar + posted quantity in the print plans table.

Verification: `php -l` clean (service, view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 29 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 30 — Consistent post-action landing + recorded-entry quality bars (served dev tree, 2026-12-28)

- **Landing consistency:** queue Start and Complete status forms previously redirected to the bare production list (losing plan context), unlike Submit/Edit which return to `?production_plan_id=N`. All lifecycle forms now land back on the acted plan's Planning workspace (same confined redirect normalization at the shared status route).
- **Recorded-entry quality bars:** each recorded entry's Good qty cell renders a descriptive good/rejected share bar against produced qty (progress gradient + gap remainder), only when produced > 0. Descriptive ratio only; no coverage semantics implied.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 30 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 31 — Record-output landing targets the recorded plan (served dev tree, 2026-12-28)

- Queue-row Record output forms previously redirected to the currently filtered plan (or bare list), which could land the operator on a different plan's workspace than the one just recorded. They now always return to `?production_plan_id=<recorded plan>`, consistent with Pass 30 lifecycle landings.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 31 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 32 — Entry lifecycle landing wiring (served dev tree, 2026-12-28)

- Form audit found the recorded-entry lifecycle forms were the last POST forms without a landing target: the route always redirected to the bare production list. The lifecycle forms now carry `redirect_to` to the selected plan, and the Shell route honors it through the same confined `$normalizeOperatorRedirect` normalization used by sibling production POST routes (empty/invalid values keep the previous `?focus=production` fallback).
- Remaining POST forms audited: create (server-side post-create landing, Pass 17), dispatch preparation (intentional cross-workspace handoff to Dispatch with flash), all others already carry confined landings.

Verification: `php -l` clean (routes, view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, processing redirect context 21/21, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/admin-route PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 32 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 33 — Edit evidence links + queue coverage-note de-clutter (served dev tree, 2026-12-28)

- Inline Edit details now carry a **Check evidence before editing** link (localized en/ja/ne) that opens the create briefing prefilled with the row's date/machine/part, so leaders can review machine schedule/slot/material evidence before changing a plan blind. Server-side slot guard remains authoritative.
- Queue Coverage cells no longer repeat the full scope note on every row (up to 60 rows); cells show the compact "Not calculated" and the scope note appears once above the queue table. Honesty unchanged (P-K1).

Verification: `php -l` clean (view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module/surface contribution PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 33 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 34 — Overdue queue flags (served dev tree, 2026-12-28)

- Queue rows whose plan date is before today with Planned/InProgress status now render a danger **Overdue** badge beside the status (reusing the existing localized `planning.bucket_overdue` key, en/ja/ne). Draft and terminal rows are not flagged, matching the queue's past-due branch semantics. Date comparison is display-only over payload fields; no service/query change.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 34 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 35 — QC checked prefill + disposition/SLA visual evidence (served dev tree, 2026-12-28)

- Confined QC record form prefills Checked qty from the entry's good qty (when no prior submitted values exist), reducing transcription error; server guards unchanged.
- Disposition summary gains a disposed/remaining multicolored bar; handoff SLA warning/breach states render as warn/danger badges in both production-to-QC and QC-to-dispatch tracking lines.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; operator QC recording 44/45 — the single failure (confined inspection form selection assertion) verified identical on the clean tree, pre-existing and unrelated. PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 35 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 36 — Briefing machine schedule table + day runtime total (served dev tree, 2026-12-28)

- The briefing machine schedule (previously `<br>`-separated text lines) now renders as a compact table (#, Sequence, Part, Planned Qty, Runtime, Status) reusing existing localized headers, followed by the booked day runtime total (`day_runtime_total`, already supplied by the briefing service but never displayed). Display-only; schedule query unchanged.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 36 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 37 — Record remaining hint + print assignment counts (served dev tree, 2026-12-28)

- Queue-row Record output forms now show posted-good vs remaining quantities (from the Pass 27 queue aggregate) above the entry fields, so operators record against the true remaining balance. Display-only.
- Print-pack machine assignment rows show a plan-count badge per machine.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 37 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 38 — Current-plan progress + incomplete-posted badge (served dev tree, 2026-12-28)

- The Planning workspace Current plan card now shows posted-good vs remaining progress (queue aggregate, Pass 27 data) under the plan summary line.
- Recorded status summary renders incomplete posted quantities as a danger badge instead of plain parenthetical text. Display-only.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposable `leader-plan-intake`: **188 passed, 0 failed** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 38 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 39 — Disposable two-organization dashboard admission qualification (served dev tree, 2026-12-28)

First governed disposable-database evidence for the dashboard admission family (Passes 18-23 were static/mock probes + plan-intake regression):

- New suite `leader-dashboard-admission` (`scripts/testing/probe_leader_dashboard_admission_database.php`, registered in `run_business_integrity_regression.sh`): seeds organizations A/B, an A-only member actor, and A-owned / B-owned / legacy NULL-owned products with today's daily orders, then exercises the real `DailyOrdersAdapter`: A actor sees A + legacy and never B; null actor keeps legacy unfiltered behavior; malformed actor fails closed with error and no rows. **10 passed, 0 failed** (cleanup=true, installed preserved).
- Probe seeding uses PHP dates (not CURDATE()) after discovering the disposable MySQL timezone can differ from PHP by a day, which put seeded rows outside the adapter week window — recorded here so future probes do not rediscover it.

Verification: `php -l` clean (probe); `bash -n` clean (runner); `git diff --check` clean; governed suite **SUITE PASS** (10/10); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; existing `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 39 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 40 — Disposable admission coverage extended to Demand snapshot (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies `PartsMasterSnapshotService` (Pass 23): with the seeded two organizations, an identified A actor's snapshot (scope=all) contains A-owned and legacy parts and never B-owned parts; userId 0 keeps legacy unfiltered behavior. Suite now **14 passed, 0 failed**. The probe creates the minimal `user_operational_scopes` table inline (no migration exists; established probe pattern).

Verification: governed suite **SUITE PASS (14/14)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 40 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 41 — Disposable admission coverage extended to QC leader dashboard (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies `QcLeaderDashboardService` RunNow admission (Pass 18): with the platform user-context contract stubbed to unrestricted assignment, a session actor admitted to organization A sees A-owned and legacy RunNow rows and never B-owned rows; a null user keeps previous unfiltered behavior. Suite now **19 passed, 0 failed**. Probe migrations extended (production plans/entries, QC plans/entries, dispatch entries); session boots before any output to keep the governed run warning-free.

Verification: governed suite **SUITE PASS (19/19, zero warnings)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 41 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 42 — Disposable admission coverage extended to Machines dashboard (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies `MachineLeaderDashboardService` (Pass 19): seeded A/B/legacy machines with matching production plans assert that a session actor admitted to organization A sees A-owned and legacy machines (scoped list and filter list) and their RunNow plans, never B-owned machines/plans; a null user keeps previous unfiltered behavior. Suite now **26 passed, 0 failed**.

Verification: governed suite **SUITE PASS (26/26)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 42 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 43 — Disposable admission coverage extended to Assembly adapter (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies `AssemblyAdapter` (Pass 20): with the Processing assignment scope stubbed unrestricted, a session actor admitted to organization A sees A-owned and legacy assembly entries (KPI today_total = 2) and never B-owned entries; a null user keeps previous unfiltered behavior (today_total = 3). Suite now **32 passed, 0 failed**. Probe adds the access-policy stub and AssemblyEntries migrations.

Verification: governed suite **SUITE PASS (32/32)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 43 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 44 — Disposable admission coverage extended to Processing projection (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies `ProcessingOperationService::operatorFocus` (Pass 20): with assignment scope stubbed unrestricted, an A-only session actor's product selector, assembly demand rows and QC rows contain A-owned and legacy products and never B-owned products; a null user fails closed unauthorized. Suite now **38 passed, 0 failed**. Probe adds AssemblyPlans migrations (mfg_part_demands) and seeded assembly demands.

Verification: governed suite **SUITE PASS (38/38)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 44 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 45 — Disposable admission coverage extended to Dispatch dashboard (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies `DispatchLeaderDashboardService` under its published explicit-actor contract (3e3a5108): an A-only actor's ReadyNow rows contain A-owned and legacy products and never B-owned products; an unresolved (null) actor fails closed to the empty payload (no legacy passthrough, unlike the session-based surfaces). Suite now **43 passed, 0 failed**. Probe adds Ledger migrations (stock ledger join).

Verification: governed suite **SUITE PASS (43/43)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 45 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 46 — Edit form preserves current machine outside membership list (served dev tree, 2026-12-28)

- Queue inline Edit machine selects are built from the membership-filtered machine payload, which excludes legacy NULL-owned machines. Editing a legacy plan (e.g. notes only) would silently submit the first listed machine. The edit form now prepends the plan's current machine as a selected option when it is absent from the offered list, so an untouched edit round-trips the same machine (server admission remains authoritative). Display-only; no service change.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **188 passed** and `leader-dashboard-admission` **SUITE PASS** (cleanup=true, installed preserved). Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 46 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 47 — Urgent demand header honesty + roster count badges (served dev tree, 2026-12-28)

- The urgent-parts table headed its quantity column "Planned Qty" while rendering open demand quantities (`demand_qty`) — no plan exists for these rows by definition. Header now reads **Demand** (new localized key `operator.production.urgent.demand`, en/ja/ne).
- Briefing and print-pack day/night roster counts now render as badges, consistent with assignment counts. Display-only.

Verification: `php -l` clean (view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **188 passed** and `leader-dashboard-admission` **SUITE PASS**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 47 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 48 — Briefing link parameter preservation (served dev tree, 2026-12-28)

- Free-machine briefing links now carry `create_runtime`, so switching machine in the briefing does not silently reset the runtime input (day-overflow evidence stays comparable).
- Inline-edit evidence links now carry the plan's pinned `mold_id`/`mold_revision_id` (already selected in queue rows), so the briefing material estimate resolves for the exact pinned revision instead of a generic empty selection. Link-parameter wiring only; server guards unchanged.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **188 passed** and `leader-dashboard-admission` **SUITE PASS**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 48 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 49 — Disposable admission coverage extended to Coverage adapter (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies the pre-existing `CoverageAdapter` explicit-actor pattern: an A-only actor's summary counts only A-owned + legacy orders (open_orders 2, demand 20, shortage 10) and critical orders exclude B-owned products; an unresolved actor fails closed with an error state and zeroed summary. Suite now **47 passed, 0 failed**.

Verification: governed suite **SUITE PASS (47/47)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 49 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 50 — Disposable admission coverage extended to Materials adapter (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies the pre-existing `MaterialsAdapter` mapping-derived visibility: materials mapped only to foreign-owned products are excluded for an A-only actor (total_materials = own + legacy-mapped + unmapped/global = 3, low-stock rows likewise), legacy NULL-owned mappings keep visibility, unmapped materials stay global, and an unresolved actor fails closed. Suite now **51 passed, 0 failed**. With this pass the disposable two-organization evidence covers the full implemented admission family: DailyOrders, Demand snapshot, QC, Machines, Assembly, Processing, Dispatch, Coverage, Materials.

Verification: governed suite **SUITE PASS (51/51)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **188 passed, 0 failed**. Browser render remains login-blocked in this context; no browser acceptance claimed.

Status: Pass 50 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 51 — KPI anchor card + section scroll-margin polish (served dev tree, 2026-12-28)

- Pass 25 urgent/leave KPI cards render as anchors styled by the shared `coverage-kpi-card` primitive; they now explicitly suppress link underline/color so they match sibling KPI cards. Anchored workspace sections (`#productionPlanningPanel`, `#productionUrgentPanel`, `#productionLeavePanel`, `#productionCreatePanel`) gain a small scroll margin so anchor landings do not sit flush against the top edge. CSS lives with the existing row-state primitives in `shell-forms.css`; published asset regenerated via `publish_registered_css.php --apply`.

Verification: `git diff --check` clean; probes operator production authorization 44/44, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/shell-css-ownership/asset-registry/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Authenticated browser acceptance attempted via the paired browser: extension not connected (relay per browse skill; no retry loop). No browser acceptance claimed.

Status: Pass 51 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 52 — Briefing unavailable copy honesty (served dev tree, 2026-12-28)

- Briefing (pre-creation) unavailable states reused `planning.unavailable` ("...not available for this plan") although no plan exists yet in that context. Both briefing occurrences now use a dedicated localized key `operator.production.create_briefing.unavailable` ("Evidence is not available for these selections.", en/ja/ne). The Planning workspace occurrence keeps the original plan-scoped copy.

Verification: `php -l` clean (view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 52 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 53 — Create toggle initial state + per-row Edit labels (served dev tree, 2026-12-28)

- The create-panel toggle always rendered `aria-expanded="false"` even when prefill params render the panel open; initial state now matches the server-rendered panel (JS continues to update it on toggle).
- Queue inline Edit summaries now include the plan id (`Edit #N`) so repeated identical controls are distinguishable visually and to assistive tech. Display-only.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance remains outstanding (paired browser not connected); no browser acceptance claimed.

Status: Pass 53 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 54 — Localize sequence Auto placeholders (served dev tree, 2026-12-28)

- Both briefing and create Sequence inputs hardcoded `placeholder="Auto"`, and the free-slot badge hardcoded `(Auto)` — user-facing text bypassing localization. All three now use the new localized key `operator.production.create_briefing.sequence_auto` (en/ja/ne). Display-only; no behavior change.

Verification: `php -l` clean (view, lang files); `git diff --check` clean; zero remaining hardcoded Auto literals in the view; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 54 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 55 — Print pack print isolation (served dev tree, 2026-12-28)

- The leader Print button previously printed the entire workspace (forms, queue, planning, recorded entries) with only the header/actions hidden by generic print CSS. All non-print-pack workspace blocks (KPI strip, scope notes, urgent, leave alerts, create panel, queue, planning workspace, recorded entries, coverage table) now carry the existing shared `no-print` class, so browser printing emits the print pack section only. Screen rendering unchanged.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance remains outstanding (paired browser not connected); no browser acceptance claimed — print output itself needs the signed-in session to visually confirm.

Status: Pass 55 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 56 — Print color fidelity for print-pack bars/badges (served dev tree, 2026-12-28)

- Browsers strip background colors in print by default, which would blank the progress-bar fills (and badge fills) in the leader print pack. `.leader-print-pack .h-bar-fill` and `.badge` now request exact color adjustment (`print-color-adjust: exact`), scoped to the print pack so screen rendering elsewhere is untouched. Published CSS asset regenerated via `publish_registered_css.php --apply`.

Verification: `git diff --check` clean; probes operator production authorization 44/44, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/shell-css-ownership/asset-registry/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; print output itself still needs the signed-in session to visually confirm. No browser acceptance claimed.

Status: Pass 56 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 57 — Queue status filter chips (served dev tree, 2026-12-28)

- The 60-row queue had only exact-plan URL filtering. `operatorFocus` gains an optional canonical status filter (`draft`/`planned`/`inprogress`, unknown = no filter; exact-plan mode unaffected), threaded by the composer from `?plan_status=` and rendered as All Status / Draft / Planned / In Progress chips above the queue (active chip highlighted, new en/ja/ne keys `plan_filter_status.*`). Print pack calls remain unfiltered. The plan-filter probe's signature assertion was updated for the intentional optional fifth parameter (safe `''` default).

Verification: `php -l` clean (service, composer, view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39 (updated signature assertion), QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance remains outstanding (paired browser not connected); no browser acceptance claimed.

Status: Pass 57 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 58 — Filtered-empty queue message (served dev tree, 2026-12-28)

- With a status filter active and no matching rows, the queue empty state now reads "No plans with this status right now." (new en/ja/ne key) instead of implying the queue itself is empty; unfiltered empty state unchanged. Display-only.

Verification: `php -l` clean (view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 58 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 59 — Status chips hidden in exact-plan mode (served dev tree, 2026-12-28)

- Pass 57 chips rendered whenever queue rows existed, including exact-plan mode where the queue shows only the selected plan and the status filter does not apply (All Status appeared active while the queue was single-plan scoped). Chips now render only in browse mode (`production_plan_id = 0`); the coverage scope note remains. Display-only.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 59 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 60 — Localize entry lifecycle action labels (served dev tree, 2026-12-28)

- Recorded-entry lifecycle buttons rendered raw English status names (ucfirst fallback) and the section title had no translations, because `operator.production.entry_action.*` and `entry_actions.title` keys existed in no locale file (view already referenced them with English fallbacks). Added all keys to Shell en/ja/ne (where sibling `recorded.*` keys live): title + draft/open/posted/cancelled. View unchanged.

Verification: `php -l` clean (all three lang files); `git diff --check` clean; key parity 5/5 per locale; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 60 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 61 — Complete Production view localization key coverage (served dev tree, 2026-12-28)

- A full static scan of every `tr()` key in the Production view (209 static keys) found the remaining fallback-only keys: `common.action`, `select_mold`, `select_revision`, `operator.dispatch.draft_action.title`, `operator.dispatch.draft_action.submit`, and `operator.production.workflow.draft` existed in no locale file. Added all six to Shell en/ja/ne with real translations. Dynamic-prefix keys (disposition kinds, handoff states, QC actions, workflow states) verified present in all locales. Re-scan: zero missing static keys. Language files only.

Verification: `php -l` clean (all three lang files); `git diff --check` clean; key scan 209/209 resolved in en (ja/ne added in parity); probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 61 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 62 — Dynamic localization suffix audit (served dev tree, 2026-12-28; docs-only)

- Verified every dynamic `tr()` suffix family used by the Production view exists in en/ja/ne: disposition kinds (rework/reject/scrap/unknown), QC approval actions (submit/approve/reject/reopen/finalize/cancel), plan workflow states (draft/submitted/approved/rejected/reopened), and handoff stage states. Handoff stage states are exactly `entered`/`ready`/`blocked`/`released` per `HandoffBoardService::trackingStateForRow` — all keyed; engine ownership states (pending_assignment etc.) never reach these keys. No code or lang change; audit recorded so localization coverage (Pass 61 static scan) is known-complete for dynamic keys too.

Verification: enumerated suffixes checked against Shell + Manufacturing lang files for en/ja/ne (all present); docs-only diff.

Status: Pass 62 recorded on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 63 — No-JS/print bar width fallback (served dev tree, 2026-12-28)

- Production horizontal bars relied solely on JS hydration (`data-bar-width` → inline width at init): without JS, or if printing before hydration, fills rendered at width 0. All 23 bar fills in the view now also carry the same value as an inline `style="width:…%"` fallback; the existing JS hydration overwrites with the identical clamped value. Values/semantics unchanged, including print (complements Pass 56 exact-color printing).

Verification: `php -l` clean (view); `git diff --check` clean; all 23 fills converted (diff spot-checked); probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/shell-css-ownership/asset-registry/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 63 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 64 — Invalid print-date feedback (served dev tree, 2026-12-28)

- An invalid `print_date` query value was silently ignored (no pack, no message). The composer now flags `print_date_invalid` and the workspace shows a localized danger badge ("Invalid print date — pick a valid date.", en/ja/ne) beside the print controls. Valid-date behavior unchanged.

Verification: `php -l` clean (composer, view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 64 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 65 — Invalid briefing-date feedback (served dev tree, 2026-12-28)

- Mirroring Pass 64: an invalid `create_date` was silently replaced with today in the briefing. The composer now flags `create_date_invalid` and the briefing shows a localized danger badge ("Invalid date — using today.", en/ja/ne). Valid-date behavior unchanged.

Verification: `php -l` clean (composer, view, lang files); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 65 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 66 — Disposable coverage for production focus queue + payload fix (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies `ProductionOperationService::operatorFocus` queue admission and the Pass 57 status filter against the seeded plans: A actor queue contains own + legacy plans and never the foreign plan, product selector excludes foreign products, draft filter yields an empty queue, planned filter keeps admitted plans, null actor fails closed. Suite now **59 passed, 0 failed**.
- The new assertions caught a real payload gap: the authorized return shape lacked `plan_status_filter` (only the unauthorized empty shape carried it; the composer fallback masked it). Service now stamps it in both shapes. Probe stub scope now includes `machine_ids` (required by the production scope resolver).

Verification: governed suite **SUITE PASS (59/59)**; `php -l` clean (service, probe); probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 66 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 67 — Cap on-leave name lists in briefing + leave alerts (served dev tree, 2026-12-28)

- Briefing on-leave badge and leave-alert table cells imploded every on-leave name for the date; on large rosters this produces very long badges/rows. Both now show the first five names plus a `+N` remainder count. Counts unchanged; display-only.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 67 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 68 — Cap per-entry QC evidence rows (served dev tree, 2026-12-28)

- Recorded-entry QC evidence rendered every linked inspection (service bound 200/entry) with full governance forms. Display now caps at the 10 most recent inspections (traceability orders by id DESC) with a localized note when truncated (new Shell en/ja/ne key). Server-side governance unchanged for shown rows.

Verification: `php -l` clean (view, lang files); `git diff --check` clean; probes operator production authorization 44/44, QC visibility 25/25; operator QC recording 44/45 — single failure pre-existing and identical on the clean tree (verified Pass 35). PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 68 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 69 — Disposable coverage for urgent-parts evidence (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies `ProductionOperationService::leaderUrgentParts`: a seeded unplanned shortage product in organization A surfaces for the A actor, the foreign-organization product never surfaces, and an already-planned A product does not surface as urgent. Suite now **63 passed, 0 failed**.

Verification: governed suite **SUITE PASS (63/63)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 69 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 70 — Disposable coverage for leave-impact alerts (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies `ProductionOperationService::leaderLeaveAlerts` against minimal inline SBAIO fixtures (staff, schedule assignment, approved leave for today — SBAIO has no SQL migrations): with the admitted production-focus queue, the organization-A plan alerts with the on-leave staff name surfaced; a null actor yields no alerts. Suite now **67 passed, 0 failed**.

Verification: governed suite **SUITE PASS (67/67)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 70 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 71 — Disposable coverage for leader print pack (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies `ProductionOperationService::leaderPrintPack`: for an admitted A actor the date-scoped pack is available with own + legacy plans (foreign plan/machine excluded); a null actor yields the unavailable empty pack. Suite now **71 passed, 0 failed**.

Verification: governed suite **SUITE PASS (71/71)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 71 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 72 — Disposable coverage for creation briefing (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies `ProductionOperationService::leaderCreateBriefing`: auto evidence for the seeded machine/date reports a free slot at the next sequence (2), explicit sequence 1 reports occupied, comparison evidence resolves for the admitted product and is withheld for the foreign product, and a null actor yields an empty briefing. Suite now **76 passed, 0 failed**.

Verification: governed suite **SUITE PASS (76/76)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 72 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 73 — Disposable coverage for exact-plan recorded entries (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies the exact-plan recorded-entry boundary in `operatorFocus`: seeded Posted entries for the A and B plans assert that focusing the admitted plan returns ready state with only its own entry visible, while focusing the foreign plan returns denied with no entries disclosed. Suite now **80 passed, 0 failed**.

Verification: governed suite **SUITE PASS (80/80)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 73 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 74 — Disposable coverage for planning readiness states (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies the Pass 25 readiness-state contract end-to-end in the disposable database: focusing the admitted plan stamps `readiness_state = admitted`, the foreign plan stamps `membership_required`, and the legacy NULL-organization plan stamps `legacy_plan`. Suite now **83 passed, 0 failed**.

Verification: governed suite **SUITE PASS (83/83)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 74 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 75 — Disposable coverage for briefing material estimates (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies pinned mold/revision material estimates in `leaderCreateBriefing`: with demand above planned supply, an admitted combined-mode revision yields positive gross material, while a foreign mold/revision yields no estimate. Suite now **86 passed, 0 failed**. Probe adds InjectionMolding + BOM migrations and mold/revision/map fixtures. Two probe-design findings recorded: unplanned products have a null planned-supply component (target unavailable by design), and estimate readiness needs mapping qty_per_part configured.

Verification: governed suite **SUITE PASS (86/86)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 75 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 76 — Disposable coverage for briefing runtime overflow (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies briefing day-capacity evidence: with the seeded plan runtime at 23h, a 2h runtime request flags `runtime_overflow` with day total 23, while a 0.5h request fits without flagging. Suite now **88 passed, 0 failed**.

Verification: governed suite **SUITE PASS (88/88)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 76 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 77 — Disposable coverage for briefing free-machine evidence (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies free-machine slot evidence in `leaderCreateBriefing`: at the occupied seeded sequence the admitted machine is excluded from free machines; at the next sequence it appears with state `available` (fresh operational-state observation seeded). Suite now **90 passed, 0 failed**. First run honestly failed on `unresolved` states — the availability service requires a fresh operational-state observation, now seeded with a PHP-clock timestamp.

Verification: governed suite **SUITE PASS (90/90)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 77 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 78 — Disposable coverage for briefing machine/roster evidence (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies selected-machine briefing evidence: availability resolves `available` for the freshly observed admitted machine, catalog capacity surfaces (12.5/h seeded), and roster/on-leave reflect the seeded SBAIO fixtures (day roster leave-filtered to zero, one on-leave staff). Suite now **93 passed, 0 failed**.

Verification: governed suite **SUITE PASS (93/93)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 78 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 79 — Forward can_prepare_dispatch_draft through composer (served dev tree, 2026-12-28)

- Payload audit (view keys vs composer return) found `can_prepare_dispatch_draft` computed by `operatorFocus` and consumed by the recorded-entries Prepare Draft section, but never forwarded by `OperatorSurfaceComposer` — the section could never render. Composer now forwards it alongside `can_mutate`. Per-entry eligibility (`can_prepare_dispatch_draft` on each entry) was already wired.

Verification: `php -l` clean (composer); `git diff --check` clean; payload audit re-run shows zero view keys missing from the composer return; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 79 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 80 — Full aggregate gate + unit suite baseline (served dev tree, 2026-12-28; docs-only)

- Ran the full architecture aggregate (`run_architecture_gates.sh`): **ARCHITECTURE GATES: PASS** (deletion family 28/28, layout PASS with known baseline warnings only).
- Ran `composer test` (PHPUnit unit): 470 tests, **7 failures, all pre-existing and unrelated to the production workspace passes** — 6× `PlatformAnalyticsCsrfRegressionTest` (ops/analytics CSRF) and 1× `ResolvedExperienceConsumerServiceTest` view inventory. Verified identical 7 failures on a clean published-main worktree (`7fa83641`), so none were introduced by Passes 20-79. Recorded here so the baseline is known; fixing those suites is outside this milestone's ownership.

Verification: aggregate gates PASS (above); unit suite baseline documented; register validates. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 80 recorded on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 81 — Deployment readiness verification (served dev tree, 2026-12-28; docs-only)

- Ran the preferred deployment-readiness system tool (`bash scripts/system/check_deployment_readiness.sh`, read-only verify mode): **DEPLOYMENT READINESS: PASS** — architecture aggregate PASS, diff hygiene clean, generated-asset cleanliness PASS (published CSS assets current).

Verification: deployment readiness script exit PASS (output above in session); register validates. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 81 recorded on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 82 — Recorded-entry status badges (served dev tree, 2026-12-28)

- Recorded entries status cells rendered raw text while queue rows use toned badges; entry statuses now badge consistently (Posted success, Open active, Draft warn, Cancelled danger). Display-only; status values unchanged.

Verification: `php -l` clean (view); `git diff --check` clean; probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS. Governed disposables: `leader-plan-intake` **SUITE PASS** and `leader-dashboard-admission` **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 82 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 83 — Disposable coverage for exact-plan QC evidence withholding (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies exact-plan QC evidence gating: with a seeded linked inspection on the admitted entry, focusing the admitted plan without a QC leader-view ACL grant (none seeded in the disposable) returns `unavailable_under_authorization` with zero rows — fail-closed withholding rather than empty evidence. Suite now **95 passed, 0 failed**.

Verification: governed suite **SUITE PASS (95/95)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 83 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 84 — Disposable coverage for handoff/disposition withholding (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies the sibling exact-plan evidence gates on the admitted entry: without handoff-view permission the handoff state is `unavailable_under_authorization`, and disposition summary/preview keys are absent behind the QC authorization gate (the loop continues before disposition computation). Suite now **97 passed, 0 failed**. This records the current coupling honestly: disposition evidence on this surface requires QC leader-view authorization in the disposable evidence level (no ACL grants seeded).

Verification: governed suite **SUITE PASS (97/97)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 84 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 85 — Membership-filter production-focus today aggregates (served dev tree, 2026-12-28)

- Found by extending disposable coverage: `operatorFocus` today-basis KPI summary, overstock count and coverage-risk rows were assignment-scoped only, leaking foreign-organization counts and part rows (membership resolution ran after those queries and never reached them). Membership resolution now runs before those queries and all three carry the shared owned-or-legacy organization predicate (empty evidence = legacy-only, fail-closed). Suite now **99 passed, 0 failed**, including new assertions that summary tiles (4/4/4) and coverage rows exclude the foreign product while keeping admitted/legacy rows.

Verification: governed suite **SUITE PASS (99/99)**; `php -l` clean (service, probe); probes operator production authorization 44/44, operator plan filter 39/39, QC visibility 25/25; PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 85 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 86 — Disposable coverage for overstock tile filtering (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies the Pass 85 overstock sibling query: a foreign product seeded with usable stock above demand does not count in the overstock tile (0), while the admitted product overstocked the same way counts (1). Suite now **101 passed, 0 failed**.

Verification: governed suite **SUITE PASS (101/101)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 86 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 87 — Disposable coverage for no-membership legacy-only branch (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies the empty-evidence branch of the Pass 85 predicate: a seeded actor with no organization memberships sees legacy-only today counts (summary 1/1), legacy-only coverage rows, and only the legacy plan in queue. Suite now **105 passed, 0 failed**.

Verification: governed suite **SUITE PASS (105/105)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 87 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 88 — Disposable coverage for print-pack roster evidence (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies print-pack roster evidence: the admitted actor's pack carries a recorded roster whose day count is leave-filtered to zero by the seeded approved leave. Suite now **106 passed, 0 failed**.

Verification: governed suite **SUITE PASS (106/106)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 88 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 89 — Disposable coverage for exact-plan status summary + lifecycle gating (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies exact-plan recorded status summaries (seeded Posted entry counted once with posted good qty 8, not incomplete) and the lifecycle capability gate (lifecycle/QC-record/disposition keys absent on the admitted entry without QC leader-view authorization). Suite now **108 passed, 0 failed**.

Verification: governed suite **SUITE PASS (108/108)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 89 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 90 — Disposable coverage for dispatch-draft eligibility gating (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies the Pass 79 wiring at service level: without the disposition-record grant seeded in the disposable, both the focus-level `can_prepare_dispatch_draft` capability and the per-entry eligibility flag fail closed. Suite now **110 passed, 0 failed**.

Verification: governed suite **SUITE PASS (110/110)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 90 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 91 — Disposable coverage for queue setup-evidence reasons (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies queue setup-evidence reasons: the admitted unpinned plan reports `unlinked`, and the legacy row (no organization to prove membership against) reports `unauthorized`. Suite now **112 passed, 0 failed**.

Verification: governed suite **SUITE PASS (112/112)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 91 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 92 — Disposable coverage for pinned setup-evidence positive path (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies the positive setup-evidence path: with the admitted plan pinned to mold/revision and a matching `ipm-036-v1` engineering snapshot identity, its queue row resolves `ok` setup evidence with the pinned revision id. Suite now **113 passed, 0 failed**.

Verification: governed suite **SUITE PASS (113/113)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 92 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 93 — Disposable coverage for setup-evidence negative paths (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies setup-evidence negative paths on the pinned admitted plan: a snapshot whose embedded organization identity mismatches the plan reports `identity_mismatch`, and clearing the snapshot reports `missing_snapshot`. Suite now **115 passed, 0 failed**.

Verification: governed suite **SUITE PASS (115/115)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 93 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 94 — Disposable coverage for remaining setup-evidence reasons (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now qualifies the remaining setup-evidence failure reasons on the pinned admitted plan: invalid JSON reports `malformed_snapshot`, a snapshot without identity/revision reports `incomplete_snapshot`, and an unsupported contract version reports `unsupported_contract`. All eight reasons (ok/unlinked/unauthorized/identity_mismatch/missing_snapshot/malformed_snapshot/incomplete_snapshot/unsupported_contract) are now disposable-verified. Suite now **118 passed, 0 failed**.

Verification: governed suite **SUITE PASS (118/118)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 94 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 95 — Disposable coverage for assignment-scoped focus (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies assignment-scope restriction end-to-end: with stubbed scope limited to the assigned product/machine, the focus queue contains only the assigned plan, summary tiles count only assigned-product orders, and coverage rows contain only the assigned product. Suite now **121 passed, 0 failed**.

Verification: governed suite **SUITE PASS (121/121)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 95 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 96 — Disposable coverage for denied assignment scope (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies the denied-scope sentinel: with stubbed scope carrying `part_ids = [-1]` or `machine_ids = [-1]`, the production focus fails closed unauthorized with an empty queue on either dimension. Suite now **123 passed, 0 failed**.

Verification: governed suite **SUITE PASS (123/123)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 96 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 97 — Disposable coverage for malformed plan filter (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies malformed exact-plan filter handling: with `planFilterInvalid`, the authorized focus returns an empty queue with the invalid flag set and the default (empty) status filter — never an unrestricted listing. Suite now **124 passed, 0 failed**.

Verification: governed suite **SUITE PASS (124/124)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 97 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 98 — Disposable coverage for status-filter normalization edges (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies status-filter normalization edges: an unknown filter value normalizes to the empty (unfiltered) filter with the full admitted queue, and exact-plan mode ignores the status filter by design while still echoing the canonical filter in the payload. Suite now **126 passed, 0 failed**.

Verification: governed suite **SUITE PASS (126/126)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 98 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 99 — Disposable coverage for status-filter alias normalization (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies status-filter alias/case canonicalization: the spaced `in progress` form canonicalizes to `inprogress` and upper-case `DRAFT` to `draft`, both yielding empty queues against the seeded Planned rows. Suite now **128 passed, 0 failed**.

Verification: governed suite **SUITE PASS (128/128)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 99 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 100 — Disposable coverage for positive InProgress filtering (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies the positive InProgress filter path: after transitioning the seeded admitted plan to InProgress, both `inprogress` and its spaced alias select it (and not the legacy Planned row), while the planned filter no longer selects it. Suite now **131 passed, 0 failed**.

Verification: governed suite **SUITE PASS (131/131)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 100 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 101 — Disposable coverage for positive Draft filtering (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies the positive Draft filter path: after transitioning the seeded legacy plan to Draft, the draft filter selects it (and not the InProgress admitted plan), while the planned filter no longer selects it. Suite now **133 passed, 0 failed**.

Verification: governed suite **SUITE PASS (133/133)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 101 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 102 — Disposable coverage for terminal-status queue exclusion (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies terminal exclusion in queue branches: after completing the seeded admitted plan it disappears from the unfiltered queue (draft legacy remains), and the non-allowlisted `completed` filter value normalizes to unfiltered. Suite now **135 passed, 0 failed**.

Verification: governed suite **SUITE PASS (135/135)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 102 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 103 — Disposable coverage for exact-plan terminal reachability (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies exact-plan reachability for terminal plans: after completion removes the seeded admitted plan from browse queues (Pass 102), explicit exact-plan navigation still loads its queue row with ready recorded state, so completed history remains inspectable by id. Suite now **136 passed, 0 failed**.

Verification: governed suite **SUITE PASS (136/136)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 103 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 104 — Disposable coverage for cancelled-terminal handling (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies cancelled-terminal handling: after cancelling the seeded legacy plan it disappears from the unfiltered browse queue, while explicit exact-plan navigation still reaches it by id. Suite now **138 passed, 0 failed**.

Verification: governed suite **SUITE PASS (138/138)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 104 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 105 — Disposable coverage for past-due/future queue branches (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies queue date-branch partitioning: seeded past-due (yesterday) and future (tomorrow) admitted Planned plans both surface in the unfiltered queue alongside the today branch. Suite now **140 passed, 0 failed**.

Verification: governed suite **SUITE PASS (140/140)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 105 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 106 — Disposable coverage for queue branch variants (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies queue branch variants: a past-due InProgress plan stays in the past-due branch, and a future Draft plan surfaces via the any-date Draft branch. Suite now **142 passed, 0 failed**.

Verification: governed suite **SUITE PASS (142/142)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 106 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 107 — Disposable coverage for past-due Draft routing (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies past-due Draft routing: transitioning the dated admitted plan to Draft keeps it in the unfiltered queue via the any-date Draft branch (it is excluded from the past-due Planned/InProgress branch). Suite now **143 passed, 0 failed**.

Verification: governed suite **SUITE PASS (143/143)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 107 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 108 — Disposable coverage for future InProgress routing (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies the future InProgress variant: transitioning the future dated admitted plan to InProgress keeps it in the unfiltered queue via the upcoming branch. Suite now **144 passed, 0 failed**.

Verification: governed suite **SUITE PASS (144/144)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 108 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 109 — Disposable coverage for queue branch LIMIT truncation (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies per-branch bounded rendering: seeding 25 future drafts truncates the Draft branch at LIMIT 20 in the unfiltered queue (total queue ≤ 60). Suite now **145 passed, 0 failed**.

Verification: governed suite **SUITE PASS (145/145)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 109 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 110 — Disposable coverage for draft-branch LIMIT ordering (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies Draft-branch ordering under truncation: with the past-due draft plus 25 seeded future drafts, the LIMIT 20 window keeps the earliest dates (latest shown is +20d). Suite now **146 passed, 0 failed**.

Verification: governed suite **SUITE PASS (146/146)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 110 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 111 — Disposable coverage for past-due LIMIT window ordering (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies past-due branch LIMIT ordering: seeding 25 past-due Planned plans truncates the past-due window to the earliest 20 dates (latest shown −7d). Suite now **147 passed, 0 failed**. (First run exposed an assertion bug — the dated InProgress-turned-Draft plan legitimately surfaces via the Draft branch — corrected to window-date assertions.)

Verification: governed suite **SUITE PASS (147/147)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 111 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 112 — Disposable coverage for upcoming LIMIT window ordering (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies upcoming-branch LIMIT ordering: the future InProgress plan plus 25 seeded future Planned plans truncate to the earliest 20 dates (latest shown +48d). All three queue branches now have LIMIT-window ordering coverage. Suite now **148 passed, 0 failed**.

Verification: governed suite **SUITE PASS (148/148)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 112 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 113 — Disposable coverage for same-date tie-break ordering (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies within-date tie-breaking in the past-due branch window: 25 seeded same-date Planned plans fill the remaining window slots newest-id first (`ORDER BY plan_date ASC, id DESC`). Suite now **149 passed, 0 failed**. (First run honestly failed on window arithmetic — 16 earlier dates plus the pre-existing same-date row leave 4 slots, not 5 — corrected expectation to the actual contract.)

Verification: governed suite **SUITE PASS (149/149)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 113 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 114 — Disposable coverage for draft-branch same-date tie-break (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies Draft-branch same-date tie-breaking: 25 same-date drafts on the latest window date compete for the final slot, and the newest id wins (`plan_date ASC, id DESC`). Suite now **150 passed, 0 failed**.

Verification: governed suite **SUITE PASS (150/150)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 114 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 115 — Disposable coverage for upcoming-branch tie-break (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies upcoming-branch same-date tie-breaking: 25 same-date future Planned plans on the latest window date compete for the final slot, and the newest id wins. All three branches now have tie-break coverage. Suite now **151 passed, 0 failed**.

Verification: governed suite **SUITE PASS (151/151)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 115 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 116 — Disposable coverage for denied-scope briefing (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies denied-scope briefing behavior: with the `-1` part-scope sentinel the creation briefing returns empty (fail-closed), matching the focus denial semantics. Suite now **152 passed, 0 failed**.

Verification: governed suite **SUITE PASS (152/152)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 116 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 117 — Disposable coverage for machine-denied briefing scope (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies the machine-dimension denied sentinel for briefing: with `machine_ids = [-1]` the creation briefing returns empty (fail-closed), completing both denied-scope dimensions. Suite now **153 passed, 0 failed**.

Verification: governed suite **SUITE PASS (153/153)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 117 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 118 — Disposable coverage for denied-scope urgent parts (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies denied-scope urgent-parts behavior: with the `-1` part-scope sentinel, `leaderUrgentParts` yields no rows (fail-closed through the comparison scope). Suite now **154 passed, 0 failed**.

Verification: governed suite **SUITE PASS (154/154)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 118 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 119 — Disposable coverage for denied-scope leave/print (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies denied-scope behavior for the remaining composer-fed surfaces: with the `-1` part-scope sentinel, leave-impact alerts yield no rows and the print pack yields the unavailable empty state. Suite now **156 passed, 0 failed**.

Verification: governed suite **SUITE PASS (156/156)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 119 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 120 — Disposable coverage for denied-scope exact plan (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies denied-scope exact-plan behavior: with the `-1` part-scope sentinel and an explicit plan id, the focus fails closed unauthorized with the not-selected recorded state and empty queue. Suite now **157 passed, 0 failed**.

Verification: governed suite **SUITE PASS (157/157)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 120 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 121 — Disposable coverage for scoped-out exact plan (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies assignment-scoped exact-plan denial: with scope restricted to another product, focusing the foreign plan denies recorded entries and leaves planning empty. Suite now **158 passed, 0 failed**.

Verification: governed suite **SUITE PASS (158/158)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 121 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 122 — Disposable coverage for machine-scoped-out exact plan (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies machine-dimension scoped-out exact-plan denial: with machine scope restricted to the admitted machine, focusing the foreign plan denies recorded entries while comparison planning still stamps `membership_required`. Suite now **160 passed, 0 failed**.

Verification: governed suite **SUITE PASS (160/160)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 122 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 123 — Disposable coverage for admitted-plan machine-scope downgrade (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies machine-scope downgrade on the admitted plan: with machine scope restricted to the foreign machine, recorded entries deny and the planning readiness state stays `membership_required` even though the organization is admitted (the admitted readiness block requires machine scope). Suite now **162 passed, 0 failed**.

Verification: governed suite **SUITE PASS (162/162)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 123 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 124 — Disposable coverage for admitted-plan product-scope denial (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies product-scope denial on the admitted plan: with part scope restricted to the foreign product, recorded entries deny and planning stays empty (the comparison block requires product scope) even though the organization is admitted via membership. Suite now **163 passed, 0 failed**.

Verification: governed suite **SUITE PASS (163/163)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 124 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 125 — Disposable coverage for legacy-plan scope denial (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies legacy-plan scope denial: machine-scoped-out legacy plan denies recorded entries while comparison planning still stamps `legacy_plan`; product-scoped-out legacy plan denies entries and leaves planning empty. Suite now **165 passed, 0 failed**.

Verification: governed suite **SUITE PASS (165/165)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 125 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 126 — Disposable coverage for malformed assignment scope (served dev tree, 2026-12-28)

- The governed `leader-dashboard-admission` suite now also qualifies malformed-scope fail-closed behavior: mixed denied sentinel (part or machine dimension), zero id, non-numeric id, and a missing scope dimension all resolve to a null scope, so the focus returns unauthorized with empty queue/coverage and the not-selected recorded state. Suite now **170 passed, 0 failed**.

Verification: governed suite **SUITE PASS (170/170)**; `php -l` clean (probe); PHPStan no errors (`--memory-limit=2G`); gates core-lock/operator confinement/display readonly/business-module PASS; `leader-plan-intake` re-run **SUITE PASS**. Browser acceptance retried once: paired browser still not connected; no browser acceptance claimed.

Status: Pass 126 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 127 — Browser walkthrough (in-app browser, served dev tree) + queue table width fix (served dev tree, 2026-12-28)

Browser evidence (served dev tree `402a3ffd` + this pass's working changes at `https://odarehub.local.com/u/admin/production`, via the OpenCode in-app browser; the paired browse profile remains disconnected — status `paired-offline`):

- Page loads with no application console errors. KPI strip, date/print-pack form, status chips, queue (12 demo plans), and coverage-risk table render. Draft chip filters to the single Draft plan; the row Planning link opens the planning workspace (demand/stock evidence, legacy-readiness note, current-plan progress bar); `?print_date=2026-12-28` renders the leader print pack with Print button.
- The signed-in `admin` actor renders read-only (`can_mutate=false`): create panel, row mutation actions, and recorded-entry forms are hidden by assignment gating, by design. Mutation acceptance therefore still needs an actor holding the production assignment profile.
- Remaining console noise: realtime WebSocket handshake 404 retries (`/operator/{user}/production`) — the previously recorded pending realtime endpoint decision; unchanged by this pass.
- Visual defect found: at tablet width the queue table crushed to its container (computed `min-width:100%`), defeating the shared `.recent-focus-table{min-width:760px}` primitive — plan dates wrapped mid-value at hyphens.

Fix (architecture law: Shell owns the shared table primitive; Manufacturing owns its queue-cell presentation):

- `apps/Shell/styles/shell-forms.css` + `shell-layout.css`: generic `:is(...-table-wrap) > table` overrides now exclude `.recent-focus-table`, restoring the intended 760px min-width (wrap already scrolls horizontally). Registered CSS republished to `public/assets/apps/shell/...` (verify rc=0).
- `apps/Manufacturing/Views/operator/production.php` + `apps/Manufacturing/styles/manufacturing.css`: queue plan-date cell carries `.mfg-plan-date-nowrap` so `YYYY-MM-DD` never hyphen-wraps. CSS republished likewise.

Verification: in-browser after fix — computed table `min-width:760px`, table 760px inside 676px wrap (horizontal scroll), date cell `white-space:nowrap`, date text on one line; gates core-lock/operator confinement/display readonly/business-module/shell-CSS-ownership/asset-registry/style-catalog/platform-registry/style-chain/shell-consumption PASS; PHPStan no errors (`--memory-limit=2G`); disposable suites `leader-plan-intake` and `leader-dashboard-admission` (170/170) PASS. This is served-dev-tree browser evidence, not published-main acceptance.

Status: Pass 127 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 128 — Realtime client session circuit breaker (served dev tree, 2026-12-28)

- Browser follow-up to Pass 127: the operator realtime client restarted a fresh WebSocket attempt storm (404 handshake retries + `[OperatorRealtime] Error` console spam) on every auto-refresh reload of every eligible operator page, including Production, because the `/operator/` endpoint decision remains pending in this environment.
- Fix (`public/assets/operator-realtime.js`, Shell-owned; bootstrap cache-busted to `?v=2` in `OperatorSurfaceComposer`): once reconnect attempts are exhausted, the client records a per-user/view session-storage circuit breaker and enables the existing auto-refresh fallback; later `connect()` calls in the same tab session return immediately with no WebSocket attempt. A successful connection clears the breaker. Connection-lifecycle `console.error`/`warn` spam downgraded to `debug`/`warn`-once; the credential-bearing URL redaction is unchanged.
- Subnav tour on the served tree confirmed Parts/Orders/Demand/Coverage/Machines/Materials all render with data (read-only for the admin actor).

Verification: in-browser on the served tree — v2 asset served, breaker set blocks `connect()` with 0 new WebSocket attempts, clear removes it, meta-refresh fallback present; `node --check` clean; Shell diagnostic-redaction probe **89/89 PASS**; PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. The browser's own per-attempt WebSocket failure line remains until the endpoint decision lands, but attempts now stop after the first exhausted storm per tab session. Served-tree evidence only.

Status: Pass 128 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 129 — Date-cell nowrap across Demand/Orders/Coverage (served dev tree, 2026-12-28)

- Browser tour of the related surfaces found the same hyphen-wrap defect fixed for the Production queue in Pass 127 also present in the other Manufacturing operator tables: Demand target dates and Orders order/required dates split across two lines mid-value (verified by DOM range line counts on the served tree). Orders date filtering itself works (8 rows for the week of 2026-12-20 vs the honest empty state for today).
- Fix: date cells in `demand.php` (target_date), `orders.php` (order_date, required_date), and `coverage.php` (due_date, both tables) now carry the existing Manufacturing utility class `.mfg-plan-date-nowrap` from Pass 127. No CSS change needed; the datetime cell (clean break at its space) is intentionally left wrapping.

Verification: in-browser on the served tree — all sampled Demand/Orders/Coverage date cells compute `white-space:nowrap` and render on one line; PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Served-tree evidence only.

Status: Pass 129 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 130 — Localize machine-availability reason/state tokens (served dev tree, 2026-12-28)

- Browser tour of Machines/Materials/Parts found the Machines page leaking the raw system token `organization_context_unavailable` under machine names (badge detail renders `evidence['reason']` verbatim), and the same raw-token pattern in Production machine evidence (briefing state/reason, planning machine detail, readiness-lane badges, stock/shortage state parentheticals) — violating UI localization compliance (en/ja/ne surfaces must not show raw codes).
- Fix: added 9 `operator.machines.availability.reason.*` keys and 9 `operator.production.planning.state.*` keys to Manufacturing lang files (en/ja/ne, parity-checked 18/18 in all three). `machines.php` badge detail, Production briefing machine state/reason, planning machine detail, `$planBadge` lane states (closure now binds the view translator), and stock/shortage states all render through `tr()` with the raw code only as the fallback for unmapped future codes. Operator-entered intervention/disposition reason codes (data, not system tokens) remain verbatim by design.

Verification: in-browser on the served tree — Machines page shows "Organization context unavailable" (raw token absent), Production planning workspace renders with localized "Recorded" stock state and no fatal from the badge closure; Materials/Parts render clean (no bad links, no non-realtime console errors); PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Served-tree evidence only. [i18n: clean]

Status: Pass 130 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 131 — QC date-cell nowrap (served dev tree, 2026-12-28)

- Browser tour of the remaining related surfaces (Dashboard, QC, Assembly, Processing, Dispatch, Preparation) found no escaped operator links, no raw-token leaks, and no non-realtime console errors; the one visual defect was QC plan/production dates hyphen-wrapping mid-value next to the Overdue badge (3-line cells), the same defect class as Passes 127/129.
- Fix: QC Run-Now `plan_date` and Pending `production_date` cells in `qc.php` now wrap the date text in `span.mfg-plan-date-nowrap` (badge still wraps cleanly to its own line; the datetime `updated_at` cell breaks cleanly at its space and is left as-is).

Verification: in-browser on the served tree — all sampled QC date spans compute `white-space:nowrap` and render on one line; PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Served-tree evidence only.

Status: Pass 131 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 132 — Primary button legibility (served dev tree, 2026-12-28)

- Tour of Dashboard/Assembly/Processing/Dispatch/Preparation/Handoff/Critical found no escaped links, raw tokens, date wraps, or console errors. One visual defect: primary Apply buttons on Assembly/QC rendered washed-out (computed text color `rgba(44,114,240,0.36)`) and tiny, reading as disabled — the button is enabled and the date-range change works (`?date_range=7d` verified).
- Root cause: `.btn-primary` text color reused the translucent `--style-active-border` token. Fix: Shell primitive now uses solid `var(--accent)` for text (border/background keep the active tokens); registered CSS republished (verify rc=0). Assembly/QC Apply buttons also lacked the base `btn` class (no padding/min-height); both now use `btn btn-primary`.

Verification: in-browser on the served tree — Assembly Apply computes `rgb(31,94,207)`, 42px height, 9px/12px padding, and renders as a proper primary button; PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Served-tree evidence only.

Status: Pass 132 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 133 — Localize Parts-detail supply codes + Preferences Save sizing (served dev tree, 2026-12-28)

- Parts detail tour found Context > Supply rendering raw system codes (`in_house`, `via_ipm`) verbatim — the same localization-leak class as Pass 130. Production invalid-param handling verified honest in the same tour (invalid print-date badge; malformed `production_plan_id=abc` shows “The selected production plan is not available.” with Clear filter; missing plan shows the unavailable-evidence state; bogus status falls back to All).
- Fix: 9 lang keys (`operator.parts.detail.supply_mode.*` for in_house/third_party/hybrid; `fulfillment_mode.*` for via_ipm/direct_supplier/mixed/company_to_destination/third_party_to_company_to_destination/third_party_to_destination) added to Shell en/ja/ne (parity-checked 9/9; vocabularies from Products supply/fulfillment option maps). `parts-detail.php` renders both fields through `tr()` with the raw code only as unmapped fallback. Also the Preferences Save button had the same bare-`btn-primary` sizing defect fixed for Assembly/QC in Pass 132; it now carries the base `btn` class. [i18n: clean]

Verification: in-browser on the served tree — Parts detail shows “In-house”/“Via IPM” with no raw tokens; Preferences Save computes 42px height in solid accent blue; PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Served-tree evidence only.

Status: Pass 133 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 134 — Washed-out active text token systemic fix (served dev tree, 2026-12-28)

- Work Entry tour found selected action/type pills and the Back-to-Dashboard link rendering washed-out (`rgba(44,114,240,0.36)`): the translucent `--style-active-border` token was being used as a text color, the same defect class as Pass 132's `.btn-primary`.
- Fix: every remaining `color: var(--style-active-border)` text usage now uses solid `var(--accent)` — Manufacturing ProductionEntries `.we-pill.active` and `.we-back`, plus Shell `.coverage-orders-table a`, `.operator-row-action`, `.u-company`, `.u-footer-link`, `.u-nav-item.active`, `.orders-status-badge--partial`, `.work-entry-embed-link` (7 Shell occurrences). Border/background usages of the token are untouched. A repo scan confirms zero text-color misuses remain in Shell/Manufacturing styles. Registered CSS republished (verify rc=0).
- Tour note (not fixed here): Handoff and Tasks pages show honest “Unable to load…” states on the served instance because the served DB lacks the `operator_shift_handoff`/`operator_tasks` tables (schema exists only in `tools/restore/live-schema.sql`, no installer provisions them) — environment provisioning follow-up for the Shell owner.

Verification: in-browser on the served tree — Work Entry active pill and Back link both compute `rgb(31,94,207)`; PHPStan no errors (`--memory-limit=2G`); 9 gates PASS; both disposable suites PASS; CSS publish verify rc=0. Served-tree evidence only.

Status: Pass 134 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 135 — Lazy-provision operator_shift_handoff/operator_tasks tables (served dev tree, 2026-12-28)

- Follow-up from Pass 134: Handoff and Tasks pages showed permanent honest “Unable to load…” states because `operator_shift_handoff`, `operator_shift_handoff_ack`, and `operator_tasks` existed only in `tools/restore/live-schema.sql` — no installer or service provisioned them, so fresh installs could never use these surfaces.
- Fix (Shell-owned services, mirroring the existing `DataExchangeService::ensureImportJobsTable()` precedent): `ShiftHandoffService::ensureHandoffTables()` and `OperatorTaskService::ensureTasksTable()` create the tables `IF NOT EXISTS` with the restore-dump schema (columns/indexes), guarded per-process, invoked inside each read/write method's existing try/catch so any DDL failure still surfaces through the honest error states. No behavior change where tables already exist.

Verification: in-browser on the served tree — Handoff and Tasks load with honest empty states and no error banner (tables auto-provisioned empty in the served DB); Shell worker-dashboard probe **42/42 PASS**; PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Served-tree evidence only.

Status: Pass 135 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 136 — On-accent text contrast for solid accent buttons (served dev tree, 2026-12-28)

- Print-pack tour confirmed the leader print pack renders correctly (plans/progress, assignments, stock/coverage, HR by shift). Work Entry tour found the Submit button pairing dark navy `var(--text)` on solid `var(--accent)` — unreadable in the served theme and wrong in every theme (text tokens are designed for panel backgrounds, and accent luminance flips per theme).
- Fix: `.we-btn-primary` (ProductionEntries) and `.avatar-quicklink-badge` (Shell) now use `color: var(--bg)` on accent backgrounds — verified per-theme in `theme.css` that `--bg` flips correctly against each theme's accent luminance (dark text on light accents, light text on dark accents). CSS republished (verify rc=0).

Verification: in-browser on the served tree — Submit computes `rgb(238,245,255)` on `rgb(31,94,207)` and renders legibly; PHPStan no errors (`--memory-limit=2G`); 9 gates PASS; both disposable suites PASS. Served-tree evidence only.

Status: Pass 136 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 137 — Complete Part360 handoff stage labels (served dev tree, 2026-12-28)

- Parts-detail Recent Work leaked raw handoff stage/SLA codes (`demand_ready • owner …`, status `breach`): `Part360Service::SLA_HOURS` covered only 4 of the HandoffEngine stages, so unmapped stages fell back to the raw code for `stage_label` and never breached/warned.
- Fix (Manufacturing-owned; Core untouched): added engine-defined entries `demand_ready` (8h/24h, “Demand Ready”), `production_planning` (4h/12h), and `assembly_execution` (4h/12h) to `SLA_HOURS`, plus a presentation-only `STAGE_LABELS` map for engine next-stages without local SLA policy (`production_execution`, `qc_execution`, `dispatch_preparation`, `completed`). Stage label fallback chain is SLA label → stage label → raw code. Activity STATUS now renders SLA levels (`ok`/`warning`/`breach`) through new `operator.parts.detail.handoff_sla.*` keys (en/ja/ne). [i18n: clean]

Verification: in-browser on the served tree — Recent Work shows “Demand Ready • owner Production Control” with status “Breach”, no raw tokens; probes part360-read-only 9/9, part-detail-authority 21/21, operator-parts-scope 14/14 PASS; PHPStan no errors (`--memory-limit=2G`); gates PASS; both disposable suites PASS. Served-tree evidence only.

Status: Pass 137 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 138 — Display kiosk brand de-duplication + responsive KPI values (served dev tree, 2026-12-28)

- Tour of Dispatch/Preparation/Recent/Displays found the latter two clean (Recent Activity renders with bars; Dispatch/Preparation honest empty states), but the floor display header repeated the brand (“OdareHub OdareHub”: logo wordmark plus the `.d-company` text block) and the Coverage KPI value (`18.2%`) clipped at the card edge because `.kpi-value` used fixed 72px/52px sizes inside `overflow:hidden` cards.
- Fix: `floor.php` no longer renders the company text block beside a logo (branch label only; fallback text now prefers the company name so identity appears exactly once). `display-floor.css` KPI values are now viewport-scaled via `clamp()` (72px→`clamp(36px,6vw,72px)`, `.sm` 52px→`clamp(28px,4.5vw,52px)`), preserving TV sizes while fitting narrow viewports. CSS republished (verify rc=0). Read-only contract unchanged (0 forms/buttons on the kiosk).

Verification: in-browser on the served tree — header text single “OdareHub”, Coverage value 32.9px at 732px viewport with scrollWidth 107 < card 159 (fully visible); PHPStan no errors (`--memory-limit=2G`); 9 gates PASS incl. display-readonly; both disposable suites PASS. Served-tree evidence only.

Status: Pass 138 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 139 — Parts table code cells nowrap (served dev tree, 2026-12-28)

- Tour of Notifications/Messages/Account/Data Exchange/Tasks found them clean (Data Exchange snake_case strings are functional adapter/field identifiers beside human labels, left verbatim by design). The Parts list still hyphen-wrapped part numbers and models mid-code in its wide table.
- Fix: new Shell utility `.operator-text-nowrap` (beside `.operator-text-right` in `shell-operator.css`, republished verify rc=0) applied to Parts part-number, model, and next-plan-date cells in `parts.php`. Part names still wrap at spaces.

Verification: in-browser on the served tree — all sampled part-number/model cells render on one line; PHPStan no errors (`--memory-limit=2G`); 9 gates PASS; both disposable suites PASS. Served-tree evidence only.

Status: Pass 139 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.

## Pass 140 — Admin Demand Dashboard dates/codes nowrap (served dev tree, 2026-12-28)

- Plant Manager admin-layer tour (Manufacturing Portal, Production Queue, Demand Dashboard, Management Workspace) found honest states throughout (Management correctly reports no admitted organization for this account), with one defect class remaining: admin Demand Dashboard Top Risk Orders hyphen-wrapped order/required dates and part codes mid-value.
- Fix: moved `.operator-text-nowrap` from `shell-operator.css` (operator-only load) into shared `shell-forms.css` so both operator and admin surfaces use it, and applied it to the admin Demand Dashboard date cells (risk + procurement tables) and part-number spans in `Views/demand/dashboard.php`. CSS republished (verify rc=0); the Pass 139 Parts usage keeps working from the shared sheet.

Verification: in-browser on the served tree — admin Demand Dashboard date cells compute `white-space:nowrap` and render on one line; operator Parts codes still nowrap after the move; PHPStan no errors (`--memory-limit=2G`); 9 gates PASS; both disposable suites PASS. Served-tree evidence only.

Status: Pass 140 implemented and verified on the served dev tree; to be committed and integrated onto published main with the standing publish flow.
