# IPM-037A Execution Integrity Review and Qualification Closeout

**Date:** 2026-12-01  
**Starting commit:** `9c420b4`  
**Branch:** `ipm`  
**Verdict:** **PARTIAL — implementation defects corrected; qualification and
multi-organization execution evidence remain blocked**

## Repository state

The review started at `HEAD == origin/ipm == 9c420b4` with a clean working
tree. No additional branch or worktree was created. The implementation
corrections and this closeout record were committed in `5855af1`; the
closeout-record parity commit is listed in the final verification below.

No installed or production database, SQL execution, deployment, restart,
activation, or Core modification was performed.

## Second-pass findings

### Corrected — high severity

1. **EntityStore hook precision defect.** `ProductionEntryHooks::afterCreate`
   and `beforeUpdate` recomputed `good_qty` with floating-point arithmetic,
   potentially overwriting the exact IPM-linked two-decimal result. Linked
   create/update hooks now use `ProductionEntryPlanReferenceService` exact
   quantity validation; legacy rows retain the prior float behavior.
2. **Direct linked-entry authorization gap.** Edit display, update, and
   delete paths enforced app access but did not re-prove membership in the
   persisted organization. They now resolve the existing organization through
   `ProductOrganizationScope`; legacy rows remain unchanged.

### Corrected — medium severity

3. **Isolated test/bootstrap portability.** Loading the new hook outside the
   application bootstrap failed when `APP_ROOT` was undefined. The reference
   service now resolves the repository root safely for application and
   isolated test loading.
4. **Queue organization parity.** Queue aggregation now groups and joins by
   `production_plan_id` and `organization_id`, preventing an organization
   mismatch from contributing to an IPM plan’s totals.
5. **Incomplete reporting values.** Planned-versus-recorded reporting now
   exposes `incomplete_recorded_quantities` and returns null performance
   metrics rather than treating missing actual quantities as zero.

## Lifecycle assessment

ProductionPlans remains the planning owner. ProductionEntries remains the
execution-record owner. The existing plan `Planned` → `InProgress` workflow is
generic approval and is not a production-order release. The persisted entry
relationship is explicitly `planning_reference`.

An entry cannot establish release eligibility: it stores recorded output and
execution detail only, and reporting returns `planning_reference_only`. No
allocation, staffing, attendance, telemetry, material consumption,
procurement, or release lifecycle was added.

The create path re-reads the authorized plan and requires organization
membership, exact Product identity, complete IPM-036 snapshots, and
`InProgress`. Later revision supersession cannot rewrite the copied entry
snapshots. A concurrent plan status change between the authoritative read and
entry insert is not protected by a plan-row lock; this is an explicit
qualification/readiness limitation, not a release claim.

## Historical reference integrity

The following are copied from the authoritative plan, never trusted from
browser-supplied snapshot fields:

- organization and plan identity;
- Product-compatible mold and revision identity;
- planned machine and quantity snapshots;
- IPM contract marker;
- engineering, assumption, and calculation snapshots.

EntityStore hooks and controller update paths reject reference changes and
Product changes for linked entries. Posted and cancelled rows remain blocked
by the existing edit policy. Existing deletion remains available through the
existing route; deletion removes the entry from live reporting and preserves
the existing audit path, but no soft-deletion history was introduced.

## Queue and aggregation review

The queue subquery groups by:

`production_plan_id, organization_id, machine_id, product_id, production_date`

IPM plans join only their exact plan and organization. Legacy plans retain the
previous machine/Product/date aggregation, but only unlinked legacy entries
(`production_plan_id IS NULL`) are attributed to a legacy plan. This prevents
IPM entries from being multiplied across same-day plans.

Pure reporting reference cases:

| Case | Expected | Result |
|---|---|---|
| Zero linked entries | zero recorded output, unrecorded state | PASS |
| Two partial entries | 110 total / 107 good / 3 rejected | PASS |
| Rejected quantity | yield uses recorded total denominator | PASS |
| Good quantity over plan | 1.00 overrun | PASS |
| Missing actual quantity | null performance metrics, incomplete state | PASS |
| Missing duration | duration remains unrecorded | PASS |
| Unrelated plan entry | excluded | PASS |

The queue still follows the inherited status behavior and aggregates persisted
rows, including any existing cancelled-row semantics. Whether cancelled
entries should be excluded from IPM target achievement is an owner decision
for IPM-038. No duplicate-submission/idempotency contract exists; duplicate
persisted entries are distinct recorded rows and can increase totals. IPM-038
must not claim deduplicated production without a separately approved
idempotency contract.

## Planned-versus-recorded metrics

| Metric | Authority and handling |
|---|---|
| Planned quantity | `ProductionPlans.planned_qty`, rounded to 2 decimals |
| Planned duration | Existing `ProductionPlans.runtime` hours, exposed as planned runtime and derived minutes; not a production-duration proof |
| Recorded total/good/rejected | Linked ProductionEntries quantities only; null when linked actual quantities are incomplete |
| Remaining target | planned quantity minus recorded good quantity, never below zero |
| Overrun | recorded good quantity above planned quantity |
| Actual yield | recorded good / recorded total × 100, only with complete nonzero quantities |
| Recorded duration | Supplied linked-entry duration values only; absent values remain unrecorded |
| Machine | Actual `machine_id` is recorded; planned machine is a snapshot; compatibility is not inferred |
| Staff/material/release | Explicitly unresolved; never inferred from entry presence |

Quantity values are Product production quantities with two-decimal IPM
validation. Material calculator quantities remain separate theoretical
requirements and are not actual consumption.

## Authorization and compatibility

Existing direct and compatibility ProductionEntries routes retain
Manufacturing app access and CSRF requirements. IPM-linked create requires
explicit organization membership; edit/delete additionally revalidate the
persisted organization. Legacy entries have no inferred organization and
retain existing behavior. No legacy row is backfilled or attributed.

The queue route inherits existing Manufacturing app-level read authorization.
It does not yet provide an independently approved organization-scoped queue
read contract. This is a blocker for claiming multi-organization IPM target
monitoring, not a reason to invent a new queue subsystem in IPM-037A.

## Resource and material boundaries

- Actual machine identity does not prove mold/revision compatibility.
- No staff selector, attendance, staffing availability, or operator binding
  was added.
- IPM-034 theoretical material requirements are not persisted as consumption.
- No inventory movement, reservation, procurement, allocation, or stock
  movement was added.
- Material-master ownership and inventory-read authority remain unresolved in
  the existing IPM-034 decision boundary.

## Verification executed

### Freshly executed

- IPM-037A-focused IPM-037 contract probe: **49/49**
- Existing ProductionEntry integration PHPUnit suite: **8 tests, 27 assertions**
- IPM-036 integration probe: **25/25**
- IPM-036A second-pass probe: **39/39**
- IPM-034 probe: **44/44**
- IPM-035 probe: **111/111**
- PHP lint for changed PHP files: PASS
- `git diff --check`: PASS
- Architecture gates: PASS
- Deletion-family gates: **28/28**
- Deployment readiness read-only verification: PASS

### Not executed or blocked

- Governed disposable qualification: **BLOCKED** before bootstrap/SQL because
  owner-controlled `OH_IPM_*` attestation is unavailable.
- Installed database, transaction, concurrency, authenticated HTTP, and
  browser acceptance: **NOT EXECUTED**.
- No database-backed aggregation or migration replay was claimed.

After this review, IPM-037B added a source-level admission correction: linked
creation begins the existing transaction before plan validation, locks the
authoritative plan row with `FOR UPDATE`, revalidates the existing contract,
and commits or rolls back entry plus ledger work together. This does not
retroactively claim transaction/concurrency qualification; the qualification
items above remain blocked or unexecuted.

## IPM-038 readiness

### Reuse candidates

- `QueueBoardService` for date/machine queue presentation and existing plan
  filtering.
- `ProductionEntryPlanReportingService` as the pure exact-plan aggregation
  seam after its organization and completeness checks.
- Existing ProductionEntries report/export registry and audit timeline.
- Existing ProductionPlans `planned_qty`, `plan_date`, `runtime`, status,
  sequence, Product, and machine fields.
- Existing ProductionEntries ledger/audit workflow for persisted recorded
  quantities.

### Reliable dimensions now available

- plan and Product identity;
- plan date and existing queue machine/date filters;
- planned quantity and planned runtime;
- linked recorded total/good/rejected quantities;
- remaining target, overrun, yield when complete;
- entry count and supplied duration;
- actual machine identity as recorded evidence.

### Unsupported or requiring owner decisions

- organization-scoped queue/report reads;
- daily/weekly/monthly rollups beyond existing date filtering;
- shift-level target ownership and target semantics;
- machine compatibility, capacity, and cycle-time deviation;
- production-order/release dimensions;
- duplicate submission/idempotency;
- cancelled/deleted-entry treatment for achievement;
- staff, attendance, staffing, and operator performance;
- actual material consumption, inventory, procurement, and reservations;
- telemetry and quality-control linkage.

IPM-038 should reuse these sources and render unresolved dimensions explicitly
as unavailable or evidence-incomplete. It must not create a monitoring
subsystem or infer targets from theoretical material/capacity calculations.

## Outstanding owner decisions and blockers

1. Establish an organization-scoped read authority for ProductionPlans queue
   and monitoring surfaces.
2. Decide whether cancelled entries count toward target achievement and how
   deleted entries are represented.
3. Approve an idempotency or duplicate-submission evidence contract.
4. Define whether `runtime` is sufficient as planned duration or whether a
   target-specific duration authority is required.
5. Define release, staff, machine-compatibility, material, and inventory
   authorities before any IPM-038 metric claims.
6. Provide valid owner-controlled `OH_IPM_*` attestation before disposable
   qualification.

## Closeout recommendation

IPM-037 is **provisionally accepted as a bounded persistence and reporting
foundation**, with the five concrete defects above corrected and verified.
It is **not fully qualified for multi-organization production monitoring**.
IPM-038 planning may proceed only as a contract/readiness exercise using the
reusable sources listed above; implementation should wait for the unresolved
owner decisions and qualification evidence.

## Exact changed files

- `apps/Manufacturing/Services/QueueBoardService.php`
- `apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php`
- `apps/Manufacturing/modules/ProductionEntries/ProductionEntryHooks.php`
- `apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryPlanReferenceService.php`
- `apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryPlanReportingService.php`
- `apps/Manufacturing/modules/ProductionEntries/Tests/probe_ipm037_contract.php`
- `docs/architecture/ipm/ipm-037-production-entry-integration-2026-12-01.md`
- `docs/architecture/ipm/ipm-037a-execution-integrity-review-2026-12-01.md`
- `engineering/Manufacturing/ProductionEntries/decisions.md`
- `engineering/Manufacturing/ProductionEntries/work.md`
- `engineering/Manufacturing/work.md`
- `AGENTS.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`

## Final repository verification

- Implementation correction commit: `5855af1`
- Closeout record commit: `d7087c6`
- Final parity/documentation verification commit: recorded by the final
  `origin/ipm` parity check in the closeout response.
