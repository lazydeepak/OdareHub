# OH-AUTO3-001 — Product Readiness and Functional Gap Audit

**Date:** 2026-10-22  
**Repository:** `/Users/lazydeepak/dev/OdareHub`  
**Mode:** Read-only repository assessment  
**Status:** Audit complete; Auto 3 implementation cycle remains open

## 1. Executive summary

OdareHub has a substantial working business foundation, but product readiness is
uneven. Manufacturing has the broadest operational surface and the deepest
workflow coverage; Procurement and Hospitality now have accepted disposable
runtime evidence for bounded paths. SBAIO has many admin modules and reports,
but its operator experience is mostly navigation-only and sensitive personnel
data remains intentionally suppressed. Inventory is not a missing domain in
the strict sense: Manufacturing Material Management and Ledger already provide
stock position, receipt, reservation, adjustment, movement history, coverage,
and reconciliation paths. The missing product layer is a coherent, authorized
operator experience and several cross-domain lifecycle continuations.

The highest-value unfinished work is not a refactor. It is completion of
operator-facing business workflows with explicit record ownership and legal
status transitions. Several attractive candidates are correctly blocked by
authorization, transaction, audit, or schema evidence and must not be started
speculatively.

### Proposed OH-AUTO3-002 candidate

**SBAIO Leave self-service request and own-status workflow** — proposed only;
not reserved and not implemented.

The candidate is independent of the recorded Auto 1/2 assignments, uses the
existing Leave module and table, and addresses a direct product gap: an
employee/operator can currently reach an SBAIO tab but the tab points to the
admin `/apps/sbaio/leave` route. The implementation must remain blocked until
the record-level personnel authorization contract is explicitly approved. This
is a product prerequisite, not an invitation to expose the existing sensitive
provider or to bypass the current SBAIO suppression decision.

## 2. Evidence and method

Reviewed without database, browser, HTTP, deployment, activation, migration,
commit, push, or Core operations:

- `docs/CURRENT.md`, `docs/BACKLOG.md`, README/product roadmap;
- `docs/active/oh-auto2-assignment-registry.md` and Auto 2 assessments;
- Manufacturing, Procurement, Hospitality, Shell, SBAIO, and Platform
  engineering workspaces and owner instructions;
- module manifests, routes, controllers, services, views, migrations, and
  module completeness matrix;
- existing runtime/probe evidence recorded in the repository.

The working tree was preserved. Existing unrelated changes remain untouched:

- `storage/logs/app-lifecycle-dedupe.json`
- `storage/logs/app-lifecycle.log`
- `apps/Procurement/Tests/probe_supplier_creation_transaction.php.backup`
- `vendor/bin/.phpunit.result.cache`

Absence claims below mean that no implementation was found in the inspected
source paths. They do not claim that an unavailable live environment is broken.

## 3. Current product capability matrix

| Area | Capability state | Evidence-backed status | Main limitation |
|---|---|---|---|
| Manufacturing demand/planning | **Partial / usable** | Pre-orders, daily orders, coverage, production plans, queues, supply and planning routes/services exist. | Module completeness matrix marks most modules lifecycle-partial; several ownership/report/dashboard gaps remain. |
| Manufacturing Processing | **Completed bounded operator slice** | Scoped Processing projection, Assembly/QC actions, status authority, CSRF, and redirect-context correction are covered by recorded probes. | Live persistence/transaction evidence remains environment-bound; some upstream schema/bootstrap paths remain unresolved. |
| Manufacturing Parts/Machines | **Partial** | Parts, machine, task, scope-aware operator projections and task-to-action navigation exist. | Broad machine/production sources are excluded when equivalent scope evidence is absent. |
| Manufacturing QC/Assembly | **Partial** | Admin routes, forms, plans/entries, operator summaries and scoped status actions exist. | Lifecycle maturity is partial; cross-stage operational completion is not uniformly exposed. |
| Manufacturing Dispatch | **Blocked for operator completion** | Existing admin `markReady`, `prepare`, and `complete` services/routes exist. | Auto 2 contract assessment found missing operator record scope, complete transition contract, transaction/rollback, AuditLog integration, and runtime schema-ensure concerns. |
| Inventory / Material Management | **Partial but real** | `/apps/manufacturing/materials/stock`, receipt, orders, reservations, adjustment, coverage, detail, reports and `material_ledger` exist. | No standalone Inventory app; location/warehouse/transfer/cycle-count workflows are not established as a coherent product domain. |
| Inventory / Stock Ledger | **Partial** | `/ledger`, add, reconcile, rebuild, reports and exports exist; source-linked movement types are implemented. | Legacy `/ledger` route ownership and separate material ledger models create lifecycle/ownership debt; this is not evidence to duplicate a new ledger. |
| Procurement requests | **Accepted bounded operator read** | Own-request queue is accepted through disposable authenticated runtime; exact creator isolation and PO linkage pass. | Operator approval, cancellation, PO creation, supplier mutation, and receiving remain deferred. |
| Procurement admin workflow | **Partial / admin-capable** | Requests, suppliers, purchase orders, receipts, transitions, transaction checks and reports exist. | Full operator completion and installed/live rollback evidence remain unavailable or deferred. |
| Hospitality reservations/front desk | **Accepted bounded runtime** | Reservation creation/lifecycle, check-in/out, folio baseline, CSRF and confinement have disposable acceptance evidence. | Authenticated browser/HTTP acceptance and production deployment remain environment-bound; higher-risk charge/void and other expansions are deferred. |
| Hospitality housekeeping | **Partial / bounded mutation** | Admin status path and operator action foundation exist; disposable HTTP acceptance covers core routes. | Broader operational workflows and live browser evidence remain incomplete. |
| SBAIO admin modules | **Partial** | Attendance, timecards, payroll, schedules, leave, customers, tasks, sales, expenses and notices have routes/views/forms or reports. | Completeness matrix marks forms/schema/lifecycle as partial across much of SBAIO; many are operational shells rather than end-to-end workflows. |
| SBAIO operator experience | **Missing for sensitive workflows** | `/u` SBAIO workspace and navigation tabs exist. | Leave/attendance/payroll/personnel host providers remain suppressed because record-level authorization is unproven; some links point to admin routes. |
| Shell operator foundation | **Completed foundation / selective product surface** | Worker dashboard, task focus, route confinement, assignment/scope filtering, and operator contributions are established. | Shell must not invent business workflows; owner apps still need safe contributions and action contracts. |
| Shared Parties | **Foundation / partial adoption** | Parties app exists as a shared app consumed by Hospitality, SBAIO and Procurement. | Shared identity/data adoption is not a completed cross-domain migration and must not be inferred from manifest presence alone. |
| Platform governance | **Functional governance layer** | Access/user control, diagnostics, lifecycle, system tools, and conditional Studio bridges exist. | Production release apply remains blocked; Platform must not become business workflow owner. |
| Generated Inventory artifacts | **Disabled/scaffold evidence only** | `apps/Generated/inventory_app` contains Studio-generated metadata and styles. | It is not a verified runtime Inventory business app and must not be treated as product capability. |

## 4. Functional gap inventory

### G1 — SBAIO leave self-service is missing

`apps/SBAIO/modules/Leave/routes.php` exposes only admin-style
`/apps/sbaio/leave` GET/POST paths. The index view contains staff/leave forms,
including a selectable `staff_id` and status field. The `/u` SBAIO view exposes a
Leave tab whose target is `/apps/sbaio/leave`, not a jailed operator workflow.

This is a genuine product gap: an employee cannot safely submit and inspect
their own request from the operator surface. It is also security-sensitive.
The SBAIO decision log explicitly keeps personnel, leave, and watchlist
providers suppressed until record-level authorization exists. The gap therefore
requires a new, explicit self-record contract rather than copying the admin
form or re-enabling the suppressed provider.

### G2 — Manufacturing dispatch operator lifecycle is missing but blocked

Dispatch entries can be created and the admin lifecycle methods exist, but the
operator Fulfillment surface cannot safely complete the lifecycle. The Auto 2
MFG-002 contract records missing record scope, legal transitions,
transaction/rollback, audit, and schema ownership evidence. This is high impact
but not implementation-ready.

### G3 — Procurement operator mutations are unfinished but already assigned/deferred

The accepted request queue is intentionally read-only. Approval, cancellation,
PO creation, supplier changes, and receiving are explicitly deferred in
`oh-auto2-proc-002-procurement-workflow-discovery-2026-10-21.md` and the
Procurement worklog. Auto 3 must not reissue these as independent work without a
new authority decision and qualified ownership assignment.

### G4 — Hospitality higher-risk operator workflows are deferred

Reservation and front-desk foundations are present and bounded acceptance is
recorded. Folio charge/void, broader reservation modification, and other money
or stay-lifecycle mutations remain intentionally deferred. These are product
gaps, but they overlap active Hospitality planning and require stronger
transaction/audit acceptance than the proposed Auto 3 candidate.

### G5 — Inventory is fragmented, not absent

Material Management has a real stock model and `material_ledger`, while the
older Ledger module has `stock_ledger_entries` and a rebuild/reconciliation
surface. The stock view already exposes on-hand, reserved, available, incoming,
location, status, receipts and adjustments. The missing product capabilities
are warehouse/location identity, transfer, cycle count, and a single lifecycle
contract—not another generic stock table or duplicate ledger UI.

### G6 — Manufacturing module maturity is broadly partial

The completeness matrix marks all listed Manufacturing modules as lifecycle
partial; Coverage is dashboard-only and MaterialManagement has partial schema
and no forms in the matrix. Assembly, QC, Dispatch, Machines and Production
modules have real routes and views but inconsistent target maturity, reports,
widgets, lifecycle ownership, or operator workboards. These are product
readiness gaps when they prevent an operational decision, but many individual
fixes are architectural cleanup rather than independent features.

### G7 — SBAIO end-to-end process completion is incomplete

The manifest declares eleven modules, but the completeness matrix records
partial schema/forms/lifecycle across Attendance, Payroll, Leave, Timecards,
Schedules, Tasks, Sales and Expenses. The repo contains routes and reports, but
not uniform approval/review queues, record ownership, audit, and operator
completion for each workflow.

### G8 — Shared Parties adoption is incomplete

Parties is declared as a shared app consumed by Hospitality, SBAIO and
Procurement, but manifest ownership does not prove that all supplier, guest,
customer, or staff flows use a common authoritative party record. A future
adoption audit is warranted; a new shared data migration is not an Auto 3
implementation candidate from this read-only evidence.

### G9 — Production release execution is intentionally unavailable

Platform release/update proofs are disposable and fail closed for installed
apply, production trust, approval, activation and deployment. This is an
operational readiness blocker, not a product-feature candidate for Auto 3.

### G10 — Sensitive SBAIO `/me` summaries remain blocked

The SBAIO decisions and Auto 2 incident records explicitly suppress personnel,
attendance, payroll, leave and watchlist summaries until record-level authority
and the open database incident are resolved. This must not be converted into a
visibility feature by inference.

## 5. Auto 1/2 overlap and dependency analysis

| Candidate area | Auto 1/2 relationship | Auto 3 disposition |
|---|---|---|
| Procurement own-request queue | OH-AUTO2-PROC-002/003/004 completed read-only implementation and acceptance. | **Do not duplicate.** Only a separately authorized mutation phase could follow. |
| Procurement approval/cancellation/PO/receiving | Explicitly deferred by Auto 2 Procurement discovery. | **Deferred/overlap-sensitive**, not selected. |
| Manufacturing dispatch lifecycle | OH-AUTO2-MFG-001/002 assessed and blocked. | **Blocked dependency**, not selected. |
| Manufacturing Processing redirect | OH-AUTO2-MFG-003/004 implemented and verified. | **Completed; do not duplicate.** |
| Material `/me` aggregate | OH-AUTO2-104/109/110/111/112/113 investigated and blocked/suppressed. | **Blocked; do not restore through Auto 3.** |
| Hospitality reservation/front desk acceptance | OH-AUTO2-HOSP-001–005 and collision records cover implementation/acceptance. | **Do not duplicate; higher-risk expansion needs explicit new decision.** |
| SBAIO sensitive host providers | OH-AUTO2-105/105B/105R/108 and SBAIO decisions keep them suppressed. | **Blocked incident/authorization boundary.** |
| Shell worker/task surface | OH-AUTO1-081–098 and OH-AUTO2-114–118 cover the foundation. | **Completed structural/product boundary; no refactor assignment.** |
| SBAIO leave self-service | No Auto 1/2 implementation assignment found; current Auto 2 SBAIO work is a separate suppressed-provider/incident boundary. | **Selected as proposed independent candidate**, subject to new authorization contract. |

## 6. Top ten prioritized milestones

Scores are qualitative: impact and dependency are product priority signals;
risk and effort are relative (`low`, `medium`, `high`). A milestone can rank
high while remaining blocked; ranking does not authorize implementation.

| Rank | Milestone | Impact | Dependency | Risk | Effort | State / rationale |
|---:|---|---|---|---|---|---|
| 1 | SBAIO leave self-service request + own-status view | High | Record-level self-identity contract | High | Medium | **Recommended Auto 3 candidate**; direct missing operator capability. |
| 2 | Manufacturing dispatch operator lifecycle | Very high | Record scope, transition matrix, transaction, audit, schema ownership | Very high | High | **Blocked** by Auto 2 MFG-002 evidence. |
| 3 | Procurement operator approval/cancellation handoff | High | New mutation authority and workflow acceptance | High | Medium | Deferred by Auto 2; do not duplicate. |
| 4 | Procurement receiving operator workflow | High | PO/receipt scope, inventory linkage, rollback and audit | Very high | High | Deferred; depends on stable inventory/receipt contract. |
| 5 | Inventory location/warehouse and transfer workflow | Very high | Canonical inventory owner, location model, migration, scope | Very high | High | Genuine gap, but broad foundation work; not a narrow first implementation. |
| 6 | Hospitality folio charge/void operator workflow | High | Money authority, transaction/audit, self-workspace contract | Very high | Medium | Deferred in active Hospitality plan. |
| 7 | Hospitality reservation modification/extension | High | Lifecycle/overlap locks, ownership, audit and acceptance | High | High | Existing assessment says separate authorization is required. |
| 8 | SBAIO leave approval/review queue | High | Personnel record scope and approval authority | High | Medium | Depends on the proposed self-service authority foundation. |
| 9 | Manufacturing assembly/QC execution workboard completion | High | Module maturity, legal status and operator scope | High | High | Real product gap, but requires module-specific bounded contract. |
| 10 | Shared Parties adoption for supplier/guest/customer identity | High | Cross-owner data contract and migration policy | Very high | High | Strategic integration gap; not safe to implement from current evidence. |

Structural items such as Shell composer extraction, route normalization,
generated metadata cleanup, and module ownership moves were excluded from this
top ten unless they directly unblock a product workflow. They are refactoring
or governance work, not the objective of Auto 3.

## 7. Proposed Auto 3 roadmap

### Phase A — Contract-first product slices

1. Approve and reserve a domain-qualified Auto 3 identifier.
2. Define record-level self-identity for SBAIO staff without creating a new ACL
   presentation field or re-enabling broad personnel providers.
3. Implement the selected self-service leave slice only after the contract and
   owner acceptance criteria are approved.
4. Exercise isolated static/fixture and, only when separately authorized,
   disposable runtime acceptance.

### Phase B — Independent product backlog

1. Decide whether Inventory becomes a first-class owner or remains a
   Manufacturing Material Management capability.
2. Define location/warehouse/transfer/cycle-count semantics before schema work.
3. Reassess SBAIO approval queues after record-level authority exists.
4. Revisit Procurement and Hospitality mutation phases only under new qualified
   assignments; do not reopen closed Auto 2 records.

### Phase C — Blocked workflow decisions

1. Resolve Manufacturing dispatch record scope and transaction/audit/schema
   prerequisites.
2. Resolve SBAIO database incident and least-privilege assessment separately.
3. Resolve installed release authority and production apply separately from
   product feature delivery.

## 8. OH-AUTO3-002 exact proposed scope

**Proposed name:** `OH-AUTO3-SBAIO-001 — Leave Self-Service Request and Own Status`

**Status:** Proposed candidate only. No reservation, implementation, route, or
schema authorization is granted by this audit.

### In scope

- SBAIO Leave module ownership only.
- A jailed operator view under the existing `/u/{username}/sbaio` workspace,
  selected by the existing `leave` tab without linking to `/apps/sbaio/leave`.
- Read-only display of the authenticated operator's own leave requests.
- A single self-service create action for a pending request with:
  `leave_type`, `start_date`, `end_date`, optional `partial_day_unit`, and
  notes.
- Server-side binding of the staff identity from the authenticated workspace;
  no browser-supplied `staff_id` authority.
- Validation of date order, supported status, non-empty required fields, and
  owner-bound record selection.
- CSRF, same-user route confinement, and explicit permission/assignment checks
  using existing authority contracts where sufficient.
- Localized EN/JA/NE operator copy and focused offline/fixture proof.

### Explicitly out of scope

- Approval, rejection, cancellation, editing, deletion, holiday administration,
  payroll changes, attendance changes, manager queues, staff directory display,
  broad `/me` summaries, notifications, new ACL presentation fields, and any
  database migration.
- Re-enabling `HostSurfaceContributionService` personnel/leave providers.
- Copying or embedding the admin Leave form.
- Changes to Core, Shell generic composition, Platform, Studio, or shared
  Parties.

### Preconditions before implementation approval

1. An owner-approved record-level identity contract maps the authenticated
   operator to exactly one staff record, or explicitly denies the operation.
2. The contract defines behavior for missing, duplicate, inactive, and
   cross-tenant/ambiguous staff identities.
3. SBAIO owner approval confirms that self-service leave is distinct from the
   blocked sensitive-summary provider work and does not close or alter the
   OH-AUTO2 incident.
4. The existing Leave table/status semantics are confirmed sufficient without
   migration; otherwise the candidate is deferred for a schema decision.
5. A disposable runtime/HTTP acceptance environment is separately authorized;
   no installed database or browser operation is implied here.

### Acceptance criteria

- A user with a uniquely resolved staff identity can open the `/u` SBAIO Leave
  view and sees only their own requests.
- A missing, ambiguous, inactive, unassigned, read-only, display, anonymous,
  or cross-handle identity receives a safe denial/unavailable state and no
  record lookup that could expose another staff member.
- A valid request is created as `pending` (or the owner-approved equivalent),
  with the server-derived staff identity and validated dates.
- Client-supplied `staff_id`, `approved_by`, `approved_at`, and privileged
  status values are ignored or rejected; the operator cannot self-approve.
- Invalid, duplicate, array-shaped, malformed, whitespace, and overflowing
  identifiers/values fail closed without mutation.
- CSRF and existing route/assignment/permission checks run before any write or
  schema/bootstrap path.
- The response remains within `/u/{username}/*`; no operator form or link
  targets `/apps/*`, `/ops/*`, `/admin/*`, or a raw module route.
- EN/JA/NE strings are localized and the view contains no admin-only controls.
- Focused offline proof covers identity isolation, validation, authorization,
  CSRF, status binding, and route confinement.
- Separately authorized disposable acceptance proves create/read isolation and
  rollback/cleanup; installed database, production deployment, and browser
  acceptance remain separate evidence items.

## 9. Limitations and non-findings

- No live browser or installed database was used, so this audit does not claim
  production UI behavior, runtime performance, or installed-data correctness.
- A missing operator contribution was not treated as missing business logic when
  the canonical admin workflow exists; it was classified as a product-surface
  gap only when the intended role could not complete its own work safely.
- Generated Studio Inventory metadata was not counted as a runtime Inventory
  application.
- Existing Auto 1/2 blockers and deferred features were not converted into Auto
  3 implementation authorization.
- No schema, migration, route, controller, service, view, test, or runtime file
  was changed by this audit.

## 10. Final disposition

OH-AUTO3-001 is complete as a read-only product readiness assessment. The Auto
3 development cycle remains open. The proposed SBAIO leave candidate is the
recommended next decision, not an implementation start signal. Implementation
must begin only after the record-level authorization preconditions are approved
and a new Auto 3 assignment is explicitly reserved.
