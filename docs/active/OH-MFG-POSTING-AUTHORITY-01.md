# OH-MFG-POSTING-AUTHORITY-01 — Concurrency/Rollback Qualification Evidence

Recorded 2026-12-25. Authorization: `OWNER-DEC-20261225T120006Z-01` (posting model,
2026-12-17) for implementation authority; `OWNER-DEC-20261225T124536Z-01` for governed
disposable-MySQL execution (isolation/attestation/cleanup; no production DB/migrations/
deployment). Acceptance remains pending Planner review; this record is a completion
claim, not technical acceptance.

## Measured results (2026-12-25, governed disposable runner)

Commands (exit 0 both):
- `OH_TEST_ONLY=manufacturing-concurrency bash scripts/testing/run_business_integrity_regression.sh`
  → SUITE PASS, probe **11 passed / 0 failed**, cleanup=true, installed preserved.
  Method: independent PHP workers via `proc_open` race the public
  `UpstreamSupplyGenerationService::generate` entry point.
- `OH_TEST_ONLY=manufacturing-transaction bash scripts/testing/run_business_integrity_regression.sh`
  → SUITE PASS, incl. controlled link-failure rollback (target 0 rows, link 0 rows),
  idempotent repeat, missing-dependency no-row. cleanup=true, installed preserved.
  (A standalone `manufacturing-concurrency` selector case was missing — harness-only
  fix added; the probe existed only in the default all-suites branch.)

## Criterion matrix vs posting job

| Criterion | Expected | Actual | Verdict |
|---|---|---|---|
| Concurrent posting attempts: exactly one wins, no duplicate ledger | Single Posted transition + single ledger effect | Not exercised by these probes (they race upstream *generation*, not ProductionEntry posting) | **UNMEASURED** |
| Rollback on posting failure boundary | Entry unposted, no partial ledger | Generation rollback measured PASS; posting boundary not driven | **UNMEASURED** for posting |
| Upstream generation concurrency/idempotency (adjacent contract) | One target/link under race; retry updates | 11/11 PASS (proc_open workers) | PASS (different service) |
| Upstream generation transaction/rollback | Controlled failure rolls back target+link | PASS | PASS (different service) |

## Coverage gap and smallest additional probe (proposed, not yet implemented)

Existing selectors qualify `UpstreamSupplyGenerationService`, not the ProductionEntry
posting executor (workflow Open→Posted + `ProductionEntryRecordingService::syncLedgerForEntry`).
`probe_posting_authority.php` covers authority mapping DB-free only.

Smallest additional probe (`probe_posting_concurrency_database.php`, selector
`manufacturing-posting-concurrency`, OH_MFG prefix): disposable fixture with one
org-owned Open entry; two `proc_open` workers race the existing workflow transition
(Open→Posted) through the same controller/service path used in production; assert
exactly one success + one ledger row + entry Posted once. Rollback arm: force ledger
sync failure (controlled hook/fixture as in transaction probe) mid-post; assert entry
remains Open and zero ledger rows. No production code change anticipated; if the race
reproduces a defect, stop and report with reproduction before any fix.

## Lifecycle

Register blocker (disposable authorization) released by `124536Z-01` and removed;
job remains `proposed`, verification `legacy_unmeasured`, technical/owner pending
until Planner reviews this evidence and the proposed posting probe is measured.

## DEFECT REPRODUCED (2026-12-25): lifecycle-only transitions always fail

New governed probe `probe_posting_concurrency_database.php` (selector
`manufacturing-posting-concurrency`) races the real production entry point
`ProductionEntriesController::lifecycleAction(Open->Posted)` with independent
workers. Result: entry stays Open; worker flash evidence:
`Lifecycle action failed: ProductionEntryPlanReferenceService::assertReferenceImmutable():
Argument #1 ($data) must be of type array, null given`.

Root cause (source-proven): in `executeEntryUpdate()` lifecycleOnly branch
(ProductionEntriesController.php ~line 694-712), `$submittedReference` is never
initialized before the reference-field foreach. The production lifecycle form
(Views/edit.php) posts only csrf/id/expected_status/target_status and
`lifecycleAction()` forwards only id/lifecycle_expected_status/
lifecycle_target_status, so no reference field is ever present, the variable
stays null, and PHP throws TypeError before any ledger/audit work. The catch
rolls back and redirects with failure. **Every lifecycle-only transition
(Open->Posted, Draft->Open, cancels) is therefore broken at HEAD** via the
real route (`routes.php:76` passes $_POST to lifecycleAction).

Transaction boundary affected: the whole executeEntryUpdate transaction
(begin -> FOR UPDATE -> authority -> ledger delete/sync -> audit -> commit);
failure occurs after lock/authority but before ledger sync, so no partial
effects were observed (entry Open, zero ledger rows) — rollback machinery
itself behaved, but posting can never succeed through this path.

Minimal correction proposal (one line, owner: ProductionEntries module):
initialize `$submittedReference = [];` immediately before the reference-field
foreach in the lifecycleOnly branch. No behavior change for linked entries
(assertReferenceImmutable still compares submitted reference fields when
present; empty submission = no reference tampering to compare).

Authorization assessment: production-code fix is outside this qualification
assignment's "stop and report" instruction; requires Planner agreement.
The new probe is committed as failing evidence (selector is standalone-only;
default suite unaffected). Rollback-arm result from the defect run is void
(the attempt never reached the ledger boundary) and must be re-measured
after the fix.

Acceptance remains pending; posting concurrency/rollback = FAIL (defect),
not PASS.
