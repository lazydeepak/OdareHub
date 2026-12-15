# OH-OPS-DOMAIN-RECONCILIATION-01 — Development Cycle Closeout and Cross-Domain Priorities

**Date:** 2026-12-15
**Status:** Reconciliation record. This is a development-milestone
disposition, not production acceptance and not approval of a new formal
milestone. Historical assessments are preserved as written; later
evidence is recorded as later evidence.

## 1. Manufacturing development-cycle disposition

The 2026-12-15 Manufacturing cycle (assignments OH-MFG-* from
`OH-SHELL-OPERATOR-NAV-01` through `OH-MFG-QC-REPORT-01`, published on
`main` through `ebd6f3d`) delivered, at source level with database-free
verification:

| Business area | Delivered capability |
|---|---|
| Daily orders | Organization-admitted reporting and CSV export |
| Production planning | Record admission, pinned engineering identity, schedule reporting |
| Production queue | Scoped summary, operational reporting and export |
| Operator production | Exact plan selection and assigned output recording |
| Execution records | Exact visibility and administrative lifecycle usability |
| QC recording | Exact-entry inspection recording (admin + confined) |
| QC governance | Registry action authority, one shared transition operation, confined interaction |
| Disposition | Authorized append-only quantity evidence |
| Handoff | Read-only exact record-linked tracking |
| Dispatch | Exact admitted visibility and operational navigation |
| QC reporting | Organization-admitted operational report and actual CSV export |

Qualification levels, kept distinct:

- **Implemented source capability:** yes, per assignment records in
  `engineering/Manufacturing/work.md` and module decision logs.
- **Development-verified behavior:** database-free probes and source
  contracts per assignment (counts in the respective work entries);
  architecture and deletion gates pass on `main`.
- **Authenticated runtime acceptance:** not established for the recent
  cycle; browser interaction remains unexecuted.
- **Database-backed qualification:** deferred (no database contacted in
  this cycle; IPM disposable qualification remains blocked on
  owner-controlled `OH_IPM_*` attestation).
- **Owner-approved business authority:** partial — recording,
  inspection, governance, disposition, and read visibility operate
  under existing permissions; posting and dispatch mutation do not.
- **Production readiness:** not claimed. Installation/update/deployment
  remain unauthorized.

The confined journey is therefore navigable and recordable end-to-end
except for two authority gates (below), but the overall Manufacturing
workflow is **not** complete: ProductionEntry posting and confined
Dispatch mutation remain unavailable authorities.

## 2. Consolidated unresolved Manufacturing dependencies

| Dependency | Disposition |
|---|---|
| ProductionEntry review/posting authority | Owner decision required (who reviews Draft, who posts Open, capability separation vs. administrative access); recommendation recorded, not implemented |
| Confined Dispatch recording/lifecycle | OH-AUTO4-MFG-002 seven-point dependency; blocked |
| Dispatch quantity allocation across repeated inspections | Business contract unresolved; no cumulative policy invented |
| Governance-aware handoff tracking semantics | Deferred semantic decision (reject/reopen/cancel can leave stale ready tracking; mitigated descriptively) |
| Durable QC submission identity | Schema-level dependency (no column exists; PRG/feedback only) |
| Machine/material/staffing availability | Unavailable authorities; no source of truth exists |
| Runtime mold ownership activation | Separately authorized operation |
| Authenticated/database-backed qualification | Deferred |
| Production installation/update/deployment | Unauthorized |

No additional independently eligible Manufacturing gap was manufactured
by this reconciliation; remaining Manufacturing work is decision-gated
or substitutable by cross-domain value.

## 3. Cross-domain comparison

| Domain | Intended purpose | Usable workflows today | Material gaps | Independently eligible next step |
|---|---|---|---|---|
| **Procurement** | Demand → request → approval → PO → receipt | Admin request/PO/receipt workflow with transactions, audit, CSRF; creator-owned org-scoped operator request queue and owned-PO projection (read-only, runtime-accepted); PO→receipt handoff; organization columns/FKs + membership scope now exist | No operational reporting/export; record-level mutation org predicate and per-action actor mapping unresolved; operator surface read-only | Organization-admitted reporting + CSV (read-only; ready) |
| **SBAIO** | Staffing, attendance, leave, payroll | Contained operator navigation; owner-decision package complete (17 decisions, D-01–D-04 proposed) | Personnel authorization restoration blocked on Owner decisions; sensitive providers suppressed | None safely eligible without D-decisions |
| **Hospitality** | Reservations, front desk, folio | Foundation complete and runtime-accepted in disposable DB (OH-AUTO2-HOSP-004); operator search/lookup/keyset pagination implemented offline | Disposable DB/browser acceptance for post-foundation increments environment-bound | Qualification-oriented increments only; lower marginal value than Procurement reporting |
| **Manufacturing** | Production planning → execution → QC → dispatch | Full confined recording/inspection/governance/disposition journey; exact visibility, handoff, dispatch context, QC reporting | Posting + dispatch mutation authorities (Owner decisions) | Decision-gated only |
| **Shell/Platform** | Composition and governance substrate | Operator/admin/display layers, membership, registries | No demonstrated cross-domain defect requiring priority | Support only, when a domain increment needs it |

## 4. Procurement historical-blocker reconciliation

Historical record (preserved): `OH-AUTO4-PROC-001` (2026-10-30) —
**BLOCKED**: no mutation satisfied the complete safety contract,
principally because the schema had `created_by` but no tenant identity
and no record-level mutation authority.

Repository conditions have since changed (**OH-AUTO4-PROC-006**, complete,
2026-12-12, plus later review fixes):

- `procurement_requests.organization_id` and
  `procurement_purchase_orders.organization_id` exist with FKs to
  `org_companies`, a composite `(request_id, organization_id)` FK, and a
  `(id, organization_id)` unique key — migration-owned shape with
  `ensureSchema()` convergence.
- `ProcurementOrganizationScope` provides fail-closed membership
  resolution; dashboard creation stamps a verified organization;
  approved-request conversion inherits request organization with
  parity assertion and row-lock idempotency.
- Read paths are organization-scoped (creator-owned operator queue,
  owned purchase orders, trace projections); receipts reach
  organization through their purchase order (no direct column).

**Resolved since PROC-001:** tenant source (columns, FK integrity,
membership adapter), duplicate-conversion protection on the approved
path, read-side organization isolation for operator surfaces.

**Still unresolved:** record-level mutation authority in the service
layer — status/supplier/receipt mutations (`setRequestStatus`,
`setOrderStatus`, `setReceiptStatus`, `updateSupplier`,
`createReceipt`) take an actor string with no organization predicate
or per-action permission mapping, so an administrative caller can
mutate another organization's records by id. Operator approval/
cancellation/PO-creation/receiving remain deferred by the accepted
read-only contract. The PROC-001 disposition therefore narrows but
does not close: the tenant-source blocker is resolved; the
actor/permission/record-predicate blockers are not.

## 5. Ranked next assignments

### 1. OH-PROC-REPORT-01 — Procurement operational reporting and CSV export — **Ready**

- **Business outcome:** organization-scoped visibility over requests,
  purchase orders, and receipts (status distributions, open demand,
  supplier/order/receipt continuity) for operational review.
- **Existing implementation:** org columns/FKs, membership scope
  adapter, admin request→PO→receipt workflow, owned projections.
- **Missing capability:** no report contribution, report routes, or
  export exist in Procurement (`plugin.json` declares none).
- **Method:** smallest established pattern — a Procurement-owned
  report service (strict organization selection reusing
  `ProcurementOrganizationScope`, bounded period, exact aggregates,
  CSV with formula neutralization), registered report contribution,
  canonical routes + alias redirects. Receipts join organization via
  purchase orders; suppliers remain global reference data.
- **Authority:** existing application access + verified membership;
  no new permission. Read-only; grants no mutation authority.
- **Dependencies:** none beyond existing contracts.
- **Risk:** low — read-only; main risks are scope leakage (mitigated
  by shared admission) and quantity misinterpretation (mitigated by
  exact-decimal, event-quantity labeling).
- **Verification:** DB-free behavioral probes for filters/quantities/
  CSV, admission source contracts, architecture gates.
- **Eligibility:** **Ready.**

### 2. OH-PROC-MUTATION-AUTHORITY-01 — Record-level organization predicate for Procurement mutations — **Decision-gated**

- **Business outcome:** administrative mutations cannot cross
  organization boundaries; prerequisite for any future operator
  approval journey.
- **Existing implementation:** organization columns/FKs, verified
  creation stamping, conversion parity, transactions/audit/locks.
- **Missing capability:** organization predicate exists on reads, not
  on status/supplier/receipt mutation services; per-action actor
  permission mapping is unapproved.
- **Method:** thread the verified organization context into mutation
  services as a record predicate (fail closed on mismatch), after
  Owner approval of the actor/permission mapping per action.
- **Authority:** **precise dependency** — Owner-approved
  actor→action→organization predicate contract.
- **Dependencies:** #1 is independent; this gates operator approval.
- **Risk:** medium — touches live admin mutation paths; requires
  registry-wide regression coverage.
- **Verification:** behavioral admission probes per action, existing
  Procurement probe sweep, gates.
- **Eligibility:** **Decision-gated.**

### 3. OH-MFG-POSTING-AUTHORITY-01 — ProductionEntry review and posting implementation — **Decision-gated**

- **Business outcome:** confined production lifecycle can reach Posted
  achievement under explicit authority.
- **Existing implementation:** server-controlled Draft recording,
  Posted-only official achievement, lifecycle presentation.
- **Missing capability:** who may review/advance/post, and whether
  recording/review/posting are independent capabilities.
- **Method:** implement the Owner decision through the existing
  recording/lifecycle seams; no new lifecycle definition.
- **Authority:** pending Owner posting-authority decision (recorded
  in `engineering/Manufacturing/ProductionEntries/decisions.md`).
- **Dependencies:** Owner decision only.
- **Risk:** medium — changes official achievement semantics.
- **Verification:** guard/transition probes, IPM-037/038 regressions.
- **Eligibility:** **Decision-gated.**

### 4. OH-MFG-DISPATCH-MUTATION-01 — Confined dispatch recording and lifecycle — **Decision-gated**

- **Business outcome:** exact-linked dispatch recording/release inside
  the operator wrapper.
- **Existing implementation:** admin dispatch lifecycle + governance,
  exact-linked visibility, release validation at admin transitions.
- **Missing capability:** confined actor eligibility, canonical state
  mapping, transaction/audit/duplicate contracts (OH-AUTO4-MFG-002).
- **Method:** Owner-approved contract first (Draft-only facade is the
  previously analyzed narrowest candidate), then existing
  DispatchEntries-owned operation.
- **Authority:** OH-AUTO4-MFG-002 seven-point dependency.
- **Dependencies:** Owner decisions on eligibility, state mapping,
  schema readiness, transaction/audit, duplicate semantics; quantity
  allocation across repeated inspections.
- **Risk:** high — release authority over physical fulfillment.
- **Verification:** full transition/concurrency probes per contract.
- **Eligibility:** **Decision-gated.**

### 5. OH-MFG-TRACKING-SEMANTICS-01 — Governance-aware handoff tracking — **Deferred candidate**

- **Business outcome:** `qc_to_dispatch` tracking cannot retain a
  stale “ready” state after reject/reopen/cancel.
- **Existing implementation:** quantity-driven sync at recording/
  dispatch writes; descriptive presentation in confined surfaces.
- **Missing capability:** authoritative sync invocation point or
  governance-aware stage-entry/release rules.
- **Method:** smallest established-contract correction once stage
  semantics are decided; no auto-sync by default.
- **Authority:** semantic decision (stage-entry/release rules) or
  demonstrated existing-contract correction.
- **Dependencies:** dispatch lifecycle decisions (#4) inform it.
- **Risk:** low–medium — tracking is evidence, not business state.
- **Verification:** sync/presentation probes, handoff regressions.
- **Eligibility:** **Deferred** until #4's contract clarifies stage
  ownership; independently preparable if Owner decides semantics
  sooner.

## 6. Recommendation

Proceed with **OH-PROC-REPORT-01** as the immediate next implementation
assignment: it is the only ranked item that is ready without an Owner
decision, it closes a concrete operational-visibility gap in the
domain whose tenant/read foundations were completed most recently
(OH-AUTO4-PROC-006), and it reuses proven patterns without inventing
authority. Procurement mutation authority (#2) should be prepared as
the following decision package, not implemented ahead of report
visibility. Manufacturing resumes on its Owner decisions (#3/#4) or
when a new independently eligible gap is demonstrated.
