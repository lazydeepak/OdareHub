# OH-MFG-ENTRY-CORRECTNESS-01 — Production/QC Controller Correctness (P1)

Registered 2026-12-26 by Planner-approved queue reconciliation. Derived from
defects proven during `ledger-schema-variants` qualification recorded in
`docs/active/OH-LEADER-WORKSPACE-USABILITY-01.md` (schema-variant section).

## Scope (agreed controller correction assignment)

1. Production entry full edit (`ProductionEntriesController::executeEntryUpdate`,
   non-lifecycle path): derive `good_qty` (`produced_qty - rejected_qty`,
   clamped at 0, mirroring create path L327 and lifecycle path L726) before
   ledger sync, so `syncLedgerForEntry(float $goodQty)` no longer receives
   null. Evidence: schema-variant probe PE worker failed with
   `Argument #3 ($goodQty) must be of type float, null given` at controller
   L744/L784 in both schema variants; entry rolled back unchanged.
2. QC controller namespace: add the missing
   `use Plugins\QCEntries\Services\QcEntryRecordingService;` import so the
   five unqualified `QcEntryRecordingService::` calls in
   `QCEntries\Controllers\QCEntriesController` resolve. Evidence: probe QC
   worker failed `Class "Plugins\QCEntries\Controllers\QcEntryRecordingService"
   not found` in both variants; no class alias exists anywhere.

## Exclusions

No schema/index/migration changes, no dispatch mutation contract changes, no
Core/Auth changes, no production/persistent DB access. Disposable
qualification under `OWNER-DEC-20261225T124536Z-01` only.

## Acceptance criteria

1. Production full edit derives `good_qty` and syncs the ledger without
   TypeError; schema-variant PE reassignment scenario passes in both variants.
2. QC update path resolves `QcEntryRecordingService` and executes; schema-variant
   QC reassignment scenario passes in both variants (fixtures as prepared).
3. Regressions pass: `ledger-schema-variants` (both instances),
   `ledger-writer-locking` 8/8, `ledger-global-concurrency` 19/19, PHPStan OK,
   CS clean on changed files, `progress_tool.py check` ok.

Technical/Owner acceptance remain Planner/Owner decisions; this brief does
not mark acceptance.

## Implementation results (2026-12-26)

Fixes: (1) `ProductionEntriesController::executeEntryUpdate` now derives
`good_qty = max(0, produced_qty - rejected_qty)` in the non-lifecycle
branch after payload validation (mirrors create L327 / lifecycle L726).
(2) `QCEntriesController` gained
`use Plugins\QCEntries\Services\QcEntryRecordingService;`; the five stale
phpstan-baseline entries for the unknown-class errors were removed
(errors genuinely resolved, PHPStan [OK] with no new suppressions).

Qualification (governed disposable, cleanup attested): ledger-schema-variants
final iteration after fixes — variant A 21/21 PASS, variant B 22/22 PASS
(suites PASS, cleanup=true, installed_service_preserved=true). Production
and QC reassignment scenarios pass in both variants (entry moved, ledger
row old=0/new=1, both chains consistent); dispatch Ready/Hold semantics
unchanged and passing. Regressions: ledger-writer-locking 8/8,
ledger-global-concurrency 19/19, PHPStan [OK], CS clean, layout PASS.
Worker post-commit "Coverage refresh failed: Class not found" flashes are a
probe-environment limitation (Coverage module not loaded in workers);
updates committed and persisted state asserted by parent.

Status: implementation verified by Worker; technical acceptance remains a
Planner decision (register technical.state left pending by Worker).

## Technical closeout evidence (2026-12-26, for Planner verdict)

Diff `341edf8c` (2 insertions, 25 baseline deletions): PE controller L600
derivation; QC controller `use Plugins\QCEntries\Services\QcEntryRecordingService;`
(L16); five phpstan-baseline entries removed (hasLedgerTable,
recordExactInspection, resolveTraceabilityLink, syncLedgerForEntry,
transitionQcInspection on unknown class `…Controllers\QcEntryRecordingService` - all
resolved by the import; PHPStan [OK] afterward with no new suppressions).

Derivation contract: identical `max(0, produced - rejected)` formula already
authoritative at create (controller L327), lifecycle branch (L727), and
`ProductionEntryHooks` L63/L92. Validation unchanged and precedes derivation:
sanitize casts to float; negative produced/rejected rejected at L597 before
derivation; rejected>produced clamps to 0 by the same max() used at create;
zero quantities derive 0; decimals follow the existing float→DECIMAL(14,2)
write path (column `good_qty DECIMAL(14,2) NOT NULL DEFAULT 0`, migration
001) and ledger round(...,2) in post() - identical to create-path behavior.
Lifecycle-linked restrictions untouched by the diff (single line inside the
`!$lifecycleOnly` branch after validation): plan-reference immutability,
canEdit, transition authority, and authorizeEditScope all unchanged.

Per-criterion results (executed evidence reused; no reruns this round):
(1) PE full edit derives good_qty, no TypeError, reassignment passes both
variants — PASS (schema-variants final iteration A 21/21, B 22/22; PE worker
flash_ok "updated and ledger resynced"). Sub-behaviors not separately
exercised behaviorally: rejected>produced clamp and negative-input rejection
are source-proven by unchanged L597 validation + the max() derivation itself;
decimal precision follows the pre-existing create path. (2) QC import
resolves; QC reassignment passes both variants — PASS (flash_ok "QC entry
updated and ledger resynced"; post-commit coverage-class warning is a probe
worker limitation, update committed). (3) Regressions — PASS: schema-variants
A/B suites PASS (cleanup=true, installed_service_preserved=true),
writer-locking 8/8, global-concurrency 19/19, PHPStan [OK], CS clean,
layout PASS, progress check ok. Rollback coverage: schema duplicate-probe
rollback PASS both variants; writer-locking caller-rollback case PASS;
global rollback cases PASS in ledger-global-concurrency 19/19.

Lifecycle: job remains `active`, technical pending Planner verdict,
verification legacy_unmeasured, Owner pending. No acceptance recorded by
Worker. Remaining gap: authenticated HTTP rendering of the edit forms is
covered only by disposable controller-path workers, not browser evidence
(shared browser blocker under the umbrella job).

## Planner technical acceptance (2026-12-26)

Planner technically accepts this job at the measured controller-correction
boundary: implementation `341edf8c`, evidence `ca33416b`, schema qualification
A 21/21 + B 22/22, writer-locking 8/8, global-concurrency 19/19, PHPStan/CS/
layout gates passed, disposable cleanup attested. Register recorded as
`technically_accepted` (technical accepted by Planner; Owner pending;
verification legacy_unmeasured). Limitations preserved: excess-rejected and
decimal behaviors are source-verified, not separately runtime-tested;
browser behavior and scale availability are outside this acceptance.
