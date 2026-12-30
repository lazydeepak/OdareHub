# Procurement — Decisions

### 2026-12-30 — Optional receipt location capture with original-movement reversal (Pass 460)

**Decision (Planner–Worker agreement under Owner delegation, Relay 7244c8e3):** receipts may carry an optional additive `location_id`; posting threads it through the existing receipt transaction into LedgerMutationService slice-1 validation (product/location/actor organization alignment, fail-closed with rollback). Reversal resolves location from the original IN ledger movement by `(ProcurementReceipts, receipt_id, IN)` identity — later receipt-field edits cannot redirect compensating stock. Legacy NULL-location receipts post/reverse exactly as before; requiring a location on receipts remains a future recorded decision. Development + disposable qualification only; no persistent migration, backfill, or live grants.

### 2026-12-30 — Per-action procurement permissions implemented under recorded Owner approval (Pass 442, OH-PROC-MUTATION-AUTHORITY-01)

**Decision (Owner, Relay 34e918e6126645c7a3beeb7d):** APPROVED package — seed `procurement.view`+`procurement.manage` in Core `AclPolicy::APP_PERMISSION_GRANTS` for Procurement assignments; `procurement.approve` stays explicit-grant/admin-only; receipt posting maps to `procurement.manage`; legacy NULL-org interim retained (validated orgs on new records, already enforced by create flows), backfill/strict-denial as separate future authorization. **Implementation:** Core seeding exactly as packet diff (core-lock gate PASS under `ARCHITECTURE_GATE_ALLOW_CORE=1`); controller `requirePermission()` fail-closed on all 11 mutation handlers (approve handler requires `procurement.approve`, others `procurement.manage`) before service calls, Pass 425 org predicate + lifecycle guards unchanged. **Evidence:** extended disposable probe 32/32 (assignment-only/explicit/unauthorized/admin resolution + structural wiring; cross-org + terminal + legacy cases retained), procurement-concurrency 13/13 (receipt exactly-once/replay), report-acceptance + read-contract PASS, composer analyse exit 0 with no new baseline ignores, bootstrap-loading 35/35. Supersedes the Pass 426 deferral entry below.

### 2026-12-30 — Concurrency probe fixture gap classified + repaired (Pass 427)

**Classification:** the six `probe_procurement_concurrency` receipt failures were a fixture-provisioning gap, not an authority or posting-logic defect: posted-receipt workers delegate to `LedgerMutationService::post` (product-row lock + `stock_ledger_entries` writes with `uniq_source`), but the probe provisioned only Procurement tables, so every worker rolled back. Identical 7-pass/6-fail counts before and after Pass 425 (stash A/B). **Repair (test fixture only):** provision minimal owning schemas (products 001 shape + fixture product 1, `LedgerMaintenance::ensureSchema()`) in the probe parent; all assertions preserved, no bypass of the ledger service. Targeted runner now passes 13/13 with exactly-once duplicate suppression proven. The suite is also registered as its own targeted case (`procurement-concurrency`) instead of full-runner-only. NULL-org final policy recommendation recorded in the brief (interim retain vs backfill-and-block) for the pending Owner decision.

### 2026-12-30 — Per-action permission contract deferred with exact Core diff recorded (Pass 426)

**Decision recorded (enforcement pending Owner authorization):** Procurement mutations map to `procurement.manage` (create/edit/cancel/issue/receipt flows) and `procurement.approve` (request approval only), reads/exports to `procurement.view`; supplier mutations are manage-level (global master). Enforcement is **blocked** on an Owner decision because `AclPolicy::APP_PERMISSION_GRANTS` has no procurement entry and no role grants exist — enforcing today would lock out every assignment-only user. Exact proposed Core diff (grant view+manage by assignment, approve deliberately excluded for explicit/admin grant) is recorded in docs/active/OH-PROC-MUTATION-AUTHORITY-01.md §Authority contract completion. Legacy null-org interim (app-access governed, no org to enforce) is explicit and probe-tested; controller remains the single admission boundary (no external service-level mutation callers exist). Release condition: Owner decision recorded in the register approving the Core diff + mapping + null-org end-state.

### 2026-12-30 — Record-level organization predicate + lifecycle terminal guards for mutations (Pass 425, OH-PROC-MUTATION-AUTHORITY-01)

**Decision:** Every record-level Procurement mutation (approve/cancel request, PO creation from/manual request linkage, issue/cancel PO, receipt creation against a PO, receipt posting) must pass a controller-side record-organization predicate: the authenticated actor must resolve as a member of the record's organization through the existing `ProcurementOrganizationScope` resolver (same mechanism `createRequest` already used). Legacy null-organization records remain governed by app access + CSRF only (no owning organization to enforce; documented interim). Lifecycle writes refuse transitions out of cancelled/closed request states, approval from non-draft states, and reopen-to-draft; PO writes refuse any move out of cancelled, and direct issuance requires draft/approved/partial/issued current state (receipt-recompute transitions from closed after reversal are preserved because the issue-source guard lives only in the Direct entry).
**Deferred (Owner decision required):** per-action permission enforcement (`procurement.manage`/`procurement.approve`) — manifest declares the keys but no ACL grants exist and no precedence rule is recorded; enforcing now would lock out all non-admin users. Release condition: Owner decision recorded (grant seeding incl. Core AclPolicy entry + action mapping). Evidence: docs/active/OH-PROC-MUTATION-AUTHORITY-01.md.

### 2026-12-15 — Aggregate/detail identity consistency and per-demand bounded detail (OH-OPS-BUSINESS-CONTINUITY-01 final closeout)

**Status:** Accepted and implemented.

Classification counts now come from a complete admitted-population
aggregate whose predicates mirror detail validation exactly
(canonical source reference, Product/organization parity, non-empty
reference), while detail disclosure is a deterministic per-demand
bounded preview (ROW_NUMBER window, 5 per demand) that cannot
starve later demands or claim completeness beyond the aggregate.
Candidate identities are validated canonically (no lossy casts) and
source attribution strings are asserted after retrieval. Mixed
exact+inconsistent populations remain visibly mixed; truncation is
disclosed consistently across states.

**Evidence:** `probe_demand_procurement_continuity.php` (**41/41** —
uniform absence, mixed populations, bounded disclosure, gate
ordering); queue **20/20**, trace **28/28**, report **71/71**;
architecture gates PASS.

### 2026-12-15 — Admitted-population purchasing disclosure (OH-OPS-BUSINESS-CONTINUITY-01 closeout)

**Status:** Accepted and implemented.

Purchasing-link preparation now enumerates authenticated eligible
organizations first (with explicit identity parity against the
caller-supplied actor) and restricts purchasing queries to that
admitted population before classification. Unauthorized relationship
existence is unobservable: global absence and unauthorized-only
matches return the identical `no_admitted_match` state, and the
consumer-facing `not_intaken` claim was removed. Source references
require canonical exact-string identity (no lossy casts); mixed
exact+inconsistent authorized populations surface as `mixed` with
per-row exact flags instead of collapsing to a single link;
disclosure is bounded at five rows per demand with authorized-count
and truncation reporting. Unavailable membership/storage evidence
fails closed as unavailable, never as absence.

**Evidence:** `probe_demand_procurement_continuity.php` (**28/28** —
uniform absence semantics, mixed populations, bounded disclosure);
queue **20/20**, trace **28/28**, report **71/71**; architecture
gates PASS.

### 2026-12-15 — Purchasing links for Manufacturing demands (OH-OPS-BUSINESS-CONTINUITY-01)

**Status:** Accepted and implemented (read-only).

`ProcurementOverviewService::purchasingLinksForManufacturingDemands()`
is the Procurement-owned read seam behind the Manufacturing Demand
Workspace preview. Disclosure requires `procurement.view`, Requests
module access, and verified membership in each candidate request's
organization — established before any purchasing query. Pure
`classifyDemandLink()` logic distinguishes exact, multiple,
incomplete, no-admitted-match, and not-intaken evidence without
exposing hidden records; global absence (zero candidates) is the
only basis for a not-intaken claim. Source attribution alone is
described as a verified persisted relationship, never authenticated
provenance. Decision E and all mutation paths are unchanged.

**Evidence:** `probe_demand_procurement_continuity.php` (**20/20**);
queue **20/20**, trace **28/28**, report **71/71**; architecture
gates PASS.

### 2026-12-15 — Creator-owned home counts (OH-OPS-WORKSPACE-INTEGRATION-01)

**Status:** Accepted and implemented.

The worker home shows creator-owned open requests (established
draft+approved definition) per eligible organization, counted by a
new owner-local `ownedOperatorRequestCount()` under the same creator
and organization predicates as the operator queue and the same
read-readiness gate. Tiles link to the Procurement focus with the
admitted organization selection preserved (single-organization
auto-admission and multi-organization selection from the preceding
commit); combined multi-organization tiles link to the general focus
without claiming a single-organization context. No organization-wide
purchasing evidence reaches the confined home.

**Evidence:** `probe_operator_home_operational_tiles.php` (**18/18**);
queue **20/20**, trace **28/28**; architecture gates PASS.

### 2026-12-15 — Creator-owned queue relationship parity and organization-selection continuity (OH-OPS-WORKSPACE-INTEGRATION-01)

**Status:** Accepted and implemented.

The creator-owned operator queue now applies the same relationship
contract as the corrected trace: latest-PO selection requires
organization parity in both subquery and join, and receipt
latest/totals aggregation ignores receipts whose populated line
reference does not belong to the receipt's purchase order (they can
neither appear as latest evidence nor inflate posted totals).
Related lifecycle filters remain presentation-only predicates over
the already-admitted creator-owned set. The operator focus resolves
absent organization selection through the existing membership
enumeration contract: one eligible organization is auto-admitted,
multiple are presented as a readable selector with explicit
required/invalid/denied states, and trace links carry the resolved
organization — no manual opaque-ID entry is required to discover
one's queue, and no organization metadata is exposed before
`procurement.view` admission in the focus admission chain.

**Evidence:** queue filters **35/35**, receipt filters **30/30**
(source needles updated for the strengthened predicates), trace
**28/28**, read-safety **74/74**; architecture gates PASS.

### 2026-12-15 — Trace root integrity, consistent outstanding populations, and preview bounds (OH-PROC-REPORT-01 final closeout)

**Status:** Accepted and implemented.

PO-rooted traces now validate a populated request relationship
internally regardless of request disclosure permission (existence +
organization parity; details withheld without requests access), and
simultaneous request+PO roots are rejected as ambiguous unless both
records exist in the admitted organization and the PO's populated
request reference equals the request root. Product outstanding
balances are computed only from mutually valid line operands:
independent partial sums are never subtracted into an apparently
complete balance, incomplete Product groups report null outstanding
with an explicit completeness flag, and aggregate arithmetic stays in
validated integer cents (a legitimate aggregate may exceed one stored
quantity's range; negative over-receipt evidence is preserved). Trace
line previews are bounded at 50 with disclosed truncation, matching
the receipt/order preview convention. Receipt-derived posted/
outstanding aggregates remain available to purchase_orders-authorized
readers as established PO fulfillment evidence (the same basis the
existing PO status recomputation uses), while raw receipt records
remain receipts-module gated.

**Evidence:** `probe_procurement_report.php` (**71/71** — consistent-
population outstanding incl. mixed-evidence fixtures, beyond-capacity
aggregates); operator trace **28/28**; architecture gates PASS.

### 2026-12-15 — Exact purchasing trace inside the admitted report (OH-PROC-ADMIN-SCOPE-01 functional increment)

**Status:** Accepted and implemented (read-only).

The existing report now resolves exact request/PO references into a
current-evidence trace (`ProcurementReportService::exactTrace()`):
the root record must exist in the admitted organization, and linked
evidence is admitted only through the same parity contracts as the
datasets (request↔PO organization, receipt↔line↔PO). Trace evidence
is current operational evidence independent of the report period —
an order outside the period still appears when exactly linked —
while period activity remains labeled as such. Category disclosure
is withheld per module access (PO evidence, receipts, supplier name,
request evidence) without weakening internal validation; invalid,
nonexistent, denied, and unavailable roots are distinct states with
no fallback to broad results. Preview rows for requests and orders
link into the trace preserving organization and filters, with a
confined return to the filtered report. No mutation controls, new
navigation targets, or broad-workspace exactness claims were added;
the creator-owned operator trace is unchanged apart from the parity
correction in the preceding commit.

**Evidence:** `probe_procurement_report.php` (**66/66** — strict trace
references, admission and navigation contracts); operator trace
**28/28**; architecture gates PASS.

### 2026-12-15 — Report relationship/posted-aggregation integrity and operator trace parity (OH-PROC-REPORT-01 closeout)

**Status:** Accepted and implemented.

Purchase-order dataset admission now distinguishes a genuinely absent
request reference (legitimate standalone PO) from a populated one: a
populated `request_id` must identify an existing request in the same
organization, otherwise the PO never enters valid organization
evidence — the same contract applies to receipt derivation.
The posted-receipt subquery now joins through the exact line/PO
parity (`lx.po_id = rc.po_id`), so a contradictory cross-order receipt
can neither count as posted nor shrink another line's outstanding;
unattributed receipts are never distributed across lines. Product
outstanding quantities are computed from validated integer cents,
never by reparsing formatted aggregates through the single-column
parser (valid aggregates beyond DECIMAL(14,2) remain exact; null
operands stay null, never zero). Related-record disclosure is gated
per category module access: linked PO evidence on requests requires
purchase_orders access, request references on orders require requests
access, supplier names require suppliers access, and PO/product
evidence on receipts requires purchase_orders access — validation
internally is unchanged. The creator-owned operator trace now
requires organization parity on its latest-PO selection and line
parity on its receipt join/window sums, with creator ownership,
organization admission, reference validation, and preview limits
unchanged.

**Evidence:** `probe_procurement_report.php` (**55/55** — incl.
beyond-column-capacity aggregate outstanding); operator trace **28/28**,
queue **20/20**, read-safety **74/74**; architecture gates PASS.

### 2026-12-15 — Organization-admitted operational reporting (OH-PROC-REPORT-01) and administrative scope findings

**Status:** Accepted and implemented (reporting); administrative list
scope recorded as a follow-up decision.

A Procurement-owned `ProcurementReportService` now serves the
operational report at `/apps/procurement/report` with per-category CSV
exports (`requests`, `purchase_orders`, `receipts`). Admission is the
intersection of authenticated identity, administrative app access,
`procurement.view`, per-category module access
(requests/purchase_orders/receipts), and persisted organization
membership resolved through `ProcurementOrganizationScope` with
absent-selection enumeration and single-organization auto-admission.
Creator-owned operator visibility is not widened: organization-wide
report visibility is a separate, membership-gated administrative read.
`procurement.manage`/`procurement.approve` are not treated as read
admission substitutes. Datasets stay at their natural grains:
requests by creation date with latest org-parity linked PO; PO lines
by order date with line-posted received and outstanding evidence;
receipts by receipt date with organization derived only through an
admitted PO and populated line references required to belong to that
PO (contradictory rows excluded and counted). NULL-owned legacy
requests/orders never enter an organization dataset. Quantities are
exact-decimal and grouped by Product (never summed across Products);
posted receipt quantity follows the existing posted-only contract.
Reads gate on `readReadiness()` and never initialize schema.

**Administrative scope findings (no behavior changed):** dashboard
summary, latest request/order/receipt lists, recent transitions,
supplier options, and manufacturing-demand intake remain
application-authorized only (route app access; documented as retained
established visibility in `ownedPurchaseOrders()`), with no
organization predicate and no `procurement.view` check in the
controller. Suppliers carry no organization identity and are not
assigned one. Recommendation: decide explicitly whether those broad
admin lists should become organization-scoped
(OH-PROC-ADMIN-SCOPE-01 candidate) rather than silently reinterpreting
their historical authority; the new report deliberately does not
follow their broader scope.

**Evidence:** `probe_procurement_report.php` (**48/48** — behavioral
filter/selection/decimal/summary/CSV cases plus admission, readiness,
and registration contracts); operator queue/trace/read-safety and
organization-ownership regressions pass; architecture gates PASS. One
service defect (first-row-per-Product accumulation) was found by the
probe and fixed before publication.

### 2026-10-30 — OH-AUTO4-PROC-001 mutation dependency reconciliation

**Decision status: BLOCKED — Procurement owner approval is required before implementation.**

Existing Procurement admin mutations provide app access, CSRF, lifecycle
validation, transactions, audit, and selected row locks. The approved-request
to PO path also has duplicate-conversion protection and historical 10/10
concurrency evidence. None of these paths proves organization/tenant isolation
or record-level mutation authority: the schema has `created_by` but no tenant
identity, and the organization-scoped intake descriptor is explicitly
non-persistent, non-authorizing, and unwired.

The accepted operator Procurement contract remains creator-owned and read-only;
approval, cancellation, PO creation, supplier mutation, and receiving remain
deferred. No first mutation is independently safe without an owner-approved
actor/permission mapping, tenant source, record predicate, lifecycle, atomic
audit, and durable duplicate/concurrency contract. Evidence:
`docs/architecture/archive/oh-auto4/oh-auto4-proc-001-procurement-mutation-dependency-reconciliation.md`.


### 2026-10-25 — OH-AUTO3-PROC-WORKFLOW-001 PO-to-receipt handoff

**Status:** Implemented and verified as a bounded workflow handoff

The existing purchase-order list may hand off issued and partially received
orders to the existing receipt-create route using a bounded `po_id` query
selection. The receipt service remains the authority for PO identity, receipt
quantity, line ownership, status transitions, audit, CSRF, app access, and
transaction behavior. No new route, permission, status, schema, or persistence
rule is introduced.

Draft, cancelled, and closed orders do not receive the action. Malformed or
overflowing query identifiers fail closed to the unselected receipt form.

### 2026-10-24 — OH-AUTO3-PROC-001 queue filter contract

**Status:** Implemented and verified under bounded read-only authorization

**Decision**

The existing creator-owned operator request projection may accept bounded
read-only filters for request reference, the established request status
vocabulary (`draft`, `approved`, `closed`, `cancelled`), exact `needed_date`,
and inclusive needed-date ranges. No overdue interpretation is introduced.

The query order is fixed: exact authenticated `created_by` ownership, supplied
filters, deterministic `created_at DESC, id DESC` ordering, then the existing
limit. Invalid input fails closed with an empty result and never falls back to
the unrestricted queue. PO linkage and schema-readiness behavior remain
unchanged.

**Evidence**

The database-free filter probe passes **31/31**. Existing queue ownership,
authorization, read-safety, PO-linkage, and mutation boundaries were preserved.
No database, SQL execution, browser, HTTP, activation, deployment, or live
Procurement probe was performed.

**Boundaries**

No approval, cancellation, purchase-order, supplier, receiving, route,
permission, schema, migration, Core, or Auto 1/2 assignment change was made.

## Decision Log

### 2026-10-21 — OH-AUTO2-PROC-004 runtime acceptance

**Status:** Accepted for the bounded read-only queue, qualified by disposable
runtime evidence.

The Procurement operator request queue is accepted after authenticated
loopback HTTP verification against a runner-owned staged source root and
attested runner-owned MySQL database. Exact creator ownership, Procurement
assignment, and `procurement.view` behavior matched the offline contract:
Alice and Bob were confined to their own requests; manage-only and approve-only
identities did not receive the queue; unassigned, display, anonymous,
cross-handle, and blank/space/NULL ownership cases failed closed. Admin
Procurement compatibility remained intact and the queue stayed read-only.

The only accepted corrections are generic Shell integration fixes: the
contributed-focus registry import in `apps/Shell/routes.php` and forwarding of
resolved `permissions` through `OperatorLayerService`. No new permission,
schema, mutation, Core, or Procurement business rule was introduced.

Evidence: `docs/architecture/archive/oh-auto2/oh-auto2-proc-004-runtime-acceptance-2026-10-21.md`.
Approval, cancellation, PO creation, supplier, receiving, installed-database
rollback, and production deployment remain excluded.

### 2026-10-21 — OH-AUTO2-PROC-002 operator workflow discovery

**Status:** Accepted and implemented as `OH-AUTO2-PROC-003`.

The existing Procurement request → purchase-order → receipt chain is an
admin-only workflow under `/apps/procurement/*`. The highest-value unfinished
user-facing capability is a bounded operator request review/approval queue under
`/u/{username}` that reuses the existing request state and PO-linkage service
boundaries.

The accepted first stage is creator-owned, read-only request visibility. It
requires Procurement assignment and explicit `procurement.view`. The exact
creator email is passed from `Auth::user()` through both sanctioned creation
paths and is matched exactly by the read-only projection. `procurement.manage`
does not grant approval; `procurement.approve` is reserved for a separate
workflow. Null, blank, legacy, or ambiguous ownership fails closed.

No new ACL field, schema field, approval/cancellation/PO mutation, supplier
mutation, or receiving mutation was added.

Evidence: `docs/architecture/archive/oh-auto2/oh-auto2-proc-002-procurement-workflow-discovery-2026-10-21.md`;
focused offline queue probe 20/20; existing supplier, linkage, authorization,
status, transaction, and supplier-creation records remain accepted and were
not reopened.

### 2026-10-16 — OH-AUTO2-119 common supplier eligibility rule

**Status:** Accepted — apply the existing lifecycle rule consistently

`createOrderFromApprovedRequest()` already established that a selected supplier
must exist and must not have `supplier_status` of `inactive`, `disabled`, or
`blocked`. The manual purchase-order form requires a supplier, while the
service/database contract intentionally permits a null supplier for the
existing automatic/omitted path. The same validation is therefore applied to
manual creation without rejecting null. Invalid suppliers are rejected before
schema initialization, transaction opening, purchase-order insertion,
linked-request closure, or audit creation. No historical order is revalidated,
and no new supplier lifecycle status or authorization model is introduced.

The read-before-write supplier check retains the existing conversion behavior;
concurrent supplier-status changes between validation and insertion remain a
future database-backed policy/transaction concern and were not redesigned here.

Evidence: isolated supplier policy and source-order probe, 22/22 assertions;
existing route and transaction contracts remain unchanged.

### 2026-10-16 — OH-AUTO2-120 selection-source separation

**Status:** Accepted — eligible source for order entry, unrestricted source for administration

Supplier selection for manual purchase orders and approved-request conversion
must use a query-level eligible source filtering the existing ineligible
statuses before ordering and limiting. Supplier administration must continue to
use the unrestricted source so inactive suppliers can be reviewed or
reactivated. This is a selection usability boundary only; submission-time
`assertSupplierEligible()` remains authoritative for status changes after page
rendering. Historical order queries and supplier lifecycle data are unchanged.

Evidence: isolated selection/source/rendering probe, 16/16 assertions.

### 2026-10-16 — OH-AUTO2-121 manual request-link integrity

**Status:** Accepted — reuse approved-request conversion boundary

Manual purchase orders may remain standalone when `request_id` is omitted. When
linked to a request, the existing conversion contract governs: the request must
exist, be `approved`, and have no existing purchase order. Manual creation now
locks and validates that request inside its existing transaction before PO,
line, request-status, or audit mutation. The manual selector uses a separate
approved-and-unlinked source; historical request listings remain unchanged.
`setRequestStatus()` was not changed globally, and no schema constraint or new
status was introduced.

Evidence: isolated linkage/transaction/source probe, 26/26 assertions. Database
concurrency execution remains outside this assignment.

### 2026-10-16 — OH-AUTO2-122 controller app-access defense in depth

**Status:** Accepted — require existing Procurement app access at every write controller

All Procurement POST routes already require `procurement` app access, but nine
controller methods did not repeat that authority when invoked directly. The
same existing `Auth::requireAppAccess('procurement')` guard used by the three
OH-AUTO1-051 methods is now present before CSRF, input processing, and service
dispatch in all 12 write controllers. This adds no permission semantics,
service-level ACL, route, or workflow change.

Evidence: expanded static route/controller probe, 112/112 assertions.

### 2026-10-16 — OH-AUTO2-123 Procurement GET read boundary

**Status:** Accepted — fail closed without schema initialization

Procurement GET routes must not call `ProcurementOverviewService::ensureSchema()`
or transitively initialize audit storage. The app-owned read path now checks
required Procurement table/column metadata using read-only information-schema
queries before composing page data. Missing or incompatible essential storage
renders an explicit unavailable state rather than verified-zero business data.
Audit storage is optional: when unavailable, activity history is shown as
unavailable and no audit query or schema creation occurs. Existing
`ensureSchema()` calls remain in POST/mutation paths, and Core's
`AuditLogService` is unchanged.

Evidence: isolated read-safety probe and focused Procurement regressions; no
database-backed execution is claimed.

### 2026-10-16 — OH-AUTO2-124 GET dependency completeness

**Status:** Accepted — readiness mirrors dependent query contracts

Procurement readiness now covers all columns used by essential GET SELECTs,
including selected fields, status filters, ordering, and supplier/request/PO
joins. Audit readiness covers every field used by `recentTransitions()` and
`latestTransitionMap()`, including `app_key`, state/note fields, and actor
fields. Optional Manufacturing-demand readiness covers both demand columns and
the request-link join columns; when unavailable, only that intake section is
shown unavailable and no dependent SELECT runs. No schema definition,
provisioning path, Core code, or database behavior was changed.

Evidence: injected metadata-catalog probe, 74/74 assertions; live database
compatibility remains unverified.

### 2026-10-16 — OH-AUTO2-125 CSRF-before-provisioning boundary

**Status:** Accepted — reject CSRF before route schema provisioning

Every Procurement POST route now preserves app access and session boot, then
calls the existing Core `Auth::requireCsrf()` before
`ProcurementOverviewService::ensureSchema()`. Controller-level CSRF checks,
controller dispatch, route registration, and authorized provisioning remain
unchanged. No token mechanism, permission model, or business service changed.

Evidence: route/controller structural proof, 160/160 assertions. No live
database or application execution is claimed.

### 2026-10-16 — OH-AUTO2-126 receipt PO identity

**Status:** Accepted — a new receipt requires an existing purchase order

`createReceipt()` must reject absent, non-positive, malformed, or nonexistent
purchase-order identities before receipt insertion. Valid identities are
locked with the existing `FOR UPDATE` query inside the transaction and the
same validated ID is used for insertion and posted-status recomputation.
`po_line_id` remains optional; when supplied, its existing existence and
cross-order checks remain authoritative. Quantity, receipt status, audit, and
rollback policies are unchanged. No historical receipt is changed and no
receipt over-quantity policy is introduced.

Evidence: injected-reader/source-order proof, 18/18 assertions; live database
and database-level concurrency behavior remain unverified.

### 2026-10-16 — OH-AUTO2-127 receipt posting transaction integrity

**Status:** Accepted — receipt posting is one PO-serialized transaction

Receipt posting now begins one Procurement transaction, establishes the linked
PO, locks the PO before the receipt row, revalidates receipt identity and PO
ownership under lock, updates the receipt, records its audit, recomputes linked
PO status, and commits once. Any downstream failure rolls back the operation.
Existing status vocabulary, no-change behavior, receipt creation, quantity
policy, line optionality, and authorization remain unchanged. No nested
transaction mechanism or Core change was introduced.

Evidence: isolated source/instrumentation proof, 24/24 assertions; live
database failure and concurrency behavior remain unverified.

### 2026-10-17 — OH-AUTO2-127R receipt posting transaction reconciliation

**Status:** Accepted for bounded correction — DDL and snapshot hazards removed

Because `AuditLogService::logEvent()` re-enters DDL-capable
`ensureSchema()`, `setReceiptStatus()` now explicitly initializes audit
storage before beginning its business transaction. The preliminary receipt
identity read also occurs before transaction start. After begin, the first
database operation is the PO locking read; receipt identity and ownership are
then revalidated with a receipt-row lock before any mutation. No Core change,
global isolation change, nested transaction, or lifecycle-policy change was
introduced.

Evidence: source/call-graph and isolated instrumentation proof, 29/29
assertions. Real database rollback and concurrency behavior remain unverified.

### 2026-10-17 — OH-AUTO2-128 receipt-creation status integrity

**Status:** Accepted — creation uses the existing receipt status vocabulary

New receipt creation accepts only `received`, `posted`, or `cancelled`, using
the same canonical lowercased/trimmed values as `setReceiptStatus()`. Missing or
blank creation input remains `received`, preserving the form default. Valid
internal `posted` creation remains permitted; `cancelled` remains accepted under
the existing lifecycle contract. Unsupported values are rejected before audit
schema initialization, transaction opening, receipt insertion, audit, and PO
recomputation. No historical receipt, quantity rule, line optionality, route,
permission, Core, or transaction policy changed.

Evidence: isolated reflection/source-order proof, 32/32 assertions; no live
database execution is claimed.

### 2026-10-17 — OH-AUTO2-129 direct PO transition integrity

**Status:** Accepted — direct issue/cancel operations own the transaction

Controllers use `setOrderStatusDirect()` for direct issue/cancel requests. It
validates the target status, initializes audit storage before the transaction,
locks the PO first, performs the existing receipt/ordered-quantity checks,
updates the PO, records audit, and commits or rolls back once. Receipt-driven
recomputation continues using transaction-compatible `setOrderStatus()` and
does not open a nested transaction. No new workflow, permission, quantity,
receipt, supplier, linkage, route, Core, or schema policy was introduced.

Evidence: isolated source/instrumentation proof, 31/31 assertions; live MySQL
rollback and concurrency behavior remain unverified.

### 2026-10-17 — OH-AUTO2-130 direct request transition integrity

**Status:** Accepted — direct approval/cancellation operations own the transaction

Controllers use `setRequestStatusDirect()` for direct approval/cancellation
requests. It validates the target status, initializes audit storage before the
transaction, acquires the request row with `FOR UPDATE`, performs the existing
linked-PO cancellation check, updates the request, records audit, and commits
or rolls back once. PO creation retains transaction-compatible
`setRequestStatus()` and does not open a nested transaction or initialize audit
DDL. No lifecycle, permission, route, Core, schema, supplier, or receipt policy
changed.

Evidence: isolated source/instrumentation proof, 38/38 assertions; live MySQL
rollback and concurrency behavior remain unverified.

### 2026-10-17 — OH-AUTO2-131 manual PO creation status integrity

**Status:** Accepted — manual PO creation uses canonical existing statuses

Manual PO creation now defaults missing/blank status to `draft` and delegates
supported nonblank values to the established PO status normalizer:
`draft`, `approved`, `issued`, `partial`, `closed`, and `cancelled`. The
canonical value is used for both insertion and creation audit `new_state`.
Unsupported or malformed values are rejected before audit initialization,
transaction start, or business writes. Approved-request conversion remains
explicitly `draft`; no draft-only creation policy or lifecycle rule was added.

Evidence: isolated reflection/source-order proof, 36/36 assertions; no live
database execution is claimed.

### 2026-10-17 — OH-AUTO2-132 request creation status integrity

**Status:** Accepted — manual request creation uses canonical existing statuses

Manual request creation now defaults missing/blank status to `draft` and
delegates supported nonblank values to the established request status
normalizer: `draft`, `approved`, `closed`, and `cancelled`. The canonical value
is used for both request insertion and creation audit `new_state`. Unsupported
or malformed values are rejected before request-reference generation, audit
access, or business writes. Manufacturing-demand intake remains explicitly
`draft`; no draft-only creation policy or lifecycle rule was added.

Evidence: isolated reflection/source-order proof, 33/33 assertions; no live
database execution is claimed.

### 2026-10-17 — OH-AUTO2-133 request creation transaction integrity

**Status:** Accepted — manual request insertion and creation audit are atomic

Manual request creation initializes the DDL-capable audit storage before
opening its business transaction. Request insertion, inserted-ID retrieval,
creation audit, and the explicit non-OK audit-result check occur inside one
transaction; success commits once and exceptions or audit failure roll back.
The existing request status, quantity, reference, provenance, optional-field,
authorization, CSRF, linkage, and Manufacturing-demand contracts remain
unchanged. Manufacturing-demand intake was not modified.

Evidence: isolated transaction/source proof, 35/35 assertions; simulated
rollback is not live MySQL rollback or concurrency evidence.

### 2026-10-17 — OH-AUTO2-134 supplier eligibility normalization alignment

**Status:** Accepted — selection trims ordinary spaces under the existing rule

The order-entry supplier selector now applies
`LOWER(TRIM(COALESCE(supplier_status, 'active')))` before excluding only
`inactive`, `disabled`, and `blocked`. This aligns ordinary-space handling with
the established PHP server-side validator without introducing an active-only
whitelist. Null status remains eligible through the active fallback; legacy
statuses such as `review` remain eligible; administration retains its
unrestricted historical supplier source. MySQL `TRIM()` behavior for tabs,
newlines, and unusual whitespace remains unclaimed and is documented as a
residual limitation.

Evidence: isolated selection/source proof, 18/18 assertions; server-side
eligibility proof, 22/22 assertions; no live database execution is claimed.

### YYYY-MM-DD — Decision title
**Status:** Proposed / Accepted / Superseded

**Context**
Why the decision was needed.

**Decision**
What was decided.

**Consequences**
What this enables, constrains, or requires next.

**Evidence**
Relevant validation, source references, or implementation links.

### 2026-10-17 — OH-AUTO2-135 supplier-creation transaction integrity correction

**Status:** Accepted under `OH-AUTO2-PROC-001`; live database rollback and
concurrency behavior remain unverified and are not claimed.

The supplier-create path initializes audit storage before opening its business
transaction, inserts the supplier, validates the generated supplier identity,
requires a successful creation audit, commits only after those checks, and
rolls back on failure. The unauthorized `procurement_suppliers_audit`
GET-readiness requirement was removed in favor of the established
`audit_activity_log` schema. Existing controller app authorization, CSRF, route,
and service ownership remain unchanged.

Evidence: restored historical records, source-order review, and repaired
isolated transaction probe **29/29**. The committed predecessor result was
26/28 because its invalid-identity simulation was incomplete. No live database
or concurrency claim is made.
### 2026-10-25 — OH-AUTO3-PROC-PRODUCT-001 request outcome clarity

**Status:** Implemented and verified as a bounded read-only presentation change

The existing creator-owned operator request queue may render the established
request status through localized labels and may show the already-projected
latest purchase-order status when a purchase-order reference exists. Requests
without a linked purchase order remain explicitly labeled as unlinked. Unknown
status values retain an escaped fallback label rather than being treated as a
new workflow state.

This is presentation-only: exact creator ownership, Procurement assignment,
`procurement.view`, read readiness, filters, ordering, limit, PO linkage, and
the absence of operator mutation controls remain unchanged. No approval,
cancellation, purchase-order, supplier, receipt, route, permission, schema,
cross-domain intake, Core, or database behavior changed.

**Evidence:** `probe_operator_request_queue.php` **20/20**;
`probe_operator_request_queue_filters.php` **35/35**; PHP lint and diff
hygiene pass.

### 2026-12-28 — Manufacturing demand reads via owning read contract (ownership map F2)

**Status:** Implemented and disposable-qualified (Pass 201)

Procurement no longer queries Manufacturing-owned `mfg_procurement_demands`
directly. Manufacturing exposes a bounded read contract from
`UpstreamSupplyGenerationService` (`procurementDemandsAvailable`,
`latestProcurementDemands`, `procurementDemandsByIds` with product
organization, `procurementDemandById`); Procurement consumes it for
readiness, latest-demands listing (merging its own `procurement_requests`
linkage in PHP, preserving legacy join row-expansion semantics),
purchasing-link classification counts (own-table grouped aggregate plus
contract map, inner-join exactness preserved), and demand intake
(exception messages and cancelled-demand refusal unchanged). Unavailable
Manufacturing schema degrades to the established empty/false states.
Rollback: restore the guarded cross-reads behind the same availability
checks; no schema change was made.

**Evidence:** disposable `probe_procurement_read_contract_database.php`
13/13 (registered suite `procurement-read-contract`); demand-procurement
continuity probe 41/41; PHPStan and architecture gates pass. Recorded in
`docs/architecture/app-ownership-map-2026-12-28.md` (F2).

### 2026-12-28 — Receipt-to-stock posting at the posted boundary (T4/D5)

**Status:** Implemented and disposable-qualified under
OWNER-DEC-20261228T095030Z-01.

A procurement receipt now credits Manufacturing product stock exactly
when it enters `posted` status (created-as-posted or transitioned into
posted), inside the receipt's existing transaction, through the owning
`LedgerMutationService` (product-row lock, in-lock balance, idempotent
`ProcurementReceipts` source identity — re-posting never duplicates).
Receipts without a PO line (or a line without a product) post nothing
and remain procurement-side evidence; when Manufacturing is absent the
posting is skipped. Cancelling after posting does not reverse stock in
this pass (separate lifecycle decision, documented).

**Evidence:** disposable `probe_procurement_receipt_stock_database.php`
6/6 (create-as-posted balance, received-no-post, transition balances
25→35, re-post idempotency, line-less skip, cancel boundary).

### 2026-12-28 — Pass 211 destination verification (T4/D5 review)

**Status:** Verified — no correction required; technical acceptance recorded.

Review against OWNER-DEC-20261228T095030Z-01 ("receipt-to-material-stock")
confirmed the posted-receipt destination implemented in Pass 211 is the
technically correct one for this receipt type: purchase-order lines and
requests reference `product_id` only (no `material_id` exists anywhere in
Procurement schema or code), so receipts credit **product stock**
(`stock_ledger_entries` via the owning `LedgerMutationService`), not the
raw-material ledger (`material_ledger`, owned by MaterialManagement for
material receipts such as Work Entry receive). Crediting raw materials
from a finished-part receipt would corrupt material balances. Idempotence
(source identity) and in-transaction posting were re-verified disposable
6/6. If raw-material procurement receipts are ever wanted, PO lines would
need material references — a new schema decision, not assumed here.

### 2026-12-28 — Posted receipt reversal (Pass 216)

**Status:** Implemented and disposable-qualified under
OWNER-DEC-20261228T101356Z-01 priority 3. Cancelling a posted receipt
posts a compensating negative OUT entry through the owning
`LedgerMutationService` in the same transaction (distinct source
movement keeps idempotence; re-cancel cannot double-reverse because the
guard fires only when leaving `posted`). Audit records the stock
adjustment with `stock_reversed` metadata. This supersedes the Pass 211
"cancel leaves stock untouched" boundary recorded above.
