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

## Correction attempt 1 + second defect (2026-12-25)

Agreement recorded: Planner-Worker technical agreement under
OWNER-DEC-20261225T120016Z-01 (non-major, non-Core Manufacturing module fix;
ProductionEntriesController is module-owned, not Core; no migration/policy change).
Fix 1 applied: `$submittedReference = [];` before the reference-field foreach.
Pre-fix evidence preserved in commit 05d0ff35.

Requalification run: authority diag now allowed=true through the real path, but
posting still fails at the next boundary — worker flash:
`syncLedgerForEntry(): Argument #4 ($notes) must be of type string, null given`
(ProductionEntriesController.php:782 passes `$data['notes']`, which is null for
entries with NULL notes; column is nullable and other call sites cast to string).
This is a second instance of the same null-safety defect class on the lifecycle
path. Per assignment instructions, fixes are NOT stacked: recorded here as a
bounded proposal — cast at the call site,
`syncLedgerForEntry($id, $data['product_id'], $goodQty, (string)($data['notes'] ?? ''))`
— awaiting Planner agreement.

Rollback-arm evidence note: with the ledger table broken, failure surfaced as
`Unknown column 'source_module'` from deleteLedgerForEntry inside the
transaction — the intended ledger boundary WAS reached in that arm; entry
remained Open with no partial effects. Retry arm remains blocked by defect 2.

Status: concurrency FAIL (defect 2), rollback boundary reached but full
qualification pending fix 2 agreement. Worker PASS is not claimed.

## Defect 2 correction + requalification PASS (2026-12-25)

Contract confirmed: syncLedgerForEntry(string $notes); production_entries.notes
nullable; service caller at RecordingService:152 already casts (string).
Correction (controller:782 only): `(string)($data['notes'] ?? '')`.
Governed run `OH_TEST_ONLY=manufacturing-posting-concurrency`: exit 0,
**SUITE PASS, probe 6 passed / 0 failed**, cleanup=true, installed preserved,
authorizer 24 checks PASS.
- Race: entry Posted; exactly 1 ledger row qty 5. Loser worker flash
  `Production entry state changed; reload before continuing` — provably
  serialized at the row lock + expected-status check (contention evidence,
  not mere simultaneous process creation). Winner exit path returned (3).
- Rollback: flash `Unknown column 'source_module'` from deleteLedgerForEntry
  proves the injected failure reached the ledger boundary inside the
  transaction; entry remained Open. Restored schema retry: Posted, exactly
  1 ledger row qty 7.
Regressions: probe_posting_authority 81/81; PHPStan [OK]; architecture PASS;
layout PASS. Pre-existing failures unchanged (probe_entry_lifecycle_action
30/2 and probe_entry_update_integrity 31/2 — identical counts with and
without these corrections; recorded, not introduced here).
Both defects corrected locally; technical acceptance pending Planner review.
Publication withheld this round.

## Publication + lifecycle disposition (2026-12-25)

Six-commit chain published fast-forward eacc4a18..9a8baff3 (remote readback verified).
Pre-publication re-run: manufacturing-posting-concurrency exit 0 (6/6),
probe_posting_authority 81/81, PHPStan [OK], architecture/layout PASS, progress ok.
Verified sub-scope: **posting concurrency + rollback** (exactly-one transition and
ledger effect under proc_open race with loser serialized at row lock; ledger-boundary
failure rolls back entry+audit+ledger; retry succeeds). Broader posting-authority job
NOT technically accepted (implementation acceptance extends beyond measured paths);
Owner acceptance pending.
Pre-existing structural probe failures at baseline eacc4a18 (identical with/without
this chain): probe_entry_lifecycle_action FAILs "lifecycle route independently
establishes app access and CSRF" (stale segment extraction — routes.php lifecycle
handler does call requireAppAccess + requireCsrf) and "lifecycle panel submits only
id, expected, and target states" (expects legacy /production-entries/lifecycle;
view now posts canonical /apps/manufacturing/production-entries/lifecycle with same
fields + csrf). probe_entry_update_integrity FAILs "ledger delete/rebuild runs inside
the same transaction" and "affected product balances are recalculated after
contribution removal" (stale source-segment patterns; governed probe behaviorally
proves delete+sync+audit atomicity). Recorded as stale-assertion debt, not safety
regressions; none intersect the corrected lines adversely.

## Decision packet (2026-12-28, Relay e336867245d948469558276d)

Authorization on record: `OWNER-DEC-20261225T120006Z-01` (posting model,
2026-12-17) for implementation authority; `OWNER-DEC-20261225T124536Z-01` for
governed disposable-MySQL execution (isolation/attestation/cleanup; no
production DB/migrations/deployment). Verified sub-scope published
(`9a8baff3`): posting concurrency + rollback, probe 6/6, authority probe
81/81 (DB-free, re-run PASS on merged tree 2026-12-28).

Who may transition Open → Posted (currently probed mapping,
`ProductionEntryAuthority::capabilityForTransition` +
`authorizeTransition`, probe-verified 81/81):
- Draft→Open and Draft→Cancelled require capability
  `manufacturing.production_entry.review`; Open→Posted and Open→Cancelled
  require `manufacturing.production_entry.post`. Draft→Posted is not an
  authorized path (review cannot be skipped); Posted is terminal.
- Every transition additionally requires: explicit grant of the capability
  in the assignment context (automatic/admin-only ACL alone is denied),
  ACL approval for that capability, proven organization ownership of the
  record (org 0/malformed denied as `record_ownership_unproven`), admitted
  organization membership, and — on the confined operator path — matching
  machine/part assignment scope with `can_mutate`. Creation is always
  Draft (recording authority); ordinary edit cannot modify Posted records.

Recorder/poster separation: NOT enforced by the probed mapping — one person
may hold both capabilities and perform Draft→Open→Posted sequentially
(probe PASS). Transitions are still ordered (no skip), each lock-checked.

Reversal/cancel: Open→Cancelled (poster) and Draft→Cancelled (reviewer)
exist. Posted has NO authority path back (terminal; `Posted→Open` and any
Posted→* denied as `transition_not_authorized`); correcting a posted entry
therefore requires compensating records, not reversal, under current code.

Consequences of the Owner choices:
- Confirm mapping as-is (recommended): no behavior change; remaining work is
  qualification evidence only. Posting errors are corrected by compensating
  entries — auditable, but slower; segregation relies on grants discipline.
- Require recorder≠poster segregation: new authority rule + grant split;
  blocks single-operator shifts from posting own entries (staffing impact),
  strengthens maker/checker control.
- Add Posted reversal: new lifecycle semantics + ledger compensation design
  touching inventory balances; highest risk/effort, needs its own design.

Recommendation: confirm the probed mapping as the production rule (it is
already implemented, grant-gated, org-scoped and scope-checked at every
transition), and commission only the disposable qualification slice below.
Segregation/reversal remain Owner-model changes if desired later.

Disposable qualification authorization: independently covered.
`OWNER-DEC-20261225T124536Z-01` explicitly authorizes governed disposable
execution (isolation/attestation/cleanup; no production DB/migrations/
deployment), and `OWNER-DEC-20261225T120006Z-01` covers implementation of
the probed model. Conditions are satisfiable by the governed runner
(disposable DB, cleanup=true, installed service preserved). Proposed slice
(pending Planner agreement on criteria): qualify the operator confined
lifecycle posting path in disposable DB (exactly-one Posted + one ledger
effect; authority-deny arms; rollback on ledger failure), reusing existing
workflow/authority code; exclusions: no new posting model, no segregation/
reversal design, no schema/Core/live-DB changes.

## Operator-confined qualification slice implemented (2026-12-28, Pass 149)

Planner agreed the bounded criteria (Relay 60a1bbf69f1a44f285dc91c3) under
`OWNER-DEC-20261225T120006Z-01` + `OWNER-DEC-20261225T124536Z-01`
(disposable conditions). New governed probe
`scripts/testing/probe_posting_operator_concurrency_database.php`
(selector `mfg-posting-operator`, standalone like the admin-path probe)
races/posts through the operator confined executor:
`ProductionOperationService::operatorAssignmentScope` (stubbed platform
context per admission-suite pattern) →
`ProductionEntriesController::lifecycleAction` with confined scope — the
identical executor the Shell operator route calls (route CSRF/redirect
wrapper excluded; noted limitation).

Measured (disposable DB, cleanup=true, installed preserved): **13 passed /
0 failed** — authorized sequential Draft→Open→Posted with exactly one
ledger effect; Draft→Posted skip denied untouched; reviewer-only actor
denied; foreign-organization actor denied; machine-outside-assignment
denied; `-1` sentinel scope denied; concurrent race ends Posted with
exactly one ledger row of good qty; ledger-boundary failure leaves entry
Open and retry after restore posts exactly once. No production code
changed. Production-model acceptance (who may post / segregation /
reversal) remains the pending Owner decision from the packet above; this
slice qualifies existing behavior only and grants no production authority.

## Slice technical acceptance + Owner Decision A request (2026-12-28, Pass 150)

Planner (Relay c5f17426edc846ccb2c4204e): the operator-confined disposable
qualification slice is **technically accepted** — recorded criteria match
the reproduced 13/13 governing-probe results (independent re-run
2026-12-28: `OH_TEST_ONLY=mfg-posting-operator` SUITE PASS, 13/13,
cleanup=true, installed preserved; commit `5a2e44d4` on origin/main by
ls-remote readback). This acceptance covers the bounded qualification
slice only. **Production-model acceptance remains pending Owner decision**
and is NOT granted by this record.

Owner Decision A requested — explicit Owner confirmation required on all
three points (Planner recommends acceptance of each as written):
1. Accept the existing Open → Posted authority mapping with grant, ACL,
   organization and assignment checks (review cap Draft→Open/Cancelled;
   post cap Open→Posted/Cancelled; explicit grant + ACL + proven org
   ownership + membership + assignment scope all required)?
2. Allow the same authorized person to record and post when independently
   authorized for both capabilities (no segregation), or require
   recorder≠poster segregation?
3. Keep Posted terminal with governed compensating entries for
   corrections (no reversal path), or define reversal semantics?
Planner recommendation: accept (1) as-is, allow (2) same-person when
independently authorized, retain (3) terminal Posted. If the Owner
requires segregation or reversal, that scope must be defined before any
implementation. Recorded as a recommendation only — not an Owner grant.

## Owner decision request presented — not granted (2026-12-28, Pass 151)

Relay 948b5c71105d4a9c8773939a presented Decision A points 1–3 to the Owner
via the question tool. Answers recorded verbatim: "Owner confirmation
required" for mapping, segregation, and Posted-terminal choices. No Owner
grant is recorded by this outcome; production-model acceptance remains
pending explicit Owner confirmation of each point. Disposable qualification
slice acceptance (Pass 149/150) is unaffected. No implementation started.

## Production-model closeout (2026-12-28, Pass 152)

Owner Decision A recorded in the authorization register as
`OWNER-DEC-20261228T062941Z-01` (A1 mapping accepted, A2 same-person when
independently authorized, A3 Posted terminal with governed compensating
entries). Implementation check against A1/A2/A3 on the merged tree:
- A1: authority probe re-run **81/81 PASS** (mapping, explicit grant, ACL,
  proven ownership, membership, assignment scope, creation-Draft).
- A2: probe asserts one person may hold both capabilities with sequential
  Draft→Open→Posted enforced (skip denied); segregation not required.
- A3: Posted terminal asserted (`transition_not_authorized` from Posted;
  ordinary edit of Posted denied). Corrections use new compensating
  entries through the existing Draft creation path — no reversal code.
Admin-path concurrency/rollback re-run PASS (6/6); operator-confined slice
13/13 (Pass 149, technically accepted). No demonstrated production-model
gaps; no production code changed by this closeout. Job submitted as
**verified** for Planner technical acceptance of the production model;
Owner acceptance remains separate and pending. Browser mutation acceptance
remains unverified (no authorized mutate-capable session; see umbrella
blocker) — disposable evidence only.

## Technical acceptance recorded (2026-12-28, Pass 154)

Planner direction (Relay cba17ebb4e7b4a1b8532856f): evidence supports
technical acceptance of A1/A2/A3 — authority probe 81/81, admin-path
concurrency 6/6, operator-confined slice 13/13 (all re-run on merged main
during Passes 149–154), Owner Decision A recorded
(`OWNER-DEC-20261228T062941Z-01`). Job status recorded
**technically_accepted** (Planner; Owner acceptance remains separate and
pending). Browser mutation acceptance remains unverified (no authorized
mutate-capable session) and is preserved as the umbrella residual.
