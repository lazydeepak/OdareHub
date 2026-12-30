# OH-MFG-DISPATCH-MUTATION-01 — Assessment brief

Status: **Technically accepted by Planner (Relay `b1eb609c`, 2026-12-30; evidence Pass 428, commit `98f2513f`). Owner acceptance remains separate/pending.** Pre-existing failure preserved as documented: `probe_dispatch_release_authority` later form-render section fatals on `$this` context (identical on unmodified baseline) — unrelated to the delete-guard correction. Partial execution, post-execution reversal, and operator grant provisioning remain separate Owner decisions (see Remaining boundaries).

Authority: standing delegation `OWNER-DELEGATION-20261228T172053Z` (verified in register). The register blocker (“Decision-gated OH-AUTO4-MFG-002 seven-point contract; release: Owner decision recorded”) predates the governed implementation passes (192–194, 217, 220, 286, 319) that built preparation/release/execution inside DispatchEntries — this assessment maps that contract to current code instead of rebuilding anything.

## Seven-point contract → evidence

| Contract point | Current implementation (verified) |
|---|---|
| 1. Actor eligibility | Confined POSTs (`/u/dispatch/create|release|execute`, `apps/Shell/routes.php:2380+`): operator pipeline (session + assignment) + CSRF + `operatorAssignmentScope.can_mutate` + `dispatchModuleAccessible`; services re-check capability + **explicit grant** (`ProductionEntryAuthority::explicitlyGranted`), assignment machine/part scope, and organization membership (`DispatchReleaseAuthority::authorize`, `DispatchPreparationService::admitDraft`) |
| 2. Canonical state mapping | `DispatchReleaseAuthority::TARGETS` (release/clear→Ready, suspend→Hold, cancel→Cancelled); ordinary edits cannot enter/leave Ready/Partial/Dispatched (`ordinaryMutationBlocked`, enforced at 9 admin controller sites); `Dispatched` reachable only via execution |
| 3. Schema readiness | `DispatchWorkflow::ensureSchema()` + `AuditLogService::ensureSchema()` complete before transactions (DDL-safe) in preparation/release/execution entry points |
| 4. Transaction + audit | Locked-row transactions everywhere; audit evidence mandatory (preparation fails if audit fails; release writes `dispatch_release_authorized` audit action relied on by `executionBoundarySatisfied`) |
| 5. Duplicate / replay protection | `expected_status` stale checks (`staleMutationReason`), terminal guards, execution boundary (Ready + `released_at` + latest audit evidence), ledger `uniq_source` idempotence on `(DispatchEntries, entry id, DISPATCH_OUT)` |
| 6. Quantity allocation | Release + execution revalidate: outstanding daily-order balance, releasable QC qty excluding other released entries, and dispatch-stage allowance (`DispatchWorkflow::validateRelease`); drafts reserve nothing by design (documented in executor) |
| 7. Import / CLI bypass | `mfg.dispatch_manifest` import hard-refused (`import_disabled`, 0 inserted — `DataExchangeService:265`); no CLI writers of `dispatch_entries` exist outside tests (grep-verified); Shell/Manufacturing consumers call only read/governed services |

## Demonstrated gap found and corrected (Pass 428)

Admin **delete** (`DispatchEntriesController::delete`, route `/apps/manufacturing/dispatch-entries/delete`) previously checked only the governance lock, then raw-deleted `stock_ledger_entries` and hard-deleted the record — including Ready/Dispatched records, bypassing the governed boundary and compensating-entry discipline. Fix: delete now refuses records where `ordinaryMutationBlocked` applies (Ready/Partial/Dispatched) before any write; Draft/Hold/Blocked/Cancelled deletion unchanged. Evidence: `probe_dispatch_release_authority` extended (+2 assertions PASS; note the probe’s later form-render section has a pre-existing `$this` fatal identical on baseline — unrelated harness issue, recorded not hidden).

## Verification (Pass 428)

- `OH_TEST_ONLY=dispatch-execution` → SUITE PASS; `OH_TEST_ONLY=dispatch-adapter-isolation` → SUITE PASS
- `probe_dispatch_release_authority` new delete-guard assertions PASS (2/2; suite still fatals later at pre-existing form-include `$this` context, identical on unmodified baseline via stash check)
- `php -l` clean on touched controller; core-lock gate PASS

## Remaining boundaries (not gaps to invent work on)

- **Served execution enablement** stays governed-only: execution requires `manufacturing.dispatch.release` capability + explicit grant + release evidence; widening who holds it is an ACL/Owner decision (same class as Procurement grant seeding, Pass 426).
- **Partial-quantity execution** does not exist by design: execution always posts the full `dispatchable_qty`; allocation flexibility lives at preparation/release validation. A partial-execution feature would be a new Owner decision.
- Post-execution reversal (compensating OUT) is documented future work in the executor header, unchanged here.
- Register blocker text (“Owner decision recorded”) is superseded by this assessment for the *implementation* criteria; the *enablement* decisions above remain Owner/Planner calls. Recommended technical closure of the job on this evidence, Owner acceptance separate.

## Dispatch grant provisioning plan (Pass 446, 2026-12-30) — approval required, not applied

**Authorization verification (Relay 5e2366bf):** the recorded Owner delegation (`OWNER-DELEGATION-20261228T172053Z`) enumerates locale cleanup, reorder rule, exception mappings, `sbaio_*` retention, Accounting retention, Deptrac condition, and browser-mutation qualification via isolated Playwright — it does **not** authorize live permission provisioning. `OWNER-DEC-20261228T101356Z-01` priority 5 covers dispatch execution scope review with *test-environment qualification first* (discharged in Passes 217/428/444 disposable fixtures). Live provisioning to real Dispatch Leader profiles is a persistent permission expansion on the served DB and therefore needs its own recorded Owner approval. **No live grants applied; baseline preserved.**

**Smallest provisioning plan (existing mechanisms only):**
1. **Mechanism:** per-user explicit grants in `user_dashboard_assignments.permissions` (CSV), applied through the existing admin assignment-save path (`UserLifecycleWriteService::saveFromInput`) — no Core/schema changes. Tokens: `manufacturing.dispatch.preparation.draft` + `manufacturing.dispatch.release` only.
2. **Recipients:** only users whose assignment is a Dispatch Leader profile (dispatch module visible) with organization memberships; assignment machine/part scope and organization admission continue to bind every action (existing service checks unchanged).
3. **Execution-capability caveat (decision point):** `DispatchExecutionService` currently authorizes execution with the *same* `CAP_RELEASE` token + explicit grant (DispatchExecutionService.php:203). Granting release therefore also enables governed execution for those users under current code. If execution must remain separate from release, a distinct execution capability is a code slice requiring its own approval + requalification — not assumed here.
4. **Revocation:** remove the two tokens via the same assignment-save path (immediate effect; context resolved per request). Revocation drill in disposable fixtures: granted leader prepares draft → tokens removed → identical submission denied, no new rows (denial mechanics already proven Pass 444 for ungranted actors).
5. **Application steps when approved:** snapshot affected assignment rows (backup) → apply tokens per named user → browser-verify granted prepare + ungranted denial on the served surface checklist → record row-level before/after in this brief. Partial-quantity execution and post-execution reversal remain separate decisions (unchanged).

**Precise additional approval required:** Owner records approval naming (a) the recipient Dispatch Leader profiles/users, (b) both tokens above, and (c) the execution-capability choice in step 3 (accept release-token-shared execution, or authorize a distinct execution-capability slice first). Until recorded, no live grants will be applied and the current baseline stands.

**Owner decision (Relay 515d8395, 2026-12-30): live dispatch grants NOT granted at this time.** Rationale recorded by Owner: release and execution share one token (`manufacturing.dispatch.release`), so granting release alone would also open execution. Provisioning plan above remains prepared but unapplied; revisit only with a recorded decision on the execution-capability choice (accept shared token or authorize distinct execution capability).

## Distinct execution capability proposal (Pass 448, 2026-12-30) — DESIGN ONLY, awaiting Planner review

Owner decision (Pass 447) withholds live grants because release and execution share one token. This section is the authorized design-only follow-up (Relay 70b87f41): no permission checks implemented, no grants provisioned.

**Caller trace (verified):** `CAP_RELEASE = manufacturing.dispatch.release` defined in `DispatchReleaseAuthority` and consumed by (a) `DispatchReleaseAuthority::authorize` for release/clear/suspend/cancel actions — callers: Shell `/u/dispatch/release` route and `WorkEntryComposer` dispatch update via `DispatchReleaseExecutor::execute`; (b) `DispatchExecutionService` default authority (line 203) — sole production caller is Shell `/u/dispatch/execute`. The Manufacturing manifest declares draft+release tokens (lines 65-66); `AclPolicy::APP_PERMISSION_GRANTS` carries only entity-workflow dispatch keys, so these capabilities work purely as explicit grants (+ platform_admin role seeding from the served DB).

**Smallest distinct permission:** new token `manufacturing.dispatch.execution`, declared in the Manufacturing manifest. Execution authority becomes **both** tokens: existing `CAP_RELEASE` checks (capability + explicit grant + assignment/org/boundary evidence, unchanged) **AND** `AclPolicy::can(CAP_EXECUTION)` + `ProductionEntryAuthority::explicitlyGranted(CAP_EXECUTION)`. Release actions unchanged (release token only). This is smaller and safer than replacing the release token for execution: the governed release boundary evidence semantics stay intact, and no existing grant holder changes behavior unless/until the execution token is provisioned.

**Compatibility:** no live dispatch grants exist (Owner withheld provisioning, Pass 447), so adding the AND-requirement breaks no served user. Platform-admin coverage requires the token in AclPolicy's static `permissionRegistry()` (Core — included in the future implementation slice under its own recorded approval, not this design); without it, platform_admin executes only via explicit grant/role_permissions seeding (same served-seeding mechanism as release today). Rollback is one line (drop the AND-check).

**Revocation:** removing only the execution token stops execution immediately (per-request context resolution) while release remains usable — the precise control the Owner asked for. Removing the release token stops both. No cache or session staleness beyond the current request.

**Disposable denial tests (specified, to run in the implementation slice):** (1) release-only user: release succeeds, execute denied `capability_denied`, no stock row, status unchanged; (2) release+execution user: execute succeeds, exactly one `DISPATCH_OUT` ledger row, replay denied by boundary; (3) execution-only user: execute denied (released boundary unsatisfied); (4) mid-flow revocation of execution token: execute denied, release path unaffected; (5) foreign-org execution-token holder: organization admission denies before capability matters; (6) platform_admin with registry token: executes. Existing preparation/release/executor probes gain the injected execution checker alongside current authority injectors.

**Implementation scope when approved (future):** `DispatchExecutionService` authority closure, Manufacturing manifest token declaration, AclPolicy registry entry (Core, separate recorded approval), probe updates. Partial-quantity execution and post-execution reversal remain separate decisions, untouched.
