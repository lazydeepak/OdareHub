# IPM-043 Production Control Readiness Boundary Closeout

**Date:** 2026-12-04
**Branch:** `ipm`
**Verdict:** **PARTIAL — bounded read-only readiness packet implemented; release authority remains unresolved**

## 1. Scope

IPM-043 adds a ProductionPlans-owned, organization-admitted readiness
projection to the existing ProductionPlans detail surface. The packet keeps
planning evidence, historical engineering evidence, recorded Posted execution,
resource uncertainty, and production-release authority as separate concepts.

ProductionPlans remains planning authority. ProductionEntries remains
recorded-execution authority. InjectionMolding remains mold and released
revision authority. No readiness score or production-release state is inferred.

## 2. Delivered

- Added `ProductionPlanReadinessProjectionService` under the ProductionPlans
  module.
- Admitted organization-scoped plans through the existing
  `ProductOrganizationScope` and membership context, with exact persisted
  Product/organization predicates and existing ProductionPlan record policy.
- Reused `ProductionEntryMonitoringService` for an exact organization/plan
  execution read and `ProductionEntryPlanReportingService::summarizePosted()`
  for Posted-only quantity semantics.
- Reused `MoldRevisionReadService` for organization-scoped current identity
  observation without replacing immutable historical snapshots.
- Displayed pinned identity, target quantity, snapshot completeness and
  consistency, Posted execution evidence, and remaining target evidence.
- Displayed explicit unresolved/unavailable states for machine compatibility,
  machine availability, material requirements, inventory authority, and
  staffing authority.
- Displayed production release as `not_authorized`; no release action or
  execution-admission path was added.
- Added owner-local ProductionPlans CSS and EN/JA/NE labels.
- Added database-free IPM-043 contract coverage.

## 3. Integrity boundaries

### Organization and record admission

The controller resolves the persisted plan organization through the existing
Product-owned organization scope and authenticated membership resolver before
building the packet. Cross-organization or unauthorized evidence is rendered
as unavailable. No request-supplied organization value is accepted as proof.

### Historical engineering

Pinned identity and `ipm-036-v1` snapshots are reported only when the complete
snapshot set exists and the embedded identity matches the persisted plan.
Current revision reads are diagnostic evidence only; unavailable or mismatched
current identity does not rewrite historical attribution.

### Recorded execution

Only entries with the exact plan identity and `Posted` status contribute to
achievement. Missing Posted quantities remain unavailable and are never
converted to zero. Draft, open, cancelled, unlinked, and other-plan entries do
not contribute.

### Resource and release boundary

The packet does not consult unsupported machine availability, inventory,
reservation, procurement, or staffing authorities. Theoretical material
requirements remain historical engineering evidence, not inventory evidence.
`InProgress`, planning references, pinned revisions, and generic workflow
approval remain insufficient for production release.

## 4. Second-pass review

The independent second pass verified:

- the active runtime view is `apps/Manufacturing/Views/production_plans/edit.php`;
- no new route, POST handler, permission, schema, migration, release state,
  allocation, reservation, or execution-admission behavior was added;
- all dynamic readiness values are escaped;
- EN/JA/NE readiness labels and release boundary text are present;
- the projection contains no INSERT, UPDATE, DELETE, DDL, transaction, or
  filesystem mutation path;
- the exact-plan monitoring read is organization-scoped and bounded;
- the pure projection preserves incomplete Posted quantities and decimal target
  precision.

## 5. Fresh verification

- IPM-043 database-free projection probe: **27/27**
- PHP lint: **PASS** for all changed PHP files
- `git diff --check`: **PASS**
- Architecture gates: **PASS**
- Deletion-family gates: **PASS (28/28)**
- Read-only deployment readiness: **PASS**
- Database qualification: **NOT RUN / BLOCKED** before bootstrap and SQL because
  valid owner-controlled `OH_IPM_*` attestation is unavailable
- Authenticated HTTP/browser acceptance: **NOT RUN / environment-bound**

## 6. Deferred scope

No production-release lifecycle, release permission, release mutation,
machine allocation or availability authority, inventory read authority,
reservation, procurement, staffing assignment, scheduling, cancellation/
correction policy, schema change, historical backfill, report, export,
dashboard, operator/display contribution, Core/Auth/ACL change, deployment,
activation, or IPM-044 work was added.

## 7. Required next decisions

Before any release implementation, the owner must decide the distinct release
state and permission, blocker semantics, machine shared-catalog/availability
authority, MaterialManagement inventory authority, staffing prerequisite, and
execution admission contract. This closeout claims no production qualification
or release readiness.
