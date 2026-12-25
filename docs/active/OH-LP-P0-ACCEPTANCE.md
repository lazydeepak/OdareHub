# OH-LP-P0-ACCEPTANCE — Route-Adapter Qualification Evidence

Recorded 2026-12-25. Job `OH-LP-P0-ACCEPTANCE` (claimed, milestone
OH-LEADER-PLANNING-WORKSPACES). Boundaries from Drive CURRENT (line 602):
(1) raw malformed mold/revision input must reach the service presence check
(arrays/whitespace must not collapse to null and fall back to ordinary-plan
creation); (2) operatorFocus organization IDs must derive from validated
membership, independent of assignment-filtered Products. Authorization:
`OWNER-DEC-20261225T124536Z-01` (disposable only, safeguards mandatory).

## Measured (governed disposable, 2026-12-25)

Command: `OH_TEST_ONLY=leader-plan-intake bash scripts/testing/run_business_integrity_regression.sh`
Exit 0 — **SUITE PASS, probe 188 passed / 0 failed**, authorizer 24 checks PASS,
cleanup=true, installed service preserved.

| Criterion | Expected | Actual | Verdict |
|---|---|---|---|
| Non-scalar mold/revision rejected, no partial plan | revision_incomplete | PASS (probe) | PASS |
| Whitespace mold/revision rejected, no partial plan | revision_incomplete | PASS (probe) | PASS |
| Missing/zero/malformed identifiers rejected | revision_incomplete | PASS (probe) | PASS |
| Foreign-org machine/Product denied, no partial plan | denied | PASS (probe, exact org parity) | PASS |
| NULL-owned/foreign interventions excluded | excluded | PASS (probe) | PASS |
| operatorFocus membership-independent admission | validated membership governs selector/queue | PASS (probe operatorFocus assertions) | PASS |
| Shell route closure forwards raw presence (apps/Shell/routes.php ~922-953) | presence on raw values; malformed throws before ordinary creation; raw forwarded to service | Source-verified: `$moldGiven/$revisionGiven` computed on raw `$_POST`, `normalizeOperatorId` null → throws `revision_incomplete`, raw values forwarded. HTTP closure not executed by probe | **UNMEASURED (behavioral)** |

## Gap and smallest extension (proposed)

Execute the Shell POST route closure in a governed harness (kernel-level:
dispatch POST /u/production/plan/create with array/whitespace mold fields
under an authenticated session, assert revision_incomplete flash + zero
plan rows) or authenticated-browser evidence. Service-level contract is
proven; only the HTTP adapter hop is unmeasured. No production defect found.

## Lifecycle

Job remains `claimed`/`legacy_unmeasured`; technical/Owner acceptance pending
Planner review. LP-M2 next, subject to queue order.

## HTTP boundary measured (2026-12-25, governed disposable)

New probe `scripts/testing/probe_lp_p0_route_adapter_database.php` (selector
`lp-p0-route-adapter`) dispatches the real Shell route closure
`POST /u/production/plan/create` in independent worker processes
(authenticated session, CSRF token, governed disposable DB; Platform
bootstrap + entity registration as in production). Command exit 0:
**SUITE PASS, 10 passed / 0 failed**, cleanup=true, installed preserved.
- Array mold_id, array mold_revision_id, whitespace mold_id, malformed
  mold_id: each rejected at the route with flash
  `operator.production.error.revision_incomplete` and zero plan rows
  (no ordinary-plan fallback). Raw presence is decided in the Shell
  adapter before service dispatch — boundary 1 now behaviorally measured.
- Valid scalar ordinary submission: flash ok "Production plan created.",
  exactly one plan persisted — authorized service path reachable via HTTP.
CLI header() warnings are harness artifacts (output already started);
flash + DB state are the authoritative observations.
Service suite preserved: leader-plan-intake 188/188 (previous run).
LP-P0 criteria now measured at both service and HTTP layers; acceptance
remains pending Planner review.
