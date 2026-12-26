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
