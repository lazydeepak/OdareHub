# OH-LP-R10-R12-REQUIREMENTS — R12 Management Workspace Contract (design only)

Recorded 2026-12-25. Status: read-only technical design; **implementation not authorized**.
R10–R12 criteria are **not** collectively accepted (several depend on Owner decisions /
unavailable environments). P1 behavioral qualification remains pending (see
`OH-KPI-SCOPE-UNIFICATION.md`).

## Agreed in principle

- R12 is initially a read-only composition of existing authorized capabilities.
- No automatic planning, allocation, approval or mutation.
- Organization/record admission enforced at source; empty/unavailable evidence fails closed.
- Existing workflows remain the only mutation paths.

## Provisional (not agreed)

- R10 alert persistence, acknowledgment, duplicate suppression, escalation timing/delivery.
- R11 recommendation-to-decision persistence.
- All notification delivery semantics.

## Management actor / capability matrix (source-verified 2026-12-25)

Existing operational roles in Manufacturing contribution
(`HostSurfaceContributionService::getOperatorDashboardPayload`): `production_leader`,
`assembly_leader`, `qc_leader`, `dispatch_leader`. **No manager operational role exists.**
`plugins/Base/Controllers/RoleDashboardsController` selects exactly one operational role
per dashboard from the Platform user-context (`operational_role` + assignment `scope`:
machine_ids/part_ids/task_types). Authority roles `platform_admin`/`app_admin` exist at
the Shell layer but carry no Manufacturing assignment scope by themselves.

| R12 component | Source (existing) | Permission today | Org/record admission today | Candidate actor |
|---|---|---|---|---|
| Cross-department coverage | `ProductionPlanningComparisonService` + daily_orders shortage lane | app access manufacturing | org membership admission (eligibleMemberships) + part scope in leader payloads | App admin w/ org admission (unverified) |
| Demand/shortage evidence | `DemandExecutionService` (portal/queues) | app/module route access | P1 predicates published, **not behaviorally qualified** | Same caveat |
| Production-plan status | `ProductionPlanRecordAdmissionService` index/read | plan read admission | fail-closed org admission; legacy-only on non-ok | Same caveat |
| QC / assembly readiness | stage readiness + leader dashboards | module visibility (leader profiles) | part-assignment scope | Leader of that dept only today |
| Dispatch status | `DispatchLeaderDashboardService`; portal aggregates | module visibility; app access (portal) | part scope (workboard); org predicate (portal, structural) | Dispatch leader today |
| Governance exceptions | approval inbox / workflow | `manufacturing_approval`/app-admin holders (existing) | record scope per workflow | Existing approvers |

Title alone grants nothing (`OWNER-DEC-20261225T120025Z-01`). A combined view cannot be
authorized by role name; it needs (a) a defined operational profile or explicit
app_admin-based authority, and (b) scope-union semantics across departments.

## Minimal composition options

- **A. Compose existing role-dashboard contributions:** the four builders consume a
  single-role `$scope`; no scope-union exists. Without source changes a combined view
  would be either empty (fail-closed, useless) or scope-bypassing (unsafe). **Rejected
  as-is.**
- **B. Thin management read model** over existing services, applying per-component
  permission + org-admission predicates (same helper pattern as P1) and an explicitly
  agreed assignment-scope union. Safe, but requires the Owner role/scope decision first.

**Recommendation: no implementation until the Owner resolves the role/ACL decision.**
`OWNER-DEC-20261225T120016Z-01` autonomy does not cover inventing a new operational
profile or cross-department scope semantics; `120025` reserves exactly that.

Exact Owner decision: *"Which existing actor may see the combined read-only Management
Workspace — (1) platform_admin/app_admin with org admission only, (2) a new Manufacturing
management operational profile with multi-department assignment scope, or (3) existing
department leaders seeing only their own department (status quo)? And should assignment
scope union across departments, or org admission alone govern the combined view?
(yes/no per option; no new ACL inferred.)"*

## Refined R12 acceptance criteria (not accepted; for agreement)

Database-free structural: per-component admission predicates present; denied actor gets
empty/denied state; no mutation affordances; provenance/date-scope labels present
(reuse KPI scope-note pattern); regression probe + PHPStan/gates green.
Governed DB (pending clarification): two-org isolation per component; NULL-owned
exclusion; same-org baseline parity. Authenticated browser (Owner-held env): manager
journey renders all permitted components, denied components absent, empty states correct.

## Release conditions

(1) Owner role/scope decision above; (2) Planner–Worker agreement on criteria;
(3) smallest slice then eligible: Option B read-only composition for the decided actor,
per-component predicates, structural probe — publication via normal gates; behavioral
qualification after disposable clarification.

## Slice 1 implemented (2026-12-25, local candidates, not pushed)

Owner model A (`124536Z-02`) + `120016`. Thin read-only composition:
GET /apps/manufacturing/management -> DemandExecutionController::managementWorkspace
(admin authority gate) -> admitted organizations via
ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser
(fail-closed unavailable) -> components exclusively from
DemandExecutionService (pressure summary + today's QC/assembly rows; P1
membership predicates, org-wide for admitted orgs, no assignment filter).
States: denied (non-admin), unavailable (admin, no admitted org), available
(cards + queues, empty states per component). No mutation controls.
ComparisonService was rejected for this slice: it is assignment-scoped, so
org-wide admin reads would require bypassing or fabricating scope.
Governed probe `r12-management-workspace`: 8/8 PASS (denied/unavailable leak
nothing; admin A sees A product + org name, never B; zero plans created).
Authenticated-browser verification remains outstanding (Owner-held env).
Baseline counts bumped for execution.php $router/$view (11->12, 4->5) only.

## Security review corrections (2026-12-25)

Per-component authorization matrix (exact predicates):
- Route: Auth::requireAppAccess('manufacturing') (execution.php management route).
- Controller: authority_role in {platform_admin, app_admin} else denied (no queries run).
- Membership: eligibleMembershipsForCurrentUser ok+non-empty else unavailable (no queries run).
- Summary component: routeAccessDecision('/apps/manufacturing') allowed.
- QC component: routeAccessDecision('/manufacturing/qc-demand-queue') allowed (legacy ACL decision key; module gate in policy).
- Assembly component: routeAccessDecision('/manufacturing/assembly-demand-queue') allowed.
Denied components are never queried (service not called), so rows/counts/identifiers cannot leak. Decision function absent -> fail-closed false.
Probe extended to 12 assertions: mixed-permission fixture proved a contract
limitation — account-class defaults union-merge every module for admin actors,
so module-restricted admins are not expressible via assignments; visibility is
asserted to match routeAccessDecision exactly. Empty-vs-unavailable and
multi-table no-mutation (daily_orders/production_plans/production_entries/
dispatch_entries/mfg_part_demands counts) also measured.
PHPStan baseline: counts 11->12 ($router) and 4->5 ($view) solely from the one
new route registration using the same inherited-scope variables; same
diagnostics, no new error suppressed. Migration-debt gate: legacy decision-key
literals annotated (ACL keys, not link emissions) per gate allowlist.
OWNER DECISION still open: whether admins should be module-restrictable
(defaults union currently grants all modules) — no new permission model built.

## Publication disposition (2026-12-25)

Slice 1 published fast-forward d57d2d14..df7196bc (remote readback verified).
Status: implemented and database-qualified (probe 12/12); authenticated-browser
verification outstanding (real admin chrome, Owner-held environment);
technical acceptance of the complete R12 workspace NOT claimed; Owner pending.
Permission-contract limitation preserved: admin account-class defaults grant
broad module visibility (pre-existing platform semantics, reflected not
expanded by this workspace); module-restricted admins are not expressible
through current assignments — explicit design issue, no ACL change made.
routeAccessDecision is the existing authoritative mechanism reused per
component; the workspace grants nothing beyond source surfaces (admin gate +
membership + per-component decisions are strictly narrower than portal access).

## Slice 2 design: organization-wide comparison component (2026-12-25, proposal only)

Existing contract analysis (source-verified):
- `ProductionPlanningComparisonService::forUser` admission = assignmentScope
  (platform context machine_ids/part_ids; `-1` sentinel -> denied-empty;
  missing contract/invalid -> unavailable) THEN membership filter
  (eligibleMembershipsForCurrentUser; empty -> available-empty, fail-closed).
- `scopeFilter` with empty ids returns `1=1`: an actor with NO assignment
  rows is therefore already organization-wide within admitted organizations.
  Machine/part filters only narrow when assignment rows exist. Products query
  additionally requires `organization_id IN (memberships)`; daily_orders join
  repeats the org predicate; NULL-owned products never match; orphan demands
  (deleted product) cannot join. Calculation logic (buckets, stock snapshot
  conflict/closed-only, per-order shortage, null-vs-zero lanes) is shared
  verbatim with leader workflows — no duplicate query logic needed.
- Callers today: ProductionPlansController (leader view), RecommendationService.
  Removing assignment filtering globally would be unsafe (leader confinement);
  Slice 2 must NOT change forUser semantics for leaders.

Proposed Slice 2 (smallest safe contract, NO service change):
- Controller adds `comparison` component to managementWorkspace, gated by
  existing routeAccessDecision('/manufacturing/coverage') (per-component
  permission seam from Slice 1 review). Denied -> component denied text,
  service never called.
- When allowed: `ProductionPlanningComparisonService::forUser($adminUser)`
  with the actor's real (possibly empty) assignment scope — empty scope is
  the org-wide admitted read; non-empty scope narrows exactly as today.
  Membership remains the hard boundary inside the service.
- View renders rows (product, open demand, overdue/in-window buckets, stock
  state/value, shortage) with existing localized keys + scope-note pattern;
  empty rows -> empty text; state != available -> unavailable text with reason
  code hidden (no internal detail leak beyond existing outcome reasons).
- Bounded: existing limit/scanLimit parameters + `complete` disclosure reused.

Threat/verification matrix (proposed measures, governed probe extension):
| Actor/case | Expected | Measure |
|---|---|---|
| Admin, 1 admitted org, no assignment | org-wide A rows only | forUser rows product org set == {A} |
| Admin, multiple admitted orgs | union of admitted only | rows-totals exclude C fixture |
| Admin, no membership | available-empty, zero rows | state available + rows [] |
| Non-admin | workspace denied (existing) | Slice 1 probe case |
| Missing coverage permission | comparison denied text, service not called (no counts leak) | decision fixture if expressible; else decision-consistency assertion (known admin-defaults limitation) |
| Foreign org records | absent everywhere | exact set equality |
| NULL-owned / orphaned products | excluded | fixture rows absent |
| Incomplete scan | complete=false disclosed | small scanLimit fixture |
| No assignment scope | org-wide admitted read (not error) | admin with zero scope rows |
| Read-only | counts unchanged across business tables | before/after COUNTs |

Authority: fits OWNER-DEC-20261225T124536Z-02 (Model A) + 120016 (non-major,
non-Core, read-only composition reusing existing service). No additional Owner
decision required IF the coverage decision key is accepted as the component
permission; assigning a different permission key would be a permission-model
decision for the Owner. Admin module-restrictability limitation from Slice 1
carries over unchanged. Implementation NOT started; awaits Planner agreement.

## Slice 2 scope verification (2026-12-25, source-proven)

1. Admins CAN have nonempty assignments: scopeForUser reads
   user_operational_scopes for any user id; no authority strip exists.
2. forUser applies those assignments for admins too (scopeFilter IN lists on
   products/plans/entries), ANDed with membership. Assigned admin => narrowed
   (not organization-wide); unassigned admin (zero rows) => org-wide admitted.
3. Empty vs missing/malformed IS distinguishable: no rows -> emptyScope []
   (valid, 1=1 filters); contract function absent/invalid values -> null ->
   outcome unavailable; `-1` sentinel -> denied -> available-empty.
4. Therefore direct forUser reuse does NOT guarantee organization-wide reads
   for all eligible admins. Recommended smallest contract-preserving API:
   `ProductionPlanningComparisonService::forAdmittedOrganizations(?array $user, ?string $fromDate = null, ?string $toDate = null, int $limit = DEFAULT_LIMIT, int $scanLimit = DEFAULT_SCAN_LIMIT)`
   - Recomputes membership server-side via eligibleMembershipsForCurrentUser
     (caller cannot widen); empty => available-empty outcome (same shape).
   - Delegates to a shared private build with part_ids=[] and machine_ids=[]
     (org-wide within membership); forUser keeps its assignment filters.
   - Implementation shape: extract forUser body (post scope/membership
     resolution) into private buildComparison(...); forUser behavior
     unchanged (guarded by existing 188-check suite).
   - Controller enforces admin authority + coverage routeAccessDecision
     ('/manufacturing/coverage' -> module 'coverage', the policy's existing
     module gate) before calling; denied => service never called.
5. Verification matrix additions: assigned admin contrast (forUser narrowed
   vs forAdmittedOrganizations org-wide on same fixture), multi-org union,
   no-membership empty, foreign/NULL/orphan absence, incomplete scan,
   no-mutation counts. Authority: 120016 + 124536Z-02; no new Owner decision
   required provided the coverage decision key is accepted as-is.
Implementation NOT started; awaits Planner agreement on this contract.

## Slice 2 implemented (2026-12-25, local candidates, not pushed)

Agreement recorded 2026-12-25 under OWNER-DEC-20261225T120016Z-01 +
OWNER-DEC-20261225T124536Z-02. ProductionPlanningComparisonService gains
forAdmittedOrganizations(): service verifies admin authority, coverage
routeAccessDecision, and recomputed membership (fail-closed); shared private
buildComparison() extracted from forUser (part/machine filters parameterized;
forUser behavior unchanged, guarded by 188-check suite). Controller adds
comparison component gated by coverage decision; view renders rows with
empty/unavailable/incomplete/denied states, no mutations.
Evidence: r12-management-workspace probe 18/18 (assigned-admin contrast:
forUser narrowed [Alpha] vs forAdmittedOrganizations org-wide
[Alpha, AssemblyOnly], Beta excluded; non-admin unavailable admin_required;
no-membership available-empty; incomplete scan disclosed; multi-table
no-mutation); leader-plan-intake 188/188; pure IPM-036 25/25; PHPStan [OK];
architecture PASS; layout PASS. Coverage-denied activation for admins remains
unexpressible under current defaults (Slice 1 limitation, decision-consistency
asserted instead). Acceptance pending Planner review; browser verification outstanding.

## Slice 2 final review corrections (2026-12-25)

Response-state semantics tightened at final review: missing/invalid membership
evidence (state != ok) now returns unavailable/membership_evidence_unavailable
with zero records in forAdmittedOrganizations (previously collapsed into
available-empty); legitimately empty membership remains available-empty. View
shows unavailable text instead of an empty-success table when comparison
state != available. Coverage-denied activation for admins remains unverified
(account-class defaults limitation; decision-consistency asserted).
Slice 2 recorded implemented + database-qualified; complete R12 NOT
technically accepted; browser verification outstanding; Owner pending.

## Browser-verification assignment (Relay 0b0f9ba3, 2026-12-30)

Planner assignment accepted under standing delegation OWNER-DELEGATION-20261228T172053Z (verified in register): complete the outstanding authenticated-browser qualification for R10/R11 assigned-leader alerts and R12 Slice 2 Management Workspace (`GET /apps/manufacturing/management`, admin-gated per DemandExecutionController) in the disposable Playwright environment with seeded leader/planner/operator/foreign accounts. Verify: authorized management access + regular-operator denial, alert visibility follows assignment contracts, organization/assignment isolation incl. foreign-scope denial, desktop + 375/320px light/dark rendering (overflow, controls, fatal errors). Fix only demonstrated defects in owning layers. Results recorded below when executed.

## Browser-verification results (Pass 431, 2026-12-30)

Method: isolated Playwright Chromium against a fresh staged disposable env (isolated source root + disposable MySQL + browser-qual seed roles), PHP built-in server; desktop 1280 for the role matrix, 375/320 in light+dark for the authorized surfaces. Commands: `stage_env.sh` + `seed.php`, Playwright audits via skill `run.js`, teardown after capture (server stopped, mysqld shut down, temp root removed). No served mutations; the one DB write was a disposable-only membership fixture for the seeded admin (org-A membership) to reach the workspace `available` state.

| Surface / role | Expected | Actual (measured) | Verdict |
|---|---|---|---|
| Management `/apps/manufacturing/management` as bqadmin (platform_admin, no memberships initially) | Fail-closed unavailable, no data | "No admitted organization is available for your account." — no records leaked | PASS |
| Management as bqplanner (production_leader) | Denied (non-admin authority) | "This workspace is available to administrators only." | PASS |
| Management as bqleader / bqoperator / bqforeign | Denied | Identical administrators-only state, no data | PASS |
| Management as bqadmin + org-A membership (disposable fixture) | Available read-only workspace for admitted org | "Admitted organizations: Browser Qual A" + Dispatch Ready/Blocked, QC Demand, Assembly Demand, Production Demand tiles (all 0 in seed data); QC/assembly/comparison components individually fail-closed with administrators-only notices (route-access decisions deny in seed env) | PASS |
| Leader dashboards (bqplanner, bqleader) | Leadership view surfaces | "Leadership view" + Manufacturing Portal + Coverage/Demand cross-functional work rendered; notifications focus renders for both | PASS |
| Operator dashboard (bqoperator) | Worker view without leader composition | "Your Work" lanes (Current/Upcoming/Needs attention), no leadership portal composition | PASS |
| Foreign isolation (bqforeign, org B leader) | No org-A data visible | Dashboard/notifications render own-scope only; org-A product name absent from all foreign-session bodies checked | PASS |
| Small viewports (admin management + planner dashboard, 375/320 × light/dark) | No overflow/fatal, readable controls | Overflow 0, fatal false in all 8 combos; data-theme applied correctly (light/dark verified); screenshot at 375 dark shows readable available workspace | PASS |

Alert-content note: seeded disposable data contains no alert-triggering demands, so R10/R11 alert *items* could not be visually demonstrated; what was verified is the visibility contract — leader dashboards render the leadership/alert surfaces for assigned leaders, the operator dashboard renders worker lanes instead, notifications render per-role, and foreign-scope sessions expose no org-A content. Alert item appearance with live demand data remains unverified (recorded limitation, not a failure of the gate). No defects found requiring fixes in this pass; no production code changed.

## Alert-item verification assignment (Relay 79ece0bc, 2026-12-30)

Planner assignment accepted under standing delegation OWNER-DELEGATION-20261228T172053Z (verified in register 2269/1134): seed minimal qualifying shortage demands in a fresh disposable env and verify actual alert items — org-A assigned leaders see org-A shortage alerts on the critical surface; foreign-scope leaders and cross-org actors see none of org-A's; regular operators see only own-organization scope; non-triggering fixtures produce no false alerts. Check 375/320 in light/dark for the authorized alert surface. Fix only demonstrated defects in owning layers. Results recorded below when executed.

## Alert-item verification results (Pass 432, 2026-12-30)

Trigger/contract inspection: the only existing shortage-alert surface is the operator Critical Items focus (`/u/{username}/critical`: Parts Criticality + Material Pressure) plus the dashboard shortage tiles/KPI feed. R10/R11 persistence/escalation semantics remain unimplemented by design (lines 17-19 above) — no alert subsystem was invented. Assignment predicate: eligible organization memberships (`ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser`), the same fail-closed contract the Pass 372 daily-order chart uses (unresolved -> legacy NULL-organization rows only).

Method: fresh staged disposable env + browser-qual seed; disposable-only fixtures inserted directly in the staged DB: shorted daily orders for org-A product (shortage 25) and org-B product (shortage 40), a fully-covered org-A product (coverage 100, shortage 0, stock=demand), org-A/org-B materials with part-material maps and today's production plans (required 100kg A / 120kg B, zero on hand), and a disposable `bqunassigned` production-leader user with a dashboard assignment but no organization membership. Pre-fix audit demonstrated the leak: every role (foreign leader, regular operator included) saw BOTH organizations' part rows on `/critical`, and dashboard tiles named both products.

Defect found and fixed (owning layer): `ProductionKpiReadService::criticalPartsDetailRows` had no organization predicate at all (`materialShortageDetailRows` likewise), and `criticalPartsInsights`/`materialShortageInsights`/`criticalPartsCountForDate`/`materialShortageCountForDate` were global. All six reads now take the actor's eligible organization ids and apply the shared Pass 372 predicate on the product's `organization_id` (material reads join via the plan product, mirroring MaterialsAdapter visibility). The three Shell callers (`OperatorSurfaceComposer` critical builders + extracted `resolveEligibleOrganizationIds()` also reused by the chart, `OperatorDashboardInsightsComposer` tiles, `OperatorKpiFeedService` KPI feed) resolve memberships server-side. No Core, schema, permission or route changes.

| Case (after fix) | Expected | Actual (measured) | Verdict |
|---|---|---|---|
| bqplanner (org-A leader) `/critical` | Org-A alerts only | BQ Widget (shortage 25) + BQ Alert Material A (100.00 kg) present; BQ Foreign Widget / Material B absent; covered fixture absent | PASS |
| bqleader (org-A leader) `/critical` | Org-A alerts only | Identical to planner | PASS |
| bqoperator (org-A operator) `/critical` | Own-organization only (Critical Items is an existing all-workspace surface linked from the operator dashboard tile — not leader-gated by any existing contract) | Org-A rows only; no org-B content | PASS (own-org) |
| bqforeign (org-B leader) `/critical` + dashboard | No org-A content | B-part/B-material only on both surfaces; no org-A names anywhere in body | PASS |
| bqunassigned (leader, no memberships) `/critical` + dashboard | Fail-closed empty | Neither organization's rows; no alert content | PASS |
| Non-triggering covered fixture (org-A, coverage 100%, shortage 0) | No false alert | Absent from `/critical` for planner/leader/operator (present only in non-alert chart product listing on dashboard) | PASS |
| Planner `/critical` at 375/320 light+dark | Readable, no overflow/fatal | Overflow 0, fatal false, correct data-theme in all 4 combos; 320px dark screenshot shows only org-A rows, fully readable | PASS |
| Dashboard tiles after fix (all roles) | No cross-org names | Org-A users: A names only; foreign: B only; unassigned: neither | PASS |

Argument for the operator row, stated plainly: the assignment text said "no org-A alerts for regular operators"; the existing product contract links Critical Items from every workspace user's dashboard tile and gates it only by manufacturing availability + own-workspace jail, so making it leader-only would be a new permission rule (outside fix-only-demonstrated-defects authority). What was demonstrated and fixed is the cross-organization leak; the operator now sees exactly their own organization's alerts. If the Planner/Owner want leader-only critical items, that is a separate permission decision.

Suites: r12-management-workspace disposable probe 18/18 PASS; leader-plan-intake 188/188 PASS; served-bootstrap-loading 35/35; report-hub-builder 144/144; business-module-contract + shell-CSS gates PASS. Scoped PHPStan on the four changed files emits no file-level errors but exits 1 on pre-existing unmatched baseline ignores for missing `apps/SBAIO/modules/*/routes.php` paths (untouched by this pass). Staged env torn down (server stopped, mysqld shut down, temp root removed). LP browser-verification remainder (Passes 431-432) is now complete on this evidence; technical acceptance pending Planner review, Owner acceptance separate. Procurement Core decision remains pending explicit Owner approval (unchanged).

## Planner technical acceptance (Relay 04638aa3, 2026-12-30)

Planner technically accepted Pass 432 (commit 13e1771d) on reported evidence; Owner acceptance remains separate and pending. Preserved decisions: the cross-organization Critical Items leak was a real defect fixed at the owning KPI predicate; workspace-wide Critical Items access within the actor's organization is preserved (leader-only alerts and general critical-item visibility are distinct contracts). Verified positive/negative cases (Pass 432 table) and the unrelated pre-existing PHPStan baseline issue (unmatched soft ignoreErrors for missing apps/SBAIO/modules/*/routes.php paths, exit 1 with no file-level errors) are preserved as recorded. Browser qualification is not to be repeated for this job.
