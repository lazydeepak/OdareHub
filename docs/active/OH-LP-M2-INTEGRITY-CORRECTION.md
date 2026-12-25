# OH-LP-M2-INTEGRITY-CORRECTION — Qualification Evidence

Recorded 2026-12-25. Authorization: `OWNER-DEC-20261225T124536Z-01` (governed
disposable only). Criteria are the three brief-sourced measures recorded in
`docs/progress.yaml` for this job (no inferred additions).

## Measures executed

1. Pure: `php apps/Manufacturing/modules/ProductionPlans/Tests/probe_ipm036_revision_integration.php`
   → **25 passed, 0 failed, exit 0** (pinned identity/snapshots exact).
2. Governed DB: `OH_TEST_ONLY=leader-plan-intake bash scripts/testing/run_business_integrity_regression.sh`
   → **exit 0, SUITE PASS, 188 passed / 0 failed**, authorizer 24 PASS,
   cleanup=true, installed service preserved. Comparison section
   (`ProductionPlanningComparisonService::forUser`) measured:

| Recorded criterion / attention | Expected | Actual (probe) | Verdict |
|---|---|---|---|
| Stock snapshot conflict disclosed | `conflicted` state, not a guessed number | PASS — conflicted product reported conflicted | PASS |
| Closed-only stock evidence labelled | `only_closed_order_evidence` | PASS | PASS |
| Per-order shortage + open demand | shortage 10.00; open demand 23.50 | PASS exact | PASS |
| Demand buckets (overdue / in-window) | 10.00 / 8.50 | PASS exact | PASS |
| NULL vs zero vs none distinguished | qc lane value null + state `none`; zero lanes numeric | PASS | PASS |
| Uncalculated coverage disclosed | `coverage_never_calculated` | PASS | PASS |
| Part demand lanes (production/assembly) | 15.00 / 10.00 | PASS exact | PASS |
| Urgency from buckets | `overdue` | PASS | PASS |
| Org + assignment scope (criterion 2) | foreign records undisclosed despite assignment; foreign machine/Product denied | PASS (productB absent; parity denials; no partial plan) | PASS |
| Bounded retrieval + completeness disclosure (criterion 3) | incomplete scans disclosed (`complete=false`); counts unchanged | PASS — bounded scan/comparison disclose incomplete | PASS |
| Machine organization parity | foreign machine denied | PASS | PASS |
| Pinned identity/snapshots exact (criterion 1, pure) | exact | 25/25 PASS | PASS |

No production defect reproduced; no production code changed. LP-P0 technical
acceptance recorded separately (`accepted` by Planner, published `2cf17fad`);
this job's acceptance remains pending Planner review.

## Publication + disposition (2026-12-25)

4159dafa published fast-forward (2cf17fad..4159dafa, remote readback verified).
Independent mapping: direct M2 evidence = comparison section (32 assertions,
lines 693+ of probe) + pure IPM-036 subset (25). No-mutation is measured, not
assumed: before/after COUNTs on daily_orders/production_plans/production_entries
asserted equal ("comparison performs no business-record mutations").
Recorded as verified qualification evidence; technical acceptance state
unchanged this round (Planner review), Owner pending.

## Technical acceptance (Planner, 2026-12-25)

Planner decision: `OH-LP-M2-INTEGRITY-CORRECTION` technically accepted on
independently reviewed evidence (pure 25/25; 32 direct comparison assertions;
supporting admission tests; governed disposable safeguards). Register:
technical `accepted` by `Planner`; Owner acceptance `pending`; not fully accepted.
