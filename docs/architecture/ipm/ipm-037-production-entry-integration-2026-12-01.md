# IPM-037 ProductionEntries Planning-Reference Integration

**Date:** 2026-12-01  
**Status:** Implemented bounded slice; independent second-pass review pending

## Ownership decision

ProductionPlans remains the owner of planned records and its existing
workflow. ProductionEntries remains the owner of execution records, quantity
calculation, ledger synchronization, audit history, and correction policy.
IPM-037 does not create a production-order subsystem.

The existing `Planned` → `InProgress` transition is not treated as a release
event. An eligible IPM plan is referenced by an entry using the explicit
`planning_reference` state.

## Persisted boundary

Migration
`apps/Manufacturing/modules/ProductionEntries/migrations/002_ipm037_plan_references_and_actuals.sql`
adds nullable fields only:

- organization and plan identity;
- planned machine and quantity snapshots;
- mold/revision identity and IPM contract marker;
- exact engineering, assumption, and calculation JSON snapshots;
- optional execution timestamps, durations, setup/changeover/downtime,
  recorded cycles, rejection reason, and exception notes.

Existing rows are not backfilled or attributed to plans. The existing
ProductionEntries workflow, ledger source, audit events, deletion policy, and
compatibility routes remain the authority.

## Admission and integrity

`ProductionEntryPlanReferenceService` admits a reference only when:

1. the authenticated organization context is valid;
2. the plan belongs to that organization;
3. Product identity matches exactly;
4. the plan is IPM-pinned with the `ipm-036-v1` contract and complete
   snapshots;
5. the plan is `InProgress`; and
6. planned quantity and identities are valid.

Reference identity and snapshots are not accepted from the browser. They are
resolved from the authorized ProductionPlans row and persisted on create.
IPM-linked updates preserve those fields and reject Product changes. Quantity
validation uses exact two-decimal string arithmetic for the IPM path and
retains the existing legacy path for unlinked entries.

## Planned versus recorded projection

`ProductionEntryPlanReportingService` reports only stored entry values:

- planned quantity;
- recorded produced, good, and rejected quantities;
- remaining target and overrun;
- number of linked entries;
- recorded duration where supplied;
- actual yield based on recorded quantities.

Entries are grouped by their exact `production_plan_id`. Legacy entries and
entries linked to another plan are excluded. The projection explicitly emits
unresolved states for staff binding, material/inventory authority, and
production release.

The existing ProductionPlans queue uses the same rule: IPM plans aggregate
only entries linked to that plan, while non-IPM plans preserve the prior
machine/Product/date aggregation of legacy entries. Eligible `InProgress`
IPM plans link to the existing ProductionEntries form; no new route or
workflow is introduced.

## Explicit non-goals

This slice does not add or infer:

- production-order release or approval;
- scheduling, allocation, staffing, attendance, or operator identity;
- telemetry, cycle-machine reconciliation, or quality workflows;
- actual material consumption, inventory, reservation, or procurement;
- machine availability, safety certification, or operational readiness;
- historical plan/entry backfill or database-backed qualification.

## Validation

- IPM-037 database-free contract probe: **46/46** after the IPM-037A
  execution-integrity corrections
- IPM-034 material/BOM probe: **44/44**
- IPM-035 capacity/resource probe: **111/111**
- IPM-036 integration probe: **25/25**
- IPM-036A second-pass probe: **39/39**
- PHP lint and `git diff --check`: PASS
- Architecture gates: PASS

Governed disposable qualification and installed-database verification remain
blocked by unavailable owner-controlled `OH_IPM_*` attestation. No database,
production, deployment, activation, Core, or historical migration operation
was performed.
