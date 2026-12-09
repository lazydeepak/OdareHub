# Manufacturing/QCEntries

## Purpose

Describe the responsibility of this workspace and the system area it governs.

**Workspace key:** `Manufacturing/QCEntries`

## Target State

QC remains the inspection-planning and quality-decision owner. Future IPM
traceability consumes exact, admitted QC evidence and preserves incomplete or
legacy-unattributed states; it does not become a production, scrap, material,
mold, or corrective-action master.

## Responsibilities

- QC inspection entries, quantities, statuses, approval workflow, audit events,
  failed-quantity ledger synchronization, leader queues, reports, and exports.
- QC plan relationships and existing QC workboard/widget contributions.

## Boundaries

- This workspace does not own recorded ProductionEntry quantities, ProductionPlan
  lifecycle, mold/revision identity, inventory disposition, scrap classification,
  defect/specification masters, or corrective-action policy.
- ProductionEntries, ProductionPlans, InjectionMolding, MaterialManagement, and
  any future quality/nonconformance owner remain adjacent authorities.

## Canonical Source Areas

- `apps/Manufacturing/modules/QCEntries/`
- `apps/Manufacturing/modules/QCPlans/`
- Existing QC routes, `QCEntryService`, `QcLeaderDashboardService`, workflow and
  audit hooks, report registry, and widget registries.

## Dependencies

- Manufacturing app access and existing workflow permissions.
- Products, DailyOrders, ProductionPlans, ProductionEntries, Workflow, Audit,
  Handoff, and the existing Platform user-context contract.

## Related Workspaces

- `Manufacturing/ProductionEntries`
- `Manufacturing/ProductionPlans`
- `Manufacturing/InjectionMolding`
- `Manufacturing/DispatchEntries`

## Non-goals

- IPM-039 traceability requires owner decisions for organization admission, exact
  execution linkage, quality metric semantics, correction history, and export
  authority.
- No schema, route, permission, workflow, quality metric, scrap, defect,
  corrective-action, or database implementation is approved by this record.
