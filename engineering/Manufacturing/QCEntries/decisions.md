# Manufacturing/QCEntries — Decisions

## Decision Log

### 2026-12-02 — IPM-039 QC traceability assessment
**Status:** Proposed

**Context**

Existing QC plans and entries contain inspection quantities, workflow state,
Product references, and optional planning references, but the repository does
not demonstrate organization-scoped QC visibility or exact QC-entry-to-
ProductionEntry traceability. Product/date and plan aggregates cannot support
IPM quality metrics without attribution or semantic inference.

**Decision**

Keep QCPlans/QCEntries as the inspection planning and quality-decision owners.
Do not infer organization, lot/batch, mold/revision, defect, measurement,
disposition, scrap, corrective-action, yield, or quality-rate semantics. The
next eligible work is an owner-approved, read-only, organization-admitted
traceability projection that reuses existing QC workflow/audit authorities and
preserves legacy-unattributed and incomplete states.

**Consequences**

No schema, route, permission, workflow, report/export, dashboard, or database
implementation is approved by this assessment. QC-ORG-01 through QC-EXPORT-09
must be resolved before implementation or qualification. ProductionEntries
remains the recorded-execution authority and QC failure quantities remain
distinct from production rejection or scrap.

**Evidence**

`docs/architecture/ipm/ipm-039-qc-traceability-read-model-assessment-2026-12-02.md`;
`QCEntries/migrations/001_qc_entries.sql`;
`QCPlans/migrations/001_qc_plans.sql`;
`QCEntries/Services/QcLeaderDashboardService.php`.

### YYYY-MM-DD — Decision title
**Status:** Proposed / Accepted / Superseded

**Context**
Why the decision was needed.

**Decision**
What was decided.

**Consequences**
What this enables, constrains, or requires next.

**Evidence**
Relevant validation, source references, or implementation links.
