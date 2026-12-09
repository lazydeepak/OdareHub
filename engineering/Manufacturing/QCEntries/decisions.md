# Manufacturing/QCEntries — Decisions

## Decision Log

### 2026-12-03 — IPM-040 exact QC execution linkage and traceability foundation
**Status:** Accepted and implemented; qualification pending

**Context**

The owner-approved QC-LINK-03, QC-ORG-01, QC-VIS-02, QC-STATE-04,
QC-HIST-01, QC-LEGACY-01, QC-METRIC-05, QC-AUDIT-08, and QC-EXPORT-09
decisions authorize exact execution identity, organization admission from the
linked production chain, immutable historical mold/revision attribution,
explicit legacy/incomplete states, descriptive checked/pass/fail quantities,
existing audit/workflow reuse, and no new report/export surface.

**Decision**

Add nullable `qc_entries.production_entry_id` with no historical backfill.
Canonical QC create/update admission may persist an exact ProductionEntry only
when Product, plan, organization, and immutable IPM snapshots match through
the persisted ProductionEntry → ProductionPlan chain. Legacy and unlinked
records remain unattributed. The read-only projection is organization-scoped
by the exact linked execution, exposes QC lifecycle and descriptive quantities,
and labels incomplete historical snapshot chains without deriving yield,
defect, scrap, disposition, or production-quality metrics.

**Consequences**

QCPlans/QCEntries remain inspection and quality-decision owners; ProductionEntries
and ProductionPlans remain execution/planning authorities. Existing direct
legacy QC writers remain unlinked. No route, report, export, dashboard, widget,
permission, Core, or IPM-041 work is introduced. Disposable migration,
transaction, concurrency, and authenticated-path qualification remains blocked
until valid owner-controlled `OH_IPM_*` attestation.

**Evidence**

`docs/architecture/ipm/ipm-039-qc-traceability-read-model-assessment-2026-12-02.md`;
`apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php`;
`apps/Manufacturing/modules/QCEntries/Tests/probe_ipm040_contract.php`.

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
