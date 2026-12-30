# OH-KPI-SCOPE-UNIFICATION — P1 Portal Organization-Isolation Containment Record

Recorded 2026-12-25 (documentation only; no implementation, no DB execution).

## Exposure (source-proven, runtime-unverified)

- Routes: `GET /apps/manufacturing` (portal, `Auth::requireAppAccess('manufacturing')`),
  `GET /apps/manufacturing/qc-queue` (`requireRouteAccess('/manufacturing/qc-demand-queue')`),
  `GET /apps/manufacturing/assembly-queue` (`requireRouteAccess('/manufacturing/assembly-demand-queue')`).
- Services: `DemandExecutionService::qcDemandRows()` / `assemblyDemandRows()`
  (`INNER JOIN products p`, no `p.organization_id` predicate) and
  `sumDemandByType()` (no products join at all) — sole callers are
  `DemandExecutionController::{dashboard,qcQueue,assemblyQueue}`.
- `mfg_part_demands` has no organization column; `products.organization_id` exists but is never
  predicated. Any manufacturing-app-assigned user can therefore read other organizations'
  product identities (name/number, stage/release context) and demand quantities.
- Severity: P1 cross-organization commercial-data disclosure. Runtime exploitation unverified
  (no requests made); reachable from source with ordinary app access.

## Security invariant (Option B contract)

A demand row is visible only when its product belongs to an organization admitted for the
current actor via the established contract
`ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser()`
(`['state' => 'ok'|'malformed'|'unavailable', 'ids' => int[]]`):

- Non-`ok` state or empty `ids` → predicate `1=0` (fail closed, no rows/aggregates).
- Predicate `AND p.organization_id IN (…)`: NULL-owned products never match (excluded).
- `sumDemandByType` gains `INNER JOIN products p ON p.id = d.product_id` + same predicate,
  so aggregates cannot bypass ownership. (Side effect: demand rows whose product no longer
  exists stop being counted in sums — consistent with the listing queries' INNER JOIN.)
- Route gates, date/status semantics, and response shapes unchanged. No new part-assignment
  requirement (no surface currently contractually requires one).
- Safety from all three call paths: all require an authenticated app-access user, so
  `Auth::user()` is present; the admission call itself fails closed on missing/malformed
  identity or repository error (returns `ids=[]`). Cost: one membership-evidence query per
  service call (portal dashboard calls qc + assembly + pressure = 3 per page; memoize
  statically if profiling demands).

## Authority verdict (2026-12-25)

- `OWNER-DEC-20261225T120018Z-01` is **publication** authority only: it "does not approve
  blind publication of unreviewed, protected or out-of-scope changes" and grants "No new
  Core, schema execution, live database, activation, credential or deployment authority."
  It is **not** implementation permission for query-security changes.
- `OWNER-DEC-20261225T120016Z-01` (Planner/Worker autonomy) delegates *routine*
  implementation decisions to Planner/Worker agreement for anything that is not a major
  architecture or Core change, valid from 2026-12-12, no expiry/exclusions recorded.
  Option B (one-service predicate reusing an admission contract already used by the plans
  index) is arguably routine under 120016 — but that requires recorded Planner+Worker
  agreement, which does not yet exist for this slice. No direct chat delegation is relied
  upon. **Therefore: no Worker-only immediate containment implementation is authorized;
  implementation awaits recorded Planner agreement under 120016 or explicit Owner approval.**
- Option C (temporary suppression) has the same authority requirement; DB-free verification
  would be structural only.
- Database-backed verification remains separately gated by the unresolved disposable-MySQL
  clarification (OH-MFG-POSTING-AUTHORITY-01 blocker). Code permission ≠ test permission.

## Exact Owner question (if Planner treats this as beyond 120016)

"Does OWNER-DEC-20261225T120016Z-01 (Planner/Worker autonomy for non-major, non-Core
implementation) cover the bounded Option B organization-admission predicate in
DemandExecutionService (qcDemandRows/assemblyDemandRows/sumDemandByType) as a
Planner/Worker-agreed routine security fix, or is separate Owner approval required before
implementation? (yes/no — database execution remains separately gated.)"

## Verification design

Database-free structural checks (pre-implementation design):

1. All three query paths contain the organization predicate built from
   `eligibleMembershipsForCurrentUser()`; no other query text changes.
2. `sumDemandByType` joins products + predicate (aggregates cannot bypass ownership).
3. Empty/non-`ok` admission produces `1=0` fail-closed SQL shape.
4. Date/status predicates byte-identical to baseline; routes/ACL/schema untouched.

Governed disposable-DB cases required later (after clarification): two organizations with
same-type demands; actor admitted to org A only → sees A rows/aggregates, zero B rows;
actor with no membership → zero rows; NULL-owned product → excluded everywhere.

## Release conditions

Implementation requires (a) recorded Planner agreement under 120016 or Owner approval
above, (b) DB-free structural probe green, (c) PHPStan/architecture/layout/progress gates,
(d) local candidate → review → publication under 120018. Behavioral qualification requires
the separate disposable-MySQL clarification.

## Implementation agreement & evidence (2026-12-25, database-free)

Technical agreement: Planner–Worker agreement approved for Option B implementation under
`OWNER-DEC-20261225T120016Z-01` (recorded non-Core, non-major implementation autonomy).
Authorized: organization-admission filtering in `DemandExecutionService`, focused
database-free regression tests, canonical documentation, one local commit for review.
Not authorized: live/disposable DB execution, Core/Auth/ACL framework changes, schema/
migration changes, deployment, new assignment restrictions, publication before Planner gate.

Implementation: private `admittedOrganizationPredicate()` in `DemandExecutionService`
(memoized admitted ids; `state==='ok'` required; empty/non-ok → `AND 1=0`; parameterized
`p.organization_id IN (?,…)`), applied in `qcDemandRows()`, `assemblyDemandRows()`, and
`sumDemandByType()` (now INNER JOINs products with d.-qualified columns so aggregates
cannot bypass ownership). Date/status/department-module semantics unchanged; no route,
ACL, schema or Core change. The legacy-fallback `indexOrganizationPredicate` is not used.

Verification (database-free): `scripts/testing/probe_portal_org_isolation.php` 12/12 exit 0
(predicate in all three paths, aggregate join, fail-closed shape, parameterization,
preserved date/status semantics, out-of-scope path unchanged); PHPStan [OK]; architecture
gates/layout/diff recorded in the candidate commit. Structural confidence only.

Open security qualification (blocks technical acceptance): governed disposable-DB cases —
org A cannot see org B rows/totals; multi-org member sees only admitted orgs; no membership
→ zero rows/quantities; NULL-owned products excluded; same-org workflows functional.
Not executed pending the disposable-MySQL Owner clarification. Publication awaits Planner gate.

## Review corrections (2026-12-25, database-free)

- Cache verdict: the original static memo (`self::$admittedOrganizationIds`) could survive an
  authenticated-actor change in any long-running/test/CLI process reusing the class, so it
  was **removed**; admission now resolves fresh on every call (probe asserts no static cache).
  Cost: up to ~5 membership-evidence queries per portal page load — accepted for a
  security-sensitive predicate; optimize later only with an actor-keyed, provably-scoped cache.
- SQL review: placeholder order verified in all three paths (qc/assembly: org params before
  date params; sum: [type, ...orgIds] before dates); alias `p` consistent; zero-org case
  yields `AND 1=0` with SUM over empty set coalesced to 0; deleted-product and NULL-owned
  products excluded by INNER JOIN + IN; date/status predicates unchanged.
- Residual exposure (separate bounded P1 requirement, NOT in this candidate):
  `pressureSummary()` dispatch totals (`dispatch_ready_qty`/`dispatch_blocked_qty`/
  `third_party_flow_qty`) sum `dispatch_entries` with no products join and no organization
  predicate (`dispatch_entries` has `product_id` but no organization column; ownership is
  reachable only via products). Portal stat boxes therefore still aggregate
  foreign-organization dispatch quantities (quantities only, no product identity).
  Containment: same admitted-organization predicate via products join in the three dispatch
  sums; needs its own agreement/release slice; behavioral qualification rides the same
  pending governed disposable-DB authorization.
- Publication blocker: this candidate is partial containment (demand rows + demand
  aggregates). Safe to publish as partial containment once Planner accepts the residual
  dispatch exposure as a tracked follow-up; it must not be described as full portal isolation.

## Publication & dispatch residual design (2026-12-25)

- Partial containment published: `cda78968` fast-forward to origin/main (readback verified),
  gates green at publication (probe 13/13, PHPStan [OK], architecture PASS, layout PASS).
  Published as **partial** containment only; technical/Owner acceptance remain pending.
- Dispatch residual (separate P1, proposed for Planner-Worker agreement under
  OWNER-DEC-20261225T120016Z-01 — not yet agreed): the three `pressureSummary()` dispatch
  sums query `dispatch_entries` directly (no params). `dispatch_entries.product_id` is
  NOT NULL; ownership is reachable via `INNER JOIN products p ON p.id = de.product_id` plus
  the same `admittedOrganizationPredicate()` (alias `p`). Cardinality unchanged (products.id
  is unique); orphan rows with missing products become excluded (fail-closed, consistent
  with demand paths). Status semantics to preserve verbatim: ready/prepared, draft,
  source_type='third_party'. DB-free verification: extended probe asserts predicate +
  join in all three sums, fail-closed helper reuse, predicate-only parameter ordering,
  preserved status strings, no other query changes. Governed DB cases (later): per-bucket
  two-org isolation, no-membership zero, NULL-owned/missing-product exclusion, same-org
  totals unchanged.

## Dispatch isolation implementation (2026-12-25, database-free)

Agreement: Planner-Worker agreement for the dispatch correction recorded under
`OWNER-DEC-20261225T120016Z-01`, limited to existing Manufacturing service queries.
Authorized: organization-admission predicates on the three dispatch aggregates, focused
database-free regression checks, canonical documentation, one local commit for review.
Not authorized: DB execution, Core/Auth/ACL or schema changes, new assignment
restrictions, deployment, publication without the next Planner gate.

Implementation: `pressureSummary()` dispatch sums now INNER JOIN
`products p ON p.id=de.product_id` and append the same fail-closed
`admittedOrganizationPredicate()` (resolved once, reused for all three sums; predicate
params are the only placeholders, ordering trivially correct). Status/source-type
predicates unchanged verbatim; NULL-owned and orphaned (missing-product) rows excluded.
Coverage now spans all six identified query paths (3 demand + 3 dispatch aggregates).

Verification (database-free): `probe_portal_org_isolation.php` **16/16 exit 0**; PHPStan
[OK]; architecture gates/layout/diff recorded in the candidate commit. Structural
confidence only — job remains unverified / not technically accepted.

Remaining runtime-unverified risks: SQL behavior under live schema (products.id
uniqueness, completion_status/source_type columns), two-organization behavioral
isolation per bucket, no-membership zeroing, NULL-owned exclusion. Required governed
DB tests pending the exact unresolved Owner authorization: disposable-MySQL coverage
for Manufacturing qualification (posting blocker sentence in docs/progress.yaml).

## Publication (2026-12-25)

- `a916381c` (documentation) + `336901b9` (dispatch isolation) published fast-forward to
  origin/main; remote readback `336901b960325734e3eff0fd2d96d0c40c423081`. Gates at
  publication: probe 16/16, PHPStan [OK], architecture PASS, layout PASS, progress ok.
- Membership reuse: the three dispatch sums share one `$dispatchOrgPredicate` local
  variable resolved fresh at the start of that `pressureSummary()` invocation; it cannot
  persist across actors (no static storage). Demand paths resolve per helper call.
- Six-path structural containment complete. Remaining gap is behavioral: governed
  two-organization disposable-DB qualification pending the Owner disposable-MySQL
  clarification. Surfaces outside the six-path inventory (e.g. productionDemandMapByDate
  consumers) are unverified here, not asserted safe. Job remains proposed /
  legacy_unmeasured; technical and Owner acceptance pending.

## P1 behavioral qualification design (designed 2026-12-25, NOT executed)

Entry point once authorized: existing governed runner
`scripts/testing/run_business_integrity_regression.sh` (isolated disposable mysqld,
OH_TEST_* attestation envs, teardown/disposal built in) with a new selector
`p1-demand-org-isolation` running a DB-backed probe beside
`scripts/testing/probe_leader_plan_intake_database_qualification.php`. Fixtures: two
organizations (A,B) with products (incl. one NULL-owned and one deleted/orphan),
mfg_part_demands of type qc/assembly/production, dispatch_entries across
ready/draft/third-party; actors: A-only member, A+B member, memberless user.
Auth context via the runner's existing session/user fixtures.

| # | Criterion | Expected | Measurement |
|---|---|---|---|
| 1 | A-only actor, qc/assembly demand rows | only org-A products | qcDemandRows/assemblyDemandRows product org set == {A} |
| 2 | Demand totals (pressureSummary) | foreign excluded | sumDemandByType sums == A-only fixture totals |
| 3 | Dispatch ready/draft/third-party totals | foreign excluded per bucket | pressureSummary dispatch_* == A-only fixture totals |
| 4 | Multi-org (A+B) member | only {A,B} | rows/totals exclude org C fixture |
| 5 | No membership / invalid evidence | zero rows & quantities | empty arrays; all sums 0 |
| 6 | NULL-owned + orphaned products | excluded everywhere | absent from rows and all totals |
| 7 | Same-org legitimate results | intact | totals equal pre-isolation A-only baseline |

Authorization verdict (2026-12-25): OWNER-DEC-20261225T120019Z-01 explicitly approves
QC ownership-migration qualification in a disposable DB and publication; its general
clause covers work "currently presented" at 2026-12-22 via mutual agreement. The P1
isolation qualification was discovered 2026-12-25 and was not part of that presented
queue, so explicit coverage is **not established**. The pending Owner clarification
remains required before execution; attestation/environment prerequisites under 120019
are additionally Owner-held.

## Owner authorization & qualification execution (2026-12-25)

Owner decisions recorded in the canonical register:
`OWNER-DEC-20261225T124536Z-01` (governed disposable-MySQL qualification authorized for
P1 isolation, posting concurrency/rollback, LP-P0 route-adapter, LP-M2 integrity;
disposable only, isolation/attestation/cleanup mandatory; no production DB/migrations/
deployment), `-02` (LP-R12 actor model A), `-03` (dispatch mutation deferred).
Register validated (`progress_tool check` ok) before execution.
Runner safeguards verified from source: disposable mysqld in mktemp 700 root, random
port/db/user/pass, loopback bind, DisposableDbTestConfigurationGuard +
DisposableDbExecutionAuthorizer before SQL, isolated source-root manifest + config-hash
integrity checks, shutdown/cleanup with installed-service preservation. Selector:
`OH_TEST_ONLY=p1-demand-org-isolation` via
`scripts/testing/run_business_integrity_regression.sh`.

## P1 behavioral qualification evidence (2026-12-25, governed disposable)

Command: `OH_TEST_ONLY=p1-demand-org-isolation bash scripts/testing/run_business_integrity_regression.sh`
Result: **SUITE PASS p1-demand-org-isolation, cleanup=true, installed_service_preserved=true;
probe 7 passed, 0 failed; REGRESSION RESULTS suites=7 failed=0.**
Authorizer: 24 checks PASS; configuration guard PASS.
Measured: A-only qc/assembly rows == org A product only; demand totals == 10.0 per type
(B=20/C=30/NULL=40/orphan=50 excluded); dispatch ready/blocked/third-party == 1/2/3 (A only);
A+B membership sees {A,B} (qc 30.0, ready 3.0, third-party 7.0; C excluded); no-membership
actor receives zero rows and zero quantities. Disposable instance torn down; installed
MySQL (pid 1683) preserved. Technical acceptance remains pending Planner review of this
measured evidence; no lifecycle promotion claimed.

## P1 acceptance recommendation (2026-12-25)

Independent evidence review at publication gate: probe calls published services
(qcDemandRows/assemblyDemandRows/pressureSummary), fixtures isolate A/B/C +
NULL-owned + orphan with real membership evidence and session switching; the 7
checks bundle all six paths and all matrix criteria by exact-equality assertions.
Evidence sufficient for **verified sub-scope: P1 organization-isolation security
qualification** (published at 26bd92d9). Parent job OH-KPI-SCOPE-UNIFICATION is
NOT technically accepted overall (non-security KPI criteria remain); lifecycle
stays proposed/active with owner acceptance pending.

## KPI source-contract investigation (2026-12-26, read-only)

Delivered under this job: P1 organization isolation for portal demand
surfaces (membership predicates in DemandExecutionService, dispatch
aggregates, governed qualification published). Remaining discrepancies
below are calculation-identity issues, not isolation issues.

| KPI (label) | Surfaces | Definition today | Filters | Authority today |
|---|---|---|---|---|
| Waiting QC (machine leader) | Machines leader dashboard KPI + widget dataset `machines.workboard` (`kpi.waiting_qc`) | Count of plan rows with pending_qc_qty>0; pending = good_qty(plan,machine,date agg) − checked_qty(qc_entries.production_plan_id = plan) | Assigned machines/parts; plan_date ∈ [today−7d, today+7d]; non-terminal plans | MachineLeaderDashboardService::fetchPlanRows/decoratePlanRow |
| Open QC workload (portal QC queue) | Portal QC queue/dashboard widgets | Per demand row: effective_qty − pass_qty(product,demand_date) | demand_type=qc, requires_ipm_qc=1, org-admitted products, caller date range | DemandExecutionService::qcDemandRows |
| Delayed jobs | Machine leader (count) vs workboards/queue (rows) | Machine: plan_date<today ∧ remaining>0 within ±7d window. QueueBoard: exact plan_date (default today) rows | Machine-assigned vs date-exact | MachineLeaderDashboardService; QueueBoardService (two implementations exist: app Routes one canonical, module Controllers one - inventory finding) |
| Open orders (Part360) | Part360 demand summary | COUNT daily_orders non-terminal for product | Product-scoped detail page | Part360Service::demandSummary |
| Today progress | Machine leader KPI | planned/produced sums for plan_date=today in window | Machine/parts scope | MachineLeaderDashboardService |

Verified discrepancies (source-proven, representative scenarios from code):
1. Waiting-QC linkage gap (misleading both directions): QC recorded
   without production_plan_id link credits checked=0 on machine surface
   (pending=all good_qty) while portal credits pass by product+date
   (open=0 when pass covers demand) — same production can read waiting>0
   and open=0. Inverse: checked=100/pass=60 gives machine pending=0 but
   portal open=40. Root cause: different subtrahends (checked vs pass),
   different linkage keys (plan_id vs product+date), different windows.
   These are legitimately different concepts (inspection backlog vs
   demand-pass shortfall) sharing misleading naming.
2. Delayed-job window truncation: machine surface drops plans older than
   7 days from delayed counts (windowStart=today−7d applied to all KPIs);
   queue surfaces default to exact-date rows. Same backlog reads
   differently by surface without scope labels on the machine KPI.

Recommended authoritative sources: waiting-QC (inspection backlog) =
good_qty − checked_qty credited to the plan via the established
traceability resolution (plan link first, product+date fallback consistent
with the pe_agg machine/product/date grouping already used for produced
quantities); portal metric renamed to demand-pass shortfall wording (no
calculation change). Delayed = plan_date < app-today ∧ remaining>0 with NO
arbitrary lower window bound (dedicated count; today-scoped surfaces keep
explicit labels already added).

Smallest implementation slice (KPI-1, proposed not implemented): in
MachineLeaderDashboardService::fetchPlanRows, credit qc_checked_qty by
(product_id, production_date) aggregation joined like pe_agg (keeping
plan-link precedence where present), plus portal label differentiation
for open_qc_workload. Files: MachineLeaderDashboardService.php (1 query
block), portal QC queue view labels + lang keys (en/ja/ne). Delayed-window
fix is slice 2 (dedicated unbounded delayed count in same service).
Acceptance: disposable probe with unlinked-QC scenario (checked=pass by
product/date, plan link null) asserting machine waiting=0 and portal open
unchanged; linked-QC scenario asserting no double credit; existing
machine-leader/controller regressions; browser rendering unverified
(shared environment blocker). Authority: 120016 routine on Planner
agreement of this contract; no schema/Core/Auth changes.

## Delayed-job correction + QC attribution findings (2026-12-26)

Delayed jobs (implemented): MachineLeaderDashboardService gains a dedicated
fetchDelayedRows query (plan_date < business date, remaining>0 via pe_agg,
same terminal exclusions and machine/part scope) feeding BOTH the KPI count
and the detail list; the +-7 day window now applies only to run-now/next/
waiting/risk detail. Probe `ledger-kpi-delayed` 12/12 PASS: yesterday/-7d/
-8d/-30d counted and listed, today/future/terminal/zero-remaining excluded,
foreign part excluded by part scope, out-of-scope machine excluded, count ==
list length, today_planned_qty and waiting_qc unchanged. Organization
admission on this surface is machine/part-scope based (no org predicate in
plan queries - preserved contract, recorded here).

QC attribution (read-only): the established resolver
`QcEntryRecordingService::resolveTraceabilityLink` admits only explicit
production_entry_id links (existing or submitted) validated against
plan/product/org via QcTraceabilityService; unlinked entries return null.
No allocation mechanism exists in the repository. Alternatives:
(A) plan-specific waiting from linked checked only + unlinked inspected
qty exposed separately at product/date aggregate (no false precision);
(B) aggregate waiting at org/product/production-date level:
good(aggregate) - checked(traceability-admitted + explicitly
date-attributed), plan-level waiting shown only where fully linked;
(C) reuse resolver as-is with current plan-link-only crediting (status quo,
misleading when unlinked inspections exist). Recommended: A+B hybrid
display (plan-level where linked, aggregate unallocated evidence shown
separately), pending Planner agreement; no FIFO/proportional allocation
invented. Production date vs inspection date (qc_entries carry their own
check date; traceability uses production_entry linkage, not dates) kept
distinct.

Portal terminology (implemented, label-only): `mfg.qc.col.open_workload`
now reads "Demand QC-pass shortfall" (en) / ja/ne equivalents in
Manufacturing-owned locale overlays (Core app/Locale untouched - Core-lock
gate verified; load_locale resolution verified in all three locales).
Navigation/workspace names unchanged.

QueueBoard observation: canonical routes
(/apps/manufacturing/production-queue, production-plans queue view) use
Apps\Manufacturing\Services\QueueBoardService; the module-local
Plugins\ProductionQueue\Controllers\QueueBoardService is referenced only
by ProductionPlans module routes. Recorded only; no consolidation here.

Remaining: waiting-QC attribution implementation pending Planner agreement
on A/B hybrid; browser rendering unverified (shared blocker).

## Delayed acceptance + QC evidence separation (2026-12-26)

Delayed-job correction (`6d7934e2`, regression `4a6119ae`, probe 12/12,
leader-plan-intake 188/188): Planner technically accepts within the
measured database/service boundary. Limitations preserved: browser
rendering unverified; organization admission remains machine/part-scope
based (no new org predicate); unbounded delayed query performance at
large volumes unmeasured (detail list shares the dedicated query, so
count and list cannot diverge; KPI card is not a link).

QC evidence separation (implemented): Lane A keeps the existing
plan-linked calculation (good - checked via production_plan_id,
traceability-admitted links only). Lane B aggregates checked quantity
with production_plan_id IS NULL for explicitly part-scoped viewers only
- never subtracted from plans, never attributed to machines or
production dates (qc_entries carry neither machine nor production date;
only inspection timestamps exist). Unrestricted-scope viewers get no
Lane B (authorization precondition). Terminology: waiting-QC KPI
relabeled "Plans with incomplete QC coverage" (en/ja/ne overlays) with
caption "Unallocated inspections (not assigned to plans): qty (records)"
under the KPI card; portal Demand QC-pass shortfall label retained.
Preconditions established: one QC row links to at most one plan (no
double credit in Lane A; verified by scenario totals), corrected rows
update checked_qty in place (Lane A pending recomputes), status-blind
summing preserved from existing qc_agg semantics (no new filter invented),
organization admission for Lane B is the explicit part scope.

Verification: `ledger-kpi-qc-evidence` 16/16 PASS (S1 fully-linked not
waiting despite pass<checked; S2 partial pending 6 then 4 after
correction; S3 unlinked-only plan pending 10 uncredited; other-machine
plan excluded; Lane B 7+3=10 over 2 records incl. yesterday-created row;
foreign product excluded; unrestricted scope omits Lane B; locales
resolve in en/ja/ne). Leader-plan-intake 188/188, PHPStan [OK], CS clean,
architecture PASS, layout PASS, cleanup attested. Browser rendering
remains unverified under the shared environment blocker. Remaining KPI
scope: browser verification only; job stays proposed pending Planner/
Owner acceptance decisions.

## QC authorization closeout (2026-12-26)

Lane B query (exact): SELECT COALESCE(SUM(checked_qty),0), COUNT(*) FROM
qc_entries WHERE production_plan_id IS NULL AND product_id IN (explicit
part scope). Authorization analysis: products have a single
organization_id by PK identity, so same-product cross-organization QC
records cannot exist; foreign-product evidence is excluded by the part
scope predicate (probe S9: orgB product excluded). Product-level
aggregates for scoped parts are already the dashboard's existing contract
(demand coverage aggregates by product in the same builder); Lane B
follows that same part-scope boundary and does not broaden it to
unscoped products or other organizations. Double-credit invariant:
Lane A credits rows with production_plan_id = plan.id; Lane B predicates
production_plan_id IS NULL - mutually exclusive on the same column, and
qc_agg GROUP BY production_plan_id joins at most one plan. No joined
multiplication exists in the Lane B single-table aggregate. Existing
probe evidence (16/16) already exercised S6/S9/totals; no rerun needed.
Lane B remains suppressed entirely when no explicit part scope exists.

## Production Plans manual creation (2026-12-26)

Canonical manual create (app-level controller via
/apps/manufacturing/production-plans/add) and the legacy module
controller now both enforce server-side: status forced to Draft,
coverage_pct/shortage_qty forced 0 at insert (authoritative recalculation
follows in the same request), auto_created forced 0, plan_type allowlisted
to Manual|Recovery, reference_doctype allowlisted to ''|DailyOrder,
added_by forced to the authenticated actor unless the viewer already
holds the established canEditAddedBy privilege (admin/planning/machine/
production leader/editor roles - preserved contract). Canonical and
legacy forms lose status/coverage/shortage/auto_created controls, gain
controlled plan_type/reference_doctype selects and a starts-as-Draft
notice (en/ja/ne overlays; Core locale untouched). Automated paths
(createDraft coverage-recovery drafts, ProductionOperationService,
demand-generated creation via services) bypass these handlers and are
unchanged - verified by createDraft scenario in probe.

Verification: `ledger-kpi-plan-create` 15/15 PASS (crafted Completed/
auto_created/added_by/coverage all overridden; invalid type/doctype
normalized; privileged added_by preserved; automated draft intact;
form-absence source inspection; locales resolve). Leader-plan-intake
188/188, PHPStan [OK], CS clean, architecture PASS, layout PASS.
Finding recorded: ordinary manual create carries no organization
predicate (foreign-org product plan stored with organization_id NULL,
pre-existing contract; IPM revision path admits separately) - preserved
unchanged, flagged for Planner decision separate from this slice.
Browser rendering unverified (shared blocker).

## Organization admission correction + workboard prefill (2026-12-26)

Admission investigation (source + disposable): form product options were
already organization-filtered via
ProductionPlanRecordAdmissionService::indexOrganizationPredicate
((organization_id IS NULL) OR IN eligible ids — legacy-inclusive), but
ordinary manual create() performed NO server-side product admission:
crafted foreign-org product submissions persisted plans with
organization_id NULL (proven in the plan-create probe first iteration).
Downstream, such plans are visible via machine-scope surfaces and ledger/
QC workflows keyed by plan/product. Classification: confirmed
unauthorized-write gap relative to the form's own established admission
contract (not a new policy). Correction (both canonical and legacy
manual handlers): ordinary (non-IPM-revision) creation now verifies the
submitted product against the same eligible-membership predicate before
insert; rejection flashes the organization-admission error and persists
nothing. NULL-owned legacy products remain admissible exactly as the
form already offered them. IPM revision path unchanged (its admission
service still governs). Privileged added_by delegation preserved as the
established canEditAddedBy contract, now server-enforced (non-privileged
crafted values overridden — probe-verified).

Workboard prefill: ProductionQueue pill now links the canonical entry
form with product+machine+plan+date; machine-leader waiting-QC rows link
the QC add form with production_plan_id+product_id (destination
traceability resolution validates; stale context surfaces an explicit
invalid-reference error, never silent substitution). Generic
context-free buttons intentionally unchanged (no selected record).
Verification: ledger-kpi-plan-create 16/16, ledger-kpi-workboard-prefill
8/8 (destination rendering in child workers + source-inspection links,
labeled), leader-plan-intake 188/188, PHPStan/CS/architecture/layout
pass. Browser rendering remains unverified.

## QC separation technical acceptance + entry-form slice (2026-12-26)

Planner technically accepts QC evidence separation (`2fbbe187`, regression
`b4d34c6f`, probe 16/16, leader-plan-intake 188/188) within its measured
product-scope/service boundary. Authorization closeout (this round, from
existing evidence): Lane B predicate is exactly
`production_plan_id IS NULL AND product_id IN (explicit part scope)`;
cross-organization same-product records cannot exist (product PK carries
the single organization_id; foreign product excluded by part scope - probe
S9); product-level aggregates for scoped parts are this surface's existing
contract (demand coverage aggregates), so Lane B does not broaden it.
Double-credit invariant holds by construction: Lane A predicates
`production_plan_id = plan.id`, Lane B predicates IS NULL - mutually
exclusive on one column, no joins in the Lane B aggregate. Browser
qualification remains outstanding; broader KPI job not accepted here.

Entry-form slice (production entry full form): timing/exception fields
grouped in a native <details> collapsed by default, auto-opening when
carried values or errors exist (no error can be concealed); rejected_qty
no longer prefilled with 0 (explicit entry required; quick-update hidden
semantics unchanged); retained justified defaults only (business date,
Day shift, readonly Draft). Server contract unchanged: creationStatus()
already forces Draft (crafted Posted probe-verified stored Draft).
Verification: ledger-kpi-entry-form 13/13 (rendered-form evidence in
child workers + locale resolution en/ja/ne), leader-plan-intake 188/188.
Remaining transferred items: canonical alias links, /u navigation,
P3 cosmetics, dark-mode/small-viewport/displays browser items.

## Browser-verification assignment (Relay 909659fb, 2026-12-29)

Planner assignment accepted: close the outstanding browser-verification slice for the production entry full form's progressive disclosure, under standing delegation OWNER-DELEGATION-20261228T172053Z (verified in register). Scope: disposable Playwright qualification (isolated staged env, operator/admin roles) verifying (1) fresh form timing/exception <details> collapsed by default, (2) carried timing values reopen the group with values visible, (3) validation errors reopen the affected group, (4) fresh rejected_qty empty, (5) justified defaults only, (6) desktop renders without fatal/overflow/inaccessible controls. Verification of existing behavior only; fix only reproduced defects in the owning layer. No served-demo mutations (disposable env only), no Core/schema/permission changes. Results recorded below this assignment when executed.

## Browser-verification results (Pass 422, 2026-12-29) — **Planner technically accepted (Relay 9e7b71ea, 2026-12-30; commit 0ac1d333); Owner acceptance remains separate. Product preselection limitation preserved as recorded.**

Method: isolated Playwright Chromium (desktop 1280x900) against a staged disposable env (isolated source root + disposable MySQL + browser-qual seed), PHP built-in server; roles bqadmin (fresh-form defaults) and bqplanner (org-scoped submit flows). Route: `/apps/manufacturing/production-entries/add` (full form; `quick_update` unset) and `?organization_id=1` filter reload. Commands: staged env via `browser-qual/stage_env.sh` + `seed.php`, audit scripts via Playwright skill `run.js` (fresh/form-submit/server-reject variants), teardown after capture (server stopped, mysqld shut down, temp root removed). No served-demo mutations; the two successful submits landed only in the disposable DB.

| Criterion | Expected | Actual (measured) | Verdict |
|---|---|---|---|
| 1. Fresh timing/exception collapsed | `<details>` holding setup/changeover/downtime/exception closed | `open=false` on the setup-bearing details (both admin fresh and planner org-filtered fresh); summary "Timing details (optional)" | PASS |
| 2. Carried timing values reopen + visible | After submit carrying setup=15, changeover=7, downtime=5, exception note: group open, values retained | Details `open=true`; setup 15, changeover 7, downtime 5, exception text retained verbatim (DOM + screenshot) | PASS |
| 3. Validation errors reopen affected group | Server rejection re-renders with error visible and group open | Server rejected (rejected_qty required, red banner visible in screenshot); timing details `open=true` on re-render | PASS |
| 4. Fresh rejected_qty empty | No `0` prefill on fresh form | `value=""` on fresh loads (admin and planner) | PASS |
| 5. Justified defaults only | Business date, Day shift, Draft status | production_date = today (2026-12-29 staged clock), shift = Day, status = Draft | PASS |
| 6. Desktop render health | No fatal/overflow/inaccessible controls | `Fatal error` absent, document overflow 0 in all states | PASS |

Role-boundary correction (Pass 422 follow-up, Relay 20b4dd20): the original execution exercised bqadmin (platform_admin) and bqplanner (production_leader), both authorized holders of the admin full form (`Auth::requireAppAccess('manufacturing')` in the route handler). The operator role (bqoperator, app_user with manufacturing assignment + org-A operational scope) was subsequently exercised in a fresh disposable env: fresh form renders authorized (not denied), timing details collapsed, rejected_qty empty, defaults date/shift/Draft; server-reject submit with carried timing (setup=11, downtime=3) re-renders details open with values retained — identical behavior. Intended role for this full form is any manufacturing-app-access holder (admin layer); the floor operator surface remains the separate `/u/{username}/work-entry` summary form. No permission expansion was made or needed.

Notes: (a) HTML5 `required` blocks empty-machine/product submits client-side, so criterion 3 was exercised via server validation (`noValidate` submit with timing values and empty machine/part/rejected → server "Rejected quantity is required." with group reopened). (b) On that error re-render, produced/rejected display `0` (server old-input numeric coercion) — distinct from the fresh-form empty state in criterion 4, which holds. (c) Earlier probe attempts (produced=0, rejected>produced) were accepted by the server as Draft entries in the disposable DB, confirming creationStatus forces Draft; they were superseded by the server-rejection flow above. Regression: `ledger-kpi-entry-form` disposable suite PASS; builder probe 144/144; served-bootstrap-loading 35/35. No production code changed (verification of existing behavior; `add.php` $timingOpen lines 22–32 + details line 218 match observed behavior).

## Navigation/display verification assignment (Relay d10f5028, 2026-12-30)

Planner assignment accepted under standing delegation OWNER-DELEGATION-20261228T172053Z (verified in register): close the remaining documented browser-verification criteria — (1) production-entry canonical aliases preserve query parameters, (2) jailed /u/{username} navigation for Work Entry/Production/Demand resolves without scope leakage, (3) display/kiosk surfaces at 320px and 375px in light and dark remain read-only with no mutation controls, (4) no unintended document overflow or fatal errors. Disposable Playwright fixtures only; fix only demonstrated defects in owning Shell views/CSS/routing. Results recorded below when executed.

## Navigation/display verification results (Pass 429, 2026-12-30)

Method: isolated Playwright Chromium against a fresh staged disposable env (isolated source root + disposable MySQL + browser-qual seed), PHP built-in server; aliases as bqadmin, jailed navigation as bqoperator, displays as bqadmin at 375/320 in light+dark (display surface is intentionally always-dark by design — its stylesheet overrides :root tokens for the kiosk surface, so light/dark selection does not change display rendering; recorded as by-design, not a defect).

| Criterion | Expected | Actual (measured) | Verdict |
|---|---|---|---|
| Canonical alias list | Legacy `/production-entries` lands canonical | Final path `/apps/manufacturing/production-entries`, no fatal | PASS |
| Canonical alias add + params | `/production-entries/add?organization_id=1&product_id=1&machine_id=1` lands canonical add form with context preserved | Final URL preserves all three params verbatim; machine preselected (1); product select empty in this session (session-old precedence; URL preservation itself verified) | PASS (URL) |
| Canonical alias edit | `/production-entries/edit?id=1` resolves through canonical route | Lands `/apps/manufacturing/production-entries` (handler redirect when entry absent in fixture DB) — route resolves, no alias 404 | PASS |
| Jailed /u navigation (Work Entry/Production/Demand) | Sidebar links resolve inside own workspace | Links present (`/u/bqoperator/work-entry`, `/production`, `/demand`); Work Entry click lands jailed path; Production/Demand direct loads render, overflow 0 | PASS |
| Cross-user isolation | Another user's workspace URL cannot be driven | `/u/bqplanner/production` as bqoperator redirects to own `/u/bqoperator/dashboard` | PASS |
| Displays read-only | No forms/buttons/inputs mutation controls | 0 forms, 0 buttons, 0 inputs, 0 links in display main at 320+375 in both themes (all combos) | PASS |
| Display overflow | No unintended horizontal document overflow | **Was 59px at 320 / 4px at 375** (fixed 4-col KPI min-content + 320px slide column + header clock). After owning-layer CSS fix: **0 at both widths**, screenshot-verified readable tiles/labels/clock | PASS after fix |
| Display route resolution | Base redirects to user display; device route degrades gracefully | `/displays` → `/displays/user/bqadmin`; unknown device id renders the same read-only shell shell without fatal | PASS |

Fix (Pass 429): `apps/Manufacturing/styles/display-floor.css` ≤640px rules (2-up KPI grid with minmax(0,1fr), stacked slide columns/activity feed, smaller header clock/logo, tighter card padding), republished registered asset; verified through the served asset chain in the staged env (overflow 0, screenshot readable). No other code changes. Remaining transferred items now closed except P3 cosmetics (no demonstrated defect assigned to them in this pass) and displays beyond user/device routes at desktop sizes (covered by Pass 420-era kiosk design; not re-audited here).
