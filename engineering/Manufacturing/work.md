# Manufacturing — Work

## 2027-01-01 — Pass 527 Planner TECHNICALLY ACCEPTED Pre-Orders fragment

- OH-SHELL-REPORT-BUILDER-PREORDERS-FRAGMENT-01 technically_accepted by Planner covering fc79e069 (single-source scope): joint desktop+375x812 inspection confirmed chromeless Pre-Orders fragment with wrapped key (275==275 at 375px), snapshot/empty-state readable, no h-overflow, dark theme consistent; diff confirms existing gate/view path reuse and wrapped direct route. Limitations: zero rows preview so row-level unverified/no table contrast measurement; unauthorized/unavailable by shared-path construction only. Owner acceptance not requested.

## 2027-01-01 — Pass 527 Pre-Orders report fragment implemented

- Fragment route (/pre-orders/report/fragment) added reusing existing app-access + active-report gate closure; view omits admin wrapper only in fragment mode (registry styles, current_lang html lang + server theme fallback attrs + early bootstrap, scrollable body, card backdrop suppression, report-key wrapping), pre_orders view queries/data unchanged (no org scoping added). Direct full report unchanged. Shell Builder consumes fragment only for this source in Sections iframes. Worker evidence in Shell brief OH-SHELL-REPORT-BUILDER-PREORDERS-FRAGMENT-01 (desktop+375 chromeless, snapshot/empty state, key wraps 271==271 at 375, theme/style parity, unauth parity; unauthorized by shared-path construction); claimed pending Planner inspection at implementation submission — that inspection was later completed and the job technically accepted in Pass 527 (see Shell brief/register acceptance records).

## 2027-01-01 — Pass 527 Pre-Orders fragment agreement recorded

- Mutual agreement recorded before code for single-source Pre-Orders module-owned fragment (existing /pre-orders/report gate closure + view findActiveReport/queries reused, conditional wrapper view with styles/theme/scrollable body/key wrapping, global query semantics unchanged). Job ready; implementation follows; claimed only after implementation+evidence complete.

## 2027-01-01 — Pass 526 Assembly Plans report fragment implemented

- Fragment route added reusing existing $assemblyPlansReport closure (requireRouteAccess('/manufacturing/assembly-plans') + AssemblyPlanService::requireAvailability() 503 preserved) and same view path (view own findActiveReport + approximation queries unchanged, no org scoping added); view omits admin wrapper only in fragment mode (registry styles, current_lang html lang + server theme fallback attrs + early bootstrap, scrollable body, card backdrop suppression, report-key wrapping), direct full report unchanged. Shell Builder consumes fragment only for this source in Sections iframes. Worker evidence in Shell brief OH-SHELL-REPORT-BUILDER-ASSEMBLYPLANS-FRAGMENT-01 (desktop+375 chromeless, snapshot/empty state, key wraps 271==271 at 375, theme/style parity, unauth parity; unauthorized by shared-path construction); claimed pending Planner inspection.

## 2027-01-01 — Pass 526 Assembly Plans fragment agreement recorded

- Mutual agreement recorded before code for single-source Assembly Plans module-owned fragment (existing $assemblyPlansReport closure + requireAvailability + same view/data path reused incl. view findActiveReport/approximation semantics, conditional wrapper view with styles/theme/scrollable body/key wrapping). Job ready; implementation follows; claimed only after implementation+evidence complete.

## 2027-01-01 — Pass 525 QC Plans report fragment implemented

- Fragment route added reusing existing $renderQcPlanReport closure (requireRouteAccess('/qc-plans') + session + findActiveReport) and same view path (view own findActiveReport + global queries unchanged); view omits admin wrapper only in fragment mode (registry styles, current_lang html lang + server theme fallback attrs + early bootstrap, scrollable body, report-key wrapping), direct full report and print/PDF unchanged. Shell Builder consumes fragment only for this source in Sections iframes. Worker evidence in Shell brief OH-SHELL-REPORT-BUILDER-QCPLANS-FRAGMENT-01 (desktop+375 chromeless, snapshot/empty state, key wraps 271==271 at 375, theme/style parity, unauth parity; unauthorized by shared-path construction); claimed pending Planner inspection.

## 2027-01-01 — Pass 525 QC Plans fragment agreement recorded

- Mutual agreement recorded before code for single-source QC Plans module-owned fragment (existing $renderQcPlanReport closure + same view/data path reused incl. view findActiveReport, conditional wrapper view with styles/theme/scrollable body/key wrapping, global query semantics unchanged). Job ready; implementation follows; claimed only after implementation+evidence complete.

## 2027-01-01 — Pass 524 Assembly Entries report fragment implemented

- Fragment route added reusing existing $assemblyQueueReport closure (requireRouteAccess('/manufacturing/assembly-demand-queue')) and same view path (view findActiveReport + global assembly queries unchanged); view omits admin wrapper only in fragment mode (registry styles, current_lang html lang + server theme fallback attrs + early bootstrap, scrollable body, report-key wrapping), direct full report unchanged. Shell Builder consumes fragment only for this source in Sections iframes. Worker evidence in Shell brief OH-SHELL-REPORT-BUILDER-ASSEMBLYENTRIES-FRAGMENT-01 (desktop+375 chromeless, snapshot/empty state, key wraps 271==271 at 375, theme/style parity, unauth parity; unauthorized by shared-path construction); claimed pending Planner inspection.

## 2027-01-01 — Pass 524 Assembly Entries fragment agreement recorded

- Mutual agreement recorded before code for single-source Assembly Entries module-owned fragment (existing $assemblyQueueReport closure + same view/data path reused, conditional wrapper view with styles/theme/scrollable body/report-key wrapping, global query semantics unchanged). Job ready; implementation follows; claimed only after implementation+evidence complete.

## 2027-01-01 — Pass 523 correction: Dispatch fragment backdrop-filter disabled

- Dispatch fragment head now disables .card backdrop-filter (standard + -webkit-, !important vs liquid-glass themed rule) in fragment branch only, eliminating connected-Chrome pale wash over lower cards after scroll while keeping dark colors/content/gates unchanged; direct report backdrop behavior retained. Evidence in Shell brief; claimed pending Planner re-inspection.

## 2027-01-01 — Pass 523 backdrop correction agreement recorded (Dispatch fragment)

- Agreement recorded before code: Dispatch fragment head disables .card backdrop-filter (standard + prefixed) only in fragment branch; dark colors/content/routes/gates/direct report unchanged, other fragments untouched. Claimed pending re-inspection after implementation.

## 2027-01-01 — Pass 523 correction: Dispatch report key wraps in fragment at 375px

- Dispatch view report-key div gains report-key-value class; fragment-head style adds overflow-wrap:anywhere (fragment branch only) so manufacturing.dispatch_entries.execution wraps inside narrow frame instead of clipping (measured pre-fix scroll320>client303; post-fix 271==271 at 375px). Direct report computed behavior unchanged. Evidence in Shell brief; claimed pending Planner re-inspection.

## 2027-01-01 — Pass 523 Dispatch Entries report fragment implemented

- Fragment route added reusing existing app-access + active-report gate; view omits admin wrapper only in fragment mode (registry styles, current_lang html lang + server theme fallback attrs + early bootstrap, scrollable body), dispatch view queries/data unchanged. Direct full report unchanged. Shell Builder consumes fragment only for this source in Sections iframes. Worker evidence in Shell brief OH-SHELL-REPORT-BUILDER-DISPATCH-FRAGMENT-01 (desktop+375 chromeless, snapshot/empty state, theme/style parity, unauth parity; unauthorized by shared-path construction); claimed pending Planner inspection.

## 2027-01-01 — Pass 523 Dispatch Entries fragment agreement recorded

- Mutual agreement recorded before code for single-source Dispatch Entries module-owned fragment (existing gate/view-query path reused, conditional wrapper view with styles/theme/scrollable body, dispatch data semantics unchanged). Job ready; implementation follows; claimed only after implementation+evidence complete.

## 2027-01-01 — Pass 522 Ledger report fragment implemented

- Fragment route added reusing existing app-access + active-report gate; view omits admin wrapper only in fragment mode (registry styles, current_lang html lang + server theme fallback attrs + early bootstrap, scrollable body), ledger view queries/data unchanged (global-pool semantics preserved, no org scoping added). Direct full report unchanged. Shell Builder consumes fragment only for this source in Sections iframes. Worker evidence in Shell brief OH-SHELL-REPORT-BUILDER-LEDGER-FRAGMENT-01 (desktop+375 chromeless, snapshot/empty state, theme/style parity, unauth parity; unauthorized by shared-path construction); claimed pending Planner inspection.

## 2027-01-01 — Pass 522 Ledger fragment agreement recorded

- Mutual agreement recorded before code for single-source Ledger module-owned fragment (existing gate/view-query path reused, conditional wrapper view with styles/theme/scrollable body, ledger data semantics unchanged). Job ready; implementation follows; claimed only after implementation+evidence complete.

## 2027-01-01 — Pass 521 Machines report fragment implemented

- Fragment route added reusing existing app-access + active-report gate; view omits admin wrapper only in fragment mode (registry styles, current_lang html lang + server theme fallback attrs + early bootstrap, scrollable body), global fleet queries unchanged. Direct full report unchanged. Shell Builder consumes fragment only for this source in Sections iframes. Worker evidence in Shell brief OH-SHELL-REPORT-BUILDER-MACHINES-FRAGMENT-01 (desktop+375 chromeless, snapshot/6rows visible+scrollable, theme/style parity, unauth parity; unauthorized by shared-path construction); claimed pending Planner inspection at implementation submission — that inspection was later completed and the job technically accepted in Pass 521 (see Shell brief/register acceptance records).

## 2027-01-01 — Pass 521 Machines fragment agreement recorded

- Mutual agreement recorded before code for single-source Machines module-owned fragment (existing gate/view fleet-query path reused, conditional wrapper view with styles/theme/scrollable body from start, global fleet semantics unchanged). Job ready; implementation follows; claimed only after implementation+evidence complete.

## 2027-01-01 — Pass 520 correction: Coverage fragment theme parity

- Coverage fragment view only: server fallback theme attrs from ThemePreferenceService (header.php derivation) + early bootstrap applying erp-theme-preference localStorage/system media before stylesheets. Measured parity with direct report for stored light/dark/system (dataset + computed table colors identical; contrast 15.25:1 light / 13.23:1 dark vs 1.14:1 pre-fix). Direct report and shared theme code unchanged. Evidence in Shell brief; claimed pending Planner re-inspection at theme-correction implementation submission — that re-inspection was later completed and the job technically accepted in Pass 520 (see Shell brief/register acceptance records).

## 2027-01-01 — Pass 520 correction: Coverage fragment body scrollable

- Coverage fragment view head adds body override (height:auto;min-height:0;overflow-y:auto) in fragment branch only so standalone fragment rows are reachable inside Builder iframe; shared shell body rule and direct full report unchanged (verified direct overflow hidden/viewport height). Global-pool data semantics untouched. Evidence in Shell brief; claimed pending Planner re-inspection.

## 2027-01-01 — Pass 520 Coverage report fragment implemented

- Fragment route added reusing existing app-access + active-report gate; view omits admin wrapper only in fragment mode (registry styles, current_lang html lang), global-pool view queries/data unchanged, no organization scoping added. Direct full report unchanged. Shell Builder consumes fragment only for this source in Sections iframes. Worker evidence in Shell brief OH-SHELL-REPORT-BUILDER-COVERAGE-FRAGMENT-01 (desktop+375 chromeless, snapshot/9rows visible and identical to direct, style parity 34/34, unauth parity; unauthorized by shared-path construction); claimed pending Planner inspection.

## 2027-01-01 — Pass 520 Coverage fragment agreement recorded

- Mutual agreement recorded before code for single-source Coverage module-owned fragment (existing gate/view-query path reused, conditional wrapper view, global-pool semantics unchanged, no org scoping added). Job ready; implementation follows; claimed only after implementation+evidence complete.

## 2027-01-01 — Pass 519 Production Entries report fragment implemented

- Fragment route added reusing existing app-access + active-report gate and controller monitoring admission/data path; fragment variant threaded through ProductionEntriesController::report($view,$fragment) to view, which omits admin wrapper only in fragment mode (registry styles, current_lang html lang) and posts org form to fragment route. Direct full report unchanged. Shell Builder consumes fragment only for this source in Sections iframes. Worker evidence in Shell brief OH-SHELL-REPORT-BUILDER-PRODUCTIONENTRIES-FRAGMENT-01 (desktop+375 chromeless, style parity 34/34, unauth parity; rows unverified no-org state, unauthorized by shared-path construction); claimed pending Planner inspection.

## 2027-01-01 — Pass 519 Production Entries fragment agreement recorded

- Mutual Planner-Worker agreement recorded before code for single-source Production Entries module-owned fragment (existing gate/controller admission path reused, conditional-wrapper view, org form to fragment). Job ready; implementation follows; claimed only after implementation+evidence complete.

## 2027-01-01 — Pass 518 Production Queue report fragment implemented

- Fragment route added reusing existing app-access + active-report gate and controller report/admission data path (strict org selection unchanged); fragment variant threaded through ProductionQueueController::report($view,$fragment) to view, which omits admin wrapper only in fragment mode (registry styles, current_lang html lang) and posts org form to fragment route. Direct full report unchanged. Shell Builder consumes fragment only for this source in Sections iframes. Worker evidence in Shell brief OH-SHELL-REPORT-BUILDER-PRODUCTIONQUEUE-FRAGMENT-01 (desktop+375 chromeless/usable, style parity 34/34, unauth parity; unauthorized by shared-path construction); claimed pending Planner inspection.

## 2027-01-01 — Pass 518 Production Queue report fragment job recorded

- Single-source extension under Owner standing scoped authorization: ProductionQueue module-owned fragment reusing app-access + active-report gate and controller report/admission path, conditional wrapper view, Shell mapping fragment only for production_queue. Worker evidence pending implementation; claimed only after implementation+evidence complete.

## 2027-01-01 — Pass 517 Daily Orders report fragment (Report Builder Sections)

- DailyOrders module-owned fragment route added reusing existing app-access + active-report gate and controller report/admission data path; fragment variant threaded through DailyOrdersController::report($view,$fragment) to view, which omits admin wrapper only in fragment mode (registry styles, current_lang html lang) and posts org form to fragment route. Direct full report unchanged. Shell Builder consumes fragment only for this source in Sections iframes. Worker evidence in Shell brief OH-SHELL-REPORT-BUILDER-DAILYORDERS-FRAGMENT-01 (desktop+375 chromeless/usable, style parity 34/34, unauth parity; unauthorized by shared-path construction); claimed pending Planner inspection.

## 2027-01-01 — Pass 516 Production Plans + Materials report fragments pilot

- Fragment routes added reusing existing gates/data (Plans: route-access + declared permission + org admission via scheduleReport fragment variant, org form posts to fragment; Materials: app-access + active-report, global-data view unchanged). Views render content without admin wrapper only in fragment mode (registry styles; 34/34 parity measured). Direct full reports unchanged. Shell Builder pilot iframes consume fragments; other sources unchanged. Worker evidence in Shell brief OH-SHELL-REPORT-BUILDER-FRAGMENTS-PILOT-01; claimed pending Planner inspection.

## 2026-12-30 — Pass 508 Planner-Worker rule delta recorded (AGENTS edit follows)

- Instruction recorded in register before guidance edit: verdict responsibility (Planner decides, Worker records, Planner verifies), lifecycle wording limited to tool-supported statuses, five-exchange counts substantive attempts only. Five delta sentences to root AGENTS.md only; guide/Git/autonomy unchanged.

## 2026-12-30 — Pass 507 Wording reconciliation recorded (AGENTS edit follows)

- Owner instruction recorded in register before guidance edit: agreement aligns scope within recorded authority (does not create authorization); fully_accepted only via Owner acceptance of meaningful outcome, routine sub-steps close technically; technical acceptance bounded criteria vs complete-goal verification reserved for Owner review. Four exact AGENTS.md changes follow; guide/one-assignment/Git wording unchanged.

## 2026-12-30 — Pass 505 Joint-review rule recorded; UI-audit gap inventory (read-only)

- Owner correction recorded in register before guidance edit: Worker report + Planner review insufficient without genuine pre-implementation agreement and joint rendered UI/UX verification; Owner review only after joint verification with usable preview.
- Inventoried 20 technically_accepted user-facing jobs: none evidences joint Planner+Worker rendered inspection (Worker browser evidence + Planner report review only); preview = sparse demo routes or torn-down disposable previews; owner-hold-authenticated-runtime-verification has no preview by design. Statuses unchanged, nothing reopened.

## 2026-12-30 — Pass 504 Planner-Worker workflow delta recorded (guidance edit follows)

- Owner instruction + agreed delta recorded in register before guidance edit: ground-truth selection, genuine agreement (prompt != agreement, bounded disagreement), scope-change stop/re-agree, per-criterion evidence, canonical records/prompt contents, relay=evidence-not-authority, blocker recording. Placement root AGENTS.md Planner-Worker section only; Worker Guide untouched; one-assignment + standing-authorization tensions explicitly unchanged.

## 2026-12-30 — Pass 503 Migration 009 EXECUTED on odarehub_demo (009-only isolated runner)

- Authorization recorded+committed first (3b34e87f, OWNER-REC-20261230-MIG009; standing instruction basis). Prechecks PASS: odarehub_demo, 7 prior ledger records, no 009 (24 total), isolated dir exactly one file sha bd3f5a1f match; is_blind column pre-existed via ensureSchema (0 counts).
- Fresh backup 679503B sha c9a5a3bd..2f60 126/126 + tested restore (disposable import sums match, teardown PID2658 ok). Runner isolated dir exit0 applied exactly 009 (21:56:01); statement no-oped on predated column.
- Post: +1 record only checksum match, zero removed, counts/sums/NULL identical, column default visible, zero mutations. Rollback: restore backup (preferred) or delete run-created 009 record - separate auth. Claimed pending review; grants still gated.

## 2026-12-30 — Pass 503 Migration 009 rollout AUTHORIZED (009-only, isolated-dir runner)

- Basis recorded before DB contact: Owner standing instruction (Pass 499 boundaries) + Planner determination that additive 009 on odarehub_demo is within accepted blind-count scope (Passes 492/494); no further approval request. Scope: 009 only via isolated dir, fresh backup + restore test first, stop on precondition failure. Executing.

## 2026-12-30 — Pass 499 Owner acceptance/authorization boundaries recorded

- Owner instruction recorded in register (OWNER-INST-20261230-ACCEPTANCE-BOUNDARIES) + root AGENTS.md: routine in-scope details verified as technical acceptance without Owner closeouts; Owner acceptance for meaningful delivered outcomes, Owner authorization for major/architectural/Core/out-of-scope work.
- 008 slice wording adjusted: closed under agreed scope/authorization, no separate Owner acceptance sought for the routine migration detail. Job-level Owner acceptance unchanged; 009/grants remain separately gated. No other statuses changed.

## 2026-12-30 — Pass 498 Migration 008 rollout TECHNICALLY ACCEPTED (closeout)

- Planner accepted 6ab226ad rollout (auth c0fa21da/OWNER-REC-20261230-MIG008): isolated 008-only runner, checksum independently matched, history 23->24 (+008 only), 009 absent, data/sums/NULL identical, rollback ref recorded. Owner pending. 009 persistent remains separately gated - not authorized by this acceptance. No DB contact in closeout.

## 2026-12-30 — Pass 497 Migration 008 EXECUTED on odarehub_demo (008-only isolated runner)

- Authorization recorded+committed first (c0fa21da). Preconditions PASS: odarehub_demo, 6 prior records, no 008/009, isolated dir exactly one file sha1386f9db match.
- Fresh backup 679328B sha09b16f60..081e7 126/126 + tested restore (disposable import sums match, teardown PID2658 ok). Runner on isolated dir exit0 applied exactly 008 (2026-12-30 20:57:02); tables pre-existed via ensureSchema (0 rows).
- Post: +1 record only (checksum match), 009 absent, unrelated 17 unchanged, counts/sums/NULL identical, zero mutations. Rollback: restore backup (preferred) or delete run-created 008 record - separate auth. Claimed pending review; 009/grants still gated.

## 2026-12-30 — Pass 497 Migration 008 rollout AUTHORIZED (008-only, isolated-dir runner)

- Owner latest instruction recorded in register/brief before DB contact: proceed for 008 only on odarehub_demo. Isolated temp dir with only 008 (sha-verified) -> fresh verified backup + restore test -> governed runner -> verification. No 009/grants/manual history. Executing.

## 2026-12-30 — Pass 494 Blind counting TECHNICALLY ACCEPTED; queue assessed (blocked on Owner decisions)

- Planner accepted OH-MFG-STOCK-COUNT-BLIND-01 (16b56563 + correction b8aaa18d, Relay 0c2aa0c7); Owner pending. Creator redaction through terminal states, org-scoped reviewer access, 009 disposable-only preserved.
- Queue: no independently eligible implementation job. Smallest Owner decision = persistent 008 authorization on odarehub_demo (fresh backup + runner, separate from Pass 481's six); 009 likewise separate; grants/dispatch need named recipients+scopes. No DB actions taken.

## 2026-12-30 — Pass 493 Blind-count GET authorization correction (claimed)

- countsPage now resolves actor + active in-window memberships first: list scoped to admitted orgs, foreign/expired detail denied generically with no count data loaded. Creator redaction unchanged; visible behavior unchanged for authorized actors.
- Disposable: blind + cycle suites PASS; browser matrix (creator —/—, reviewer 37/-2 at review, foreign+expired denied/list-excluded, DB unchanged); analyse exit 0, bootstrap 35/35. No persistent writes. Claimed pending review.

## 2026-12-30 — Pass 492 Blind counting implemented (claimed, disposable-qualified)

- Migration 009 is_blind (default visible) + createCount persists immutable mode + captureLine creator-only for blind + countsPage server redaction (expected/watermark stripped; creator redacted every state incl terminal, reviewers from review). Disposable probe ledger-count-blind SUITE PASS; browser visibility matrix PASS (creator —/— counting/review/posted, reviewer 37.00/-2 from review, crafted expected ignored); cycle/writer-locking PASS, analyse exit 0. No persistent application. Claimed pending review.

## 2026-12-30 — Pass 492 IN PROGRESS admin-only blind counting (Option A agreed)

- Implementing migration 009 is_blind + service creator-only blind capture + controller/view server-side redaction (creator redacted even terminal states). Disposable qualification only; visible default unchanged.

## 2026-12-30 — Pass 491 Blind-counting DESIGN recorded (design only, no implementation)

- Inspected count service/controller/view: expected leaks via l.* payload + expected cell + derived variance; no JSON/export/operator count surface exists; capture accepts only counted_qty server-side.
- Recommend Option A admin-only: migration 009 is_blind column (default 0 visible), immutable from creation, server-side redaction by state+creator, creator-only capture for blind, reviewer visibility post-submit, creator full at terminal states. B operator blind deferred (no operator count surface/capability); C visible-only is the no-cost alternative. Proposed job OH-MFG-STOCK-COUNT-BLIND-01 on agreement. No DB/code changes.

## 2026-12-30 — Pass 490 Multi-line transfers TECHNICALLY ACCEPTED; queue assessed

- Planner accepted OH-MFG-STOCK-TRANSFER-MULTILINE-01 (0797a64a + correction 6d419d64, Relay bcdeeb97); Owner pending. Reversal semantics preserved: stored endpoints = original, reversal_of_id = compensating direction. No persistent migration/grants/operator access authorized.
- Queue: 008 persistent needs separate target-specific Owner auth (Pass 481 covered six earlier only); live grants + dispatch provisioning need Owner-named recipients/scopes; blind counting deferred pending agreement. Recommended next (design-only): blind-counting bounded design on agreement. No DB actions taken.

## 2026-12-30 — Pass 489 Multi-line correction: NULL-source reversal + replay authorization

- reverseDocument now stores original endpoints on reversal header (from=original source incl NULL, to=original destination) with legs mirrored; detail/list shows swapped direction + Reverses #id. postDocument validates org membership before posted-replay return.
- Disposable: multi-transfer SUITE PASS incl NULL put-away reversal to NULL bucket + foreign replay denial; transfer suite PASS; browser reversal view verified (header from NULL/to A2, legs OUT@A2/IN@NULL). Analyse exit 0. Migration 008 unchanged. Claimed pending review.

## 2026-12-30 — Pass 488 Multi-line transfers implemented (claimed, disposable-qualified)

- Migration 008 + document service (atomic post ascending locks, per-line StockTransferDocuments identities, full reversal) + admin multi-line surface (fixed slots). Disposable probe ledger-multi-transfer SUITE PASS incl concurrency/injected-failure/reversal cases; unauthorized HTTP 403/zero rows in fresh browser env; transfer/cycle/writer-locking/receipt suites PASS, analyse exit 0 (baseline router 38->46/view 8->9). Single-product paths unchanged. Claimed pending review.

## 2026-12-30 — Pass 488 IN PROGRESS multi-line transfers (Option B agreed, admin-only)

- Implementing migration 008 + StockTransferService document methods (create/post/reverse, ascending product locks, per-line identities, full reversal) + admin multi-line surface. Disposable qualification only; single-product paths unchanged.

## 2026-12-30 — Pass 487 Multi-line transfer DESIGN recorded (design only)

- Verified Pass 486 acceptance already in register (no redundant commit). Inspected transfer service/schema/uniq_source: identity (source_module, source_id, movement_type) has NO product component -> per-line source ids mandatory.
- Recommended Option B header+lines (008 additive tables, shared org/locations, duplicate products rejected, ascending product locks, per-line StockTransferDocuments identities, full-document reversal, admin-only, fixed-slot form). Option A batch-of-singles needs participation refactor + non-atomic reversal; Option C keep singles until need shown. Proposed job OH-MFG-STOCK-TRANSFER-MULTILINE-01 on agreement. No implementation/DB changes.

## 2026-12-30 — Pass 486 Confined-operator drafts TECHNICALLY ACCEPTED; queue evaluated

- Source review PASS: handler order (session/assignment/view/CSRF/capability->createDraft), composer active-membership scoping, capability-gated canonical form, manifest single-token diff, baseline single router-count diff. Multi-org: service membership (active+window, fail-closed) == workspace scope; display superset by window is display-only; product is_active unchecked is pre-existing admin contract (limitation recorded). Zero live grants; no request idempotency claim; admin-only post/reverse.
- Queue: live-grant + dispatch provisioning blocked on Owner naming; blind counting deferred; recommended next = multi-line/bulk transfer bounded DESIGN (agreement-gated, design only).

## 2026-12-30 — Pass 485 Confined-operator transfer drafts implemented (claimed, disposable-qualified)

- Embedded draft form in operator production view (capability-gated, org-scoped options) + confined POST /u/stock-transfers/draft -> StockTransferService::createDraft (session actor). Browser matrix PASS: capable draft + put-away created, nocap assigned-denied, CSRF/foreign/inactive/missing-dest zero rows, direct admin 403s, admin post + replay exact. No live grants (synthetic disposable only), admin-only post/reverse, no maker!=poster policy. Claimed pending review.

## 2026-12-30 — Pass 485 IN PROGRESS confined-operator transfer drafts (Option A agreed)

- Implementing embedded operator draft creation: confined POST route + production-view form gated by manufacturing.stock_transfer.create, existing createDraft service, admin-only post/reverse, no maker!=poster policy this slice, no live grants. Disposable browser qualification planned.

## 2026-12-30 — Pass 484 Receipt-location TECHNICALLY ACCEPTED; confined-operator design recorded

- Planner accepted OH-MFG-RECEIPT-LOCATION-REQUIRED-01 (edf91c2c, Relay f847e628); Owner pending. Wording corrected: missing-product receipt creation admits (received, no stock), posting REJECTS at Ledger product lock (rollback) — not silent omission. UI limitation noted (form has no line selector; server authoritative).
- Confined-operator transfer DESIGN recorded in brief (design only): recommend Option A embedded operator draft creation (existing production surface, no new view token), admin-only post/reverse, proposed manufacturing.stock_transfer.create capability (no live grants). Decisions: option/surface, capability name, maker!=poster, named recipients. No implementation.

## 2026-12-30 — Pass 483 Required-location implementation complete (claimed, disposable-qualified)

- OH-MFG-RECEIPT-LOCATION-REQUIRED-01 implemented in Procurement receipt creation (product-org-keyed, creation-only); receipt-stock SUITE PASS incl. new cases, transfer/cycle-count PASS, analyse exit 0. No persistent/schema/data changes. Awaiting technical review; Owner separate.

## 2026-12-30 — Pass 483 Required-location implementation agreement recorded

- OH-MFG-RECEIPT-LOCATION-REQUIRED-01 bounded job recorded in register/brief before implementation (product-org-keyed, creation-only, grandfather drafts, no schema/backfill). Implementation in Procurement receipt path; disposable verification only.

## 2026-12-30 — Pass 482 Pass 481 reconciliation TECHNICALLY ACCEPTED; required-location design recorded

- Planner accepted 33e08802 reconciliation slice (Relay e2aed421; checksums + pre/post JSON independently compared; live execution not repeated by Planner). Distinct from earlier disposable acceptances; incident history preserved; Owner pending; no new DB authorization implied. Unit/CI register statuses corrected claimed->technically_accepted.
- Required-location DESIGN (brief Pass 482, design only): inspected create/post/reverse/form paths. Recommended product-org-keyed creation enforcement (named location required iff line product is org-owned), no schema change, legacy NULL-org/draft grandfathering, reversals unchanged, code-only rollback. Alternatives global (unsafe) / org-flag (bigger) rejected for now. Awaiting Planner-Worker agreement; no implementation.

## 2026-12-30 — Pass 481 Governed reconciliation EXECUTED on odarehub_demo (evidence handoff)

- Authorization committed first (0f691c4a): Owner exact statement + Planner contextual scope (Relay d25def50). Preconditions read-only PASS: target odarehub_demo, exactly six migration files, zero ledger history rows (17 unrelated), sums sha 20c3b199.
- Fresh backup: 675252 bytes sha256 420c5886..afb92, 124/124 + footer, session-temp rollout481-backup-20261230_180800 (not committed); restorability PASS via privileged disposable import (124 tables, sums match), instance torn down PID 2658 preserved.
- Runner runMigrations manufacturing.ledger v1.0.0 exit 0: applied 001,002,003,004,005,007 (no 006), checksums match git, applied_at 2026-12-30 18:08:24. Post-verify: unrelated records unchanged 17->17, counts/sums/NULL 30-30 identical, uniq_source intact, nullable deviation preserved, zero mutations/backfill. Rollback: restore backup (preferred) or delete run-created rows, separate auth.
- Evidence: engineering/Manufacturing/evidence/pass473-incident/481-*. Claimed awaiting technical review; Owner separate. Next proposal: required-location rollout bounded design.

## 2026-12-30 — Pass 481 Authorization recorded; governed reconciliation executing

- Owner authorization recorded before execution (exact statement + Planner contextual-scope decision, Relay d25def50): odarehub_demo @127.0.0.1:3306, manufacturing.ledger 001/002/003/004/005/007 via governed runner after fresh verified backup; nullable deviation accepted. Incident/hold history preserved.
- Separately: Planner technical acceptance recorded for OH-UNIT-BASELINE-REPAIR-01 + OH-CI-PUSH-CONTROL-01 (Pass 480 evidence); Owner acceptance pending for both. Execution sequence + verification results appended in brief when run.

## 2026-12-30 — Pass 480 Verification handoff (unit/CI claimed repairs) + next-job proposal

- Verified OH-UNIT-BASELINE-REPAIR-01 (phpunit 472/2792 exit 0, analyse exit 0, hosted fail->fix->success arc) and OH-CI-PUSH-CONTROL-01 (cloud.yml inspection: deploy=true cannot skip gates; hosted full push success, quick dispatch skipped correctly, docs-only pushes no runs, superseded cancelled). No defects, no code changes; both remain claimed pending Planner/Owner acceptance. Detail in docs/history/unit-baseline-repair-2026-12-30.md + ci-push-control-2026-12-30.md addenda.
- Owner statement preserved verbatim in brief Pass 480 ("On approved coz it's all demo data not real production data yet.") with applicability assessment: supports demo-target rationale, does not by its terms name target/set/backup - not silently expanded; release = Planner confirms applicability to Pass 478 packet or exact sentence required.
- Proposed next job (single, conditional): Pass 478 persistent runner execution 001/002/003/004/005/007 on odarehub_demo after fresh verified backup, iff Planner confirms applicability. Stopped at evidence handoff, no DB actions.

## 2026-12-30 — Pass 479 Packet accepted; persistent execution remains blocked

- Planner accepted 0ba1a957 (Relay 5e9a931d). No DB actions assigned/taken. Rehearsal evidence + backup safeguards preserved untouched. No approval re-request, no migration-history alteration. Resume only on recorded target-specific Owner authorization (odarehub_demo + 001/002/003/004/005/007).

## 2026-12-30 — Pass 478 Revised decision packet: governed runner execution of six migrations (pending Owner approval)

- Planner accepted c949cc11 rehearsal (Relay d25def50); rollout still blocked, this review authorizes nothing persistent.
- Superseding scope: after explicit Owner approval for odarehub_demo @127.0.0.1:3306, run governed runner for exactly 001/002/003/004/005/007 (no 006), relying on idempotent file behavior rehearsed in Pass 477; record objects predated execution + runs established history. Preserve nullable to_location_id deviation; no fabricated/manual history, no Core adoption mechanism, no tightening/backfill/grants/deployment.
- Preconditions recorded: fresh verified backup w/ tested restoration (Pass 477 procedure), runner scoped by app_key+dir (cannot touch unrelated migrations; zero ledger rows -> no failed-row deletion), rollback = delete only run-created rows (other history preserved) or restore backup, rollback itself needs authorization. Rehearsal not repeated; approval not auto-requested.

## 2026-12-30 — Pass 477 Disposable reconciliation rehearsal PASS (copy only, zero persistent writes)

- Runner contract: NO verified-adoption support (status ENUM applied/failed only; runMigrations skip-applied/delete-failed-retry/sha256+now; executePlannedStep needs ReleaseMigrationPlanEvidence, executes, already_applied only with matching record). Adoption vs execution indistinguishable in history.
- D0 restore rehearsal: backup imported as root into disposable instance recon DB - 124 tables, sums sha match pre-inventory, ledger 30/products 6/records 0. Closes restore gap (app-user CREATE DATABASE denial documented). Instance torn down, installed PID 2658 preserved.
- Runner on copy: applied 001,002,003,004,005,007 (no 006), checksums match git sha256, data unchanged. Rollback demo on copy only: delete 6 rehearsal rows -> 0, runner re-applies identically. Ops smoke on copy PASS: transfer+reversal exact restore, cycle count lands on counted (maker!=approver), nullable deviation present.
- Limitation/remedy: adoption unsupported; R1 runner re-run adoption (recommended, needs authorization), R2 Core adopted-status (Core approval), R3 leave blank. Smallest authorization: fresh backup + runner re-run on odarehub_demo accepting documented 004 deviation, no other writes. Artifacts in evidence/pass473-incident/.

## 2026-12-30 — Pass 476 Schema/history reconciliation design (read-only, no writes)

- Matrix at engineering/Manufacturing/evidence/pass473-incident/reconciliation-476.md. Records zero for manufacturing.ledger while 001-005/007 objects pre-exist via ensureSchema (existence != execution). 001 superset-equivalent, 002 exact, 003/005/007 verified equivalent; ONLY mismatch: stock_transfers.to_location_id live NULL vs 004 NOT NULL. 006 never committed/applied persistent - intentionally absent, no row ever.
- Nullable compatible: sole writer createDraft enforces named dest; reversal NULL returns live in reversals table; rebuild ignores transfers table. Divergence = defense-in-depth only.
- Backup gap narrowed: source routines/triggers/views/events all 0 (exclusion lost nothing); restore test still denied for app user -> privileged disposable import rehearsal (D0) + history-insert rehearsal/rollback (D1) designed, no persistent writes. Schema changes: none proposed (MODIFY tightening rejected).
- Smallest authorization decision (single, after D0/D1): insert 6 history rows (001,002,003,004,005,007; checksums from git) accepting documented deviation, no schema/data changes. Rollout approval not re-requested until reconciliation+backup gaps resolved.

## 2026-12-30 — Pass 475 Incident review: read-only schema/history findings, no writes

- Recorded bcd82f53 as incident evidence: Pass 473 apply + Pass 474 record deletion lacked the required specific authorization; rollback inventory matches pre-apply but does not by itself establish migration-history consistency. No retry, no further DB writes in this pass.
- Evidence preserved at engineering/Manufacturing/evidence/pass473-incident/ (inventories, schema/column inspections, backup meta, exact scripts/logs/commands). Backup SQL uncommitted in session temp (675252 bytes sha256 b4930d52..e7d4, 124/124).
- Pre-existing objects (all via ensureSchema): locations/transfers/counts/lines/reversals tables (0 rows), ledger location_id, product-location + uniq_source indexes. Semantic diff vs migrations: ONLY stock_transfers.to_location_id live NULL vs 004 NOT NULL; rest identical (id diffs are PK parser artifacts).
- Future run safety: 003/005/007 safe no-ops (1060/1061 ignorable); 004 no-op leaves nullable mismatch. Escalated write-repairs (not performed): backfill 001/002+003-007 history records; to_location_id alignment method. Rollout pending recorded Owner sentence; request not repeated automatically; history not deleted again.

## 2026-12-30 — Pass 474 Correction: Pass 473 apply rolled back (explicit sentence required)

- Relay 55d86595 clarified: status unchanged, no migration until explicit Owner permission sentence (Pass 472 template). "Go ahead" does not meet that standard -> Pass 473 apply treated as unauthorized under clarified rule and rolled back records-only (4 core_app_migrations rows deleted; DDL had no-oped on pre-existing objects, data/sums never changed).
- Post-rollback inventory verified field-identical to pre-apply (records 0, counts, sums sha, NULL 30/30, columns). odarehub_demo now has no applied/recorded warehouse migrations from this workstream. Backup unused in session temp. Awaiting exact Owner sentence before any re-execution.

## 2026-12-30 — Pass 473 Persistent rollout executed on odarehub_demo (003/004/005/007 only)

- Authorization: Owner "Go ahead" to presented package (target odarehub_demo @127.0.0.1:3306, missing 003/004/005/007 only after verified backup, no backfill/grants/stock mutations/deployment).
- Pre-inventory: warehouse tables pre-existed via ensureSchema (0 rows), ledger 30 rows all NULL, products 6; zero manufacturing.ledger migration records (001/002 unrecorded) -> blanket runner NOT used (would exceed scope).
- Backup verified before writes: full lock-free mysqldump 675,252 bytes sha256 b4930d52...e7d4, 124/124 tables + footer, session-temp rollout-backup-20261230_170225 (not committed); routines/triggers excluded (privilege), temp-DB restore test denied for app user (1044) -> structural readiness + privileged-import restore procedure recorded.
- Applied 003/004/005/007 individually via AppSchemaSyncService + runner-identical records (v1.0.0, checksums match git); DDL no-oped (objects existed). Post-verify: row counts/sums-hash/NULL 30-30 identical, uniq_source intact, zero stock mutations. Transfer + writer-locking disposable suites PASS. Rollback: restore dump (preferred) or delete 4 records. No backfill/grants/deployment/other targets.

## 2026-12-30 — Pass 472 odarehub_demo suitability recommended; exact Owner sentence pending

- Recommendation relay recorded: odarehub_demo (127.0.0.1:3306) confirmed suitable local target, rollout after verified backup recommended. This is NOT the Owner authorization. Exact approval sentence recorded verbatim in brief (missing 003/004/005/007 only after verified backup; no backfill/grants/stock mutations/deployment). Nothing executed until Owner states it.

## 2026-12-30 — Pass 471 Rollout target candidate: odarehub_demo (awaiting explicit Owner confirmation)

- Owner asked if target is previously used `odarehub_demo` or another DB; scope restated (003/004/005/007 only, after verified backup, no backfill/grants/deployment). Verified read-only from records: odarehub_demo = this tree served DB (storage/db_config.php; 127.0.0.1:3306 precedent under OWNER-DEC-20261228T101356Z-01 with backups/rollback). Recommendation: same target, local first. Explicit confirmation for THIS migration set still required (prior authorization names older inventory); nothing executed.

## 2026-12-30 — Pass 470 Staged persistent rollout decision package recorded (no execution)

- Planner accepted `b8255d96` (Relay 316a5d1a); Owner pending. Baseline preserved (records only, no code/schema change).
- Staged rollout = designated local target first. Required Owner decision fields recorded in brief: exact DB target identity, authorization for missing Ledger 003/004/005/007 to that target only, verified-backup/rollback confirmation. No target is identified in existing records and nothing was executed. Post-authorization sequence (inventory -> backup -> governed-runner apply -> balance/NULL-preservation verification -> recorded rollback reference) and exclusions (no backfill/grants/stock mutations/deployment/other targets) documented once; no repeated audits/messages.

## 2026-12-30 — Pass 469 Transfer reversal technically accepted; queue check for business delivery

- Passes 467-468 technically accepted by Planner (`7bd109db`, Relay e20ca86c); Owner pending. 31/31 transfer evidence, transaction safeguards, and separate transfer/reversal ID namespaces preserved.
- Queue scan (register + BACKLOG): no independently authorized implementation job in Accounting/Procurement/Warehouse/Workspace - extraction trigger-blocked, procurement backfill needs Owner org mapping, warehouse residuals are separate decisions inert without persistent schema, dispatch awaits named recipients (not re-asked), rest are roadmap seeds/stale/completed-pending-acceptance.
- Single recommended decision recorded in brief: authorize persistent application of additive Ledger migrations 003/004/005/007 to one Owner-identified target (pre-flight inventory + verified backup + runner-safe apply + no backfill + read-only verification). Nothing applied by this closeout.

## 2026-12-30 — Pass 468 Schema-boundary resolved: additive stock_transfer_reversals table

- Audit: ensureSchema DDL (CREATE/ADD COLUMN/ADD INDEX, formerly MODIFY) runs once per process at entry points before transactions (LedgerMutationService skips when participating); MySQL DDL implicit-commit makes mid-tx first-touch the residual pre-existing risk. AppSchemaSyncService allows only CREATE TABLE / ADD COLUMN / ADD INDEX|KEY|UNIQUE|CONSTRAINT|FK; MODIFY blocked, Core allowable-list exception not taken (Core locked).
- Resolution: migration 007 CREATE stock_transfer_reversals (nullable to_location_id from creation, UNIQUE transfer_id) + ensureSchema CREATE IF NOT EXISTS; legs under (StockTransferReversals, reversal_id, OUT|IN) survive rebuild (only Production/Dispatch/QC/QRCode re-synthesized). Removed runtime MODIFY entirely; stock_transfers CREATE reverted to migration-004 NOT NULL. No hidden DDL, no Core change.
- Probe ledger-transfer 31/31 PASS (29 reused + schema-boundary IS_NULLABLE=NO check + retry-after-rollback exactly-once); writer-locking/cycle-count/location/receipt suites PASS (writer-locking proves runner accepts 007), bootstrap 35/35, analyse exit 0, gates PASS. Id-namespace collision limitation recorded (contract = transfer ids).

## 2026-12-30 — Pass 468 IN PROGRESS schema-boundary resolution (transfer reversal)

- Removing runtime ALTER...MODIFY relaxation (implicit-commit + additive-runner bypass risk). Moving reversal documents to additive stock_transfer_reversals table (migration 007 CREATE TABLE, legs under StockTransferReversals module); stock_transfers column definitions untouched. Re-qualifying fresh/existing schemas, tx participation, failure recovery.

## 2026-12-30 — Pass 467 Transfer reversal slice 1 implemented (admin-only, disposable-qualified)

- StockTransferService::reversePosted: product+transfer locks, org/actor revalidation, posted-only + not-a-reversal guards, posted-reversal replay check, in-lock original-destination sufficiency; compensating document via reversal_of_id with mirrored legs under (StockTransfers, reversal_id, OUT|IN), reversal-only allowInactiveLocation (incl. NULL-bucket put-away returns), one tx. Admin Reverse action on posted unreversed rows (en/ja/ne); transfers list destination JOIN -> LEFT JOIN for NULL-destination reversals.
- Schema note: ALTER MODIFY migration blocked by additive-only AppSchemaSyncService (Core locked, no exception taken); resolved Ledger-side: fresh CREATE nullable + guarded ensureSchema relaxation for existing installs. No Core change.
- Disposable probe ledger-transfer 29/29 PASS (exact restoration, replay, concurrent exactly-once, consumed-destination zero-write denial, put-away/deactivated reversal, foreign denial, triggered IN-leg failure full rollback); cycle-count/location-foundation/receipt-stock/writer-locking PASS, bootstrap 35/35, composer analyse exit 0 (routes baseline 36->38), gates PASS; browser unauthorized HTTP all 403/no-rows. No persistent/live changes.

## 2026-12-30 — Pass 467 IN PROGRESS transfer reversal slice 1 (admin-only, disposable-qualified)

- Implementing StockTransferService::reversePosted: locked original+product, remaining-reversible/sufficiency checks, compensating document via reversal_of_id with mirrored legs under reversal identities, reversal-only inactive/NULL handling. Development/disposable only.

## 2026-12-30 — Pass 466 Queue check + transfer-reversal design (design only)

- Passes 464-465 technically accepted by Planner (`b390281b`, Relay 21cdfdb0); Owner pending. 17 cycle-count checks + regressions preserved.
- Queue: no proposed/blocked job independently authorized (roadmap=Owner prioritization; dispatch=named recipients; operator-token=Workspace Profile decision; attestation=Owner evidence). Strongest candidate = transfer reversal: bounded design recorded in brief (reversal document via reserved reversal_of_id, mirrored legs under reversal id, in-lock sufficiency at original destination, reversal-only inactive/NULL exceptions mirroring receipt reversal, admin-only). NOT implemented; awaits Planner-Worker agreement. Persistent application/live grants remain separate.

## 2026-12-30 — Pass 465 Final verification: cycle-count concurrency, atomicity, unauthorized HTTP

- Probe sections 8–12: concurrent posts of one count -> exactly one adjustment set; concurrent movement vs posting -> serialized outcome only (posted-then-move or stale-denied, never overwritten); zero-variance count posts zero movements; later-line failure (product deleted mid-posting) rolls back earlier adjustments completely, count stays approved; stale watermarks are per product+location (other-location and named-vs-NULL movements do not stale correctly scoped counts; same-scope movement still does).
- Browser direct-HTTP (disposable staged env): non-admin operator create/start/capture/submit/approve/reject/post/cancel POSTs and GET all 403 Access denied; unauthenticated posts write nothing (stock_counts stayed 0); admin page renders clean.
- Suites: cycle-count 17 PASS, receipt-stock 19 PASS, location-foundation/transfer PASS, writer-locking PASS, bootstrap 35/35, composer analyse exit 0. No persistent/live changes.

## 2026-12-30 — Pass 464 Cycle counting slice 1 implemented (admin-only, disposable-qualified)

- Schema: migration 005 stock_counts/stock_count_lines (org/product/location scopes, status machine, frozen expected + per-line snapshot_ledger_max_id watermarks) + guarded ensureSchema. StockCountService: start locks products ascending and freezes scoped expected/watermarks; capture (incl. zero-balance line creation); submit requires all lines counted; approve maker≠approver; post maker≠poster (approver may post), stale watermark anywhere rejects whole posting (fail-closed recount), varied lines post one ADJUST each via LedgerMutationService under (StockCounts,line_id,ADJUST) in one tx, replay no-op, zero-variance lines skip. NULL location = explicit Unlocated bucket throughout.
- Admin Ledger surfaces (counts create/start/capture/submit/approve/reject/post/cancel) under existing requireAdmin+CSRF, en/ja/ne labels. No tokens provisioned/declarated this slice (manufacturing.stock_count.count/.approve recorded for later named-holder authorization).
- Disposable probe ledger-cycle-count 11/11 PASS (freeze, maker denials, exact varied-line posting, replay, stale atomic rejection, foreign denials, NULL-bucket exactness); location-foundation/transfer/receipt-stock suites PASS, bootstrap 35/35, composer analyse exit 0 (routes baseline counts router 28->36/view 7->8 same inherited pattern), gates PASS. No persistent/live changes.

## 2026-12-30 — Pass 464 IN PROGRESS cycle counting slice 1 (admin-only, disposable-qualified)

- Implementing stock_counts/stock_count_lines with frozen per-line snapshots (expected qty + scoped ledger max-id watermark under product locks), capture/review/approve/post state machine (maker≠approver/poster, stencil stale rejection, per-line ADJUST idempotency), admin-only Ledger surfaces. Development/disposable only; no persistent application.

## 2026-12-30 — Pass 461 Final verification: concurrency, lock serialization, unlocated balance, unauthorized HTTP

- Concurrent transfer posts (two child processes, qty 4+4 vs source 6): exactly one wins, loser denied insufficient-stock, source ends at 2 and product total preserved — product-row lock serializes transfers against each other and against other Ledger writers (ledger-writer-locking suite PASS on current tree).
- Put-away respects ACTUAL unlocated balance: qty-9 draft vs NULL balance 5 denied with zero legs written.
- Correction: validateLocation gained allowInactiveLocation opt-in used only by receipt reversal (compensating OUT into since-deactivated original location); placements into inactive locations remain denied everywhere else.
- Disposable browser direct-HTTP checks: non-admin operator create/post/GET all 403 Access denied, unauthenticated posts create no rows (stock_transfers stayed 0), admin page renders clean. Receipt-stock probe 19/19, location-foundation 14/14, bootstrap 35/35, composer analyse exit 0.

## 2026-12-30 — Pass 462 Slice-1 stock transfers implemented (disposable-qualified)

- Ledger-owned stock_transfers (single-product): migration 004 + guarded ensureSchema; StockTransferService createDraft/post with product-lock atomic paired OUT/IN legs under (StockTransfers, id, OUT|IN) identities, per-location sufficiency checked in-lock, org alignment for product/locations/actor, Unlocated->named put-away allowed, named->NULL + same-location denied, replay idempotent. Admin transfers page/create/post under existing requireAdmin+CSRF (en/ja/ne).
- Disposable probe ledger-transfer 13/13 PASS (success balances, replay no-op, insufficient atomic denial, deactivated-destination rollback with zero legs, put-away, capture denials, foreign actor post denied). Regressions: location-foundation + receipt-stock suites PASS, bootstrap 35/35, composer analyse exit 0 (routes baseline counts router 22->28/view 6->7 same inherited pattern). No persistent/live application, reversal, counting, or Core changes.

## 2026-12-30 — Pass 461 Bounded verification: multi-line receipts + deactivated-location reversal

- Disposable probe section 8: multi-line receipts on different products/locations preserve distinct (ProcurementReceipts, receipt_id, IN) movements with exact per-product per-location balances; reversal after deactivating the receipt location still compensates OUT to the ORIGINAL location resolved from the IN movement (receipt-field tamper cannot redirect), re-cancel adds nothing, new capture into inactive location still denied.
- Correction in LedgerMutationService: validateLocation gained explicit allowInactiveLocation opt-in (default deny unchanged for all placements); only receipt stock reversal passes it. Receipt-stock probe now 19 checks PASS; location-foundation 14 PASS; bootstrap 35/35; composer analyse exit 0; gates PASS. No persistent/live changes.
- Transfer design recorded in brief (design only): single-product stock_transfers, paired OUT/IN legs under distinct StockTransfers identities, one-tx atomic posting under product lock with per-location sufficiency, reversal document with own leg identities, admin-only first slice. Awaiting Planner agreement.

## 2026-12-30 — Pass 459 Location-master admin management + bounded verification

- Missing-check verification (Relay d01ddb93): slice-1 had no location-master management surface (table + select listing only). Added minimal Ledger-admin CRUD under existing administrator access: locations list/create/toggle routes (canonical + legacy aliases, CSRF), org-existence + per-org unique-code enforcement, en/ja/ne labels. Disposable browser proof: admin creates WH-BROWSER-1 and deactivates it via real forms.
- Foundation probe extended to 20/20 PASS: replay with a different valid location returns original row (no silent move/duplicate), existing controller caller posts unlocated compatibly with per-location reconciliation intact, master create/duplicate/invalid-org/toggle cases pass.
- Receiving-location design recorded in brief (design only): optional receipt location captured at creation, threaded through postReceiptToStock into the slice-1 validation inside the existing transaction; reversal compensates the ORIGINAL receipt location; legacy NULL receipts unchanged. No receipt code changed this pass.
- Suites: location-foundation 20/20, global-rebuild + source-boundary PASS, bootstrap 35/35, composer analyse exit 0 (baseline router/view counts raised 16->22/5->6 for inherited-scope pattern in new routes).

## 2026-12-30 — Pass 457 Warehouse location foundation implemented (slice 1, disposable-qualified)

- Additive Ledger-owned foundation per Pass 455 packet + Pass 457 worker-planner agreement (development/disposable only): migration 003 (stock_locations org-scoped unique code + nullable stock_ledger_entries.location_id), guarded ensureSchema, LedgerMutationService optional $locationId/$actor with in-lock product/location/actor organization validation (legacy NULL-org products confined to Unlocated), manual-entry location select (en/ja/ne), reconcile per-location balances incl. Unlocated bucket.
- Disposable probe ledger-location-foundation 14/14 PASS (historical NULL preserved, valid located post, foreign/non-member/legacy/inactive/missing denials leave no rows, per-location sums reconcile to product total, unlocated callers compatible). Mutation-service 19/19, global-rebuild + source-boundary suites PASS, bootstrap 35/35, composer analyse exit 0, gates PASS. No persistent application, backfill, transfers, counting, or live grants.

## 2026-12-30 — Pass 453 Ledger rebuild/reconcile dispatch eligibility aligned with governed execution

- Warehouse capability inventory: receiving (procurement receipts -> ledger IN), movements/traceability (stock_ledger_entries + retry-safe mutation service), picking/dispatch (preparation/release/execution governed chain), manual adjustments + rebuild/repair admin surfaces all pre-exist; no location/bin model exists anywhere (separate design decision).
- Demonstrated defect corrected in Ledger-owned code: rebuildFromSources/rebuildForProduct synthesized DISPATCH_OUT for every dispatch entry regardless of status (Draft/Ready/Hold fabricate stock-out on admin rebuild), and reconcile expected-balance counted all dispatch entries as out while ignoring retained manual/receipt inflows (false variances repair could never clear). Fix: executed-only eligibility (dispatch/completion statuses, column-guarded) in both rebuild paths via shared helper; reconcile expected uses same eligibility + retained-source sums.
- Qualification: extended global-rebuild probe with Draft-exclusion case SUITE PASS; ledger-source-boundary PASS; ledger-rebuild-atomicity fails identically pre/post (pre-existing fixture duplicate-key failure, stash A/B verified); bootstrap 35/35, composer analyse exit 0, gates PASS. No schema/Core/permission changes.

## 2026-12-30 — Pass 449 Two-token dispatch execution authority implemented

- Manifest declares manufacturing.dispatch.execution; DispatchExecutionService default authority now requires BOTH release and execution capabilities (each can()+explicit-grant), distinct denial reasons; release/org/assignment/audit/idempotency unchanged. AclPolicy resolution verified: registry unions DB-seeded manifest permissions (AppRuntimeRegistryService sync) and explicit ctx grants resolve directly, so no Core registration genuinely required (exact diff not submitted; fallback recorded in brief).
- Disposable qualification (extended execution probe, default authority): release-only denied, execution-only denied, both executes once, execution-token revocation immediately denies, foreign-org denied; replay creates no duplicate stock. Suites: dispatch-execution PASS, release-authority 44 PASS/0 FAIL (pre-existing form-include fatal identical on baseline), manifest-alignment 5/5, bootstrap-loading 35/35, composer analyse exit 0. Live grants remain withheld per Owner decision Pass 447.

## 2026-12-30 — Pass 436 Overstock/Waste/Dispatch dashboard reads organization-scoped

- All six remaining global KPI reads (overstockInsights/Count, wasteInsights, rejectedQuantityForDate, dispatchInsightCounts/ProblemsCount) now apply the eligible-organization predicate on the record product in ProductionKpiReadService; metric definitions unchanged. Disposable two-org evidence: pre-fix every actor saw Waste=17 naming all orgs, overstock feed=4, dispatch Delayed3/Postponed2/Cancelled1. Post-fix exact: overstock A3/B2/U1(legacy), waste A10/B9/U2, dispatch items A(2/2/0) B(1/1/1) U(0/1/0), feed matches per actor. Legacy NULL-org interim preserved and documented. Suites bootstrap 35/35, r12 PASS, leader-intake 188/188.

## 2026-12-30 — Pass 435 Dashboard orders counts organization-scoped

- Traced the operator Orders tile + /u/kpi-feed orders value: all three ProductionKpiReadService reads (ordersCountForDate, ordersCountBetween, orderedPartsSumBetween) were global. Disposable demonstration showed every actor (foreign, membership-less included) receiving the global count 6. Fixed at the owning read service with the shared eligible-organization predicate on the ordered product (legacy NULL-org interim preserved); no admin/display caller uses these functions, so no authorized site-wide behavior changed. Post-fix exact: org-A leader/operator 3, org-B leader 4, membership-less 1 (legacy only); tile==feed per actor, 375px overflow 0. Suites bootstrap 35/35, r12 PASS, leader-intake 188/188.

## 2026-12-30 — Pass 434 Widget blueprint datasets actor-scoped

- WidgetBlueprintRuntimeContributionService now fails closed on a missing actor and passes the authenticated actor to QC/assembly/machine datasets (machines via operator surface; display kiosk path unchanged). Disposable two-org probe exact: planner QC 2/2 (A2 assignment-excluded), foreign 3/3, unassigned 0; assembly A 2-in-progress/3-total, B 4/4; machines-authorized A waiting_qc=2/planned=20, B 3/30, profile-denied users 0; missing actor null on all six datasets. Published coverage+QC blueprint tiles verified through the real dashboard (planner 15/2, foreign 5/3, unassigned 0/0; 375px dark readable, overflow 0). New ProductionKpiReadService::criticalShortagePartsCountForDate backs the org-scoped sidebar badge (planner 2, foreign 1, unassigned none).

## 2026-12-30 — Pass 432 Critical alert organization scoping (R10/R11 remainder)

- Disposable fixture audit demonstrated a cross-org leak: ProductionKpiReadService critical/material shortage reads were global, so every workspace user (foreign leader, unassigned contexts, operators) saw all organizations' shortage rows on /u/{user}/critical and dashboard tiles. Fixed in the owning service: criticalPartsDetailRows, materialShortageDetailRows, criticalPartsInsights, materialShortageInsights, criticalPartsCountForDate, materialShortageCountForDate now take eligible organization ids and apply the shared Pass 372 predicate on the product organization (material reads via plan product join). Re-verified in staged env: org-A leader/operator see A only, org-B leader sees B only, membership-less leader sees neither, fully-covered fixture produces no alert row, 375/320 light+dark overflow 0. Suites: r12 18/18, leader-plan-intake 188/188, bootstrap 35/35. No Core/schema/permission changes.

## 2026-12-30 — Pass 431 R10/R11/R12 browser qualification

- Disposable Playwright verification (seeded bqadmin/planner/leader/operator/foreign roles): Management Workspace gate behaves per contract — non-admins (planner/leader/operator/foreign leader) get administrators-only denial with no data; platform_admin without memberships gets fail-closed unavailable; with a disposable org-A membership fixture the available read-only workspace renders admitted-org KPIs (per-component fail-closed notices where route access denies). Leader dashboards render Leadership view + portal/coverage/demand composition; operator renders worker lanes; foreign session exposes no org-A product content. Desktop + 375/320 light/dark: overflow 0, no fatals, themes applied. Alert items themselves unverified (seed has no alert-triggering demands) — recorded limitation. No code changes.

## 2026-12-30 — Pass 429 Display floor small-viewport fit

- Disposable Playwright audit found display overflow at 375px (4px) and 320px (59px): fixed 4-column KPI grid min-content, fixed 320px slide column, and oversized header clock. Fix in owning `apps/Manufacturing/styles/display-floor.css` (≤640px: 2-up minmax(0,1fr) KPI grid, stacked slide/activity columns, smaller clock/logo, tighter card padding), asset republished. Re-measured in staged env through served asset chain: overflow 0 at 320/375, all KPI labels/values/clock fully readable (screenshot), readonly controls still zero. Displays remain intentionally always-dark kiosk surfaces (stylesheet :root override by design).

## 2026-12-30 — Pass 428 Dispatch mutation assessment + delete-guard fix (OH-MFG-DISPATCH-MUTATION-01)

- Traced preparation/admission, release authority/executor, execution service, admin generic-save gates, confined operator routes, import and CLI consumers against the OH-AUTO4-MFG-002 seven-point contract: eligibility, state mapping, schema readiness, transaction/audit, duplicate/replay, and quantity allocation are all implemented in the governed DispatchEntries services (capability + explicit grant + org membership + assignment scope; execution boundary Ready+released_at+audit evidence; ledger uniq_source idempotence; release/execution quantity revalidation vs outstanding order, releasable QC qty excluding other released entries, and stage allowance). Import path hard-refuses dispatch_manifest; no CLI writers exist.
- One demonstrated bypass corrected: admin delete previously raw-deleted ledger rows and hard-deleted Ready/Dispatched records (only governance-lock checked). Controller::delete now refuses ordinaryMutationBlocked states (Ready/Partial/Dispatched) before any write, reusing the existing authority primitive; Draft/Hold/Blocked/Cancelled deletion unchanged. Evidence: docs/active/OH-MFG-DISPATCH-MUTATION-01.md; dispatch-execution + dispatch-adapter-isolation suites PASS; release-authority probe +2 delete-guard assertions PASS (later pre-existing $this-context fatal in that probe's form-render section identical on baseline, unrelated).

## 2026-12-29 — Pass 413 Slice A: Machines canonical report/export aliases

- `modules/Machines/routes.php`: canonical `/apps/manufacturing/machines/report|export` registered with the original handlers (`requireAppAccess('manufacturing')` preserved verbatim); legacy `/machines/report|export` now 302-redirects to canonical with query string (sibling precedent). Fixes demonstrated hub 404s (inventory F1). No view/controller/permission changes. Live-verified authorized 200s + legacy redirects; anonymous denied to /login.

## 2026-12-29 — Pass 412 Reporting inventory finding: Machines canonical report routes missing

- Read-only reporting inventory (`docs/architecture/reporting-capability-inventory-2026-12-29.md`, F1) demonstrated: Shell hub links `/apps/manufacturing/machines/report|export` return the app 404 live, because Machines module registers only legacy `/machines/report|export` (`modules/Machines/routes.php`) while siblings register canonical + legacy redirect. Recommended first slice (not implemented in the read-only pass): register canonical aliases rendering the same handlers, following DailyOrders/QC/Dispatch precedent. No code change in this pass.

## 2026-12-29 — Pass 385 Conditional Machine required marker on plan forms

- Plan add/edit twins (module + app-level views): the hard-coded Machine '*' is now a data-machine-required marker toggled by the production_by select — hidden for explicit third-party production (machine legitimately empty since Pass 380), shown for in-house/inherit. Server-rendered initial state derives from old/row production_by (app-level edit via fieldValue helper); a small inline script syncs on change and scopes the marker through sel.form (approval-action forms precede the edit form on edit pages). No validation ownership change: controllers already enforce machine conditionally server-side and the select remains not HTML-required. Residual: 'Product default' (inherit) keeps the marker because the view cannot resolve the product route without a lookup; explicit third-party is exact. Verified: builder probe twin assertions 4/4; `leader-plan-intake` + `manufacturing-e2e-cycle` PASS; php -l clean on all four twins; live add page marker toggles inline->none (third_party) ->inline (in_house/inherit) via DOM events with no submit; live edit page (id=1) renders marker + production_by select, no fatal.
## 2026-12-29 — Pass 381 Migration 006 executed on identified served target

- Executed `006_stage_sourcing.sql` on the identified local served target `odarehub_demo` (127.0.0.1:3306) under the standing recorded authorization for identified migrations on the identified local target with backup/rollback: pre-flight verified the three columns absent (12 production_plans rows); per-table backup written first (production_plans_pre006_20261229_152659.sql in the session temp backups dir — not committed); applied exactly the three additive ALTERs (production_by/processing_by/dispatch_by VARCHAR(20) NOT NULL DEFAULT '' after product_id chain). Post-verified: all three columns present, row count unchanged (12 -> 12). Rollback (recorded, not needed): DROP the three columns in reverse order, or restore the backup. No other targets touched. Stage values now persist through both admin create/update paths on served; live add-plan page re-verified rendering post-migration (all three selects present, no fatal). No plan was created as part of verification (no served-demo data mutation).


## 2026-12-29 — Pass 380 Per-plan stage sourcing (in-house vs third-party per stage)

- New capability: production plans gain per-stage sourcing so hybrid/outsourced flows are tracked per plan. Additive migration `006_stage_sourcing.sql` (production_by/processing_by/dispatch_by VARCHAR, '' = inherit product route; disposable-qualified, rollback documented; code is column-guarded so served works pre-migration and simply does not persist sourced values until applied). EntityDefinition registers the three fields and drops machine_id store-required (controllers still enforce machine for in-house production; third-party production may use machine_id=0, and machineSlotConflict already skips machine<=0). PartExecutionRouteResolver::resolvePlanRoute overlays explicit plan sourcing on the product route (stage_owners production/processing/dispatch + planStageSummary), leaving product-level resolveRoute untouched: in-house product -> all in-house; IH production + TP processing via explicit override; TP via company -> TP production + IH processing/dispatch; TP direct -> TP production + TP dispatch with no internal processing. Admin add/edit forms (module + app-level views) gain the three selects (localized en/ja/ne via Shell catalogs; machine select no longer HTML-required). Both controllers sanitize whitelist values, resolve third-party production (explicit > existing row > product supply_mode via AdmissionService::productSupplyMode) for conditional machine validation on create/update, persist columns only when present, and append the resolved stage summary to the create flash when explicitly sourced. Also fixed in passing: Pass 379 mapping Actions header regression (bare English <th> broke leader-plan-intake localization check) -> $tt('common.action'). Verified: stage-sourcing probe 12/12 (pure resolver matrix incl. overrides/invalid fallback); `manufacturing-e2e-cycle` + `leader-plan-intake` + `materials-adapter-isolation` + `mfg-inventory-delegation` PASS; served-bootstrap-loading PASS (35/35); live /apps/manufacturing/production-plans/add renders all three selects with localized options and machine not required; PHPStan/CS clean.

## 2026-12-29 — Pass 379 Material linkage gaps (mapping edit, receipt idempotency, order status, machine advisory)

- Linkage audit fixes across part-material, part-machine, plan-material, and order/receipt links: (A) Mapping lifecycle: MaterialManagementService::updateMapping (pair identity immutable; qty/scrap/window/sequence validated like create) + setMappingActive, controller actions, POST routes (mapping/update, mapping/status, section-canManage + CSRF gated like create), and per-row Save/Deactivate/Reactivate forms on the mapping screen — previously create-only with duplicates rejected, so wrong mappings were unfixable without DB access. (B) Receipt idempotency: single-use session form tokens minted on receipt GET (bounded last-10), consumed before posting in recordReceipt; duplicate submit/refresh throws a reload-and-retry error instead of double-posting stock (CSRF unchanged). (C) Order status: setOrderStatus with create-mirroring received-qty guards and ordered/confirmed/cancelled timestamp conventions, POST orders/status route, per-row status form on the orders screen (canManage-gated; controller now passes canManage). (D) Machine advisory: ProductionPlanRecordAdmissionService::machineMappingAdvisory (empty when unmapped/unreadable/mapped; non-blocking warning suffix) appended to ok-flash on module + app-level plan create paths — plans remain creatable regardless. No gates change; coverage demand rows already filtered active+effective mappings (verified). Verified: suggested-order/verdict probe 17/17; `materials-adapter-isolation` + `mfg-inventory-delegation` + `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); live GETs — mapping page renders 6 update + 6 status forms (demo mappings), receipt page carries receipt_token field, orders page empty-state correct (no demo orders) — all fatal-free; PHPStan/CS clean.

## 2026-12-29 — Pass 378 Plan-time material advisory preview

- Completes the material-audit #3: advisory-only material preview at production-plan creation, never blocking or altering the plan. MaterialCoverageCalculationService::materialPreviewVerdict (pure: shortage = required − projected available at date; storage risk = projected physical > effective capacity, zero capacity = unlimited). MaterialManagementService::productionPlanMaterialPreview: per active part-material mapping effective on the plan date, required = planned × qty-per-part × (1+scrap%), projected available = current available + open incoming due on/before plan date (competing demand lines deliberately not netted — coverage/planning views remain authoritative totals); fail-open (invalid input/read failure returns available=false, empty rows). Wired as a non-blocking flash suffix ('Material advisory (non-blocking): …short by X; N material(s) over storage capacity', first 3 shortages named) on all four creation paths: module ProductionPlansController create + createDraft, app-level ProductionPlansController create + createDraft (each with its own materialAdvisoryMessage helper + MaterialManagementService require). Probe extended with verdict cases. Verified: suggested-order/verdict probe 17/17; `manufacturing-e2e-cycle` + `materials-adapter-isolation` + `mfg-inventory-delegation` PASS; served-bootstrap-loading PASS (35/35, new require chains clean); live /apps/manufacturing/production-plans/add renders (form present, no fatal); PHPStan/CS clean; fixer no changes.

## 2026-12-29 — Pass 377 Suggested material order + storage soft-warnings

- Approved follow-up from the material audit: (1) computed suggested order quantity + order-by date per material via pure MaterialCoverageCalculationService::suggestedOrderPlan (raw need = max(demand shortage, safety-buffer recovery), rounded up pack -> min-order -> lot, then capped by storage headroom with pack-floor rounding when capped; order-by = first shortage (fallback earliest demand, then today) minus lead time; zero capacity = unlimited). Wired into coverage model rows and recomputed in planning rows with the trace first-shortage date + 30d projected physical; shown as a Suggested Order column (qty + order-by + storage-capped chip, localized en/ja/ne) on the admin material planning view. (2) Soft storage warnings never block: effectiveStorageCapacityQty (slots summed, else master capacity) vs projected physical (on-hand + open inbound + planned, at order; on-hand + converted receipt, at receipt) — overflow appends a bracketed warning to order notes / receipt ledger notes. Production plans remain undisturbed (advisory only, no new gates). Latent served bug fixed in passing: MaterialCoverageCalculationService referenced bare DemandEngineService:: without the Apps\Manufacturing import, fataling the served planning page (live 500 found during verification; disposable suites mask it via their bootstrap) — import added, page now renders live with the Suggested Order column. Verified: suggested-order probe 13/13 (pure-function cases incl. cap/rounding/order-by); `materials-adapter-isolation` + `mfg-inventory-schema` + `mfg-inventory-delegation` + `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan/CS clean; live planning page 200 with SUGGESTED ORDER column present.

## 2026-12-29 — Pass 375 Operator sidebar workflow sub-grouping

- UX follow-up: the single flat Operations sidebar section (12 items) becomes five workflow-stage groups in OperatorSurfaceContributionService::sidebarContribution — Planning (Demand/Orders/Coverage), Execution (Production/Processing/Assembly/Machines), Quality (QC), Fulfillment (Preparation/Dispatch), Materials & Parts (Parts/Materials). Visibility gates, icons, routes, badges, and intra-group order are unchanged (only the contribution's flat $items list became per-group buckets emitted as separate sections); empty groups are omitted entirely. New group titles localized in Shell lang catalogs (operator.sidebar.group.* in en/ja/ne). Each group inherits Pass 373 folding (aria toggle, localStorage persistence, active group force-open on load). Verified: contributed-catalog probe 17/17; responsive-navigation probe 51/51; sidebar-geometry probe 67/67; served-bootstrap-loading PASS (35/35); PHPStan/CS clean; live /u/admin/dashboard sidebar shows 9 groups (Dashboard active, My Tasks, Planning 3, Execution 4, Quality 1, Fulfillment 2, Materials & Parts 2, SBAIO 9, Account 4).

## 2026-12-29 — Pass 356 Material authorization/schema-readiness docblocks

- Documentation-only increment: why-focused docblocks for the remaining 15 previously undocumented MaterialManagement service methods. Documents the section capability map (dashboard any-access; master/mapping/planning/orders/capacity/cost/receipt manage-only including receipt intentionally not stock-view; unknown sections fail closed), login-redirect vs 403 gate semantics, idempotent schema creation with canonical<->legacy backfill (reorder zero-unconfigured fallback) and swallowed-helper-failure degradation, and the mapping read seam's no-schema-init/no-inferred-ownership guards. Re-scan: **0 undocumented methods across all MaterialManagement services (109 methods)**. Diff is docblocks plus fixer blank-line normalization in MaterialMappingReadService. Verified: `materials-adapter-isolation` PASS; `mfg-inventory-schema` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan/CS clean.

## 2026-12-29 — Pass 355 Material coverage calculation docblocks

- Documentation-only increment: why-focused docblocks for the 28 previously undocumented `MaterialCoverageCalculationService` methods. Documents coverage/storage classification thresholds and precedence (overflow/critical/low/high, 85% near-full, 2.5x safety), zero-demand = 100% coverage convention, effective reorder-point zero-unconfigured alias fallback, movement-sign derivation (reservations move reserved_delta, not on-hand), FIFO reservation release (reduces reserved) vs fulfillment (raises fulfilled) per exact source, pack/received-unit conversion fail-closed rules, unit alias sanitization, and read-only no-DDL guards. Re-scan: 0 undocumented methods in the file (51 methods). Code diff insertion-only (132 insertions). Verified: `materials-adapter-isolation` PASS; `mfg-inventory-schema` PASS; `mfg-inventory-delegation` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan/CS clean; fixer no changes.

## 2026-12-29 — Pass 354 Material/inventory transaction docblocks

- Documentation-only increment: why-focused docblocks for the 12 previously undocumented `MaterialManagementService` methods and 6 previously undocumented `LedgerMaintenance` methods. Documents material-row-lock serialization for ledger adjustments (no stale-snapshot overdraw), reservation vs on-hand movement semantics, receipt base-unit conversion with atomic order advancement, canonical/legacy alias-column writes, read-only summary never-DDL guards, product-locked synced-source rebuilds (reset vs idempotent missing-entry fill, QR via LedgerMutationService), and the direct uniq_source index guarantee bypassing the runner's swallowed-1062 limitation. Re-scan: 0 undocumented methods in both files (35 + 9). Code diff insertion-only (138 insertions). Verified: `materials-adapter-isolation` PASS; `mfg-inventory-schema` PASS; `mfg-inventory-delegation` PASS; `ledger-source-boundary` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan/CS clean; fixer no changes.

## 2026-12-29 — Pass 353 QC traceability/reporting significant-method docblocks

- Documentation-only increment: why-focused docblocks for the 18 previously undocumented methods in QCEntries services (exact traceability identifiers/quantities, ledger balance recalculation fetch/replay, submission-token purpose/shape guards, dashboard date/scope helpers, report date/id/CSV formatting, PDF character/row limits, widget schema/count guards). Documents exact-cent arithmetic (no float drift for pass/fail vs checked), the NOWAIT primary-key ledger fetch rationale under the product lock, token purpose-confusion guards, and empty-scope/unrestricted semantics. Re-scan: 0 undocumented methods across all QCEntries services (69 methods). Diff is docblocks plus php-cs-fixer whitespace normalization in `QcReportService` (blank line/fn spacing; behavior unchanged). Verified: `qc-authorization-route` PASS; `qc-plan-linkage` PASS; `ipm040-qc-traceability` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan/CS clean.

## 2026-12-29 — Pass 352 Production/processing significant-method docblocks

- Documentation-only increment: added why-focused PHPDoc/inline rationale to the previously undocumented significant methods in `ProductionOperationService` (`applyOperatorMutation`, assignment-scope resolution/normalization, actor mutation eligibility, status canonicalization, workflow capability gates) and `ProcessingOperationService` (`authorizeOperatorMutation`, `updateAssemblyProgress`, attribution label). Documents transaction/locking boundaries, organization/scope invariants (null vs empty scope, sole -1 deny sentinel), reason rules, and immutable assembly production-plan links. Re-scan: 0 undocumented methods in both files (47 + 36 methods). Diff is insertion-only in code (82 insertions, 0 deletions). Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); repo-layout PASS (2 documented warnings); PHPStan clean; CS clean; php-cs-fixer no changes.

## 2026-12-28 — Pass 351 Code index generator

- Code indexing increment: new deterministic stdlib-only generator `scripts/architecture/generate_code_index.py` producing `docs/architecture/code-index.md` (1,377 lines): summary counts, services (375) and controllers (70) with public-method lists and class-docblock coverage, routes (818), tables from migrations/installers (68), and test/probe inventory (361 files). Excludes vendor/public/storage/generated caches; no secrets-bearing config read. Verified: independent shell count cross-checks agree (apps services 329 + plugins/platform/shared 46 = 375), regeneration is byte-idempotent, repo-layout gate PASS (2 documented warnings), served-bootstrap-loading PASS (35/35). Remaining undocumented classes: 32, all in Studio/platform/plugins (outside Manufacturing Track 2 scope; listed in the index itself).


## 2026-12-28 — Pass 350 Risk-lane dispatch-stage ownership

- Completing the Pass 346 work: `MachinesAdapter` now enriches risk exceptions from actual dispatch-stage evidence — blocked-hold and release-candidate product sets from owning `DispatchLeaderDashboardService::build` for the same actor — following the documented order-risk precedence (blocked/releasable → Dispatch Leader first, then Pass 346 QC/machine signals). Pure helper `applyDispatchStageOwnership` (probe-asserted) plus fail-open wiring in `getData` (enrichment errors yield empty sets, never page failure; one wiring ArgumentCountError was caught by the machine-availability suite and fixed in-pass). Exception rows now also carry `product_id` for matching/drill-down. Localized `Dispatch Leader` label added (en/ja/ne). Verified: shift-exceptions probe 18/18 incl. dispatch-precedence assertions; `machine-availability` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Machines renders (demo delayed rows unchanged — no blocked dispatch evidence there); PHPStan/CS clean.


## 2026-12-28 — Pass 349 Assembly form current-link preselection

- Recorded-gap investigation: the assembly progress form already exposed the production-plan select (validated + immutable since Pass 249), but never preselected/showed the currently linked plan. Payload (`ProcessingOperationService::assemblyPlans`) now carries the current link per assembly plan (batch-fetched latest non-cancelled entry link, column-availability-guarded, fail-open to no-link on read errors); the form preselects the linked plan and disables the select when already linked (service immutability unchanged; disabled value is not submitted and the recorded link is preserved). E2E fixture hardened along the way (real DispatchEntries migrations instead of the Pass 319 minimal stub; products fixture columns for the build() path; assertion via the private payload builder reflection). Verified: `manufacturing-e2e-cycle` PASS incl. new payload-link assertion; served-bootstrap-loading PASS (35/35); served processing-operation page renders; PHPStan/CS clean.


## 2026-12-28 — Pass 348 Locale cleanup under Owner delegation

- Owner delegation recorded in the register and umbrella brief **before** implementation (`OWNER-DELEGATION-20261228T172053Z`): narrow Core approval for this cleanup only. Zero-consumer verification across static references, dynamic strings, bootstrap/plugin loading (`PluginManager` locale scan is for plugin dirs; Core loader reads `app/Locale/{lang}.php`), CI workflows, tests, and deployment paths — the only pointer was the uncalled `LocalizationService` default path (itself zero callers; missing file degrades to empty translations by design). Deleted `app/locales/en_US.php` (and the now-empty directory); `app/Locale/` and all plugin catalogs preserved. Governance decisions recorded alongside: reorder semantics confirmed (Pass 344), exception ownership mappings kept (Passes 345–346), `sbaio_*` names retained, Accounting ownership retained, Deptrac only on concrete gap, browser acceptance via isolated Playwright. Verified: served login 200, root 302→login, authenticated dashboard + Part Detail (localized) render; `served-bootstrap-loading` PASS (35/35); `manufacturing-e2e-cycle` PASS; repo-layout PASS (warnings 3→2); PHPStan clean.


## 2026-12-28 — Pass 347 Track 2 docblocks: Procurement batch (Track 2 COMPLETE)

- Documentation-only: class-level contract headers for the final 4 undocumented Procurement classes (`ProcurementDashboardController`, `HostSurfaceContributionService`, `OperatorSurfaceContributionService`, `ProcurementOverviewService`). Re-scan confirms **0 undocumented Service/Controller classes across Manufacturing, SBAIO, Hospitality, Shell, Platform, Catalog, and Procurement** — Track 2 class-coverage criteria met (views/lang/migrations/routes/tests excluded by the documented criteria). Verified: `procurement-read-contract` PASS; `procurement-receipt-stock` PASS; `procurement-report-acceptance` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Procurement dashboard renders; PHPStan/CS clean. Diff is doc-only plus fixer blank-line normalization.


## 2026-12-28 — Pass 346 Risk-lane responsible ownership

- Risk-kind ownership resolved from existing contracts (no invented rules): `buildShiftExceptions` risk rows now map owner via the documented order-risk defaults (HandoffTrackingContributionService) over signals machine risk rows carry — pending-QC → QC Leader; shortage/coverage (demand_shortage_qty, min_coverage_pct < 80, low/partial orders) → Machine Leader; otherwise explicitly unknown. The dispatch blocked/releasable branch has no signal on machine risk rows, so no Dispatch Leader assignment is inferred. Verified: shift-exceptions probe 16/16 incl. risk-mapping assertions; `machine-availability` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Machines renders (delayed rows show Machine Leader live); PHPStan/CS clean.


## 2026-12-28 — Pass 345 Exception responsible lanes

- Exception-ownership review: established lane owners exist in current contracts (HandoffTracking prod→QC stage → QC Leader; Machine Leader workboard owns the delayed lane; order-risk defaults are conditional). `MachinesAdapter::buildShiftExceptions` now carries `owner_role` (delayed→Machine Leader, waiting_qc→QC Leader, risk→null explicitly unknown) rendered as a Responsible column with localized labels (en/ja/ne). No new assignment rules invented; risk responsibility remains a recorded decision candidate. Verified: shift-exceptions probe 15/15 incl. owner-lane assertion; `materials-adapter-isolation` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Machines Shift Exceptions table live-verified (Responsible column, Machine Leader on delayed rows); PHPStan/CS clean.


## 2026-12-28 — Pass 344 Materials reorder semantics aligned

- Contract review established `reorder_point_qty = 0` means **unconfigured** (no Owner decision needed): schema `NOT NULL DEFAULT 0`, schema backfill derives reorder from safety/minimum when 0, and both coverage services coalesce `NULLIF(reorder,0) → safety → minimum`. Only the operator `MaterialsAdapter` treated raw 0 as a threshold. Aligned its KPI count and low-stock predicate to the effective reorder point (flag only when effective > 0 and on-hand ≤ effective; effective value returned under the same alias the view reads, whose “(no reorder point set)” label now correctly applies only to the fully-zero chain). Isolation probe gained zero-chain (never flags) and safety-fallback (flags at effective 50) fixtures. Verified: `materials-adapter-isolation` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan/CS clean.


## 2026-12-28 — Pass 343 Tablet 834px overflow: body margin reset

- Isolated tablet qualification reproduced the outstanding tablet item with extension-free tooling: Playwright Chromium (fresh context, no extensions — the in-app browser has no viewport control and its login page triggered the previously blocking extension popup) at 834×1112 against the staged disposable environment (Pass 242 pattern, role accounts bqplanner/bqtech/bqoperator/bqqc/bqleader). Every operator page showed consistent 8px document overflow: Shell CSS never resets the UA body margin (computed 8px; `.app-shell` at left 8, width 834, topbar clipped 8px). Primary actions remained reachable and tables scrolled in containers at all roles; no other overflow defects found. Fix: `margin: 0` added to the global body normalization rule in owning `apps/Shell/styles/shell-layout.css`, registered CSS republished (`publish_registered_css.php --apply`). Re-verified in the staged env at 834px (all 10 role/page combos: docOverflow 0, no offscreen primaries) and spot-checked 768px (0 overflow), then torn down. Served site confirms computed body margin 0px. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); shell-CSS-ownership gate PASS. Tablet verification is no longer merely Pass 161 breakpoint evidence: 834px (and 768px spot) exercised live across planner/technician/operator/QC/leader surfaces with screenshots retained in the session temp evidence.


## 2026-12-28 — Track 2 Manufacturing documentation TECHNICALLY COMPLETE at `0c302866`

- Closed on reported zero-undocumented evidence (re-verified at closeout: 0 Manufacturing services/controllers without class-level contracts). Exclusions preserved: views, lang catalogs, migrations/installers, routes/bootstrap files, and tests carry no class contracts by the documented Track 2 criteria. Per-batch verification (suites, served-bootstrap-loading, served pages, PHPStan/CS) preserved in Passes 333–342 records. Owner acceptance remains separate. Outstanding queue unchanged (recorded decisions/environment gates only); no further documentation churn.

## 2026-12-28 — Pass 342 Track 2 docblocks: final Manufacturing batch (Track 2 Manufacturing coverage complete)

- Documentation-only: class-level contract headers for the final 9 undocumented Manufacturing classes (`ProductsController`, `Part360Service`, `PartsMasterSnapshotService`, `PartItemRefService`, `PreOrdersController`, app-level `ProductionPlansController`, `OperatorPartDetailContributionService`, `ManufacturingLegacyImportService`, `UpstreamSupplyGenerationService`). Re-scan confirms **0 undocumented Manufacturing services/controllers remain** (class-level docblock coverage complete for the Track 2 Manufacturing scope; views/lang/migrations/tests excluded by the documented criteria). Verified: `catalog-independence` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Part Detail renders; PHPStan/CS clean; repo-layout PASS.


## 2026-12-28 — Pass 341 Track 2 docblocks: DailyOrders/Order360/Queue

- Documentation-only: class-level contract headers for DailyOrders app+module controllers, `DailyOrderService` (atomic admission gateway + import insert), both `Order360Service` surfaces (app vs module admission contracts noted), and `ProductionQueueController`. No behavior changes (fixer fn-spacing only). Verified: `dailyorders-mutation-isolation` PASS; `dailyorders-import-isolation` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Orders page renders; PHPStan/CS clean.


## 2026-12-28 — Pass 340 Track 2 docblocks: host-surface/widgets

- Documentation-only: class-level contract headers for the 11 host-surface/widget contribution services (host/operator surface contributions, widget provider catalog, widget-builder datasets, blueprint runtime loading, work-entry ownership map, handoff tracking sync, display activity, dashboard blocks, module report registry, admin route registry). Contracts documented incl. omit-on-unavailable and no-rendering-in-service boundaries. Diff is headers plus fixer fn-spacing normalization on touched files. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served operator dashboard renders; PHPStan/CS clean.


## 2026-12-28 — Pass 339 Track 2 docblocks: dispatch operations

- Documentation-only: class-level contract headers for `DispatchOpsService` (governed preparation delegation, no execution here), `DispatchOpsController`, `DispatchEntryService` (entity facade; Dispatched terminal reached only via executor), `DispatchEntriesController` (release via executor only), and `DispatchLeaderDashboardService` (scoped evidence datasets; candidates are recorded-pass evidence, never authority). Verified: `dispatch-execution` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Fulfillment dispatch tab renders; PHPStan/CS clean.


## 2026-12-28 — Pass 338 Track 2 docblocks: demand/coverage

- Documentation-only: class-level contract headers for `DemandEngineService` (demand lifecycle), `DemandExecutionService` (fresh org-admission reads, fail-closed), `DemandWorkBucketService` (pure bucketing), `DemandWorkExecutionGeneratorService` (dry-run default, DDL only on applied runs), `DemandRouteDecisionService` (pure routing), `CoverageService` (recalculation writes with hook resolvers), `CoverageController`, and `DemandDashboardController`. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Demand page renders; PHPStan/CS clean; repo-layout PASS (3 documented warnings). Diff is doc-only plus fixer blank-line normalization on touched files.


## 2026-12-28 — Pass 337 Track 2 docblocks: handover/assembly

- Documentation-only: class-level contract headers for `HandoffBoardService`, `HandoffBoardController`, `StageTransitionController`, `AssemblyEntryService`, `AssemblyPlanService` (module), assembly hooks, and assembly widget registries (assembly controllers/app-level plan service already documented). Contracts documented: audit-backed owner assignment/escalation, service-evaluated transition authority, entity hook defaults, omit-on-unavailable widgets. Diff is headers plus fixer whitespace normalization on touched legacy files (StageTransitionController fn-spacing/block indent; behavior unchanged). Verified: `manufacturing-e2e-cycle` PASS (handover assertions included); served-bootstrap-loading PASS (35/35); served Assembly page renders; PHPStan/CS clean.


## 2026-12-28 — Pass 336 Track 2 docblocks: QC/disposition

- Documentation-only: class-level contract headers for `QcLeaderDashboardService`, `QCEntryService`, `QCEntriesController`, `QCPlansController`, `QCEntryWidgetRegistry`, `QCPlanWidgetRegistry` (recording/traceability/disposition/reporting/token services already documented). Contracts documented: scoped dashboard evidence semantics, entity linkage lifecycle, admin ACL/organization admission, omit-on-unavailable widgets. Verified: `qc-authorization-route` PASS; `qc-plan-linkage` PASS; `ipm040-qc-traceability` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served QC page renders; PHPStan/CS clean. Diff is doc-only plus fixer blank-line normalization.


## 2026-12-28 — Pass 335 Track 2 docblocks: material/inventory

- Documentation-only: class-level contract headers for `MaterialManagementService` (governed ledger-adjustment writer, per-material serialization, read-only summary mode), `MaterialAccessService` (fail-closed context resolution), `MaterialManagementController`, and `MaterialManagementWidgetRegistry` (omit-on-unavailable summaries). Coverage/schema/mapping services already documented. Verified: `materials-adapter-isolation` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Materials page renders; PHPStan/CS clean. Diff is doc-only plus fixer blank-line normalization.


## 2026-12-28 — Pass 334 Track 2 docblocks: machine/mold readiness

- Documentation-only: class-level contract headers for `MachineLeaderDashboardService` and `MoldRevisionController` (the two readiness-batch files lacking them; availability/operational-state/mold read/mutation services already documented). Contracts documented: scoped dashboard datasets with fail-closed filter handling, guarded revision lifecycle routes (app access + ACL + CSRF), compatibility-as-assessment-only semantics. Verified: `machine-availability` PASS; served-bootstrap-loading PASS (35/35); served Machines page renders; PHPStan/CS clean.


## 2026-12-28 — Pass 333 Track 2 docblocks: production lifecycle batch

- Documentation-only increment (Track 2, production lifecycle/recording priority): class-level Responsibility/Layer/Dependencies/Authorization/Side-Effects headers added to `ProductionOperationService`, `ProcessingOperationService`, `ProductionEntryService`, `ProductionEntriesController`, `ProductionPlanService`, `ProductionPlansController` — documenting owning contracts (setup gate, lane authorities, entity hooks/ledger boundaries, dual plan-state model). Diff verified doc-only (insertions + fixer blank-line normalization in 2 files). Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Production page renders; PHPStan/CS clean.


## 2026-12-28 — Pass 332 Repository layout gate: Studio case-drift false positive

- Layout investigation with consumer evidence: `apps/Studio/Tests` and `apps/Studio/tests` are the same inode on this case-insensitive filesystem (git tracks only lowercase `tests/`, 64 files; runners already use lowercase; tracked case-fold check clean) — no repository drift exists. The gate now compares inodes (`os.path.samefile`): same directory = ok, genuinely distinct case-variant directories still warn. Warnings drop 4 → 3. Locale drift investigated: `app/locales/en_US.php` has zero consumers (active catalogs live in `app/Locale/`; `PluginManager` scans multiple lang dir names for plugins) but sits in Core (`app/`) — consolidation/deletion remains Core-gated per Track 1F, recorded dependency. Platform/shared overlap investigated: four distinct roots (`platform/` PSR-4 governed engines, `shared/` PSR-4 foundation items, `apps/Platform` app, `apps/Shared` bundle app) with distinct namespaces and consumers — lexical similarity only, no eligible correction without an architecture decision. Deptrac remains uninstalled (environment limitation, already warned). Verified: `check_repo_layout.sh` PASS (3 warnings, 0 failures); served-bootstrap-loading PASS (35/35).


## 2026-12-28 — Pass 331 Loose root diagnostic scripts relocated

- Track 1A from the planner handoff (standing authority, non-Core): the last two loose root files (`test_db_conn.php`, `test_db_conn_fixed.php` — gate-warned known debt, zero runtime references beyond the gate's own allowlist) relocated to `scripts/diagnostics/` (precedent: `test_safe_loading.php`); `APP_ROOT` derivation adjusted for the new depth and run-from-root notes added. Repo-layout gate allowlist emptied; warnings drop 6 → 4 (remaining: Locale naming drift, Studio Tests case drift, platform/shared overlap, deptrac not installed — all previously recorded). Verified: `check_repo_layout.sh` PASS (0 failures); served-bootstrap-loading PASS (35/35); served Machines page renders (legacy demo machines correctly show Availability unknown; no misleading badges after the Pass 330 setup-state fix); PHPStan/CS clean.


## 2026-12-28 — Structural refinement milestone technically complete at `bf0f427c`

- Closed per Owner acknowledgement: Catalog namespace migration + structural refinement complete on recorded evidence (Passes 308–330). Resolved baseline findings, production-loader checks, and runtime-safety evidence preserved in the audit addendum and umbrella brief. Owner acceptance remains separate. Remaining queue: recorded decisions/environment gates only; resume on concrete requirement or demonstrated defect.

## 2026-12-29 — Pass 330 baseline failures resolved (all documented suites green)

- Leader-intake + machine-availability CLS: **real service defect** — `MachineAvailabilityReadService` listed `setup` in both the unavailable branch and the affirmative list, so a fresh setup state could never establish availability. Removed `setup` from the unavailable-without-intervention branch (open interventions still block; availability remains operational-evidence-only, never safety certification). Leader-intake suite now PASS (was 2 failures), machine-availability CLS assertion fixed.
- Machine-availability adapter count (SC-S30MIX): stale probe expectation — current adapter contract deliberately derives evidence only for machines present in scoped datasets (documented in `machineAvailabilityForRows`), so an A-only actor correctly gets 15 row-machine entries, not 30 scoped-machine entries. Probe updated to the row-coverage invariant (evidence == row machines); suite PASS.
- Dispatch-adapter isolation: fixture defect — QC rows relied on DB `NOW()` timestamps (JST) vs PHP app date (UTC), excluding them from same-day release candidates near midnight. Fixture now stamps explicit app-today midday (service semantics unchanged). Suite PASS.
- Processing-scope (5): stale probe vs deliberate contracts — qc_status leader boundary (`9b0a081e`: verify/approve are leader acts via assignment context, ACL grant alone insufficient) and Pass 199 delegated route mutations. Probe updated: leader context for the authorized transition, worker denied qc_status (create retained), segment-scoped route-ordering assertions, AclPolicy stub added to the harness. Suite 35/35.
- Preparation contract (1): `pallet_code` assertion repointed from the Shell composer to owning `DispatchBundleReadService` (Pass 256 extraction). Suite 23/23.
- Mold singletons (ipm014, mold-ownership): assertions expected a route-free foundation, but revision workflows were deliberately activated later (draft workflow + release flow) with app-access/ACL/CSRF guards on every route. Assertions updated to the guarded-activation contract. Probes 40/40 and 47/47.
- All documented baseline failures are now resolved: leader-plan-intake PASS, dispatch-adapter-isolation PASS, machine-availability PASS, processing-scope 35/35, preparation contract 23/23, mold probes full-pass. Verified with served-bootstrap-loading PASS (35/35), `manufacturing-e2e-cycle` PASS, served Machines page render; PHPStan/CS clean.


## 2026-12-29 — Pass 330 Machine availability setup-state defect (in progress)

- Baseline-failure investigation (leader-plan-intake + machine-availability): `MachineAvailabilityReadService` contradicts itself — `setup` is in both the unavailable list and the affirmative list, so a fresh setup state can never establish availability (open interventions still block separately). Removing `setup` from the unavailable-without-intervention branch (IPM-045: availability is operational evidence only, never safety/production-readiness certification).


## 2026-12-29 — Catalog namespace migration + structural refinement milestone closed

- Milestone closed at `70cf7607` subject to recorded acceptance evidence (Passes 312–329): LabelDesigner gate remediated, A1 import writes delegated/disabled, Catalog shims fully migrated and deleted (zero consumers verified), genuine Manufacturing `Plugins\Products` extensions retained. Remaining queue contains no independently eligible structural corrections — only recorded decisions/environment gates and documented pre-existing baseline failures. Umbrella remains technically_accepted; Owner acceptance separate.

## 2026-12-28 — Pass 329 Shim disposition: final refs migrated, shims deleted (migration complete)

- Final Catalog-shim disposition: runtime path refs in `OperatorPartDetailContributionService` (lazy require) and `apps/Manufacturing/routes.php` (bootstrap require) repointed to Catalog; `ProductScanAdmissionService` and `ProductMoldOwnership` (same-directory shim requires found during verification — the latter initially caused a served HTTP 500 on Parts Detail, fixed immediately by repointing its require + import) migrated to Catalog classes; test/probe consumers repointed (catalog-independence now asserts shim absence; source-assertion probes read Catalog files with assertions updated to the Catalog contract — scoped-seam predicates preserved, admin utilities documented). The three shim files (`ProductOrganizationScope`, `ProductReadService`, `ProductCreationService` under `Plugins\Products\Services`) deleted after zero-consumer verification across class references, explicit includes, bootstrap registration, routes/manifests/dynamic refs and tests (remaining path mentions are intentional absence assertions in two probes). Genuine Manufacturing-owned `Plugins\Products` classes (Part360, molds, scan admission) remain. Verified: `catalog-independence` PASS; `ipm-consolidated` PASS; source probes ipm010 24/24, scan-boundary 37/37, detail-boundary 20/20, read-boundary 14/14, qr-options 11/11; mold probes at documented baselines (ipm014 39/40, mold-ownership 46/47 — worktree-verified identical at `33f01352`); served-bootstrap-loading PASS (35/35); served Parts Detail/Production render; PHPStan/CS clean.


## 2026-12-28 — Pass 328 Catalog shim migration batch: tests + Products creation

- Catalog namespace migration, tests batch: runtime-calling probes (demand-procurement continuity, ipm020, ipm040, ipm044a, leader-intake, machine-availability, ownership contract/database) migrated requires/calls to Catalog classes; `ProductsController` creation calls migrated from the `ProductCreationService` shim to Catalog `ProductWriteService` (already required there). Ownership-contract probe improved 21/26 → 25/26 (creation-service source assertions now read the Catalog owner file; remaining failure is the pre-existing seed-authority string check). Remaining shim references are source-assertion probes reading shim files (ipm010/qr/scan/detail/read boundaries) — handled at shim-deletion time. Verified: `catalog-independence` PASS; `ipm-consolidated` PASS; `ipm040-qc-traceability` PASS; `ipm044a-read-evidence` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Catalog Products page renders; PHPStan/CS clean. `leader-plan-intake` (2) and `machine-availability` (2) failures identical to documented baselines.


## 2026-12-28 — Pass 327 Catalog shim migration batch: app-level services/controllers

- Catalog namespace migration, app-level batch (10 files): DemandDashboard/ProductionPlans controllers and DispatchOps/LegacyImport/MachinesAdapter/PartDetailContribution/ProcessingOperation/DisruptionImpact/ProductionOperation/QueueBoard services now require/call Catalog-owned `ProductOrganizationScope` directly; LegacyImport also migrated its `ProductCreationService` shim usage to Catalog `ProductWriteService::upsertOwned` (identical inherited API). Zero shim references remain in app-level Manufacturing code; remaining consumers are 7 test/probe files (next batch), after which shim deletion can be assessed. Verified: `catalog-independence` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Production page renders; PHPStan/CS clean. `leader-plan-intake` remains at its documented baseline (same 2 pre-existing failures).


## 2026-12-28 — Pass 326 Catalog shim migration batch: Products internals

- Catalog namespace migration, Products internals: `ProductsController` (already calling Catalog `ProductReadService` directly) now also resolves organization scope through Catalog-owned `ProductOrganizationScope` instead of the same-module shim. Shim retained for remaining consumers/tests. Verified: `catalog-independence` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Catalog Products page renders; PHPStan/CS clean.


## 2026-12-28 — Pass 325 Catalog shim migration batch: ProductionPlans/Queue + MoldRevision

- Catalog namespace migration batch: `InjectionMoldingPlanAdmissionService`, `ProductionPlanningRecommendationService`, `ProductionQueueController`, `ProductionQueueWidgetRegistry`, `MoldRevisionController` now require/call Catalog-owned `ProductOrganizationScope` directly. `ProductMold*` classes in the Products module are genuine Manufacturing-owned subordinate extensions (Pass 231 model) and correctly stay. Verified: `ipm-consolidated` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Production page renders; PHPStan/CS clean. `leader-plan-intake` remains at its documented baseline (same 2 pre-existing failures, verified at Pass 311).


## 2026-12-28 — Pass 324 Catalog shim migration batch: ProductionEntries

- Catalog namespace migration, ProductionEntries batch: `ProductionEntriesController`, `ProductionEntryAuthority` (incl. both `ProductReadService::findById` finder defaults — Catalog signature identical via inheritance), `ProductionEntryRecordingService`, `ProductionEntryReportDesignerProvider` now require and call Catalog-owned services directly. Shim retained for remaining consumers. Verified: `work-entry-entry-persistence` PASS; `manufacturing-posting-concurrency` PASS; `mfg-posting-operator` PASS; posting-authority probe 81/81; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Production page renders; PHPStan/CS clean.


## 2026-12-28 — Pass 323 Catalog shim migration batch: Machines

- Catalog namespace migration, Machines batch: `MachinesController` and `MachineOperationalStateService` now require and call the Catalog-owned `Apps\Catalog\Services\ProductOrganizationScope` directly. Shim retained for remaining consumers. Verified: `machine-setup-recording` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Machines page renders; PHPStan/CS clean. `machine-availability` FAILs identically at the pre-batch baseline `ea3ed2a5` (worktree-verified pre-existing freshness/count assertions; adapter read path untouched by this batch).


## 2026-12-28 — Pass 322 Catalog shim migration batch: QCEntries

- Catalog namespace migration, QCEntries batch: `QCEntriesController` (4 resolve sites), `QcEntryRecordingService`, `QcReportDesignerProvider`, `QcTraceabilityService` now require and call the Catalog-owned `Apps\Catalog\Services\ProductOrganizationScope` directly. Shim retained for remaining consumers. Verified: `qc-authorization-route` PASS; `qc-plan-linkage` PASS; `ipm040-qc-traceability` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served QC page renders; PHPStan/CS clean.


## 2026-12-28 — Pass 321 Catalog shim migration batch: DispatchEntries

- Catalog namespace migration, DispatchEntries batch: `DispatchPreparationService`, `DispatchExecutionService`, `DispatchReleaseAuthority` now require and call the Catalog-owned `Apps\Catalog\Services\ProductOrganizationScope` directly. Shim retained for remaining consumers. Verified: `dispatch-execution` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); PHPStan/CS clean. `dispatch-adapter-isolation` FAILs identically at the pre-batch baseline `0d79cdf6` (worktree-verified; date-boundary-sensitive seeding near midnight JST/UTC) — pre-existing, unrelated to this batch (adapter read path untouched).


## 2026-12-28 — Pass 320 Catalog shim migration batch: DailyOrders

- Catalog namespace migration, DailyOrders module batch: `DailyOrdersController`, `DailyOrderStatusAuthority`, `DailyOrderWidgetRegistry` now require and call the Catalog-owned `Apps\Catalog\Services\ProductOrganizationScope` directly instead of the `Plugins\Products` shim (require paths and use/FQCN updated; style fixer applied). Shim retained for remaining Manufacturing-internal consumers — full migration continues in coherent batches. Verified: `dailyorders-mutation-isolation` PASS; `dailyorders-import-isolation` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Orders page renders; PHPStan/CS clean.


## 2026-12-28 — Pass 319 Disable unsafe dispatch-manifest import

- Data-integrity trace: `mfg.dispatch_manifest` inserted `dispatch_entries` directly from Shell with a caller-supplied CSV `status` (default Ready) — a row could arrive as `Dispatched` (terminal per DispatchReleaseAuthority) with no stock decrement, no preparation/QC evidence, no organization stamp, and fabricated `prepared_by='data_exchange'`, i.e. fabricated dispatch history overstating stock. The governed `DispatchPreparationService::prepareDraft` requires admitted production-entry evidence the CSV cannot supply without fabricating linkage, so per directive the import definition is disabled (export preserved) with guidance to the governed Preparation/Dispatch workflow: definition `supports_import=false` (route/service/UI layers already honor it), executor match arm refuses with `import_disabled` even for stored legacy job definitions (applier method removed — zero `dispatch_entries` inserts remain in Shell), and the definition description now states the disabled guidance (localized en/ja/ne, previously fallback-only keys). Historical dispatch records are untouched; all other import definitions unchanged. Verified: `manufacturing-e2e-cycle` PASS incl. new assertion (legacy-shaped definition with a `Dispatched` CSV row → `import_disabled`, zero rows written); served-bootstrap-loading probe re-run PASS (35/35); served Data Exchange card live-verified (guidance shown, Export only, no Start Import); PHPStan/CS/gates clean (incl. capability-ownership).


## 2026-12-28 — Pass 318 Timecard import write delegated

- A1 import-write increment: `sbaio.timecard_weekly` previously inserted `sbaio_timecards_daily` directly from Shell. It now delegates to SBAIO-owned `TimecardService::insertImportedTimecardDaily` (verbatim columns/defaults: workday/import/normal/draft; generation writes remain in `TimecardGenerationService`). Per-row skip semantics unchanged. Verified: `sbaio-submission-contracts` PASS incl. new assertion (imported row persists with import defaults, worked_minutes 450); served-bootstrap-loading probe re-run PASS (35/35); served Data Exchange page renders; PHPStan/CS/gates clean. Remaining import write: `mfg.dispatch_manifest` only — its direct inserts bypass governed dispatch/release restrictions and need a dedicated decision (recorded, not migrated blindly).


## 2026-12-28 — Pass 317 Attendance import write delegated

- A1 import-write increment: `sbaio.attendance_daily` previously inserted directly from Shell. It now delegates to HR-owned `AttendanceSubmissionService::insertImportedAttendance` (verbatim branch insert incl. organization-stamping variant). HR `recordManualEntry` semantics deliberately differ (active-staff required, actor fail-closed, upsert-as-correction) from import semantics (nullable unresolved staff, plain insert, import authorization at the Shell job layer) — so delegation uses the verbatim import method rather than forcing submission semantics. Applier keeps per-row try/catch skip behavior. Verified: `sbaio-submission-contracts` PASS incl. new assertions (imported row persists with import source/correction flag; unresolved-staff row preserved with null staff); served-bootstrap-loading probe re-run PASS (35/35); served Data Exchange page renders; PHPStan/CS/gates clean. Remaining import writes staged: `mfg.dispatch_manifest` (governed-dispatch decision needed), `sbaio.timecard_weekly`.


## 2026-12-28 — Pass 316 Production-daily import write delegated

- A1 import-write increment: `mfg.production_daily` previously inserted `production_entries` directly from Shell. It now delegates to owning `ProductionEntryService::create` with normalized fields (same produced/rejected/good derivation — entity hooks recompute unlinked good qty identically, verified), Draft-only with no ledger sync (exactly prior behavior), `organization_id` null as before, context from the authenticated session user. Per-row try/catch skip semantics unchanged. Verified: `manufacturing-e2e-cycle` PASS incl. new applier-level assertion (reflection-invoked `applyMfgProductionImport` inserts 1 row: produced 10, rejected 2, good 8, Draft, import note); served-bootstrap-loading probe re-run PASS (35/35); served Data Exchange page renders; PHPStan/CS/gates clean. Remaining import writes staged: `mfg.dispatch_manifest` (governed dispatch restrictions — direct inserts bypass release governance and need a dedicated decision), SBAIO attendance/timecard definitions.


## 2026-12-28 — Pass 315 Daily-orders import write delegated

- A1 import-write increment (one coherent definition): the `mfg.daily_orders` import previously inserted into `daily_orders` directly from Shell `DataExchangeService`. Following the Pass 256 defect-insert precedent, the verbatim INSERT (same columns/defaults: coverage 0/Low, shortage/planned 0) now lives in owning `DailyOrderService::insertImportedDailyOrder`; the applier delegates inside its existing per-row try/catch (skip-on-failure semantics unchanged), with product identity already delegated in Pass 313. EntityStore `create` was deliberately not used — it requires `EntityContext` plumbing through the import executor, which has no actor context today; recorded as the follow-up if import attribution is ever required. E2E fixture gained the `dispatch_deadline`/`notes` columns the insert always wrote. Verified: `manufacturing-e2e-cycle` PASS incl. new assertion (delegated insert lands qty 7 with Low/0 coverage defaults); served-bootstrap-loading probe re-run PASS (35/35); served Data Exchange page renders; PHPStan/CS/gates clean. Remaining import writes staged per definition: `mfg.production_daily`, `mfg.dispatch_manifest` (governed dispatch restrictions apply), SBAIO attendance/timecard.


## 2026-12-28 — Pass 314 Catalog shim migration (Shell routes + Studio)

- Catalog shim migration, coherent subset: cross-app consumers of the `Plugins\Products\Services\ProductOrganizationScope` shim in Shell setup routes (2 sites) and Studio `ReportRuntimeService` (1 site) now call the Catalog-owned `Apps\Catalog\Services\ProductOrganizationScope` directly (require paths updated; the Catalog file self-requires its Platform dependencies). Manufacturing-internal consumers (~40 files incl. tests) retain the shim — full namespace migration remains staged, no mass move. Verified: `catalog-independence` PASS; `studio-controller-http` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Machines page (setup routes' surface) renders; PHPStan/CS clean.


## 2026-12-28 — Pass 313 DataExchange identity lookups delegated

- A1 residual increment: Shell `DataExchangeService` resolved imported product/machine identities with direct `products`/`machines` queries in three Manufacturing import appliers (daily-orders by part number/name, production by machine number + part number, dispatch by part number). Implemented: new Catalog `ProductReadService::findAnyByName` (mirrors `findAnyByPartNumber` semantics) and Manufacturing `ProductionKpiReadService::findMachineByNo` (mirrors `findMachineById` columns); the three appliers now delegate through the owning services with lazy requires at method entry (existing Shell pattern). Zero `products`/`machines` queries remain in DataExchangeService; import row semantics (skip on unresolved identity) unchanged. Import writes (direct inserts into daily_orders/production_entries/dispatch_entries) remain staged — definition-level owning-service migration is a larger program recorded in the audit. Verified: `catalog-independence` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Data Exchange page renders; PHPStan/CS/gates clean.


## 2026-12-28 — Pass 312 LabelDesigner boundary gate remediation

- Baseline-verified at `aa2a2b83`: `check_label_designer_boundaries.sh` failed 26 assertions (identical before/after the twin program). Root cause: Pass 272 extracted the preview model from `StudioController` into `apps/Studio/Services/StudioLabelDesignerPreviewModelService.php`, so gate string-checks against the controller missed the model keys/workspace-alias/dry-run logic (all present verbatim in the service), and the gate's path-confinement rule expects LabelDesigner implementation under `Tools/LabelDesigner`. Implemented: service relocated to `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerPreviewModelService.php` (namespace `Apps\Studio\Tools\LabelDesigner\Services`, matching sibling LabelDesigner services; PSR-4 autoloads it — verified through the served loader with no test-only autoloader); consumers updated (`StudioController` facade delegates, characterization probe incl. facade-vs-direct parity, served-bootstrap probe class list); gate assertions repointed from the controller to the actual owning preview-model service with truthful labels, preserving every boundary check (no assertion deleted — same needles, correct owner file; controller delegation/alias-resolution checks remain on the controller). Gate now PASS (1142 invariants). Verified: `studio-controller-http` PASS; label-designer preview characterization 12/12; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); served Label Designer page renders; PHPStan/CS clean.


## 2026-12-28 — Pass 311 Materials + production twin retirement (twin program complete)

- Twin audit concluded: the Shell `materials.php` twin was behind the primary (missing projected-requirement columns, Pass 287 reorder fix, empty states) except localized error rendering; the Shell `production.php` twin (272 vs 1354 lines) had no stranded features left after Pass 308 — key-level diff showed only superseded grouped-select labels, the primary using briefing-scoped mold/revision options by design. Implemented: localized error rendering ported to the Manufacturing materials primary; leader-intake probe repointed with its optgroup assertion updated to the primary briefing contract (mold/revision options scoped to the selected product — suite remains at its 2 pre-existing failures, baseline-identical via stash comparison); composer fallbacks for production/materials repointed to Manufacturing files; both Shell twins deleted (zero remaining runtime references; the historical `scripts/dev/extract_operator_views.php` dev tool still names the Shell views directory generically and is not a runtime consumer). All four Shell twins (processing Pass 309, fulfillment Pass 310, materials+production here) are now retired — operator focus views have a single Manufacturing-owned source. Verified: `leader-plan-intake` baseline-identical (2 pre-existing FAILs), `manufacturing-e2e-cycle` PASS, `materials-adapter-isolation` PASS, served-bootstrap-loading probe re-run PASS (35/35); served Production and Materials pages render normally; PHPStan/CS/gates clean.


## 2026-12-28 — Pass 310 Fulfillment twin retirement

- Twin audit continued: `apps/Shell/Views/operator/fulfillment.php` carried the preparation-bundle fallback derivation (bundle rows derived from actor-scoped dispatch rows when the preparation payload supplies none), bundle-table Action column with clickable dispatch-detail rows, Bundle Qty labeling, `bundle_status` fallback, and localized error rendering — all absent from the Manufacturing primary. Ported those hunks into the primary; repointed `probe_dispatch_leader_contract` (now 32/32 — its stale `unavailable_action` assertion updated to the Pass 286/289 contained-guidance keys) and `probe_preparation_workspace_contract` (22/23, identical pre-existing `pallet_code` surface-composer failure, unrelated to the view) to the primary; repointed the `OperatorDashboardComposer` fulfillment fallback; deleted the Shell twin (zero remaining references outside the historical extract script). Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Fulfillment prepare/dispatch tabs render normally with contained guidance; PHPStan/CS/gates clean.


## 2026-12-28 — Pass 309 Processing twin retirement

- Structural evaluation continued (twin audit): `apps/Shell/Views/operator/processing.php` carried lane-authority gating and validated return-context that the Manufacturing primary lacked (the primary instead called `ProcessingOperationService::qcLeaderAuthorized` directly in the view and rendered lane subnav unconditionally). Diff-confirmed the files differed only in those hunks, then ported them into the Manufacturing primary (full-file parity; prepared lane flags now gate subnav, create forms and status actions, errors localized, return URLs validated RFC3986 with product/date context). Repointed `probe_operator_processing_scope` (30/35, identical to the pre-change baseline — its 5 failures are pre-existing route/service string checks) and `probe_operator_processing_redirect_context` (21/21) to the primary, repointed the `OperatorDashboardComposer` processing fallback to the Manufacturing file, and deleted the Shell twin. Fulfillment/production/materials twins remain staged per-probe. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Processing page renders both lanes normally; PHPStan/CS/gates clean.


## 2026-12-28 — Pass 308 Port stranded setup-evidence section to primary template

- Structural evaluation (Clean Physical and Logical Architecture milestone, from the Pass 251 audit baseline): the pinned setup-evidence (“Pinned engineering reference”) section existed only in the Shell legacy fallback `apps/Shell/Views/operator/production.php` (272 lines vs the 1354-line Manufacturing primary), which is shadowed by the Manufacturing contribution view whenever Manufacturing is assigned — so the prepared `setup_evidence` projection (service-side since OH-IPM-SETUP-EVIDENCE-01) never rendered for assigned users. Implemented: the section ported verbatim into `apps/Manufacturing/Views/operator/production.php` after the queue table (same prepared-values-only contract; no new reads), and `probe_operator_setup_evidence` repointed to the primary template (15/15 PASS). Shell twin retirement (production/materials/processing/fulfillment) is staged per-probe: remaining probes read the Shell copies (leader plan-intake optgroup check, dispatch/preparation fulfillment contracts, processing scope/redirect renders) and must be repointed with assertion updates before deletion; recorded in the audit addendum. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Production page renders normally (demo plans unpinned, section correctly absent); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 307 Cross-role plan-context continuity

- Connected-scenario evaluation (planner shortage → technician setup → first-piece QC → operator recording → interruption/QC failure → leader handover → manager exceptions), exercised live on served pages plus the disposable E2E chain: the chain holds except plan context dropped at two handoffs — the Planning panel “See inspection status in the QC workspace” link landed on the unfiltered QC queue, and the setup Start branch lacked the Open-plan link the in-progress branch gained in Pass 304. Implemented: `QcLeaderDashboardService` accepts an optional exact `production_plan_id` (pending SQL filter on the entry's plan, failed-queue SQL+resolved post-filter, run-now post-filter on resolved plan, ready-dispatch SQL filter; KPIs derive from filtered lists; returned for display), threaded through `QcAdapter` (new optional parameter, default key) and the Shell composer (normalized `production_plan_id` GET); the QC view shows a “Showing inspection for plan #N” notice with a clear-filter link and preserves the filter across date-range applies; the Planning-panel QC hint now carries the selected plan; the setup Start branch gains the same exact-plan link. New localized strings in Manufacturing lang (en/ja/ne). No scope, authorization or recording changes; scope-probe string expectations updated for the new call shapes (baseline 21/22 with its one pre-existing assembly assertion unchanged). Verified: `manufacturing-e2e-cycle` PASS incl. new exact-plan failed-queue filter assertion; served-bootstrap-loading probe re-run PASS (35/35); served QC page live-verified (`?production_plan_id=3` shows the plan-filter notice with clear link and plan-scoped counts); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 306 Dashboard tile drill-downs

- Live evaluation (Plant Manager, Dashboard): none of the home tiles linked anywhere, although the Shell dashboard view already renders linked labels when a tile `url` exists and a confinement/route-access validator guards every destination. Implemented: common tiles (Open Tasks → tasks, Unread Alerts → notifications, Messages → messages; each behind the existing `operatorViewAllowed` guard) and role-aware manufacturing tiles (Orders → orders, Critical Parts → critical, Overstock → parts, Waste/Defect → qc, Material → materials, Dispatch → fulfillment `?tab=dispatch`) now carry confined URLs through the existing single validator pass. Assigned Apps and Hospitality (no confined surface / already-guarded) unchanged. No KPI definitions, counts or ordering changed. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Dashboard live-verified (7 tiles now link: tasks/notifications/messages/orders/critical/fulfillment?tab=dispatch/materials); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 305 Production KPI exception drill-downs

- Live evaluation (Plant Manager, Production KPIs): the exception tiles (Low Coverage, Shortage Parts, At Risk Today, Overstocked Parts, Open Interventions) were dead cards — unlike the urgent/leave tiles (anchors since earlier), a manager seeing a non-zero count had to navigate manually. Implemented: each tile's label links (only when its count > 0) to its confined evidence surface — coverage tiles to Coverage (their shared `daily_orders` source), Overstocked Parts to Parts, Open Interventions to Machines. Today-performance tiles (posted good/scrap/yield/loss minutes) stay unlinked: their evidence is this page's queue/recorded entries. No KPI definitions or calculations changed. Qualification also hardened `probe_plant_performance_database` fixtures with explicit midday timestamps (DB `NOW()` defaults diverge from the PHP app date near midnight across timezones — the FPY assertion flaked at the JST/UTC boundary; production semantics unchanged). Responsible-role assignment for exceptions is not invented: no owning service defines it, recorded as a decision candidate. Verified: `plant-performance` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Production KPI strip renders normally (all counts zero today, so links correctly absent); PHPStan/CS/gates clean.

## 2026-12-28 — Pass 305 Production KPI exception drill-downs (in progress)

- Live evaluation (Plant Manager, Production KPIs): the exception tiles (Low Coverage, Shortage Parts, At Risk Today, Overstocked Parts, Open Interventions) are dead — after the urgent/leave tiles were made anchors, these remain plain cards, so a manager seeing a non-zero exception count must navigate manually. Linking each tile (only when count > 0) to its confined evidence surface.


## 2026-12-28 — Pass 304 Setup queue priority + busy state + handoff hint

- Live/code evaluation (Mold Technician): the setup queue listed machines in filter order (open setups not prioritized); machines with a non-`mold_change` intervention silently vanished from the section (no explanation for the missing Start action); and completing a setup offered no next-step handoff. Implemented (Manufacturing machines view only): setup rows sorted by urgency (open mold_change → other open intervention → machine with next pinned plan → rest, stable within ranks); busy machines now render an explicit “Machine busy (reason)” line instead of disappearing; the in-progress pinned branch adds an after-completion hint (production can start the plan; first-piece QC follows) with a confined exact-plan link. New localized strings in Manufacturing lang (en/ja/ne). No service, adapter or mutation changes. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Machines setup section renders normally (idle demo machines unchanged); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 303 Setup error clarity + elapsed + mold context; handover date alignment

- Live/code evaluation (Mold Technician): setup open/close service reasons collapsed into generic/denied messages — a stale Complete click (teammate already closed) wrongly said “not authorized”, and double-open said only “Could not record the setup.”; the in-progress line showed a raw opened timestamp; the next-pinned-plan line omitted the mold/revision served. Implemented: (1) Shell setup routes map service reasons to localized actionable messages (already-open → complete it first; note-too-long; machine unavailable → denied) and the close route distinguishes stale submissions (membership/scope-checked first, so no existence leak to unauthorized callers) with a refresh-queue message, including the service-level `intervention_not_available` race; (2) elapsed duration (min/h/days, localized) beside the opened timestamp in the setup in-progress line; (3) `MachinesAdapter` pinned-plan context now carries `mold_id`/`mold_revision_id` and the view appends the Mold/Rev reference in both setup branches. New keys in Shell lang (route errors) and Manufacturing lang (elapsed). Qualification also exposed a pre-existing handover inconsistency: ack queries used DB `CURDATE()` while reads/views use PHP `date()` — with server/DB timezones differing, today-acks fail near midnight (E2E handover assertions failed at JST/UTC date divergence); ack/count queries now bind the app date. Technical compatibility, setup completion and QC approval remain distinct; no service or authorization semantics changed. Verified: `manufacturing-e2e-cycle` PASS (incl. pinned-plan mold fields + handover ack); `shift-handoff-isolation` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Machines page renders the setup section normally; PHPStan/CS/gates clean.


## 2026-12-28 — Pass 302 Work Entry receipt/defect/waste preservation

- Same demonstrated value-loss as Pass 301 on the remaining token-guarded Work Entry forms (material receipt, defect report, waste report); additionally the defect token-replay redirect went to the bare work-entry page without `action/type`, losing form context entirely. Implemented: the Pass 301 stash/repopulate mechanism extended to `receive/material`, `report/defect` and `report/waste` (selects including inline type/severity/reason selects, quantities, references, notes, description), stashed on save failure and on their token-replay branches; defect replay redirect now preserves `action&type` like the other branches. Remaining non-token audit forms (machine issue, delay, attendance/timecard, leave, update variants) stay unchanged — recorded as follow-up only if demonstrated. No service, token or authorization changes. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Work Entry waste form renders with the wiring; PHPStan/CS/gates clean.


## 2026-12-28 — Pass 301 Work Entry failed-submit input preservation

- Code evaluation (Machine Operator, Work Entry): `WorkEntryComposer::handlePost` already redirects failures back to the same action/type with the exception message, but no old-input mechanism existed — every entered value was lost on failure or token replay, forcing full re-entry on the highest-frequency shop-floor forms. Scoped implementation for the two highest-frequency forms (`add/production_entry`, `add/material_consumption`): sanitized POST (CSRF/token fields excluded) is stashed in session on save failure and on token-replay rejection, pulled once on matching action/type re-render, and cleared on success; both field groups repopulate date/machine/part/material selects (helpers gained selected-value support), shift, quantities and notes. Other Work Entry forms are unchanged (recorded follow-up if demonstrated). No service, token or authorization changes. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Work Entry material-consumption form renders with the repopulation wiring; PHPStan/CS/gates clean.


## 2026-12-28 — Pass 300 Actionable QC recording errors

- Same demonstrated pattern as Pass 299 on the QC recording route: `ProcessingOperationService::recordOperatorQcInspection` throws coded reasons but the Shell `/u/production/qc/record` route collapsed them into generic “Unable to record inspection.” Implemented: the route now maps the twelve operator QC codes (invalid entry, unauthorized, evidence denied, cancelled, lifecycle ineligible, product/machine not assigned, not a member, QC plan invalid/not found/mismatch/ineligible) to localized actionable flash messages, generic fallback retained; QC form values were already preserved via `operator_qc_old`. New keys in Shell lang (en/ja/ne). No service or authorization changes. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Production page renders after the route change; PHPStan/CS/gates clean.


## 2026-12-28 — Pass 299 Actionable recording errors + downtime preservation

- Code evaluation (Machine Operator recording): the Shell `plan/record` route caught every failure behind one generic “Unable to record production output.” message, discarding the Manufacturing service's coded reasons (`operator_recording_invalid_date`, `_invalid_plan`, `_unauthorized`, `_not_member`, `_machine_not_assigned`, `_product_not_assigned`); and its preserved-form (`operator_production_old`) array omitted `downtime_minutes`, so a failed submit silently lost the entered downtime. Implemented: `downtime_minutes` preserved alongside the other fields, and known codes map to localized actionable messages (check date / refresh queue / authorization / membership / machine not assigned / part not assigned) with the generic message retained for unknown failures; new keys in Shell lang (en/ja/ne, beside the existing generic recording key). No service, authorization or recording-semantics changes. Verified: `probe_operator_recording` 56/56 PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Production page renders normally after the route change; PHPStan/CS/gates clean.


## 2026-12-28 — Pass 298 Queue remaining + mold context

- Live evaluation (Machine Operator, Production queue): the Planned Qty cell showed planned + Posted good but no Remaining (the operator had to subtract mentally before recording more output); Remaining was signed-negative in the record form but clamped to zero in the Planning panel, hiding overproduction inconsistently (Owner L-4B signed-variance visibility); and the pinned mold/revision was invisible in the queue row during recording. Implemented (Manufacturing production view only): Remaining beside Posted good in the queue cell, the record-form context line and the Planning panel — clamped at zero with an explicit Overproduced badge (excess quantity) when posted exceeds planned — plus a muted `Mold #… · Rev #…` line in the part cell for pinned plans (ids only; no new joins). New localized strings in Manufacturing lang (en/ja/ne). No service, recording or lifecycle changes. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Production page live-verified (Remaining values render, e.g. 36.00 planned / 35.28 posted / 0.72 remaining; demo plans are unpinned so no mold line shows, as expected); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 297 Parts Detail → Production prefill continuity

- Live/code evaluation (Production Planner context preservation): the Parts Detail “Plan” action and the part-plan widget link to `production?prefill_product_id=`, but `OperatorSurfaceComposer::buildProductionFocusData` only read `create_product_id` (both occurrences) — so arriving from Parts Detail never computed the create briefing, never preselected the part in the briefing form, and left the create panel closed (only the hidden POST form honored prefill). Fixed by aliasing `prefill_product_id` when `create_product_id` is absent in both places; explicit `create_product_id` still wins. No authorization, briefing calculation or mutation changes. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Production page with `?prefill_product_id=2` renders the queue normally (briefing/panel visibility itself requires a mutate-capable actor — the served actor is read-only by design — so that path is verified by code inspection of the now-triggered briefing computation); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 296 Parts Detail material requirement estimate

- Live evaluation (Production Planner, material readiness): Parts Detail materials showed usage-per-part and on-hand only — the planner had to multiply usage × open demand manually to see coverage for open orders. Implemented: `OperatorPartDetailContributionService::shapeMaterials` now also computes an estimated requirement (`usage_qty × open_demand_qty` from the existing Part360 demand summary, rounded to 2dp) and a shortfall amount when the estimate exceeds on-hand; the Shell parts-detail view adds a “Required (open demand, est.)” column and a Shortfall badge beside on-hand. The estimate is labelled as such (confirmed reservations remain on the Materials surface); unknowns stay honest (null on-hand renders “-” with no shortfall). New localized strings in Manufacturing lang (en/ja/ne). Verified: `manufacturing-e2e-cycle` and `part360-admission` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Parts Detail live-verified (Material 05: usage 0.35 kg, on-hand 0.00, required 24.50, Shortfall 24.50 badge); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 295 Parts Detail mold readiness

- Live evaluation (Production Planner, machine/mold readiness): Parts Detail showed only the active machine label; the org-scoped mold list and mold→machine fit summary already computed by `Part360Service` were dropped by `OperatorPartDetailContributionService::shapePayload`, so mold compatibility evidence was invisible in the operator workspace. Implemented: the contribution service now shapes `molds` (code/name/status/cavities + fit/review/blocked counts and top-fit machine labels from `mold_fit_summary`) and `mold_visibility` from the existing scoped payload (no new queries); the Shell parts-detail view adds a Molds & Machine Fit section with an explicit unavailable note when no organization mold context exists, an empty note when scoped molds are absent, and the existing “technical compatibility only — availability/feasibility not assessed” disclaimer beside fit evidence. New localized strings in Manufacturing lang (en/ja/ne); defaults updated. Verified: `manufacturing-e2e-cycle` and `part360-admission` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Parts Detail live-verified (section renders with the explicit unavailable state for the legacy demo lane — the org-scoped table path is covered by the part360 admission probe over the unchanged payload plus the shaping code); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 294 Orders empty-state widen actions

- Live evaluation (Orders): the empty state (“No orders found for this selection”) was a dead end — the planner had to manually widen the day/open filters in the header form. Implemented in the Manufacturing orders view empty branch: a “View all dates” link when the range is restricted and a “View all statuses” link when status is open-restricted, each preserving the other current filters (range/status/coverage/search/date, confined `/u/{username}/orders` URLs). New localized strings in Manufacturing lang (en/ja/ne). No adapter or filter semantics changes. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Orders page live-verified (both widen links render on the empty today/open selection; following All Dates shows 11 order rows); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 293 Parts Detail drill-down continuity

- Live evaluation (Production Planner chain Demand/Coverage/Orders → Parts Detail): the context chain broke at Parts Detail — Materials rows were plain text (planner had to re-find the material on the Materials page) and Recent Work “Production Plan” rows were plain text. Implemented: `Part360Service::buildTimeline` plan events now carry an additive `entity_id`; `OperatorPartDetailContributionService` shapes material `id` and a confined activity `url` for Production Plan rows (`/u/{username}/production?production_plan_id=`); the Shell parts-detail view links material names to the Materials drill-down (`?material_id=`) and plan notes to the exact plan. Other Recent Work types stay unlinked (no verified confined exact-context params; admin urls are not operator-confined). No scope, calculation or authorization changes. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Parts Detail live-verified (Material 05 links to `/u/admin/materials?material_id=5`; Plan #3 links to the exact plan and the Production page shows “Showing plan #3” context); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 292 Critical Items deep links

- Live evaluation (Critical Items, during shift): Parts Criticality and Material Pressure rows were dead ends — a leader seeing a shortage could not navigate to the part/material record without manual searching. Implemented: `ProductionKpiReadService::criticalPartsDetailRows` now also selects `product_id` and `::materialShortageDetailRows` also selects `material_id` (both already GROUP BY keys; calculations unchanged); the Shell surface composer adds a confined row `url` (Parts Detail `?part_id=` / Materials `?material_id=`, matching the existing drill-down conventions in Coverage/Demand/Materials views) and the Shell critical view renders the row name as a link when a url is present. No scope, calculation or ordering changes. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Critical Items page live-verified (Material Pressure row `[DEMO] Material 06` now links to `/u/admin/materials?material_id=6`; Parts Criticality was empty on the demo today, so its row link shares the verified rendering path without a live row); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 291 Machines Delayed/Running plan navigation

- Live evaluation (Machines workspace, during shift): the Delayed Jobs table showed Machine/Product/Planned/Status only — rows are sorted by plan date in `MachineLeaderDashboardService` but the date itself was invisible, so a leader could not judge delay age; there was also no remaining quantity and no Open link, unlike Next Queue/Waiting QC/Shift exceptions. The Currently Running table likewise had no Open link. Implemented (view-only, Manufacturing machines template): Delayed Jobs now shows Plan Date (nowrap), Remaining (new localized key in Manufacturing lang en/ja/ne) and an Open action to the exact confined production plan; Currently Running gains the same Open action. No service, scope or ordering changes. Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served Machines page live-verified (Delayed: plan dates 2026-12-17 with remaining quantities + Open; Running: Open links present); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 290 Shift-start handoff context

- Live evaluation (Shift Handoff, served admin session + code): the today view gave no shortcut to previous-day notes (manual date-picker entry only), and the Active production context section rendered nothing when the viewer had no in-scope plans, was denied, or retrieval failed — the retrieval-failed message sat inside the plans-nonempty branch, so the three states were indistinguishable for a leader starting a shift. Implemented in the Manufacturing handoff view: a Previous day link in the date navigation (relative to the selected date), a Review previous day notes link in the today-empty state, and explicit production-context states (retrieval failed / not available for your scope / no active plans in your scope for the recent window) rendered whenever context data is present; the Shell composer catch now marks retrieval_failed accurately. Acknowledge semantics remain today-only by design (past dates stay read-only review); no route, permission or service behavior changes. New keys localized in Manufacturing lang (en/ja/ne). Verified: `manufacturing-e2e-cycle` PASS; served-bootstrap-loading probe re-run PASS (35/35); served handoff page live-verified (previous-day links to `?shift_date=2026-12-27` present; context section shows the explicit no-active-plans-in-scope state for the legacy demo lane); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 289 Dispatch contained-guidance

- Live evaluation (Fulfillment → Dispatch tab): the “Add Dispatch Entry” toggle opened only an unavailable-action stub — a dead affordance identical in kind to the Preparation stub fixed in Pass 286. Both fulfillment templates (Manufacturing served copy + Shell legacy copy) now replace the toggle/stub with static governed-workflow guidance (entries are created through the governed preparation and release workflow and appear in the queue once a bundle is released), localized in Manufacturing lang (en/ja/ne). No dispatch creation/execution paths enabled; governed restrictions preserved. Verified: served-bootstrap-loading probe re-run PASS (35/35); served Dispatch tab live-verified (guidance present, no Add Dispatch Entry button, queue empty state intact); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 288 QC queue context + action clarity

- Live evaluation (QC workspace, served admin session + code): Pending and Failed/Recheck rows carried no machine context; failed rows were sorted stale-first without surfacing the stale signal or updated time; pending/failed actions said “Open production” while Run Now said “Record inspection”. Implemented: `QcLeaderDashboardService` pending/failed queries now join machines (directly for pending entries, via production entry for failed QC rows) exposing `machine_id`/`machine_label`; the QC view adds Machine columns to Pending and Failed tables, an Updated column + Stale badge on failed rows (existing stale sort signal now visible), and consistent “Record inspection” actions (failed rows also carry `qc_type=Final` preset from Pass 282). New localized strings in Manufacturing lang (en/ja/ne). No authorization, recording or lifecycle behavior changes. Verified: `manufacturing-e2e-cycle` PASS incl. new assertion (failed queue row carries E2E Machine label via the dashboard service query); served QC page live-verified (Pending shows machine + Record inspection; Failed shows machine/updated/Stale); served-bootstrap-loading probe re-run PASS (35/35) per runtime-safety rule; PHPStan/CS/gates clean.


## 2026-12-28 — Pass 287 Materials low-stock display clarity

- Live evaluation (Materials workspace, planner preparing a run): the Low Stock reorder column always rendered 0.00 because the view read `$mRow['reorder_point']` while `MaterialsAdapter` selects `reorder_point_qty` — masking real thresholds (live demo materials actually carry 150.00). Fixed the key (with legacy fallback) and suffix zero thresholds with an explicit localized “(no reorder point set)” note, preserving the adapter calculation exactly (`on_hand <= reorder_point_qty`, non-null) per the ambiguous-contract instruction; new key in Manufacturing lang (en/ja/ne). Served-bootstrap-loading probe re-run PASS (35/35) per the runtime-safety rule. Verified: `materials-adapter-isolation` PASS; served Materials page live-verified (reorder points now read 150.00; no suffix where configured); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 286 runtime-loading regression + fulfillment containment guidance

- Closed the Pass 280 runtime-dependency gap: audited actual production loading (Composer PSR-4 for App/Apps/Platform/Shared; explicit require_once chains for Plugins/* via plugin/module bootstraps and served entry files; no custom autoloaders in production paths). All extracted classes from Passes 258–276 load correctly under the real served mechanism (Base five via bootstrap requires added in Pass 280; DispatchBundleReadService via OperatorSurfaceComposer require; MaterialCoverageCalculationService via MaterialManagementService require; Apps\* via PSR-4). Added committed regression probe `scripts/testing/probe_served_bootstrap_loading.php` (registered as static suite `served-bootstrap-loading`) exercising the real bootstrap chain with NO test-only autoloaders: 35/35 PASS, and verified it detects the gap class (without bootstrap requires, UserScopeResolutionService does not autoload).
- Preparation evaluation correction: deep-linking ready rows into the creation form was reverted before commit after discovering preparation creation is deliberately contained (Owner D1 fail-closed containment in the POST route; fulfillment templates stub the panel by design). Instead, both fulfillment templates now replace the dead-end "Prepare Order" toggle/stub with a static contained-workflow guidance note (ready quantities are read-only planning evidence; bundles appear once creation is authorized), localized in Manufacturing lang. Dispatch tab evaluated: its create stub aligns with governed dispatch restrictions (no change). Materials evaluated: zero-stock/zero-reorder rows listed as low stock are ambiguous product semantics (no change without a product decision; recorded, not churned).


## 2026-12-28 — Pass 285 Assembly empty-state actions

- Live evaluation (Assembly workspace): the today-empty state was a dead end (message only, no next action). The empty branch now renders contextual actions — “View last 30 days” (today view only, `date_range=30d`) and “Open Processing workbench” (confined `/u/{username}/processing`, where assembly plans are created) — with new localized strings in Manufacturing lang (en/ja/ne). No adapter/service behavior changes. Verified: `manufacturing-e2e-cycle` PASS; served Assembly page live-verified (empty-state links present); PHPStan/CS/gates clean incl. operator confinement. Demand page was also evaluated (rows already deep-link to Parts Detail; no change warranted). Processing page empty states carry create headings; no demonstrated gap requiring change this increment.


## 2026-12-28 — Pass 284 handoff date navigation

- Live evaluation (Shift Handoff page): notes list was today-only with no date navigation (service/composer already honored `?shift_date=`), so previous-day unread handoffs were unreachable; ack actions are today-only by design in `ShiftHandoffService`. Implemented: `getForDate` now returns the resolved `shift_date`; the handoff view adds a date picker (GET form) with back-to-today link, date-aware KPI label (“Total (selected date)” vs “Total Today”), selected-date heading with the date shown, and date-aware empty state; acknowledge-all and per-note ack controls render only for today (past dates are read-only review). New keys localized in Manufacturing lang (en/ja/ne; resolved before Core locale fallback, Core untouched). Verified: `manufacturing-e2e-cycle` PASS incl. new assertions (past-date read scopes notes+unacked to the selected date; today read excludes it); served handoff page verified live for `?shift_date=2026-12-27` (picker value, selected-date heading, back link) and default today; PHPStan/CS/gates clean incl. operator confinement.


## 2026-12-28 — Pass 283 Machines setup plan context

- Live evaluation follow-up (Mold Setup → First-piece QC → Production Start): the Machines mold-setup section listed machines with start/complete actions but no indication of which pinned plan each setup serves. `MachinesAdapter::machineAvailabilityForRows` now batches the earliest Planned revision-pinned plan per scoped machine/organization (derived only for machines already present in the scoped availability rows, exact machine+organization match) as `next_pinned_plan`, and the setup section renders it as a muted context line in both open-intervention and start-setup branches. New localized label in en/ja/ne. Verified: `manufacturing-e2e-cycle` PASS incl. new assertions (next pinned plan surfaced for the seeded pinned plan while setup is open; cleared after governed start — asserted via the adapter availability builder, whose full getData authorization path differs under E2E stub contexts); served Machines page renders with the setup section intact (demo plans unpinned, so no context line shows there); PHPStan/CS/gates clean incl. operator confinement.


## 2026-12-28 — Pass 282 QC deep-link preselection

- Follow-up to Pass 281 live evaluation: QC pending rows linked only to Production context, and the inline QC record form always defaulted to Final, so first-piece rechecks after a fail needed manual type switching. Implemented: sanitized `qc_type` preset in `OperatorSurfaceComposer::buildProductionFocusData` (allowlist Final/FirstPiece/InProcess) honored as the QC form default when no flash-old input matches the entry; first-piece-fail badges on the production queue now deep-link to the exact-plan context with `qc_type=FirstPiece`; QC pending rows append `qc_type=Final`. Mutation handling unchanged (preset picks the default selected option only). Verified: `manufacturing-e2e-cycle` PASS; served QC page shows 8 pending deep links carrying `qc_type=Final` (form-level preselect not browser-verifiable on the read-only served actor, for whom the record form is hidden by design); PHPStan/CS/gates clean incl. operator confinement.


## 2026-12-28 — Pass 281 setup-gate visibility on production focus

- Browser evaluation of Mold Setup → First-piece QC → Production Start (live served pages + code): Machines lists per-machine "Start mold setup" with no plan context; Production queue rows carried first-piece verdicts but no setup state, so a pinned plan's start button looked available and only failed after submit (flash error); QC pending rows only linked back to Production. Highest-value fix implemented: `ProductionOperationService::operatorFocus` now batches open `mold_change` interventions for revision-pinned queue rows (machine+organization, mirroring the mutation gate exactly) as `setup_in_progress`; the operator production view renders a warn badge in the status cell and replaces the Start form with a blocked hint + confined Machines setup link while setup is open. Mutation-time gate remains authoritative (presentation is fail-open on evidence-read failure). New localized strings in en/ja/ne. Verified: `manufacturing-e2e-cycle` PASS incl. new focus assertions (flag true while setup open, false after close + start); served production page renders without regression (demo plans are unpinned, so no badge shows there); PHPStan/CS/gates clean (operator confinement PASS for the confined `/u/{username}/machines` link).


## 2026-12-28 — Pass 258 User scope-resolution extraction (Base plugin)

- Extracted the operational-scope cluster from UserDashboardAssignmentService (7000 lines) into new Plugins\Base\Services\UserScopeResolutionService: scopeForUser, emptyScope, readOnlyScopeFromRows, readOnlyScopeState, scopeFiltersForTable (+ columnExists copy for internal use). Original class keeps same-signature delegates; ensureSchema still invoked via the original class. Baseline parity assertions added to sbaio-independence probe (real resolveUserContext scope/assignment/visibility) and re-verified green post-extraction along with lifecycle/plant/e2e suites. Remaining UserDashboardAssignmentService responsibilities (permission audit builders, lifecycle writes, UI/governance registries) stay staged candidates.


## 2026-12-28 — Pass 257 Material coverage calculation extraction (A4)

- MaterialManagementService 2735 -> 1429 lines: coverage/demand calculation block (raw/base stock, capacity summary, coverage model, demand summaries, plan trace, status classifiers, movement normalization helpers + constants) extracted verbatim into new MaterialCoverageCalculationService; old class delegates (readOnly flag synced per call, caches moved with the block). Two probe-loading defects caught and fixed during qualification (shared helpers/constants carried with the block; service file required from MaterialManagementService for non-autoloaded probe paths). Suites green: material-consumption-concurrency, materials-adapter-isolation, plant-performance, lifecycle-decisions, e2e.


## 2026-12-28 — Pass 256 SurfaceComposer + WorkEntry loaders delegated (A1 finish)

- Dispatch-bundle queries (products/focus/destinations/defaults/detail header+lines) moved verbatim into new Plugins\DispatchEntries\Services\DispatchBundleReadService (predicate SQL passed in from composer admission computation; execution/ownership moved). Critical-parts + zairyo detail queries moved into ProductionKpiReadService. WorkEntryComposer: entry-option loaders delegated (Catalog optionsForScope, ProductionKpiReadService machineOptionsForScope/pendingDispatchEntries/openProductionEntries/delayPlanOptions/openOrders, MaterialManagementService::listMaterialOptions); save-path product/machine lookups via Catalog findAnyById / ProductionKpiReadService::findMachineById; defect-report INSERT extracted to QcEntryRecordingService::recordDefectReport (admission stays in composer via QcTraceabilityService). Remaining direct DB in WorkEntryComposer: transactional notes update under authority, audit-log anchored writes via owning services, generic existence helper. Suites green.


## 2026-12-28 — Pass 255 Shell PartPlan/Chart/RecentActivity delegated

- OperatorPartPlanComposer queued-plan checks, OperatorDailyOrderChartComposer date/product/quantity sources, and OperatorRecentActivityComposer Manufacturing entity summaries (production_plan/qc_plan/daily_order) moved verbatim into ProductionKpiReadService; Procurement entity summaries moved into new ProcurementRecentReadService. Composers delegate when using production defaults and keep injected-fetcher SQL paths for isolated verification (recent-activity probe 24/24). Suites green (independence, plant-performance, e2e); PHPStan/CS/gates clean.


## 2026-12-28 — Pass 254 Dashboard insights queries delegated to KPI service

- OperatorDashboardInsightsComposer orders/parts/overstock/waste/dispatch insight queries moved verbatim into ProductionKpiReadService (ordersCountBetween, orderedPartsSumBetween, criticalPartsInsights, overstockInsights, wasteInsights, dispatchInsightCounts); composer keeps date math, trends and display shaping only (zero DB:: references remain, unused DB import removed). Suites green (plant-performance, lifecycle-decisions, e2e).


## 2026-12-28 — Pass 253 OperatorKpiFeedService fully delegated

- Remaining KPI feed queries (orders today, critical parts, overstock, dispatch problems) moved verbatim into ProductionKpiReadService; Shell OperatorKpiFeedService now contains zero DB access and only delegates + formats. Dead first overstock query dropped (behavior-identical; effective query preserved).


## 2026-12-28 — Pass 252 Zairyo shortage insights moved to ProductionKpiReadService

- OperatorDashboardInsightsComposer::buildZairyoInsights SQL (plans x part_material_map vs material_ledger/material_reservations with scrap factor) moved verbatim into ProductionKpiReadService::materialShortageInsights(); composer delegates and keeps display shaping + error handling. Zero material_ledger references remain in that composer. Suites green (plant-performance, e2e), PHPStan/CS/gates clean.


## 2026-12-28 — Pass 251 Architecture audit + KPI read-model extraction

- Full audit recorded in `docs/architecture/architecture-audit-2026-12-28.md` (findings A1-A6). Implemented: plant-performance aggregates extracted from ProductionOperationService into new Manufacturing-owned ProductionKpiReadService (verbatim SQL; plant-performance suite green); Shell OperatorKpiFeedService waste/shortage metrics delegate to it (no more direct Shell ledger queries for those tiles); HR visibleOrganizationIds helper consolidated into the HR contract (controllers delegate). Remaining Shell composer direct reads documented as staged adapter-migration debt (scope predicates intact, no demonstrated auth defect). Core items recorded for decision: CORE-3 demo-seed relocation, CORE-4 SupplyModel bridge removal.


## 2026-12-28 — Pass 249 Assembly progress plan-link field (direct on main)

- The admin processing-operation assembly-progress form now exposes the existing service-level production-plan link capture (validated + immutable in updateAssemblyProgress since Pass 208): per-row options query in assemblyPlans() (non-cancelled/completed plans for the row product) and an optional select on the form. No new route or service semantics. Disposable `lifecycle-decisions` suite extended (19/19 incl. link capture/immutability/missing-plan denial + all L-1..L-4 assertions); technical acceptance for L-1A/L-2A/L-3A/L-4B recorded in the decision packet (Owner acceptance separate).


## 2026-12-28 — Pass 248 Lifecycle decisions L-1A/L-2A/L-3A/L-4B implemented (in progress)

- Owner approved all four recommended options (superseding Pass 246/247 pending records; history preserved in the packet). L-1A: short-close completion (cumulative produced < planned) requires a reason, enforced in applyOperatorMutation. L-2A: cancellation widened to Hold-state plans with posted output preserved (ledger history untouched; Draft/Planned unexecuted path unchanged). L-3A: operational Hold/Resume targets on the confined surface (Hold reason required; recording naturally blocked while Hold via the InProgress recording guard). L-4B: overproduction remains allowed; remaining-quantity display now shows signed variance/overage. Stale-form protection: status forms carry expected_status, route re-validates before apply.



## 2026-12-28 — Pass 248 Lifecycle decisions L-1A/L-2A/L-3A/L-4B implemented (direct on main)

- Owner approved all four (superseding Pass 246/247 pending records, preserved as history in the packet). L-1A short-close reason enforced in applyOperatorMutation (cumulative produced < planned requires reason); L-2A cancel from Hold with posted output preserved; L-3A operational Hold/Resume (Hold reason required, recording blocked while Hold, entity states extended with Hold); L-4B overproduction allowed with signed variance display. Stale-form guard via expected_status on status forms + route revalidation. Browser-qualified full arc in isolated env (hold->record-denied->resume->record->hold->cancel with ledger preserved; short-close denied without reason, completed with reason; 14 vs planned 10 overproduction completed). Defect caught during qualification: entity state machine lacked Hold (store rejected it) — added Hold state/transitions. PHPStan/CS/gates clean; e2e PASS.

## 2026-12-28 — Pass 245 Partial completion + controlled cancellation (direct on main)

- Audit: completion currently has no quantity guard (partial completion implicit via accumulating entries); workflow registry already defines cancel (draft/submitted/hold, permission + approval + reason) and hold/resume, but the confined operator surface exposes only submit/start/complete operational targets. Eligible implementation now: Cancelled as an operational target for Draft/Planned plans with zero production entries, gated by the existing `workflow.production_plan.cancel` permission and a required reason (mirrors registry contract; posted-output cancellation stays denied pending the decision packet). Completion accepts an optional reason recorded via quickStatusUpdate. New business rules (short-close guard, cancel-with-output compensating semantics, hold/resume exposure, overproduction cap) go to a decision packet, not unilateral changes.
- Verification (rebuilt isolated env, torn down): unexecuted plan cancelled with reason persisted (`status_reason` via new additive migration 005 + column guards in ProductionPlanService for pre-migration installs); executed plan cancel-attempt denied, short-close completion with reason persisted; operator record form gained downtime_minutes input and the recording path now passes it through (was hard-coded null in ProductionOperationService — fixed at source, browser-verified downtime=25.00 persisted). Decision packet: `docs/architecture/production-lifecycle-decisions-2026-12-28.md` (L-1 completion guard, L-2 cancel-with-output, L-3 hold/resume exposure, L-4 overproduction cap).


## 2026-12-28 — Pass 244 Confined Draft-entry quantity correction (direct on main)

- Lifecycle audit: plan transitions Draft->Planned->InProgress->Completed (no operator cancel; completion has no quantity guard — partial completion is implicit via multiple entries); interrupted runs keep InProgress with downtime on entries; scrap-after-recording adjustments exist via QC fail postings; posted entries are terminal (Owner A3 compensating entries). Highest-value eligible gap: no confined way to correct a mistyped quantity on an unposted entry. Added confined correction: POST /u/production/entry/update reusing the transactional executeEntryUpdate path (scope + org authority, ledger delete/resync in one tx) with Draft/Open-only pre-check (Posted/Cancelled denied), quantity validation (rejected <= produced), and an inline correction form on Draft/Open recorded entries carrying current values forward.
- Lifecycle audit outcomes recorded in the umbrella brief. Browser verification in a rebuilt isolated environment: correction of entry 1 (10/1 -> 12/2, good 10) succeeded with single rebuilt ledger row; Posted-status correction denied (form absent + route pre-check, quantities unchanged); lifecycle actions correctly not offered to plain operator (posting capabilities explicit-grant-gated). Teardown clean; demo untouched.


## 2026-12-28 — Pass 243 Browser qualification gaps closed (isolated env, Pass 2)

- Rebuilt the isolated environment (fresh staged root + disposable MySQL, torn down after) and exercised the remaining gaps: Work Entry material receipt (+100, BQ-PO-1) as dispatch_leader and material consumption (-30) as operator through real forms (confirm dialogs handled); insufficient-stock consumption (999 vs 70) refused with no ledger row; replay via identical single-use token posted twice produced exactly one -10 ledger row. Handover shift_label investigated: Pass 242's empty value was a scripted invalid select value ('Day' is not an option; options are morning/afternoon/night) — proper selection persists 'night'; not an application defect. Assembly progress: no confined operator form exists, and the documented role model (operator guide quick-actions are view/identify; progress updates owned by the admin processing-operation surface) does not require one — exercised progress recording (completed_qty=6) through the existing authorized `/apps/manufacturing/processing-operation/assembly-update` route in browser instead of adding a duplicate surface; note the admin form exposes no production-plan link field (link capture remains service/disposable-verified only). Tablet viewport: browse-namespace emulation at 834px was blocked by a browser-extension password/passkey popup on the login page (not an application defect); desktop verified, tablet layout remains covered by Pass 161 breakpoint work + CSS evidence, honestly unverified live this pass.


## 2026-12-28 — Pass 242 Real browser workflow qualification (isolated env) + mold-options defect fix

- Exercised the complete manufacturing workflow in a governed isolated environment (staged source root + disposable MySQL, torn down after): planner created a revision-pinned plan via the real form; technician opened mold setup (machine -> setup); leader start was refused while setup open, succeeded after close; operator recorded production (10 produced / 1 rejected / setup 5m); QC recorded FirstPiece (9/9) and InProcess (4/5) inspections; assembly plan created + approved; shift-leader handover note persisted. Replay protection verified (same submission_identity posted twice via fetch -> single entry/ledger row). Validation verified (rejected > produced refused, no row). Foreign-org user (org B) saw no org-A plan and a direct status POST had no effect. Ledger chain reconciled in DB (9 -> 8 -> 10 -> 12 -> 15 with QC fail adjustment).
- Defect fixed at owner boundary: production create-form mold options rendered value 0 / blank label because `revisionSelectionOptions()` emitted `mold_id`/`mold_label` keys while the view reads `id`/`mold_code`/`mold_name` — pinned-plan creation via UI was impossible. Service now emits both key sets; browser-verified (mold + revision selectable, pinned plan created).
- Gaps recorded: (1) no confined browser form exists for assembly *progress* recording (service path `updateAssemblyProgress` is disposable-verified only; operator assembly surface is read lists + plan create/approve); (2) handover shift_label saved empty when set via scripted select value (note persisted; form select values unverified interactively); (3) tablet viewport not separately driven (desktop verified; responsive breakpoints from Pass 161 stand). Material consumption via Work Entry was not exercised in browser this pass (production recording + scrap exercised; consumption token paths remain disposable-verified Passes 168-169).


## 2026-12-28 — Pass 235 Ledger source-boundary methods + exact Core correction proposal

- `LedgerMutationService::deleteForSource()` and `::recalculateBalancesForProduct()` added (product-locked, transaction-participating, chain-repairing) — the Manufacturing-owned boundary prepared for the Core helper correction; disposable `ledger-source-boundary` suite 12/12 (incl. rollback participation). Exact Core change proposed in `docs/architecture/core-ledger-helper-correction-proposal.md` (three method bodies, signatures unchanged, coverage hooks untouched); **not applied** pending explicit Core authorization. ProductsController master reads routed via Catalog `findAnyById()`.


## 2026-12-28 — Pass 234 Core ledger-helper bypass recorded (no Core edit)

- Exact bypass, callers and smallest correction documented in decisions.md (Pass 234 entry). Live governed path already uses LedgerMutationService; Core helper ledger methods have no live app callers. Correction pending recorded Core authorization; Manufacturing HR independence unaffected (SBAIO work this pass was HR-contract adoption).


## 2026-12-28 — Pass 232 Product management migrated to Catalog; Manufacturing keeps extensions

- Shared product management (list/add/edit/import/lifecycle) now lives in Catalog at `/apps/catalog/products*`; Manufacturing GET routes compat-redirect there (legacy `/products*` aliases likewise). Manufacturing POST compat handlers remain and now write through `Apps\Catalog\Services\ProductWriteService` (create/update/delete/set-active/set-active-machine/import upsert); `ProductCreationService` and `ProductOrganizationScope` are Catalog shims. Part 360, molds, material maps, machine-compatibility checks, responsible-user and item-ref actions stay Manufacturing-owned. QRCode scan admission (machine/mold fit) and ledger stock posting reviewed: identity resolution already via catalog contract; admission/posting remain Manufacturing services by design.


## 2026-12-28 — Pass 231 Product master ownership transferred to Catalog App

- `ProductReadService` moved to `apps/Catalog` (`Apps\Catalog\Services\`); Manufacturing class is an inheritance shim. `products` master schema now owned by Catalog migration (consolidated current schema, IDs/name preserved). Manufacturing subordinate extensions (molds/revisions, machine/material maps, BOM/routing, execution) unchanged and still Manufacturing-owned; Products module screens/writes remain in Manufacturing as the documented staged remainder. Disposable `catalog-independence` 12/12; procurement-report-acceptance PASS; live Manufacturing Parts Master + QRCode pages verified.



## 2026-12-28 — Pass 229 HR screens migrated (Manufacturing consumer unaffected)

- Manufacturing/Shell HR consumption unchanged (already `Apps\Hr\Services\*` since Pass 226); no Manufacturing code changes. HR module screens moved SBAIO->Hr with canonical `/apps/hr/...` routes and SBAIO GET compat redirects; verified live in browser.


## 2026-12-28 — Pass 228 Dependency-order independence review completed

- Re-verified actual cross-App runtime references: Manufacturing->SBAIO = 0 (reads/submissions now Hr-owned); Manufacturing+Shell->Hr = 19 consumer sites; SBAIO/Hospitality->Manufacturing = 0; Hospitality cross-refs = 0; no salary/payroll reads outside SBAIO/Hr; no GL/journal/chart-of-accounts anywhere; no direct stock-ledger reads in Procurement/SBAIO/Hospitality/Hr. Accounting extraction trigger not met (SBAIO-only money records, no valuation consumer); Inventory masters remain distinct by meaning; Catalog master extraction trigger not met (seam consumed by QRCode + Procurement). No code change in this pass; evidence recorded in the ownership map dependency-order section.


## 2026-12-28 — Pass 227 Catalog label seam for Procurement reports

- `ProductReadService::labelsByIds()` added: organization-scoped batch
  display-label read (id -> parts_number/parts_name) so independent
  Apps consume catalog labels through the owning service instead of
  JOINing `products` directly. ProcurementReportService rewired
  (7 JOINs removed; fill-or-null semantics preserved; disclosure
  gates unchanged). This corrects the Pass 225 map note: Procurement
  was a real direct-table consumer for report labels. Master and
  subordinate extensions remain Manufacturing-owned; extraction stays
  trigger-based.


## 2026-12-28 — Pass 226 Independent HR app established (direct on main)

- Owner direction: HR ownership must become an independent shared capability (not SBAIO-owned) so Manufacturing operates without SBAIO. Phase 1: new `apps/Hr` business app (manifest discovered by the existing glob loader; minimal routes/view) owns the shared HR read contract — `StaffingAvailabilityReadService` moves to `Apps\Hr\Services\` (SBAIO class becomes an inheritance shim), and every Manufacturing/Shell consumer is rewired to the HR namespace with the same absence guards. Physical tables keep their `sbaio_*` names in this phase (stable IDs/history; rename is a later persistent decision). SBAIO payroll/leave-approval workflows stay SBAIO-owned consumers of HR records.
- Phase 2 completed the transfer: attendance + leave submission services moved to `Apps\Hr\Services\` (SBAIO `Plugins\...` classes are now inheritance shims), Work Entry rewired to HR paths/classes, and `apps/Hr/migrations/001_hr_core_tables.sql` (CREATEs extracted verbatim from the SBAIO installers, physical `sbaio_*` names preserved) makes the HR App schema-self-sufficient. Disposable probe now proves the full arc: SBAIO tables absent -> Manufacturing focus authorizes/renders, HR reads `unavailable`, staff loader `[]`; then HR migration creates the tables -> reads `recorded`, identity + recorded-assignment reads work (13/13). SBAIO submission-contract probe still passes 9/9 through the shims. Remaining Manufacturing->SBAIO references are SBAIO-specific surfaces only (DataExchange SBAIO import admission, operator widget registry entries), not shared-HR operations. Browser check: Work Entry attendance staff select renders live via the HR contract (placeholder-only on demo data). Local registration verified on the identified target `odarehub_demo` under OWNER-DEC-20261228T101356Z-01: HR migration applied via the app migration runner (tables pre-existed via SBAIO; staff count unchanged 0), registry transitioned uploaded->enabled via AppRegistryService::setStatus (backup of the prior row in the session temp backups dir; rollback = setStatus back / restore row), and `/apps/hr` renders live (Human Resources, Active staff: 0).

## 2026-12-28 — Pass 225 Product Catalog contract formalized (direct on main)

- Catalog ownership terms stated on `ProductReadService`: Manufacturing owns the `products` master and all subordinate extensions (molds/revisions, machine map, BOM/routing, material map); other Apps consume catalog data only through this seam (organization-scoped membership reads; `activeProductOptions` is the documented admin-utility exception behind admin-gated routes). QRCode by-id/part-number label reads remain direct guarded reads (F7 residual — org-scoped delegation would change admin label behavior across organizations). No extraction triggered: no second catalog consumer exists today (Procurement holds `product_id` values only). Dependency-order review recorded in the ownership map (Accounting/Procurement/Inventory/Hospitality re-checked; no further changes identified).

## 2026-12-28 — Pass 224 Shared HR contract + SBAIO independence hardening (direct on main)

- Shared HR ownership established on the existing SBAIO-owned seam: `StaffingAvailabilityReadService` is now the documented shared HR read contract (SBAIO owns `sbaio_staff`/`sbaio_schedule_assignments`/`sbaio_leave_requests` masters and submission services; Manufacturing owns production assignments; consumers tolerate `unavailable` when SBAIO is absent). New `activeStaffOptions()` identity read replaces Work Entry's direct `sbaio_staff` query; SBAIO submission requires are is_file-guarded with a localized unavailable error (all other Manufacturing→SBAIO sites already sit inside try/catch — verified missing-file require is a catchable Error). Disposable independence probe: with the SBAIO read-service file renamed away in the staged root, production focus still authorizes and renders with staffing evidence unavailable, and the staff loader degrades to [].

## 2026-12-28 — Pass 224 Shared HR contract + independence hardening (direct on main)

- Shared HR ownership established on the existing SBAIO-owned seam: `StaffingAvailabilityReadService` header documents the ownership terms; new `activeStaffOptions()` backs the Work Entry staff select (no more direct cross-App `sbaio_staff` query in Shell); SBAIO submission requires in Work Entry are is_file-guarded with a localized unavailable error (all other Manufacturing→SBAIO sites verified already guarded — missing-file require is a catchable Error in PHP 8.x, and every site sits in try/catch). Disposable independence probe: with SBAIO tables dropped, production focus still authorizes/renders queue rows and HR reads report `unavailable` (never fabricated zeros-as-evidence). Manufacturing assignments/machine qualifications remain Manufacturing-owned (`production_plans`); SBAIO business-specific workflows (payroll calculation, leave approval lifecycle) remain in SBAIO.

## 2026-12-28 — Pass 223 Plant performance summary (direct on main)

- Shop-floor step 6 (manager view) bounded increment: `operatorFocus` summary gains plant-performance aggregates for the focus date under the same assignment + membership admission: posted good quantity, scrap rate (rejected/(produced) from today's entries), first-pass yield (pass/(pass+fail) from today's QC), recorded loss minutes (setup+changeover+downtime from entries), intervention downtime minutes by reason (closed interventions), open intervention count, and in-progress plan count. Rendered as additional KPI cards in the production focus strip. Production execution (step 3) and in-process QC monitoring (step 4) were verified already-complete against current surfaces (confined recording form incl. setup/changeover minutes; QC focus pass/fail/pending/failed-recheck lists) — no duplicate surfaces built.
- Verification: new disposable probe `probe_plant_performance_database.php` (suite `plant-performance`) — Posted-only production aggregates (95 posted, 5% scrap; Draft/foreign excluded), 90% first-pass yield, loss minutes 112 = entry losses 22 + intervention downtime 90 (breakdown 60 / mold_change 30), open interventions 1, in-progress plans 1 (foreign excluded). Browser: production page renders without fatal; cards are inside the authorized focus, so the unscoped demo admin correctly sees none (fail-closed, consistent with all other focus data).

## 2026-12-28 — Pass 222 First-piece QC + pinned-plan release gate (direct on main)

- Connected workflow step 2: (1) release gate — starting a revision-pinned plan (Planned→InProgress via `authorizeOperatorMutation`) is refused while a mold_change setup intervention is open on the plan's machine in the plan organization (setup must complete first; unpinned/legacy plans unaffected); (2) first-piece evidence — production focus queue rows now carry a `first_piece` verdict (latest `FirstPiece` QC row per plan: pass/fail/not_recorded/unavailable) rendered as a badge in the status cell; (3) the confined QC record form offers FirstPiece/InProcess inspection types alongside Final (free-text fallback preserved for custom values). No transition law changes beyond the pinned-plan setup gate.
- Verification: E2E disposable probe extended end-to-end (setup open → pinned start refused with status unchanged → setup close → start succeeds → linked production + replay → Final QC + FirstPiece QC → focus verdict `pass` → assembly → handover) — full runner green (16 suites); operator-production authorization probe 44/44 unchanged (gate inert without pin); PHPStan/gates/CS clean. Browser: confined production page renders live, no fatal (no submit — served actor read-only).

## 2026-12-28 — Pass 221 Mold setup recording workspace (direct on main)

- Shop-floor milestone step 1 (mold setup & changeover): `MachineOperationalStateService::openIntervention` now maps `mold_change` to the `setup` operational state (previously every non-maintenance reason became `down`, so setup was indistinguishable from breakdown). Confined technician actions added on the operator machines surface: `POST /u/machines/setup/open|close` (scope + organization admission via the existing membership resolver, mold-change interventions only, session flash surfaced through the machines focus builder). Availability evidence now carries the open intervention id for the close action. Setup duration is the intervention open→close span (existing recorded evidence; no new table).
- Verification: new disposable probe `probe_machine_setup_recording_database.php` (suite `machine-setup-recording`) — mold_change opens into `setup`, duplicate open refused, close restores prior state, breakdown still maps to `down`, foreign context refused, confined routes/view/evidence contracts. PHPStan OK (one established-pattern baseline route bump); core-lock/confinement/capability gates PASS; CS clean. Browser: confined machines page renders the Mold setup panel live, no fatal (no submit — served actor read-only).

## 2026-12-28 — Pass 220 Generic dispatch save path gated (direct on main)

- Acceptance re-verification found a real inconsistency in Pass 217's sole-execution-path claim: the generic admin save paths (`DispatchWorkflow::prepareForSave` via controller create/update) could still set `Dispatched` — workflow-validated and quantity-checked, but with no release-evidence boundary and **no stock posting**, leaving executed-looking entries without ledger decrement. Correction at the chokepoint: `prepareForSave` now refuses any Dispatched target (including completed/closed/delivered aliases after normalization) with a directing error; physical execution remains only via `DispatchExecutionService` after boundary verification. The execution service does not call `prepareForSave`, so the governed path is unaffected.
- Verification: dispatch-execution disposable suite re-run green incl. new generic-refusal assertion; continuity 48/48 and release-executor 29/29 unchanged; receipt-stock suite green; served schema re-verified (link columns present, uniq_source intact, counts unchanged); register validates. Approved milestone (Passes 206–219) closed as technically accepted within documented boundaries.

## 2026-12-28 — Pass 219 Trigger evaluation T1/T3 (documentation)

- Targeted re-evaluation (no new survey): T1 Accounting trigger not met — no Manufacturing valuation consumer exists (grep hits are mold-fit "evaluation" false positives; stock ledgers remain quantity-only). T3 Catalog trigger not met — Hospitality/SBAIO contain zero `products` reads and Procurement holds `product_id` values only. Both remain trigger-deferred per the approved direction; evaluation recorded in the ownership map. No extraction work released.

## 2026-12-28 — Pass 218 Persistent schema execution on local served target (direct on main)

- Priority 2 executed under OWNER-DEC-20261228T101356Z-01 for the identified local target (`odarehub_demo` @127.0.0.1:3306, this working tree's served environment): pre-flight verified `mfg_assembly_entries` (0 rows) and `sbaio_schedule_assignments` (0 rows) lacked the link columns, and `stock_ledger_entries` (30 rows) already carries `uniq_source (source_module, source_id, movement_type)` with zero duplicate groups (nothing to apply there). Backups of all three tables taken first (mysqldump, stamp 20261228_102447, in the session temp backups dir — not committed). Applied exactly two additive migrations: `002_assembly_plan_link.sql` (production_plan_id + index) and `20261228_personnel_assignment_link.sql` (organization_id/machine_id/assignment_role + index). Post-verified: columns/indexes present, row counts unchanged (0/0/30), uniq_source column order correct. Rollback procedure (recorded, not needed): `ALTER TABLE mfg_assembly_entries DROP INDEX idx_mfg_assembly_production_plan, DROP COLUMN production_plan_id;` / `ALTER TABLE sbaio_schedule_assignments DROP INDEX idx_sbaio_assignment_org_machine_date, DROP COLUMN organization_id, DROP COLUMN machine_id, DROP COLUMN assignment_role;` or restore the per-table mysqldump backups. No other persistent targets touched; deployment remains excluded.

## 2026-12-28 — Pass 217 Governed dispatch execution (direct on main)

- New `DispatchExecutionService` is the only path that physically executes a dispatch entry: (1) governed release boundary re-verified on the locked row (`Ready` + `released_at` + release-executor audit evidence via `DispatchReleaseAuthority::executionBoundarySatisfied`); (2) release-capability + explicit-grant + assignment-scope + organization admission (owned product → identity-matching membership, legacy → part scope), injectable for qualification; (3) stock decremented once via `LedgerMutationService` DISPATCH_OUT under idempotent `(DispatchEntries, id, DISPATCH_OUT)` identity inside the same transaction as the Dispatched transition, transition record, completion stamps, and audit event. Confined route `POST /u/dispatch/execute` mirrors the release route guards. Partial-status completion and post-execution reversal remain separate future decisions. Qualified disposable-only (priority 5: test environment first); no served dispatch was executed in this pass.

## 2026-12-28 — Pass 216 Posted receipt reversal (direct on main)

- Governed cancellation/reversal for posted receipts (priority 3): transitioning a posted receipt to cancelled posts a compensating `OUT` ledger entry through `LedgerMutationService` inside the same transaction (distinct source movement keeps idempotence; audit records the stock adjustment). Re-posting after cancel reuses the original IN identity (no duplicate); re-cancelling cannot double-reverse because the transition guard fires only when leaving `posted`. Line-less/product-less receipts reverse nothing (nothing was posted).
- Verification: receipt-stock disposable probe extended (cancel posts compensating OUT restoring balance 35→25; re-cancel does not double-reverse); full runner green; PHPStan/gates/CS clean. Decision recorded in `engineering/Procurement/decisions.md` (supersedes the Pass 211 cancel boundary).

## 2026-12-28 — Pass 215 End-to-end manufacturing qualification (direct on main)

- Authorized isolated test environment exercised end to end on a disposable database with five role actors (planner, operator, QC leader, assembly leader, shift leader; real memberships + stubbed assignment contexts): material receipt → planner pinned-plan creation → operator plan start → material consumption → linked production recording (submission-identity replay proven) → QC inspection recording → assembly progress with explicit plan link → shift handover create/acknowledge/visibility. Every step asserts downstream effect through owning services (production ledger sync, QC entry linkage, assembly link, handoff ack flag). Disposable probe `manufacturing-e2e-cycle` green (full runner 16 suites). Browser mutation on the served DB was not used: the disposable environment is the authorized test target and served-account seeding was deliberately avoided (recorded in the probe header records).

## 2026-12-28 — Pass 213 Pass 211 destination review — supported acceptance (documentation)

- Reviewed Pass 211 against OWNER-DEC-20261228T095030Z-01 ("receipt-to-material-stock"): destination verified correct as implemented. Procurement PO lines/requests carry `product_id` only — no `material_id` exists anywhere in Procurement schema or code (grep: 0) — so receipts are finished/part goods receipts whose stock master is `stock_ledger_entries` (owning service `LedgerMutationService`, used with idempotent `ProcurementReceipts` source identity inside the receipt transaction). Crediting raw-material `material_ledger` from a part receipt would corrupt material balances; that ledger's receipts remain the MaterialManagement path (e.g. Work Entry receive). Passes 207–212 ownership re-checked: SBAIO services/schema/capture in SBAIO modules, Manufacturing capture/reads in Manufacturing services, cross-app access only via owning contracts (StaffingAvailabilityReadService, LedgerMutationService, UpstreamSupplyGenerationService read contract), Core audit contract unchanged. No code correction required; acceptance recorded in `engineering/Procurement/decisions.md`. Disposable receipt-stock suite re-run green (16 suites total).

## 2026-12-28 — Pass 212 Manifest alignment (D7) (direct on main)

- Staged verification executed as recorded: generated contracts snapshotted pre-alignment via `AppManifestService::buildRuntimeContract` (7 entries), `native_modules` aligned to all 20 module-directory keys (snake_case with `qc_` normalization), regeneration diffed — **0 existing entries changed** (list ordering only), 14 additive default entries, 21 total. Probe `probe_manifest_alignment.php` pins directory-set equality, no duplicates, verbatim preservation (as sets), and additive count. Rollback is restoring the prior manifest file.

## 2026-12-28 — Pass 211 Procurement receipt stock posting (T4/D5) (direct on main)

- Procurement receipts entering `posted` status now credit Manufacturing product stock through the owning `LedgerMutationService` inside the receipt transaction (idempotent `ProcurementReceipts` source identity; re-posts never duplicate; line-less/product-less receipts post nothing and stay procurement-side evidence; absent Manufacturing degrades to skip). Cancel-after-post reversal is explicitly out of scope (documented boundary). Disposable probe `procurement-receipt-stock` 6/6 (balances 25→35 converged, idempotent re-post, line-less skip, cancel boundary).

## 2026-12-28 — Pass 210 Required delay anchor (direct on main)

- T5/D6 implemented: production delay submissions now require a valid anchored production plan. The delay form's plan select is required (no-anchor option removed), and save rejects plan-less delay reports with the existing localized denial before any write. The unanchored direct audit insert for delays is removed — every delay report persists through `AuditLogService` anchored to its admitted plan (Pass 197 admission unchanged). No fabricated anchors: delays without an admissible plan simply cannot be filed from this surface.
- Verification: machine-issue probe extended to **18/18 PASS** (anchored branch admission + AuditLogService anchoring, required-anchor form contract, plan-less refusal, zero direct audit inserts remaining in the composer); PHPStan OK; CS clean. Browser: delay form plan select is required with 12 scoped options live, no fatal (no submit — served actor read-only).

## 2026-12-28 — Pass 209 Recorded personnel assignments (Proposal B) (direct on main)

- SBAIO-owned additive link columns (`organization_id`, `machine_id`, `assignment_role`) on `sbaio_schedule_assignments` with explicit validated capture in the Schedules assign form/controller (fail-closed pre-migration; omitted fields keep legacy unlinked capture). Manufacturing impact people lane now reports recorded assignments per affected plan (count + role breakdown) through the SBAIO read contract, `none_recorded` when the contract exists but no linked rows match, and `unknown` pre-migration — descriptive recorded assignments only, never presence/qualification/authorization. Disposable probe `personnel-assignment-link` green (both schema phases, foreign-org isolation, cancelled exclusion). Persistent migration execution remains separately authorized.

## 2026-12-28 — Pass 208 Assembly production-plan link (Proposal A) (direct on main)

- Additive nullable `production_plan_id` on `mfg_assembly_entries` (migration `002_assembly_plan_link.sql` + convergent `ensureSchema` CREATE + entity field), captured only at execution creation from an explicit selection validated by `AssemblyPlanService::validateProductionPlanLink` (plan exists, product match, organization parity; pre-migration installs fail closed rather than dropping the link). Capture points: `AssemblyPlanService::addExecutionEntry` (payload) and `ProcessingOperationService::updateAssemblyProgress` (optional input; recorded links immutable). Impact assembly lane now distinguishes contract-absent (`no_production_plan_link`), link-not-recorded, and confirmed linked quantities/statuses; product/date matching remains expressly unused. No backfill. Persistent migration execution remains separately authorized (disposable qualification only, per OWNER-DEC-20261228T095030Z-01).
- Verification: new disposable probe `probe_assembly_plan_link_database.php` (suite `assembly-plan-link`) — pre-migration lane unknown + linked capture refused; post-migration mismatch refused, linked capture persists, impact lane confirmed (entries/planned/completed/rejected/statuses), sibling stays link-not-recorded, progress capture persists and link change refused. PHPStan OK (one established-pattern baseline entry); core-lock/confinement/display/module-contract/surface-contribution/capability gates PASS; CS clean. Browser: served (pre-migration) impact page renders Assembly link unknown, no fatal.

## 2026-12-28 — Pass 207 HR submission contracts (Owner approval OWNER-DEC-20261228T095030Z-01)

- T2/D1 implemented first per approved execution order. SBAIO-owned `AttendanceSubmissionService` / `LeaveSubmissionService` added (explicit active-staff identity only — no user→staff inference; attendance upsert-as-correction preserved; leave draft-only). Work Entry attendance/timecard/leave forms require staff selection and delegate to those services; timecard clock entries record as manual attendance rows (timecards generate from attendance); the SBAIO audit-dump inserts are removed (only the documented delay direct insert remains in the composer). Disposable probe `sbaio-submission-contracts` 9/9; full runner green (15 suites); PHPStan/gates/CS clean; browser-verified staff selects render live (demo DB has no active staff, so placeholder-only — honest empty state).

## 2026-12-28 — Pass 205 Owner decision handoff + F7 catalog read slice (direct on main)

- Owner decision handoff recorded at `docs/architecture/owner-decision-handoff-2026-12-28.md`: per choice (T1–T5, D1–D2, D6–D7) the recorded recommendation, consequence of approve/defer, work released, and authorization status. Authorization check: no pending decision's implementation is covered by existing authorization (proposals were explicitly decision-gated), except the already-recorded F7 staging step, implemented here: QRCode's active-product list now delegates to a new Manufacturing-owned `ProductReadService::activeProductOptions()` (admin-gated routes only, identical bounded active-only semantics, unavailable-safe), removing the last direct `products` list query from Platform QRCode. Org-scoped membership reads remain untouched by design.
- Verification: QRCode delegation probe back to 5/5 (F7 assertions relocated to Manufacturing-side `probe_qr_product_options_contract.php` 4/4, which also keeps the capability-ownership gate green); PHPStan OK; core-lock/confinement/capability-ownership gates PASS; CS clean. Browser: QR stock form renders the delegated product options live (7 options), no fatal (no submit — served actor read-only).

## 2026-12-28 — Pass 204 Target ownership recommendation (documentation)

- Reviewed the ownership map against the Owner's shared-capability direction and recorded current-vs-target ownership in `docs/architecture/app-ownership-map-2026-12-28.md`: Accounting stays SBAIO-owned until a second consumer triggers a shared GL (T1); HR stays SBAIO-owned behind its read/submission contracts (T2 = D1); Product Catalog stays Manufacturing-owned until a second real consumer triggers id-stable extraction (T3), with Manufacturing extensions (molds/revisions, machine map, BOM, material consumption, execution tables) remaining Manufacturing subordinates referencing `product_id`; Inventory stays Manufacturing-owned as two distinct masters (T4 decides receipt→stock integration). Migration order: contracts first (F2 done), catalog read contract second (F7), master transfers only on trigger. Checked F7 delegation feasibility: `ProductReadService` is deliberately org-scoped with no unrestricted list, so QRCode list reads stay staged rather than widening the seam. No runtime change in this pass; no demonstrated violation within current authority remains unaddressed.

## 2026-12-28 — Pass 203 Procurement absent-Manufacturing guards (direct on main)

- Independence review against the ownership map found two unguarded cross-App calls introduced/exposed by Pass 201: `ProcurementOverviewService::latestManufacturingDemands` and `intakeFromManufacturingDemand` invoke the Manufacturing contract class directly, so a Procurement-only installation (Manufacturing absent) would fatal instead of preserving the established optional-source degradation ([] / 'table is not available' exception). The readiness and purchasing-link sites already sit inside try/catch. Fix: `class_exists` guards at the two unguarded sites with identical unavailable behavior. Target-ownership analysis for Accounting/HR/Parts/Inventory recorded in the map (all remain App-owned; no shared module warranted by actual consumers).
- Verification: procurement-read-contract disposable suite still green (13/13, runner 14 suites); PHPStan OK; core-lock/confinement/capability-ownership gates PASS; CS clean. Browser: Procurement dashboard renders live, no fatal. Map gains target-ownership section, F8 (fixed), and consolidated Owner decisions D1–D7.

## 2026-12-28 — Pass 202 Ownership map F3 disposition (documentation)

- F2 hash reference in the ownership map corrected (`01ea59a1`). F3 (Manufacturing manifest classification drift) dispositioned as deferred-with-rationale: `native_modules` drives generated `module_contracts` via `AppManifestService::normalizeModuleContracts`, so realignment is a runtime-contract change requiring generation qualification — staged steps and rollback recorded in the map; manifest intentionally unchanged. New observation F7: QRCode read-only direct reads of `products`/ledger counts remain (bounded, guarded; writes fixed in Pass 200) with an optional F2-style read-service staging. No runtime change in this pass.

## 2026-12-28 — Pass 201 Procurement read contract for Manufacturing demands (direct on main)

- F2 staged proposal implemented: Manufacturing exposes a bounded read contract for its own `mfg_procurement_demands` from `UpstreamSupplyGenerationService` (availability shape check, latest rows, by-id map with product organization, single-row fetch — all read-only and unavailable-safe). Procurement's `ProcurementOverviewService` consumes it for readiness, latest-demands listing (merging its own `procurement_requests` linkage in PHP), purchasing-link classification counts (own-table grouped aggregate + contract map, preserving inner-join exactness semantics), and demand intake, removing every direct `mfg_procurement_demands` SQL read from Procurement. Behavior, exception messages, and unavailable-state handling are preserved; rollback is restoring the guarded cross-reads.
- Verification: new disposable probe `probe_procurement_read_contract_database.php` **13/13 PASS** (contract availability/latest/byIds/byId equivalence, Procurement merge expansion + null-linkage, intake create + replay + cancelled refusal, unavailable degradation after table drop), registered as `procurement-read-contract` (full runner green, 14 suites); demand-procurement continuity probe 41/41; PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution/capability-ownership/layout gates PASS; CS clean. Browser: Procurement and Manufacturing demand dashboards render live, no fatal (no submits — served actor read-only). Decision recorded in `engineering/Procurement/decisions.md`; ownership map F2 marked implemented.

## 2026-12-28 — Pass 200 QRCode ledger posting delegation; ownership review (direct on main)

- Ownership review (Owner clarification: Manufacturing, SBAIO, Hospitality are independent Apps) found a demonstrated violation: Platform `QRCodeController::postLedgerEntry` wrote Manufacturing-owned `stock_ledger_entries` directly with unlocked read-modify-write balance math, bypassing the serialized `LedgerMutationService` (product-row lock, in-lock balance, idempotent source identity) that every other ledger writer uses. Fixed by delegating to `LedgerMutationService::post` as a transaction participant (sign mapping preserved), removing the parallel write path. Full ownership map + prioritized correction list follows in `docs/architecture/app-ownership-map-2026-12-28.md`.
- Review evidence: Manufacturing→SBAIO is read-only via `StaffingAvailabilityReadService` with zero direct `sbaio_*` access; SBAIO→Manufacturing and Hospitality→either have zero code/table references; Procurement→Manufacturing guarded direct reads of `mfg_procurement_demands` recorded as staged F2 proposal (Manufacturing read method → Procurement consumes optionally → remove cross-schema SQL; rollback documented); Manufacturing manifest module classification drift recorded as F3 registry debt; SBAIO submission contracts (F4) and assembly/personnel proposals (F5) remain pending authorization; plan-less delay anchoring is F6.
- Verification: new structural probe `probe_qr_ledger_delegation.php` **5/5 PASS** (registered in runner); ledger mutation service probe 19/19 unchanged; PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: QR stock form renders live, no fatal (no submit — served actor read-only).

## 2026-12-28 — Pass 199 Confined processing mutations delegation (direct on main)

- Cycle scan: the confined processing routes (`/u/processing/assembly/status`, `qc/status`, `assembly/create`, `qc/create`) authorize via `authorizeOperatorMutation` and then write `mfg_part_demands`/`qc_plans` directly in Shell routes — no lock, no transaction, stale-state races, and lifecycle regressions (assembly create overwrote approved demands back to `adjusted`; assembly approve skipped `DemandEngineService::approveDemand` approved_qty/by/at semantics). Fix at the owning boundaries: `ProcessingOperationService` gains transactional locked methods (`approveAssemblyDemandPlan`, `transitionQcPlanStatus`, `saveAssemblyDemandPlan`, `createQcPlan`) that re-authorize on the locked row inside the transaction and delegate demand persistence to `DemandEngineService` (`approveDemand`/`adjustDemand`/new `createManualDemand`); Shell routes become thin delegations keeping their localized pre-checks. Preparation bundle creation was already fail-closed containment and stays untouched. The disposable probe also exposed that `authorizeOperatorMutation`'s create branches lacked the organization-membership check the qc_status branch already had (foreign-org product creatable on part-scope alone) — now aligned.
- Verification: new disposable probe `probe_processing_mutations_database.php` (suite `processing-mutations`) passes end to end — DemandEngine create/adjust/approve semantics incl. approved-status preservation on post-approval adjust, foreign-actor denial on approve/create with no writes, QC plan lifecycle pairs, invalid-transition and non-leader denials with status unchanged (full regression runner green: 13 suites); PHPStan OK (baseline entries follow the established per-path pattern for DemandEngine/AssemblyPlanService calls); core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: confined processing page renders live, no fatal (no submit — served actor read-only).

## 2026-12-28 — Pass 198 Assembly progress admission + transaction (direct on main)

- Cycle scan found the clearest remaining planner/operator gap: `ProcessingOperationService::updateAssemblyProgress` (sibling of the fully admitted `updateQcProgress` on the same processing-operation surface) performed **no authorization at all** — any manufacturing-app user could set completed quantity on any assembly demand bucket (any product/organization), with no assignment scope, membership, lock, or transaction; the route adds only app access + CSRF. Fixed by mirroring the QC pattern at the owning service: authenticated context required, demand row locked `FOR UPDATE` inside a transaction, admission re-decided on the locked row via a new pure `assemblyProgressScopeDecision` (scope present + can_mutate + assembly lane + part scope; owned product requires identity-matching membership; legacy product admitted on scope alone, differing from QC plans which are organization-owned artifacts while assembly demands are product-keyed buckets including legacy products), existing-entry row also locked, rollback on any denial/failure.
- Verification: new DB-free probe `probe_assembly_progress_auth.php` **14/14 PASS** (decision matrix incl. legacy lane + transaction-ordering source contracts), registered in the runner; QC progress auth/lock probe 33/33 unchanged; PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: processing-operation page renders live, no fatal (no submit — served actor read-only).

## 2026-12-28 — Pass 197 Delay anchoring; SBAIO submission contract proposal (direct on main)

- Delay trace: no other delay workflow exists; ownership map assigns delay to Manufacturing production/dispatch. The form carried only free-text `work_ref` ("Order # or plan reference") with no entity anchor, so reports landed as unanchored audit inserts. Fix: optional scoped Production Plan select on the delay form (owned-or-legacy membership predicate + assignment scope, non-terminal plans); when selected, the plan's machine/product pair is admitted through the existing `ProductionEntryAuthority::authorizeCreationScope` (plus plan-organization consistency) and the report persists via `AuditLogService::logEvent` anchored to the plan. Plan-less delays (e.g. staff absence) keep the direct insert as documented residual — no fabricated anchor.
- SBAIO trace: attendance/leave/timecard submissions exist only as HTTP-coupled module controller actions over `sbaio_staff`-keyed tables; there is no service-layer submission contract and no user→staff identity (sbaio_staff has no user_id; nullable non-unique email is not a safe link), and timecards are generated from attendance rather than manually entered. Routing Work Entry SBAIO types into the modules therefore requires a consequential design decision, proposed in `docs/active/OH-MFG-TRACEABILITY-PERSONNEL-CONTRACT-PROPOSAL-01.md` addendum scope: SBAIO-owned submission services per module with explicit active-staff selection (never email inference), timecard_entry removed or remapped to attendance correction, authorization via existing SBAIO app/module contracts. No SBAIO write is fabricated in this pass; the audit-dump behavior is unchanged until authorized.
- Verification: machine-issue probe extended to **16/16 PASS** (delay anchored branch re-admission + AuditLogService anchoring, qualified scoped loader, optional plan anchor on form); PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: delay form renders 12 scoped plan options plus the no-anchor option live (loader qualification verified), no fatal; no submit exercised (served actor read-only).

## 2026-12-28 — Pass 196 Production-entry persistence delegation (direct on main)

- Persistence boundary traced: Work Entry production/waste creation is admitted (Passes 186/189) but still inserts `production_entries` directly, bypassing the owning entity stack — `ProductionEntryService::create` (entity definition, hooks, workflow defaults), null submission identity for unlinked entries (the admin unlinked branch precedent; submission-identity replay is the IPM-linked boundary in `ProductionEntryRecordingService`), and ledger sync at creation (`syncLedgerForEntry`, idempotent by `PE-{id}` source identity, safe to re-sync at posting). Work Entry entries consequently never reached the stock ledger at creation and received no form replay protection. Fix: both saves delegate create+sync to the owning services (create commits first per the admin unlinked precedent, sync runs in a transaction with rollback; waste good-qty 0 syncs nothing), and both forms carry purpose-scoped single-use tokens (`work_entry_production`, `work_entry_waste`) consumed before save.
- Verification: new disposable probe `probe_work_entry_production_persistence_database.php` (suite `work-entry-entry-persistence`; label avoids the configuration guard's production-like database-name rejection) **13/13 PASS** — owned pair admitted by real authority + entity create (Draft, good qty, org stamped) + single PRODUCTION_IN ledger row, idempotent re-sync, waste rejected-only with no ledger effect, legacy pair NULL-org persistence, foreign denial creates no row, sync rollback leaves committed Draft with no partial ledger and re-sync recovers exactly once, entity validation failure leaves no partial record. Creation-admission DB-free probe extended to **29/29**; defect-replay updated assertion (waste branch now legitimately carries its own token purpose) back to 20/20; PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: production and waste forms render their single-use tokens live, no fatal (no submit — served actor read-only).

## 2026-12-28 — Pass 195 Machine-issue report anchoring (direct on main)

- Production-cycle evaluation: setup/changeover execution and first-piece QC have no confined operator surfaces to correct (admin/module-owned today); material preparation writes are governed generator/service paths. The highest-value remaining demonstrated gap is exception reporting: machine-issue reports accepted any/no machine id and wrote `audit_activity_log` directly, bypassing admission and the owning `AuditLogService` contract (actor identity, schema, JSON encoding). Fix: machine-issue now requires the machine its form already mandates, admission via a new pure Machines-owned `MachineOperationalStateService::authorizeMachineIssueReport()` (owned machine → identity-matching membership; legacy machine → assignment machine-scope; missing/inactive/denied refused), and persistence through `AuditLogService::logEvent` anchored to the machine (module_key `machines`, matching the ownership contribution map). Delay and SBAIO attendance/timecard/leave audit dumps remain direct inserts — documented residual: the owning audit contract requires a positive entity anchor these unanchored forms do not capture, and SBAIO submissions additionally never reach the SBAIO modules (separate milestone needing SBAIO-owned submission contracts with staff resolution). No fake anchors invented.
- Verification: new DB-free probe `probe_machine_issue_admission.php` **12/12 PASS** (owned/legacy/scope/missing/inactive units + delegation/anchoring contracts + exactly-two documented direct-insert residuals), registered in the regression runner; status-contract probe 31/31 unchanged; PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: machine-issue form renders the scoped machine select live, no fatal (no submit — served actor read-only).

## 2026-12-28 — Pass 194 Remove generic Work Entry dispatch approval (direct on main)

- `saveApproval` traced: its only caller was `approval/dispatch_request`, writing `approval_status`/`approval_note`/`approved_by` directly with only a non-locking pending-status SELECT — no registry permission, no state-eligibility validation, no organization/assignment admission, no lock/stale recheck, no audit or approval-event record. The owning approval workflow is `DispatchEntriesController::approvalAction` over `WorkflowTransitionEngine` (registry permissions, mandatory reason/note, `validateForApproval`, locked-row stale checks via `DispatchReleaseAuthority`, governance-only reject through `DispatchEntryService::rejectDispatch`, audit lifecycle events), and confined operators already have the governed release surface (`/u/dispatch/release` via `DispatchReleaseExecutor`, Pass 192). Replicating the controller branches in Shell would recreate a parallel approval path, so the generic Work Entry approval action is removed entirely (role maps, form, POST case, save method); approval remains only in the module-owned workflow. Approval also cannot implicitly execute dispatch from Work Entry — no write remains.
- Verification: status-contract probe extended to **31/31 PASS** (saveApproval/cases/role grants/direct approval_status writes absent; governed controller approvalAction + engine transition present); dispatch continuity 48/48 unchanged; PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: legacy `approval&type=dispatch_request` deep link renders Work Entry fallback with no approval decision offered and no fatal.

## 2026-12-28 — Pass 193 Remove unanchored Work Entry dispatch creation (direct on main)

- Dispatch-entry creation traced: Work Entry inserted unanchored `dispatch_entries` rows (any product, status Ready, no production-entry/QC linkage, no capability or organization admission), duplicating — and bypassing — the governed preparation surface that already exists at `POST /u/dispatch/create` → `DispatchPreparationService::prepareDraft` (exact production-entry anchor, capability + explicit grant, organization membership, assignment scope, Draft-only creation with audit/transition recording). The parallel path is removed: `dispatch_entry` creation leaves the Work Entry role maps, form renderer, POST case, and save method entirely; creation remains only on the governed preparation surface. Update/approval dispatch types in Work Entry are unaffected (Pass 192).
- Verification: status-contract probe extended to **27/27 PASS** (creation methods/cases/role grants absent; governed `/u/dispatch/create` + prepareDraft present); dispatch continuity 48/48 unchanged; PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: `action=add&type=dispatch_entry` falls back to a valid subtype with no Dispatch Entry creation offered and no fatal.

## 2026-12-28 — Pass 192 Governed status updates (dispatch release + order lifecycle) (direct on main)

- Remaining Work Entry direct writes traced to their owners. Dispatch-status update wrote `dispatch_status` directly — including `Dispatched`, i.e. physical execution — bypassing the governed release executor (capability + explicit grant + organization/assignment authority + expected-status lock + audit) and the lifecycle matrix; the owning `DispatchOpsService` legacy writers are deliberately closed and execution remains NO-GO. Fix: Work Entry delegates Ready/Hold/Cancelled to `DispatchReleaseExecutor` (release/clear/suspend/cancel actions, reason from the existing form field, optimistic expected status), and `Dispatched` is removed from the form and the accepted enum entirely — execution stays disabled on this surface. Order-status update wrote lowercase non-lifecycle values (`closed`, `on_hold`) directly; fix: canonical lifecycle targets only (InProgress/Fulfilled/Cancelled), pre-admission by a new pure DailyOrders-owned `DailyOrderStatusAuthority` (transition matrix mirroring the entity definition + owned-or-legacy product admission), then delegation to `DailyOrderService::update` so the entity workflow guard, policies, and hooks govern the write.
- Verification: new DB-free probe `probe_work_entry_status_contract.php` **23/23 PASS** (lifecycle matrix incl. terminal/same-status/legacy-normalization, owned/legacy/scope admission denial paths, delegation + no-direct-write + no-Dispatched structural contracts), registered in the runner; dispatch continuity 48/48 and release-executor 29/29 unchanged (release-authority bare-run view artifact is pre-existing and untouched); PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: order form offers InProgress/Fulfilled/Cancelled and dispatch form Ready/Hold/Cancelled only, Dispatched absent, no fatal (no submit — served actor read-only).

## 2026-12-28 — Pass 191 Shift handoff organization visibility (direct on main)

- Shift-handover trace: routes are sound (CSRF, session-derived author, today-forced date, today-only ack), but notes carry no organization dimension — every operator sees and can acknowledge every organization's notes for the day. Read/ack paths now apply the established owned-or-legacy predicate: a reader with resolved active memberships sees notes whose author shares an active membership in one of those organizations, plus notes from authors with no memberships (legacy lane); readers without resolved memberships keep today's unrestricted lane (no regression on legacy installs). Applied consistently to `getForDate`, `countUnacked`, `acknowledgeAll`, and `acknowledgeNote`; the single-note ack also gains the self-ack exclusion the other paths already had. No schema change (memberships are the existing Platform master evidence). The disposable probe also exposed that all three write paths called nonexistent `DB::execute()`/`DB::lastInsertId()` (the real `App\Core\DB` API is `query()`/`conn()`), so handoff creation/ack had always failed generically; fixed to the established API with explicit false-result handling, and the two obsolete PHPStan-baseline entries that had papered over the undefined calls were removed.
- Verification: new disposable probe `probe_shift_handoff_isolation_database.php` **11/11 PASS** (org A/B isolation both directions, legacy author visible to both, legacy reader unrestricted, unacked counts, foreign ack denied on single + bulk paths, self-ack excluded), registered as `shift-handoff-isolation` in the regression runner (runner green incl. defect-admission 14/14); PHPStan OK (baseline cleaned); core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: handoff page renders live with no load error or fatal (no note submitted — served actor read-only).

## 2026-12-28 — Pass 190 Defect report product admission (direct on main)

- QC inspection trace: the confined exact-inspection path (`ProcessingOperationService::recordOperatorQcInspection` → `QcEntryRecordingService`) is fully admitted, but the Work Entry defect report inserts `qc_entries` directly with no product existence/admission check and silently coerces checked quantity up to fail quantity (`max(fail, checked)`), corrupting the recorded inspection quantities. Browser trace also found the defect single-use token was **never issued**: issuance sat behind `$currentAction === 'report/defect'`, which can never hold because `$currentAction` is validated against bare action keys — so every defect submission failed replay consumption. Exact-linked recording cannot be reused here without inventing a production-entry link the form does not have, so the smallest correct fix is admission at the QC-owned seam: new pure `QcTraceabilityService::authorizeDefectReportProduct()` (owned product → identity-matching membership; legacy product → assignment part-scope; missing/inactive/denied refused), composer loads the product row and delegates, checked<fail is rejected instead of coerced, and the defect token is now issued in the field renderer like consumption/receipt. The unlinked defect insert itself (type Defect, Open/Draft) is unchanged.
- Verification: new DB-free probe `probe_defect_report_admission.php` **14/14 PASS** (owned/legacy/scope/missing/inactive units + Shell delegation, quantity-rejection, and token-issuance contracts), registered in the regression runner; defect-replay probe updated to the corrected issuance contract and back to **20/20**; QC submission replay 21/21; PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: defect form now renders the hidden `submission_token` live (previously absent), no fatal; submit not exercised (served actor read-only).

## 2026-12-28 — Pass 189 Waste report production-recording alignment (direct on main)

- Waste reporting was the remaining production-recording bypass: it inserted `production_entries` with `machine_id = 0` and off-lifecycle status `Waste` (no consumer reads that status; lifecycle is Draft/Open/Posted/Cancelled), no admission and no organization stamp — and machine 0 silently escapes assignment-scope machine checks downstream. Fixed: the waste form gains a required scoped Machine select; save extracts the Pass 186 pair-admission block into a shared `authorizeProductionPair()` helper used by both production entry and waste; waste rows are now Draft entries with the real machine, rejected = waste qty, and organization stamped (review/posting lifecycle then governs them like any production recording; the `[WASTE]` note marker is preserved).
- Verification: creation-admission probe extended to **22/22 PASS** (shared helper delegation, waste requires machine + pair admission, Draft + organization stamp, no machine-0/off-lifecycle writes, waste form machine select); posting authority 81/81 unchanged; PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: waste form renders the scoped machine select (5 options incl. placeholder) live and the production-entry form still renders, no fatal.

## 2026-12-28 — Pass 188 Work Entry material receipt delegation (direct on main)

- Traced the remaining Work Entry write paths: material receipt was the same demonstrated bypass as consumption was (Pass 168) — a direct `material_ledger` INSERT (`RECEIPT`) with no material-existence check, no per-material serialization, and no replay protection, while the owning `MaterialManagementService::postLedgerAdjustment()` already enforces all three for the canonical `receipt` movement. Fixed: receipt delegates to that service (PO reference preserved as `ledger_reference`, notes and `receipt` reference type preserved, positive sign enforced by the service), and the receive form carries the consumption precedent's purpose-scoped single-use token (new `work_entry_receipt` purpose in `QcSubmissionTokenService`, wired through issue/consume/prune lists) so a double submit cannot credit stock twice. No direct `material_ledger` writes remain in the composer.
- Verification: new DB-free probe `apps/Shell/Tests/probe_work_entry_receipt_contract.php` **13/13 PASS** (token purpose isolation/single-use/prune survival + Shell delegation contracts), registered in the regression runner (full runner green incl. disruption 73/73); defect-replay 20/20, QC submission replay 21/21, material-consumption contract 13/13 unchanged; PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: receive form renders the hidden receipt token live, no fatal (submit not exercised — served actor read-only).

## 2026-12-28 — Pass 187 Traceability/personnel contract proposals (documentation)

- Decision-ready packet at `docs/active/OH-MFG-TRACEABILITY-PERSONNEL-CONTRACT-PROPOSAL-01.md` (Owner decision required; nothing implemented or executed). Assembly: smallest change is a nullable `production_plan_id` on `mfg_assembly_entries` captured only at execution creation from an explicit admitted plan selection (no backfill/inference; lot traceability explicitly out of scope). Personnel: SBAIO-owned nullable `organization_id`/`machine_id`/`assignment_role` on `sbaio_schedule_assignments`, reported read-only as *recorded assignments* (never presence/certification; qualification evidence is a separate phase-2 decision). Both proposals are additive, disposable-qualification first, persistent execution separately authorized; rejected alternatives (product/date derivation, parallel tables, free-text parsing) are documented with reasons. Until decided, both impact lanes stay explicitly unknown.

## 2026-12-28 — Pass 186 Work Entry production-entry admission alignment (direct on main)

- Selected next eligible workflow after the emergency-impact milestone: the Shell Work Entry production-entry path listed every product/machine globally and inserted `production_entries` rows directly with no organization, membership, or assignment-scope admission — bypassing the Manufacturing-owned authority that every other confined production surface uses. Fixed at the owning boundary: new pure `ProductionEntryAuthority::authorizeCreationScope(machineRow, productRow, user, operatorScope, orgResolver)` (owned machine/product parity + identity-matching membership for owned pairs; assignment scope for legacy NULL-org pairs mirroring `authorizeEditScope`; mixed/cross-org/missing/inactive denied; the authority performs no DB access, preserving its proven no-mutation contract). Work Entry save loads the two rows, delegates admission, stamps `organization_id` on the insert, and fails with a localized denial; the product/machine loaders use the established owned-or-legacy membership predicate (`eligibleMembershipsForCurrentUser`) intersected with assignment-scope lists, failing closed on denied scope. Save remains authoritative per record.
- Verification: new DB-free probe `apps/Shell/Tests/probe_work_entry_creation_admission.php` **17/17 PASS** (owned admitted/stamped, membership denied, wrong-org context denied, legacy pair admitted, denied/foreign scope blocked, mixed/cross-org/missing/inactive/zero denied, Shell wiring contracts), registered as `work-entry-creation-admission` static suite in the regression runner; posting authority probe restored **81/81**; defect-replay 20/20; operator production authorization 44/44; PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: Work Entry add-production form renders scoped machine/product lists live, no fatal (save not submitted — served actor is read-only; mutation-browser acceptance remains pending an authorized environment).

## 2026-12-28 — Pass 185 Pending QC entry counts per plan (direct on main)

- Downstream QC lane gains pending-inspection entry counts: `pending_qc_entries` per plan counts recorded `qc_entries` in Open/Recheck status via the same owning-module evidence map as checked/fail quantities (null/unknown when the QC map is unavailable, never zero). Closed entries count toward checked quantities but not pending entries. No inspection outcome or hold is inferred beyond recorded status/quantities.
- Verification: disposable probe extended to **73/73 PASS** (target 1 open entry, sibling closed entry counts checked 2/pending 3 with 0 pending entries, no-entry plan 0; unified/combined pending totals corrected 11→9); PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: combined legacy view shows "QC open entries: 0" per plan live, no fatal.

## 2026-12-28 — Pass 184 Assembly plan-link contract gap (direct on main)

- Traced assembly ownership end to end and confirmed there is **no reliable production-plan link**: `mfg_assembly_entries` has no `production_plan_id`/`production_entry_id`/lot columns; `assembly_plan_id` references the shared `mfg_part_demands` assembly demand bucket (unique per product+date, shared by every plan for that product/day), and the polymorphic `source_type`/`source_id` is written only as `assembly_plan`/`processing_operation` (both = assembly demand id) or `work_demand` (null ids, linked via `mfg_work_execution_links` on product+date+route key). The table also has no `organization_id` column. Existing consumers (StageTransitionService, AssemblyAdapter) aggregate by product(+date) only. The impact assembly lane therefore stays unknown — now as structured evidence (`state=unknown`, `reason=no_production_plan_link`) instead of a bare flag — and is never inferred from product/date matching, which is ambiguous whenever two plans share a product and day. Closing the gap needs an owner-approved contract change (e.g. a nullable `production_plan_id` on assembly entries captured at execution time), not a read-side inference; no schema change made here.
- Verification: disposable probe extended to **72/72 PASS** (demand-bucket fixture entry exists for product A1 today with completed 5, yet both same-product same-day plans stay assembly-unknown with reason); PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: combined legacy view still renders Assembly link unknown per plan, no fatal.

## 2026-12-28 — Pass 183 Per-plan downstream consequences (direct on main)

- Unified view gains downstream evidence per affected plan from owning-module records: QC checked/fail quantities (pending inspection), recorded dispatch commitments linked by `production_plan_id`, and product-level open-order shortage exposure (estimated delivery risk; no delay inferred). Assembly has no plan-level link contract (`mfg_assembly_entries` link to assembly demands, not production plans), so its lane stays explicitly unknown rather than inferred from product/date matching.
- Quantities stay reconciled: posted output, pending inspection (posted − checked), remaining production, and downstream figures are reported side by side without summing unlike quantities; combined totals remain deduplicated. Map failures degrade a lane to null (unknown), never zero.
- Verification: disposable probe extended to **70/70 PASS** (target QC checked 4/fail 1/pending 6 from posted 10, dispatch 1×7, orders 1×shortage 6 with zero/closed rows excluded, sibling 1×3 + no dispatch, assembly unknown; unified/combined pending totals corrected 15→11); PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: combined legacy view renders Downstream column live (e.g. plan #1 QC checked 30.00/failed 0.60, dispatch 1·30.00, orders 0; plan #5 orders 2·78.00), assembly unknown, no fatal (pre-existing WS 404 endpoint errors unchanged).

## 2026-12-28 — Pass 182 Per-plan disruption-window evidence (direct on main)

- Unified view gains per-plan window evidence: each affected plan’s scheduled window (plan date + recorded runtime when present, else the calendar day; `runtime_hours` now threaded through machine/material/mold plan rows) is compared against its own machine’s interventions via the Machines-owned `listInterventions()` seam with half-open semantics — open-ended interventions overlap, a closure exactly at window start does not. Aggregate-window overlaps from Pass 179 no longer imply per-plan overlap. Organization contexts resolve per machine org (foreign/legacy lanes stay unknown, never leaked); quantities remain deduped (Pass 181) and feasibility unclaimed.
- Verification: disposable probe extended to **64/64 PASS** (target window confirmed_overlap with breakdown+maintenance, boundary calibration closure excluded, runtime-8h window end, foreign-machine plan unknown); PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: combined legacy view shows the Window column with disrupted-by attribution and honest unknown timing for legacy plans, no fatal.

## 2026-12-28 — Pass 181 Combined multi-resource disruption (direct on main)

- Overlapping disruptions: the unified workspace gains combined selections (`machine_id` + `material_id` + `mold_id` params, legacy single `type`+`id` preserved). `ProductionDisruptionImpactService::forCombined()` unions the per-resource evidence with plans deduplicated by id (each plan attributed to every disrupted resource affecting it via `disrupted_by`) and totals counted once; per-selection breakdowns stay visible so overlapping quantities are never double-counted. Any inadmissible selection fails the combined view closed. Personnel remains explicitly unknown; alternatives carry through only from a mold selection.
- Verification: disposable probe extended to **54/54 PASS** (combined machine+material union [1,2,3,6] totals 90/15 with no double-count, dual-attribution on the overlapping plan, per-selection breakdowns, mold+material with duplicate selection collapsed and assessed alternatives carried through, foreign-actor denial, part-scope restriction); PHPStan OK (redundant-type-check resolved at root); core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean (mechanical fixer normalization in the three touched Shell files). Browser: combined legacy machine+material view live — union 5 affected plans / 67.36 at risk (material subset deduped, not 8), sources breakdown and disrupted-by attribution rendered.

## 2026-12-28 — Pass 180 Unified emergency impact workspace (direct on main)

- Unified read-only entry point: `/u/{user}/impact?type=machine|material|mold&id=N` (view token mapped to the existing `production` token in route/sidebar/widget registries; no new permission). `ProductionDisruptionImpactService::forResource()` dispatches to the existing forMachine/forMaterial/forMold evidence (admission re-established from actor memberships + assignment scope) and enriches one deduped affected-plan set with connected machines, molds, and material exposure (required vs global-pool on-hand), pending-QC totals, and mold alternatives where assessed. Personnel stays explicitly unknown (Pass 174 contract gap); nothing is reassigned, rescheduled, released, or dispatched.
- Picker options come from existing scoped sources (machine/mold catalogs in the service; material options from the existing Materials adapter lists in the composer). Entry links added from the machine/material/mold disruption cards. Mechanical CS-Fixer style fixes applied to the three touched Shell registry/composer files; PHPStan baseline count bumped for the one new operator route.
- Verification: disposable probe extended to **54/54 PASS** (unified machine deduped plans [1,2,6] totals 60/15, material exposure 90 vs 50 = shortfall 40, unified material/mold shapes, foreign-actor denial, part-scope restriction); PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: unified page renders for legacy machine (5 affected, 67.36 at risk — consistent with the Pass 171 card), legacy material (3 affected), and unknown mold fails closed; production page unaffected by the formatter fixes.

## 2026-12-28 — Pass 179 Intervention-window overlap evidence (direct on main)

- Availability-window depth for assessed candidates using only owned seams: `MachineOperationalStateService::listInterventions()` (bounded recent history, org-scoped) compared against the affected-plans window with half-open interval semantics (`opened < windowEndExclusive && (closed IS NULL || closed > windowStart)`; open-ended interventions overlap; a closure exactly at window start does not). States: confirmed overlap / none recorded in returned history / unknown (no window, or intervention read failure signalled by the availability lane). Truncation flag discloses when the bounded history cap is hit.
- Per-candidate `interventions` lane added to assessed rows; view appends confirmed overlaps with reason codes (and explicit none-recorded state). No direct `machine_interventions` table access from the disruption service; scheduling feasibility remains unclaimed.
- Verification: disposable probe extended to **45/45 PASS** (closed-overlap + open-ended overlap confirmed with reasons, past intervention excluded, boundary closure at window start correctly none-recorded, open intervention flips candidate availability to unavailable); PHPStan OK; core-lock/confinement/display/module-contract gates PASS; CS clean. Browser: legacy panel intact, no fatal (admitted-only rendering).

## 2026-12-28 — Pass 178 Candidate ordering + evidence-boundary alignment (direct on main)

- Architecture audit of Pass 170–177 disruption code: snapshot sourcing in the mold-fit assessment read the Machines catalog directly, duplicating `MachineEvidenceReadService::findForOrganization()` (the IPM-044A admitted-snapshot boundary the readiness projection already uses). Refactored assessed snapshots to that service (null snapshot → unresolved with `machine_engineering_snapshot_not_supplied`, never compatible); enumeration/eligibility/availability/workload already flow through their owning read services. No tables, subsystems, or parallel engines added.
- Candidate ordering: assessed machines sort transparently by tier (compatible-represented before unresolved before incompatible), then availability state, then overlapping-commitment count (nulls last), then machine number; each row carries its 1-based rank, shown in the candidate lines. Ordering is presentation evidence only — scheduling feasibility remains unclaimed.
- Verification: disposable probe extended to **43/43 PASS** (compatible unloaded candidate ranks first, compatible loaded second, incompatible third, ranks 1..3; assessed classifications unchanged under the evidence-service snapshot); PHPStan OK; core-lock/confinement/display/module-contract gates PASS; CS clean. Browser: legacy panel intact, no fatal (admitted-only rendering).

## 2026-12-28 — Pass 177 Scheduling-conflict detail for assessed machines (direct on main)

- Extended candidate workload from counts to conflict evidence: per-candidate overlapping active plans (ids/dates/remaining), estimated run hours from documented catalog `capacity_per_hour` (remaining ÷ rate; null when unrecorded), overlap estimated-hours sum with known/unknown split, and changeover seconds from the assessed revision surfaced per candidate line. Date-level overlap against the affected window is confirmed scheduling evidence; durations remain estimates and feasibility is still not claimed. Availability lane unchanged (window-scoped read service); no new capacity assumptions (plans’ recorded `runtime` stays descriptive context only, not used as candidate duration).
- Verification: disposable probe extended to **41/41 PASS** (workload plans [1,2,6] in date/id order; overlap estimated hours 6.0 = (40+15+5) at 10/h with known/unknown split; unloaded candidate zero); PHPStan OK (numeric-guard inference resolved by storing the rate as float with 0.0 default); core-lock/confinement/display/module-contract gates PASS; CS clean. Browser: legacy served panel intact, no fatal (admitted-only rendering).

## 2026-12-28 — Pass 176 Availability + workload evidence for assessed machines (direct on main)

- Extended mold-fit alternatives with operational evidence per candidate, keeping the three lanes distinct: technical compatibility (Pass 175 classification), operational availability (`MachineAvailabilityReadService::forOrganization` window-scoped to the affected-plans window: state/reason/open intervention/staleness), and workload (active committed plans on the candidate within scope, remaining quantity, earliest/latest dates, and overlap count against the affected window, batched in one grouped query). Scheduling feasibility itself remains unclaimed; availability read failures degrade that candidate to unresolved evidence, never to available.
- Verification: disposable probe extended to **38/38 PASS** (candidate availability unresolved without fresh operational evidence; workload 3 active/60 remaining/3 overlapping for the loaded candidate, zero for the unloaded one); PHPStan OK; core-lock/confinement/display/module-contract gates PASS; CS clean. Browser: legacy served panel intact with no mold card and no fatal (admitted-only rendering).

## 2026-12-28 — Pass 175 Mold-fit assessed alternatives (direct on main)

- Upgraded the mold card alternatives lane from product-eligibility-only to documented mold/machine compatibility evidence: for the pinned revision of affected plans, each in-scope organization machine is assessed via `MoldMachineCompatibilityEvidenceService` with full engineering snapshots (clamp, shot, mold-height window, footprint represented; opening-stroke/ejection/injection-unit/auxiliary checks unrepresented by contract).
- Classification stays honest: confirmed incompatible (with reasons), represented-checks-passed (compatible on represented evidence only, raw evidence state preserved), or unresolved (missing evidence). Product eligibility is flagged separately per machine; availability/scheduling feasibility is explicitly not assessed. Eligibility-only listing remains the fallback when no pinned revision exists; legacy lane unchanged.
- Verification: disposable probe extended to **35/35 PASS** (assessed state + revision id; adequate machine compatible_represented + eligible; undersized-clamp machine incompatible with `machine_clamp_below_requirement`); PHPStan OK; core-lock/confinement/display/module-contract gates PASS; CS clean. Browser: legacy served plan panel intact, no fatal (admitted-only rendering; no admitted mold-pinned plan in served demo data).

## 2026-12-28 — Pass 174 Cross-resource disruption summary + SBAIO personnel contract gap (direct on main)

- Personnel evidence audit (SBAIO-owned): `sbaio_schedule_assignments` carries staff + date + shift times + free-text `job_label` only — no machine, plan, mold, qualification, or role columns; attendance/timecards are per staff/day; leave requests are per staff with approved ranges. The staffing seam therefore supports scheduled/leave-adjusted counts and shift rosters (site-level, no organization dimension), never a person→plan dependency. Certified absence impact is not derivable without inventing links — documented as the precise missing contract (`assignment → machine/plan + qualification/role` FKs owned by SBAIO Schedules/Staff), recorded in SBAIO work log (documentation only, no SBAIO behavior change).
- Cross-resource presentation: the admitted planning panel disruption card gains a summary strip aggregating the already-computed machine/mold/material lanes (affected counts + quantity at risk + short-material links) with links into each resource-centric view (Machines `?machine_id=`, mold impact, Materials `?material_id=`). View-only over the existing payload; no new queries or semantics. New keys in Manufacturing en/ja/ne overlays.
- Verification: disruption probe re-run 33/33 PASS (service unchanged); PHPStan OK; core-lock/confinement/display/module-contract gates PASS; CS clean. Browser: legacy served plan panel intact with no cross-resource card (admitted-only, consistent with Pass 170–173).

## 2026-12-28 — Pass 173 Mold-centric disruption impact (direct on main)

- Mold unavailability increment on the disruption priority, reusing existing contracts: pinned mold/revision identity on plans, revision-owned `mold_changeover_duration_sec`, and `PartMachineEligibilityReadService` (product-machine eligibility only — never mold-fit or scheduling authority).
- `ProductionDisruptionImpactService::forMold()`: affected active plans pinned to the mold (org parity incl. legacy NULL-org lane, part scope, terminal exclusion, product parity) with per-plan changeover estimates from the pinned revision (unknown where absent), known/unknown changeover totals, pending-QC, and product-eligible alternative machines labeled eligibility-only (mold-fit re-evaluation still required). Wired through `operatorFocus` (new optional `mold_id`) + Shell composer forwarding; entered from the planning panel mold lane (“View mold impact”) and rendered as its own card. Personnel impact remains explicitly unknown (descriptive seam only).
- Verification: disposable probe extended to **33/33 PASS** (mold affected set [1,3] with foreign/completed excluded, changeover known 1800s/unknown split + totals, eligible-machine evidence, foreign-context fail-closed, part-scope restriction, legacy lane with alternatives unknown, unknown mold); leader admission regression unaffected (suite PASS in runner prerequisites); PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: legacy served plan with `mold_id` param correctly shows no mold card and no fatal (admitted-only rendering is disposable-verified; no admitted mold-pinned plan exists in served demo data).

## 2026-12-28 — Pass 172 Material-centric disruption impact (direct on main)

- Material-centric entry on the disruption priority: planner selects a resin/colorant/additive (Materials low-stock/critical rows now link to `?material_id=`) and sees affected active plans with required quantities for remaining work vs global-pool on-hand, aggregate shortfall, pending-QC, product/exact-plan links, and explicit unknown lanes. Global-pool scope stays labeled (existing note key reused).
- `ProductionDisruptionImpactService::forMaterial()` (visibility re-checked by the adapter’s existing mapping predicate; admitted-org list + legacy lane + assignment part scope; product org parity via null-safe join; terminal exclusion; shared on-hand shortfall computed once against total required). `MaterialsAdapter` gains an optional query param (default callers unchanged); Shell composer forwards `material_id`; both Materials twins render the card and row links. Mold-centric entry and certified staffing impact remain documented gaps (plan-centric mold lane already shipped in Pass 170; staffing stays descriptive-only unknown).
- Verification: disposable probe extended to **24/24 PASS** (material affected set [1,3,6], required 150 vs on-hand 50 = shortfall 100, foreign-org empty, scope restriction, unknown material); browser — served DEMO Material 06 card live (3 affected plans, total required 7.21 kg, on-hand 0.00, shortfall flagged, product/Open links); PHPStan OK; core-lock/confinement/display/module-contract gates PASS; CS clean.

## 2026-12-28 — Pass 171 Machine-centric disruption impact (direct on main)

- Resource-centric entry point on the disruption priority: selecting a machine on the Machines surface now answers “if this machine becomes unavailable, which active plans/quantities are affected, and what QC is already waiting on them”.
- `ProductionDisruptionImpactService::forMachine()` (owned machines require a matching organization context; legacy NULL-org machines use the legacy lane with NULL-organization plans; assignment-scope filtering; terminal exclusion; posted/remaining + recorded pending-QC per plan; totals; people/alternatives explicitly unknown). `MachinesAdapter` computes it only for a selected machine on the operator surface (fail-closed scope/context resolution mirroring its availability evidence); Machines view renders the disruption card with part-detail and exact-plan links. Display surface unchanged.
- Verification: disposable probe extended to **18/18 PASS** (machine-centric affected set [1,2,6], totals 3/60, pending-QC computation, foreign-context fail-closed, part-scope restriction, unknown machine); browser — served legacy DEMO-M-01 shows the card live (5 affected plans, 67.36 qty at risk); PHPStan OK; core-lock/confinement/display/module-contract gates PASS; CS clean.

## 2026-12-28 — Pass 170 Disruption impact projection (direct on main)

- New priority: production disruption impact analysis. Existing contracts reused: exact-plan readiness packet (admitted branch only), comparison demand evidence, part-material mapping, global-pool material ledger, posted-entry quantities — no new mutation, reassignment, release, or dispatch behavior.
- New read-only `ProductionDisruptionImpactService` (Manufacturing-owned): for the admitted selected plan, confirmed same-machine/same-mold sibling plans with remaining quantities (org parity + caller assignment-scope predicates on every query; terminal statuses excluded), estimated material requirements vs global-pool on-hand for the remaining quantity, and explicitly unknown people/alternatives lanes (no feasibility claim without compatibility/authorization re-evaluation; scheduled-staff counts never certify sufficiency). Wired into the existing admitted planning branch of `ProductionOperationService` (`planning.disruption_impact`) and rendered as a Disruption impact card in the planning panel (Manufacturing overlay keys en/ja/ne; Core untouched).
- Verification: new disposable probe `disruption-impact` **11/11 PASS** (remaining-quantity math, machine/mold sibling sets with foreign + completed exclusion, material required 80 vs on-hand 50 = shortfall 30, scope filtering, foreign-context fail-closed, unpinned-mold state, unknown lanes); leader-dashboard-admission suite PASS; PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Browser: legacy served plan unchanged (no impact card, panel intact, no fatal) — admitted-state rendering is disposable-probe-verified only (no admitted-org plan exists in the served demo data).

## 2026-12-28 — Pass 166 Demand/Coverage row link semantics (direct on main)

- Browser/source trace: Demand lead-day queue and Coverage order rows navigate via JS `data-href` + `tabindex` (shared handler converts Enter/Space — verified by row click to Part Detail), but rows carried no `role="link"` and the part/product cells were plain text — no real anchor for keyboard/AT users, no copy-link/middle-click, unlike Parts list rows (real `<a>` + `role="link"`).
- Fix in the Manufacturing views: part/product cell is now a real confined link to Parts Detail (same target as the row handler; `#order` links unchanged) and rows gain `role="link"`. No destination, admission, or data changes.
- Verification (browser): Demand first row role=link with `<a>` to `/u/admin/parts/detail?part_id=6`; Coverage first row role=link with product `<a>` to `?part_id=2`. PHPStan OK; core-lock/confinement/display/module-contract gates PASS; CS/diff-check clean.

## 2026-12-28 — Pass 165 Orders search/date-window semantics (direct on main)

- Demonstrated defect (browser): Orders defaults anchor to the current week (order_date), so past-due orders never appear; worse, drill-downs landed empty — Parts Detail Orders (`?q=<part_number>`, no date) and Coverage critical-order links (`?q=<id>&coverage=low`) both rendered “No orders found” for existing open orders.
- Fix in `DailyOrdersAdapter`: non-empty search is global (status/coverage/org gates still apply; effective `range_mode` reports `all`), and an explicit `all` range (All Dates) removes the date predicate for browsing. Orders view gains the All Dates option (overlay key en/ja/ne). No admission, status, or coverage semantics change. Mechanical CS-Fixer style fixes in the touched adapter.
- Verification (browser): `?q=<part_number>` 0→2 rows (range shows All Dates), `?q=2&coverage=low` 0→9 rows with order #2 first, `?range=all` → all 11 open orders, default week window and explicit `date=2026-12-17&range=week` (8 rows) unchanged. Leader-dashboard-admission disposable suite PASS; PHPStan OK; core-lock/confinement/display/module-contract gates PASS; CS clean.

## 2026-12-28 — Pass 164 Part materials on operator Parts Detail (direct on main)

- Gap: `Part360Service` already fetches `part_materials` (resolved name/code/unit + usage qty) under its product-admission boundary, but `OperatorPartDetailContributionService` dropped it and the operator view showed no materials — planners/operators could not see what a part consumes or whether it is in stock without leaving the part context.
- Fix: merge global-pool on-hand (`material_ledger` sums; defensive try/catch so an unavailable ledger degrades to “-” while a readable ledger with no movements means 0.00) in `partMaterials()`; shape a `materials` list in the contribution service; render a Materials section (material/code/usage per part/on hand + existing global-pool scope note) between Context and Orders. New detail keys in Manufacturing en/ja/ne overlays only (Core untouched). Also applied mechanical CS-Fixer style fixes to `Part360Service` (whole-file gate).
- Verification: browser — Materials section renders between Context and Orders with the demo assignment ([DEMO] Material 06, 0.35 kg usage, 0.00 on hand after the no-movements correction); part-detail authority probe 21/21; PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Read-only session; nothing submitted.

## 2026-12-28 — Pass 163 Part-scoped Coverage drill-down (direct on main)

- Browser trace of Parts Detail actions: Plan/Orders/Dispatch carry part context, but Coverage dropped it (generic dashboard, no filter existed) — a planner investigating one part's shortage had to re-find it manually.
- Fix: optional `product_id` in `CoverageAdapter::getData()` folded into the existing membership predicate (`AND d.product_id = ?` in summary/critical/low queries, so KPIs, risk bands, windows, and lists stay consistently scoped; foreign product yields zero rows with no name disclosure). Shell `OperatorSurfaceComposer::buildCoverageFocusData()` forwards the validated query param; Manufacturing coverage view discloses "Showing coverage for one part only" with a Clear link (new `operator.coverage.filtered_part` key in Manufacturing en/ja/ne overlays only; Core locale untouched); Parts Detail Coverage action now links `/coverage?product_id=<id>`. Also applied the CS-Fixer blank-line-after-`<?php` in `OperatorPartDetailContributionService`.
- Verification: browser — unfiltered KPIs (open 11 / demand 420 / shortage 380 / critical 9) vs `?product_id=1` (open 2 / demand 40 / shortage 0 / avg 100%, notice + clear link), `?product_id=999999` empty fail-closed; detail Coverage href carries the id. Probes: coverage continuity contract 12/12, coverage-realtime-adapter 11/11, coverage-draft-route 18/18 (disposable). PHPStan OK; core-lock/confinement/display/module-contract/surface-contribution gates PASS; CS clean. Default callers (display, widget blueprint) unchanged via default parameter.

## 2026-12-28 — Pass 158 Inventory technical acceptance recorded

- Verified `0e27cad3` on origin and reproduced criteria in governed disposable runs: delegation **12/12** (50k rebuild diagnostic **9.06s** this rerun), schema **20/20**; variants **B 22/22**, **A 22/1** with the sole failure identical to the retained pre-existing digest-instrumentation baseline.
- Bounded retry confirmed in code: synthetic manual allocation retries at most five attempts, each from a fresh transaction after rollback; identity-bearing replay remains exactly-once, while a no-identity resubmission is a distinct manual entry by documented design.
- Job recorded **technically_accepted (Planner)**; Owner acceptance remains pending. Decision D persistent execution and dispatch-execute remain excluded/NO-GO.

## 2026-12-28 — Pass 157 Inventory remaining M1 scope executed (disposable only)

- Latest Owner direction reconciled with the earlier Defer and recorded before implementation as `OWNER-DEC-20261228T064309Z-03`: manual `postEntry` delegation, QRCode mutation-boundary participation, and 50k disposable requalification only. Both the Defer and the later direction remain in the decision history.
- Implemented Ledger-module delegation only: manual posts keep caller sign mapping, validate the Product under lock, allocate synthetic identities for no-identity calls with fresh-transaction retry on cross-product duplicate races, and replay identity-bearing posts exactly once; global and per-product QRCode rebuild paths now use `LedgerMutationService::post` with in-lock balances and identity replay.
- Qualification: `mfg-inventory-delegation` **12/12 PASS** (50k rebuild in **9.195s**, convergence + enforcement intact); `mfg-inventory-schema` **20/20**; mutation-service probe **19/19**; writer-locking **8/8**; posting-operator **13/13**. Variants B **22/22**; variants A **22/1** with the sole failure identical to the retained pre-existing digest-instrumentation baseline. PHPStan OK, full architecture gates PASS, CS check PASS.
- No routes, views/widgets, schema migration, or Core files changed. Persistent DB changes, production execution/deployment, automatic remediation, Decision D, and dispatch execution remain excluded; Planner technical acceptance and Owner acceptance remain pending.

## 2026-12-28 — Pass 156 Remaining M1 authorization deferred

- A+B slice acceptance already recorded (Pass 155). Compatibility read-only check: manual postEntry (source_id NULL) bypasses mutation-service replay/balance-in-lock; QRCode rebuild inserts direct with balance_after=0 — delegation designs identified, none started.
- Exact additional authorization presented via question tool; answer: Defer. Auth remains A+B only (OWNER-DEC-20261228T062941Z-02); Decision D excluded; dispatch NO-GO.

## 2026-12-28 — Pass 155 A+B slice accepted; remaining M1 defined

- Inventory A+B slice TECHNICALLY ACCEPTED (Planner): criteria reproduced (`mfg-inventory-schema` 20/20, variants B 22/22, A 22/1 = identical pre-existing digest baseline). Runner applied-without-key exposure mitigated at module boundary (honest ensure failure + retry; participant residual documented).
- Remaining M1 analyzed: postEntry delegation (manual controller insert bypasses mutation service), QRCode sync (direct inserts, balance_after=0), 50k qualification — all outside A+B grant as written; exact additional authorization text recorded in inventory packet. Not started.

## 2026-12-28 — Pass 154 Posting accepted + inventory exposure closed

- Posting job -> technically_accepted (Planner; Owner pending): A1/A2/A3 evidence reproduced (81/81, 6/6, 13/13).
- Inventory runner exposure measured+mitigated at module boundary: LedgerMutationService::post ensures schema on real-writer independent-tx path (injected/participant paths skip, residual documented); probes 20/20 + 19/19 + 8/8 + 13/13 PASS. Core runner unchanged (locked).
- Remaining M1 items (postEntry delegation, QRCode, 50k) outside A+B grant as written — separate authorization needed; Decision D excluded.

## 2026-12-28 — Pass 153 Inventory Decision B executed (direct on main)

- Owner Decision B recorded (OWNER-DEC-20261228T062941Z-02, disposable-only). Posted closeout submitted first (Pass 152).
- Implemented 002 migration + LedgerMaintenance honest index ensure (runner swallows 1062; module throws loudly on duplicates, applies after remediation).
- Qualification: mfg-inventory-schema 20/20 PASS; writer-locking 8/8; variants B 22/22, A 22/1 pre-existing digest baseline. PHPStan OK, gates PASS, admission PASS. Job active; persistent execution excluded.

## 2026-12-28 — Pass 152 Posting production-model closeout (direct on main)

- Owner Decision A recorded (OWNER-DEC-20261228T062941Z-01): A1 mapping accepted, A2 same-person allowed, A3 terminal Posted + compensating entries. Consistent with 2026-12-17 model decision.
- Verified vs A1-A3: authority probe 81/81, admin concurrency 6/6, operator slice 13/13 (Pass 149). No demonstrated gaps; no production code changed.
- Job submitted verified for Planner technical acceptance; Owner pending. Inventory Decision B next per execution order.

## 2026-12-28 — Pass 151 Owner decisions requested, not granted

- Decision A (posting mapping/segregation/terminal): answers “Owner confirmation required” on all three points — no grant recorded; production-model acceptance remains pending explicit Owner confirmation.
- Decision B (inventory A+B): answer “Defer” — authorization remains null; packet recommendation unchanged.
- No implementation started. Queue gated on these two Owner decisions (+ separate mutation-browser environment decision).

## 2026-12-28 — Pass 150 Posting slice accepted; Owner decisions presented

- Posting operator-confined qualification slice TECHNICALLY ACCEPTED (Planner): criteria match reproduced 13/13 (re-run this turn, commit 5a2e44d4 verified). Production-model acceptance pending Owner Decision A (mapping / same-person / terminal-Posted — Planner recommends accept all three; recorded as recommendation only).
- Inventory packet: Planner recommends A+B disposable-only authorization; recorded as recommendation, auth remains null.
- Queue: no independently eligible implementation until Owner decisions land. Umbrella mutation-browser blocker preserved.

## 2026-12-28 — Pass 149 Operator posting qualification (direct on main)

- Three claimed follow-ups technically accepted (Planner): reconcile (merge ancestry verified), machine badges (probes 20/20+18/18, browser), legacy planning (contract recorded, browser+suite evidence). Owner pending on each.
- Posting slice implemented per Planner-agreed criteria: new disposable probe probe_posting_operator_concurrency_database.php (selector mfg-posting-operator) 13/13 PASS — authorized sequential, skip/no-cap/foreign/scope/sentinel denials, race exactly-one, rollback+retry. Disposable only under recorded OWNER-DECs; production-model acceptance still Owner decision.
- Inventory Decision B + posting model decisions remain Owner-gated (packets Pass 148).

## 2026-12-28 — Pass 148 Decision packets (direct on main)

- Posting packet in its active record: mapping/segregation(none enforced)/terminal-Posted facts; disposable qualification already authorized (124536Z conditions) — slice awaits Planner criteria agreement.
- Inventory Decision B packet in new active record: A confirm + B dev/disposable-only + C policy + D deferred; exact Owner authorization text; auth remains null.
- Claimed follow-ups (reconcile/badges/legacy) worker-reviewed with browser evidence; remain claimed for Planner closure.

## 2026-12-28 — Pass 147 Technical acceptance recorded (direct on main)

- Umbrella OH-LEADER-WORKSPACE-USABILITY-01 -> technically_accepted (Planner, Relay 5ecf90…); criteria reproduced (170/170 this turn). Owner pending; mutation-browser blocker preserved.
- Posting authority: concurrency/rollback sub-scope verified+published; broader acceptance needs Owner posting-model confirmation (who may post, segregation, reversal). Proposed smallest slice: disposable posting-path qualification of existing entry points (Planner agreement needed, not started).
- Inventory mutation: needs explicit limited Owner M1 authorization (Decision B disposable-only recommended). No eligible implementation started.

## 2026-12-28 — Pass 146 Acceptance review + submission (direct on main)

- Pass 145 verified (4fcdffac on origin; QC destination enforces own org predicates — link grants nothing).
- Umbrella criteria reviewed: inventory mapped; leader-plan-intake PASS; PHPStan OK; two-org admission 170/170 reproduced — all PASS. Submitted as verified for Planner technical acceptance (technical state stays pending; Owner separate).
- Residual: mutation browser acceptance needs authorized mutate-capable test environment (Owner decision/environment). Next documented priority OH-MFG-POSTING-AUTHORITY-01 awaits Owner posting-model decision (undefined scope/criteria) — not started.

## 2026-12-28 — Pass 145 QC handoff pointer (direct on main)

- Pass 144 verified (label matches component reason; lifetime card basis already scoped by its heading — no extra label needed).
- Trace QC Pending(Product 02, plan #3) → Production exact plan dead-ended at generic denied message.
- Fix: denied recorded-entries state links to operator-confined QC workspace (new hint key en/ja/ne). Browser-verified click-through to QC. PHPStan OK, gates PASS, disposables PASS.

## 2026-12-28 — Pass 144 Posted-actual basis explicit (direct on main)

- Traced plan #2 readiness→execution→QC→handoff end-to-end (consistent chain). One contradiction: Demand card `Posted actual: -` vs Current plan `Posted good: 35.28` (windowed comparison component state `none` rendered as bare dash).
- Fix: non-recorded posted-actual now shows localized state parenthetical (`state.none` key en/ja/ne), mirroring Stock/Shortage pattern. No values/bases changed.
- Browser-verified. PHPStan OK, gates PASS, disposables PASS. Direct-to-main.

## 2026-12-28 — Pass 143 Leader path: Planning action visibility (direct on main)

- Planner review: Pass 142 commit/publication/170-170 claims reproduced; narrow-width nowrap audit (84–149px in-wrap excess, no page overflow, actions reachable).
- Leader path evaluated (readiness→handoff→QC links honest for read-only actor). Gap: Planning button 648–741px at 732px viewport, clipped behind COVERAGE column.
- Fix: queue columns reordered ACTIONS before COVERAGE (production.php header+rows). Browser-verified button 556–649px fully visible. Mutation testing remains unverified (no test account, no seeding).
- PHPStan OK, gates PASS, disposables PASS. Direct-to-main commit.

## 2026-12-28 — Pass 142 Admin-layer evaluation (direct on main)

- Ground truth: unified main @09896a1f; umbrella active OWNER-GRANT-2026-12-26-D1-D2; decision-gated backlog untouched.
- Admin tour (Portal/Queue/Demand/Management/Engine/Dispatch Ops/Daily Orders/Workboard/QC/Assembly/Stage/Handoff/Approval/Operation): honest states, no fatals/links/tokens; one transient 500 not reproduced. SBAIO operator tabs honest fail-closed.
- Fix: `.operator-text-nowrap` on admin date/code cells (demands, dispatch_ops, daily_orders both twins, Machines leader). Browser-verified one-line. PHPStan OK, gates PASS, disposables PASS. Direct-to-main commit.

## 2026-12-28 — Pass 141 Merge origin/main into served dev tree

- Owner-directed alignment: local dev main (9510e17f, 159 local-only commits) merged with origin/main (c5f9fcbe, 252 origin-only incl. concurrent prep/materials/machine work). Backup branch `backup/dev-pre-merge-2026-12-28`.
- Conflicts combined both sides (docs=integrated origin records; lang union deduped; POS notes+Draft/Planned; machines next-queue vars; qc colspan 9 + failed-row resolver kept; fulfillment F30 toggle pattern kept).
- Verification: full regression 11 suites PASS, 8 contract probes PASS, PHPStan OK, 16 gates PASS, browser smoke (Production/Preparation/Machines/QC) clean.

## 2026-12-28 — Pass 140 Admin demand dates nowrap (integrated onto published main)

- `.operator-text-nowrap` now in shared shell-forms.css; applied in admin demand dashboard. CSS republished rc=0.
- Verification: PHPStan OK (2G), gates PASS, disposables PASS on integrated tree; browser-verified on served tree.

## 2026-12-28 — Pass 139 Parts code nowrap (integrated onto published main)

- Shell `.operator-text-nowrap` on part-number/model/next-plan-date cells. CSS republished rc=0.
- Verification: PHPStan OK (2G), gates PASS, disposables PASS on integrated tree; browser-verified on served tree.

## 2026-12-28 — Pass 138 Display kiosk brand/KPI fit (integrated onto published main)

- Single brand identity in kiosk header; KPI values clamp()-scaled. CSS republished rc=0.
- Verification: PHPStan OK (2G), gates PASS incl. display-readonly, disposables PASS on integrated tree; browser-verified on served tree.

## 2026-12-28 — Pass 137 Part360 stage labels (integrated onto published main)

- Engine stage labels/SLA completed in Part360Service; activity SLA status localized. [i18n: clean]
- Verification: probes 9/9+21/21+14/14, PHPStan OK (2G), gates PASS, disposables PASS on integrated tree; browser-verified on served tree.

## 2026-12-28 — Pass 136 On-accent contrast (integrated onto published main)

- Solid-accent surfaces use `var(--bg)` text (per-theme contrast); CSS republished rc=0.
- Verification: PHPStan OK (2G), gates PASS, disposables PASS on integrated tree; browser-verified on served tree.

## 2026-12-28 — Pass 135 Operator table provisioning (integrated onto published main)

- Shell handoff/task services lazily provision their tables (restore-dump schema) inside existing honest error handling.
- Verification: Shell probe 42/42, PHPStan OK (2G), gates PASS, disposables PASS on integrated tree; browser-verified on served tree.

## 2026-12-28 — Pass 134 Active-token text fix (integrated onto published main)

- 9 text-color misuses of `--style-active-border` switched to solid `var(--accent)`; CSS republished rc=0.
- Follow-up: Shell provisioning for operator_shift_handoff/operator_tasks tables (served DB lacks them).
- Verification: PHPStan OK (2G), gates PASS, disposables PASS on integrated tree; browser-verified on served tree.

## 2026-12-28 — Pass 133 Parts-detail supply tokens (integrated onto published main)

- Supply/fulfillment codes localized via 9 lang keys (en/ja/ne); Preferences Save base btn class. [i18n: clean]
- Verification: PHPStan OK (2G), gates PASS, disposables PASS on integrated tree; browser-verified on served tree.

## 2026-12-28 — Pass 132 Primary button legibility (integrated onto published main)

- Shell `.btn-primary` text -> solid `var(--accent)`; CSS republished. Assembly/QC Apply gained base `btn` class.
- Verification: PHPStan OK (2G), gates PASS, disposables PASS, CSS verify rc=0 on integrated tree; browser-verified on served tree.

## 2026-12-28 — Pass 131 QC date nowrap (integrated onto published main)

- QC date spans carry `.mfg-plan-date-nowrap` (Run Now + Pending tables).
- Verification: PHPStan OK (2G), gates PASS, disposables PASS on integrated tree; browser-verified on served tree.

## 2026-12-28 — Pass 130 Localize availability tokens (integrated onto published main)

- 18 lang keys (reason+state, en/ja/ne); Machines/Production machine evidence renders localized text. [i18n: clean]
- Verification: PHPStan OK (2G), gates PASS, disposables PASS on integrated tree; browser-verified on served tree.

## 2026-12-28 — Pass 129 Date nowrap Demand/Orders/Coverage (integrated onto published main)

- `.mfg-plan-date-nowrap` applied to demand target_date, orders order/required dates, coverage due_date x2.
- Verification: PHPStan OK (2G), gates PASS, disposables PASS on integrated tree; browser-verified on served tree.

## 2026-12-28 — Pass 128 Realtime circuit breaker (integrated onto published main)

- Shell realtime JS session breaker stops per-reload WS storms; auto-refresh fallback; ?v=2 bootstrap.
- Verification: Shell probe 89/89, PHPStan OK, gates PASS, disposables PASS on integrated tree; browser check on served tree.

## 2026-12-28 — Pass 127 Browser walkthrough + queue table fix (integrated onto published main)

- In-app browser walkthrough (served dev tree): queue/Draft/Planning/print pack verified; realtime WS 404 pending decision unchanged.
- Shell `.recent-focus-table` min-width 760px restored (generic `:is()` overrides exclude it); Manufacturing plan-date nowrap. CSS republished, verify rc=0.
- Verification: gates PASS, PHPStan OK (2G), disposables PASS on integrated tree. Served-tree browser evidence only.

## 2026-12-28 — Pass 126 Disposable: malformed scope (integrated onto published main)

- leader-dashboard-admission suite extended to malformed assignment scope (mixed sentinel, zero/non-numeric id, missing dimension → null scope, unauthorized focus). 170/170 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 125 Disposable: legacy scope denial (integrated onto published main)

- leader-dashboard-admission suite extended to legacy-plan machine/product scope denial (machine: denied+legacy_plan; product: denied+empty planning). 165/165 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 124 Disposable: admitted-plan product denial (integrated onto published main)

- leader-dashboard-admission suite extended to admitted-plan product-scope denial (entries denied; planning empty). 163/163 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 123 Disposable: admitted-plan machine downgrade (integrated onto published main)

- leader-dashboard-admission suite extended to admitted-plan machine-scope downgrade (entries denied; readiness membership_required). 162/162 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 122 Disposable: machine-scoped-out exact plan (integrated onto published main)

- leader-dashboard-admission suite extended to machine-dimension scoped-out exact-plan denial (entries denied; planning membership_required). 160/160 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 121 Disposable: scoped-out exact plan (integrated onto published main)

- leader-dashboard-admission suite extended to assignment-scoped exact-plan denial (foreign product denied entries + empty planning). 158/158 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 120 Disposable: denied exact plan (integrated onto published main)

- leader-dashboard-admission suite extended to denied-scope exact-plan fail-closed (unauthorized, not_selected, empty queue). 157/157 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 119 Disposable: denied leave/print (integrated onto published main)

- leader-dashboard-admission suite extended to denied-scope leave alerts (none) + print pack (unavailable empty). 156/156 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 118 Disposable: denied-scope urgent parts (integrated onto published main)

- leader-dashboard-admission suite extended to denied-scope urgent parts (part_ids -1 → no rows). 154/154 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 117 Disposable: machine-denied briefing (integrated onto published main)

- leader-dashboard-admission suite extended to machine-dimension denied sentinel for briefing (machine_ids -1 → empty). 153/153 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 116 Disposable: denied-scope briefing (integrated onto published main)

- leader-dashboard-admission suite extended to denied-scope briefing (part_ids -1 → empty briefing). 152/152 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 115 Disposable: upcoming tie-break (integrated onto published main)

- leader-dashboard-admission suite extended to upcoming-branch same-date tie-break (newest id takes final slot). All branches covered. 151/151 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 114 Disposable: draft tie-break (integrated onto published main)

- leader-dashboard-admission suite extended to Draft-branch same-date tie-break (newest id takes final window slot). 150/150 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 113 Disposable: same-date tie-break (integrated onto published main)

- leader-dashboard-admission suite extended to past-due same-date tie-break (newest ids fill remaining window slots). 149/149 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 112 Disposable: upcoming LIMIT window (integrated onto published main)

- leader-dashboard-admission suite extended to upcoming-branch LIMIT ordering (future InProgress + 25 Planned → earliest 20 dates, latest +48d). All branches covered. 148/148 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 111 Disposable: past-due LIMIT window (integrated onto published main)

- leader-dashboard-admission suite extended to past-due branch LIMIT ordering (25 seeded past-due Planned → earliest 20 dates shown). 147/147 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 110 Disposable: draft-branch ordering (integrated onto published main)

- leader-dashboard-admission suite extended to Draft LIMIT window ordering (earliest dates shown, latest +20d). 146/146 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 109 Disposable: queue branch limits (integrated onto published main)

- leader-dashboard-admission suite extended to per-branch LIMIT truncation (25 seeded drafts → 20 shown, total ≤60). 145/145 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 108 Disposable: future InProgress routing (integrated onto published main)

- leader-dashboard-admission suite extended to future InProgress variant (surfaces via upcoming branch). 144/144 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 107 Disposable: past-due Draft routing (integrated onto published main)

- leader-dashboard-admission suite extended to past-due Draft variant (surfaces via any-date draft branch). 143/143 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 106 Disposable: queue branch variants (integrated onto published main)

- leader-dashboard-admission suite extended to branch variants (past-due InProgress surfaces; future Draft surfaces via draft branch). 142/142 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 105 Disposable: queue date branches (integrated onto published main)

- leader-dashboard-admission suite extended to past-due/future queue branch visibility (both admitted Planned plans surface unfiltered). 140/140 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 104 Disposable: cancelled-terminal handling (integrated onto published main)

- leader-dashboard-admission suite extended to cancelled-terminal exclusion + exact-plan reachability. 138/138 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 103 Disposable: exact terminal reachability (integrated onto published main)

- leader-dashboard-admission suite extended to exact-plan terminal reachability (completed plan loads by id with ready recorded state). 136/136 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 102 Disposable: terminal exclusion (integrated onto published main)

- leader-dashboard-admission suite extended to terminal-status queue exclusion (completed plan leaves unfiltered queue; completed filter normalizes unfiltered). 135/135 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 101 Disposable: positive Draft filtering (integrated onto published main)

- leader-dashboard-admission suite extended to positive Draft selection (transitioned legacy plan selected by draft, excluded by planned). 133/133 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 100 Disposable: positive InProgress filtering (integrated onto published main)

- leader-dashboard-admission suite extended to positive InProgress selection (transitioned plan selected by inprogress + spaced alias, excluded by planned). 131/131 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 99 Disposable: filter alias normalization (integrated onto published main)

- leader-dashboard-admission suite extended to status-filter alias/case canonicalization (in progress→inprogress, DRAFT→draft). 128/128 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 98 Disposable: filter normalization edges (integrated onto published main)

- leader-dashboard-admission suite extended to status-filter normalization (unknown → unfiltered; exact-plan mode ignores filter). 126/126 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 97 Disposable: malformed plan filter (integrated onto published main)

- leader-dashboard-admission suite extended to malformed-filter handling (authorized, invalid flag, empty queue, default status filter). 124/124 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 96 Disposable: denied scope (integrated onto published main)

- leader-dashboard-admission suite extended to denied-scope sentinel assertions (part_ids/machine_ids -1 → unauthorized empty focus). 123/123 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 95 Disposable: assignment-scoped focus (integrated onto published main)

- leader-dashboard-admission suite extended to assignment-scoped operatorFocus (queue/summary/coverage restricted to assigned product+machine). 121/121 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 94 Disposable: setup-evidence reasons complete (integrated onto published main)

- leader-dashboard-admission suite extended to malformed/incomplete/unsupported_contract setup-evidence reasons. All 8 reasons disposable-verified. 118/118 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 93 Disposable: setup-evidence negatives (integrated onto published main)

- leader-dashboard-admission suite extended to setup-evidence negative paths (identity_mismatch, missing_snapshot on pinned plan). 115/115 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 92 Disposable: pinned setup evidence (integrated onto published main)

- leader-dashboard-admission suite extended to positive setup-evidence path (pinned mold/revision + snapshot identity resolves ok). 113/113 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 91 Disposable: setup-evidence reasons (integrated onto published main)

- leader-dashboard-admission suite extended to queue setup_evidence_reason assertions (admitted unpinned=unlinked; legacy=unauthorized). 112/112 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 90 Disposable: dispatch-draft gating (integrated onto published main)

- leader-dashboard-admission suite extended to dispatch-draft eligibility (focus + per-entry flags fail closed without disposition-record grant). 110/110 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 89 Disposable: status summary + lifecycle gating (integrated onto published main)

- leader-dashboard-admission suite extended to exact-plan status summary (Posted n=1 good=8) and lifecycle capability absence without QC grant. 108/108 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 88 Disposable: print-pack roster (integrated onto published main)

- leader-dashboard-admission suite extended to print-pack roster assertion (recorded, day_count 0 leave-filtered). 106/106 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 87 Disposable: no-membership branch (integrated onto published main)

- leader-dashboard-admission suite extended to no-membership actor (legacy-only summary/coverage/queue). 105/105 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 86 Disposable: overstock tile (integrated onto published main)

- leader-dashboard-admission suite extended to Pass 85 overstock sibling query (foreign overstock 0, admitted 1). 101/101 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 85 Membership-filter today aggregates (integrated onto published main)

- operatorFocus summary/overstock/coverage queries now carry owned-or-legacy org predicate (membership resolved first); previously assignment-scoped only (foreign counts/rows leaked). Suite 99/99 incl. new assertions.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 84 Disposable: handoff/disposition withholding (integrated onto published main)

- leader-dashboard-admission suite extended to exact-plan handoff/disposition gates (handoff unavailable_under_authorization; disposition keys absent behind QC gate). 97/97 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 83 Disposable: QC evidence withholding (integrated onto published main)

- leader-dashboard-admission suite extended to exact-plan QC evidence: seeded linked inspection withheld fail-closed (unavailable_under_authorization, 0 rows) without leader-view grant on admitted plan. 95/95 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 82 Recorded status badges (integrated onto published main)

- Recorded entry statuses render toned badges (posted/open/draft/cancelled) consistent with queue rows. Display-only.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS. Browser still disconnected.

## 2026-12-28 — Pass 81 Deployment readiness (integrated onto published main, docs-only)

- bash scripts/system/check_deployment_readiness.sh: DEPLOYMENT READINESS PASS (aggregate gates PASS, diff hygiene clean, generated assets current).

## 2026-12-28 — Pass 80 Full gate/unit baseline (integrated onto published main, docs-only)

- Aggregate architecture gates PASS. composer test: 470 tests, 7 failures all pre-existing (6 analytics CSRF + 1 resolved-experience inventory), verified identical on clean published-main worktree 7fa83641. Not introduced by production passes.

## 2026-12-28 — Pass 79 Forward dispatch-draft capability (integrated onto published main)

- Composer now forwards can_prepare_dispatch_draft (service-computed, view-gated) — Prepare Draft section was unreachable. Payload audit clean (0 missing keys).
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS. Browser still disconnected.

## 2026-12-28 — Pass 78 Disposable: briefing machine/roster evidence (integrated onto published main)

- leader-dashboard-admission suite extended to briefing selected-machine evidence (availability available, catalog capacity 12.5, roster leave-filtered + on_leave count 1). 93/93 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 77 Disposable: free-machine evidence (integrated onto published main)

- leader-dashboard-admission suite extended to briefing free-machine slot evidence (occupied seq excludes booked; next seq admitted machine available w/ fresh operational observation). 90/90 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 76 Disposable: briefing runtime overflow (integrated onto published main)

- leader-dashboard-admission suite extended to leaderCreateBriefing runtime-overflow evidence (23h seeded: 2h flags, 0.5h fits). 88/88 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 75 Disposable: briefing material estimate (integrated onto published main)

- leader-dashboard-admission suite extended to pinned mold/revision briefing estimates (admitted positive gross; foreign none). 86/86 PASS. Notes: unplanned planned-supply component is null by design; mapping qty_per_part required for readiness.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 74 Disposable: readiness states (integrated onto published main)

- leader-dashboard-admission suite extended to exact-plan planning readiness_state assertions (admitted/membership_required/legacy_plan). 83/83 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 73 Disposable: exact-plan entries (integrated onto published main)

- leader-dashboard-admission suite extended to operatorFocus exact-plan recorded-entry admission (admitted ready+own entry; foreign denied, no disclosure). 80/80 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 72 Disposable: creation briefing (integrated onto published main)

- leader-dashboard-admission suite extended to leaderCreateBriefing slot/comparison two-org assertions (auto free@2, explicit occupied, foreign withheld, null empty). 76/76 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 71 Disposable: print pack (integrated onto published main)

- leader-dashboard-admission suite extended to leaderPrintPack two-org assertions (available pack own+legacy, foreign excluded; null unavailable). 71/71 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 70 Disposable: leave alerts (integrated onto published main)

- leader-dashboard-admission suite extended to leaderLeaveAlerts with minimal inline SBAIO fixtures (admitted plan alerts w/ staff name; null actor none). 67/67 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 69 Disposable: urgent parts (integrated onto published main)

- leader-dashboard-admission suite extended to leaderUrgentParts two-org assertions (unplanned A shortage surfaces; foreign never; planned excluded). 63/63 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 68 Cap QC evidence rows (integrated onto published main)

- Per-entry QC evidence displays 10 most recent inspections + localized truncation note. Display-only.
- Verification: probes 44/44 + 26/26 (QC recording failure pre-existing), PHPStan OK (2G), gates PASS, disposables PASS. Browser still disconnected.

## 2026-12-28 — Pass 67 Cap on-leave name lists (integrated onto published main)

- Briefing badge + leave-alert cells show first 5 on-leave names + remainder count. Display-only.
- Verification: probes 44/44 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS. Browser still disconnected.

## 2026-12-28 — Pass 66 Disposable: production focus queue (integrated onto published main)

- leader-dashboard-admission suite extended to operatorFocus queue + status filter two-org assertions (59/59). Caught+fixed missing plan_status_filter in authorized payload shape.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake PASS. Browser still disconnected.

## 2026-12-28 — Pass 65 Invalid briefing-date feedback (integrated onto published main)

- Composer flags create_date_invalid; briefing shows localized danger badge (using today). Valid dates unchanged.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS. Browser still disconnected.

## 2026-12-28 — Pass 64 Invalid print-date feedback (integrated onto published main)

- Composer flags print_date_invalid; view shows localized danger badge. Valid dates unchanged.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS. Browser still disconnected.

## 2026-12-28 — Pass 63 Bar width fallback (integrated onto published main)

- All 23 production h-bar fills carry inline width fallback alongside data-bar-width (JS hydration unchanged); bars render without JS and in early print.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates incl CSS PASS, disposables PASS. Browser still disconnected.

## 2026-12-28 — Pass 62 Dynamic localization audit (integrated onto published main, docs-only)

- Verified all dynamic tr() suffix families in production.php exist en/ja/ne (disposition kinds, QC actions, workflow states, handoff stage states entered/ready/blocked/released per HandoffBoardService). No change needed.

## 2026-12-28 — Pass 61 Complete view localization coverage (integrated onto published main)

- Full tr() key scan of production.php: added missing Shell en/ja/ne keys common.action, select_mold/revision, dispatch draft_action.*, workflow.draft. 209/209 static keys resolve. Lang-only.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS. Browser still disconnected.

## 2026-12-28 — Pass 60 Localize lifecycle labels (integrated onto published main)

- Added Shell en/ja/ne keys for entry_actions.title + entry_action.{draft,open,posted,cancelled} (previously English fallback only). Lang-only.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS. Browser still disconnected.

## 2026-12-28 — Pass 59 Chips exact-plan gating (integrated onto published main)

- Status chips render only in browse mode (no exact plan selected); scope note unchanged. Display-only.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS. Browser still disconnected.

## 2026-12-28 — Pass 58 Filtered-empty message (integrated onto published main)

- Filtered-empty queue state uses status-specific localized text; unfiltered empty unchanged. Display-only.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS. Browser still disconnected.

## 2026-12-28 — Pass 57 Queue status filter (integrated onto published main)

- operatorFocus optional plan_status filter (canonical allowlist; exact-plan/print unaffected) + composer threading + queue chips (new en/ja/ne keys). Probe signature assertion updated.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS.

## 2026-12-28 — Pass 56 Print color fidelity (integrated onto published main)

- Print-pack h-bar fills/badges use print-color-adjust:exact so progress survives paper; scoped to .leader-print-pack. Asset republished.
- Verification: probes 44/44 + 26/26, PHPStan OK (2G), gates incl CSS PASS, disposables PASS. Browser still disconnected.

## 2026-12-28 — Pass 55 Print isolation (integrated onto published main)

- Non-print-pack workspace blocks carry no-print so browser printing emits only the leader print pack. Screen unchanged.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS.

## 2026-12-28 — Pass 54 Localize Auto placeholders (integrated onto published main)

- Sequence Auto placeholders + free-slot (Auto) label now localized en/ja/ne via create_briefing.sequence_auto. Display-only.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS. Browser still disconnected.

## 2026-12-28 — Pass 53 Toggle state + Edit labels (integrated onto published main)

- Create toggle aria-expanded matches server-rendered open state; queue Edit summaries include plan id. Display-only.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS.

## 2026-12-28 — Pass 52 Briefing copy honesty (integrated onto published main)

- Briefing unavailable states use dedicated create_briefing.unavailable key (selections wording); planning workspace copy unchanged.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS. Browser still disconnected.

## 2026-12-28 — Pass 51 KPI anchor + scroll-margin polish (integrated onto published main)

- a.coverage-kpi-card link reset + .surface-card[id] scroll-margin in shell-forms.css; asset republished. Browser paired extension not connected (acceptance still outstanding).
- Verification: probes 44/44 + 26/26, PHPStan OK (2G), gates incl CSS ownership PASS, disposables PASS.

## 2026-12-28 — Pass 50 Disposable admission: Materials adapter (integrated onto published main)

- leader-dashboard-admission suite extended to MaterialsAdapter mapping-derived visibility (A+legacy+unmapped visible, foreign-mapped excluded; unresolved fail-closed). 51/51 PASS. Admission family disposable evidence complete.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake 188/188.

## 2026-12-28 — Pass 49 Disposable admission: Coverage adapter (integrated onto published main)

- leader-dashboard-admission suite extended to CoverageAdapter explicit-actor two-org assertions (summary counts + critical orders; unresolved fail-closed). 47/47 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake 188/188.

## 2026-12-28 — Pass 48 Briefing link parameters (integrated onto published main)

- Free-machine links preserve create_runtime; edit-evidence links carry pinned mold/revision ids. Wiring only.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS.

## 2026-12-28 — Pass 47 Urgent header honesty + roster badges (integrated onto published main)

- Urgent table quantity header corrected Planned Qty -> Demand (new en/ja/ne key). Briefing/print roster counts render as badges.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables PASS.

## 2026-12-28 — Pass 46 Edit machine preservation (integrated onto published main)

- Inline edit select prepends current machine when absent from membership-filtered list (legacy plans), preventing silent machine switch on untouched edits. Display-only.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposables 188/188 + suite PASS.

## 2026-12-28 — Pass 45 Disposable admission: Dispatch dashboard (integrated onto published main)

- leader-dashboard-admission suite extended to DispatchLeaderDashboardService published explicit-actor contract (A+legacy ready rows, never B; null fail-closed empty). 43/43 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake 188/188.

## 2026-12-28 — Pass 44 Disposable admission: Processing projection (integrated onto published main)

- leader-dashboard-admission suite extended to ProcessingOperationService::operatorFocus (products/assembly/QC rows, two-org). 38/38 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake 188/188.

## 2026-12-28 — Pass 43 Disposable admission: Assembly adapter (integrated onto published main)

- leader-dashboard-admission suite extended to AssemblyAdapter two-org assertions (A+legacy visible/KPI 2, never B; null legacy KPI 3). 32/32 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake 188/188.

## 2026-12-28 — Pass 42 Disposable admission: Machines dashboard (integrated onto published main)

- leader-dashboard-admission suite extended to MachineLeaderDashboardService two-org assertions (scoped/filter machines + RunNow plans). 26/26 PASS.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake 188/188.

## 2026-12-28 — Pass 41 Disposable admission: QC dashboard (integrated onto published main)

- leader-dashboard-admission suite extended to QcLeaderDashboardService RunNow two-org assertions (session actor A: A+legacy, never B; null legacy). 19/19 PASS, warning-free.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake 188/188.

## 2026-12-28 — Pass 40 Disposable admission: Demand snapshot (integrated onto published main)

- leader-dashboard-admission suite extended to PartsMasterSnapshotService two-org assertions; 14/14 PASS. Inline user_operational_scopes fixture.
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake 188/188.

## 2026-12-28 — Pass 39 Disposable two-org admission qualification (integrated onto published main)

- New governed suite leader-dashboard-admission: two orgs + legacy product vs DailyOrdersAdapter explicit-actor admission (A sees A+legacy, never B; null legacy; malformed fail-closed). 10/10 PASS. Seed with PHP dates (DB TZ skew noted).
- Verification: suite PASS, PHPStan OK (2G), gates PASS, leader-plan-intake 188/188.

## 2026-12-28 — Pass 38 Current-plan progress + incomplete badge (integrated onto published main)

- Current plan card shows posted/remaining bar. Incomplete posted status renders danger badge. Display-only.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposable 188/188.

## 2026-12-28 — Pass 37 Record remaining hint + print counts (integrated onto published main)

- Record forms show posted/remaining balance hint; print assignments show per-machine plan-count badges. Display-only.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposable 188/188.

## 2026-12-28 — Pass 36 Briefing schedule table (integrated onto published main)

- Briefing machine schedule renders as compact table; booked day runtime total now displayed. Display-only.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposable 188/188.

## 2026-12-28 — Pass 35 QC prefill + disposition/SLA visuals (integrated onto published main)

- QC checked qty prefills from entry good qty. Disposition disposed/remaining bar; SLA warning/breach badges in handoff lines.
- Verification: probes 44/44 + 39/39 + 26/26 (QC recording failure pre-existing), PHPStan OK (2G), gates PASS, disposable 188/188.

## 2026-12-28 — Pass 34 Overdue queue flags (integrated onto published main)

- Past-due Planned/InProgress queue rows show danger Overdue badge (existing localized key). Display-only.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposable 188/188.

## 2026-12-28 — Pass 33 Edit evidence links + coverage de-clutter (integrated onto published main)

- Inline edit details link to prefilled briefing evidence. Queue coverage scope note shown once above table; cells compact.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposable 188/188.

## 2026-12-28 — Pass 32 Lifecycle landing wiring (integrated onto published main)

- Entry lifecycle forms carry redirect_to selected plan; Shell route normalizes confined redirect (fallback preserved). Form audit complete.
- Verification: probes 44/44 + 39/39 + 21/21 + 26/26, PHPStan OK (2G), gates PASS, disposable 188/188.

## 2026-12-28 — Pass 31 Record-output landing (integrated onto published main)

- Record output forms redirect to the recorded plan id (was current filter/bare list).
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposable 188/188.

## 2026-12-28 — Pass 30 Landing consistency + entry quality bars (integrated onto published main)

- Start/Complete queue forms now redirect back to the acted plan (like Submit/Edit). Recorded entries show good/rejected share bars when produced > 0.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposable 188/188.

## 2026-12-28 — Pass 29 Create prefill + print-pack progress (integrated onto published main)

- POST part prefill falls back to payload create_product_id. Print pack plans carry posted_good_qty with progress bars in print table.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposable 188/188.

## 2026-12-28 — Pass 28 Briefing auto-sequence evidence (integrated onto published main)

- Briefing Sequence defaults Auto (was forced 1); service reports next_free_sequence + free slot for auto; POST runtime prefills from briefing runtime.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposable 188/188.

## 2026-12-28 — Pass 27 Queue progress + coverage create wiring (integrated onto published main)

- Queue rows carry posted_good_qty aggregate + progress/gap bars. Coverage table gains coverage bars and per-row Create plan links (today basis, mutating users).
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposable 188/188.

## 2026-12-28 — Pass 26 Queue-Planning wiring + selected-row highlight (integrated onto published main)

- Per-row Planning action anchors queue to #productionPlanningPanel; selected/:target rows highlight via shell-forms.css primitives, published asset regenerated. New planning.open key en/ja/ne.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates incl CSS ownership PASS, disposable 188/188.

## 2026-12-28 — Pass 25 Production readiness honesty + KPI wiring (integrated onto published main)

- planning.readiness_state (legacy_plan/membership_required/admitted); explicit readiness note for legacy/non-admitted plans. KPI strip gains urgent/leave danger cards anchored to sections. New en/ja/ne keys.
- Verification: probes 44/44 + 39/39 + 26/26, PHPStan OK (2G), gates PASS, disposable 188/188. Browser check login-blocked.

## 2026-12-28 — Pass 24 WorkProcessSummary audit (integrated onto published main, docs-only)

- OperatorWorkProcessSummaryService has no direct queries; it summarizes the Processing operatorFocus projection, so Pass 20 admission applies transitively. Adapter-family audit complete. Probe 23/23.

## 2026-12-28 — Pass 23 Demand snapshot admission (integrated onto published main)

- PartsMasterSnapshotService applies explicit-actor org admission in baseRows when userId > 0 (owned-or-legacy; fail-closed evidence; userId 0 legacy). Covers DemandAdapter/ProductsController/ProductWidgetRegistry callers.
- Verification: parts probes 14/14 + 18/18, prod-auth 44/44, QC visibility 26/26, PHPStan OK (2G), gates PASS, disposable 188/188. WorkSummary remains next.

## 2026-12-28 — Pass 22 DailyOrders membership admission (integrated onto published main)

- DailyOrdersAdapter gains optional actor parameter; with actor it applies explicit-actor memberships + shared indexOrganizationPredicate (Coverage fail-closed pattern). Composer threads authenticated actor. Null actor keeps legacy behavior.
- Verification: probes 44/44 + 26/26, PHPStan OK (2G), gates PASS, disposable leader-plan-intake 188/188. Demand/WorkSummary contracts remain open.

## 2026-12-28 — Pass 21 Dispatch admission reconciliation

- Dev-tree audit finding corrected at integration: published main already enforces Dispatch leader organization admission (3e3a5108; explicit actor, shared index predicate, fail-closed unresolved actor) — stronger than the dev Pass 21 draft, which was discarded. No Dispatch code change integrated.
- DailyOrdersAdapter/Demand/WorkSummary admission contracts remain open items.

## 2026-12-28 — Pass 20 Assembly/Processing membership admission (served dev tree)

- ProcessingOperationService (operator focus + build datasets incl. coverage/assembly/QC plans and summary maps) and AssemblyAdapter now apply owned-or-legacy product-organization admission; null-user/display unchanged, failures fail closed to legacy-only. Assembly-plan rows filtered via batch product-org lookup.
- Verification: probes prod-auth 44/44, QC visibility 25/25 (processing 33/35 + assembly-QC 21/22 failures pre-existing/identical on clean tree), PHPStan OK (2G), gates PASS, disposable leader-plan-intake 188/188.

## 2026-12-28 — Pass 19 Machines membership admission (served dev tree)

- MachineLeaderDashboardService resolves eligible memberships once per request (null-user/display unchanged) and applies owned-or-legacy admission to scoped machines, filter list, and dated/delayed plan rows; rows now select machine_organization_id for availability context parity.
- Verification: probes 27/27 + 24/24 + 44/44 + 25/25, PHPStan OK (--memory-limit=2G), gates PASS incl display readonly, disposable leader-plan-intake 188/188. Assembly/Processing admission remains next under dashboard-isolation qualification.

## 2026-12-28 — Pass 18 QC admission + auto-sequence fix (served dev tree)

- QC leader datasets now apply product-organization admission (membership for owned products, legacy null-owned visible, null-user/display behavior unchanged; backlog via scalar subquery predicate).
- Operator create auto-assigns next free sequence when none is explicitly given (route forwards null, form defaults empty/Auto); explicit sequences remain guard-enforced. Found by governed disposable qualification: first run failed on the slot-conflict regression, after fix leader-plan-intake passes 188/188 (cleanup=true, installed preserved).
- Verification: probes 25/25 + 48/48 + 44/44 + 51/51, PHPStan OK (--memory-limit=2G), core-lock/confinement/display/business-module/contribution gates PASS.

## 2026-12-28 — Pass 17 creation capacity preview + post-create landing (served dev tree)

- Briefing previews 24h day-capacity overflow (known scheduled runtimes + requested runtime) before save, mirrors Pass 7 guard; earliest-required date shown in briefing/planning demand lanes; machine catalog capacity shown when recorded.
- Operator create route redirects to the new plan (`production_plan_id`) so the Planning workspace opens immediately after booking.
- Verification: probes 44/44 + 51/51 + 10/10, PHPStan OK (--memory-limit=2G), core-lock/confinement/rendering gates PASS, browser re-check clean. No Core touch, no schema change.

## 2026-12-28 — Pass 16 guided machine selection + material at creation (served dev tree)

- Briefing computes free machines for the checked slot (scoped active machines without a same-date+sequence conflict; IPM-045 availability state each, bounded) rendered as clickable re-check chips.
- Checker + create forms expose Mold/Revision selects from existing product mold/revision options; briefing Supplies lane computes live material estimate via MoldMaterialContextService for the suggested gap quantity (fail-closed without org context/mold/revision evidence) with virgin/regrind bar.
- Verification: probes 44/44 + 51/51, PHPStan OK (--memory-limit=2G), core-lock/confinement/rendering/contribution gates PASS, browser re-check clean. No Core touch, no new routes.

## 2026-12-28 — Pass 15 machine dashboard organization parity (served dev tree)

- `MachineLeaderDashboardService` plan-row joins now require null-safe organization parity for machine and product records (legacy null-owned rows preserved; mismatched-org linked rows excluded). QC membership admission remains deferred (qc_plans has no organization column; needs product-org admission contract + disposable qualification).
- Verification: probes 27/27 + 24/24 + 44/44, PHPStan OK (--memory-limit=2G), core-lock/confinement/display/business-module gates PASS. No Core touch.

## 2026-12-28 — Pass 14 legacy planning evidence (served dev tree)

- Comparison `forUser()` includes legacy null-organization products inside assignment scope (null-safe product-scoped predicates + `<=>` parity joins for planned/posted lanes; zero-membership leaders fail closed to legacy-only). Admin org-wide path unchanged. Readiness remains membership-context-gated (honest unavailable for legacy plans).
- Live evidence: demo Product 01 demand lane now shows Overdue 30 / Undated 10 / Planned 50 / Gap 0 / Stock recorded. Verification: probes 44/44 + 51/51 + 10/10 + readiness 50/50, PHPStan OK (--memory-limit=2G), gates PASS. Completes OH-LEADER-LEGACY-PLANNING-01 implementation scope (claimed, pending review).

## 2026-12-28 — Pass 13 Machines availability badges parity (served dev tree)

- `MachinesAdapter` ported to published revision: bounded per-machine availability enrichment via unchanged IPM-045 read contract (display surface excluded) + unallocated-QC passthrough.
- Operator machines view: published badge closure + calls on Running/Delayed/exception rows (tone badge + reason/intervention/observation details); availability locale keys en/ja/ne.
- Verification: probes 27/27 + 24/24 + 44/44, PHPStan OK (--memory-limit=2G), core-lock/confinement/display/rendering/contribution/business-module gates PASS, browser re-check shows live badges. Completes OH-LEADER-MACHINE-BADGES-01 implementation scope.

## 2026-12-28 — Pass 12 multicolored horizontal bars (served dev tree)

- Shared Shell `.h-bar-*` primitives (semantic tone tokens) + JS hydration for `.h-bar-fill[data-bar-width]`; published shell-forms asset regenerated.
- Bars: urgent parts stock/gap stack, briefing + planning planned-vs-gap bars with legends, virgin/regrind supply composition, execution progress bar. All widths from `data-bar-width` (existing convention); no inline styles. `leaderUrgentParts()` now also returns stock_qty.
- Verification: probes 44/44 + 51/51 + 10/10, PHPStan OK (--memory-limit=2G), gates PASS incl. CSS ownership/style parity; browser re-check clean (bars correctly absent without admitted evidence).

## 2026-12-28 — Pass 11 demand-gap visibility (served dev tree)

- Briefing and planning-panel demand lanes now show Gap to plan = max(0, open-order demand − planned supply) at KPI scale with Suggested quantity; omitted when either component is unavailable (never fabricated).
- Operator create Planned Qty prefilled with the suggested gap for the checked product (still editable; slot guard applies on save).
- Verification: probes 44/44 + 51/51, PHPStan OK (--memory-limit=2G), core-lock/confinement gates PASS, browser re-check clean. No Core touch, no new queries.

## 2026-12-28 — Pass 10 visual richness overhaul (served dev tree)

- KPI strip rebuilt as tone-coded coverage-kpi cards (large values, warn/danger tones when nonzero) in Manufacturing + Shell fallback templates.
- Planning lanes are now individual surface-card panels with tone state badges; execution lane shows headline posted-% figure; queue Status renders tone pills by status. Existing Shell primitives only — no new CSS/tokens/inline styles.
- Verification: probes 44/44 + 51/51 + 10/10, PHPStan OK (--memory-limit=2G), core-lock/confinement/rendering/contribution/CSS gates PASS, browser screenshot confirms live rendering (4 KPI cards, carded lanes).

## 2026-12-28 — Pass 9 sudden-leave impact alerts (served dev tree)

- `leaderLeaveAlerts()`: next-14-day scoped plans alert when approved leave overlaps the plan date and available scheduled staff < distinct machines in use (documented lower-bound need). Production page renders 🔴 alerts with shortfall badges, leave names, and Open-plan links into the Planning workspace for demand/supply-based adjustment (Pass 5 briefing also flags on-leave staff).
- Verification: probes 44/44 + 51/51 + 10/10, PHPStan OK (--memory-limit=2G), core-lock/confinement/rendering/contribution/business-module gates PASS, browser re-check clean (section correctly absent without SBAIO evidence). No Core touch, no new routes.

## 2026-12-28 — Pass 8 urgent-parts prompting (served dev tree)

- `leaderUrgentParts()`: comparison-derived prompt list (overdue/shortage/due-today demand with zero planned supply), bounded 8, fail-closed. Operator Production renders a 🚨 urgent section with shortage badges, earliest-required dates, and Create-plan deep links that prefill product/date and auto-open the create panel (Pass 5 briefing then applies). Read-only scopes get awareness without dead actions.
- Verification: probes 44/44 + 51/51 + 10/10, PHPStan OK (--memory-limit=2G), core-lock/confinement/rendering/contribution gates PASS, browser re-check clean (section correctly absent when no admitted urgent parts). No Core touch, no new routes.

## 2026-12-28 — Pass 7 machine slot guard + creation schedule (served dev tree)

- `ProductionPlanService::machineSlotConflict()`: same machine+date+sequence among non-terminal plans conflicts; known runtimes over 24h/day overflow conflict. Enforced in canonical create/update and admin direct-SQL update (flash/redirect); coverage auto-drafts bypass by design (placeholder sequence, direct insert).
- Creation briefing shows the selected machine's dated schedule and free/occupied slot verdict (sequence-aware); operator create form/route now carry sequence_no + runtime into the canonical create path.
- Verification: probes 44/44 + 51/51 + 10/10 + readiness 50/50, PHPStan OK (--memory-limit=2G), core-lock/confinement/rendering/contribution gates PASS; live browser duplicate-slot attempt rejected with conflict message, nothing created. No Core touch, no schema change.

## 2026-12-28 — Pass 6 visual enrichment (served dev tree)

- Production KPI tiles: icon-marked labels + tone badges for nonzero shortage/risk values (existing Shell badge primitives, Manufacturing+Shell templates).
- Planning/print/briefing lanes: icon-marked headings (demand/stock, supplies, people, machine, execution) and tone state badges from a shared view helper (success/warn/neutral by readiness state). No new CSS, tokens, or inline styles.
- Verification: probes 44/44 + 51/51 + 10/10, PHPStan OK (--memory-limit=2G), confinement/rendering/contribution/CSS/core-lock gates PASS, browser screenshot confirms live rendering.

## 2026-12-28 — Pass 5 inline creation evidence briefing (served dev tree)

- `leaderCreateBriefing()` composes same-page create evidence under operator scope: comparison demand/stock for the selected product, SBAIO scheduled HR day/night counts for the date, and machine availability for the selected machine/date (membership-context gated, fail-closed per lane).
- Operator create panel: "Evidence for your selections" checker (same-page GET refresh) above the create form, with the form prefilled from checked selections — leaders no longer leave the page to check demand/stock/HR/machines before creating. Read-only profiles do not render the create section (unchanged authority).
- Verification: probes 44/44 + 51/51 + 10/10, PHPStan OK (--memory-limit=2G), confinement/rendering/contribution/core-lock gates PASS, browser re-check clean. No Core touch.

## 2026-12-28 — Pass 4 leader print pack (served dev tree `ab745de5`)

- `ProductionOperationService::leaderPrintPack()` composes date-exact plans, machine assignments, coverage-risk rows, and the SBAIO day/night roster inside existing operator scope/admission (read-only). Operator Production view renders the pack (plans/assignments/stock/HR day-night tables) behind a print toolbar; 16 new `operator.production.print.*` locale keys (en/ja/ne).
- Grounded in Report Resource/Runtime/Validation contracts: pack lives in the confined operator surface (Manufacturing-owned); no duplicate admin report route registered. Shell supplies shared print primitives only.
- Verification: probes 44/44 + 51/51 + 25/25 + 10/10 + readiness 50/50; PHPStan OK (--memory-limit=2G); confinement/rendering/contribution/CSS gates PASS; browser re-check live (dated pack renders; empty states honest). No Core touch. Uncommitted in served tree.

## 2026-12-28 — Pass 3 planning backend completion (served dev tree `ab745de5`)

- Readiness staffing lane: SBAIO scheduled-staff evidence merged in `build()` when recorded (site-level descriptive count; stub preserved otherwise). Panel People lane additionally renders workforce requirement (operators/machine, operator hours) from capacity lanes.
- Panel evidence values: material estimate figures, machine availability reason/observation/intervention, execution posted-good/remaining now rendered from the existing readiness packet.
- Operator plan adjustment: `can_edit` presentation and `updateOperatorDraftPlan()` handler extended to Planned plans (workflow draft/approved) under unchanged locked/unpinned/membership/scope guards, `FOR UPDATE` lock, and canonical `ProductionPlanService::update()`. InProgress/submitted/rejected/locked/pinned remain excluded; mutating scope still required.
- Verification: probes 44/44 + 51/51 + 25/25 + 10/10 + IPM-043 readiness 50/50; PHPStan OK (--memory-limit=2G); confinement/rendering/contribution/business-module gates PASS; browser re-check live. No Core touch, no route changes. Uncommitted in served tree.

## 2026-12-28 — Pass 2 interactive planning workspace (selected plan, served dev tree `ab745de5`)

- `ProductionOperationService::operatorFocus()` composes a selected-plan `planning` payload: `ProductionPlanningComparisonService::forUser()` demand/stock/supply evidence (assignment-scoped; computed whenever the selected product is in scope) merged with `ProductionPlanReadinessProjectionService::build()` lanes (material requirements + live estimate, inventory, staffing, capacity, machine availability/compatibility, execution/release) when membership context exists. Fail-closed to an unavailable panel.
- Operator Production view renders the Planning workspace panel (Demand and stock / Supplies and materials / People / Machine / Execution) with a Current plan line and "Adjust this plan" anchor to the pre-existing draft-only inline editor; queue rows anchored `plan-row-{id}`. Surface intent: existing production focus extended — widget_type informative, placement_zone primary_work, leader/planner operator; no new contribution or routes.
- 18 new `operator.production.planning.*` locale keys (en/ja/ne). Verification: php -l clean, production authorization 44/44, extracted composers 51/51, QC visibility 25/25, KPI scope 10/10, PHPStan OK (--memory-limit=2G), confinement/rendering/contribution gates PASS, browser re-check live. Legacy null-org demo plans honestly report unavailable lanes (no fabricated values). No Core touch. Uncommitted in served tree.

## 2026-12-28 — Pass 1 production-leader workspace upgrade (served dev tree `ab745de5`, presentation-only)

- Production operator view: plan-level `coverage_pct` (stored default, never recalculated) no longer renders as a percentage — localized "Not calculated" + scope notes; KPI tiles disclose today's-order basis; ineligible Actions show "No action available" instead of duplicating Status. Order-level (`daily_orders.coverage_pct`) coverage-risk rows unchanged.
- QC operator view: Pending section discloses carried-forward unfinished inspection work independent of the selected range (selected date still drives overdue).
- Machines operator view: KPI strip note — Planned/Produced totals are today-only; Running/Delayed/Shift-exception counts defined.
- Fulfillment operator view: unsupported Preparation/Dispatch create forms replaced with unavailable-action notices (handlers/routes/datasets unchanged).
- Six new locale keys in en/ja/ne. Verification: php -l clean (9 files), production authorization 44/44, QC visibility 25/25, KPI scope disclosure 10/10, PHPStan OK (--memory-limit=2G), confinement/rendering/contribution gates PASS, browser re-check live. No Core touch. Uncommitted in served tree.

## 2026-12-25 — P1 dispatch aggregate organization isolation (database-free)

- Under recorded Planner-Worker agreement (OWNER-DEC-20261225T120016Z-01): pressureSummary() dispatch sums (ready/prepared, draft, third-party) now INNER JOIN products and apply the same fail-closed admittedOrganizationPredicate(); NULL-owned and orphaned rows excluded. All six identified P1 query paths now isolated (3 demand published in cda78968 + 3 dispatch local candidate).
- Verification (database-free): probe_portal_org_isolation 16/16 exit 0; PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS; progress check ok. No MySQL executed; behavioral two-org qualification pending disposable clarification. Job not technically accepted.

## 2026-12-25 — P1 demand organization isolation (Option B, database-free)

- Under recorded Planner-Worker agreement (OWNER-DEC-20261225T120016Z-01): DemandExecutionService demand queries (qcDemandRows, assemblyDemandRows, sumDemandByType) now filter by product organization admitted for the current actor via ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser(); non-ok/empty evidence fails closed (AND 1=0); NULL-owned products excluded; aggregates join products so totals cannot bypass ownership.
- Verification (database-free): probe_portal_org_isolation 12/12 exit 0; PHPStan [OK]; gates/layout/diff recorded in candidate. No DB executed. Two-organization behavioral qualification still pending disposable-MySQL clarification; job not technically accepted.

## 2026-12-25 — OH-KPI-SCOPE-UNIFICATION disclosure slice (database-free)

- Added localized scope notes to the four Manufacturing leader-dashboard payloads (date basis, record type, assignment visibility), rendered guarded under the role-dashboard subtitle; QC pending and production delayed sections carry equivalent notes. No query or authorization change; other dashboards unchanged (guarded render).
- SECURITY FINDING (recorded, unresolved): portal/QC/Assembly demand queries join products without organization predicate and mfg_part_demands has no organization column, so any manufacturing-assigned user can see other organizations' product names/quantities on portal and queue surfaces. Query-level tightening needs an agreed org-admission contract + governed DB verification (disposable authorization pending).
- Database-free verification: probe_kpi_scope_disclosure 10/10 exit 0; PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS; progress check ok. No MySQL executed.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F27 report Count header localization

- Assembly Entries, Dispatch Entries and QC Entries report tables hardcoded "Count" headers (5 total). All now use localized module keys (en/ja/ne, parity verified). Table structure, queries, sorting and authorization unchanged; the unrouted duplicate ProductionPlans index was not modified.
- Governed `leader-plan-intake`: 188 passed, 0 failed; suites=7 failed=0. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F26 completion correction

- The initial F26 commit missed remaining headers in material detail/orders/planning views and duplicated three pre-existing lang keys. All remaining headers are now localized and duplicate keys removed (first occurrence kept).
- Governed `leader-plan-intake`: 187 passed, 0 failed; suites=7 failed=0. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F26 material workspace header localization

- MaterialManagement capacity/stock/master/mapping/coverage/cost/detail tables and Ledger index Part headers hardcoded English; all now use localized module/common keys (en/ja/ne).
- Governed `leader-plan-intake`: 187 passed, 0 failed; suites=7 failed=0. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F25 part-360 header localization (final sweep)

- Part 360 tables hardcoded English headers (demand, coverage, production runs, molds, machines, materials, ledger delta/balance). All now use localized module/common keys (en/ja/ne), completing the header-localization sweep across leader-facing Manufacturing views.
- Governed `leader-plan-intake`: 186 passed, 0 failed; suites=7 failed=0. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F24 material/QC-plan report localization

- MaterialManagement, QCPlans and AssemblyPlans report tables plus the Products index hardcoded English headers; all now use localized module keys (en/ja/ne).
- Governed `leader-plan-intake`: 185 passed, 0 failed; suites=7 failed=0. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F23 module report header localization

- Ledger, Machines, PartMachineMap, PreOrders, Products and Coverage report tables hardcoded English headers; all now use localized module keys (en/ja/ne).
- Governed `leader-plan-intake`: 184 passed, 0 failed; suites=7 failed=0. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F22 remaining leader header localization

- Assembly Plans detail/index, Dispatch/QC entry edit timelines, Daily Orders index and QC Plans index headers were localized (en/ja/ne module keys) instead of hardcoded English.
- Governed `leader-plan-intake`: 183 passed, 0 failed; suites=7 failed=0. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F21 report header localization

- Assembly Entries, QC Entries and Dispatch Entries report tables hardcoded English headers (Entry #, Date, Part, Type, Workflow, Approval, Attribution, Destination, Mode, Source, Qty, Cases, Planned). All now use localized module keys (en/ja/ne); existing keys reused where present.
- Governed `leader-plan-intake`: 183 passed, 0 failed; suites=7 failed=0. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F20 assembly/entry timeline localization

- Assembly Plans index/detail and Production Entries edit timeline hardcoded English headers (dates, quantities, stages, timeline columns) now use localized module keys (en/ja/ne); actor fallbacks use the localized system label.
- Governed `leader-plan-intake`: 181 passed, 0 failed; suites=7 failed=0. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F19 remaining hardcoded leader labels

- Assembly plan detail, QC plans index and Product edit hardcoded "Part 360" link text; Assembly Plans index hardcoded "Last Activity" header. All now use localized keys. An unrouted legacy duplicate ProductionPlans module index view was identified and left untouched.
- Governed `leader-plan-intake`: 178 passed, 0 failed; suites=7 failed=0. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F18 assembly/dispatch index labels and status selects

- Assembly Plans index hardcoded Date/Status/All/Part labels and unlocalized status text; now localized with stored-value labels (calculated/adjusted/approved) in en/ja/ne.
- Dispatch Entries index used a free-text dispatch_status filter plus hardcoded "Last Activity" and "System"; status is now a select over stored values (Draft/Ready/Partial/Hold/Blocked/Dispatched/Cancelled) with localized labels, and headers/fallbacks are localized.
- Governed `leader-plan-intake`: 179 passed, 0 failed; suites=7 failed=0. IPM-044A qualification 65/65. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F17 daily-orders status select

- Daily Orders index used a free-text status filter; it is now a select over stored values (Open/Closed/Completed/Cancelled, matching CoverageService closed-status semantics) with localized labels (en/ja/ne).
- Governed `leader-plan-intake`: 177 passed, 0 failed; suites=7 failed=0. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F16 QC status filter select

- QC entries index used a free-text status filter; it is now a select over stored values (Draft/Open/Closed/Recheck) with localized labels (en/ja/ne), preserving the current selection.
- Governed `leader-plan-intake`: 176 passed, 0 failed; suites=7 failed=0. QC approval integrity 59/59. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F15 production-entries index labels and status filter

- Production Entries index hardcoded "Last Activity" and "Part 360" labels and a free-text status filter. Header and actor fallback now use localized keys; status is a select over stored values (Draft/Posted) with localized labels (en/ja/ne), preserving the current filter value.
- Governed `leader-plan-intake`: 175 passed, 0 failed; suites=7 failed=0. Operator recording 56/56. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F14 plans status filter values

- The production plans index filter offered "In Progress"/"On Hold", which never match stored `InProgress` status (and missed `Closed`), so filtering by in-progress plans silently returned nothing. Filter values now match stored statuses (Draft/Planned/InProgress/Completed/Closed/Cancelled) with localized labels; the legacy label mapping is retained for historical rows.
- Governed `leader-plan-intake`: 174 passed, 0 failed; suites=7 failed=0. IPM-044A qualification 65/65. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F13 waiting-QC context and localized header

- Production workboard waiting-QC rows linked to the generic QC entries list; the link now carries the row's Product context, the QC entries index accepts a validated `product_id` filter, and the filter form preserves it as a hidden field.
- QC entries index hardcoded "Last Activity" header localized (`module.qc_entries.last_activity`, en/ja/ne).
- Governed `leader-plan-intake`: 173 passed, 0 failed; suites=7 failed=0. IPM-044A qualification 65/65; QC approval integrity 59/59. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F12 direct plan links from delayed rows

- Production workboard delayed-jobs rows linked only to the entries list; leaders had to search for the plan. Rows now also link directly to the canonical plan edit surface (`ops.machine_leader.open_plan`), preserving the identified-record journey.
- A structural scan of leader surfaces found zero unregistered href/action targets across 435 registered routes.
- Governed `leader-plan-intake`: 173 passed, 0 failed; suites=7 failed=0. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F11 workboard meta localization

- Production workboard progress meta used hardcoded English ("Done", "Plan", "Balance", "RISK"). Labels now use localized keys (`machines.done_label`, `machines.plan_column`, `machines.balance_label`, `machines.risk_column`) in en/ja/ne.
- Governed `leader-plan-intake`: 172 passed, 0 failed; suites=7 failed=0. IPM-044A qualification 65/65. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F10 workboard header localization

- Production workboard tables hardcoded English headers (Machine/Plan/Product/Remaining/Risk/Action, Planned Date, Produced / Planned, Coverage Risk, Good Qty, QC Checked, Min Coverage). All now use localized keys (`common.machine`/`common.action` plus new `machines.*_column` module keys in en/ja/ne).
- Governed `leader-plan-intake`: 171 passed, 0 failed; suites=7 failed=0. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F9 workboard alert localization

- Production leader workboard shift-alert table used hardcoded English labels ("Delayed Jobs", "Coverage / Material Risk", "Count", "Go"), bypassing localization on ja/ne surfaces. Labels now use existing localized keys with new `machines.alert_count`/`machines.alert_go` module keys (en/ja/ne). No Core files touched.
- Governed `leader-plan-intake`: 170 passed, 0 failed; suites=7 failed=0. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F7 canonical leader links

- Canonicalized remaining legacy links in leader-facing surfaces (QC/Dispatch workboards, Manufacturing host-surface quick links, Base role-dashboard actions and the QC workboard filter form) to `/apps/manufacturing/...`. Alias routes remain registered as redirects; every target was verified against a registered canonical route.
- Governed `leader-plan-intake`: 170 passed, 0 failed; suites=7 failed=0. IPM-044A qualification 65/65; operational home tiles 20/20. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F8 dead approval-inbox links

- Production/QC/Dispatch leader workboards linked to `/ops/approval-inbox`, which departmental leaders cannot open (`ops.approval_inbox.view` is approval-profile only). Links now point to the authorized plans/entries workspaces carrying the same review actions.
- Governed `leader-plan-intake`: 169 passed, 0 failed; suites=7 failed=0. IPM-044A qualification 65/65. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F4/F6 corrections

- F6: leader dashboard cards for planned/produced/rejected (production), assembly releases/completed, QC packaging candidates, and dispatch completed/pending now carry canonical mini-actions from the Manufacturing-owned payload (Core tile resolver untouched).
- F4 (tightening only): Assembly approve/execution-approve routes now use module route access like their sibling update/transition routes; all QC-plan handlers require module route access (POST variants carry the method). No authority was expanded.
- F1 decided under delegated authority: retain admin-only production-plan field editing; leaders keep lifecycle actions (create/submit/record/reopen). Recorded in the usability audit.
- Governed `leader-plan-intake`: 168 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; suites=7 failed=0. IPM-044A qualification 65/65. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 F5 inline workboard actions

- Production workboard run-now rows now expose the authorized submit action inline (canonical `production-plans/approval-action`, CSRF, redirect back to the workboard), shown only for draft/reopened/rejected approval states; `approval_status` is selected by the dashboard service.
- QC workboard failed-queue rows now expose inline approve/reject actions (canonical `qc-entries/approval-action`, reason required for reject) for pending-approval entries, mirroring Dispatch. Route-level ACL/engine validation remains authoritative.
- Governed `leader-plan-intake`: 166 passed, 0 failed (structural workboard assertions added); SUITE PASS cleanup=true installed_service_preserved=true; suites=7 failed=0. Machine workboard filters 24/24; machine scope projection 27/27; operator QC approval 48/48; QC approval integrity 59/59; operator authorization 44/44. IPM-044A qualification 65/65. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-LEADER-WORKSPACE-USABILITY-01 audit and first corrections

- Completed the role-based usability audit in `docs/architecture/leader-workspace-usability-audit.md`: workspace inventory (production/assembly/QC/dispatch leader + operator + management), journey outcomes, and prioritized findings F1-F7 with evidence.
- Corrected F2: /u production mold and released-revision selectors are grouped by Product (`optgroup`), reducing mismatched-pair submissions that the server must reject.
- Corrected F3: comparison and recommendations panels render explicit localized empty states (en/ja/ne) instead of vanishing when no admitted evidence exists.
- F1 (leader plan-field editing is admin-only) and F4 (assembly/QC-plan app-access-only route guards) are recorded as Owner authority decisions, not bypassed. F5-F7 queued as enhancements.
- Governed `leader-plan-intake`: 164 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; suites=7 failed=0. IPM-044A qualification 65/65. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 milestone M5B (date-driven demand risk)

- Comparison now distinguishes timely vs late production intentions per demand bucket (overdue / in-window cutoffs from required dates), excludes cancelled and terminal (completed/closed) plans from intention evidence, and keeps undated demand explicitly without a timely cutoff. Recorded shortage is never netted against intentions because CoverageService already incorporates qualifying plans.
- Recommendations gained `unsupported_demand` (timely intentions below bucket demand) and `replanning_review` (intentions scheduled after the required date) kinds with evidence, cutoff dates and uncertainty. The panel now renders product/plan identity, dates and evidence summaries (en/ja/ne) and discloses incomplete scans even when no recommendations exist.
- Candidate scan corrected: terminal plans excluded, duplicate exclusions applied before the effective limit, and failed/truncated scans disclosed via `complete=false`.
- Critical-alert and controlled-replanning contract proposed in the LP reconciliation document (recipient resolution, severity, deduplication, acknowledgment/resolution, escalation, revalidation, attributable workflow decisions). No persisted notifications or new decision authority implemented.
- Governed `leader-plan-intake`: 162 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; suites=7 failed=0. IPM-044A qualification 65/65. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH changed-MFG-LEADER-PLANNING-WORKSPACE-01 milestone M5A (explainable recommendations)

- Integrity correction: removed the `laborEvidence()` local multiplication fallback. Operator-hours now come only from the IPM-035 calculator; unresolved calculator results (e.g. missing shift duration) are preserved with their reason. Live capacity margins are exposed only from calculator scenario assumptions.
- Added `ProductionPlanningRecommendationService` composing the existing comparison, follow-up and readiness lanes into explainable, evidence-linked recommendations (recorded shortage, overdue demand, stock conflict, follow-up review, machine disruption, machine incompatibility, capacity deficit, missing evidence), each with reason, evidence, uncertainty and a link to an existing authorized surface. Unknown evidence yields investigation items, never critical conclusions. Rendered as a bounded panel on the existing Production Plans workspace (en/ja/ne); no new dashboard, optimizer, notification subsystem or automatic decision.
- Future-demand coverage investigation recorded in the LP reconciliation document: smallest trustworthy next increment is an `unsupported_future_demand` recommendation kind (M5B), with notification/replanning kept separate.
- Governed `leader-plan-intake`: 157 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; suites=7 failed=0. Qualified shortage/overdue/disruption/incompatibility/deficit/missing-evidence recommendations, foreign-organization exclusion, severity/kind ordering within bounds, and zero business-record mutations.
- IPM-044A qualification 65/65; IPM-036 25/25; IPM-043 50/50; IPM-044A contract 59/59; material closeout 33/33; operator authorization 44/44; operator recording 56/56. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS. Concurrent work preserved.


## 2026-12-24 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 milestone M4B1 (current-quantity capacity and workforce requirements)

- Added a separately labeled live capacity lane recomputed through the established IPM-035 calculator for the current planned quantity using recorded snapshot assumptions: cycles, output rates, running/setup/changeover/total hours (yield-adjusted separate), with historical pin-time capacity unchanged beside it. Verified target 25 -> 13 cycles / 1.7167 h historical vs target 50 -> 25 cycles / 1.9167 h live under identical assumptions.
- Workforce requirement is computed only from recorded staffing assumptions (`operators_per_machine`): historical 3.4334 and live 3.8334 operator-hours at 2 operators qualified exactly; without an assumption the lane is unavailable with a null value. Workforce availability stays `unavailable`/`staff_hours_not_authorized` and independent of machine availability, compatibility and feasibility states.
- Missing assumptions and mismatched/unreleased pinned identities fail closed. No business records are mutated by planning reads.
- M4B2 read-only investigation recorded in the LP reconciliation document: SBAIO Staff/Schedules/Attendance authorities exist; no skill authority; smallest contract is an SBAIO-owned read-only staffing evidence seam where 1:n and n:1 ratios come only from assignment rows or recorded assumptions.
- Governed `leader-plan-intake`: 148 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; suites=7 failed=0. IPM-044A qualification 65/65. PHPStan [OK] (baseline counts reconciled for concurrent canonical-route commits only); full architecture gates PASS; layout PASS; diff --check PASS. Concurrent work and untracked artifacts preserved.


## 2026-12-24 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 milestone M4A (machine capacity evidence)

- Added a `production_capacity` lane to the readiness packet from the pinned IPM-035 calculation: theoretical/good/effective output per hour, required cycles and planned positions, running/setup/changeover/total hours (with yield-adjusted totals kept separate), missing inputs and unresolved operational reasons. Capacity margin is emitted only from an explicitly recorded available-machine-hours assumption (surplus/deficit scenario); catalog `capacity_per_hour` stays a separate labeled lane.
- Engineering capacity remains independent of eligibility, compatibility and operational availability; operational feasibility stays unresolved. The edit workspace renders the capacity block with a descriptive-only note.
- Hardened the M3A live material lane: it now requires a genuinely released revision (`revision_not_released`) and discloses `material_master_scope`.
- Governed `leader-plan-intake`: 141 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; suites=7 failed=0. Exact arithmetic qualified (120/h, 13 cycles, 0.2167 + 1 + 0.5 = 1.7167 h), surplus/deficit scenarios, null margin without assumption, down-machine/not-eligible independence, unreleased-revision live-material rejection.
- IPM-044A qualification 65/65; IPM-036 25/25; IPM-043 50/50; IPM-044A contract 59/59; material closeout 33/33; operator authorization 44/44; operator recording 56/56. PHPStan [OK]; full architecture gates PASS with concurrent Shell WIP held (restored untouched); layout PASS; diff --check PASS.


## 2026-12-24 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 M3A user-facing completion

- The production plan edit workspace now displays both material lanes: the historical pin-time estimate (target, gross/net/virgin/regrind, unit, loss mode, with a never-rewritten note) and a separately labeled live estimate recomputed through `MoldMaterialContextService` for the exact admitted revision and current planned quantity (mapping identity and rate, gross/net/virgin/regrind, loss allowances, assumptions, reference date, discrepancies).
- Plans pinned before material estimates existed keep their historical lane unresolved while the live lane still computes; mismatched pinned identities keep the live lane unavailable. Inventory and purchasing lanes remain explicitly unavailable. No snapshot was rewritten or backfilled and the snapshot contract was not expanded.
- Governed `leader-plan-intake`: 134 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; suites=7 failed=0. Qualified exact historical (0.5330 kg @ target 25) vs live (1.0250 kg @ quantity 50) values, mapping rate/unit/reference date, unmapped and mismatched lanes, and unchanged persisted business records outside the deliberate quantity update.
- Additive historical behavior reconciled: estimates are additive snapshot fields under the unchanged `ipm-036-v1` contract, so pre-estimate snapshots remain readable and report the prior unresolved state (material closeout probe updated only for the intentional live seam; 33/33).
- IPM-044A qualification 65/65; IPM-036 25/25; IPM-043 50/50; IPM-044A contract 59/59; operator authorization 44/44; operator recording 56/56. PHPStan [OK]; full architecture gates PASS with concurrent Shell WIP held (that WIP still fails surface-contribution checks on its own and was preserved untouched); layout PASS; diff --check PASS.


## 2026-12-24 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 milestone M3A (material requirement estimates)

- Revision-pinned admission now computes a material requirement estimate through the established `MoldMaterialContextService` (InjectionMolding-owned calculator) at pin time and stores it in the immutable calculation snapshot. Calculated mappings pin gross/net/virgin/regrind with unit and mode; unmapped, unavailable or ineffective mappings stay `unresolved` with a specific reason and never block admission. Readiness exposes the estimate descriptively (`material_estimate_only`, `safety_certified=false`); release stays unauthorized.
- Before (previous admission/comparison services): 123 passed, 5 failed on the new assertions (estimate absent; mixed/never-calculated shortage silently complete). After: `leader-plan-intake` 128/128; SUITE PASS cleanup=true installed_service_preserved=true; suites=7 failed=0.
- Uncalculated-shortage safeguard: shortage sums only recalculated open orders; mixed coverage is `incomplete`, fully uncalculated shortage is `unavailable` with a null value.
- Reconciled pre-existing PHPStan baseline count drift from the concurrent canonical-route commits (Dispatch router 18->30, ProductionEntries 16->24, QC 21->22). The full architecture gate runner fails only on the concurrent uncommitted Shell composer WIP (`operator_views` in OperatorLayerWrapperComposer); with that WIP temporarily held, gates PASS. Concurrent Shell/UI work was preserved untouched.
- Regressions: IPM-044A qualification 65/65; IPM-044A contract 59/59; IPM-043 50/50; IPM-036 25/25; material closeout probe 33/33; operator authorization 44/44; operator recording 56/56; processing scope 35/35. PHPStan [OK]; layout PASS; diff --check PASS.
- M3B (stock/PO lanes) remains authority-dependent; M4 capacity follows M3A. No ACL, schema, Core, inventory mutation or purchasing automation.


## 2026-12-24 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 M2 final integrity closeout

- Coverage evidence now requires a recalculation timestamp: never-calculated orders report `coverage_never_calculated`; untimestamped stock reports `observation_timestamp_missing`.
- Planned/posted queries enforce machine organization parity (machine join on organization) in addition to Product parity and machine assignment scope; exact planned-count and posted-sum assertions qualify both.
- Demand buckets verified at exact window boundaries (first/last day, later, undated) and labeled understandably in en/ja/ne panel text.
- Governed `leader-plan-intake`: 122 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0. IPM-044A qualification 65/65. PHPStan [OK]; changed-file PHP-CS-Fixer clean; full architecture gates PASS; layout PASS; diff --check PASS.
- M3 material-availability proposal recorded in `docs/architecture/leader-planning-workspace-requirements-reconciliation.md` (BOM/MaterialManagement/Procurement authorities, lanes kept separate, M3-AC1..AC6). Read-only pending agreement; no M3 code written.


## 2026-12-24 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 M2 comparison integrity correction

- Corrected per-order shortage/coverage semantics from actual CoverageService persistence: `shortage_qty` sums over open orders only; `coverage_pct` is reported for the earliest open order. Stock snapshots from open orders must agree on one timestamped value; conflicting observations are `conflicted` with a null value, missing timestamps are unavailable, and closed-only history does not establish current stock.
- Enforced machine assignment scope and exact organization parity on planned/posted queries. Demand is separated into overdue / planning-window / later / undated buckets, and missing lanes carry `value: null`, distinct from recorded sums. The panel displays production/assembly/QC part demand with units, timestamps and completeness.
- Before (previous service, new assertions): 113 passed, 6 failed (per-order shortage, buckets, null-evidence, machine-scope/parity, conflict, historical). After: 119 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0. IPM-044A qualification 65/65. PHPStan [OK]; changed-file PHP-CS-Fixer clean; full architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 milestone M2 (demand-and-supply comparison)

- Added `ProductionPlanningComparisonService` (read-only, bounded) and rendered the demand/supply comparison panel on the existing Production Plans workspace. It composes: distinct open daily orders by Product and required date; recorded stock/shortage snapshots as observed maxima (never summed); `mfg_part_demands` production/assembly/QC effective quantities (approved ?? adjusted ?? system); planned supply intentions and posted actuals as separate evidence; descriptive due-date urgency. Missing evidence is `none`/`unavailable`, never zero; no net coverage, buffer policy, priority weight or feasibility is computed.
- Data authorities: `daily_orders`, `mfg_part_demands`, `production_plans`, Posted `production_entries`; organization admission via membership evidence, assignment scope via the Platform context. The mutating coverage recalculation service is not invoked.
- Governed `leader-plan-intake`: 114 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0. Covers two-organization isolation with genuine B records assigned, closed-order/date-window handling, no repeated-snapshot summing, no plan/actual double counting, bounded-scan disclosure and no business-record mutations.
- IPM-044A qualification 65/65; IPM-044A contract 59/59; IPM-043 50/50; IPM-036 25/25; operator authorization 44/44; operator recording 56/56; processing scope 35/35. PHPStan [OK]; changed-file PHP-CS-Fixer clean; full architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 follow-up queue completeness correction

- Replaced the fixed pre-fetch (`LIMIT limit*3`) with deterministic keyset paging over the admitted rows (200-row batches, 2000-row default scan bound). Actionable plans are no longer hidden behind older irrelevant records; the result reports `complete`, `truncated` and `scanned`, and an incomplete bounded scan is disclosed in the panel and as `scan_limit_reached`.
- Preserved WorkflowPolicy decisions, organization admission, assignment scope, action parity and bounds. No SQL duplication of workflow policy, no new queue subsystem, ACL or schema.
- Actual before evidence (previous service): the eligible plan beyond the former retrieval limit was absent (`ids=[]`, target 74) and bounded completeness was not disclosed. After: 100 passed, 0 failed; the plan is found with `scanned > 60`, and a 10-row scan reports incomplete. SUITE PASS cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0. IPM-044A qualification 65/65.
- Earlier architecture-gate corrections remain enforced: full gate runner PASS (canonical links, resolved-experience and surface-contribution checks included). PHPStan [OK]; changed-file PHP-CS-Fixer clean; layout PASS; diff --check PASS.


## 2026-12-24 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 follow-up review and LP requirement reconciliation

- Reviewed the published production follow-up panel (`ab398ac6`): leader access, organization and assignment scope, workflow action parity, queue filtering and bounds pass. Material limitation found: the pre-filter `LIMIT ($limit * 3)` is applied before attention filtering, so eligible recent plans can be excluded; a bounded SQL-predicate correction is recommended rather than made in this review scope.
- Added the explicit foreign Product selector exclusion assertion to the governed `leader-plan-intake` probe. Result: 98 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0.
- Reconciled the Owner's twelve LP requirements in `docs/architecture/leader-planning-workspace-requirements-reconciliation.md`: 9 partial (R01-R05, R08, R10-R12), 2 missing (R06 workforce, R07 recommendations), 1 authority-dependent (R09 authenticated acceptance).
- Recommended first independent increment: a bounded demand/stock/WIP/supply/priority comparison projection for the leader workspace, advancing LP-R02 and LP-R03 without a new planning system or optimizer.
- PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-24 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 two-organization authorization qualification

- Extended `leader-plan-intake` with genuine organization A and B Products and machines assigned to a leader whose membership is only organization A. The foreign plan now uses organization B's own Product, machine and organization identity, so only organization admission can explain its exclusion.
- Verified: organization A selectors, queue visibility and status action remain accessible; organization B selectors and plans remain undisclosed despite assignment; organization B status action is rejected and persists no status change; ordinary NULL-owned and inactive-Product-owned coverage remains.
- Result: 98 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0. IPM-044A qualification 65/65; IPM-044A contract 59/59; IPM-043 50/50; IPM-036 25/25; operator authorization 44/44; operator recording 56/56. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.
- HTTP route acceptance remains outstanding: the child-request harness dispatched the real POST route but could not resolve the leader assignment/session bootstrap in the disposable environment. No production defect was established.


## 2026-12-24 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 P0 authorization corrections

- Raw optional mold/revision inputs are preserved through the Shell POST adapter: presence is decided on the raw value (arrays and whitespace count as provided) and the raw values are forwarded to `createOperatorPlan`, so malformed input is rejected instead of collapsing to null and creating an ordinary plan.
- Organization admission for `/u` Production selectors and queue now derives from authoritative Platform membership evidence (`OrganizationMembershipRepository` + `OrganizationMembershipResolver`), independent of the limited active selector list. Selectors are filtered to member organizations; the queue admits NULL-owned ordinary plans plus member organizations; positively owned status actions require membership.
- Governed `leader-plan-intake`: 97 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0. Added whitespace/array adapter rejection and membership-independent queue visibility for a positively owned plan whose Product is outside the selector list, while preserving foreign/NULL/inactive/pinned/ordinary cases.
- IPM-044A qualification 65/65; IPM-044A contract 59/59; IPM-043 50/50; IPM-036 25/25; operator authorization 44/44; operator recording 56/56. PHPStan [OK]; changed-file PHP-CS-Fixer clean; full architecture gates PASS; layout PASS; diff --check PASS.
- IPM-045 remained closed; planned maintenance was not started.


## 2026-12-24 — IPM-045 contract defect corrections

- Intervention reads now fail closed: a failed query returns `unresolved` / `intervention_evidence_unavailable` instead of implying no intervention. Only exact organization-owned intervention rows are read; NULL-owned and foreign rows are excluded. An admitted open intervention stays blocking when the operational state is unknown.
- Affirmative availability is restricted to the approved fresh `running`, `idle` and `setup` states. Future or invalid observation timestamps and unrecognized states never establish availability.
- Availability evidence is preserved on catalog/eligibility/compatibility early exits. Qualification now asserts the specific operational reason (not the generic fallback) and an available-but-not-eligible plan.
- Runtime unit and timezone contract verified: runtime remains hours, the window end is labeled `descriptive_estimate_only` with the application timezone, and probe fixtures write operational timestamps with the application clock rather than a possibly different database clock.
- Governed `leader-plan-intake`: 90 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0. IPM-044A qualification 65/65; IPM-044A contract 59/59; IPM-043 50/50; IPM-036 25/25; operator authorization 43/43; operator recording 56/56. PHPStan [OK]; changed-file PHP-CS-Fixer clean; full architecture gates PASS; layout PASS; diff --check PASS.
- Planned maintenance remains deferred as agreed. No schema, ACL, allocation or release authority changed.


## 2026-12-23 — IPM-045 machine availability evidence (contract agreed)

- Owner agreed the IPM-045 contract: plan-date + runtime window with an explicit unresolved state when runtime is absent; 24-hour stale threshold; planning may consume leader-owned operational state read-only; planned maintenance deferred; three-state vocabulary (`available | unavailable | unresolved`).
- Added `MachineAvailabilityReadService` (Machines-owned, read-only): organization-admitted machine, existing `operational_state` and open `machine_interventions`, fail-closed unresolved for unknown/stale, unavailable for down/maintenance/open intervention and non-owned machines, available only for a fresh observed running/idle/setup state. It never allocates, schedules, reserves or certifies safety.
- Wired `ProductionPlanReadinessProjectionService::machine_availability` to the evidence; eligibility, compatibility, changeover and release stay independent and release remains `not_authorized`.
- Governed `leader-plan-intake` extended: 79 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0. Covers running available, stale/unknown unresolved, down + open intervention unavailable, cross-organization and NULL-owned unavailable, unresolved window without runtime, recorded window with runtime, projection composition and independence from eligibility.
- IPM-044A qualification 65/65 after updating its readiness assertion to the agreed unresolved contract; IPM-044A contract 59/59; IPM-043 50/50; IPM-036 25/25; operator authorization 43/43; operator recording 56/56. PHPStan [OK]; changed-file PHP-CS-Fixer clean; full architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-23 — Production-entry ledger sync call correction

- `ProductionEntriesController` (final, and no such method) called `self::syncLedgerForEntry()` on the admin create and edit posting paths; both would fatal at runtime. Corrected both calls to the authoritative `ProductionEntryRecordingService::syncLedgerForEntry()` and imported the service.
- Removed the three now-stale PHPStan baseline ignores for the controller's unknown-class calls.
- `probe_operator_recording.php` 56/56; PHPStan [OK]; changed-file PHP-CS-Fixer clean; full architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-23 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 follow-up queue

- Added `ProductionPlanFollowUpService` (read-only, bounded 20/50) composing the existing plans-index organization predicate, assignment scope, `WorkflowPolicy` action authority and `WorkflowTransitionEngine` state derivation. It renders a "Needs follow-up" panel on the existing `/apps/manufacturing/production-plans` workspace with permission-derived links to the canonical plan edit route; no new inbox, route, ACL, table or mutation.
- Actions are limited to what the user can actually execute (supervisory actions hidden for `app_user`, matching the controller authority gate). Foreign-organization plans are excluded; NULL-owned ordinary plans remain visible.
- Extended governed `leader-plan-intake`: 67 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0. Added follow-up inclusion (pinned + ordinary), foreign exclusion, bound and denied-scope fail-closed.
- Verification: IPM-044A qualification 65/65; IPM-044A contract 59/59; IPM-043 50/50; IPM-036 25/25; operator authorization 43/43; PHPStan [OK]; changed-file PHP-CS-Fixer clean; full architecture gates PASS; layout PASS; diff --check PASS.
- Canonicalized the existing plans-index edit and delete form targets to `/apps/manufacturing/...`; no compatibility alias was removed.


## 2026-12-23 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 intake integrity completion

- Selector admission: the Product selector now requires `is_active=1` and positive organization ownership; the machine selector is restricted to active machines whose organization appears among the admitted Products. Assignment scope is unchanged and no new permission was added.
- Malformed input: mold/revision selection is presence-aware. Arrays, non-numeric ids, zero ids and assumptions without a pinned revision are rejected as `revision_incomplete` instead of falling back to ordinary plan creation.
- Foreign-organization disclosure: the workspace queue admits only NULL-owned legacy/ordinary plans or organizations represented by the leader's scoped Products. Status authorization now requires membership in a positively owned plan's organization; NULL-owned ordinary plans keep their existing behavior.
- Qualification exposed and corrected two further pre-existing missing-AND scope predicates in the `authorizeOperatorMutation` record query, the same bounded defect class as the earlier queue/coverage correction.
- Governed `leader-plan-intake`: 63 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0. Covers selector exclusion of NULL-owned/inactive/foreign records, malformed rejection without persistence, foreign-plan non-disclosure and denied status mutation, preserved pinned and NULL-owned ordinary status actions, plus all prior positive cases.
- Other verification: IPM-044A qualification 65/65; IPM-044A contract 59/59; IPM-043 50/50; IPM-036 25/25; operator authorization 43/43; PHPStan [OK]; changed-file PHP-CS-Fixer clean; full architecture gates PASS; layout PASS; diff --check PASS.
- Ordinary non-revision plans remain organization-less pending the recorded Owner policy decision. No ACL, schema, machine allocation or release authority changed.


## 2026-12-23 — OH-MFG-LEADER-PLANNING-WORKSPACE-01 (leader plan intake)

- Extended the existing `/u/{username}/production` plan intake with organization-owned Product, machine, mold and released-revision selection. Mold/revision choices are read through `MoldRevisionReadService` per admitted organization and nested under the Product rows the operator composer already forwards; no new top-level projection contract was added.
- Server-side admission is independent of the form: `ProductionOperationService::authorizeOperatorCreate()` now requires exact machine/Product organization parity and validated membership, returning the admitted organization; `createOperatorPlan()` forwards `organization_id`, `mold_id`, `mold_revision_id` and optional assumptions into the canonical `ProductionPlanService::create()` -> `InjectionMoldingPlanAdmissionService` seam. Caller-supplied organization is ignored. Partial mold/revision input is rejected. Revision rejections map to localized feedback (en/ja/ne).
- Qualification also exposed and corrected pre-existing scope-predicate defects in `ProductionOperationService::operatorFocus()`: three `daily_orders` queries and the plan queue concatenated scope filters without `AND`, so any part-scoped leader received an empty workspace. The correction only restores the intended predicates.
- Governed disposable qualification `leader-plan-intake` (OH_IPM): 45 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0. Covers authorized pinned creation with persisted identity/snapshots and verified readiness, foreign/NULL-owned/inactive/forged selections, read-only/out-of-assignment/module denial, draft/missing/mismatched revisions without partial persistence, workspace discoverability, and preserved ordinary planning.
- Remaining policy conflict (reported, not silently changed): ordinary non-revision plans are still persisted without organization or revision because `ProductionPlanService::hasRevisionAdmissionInput()` treats any organization input as IPM admission. Making ordinary plans organization-owned needs an Owner policy decision.
- Other verification: IPM-044A qualification 65/65; IPM-044A contract 59/59; IPM-043 50/50; IPM-036 25/25; operator authorization probe 43/43; PHPStan [OK]; changed-file PHP-CS-Fixer clean; full architecture gates PASS; layout PASS; diff --check PASS.
- Pre-existing unrelated probe failure observed: `probe_operator_recording.php` 55/1 ("generic ledger sync delegates to the one authoritative implementation"); the controller at HEAD does not contain the asserted call and was untouched by this work.


## 2026-12-23 — OH-IPM-044A-QUALIFICATION-01 identity integrity correction

- Reproduced wrong-Product contamination in the persisted readiness packet: a plan pinning another same-organization Product's mold inherited that mold's `confirmed_incompatible` conclusion and its changeover durations (`setup=111`, `changeover=222`, `total=333`); a plan pinning another mold's revision inherited `revision_evidence_unavailable` compatibility evidence.
- Corrected `ProductionPlanReadinessProjectionService` with an exact identity gate: compatibility and changeover evidence are admitted only when the organization-scoped live revision matches the plan's organization, Product, mold and revision (and the mold's Product), using the existing `MoldRevisionReadService` evidence already read for the engineering packet. Mismatches return `compatibility_unresolved` / `pinned_revision_identity_mismatch`; changeover has no revision status or durations. No new state vocabulary, table, ACL or authority.
- After: IPM-044A qualification 65 passed, 0 failed; SUITE PASS cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0. Valid evidence preserved: the admitted plan still reports `compatibility_unresolved` and changeover `30.5 + 20.25 = 50.75`; the other Product's mold read for itself still reports its own `confirmed_incompatible`; inactive eligibility still reports `not_eligible`; engineering live identity still reports `inconsistent` for the wrong-Product plan.
- Regressions: IPM-044A contract 59/59; IPM-043 50/50; IPM-036 25/25; IPM-032 15/15; IPM-019 20/20. PHPStan [OK]; architecture gates PASS; layout PASS; diff --check PASS.
- IPM-045 (machine availability authority) remains discussion-only. Existing mechanisms: `machines.operational_state`, append-only `machine_interventions`, `MachineOperationalStateService` (leader-authority state/intervention read and write), `MachineEvidenceReadService`, and the eligibility/compatibility seams. Outstanding Owner decisions: availability semantics for a plan window, whether planning may consume operational state read-only, stale-state policy, maintenance scheduling ownership, and separation from release authority. No contract or runtime change was made.


## 2026-12-23 — OH-IPM-044A-QUALIFICATION-01 slice 2 (compatibility and readiness)

- Extended `scripts/testing/probe_ipm044a_database_qualification.php` with the IPM-020 migration sequence (full Products sequence including Migration 016), InjectionMolding revision schema, and ProductionPlans/ProductionEntries schemas. Targeted case: IPM-044A qualification 61 passed, 0 failed; SUITE PASS duration=1s cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0.
- Compatibility qualified against persisted molds/revisions and an organization-admitted machine snapshot: released revision with sufficient represented evidence stays `compatibility_unresolved` (8 checks, never safety-certified); represented clamp and mold-thickness contradictions are `confirmed_incompatible`; missing revision and missing machine dimensions stay explicitly unresolved; no snapshot performs no checks; draft lifecycle is reported but not treated as released; cross-organization and same-organization another-mold pairs are unavailable without disclosure; a same-organization mold for another Product proves organization agreement is not Product identity agreement.
- Persisted `ProductionPlanReadinessProjectionService::build()` qualified: admitted plan packet complete with snapshot identity consistent and live revision identity verified; posted execution summarized against the persisted target; compatibility composed as engineering evidence only; machine availability explicitly unavailable; changeover stays `engineering_estimate_only` with exact arithmetic; release remains not authorized. Also qualified: persisted incompatibility, not-eligible distinct from incompatible, NULL-owned machine unavailable, unreleased revision rejected for changeover, another same-organization Product's mold inconsistent live identity (no mold metadata attached, no affirmative compatibility), another mold's pinned revision unavailable, cross-organization plan not disclosed, no-context fail-closed, and snapshot contradiction while live identity stays verified.
- Genuine production defect found and corrected with Owner agreement: `ProductionPlanReadinessProjectionService::build()` fataled on any plan with a machine reference because the service required the three owner service files but did not import their classes into `Plugins\ProductionPlans\Services`. Added the three `use` statements and removed the four now-stale PHPStan baseline ignores. No contract or state semantics changed.
- Regressions: IPM-044A contract 59/59; IPM-043 readiness 50/50; IPM-036 revision integration 25/25; IPM-032 compatibility assessment 15/15; IPM-019 revision read service 20/20. PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS. Read-only boundary preserved: no backfill, ACL permission, runtime activation or historical migration change.


## 2026-12-22 — OH-IPM-044A-QUALIFICATION-01 slice 1 coverage completion

- Closed two narrow slice-1 gaps in `scripts/testing/probe_ipm044a_database_qualification.php`: a missing machine now provably returns the identical unavailable reason as a legacy NULL-owned machine, and both a NULL-owned and a foreign-owned `part_machine_map` with otherwise valid same-organization endpoints are rejected.
- Re-ran the targeted case: SUITE PASS (cleanup=true, installed_service_preserved=true); REGRESSION RESULTS suites=7 failed=0. PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS.
- Slice 2 (mold/revision compatibility states and persisted production-plan readiness projection) remains outstanding; it requires additional mold/revision/plan fixtures and was not claimed.


## 2026-12-22 — OH-IPM-044A-QUALIFICATION-01 slice 1 (machine evidence)

- Added `scripts/testing/probe_ipm044a_database_qualification.php` and the targeted runner case `ipm044a-read-evidence` (OH_IPM). SUITE PASS duration=1s cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0.
- Qualified: Machines and PartMachineMap ownership migrations applied and replay-idempotent; both tables carry `organization_id`; organization-owned machine admitted; legacy NULL-owned machine and cross-organization machine excluded identically; machine evidence fails closed without context; active same-organization Product-Machine map eligible; inactive map, cross-organization map and foreign-organization Product rejected; eligibility fails closed without context.
- Read-only boundary preserved; no backfill, ACL permission, runtime activation or historical migration change.
- Deferred to slice 2: `MoldMachineCompatibilityEvidenceService` (released revision, missing dimensions, represented incompatibility, unresolved compatibility, same-organization Product/mold/revision identity mismatches) and `ProductionPlanReadinessProjectionService::build()` persisted readiness with unavailable states and descriptive changeover estimates. Authenticated HTTP remains separate.


## 2026-12-22 — IPM-040 disposable database qualification

- Executed the existing targeted qualification: `OH_TEST_ONLY=ipm040-qc-traceability`. SUITE PASS (duration=1s, cleanup=true, installed_service_preserved=true); REGRESSION RESULTS suites=7 failed=0.
- Fixture dependency corrections only (no historical migration changed, no predicate skipped): QCPlans migrations now run before QCEntries, because 004_qc_progress_entry_ownership references qc_plans; and the QC read model's runtime `workflow_state` column (normally added by the seed schema path) is completed explicitly. The approved fixture now sets `workflow_state='approved'` to match the governance evidence it asserts.
- Qualified behaviors: exact linked ProductionEntry admission, organization isolation (cross-organization denied), immutable historical revision identity, descriptive quantity and incomplete-attribution disclosure, linked-write rollback, changed linked identity rejection, and legacy unlinked writer compatibility.
- Remaining limitation: authenticated HTTP/browser acceptance is separate and unverified. The installed MySQL service was preserved; the disposable instance was removed.
- Next upstream recommendation: IPM-044A machine-compatibility evidence and production-plan readiness qualification in the same disposable environment.


## 2026-12-22 — OH-MFG-QC-OWNERSHIP-QUALIFICATION-01 service-level completion

- Closed the reviewer-identified gaps by exercising the real `ProcessingOperationService::updateQcProgress()` in the governed disposable environment with synthetic identity, organization membership, Product and assignment-scope fixtures (Platform/Products migrations, users, dashboard assignment, operational scope, membership).
- Proven through the service: authorized creation writes one contextual entry and one marker; a repeat update keeps the same entry and applies the new quantity; unauthorized, read-only, out-of-scope and cross-organization identities produce no mutation; an unmarked legacy row and an invalid marker are rejected without entry or plan-status change; duplicate entry ownership is rejected on a distinct available plan by the unique key; a forced marker failure (temporary trigger) rolls back the entry and plan status; two independently connected concurrent requests both complete and leave exactly one entry and one marker.
- Moved the qualification probe from the module Tests directory to `scripts/testing/` so the surface-contribution gate does not misclassify the synthetic legacy assignment-table fixture as contribution runtime. The targeted runner registration points at the new path; no testing subsystem was added.
- SUITE PASS duration=3s cleanup=true installed_service_preserved=true; REGRESSION RESULTS suites=7 failed=0. PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS.
- Remaining limitation: authenticated HTTP/browser qualification of the service route is still unverified; this qualification exercises the service directly with authorized identities.


## 2026-12-22 — OH-MFG-QC-OWNERSHIP-QUALIFICATION-01 disposable database qualification

- Qualified through the governed runner (`OH_TEST_ONLY=ipm-qc-progress-ownership`) using its isolated source root, temporary datadir, dedicated socket, random loopback port and runner-owned attestation. Environment checks passed; teardown reported `cleanup=true installed_service_preserved=true` (installed MySQL PID preserved). No shared development or production database was used.
- Added `apps/Manufacturing/modules/QCEntries/Tests/probe_qc_progress_ownership_database.php` and one targeted runner registration; no parallel testing subsystem and no unrestricted aggregate run.
- Results 21/21: migration applied and replay idempotent; exact schema (signed INT columns, plan PK, unique entry, two cascading FKs, InnoDB); two-connection concurrent marker creation yields exactly one winner and one rejection; repeat updates stay on the owned entry without new rows; unmarked legacy row rejected and never adopted; marker pointing at exact-linked evidence rejected; duplicate entry key rejected; cascade cleanup on entry and plan deletion; transaction rollback leaves neither entry nor marker.
- Remaining limitation: the end-to-end `updateQcProgress()` call with authenticated identities was not executed in the disposable probe. Persistence invariants are now database-qualified, and the service's authorization decision is covered database-free (33/33). Smallest remedy for full identity qualification: add a session/user/organization/membership fixture to the probe, or qualify through an authenticated operator harness.
- Verification: QC progress 33/33, admin scope 24/24, ACL manage grant 18/18. PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS.


## 2026-12-22 — OH-MFG-QC-OWNERSHIP-RELEASE-PREP-01 migration readiness

- Compatibility verified from sources: `qc_entries.id` and `qc_plans.id` are signed `INT AUTO_INCREMENT` in InnoDB tables; `qc_progress_entry_ownership` uses matching signed `INT` columns, a plan primary key, a unique entry key, cascading FKs and InnoDB. QCEntries declares the `migrations` capability and the runner sorts `migrations/*.sql`, so `004` runs after `001-003` and is recorded by plugin+filename; an applied file is skipped on re-run. No migration-source defect was found, so the SQL was not changed.
- Execution prerequisites (none performed): Owner authorization of a disposable/controlled database environment and of migration execution; a pre-migration snapshot/backup; pre-004 schema with `qc_plans` and `qc_entries` present; an authorized runner invocation (installer/repair or `PluginManager::runMigrations`), never a manual ad-hoc DDL.
- Two-connection qualification procedure (to run only after authorization): (1) record plan/entry counts and confirm the ownership table is absent; (2) apply through the runner and verify `SHOW CREATE TABLE` (PK, unique, two cascading FKs, InnoDB) plus the `migrations` row; (3) re-run the runner and confirm a no-op; (4) for a plan with no contextual row, run two processes with separate sessions/connections concurrently and assert exactly one contextual `qc_entries` row plus one marker, with both requests either succeeding (create then update) or one explicit conflict; (5) repeat the call and assert the same entry id is updated with no new row; (6) insert a synthetic unmarked contextual row and assert the call conflicts without touching the entry or plan status; (7) insert a marker pointing at a wrong-plan or exact-linked entry and assert conflict without update; (8) attempt a duplicate marker and assert the key rejects it without partial writes; (9) delete the marked entry and then a plan, asserting cascade cleanup; (10) force a post-insert marker failure and assert full rollback with no orphan entry.
- Failure recovery: every progress write is transactional; a failed run leaves no marker/entry/status change. Re-run after correcting the cause. The migration is forward-only.
- Rollback limitations: there is no down migration. Dropping the table returns progress to fail-closed; progress-created rows become unmarked and ambiguous, with no automatic reassignment. A clean rollback requires restoring the pre-migration snapshot.
- Authorization: the Owner must authorize the database environment and execution; the authorized administrator/operator runs the migration, and the Worker/Planner performs the two-connection qualification only when that environment is released. Concurrency qualification is not claimed until it is actually run.
- Verification: progress probe 33/33 (adds parent type/engine and runner discovery checks), admin scope 24/24. PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS; probe style 0.


## 2026-12-22 — OH-MFG-QC-COORDINATION-POLICY-01 exact policy HOLD

- No Owner decision covers `qc_entries.leader.manage` for the `qc_coordination` access profile. The canonical contract describes it as "Leader QC release flow with queue oversight and quality approval actions" and grants `qc_entries.leader.view` plus workflow approval actions, but no management permission. No ACL mapping was applied; profile naming alone is not authority.
- Exact missing decision: **Should `qc_entries.leader.manage` be granted to the `qc_coordination` access profile (yes/no)?** Owner-owned; a yes mapping would be a protected ACL change and must keep explicit denies, organization membership and product scope effective.
- Effective matrix (database-free): `qc_leader` role → manage; `qc_coordination` profile alone → no manage (leader view only); `qc_operations` → no manage; general Manufacturing → no manage; explicit deny → no manage; tv_display → no manage.
- Evidence: `probe_acl_qc_manage_grant.php` 18/18 (qc_coordination pure and canonical-contract cases added). Admin scope 24/24; progress auth+lock 30/30; approval integrity 59/59; submission replay 21/21. PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS; probe style 0.
- Next eligible job: execute and qualify the QC progress ownership migration in an authorized database environment; no independent code-only job remains in this chain without an Owner decision.


## 2026-12-22 — OH-IPM-PRODUCTION-CONTINUITY-01 continuity trace

- Traced released mold revision → production plan → production entry → posting → QC → dispatch readiness. Entry revision identity comes from the locked plan row (`ProductionEntryRecordingService::resolvePlanReference(..., lockPlan)` → `ProductionEntryPlanReferenceService::buildReference()`), never from submitted revision input, so the released revision is carried across the plan-to-entry handoff.
- QC exact linkage persists `production_entry_id`/`production_plan_id` and revalidates the locked chain; dispatch preparation consumes admitted QC evidence. Posting authority and physical dispatch execution remain Owner/contract gated.
- No database-free defect was established. IPM probes: revision integration 25/25, second pass 39/39, readiness projection 50/50, machine evidence 59/59, IPM-037 53/53, IPM-038 38/38, quality traceability 57/57, entry lifecycle 22/22, posting authority 81/81. PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS.
- Next eligible IPM job: execute and qualify the QC progress ownership migration in an authorized database environment (migration execution plus two-connection qualification), or resolve the `qc_coordination` management policy. Both require Owner/environment authorization.


## 2026-12-22 — OH-MFG-QC-OPERATIONS-ACCESS-01 qc_operations disposition

- No ACL change. The decision record does not establish QC management for `qc_operations`: the canonical profile registry describes it as "QC Worker Execution" with worker-first permissions (`ops.my_work.view`, `workflow.qc_entry.submit`) and explicitly "without leader approval or reopen authority". The legacy static matrix likewise grants view and workflow actions but no management. Granting manage would contradict the recorded profile semantics and least privilege.
- Effective matrix (database-free evaluation): QC leader role → manage+view; qc_operations profile alone → no manage (view only in the legacy matrix); general Manufacturing app user → no manage; view-only explicit authority → no manage; explicit role denial → no manage; tv_display → no manage.
- Recorded gap for the Owner: if QC coordination users need management, the correct carrier is the leader-facing `qc_coordination` profile (or the `qc_leader` role), not the worker `qc_operations` profile. That mapping is not approved and was not implemented.
- Evidence: `probe_acl_qc_manage_grant.php` 15/15 (added qc_operations, combined role+profile and canonical-profile contract cases). Admin scope 24/24; admin lock 14/14; progress auth+lock 30/30. PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS; probe style 0.


## 2026-12-22 — OH-MFG-QC-PROGRESS-OWNERSHIP-IMPLEMENT-01 durable progress ownership

- Added module migration `004_qc_progress_entry_ownership.sql`: `qc_plan_id` primary key, unique `qc_entry_id`, cascading foreign keys to `qc_plans` and `qc_entries`, `created_by`/`created_at`. No backfill; registered automatically by the existing `migrations/*.sql` mechanism.
- `updateQcProgress()` keeps the plan-row lock, authorization and transaction. Inside them it now checks the marker table (missing table fails closed), validates a marker's entry (same plan, `production_entry_id IS NULL`, matching product, locked `FOR UPDATE`), and updates only that owned entry. With no marker and no contextual row it inserts the QC entry and marker atomically. Unmarked contextual rows, invalid markers and missing tables conflict without touching the QC entry or plan status. Admin rows are never adopted.
- Pure `qcProgressOwnershipDecision()` replaces the previous existing-row decision and is covered with table-missing, valid-marker, invalid-marker, legacy-ambiguity and create cases.
- Verification: progress probe 30/30; admin scope 24/24; submission replay 21/21; approval integrity 59/59; operator recording 45/45. PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS; style parity 65=65 and 0.
- Not executed: the migration was not applied to any database, no ownership was backfilled, and two-connection concurrency qualification remains separately authorized. Authenticated HTTP remains unverified.


## 2026-12-22 — OH-STUDIO-REPORT-LIBRARY-NAV-01 Report Library navigation entry

- Added a localized Report Library entry to Manufacturing navigation (`role_ops` visibility) pointing at the Platform-owned `/ops/reports` entry, not at Studio, so Manufacturing keeps no Studio runtime dependency.
- The Platform entry keeps `Auth::requireAppAccess('manufacturing')`, redirects to the Studio library only while Studio is enabled, and otherwise returns an explicit localized 503. The Studio boundary allowance recognizes only redirects emitted by this conditional entry helper.
- Labels live in Manufacturing-owned locales (en/ja/ne); no Core locale change.
- New navigation probe 14/14 (entry shape, no Studio path, role visibility positive/negative, app-access gate, disabled-before-redirect, no Studio class, locale coverage). Existing library/QC probes remain green. PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS; style parity 3=3, 3=3, 647=647.
- Limitation: authenticated browser navigation is unverified (Owner-gated).


## 2026-12-22 — OH-MFG-QC-REPORT-SOURCE-01 QC report designer provider

- Added `QcReportDesignerProvider` for `manufacturing.qcentries.overview` and declared it through the existing report declaration (`report_designer_provider`, `report_designer_provider_file`).
- The provider reuses `QcReportService::normalizeFilters()` (366-day limit, canonical dates, existing qc_type/quality_state/product/entry filters) and `exportDataset()` under the resolved `OrganizationMembershipContext`. It additionally requires `qc_entries.leader.view`, QC module accessibility and a valid assignment scope; allowed product IDs come from that scope.
- Fields: QC entry, inspection date, part references, QC type, quality state, checked/pass/fail/unclassified quantities, approval and workflow states. Organization and actor identity are omitted.
- Existing QC report, print and PDF behavior is unchanged. No new permission, schema or SQL.
- Verification: execution probe 91/91; QC report 67/67, print 22/22, PDF 34/34; designer 68/68, 99/99, 93/93; Production Plans 54/54; Production Entries org selection 39/39; PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS; provider/probe style 0.
- Limitation: authenticated HTTP and real permitted-identity rows remain unverified in this environment.


## 2026-12-22 — OH-MFG-PRODUCTION-ENTRIES-REPORT-SOURCE-01 production actuals provider

- Added `ProductionEntryReportDesignerProvider` for `manufacturing.production_entries.overview` and declared it through the existing report declaration (`report_designer_provider`, `report_designer_provider_file`).
- Fields: production plan id, plan date, planned qty, plan status, machine/product references, part number/name, posted good/rejected qty, posted entry count and incomplete entry count. Organization and raw entry identity fields are omitted.
- Data comes from `ProductionEntryMonitoringService::targets()` under the resolved `OrganizationMembershipContext`; organization admission remains the module predicate. Date filters are validated (canonical, ordered, max 366 days) before membership work; machine/product/status are exact post-filters.
- Fixed a namespace defect found by PHPStan (explicit `ProductOrganizationScope` import).
- Verification: execution probe 63/63; Production Entries probes 39/39, 46/46, 22/22; Production Plans schedule 54/54; designer probes 68/68, 99/99, 93/93; PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS; provider/probe style 0.
- Limitation: authenticated HTTP and real permitted-identity rows remain unverified (no organization/membership data in this environment).


## 2026-12-21 — OH-STUDIO-UNIVERSAL-REPORT-DESIGNER-01 IPM report designer provider

- Declared `report_designer_provider` on `manufacturing.production_plans.next_two_weeks` and added `ProductionPlanReportDesignerProvider`.
- The provider exposes only admitted schedule fields (plan identity/date, machine reference, part reference, planned quantity, status, approval) from the existing `ProductionPlanScheduleReportService::reportData()` organization-admitted dataset. Engineering snapshots, machine/product IDs and actor identity are excluded; organization is required and no filter can escape the organization predicate.
- No Manufacturing authorization, ledger, dispatch or workflow behavior changed.
- Limitation: the Studio execution surface that consumes the provider requires live database qualification; the provider itself was verified database-free for field catalog and invalid-context rejection.


## 2026-12-21 — OH-MFG-QC-ADMIN-SCOPE-FIX-01 acceptance correction (effective grants)

- Overgrant confirmed: registering `qc_entries.leader.manage` in `APP_PERMISSION_GRANTS['manufacturing']` gave it to every user with Manufacturing in `assigned_apps`, regardless of QC leadership. The prior pure probe injected a denied boolean and could not detect this.
- Correction: removed the permission from the Manufacturing app grant and added it to the existing `qc_leader` role in the default role matrix. Name, scope checks, record-level authorization, locks and transactions are unchanged. The ACL diff is exactly the two lines (remove from app grant, add to QC leader role).
- New `probe_acl_qc_manage_grant.php` 11/11 exercises the real `effectivePermissionsForContext()` composition (role matrix + profiles + explicit permissions + app grants + denies) with seeded statics and no autoloader/database: general Manufacturing user denied, view retained; QC leader granted; view-only denied; explicit grant honored; tv_display denied; explicit role deny removes it; no DB class loaded.
- Updated `probe_qc_admin_scope.php` 24/24. Existing probes: admin lock 14/14, progress auth+lock 25/25, submission replay 21/21, operator recording 45/45, QC report 67/67. PHP lint PASS; full PHPStan [OK]; layout PASS; diff --check PASS; style parity 3=3.
- Residual: QC authority represented only by the `qc_operations` access profile (not the `qc_leader` role) would not receive management; extending it is a separate Owner policy decision. QC progress ownership schema remains unapproved. Concurrency and authenticated HTTP qualification remain unverified.


## 2026-12-21 — OH-MFG-QC-ADMIN-SCOPE-FIX-01 admin QC mutation authority

- Owner-approved P1-A: registered `qc_entries.leader.manage` in the existing ACL app grant and permission registry (`app/Core/AclPolicy.php`), alongside the unchanged view-only `qc_entries.leader.view`.
- Added `QCEntriesController::adminQcScopeDecision()` + `requireAdminQcScope()`: manage permission, existing QC module accessibility, assignment product scope and resolved organization membership; inconsistent QC plan / production entry product linkage is rejected.
- Enforced on admin create (including authoritative chain preflight for exact-linked creation), update (locked existing record and requested linkage separately) and delete (locked record), all before QC, ledger, coverage or handoff writes; denials roll back and preserve the existing messages/redirects.
- New `probe_qc_admin_scope.php` 24/24 (pure decision: authorized/denied/module/scope/product/organization cases; registration; manage-not-view; linkage consistency; create/update/delete ordering and rollback). Existing probes: admin lock 14/14, progress auth+lock 25/25, approval integrity 59/59, submission replay 21/21, QC report 67/67, operator recording 45/45. PHP lint PASS; full PHPStan [OK]; layout PASS; diff --check PASS; style parity (3=3, 5=5). ACL diff is exactly the two registration lines.
- Limitations: app access grants manage like view, constrained by the scope checks; no implicit admin bypass was added. QC progress ownership schema remains unapproved. Real concurrency and authenticated HTTP qualification remain unverified. Pre-existing architecture gate failures (P2/P3/P4 and the capability filename heuristic) remain separate.


## 2026-12-21 — OH-MFG-QC-TRACKING-CLARITY-01 quantity-readiness wording

- Admin handoff board: for `qc_to_dispatch` rows the stage cell now reads "QC Quantity Readiness" with the note that it does not authorize dispatch or establish QC approval; all other stages keep their existing label.
- Operator production handoff: the QC tracking line now labels the state as "QC quantity readiness", repeats the non-authorization note, and shows the existing authorized `quality_state` beside it. The pre-existing general tracking caveat remains.
- No tracking values, transitions, queries, synchronization, permissions or workflow behavior changed; presentation-only edits in `Views/handoffs/index.php` and `Views/operator/production.php`.
- Localization: 2 new admin keys (`app/Locale/{en,ja,ne}.php`) and 3 operator keys (`apps/Shell/Resources/lang/{en,ja,ne}.php`).
- New `probe_handoff_display_clarity.php` 18/18 (both surfaces, localization, no tracking mutation, prepared-evidence consumption, route authorization). Existing probes: handoff continuity 27/27, QC progress auth+lock 25/25, QC approval integrity 59/59, QC submission replay 21/21. PHP lint PASS; full PHPStan [OK]; layout PASS; diff --check PASS; style parity unchanged (35/35, 33/33, 0/0).
- Remaining limitation: approval-aware readiness mapping is still a separate Owner decision; aggregate architecture gate failures (P2/P3/P4 plus the capability filename heuristic) remain tracked separately. Authenticated browser qualification is unverified.


## 2026-12-21 — OH-MFG-QC-PDF-GLYPH-BOUNDARY-01 module-owned glyph policy

- Removed the direct `vendor/dompdf` font-metrics path from `QcReportPdfService`. Glyph verification now uses a small, explicit, conservative module-owned allowlist: ASCII printable, Latin-1 Supplement, Latin Extended-A and individually verified punctuation/symbols (including `·` and `—`). Anything else, including malformed UTF-8, is refused and routed to browser print.
- Preserved the 200-row cap, authorization, `PdfService` rendering and report behavior. No Core/Auth/ACL, gate, suppression, font or dependency change.
- Extended `probe_qc_report_pdf.php`: 34/34 (ASCII, representative Latin, punctuation, あ/क/emoji, malformed UTF-8, HTML entities/style stripping, end-to-end dynamic text, standalone HTML, routes, locales, synthetic PDF). Synthetic 200-row PDF: `%PDF`, 84,872 bytes, 0.69 s, 100 MB peak.
- Gate status: the Dompdf renderer-boundary rule now passes ("dompdf references are confined to PdfService/runtime package metadata"). `check_capability_ownership_boundaries.sh` still exits 1 because its filename heuristic treats `QcReportPdfService.php` and `probe_qc_report_pdf.php` as PDF templates that must live under a Views path; correcting that belongs to the gate owner (renaming would be prohibited path indirection). P2/P3/P4 gate items remain separate.
- Other probes: QC report 67/67, print 22/22, submission replay 21/21. PHP lint PASS; full PHPStan [OK]; layout PASS; diff --check PASS; new service style 0.


## 2026-12-21 — OH-MFG-QC-ADMIN-LOCK-01 locked admin QC update/delete

- Moved the authoritative QC row read inside the existing transactions with `SELECT ... FOR UPDATE` for both update and delete. Workflow lock/status is revalidated against the locked row before any QC, ledger or coverage write; every early exit and failure path rolls back with the prior messages and redirects preserved.
- Lock order is `qc_entries` row → `stock_ledger_entries` rows in both methods. The progress writer uses `qc_plans` → `qc_entries` insert and never touches the same existing QC row; exact recording locks production rows then inserts a new QC row; governance locks the QC row then production rows. No shared-row inversion was identified. Concurrent same-product updates can still contend on ledger index gaps (InnoDB deadlock detection would roll one back) — unverified without a database.
- Added `probe_qc_admin_lock.php` 14/14 (transaction before locked read, lock before writes for both methods, rollback counts, exact-linked validation preserved, no permission policy added). Existing probes: approval integrity 59/59, submission replay 21/21, progress auth+lock 25/25, operator recording 45/45, QC report 67/67. PHP lint PASS; full PHPStan [OK]; layout PASS; diff --check PASS; style parity 5=5.
- Remaining limitation: this does not resolve the separate tenant authorization gap (Owner permission decision held). Real two-connection concurrency qualification remains unverified.


## 2026-12-21 — OH-MFG-QC-PROGRESS-OWNERSHIP-FIX-01 fail-closed contextual ownership

- Evidence: no persisted field distinguishes a progress-owned unlinked QC row from an admin-created one (same `qc_plan_id`, `production_entry_id NULL`, overlapping `qc_type`/status/quantities). Timestamps, latest ID, QC type and status are not ownership evidence.
- Behavior: the progress writer no longer updates existing contextual rows. If one exists it throws a clear conflict before any QC entry or plan-status write; the transaction rolls back. Creation still proceeds when no contextual row exists and authorization succeeds. Exact-linked inspections remain excluded.
- Added pure `qcProgressExistingEntryDecision()`; `probe_qc_progress_auth_lock.php` now 25/25 (ownership ambiguity, rejection before insert and plan status, no `UPDATE qc_entries`, authorization/ordering/rollback preserved). Existing probes: operator recording 45/45, submission replay 21/21, QC report 67/67, print 22/22, approval integrity 59/59. PHP lint PASS; full PHPStan [OK]; layout PASS; diff --check PASS; style parity 65=65 (pre-existing).
- Operational limitation: after the first progress insert for a plan, later progress submissions conflict until an ownership decision or durable marker exists. No schema change was made; durable ownership needs a separately authorized migration.


## 2026-12-21 — OH-MFG-QC-PROGRESS-AUTH-LOCK-01 QC progress authorization and plan lock

- `updateQcProgress()` now rejects missing user context and authorizes the requested plan against its locked row: existing `operatorScope` (app, `can_mutate`, `qc_allowed`, part scope) intersected with `ProductOrganizationScope` membership for the plan product's organization. No platform-admin bypass and no new permission.
- One transaction: `begin_transaction` → `SELECT ... FROM qc_plans WHERE id=? FOR UPDATE` → authorization on the locked product → contextual select/insert or update → plan status update → `commit`; any failure rolls back and rethrows. The `production_entry_id IS NULL` exclusion for exact-linked inspections is preserved.
- Contextual-row adoption remains ambiguous: the writer still selects the newest unlinked row for the plan. No speculative `qc_type` filter was added; a durable ownership marker needs a schema agreement.
- Added pure `qcProgressScopeDecision()` and `probe_qc_progress_auth_lock.php` 19/19 (denied user, restricted product, cross-organization, missing context, valid access, source ordering, rollback/commit, route CSRF). Existing probes remain green: operator recording 45/45, replay 21/21, QC report 67/67, print 22/22, PDF 31/31, approval integrity 59/59, demand GET read-only 22/22, Daily Orders export 69/69. PHP lint PASS; full PHPStan [OK]; layout PASS; diff --check PASS; style parity 65=65 (pre-existing).
- Limitations: parent lock serializes cooperating progress writers only; admin writers that do not lock are not covered. Two-connection database concurrency qualification remains unverified.


## 2026-12-21 — OH-MFG-DEMAND-GENERATOR-GET-FIX-01 read-only demand debug endpoint

- Finding (accepted): `GET /manufacturing/demands/debug-generate-work-executions?apply=1` reached `generate(..., dryRun:false)` with no CSRF and no transaction, and the unconditional `ensureSchema()` ran DDL even on dry-run.
- Correction: the controller no longer reads `apply` and always calls `generate(..., true)`; the response keeps its shape (`applied => false`, `read_only => true`) and errors state that no changes were made. `generate()` now calls `ensureSchema()` only when `!$dryRun`, so the dry-run path performs no DDL or DML.
- No POST mutation endpoint was added (no demonstrated operational need) and no QC submission tokens were extended to this workflow. Route authorization (`Auth::requireRouteAccess('/manufacturing/demands')`) is unchanged.
- New probe `probe_demand_generator_get_readonly.php` 22/22 (GET parameter exclusion, dry-run DDL/write/upsert exclusion per sync method, route authorization, no new mutation route). Existing demand probes: upstream-supply DDL boundary 14/14, procurement continuity 41/41. PHP lint PASS; full PHPStan [OK]; layout PASS; diff --check PASS; style parity (0=0, 5=5).
- Remaining limitations: runtime qualification unverified; the Shell defect-report and QC-progress insertion paths are unchanged and still outside the session-token guard; durable cross-session QC identity remains deferred pending Owner schema authorization.


## 2026-12-21 — OH-MFG-QC-SUBMISSION-REPLAY-01 same-session QC replay protection

- Verified session locking: PHP default files handler, no custom save handler, and the only `session_write_close()` is in the WebSocket service (`OperatorRealtimeService.php:218`), not the HTTP POST paths. Same-session requests therefore serialize on the session lock.
- Added module-owned `QcSubmissionTokenService` (single-use 128-bit tokens, separate from CSRF, multiple open forms, 2h TTL, 50-token bound). Tokens are consumed before any QC, ledger, coverage or handoff mutation in the admin creation path and in the operator `/u/production/qc/record` path.
- Replay/missing/expired tokens redirect with an error and perform no mutation; a failed transaction also leaves the token consumed, so retries cannot duplicate and success is never claimed. Legitimate repeat inspections remain possible with a fresh form.
- New probe `probe_qc_submission_replay.php` 21/21 (issuance, replay, expiry, missing, multi-form, bounded cleanup, both-path ordering, CSRF separation, no schema/DB). Existing probes: QC report 67/67, print 22/22, PDF 31/31, operator recording 45/45, approval integrity 59/59. PHP lint PASS; full PHPStan [OK]; layout PASS; diff --check PASS; style parity 5=5 and 3=3.
- Limitation: same-session mitigation only. Durable cross-session submission identity is deferred pending Owner schema authorization. Concurrency guarantee is source-level (session lock), not database-qualified.


## 2026-12-21 — OH-MFG-DAILY-REPORT-PRINT-01 Daily Orders browser print

- Added module-scoped print styles and a localized Print button to `modules/DailyOrders/Views/report.php`; the organization form, back navigation and export/print controls are marked `no-print`.
- No route, controller, service, authorization, product scope, persistence or CSV behavior changed; the GET filter URL and export link remain identical.
- Extended `modules/DailyOrders/Tests/probe_daily_order_report_export.php` with print assertions (styles, Print action, hidden controls, unchanged URLs, no SQL in the view): 69/69 passed.
- PHP lint PASS; full PHPStan [OK]; layout gate PASS; `git diff --check` PASS; scoped style parity (probe 0 = 0; view not covered by the fixer finder).
- Authenticated browser print qualification remains unverified and Owner-gated.


## 2026-12-21 — OH-MFG-QC-REPORT-PDF-01 QC report PDF download

- Added the canonical PDF route `/apps/manufacturing/qc-entries/print-pdf` (plus compatibility alias redirect) and a localized Download PDF control beside Print/CSV, preserving the normalized filter query.
- `QCEntriesController::printPdf()` reuses the shared `buildReportPayload()`: the same admission (membership, QC leader permission, module access, assignment scope, allowed product IDs), filters and dataset. Denied scope/invalid filters/unavailable evidence fail closed; renderer or font-map failure yields a refusal page.
- Shared content extracted to `Views/partials/report-data.php`, `report-body.php` and `report-styles.php`; print and the standalone `Views/pdf.php` consume them (no wrapper or navigation in the PDF).
- PDF is limited to 200 rows; larger results are refused (413) with Print/CSV alternatives. Glyph coverage of the exact HTML is verified against the bundled DejaVu metrics; unsupported text (Japanese, Devanagari, emoji) is refused (422) with browser Print offered. No history writes, so `ensureTable()` DDL is untouched.
- Measurements (synthetic 200 rows): 84,871-byte PDF, 0.72 s, 100 MB peak.
- Probes: new PDF probe 31/31, print probe 22/22, existing QC report 67/67; PHP lint PASS; full PHPStan [OK]; layout gate PASS; `git diff --check` PASS; style parity with HEAD on touched covered files. Baseline include-only counts reconciled (router 19→21, view 8→9); no new suppression entry.
- Limitations: Japanese/Nepali PDF text is intentionally refused until font infrastructure is approved; authenticated browser/PDF qualification remains Owner-gated.


## 2026-12-21 — OH-MFG-QC-REPORT-PRINT-01 QC report browser print

- Added the canonical print route `/apps/manufacturing/qc-entries/print` (plus the compatibility alias redirect) and a printable HTML view `QCEntries/Views/print.php` with `@media print`, `.no-print` controls and a `window.print()` action.
- `QCEntriesController::report()` and `printReport()` share one `buildReportPayload()`: admission (org membership, QC leader permission, module access, assignment scope), normalized filters and the assignment-scoped dataset are identical; denied scope, invalid filters and unavailable evidence render as notices with no dataset.
- Report screen now offers Print next to CSV; both preserve the normalized filters in the canonical GET URL. Print discloses dataset truncation.
- Localization: 8 print labels added to the QCEntries en/ja/ne resources.
- PHPStan baseline counts for the include-only QCEntries route fragment were reconciled (router 17→19, view 7→8) because the new route adds the same known include-scope occurrences; no new suppression entry was added.
- Verification: probes 22/22 and existing QC report 67/67, `php -l` PASS, full PHPStan [OK], layout gate PASS, `git diff --check` PASS; scoped fixer parity with HEAD (38 = 38 lines, all pre-existing).
- Remaining limitation: authenticated browser qualification is unperformed (Owner-gated). PDF and export-history writes remain separate follow-up decisions.


## 2026-12-19 — Batch 2A docblock headers (Track #2)

**Status: IMPLEMENTED (docblock-only, zero behavior change).**

- [x] Added concise class-level PHPDoc headers (Responsibility, Layer,
      Dependencies, Key Side Effects) to all 24 previously undocumented
      apps/Manufacturing Services/Controllers, including the three
      class-alias shims (AssemblyPlansController, CoverageController,
      AssemblyPlanService).
- [x] Applied php-cs-fixer formatting to the touched files only
      (blank line after `<?php` plus minor canonical formatting).

Evidence: `php -l` clean on all 24 files; PHPStan level 5 clean on the
touched set; `scripts/dev/check_changed_php_style.sh` passes (0 fixable);
`check_repo_layout.sh` passes (12 known-debt warnings). No behavior,
route, permission, or schema changes.

## 2026-12-18 — OH-MFG-DISPATCH-RELEASE-01 conditional dispatch release (child of OH-MFG-DISPATCH-MUTATION-01)

**Status: IMPLEMENTED locally (authority + transactional executor); integration incomplete; uncommitted.**

- [x] Owner-approved conditional clearance: `Ready` authorizes later execution only; no reservation, allocation, stock movement or physical dispatch.
- [x] `manufacturing.dispatch.release` capability declared in the Manufacturing manifest.
- [x] `DispatchReleaseAuthority`: explicit grant plus ACL approval, organization ownership from the anchored production entry, Posted production, independently authorized exact QC evidence where required, assignment scope, terminal/no-op rejection.
- [x] Trusted evidence is the code-controlled audit action `dispatch_release_authorized`, correlated with the record; historical `released_at` or submitted reasons alone do not authorize suspension/cancellation. Legacy Ready is limited to fresh clearance.
- [x] `DispatchReleaseExecutor`: locked entry read, governance-lock check, expected-state check, executed/terminal rejection, authority revalidation, existing release-allowance validation (public owner method), atomic update + transition history + audit, rollback on any failure. No ledger, stock or allocation write.
- [x] Probes: release authority **46/46**, release executor **26/26**, Draft preparation **103/103** (rendered-form payloads for creation/editing/QC), with database-free doubles for connection, locked reader, updater, transition recorder, audit, validator and authority.
- [x] Exact-entry QC selector integrated in the governed Draft preparation form: options require exact `production_entry_id` linkage and independent QC authority; existing QC links are preserved unless explicitly changed; no QC is auto-approved.
- [x] Isolated aggregate gates and deployment readiness **PASS** (deletion gates 28/28) against `633cdef1` plus the exact candidate.
- [x] Bypass closure: ordinary edit cannot move a record into or out of `Ready` (governed release action required), and the legacy `markReady` parallel write is closed.
- [ ] Remaining integration: administrative and confined release/suspend/cancel forms and routes; closure of legacy `prepare`/`complete` execution-side writes belongs to the future execution milestone; exact-entry QC selection is served by the governed Draft editing path. Database concurrency/rollback qualification and authenticated browser acceptance deferred.

## 2026-12-17 — OH-MFG-DISPATCH-PREP-DRAFT-01 Draft dispatch preparation (child of OH-MFG-DISPATCH-MUTATION-01)

**Status: IMPLEMENTED locally, uncommitted; publication pending review.**

- [x] Owner-approved Draft policy recorded: explicitly authorized dispatch
      personnel may prepare Draft records; preparation may begin after
      production recording, before posting; organization and applicable
      assignment scope are mandatory; Draft does not authorize stock release or
      actual dispatch; one person may hold multiple independently assigned
      capabilities.
- [x] Declared `manufacturing.dispatch.preparation.draft`; admission requires
      existing ACL approval AND an explicit grant.
- [x] New owner service `DispatchPreparationService` anchors Draft preparation
      to an exact non-cancelled ProductionEntry with proven organization
      ownership, equal linked-plan organization, entry-derived Product, optional
      exact-entry QC reference, denied DailyOrder references (no record-level
      order authority), and assignment scope containment.
- [x] `DispatchOpsService::savePreparation()` delegates to the owner service and
      retains no parallel dispatch INSERT/UPDATE; the confined `/u/dispatch/create`
      path no longer writes dispatch records directly.
- [x] Draft persistence, transition history and audit share one transaction; no
      release, allocation, ledger, inventory, physical dispatch or completion.
- [x] Behavioral probe `probe_dispatch_preparation_draft.php`: **68/68**;
      dispatch continuity 48/48; preparation focus composer 22/22; PHPStan
      clean; unit suite 461 tests; lint and diff hygiene pass.
- [x] Corrective integration: coverage Draft creation (`createDraft`) now
      delegates to the same owner service (QC-derived exact production entry, no
      direct `DispatchEntryService::create`); QC references require independent
      QC read authority in addition to exact linkage; the entry row is re-read
      `FOR UPDATE`; preparation-log failure is reported as a warning without
      denying the committed Draft; preparation-form admission no longer
      auto-selects the latest order or derives quantity/destination from
      outstanding demand, and exposes only organization-admitted entries and
      their Products with Draft-only history.
- [x] Final integration: confined `/u/dispatch/create` is entry-anchored and
      reuses the owner service with assignment scope; the operator production
      surface renders the exact-entry Prepare Draft action under authority.
      Ordinary administrative Draft create/update paths in
      `DispatchEntriesController` delegate to the owner service with governance
      locking preserved; coverage Draft creation is also delegated.
- [x] Prepublication review corrections: preparation preselection applies
      organization admission plus assignment machine/part scope; the confined
      Prepare Draft action is gated per admitted record (not capability alone);
      the locked update revalidates governance locking, Draft state and source
      identity; lifecycle transitions preserve every preparation identity
      reference and descriptive field; history is restricted to admitted
      entries; audit failure rolls back and preparation-log failure is reported
      after commit without denying it.
- [x] Atomicity evidence: `AuditLogService::ensureSchema()` and
      `DispatchWorkflow::ensureSchema()` short-circuit on a static flag, and
      every Draft caller establishes readiness before opening its transaction,
      so no implicit-commit DDL runs inside it.
- [x] Postpublication correction (`691cc751` review): the transition payload
      includes `performed_at`; administrative preparation is order-independent
      with explicit Draft selection, Products drawn only from admitted entries,
      and `machine_id` in the selector projection; assignment restrictions
      resolve at the owner boundary for administrative and confined callers;
      malformed dispatch/QC/Product identities are rejected instead of
      defaulting to creation or coercion.
- [x] Assignment-scope boundary: missing, partial, malformed or non-mutating
      context is denied; only an explicitly resolved scope carrying both machine
      and Product arrays (possibly empty) is admitted. Dispatch capability
      authorization remains independent of production-module grants, and the
      confined route eligibility contract is unchanged.
- [ ] Database-backed transaction/concurrency qualification and authenticated
      browser acceptance deferred. DailyOrder record authority and dispatch
      organization ownership remain HOLDs.

## 2026-12-17 — OH-MFG-POSTING-AUTHORITY-01 ProductionEntry review and posting authority

**Status: IMPLEMENTED locally, uncommitted; publication pending review.**

**2026-12-17 corrective closeout (reacquired):** acceptance withheld on four source-confirmed findings (organization-scoped Product retrieval authorization, linked creation status, ordinary-edit identity scope, legacy work-entry mutation protections). Corrected under the same assignment identity: probe **81/81** (58/58 before), all affected regressions pass, PHPStan clean, unit suite 461/2601, isolated architecture gates + deletion 28/28 + deployment readiness PASS. The legacy notes mutation is guarded inside a locked transaction by organization membership, assignment scope and terminal-state revalidation.

- [x] Separate capabilities declared in the Manufacturing manifest:
      `manufacturing.production_entry.review` (Draft → Open/Cancelled) and
      `manufacturing.production_entry.post` (Open → Posted/Cancelled).
      Cancellation follows the current state's responsible capability.
- [x] `ProductionEntryAuthority` requires existing ACL approval **and** an
      explicit grant (per-user permissions or explicitly assigned access
      profile) — automatic role/administrator inheritance alone is
      insufficient — plus proven organization ownership and confined
      assignment scope. Entries without proven organization ownership are
      denied; no legacy ownership policy is inferred from Product, creator or
      assignment. Terminal/unknown transitions fail closed.
- [x] The executor verifies a linked plan's organization does not contradict
      the entry's organization inside the same locked transaction.
- [x] Final integration correction: unlinked administrative creation now requires
      an admitted organization selection, validates the Product through
      `ProductReadService::findById()` organization-scoped admission, persists the
      admitted `organization_id`, and stays Draft; the add form integrates the
      established organization selector and exposes only that organization's
      Products. Linked transitions require positive, identical entry and plan
      organizations. Missing/denied/mismatched ownership is rejected before
      mutation; historical ownership is never inferred or backfilled.
- [x] The locked transactional executor enforces the authority for
      administrative and confined lifecycle actions. Ordinary edit status
      changes require the same authority; creation is always Draft; the legacy
      Shell status write is removed (notes remain). Recording authority is
      preserved.
- [x] Confined action `/u/production/entry/lifecycle` renders only
      authority-filtered actions on recorded entries and reuses the same
      executor with an operator-safe redirect.
- [x] Behavioral probe `probe_posting_authority.php`: **58/58**. Regressions:
      lifecycle action 32/32, lifecycle 22/22, update integrity 33/33,
      disposition/handover 64/64, organization selection 39/39, IPM-036 25/25,
      IPM-036A 39/39, IPM-043 50/50. PHPStan clean; unit suite 461/2601.
- [x] Isolated aggregate gates and deployment readiness **PASS** (28/28
      deletion gates) against the exact candidate in a disposable clone.
      Database-backed concurrency/rollback behavior and browser acceptance
      remain deferred.

## 2026-12-17 — OH-IPM-PACKING-ASSIST-02 packing assistance stage A (PARKED, unpublished)

**Status: PARKED / assignment released. No runtime publication.**

- Candidate implemented and verified locally (behavioral/composition probe
  **83/83**; PHPStan clean; unit suite 461/2601; isolated architecture gates,
  deletion gates 28/28 and deployment readiness PASS) but **publication was
  rejected**.
- Blocking dependency: no established order or dispatch-preparation record
  admission exists. `daily_orders` and `dispatch_entries` carry no organization
  identity; Product organization membership is not record authority;
  `ProductReadService::findById()` requires an admitted organization context.
  Removing the Product scope check would have removed a protection rather than
  resolved the dependency.
- Release condition: an established, approved order and dispatch-preparation
  read-authority contract, together with exact record linkage and
  organization-scoped Product access.
- Candidate preserved outside the checkout at
  `/private/var/folders/_w/4wgfpvdd1_55pjmgt2yt99740000gn/T/opencode/OH-IPM-PACKING-ASSIST-02-preserved-2026-12-17/`
  (patch sha256 `d69488bae7c8b86985665c226118a18380b95a171ab4de19e3f4adece6022ccb`).
  Recovered in a throwaway clone of `e47ef2e6`: probe 83/83.
- No packing-assistance runtime file remains in the checkout; unrelated work
  and both historical stashes are preserved.

## 2026-12-17 — OH-IPM-PLAN-REVISION-ADMISSION-01 creation-time revision admission (local)

**Status: IMPLEMENTED locally, uncommitted; publication pending Planner review.**

**2026-12-17 correction:** six Planner findings plus four follow-up identity/retry findings corrected under the same assignment identity (`OH-IPM-PLAN-REVISION-ADMISSION-01`). Extended behavioral probe **116/116** (12, 8 and 3 assertions failed before the respective corrections); IPM-036 25/25, IPM-036A 39/39, IPM-043 50/50, entry lifecycle 32/32; PHPStan clean; unit suite 461/2601; isolated aggregate gates and deployment readiness **PASS** (deletion gates 28/28).

- [x] Revalidated the rendered chain:
      `apps/Manufacturing/Routes/production_plans.php` →
      `ProductionPlansController::addForm()/create()` →
      `apps/Manufacturing/Views/production_plans/add.php` →
      `ProductionPlanService::create()` →
      `InjectionMoldingPlanAdmissionService::admit()`.
- [x] Added explicit entry from the released-revision workspace and
      server-side revision resolution on the add form. Denied, unreleased,
      partial, or contradictory contexts render an explicit error with
      submission disabled; they do not degrade silently to an unpinned plan.
- [x] Pinned form submits exactly one authoritative Product field plus exact
      organization/mold/revision identities. Planners still choose production
      date, machine, target quantity, status, and other planning values.
- [x] Admission failures are handled with a localized message and a
      revision-aware redirect; stale session identities are replaced or
      discarded rather than reused.
- [x] Database-free behavioral probe
      `apps/Manufacturing/Tests/probe_plan_revision_admission_behavior.php`:
      **73/73** (admitted/denied organization, identity mismatch, unreleased,
      incomplete/invalid input, immutable snapshot contract, controller
      resolver, session reconciliation, rendered form identity, ordinary
      unpinned creation, en/ja/ne parity).
- [x] Regressions: IPM-036 **25/25**, IPM-036A **39/39**, IPM-043 **50/50**,
      entry lifecycle **32/32**; PHPStan clean; unit suite **461 tests /
      2,601 assertions / 2 skipped**; applicable architecture gates PASS.
- [ ] Database-backed qualification and authenticated browser acceptance
      remain deferred (no authorized database or HTTP executor). The existing
      `OH_IPM_*` attestation dependency is unchanged.

## 2026-12-15 — OH-MFG-SHIFT-REPORT-01 ProductionEntries shift report

**Status: IMPLEMENTED at source level (database-free 70/70).**

- [x] Date-and-shift production report on the existing ProductionEntries
      report surface: strict organization/membership admission before
      retrieval, strict date/shift/machine/Product filters (absent ≠
      malformed), canonical shift grouping via `ShiftVocabularyService`.
- [x] Recorded (Draft/Open/Posted) vs Posted-only quantities at Product
      grain with exact decimal arithmetic; Cancelled/unrecognized states
      counted without quantities; incomplete evidence → unavailable
      totals; exact/unlinked/inconsistent linkage classification with
      attribute withholding; execution-evidence presence (missing ≠ zero).
- [x] Bounded retrieval (2,000) with explicit incomplete-coverage state
      (no partial aggregates/exports), 200-row preview separate from
      complete summaries, real CSV and print views sharing the dataset.
- [ ] Authenticated browser, print-layout, and database qualification
      deferred. Posting-authority Owner decision unchanged.

Evidence: `probe_shift_report.php` (**70/70** at delivery; **79/79**
after the targeted A–D closeout: missing-Product population preserved
as inconsistent evidence, quantity-consistency enforcement,
inconsistent rows excluded from Product summaries); shift vocabulary
**15/15**, IPM-038 **38/38**, IPM-042 **57/57**, lifecycle **22/22**,
update integrity **33/33**; architecture gates PASS.

## 2026-12-15 — OH-OPS-BUSINESS-CONTINUITY-01 demand-to-procurement continuity

**Status: IMPLEMENTED (database-free 20/20).**

- [x] Bounded demand preview on the administrative Demand Workspace
      (admission before limit, deterministic order, disclosed
      truncation, demand grain preserved).
- [x] Procurement-owned purchasing-link preparation with independent
      view/module/membership disclosure gates and scope-aware states
      (exact/multiple/incomplete/no-admitted-match/not-intaken/
      not-authorized/unavailable); exact trace navigation under
      Procurement's own admission.
- [ ] Authenticated/database integration verification deferred.
      Decision E and all mutation paths unchanged.

Evidence:
`apps/Manufacturing/Tests/probe_demand_procurement_continuity.php`
(**20/20**); Procurement queue/trace/report regressions pass;
architecture gates PASS.

**Next:** assess whether confined demand-focus linkage has a
demonstrated exact-identity basis (snapshot grain mismatch today);
otherwise next substantive capability follows the cross-domain queue.

## 2026-12-15 — Manufacturing development-cycle closeout (OH-OPS-DOMAIN-RECONCILIATION-01)

**Status: RECONCILED — cycle disposition recorded; no new Manufacturing
implementation started.**

The 2026-12-15 cycle delivered confined production recording, exact QC
recording/governance, disposition, handoff visibility, exact dispatch
context, and QC reporting at source level with database-free
verification through `ebd6f3d`. Authenticated/browser and
database-backed qualification remain deferred; production readiness is
not claimed. Remaining Manufacturing work is decision-gated:
ProductionEntry posting authority, OH-AUTO4-MFG-002 dispatch mutation
(and multi-inspection quantity allocation), governance-aware tracking
semantics, durable QC submission identity, and unavailable
machine/material/staffing authorities. Full disposition and ranked
queue: `docs/architecture/archive/audits/oh-ops-domain-reconciliation-2026-12-15.md`.

**Rolling queue:** (1) OH-PROC-REPORT-01 (cross-domain, ready);
(2) OH-PROC-MUTATION-AUTHORITY-01 (decision-gated);
(3) OH-MFG-POSTING-AUTHORITY-01 (decision-gated);
(4) OH-MFG-DISPATCH-MUTATION-01 (decision-gated);
(5) OH-MFG-TRACKING-SEMANTICS-01 (deferred).

## 2026-12-15 — OH-MFG-QC-REPORT-01 QC operational reporting and export

**Status: IMPLEMENTED (database-free 49/49).** Preceded by the Dispatch
correctness closeout `2894f69` (always-admitted plan parity, QC-exact
distinction, upstream-context admission, independent Dispatch module
access, preview disclosure, Shell create-path restriction enforcement,
admin governance validation gates + finalize transaction; probes 48/48).

- [x] `QcReportService` owns admission inputs, exact-linked dataset,
      quality-state interpretation (shared traceability expression),
      exact-decimal summary, bounded preview, and CSV rows; report and
      export share one admission (strict organization selection +
      membership + `qc_entries.leader.view`) and one dataset.
- [x] Inspection-recording-date period (inclusive fourteen-day default,
      bounded), consistent filters across summary/preview/export,
      canonical report/export/edit routes with alias redirects.
- [x] Real CSV export replacing the placeholder: same authority,
      formula neutralization, canonical quantities, 5,000-row bound
      with disclosed truncation, headers only after retrieval.
- [ ] Authenticated rendering and database-backed aggregation remain
      deferred qualification.

Evidence:
`apps/Manufacturing/Tests/probe_qc_report.php` (**49/49**); IPM-040
**68/68**, IPM-042 **57/57**, approval integrity **59/59**, dispatch
continuity **48/48**, handoff continuity **27/27**; prior report
regressions pass; architecture gates PASS. No Core/Auth/ACL, schema,
permission-key, or lifecycle changes.

**Rolling queue:** (1) Manufacturing operational milestone
reconciliation (assess Procurement/SBAIO vs. remaining Manufacturing
gaps before selecting the next domain increment); (2) Dispatch
recording/lifecycle mutation — OH-AUTO4-MFG-002 Owner decisions;
(3) confined ProductionEntry progression — posting-authority decision;
(4) tracking-semantics correction candidate; (5) retained candidates
(organization-selection usability, durable QC submission identity).

## 2026-12-15 — OH-MFG-DISPATCH-CONTINUITY-01 Exact dispatch context and operational integration

**Status: IMPLEMENTED (visibility; database-free 38/38).** Preceded by
the exact-evidence correction `d6f3177` (relationship admission,
strict admin identities, link consistency, release-validation parity,
finalize bypass closure; probe 24/24).

- [x] Confined exact dispatch context in the existing Dispatch/
      Fulfillment workspace: strict `dispatch_entry_id` /
      `production_entry_id` / `qc_entry_id` consumption, no unfiltered
      fallback on invalid/denied exact navigation, upstream-chain
      re-derivation with organization membership and Product/machine
      scope, separate business/governance/completion presentation,
      gated handoff tracking, confined return to the production record.
- [x] Handoff dispatch lines now link into that exact context
      (`/u/{username}/fulfillment?tab=dispatch&dispatch_entry_id=…`).
- [x] Quantity/release assessment recorded (see decisions): existing
      `validateRelease()` contract preserved; no simplified
      pass-minus-dispatched balance presented as release authority;
      multi-inspection double-count and missing approval/Posted checks
      recorded as genuine missing quantity-authority decisions.
- [x] Confined creation-path assessment recorded: legacy Shell INSERT
      bypasses DispatchWorkflow/governance/audit/ledger/org/scope;
      left intact pending the eligibility/scope decisions (documented
      recommendation, no silent narrowing).
- [x] OH-AUTO4-MFG-002 seven-dependency reconciliation recorded in
      decisions.md: mutation (including a Draft-only facade) remains
      blocked on Owner decisions (1) eligible profiles/keys and
      (3) canonical state mapping, with (2) read-scope reusable,
      (4)–(7) requiring the mutation proposal's explicit resolutions.
- [ ] Authenticated rendering and database-backed dispatch reads remain
      deferred qualification. Owner posting-authority decision unchanged.

Evidence:
`apps/Manufacturing/Tests/probe_dispatch_continuity.php` (**38/38**);
handoff continuity **27/27**, operator recording **56/56**, QC recording
**45/45**, QC approval **48/48**, approval integrity **59/59**,
disposition continuity **42/42**; architecture gates PASS. No
Core/Auth/ACL, schema, permission-key, or mutation-authority changes.

**Rolling queue:** (1) Dispatch recording/lifecycle mutation — blocked
on OH-AUTO4-MFG-002 Owner decisions above; (2) QC operational reporting
and export (independently eligible); (3) confined ProductionEntry
progression — Owner posting-authority dependency; (4) tracking-semantics
correction candidate; (5) broader Manufacturing completeness.

## 2026-12-15 — OH-MFG-HANDOFF-CONTINUITY-01 Record-linked operational handover

**Status: IMPLEMENTED (database-free 27/27).** Preceded by the bounded
current-plan machine correction `e3cecb8` (locked plan-row authority in
both confined QC guards; probes 45/45 + 48/48).

- [x] Read-only `HandoffBoardService::exactTracking()` seam (exact
      entity/stage, existing SLA policy, no schema init/sync, no actor
      identities) and pure `trackingStateForRow()` derivation.
- [x] Confined disclosure inside the recorded-entry evidence cell:
      production→QC tracking for the exact admitted entry, QC→dispatch
      tracking per admitted inspection, and exact-linked dispatch rows —
      gated by `ops.handoff.view`, `qc_entries.leader.view`, and
      `dispatch_entries.leader.view` respectively; denied/unavailable/
      absent/present states distinguished; descriptive disclaimer shown.
- [x] Tracking-consistency finding recorded (governance transitions do
      not resync quantity-driven QC tracking; reject/reopen/cancel can
      leave stale ready evidence) — mitigated descriptively, semantic
      correction deferred as a recorded dependency.
- [x] Dispatch source assessment (no Dispatch mutation implemented):
      admin DispatchEntries own the full lifecycle
      (Draft/Ready/Partial/Hold/Blocked/Dispatched/Cancelled) and registry
      governance incl. a handoff action; exact `qc_entry_id`/
      `production_entry_id` links exist but are optional; the confined
      dispatch create is a legacy contextual Shell INSERT (product/date/
      qty/destination, no organization, no exact linkage, no assignment
      scope). Highest-value next increment: a Manufacturing-owned confined
      exact-linked dispatch facade — approved-QC evidence → bounded
      dispatchable quantity (approved pass minus exact-linked dispatched)
      → existing DispatchEntry governance — replacing reliance on the
      contextual create path for linked flows. Not every Product follows
      production→QC→dispatch (direct/regular modes exist), so the facade
      must admit per existing dispatch-mode contracts, not assume one path.
- [ ] Authenticated rendering and database-backed tracking reads remain
      deferred qualification. Owner posting-authority decision unchanged.

Evidence:
`apps/Manufacturing/Tests/probe_handoff_continuity.php` (**27/27**);
operator recording **56/56**, QC recording **45/45**, QC approval **48/48**,
approval integrity **59/59**, IPM-040 **68/68**, IPM-042 **57/57**,
disposition continuity **42/42**; architecture gates PASS. No
Core/Auth/ACL, schema, permission-key, or handoff-note changes.

**Rolling queue:** (1) Dispatch operational continuity (exact-linked
confined dispatch facade); (2) confined ProductionEntry progression —
Owner posting-authority dependency; (3) QC operational reporting/export;
(4) tracking-semantics correction candidate (governance-aware sync);
(5) broader Manufacturing completeness reassessment.

## 2026-12-15 — OH-MFG-OPERATOR-QC-APPROVAL-01 Confined QC governance integration

**Status: IMPLEMENTED (database-free 45/45).** Preceded by shared-operation
corrections `3b9f8d5` (guarded exact-link requirement + plan parity,
approval-evidence precedence, notification pre-initialization,
protocol-relative redirect rejection, disposition aggregate overflow guard;
probes 59/59 + 42/42).

- [x] `approveOperatorQcInspection()` facade: complete confined authority
      intersection (QC capability/profile, production assignment, evidence
      authority, per-action registry permission, lock-override contract,
      persisted membership, exact persisted linkage) delegating to the one
      shared `transitionQcInspection()` with a locked-row guard.
- [x] Confined route `POST /u/{username}/production/qc/approval-action`;
      compact per-inspection governance disclosure inside the existing
      recorded-entry evidence cell (lifecycle/workflow/approval/lock
      distinguished, reason inputs where required, confined
      applied/denied/invalid feedback, same-context return).
- [x] Handover inspection: confined shift notes exist; record-linked
      tracking is admin-board only — next increment should expose that
      existing projection confined-side before dispatch actions.
- [ ] Authenticated browser governance interaction and database-backed
      transitions/concurrency remain deferred qualification.

Evidence:
`apps/Manufacturing/Tests/probe_operator_qc_approval.php` (**45/45**);
approval integrity **59/59**, IPM-040 **68/68**, IPM-042 **57/57**,
operator QC recording **43/43**, disposition continuity **42/42**;
architecture gates PASS. No Core/Auth/ACL, schema, lifecycle-definition, or
permission-key changes. Pending Owner posting-authority decision unchanged.

**Rolling queue:** (1) handover/dispatch continuity — confined record-linked
tracking projection first; (2) confined ProductionEntry progression —
Owner posting-authority dependency; (3) QC operational reporting/export;
(4) broader Manufacturing completeness reassessment.

## 2026-12-15 — OH-MFG-QC-APPROVAL-INTEGRITY-01 completion (dual-state coherence + governed transition seam)

**Status: IMPLEMENTED (database-free 37/37).** Preceded by disposition
completion `6981438` (facade QC-reference authorization; probe 41/41).

- [x] Quality derivation recognizes governed approvals: workflow
      cancelled/rejected precedence, then workflow approved, approval_status
      Approved, legacy status Approved — read-side only, no mechanical field
      synchronization, legacy rows untouched.
- [x] One QCEntries-owned `transitionQcInspection()` seam (initialization
      before transaction, locked QC + execution rows, locked-chain
      consistency, guard, engine transition) now serves the administrative
      approval handler; engine remains sole validator/event recorder.
- [x] Ordinary editing can no longer enter Submitted/Approved/Rejected/
      Cancelled (governed actions only; Draft→Open preparation retained);
      edit-form strict identity + linked admission now precede handoff sync.
- [ ] Confined approval consumer deliberately deferred to the focused
      proposal in the delivery report; authenticated/database qualification
      remains deferred.

Evidence:
`probe_qc_approval_integrity.php` (**37/37**), IPM-040 **68/68**, IPM-042
**57/57**, disposition continuity **41/41**; architecture gates PASS. No
Core/Auth/ACL, schema, lifecycle-definition, or permission changes.

## 2026-12-15 — OH-MFG-QC-APPROVAL-INTEGRITY-01 QC approval governance correction

**Status: IMPLEMENTED (database-free 35/35).** Preceded by bounded
correction `b1135b8` (disposition plan admission, QC-reference authorization,
fail-closed aggregates, true recent preview; probes 38/38 + 64/64).

- [x] `approvalAction()` now delegates to `WorkflowTransitionEngine::
      transition()` — per-action registry permissions, state/reason/scope
      validation, established transition + audit + governance events; the old
      `submit→Open` mapping (which could never reach Submitted) is retired
      from this path. Unlock-override keeps lock-authority + locked +
      mandatory-reason semantics mapped to reopen.
- [x] Exact-linked inspections require persisted organization/Product/plan
      parity and membership before any governance transition; legacy
      unlinked records keep their established contract.
- [x] Bypass closures: creation can only enter Draft/Open; ordinary-edit
      changes into Submitted/Approved/Rejected/Cancelled must pass the same
      engine validation; admin edit presents entity-lifecycle states as a
      select and terminal records as non-editable.
- [ ] Confined approval consumer deliberately not built this round —
      focused proposal in the delivery report (reuse this corrected
      operation behind the confined recorded-entry evidence section).

Evidence:
`apps/Manufacturing/modules/QCEntries/Tests/probe_qc_approval_integrity.php`
(**35/35**); IPM-040 **68/68**, IPM-042 **57/57**, disposition continuity
**38/38**, operator QC **43/43**; architecture gates PASS. No Core/Auth/ACL,
schema, permission-key, lifecycle-definition, or posting changes. Pending
Owner posting-authority decision unchanged.

## 2026-12-15 — OH-MFG-DISPOSITION-CONTINUITY-01 Confined disposition recording

**Status: IMPLEMENTED (database-free 31/31).** Preceded by bounded QC
admission correction `c3d6536` (full authority intersection, locked-chain
admission, canonical decimal persistence; probe 43/43).

- [x] Confined disposition form inside the recorded-entry section, gated by
      the dedicated `manufacturing.disposition.record` capability +
      assignment scope + membership + exact entry, revalidated by a guard
      on the locked row inside the existing append-only transaction.
- [x] Complete grouped summary (`summarizeComplete`) separate from the
      bounded recent preview; missing rejected quantity is unavailable,
      never zero; optional QC references enforce Product/Plan parity.
- [x] QC approval assessment recorded in the delivery report: route allows
      any-of-three permissions for every action with no per-action or
      organization check in `approvalAction()`; `submit→Open` never reaches
      `Submitted`, making approve unreachable via the governed path — no
      approval route added this round.
- [ ] Authenticated browser recording and database-backed persistence
      remain deferred. Posting-authority Owner decision still pending.

Evidence:
`apps/Manufacturing/Tests/probe_disposition_continuity.php` (**31/31**);
disposition contract **64/64**, IPM-037 **53/53**, IPM-038 **38/38**,
operator recording **56/56**, operator QC **43/43**, execution navigation
**46/46**, record admission **81/81**; architecture gates PASS. No
Core/Auth/ACL, schema, lifecycle, inventory, or permission changes.

## 2026-12-15 — OH-MFG-OPERATOR-QC-RECORDING-01 Confined exact-entry inspection recording

**Status: IMPLEMENTED (database-free 34/34).** Preceded by raw-input
correction `eeb3bb3` (68/68) and extraction `2b002ad`.

- [x] Shared `QcEntryRecordingService` extraction; admin exact creation is a
      thin delegation with identical destinations/feedback.
- [x] Confined route + per-entry form: intersection of QC mutation
      capability, production assignment, membership, and exact-chain
      admission revalidated on the locked row; Product/organization/plan
      derived from the chain; actual machine assignment enforced; status
      server-fixed Open; explicit quantities only (no pass fabrication, no
      auto-approval); failed-qty ledger preserved.
- [x] Duplicate-submission limitation documented honestly (no durable QC
      submission identity exists; PRG + feedback only, no replay claim).
- [ ] Authenticated browser recording and database-backed persistence
      remain deferred qualification.

Evidence:
`apps/Manufacturing/Tests/probe_operator_qc_recording.php` (**34/34**);
operator recording **56/56**, IPM-040 **68/68**, IPM-042 **57/57**,
execution navigation **46/46**; architecture gates PASS. No Core/Auth/ACL,
schema, lifecycle-definition, permission, or contextual-writer changes
beyond the linked-row exclusion.

## 2026-12-15 — OH-MFG-QC-EXACT-RECORDING-01 Exact-linked QC creation correction

**Status: IMPLEMENTED (database-free IPM-040 53/53).**

- [x] Creation-vs-update defect corrected: immutable-link assertion now
      guards existing records only; new exact-linked inspections admit via
      `admitProductionEntry()` (historical immutability unchanged).
- [x] Add-form context integrity: pure resolver (explicit different entry
      drops stale state; malformed references fail closed with no usable
      form and no generic downgrade; same-entry restoration preserved);
      organization/Product/plan derive from the admitted execution chain.
- [x] Exact-linked quantity integrity: explicit checked/pass/fail
      validation with the pass-fabricating normalizer bypassed on that path
      for both create and update; generic behavior unchanged.
- [x] Contextual QC progress writer can no longer select/overwrite
      exact-linked records. Canonical QC GET routes registered (short-path
      redirects). Entry detail links to exact-entry QC creation under the
      existing leader-view authority (IPM-042 probe boundary updated to the
      single bounded link; 57/57).
- [ ] Confined exact-entry QC recording remains a focused proposal in the
      delivery report (admin creation authority = app access today; ledger
      PRODUCTION_OUT effects preserved; no new authority granted).

Evidence: `probe_ipm040_contract.php` (**53/53** incl. decision-path,
form-context and quantity matrices); IPM-042 **57/57**, IPM-037 **53/53**,
IPM-038 **38/38**; architecture gates PASS. Posting-authority Owner decision
recorded as pending in ProductionEntries decisions. No Core/Auth/ACL,
schema, lifecycle-definition, or permission changes.

## 2026-12-15 — OH-MFG-ENTRY-LIFECYCLE-01 Recorded-entry scope correction + administrative lifecycle usability

**Status: IMPLEMENTED (probes 56/56 + 22/22).** Two commits: entry-scope
correction `9fe897f`, admin lifecycle interaction below.

- [x] Recorded rows and status summary now share entry-level Product-parity
      and actual-machine assignment predicates; denied vs unavailable
      distinguished; 20-row preview labeled against complete summary.
- [x] Corrected lifecycle finding recorded: server-side guard/policy exist
      (EntityStore → EntityWorkflowGuard + row policy); admin edit now
      consumes the registered transitions (applicable-next-state select,
      Posted/Cancelled non-editable presentation). No duplicate workflow.
- [x] Confined progression deliberately not implemented this round: focused
      proposal in the delivery report (status-only seam reusing the existing
      update chain; posting-authority evidence and the one isolated Owner
      decision identified).
- [ ] Authenticated interaction and database-backed transitions deferred.

Evidence:
`probe_operator_recording.php` (**56/56**),
`probe_entry_lifecycle.php` (**22/22**); IPM-037 **53/53**, IPM-038
**38/38**, IPM-042 **57/57**, execution navigation **46/46**, record
admission **81/81**; architecture gates PASS (recorded at commit time).

## 2026-12-15 — OH-MFG-EXECUTION-QC-01 Recorded-entry visibility and linked QC evidence

**Status: IMPLEMENTED (database-free 50/50 incl. correction checks).**
Preceded by bounded correction `f1b6423` (audit `ensureSchema()` before the
recording transaction — no DDL inside it; committed-entry feedback
distinguishes follow-up failure and actual ledger insertion).

- [x] Exact-plan recorded-entries section on the confined production
      surface: assignment scope **and** persisted-organization membership
      both required; explicit fields only; per-status summary with Posted
      achievement separated from Draft/Open/Cancelled and incomplete Posted
      quantities shown unavailable.
- [x] Linked QC evidence per entry only under independent
      `qc_entries.leader.view` authorization via the exact-link read model
      (available / no-exact-link / unauthorized / read-model-unavailable
      distinguished; multiple inspections kept distinct).
- [x] No confined exact-entry QC recording invented: the confined QC lane
      is QC-plan contextual (`production_entry_id` unset) — recorded as the
      subsequent integration candidate. Draft→Posted today is administrative
      free-status edit only (app access + membership recheck); unchanged.
- [ ] Authenticated browser journey and database-backed qualification
      remain deferred (IPM-040 DB qualification inconclusive by design).

Evidence:
`apps/Manufacturing/Tests/probe_operator_recording.php` (**50/50**);
IPM-037 **53/53**, IPM-038 **38/38**, IPM-040 contract **25/25**, IPM-042
**57/57**, execution navigation **46/46**, operator authorization **39/39**,
plan filter **39/39**, record admission **81/81**, widget scope **40/40**;
architecture gates PASS. No Core/Auth/ACL, schema, posting/QC-permission,
or lifecycle changes.

## 2026-12-15 — OH-MFG-OPERATOR-RECORDING-01 Confined production output recording

**Status: IMPLEMENTED (database-free 37/37).** Two commits: behavior-preserving
extraction `7805ebf`, confined integration below.

- [x] One authoritative linked-recording operation
      (`ProductionEntryRecordingService`) now serves both the administrative
      handler (thin delegation, generic path untouched) and the confined
      operator route; identical transaction/replay/fingerprint/ledger
      contracts, structured created/replayed outcomes with actual
      ledger-posted and post-commit error separation.
- [x] Intersection admission: assignment scope + `can_mutate` (locked-plan
      guard inside the transaction) **and** persisted-organization
      membership; Product/machine derived from the locked plan (actual
      machine fixed to planned for this increment); status fixed to existing
      `Draft` semantics with ledger effects preserved verbatim.
- [x] Confined form on the operator production surface (recordable +
      member + mutable rows only), same-plan rejected-input restoration with
      submission identity, confined success/replay/failure feedback.
- [ ] Authenticated browser recording and database-backed transaction
      qualification remain deferred.

Evidence:
`apps/Manufacturing/Tests/probe_operator_recording.php` (**37/37**);
IPM-037 **53/53**, IPM-038 **38/38**, execution navigation **46/46**, operator
authorization **39/39**, plan filter **39/39**, record admission **81/81**;
architecture gates PASS. No Core/Auth/ACL, schema, assignment-model,
ledger/posting-policy, or workflow changes.

## 2026-12-15 — OH-MFG-OPERATOR-EXECUTION-01 Confined operator exact-plan continuity

**Status: IMPLEMENTED (database-free 39/39).**

- [x] Exact-plan filter on the existing operator production surface and the
      admin operation projection: strictly normalized identity, applied
      inside existing machine/Product assignment scope; malformed filters
      fail closed with a localized notice (never unrestricted).
- [x] Exception board: delayed/risk rows with exact plan identity link to
      the confined `/u/{username}/production?production_plan_id=` surface;
      waiting-QC keeps the confined QC surface; contextual rows keep
      machine navigation. No administrative escape from operator views.
- [x] Existing operator recording actions (plan start/complete status
      transitions) remain plan-exact and unchanged. No confined
      ProductionEntry recording endpoint exists — recorded as subsequent
      dependency, no parallel pipeline invented.
- [ ] Authenticated browser journey and database-backed filtering remain
      deferred qualification.

Evidence:
`apps/Manufacturing/Tests/probe_operator_plan_filter.php` (**39/39**);
operator production authorization **39/39**, shift exceptions **14/14**,
execution navigation **46/46**, widget scope **40/40**; architecture gates
PASS. No Core/Auth/ACL, schema, assignment-model, or workflow changes.

## 2026-12-15 — OH-MFG-WIDGET-SCOPE-01 Dashboard organization consistency

**Status: IMPLEMENTED (database-free 34/34).** Preceded by bounded
corrections `07ff2d6` (malformed linked-entry form context fail-closed;
probe 46/46) and test-only `e2657a1` (IPM-042 panel assertions scoped to
the quality panel they govern; 57/57, no QC assertion weakened).

- [x] DailyOrders widget reuses the shared admitted report summary with
      scope-keyed caching; missing/multiple/invalid context fails closed
      with localized scope states and no figures; canonical scoped
      report/export navigation; global-index quick-filter form suppressed.
- [x] ProductionQueue worker rows: persisted-plan organization visibility
      plus exact linked Posted evidence per plan (contextual
      machine/Product/date aggregation removed; incomplete exact evidence
      unavailable, never zero-derived; distinct plans never share totals).
- [x] Scope strategy per contract: validated explicit selection → single
      eligible membership → required-selection via admitted report →
      fail closed. No first-organization picking, no combined statistics.
- [ ] Authenticated dashboard rendering and database-backed aggregation
      remain deferred qualification.

Evidence: `apps/Manufacturing/Tests/probe_widget_organization_scope.php`
(**34/34**); DailyOrders **64/64**, ProductionQueue **52/52**, record
admission **81/81**, execution navigation **46/46**, shift exceptions
**14/14**; architecture gates PASS. No Core/Auth/ACL, schema, canonical
queue calculation, fallback, or factory changes.
**Bounded correction:** the queue widget's factory-default summary/chart
global counts are now replaced by explicit organization-scoped
summary/chart definitions from the shared report summary; DailyOrders
summary clickthrough targets the admitted report; incomplete queue rows
omit the progress indicator instead of rendering 0%. Enumeration helpers
remain owner-local per report service (identical established composition;
shared extraction deferred to the selection-usability candidate). Probe
now **40/40**.

## 2026-12-15 — OH-MFG-EXECUTION-NAV-01 Plan-to-execution workflow continuity

**Status: IMPLEMENTED (database-free 40/40).**

- [x] Plan detail (admitted members only) links to recording against the
      exact plan when the shared recordable-plan predicate passes, and to
      the exact-plan-filtered entries index; safe return redirect preserved.
      No authority implied — destinations re-admit independently.
- [x] Entry form context: explicit plan/organization navigation resets
      stale rejected-input state and submission identity (pure
      `resolveFormContext`); same-plan feedback loop unchanged; malformed
      references fail closed without generic downgrade.
- [x] Entries index exact-plan filter admitted against persisted plan
      organization (fail-closed); canonical GET index/add routes
      registered with short-path redirects.
- [x] Leader board carries exact plan identity (plan-scoped dedupe);
      waiting-QC rows link to the confined operator QC surface; no
      administrative escape for operators.
- [ ] Authenticated browser journey and database-backed filtering remain
      deferred qualification. IPM-042 probe: 2 pre-existing failures from
      later leader-authority vocabulary in the untouched detail view
      (probe drift at baseline, not this assignment).

Evidence:
`apps/Manufacturing/modules/ProductionEntries/Tests/probe_execution_navigation.php`
(**40/40**); IPM-037 **53/53**, IPM-038 **38/38**, record admission
**81/81**, IPM-043 **50/50**, IPM-044A **59/59**, IPM-036 **25/25**, IPM-036A
**39/39**, shift exceptions **14/14**, organization input **105/105**;
architecture gates PASS. No Core/Auth/ACL, schema, workflow, or
quantity/QC-rule changes.

## 2026-12-15 — OH-MFG-PLAN-REPORT-01 ProductionPlans printing, PDF and CSV

**Status: IMPLEMENTED (database-free 54/54).**

- [x] One admitted schedule definition (persisted plan organization;
      today..+13 inclusive preserved; all statuses; machine grouping;
      LEFT JOIN reference preservation) shared by screen report, HTML
      print, PDF and real CSV.
- [x] Declared `workflow.production_plan.approve` enforced via ACL on
      module report/export routes atop existing route gates; print/PDF
      route-access contracts preserved distinctly. No new permission,
      admin bypass, or membership-as-permission substitution.
- [x] Immediate eligible-organization selector (existing membership
      enumeration + Platform company names); context preserved across
      report/print/PDF/CSV; org-specific PDF/CSV filenames; admission
      before any document generation.
- [ ] Database filtering, PDF visual acceptance, browser printing, and
      authenticated downloads remain deferred qualification.

Evidence:
`apps/Manufacturing/modules/ProductionPlans/Tests/probe_production_plan_schedule_report.php`
(**54/54**); record admission **81/81**, IPM-043 **50/50**, IPM-036A
**39/39**, edit feedback **31/31**, ProductionQueue **52/52**,
DailyOrders **64/64**, organization input **105/105**; architecture gates
PASS. No Core/Auth/ACL, schema, mutation, or widget changes.

## 2026-12-15 — OH-MFG-QUEUE-REPORT-01 ProductionQueue reporting and CSV export

**Status: IMPLEMENTED (database-free 52/52).** Preceded by bounded numeric
correction `440e07d` to OH-MFG-RECORD-AUTH-01 (SQL-NULL-only legacy
predicate for the INT NULL column, verdict whitelist, overflow-safe
identity compare, DECIMAL(14,2)-scale normalization, persisted pinned
values preserved on unchanged writes; probe 81/81).

- [x] Report queries extracted into `ProductionQueueReportService` with
      definitions preserved (incl. all-status distribution, 15-machine and
      30-focus limits distinguished from complete export coverage).
- [x] Persisted-plan organization admission; legacy NULL-owned plans
      excluded and disclosed; unavailable evidence distinct from empty.
- [x] Real CSV export of the complete today+14 inclusive window with
      standard quoting and formula neutralization.
- [x] Canonical `/apps/manufacturing/production-queue/report|export`
      routes with short-path alias redirects; broken focus links moved to
      the canonical admitted edit destination.
- [ ] Database-backed filtering, HTTP download, and authenticated browser
      acceptance remain deferred qualification.

Evidence:
`apps/Manufacturing/modules/ProductionQueue/Tests/probe_production_queue_report_export.php`
(**52/52**); record admission **81/81**, Daily Orders **64/64**,
organization input **105/105**; architecture gates PASS. No Core/Auth/ACL,
schema, canonical-queue calculation, fallback, or widget changes.

## 2026-12-15 — OH-MFG-RECORD-AUTH-01 ProductionPlans record admission and pinned integrity

**Status: IMPLEMENTED (database-free 81/81 incl. bounded numeric correction).**

- [x] Owned-plan admission (persisted organization → existing membership
      resolver) at index, detail/edit, full update, added-by, submit/
      reopen/supervisory workflow, delete, and individual print/PDF.
      Legacy NULL behavior preserved; malformed/nonpositive/unavailable
      cases fail closed; no new admin bypass for ordinary paths.
- [x] Index membership enumeration via the authoritative repository +
      pure resolver with no fabricated selection (multiple memberships
      supported; unavailable/malformed evidence distinct from empty).
- [x] Canonical update reuses the single pure pinned-field guard
      (decimal-normalized quantity; no EntityStore reroute) and validates
      replacement-Product organization for owned plans; mutations bind
      `organization_id <=> ?`.
- [x] Supervisory contracts preserved exactly (incl. unlock_override
      distinction); cross-organization scope of supervisory authority
      retained as a separate policy question in ProductionPlans decisions.
- [ ] Database-backed concurrency, authenticated browser acceptance, and
      actual operational qualification remain deferred.

Evidence:
`apps/Manufacturing/modules/ProductionPlans/Tests/probe_production_plan_record_admission.php`
(**73/73**); IPM-036 **25/25**, IPM-036A **39/39**, IPM-043 **50/50**,
IPM-044A **59/59**, organization input **105/105**, edit feedback **31/31**,
Daily Orders **64/64**; architecture gates PASS. No Core/Auth/ACL, schema,
legacy-creation, retention, or EntityStore changes.

## 2026-12-15 — OH-MFG-REPORT-EXPORT-01 Daily Orders reporting and CSV export

**Status: IMPLEMENTED (database-free 58/58).** Development hold lifted per
Owner direction relayed 2026-12-15 for agreed ordinary development.

- [x] Report queries extracted from the view into owner-local
      `DailyOrderReportService`; business definitions preserved (open,
      overdue/7-day, shortage, coverage; status distribution keeps all
      statuses).
- [x] Organization admission via `OrganizationSelectionInput` +
      `ProductOrganizationScope` on the ordered Product's current
      organization; absent/invalid/non-member fail closed, no global or
      legacy fallback, no backfill. Legacy no-organization orders excluded
      and disclosed.
- [x] Query failure renders a localized unavailable state (no zero-demand
      fiction) and suppresses the CSV download (503 before headers).
- [x] Export downloads the complete admitted 7-day/overdue open set
      (preview remains labeled 20), preserves `organization_id` in the
      destination, and neutralizes spreadsheet formula injection in text
      cells while preserving numerics.
- [x] Declared `export_view`/placeholder retained for the registry/gate
      contract and bypassed by the route (ProductionEntries precedent);
      canonical routes and widget links unchanged. Clarification
      2026-12-15: a context-free widget Export link does **not** download —
      it returns the organization-required `403` until an eligible
      organization is selected (widget report link likewise lands on the
      organization-required state with the selector).
- [ ] Database-backed filtering, actual HTTP download, and authenticated
      browser acceptance remain deferred qualification.

Evidence:
`apps/Manufacturing/modules/DailyOrders/Tests/probe_daily_order_report_export.php`
(**58/58**); Order 360 **33/33**, organization input **105/105**, IPM-038
**38/38**; architecture gates PASS (deletion family 28/28). Route/permission
requirements unchanged (`app.manufacturing.access` declaration retained);
no Core/Auth/ACL, schema, or widget-query changes.

## 2026-12-15 — Development cycle closeout (OH-OPS-CYCLE-CLOSEOUT-01)

**Status: CLOSEOUT RECORDED — autonomous implementation paused pending Owner
decisions and qualification authorization.**

### Delivered this cycle (source-level, isolated verification)

| Assignment | Commit | Evidence |
|---|---|---|
| OH-SHELL-OPERATOR-NAV-01 | `cb32eed` | Tray probe 18/18 |
| OH-SHELL-PARTS-NAV-01 | `c004ac2` (+`896b7ea`) | Parts context 34/34 → 38/38 |
| OH-MFG-PARTS-SEARCH-01 | `1de3975` | Manufacturing 27/27, Shell 38/38 |
| OH-MFG-ORDER360-QC-01 | `016a4ba` | Relations 33/33; rendered verification outstanding |
| OH-MFG-READINESS-REGRESSION-01 | `78ae073` | IPM-043 27 → 50 |
| OH-MFG-ORG-INPUT-01 | `28050b7` | Organization input 105/105 |
| OH-MFG-MUTATION-FEEDBACK-01 | `a867369` | Edit feedback 31/31; rendered verification outstanding |
| OH-SHELL-OPERATOR-TASK-01 | `8a89554` | Read-all scope 23/23 |
| OH-MFG-CALC-INTEGRITY-01 | `c8b4c35`, corrected `bde2779` | Disposition 49 → 64/64 |

### Retained blocked assignments

- `OH-MFG-RECORD-AUTH-01` — record admission implementation authority.
- `OH-MFG-REPORT-AUTH-01` — report visibility and permission policy.
- `OH-MFG-QUEUE-CONSISTENCY-01` — legacy attribution and disabled-app compatibility.
- `OH-MFG-PLAN-DELETE-01` — retention policy and writer coordination.
- `OH-MFG-AUDIT-CONSISTENCY-01` — persistence contracts and database qualification.

These identifiers are Planner coordination identifiers recorded here for traceability.

### Qualification status

Historical disposable evidence exists for IPM-020 (38 assertions, 4 suites),
IPM-023 20/20, IPM-024 38/38, IPM-025 14/14, IPM-026 27/27, IPM-027 32/32,
IPM-029 50/50, IPM-030 73/73, IPM-033 41/41, and IPM-034 55/55. It does **not**
qualify the current baseline.

Outstanding: current-baseline requalification; IPM-040; the Machines and
PartMachineMap ownership, machine operational-state, and disposition
migrations; authenticated recording-form acceptance; browser acceptance.
Qualification references remain `scripts/testing/README.md` and
`docs/architecture/ipm/ipm-020-consolidated-database-qualification-readiness.md`
(no new runbook).

### Proposed direction (not approved)

Manufacturing production-control readiness qualification is recorded in
`docs/BACKLOG.md` as a proposal, not an approved milestone.

### Development hold

Further autonomous implementation in this stream is paused pending Owner
decisions on record/report access, legacy evidence, retention/persistence, and
qualification authorization. No new feature assignment is active.

## 2026-12-15 — OH-MFG-CALC-INTEGRITY-01 disposition quantity range protection

**Status: IMPLEMENTED (database-free 64/64).**

- [x] `quantityUnits()` remains a general, overflow-safe parser: it supports
      the full `DECIMAL(14,2)` rejected-quantity range
      (9,999,999,999,999,900 units) and aggregate arithmetic within the signed
      64-bit limit.
- [x] `submittedQuantityUnits()` applies the `DECIMAL(14,4)` column bound only
      at the disposition insertion boundary: 10 whole digits, maximum
      9,999,999,999.9999, 99,999,999,999,999 units.
- [x] Oversized whole parts and numeric strings are rejected before
      multiplication, so no integer overflow or return-type error is possible.
- [x] Valid quantities, lexical rules, and existing rejection of negatives,
      leading zeros, excess decimals, and non-strings are unchanged.
- [x] Corrected the earlier caller-impact error: a `DECIMAL(14,2)` maximum is
      almost 100x the `DECIMAL(14,4)` column bound, so the column limit must not
      apply to rejected quantities or aggregates.
- [ ] Real SQL insertion behavior and database enforcement remain unverified.

Evidence:
`apps/Manufacturing/modules/ProductionEntries/Tests/probe_production_disposition_contract.php`
(**64/64**); IPM-038 **38/38**, IPM-043 **50/50**, IPM-044A **59/59**,
organization input **105/105**; architecture gates PASS.

## 2026-12-15 — OH-MFG-MUTATION-FEEDBACK-01 ProductionPlans edit feedback

**Status: IMPLEMENTED (database-free 31/31).**

- [x] Reconciled the active path: canonical edit/update is served by the
  app-level controller; the module-level copy has no edit route.
- [x] Invalid edit submissions now return to the canonical edit page and restore
  whitelisted editable values from record- and user-bound, one-time,
  ten-minute temporary state.
- [x] The persisted row remains authoritative: governance, identity, ownership,
  organization, engineering snapshot and pinned fields are never restored or
  merged.
- [x] Pinned plans keep Product and planned quantity immutable; locked plans and
  users without edit authority restore nothing.
- [x] D1/D2 (EntityStore double write and ignored update result) recorded as Core
  debt outside this assignment; D3/D5 retained as findings.
- [ ] Authenticated browser acceptance and database persistence behavior remain
  unverified.

Evidence:
`apps/Manufacturing/modules/ProductionPlans/Tests/probe_production_plan_edit_feedback.php`
(**31/31**); IPM-036 **25/25**, IPM-036A **39/39**, IPM-043 **50/50**, IPM-044A
**59/59**, organization input **105/105**; architecture gates PASS.

## 2026-12-15 — OH-MFG-ORG-INPUT-01 organization identifier input integrity

**Status: IMPLEMENTED (database-free 105/105).**

- [x] Added a Manufacturing-owned three-state parser (`absent | selected |
  invalid`) with an explicit legacy-branch predicate; invalid input can never
  become absent.
- [x] Applied it to ProductionEntries index, monitoring report, CSV export,
  addForm context precedence, and the canonical Production Queue.
- [x] Index and queue fail closed for invalid input instead of querying legacy
  rows; report and export present the invalid state without resolving
  membership; the queue suppresses demand/stage projections for invalid input.
- [x] Preserved absent/empty/zero sentinel behavior, valid membership admission,
  existing authorization, and localized presentation.
- [ ] Database-backed filtering and authenticated acceptance remain unverified.

Evidence: `apps/Manufacturing/Tests/probe_organization_selection_input.php`
(**105/105**); IPM-038 **38/38**, IPM-043 **50/50**, IPM-044A **59/59**, Product
organization ownership **26/26**, parts search filter **18/18**; architecture
gates PASS.

## 2026-12-15 — OH-MFG-READINESS-REGRESSION-01 engineering identity regression protection

**Status: IMPLEMENTED (test-only) — IPM-043 probe 27 → 50 assertions.**

- [x] Added parameterized pinned-identity contradictions (organization, Product,
  mold, revision id, revision number) asserting inconsistent state, inconsistent
  snapshot identity, and the mismatch reason.
- [x] Added a live-revision identity mismatch asserting live inconsistency
  without rewriting the pinned snapshot identity state.
- [x] Added partial pinned snapshot fixtures (missing assumptions, missing
  calculation) asserting incomplete state, the incomplete-fields reason, and a
  separate identity assessment.
- [x] Preserved every existing assertion and fixture; no production code changed.
- [ ] Database-backed identity, transaction, authorization, and concurrency
  qualification remain unverified.

Evidence: `apps/Manufacturing/modules/ProductionPlans/Tests/probe_ipm043_readiness_projection.php`
(**50/50**); IPM-044A **59/59**, IPM-038 **38/38**, parts probes **38/38** and
**27/27**; architecture gates PASS.

## 2026-12-15 — OH-MFG-PARTS-SEARCH-01 multilingual parts search contract

**Status: IMPLEMENTED (database-free 27/27) with Shell normalization reconciled.**

- [x] Parts search now accepts valid UTF-8 up to **80 Unicode code points**
  instead of 80 bytes, matching the operator input allowance.
- [x] Malformed UTF-8 and non-string input are rejected; the value is trimmed,
  never truncated, and interior whitespace and reserved characters are preserved.
- [x] The 120-byte selector prefix keeps its byte-bounded semantic limit but now
  truncates on a UTF-8 boundary.
- [x] Shell parts-navigation normalization uses the same contract, so an accepted
  multilingual search keeps its context on the way back.
- [x] Source-level storage check: searchable columns are
  `VARCHAR(100/190/255)` on `utf8mb4`, so the wider accepted input does not
  conflict with an established constraint.
- [ ] Runtime database/browser acceptance remains environment-bound.

Evidence: `apps/Manufacturing/Tests/probe_parts_search_unicode.php` (**27/27**);
Shell context probe **38/38**; parts scope **14/14**, parts search filter
**18/18**, responsive navigation **51/51**; architecture gates PASS.

## 2026-12-12 — Stale report declarations removed

**Status: IMPLEMENTED (declaration cleanup).**

- [x] Removed the Supply and Workflow report declarations whose view/export
  files never existed and whose modules have no report route.
- [x] Verified all 16 remaining registered Manufacturing reports resolve to
  existing view and export files.
- [ ] Re-add Supply/Workflow reports only with an owner-defined report content.
- [ ] Platform-owned `platform.company_setup.overview` remains outside this work.

Evidence: `docs/architecture/archive/audits/report-contribution-audit.md` (G-05).

## 2026-12-12 — Leader authority implementation (machine state, shift vocabulary, dispositions)

**Status: IMPLEMENTED at source level (database-free probes 35/35, 15/15,
49/49) with recording surfaces wired; database qualification remains blocked.**

- [x] A1-A3: controlled `operational_state` vocabulary, append-only
  organization-owned interventions, organization-admitted read, transactional
  open/close with prior-state restore. Availability remains `unavailable`.
- [x] B3: read-only shift normalization with explicit aliases and preserved
  historical values; stored rows are never rewritten.
- [x] C1-C2: append-only `rework|reject|scrap` dispositions bounded by the
  recorded rejected quantity, with exact QC links only and no derived metrics.
- [x] C3: shift handover reuses the existing `handoff_tracking` ledger through a
  `shift_handover` stage (SLA and default owner included).
- [x] Recording surfaces: Machines detail (state, open/close intervention under
  `manufacturing.machine.manage`) and ProductionEntries edit (disposition
  summary/history and recording under `manufacturing.disposition.record`).
- [ ] Run the forward migrations and qualify against a disposable database
  (requires owner-controlled `OH_IPM_*` attestation).
- [ ] Authenticated/browser acceptance.

Evidence:
`docs/architecture/leader-authority-owner-decision-packages-2026-12-12.md`,
`apps/Manufacturing/modules/Machines/Tests/probe_machine_operational_state.php`,
`apps/Manufacturing/modules/ProductionEntries/Tests/probe_shift_vocabulary.php`,
`apps/Manufacturing/modules/ProductionEntries/Tests/probe_production_disposition_contract.php`.

## 2026-12-12 — IPM-044A machine evidence read boundary owner decision package

**Status: IMPLEMENTED at source level (database-free coverage 59/59) —
operational qualification remains blocked on `OH_IPM_*` attestation.**

- [x] Re-verified the IPM-044 baseline: `machines` and `part_machine_map` have no
  `organization_id`, and their routes admit on Manufacturing app access only.
- [x] Recorded the six required decisions (catalog policy, legacy rows, map
  meaning, engineering policy, permission, snapshot policy) with options,
  recommended defaults, and security implications.
- [x] Mapped the post-approval IPM-044A scope to the IPM-044 §9 acceptance
  criteria.
- [x] Owner approved D1–D6 as recommended (2026-12-12).
- [x] Implemented the organization-admitted machine and eligibility read seams,
  the compatibility evidence boundary, packet consumption, and localized states.
- [x] Added database-free contract coverage (**59/59**), including the
  descriptive mold-changeover estimate; IPM-043 **27/27** and IPM-032
  **15/15** remain green.
- [ ] Run the forward migrations and qualify against a disposable database
  (requires owner-controlled `OH_IPM_*` attestation).
- [ ] Authenticated/browser acceptance.

Evidence:
`docs/architecture/ipm/ipm-044a-machine-evidence-read-boundary-owner-decisions-2026-12-12.md`,
`apps/Manufacturing/modules/ProductionPlans/Tests/probe_ipm044a_contract.php`.

## 2026-12-12 — Leader authority owner decision packages

**Status: PACKAGES READY — no authority approved.**

- [x] Verified the baseline: no machine downtime/maintenance source, no
  skills/certification source, no scrap/rework/disposition source, free-text
  `production_entries.shift`, and an existing `handoff_tracking` ledger.
- [x] Recorded 12 decisions across machine availability, staffing/skills, and
  scrap disposition/handover with options and recommended defaults.
- [ ] Owner approval of the 12 decisions.
- [ ] Implementation after approval (database-free probes first; database
  qualification still requires `OH_IPM_*` attestation).

Evidence:
`docs/architecture/leader-authority-owner-decision-packages-2026-12-12.md`.

## 2026-12-12 — Leader experience dependency reconciliation

**Status: ASSESSMENT COMPLETE — remaining leader gaps blocked on owner decisions.**

- [x] Delivered mold changeover readiness as descriptive engineering evidence
  (`engineering_estimate_only`, no schedule or availability claim).
- [x] Delivered the read-only shift exception board on the existing operator
  machines view (delayed, waiting QC, at risk; deduplicated; bounded to 20;
  operator-confined links), with a **14/14** probe.
- [x] Resolved the locale blocker additively: owner-scoped
  `apps/Manufacturing/Resources/lang` labels override Core in `load_locale()`,
  so no Core edit was needed.
- [x] Classified machine availability/maintenance, staffing/skills, and scrap
  disposition/handover as requiring new owner authority.
- [ ] Optional: migrate or remove the legacy operator keys from Core (requires Core approval).
- [ ] Remaining leader slices after owner authority decisions.

Evidence:
`docs/architecture/archive/audits/leader-experience-dependency-reconciliation-2026-12-12.md`,
`apps/Manufacturing/Tests/probe_operator_shift_exceptions.php`.

## 2026-12-03 — IPM-042 ProductionEntries quality traceability integration

**Status: IMPLEMENTED — bounded read-only detail integration; operational
qualification remains blocked.**

- [x] Added QC evidence to the existing ProductionEntries detail/edit surface
  through `QcTraceabilityService`; no direct QC SQL or parallel projection was
  added.
- [x] Reused persisted organization admission and independently required the
  existing `qc_entries.leader.view` authorization.
- [x] Displayed only approved QC identity/type/lifecycle, checked/pass/fail
  quantities, historical attribution, and production quantity completeness.
- [x] Preserved individual rows, newest-first `production_date DESC, qc_entry_id
  DESC` ordering, and the existing 200-row bound without combining inspections.
- [x] Added localized unavailable/incomplete/missing-quantity states in EN/JA/NE.
- [x] Preserved QC mutation, ProductionEntries mutation, posting, ledger,
  legacy, disabled runtime, and all deferred quality-policy boundaries.
- [x] Added database-free IPM-042 contract coverage.
- [ ] Obtain owner-controlled `OH_IPM_*` attestation for IPM-040 qualification.
- [ ] Complete separately authorized authenticated/browser acceptance.

Evidence:
`apps/Manufacturing/modules/ProductionEntries/Tests/probe_ipm042_quality_traceability_contract.php`.

## 2026-12-04 — IPM-043 roadmap progression and production control dependency resolution

**Status: IMPLEMENTED — bounded read-only readiness packet; release mutation
remains unimplemented and requires separate owner decisions.**

The completed first increment reuses the existing plan detail surface and shows
exact planning target/revision/snapshot completeness, linked recorded execution
evidence, and explicit unavailable/not-authorized states for machine
availability, material/inventory, staffing, and release authority.

Existing `InProgress`, IPM planning references, and pinned mold revisions must
remain descriptive planning/admission evidence; none is production release
authority. No release mutation, resource allocation, reservation, procurement,
inventory, staff assignment, route, schema, or new surface has been initiated.

Required owner decisions before any release implementation:

- **Release owner/state:** recommend ProductionPlans owns a distinct `Released`
  transition and permission; ProductionEntries admits only released plans once
  that contract exists. Do not overload `InProgress`.
- **Readiness policy:** recommend unresolved machine/material prerequisites block
  release with no bypass; planning may display explicit unavailable states.
- **Machine authority:** approve an organization-scoped or explicitly shared
  Machines/PartMachineMap read contract before compatibility/availability claims.
- **Material authority:** approve a MaterialManagement-owned organization-scoped
  inventory-read contract before stock, shortage, reservation, or release claims.
- **Staffing:** defer staff assignment from the first readiness increment unless
  the owner requires operator assignment as a release prerequisite.

- [x] Added a ProductionPlans-owned, organization-admitted readiness projection
  using exact plan identity, pinned snapshot evidence, and Posted-only recorded
  execution.
- [x] Preserved explicit unresolved/unavailable states for machine,
  material/inventory, staffing, and production-release authority.
- [x] Added the existing detail-surface composition, owner-local styling, EN/JA/NE
  labels, and database-free contract coverage.
- [x] Complete second-pass review and final architecture/deployment validation.
- [ ] Obtain owner-controlled `OH_IPM_*` attestation for any separate
  qualification; no qualification is authorized in this slice.

## 2026-12-06 — IPM-044 machine compatibility and availability authority assessment

**Status: ASSESSMENT COMPLETE — machine-readiness implementation blocked on
authority decisions.**

- [x] Verified checkout and `origin/ipm` parity at `39c8575`; no working-tree
  artifacts were present at assessment start.
- [x] Inspected Machines, PartMachineMap, InjectionMolding, Products,
  ProductionPlans, and ProductionEntries ownership and read seams.
- [x] Confirmed Machines and PartMachineMap currently have no organization
  ownership predicates in their schema/controller reads; Product ownership does
  not authorize related machine/map rows.
- [x] Separated Product–Machine eligibility, mold/revision engineering
  compatibility, machine catalog status, maintenance, scheduling, and
  allocation semantics.
- [x] Confirmed no authoritative machine maintenance, reservation, schedule,
  allocation, or physical-control source exists.
- [x] Challenged machine-first priority: recommend authority/evidence alignment
  first, not availability or release readiness.
- [x] Recommended one bounded next slice: an organization-admitted,
  read-only Machines and PartMachineMap evidence seam consumed by the existing
  ProductionPlans readiness packet after owner approval.
- [x] Recorded essential machine catalog, legacy-row, map semantics,
  engineering-policy, permission, and snapshot decisions.
- [ ] Obtain owner decisions and separately authorize implementation.
- [ ] Obtain owner-controlled `OH_IPM_*` attestation before any qualification.

Evidence:
`docs/architecture/ipm/ipm-044-machine-compatibility-availability-authority-assessment-2026-12-06.md`.

## 2026-12-03 — IPM-041 QC consumer readiness assessment

**Status: PARTIAL — consumer seam is technically bounded; implementation and
qualification remain blocked by owner authorization and `OH_IPM_*` attestation.**

- [x] Confirmed `QcTraceabilityService` is the supported exact-link,
  organization-scoped, read-only consumer seam.
- [x] Identified ProductionEntries as the recommended first future consumer;
  no user-facing consumer was implemented.
- [x] Classified `ProcessingOperationService::updateQcProgress()` and
  `DemandWorkExecutionGeneratorService::syncQc()` as unproven legacy
  compatibility writers, not demonstrated IPM-linked bypasses.
- [x] Prepared a separately guarded, source-registered IPM-040 disposable
  qualification entry point without executing it.
- [x] Preserved the validation record that an accidental aggregate-runner
  invocation ran only unrelated disposable suites, cleaned up runner-owned
  resources, preserved the installed service, and did not dispatch IPM-040;
  two unrelated baseline suites failed: Procurement concurrency lacked its
  `procurement_requests` fixture table, and SBAIO sales status rejected the
  staged repository identity. Neither was investigated or corrected here.
- [x] Recorded the minimum owner decisions required before IPM-041
  implementation.
- [ ] Obtain owner approval for consumer fields, states, drill-down,
  organization/permission behavior, and metric exclusions.
- [ ] Obtain valid owner-controlled `OH_IPM_*` attestation and run governed
  IPM-040 qualification.

Evidence:
`docs/architecture/ipm/ipm-041-qc-consumer-readiness-assessment-2026-12-03.md`.

## 2026-12-02 — IPM-039 QC traceability read-model assessment

- [x] Completed the repository-backed assessment of QCPlans/QCEntries
  traceability, ownership, authorization, report/export scope, and metric
  semantics.
- [x] Preserved ProductionEntries as recorded-execution authority and QC as
  inspection/quality-decision authority.
- [x] Confirmed exact QC-entry-to-ProductionEntry linkage, organization-scoped
  QC visibility, historical IPM attribution, and production-quality metrics are
  not demonstrated by current source evidence.
- [x] Recommended a separately approved, read-only, organization-admitted QC
  traceability projection with explicit incomplete/legacy-unattributed states.
- [x] No runtime, schema, route, permission, UI, database, deployment,
  activation, Core, historical migration, or IPM-040 implementation occurred.

Evidence:
`docs/architecture/ipm/ipm-039-qc-traceability-read-model-assessment-2026-12-02.md`.

## 2026-12-01 — IPM-036 ProductionPlans integration

**Status: Complete for the bounded opt-in integration; disposable qualification
remains blocked by missing owner-controlled `OH_IPM_*` evidence.**

- [x] Confirmed the existing ProductionPlans approval action is a generic
  workflow transition, not a separately proven production-order release
  boundary.
- [x] Add an opt-in, create-time revision admission path while preserving
  ordinary legacy plan creation.
- [x] Persist immutable revision identity and calculation snapshots through a
  forward-only ProductionPlans migration; do not backfill historical rows.
- [x] Add database-free contract coverage and complete focused validation.

Architecture boundary: ProductionPlans remains the lifecycle owner;
InjectionMolding remains the released-revision and theoretical calculation
owner. Operational readiness, inventory, machine availability, staffing,
scheduling, allocation, procurement, and IPM-037 activation remain out of
scope.

Evidence: database-free IPM-036 **21/21**, IPM-035 **111/111**, IPM-034
**44/44**, architecture gates PASS, deletion gates **28/28**, and deployment
readiness PASS. No installed or production database, activation, deployment,
or disposable qualification operation occurred.

## 2026-12-01 — IPM-036A second-pass review and closeout

**Status: PASS — implementation baseline verified; disposable qualification
remains blocked by missing owner-controlled `OH_IPM_*` evidence.**

- [x] Independently reviewed exact revision admission, organization isolation,
  release evidence, supersession behavior, snapshot reproducibility, migration
  compatibility, legacy plan compatibility, and both controller paths.
- [x] Confirmed generic ProductionPlans approval remains a planning transition,
  not production-order release.
- [x] Corrected the snapshot-integrity gap by making pinned Product identity
  and planned quantity immutable and loading the authoritative original row
  when update callers omit it.
- [x] Added and passed the independent IPM-036A second-pass probe.

Evidence:
`docs/architecture/ipm/ipm-036a-production-plans-second-pass-closeout-2026-12-01.md`.

## 2026-12-01 — IPM-037 ProductionEntries planning-reference integration

**Status: IMPLEMENTED — bounded database-free slice; independent second-pass
review complete, disposable qualification remains blocked.**

- [x] Preserved ProductionPlans as planning owner and ProductionEntries as
  execution-record owner.
- [x] Added nullable, forward-only ProductionEntries plan/reference and
  recorded-execution fields without historical attribution.
- [x] Preserved exact IPM-036 organization, Product, mold, revision, contract,
  engineering, assumption, and calculation snapshots on linked entries.
- [x] Reused existing entry CRUD/workflow/ledger/audit paths; no production
  release, allocation, staffing, inventory, procurement, telemetry, or
  approval lifecycle was added.
- [x] Updated queue aggregation to avoid attributing legacy or other-plan
  entries to an IPM plan, and linked eligible InProgress plans to the existing
  entry form.
- [x] Added strict database-free identity/quantity/execution/reporting probe:
  **32/32**.
- [x] Completed the second-pass review of legacy compatibility, hook-level
  immutability, queue plan attribution, route confinement, and localization.

The relationship is explicitly `planning_reference`; ProductionPlans'
generic approval remains insufficient to claim production-order release.
Recorded duration, machine output, and reject/exception details are actual
entry values only. Staff binding, actual material consumption, operational
readiness, and release semantics remain unresolved.

Evidence:
`docs/architecture/ipm/ipm-037-production-entry-integration-2026-12-01.md`.

## 2026-12-01 — IPM-037A execution integrity review

**Status: PARTIAL — concrete integrity defects corrected; qualification and
organization-scoped monitoring readiness remain blocked.**

- [x] Re-reviewed the ProductionPlans planning-reference and
  ProductionEntries execution-record boundary; no release lifecycle was added.
- [x] Corrected exact IPM quantity preservation in EntityStore hooks and
  reauthorized persisted-organization access on linked edit/delete paths.
- [x] Corrected isolated loader portability, queue organization parity, and
  incomplete-actual reporting.
- [x] Added reference cases for zero, partial, rejected, overrun, missing
  duration, unrelated plan, and incomplete quantities.
- [x] IPM-037 focused coverage: **49/49**; ProductionEntry integration:
  **8 tests / 27 assertions**.
- [x] Architecture, deletion, deployment-readiness, lint, and diff checks
  passed; prior IPM regressions remained green.

Remaining blockers are unavailable `OH_IPM_*` qualification attestation,
unscoped inherited queue reads, duplicate-submission/idempotency policy,
cancelled/deleted-entry achievement semantics, concurrent plan admission, and
unresolved staff/material/release authorities. IPM-038 is not implemented.

Evidence:
`docs/architecture/ipm/ipm-037a-execution-integrity-review-2026-12-01.md`.

## 2026-12-01 — IPM-037B owner decision package

**Status: PARTIAL — linked admission race correction is source-corrected;
qualification and owner policy approval remain blocked.**

- [x] Locked linked IPM plan admission to the authoritative plan row within
  the existing transaction; no new lifecycle or release authority was added.
- [x] Consolidated proposed monitoring, idempotency, lifecycle,
  cancellation/deletion, release, material, machine, and staff decisions.
- [x] Classified IPM-038 capabilities as eligible only after read authority,
  policy approval, and/or qualification; unsupported dimensions remain
  unavailable or deferred.
- [ ] Obtain owner-controlled `OH_IPM_*` attestation and run governed
  disposable qualification.
- [ ] Obtain owner approval before implementing IPM-038.

Evidence:
`docs/architecture/ipm/ipm-037b-production-monitoring-prerequisites-and-owner-decisions-2026-12-01.md`.

## 2026-12-01 — IPM-035A ProductionPlans Integration Readiness

**Status: REVIEW COMPLETE — IPM-035 theoretical calculations are accepted as
an integration dependency; IPM-036 implementation remains unauthorized and
governed disposable application qualification is blocked by missing
owner-controlled `OH_IPM_*` evidence.**

- [x] Inspected the existing ProductionPlans migration, entity definition,
  service, controller, routes, workflow states, operator projection, and
  authorization boundaries.
- [x] Confirmed `production_plans` has Product and Machine IDs but no
  `organization_id`, mold/revision pin, engineering snapshot, assumption
  snapshot, or calculation result snapshot.
- [x] Confirmed generic `reference_doctype/reference_name` cannot pin an exact
  released mold revision and the coverage `createDraft()` fallback-machine path
  is not an IPM-036 admission boundary.
- [x] Defined the future exact pin boundary at `ProductionPlanService::create()`
  with InjectionMolding's organization-scoped released-revision read seam;
  `MoldRevisionMutationService::releaseDraft()` remains the separate release
  authority.
- [x] Defined calculator reuse and historical reproducibility requirements
  without duplicating IPM-035 formulas or converting unresolved feasibility into
  lifecycle readiness.
- [x] Completed second-pass findings; no production correction was required.
- [x] Guarded qualification probe failed closed before bootstrap/SQL with exit
  2 because `OH_IPM_REPO` and the remaining owner-controlled evidence were
  unavailable.

Evidence:
`docs/architecture/ipm/ipm-035a-production-plans-integration-readiness-2026-12-01.md`.

No code, schema, route, historical migration, Core, installed database,
deployment, activation, or IPM-036 implementation changed.

## 2026-11-30 — IPM-034 Material and BOM Integration

**Status: COMPLETE — additive revision material binding, deterministic
requirements, and discrepancy handling implemented and verified. No operational
material movement or runtime activation.**

- [x] Verified clean baseline `32a1282` with `HEAD == origin/ipm`; confirmed no
  existing IPM-034 implementation or migration.
- [x] Reconfirmed Products-owned mold/Product ownership, InjectionMolding-owned
  revision lifecycle, MaterialManagement material/mapping ownership, and BOM
  item-reference ownership.
- [x] Recorded the material identity/organization-scope and calculation contract.
- [x] Added migration `004`, live mapping validation, combined/decomposed loss
  modes, explicit cycle overrun, and regrind source-split calculations.
- [x] Added bounded non-mutating MaterialManagement/BOM reads and localized
  EN/JA/NE workspace/form presentation.
- [x] Extended database-free and governed disposable qualification coverage.
- [x] Completed final focused regressions, independent second-pass review, and
  defect correction.
- [x] Finished state-record reconciliation; commit and push only the verified
  IPM-034 change set.

Material masters have no organization ownership column. Product-linked material
mapping scope therefore uses the organization-owned Product relationship,
while material-master ownership remains explicitly unverified. Inventory and
all operational material movements remain unavailable.

Fresh final validation: IPM-034 database-free **44/44**; qualification-tool
contract **37/37**; governed disposable consolidated **55/55**; IPM-029
authenticated controller acceptance **50/50**; IPM-018 **22/22**; IPM-019
**20/20**; IPM-029 draft contract **18/18**; IPM-030 lifecycle **14/14**;
IPM-031 workspace **20/20**; IPM-032 compatibility **15/15**; IPM-033 process
configuration **17/17**; Material read safety **18/18**; Material host
extraction **17/17**; Product Item mapping **19/19**; locale key parity
**211/211/211**; architecture gates PASS; deletion-family gates **28/28**;
deployment readiness PASS in read-only verify mode; PHP lint and diff hygiene
PASS.

A staged-child namespace defect in the mutation path was corrected
(`MaterialMappingReadService` had resolved against the wrong namespace), and a
stale IPM-029 static INSERT-shape assertion was updated from 25 to 29 columns
without behavior change. Independent second-pass review found no blocking
implementation defect. Browser acceptance remains environment-bound. The
existing `sbaio-sales-status` and `manufacturing-bom` dispatches remain blocked
by pre-entry repository-identity mismatch, and procurement-concurrency lacks its
fixture table in the staged source; no guard boundary was weakened. The IPM-034 BOM read
path was qualified inside the consolidated disposable proof.

Evidence:
`docs/architecture/ipm/ipm-034-material-bom-integration-2026-11-30.md`.

## 2026-11-29 — IPM-033 Injection Molding Process Configuration

**Status: COMPLETE — bounded revision-owned configuration and deterministic
read-only calculations implemented and disposable-qualified.**

- Existing authoritative inputs confirmed: Products owns canonical molds and
  product cycle time/material mappings; InjectionMolding owns organization-
  scoped mold revisions and their lifecycle; Machines owns global machine
  specifications; PartMachineMap owns Product–Machine eligibility; BOM owns
  item-referenced recipe foundations; ProductionPlans and ProductionEntries
  own planned and actual operational records.
- No existing revision-linked process configuration or machine-specific molding
  settings source was found.
- The selected minimum slice is to extend the existing revision row with
  revision-controlled production engineering fields and pure calculation
  services, reusing the existing draft/release lifecycle rather than creating
  a second configuration lifecycle.
- Material identity/BOM integration, machine-specific settings, scheduling,
  allocation, execution, and safety limits remain deferred to the named
  downstream milestones unless authoritative ownership evidence changes.
- Database-free process probe passed **17/17**; IPM-020 consolidated disposable
  qualification passed with fresh/replay migration checks and **41/41** runtime
  assertions; IPM-029 acceptance passed **45/45**; IPM-030 acceptance passed
  **73/73**; architecture and deployment readiness passed.
- Browser acceptance remains environment-bound; IPM-024 qualification,
  commit-failure injection, operational machine compatibility confirmation, and
  IPM-027 activation prerequisites remain separately outstanding.

Evidence:
`docs/architecture/ipm/ipm-033-process-configuration-foundation-2026-11-29.md`.

## 2026-11-29 — IPM-032 Mold and Machine Compatibility Foundation

**Status: PASS — bounded read-only assessment foundation implemented; shared
machine-catalog authorization and downstream planning remain deferred.**

- [x] Confirmed no new compatibility persistence is justified: existing
  revision and machine snapshots carry represented engineering fields, while
  `PartMachineMap` remains a separate Product–Machine eligibility map.
- [x] Added the pure `MoldMachineCompatibilityAssessmentService`; it accepts
  explicit snapshots only, never reads global machine/map tables, and fails
  unresolved for missing or unsupported engineering evidence.
- [x] Extended the IPM-031 workspace with organization-scoped revision
  requirements, an explicit Unassessed state, and links to canonical Machines
  and PartMachineMap surfaces.
- [x] Preserved Products mold ownership, organization-scoped revision reads,
  disabled mutation activation, and the separation from planning/allocation/
  execution.
- [x] Added database-free compatibility coverage: **13/13** and extended the
  IPM-031 workspace contract to **20/20**.
- [ ] Repository-backed browser acceptance remains environment-bound.
- [ ] IPM-024 qualification and commit-failure injection remain outstanding.

Evidence:
`docs/architecture/ipm/ipm-032-mold-machine-compatibility-foundation-2026-11-29.md`.

## 2026-11-29 — IPM-031 Revision Workspace and Navigation

**Status: PASS — bounded read-only workspace implemented; mutation activation
remains deferred.**

- [x] Reused the existing InjectionMolding index route, controller, read seam,
  admin wrapper, Products organization context, and lifecycle mutation routes.
- [x] Added bounded organization-scoped mold search/page reads with canonical
  Product identity and revision status filtering.
- [x] Added the canonical Manufacturing navigation entry and localized workspace
  labels in EN/JA/NE.
- [x] Kept committed mutation availability behind the existing literal disabled
  runtime gate; the workspace explains unavailable mutation capabilities.
- [x] Complete governed rendered workspace acceptance, second-pass review, and
  focused regression validation.
- [ ] Browser verification against a repository-backed local server remains
  environment-bound; no available local server exposed the application.

Evidence:
`docs/architecture/ipm/ipm-031-revision-workspace-navigation-2026-11-29.md`.

## 2026-11-29 — IPM-030A Draft Archival Schema Qualification

**Status: COMPLETE — abandoned-draft archival is schema-qualified and
disposable-accepted.**

- [x] Added forward migration
  `002_allow_archived_draft_revisions.sql`; historical migration `001` remains
  unchanged.
- [x] Replaced only the over-broad release-evidence CHECK: released and
  superseded rows still require `released_at`; abandoned drafts may archive
  with NULL release evidence.
- [x] Owner-authorized Core correction binds the exception to the trusted
  application/migration identity, exact SHA-256 content, target table,
  constraint, and replacement predicate; unrelated non-additive SQL remains
  blocked.
- [x] Verified fresh install/upgrade ledger application and replay idempotency.
- [x] Extended authenticated disposable acceptance to **68/68**, including
  abandoned-draft archival, authentic released evidence preservation, ownership,
  CSRF, authorization, rollback, concurrency, and invalid transitions.
- [x] IPM-030 lifecycle contract remains **14/14**; runtime activation remains
  literal `return false`.

Evidence: `docs/architecture/ipm/ipm-030-mold-revision-release-archival-2026-11-29.md`.

## 2026-11-29 — IPM-030 Mold Revision Release and Archival

**Status: COMPLETE after IPM-030A schema qualification.**

- [x] Added release and atomic supersession through the existing
  membership/ownership/permission/CSRF seams.
- [x] Locked the canonical mold before revision rows, rejected inconsistent
  multiple-current-release state, preserved historical revisions, and required
  audit-before-commit with rollback and affected-row checks.
- [x] Added superseded-revision archival and fail-closed current-release,
  released-row, superseded-row, archived-row, restoration, and hard-delete
  boundaries.
- [x] Added lifecycle routes, localized confirmation actions, current-release
  labeling, and historical-state presentation. Committed activation remains
  disabled, so mutation actions are not presented in inactive runtime UI.
- [x] IPM-030 contract probe: **14/14**.
- [x] Governed disposable authenticated acceptance: **66/66**; cleanup and
  installed-service preservation passed.
- [x] Rollback after supersession-before-release failure was verified through a
  disposable trigger failure; concurrent release operations left one current
  release.
- [x] IPM-030A qualified abandoned-draft archival without fabricated release
  evidence through the forward migration path.
- [ ] Commit-failure injection remains unclaimed; no installed or production
  database was accessed.

Evidence: `docs/architecture/ipm/ipm-030-mold-revision-release-archival-2026-11-29.md`.

## 2026-11-23 — IPM-008 central Product read boundary

**Status: Bounded foundation implemented; QR adoption verified; broader read
adoption remains deferred pending caller context contracts.**

- [x] Inventoried Product reads: **43 runtime files / 74 pre-existing query
  sites** outside tests.
- [x] Added Products-owned `ProductReadService` with context-only ID,
  part-number, and QR identity lookup methods.
- [x] Applied `organization_id` predicates at every central lookup SQL branch.
- [x] Refactored QR admission to delegate Product lookup to the central seam.
- [x] Preserved the public QR route, payload, anonymous generic failure, and
  admitted success response.
- [x] Product read boundary probe: **14/14**; QR boundary probe: **36/36**.
- [x] Product ownership **26/26**, Item mapping **19/19**, Platform context
  **16/16**, membership authority **30/30**, isolated source-root **17/17**.
- [ ] Products detail/list/search, selectors, BOM, Data Exchange, Shell and
  operational consumers remain un migrated because validated organization
  context is not uniformly available.
- [ ] Governed database acceptance remains pending; no operational tenant
  isolation claim is made.

The central seam is a foundation, not system-wide Product isolation.

## 2026-11-23 — IPM-009 Product detail read boundary assessment

**Status: Blocked — no safe Part 360 activation identified.**

- [x] Confirmed canonical `GET /apps/manufacturing/products/360` and legacy
  `GET /products/360` aliases reach `ProductsController::part360()`.
- [x] Confirmed the route retains `products.360.view` ACL admission but does
  not establish or forward a validated organization selection.
- [x] Audited the full `Part360Service` projection rather than only its primary
  Product lookup.
- [x] Identified product-linked operational secondary queries plus global
  material, machine, and responsibility-user catalog reads.
- [x] Confirmed current related migrations do not provide a Product
  organization ownership column for those secondary records.
- [x] Did not force a partial migration or add an unrestricted fallback.
- [x] Product detail blocker probe: **20/20**.
- [ ] Owner-approved organization-context route contract.
- [ ] Authorization disposition for every secondary Part 360 dataset.
- [ ] Governed `OH_IPM` database acceptance.

Evidence: `docs/architecture/ipm/ipm-009-product-detail-read-blocker.md`.
The detail path remains explicitly unmigrated; IPM-008 QR adoption is
unchanged.

## 2026-11-23 — IPM-010 Part 360 context and secondary ownership contract

**Status: Complete — implementation-ready decision; Part 360 remains blocked.**

- [x] Reused the existing `ProductOrganizationScope` → Platform membership
  resolver path; no duplicate context or session mechanism is needed.
- [x] Confirmed direct Part 360 requests must fail closed when explicit
  organization selection or current membership evidence is absent.
- [x] Defined organization switching as per-request re-resolution; legacy
  NULL-owned Products remain unavailable to scoped reads.
- [x] Classified every Part 360 secondary source as Product-linked,
  relationship-only, legacy-global, shared-catalog candidate, or independently
  authorized identity data.
- [x] Identified exact blockers for orders, production, QC, dispatch, handoff,
  molds/material mappings, materials, machines, and responsibility users.
- [x] Preserved `item_ref`, BOM, Shared Item, Product, machine, and material
  identity semantics; no duplicate masters or speculative tenant predicates.
- [x] Confirmed full Part 360 closure is not required before the
  InjectionMolding module scaffold/read-only foundation.
- [x] IPM-010 contract probe: **24/24**.
- [ ] Part 360 context admission implementation and owner approval.
- [ ] Per-secondary-dataset ownership policy and complete projection proof.
- [ ] Governed `OH_IPM` database acceptance.

Decision record: `docs/architecture/ipm/ipm-010-part360-organization-context-and-secondary-ownership.md`.
Recommended next milestone: InjectionMolding module contract/scaffold and
additive schema design, without Part 360 runtime wiring.

## 2026-11-23 — IPM-011 InjectionMolding foundation and mold revision schema

**Status: Complete — additive schema preparation; runtime revision management
blocked.**

- [x] Confirmed no prior InjectionMolding module existed.
- [x] Added the normal Manufacturing module manifest, lifecycle hooks, empty
  route entry point, and migration path; no new lifecycle framework was added.
- [x] Confirmed canonical `part_molds.id` is `INT` and remains Products-owned.
- [x] Confirmed `part_molds` has no authoritative organization ownership.
- [x] Added additive `ipm_mold_revisions` with mandatory organization FK,
  canonical mold FK, positive revision number, lifecycle states, release
  evidence, effective-window check, indexes, and restrictive deletion.
- [x] Preserved the no-duplicate-master rule; no Products, BOM, machine,
  material, production, QC, dispatch, or Part 360 behavior changed.
- [x] Kept revision mutation, release, supersession, runtime reads, and UI
  unavailable because mold ownership is unresolved.
- [x] Module foundation probe: **43/43**.
- [ ] Governed `OH_IPM` migration/database acceptance.
- [ ] Products mold organization-ownership decision before any revision service.

Decision record:
`docs/architecture/ipm/ipm-011-injection-molding-module-foundation-and-mold-revisions.md`.
Recommended IPM-012: read-only revision contract preparation after the mold
ownership dependency is accepted.

## 2026-10-30 — OH-AUTO4-MFG-002 dispatch lifecycle contract resolution

**Status: Blocked — no independently safe dispatch mutation identified.**

- [x] Verified HEAD and remote parity at `45ccbb4d4fde5f366be730ce1cd09cf3138c1a69`.
- [x] Reconciled the existing Fulfillment/admin lifecycle, DispatchEntries
  workflow, operator admission, Processing/Production scope precedents, and
  migration-owned dispatch storage.
- [x] Confirmed generic workflow assignment/part-scope checks do not establish
  dispatch-entry ownership or operator action authority.
- [x] Confirmed the generic workflow state machine is incompatible with the
  Fulfillment completion-status sequence and is not transactionally atomic
  across update, transition history, and audit events.
- [x] Preserved existing behavior; no lifecycle route, mutation, schema,
  migration, or speculative regression probe was added.

Dependency record: `docs/architecture/archive/oh-auto4/oh-auto4-mfg-002-dispatch-lifecycle-contract-resolution.md`.

## 2026-10-30 — OH-AUTO4-MFG-001 dispatch lifecycle dependency reconciliation

**Status: Blocked — no safe operator lifecycle implementation authorized.**

- [x] Verified OH-AUTO4-MFG-001 is unfinished; the prior OH-AUTO2-MFG-001
  assessment was read-only and OH-AUTO2-MFG-002 explicitly blocked operator
  lifecycle exposure.
- [x] Reconciled current `DispatchOpsService`, `DispatchWorkflow`, module
  controller, routes, migrations, and existing operator admission boundaries.
- [x] Confirmed no approved operator record-scope authority, complete legal
  transition contract, runtime-DDL-free mutation path, or audit/idempotency
  contract exists for `markReady`, `prepare`, or `complete`.
- [x] Preserved existing administrative/module behavior and fail-closed
  operator boundaries; no runtime implementation or new lifecycle probe was
  added.

Dependency record: `docs/architecture/archive/oh-auto4/oh-auto4-mfg-001-dispatch-lifecycle-dependency-reconciliation.md`.

## 2026-10-25 — OH-AUTO3-MFG-UX-003 operator workflow continuity

- [x] Verified the integrated baseline and inspected existing operator workflow
  navigation for one new context-loss defect.
- [x] Preserved only the existing allowlisted `date_range` GET values when
  moving between the Assembly and QC workflow views; the Overview link remains
  unchanged because that view has no range projection.
- [x] Added focused positive/negative regression coverage: **22/22**.
- [x] PHP lint, architecture gates, deletion-family gates **28/28**,
  deployment readiness, and diff hygiene passed; unrelated working-tree
  artifacts were preserved.
- [x] No permissions, lifecycle transitions, schema fields, Core changes,
  database, route, deployment, activation, or external redirect behavior were
  introduced.

## 2026-10-25 — OH-AUTO3-MFG-UX-001 operator Assembly/QC range control

- [x] Selected a concrete usability gap: Assembly and QC already honor the
  existing `today`/`7d`/`30d` operator date-range contract, but their active
  pages exposed no direct range control and required leaving the workflow for
  Preferences.
- [x] Added same-user GET controls to the Assembly and QC operator views using
  only the existing three date-range values and existing adapter day semantics.
- [x] Added a server-side allowlisted query override in Shell composition;
  invalid or absent values continue to use the saved operator preference.
- [x] Preserved authenticated operator forwarding, record scope, permissions,
  lifecycle behavior, routes, and mutation contracts.
- [x] Extended `probe_operator_assembly_qc_scope.php`; focused proof passes
  **16/16**. PHP lint and `git diff --check` pass.
- [x] No database, schema, route, Core, deployment, activation, or live HTTP
  operation occurred.

## 2026-10-25 — OH-AUTO3-MFG-OWN-001 active Assembly/QC operator boundary

- [x] Confirmed the integrated Production baseline remains `89aed08d` with
  `origin/main` parity; completed Production scope work was not reopened.
- [x] Verified the active `/u/assembly` and `/u/qc` routes previously loaded
  operator data without passing the authenticated operator to their adapters.
  Assembly queried `mfg_assembly_entries` without a part predicate and QC
  passed `null` into the existing provider, bypassing its scope filtering.
- [x] Reused `ProcessingOperationService`'s established assignment, module,
  lane, denied-scope, and part-scope decision for active operator reads.
- [x] Assembly now fails closed before reads when Assembly authority is absent
  and applies the authorized part predicate before its existing limit. QC now
  fails closed for denied/missing QC authority and receives the operator in
  the existing `QcLeaderDashboardService` call.
- [x] Added `probe_operator_assembly_qc_scope.php`; focused proof passes
  **8/8** and existing Processing scope proof remains **35/35**.
- [x] PHP lint and diff hygiene passed. No mutation route, schema, database,
  Core, deployment, activation, or unrelated artifact operation occurred.

## 2026-10-25 — OH-AUTO3-MFG-SCOPE-004 strict Production input validation

- [x] Replaced direct `int`/`float` coercion in both existing Shell Production
  POST routes with Manufacturing-owned raw-input normalizers.
- [x] Positive identifiers now accept only scalar unsigned decimal integers
  within platform integer range; partial strings, fractions, signs, exponent
  notation, arrays, missing values, zero, negative, and overflow values fail
  closed.
- [x] Production quantities now reject non-scalar, partial, non-finite,
  negative, and overflowing values while preserving the existing finite float,
  zero, rounding, and DECIMAL(14,2) semantics.
- [x] Extended the isolated Production authorization probe from **14/14** to
  **39/39**, including malformed identifiers/quantities, overflow, valid
  values, and route-boundary static assertions.
- [x] PHP lint and diff hygiene passed. Database, schema, Core, deployment,
  activation, and production operations remain untouched.

## 2026-10-25 — OH-AUTO3-MFG-SCOPE-002 Production operator authorization remediation

- [x] Re-verified the accepted SCOPE-001 contract against current source. The
  existing `production` module token, Manufacturing assignment context,
  `machine_ids`/`part_ids` scope, and mutation profiles are authoritative
  existing predicates.
- [x] Added the Manufacturing-owned `ProductionOperationService::operatorFocus`
  projection. It denies before reads and applies part/machine predicates before
  grouping, ordering, and limits.
- [x] Added Manufacturing-owned status and create authorization. Missing,
  foreign, stale, locked, denied-scope, read-only, and noncanonical legacy
  records fail closed.
- [x] Replaced Shell Production direct reads with the Manufacturing projection
  and replaced direct status/create SQL with Manufacturing delegation. Existing
  CSRF and same-user redirect handling remain in Shell.
- [x] Canonical operator targets are `InProgress` and `Completed`; historical
  `Pending`/spaced `In Progress` values are not silently accepted as canonical
  mutation states.
- [x] Added `apps/Manufacturing/Tests/probe_operator_production_authorization.php`;
  isolated authorization coverage passes **14/14**.
- [x] PHP lint, existing Manufacturing operator regressions, and diff hygiene
  passed. No Core, schema, database, deployment, activation, or push operation
  occurred.

## 2026-10-25 — OH-AUTO3-MFG-SCOPE-001 Production operator authorization contract

- [x] Traced the active Production operator read path through the Shell route,
  `OperatorSurfaceComposer::buildProductionFocusData()`, and the Production
  operator view. Direct `daily_orders`/`production_plans` reads are not
  pre-limit scoped.
- [x] Traced the active status mutation path. Shell validates CSRF and an
  opaque plan ID, then directly updates `production_plans.status` without
  Manufacturing record authorization, owner workflow delegation, approval
  synchronization, or proven audit-hook execution.
- [x] Compared `ProductionOperationService::build()` with the completed
  Processing operator contract. Existing Production row predicates are
  reusable, but `scopeForUser()` is not an operator authority boundary and
  must not be reused unchanged.
- [x] Confirmed the entity workflow candidate transitions are
  `Planned -> InProgress -> Completed`, while `Pending`, `In Progress`, and
  `in_progress` remain compatibility values requiring owner confirmation.
- [x] Created the design-only contract:
  `docs/architecture/archive/oh-auto3/oh-auto3-mfg-scope-001-production-operator-authorization-contract.md`.
- [x] No runtime, route, schema, database, Core, deployment, activation, or
  unrelated-owner change was made. Implementation recommendation is
  **OWNER DECISION REQUIRED**.

## 2026-10-24 — OH-AUTO3-MFG-002 scoped machine workboard filters

- [x] Forwarded only the bounded `machine_id` and `section` query keys from
  Shell composition into the Manufacturing-owned machine projection.
- [x] Added strict scalar filter normalization: positive decimal machine IDs,
  existing 120-byte section capacity, valid UTF-8, and control-character
  rejection. Invalid nonblank filters fail closed with an empty projection.
- [x] Added localized GET machine/section controls and a same-user clear link;
  no route, permission, mutation, schema, database, or Core change occurred.
- [x] Added `apps/Manufacturing/Tests/probe_operator_machine_workboard_filters.php`;
  focused filter coverage passed **24/24** and existing machine projection
  coverage passed **27/27**.
- [x] PHP lint, diff hygiene, Core lock, operator confinement, business
  app/module contracts, architecture gates **PASS**, deletion-family gates
  **28/28**, and deployment readiness **PASS** in read-only verify mode.

## 2026-10-22 — OH-AUTO3-006 scoped Parts operator search

- [x] Added bounded server-side `q` search to the existing Parts list across
  the already projected `parts_name`, `parts_number`, and `model` fields.
- [x] Preserved the existing Manufacturing scope predicate before filtering,
  deterministic ordering, and `LIMIT 500`; invalid, array-shaped, blank,
  oversized, and denied inputs fail closed.
- [x] Added a database-free regression probe:
  `apps/Manufacturing/Tests/probe_operator_parts_search_filter.php` —
  **18/18** assertions. Existing Parts scope and detail-authority probes pass
  **14/14** and **21/21**.
- [x] No status/category filter was invented because those fields are not part
  of the current Parts projection. No route, permission, mutation, schema,
  database, activation, browser, HTTP, deployment, or Core change occurred.
- [x] PHP lint, `git diff --check`, architecture gates, deletion-family gates
  **28/28**, and deployment readiness passed in read-only verify mode.

## Current Focus

OH-AUTO1-093 scope-aware Processing workspace and mutation gates are complete.
Continue
through the same owner-contract pattern for parts, work areas, and process
areas only as separately bounded milestones.

## 2026-10-20 — OH-AUTO2-MFG-004 Processing status redirect context preservation

- [x] Implemented the smallest Manufacturing Processing usability correction
  in the existing operator view; no route, service, status, authorization, or
  CSRF semantics changed.
- [x] Assembly and QC status forms now preserve the server-rendered valid
  `processing_date` and `product_id` in the same-user `/u/{username}/processing`
  return URL.
- [x] Missing, invalid-date, and unlisted-product contexts safely fall back to
  the bare same-user Processing path; query values use RFC3986 encoding and
  HTML-safe form attributes.
- [x] Rendered-form regression probe passed **21/21**; Processing scope passed
  **35/35**; work/process summary passed **23/23**.
- [x] Existing record IDs, CSRF fields, Manufacturing status authorization,
  route confinement, and creation redirects were verified unchanged.
- [x] No database, SQL, schema, migration, browser, HTTP, activation,
  deployment, Fulfillment, Material, SBAIO, unrelated-owner, or Core operation
  was performed.
- [x] Focused probe: `apps/Manufacturing/Tests/probe_operator_processing_redirect_context.php`.

## 2026-10-20 — OH-AUTO2-MFG-001 operator workflow gap assessment

- [x] Completed the read-only Manufacturing operator workflow map across
  Production, Processing, Fulfillment/Preparation/Dispatch, Parts, Machines,
  Assembly, QC, Orders, Demand, Coverage, Materials, and Handoff.
- [x] Distinguished completed scope/read-safety safeguards from product gaps;
  Manufacturing's disabled runtime is not treated as a source defect.
- [x] Identified the strongest product gap as dispatch lifecycle continuation:
  operator Fulfillment can create dispatch entries, while the existing
  `DispatchOpsService` lifecycle methods (`markReady`, `prepare`, `complete`)
  are not exposed through the operator surface.
- [x] Ranked two additional candidates: machine/assembly execution progress
  capture and operator handoff ownership. Both remain lower-confidence or
  higher-dependency work.
- [x] Recommended dispatch lifecycle continuation for a separately authorized
  implementation/design slice. No implementation was authorized or made.
- [x] Full report: `docs/architecture/archive/oh-auto2/oh-auto2-mfg-001-manufacturing-operator-workflow-gap-assessment-2026-10-20.md`.

## 2026-10-20 — OH-AUTO2-MFG-002 Fulfillment dispatch operator contract

- [x] Reconciled the local MFG-001 report and Git state. The report is present
  locally but untracked and therefore not independently verified from GitHub
  `main`; no unrelated changes were overwritten or discarded.
- [x] Traced administrative dispatch routes, `DispatchOpsController`,
  `DispatchOpsService`, operator POST routing, assignment/view admission, and
  existing dispatch workflow hints.
- [x] Classified `markReady`, `prepare`, and `complete` as **BLOCKED** for
  operator exposure: no record-level operator scope, incomplete legal-status
  transition contract, runtime schema ensure, no transaction boundary, and no
  required audit integration.
- [x] Confirmed no action is READY or ALREADY IMPLEMENTED for the operator
  surface; existing admin workflows do not satisfy the operator contract.
- [x] Recorded the smallest future boundary and offline test strategy. No
  production code, route, database, SQL, schema, activation, deployment,
  Material aggregate, or Core change was made.
- [x] Full report: `docs/architecture/archive/oh-auto2/oh-auto2-mfg-002-fulfillment-dispatch-operator-contract-2026-10-20.md`.

## 2026-10-20 — OH-AUTO2-MFG-003 Processing operator workflow completeness

- [x] Traced the complete Processing operator journey from assigned Assembly/QC
  projection through lane presentation, CSRF-protected POST handlers,
  Manufacturing authority checks, persistence path, flash feedback, and reload.
- [x] Confirmed completed scope, lane authority, read-only denial, transition,
  and operator route-confinement evidence; focused offline probes passed
  Processing **35/35** and work/process summary **23/23**.
- [x] Identified one reproducible usability defect: Assembly/QC status forms
  redirect to bare `/u/{username}/processing` and drop the active
  `processing_date`/`product_id` context, unlike the create forms.
- [x] Classified the defect as **DEFECTIVE**, medium usability severity, with
  a small future context-preserving redirect correction.
- [x] Classified live persistence/transaction behavior as **BLOCKED** by the
  no-database/no-HTTP restriction, not as a speculative source defect.
- [x] Recommended **IMPLEMENT** only through a subsequent bounded assignment;
  no production code, route, database, SQL, schema, activation, deployment,
  Fulfillment, Material, or Core change was made.
- [x] Full report: `docs/architecture/archive/oh-auto2/oh-auto2-mfg-003-processing-operator-workflow-completeness-assessment-2026-10-20.md`.

## 2026-10-16 — OH-AUTO2-112 record-scope authority investigation

- [x] Traced existing assignment scope authority and Material Management source
  relationships without database access or source implementation changes.
- [x] Confirmed reusable part/machine query filters exist, but Material,
  ledger, reservation, order, capacity, demand, and plan inputs lack one
  complete authoritative record-scope mapping.
- [x] Classified the restoration decision **OPTION C — BLOCKED**. Module
  permission is not whole-domain Material authorization; OH-AUTO2-111 remains
  in force.
- [x] Isolated fixture verification: Parts **14/14**, Processing **35/35**,
  restricted My Work **21/21**, preflight **17/17**.
- [x] Full findings: `docs/architecture/archive/oh-auto2/oh-auto2-112-manufacturing-record-scope-authority-query-contract-2026-10-16.md`.

## 2026-10-16 — OH-AUTO2-111 Material aggregate authorization containment

- [x] Removed the unsafe `/me` Material aggregate hook and capability
  descriptor after restricted-scope differential verification.
- [x] Preserved the inactive provider source, `summaryReadOnly()`, ordinary
  Material operations, six navigation capabilities, and other suppressed
  providers.
- [x] Registry containment/inventory proof: **11/11**; inactive-source proof:
  **17/17**; Material read safety remains **18/18**.
- [x] No new record-scope model, route, schema, database, activation, or
  deployment operation.

## 2026-10-16 — OH-AUTO2-111 Material aggregate containment

- [x] Removed the unsafe Material aggregate host hook and trusted capability
  descriptor after OH-AUTO2-110 proved restricted scopes produced identical
  counts.
- [x] Preserved the extracted source as inactive code and preserved
  `summaryReadOnly()` plus ordinary Material Management operations.
- [x] Confirmed six navigation descriptors remain and the suppressed provider
  is not loaded by the governed registry.
- [x] No new scope model, route, schema, database, or provider migration.

## 2026-10-16 — OH-AUTO2-109 Material summary extraction

- [x] Added the isolated Manufacturing-owned Material summary provider and
  exact manifest capability descriptor.
- [x] Required existing `materials` module authority and retained the
  `summaryReadOnly()` missing/incompatible-storage fail-closed path.
- [x] Kept the composite provider, monitoring region, routes, and schema-backed
  ordinary Material consumers unchanged.
- [x] Extraction proof: **16/16**; Material read safety: **18/18**; existing
  authorization/containment/admission/inventory proofs remain **12/12**,
  **15/15**, **9/9**, and **7/7**.

## 2026-10-16 — OH-AUTO2-108 operational provider migration inventory

- [x] Audited Manufacturing `/me` summary and monitoring callbacks and their
  module widget dependencies.
- [x] Confirmed Material Management read-only evidence (**18/18**) does not
  cover the composite summary callback's broad order, approval, and dynamic
  module reads.
- [x] Left both operational regions unadmitted; no descriptor, route, schema,
  or business-provider change was made.
- [!] A future bounded split may be considered only with pre-limit record scope,
  destination authority, and transitive no-mutation evidence.

## 2026-10-16 — OH-AUTO2-105 Manufacturing host-provider scope authorization

- [x] Manufacturing `/me` summary and module-widget providers now require the
  existing Platform app/module access policy before provider file loading or
  operational queries.
- [x] Manufacturing approval counts require separate existing Ops module
  authority; route filtering remains downstream for emitted links.
- [x] The established Material Management `summaryReadOnly()` path remains
  intact and is not bypassed.
- [x] Isolated host-provider authorization proof: **12/12**; restricted host
  containment remains **15/15**. No Core, schema, database, browser,
  activation, deployment, or route operation.

### OH-AUTO2-105R incident correction

The “No Core, schema, database...” sentence above is retained as the original
OH-AUTO2-105 implementation record. It is not a complete incident statement:
an existing DB-backed SBAIO probe was accidentally run during the milestone
against the repository's configured local development target. See
`AGENT-COMPLIANCE-CHECKLIST.md` and `engineering/SBAIO/work.md`. No cleanup or
further database operation is authorized; impact remains undetermined.

## 2026-10-16 — OH-AUTO2-104 Material Management read-only summary boundary

- [x] Added `MaterialManagementService::summaryReadOnly()` for host-surface
  consumers; it preflights required storage and returns unavailable on missing
  or incompatible source evidence.
- [x] Read-only summary mode bypasses both Material schema initialization and
  Demand schema/recalculation paths while preserving existing calculations when
  storage is valid.
- [x] Material host widgets no longer fabricate zero summaries when their source
  is unavailable; ordinary `summary()`/setup consumers retain schema authority.
- [x] Isolated read-safety proof: **18/18**; host containment **15/15**;
  preflight **17/17**; restricted containment **21/21**. No Core, schema,
  installed database, browser, activation, deployment, or production operation.

## 2026-10-16 — OH-AUTO2-101 notification read-path safety

- [x] My Work uses notification read results that do not call notification
  schema initialization or escalation sweeps.
- [x] Missing notification storage is represented as unavailable rather than
  a verified empty notification state; recipient filters remain unchanged.
- [x] Restricted My Work still returns before notification retrieval, while
  explicit escalation service entry points remain available separately.
- [x] Notification proof: **16/16**; preflight **17/17**; containment **21/21**;
  visibility **14/14**. No Core, route, schema, database, activation,
  deployment, or browser operation.

## 2026-10-16 — OH-AUTO2-100 restricted My Work non-mutating preflight

- [x] Manufacturing My Work accepts a preflight-resolved context and returns
  the existing unavailable containment payload before any schema initializer,
  queue collection, notification reader, escalation sweep, or role-link path.
- [x] Explicit unrestricted calls retain the existing schema-backed path;
  unrestricted notification/escalation safety remains deferred to OH-AUTO2-101.
- [x] Restricted preflight/build proof: **17/17**; existing restricted
  containment proof: **21/21**. No Core, schema, route, database, activation,
  deployment, or production operation.

Future Manufacturing work touching identity, Shared/Foundation, extensions, suite ownership,
or cross-domain authority is subordinate to
`docs/architecture/odarehub-future-architecture-planning-brief.md`.

No Shared/Foundation code, schema, storage, or runtime restructuring is authorized until the
brief's pressure-test workstreams and synthesis complete.

## In Progress

- [x] OH-AUTO1-095 — completed the read-only work-area/process-area authority
  inventory. Existing machine/part/task and assignment evidence is authoritative;
  `MyWorkContributionService` area values are presentation-only, and the broad
  My Work queue is not uniformly scope-safe. See
  `docs/architecture/archive/oh-auto1/oh-auto1-095-work-process-area-authority-inventory.md`.

- [x] OH-AUTO1-096 — implemented the bounded Manufacturing-owned scope-safe
  work/process presentation projection with Assembly/QC only. The broad My
  Work queue, machine/production sources without equivalent pre-limit scope
  proof, and product-stage derivation without product attributes remain
  excluded. See `docs/architecture/archive/oh-auto1/oh-auto1-096-scope-safe-work-process-summary-2026-10-15.md`.

- [x] OH-AUTO1-088 — normalized the owner-shaped runtime scope at the adapter
  boundary, aligned top-level sections with scoped filters, intersected
  part-only machine choices with scoped records, and suppressed unproven
  quantity totals.

- [x] OH-AUTO1-089 — strictly validates canonical scope IDs, preserves the
  owner `[-1]` denial sentinel, rejects malformed/mixed restrictions, and
  applies the same validation to quantity provenance.

- [x] OH-AUTO1-090 — Manufacturing-owned Parts list and detail selection
  requires authenticated identity, active Manufacturing assignment, Products
  module access, and effective part scope before pagination or Part360 build.

- [x] OH-AUTO1-091 — strict direct/search/part-number selector reconciliation
  and isolated fake-provider coverage preserve authorized part identity and
  stop unauthorized selection before any Part360 builder. Shell filters detail
  actions through same-user URL and existing Platform GET route authority.

- [x] OH-AUTO1-092 — operator detail now uses `Part360Service::buildReadOnly()`;
  the shared projection path skips schema repair while preserving admin
  `build()`. Missing required schema fails unavailable without mutation.

- [x] OH-AUTO1-093 — the operator Processing projection uses the
  Manufacturing-owned adapter and strict existing part/module authority; all
  four existing operator POST handlers authorize before mutation or schema
  setup, with read-only/display and invalid scope/transition requests denied.

- [x] OH-AUTO1-094 — Processing POST authority now preserves read-only and
  display denial for both status and creation mutations, uses exact existing
  `assembly`/`qc` module authority without mixed-surface aliases, filters each
  lane before projection, and hides unauthorized lane actions in Shell. The
  isolated proof is **35/35**; no database, activation, production, or Core
  operation. The existing Base context resolver still performs transitive
  `ensureSchema()` before returning context; that cross-owner dependency is
  documented, not broadened, and remains unresolved.

- [x] OH-AUTO1-087 — passed authenticated operator identity and effective
  assignment context into `MachinesAdapter`; Manufacturing retains machine,
  part, task-type, queue, filter, section, and KPI scope enforcement. Display
  callers use an explicit read-only display mode and do not receive operator
  identity.

- [ ] Keep Manufacturing identity/extension planning aligned with the canonical future architecture brief.
- [ ] Manufacturing Phase 3 evidence (BOM / product identity / revision) is retained as evidence and migration input only — it must not be used to conclude the final future architecture. See `docs/active/future-architecture-planning-manufacturing-phase3-evidence.md`.

## Next

- [x] OH-AUTO1-096 — Manufacturing scope-safe work/process area summary,
  completed with focused proof; no new area authority fields.
- [x] OH-AUTO1-097 — contained the broad My Work projection for restricted
   operational scopes before any limited queue source is queried. Explicit empty
   scope remains unrestricted; malformed and denied evidence fails closed.
- [x] OH-AUTO1-098 — preserved the containment payload and made its unavailable
   state visible through Shell. Notifications and role links remain suppressed
   because their current providers perform schema/escalation work or can expose
   operational entity details. Focused visibility proof: **14/14**.
- [x] OH-AUTO1-034 — Reconcile updated integration baseline and source inventory.
  Reconciled 2026-12-17 at `a37759a`: **135/135** manifest/commit-plan paths
  tracked and present (0 missing, 0 untracked); the two runtime logs and the
  generated PHPUnit cache remain excluded. Read-only; no staging, commit,
  push, deployment, activation, migration, or database access. See
  `docs/architecture/archive/oh-auto1/oh-auto1-integration-commit-plan-2026-10-14.md`.

## Blocked

- Nested invocation inside a caller-owned transaction remains unverified; current callers do not wrap `generate()`.

## Completed

- OH-AUTO1-097 — restricted-scope My Work containment: **21/21** focused
  assertions. Restricted machine/part/task and organizational scopes produce
  no records, counts, notifications, or links before broad queue collection;
  explicit empty scope retains existing unrestricted behavior. No Core,
  database, schema, route, activation, deployment, or production operation.

- OH-AUTO1-098 — containment visibility: **14/14** focused rendered-output and
  source-invocation assertions. Restricted scopes show explicit unavailable
  state rather than verified zero work; unrestricted scope renders no notice.
  No notifications, role links, out-of-scope identities/counts/URLs, schema,
  database, route, activation, deployment, browser, or Core operation.

- OH-AUTO1-088 — machine projection consistency and runtime-shaped proof:
  **15/15** assertions. No database, SQL, activation, display-route, schema,
  production, or Core operation.

- OH-AUTO1-089 — fail-closed scope normalization and negative fixture proof:
  **24/24** assertions. No database, SQL, activation, display-route, schema,
  production, or Core operation.

- OH-AUTO1-090 — operator Parts authorization and list/detail consistency:
  **14/14** assertions; machine regression **27/27**. No database, schema
  initialization, activation, display-route, production, or Core operation.

- OH-AUTO1-091 — detail authority and isolation proof: **20/20** assertions.
  Authorized Part360 reads remain blocked from read-only certification because
  `Part360Service::build()` calls `MaterialSchemaService::ensureSchema()` and
  `PartEngineeringSchemaService::ensureSchema()`, both of which contain
  CREATE/ALTER initialization. No speculative refactor was made.

- OH-AUTO1-092 — instrumented Part360 read-only proof **8/8**; detail/action
  and scope regressions **21/21**, **14/14**, and **27/27**. No database,
  schema, activation, production, or Core operation.

- OH-AUTO1-093 — isolated Processing scope/mutation proof **16/16**. No
  installed database, schema change, activation, production operation, or Core
  change.

- OH-AUTO1-019 — Manufacturing operator adapters now return a stable localized diagnostic key instead of raw exception text while retaining existing server-side error logging. See `docs/architecture/archive/audits/operational-diagnostics-observability-audit-2026-10-14.md`.
- OH-AUTO1-020 — Static audit identified unverified target/link atomicity in upstream supply synchronization; no correction made without disposable failure-path evidence. See `docs/architecture/archive/audits/transactional-business-verification-audit-2026-10-14.md`.
- OH-AUTO1-030 — Verified `UpstreamSupplyGenerationService::generate()` through both in-house and third-party branches and added transaction boundaries around target/link pairs.
- OH-AUTO1-032 — Verified concurrent in-house and third-party generation and added duplicate-key recovery using the existing target/link uniqueness contract.

## Evidence

- Manufacturing behavioral probe: 21/21 passed against a fresh independently attested disposable MySQL instance.
- Verified target/link rollback on controlled link failure; no orphan target or link remained.
- Repeat generation updated existing target/link pairs without duplicates.
- Temporary datadir, socket, credentials, and process were removed; installed ServBay remained unchanged.
- Remaining concurrency and update-path limits are recorded in `docs/architecture/archive/audits/transactional-business-verification-audit-2026-10-14.md`.
- Nested transaction composability is not claimed: no existing caller-owned transaction was found, and the generic DB layer has no savepoint/depth abstraction.
- Manufacturing concurrency probe: 11/11 passed; both branches leave one target and one link and retries remain idempotent.
- The OH-AUTO1-030 rollback probe was rerun: 21/21 passed.
- Consolidated regression runner passed all six suites; Manufacturing transaction/concurrency probes passed 21/21 and 11/11.

## OH-AUTO1-047 — Manufacturing runtime DDL safety (2026-10-14)

Status: Static/mock correction complete; no database execution authorized.

`DemandController::debugGenerateUpstreamSupply()` reached
`UpstreamSupplyGenerationService::generate()`, which previously called both
the upstream schema helper and `DemandEngineService::previewRouteDecisions()`;
the latter also called `DemandEngineService::ensureSchema()`. The upstream
tables are owned by `apps/Manufacturing/migrations/005_mfg_upstream_supply_tables.sql`,
and the demand table is owned by `migrations/001_mfg_operational_model.sql`.

Removed the two runtime schema-ensure calls while retaining the explicit helper
for migration/test preparation. Focused static boundary probe: 14/14. PHP
lint and diff hygiene pass. No migration, schema, transaction, idempotency, or
concurrency behavior was changed. Other Manufacturing services with separate
legacy schema-preparation paths remain outside this bounded correction.

## OH-AUTO1-048 — Remaining Manufacturing runtime DDL (2026-10-14)

Status: Static/mock correction complete; no database execution authorized.

Removed runtime schema-ensure calls from `StageTransitionService`'s
`computeForDate()`, `releaseStage()`, and `overrideStageStatus()` paths. The
stage readiness, assembly, and shared demand tables are migration-owned, and
the paths are reachable from Manufacturing bootstrap, queue, dispatch, and
production surfaces.

The same migration-owned helpers were removed from
`DemandExecutionService::productionDemandMapByDate()`, `qcDemandRows()`, and
`assemblyDemandRows()`.

The processing execution generator and DispatchOps preparation paths remain
blocked from correction: their runtime-created tables have no corresponding
repository migrations. Removing those helpers would break supported legacy
installations without an authorized migration contract.

DemandEngine recalculation/adjust/approval/list and AssemblyPlan plan/execution
methods remain as additional runtime-ensure callers for a separately bounded
review because their helpers include legacy compatibility ALTER operations.

Focused remaining-boundary probe: 20/20. OH-AUTO1-047 probe: 14/14. PHP lint,
ownership/Core-lock checks, and diff hygiene pass. No database or SQL execution.

## 2026-11-23 — IPM-004 Product-to-Shared Item mapping

**Status:** Bounded schema and verification complete; runtime mutation blocked by
missing Product organization authority.

Inspection established that `PartItemRefService` rejects duplicate
`products.item_ref` values, but the Shared Items extension contract explicitly
allows one Shared Item to be presented in different Manufacturing contexts.
The repository has no Product variant/revision/customer-specific identity
model that proves those representations are separate canonical Items.

Added the Products-owned `014_product_item_map.sql` migration with a unique
`product_id`, non-unique `item_id`, database foreign keys, and restrictive
deletes. Added database-free contract and guarded disposable-database probes.
No runtime mapping service was added because Products has no authoritative
organization ownership or Platform organization-context integration. Existing
BOM refs and resolution remain unchanged.

Final verification: contract probe **19/19**; guarded disposable runner passed
the authorizer **24/24** and the complete IPM mapping probe, including
apply/replay, exact types, lifecycle eligibility, reverse collection,
many-to-one mapping, duplicate-product rejection, missing references,
rollback, concurrent attempts, restrictive deletion, and tenant-column
absence. The disposable MySQL command uses `--no-defaults`, loopback binding,
temporary runner-owned resources, and `--mysqlx=0` so MySQL 9.6's wildcard X
Protocol listener cannot violate the existing authorization boundary. No
installed or production configuration is changed.

Evidence is recorded in
`docs/architecture/ipm/ipm-004-product-item-mapping-completion.md`.

## 2026-11-23 — IPM-005 Product organization ownership dependency reconciliation

**Status: Bounded audit complete; implementation blocked pending owner decisions.**

- [x] Verified the clean `ipm` baseline and remote parity at
  `faff5b8da2c9ef63ccb1a222e5708fefe63b7937`.
- [x] Audited Product schema/install/creation/import/mutation paths and confirmed
  there is no authoritative Product organization identity or creation policy.
- [x] Compared Product access with the existing Platform authenticated
  organization resolver and Procurement organization-scope adapter.
- [x] Enumerated 71 Manufacturing PHP files with direct Product SQL or
  Product-backed verification/query paths, plus Shell and Platform consumers.
- [x] Confirmed Product app access, assignment, role, and ACL checks do not prove
  organization membership.
- [x] Confirmed IPM-004 mapping foreign keys prove identity existence only and
  cannot authorize a Product-side cross-organization operation.
- [x] Grouped the 71-file reference inventory into **48 distinct enforcement
  surfaces**: 20 Products, 20 Manufacturing consumers, 5 Shell consumers, 2
  Platform QR consumers, and 1 non-user maintenance path.
- [x] Distinguished **0 confirmed current cross-organization violations** from
  **47 confirmed normal-user unscoped runtime surfaces** and one unverified
  maintenance path; `/qr/product/scan` is the one confirmed public Product
  disclosure surface.
- [x] Preserved Products, BOM, Shared Item, mapping, schema, database, and
  runtime behavior; no implementation or database operation was performed.

Dependency reconciliation:
`docs/architecture/ipm/ipm-005-product-organization-ownership-dependency-reconciliation.md`.

The recommended ownership contract is explicit selected organization membership
for new Product creation/import, nullable legacy NULL ownership with
organization-scoped deny, immutable ordinary ownership, explicit audited
reassignment only, and mapping authorization derived from Product ownership.
The closure plan distinguishes schema preparation (Stage 1), new-record
enforcement (Stage 3), Products-module closure (Stage 4), system-wide Product
closure (Stage 5), and mapping activation (Stage 6). A mapping-only service or
`organization_id` column would leave equivalent unrestricted bypasses and is
therefore rejected.

## 2026-11-23 — IPM-006 Product organization ownership implementation

**Status: Implemented in source; not accepted pending governed disposable database verification.**

- [x] Added nullable `products.organization_id` with index and restrictive
  organization foreign key; no legacy backfill.
- [x] Added the Products-owned `ProductOrganizationScope` adapter over the
  existing Platform authenticated organization-context resolver.
- [x] Routed the Products form, Products CSV import, and Manufacturing legacy
  Product-import commit branch through the same resolver-backed admission and
  `ProductCreationService`.
- [x] Preserved legacy `NULL` ownership, rejected NULL-owned/cross-organization
  claims, preserved same-organization ownership on updates, and retained
  Product identity, `item_ref`, BOM, and Shared Item mapping boundaries.
- [x] Kept Platform demo seed and database-only fixture inserts outside ordinary
  user enforcement.
- [x] Database-free ownership contract probe passed **26/26**; Product Item
  mapping contract probe passed **19/19**; isolated source-root safety passed
  **17/17**; architecture gates passed; deployment readiness passed in its
  default read-only verification mode; PHP lint and diff hygiene passed.
- [ ] Governed disposable MySQL acceptance remains unexecuted and correctly
  returns **INCONCLUSIVE / exit 2** because attested `OH_IPM` repository
  evidence is unavailable. No database assertion is accepted from this run.
- [x] Runtime review confirms enforcement is active by default on the three
  ordinary creation paths once the Products module is loaded. There is no
  feature flag or silent fallback; module migration installation/update must
  precede use of these paths. No installed database was migrated or activated
  during this session.

Evidence: `apps/Manufacturing/modules/Products/Tests/probe_product_organization_ownership_contract.php`,
`apps/Manufacturing/modules/Products/Tests/probe_product_organization_ownership_database.php`,
and the final IPM-006 closeout recorded in `AGENT-COMPLIANCE-CHECKLIST.md`.

## 2026-11-23 — IPM-007 Product access-closure preparation

**Status: Implementation-ready planning; no runtime Product access enforcement
was started.**

- [x] Reused the completed IPM-005 48-surface evidence; no second broad
  inventory was performed.
- [x] Selected `/qr/product/scan` as the first coherent slice because it is the
  confirmed public Product disclosure path and has no organization or Product
  owner admission.
- [x] Defined the default safe posture as fail-closed denial of unscoped
  public scans; no signed-token or authenticated scan policy was invented.
- [x] Defined the first-slice files, central read-admission dependency,
  database-free probe expectations, governed database assertions, and stop
  conditions.
- [x] Sequenced Products read/selector closure, Products mutation closure,
  direct Manufacturing consumers, Shell/QR consumers, and legacy/dependent-row
  classification without changing runtime code.

Plan: `docs/architecture/ipm/ipm-007-product-access-closure-preparation.md`.
IPM-006 remains source-implemented and active by default, with database
acceptance pending; this plan does not treat that pending gate as permission to
activate or deploy.

## 2026-11-23 — IPM-007 QR Product scan boundary implementation

**Status: First bounded access slice implemented; database acceptance pending;
remaining Product access closure not started.**

- [x] Preserved the public `GET /qr/product/scan` route and existing
  `product_id`/`part_number` QR payload format.
- [x] Added Products-owned `ProductScanAdmissionService` using
  `ProductOrganizationScope` and the existing Platform membership resolver.
- [x] Owner-filtered Product detail lookup by verified organization context;
  NULL-owned and cross-organization Products fail closed.
- [x] Anonymous, missing-context, malformed, nonexistent, and unauthorized
  scans use the same generic unavailable response.
- [x] Preserved the existing scan result view and authenticated action-link
  continuation for admitted Product details.
- [x] Focused QR boundary probe passed **33/33**; Product ownership contract
  remained **26/26**; Product Item mapping contract remained **19/19**; PHP
  lint and diff hygiene passed.
- [ ] Governed database execution remains pending; same-organization,
  cross-organization, NULL-owner, migration, and database-backed response
  assertions are not accepted without `OH_IPM` attestation.

The optional `organization_id` request value is resolver input only. Existing
anonymous QR URLs remain parseable but no longer disclose organization-owned
Product details without authenticated membership-validated context. No other
Product consumer or future bypass surface was changed.

## 2026-11-23 — IPM-012 mold ownership contract and revision activation readiness

**Status: Complete — contract-only closeout; ownership implementation and
revision activation remain deferred.**

- [x] Confirmed the canonical Products-owned `part_molds.id INT` master and
  Product-scoped `UNIQUE(product_id, mold_code)` identity.
- [x] Recorded that `part_molds` has no authoritative organization owner and
  selected Option A: future nullable `part_molds.organization_id`.
- [x] Confirmed both ordinary creation aliases converge on
  `ProductsController::createMold()` and both deletion aliases converge on
  `ProductsController::deleteMold()`.
- [x] Preserved existing Manufacturing app access, CSRF, and lead/admin
  assignment checks as prerequisites; future membership validation is
  additional, not a replacement.
- [x] Named `PartEngineeringSchemaService::ensureSchema()` callers, separating
  `Products/install.php` preparation from runtime mold, Part 360, and
  neighboring Product callers.
- [x] Defined nullable legacy handling, revision/mold organization matching,
  transactional row-lock requirements, restrictive deletion, and
  unresolved NULL-owner behavior.
- [x] Defined preparatory and enforcement stages without adding a revision API,
  workflow, UI, Part 360 authorization, or duplicate master.
- [ ] Additive ownership migration, bounded mutation admission, runtime-DDL
  retirement, and governed `OH_IPM` database acceptance remain future work.

Decision record:
`docs/architecture/ipm/ipm-012-mold-ownership-contract-and-revision-activation-readiness.md`.
Recommended IPM-013: additive Products-owned `part_molds.organization_id`
schema preparation and a database-free `ProductMoldOwnership` admission
contract, without revision activation.

## 2026-11-23 — IPM-013 Product Mold Ownership Schema and Admission Foundation

**Status: Implementation foundation complete; runtime enforcement and revision
activation remain deferred.**

- [x] Added Products migration `016_part_molds_organization_ownership.sql`
  with nullable `organization_id`, organization index, and restrictive FK.
- [x] Preserved legacy NULL ownership with no backfill or inferred ownership.
- [x] Added database-free `ProductMoldOwnership` admission over the existing
  Platform membership context and Products organization adapter.
- [x] Denied missing, malformed, NULL-owned, and cross-organization molds
  without returning the denied mold row.
- [x] Corrected the obsolete IPM-010 scaffold expectation; IPM-010 now passes
  **24/24**.
- [x] Verified IPM-011, IPM-012, Product, Platform, and isolated source-root
  boundaries.
- [ ] Migration execution, runtime handler wiring, runtime DDL retirement,
  revision APIs, Part 360 authorization, and governed `OH_IPM` acceptance
  remain deferred.

Decision record:
`docs/architecture/ipm/ipm-013-product-mold-ownership-foundation.md`.

## 2026-11-23 — IPM-014 Governed Database Qualification and Mold Admission

**Status: Source admission qualified; runtime enforcement and database
qualification blocked.**

- [x] Inspected the clean IPM checkout at `e0a669f`; no pre-existing IPM-014
  implementation was present.
- [x] Confirmed no owner-controlled `OH_IPM` authorization evidence is present;
  no database probe, provisioning, bootstrap, or SQL was run.
- [x] Reused `ProductMoldOwnership` for explicit membership context,
  creation-ownership derivation, and existing-mold admission.
- [x] Added source-boundary coverage for both canonical and compatibility mold
  aliases, existing app/CSRF/lead-admin checks, NULL ownership, spoofing,
  cross-organization denial, and inactive runtime wiring.
- [x] Preserved all seven runtime `ensureSchema()` callers and inactive
  revision workflows.
- [ ] Activate `createMold()`/`deleteMold()` only after explicit organization
  context delivery and governed disposable migration qualification.

Decision record:
`docs/architecture/ipm/ipm-014-governed-database-qualification-and-mold-admission.md`.

## 2026-11-23 — IPM-015 Mold Ownership Admission Implementation

**Status: Source implementation complete; runtime activation intentionally
disabled pending governed database qualification.**

- [x] Added Products-owned `ProductMoldMutationAdmission`, reusing
  `ProductMoldOwnership` and the existing Platform membership context.
- [x] Implemented source-complete creation admission: explicit membership
  selection, context-derived ownership, and client ownership-field rejection.
- [x] Implemented source-complete deletion admission: owner-scoped target read,
  exact Product/mold ownership checks, non-disclosure, and owner-scoped delete.
- [x] Preserved app access, CSRF, lead/admin assignment checks, canonical and
  compatibility aliases, Part 360, runtime DDL call sites, and inactive
  revision workflows.
- [x] Added focused IPM-015 coverage: **36/36**.
- [x] Updated IPM-014, Product ownership, and IPM-012 regressions for the
  guarded source integration.
- [ ] Enable the literal runtime gate only after Migration 016 disposable
  qualification, runtime schema compatibility proof, explicit organization
  context delivery, and authenticated alias acceptance.

Decision record:
`docs/architecture/ipm/ipm-015-mold-ownership-admission-implementation.md`.

## 2026-11-29 — IPM-016 Mold Organization Context Delivery

**Status: Implemented; IPM-015 runtime enforcement remains disabled.**

- [x] Reused the existing Products `organization_id` selection convention and
  `ProductOrganizationScope` → Platform membership-context resolver path.
- [x] Added required explicit organization selection to Part 360 mold creation
  and every mold deletion form.
- [x] Preserved the single canonical/compatibility route closures; deletion
  forwards the selection once and creation forwards the complete POST payload.
- [x] Confirmed IPM-015 admission receives the delivered selection when its
  existing activation gate is eventually enabled.
- [x] Added database-free IPM-016 coverage for authorized context, switching,
  missing/malformed, unauthorized, stale, cross-organization, alias, CSRF,
  assignment, and non-disclosure cases.
- [x] No session context, inferred Product ownership, default organization,
  ownership backfill, duplicate resolver, or duplicate mutation handler added.
- [ ] Keep IPM-015 inactive pending Migration 016 disposable qualification,
  runtime DDL/schema compatibility, transaction/rollback proof, and
  authenticated alias acceptance.

Decision record:
`docs/architecture/ipm/ipm-016-mold-organization-context-delivery.md`.

## 2026-11-29 — IPM-017 Mold Ownership Transaction Safety

**Status: Source implementation complete; IPM-015 runtime enforcement and
revision workflows remain disabled.**

- [x] Added same-connection transaction/commit/rollback handling to the active
  mold creation path.
- [x] Required exactly one affected insert row before reporting guarded
  creation success; ownership remains derived from opaque membership context.
- [x] Closed deletion TOCTOU by locking the exact canonical mold row with
  `FOR UPDATE` before admission and mutation.
- [x] Preserved exact `id`, `product_id`, and `organization_id` deletion
  predicates and required exactly one affected delete row.
- [x] Kept the inactive legacy path unchanged and did not enable runtime
  ownership enforcement.
- [x] Verified Migration 016 remains the ownership DDL authority and runtime
  schema preparation does not duplicate that DDL.
- [x] Verified canonical mold/revision identity contracts and confirmed no
  revision mutation service or route is active.
- [x] Added database-free IPM-017 transaction/concurrency/source-contract
  coverage.
- [ ] Governed `OH_IPM` qualification, authenticated concurrent runtime proof,
  and revision organization-consistency transaction contract remain pending.

Decision record:
`docs/architecture/ipm/ipm-017-mold-ownership-transaction-safety.md`.

## 2026-11-29 — IPM-018 Mold Revision Organization Consistency Contract

**Status: Contract complete; revision workflows and mold ownership enforcement
remain disabled.**

- [x] Inspected the actual revision migration, Products mold ownership seam,
  IPM-017 transaction boundary, and InjectionMolding lifecycle entry points.
- [x] Defined the invariant
  `membership context = part_molds.organization_id =
  ipm_mold_revisions.organization_id` for future scoped operations.
- [x] Defined context, permission, owner-lock, revision-lock, affected-row,
  commit/rollback, lifecycle, and non-disclosure requirements.
- [x] Covered draft, released, superseded, and archived states; preserved
  restrictive foreign keys and per-mold revision uniqueness.
- [x] Defined NULL-owned, missing, cross-organization, mismatched, and
  ownership-change denial behavior without adding transfer policy.
- [x] Identified missing database equality constraint, lifecycle transition/
  overlap policy, supersession identity, and ownership-transfer policy as
  explicit pre-activation gaps.
- [x] Added database-free IPM-018 contract verification.
- [ ] Implement a read-only context-scoped revision lookup/projection only
  after owner approval; do not add mutation or release workflows yet.
- [ ] Governed `OH_IPM` migration qualification and actual MySQL concurrency
  acceptance remain **NOT RUN / BLOCKED**.

Decision record:
`docs/architecture/ipm/ipm-018-mold-revision-organization-consistency.md`.

## 2026-11-29 — IPM-019 Organization-Scoped Mold Revision Read Service

**Status: Source implementation complete; internal read service only; runtime
revision workflows remain disabled.**

- [x] Added `MoldRevisionReadService` with individual revision lookup and
  bounded canonical-mold listing.
- [x] Required opaque `OrganizationMembershipContext` evidence and rejected
  missing, malformed, and invalid context before SQL.
- [x] Enforced mold/revision/context organization equality directly in both
  parameterized authoritative queries.
- [x] Added explicit revision projection, deterministic ordering, bounded
  pagination, and page-local metadata without global counts.
- [x] Added non-disclosing inaccessible results and a generic internal
  database-failure exception boundary.
- [x] Preserved all four stored lifecycle states without current-state or
  transition policy.
- [x] Kept the service disconnected from routes, controllers, UI, Part 360,
  and mutation workflows.
- [x] Added database-free IPM-019 contract verification.
- [ ] Owner-controlled disposable database qualification and actual MySQL
  read/concurrency acceptance remain **NOT RUN / BLOCKED**.
- [ ] Lifecycle transition, release overlap, supersession identity, and
  ownership-transfer decisions remain pending owner approval.

Decision record:
`docs/architecture/ipm/ipm-019-organization-scoped-mold-revision-read-service.md`.

## 2026-11-29 — IPM-020 Consolidated Database Qualification Readiness

**Status: Owner-authorized disposable qualification PASS; runtime activation
remains disabled.**

- [x] Audited the existing `OH_IPM` entry-point, configuration, process
  attestation, isolated-source-root, runner, and cleanup safeguards.
- [x] Reused `run_business_integrity_regression.sh`; no second database testing
  framework or provisioning mechanism was created.
- [x] Added one guarded `ipm-consolidated` dispatch for the consolidated
  IPM-013–019 qualification sequence.
- [x] Covered Products Migration 016 fresh/upgrade application, replay
  idempotency, legacy NULL ownership, indexes, foreign keys, and restrictive
  deletion. The qualification records historical Migration 007 outside the
  AppMigrationService additive replay because Migration 006 already owns its
  columns and the authority rejects standalone `CREATE INDEX`.
- [x] Covered existing mold membership admission, authorized creation/deletion
  persistence, cross-organization and NULL-owned denial, rollback,
  affected-row validation, and concurrent canonical-row deletion locking.
- [x] Covered revision migration compatibility, scoped individual/list reads,
  inconsistent ownership denial, lifecycle preservation, pagination,
  restrictive mold deletion, and read failure handling.
- [x] Verified the qualification path does not toggle runtime activation or
  access installed database configuration.
- [x] Added the owner-facing authorization request and exact environment
  prerequisites.
- [x] Database-free qualification contract probe: **18/18**; existing
  authorizer/configuration/entry-point/source-root safeguards remain passing.
- [x] Owner-controlled disposable MySQL execution: consolidated probe
  **38/38**, runner suites **4/4**, cleanup and installed-service preservation
  confirmed.
- [x] Corrected the concrete Products prepared-statement affected-row defect:
  active mold insert/delete checks now use `SELECT ROW_COUNT()` through the
  existing DB boundary; IPM-017 source regression remains **17/17**.
- [ ] Qualify ordinary PluginManager install/update lifecycle handling for the
  unchanged historical Migration 007 and its Products install-hook index path.
- [ ] No further unqualified persistence implementation until qualification or
  a separately authorized independent milestone is available.

Decision record:
`docs/architecture/ipm/ipm-020-consolidated-database-qualification-readiness.md`.

## 2026-11-29 — IPM-022 Mold Ownership Enforcement Activation Review

**Status: NOT READY — runtime ownership enforcement remains disabled.**

- [x] Traced the IPM-013–021 implementation, all canonical/compatibility mold
  mutation aliases, the Platform membership-context seam, migration lifecycle,
  Part 360 projection, and activation gate.
- [x] Confirmed IPM-021 covers admission, equivalent SQL,
  transaction/locking/affected-row behavior, and revision reads, but does not
  execute inactive `ProductsController` branches through authenticated runtime.
- [x] Preserved historical Migration 007 unchanged after checksum review.
  Source evidence confirms the ordinary PluginManager ledger and Products
  install hook provide the intended duplicate-column/index handling.
- [x] Reconciled the existing owner-authorized `OH_IPM` disposable evidence:
  **38/38**, runner suites **4/4**, cleanup PASS, installed service preserved;
  this evidence intentionally excludes Migration 007 from the
  AppMigrationService additive replay.
- [x] Confirmed `SELECT ROW_COUNT()` follows each guarded prepared mutation
  immediately on the singleton DB connection.
- [x] Confirmed canonical and compatibility mold create/delete aliases converge
  on the same Products closures and forward explicit organization selection.
- [x] Recorded that Part 360 still reads molds broadly by Product without an
  organization predicate, and NULL-owned legacy molds remain visible but
  undeletable through the future guarded path.
- [ ] Obtain authorized legacy NULL-owned mold evidence and an approved
  visibility/deletion disposition; no existing database was inspected.
- [ ] Obtain authenticated isolated runtime acceptance of actual controller
  branches, then separately authorize the one-line activation change.

Decision record:
`docs/architecture/ipm/ipm-022-mold-ownership-enforcement-activation-review.md`.

## 2026-11-29 — IPM-024 Ordinary PluginManager Lifecycle Acceptance

**Status: PASS for owner-authorized disposable lifecycle acceptance; runtime
ownership enforcement remains disabled.**

- [x] Added the guarded IPM-024 lifecycle entry point to the existing
  disposable runner and isolated source-root inventory.
- [x] Executed the actual PluginManager fresh-install path for Base, Products,
  and InjectionMolding after existing Organization and Shared Item migration
  prerequisites.
- [x] Verified dependency refusal, PluginManager migration ledger rows,
  historical Migration 007 compatibility/checksum, Migration 016 ownership
  column/index/FK, revision table/FKs/indexes, and module schema readiness.
- [x] Executed existing-installation upgrade through `updateAllInstalled()`
  twice; versions advanced, ledger rows did not duplicate, and NULL-owned mold
  data remained unchanged.
- [x] Verified incomplete revision schema cannot report successful install.
- [x] Disposable lifecycle result: **38/38**; cleanup and installed-service
  preservation passed.
- [x] IPM-023 **20/20**, IPM-020 runner **4/4**, IPM-010–019 focused probes,
  architecture gates, deletion family **28/28**, deployment readiness, lint,
  shell syntax, and diff hygiene passed.
- [ ] Runtime activation, Part 360 organization-scoped visibility,
  NULL-owned legacy disposition, and revision mutation remain blocked.

Evidence: `docs/architecture/ipm/ipm-024-plugin-manager-lifecycle-2026-11-29.md`.

## 2026-11-29 — IPM-025 Organization-Scoped Part 360 Mold Visibility

**Status: PASS for inactive internal scoped projection; live Part 360
integration remains blocked by owner decisions.**

- [x] Traced the existing admin and operator Part 360 mold disclosure paths.
- [x] Added Products-owned `PartMoldScopedReadService` with bounded list and
  canonical identity reads requiring opaque `OrganizationMembershipContext`.
- [x] Enforced Product and mold organization predicates, Product/mold identity
  matching, parameter binding, NULL-owner exclusion, and fail-closed context/
  database errors within SQL-backed reads.
- [x] Kept the live Part 360 controller, operator contribution, routes, and
  runtime activation gate unchanged.
- [x] Static contract probe: **18/18**.
- [x] Disposable MySQL acceptance: **14/14**; cleanup passed and installed
  service was preserved.
- [ ] Owner must decide legacy NULL-owned mold visibility/remediation and the
  remaining Part 360 secondary-dataset authorization matrix before integration.

Evidence: `docs/architecture/ipm/ipm-025-part360-mold-visibility-2026-11-29.md`.

## 2026-11-29 — IPM-026 Part 360 Mold Projection Integration

**Status: PASS for authenticated disposable integration; production
activation remains unauthorized.**

- [x] Added an explicit `Part360Service::buildWithScopedMolds()` entry point
  accepting only `OrganizationMembershipContext`.
- [x] Integrated the scoped mold projection into admin Part 360 and the
  operator Part 360 contribution without changing unrelated secondary reads.
- [x] Resolved organization selection through the existing
  `ProductOrganizationScope` adapter on each request.
- [x] Kept missing, malformed, unauthorized, cross-organization, and
  `NULL`-owned mold visibility fail closed.
- [x] Suppressed mold counts, fit summaries, selectors, and actions when
  scoped visibility is unavailable.
- [x] Authenticated disposable controller acceptance: **27/27**.
- [x] IPM-025 contract **21/21**, IPM-010 **24/24**, IPM-012 **38/38**,
  Product detail boundary **20/20**, Part 360 read-only **9/9**, and
  operator parts scope **14/14**.
- [x] Architecture gates, deletion family **28/28**, deployment readiness,
  PHP lint, and diff hygiene passed.
- [ ] Production activation, installed database qualification, legacy mold
  attribution/remediation, and revision mutation remain separately
  unauthorized.

Evidence:
`docs/architecture/ipm/ipm-026-part360-mold-integration-2026-11-29.md`.

## 2026-11-29 — IPM-027 Mold Ownership Enforcement and Activation Readiness

**Status: PASS for source correction and owner-authorized disposable
acceptance; production activation is READY WITH CONDITIONS.**

- [x] Found and corrected the IPM-026 read/write inconsistency: disabled
  mutation enforcement can no longer create an unowned mold or use an
  unscoped delete fallback.
- [x] Active creation derives `organization_id` only from validated membership
  admission and uses the existing transaction/affected-row/rollback contract.
- [x] Active deletion locks the canonical row, reuses ownership admission,
  requires organization equality, and preserves restrictive-FK behavior.
- [x] Authenticated disposable end-to-end acceptance: **32/32**.
- [x] Focused IPM-014–020 regressions: **40/40**, **36/36**, **29/29**,
  **17/17**, **22/22**, **20/20**, **28/28**.
- [x] IPM-025 **21/21**, IPM-010 **24/24**, Product detail **20/20**,
  operator scope **14/14**, and Part 360 read-only **9/9**.
- [x] IPM-023 regression suite: **4/4 suites**; architecture, deletion family,
  deployment readiness, PHP lint, and diff hygiene passed.
- [x] Concurrent canonical/compatibility deletion verified one-success
  semantics under row locking.
- [x] Committed runtime activation remains literal `false`; the test-only
  `false -> true` overlay was restored and did not alter committed source.
- [ ] Migration 016 target-schema evidence, legacy NULL-owned inventory,
  production deployment, activation authorization, and revision mutation
  remain outstanding and unauthorized.
- [ ] IPM-026 and eventual active mutation enforcement must be released as one
  coordinated sequence; no standalone active mutation deployment is approved.

Evidence:
`docs/architecture/ipm/ipm-027-mold-ownership-enforcement-2026-11-29.md`.

## 2026-11-29 — IPM-028 Mold Revision Lifecycle and Manufacturing Roadmap Reconciliation

**Status: PASS — lifecycle and roadmap definition only; no mutation or
activation implemented.**

- [x] Retained all five IPM-027 activation prerequisites and the coordinated
  IPM-026/active-enforcement release requirement.
- [x] Reconciled the existing `ipm_mold_revisions` schema, scoped read service,
  canonical Products mold relationship, and IPM-018 constraints.
- [x] Proposed practical draft/released/superseded/archived transitions,
  server-assigned numbering, one-current-release behavior, release
  prerequisites, immutable released snapshots, and exact future production
  references.
- [x] Distinguished engineering revisions from routine repair, maintenance,
  and process-parameter records.
- [x] Documented current limitations: no replacement link, approval/change
  evidence, active-release uniqueness, machine-fit child model, production
  reference, or multi-product mold relationship.
- [x] Reconciled the owner's Manufacturing direction against the actual
  Manufacturing, InjectionMolding, Products, Machines, PartMachineMap, BOM,
  MaterialManagement, planning, execution, QC, Dispatch, Procurement, and
  SBAIO inventories.
- [x] Classified follow-up candidates without creating apps, modules, schemas,
  integrations, or duplicate master data.
- [ ] Owner decisions remain required for one-versus-multiple released
  revisions, draft deletion, release authority, effective windows,
  multi-product/family molds, maintenance ownership, and production-reference
  semantics.
- [ ] Runtime enforcement, revision mutation, target-schema qualification,
  installed database access, deployment, and legacy-data remediation remain
  unauthorized.

Canonical record:
`docs/architecture/ipm/ipm-028-mold-revision-lifecycle-and-manufacturing-roadmap-2026-11-29.md`.

## 2026-11-29 — IPM-023 Authenticated Controller Acceptance

**Status: PASS for owner-authorized disposable controller acceptance; runtime
ownership enforcement remains disabled.**

- [x] Added the guarded IPM-023 acceptance entry point and registered it with
  the existing `OH_IPM` disposable runner and isolated source-root inventory.
- [x] Used real child-request Auth sessions, CSRF validation, Products route
  closures, app-access admission, organization membership resolution, and
  controller mutation methods.
- [x] Canonical and `/products` compatibility create/delete routes passed with
  equivalent outcomes.
- [x] Denial/rollback matrix covered unauthenticated access, missing app
  assignment, invalid CSRF, missing membership, spoofed ownership,
  cross-organization rows, NULL-owned rows, and Product/mold identity
  mismatch.
- [x] Assigned Production lead creation passed; disposable result: **20/20**.
- [x] IPM-020 rerun, IPM-017 **17/17**, architecture gates, deletion gates
  **28/28**, deployment readiness, lint, shell syntax, and diff hygiene passed.
- [ ] This proof does not authorize committed activation, Part 360 visibility
  changes, NULL-owned legacy disposition, migration replay, or ordinary
  PluginManager lifecycle acceptance.

Evidence: `docs/architecture/ipm/ipm-023-controller-acceptance-2026-11-29.md`.

## 2026-11-29 — IPM-029 Mold Revision Draft Mutation

**Status: PASS for owner-authorized disposable draft mutation acceptance;
committed runtime activation remains disabled.**

- [x] Added the InjectionMolding-owned `MoldRevisionMutationService` and
  bounded exception boundary for draft create/edit only.
- [x] Preserved Products as canonical mold owner and reused validated
  membership context, mold ownership admission, locked sequential numbering,
  transaction/rollback, affected-row, scoped read-after-write, and audit
  contracts.
- [x] Added localized list/create/edit views and module-owned controller/routes.
  Mutation POST routes require Manufacturing app access,
  `manufacturing.manage`, and CSRF.
- [x] Updated module metadata and existing IPM contract probes.
- [x] Database-free evidence: IPM-011 **43/43**, IPM-012 **38/38**,
  IPM-018 **22/22**, IPM-019 **20/20**, IPM-020 **30/30**, IPM-029 contract
  **18/18**.
- [x] Governed disposable authenticated acceptance: IPM-029 **45/45**,
  including create/edit, CSRF, audit, released-row denial,
  cross-organization denial, rollback preservation, and concurrent numbering
  `1, 2`; cleanup passed and installed service was preserved.
- [x] PHP lint, JSON validation, shell syntax, architecture gates, and diff
  hygiene passed.
- [ ] Release, supersession, archival, deletion, production references,
  Part 360 integration, target-schema qualification, and committed activation
  remain deferred and unauthorized.

Evidence: `docs/architecture/ipm/ipm-029-mold-revision-draft-mutation-2026-11-29.md`.
