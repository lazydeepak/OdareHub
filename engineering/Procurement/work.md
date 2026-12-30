# Procurement — Work

## 2026-12-30 — Pass 483 Required receipt location implemented (creation-only, product-org-keyed)

- createReceipt: resolves line product server-side; org-owned product + missing location rejected pre-insert; named location must also match product org (PO-org check unchanged); NULL-org products + no-line/no-product preserved; missing product row preserved as-is (reported case, not reclassified). Posting/reversal untouched (NULL drafts grandfathered).
- Disposable receipt-stock probe extended (29 checks in its RESULTS group, SUITE PASS): owned missing received/posted denied zero effects, legacy NULL-org unlocated preserved, no-line no-stock, mismatch denied, grandfather draft posts NULL. Transfer/cycle-count suites PASS, phpunit 472/2792, analyse exit 0, gates PASS. No form change (form has no line/product context; server authoritative). Claimed pending review.

## 2026-12-30 — Pass 483 IN PROGRESS required receipt location (product-org-keyed, creation-only)

- Implementing agreed bounded rule in createReceipt: org-owned line product requires named location at creation (existing PO-org/activity validation reused + product-org consistency for named ops); NULL-org products stay NULL-only legacy; no-line/no-product exempt; existing NULL drafts grandfathered at posting; reversals unchanged. No schema/backfill/Core changes. Disposable probe extension + suites to verify.

## 2026-12-30 — Pass 482 Required-location rollout DESIGN (receipt paths inspected, no changes)

- Cross-owner design input recorded in Manufacturing inventory brief Pass 482: receipt create/post/reverse all funnel through ProcurementOverviewService with optional location validated against PO org at creation and product org at Ledger posting; NULL-org PO/product receipts cannot take named locations today.
- Recommended future scope (needs separate agreement): creation-time requirement keyed on org-owned line product, reusing existing validation; NULL-org/no-product receipts exempt; pre-existing NULL drafts grandfathered at posting; no backfill/schema/Core changes. No Procurement code changed in this pass.

## 2026-12-30 — Pass 460 Optional receiving location capture implemented (disposable-qualified)

- Additive migration 20261230_000003 (nullable procurement_receipts.location_id, no cross-app FK) + guarded ensureSchema column; createReceipt validates optional location (active + PO-org match) inside its transaction before insert; postReceiptToStock threads receipt location + authenticated actor into LedgerMutationService within the existing posting transaction; reverseReceiptStock resolves location from the original IN ledger movement so receipt-field tampering cannot redirect reversal. Admin receipt form gains org-filtered optional location select (en/ja/ne).
- Disposable probe (receipt-stock section 7): located IN posts to selected location exactly once; reversal after receipt-field tamper still compensates original location (net zero per location); foreign/inactive capture refused with no receipt row; unlocated owned-PO receipt posts/reverses in NULL bucket; per-location balances reconcile. Suites: procurement-receipt-stock PASS, procurement-concurrency PASS, report-acceptance PASS, composer analyse exit 0, bootstrap 35/35, gates PASS. No persistent/live changes.

## 2026-12-30 — Pass 442 Per-action authority enforcement implemented (Owner-approved)

- Recovery check confirmed no prior implementation (HEAD==origin 793b8f81, no Core entry, no controller checks); Owner decision recorded in packet/brief/register before coding (Relay 34e918e6 delegation + Planner package approval).
- Core: APP_PERMISSION_GRANTS['procurement'] = view+manage (approve excluded). Controller: requirePermission() fail-closed on all 11 mutation handlers (approve=approve-permission, others manage) before service calls; org predicate/lifecycle guards unchanged; new-record org validation already enforced (verified, unchanged).
- Qualification (disposable): mutation-authority probe extended 32/32 PASS (assignment-only view/manage true approve false; explicit approve true; tv_display all false; platform_admin approve via served-equivalent role seeding; structural manage/approve wiring); procurement-concurrency PASS (receipt replay exactly-once); report-acceptance PASS after aligning Erin fixture to approved seeding contract; read-contract PASS; composer analyse exit 0, no new ignores; bootstrap 35/35; core-lock approved-exception + business-module/capability/layout gates PASS.

## 2026-12-30 — Pass 430 Authority decision presented to Owner (no enforcement change)

- Decision packet presented via the existing process: `docs/architecture/procurement-authority-decision-request-2026-12-30.md` — exact Core grant diff (view+manage by assignment, approve explicit-only), action mapping (receipt posting to manage pending Owner confirmation), NULL-org interim exception recommendation (retain now; backfill+strict denial as separate authorizations). No Core/permission/code changes made; Pass 425 org predicate + lifecycle guards remain the enforcing ceiling. Register blocker/release condition unchanged and now points at the packet.

## 2026-12-30 — Pass 427 Concurrency fixture repair + targeted runner registration

- Root-caused the 6 baseline concurrency failures (identical pre/post Pass 425): missing products/stock_ledger_entries in the probe's minimal disposable DB while receipt workers post through LedgerMutationService. Fixture now provisions owning schemas idempotently (products table + fixture product 1 + LedgerMaintenance::ensureSchema()); assertions unchanged. Targeted acceptance: `OH_TEST_ONLY=procurement-concurrency` SUITE PASS (probe 13/13: both concurrent posted receipts commit, distinct rows, total == ordered, order closed, duplicate ref exactly one writer). Registered as its own runner case. procurement-mutation-authority + procurement-report-acceptance re-PASS; bootstrap-loading 35/35; gates PASS.

## 2026-12-30 — Pass 426 Authority contract: mapping recorded, NULL-org tested, concurrency classified

- ACL resolution traced: can() = role matrix (platform_admin/admin get all registered incl. DB core_app_permissions) + access profiles + explicit assignment permissions + APP_PERMISSION_GRANTS (no procurement entry, grep-verified). Enforceable today without Core change: nothing for app-assigned users (enforcement would lock them out) — so no permission enforcement landed; exact proposed Core grant diff + action mapping recorded in brief/decisions as the release condition.
- NULL-org policy explicit + tested: readers return null, controller gate skips, lifecycle approval succeeds for app-access actors (probe cases added; suite now 21/21). Service-level bypass check: only same-app internal callers (auto-close, recompute) plus read-only cross-app consumers — controller remains the single admission boundary.
- Concurrency baseline classified: probe_procurement_concurrency 7/6 identical pre/post Pass 425 (stash A/B); root cause is missing products/stock schema in the minimal fixture (receipt workers roll back on stock posting), unrelated to authority/lifecycle changes. Recorded as pre-existing fixture gap.

## 2026-12-30 — Pass 425 Mutation authority: record org predicate + lifecycle guards

- Traced all 11 mutation routes to services: gaps were (1) no actor→record-organization membership check on ID-addressed mutations (cross-org mutation by ID possible for any procurement app-access holder), (2) no terminal-state lifecycle guards (approve cancelled/closed resurrects; issue cancelled PO), (3) per-action permissions declared in manifest but nowhere enforced or granted (decision-gated, recorded in brief).
- Implemented at owning boundaries: controller `requireRecordOrganizationId()` gate on 8 record-mutation handlers (service readers added), service terminal/source guards inside existing locked transactions. Suppliers remain global-master app-access+CSRF by schema design. Receipt stock posting/reversal untouched.
- Verified: new disposable probe procurement-mutation-authority 19/19 PASS; procurement-report-acceptance + procurement-read-contract PASS; builder probe 144/144; bootstrap-loading 35/35; gates PASS. procurement-concurrency probe shows identical 7-pass/6-fail counts with and without this change (stash A/B verified) — pre-existing manual-env baseline, not a regression.

## 2026-12-29 — Pass 415 Slice C: Procurement report registry for hub discovery

- New `apps/Procurement/Services/ModuleReportRegistryService.php`: declares the app-owned report (procurement.report.overview) gated by core_apps enabled status, degrading to empty when missing/disabled/unreadable. Hub links View only (export requires category param, stays destination-operated behind admission gates). No business-logic duplication; ProcurementReportService/datasets unchanged. procurement-report-acceptance suite PASS.

## 2026-12-29 — Pass 358 Cross-App contract method docblocks

- Documentation-only increment: why-focused docblocks for 24 previously undocumented Procurement contract methods (21 in overview/report/operator-surface services plus intake-descriptor construction/idempotency and organization-scope id parsing found on full Services-directory rescan). Documents creator-ownership-before-join operator reads, locked request/PO status writes (cancel/issue guards, audit-on-change), receipt transition lock ordering with PO-first locking, posted stock posting and posted->cancelled compensating-OUT reversal, PO status recomputation from posted quantities, strict status vocabularies vs creation defaults, intake idempotency-key source-only identity, and report filter/CSV exactness. Re-scan: **0 undocumented methods across all Procurement Services-directory files (105 methods)**. Diff is docblocks plus fixer blank-line normalization in two files. Verified: `procurement-read-contract` PASS; `procurement-receipt-stock` PASS; `procurement-report-acceptance` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); business-module + capability-ownership gates PASS; repo-layout PASS (2 documented warnings); PHPStan/CS clean.

## 2026-12-28 — Pass 255 ProcurementRecentReadService extracted

- Procurement entity-summary rows for the Shell recent-activity feed (request/order/receipt with product labels) moved verbatim from OperatorRecentActivityComposer into new Apps\Procurement\Services\ProcurementRecentReadService; Shell delegates when using production defaults (injected paths preserved). No behavior change (recent-activity probe 24/24).


## 2026-12-28 — Pass 227 Report product labels via Catalog seam

- `ProcurementReportService` no longer JOINs the Manufacturing-owned
  `products` master (7 sites removed). Display labels are filled
  through `Plugins\Products\Services\ProductReadService::labelsByIds()`
  (organization-scoped batch read; cross-organization products never
  disclosed; legacy NULL-organization products keep prior display
  behavior; missing catalog degrades labels to null, matching LEFT
  JOIN miss semantics). Disclosure gates unchanged (receipt labels
  only when purchase-order disclosure is on). Verification:
  database-free report probe 71/71, disposable
  `procurement-report-acceptance` suite PASS, catalog contract probe
  8/8, PHPStan/CS/gates clean, live `/apps/procurement/report`
  browser-verified.


## 2026-12-16 — OH-PROC-REPORT-ACCEPTANCE-01 disposable authenticated acceptance

**Status: IMPLEMENTED as qualification (database-free 71/71; disposable
authenticated HTTP 37/37; governed suites 7/7).**

- [x] Baseline `f9519cd2f547a9101092b0e70f8fa9021f64b0a4` (parallel
      ProductionEntries cycle committed; tree clean apart from the
      authorized test-only diff at first execution, and later parallel
      ProductionEntries edits remain outside this diff, untouched).
      Authorized test-only diff only: new
      `apps/Procurement/Tests/probe_procurement_report_acceptance.php` plus
      one `OH_TEST_ONLY=procurement-report-acceptance` dispatch case in
      `scripts/testing/run_business_integrity_regression.sh`. No product,
      Core/Auth/ACL, schema, or permission changes. Staged source manifest
      and disposable config fingerprints verified by the runner before/after.
- [x] Authenticated loopback HTTP acceptance over real login/CSRF:
      unauthenticated denial; single-org auto-admission and multi-org
      explicit selection; non-member/malformed organization fail-closed;
      no-`procurement.view` denial (report state + export 403); no-app-access
      denial; cross-tenant and NULL-owned exclusion across report, exact
      trace, and CSV; request/PO/receipt natural grain; contradictory-line
      receipt exclusion; composite-FK cross-organization PO forgery rejected
      by the database (constraints not weakened); exact-decimal outstanding
      quantity (10.00 − 4.00 posted = 6.00); CSV formula neutralization;
      invalid filter/category states (400, no CSV headers); empty-period
      state; preview bounded at 25 rows with complete-population summaries
      (27 draft); exact trace none/invalid states; business tables unchanged
      after all report consumption.
- [x] Cleanup: probe-owned HTTP server terminated in `finally` plus a
      shutdown guard on success and failure runs (verified `stopped=1`,
      `socket_removed=1`, `cleanup=true`, `installed_service_preserved=true`
      including on the two initial fixture-shaping failure runs); seeded
      disposable runtime roots removed; runner removal limited to its own
      temp root; installed MySQL untouched.
- [ ] Authenticated **browser** interaction and print layout remain
      unverified (HTTP acceptance only). Category-module restriction over
      HTTP, unavailable-membership-evidence state, and the 5,000-row export
      truncation boundary remain DB-free-covered only: the legacy
      per-module visibility fixture field is intentionally not shaped in
      this probe because the migration-debt/surface gates treat it as new
      runtime-truth risk in diff additions (identical fixture DDL in the
      committed PROC-006 precedent probe passes on committed state).

Evidence: `probe_procurement_report_acceptance.php` (**37/37**);
`probe_procurement_report.php` **71/71**; tenant scope **15/15**; operator
trace **28/28**; operator queue **20/20**; PO ownership **38/38**;
static suites PASS; `authorizer=PASS checks=24`; `REGRESSION RESULTS
suites=7 failed=0`.

## 2026-12-15 — OH-PROC-REPORT-01 final integrity closeout

**Status: IMPLEMENTED (database-free 71/71).**

- [x] PO-rooted trace internal request validation independent of
      disclosure; simultaneous roots validated as one consistent pair
      or rejected as invalid.
- [x] Outstanding balances from mutually valid line populations only,
      with per-Product completeness flags; beyond-capacity aggregates
      remain exact via integer cents.
- [x] Trace line previews bounded at 50 with disclosed truncation;
      receipt-derived PO aggregates retained under the existing PO
      contract (raw receipts remain receipts-gated).
- [x] Planner dispositions A–E recorded in the decision package as
      recommendations (not approved policy), including the supplier
      catalog clarification for Decision C; Procurement authority
      work is parked pending Owner decisions.

Evidence: `probe_procurement_report.php` (**71/71**); operator trace
**28/28**, queue **20/20**, read-safety **74/74**; architecture gates
PASS. No mutation, schema, or permission changes.

## 2026-12-15 — OH-PROC-ADMIN-SCOPE-01 decision package

**Status: RECORDED — Owner decisions required; no authority changed.**

`docs/architecture/oh-proc-admin-scope-decision-package-2026-12-15.md`
records per-surface scope evidence (broad app-authorized admin lists
are the implemented contract, not a demonstrated bypass of an enforced
rule), five concrete decisions (A administrative scope — recommended
phased per-category organization scoping; B supplier catalog —
recommended confirmed shared master data; C mutation action matrix —
recommended manage/approve mapping plus organization predicates;
D NULL-owned legacy preservation; E demand intake — recommended
Product-organization parity), and the narrowed OH-AUTO4-PROC-001
disposition. Broad admin list behavior is unchanged pending approval.

## 2026-12-15 — OH-PROC-ADMIN-SCOPE-01 exact purchasing trace (functional increment)

**Status: IMPLEMENTED (database-free 66/66).** Preceded by the report
integrity closeout `3070ced` (PO request-parity admission, posted
PO/line parity, cents-based outstanding, per-category disclosure,
operator trace parity; probe 55/55).

- [x] Exact request/PO trace inside the existing report with strict
      references, organization admission, parity-verified linked
      evidence, per-category disclosure withholding, distinct
      invalid/none/denied/unavailable states, and confined return
      navigation preserving organization and filters.
- [x] Administrative scope reconciliation and Owner decision package
      recorded separately (see OH-PROC-ADMIN-SCOPE-01 decision record);
      no broad admin list behavior was changed.
- [ ] Authenticated rendering and database-backed trace queries remain
      deferred qualification.

Evidence:
`apps/Procurement/Tests/probe_procurement_report.php` (**66/66**);
operator trace **28/28**, queue **20/20**, read-safety **74/74**,
receipt handoff **13/13**, PO ownership **38/38**; architecture
gates PASS. No mutation, schema, or permission changes.

## 2026-12-15 — OH-PROC-REPORT-01 Procurement operational reporting and export

**Status: IMPLEMENTED (database-free 48/48).**

- [x] `ProcurementReportService` (owner-local): strict filter
      normalization with per-category inclusive period semantics,
      eligible-organization enumeration with single-organization
      auto-admission, three natural-grain datasets (requests with
      org-parity linked PO; PO lines with posted/outstanding evidence;
      receipts via admitted PO with line-parity admission and
      contradictory-row counting), exact-decimal Product-grouped
      summaries, bounded preview/export (5,000/category, disclosed).
- [x] Controller admission shared by page and CSV: `procurement.view`,
      per-category module access, membership-proven organization;
      readiness-gated, no schema initialization, no mutation.
- [x] Canonical `/apps/procurement/report` + `/apps/procurement/export`
      routes with manifest menu/runtime registration; no aliases
      (none previously existed); EN/JA/NE labels.
- [x] Administrative scope findings recorded in decisions.md
      (broad app-authorized lists retained; explicit follow-up
      candidate **OH-PROC-ADMIN-SCOPE-01** to decide organization
      scoping for dashboard/lists — not silently changed).
- [ ] Authenticated rendering and database-backed aggregation remain
      deferred qualification. OH-AUTO4-PROC-001 mutation authority
      remains blocked as narrowed by OH-AUTO4-PROC-006.

Evidence:
`apps/Procurement/Tests/probe_procurement_report.php` (**48/48**);
operator queue filters **35/35**, trace **28/28**, queue **20/20**,
read-safety **74/74**, receipt handoff **13/13**, PO ownership
**38/38**, tenant scope **15/15**; architecture gates PASS. No Core/
Auth/ACL, schema, permission-key, or mutation changes.

**Rolling queue:** (1) OH-PROC-ADMIN-SCOPE-01 decision (organization
scoping for broad admin lists) or OH-PROC-MUTATION-AUTHORITY-01
package; (2) request→order→receipt continuity refinements;
(3) Manufacturing posting/dispatch Owner decisions (retained);
(4) SBAIO personnel decisions (retained).

## 2026-12-15 — OH-OPS-DOMAIN-RECONCILIATION-01 blocker reconciliation

**Status: RECORDED — PROC-001 narrowed by PROC-006; mutation authority
still blocked; reporting recommended as next increment.**

- OH-AUTO4-PROC-001's tenant-source blocker is resolved by
  OH-AUTO4-PROC-006: organization columns/FKs on requests and purchase
  orders, verified-membership creation stamping, conversion parity,
  and organization-scoped read projections.
- Still unresolved: record-level mutation authority. Status, supplier,
  and receipt mutation services take an actor string with no
  organization predicate or per-action permission mapping, so the
  historical blocker disposition stands for mutation scope.
- Recommended next Procurement increment (ready, read-only):
  **OH-PROC-REPORT-01** — organization-admitted operational reporting
  and CSV export over requests/Purchase orders/receipts (receipt
  organization via purchase order). No mutation authority is created.
- Full reconciliation: `docs/architecture/archive/audits/oh-ops-domain-reconciliation-2026-12-15.md`.
  Historical PROC-001/PROC-002/PROC-004/WORKFLOW-001 records below are
  preserved unchanged.

## 2026-10-30 — OH-AUTO4-PROC-001 mutation dependency reconciliation

**Status: Blocked — no mutation currently satisfies the complete safety contract.**

- [x] Verified HEAD and `origin/main` parity at
  `35e4782fdcc72ee457a25ec891f666621f13a849`.
- [x] Confirmed OH-AUTO4-PROC-001 has no prior completion record and is not
  actively implemented in the repository.
- [x] Audited supplier, request, purchase-order, and receipt mutations,
  including route/controller authorization, lifecycle checks, transactions,
  audit behavior, record locks, and duplicate/concurrency evidence.
- [x] Confirmed the strongest approved-request conversion path still lacks an
  organization/tenant source and record-level mutation authority.
- [x] Preserved the existing read-only operator boundary and all unrelated
  working-tree artifacts; no code or speculative mutation probe was added.

Dependency record: `docs/architecture/archive/oh-auto4/oh-auto4-proc-001-procurement-mutation-dependency-reconciliation.md`.


## 2026-10-25 — OH-AUTO3-PROC-WORKFLOW-001 PO-to-receipt handoff

**Status: COMPLETE — bounded workflow handoff integrated.**

- [x] Confirmed the existing request → PO → receipt chain and its service-owned
  transaction, CSRF, app-access, audit, and status-transition boundaries.
- [x] Identified the concrete completion gap: the PO list had no handoff to the
  existing receipt-create route, forcing manual navigation and PO lookup.
- [x] Added a localized Receive action for issued/partially received POs and
  bounded GET preselection of the existing receipt form's `po_id` field.
- [x] Run the focused handoff and neighboring Procurement regression probes,
  repository gates, and final diff review before integration.

## 2026-10-24 — OH-AUTO3-PROC-001 own-request queue filters

- [x] Added bounded read-only filters for request reference, established request
  status, exact `needed_date`, and inclusive `needed_from`/`needed_to` ranges.
- [x] Preserved exact authenticated `created_by` ownership as the first query
  predicate, followed by filters, deterministic ordering, and the existing
  bounded result limit. Latest linked PO projection remains unchanged.
- [x] Invalid, array-shaped, unsupported, control-character, oversized,
  impossible-date, mixed exact/range, and reversed-range inputs fail closed
  without returning the full queue. No overdue rule was invented.
- [x] Added localized EN/JA/NE GET controls and same-user reset navigation;
  the operator surface remains read-only with no mutation controls.
- [x] Added `apps/Procurement/Tests/probe_operator_request_queue_filters.php`;
  database-free coverage passes **31/31**. No database-backed Procurement
  probes were run.

## 2026-10-21 — OH-AUTO2-PROC-004 authenticated runtime acceptance

**Status: ACCEPTED — bounded disposable-runtime acceptance complete.**

The creator-owned read-only operator request queue was exercised through the
real authenticated loopback HTTP path from a runner-owned staged source root
and runner-owned MySQL database. Alice and Bob each saw only their exact
creator-owned request; Alice saw the approved status, quantity, needed date,
and linked purchase order. Cross-handle access, manage-only, approve-only,
unassigned, display, anonymous, and blank/space/NULL ownership cases all
failed closed as required. Existing admin Procurement pages remained HTTP 200,
and the operator queue rendered no mutation controls.

The first runtime pass exposed two generic Shell integration defects: a
missing `OperatorSurfaceContributionRegistry` import in `apps/Shell/routes.php`
and missing `permissions` forwarding in
`apps/Shell/Services/OperatorLayerService.php`. Both were corrected minimally
and the final staged matrix passed. No Procurement business logic, permission,
schema, Core, or mutation behavior changed.

Evidence: `docs/architecture/archive/oh-auto2/oh-auto2-proc-004-runtime-acceptance-2026-10-21.md`.
Offline queue probe remains **20/20**. Final disposable dump SHA-256 is
`9198c0494003cf11622b355e3decc6025ac1a37aef11cecb3cf4f423b1ab36d6`; the
attestation JSON SHA-256 is
`6e0e8b437daed196fd48fc7df8bf4c65b6047d02869df5f2a1f83e714203e678`.
Production access was not attempted; approval, cancellation, PO creation,
supplier, receiving, and installed-database rollback remain deferred.

## 2026-10-21 — OH-AUTO2-PROC-002 Procurement Workflow Discovery

**Status: IMPLEMENTED — bounded read-only first stage.**

The accepted product decision selected one concrete unfinished capability: a
Procurement operator request review/approval queue under `/u/{username}`. The
existing request → purchase-order → receipt workflow is implemented through
admin-only `/apps/procurement/*` routes and the existing service boundary, but
Procurement has no operator capability declaration, operator route/view,
record-scope contract, or defined `procurement.manage`/`procurement.approve`
operation mapping.

The accepted first stage is own requests only, requiring Procurement
assignment plus explicit `procurement.view`. Exact creator ownership is
verified from both sanctioned creation paths: both pass the canonical
authenticated email and persist it to `created_by`. Null/blank/ambiguous rows
fail closed. Approval, cancellation, PO creation, supplier mutation, and
receiving remain deferred.

Implementation files: `apps/Procurement/Services/OperatorSurfaceContributionService.php`,
`apps/Procurement/Services/ProcurementOverviewService.php`,
`apps/Procurement/Views/operator/requests.php`, Procurement manifest/locales,
and the generic contributed-focus bridge in Shell. Focused offline probe:
20/20; PHP lint and diff hygiene pass. No database mutation or production
operation occurred.

Evidence: `docs/architecture/archive/oh-auto2/oh-auto2-proc-002-procurement-workflow-discovery-2026-10-21.md`.
The completed OH-AUTO2-PROC-001 supplier acceptance and OH-AUTO2-119–135
integrity records were reused; no completed audit was repeated.

## 2026-10-20 — Preserved OH-AUTO1-034 baseline reconciliation

Status: NO CHANGE REQUIRED — NO NEW CONFIRMED DEFECT

Evidence reviewed:
- apps/Shell/Composers/OperatorWorkerWorkComposer.php (resolveDestination, bindTaskSelector, isSafeOperatorUrl)
- apps/Shell/Tests/probe_operator_worker_dashboard.php (26 assertions)
- apps/Shell/Composers/OperatorNavigationComposer.php (navigation links)

Findings:
- Navigation authorization controls work correctly (intentional design, not defects)
- resolveDestination() produces safe same-user relative operator routes and suppresses unauthorized destinations
- bindTaskSelector() canonicalizes task selectors to the assigned task identity
- All 26 probe assertions pass: current/upcoming/attention lanes, identity binding, authorization, route access, read-only suppression
- No reproducible usability defect demonstrated by source evidence

Disposition:
No change to navigation safeguards is authorized without demonstrated failure evidence.
Status: OH-AUTO1-034 remains BASELINE RECONCILED — NO NEW CONFIRMED DEFECT.
Recommendation: Select next concrete backlog item (e.g., Manufacturing Processing workspace or verified feature gap).
Preserved: OH-AUTO2-135 IMPLEMENTED — ACCEPTANCE PENDING; OH-AUTO1-034 BASELINE RECONCILED.
No Core changes, no SQL, no deployment, no destructive Git operations performed.

## Restored historical Procurement work record through 2026-10-17

### Current Focus

State the current verified objective.

## 2026-10-16 — OH-AUTO2-119 supplier eligibility integrity

- [x] Confirmed the existing supplier lifecycle contract: `active` is eligible;
  `inactive`, `disabled`, and `blocked` are rejected by approved-request
  conversion. The manual order form requires a supplier, while the existing
  service contract preserves nullable/automatic supplier behavior.
- [x] Centralized that existing rule in `assertSupplierEligible()` and applied
  it to manual order creation before schema access, transaction opening, PO
  insertion, linked-request closure, or audit creation. Approved-request
  conversion uses the same rule.
- [x] Isolated fake-reader and source-order proof passes **22/22**; no database,
  SQL, browser, activation, or deployment operation was used.
- [x] Existing route app-access/CSRF authority and transaction boundaries remain
  unchanged. Historical orders are untouched.

## 2026-10-16 — OH-AUTO2-120 eligible supplier selection

- [x] Added `eligibleSupplierOptions()` with the established
  `inactive`/`disabled`/`blocked` filter applied before supplier ordering and
  the existing result limit.
- [x] Requests and purchase-order forms now use the eligible source; dashboard
  supplier administration retains unrestricted `supplierOptions()` so inactive
  suppliers remain selectable for review/reactivation.
- [x] Preserved the required manual supplier selector, approved-request Auto
  supplier option, historical order loading, and server-side
  `assertSupplierEligible()` authority.
- [x] Isolated selection/source/rendering contract proof passes **16/16**; no
  database, SQL, browser, activation, or deployment operation was used.

## 2026-10-16 — OH-AUTO2-121 manual request-link integrity

- [x] Confirmed the existing approved-request conversion contract: linked
  requests must be approved, must exist, and may have only one purchase order;
  conversion already locks the request row before checking linkage.
- [x] Applied the same validation and row-lock boundary inside manual order
  creation. Standalone orders with no request retain their existing behavior.
- [x] Added `eligibleRequestOptions()` for the manual order form only; request
  history listings remain unrestricted and the empty standalone option remains.
- [x] Isolated linkage/transaction/source proof passes **26/26**; no database,
  SQL, browser, activation, or deployment operation was used.

## 2026-10-16 — OH-AUTO2-122 controller write-authorization closure

- [x] Confirmed all 12 registered Procurement POST routes already enforce app
  access, while nine controller entry points lacked the same direct guard.
- [x] Added `Auth::requireAppAccess('procurement')` before CSRF, input handling,
  and service dispatch in the nine missing methods. The three OH-AUTO1-051
  protected methods remain unchanged.
- [x] Expanded the write-authorization probe to all 12 controllers/routes;
  **112/112** assertions pass. No service permission policy was duplicated.

## 2026-10-16 — OH-AUTO2-123 non-mutating Procurement GET pages

- [x] Confirmed all four Procurement GET routes called
  `ProcurementOverviewService::ensureSchema()`. Dashboard activity and list
  transition enrichment also reached `AuditLogService::ensureSchema()`.
- [x] Removed schema initialization from the four GET route closures and made
  the Procurement read path inspect required table/column metadata only.
  Missing or incompatible essential storage now fails closed with an explicit
  unavailable state; optional audit storage is reported separately.
- [x] Preserved `ensureSchema()` in POST/mutation routes and business write
  paths. No Core or AuditLogService change was made.
- [x] Isolated GET read-safety proof passes **61/61**; requested linkage,
  supplier, authorization, form, receipt, and transaction regressions pass.
  No database, SQL, browser, activation, or deployment operation was used.

## 2026-10-16 — OH-AUTO2-124 GET readiness contract completeness

- [x] Audited the GET dependency matrix: Procurement supplier, request, PO,
  PO-line, and receipt reads; request/PO/supplier joins; status filters; ID
  ordering; complete audit activity fields and app filter; and optional
  Manufacturing-demand/request join fields.
- [x] Extended metadata readiness to validate the demonstrated selected,
  joined, filtered, ordered, and grouped columns. Incomplete audit storage is
  unavailable rather than treated as empty history.
- [x] Optional Manufacturing-demand storage now has separate readiness and
  unavailable presentation; Procurement pages are not blocked by that source.
- [x] Isolated readiness contract proof passes **74/74**; no database, SQL,
  browser, activation, or deployment operation was used.

## 2026-10-16 — OH-AUTO2-125 CSRF-before-provisioning integrity

- [x] Confirmed all 12 Procurement POST routes previously ran app access,
  session boot, schema initialization, then controller-level CSRF validation.
- [x] Added the existing `Auth::requireCsrf()` call after session boot and
  before `ProcurementOverviewService::ensureSchema()` on every POST route.
  Controller-level CSRF checks remain unchanged as defense in depth.
- [x] Expanded route/controller authorization proof passes **160/160**;
  invalid-token rejection is structural/instrumented, with no database,
  schema, browser, activation, or deployment operation.

## 2026-10-16 — OH-AUTO2-126 receipt purchase-order identity integrity

- [x] Confirmed `createReceipt()` previously normalized missing, zero,
  negative, and malformed `po_id` values to `null`, conditionally skipped the
  purchase-order lookup, and could proceed to receipt insertion with a null
  identity. The receipt form itself requires a PO; `po_line_id` remains
  intentionally optional.
- [x] Added strict receipt-only PO identity normalization before audit/schema
  setup and made the existing purchase-order `FOR UPDATE` lookup unconditional
  for valid identities. The validated exact PO ID is used for insertion and
  posted-status recomputation.
- [x] Added isolated injectable-reader and source-order proof: **18/18**.
  Existing receipt-line, transaction, authorization, GET-readiness, supplier,
  linkage, and form regressions remain passing. No database, SQL, browser,
  activation, or deployment operation was used.

## 2026-10-16 — OH-AUTO2-127 receipt posting transaction integrity

- [x] Confirmed `setReceiptStatus()` previously updated the receipt, recorded
  audit, and recomputed PO status without one transaction or a PO lock.
- [x] Added one explicit commit/rollback boundary. Posting now establishes the
  receipt's PO, locks the PO first, re-locks and revalidates the receipt, then
  performs update, audit, recomputation, and one commit.
- [x] Isolated transaction/order proof passes **24/24**, including simulated
  update, audit, and recomputation failures rolling back. No database, SQL,
  browser, activation, or deployment operation was used.

## 2026-10-17 — OH-AUTO2-127R receipt posting reconciliation

- [x] Confirmed the prior implementation left audit DDL reachable through
  `AuditLogService::logEvent()` inside the transaction and performed the first
  receipt identity read after transaction start.
- [x] Moved explicit audit initialization before transaction start and moved
  preliminary receipt-to-PO discovery outside the transaction. The transaction
  now begins with PO `FOR UPDATE`, then receipt-row `FOR UPDATE` revalidation,
  update, audit, recomputation, and one commit/rollback boundary.
- [x] Strengthened the source/call-graph and instrumentation proof to **29/29**;
  no database, SQL, browser, activation, or deployment operation was used.

## In Progress

- [x] OH-AUTO2-128 — validated and canonicalized receipt status during creation
  before audit/schema setup, transaction opening, or receipt insertion; preserved
  the existing `received`/`posted`/`cancelled` contract and verified in isolation.

- [x] OH-AUTO2-129 — direct PO issue/cancel transitions now use a bounded
  Procurement transaction without changing receipt recomputation ownership.

- [x] OH-AUTO2-130 — direct request approval/cancellation transitions now use
  a bounded Procurement transaction without changing PO-conversion ownership.

- [x] OH-AUTO2-131 — manual PO creation now validates and canonicalizes status
  before audit setup, transaction opening, and insertion while preserving the
  existing six-status vocabulary and draft default.

- [x] OH-AUTO2-132 — manual request creation now validates and canonicalizes
  status before reference generation, audit access, and insertion while
  preserving the existing four-status vocabulary and draft default.

- [x] OH-AUTO2-133 — manual request insertion and creation audit now share one
  explicit transaction with audit initialization before transaction start and
  rollback on exceptions or non-OK audit results.

- [x] OH-AUTO2-134 — supplier selection now trims ordinary spaces before the
  established exclusion-based inactive/disabled/blocked filter, preserving
  null and legacy-status eligibility.

## 2026-10-17 — OH-AUTO2-134 supplier eligibility normalization alignment

- [x] Confirmed the selector used `LOWER(COALESCE(...))` while
  `assertSupplierEligible()` uses PHP `strtolower(trim(...))`; ordinary-space
  padded excluded statuses could therefore appear in selection and fail on
  submission.
- [x] Applied the smallest SQL correction:
  `LOWER(TRIM(COALESCE(...)))`, preserving null→active fallback, the
  exclusion-based policy, ordering before limit, and unrestricted supplier
  administration.
- [x] Preserved legacy statuses such as `review` and `pending`, server-side
  eligibility authority, supplier creation/update behavior, request/PO
  linkage, and authorization/CSRF boundaries. MySQL `TRIM()` equivalence for
  tabs, newlines, or unusual whitespace is not claimed and remains an explicit
  residual limitation.
- [x] Focused selection proof passes **18/18**; supplier eligibility remains
  **22/22**. No database, SQL, browser, activation, or deployment operation
  was used.

## 2026-10-17 — OH-AUTO2-133 request creation transaction integrity

- [x] Confirmed the prior sequence inserted the request and then called the
  audit helper without a shared explicit transaction. `logEvent()` can invoke
  DDL-capable audit initialization and can return a non-OK result as well as
  throwing on database failure.
- [x] Added audit initialization before `begin_transaction()`, then one
  request insert, inserted-ID retrieval, required creation audit, explicit
  non-OK audit-result rejection, one commit, and rollback on every failure.
- [x] Preserved OH-AUTO2-132 status normalization, canonical insert/audit
  state, quantity/reference/provenance/optional fields, controller authority,
  direct transitions, linkage, and unchanged Manufacturing-demand intake.
- [x] Isolated atomicity proof passes **35/35**; no database, SQL, browser,
  activation, or deployment operation was used.

## 2026-10-17 — OH-AUTO2-132 request creation status integrity

- [x] Confirmed the form submits `draft`, missing/blank service input defaults
  to `draft`, and Manufacturing-demand intake explicitly creates `draft`
  requests. The prior manual path inserted a separately cast raw status and
  audited the independent raw input without vocabulary validation.
- [x] Reused the established request normalizer through a creation-specific
  default wrapper. The canonical status now feeds both request insertion and
  creation audit `new_state`; invalid values are rejected before request
  reference generation, audit access, or business writes.
- [x] Preserved positive quantity validation, optional fields, provenance,
  direct request transitions, internal request closure, approved-request PO
  conversion, request linkage, authorization, CSRF, and Manufacturing intake.
- [x] Isolated creation-status proof passes **33/33**; no database, SQL,
  browser, activation, or deployment operation was used.

## 2026-10-17 — OH-AUTO2-131 manual PO creation status integrity

- [x] Confirmed the form submits `draft`, missing/blank service input defaults
  to `draft`, and approved-request conversion explicitly creates `draft` POs.
  The prior manual path inserted a trimmed raw value and audited a separate raw
  value without vocabulary validation.
- [x] Reused the established PO normalizer through a creation-specific default
  wrapper. The canonical status now feeds both PO insertion and audit
  `new_state`; invalid values are rejected before audit setup or transaction.
- [x] Preserved direct PO transitions, internal receipt recomputation, request
  linkage, supplier eligibility, authorization, CSRF, and transaction behavior.
- [x] Isolated creation-status proof passes **36/36**; no database, SQL,
  browser, activation, or deployment operation was used.

## 2026-10-17 — OH-AUTO2-130 direct request transition integrity

- [x] Confirmed the caller graph: approval/cancellation controllers use the
  direct transition entry point; manual and approved-request PO creation retain
  internal `setRequestStatus()` closure inside their existing transactions.
- [x] Added the direct boundary: status validation and audit initialization
  before transaction start, request-row `FOR UPDATE`, existing cancellation
  linkage check, request update, audit, and one commit/rollback. The internal
  update opens no transaction and performs no audit DDL setup.
- [x] Preserved request statuses, approval/cancellation behavior, same-state
  audit handling, request linkage, supplier eligibility, authorization, CSRF,
  receipt, and GET readiness behavior.
- [x] Isolated direct-request proof passes **38/38**; no database, SQL,
  browser, activation, or deployment operation was used.

## 2026-10-17 — OH-AUTO2-129 direct PO transition integrity

- [x] Confirmed the caller graph: issue/cancel controllers use the direct
  transition entry point; receipt creation and posting retain internal
  `setOrderStatus()` recomputation inside their existing transactions.
- [x] Added the narrowly scoped direct boundary: audit initialization before
  transaction start, PO-first `FOR UPDATE`, status-dependent checks, PO update,
  audit, and one commit/rollback. The internal update opens no transaction and
  performs no audit DDL setup.
- [x] Preserved existing issue quantity, posted-receipt cancellation, status,
  same-state audit, authorization, CSRF, receipt, supplier, linkage, and GET
  readiness behavior.
- [x] Isolated direct-transition proof passes **31/31**; no database, SQL,
  browser, activation, or deployment operation was used.

## 2026-10-17 — OH-AUTO2-128 receipt-creation status integrity

- [x] Confirmed the existing receipt status vocabulary is `received`, `posted`,
  and `cancelled`; the form defaults to `received`, while internal creation
  paths already use `posted`.
- [x] Added one shared normalizer used by creation and status transitions.
  Creation defaults missing/blank input to `received`; supported values are
  lowercased and trimmed; unsupported values are rejected before audit schema
  initialization, transaction start, or insertion.
- [x] The canonical status now feeds receipt insertion, audit `new_state`, and
  posted-status recomputation. Optional receipt lines, PO identity, supplier,
  linkage, authorization, CSRF, and transaction boundaries remain unchanged.
- [x] Isolated status/source proof passes **32/32**; no database, SQL, browser,
  activation, or deployment operation was used.

- [x] OH-AUTO1-018 — Corrected misplaced receipt-line validation in `ProcurementOverviewService::createOrder()` and added `probe_order_receipt_method_boundaries.php`.
- [x] OH-AUTO1-020 — Completed non-mutating transaction-contract audit; disposable DB execution is blocked because an isolated target and credentials were not proven.
- [x] OH-AUTO1-029 — Verified Procurement transactions against an independently attested disposable MySQL instance and added app-owned rollback boundaries.
- [x] OH-AUTO1-031 — Verified concurrent conversion and receipt idempotency against a fresh independently attested disposable MySQL instance; added request/PO row-lock boundaries.

## Next

- [x] OH-AUTO1-034 — Reconcile updated integration baseline and source inventory.
  Reconciled 2026-12-17 at `a37759a`: **135/135** manifest/commit-plan paths
  tracked and present (0 missing, 0 untracked); the two runtime logs and the
  generated PHPUnit cache remain excluded. Read-only; no staging, commit,
  push, deployment, activation, migration, or database access. See
  `docs/architecture/archive/oh-auto1/oh-auto1-integration-commit-plan-2026-10-14.md`.

## Blocked

- Receipt over-quantity policy and concurrency behavior for downstream audit/status paths remain unverified.

## Completed

- `createOrderFromApprovedRequest()`, `createOrder()`, and `createReceipt()` now use explicit commit/rollback boundaries.
- The prior `createOrder()` partial-write defect was reproduced and corrected; no Core or schema change was required.
- `createOrderFromApprovedRequest()` now locks the request row before its existing-PO check.
- `createReceipt()` now locks the purchase-order row through insertion and posted-status recomputation.

## Evidence

- Read-only method-boundary probe: 9/9 passed.
- Existing receipt-line contract probe: 8/8 passed.
- Existing form contract probe: 13/13 passed.
- Static transaction-contract audit: 30/30 passed.
- Disposable authorizer safety probe: 9/9 passed.
- Isolated Procurement behavioral verification: 15/15 passed.
- Isolated concurrency/idempotency verification: 10/10 passed.
- First concurrency run reproduced duplicate conversion and stale receipt-status defects; corrected rerun passed.
- Consolidated regression runner: all 6 suites passed; Procurement concurrency 10/10 and Manufacturing transaction/concurrency 21/21 + 11/11.
- Each live suite used a separate authorized disposable instance; no fixture state was shared across suites.
- Temporary MySQL datadir/socket/credentials were removed; installed ServBay PID 1181 and port 3306 remained unchanged.
- Remaining evidence and limits are recorded in `docs/architecture/archive/audits/transactional-business-verification-audit-2026-10-14.md`.

## OH-AUTO1-051 — Procurement write authorization integrity (2026-10-14)

Status: Completed with a bounded Procurement-owned correction; no database
execution authorized.

Audited purchase-order creation, approved-request conversion, and receipt
creation. Their routes enforce `procurement` app access and CSRF, while the
three controller methods previously relied on route-only app authorization.
That allowed direct controller invocation to bypass the app-access check.

Correction: `createOrder()`, `createOrderFromRequest()`, and `createReceipt()`
now re-check `Auth::requireAppAccess('procurement')` before CSRF and service
dispatch. Existing service ownership checks remain intact: approved-request
conversion validates active suppliers, approved request state, request-row
locking, and existing PO ownership; receipt creation validates PO and line
identity and line-to-order ownership.

Static write-authorization probe: 40/40. No new `procurement.manage` or
`procurement.approve` semantics were invented because no operation mapping
contract exists for those manifest permissions. Database-backed probes remain
suspended.

Focused validation also passed the method-boundary, receipt-line, and form
probes (9/9, 8/8, 13/13). The broader transaction-contract probe reports one
pre-existing Manufacturing schema-ensure expectation failure after OH-AUTO1-047
removed that runtime DDL; all Procurement transaction assertions pass.

Residual contract question: manual `createOrder()` accepts a caller-supplied
supplier identifier without the active-supplier validation already present in
approved-request conversion. No documented manual-order ownership rule was
found, so this remains escalated rather than changed speculatively.

## OH-AUTO2-135 — Supplier-creation transaction integrity correction

Status: ACCEPTED under `OH-AUTO2-PROC-001`; live database rollback and
concurrency behavior remain unverified and are not claimed.

- Removed the unauthorized `procurement_suppliers_audit` GET-readiness
  requirement; the established audit schema is `audit_activity_log`.
- Added inserted-supplier identity validation before audit recording and commit.
- Preserved the single transaction boundary, required audit result, rollback,
  existing controller authorization, CSRF, route, and service contract.
- The repaired working-tree focused probe passes **29/29** in an isolated,
  non-database run, including invalid inserted-ID rollback behavior. The
  committed predecessor recorded 26/28 because its invalid-identity fixture
  did not model inserted-ID extraction; the production implementation was not
  changed in this review.

Acceptance record: historical work and decision entries removed by `1107ca0`
were restored from `1107ca0^`; no unrelated Procurement working-tree changes,
logs, backup, or PHPUnit cache were overwritten.
## 2026-10-25 — OH-AUTO3-PROC-PRODUCT-001 request outcome clarity

**Status: COMPLETE — bounded read-only operator presentation slice.**

- [x] Selected the existing creator-owned operator request queue because its
  request status and latest linked purchase-order status are already returned
  by the authorized read projection.
- [x] Render those authoritative outcomes with localized labels and explicit
  linked/unlinked purchase-order state; no mutation, permission, route, schema,
  or cross-domain intake behavior is in scope.
- [x] Add focused positive/negative presentation regression coverage and run
  Procurement plus repository validation before integration.

## 2026-12-12 — OH-AUTO4-PROC-006 purchase-order ownership recovery review fixes

**Status: COMPLETE — review findings from the PROC-006 recovery closed.**

- [x] Wired the previously unused `ownedPurchaseOrders()` projection into the
  existing read-only operator Procurement surface as a localized
  "My Purchase Orders" section, reusing the established invalid-filter,
  organization-required, empty, and table states. No new route, POST handler,
  permission, or mutation was added.
- [x] Converged `ProcurementOverviewService::ensureSchema()` with the final
  migration-owned shape by adding the request `(id, organization_id)` unique
  key, the purchase-order organization foreign key, and the composite
  request/organization foreign key. Duplicate-object replay remains tolerated
  by `AppSchemaSyncService`; no historical migration was edited.
- [x] Rewrote and re-registered the disposable
  `probe_procurement_organization_migration.php`: legacy-shape fixtures, real
  `AppMigrationService` replay with ledger checksums, schema/index/key/FK
  assertions, composite-FK forgery rejection, owned request/PO projection
  isolation, authenticated loopback HTTP acceptance, and a second phase
  proving `ensureSchema()`/migration convergence. The probe seeds only a
  disposable copy of the runtime web root and removes it before exit.
- [x] Marked the manual purchase-order `request_id` selector `required` because
  `createOrder()` already rejects unlinked manual purchase orders; the
  form-contract probe asserts the aligned contract.
- [x] Added 13 `proc.operator.orders.*` keys in EN/JA/NE with exact parity.
- Validation: DB-free Procurement sweep passed (27 probes); rewritten
  disposable probe **43/43** through the governed runner with cleanup and
  installed-service preservation; PHP lint and diff hygiene passed.
- No Core, Auth, ACL, Shell, schema-under-installed-database, deployment, or
  activation change occurred. The persistent development database was not
  used.

## Classification note (metadata reconciliation, 2026-12-26)

Workspace classification remains uncertain / evidence-insufficient at the
overview level: `overview.md` still has empty objective sections, while
this work log contains completed-evidence entries (probes and fixes
recorded above). No verified objective statement exists in the overview,
so no ownership classification is promoted here. Revisit when an
objective statement is recorded; do not treat log activity alone as a
classification decision. See
`docs/architecture/archive/audits/metadata-vocabulary-reconciliation.md`.
