# Manufacturing/QCEntries — Work

## Current Focus

IPM-040 exact QC-entry-to-ProductionEntry linkage and a bounded,
organization-admitted read-only traceability projection. Existing QC remains
the inspection and quality-decision authority; no new QC subsystem or
production-quality KPI is introduced.

## In Progress

- [x] Inventory QC plan/entry storage, workflow, audit, dashboards, reports,
  exports, widgets, and production references.
- [x] Assess organization isolation, exact ProductionEntry linkage, historical
  IPM identity, and metric semantics.
- [x] Record owner decisions and the bounded next implementation in
  `docs/architecture/ipm/ipm-039-qc-traceability-read-model-assessment-2026-12-02.md`.
- [x] Add nullable exact `qc_entries.production_entry_id` linkage without
  historical backfill.
- [x] Admit canonical linked create/update records through the persisted
  ProductionEntry → ProductionPlan organization and snapshot chain.
- [x] Add bounded organization-scoped traceability reads with explicit
  lifecycle and incomplete-snapshot states.
- [x] Add database-free IPM-040 source-contract coverage.

## Next

- [x] Complete mandatory independent second-pass review and correct the
  uninitialized create-link/plan-preservation defect.
- [x] Prepare the governed disposable migration/transaction/concurrency/
  authenticated-path qualification entry point; execution remains blocked until
  valid owner-controlled `OH_IPM_*` attestation.

## Blocked

- Installed/disposable transaction, migration, concurrency, and authenticated
  creation-path qualification remains blocked by missing owner-controlled
  `OH_IPM_*` attestation.
- Defect, measurement/specification, lot/batch, disposition, corrective-action,
  and quality-metric semantics are absent or owner-unapproved.

## Completed

- 2026-12-15 — OH-MFG-QC-EXACT-RECORDING-01: exact-linked creation defect
  corrected (immutable-link assert now guards existing records only),
  add-form context integrity (pure resolver, fail-closed invalid context,
  admitted-chain derivation), exact quantity validation without pass
  fabrication on create/update, contextual writer exclusion of linked rows,
  canonical QC GET routes. Probe IPM-040 **53/53** incl. decision-path
  coverage. See decisions.md.
- IPM-040 source implementation and second-pass review completed; governed
  qualification remains pending.

## Evidence

- `docs/architecture/ipm/ipm-039-qc-traceability-read-model-assessment-2026-12-02.md`
- `apps/Manufacturing/modules/QCEntries/migrations/003_ipm040_execution_linkage.sql`
- `apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php`
- `apps/Manufacturing/modules/QCEntries/Tests/probe_ipm040_contract.php`
- `docs/architecture/ipm/ipm-040-qc-traceability-foundation-closeout-2026-12-03.md`
- QC storage: `QCPlans/migrations/001_qc_plans.sql`,
  `QCEntries/migrations/001_qc_entries.sql`,
  `QCEntries/migrations/002_workflow_governance.sql`
- QC authorization/routes: `QCEntries/routes.php`, `QCPlans/routes.php`,
  `QCEntries/Services/QcLeaderDashboardService.php`
- IPM baseline: `docs/architecture/ipm/ipm-038a-production-monitoring-integrity-review-2026-12-02.md`
