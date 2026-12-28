# Production Lifecycle Decisions — Owner Packet (Pass 245)

Status: **Presented for Owner decision. Items marked IMPLEMENTED already landed under existing contracts; items below need new business rules and are NOT implemented.**

## Already implemented under existing contracts (Pass 245)

- **Confined cancellation of unexecuted plans:** operational `Cancelled` target for Draft/Planned plans with zero production entries, gated by the registry's existing `workflow.production_plan.cancel` permission, reason required (mirrors registry `reason_required`). Posted-output plans remain non-cancellable on this path.
- **Completion reason capture:** optional completion note recorded via `quickStatusUpdate` reason parameter (existing field), no guard added.
- **Partial completion:** unchanged implicit behavior — multiple entries accumulate against an InProgress plan; completing with quantity remaining is possible today and now optionally reasoned.

## Decision L-1 — Completion quantity guard

**Question:** Should InProgress → Completed require produced/accepted reconciliation (e.g. good+rejected == planned, or QC-passed == planned), or remain allowed as short-close?

- Option A (recommended): allow short-close **only with a mandatory reason** recorded on the plan; full-quantity completion needs no reason. Preserves current operational flexibility (interrupted runs, machine failure) while making shortfalls auditable.
- Option B: hard guard — completion blocked until accepted quantity reaches planned (or a governed override role completes with reason). Stricter; may block legitimate end-of-shift closes.
- Option C: no guard (status quo).

**Evidence:** today completion is unconditional (`authorizeOperatorMutation` InProgress→Completed with no quantity check; `quickStatusUpdate` writes status only). Browser-qualified partial flows (Passes 242–244) show plans completing with remaining quantity is operationally used.

## Decision L-2 — Cancellation with posted output

**Question:** How may a plan with posted production entries be cancelled?

- Option A (recommended): via workflow **hold → cancel** sequence (already registry-defined: hold from in_progress with reason; cancel from hold with approval + reason + `workflow.production_plan.cancel` permission), preserving all entries/ledger history; operational status becomes Cancelled; stock already produced remains in ledger (no auto-reversal). Reversal of quantities, if ever needed, happens only through compensating entries (Decision A3).
- Option B: direct cancel from InProgress with mandatory reason, same history preservation.
- Option C: keep denied (current confined behavior); cancellation only via admin workflow surfaces.

## Decision L-3 — Hold/Resume operational exposure

**Question:** Expose workflow hold/resume (interrupted runs) on the confined operator surface?

- Option A (recommended): expose Hold (from InProgress, reason required) and Resume (from Hold) operational targets mirroring the registry transitions and permissions (`workflow.production_plan.hold/.resume`), recording downtime context on the plan. Interrupted runs keep output/downtime/outstanding quantities visible with the responsible role shown.
- Option B: status quo (interruption handled via machine interventions only).

## Decision L-4 — Overproduction cap

**Question:** Should recording reject produced quantities that exceed the plan (cumulative)?

- Option A: cap cumulative produced at planned qty (hard reject in recording service). Prevents silent overproduction; may block legitimate overrun needs.
- Option B (status quo): allow with visibility (reconciliation surfaces show overproduction). The established `validateQuantities` contract checks only rejected ≤ produced.

## Dependencies

- L-1/L-2/L-3/L-4 are independent; each can be approved separately.
- Until decided: no quantity guards, no posted-output cancellation, no hold/resume targets — current behavior preserved and browser-verified (Passes 242–245).

## Presentation record (2026-12-28)

L-1 through L-4 were presented together in one Owner decision request with the recommended option and operational consequence for each (L-1A mandatory-reason short-close, L-2A hold-then-cancel, L-3A expose hold/resume, L-4B allow overproduction with visibility). Recorded answers: **Owner confirmation required** (all four). No option was approved in that exchange, so **nothing in L-1..L-4 is implemented**; current behavior (Pass 245) stands. Each decision remains independently approvable on explicit Owner confirmation.

## Approval awaited (2026-12-28)

Owner approval is still needed for all four rules. The exact
approval form is: **"Approved L-1A, L-2A, L-3A, L-4B"** —
L-1A short-close requires a reason; L-2A hold first, then cancel
with approval and reason, preserving posted stock; L-3A authorized
Hold/Resume with a reason for Hold; L-4B excess production allowed
with variance shown. Until that approval is recorded, none of
L-1..L-4 is implemented and Pass 245 behavior stands.

## Implementation record (Pass 248)

Owner approval recorded ("Approved L-1A, L-2A, L-3A, L-4B" via the
approved-all reply relayed 2026-12-28, superseding the Pass 246/247
pending records which remain above as history). Implemented:

- **L-1A:** short-close completion (cumulative produced < planned)
  requires a reason, enforced in `applyOperatorMutation`.
- **L-2A:** cancellation from operational Hold with posted output
  preserved (entries/ledger untouched); unexecuted Draft/Planned
  cancellation unchanged from Pass 245.
- **L-3A:** operational Hold/Resume targets on the confined surface
  (Hold reason required; recording blocked while Hold via the
  InProgress guard); entity state machine gained Hold
  (InProgress->Hold, Hold->InProgress, Hold->Cancelled).
- **L-4B:** overproduction remains allowed; remaining-quantity
  display is now signed so overage is visible.
- Stale-submission guard: status forms carry `expected_status`;
  the route re-validates against the persisted status before apply.

Browser-qualified in the isolated environment (torn down after):
full arc start -> record -> Hold (reason) -> record blocked ->
Resume -> record -> Hold -> Cancel (reason, output+ledger
preserved, chain consistent) and short-close denied without reason
then completed with reason; overproduction (14 vs planned 10)
completed normally.

## Technical acceptance record (Pass 249)

Technical acceptance (Worker verification, Owner acceptance
separate) for L-1A/L-2A/L-3A/L-4B is supported by:

- Browser evidence (Pass 248, isolated env): hold/cancel arc with
  ledger preservation DB-verified; short-close denied without
  reason, completed with reason; overproduction (14 vs 10)
  completed normally.
- Disposable evidence (Pass 249): `lifecycle-decisions` suite
  19/19 — L-1A denial/persistence, concurrent second completion
  denied, L-2A direct-cancel denied + hold-then-cancel with
  entries/ledger preserved (counts + balances identical), L-3A
  hold/reason/resume semantics, L-4B overproduction completion,
  assembly plan-link capture/immutability/missing-plan denial.
- Regression: `manufacturing-e2e-cycle` PASS; PHPStan/CS/gates clean.

Remaining by boundary: tablet viewport live-verification
(extension popup blocker), served-demo mutation acceptance
(authorized environment), `sbaio_*` rename, trigger-based
Accounting extraction.
