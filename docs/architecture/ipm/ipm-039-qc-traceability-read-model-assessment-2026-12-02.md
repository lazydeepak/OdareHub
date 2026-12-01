# IPM-039 — Quality Control Traceability Read-Model Assessment

**Date:** 2026-12-02
**Branch:** `ipm`
**Baseline reviewed:** `11697a6` / current `origin/ipm`
**Verdict:** **PARTIAL — reuse is identifiable; production-quality metrics are not yet evidenced**

## 1. Scope and safety boundary

This is a repository-backed assessment only. It changes no runtime code, schema,
migration, route, permission, UI, database, deployment, activation, Core file,
or historical migration. It does not begin IPM-040.

The ownership boundary remains:

- ProductionEntries owns recorded production execution and IPM-linked submission
  identity.
- ProductionPlans owns planning/lifecycle.
- InjectionMolding owns historical mold/revision identity and engineering
  snapshots.
- QCPlans/QCEntries own inspection planning and quality decisions.
- A future cross-domain read model may project evidence, but may not become a
  second production, QC, mold, defect, disposition, or corrective-action master.

## 2. Evidence reviewed

Reviewed QCPlans/QCEntries migrations, entity definition, services, controllers,
routes, leader dashboard, reports, exports, widgets, workflow/audit/handoff
hooks, ACL references, ProductionEntries IPM-036/037/038/038A seams, and
InjectionMolding revision read seams. No database, SQL, authenticated HTTP,
browser, or disposable qualification was run.

## 3. Current traceability shape

| Relationship | Evidence | Assessment |
|---|---|---|
| QC plan → production execution | Nullable `qc_plans.production_entry_id` | A planning reference exists, but organization and historical IPM identity are not carried by the QC plan row. |
| QC entry → QC plan | `qc_entries.qc_plan_id` | Supported as a QC-owned relationship. |
| QC entry → production plan | `qc_entries.production_plan_id` | A nullable planning reference, not proof of one exact execution. |
| QC entry → production entry | No persisted `qc_entries.production_entry_id`; the add form only carries a transient request value | Exact execution traceability is not demonstrated. |
| QC entry → Product | `qc_entries.product_id` | Product identity exists, but Product/date aggregation is not execution identity. |
| QC entry → mold/revision | No QC-owned identity or snapshot | Historical IPM attribution is not demonstrated. |
| QC entry → audit/workflow | Workflow columns, audit events, approval actions, and handoff synchronization | Lifecycle evidence exists, but does not establish organization or execution scope. |
| QC failed quantity → ledger | Failed quantity synchronizes to `stock_ledger_entries` | Ledger synchronization is not evidence of scrap, disposition, or classification. |

The concrete integrity gap is that QCPlans can reference a ProductionEntry while
QCEntries do not persist that exact identity. The leader dashboard's pending-QC
query joins QC totals to production entries by Product and production date,
which can combine different executions. Plan queues aggregate by QC plan.
Neither is sufficient IPM-linked execution traceability.

## 4. Ownership and authorization

QCEntries is the process-execution module and QCPlans is the planning module.
Their services and workflow hooks are the correct reuse points for inspection
records and decisions. No evidence supports moving QC authority into
ProductionEntries, InjectionMolding, Platform, or a new IPM master.

QC routes require Manufacturing app access. Workflow actions additionally use
`workflow.qc_entry.*` permissions. `QcLeaderDashboardService` resolves the
existing user context and applies Product/task scope, but its SQL does not apply
an organization predicate. QC list, report, export, and plan surfaces likewise
do not demonstrate organization-scoped record admission.

Therefore existing permissions prove route/workflow authority, not
organization-owned IPM monitoring authority. Cross-organization and
NULL-owned legacy behavior remain unresolved. No QC metric may be exposed as
organization-scoped IPM quality data until authoritative organization admission
and record visibility are approved and proven.

## 5. Metric semantics

The repository stores checked/pass/fail quantities, status, approval status, QC
type, remarks, timestamps, and plan/product references. Existing reports
calculate recent counts, sums, pass/fail percentages, status counts, and type
counts. These are descriptive QC-entry values only, not qualified
organization-scoped IPM metrics.

A future read-only projection could expose exact QC identity, admitted
ProductionEntry identity, QC lifecycle/audit evidence, recorded quantities, and
explicit incomplete/unavailable states. It must not infer:

- first-pass yield, defect rate, process capability, or sampling quality;
- defect classes, measurements, specifications, or tolerance comparisons;
- lot/batch/serial traceability;
- rework, quarantine, release, corrective-action, or scrap identity;
- causal linkage between QC failure and ProductionEntry rejection;
- quality trends from Product/date joins or partial samples.

Failed QC quantity remains distinct from production rejection and scrap.
`stock_ledger_entries` synchronization does not change that classification.
No metric may be fabricated by subtracting QC and production quantities,
joining by date, or treating approval as inspection finality.

## 6. Reports, exports, and host contributions

QCEntries and QCPlans have report/export entry points and widget registries.
They are protected by Manufacturing app access and active report registry
checks, but their report queries do not prove organization scoping. Existing
widget data also uses Product/task scope and plan/date aggregation. No new
dashboard, chart, host contribution, or export projection is approved.

## 7. Qualification readiness

A future qualification matrix must cover organization admission, cross-
organization denial, NULL-owned legacy behavior, exact linkage and identity
parity, Posted versus QC approval semantics, incomplete quantities without false
zeroes, audit/correction visibility, report/export projection parity, no
retroactive attribution, and complete disposable cleanup.

Qualification remains blocked by missing owner-controlled `OH_IPM_*`
attestation, consistent with IPM-038A. No qualification result is claimed.

## 8. Required owner decisions

The following are blocking decisions:

- **QC-ORG-01:** authoritative organization source for QC plans and entries;
- **QC-VIS-02:** organization and Product/scope record visibility;
- **QC-LINK-03:** whether future QC entries persist exact ProductionEntry identity
  and how historical unlinked rows remain classified;
- **QC-STATE-04:** Posted/approved/reopened/cancelled/correction semantics;
- **QC-METRIC-05:** permitted quantities, denominators, and sample rules;
- **QC-DEFECT-06:** defect classification, measurement, and specification owner;
- **QC-DISP-07:** rework, quarantine, scrap, and release disposition authority;
- **QC-AUDIT-08:** correction, supersession, and audit linkage requirements;
- **QC-EXPORT-09:** report/export audience and organization-scoped authority.

Until approved, fail closed to descriptive QC records and do not present an IPM
quality KPI.

## 9. Recommended next bounded implementation

After QC-ORG-01 through QC-EXPORT-09 are resolved, the next eligible
implementation is a read-only QC traceability admission and projection seam
within the existing QC owners. It should:

1. reuse existing QC workflow, audit, and service authorities;
2. admit only explicitly organization-owned, exactly linked records;
3. preserve unlinked legacy rows as legacy-unattributed/unavailable, with no
   historical IPM backfill;
4. expose exact QC quantities and lifecycle evidence without deriving scrap,
   yield, defect, or corrective-action metrics;
5. return incomplete/unavailable states rather than zeroes; and
6. remain read-only until the projection is qualified.

This is the bounded continuation of IPM-039, not authorization for schema,
route, permission, workflow, UI, export, or database changes.

## 10. Conclusion

**IPM-039 is PARTIAL and ready for owner review, not implementation.** Existing
QC capabilities are reusable inspection/decision authorities, but exact
execution traceability, organization isolation, historical IPM attribution, and
production-quality metric semantics are not demonstrated. Owner decisions must
precede a narrowly scoped, read-only, organization-admitted projection.
