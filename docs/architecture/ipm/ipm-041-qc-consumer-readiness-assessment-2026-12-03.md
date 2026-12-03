# IPM-041 QC Consumer Readiness Assessment

**Date:** 2026-12-03
**Branch:** `ipm`
**Baseline:** `e6d128b1a79572736750a1d77af25d3c7dd0c688`
**Verdict:** **PARTIAL — read-model consumption is technically bounded; user-facing integration is blocked**

## 1. Assessment scope

This assessment evaluates whether existing Manufacturing workflows can safely
consume the IPM-040 QC traceability read model. It does not implement a
consumer, add a route, or change any user-facing surface.

The supported consumer seam is
`Plugins\QCEntries\Services\QcTraceabilityService`. It is exact-link,
organization-scoped, read-only, and descriptive.

## 2. Source findings

- ProductionEntries is the strongest first consumer because it owns recorded
  execution and already has list/detail/report composition seams.
- QC remains the inspection and quality-decision owner.
- ProductionPlans remains the planning owner.
- InjectionMolding remains mold/revision authority.
- The read model does not infer linkage from Product, date, quantity, plan
  similarity, or historical mold data.
- `approved`/`not_final`, checked/pass/fail quantities, and production
  quantities remain descriptive. No yield, defect, scrap, disposition,
  production-quality, release, or production-control metric is authorized.
- `ProcessingOperationService::updateQcProgress()` and
  `DemandWorkExecutionGeneratorService::syncQc()` write legacy QC rows without
  an exact ProductionEntry identity. Current evidence does not establish that
  either writer is an IPM-linked workflow bypass. They remain compatibility
  paths and must not be changed speculatively.

## 3. Readiness classification

### Technically ready with conditions

The source foundation can support a future read-only ProductionEntries
consumer. The consumer must call `QcTraceabilityService` with authenticated
organization context and render explicit empty, incomplete, and
legacy-unattributed states without inventing relationships or metrics.

### Implementation blocked

IPM-040 approval explicitly deferred IPM-041 behavior. No user-facing
ProductionEntries quality evidence, drill-down, plan integration, historical
mold/revision integration, report, export, dashboard, widget, permission, or
route change is authorized by the existing decision record.

## 4. Minimum authorization required

Before implementation, the owner must approve:

1. the ProductionEntries surface(s): index, detail, report, or another
   existing surface;
2. the exact read-only fields to display, including lifecycle and incomplete
   states;
3. whether a QC-entry drill-down is allowed and which existing QC route may be
   used;
4. organization and permission admission, including behavior for unavailable
   or changed organization context;
5. treatment of multiple QC rows for one ProductionEntry and ordering;
6. explicit prohibition of derived quality metrics, disposition, scrap, and
   release semantics;
7. whether plan and historical mold/revision evidence remain excluded from the
   first consumer.

No new permission, route, report, export, or dashboard should be introduced
merely to consume this read model.

## 5. Qualification preparation

A separate guarded disposable entry point and source-only contract probe were
prepared for IPM-040 qualification. The entry point:

- uses `DisposableDbTestEntryPointGuard` with `OH_IPM_*` evidence;
- applies organization, Product, ProductionPlans, ProductionEntries, and
  QCEntries migrations through the existing migration authority;
- exercises exact linked admission, organization isolation, immutable identity,
  rollback, legacy NULL compatibility, lifecycle, historical attribution, and
  quantity disclosure;
- is registered in the existing isolated source-root manifest and regression
  runner;
- has not been executed.

Source-only verification passed **11/11** for the qualification contract and
the existing IPM-040 source contract remains **25/25**. The IPM-040
qualification entry point itself was not executed. A mistaken invocation of
the aggregate business-integrity runner did execute existing unrelated
disposable suites; those resources were cleaned up and the installed service
was preserved. That invocation did not dispatch IPM-040. It reported the
existing Procurement fixture-table and SBAIO repository-identity failures.
No browser, HTTP, deployment, activation, or authenticated IPM-040 acceptance
was run.

The exact focused invocation, to be used only after authorization, is:

```text
OH_TEST_ONLY=ipm040-qc-traceability bash scripts/testing/run_business_integrity_regression.sh
```

The existing runner supplies the `OH_IPM_*` evidence from its runner-owned
isolated source root and disposable process: `OH_IPM_REPO`,
`OH_IPM_APP_ROOT`, `OH_IPM_DB_RESOURCE_ROOT`, `OH_IPM_DB_PID`,
`OH_IPM_DB_SOCKET`, `OH_IPM_DB_DATADIR`, `OH_IPM_DB_PORT`, `OH_IPM_DB_NAME`,
and `OH_IPM_DB_USER`. The entry-point guard checks these before application
autoload/bootstrap and before qualification SQL. The runner's provisioning
phase occurs before the probe guard and is not itself a qualification result.
With no selector, the runner intentionally dispatches its default unrelated
disposable suite set; that operator invocation caused the earlier mistaken
execution.

The owner-approved IPM-042 consumer now uses the existing ProductionEntries
detail surface only. It requires the persisted organization membership context
and the existing `qc_entries.leader.view` QC authorization before reading the
exact-link projection. It presents individual rows in the existing
`production_date DESC, qc_entry_id DESC` order with the existing 200-row bound,
and reports non-disclosing unavailable, incomplete, and missing-quantity states.
It does not add QC navigation, metrics, mutation, route, permission, report,
export, dashboard, widget, or ProductionPlans behavior.

## 6. Continuity and next step

The owner decision package was approved for the bounded IPM-042 consumer, which
was implemented on the existing ProductionEntries detail surface and verified
by its **57/57** database-free contract probe. No additional IPM-041 consumer
assessment or QC enhancement is required.

After valid owner-controlled `OH_IPM_*` attestation, run only the separately
dispatched governed IPM-040 qualification. The next proposed functional
direction is IPM-043 Production Control Readiness Boundary, not another QC
surface.
