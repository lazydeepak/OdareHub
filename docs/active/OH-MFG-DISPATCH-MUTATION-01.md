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

## Distinct execution capability implementation (Pass 449, 2026-12-30)

Assignment (Relay 74daac88): Planner accepts the Pass 448 two-token design. Bounded implementation where existing authority covers it: (1) declare `manufacturing.dispatch.execution` in the Manufacturing manifest; (2) require BOTH release and execution capabilities in `DispatchExecutionService`; (3) preserve release/organization/assignment/audit/stock-idempotency checks; (4) verify AclPolicy resolution for the new permission — if Core registration is genuinely required, submit the exact Core diff for separate approval before editing Core; (5) live grants remain withheld, disposable fixtures only. Acceptance: release-only cannot execute; execution-only cannot execute; both permits one governed execution; revocation immediately prevents subsequent execution; foreign-org cannot execute; existing release workflows functional; replay creates no duplicate stock movement. Results appended below when executed.

### Pass 449 results (2026-12-30)

Implemented exactly the bounded slice: (1) `manufacturing.dispatch.execution` declared in `apps/Manufacturing/manifest.json` permissions; (2) `DispatchExecutionService::CAP_EXECUTION` added and the default execution authority now requires BOTH `CAP_RELEASE` and `CAP_EXECUTION`, each via `AclPolicy::can` + explicit-grant check, with distinct denial reasons (`capability_denied`/`explicit_grant_required` for release, `execution_capability_denied`/`execution_grant_required` for execution). Release actions, organization/assignment admission, audit evidence, and stock idempotency unchanged.

**AclPolicy resolution verification (item 4): Core registration is NOT genuinely required — no Core diff submitted.** `AclPolicy::permissionRegistry()` unions the static registry with `core_app_permissions` rows for enabled apps (maintained from manifests by `AppRuntimeRegistryService`), so the new manifest token reaches the platform_admin role matrix through the existing sync; explicit-grant holders resolve through context permissions regardless of registry. Exact Core diff therefore not needed; if a future environment lacks manifest sync, the fallback is the recorded one-line registry entry (same token string) under separate approval.

Qualification (disposable, extended `probe_dispatch_execution_database.php`, default authority — no injected checker): release-only actor denied (entry stays Ready, no stock row); execution-only actor denied; both-tokens actor executes exactly once (Dispatched + one DISPATCH_OUT row); mid-flow revocation of the execution token immediately denies the next execution; foreign-org both-tokens actor denied by organization admission. Replay protection retained from the pre-existing probe cases (second execution refused, single stock row). `dispatch-execution` SUITE PASS; `probe_dispatch_release_authority` 44 PASS / 0 FAIL before its pre-existing form-include fatal (identical on unmodified baseline via stash A/B — recorded Pass 428 harness issue, unchanged); `manufacturing-manifest-alignment` 5/5 PASS; served-bootstrap-loading 35/35 PASS; `composer analyse` exit 0 `[OK] No errors` with no baseline changes; core-lock gate PASS (no Core files changed), business-module + capability-ownership gates PASS. Live grants remain withheld (Owner decision Pass 447); no persistent DB writes outside disposable fixtures.

## Planner technical acceptance — Pass 449 (Relay ad07448a, 2026-12-30)

Planner technically accepted Pass 449 (commit ed1964b4) on reported evidence; Owner acceptance remains separate. Preserved: the dual-token boundary is justified — release-only and execution-only actors denied, revocation works, governed execution remains idempotent, no Core changes were needed. The 44 passing release-authority assertions and the documented pre-existing baseline form-render failure are preserved as recorded. **Live grants remain withheld.**

## Proposed provisioning policy (recorded Pass 450, Relay ad07448a — NOT applied)

Real-operator provisioning requires named recipients and explicit authorization for **each** capability separately:
- `manufacturing.dispatch.release` — recommended only for designated Dispatch Leader profiles.
- `manufacturing.dispatch.execution` — recommended only for separately designated executors (a stricter subset; release holders do not automatically receive execution).
- Neither grant is auto-provisioned; preparation draft remains the previously recorded token (`manufacturing.dispatch.preparation.draft`) under its own separate authorization.
- Application path when authorized: existing assignment-save per named user with before/after row snapshots (Pass 446 plan), brief browser verification, revocation drill. Until the Owner records named recipients + per-capability approval, no live permissions are applied and the current baseline stands.

## Required provisioning decision (Relay 4bfc1237, 2026-12-30) — BLOCKED, not applied

Live provisioning remains blocked until the Owner records all of the following. Recipients must **not** be inferred from existing role names or disposable fixtures.
- **Release recipients:** designated Dispatch Leader user/profile IDs and their organization scope.
- **Execution recipients:** separately designated user/profile IDs and their organization scope.
- **Both-capability holders:** explicit confirmation whether any individual may hold both `manufacturing.dispatch.release` and `manufacturing.dispatch.execution`.
Until that decision is recorded: no live grants, no implementation or qualification work on this item, published baseline and existing permission state preserved. Partial execution and post-execution reversal remain separate decisions.

**Owner-delegated decision (2026-12-30, user instructed the agent to decide on the Owner's behalf):** the separated-capability policy is **approved**: (1) `manufacturing.dispatch.release` may be provisioned only to individually named Dispatch Leader users/profiles, limited to their existing organization memberships and assignment scope; (2) `manufacturing.dispatch.execution` may be provisioned only to separately named executor users/profiles, under the same organization/scope limits; (3) **dual-holding is prohibited by default** — the same individual may hold both only if explicitly named in both recipient lists in a future recorded decision; (4) preparation-draft authority remains separately authorized and is not granted automatically with either token above. This decision approves the policy only: because no named recipients were supplied with it, **zero live grants are applied now**. A later named-recipient list can be applied through the Pass 446 assignment-save plan with before/after snapshots and revocation verification; partial execution and post-execution reversal remain separate decisions.
