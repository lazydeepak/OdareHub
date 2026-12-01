# Manufacturing/QCPlans — Work

## Current Focus

Support the IPM-039 assessment as the planning-side owner of QC plan records
and optional production references; no new traceability behavior is active.

## In Progress

- [x] Confirmed `qc_plans.production_entry_id` is an optional planning
  reference, not proof of organization-scoped historical IPM identity.
- [x] Preserved QCPlans as planning owner; no implementation added.

## Next

- [ ] Resolve QC organization admission, exact-link, lifecycle, and export
  decisions before any read-model implementation.

## Blocked

- QC plan rows have no demonstrated organization identity and existing plan
  reports/exports are not proven organization-scoped.
- IPM-039 owner decisions and `OH_IPM_*` qualification attestation remain
  outstanding.

## Completed

- IPM-039 planning-side traceability assessment evidence recorded.

## Evidence

- `docs/architecture/ipm/ipm-039-qc-traceability-read-model-assessment-2026-12-02.md`
- `migrations/001_qc_plans.sql`
- `routes.php`, `Views/report.php`, `Views/export.php`
