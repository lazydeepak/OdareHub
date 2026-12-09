# IPM-037B Production Monitoring Prerequisites and Owner Decision Package

**Date:** 2026-12-01
**Branch:** `ipm`
**Baseline:** `26cb69e`
**Status:** **PROPOSED — owner approval required; IPM-038 remains unimplemented**

This package resolves independently correctable integrity work and consolidates
the policy decisions required before IPM-038. No proposed option in this
document is activated by this change.

## Evidence baseline

### Existing owners and authorization

- ProductionPlans owns planned-record lifecycle and generic workflow:
  `apps/Manufacturing/modules/ProductionPlans/ProductionPlanService.php`,
  `EntityDefinition.php`, and `Routes/production_plans.php`.
- ProductionEntries owns execution-record CRUD, workflow, ledger synchronization,
  audit, reports, and exports:
  `apps/Manufacturing/modules/ProductionEntries/`.
- Platform owns organization membership resolution through
  `ProductOrganizationScope` and `OrganizationMembershipContext`.
- Existing direct routes use Manufacturing app access; ProductionPlans approval
  uses existing `workflow.production_plan.*` permissions. ProductionEntries
  reports/exports use `ModuleReportRegistryService` plus Manufacturing app
  access, not an independently organization-scoped monitoring authority.
- Queue reads use `QueueBoardService` and currently inherit app-level access.
  They must not be treated as organization-safe merely because new IPM plans
  carry `organization_id`.

### Independently corrected implementation defects

1. Linked EntityStore create/update hooks now preserve exact IPM quantities.
2. Linked edit display, update, and delete reauthorize the persisted
   organization.
3. Isolated service loading no longer requires a pre-defined `APP_ROOT`.
4. Queue aggregation requires plan and organization identity parity.
5. Incomplete actual quantities remain explicitly incomplete.
6. Linked creation now locks and revalidates the authoritative plan row inside
   an existing transaction before entry persistence.

Focused IPM-037 coverage is **53/53** after the transaction-boundary checks;
the prior full IPM-037A evidence remains **49/49**. No database-backed
concurrency result is claimed.

## Decision matrix

| ID | Area | Status | Blocks IPM-038 |
|---|---|---|---|
| MON-01 | Organization-scoped monitoring authority | Proposed | Yes |
| MON-02 | Monitoring permission dimensions | Proposed | Yes |
| MON-03 | Legacy and cross-organization visibility | Proposed | Yes |
| IDEM-01 | Duplicate submission identity | Proposed | Yes |
| IDEM-02 | Legitimate repeated production and correction | Proposed | Yes |
| LIFE-01 | Effective production states | Proposed | Yes |
| LIFE-02 | Cancellation/correction/deletion history | Proposed | Yes |
| PLAN-01 | Locked linked-plan admission | Implemented correction; qualification pending | No, but qualification does |
| REL-01 | Production release authority | Proposed | Yes |
| REL-02 | Final revision and readiness evidence | Proposed | Yes |
| RES-01 | Material and inventory authority | Proposed | Yes for material reconciliation |
| RES-02 | Machine authority | Proposed | Yes for machine performance |
| RES-03 | Staff and attendance authority | Proposed | Yes for operator reporting |
| SCOPE-01 | IPM-038 eligible scope | Proposed | Yes for blocked dimensions |

## MON-01 — Organization-scoped monitoring authority

**Existing approved policy:** IPM-036/IPM-037 linked writes require validated
membership and persist organization identity. No approved organization-scoped
read policy exists for the inherited queue, reports, or exports.

**Current behavior:** Direct ProductionEntries and ProductionPlans routes
require Manufacturing app access. ProductionEntries report/export routes
require app access and active report registration. `QueueBoardService` filters
by date/machine and joins IPM entries by exact plan/organization, but does not
resolve the current user's organization context before reading.

**Unresolved issue:** A correctly joined query is not a complete read authority.
An app-authorized user may still receive rows from multiple organizations.
Legacy plans/entries may have NULL organization identity.

**Options:**

1. Keep app-level reads and disclose all rows — **not acceptable for
   organization-sensitive monitoring**.
2. Require one selected authenticated organization and apply it to every
   dashboard, queue, report, export, and direct route — **recommended**.
3. Add a separate cross-organization oversight authority for explicitly
   authorized platform/manufacturing governance users — optional later
   extension, not a default.

**Recommendation:** Approve option 2 first. Use the existing Platform
membership resolver; do not create a Manufacturing organization resolver.
Require the same resolved context at route admission and owner query boundary.
Option 3 must be a separate explicit permission and audit decision.

**Authorization implication:** Proposed permissions are listed in MON-02;
app access alone must not grant cross-organization monitoring.

**Historical implication:** Rows with NULL organization must be excluded from
organization-scoped views rather than inferred or backfilled. They may appear
only in a separately authorized legacy-integrity report.

**Affected modules:** Manufacturing app routes; ProductionPlans;
ProductionEntries; QueueBoardService; ModuleReportRegistryService consumers;
existing dashboard/widget contributions.

**Approval consequence:** Consistent scoped dashboards, reports, exports, and
direct records become possible without a new monitoring subsystem.

**Deferral consequence:** IPM-038 may only produce a non-production readiness
inventory; it cannot claim tenant-safe monitoring.

## MON-02 — Monitoring permission dimensions

**Existing approved policy:** Existing route/app permissions and workflow
permissions remain authoritative. No new monitoring permission set is
approved.

**Recommendation (PROPOSED permission names, not implemented):**

| Capability | Recommended permission | Minimum scope |
|---|---|---|
| Organization production targets | `manufacturing.monitor.targets.view` | selected organization |
| Recorded results | `manufacturing.monitor.results.view` | selected organization |
| Machine performance | `manufacturing.monitor.machine.view` | selected organization plus approved machine scope |
| Shift performance | `manufacturing.monitor.shift.view` | selected organization plus approved shift scope |
| Individual operator information | `manufacturing.monitor.operator.view` | explicit staff/attendance authority; default denied |
| Export of any above | matching `.export` permission | same scope as view |

**Options:** one broad monitoring permission, dimension-specific permissions,
or dimension-specific permissions plus row scope. The recommendation is
dimension-specific permissions plus existing organization/machine/assignment
scope, with operator information separately denied by default.

**Technical justification:** The existing `Auth`, ACL, Platform membership,
and scope mechanisms can carry this decision, but the repository has no
approved permission keys or complete record-level staff contract. Adding
permission keys without owner approval would activate policy.

**Historical implication:** Permission changes must not alter persisted
records or historical snapshots.

**Affected surfaces:** `/apps/manufacturing/production-queue`,
ProductionPlans/ProductionEntries reports and exports, admin/operator/display
contributions, and direct edit/detail routes.

**Approval consequence:** One authority model can govern every presentation
surface.

**Deferral consequence:** Keep all inherited routes outside IPM-038 monitoring
claims; do not expose new metrics.

## MON-03 — Legacy and cross-organization visibility

**Existing behavior:** Historical ProductionPlans and ProductionEntries can
remain NULL-owned; IPM migrations perform no backfill. New linked entries
require organization identity.

**Recommendation:** Cross-organization rows are denied by default. NULL-owned
legacy rows are excluded from organization-scoped operational totals and
reported only as `legacy_scope_unavailable` in an explicitly authorized
data-quality view. No owner inference from Product, machine, creator,
assignment, or date is permitted.

**Blocks:** Yes, until owner approves the treatment and every dashboard,
report, export, and direct route uses it consistently.

## IDEM-01 — Duplicate submission identity

**Existing behavior:** ProductionEntries has no request identity, unique
submission key, or general idempotency mechanism. Repeated POSTs can create
distinct entries. Existing audit rows identify persisted records after the
fact.

**Options:**

1. Heuristic duplicate rejection by quantity/time/operator/machine — reject.
2. General-purpose idempotency framework — outside scope and reject.
3. Optional client/server submission identity for the bounded ProductionEntry
   create operation, stored with a unique organization-scoped key and replay
   of the original result — **recommended**.
4. No prevention; expose duplicate risk — acceptable only as an explicit
   pre-monitoring limitation.

**Recommendation:** Approve option 3 only after owner defines whether the
identity is generated by the server, client, or authenticated form session,
its retention period, and correction/retry semantics. Do not reject
legitimate identical production rows based on business fields.

**Authorization implication:** Replay must require the same organization and
create authority; cross-organization reuse must fail.

**Historical implication:** A replay returns the original entry identity and
does not create a second historical row. A legitimate second production
record uses a new submission identity.

**Affected modules:** ProductionEntries schema/service/controller, audit, and
future scoped reports. No implementation is activated in IPM-037B.

**Blocks:** Yes for achievement metrics; not needed for the read-only
inventory of existing sources.

## IDEM-02 — Legitimate repeated production and correction

**Recommendation:** Similar quantities are not duplicates. Corrections should
use the existing editable-row policy while the row is editable, produce an
audit diff, and resynchronize the existing ledger transaction. Posted rows
remain immutable under current policy unless a separate correction workflow is
approved. A correction must not rewrite IPM snapshots.

**Status:** Proposed; no lifecycle or correction policy changed.

## LIFE-01 — Effective production states

**Existing behavior:** ProductionEntries defines `Draft`, `Open`, `Posted`,
and `Cancelled`; policy blocks editing `Posted` and `Cancelled`. The queue
currently aggregates persisted rows without an IPM-037 policy filter.

**Options:** count only Posted; count Open and Posted; count all non-cancelled;
or owner-defined effective state.

**Recommendation:** Approve `Posted` as the operational achievement state;
exclude Draft/Open from official target achievement. Treat this as a proposed
default, not an activated policy.

**Historical implication:** All states remain visible in audit/history; the
achievement projection filters only after approval.

**Blocks:** Yes for authoritative achievement, not for source inventory.

## LIFE-02 — Cancellation, correction, and deletion

**Existing behavior:** Cancellation is a workflow state; deletion is a
controller/service operation that removes the live row, adjusts the existing
ledger, and writes an audit event. No tombstone or deleted-row reporting
projection exists. `AuditLogService` preserves lifecycle events only if its
storage remains available.

**Recommendation (PROPOSED):** Operational achievement reflects valid
effective production records, while audit/history preserves cancellation and
correction evidence. Prefer a future bounded correction/void record or
retained tombstone before claiming complete historical reporting. Do not
change deletion semantics in this slice.

**Options:** current hard delete; soft delete/tombstone; immutable reversal
record. The latter two require owner/schema decisions; immutable reversal is
recommended for future authoritative history.

**Blocks:** Yes for historical achievement and corrective-action metrics.

## PLAN-01 — Concurrent plan status changes

**Existing approved admission:** Only organization-authorized IPM-036 plans
with exact Product identity, complete snapshots, and `InProgress` status may
be referenced. No new eligible state or release policy was introduced.

**Correction implemented:** Linked create now begins a transaction, locks the
authoritative plan row with `FOR UPDATE`, revalidates the persisted
organization/identity/status/snapshots, inserts the entry, synchronizes the
existing ledger, and commits or rolls back together. Legacy creates retain
their existing transaction path.

**Technical limitation:** ProductionPlans status transitions do not yet expose
an independently qualified shared transaction contract. No database
concurrency execution occurred, so this is a source-level race correction, not
qualification.

**Blocks:** Disposable concurrency qualification remains blocked; no owner
policy decision is needed to preserve the already approved `InProgress`
admission rule.

## REL-01 — Production release authority

**Repository evidence:** ProductionPlans approval (`Planned` → `InProgress`)
is generic workflow. IPM-037 marks entry links `planning_reference`; no
production-order release operation exists.

**Recommendation:** Do not interpret approval, plan admission, or entry
creation as release. Add a future owner-approved release operation only after
the final revision/readiness contract is approved. It must be owned by the
planning/execution boundary selected by Manufacturing, not inferred by
ProductionEntries.

**Blocks:** Yes for release metrics, production-order monitoring, allocation,
and IPM-038 claims about released work.

## REL-02 — Final revision and readiness evidence

**Recommended release prerequisites (PROPOSED):**

- exact released mold/revision/Product/organization identity;
- immutable planning and engineering snapshots;
- machine engineering compatibility evidence;
- operational machine availability/capacity evidence;
- material identity and inventory-read evidence;
- staffing/attendance evidence where operator assignment is required;
- explicit release permission, reason, actor, and audit event;
- no unresolved contradiction or superseded revision admission.

Preliminary planning may retain unresolved operational readiness as explicit
unavailable state. Release must block on the unresolved conditions above.
Superseded revisions remain valid historical references but cannot be newly
released without a new approved revision.

**Blocks:** Yes for production-release monitoring; planning/reference
reporting may remain available with explicit unresolved states.

## RES-01 — Material and inventory authority

**Approved existing boundary:** IPM-034 permits Product-scoped read mapping
and theoretical material calculations. Material masters lack established
organization ownership; inventory movement and stock authority remain
unavailable.

**Recommendation:** Keep material reconciliation blocked. Require a
MaterialManagement-owned organization/identity and inventory-read contract
before comparing theoretical requirements with actual consumption. Never
derive consumption from the IPM calculation snapshot.

**Blocks:** Material reconciliation, shortages, corrective actions, and
release readiness; not plan-versus-recorded quantity reporting.

## RES-02 — Machine authority

**Existing behavior:** Plans and entries store machine IDs; Machines and
PartMachineMap provide global/eligibility data. IPM-032 explicitly does not
establish organization-scoped compatibility or operational availability.

**Recommendation:** Permit machine identity as recorded evidence only. Require
owner-approved engineering compatibility and operational availability seams
before machine performance, capacity, or cycle deviation claims.

**Blocks:** Machine performance, capacity, and cycle-time readiness metrics.

## RES-03 — Staff and attendance authority

**Existing behavior:** ProductionEntries has no authoritative staff binding or
attendance evidence. IPM-037 deliberately adds no staff fields or selector.

**Recommendation:** Keep individual operator reporting denied. A future
staff/attendance owner must define identity binding, organization scope,
assignment, attendance validity, privacy, and export permissions.

**Blocks:** Operator performance, shift attribution requiring staff identity,
and staffing corrective actions.

## SCOPE-01 — IPM-038 scope classification

### Independently eligible after owner approval of read authority

- organization-scoped plan-versus-recorded quantity views;
- remaining target and overrun;
- complete-quantity yield and rejection rate;
- recorded duration as supplied evidence;
- Product/plan/entry counts;
- existing date/machine filters, subject to the same scope boundary.

### Blocked pending owner policy

- target achievement official totals;
- cancellation/deletion/correction treatment;
- duplicate-safe achievement;
- shift reporting;
- machine performance and cycle deviation;
- operator reporting;
- cross-organization visibility;
- quality, material, inventory, and corrective-action metrics;
- production-release status.

### Blocked pending disposable qualification

- transaction/concurrency behavior under real MySQL;
- migration replay and persisted organization isolation for the new
  ProductionEntries fields.

### Deferred to later operational integration

- staffing/attendance integration;
- machine availability/capacity;
- material consumption and inventory reconciliation;
- quality-control and telemetry linkage;
- release/allocation/procurement/reservation workflows.

## Consistent surface rule

No dashboard, queue, report, export, widget, operator surface, display, or
direct route may expose a monitoring metric unless it passes the same:

1. authenticated organization context;
2. capability permission;
3. organization/record scope predicate;
4. legacy NULL-ownership policy;
5. lifecycle/effective-state policy;
6. completeness and duplicate evidence policy.

This is a proposed owner contract, not an implementation change.

## Qualification request

The existing governed `OH_IPM_*` runner remains the only authorized path.
Qualification requires owner-controlled evidence for the current `ipm` commit,
a fresh runner-owned source root, loopback-only disposable InnoDB MySQL,
unique database/test credentials, process/config attestation, and cleanup.
No fabricated or manually supplied repository/database identity is accepted.

Until supplied, no disposable or installed database result is claimed.

## Final recommendation

Approve MON-01 through MON-03 and LIFE-01/LIFE-02 before IPM-038 monitoring
implementation. Approve IDEM-01 before official achievement metrics. Resolve
REL-01/REL-02 and RES-01/02/03 before release, machine, material, or operator
claims. Permit only a future read-only, organization-scoped IPM-038 planning
slice after authorization and qualification evidence; do not activate a new
permission, export, dashboard, release, idempotency, cancellation, deletion,
material, machine, or staff policy from this package.
