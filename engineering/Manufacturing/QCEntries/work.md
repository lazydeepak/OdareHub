# Manufacturing/QCEntries — Work

## Current Focus

IPM-039 repository-backed assessment of QC traceability and a bounded,
read-only projection path. Existing QC remains the inspection and quality
decision authority; no runtime implementation is active.

## In Progress

- [x] Inventory QC plan/entry storage, workflow, audit, dashboards, reports,
  exports, widgets, and production references.
- [x] Assess organization isolation, exact ProductionEntry linkage, historical
  IPM identity, and metric semantics.
- [x] Record owner decisions and the bounded next implementation in
  `docs/architecture/ipm/ipm-039-qc-traceability-read-model-assessment-2026-12-02.md`.

## Next

- [ ] Obtain owner decisions QC-ORG-01 through QC-EXPORT-09.
- [ ] If approved, implement only the existing-owner, read-only,
  organization-admitted traceability projection with explicit incomplete states.

## Blocked

- Exact QC-entry-to-ProductionEntry traceability is not demonstrated:
  `qc_plans.production_entry_id` exists, but `qc_entries` does not persist that
  exact identity and the leader pending query joins by Product/date.
- QC rows and reports have no demonstrated organization predicate or
  record-level IPM visibility contract.
- Defect, measurement/specification, lot/batch, disposition, corrective-action,
  and quality-metric semantics are absent or owner-unapproved.
- Disposable qualification remains blocked by missing owner-controlled
  `OH_IPM_*` attestation.

## Completed

- IPM-039 assessment completed for owner review; no implementation authorized.

## Evidence

- `docs/architecture/ipm/ipm-039-qc-traceability-read-model-assessment-2026-12-02.md`
- QC storage: `QCPlans/migrations/001_qc_plans.sql`,
  `QCEntries/migrations/001_qc_entries.sql`,
  `QCEntries/migrations/002_workflow_governance.sql`
- QC authorization/routes: `QCEntries/routes.php`, `QCPlans/routes.php`,
  `QCEntries/Services/QcLeaderDashboardService.php`
- IPM baseline: `docs/architecture/ipm/ipm-038a-production-monitoring-integrity-review-2026-12-02.md`
