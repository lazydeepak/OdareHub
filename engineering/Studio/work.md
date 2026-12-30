# Studio — Work

## 2026-12-30 — Pass 439 UserLifecycleWriteService label-resolution defect fixed

- Two undefined self::appDisplayLabel() calls (lines 439/459, incompatible-default-app error path) now call the owning public UserAccessDefaultsService::appDisplayLabel(). Disposable functional probe: incompatible selection raises the intended InvalidArgumentException naming both resolved labels (pre-fix: engine Error); valid compatible save persists unchanged. composer analyse exits 0 [OK] No errors with no new baseline ignores; bootstrap-loading 35/35 PASS. Production diff limited to the 2 defect lines.

## 2026-12-30 — Pass 438 PHPStan baseline repair (OH-PHPSTAN-BASELINE-01)

- composer analyse now surfaces exactly 2 errors (both one genuine defect) instead of invalid-configuration exit. Removed 12 stale entries (verified deletions: CORE-3 Pass 277, Pass 329, SBAIO->HR route relocation), recovered the pathless count:1315 $router catch-all as narrow per-file variable.undefined entries, classified all 366 surfaced diagnostics (method.unused 161, variable.undefined 46, nullCoalesce.offset 42, classConstant.unused 15, narrowing/type-shape debt, 50 drifted ignore.unmatched removed), and rebuilt narrow path-specific entries only for classified debt. Genuine defect NOT baselined: UserLifecycleWriteService:439/:459 call undefined self::appDisplayLabel() — proposed 2-line correction to UserAccessDefaultsService::appDisplayLabel(), reported not applied. Negative test (temporary undefined-function probe) still fails analysis. Bootstrap-loading 35/35 PASS; production code/Core unchanged.

## 2026-12-29 — Pass 417 Slice E1: single-source saved-definition contract

- ReportRuntimeService rejects multi-source definitions at execution (defense-in-depth behind Platform validator rejection at save); Designer enforces single selection in addSource (replace + column reset), loads legacy multi-source definitions first-source-only without rewriting files, and shows the localized single-source hint in the selected-sources pane. probe_execution extended with validator + runtime multi-source rejection cases (93/93). Shell Builder multi-section behavior untouched.

## 2026-12-29 — Pass 366 Studio class-gap docblocks

- Documentation-only increment: class-level contract headers for the 6 previously undocumented Studio classes. Documents AnalyticsService read-only heuristic projections over AnalyticsRepository, StudioAuthorizationService fail-closed matrix/role resolution (user.role precedence, authority fallback, viewer default; Studio-tool access only), StudioSchemaGovernanceService versioned per-app DDL/registry/audit side effects with sanitized app keys, SpecialEffectsRegistryService read-only preview safety contract (verified no writes; future_* proposals need separate governed apply), WorkflowService Studio-tool transition vocabulary (distinct from Core WorkflowTransitionEngine), and CustomizationStudioController as a deliberately empty zero-consumer namespace placeholder (repo scan verified). Index regenerated: undocumented classes 32 -> 26. Diff is docblocks plus fixer whitespace normalization (blank lines/fn spacing/signature wrap). Verified: SpecialEffects probe PASS (138/138); `studio-controller-http` PASS; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean.

## 2026-12-29 — Pass 365 Code-index accuracy extensions

- Index audit against the repository (independent shell/python counts): routes exact (818 = 818); the 375/70 vs 376/72 file-count gap is exactly 3 `class_alias` delegate files with no class declaration; tables were undercounted (68 indexed vs 132 distinct CREATE TABLE names discoverable excluding tests). Generator extended deterministically (stdlib only, fully sorted): new Delegates/compatibility-aliases section (6 files: 3 inherits-only subclasses in Hr/SBAIO + 3 Manufacturing class_alias shims, each naming the canonical parent owner), table scan broadened to .sql/.php across apps/plugins/platform/shared/app excluding tests/probes (now 132 tables, migrations/installers/runtime DDL), and a Cross-App imports section (static `use Apps\...` file counts per consumer app). Regenerated index verified idempotent (byte-identical on re-run) and counts cross-checked against the independent audit. Verified: repo-layout PASS (2 documented warnings); served-bootstrap-loading PASS (35/35); progress check ok. No runtime code, bootstrap, or behavior changes (generator + generated index + records only).

## 2026-12-29 — Pass 364 Code comments + indexing milestone TECHNICALLY COMPLETE

- Closeout of the Owner-requested code-comments/indexing milestone (Passes 351-364, delegated authority `OWNER-DELEGATION-20261228T172053Z`). **Indexing:** `scripts/architecture/generate_code_index.py` -> `docs/architecture/code-index.md` (375 services, 70 controllers, 2,456 public methods, 818 routes, 68 tables, 361 test/probe files; 32 classes without class docblock, all in Studio/platform/plugins outside the Track 2 class scope and listed in the index). Regeneration at closeout is byte-identical to the Pass 351 output and idempotent (method docblocks do not affect class-level index fields). **Method coverage (prioritized areas, final rescan): 612/612 documented, 0 undocumented** — Production/Processing 83, QCEntries 69, MaterialManagement 109, Ledger maintenance+mutation 15, Catalog 25, HR excl. demo seeder 51, Procurement Services-dir 105, Studio core workflow 113, Studio VisualCustomizer+Localization seams 42. **Documented exclusions:** `HrWorkbookDemoSeedService` 48/48 (demo seed orchestration, not a consumer contract) and Studio deletion services 20/65 remaining (19 trivial one-line helpers + claimFingerprint in the untouched compact-style Readiness service). **Verification:** aggregate architecture gates PASS; served-bootstrap-loading PASS (35/35); repo-layout PASS (2 documented warnings); PHPStan/CS clean per batch; per-batch characterization/disposable suites PASS (approval-snapshot 28/28, apply-execution 21/21, rollback 27/27, generated-apply 26/26, generated-plan 23/23, QC suites, material/ledger suites, catalog/HR independence, Procurement suites, E2E cycle); Core untouched throughout (core-lock gate PASS every batch). Milestone criteria met: significant-method why-documentation in all prioritized areas (production lifecycle, QC traceability, machine/mold readiness via existing contracts, material/inventory transactions, authorization/org filtering, cross-App contracts, Studio approval/apply/rollback), reproducible owner-discovery index, and per-batch verification evidence. Owner acceptance remains separate.


## 2026-12-29 — Pass 363 Studio remaining approval/apply/rollback seams docblocks

- Documentation-only increment: why-focused docblocks for 43 significant methods — `WorkflowService` state vocabulary/normalization (2), VisualCustomizer approval-request lifecycle (10: one-pending invariant, self-approval refusal, requester-only registry apply with partial-state disclosure), VisualCustomizer snapshots (5: one-snapshot-per-request, requester gates), Localization inline migration + rollback (21: safe-element/text gates, snapshot-before-write with re-scan rollback, php-lint-gated replacements, manifest-first target inference with owner-boundary confinement), and significant deletion helpers (5: decision normalization, payload-directory counting, manifest fingerprint, fail-closed path normalization, diagnostics). Excluded by significance criteria: 20 trivial one-line deletion helpers (path/root/now/utc/json/sort/hasPrefix/isPlatformAdmin/diag); `StudioDeletionSnapshotReadinessService` was left untouched entirely because its compact one-line style would require a ~282-line fixer reformat (cosmetic churn) — its claimFingerprint + 9 trivial helpers remain undocumented there. Re-scan: Workflow/VisualCustomizer/Localization files 0 undocumented; deletion ApprovalRecord 0. Diff is docblocks plus fixer blank-line/fn-spacing normalization in touched files (199 insertions, 4 deletions). One docblock line was reworded after the Studio boundary gate flagged "source of truth" language in additions. Verified: deletion approval-record probe 51/51; deletion snapshot-integrity probe 47/47; deletion snapshot probe 40/40; `studio-controller-http` PASS; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; core-lock gate PASS (below); PHPStan/CS clean.

## 2026-12-29 — Pass 362 Studio generated-apply-plan/package-registry docblocks

- Documentation-only increment: why-focused docblocks for the 16 previously undocumented `GuiStudioGeneratedApplyPlanService` methods and 17 previously undocumented `GuiStudioPackageRegistryService` methods. Documents deterministic compile identity (bundle_hash over context+artifact identity fields, compile_id derivation, invalid-plan short-circuit), strict generated key/template/route validation with accumulated errors, field-source precedence and normalization whitelists, safe generated live/route allowlists, plan-time target probes, HMAC package signing (record-minus-signature payload, local 0600 key lifecycle, fail-closed unsigned-package deletion), UNSIGNED vs INVALID verification semantics, pure export projection vs ZIP persistence, and idempotent package registration. Re-scan: 0 undocumented methods in both files (16 + 17). Code diff insertion-only (157 insertions; signature-check clean). Verified: generated apply-plan characterization 23/23; `studio-controller-http` PASS; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean; fixer no changes.

## 2026-12-29 — Pass 361 Studio generated-apply orchestration docblocks

- Documentation-only increment: why-focused docblocks for the 24 previously undocumented `GuiStudioGeneratedApplyService` methods. Documents the first-apply transaction shape (preconditions incl. upgrade_required/route conflicts persisting FAILED records without live mutation; create-only temp staging; tree validation; same-target backup + rename commit with backup restore on rename failure; post-commit snapshot-persist failure deleting the live tree; registry registration + post-publish verification), generated rollback (global O_EXCL lock with 300s stale, restore re-staging from stored module_files with live-prefix remapping, empty-file-set failure, backup/restore symmetry), exact template/path allowlists, create-only temp writes, compile-keyed snapshot persistence with full module_files for restore, registry normalization/atomic persistence, and schema-versioned NDJSON apply logging. Re-scan: 0 undocumented methods in the file (24 methods). Code diff insertion-only (139 insertions; signature-check clean). Verified: generated first-apply characterization 26/26; `studio-controller-http` PASS; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean; fixer no changes.

## 2026-12-29 — Pass 360 Studio apply-execution/rollback docblocks

- Documentation-only increment: why-focused docblocks for the 13 previously undocumented `GuiStudioApplyExecutionService` methods and 9 previously undocumented `GuiStudioRollbackService` methods. Documents the governed apply sequence (preconditions incl. recomputed hash + publish gate -> already-applied idempotency -> O_EXCL per-snapshot lock with 300s stale recovery -> upfront rollback plan with pre-write backups -> stop-on-first-failure recorded steps -> rollback binding -> APPLIED-only post-publish verification -> persisted record/history, lock always released), honest step semantics (executeArtifactSafely gates/records without direct file mutation; generated staging writes stay in GeneratedApplyService), generated vs generic verification scopes, and rollback confinement (prefix allowlist without canonicalization, binding preflight, reverse-order stop-on-failure, step skips reporting done, regular-file-only deletes, atomic restore requiring existing parent dir). Re-scan: 0 undocumented methods in both files (13 + 9). Code diff insertion-only (166 insertions; signature-check clean). Verified: apply-execution characterization 21/21; rollback characterization 27/27; `studio-controller-http` PASS; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean; fixer no changes.

## 2026-12-29 — Pass 359 Studio approval/snapshot docblocks

- Documentation-only increment: why-focused docblocks for the 14 previously undocumented `GuiStudioApprovalSnapshotService` methods and 7 previously undocumented `GuiStudioSnapshotPersistenceService` methods. Documents approval collapse-to-rejected defaults, blocked/high-risk acknowledgement gates, artifact-sorted content-hash snapshot integrity with self-verification, five-check publish-gate preconditions, simulation-only execution actions (core/BLOCKED block, unmanaged/unsupported skip, precondition forcing) with random non-replay preview UUIDs vs deterministic approval ids, atomic temp+rename snapshot/apply persistence with sanitized filenames, index-projection payloads, 500-event history retention, and idempotent legacy apply-log backfill. Re-scan: 0 undocumented methods in both files (14 + 13). Code diff insertion-only (106 insertions). Verified: approval/snapshot planning characterization probe 28/28; `studio-controller-http` PASS; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean; fixer no changes.

## 2026-12-28 — Pass 276 library/manager composition characterization + extraction (audit closeout)

- Added committed characterization probe `apps/Studio/tests/probe_gui_studio_library_composition.php` (kind-resolution precedence table, library-kind mapping, loadability gating, artifact-types mirror check, manager merge dedupe/core-precedence over seeded package registry, sidebar entries over seeded generated module + enabled/disabled studio apps) and extracted the 6-method composition cluster from `GuiStudioService` (1447 -> 1376 lines) into new `Apps\Studio\Services\GuiStudioLibraryCompositionService` with facade delegates. Compile-plan/library wrappers were already one-line delegates to their owning services; the facade now retains only delegates plus the `applySnapshot` dispatcher by design. All Studio probes (12–37/37 each) and HTTP harness + sbaio-independence suites PASS. Audit A4 closed; CORE-3/CORE-4 remain pending Owner decisions.


## 2026-12-28 — Pass 275 submission/workflow characterization + extraction

- Added committed characterization probe `apps/Studio/tests/probe_gui_studio_module_submission.php` (isolated temp APP_ROOT with seeded generated module/registry/rows; locked hashes for denials/lifecycle/uninstall outcomes, byte-identical rows file after denials proving no partial state, authorized create/update coercion, workflow transition authorization + history actor audit, lifecycle missing-files denial, rollback-lock uninstall denial, audit-log lifecycle events) and extracted the 10-method write cluster from `GuiStudioService` (1760 -> 1447 lines) into new `Apps\Studio\Services\GuiStudioGeneratedModuleSubmissionService` with facade delegates. All prior Studio probes (22–28/28) and the HTTP harness suite still PASS. Remaining facade residue (library/compile wrappers, manager/sidebar composition) recorded in the audit closeout as staged behind a small characterization probe.


## 2026-12-28 — Pass 274 generated-runtime reads characterization + extraction

- Added committed characterization probe `apps/Studio/tests/probe_gui_studio_generated_runtime_reads.php` (isolated temp APP_ROOT with seeded generated module files/registry/stored snapshot/runtime rows; locked normalized hashes for definitions, loaded definition, runtime contract, lifecycle entries, app listing, studio registry apps and dashboards; structural runtime-data search/edit/flash and role/transition cases) and extracted the 38-method read cluster from `GuiStudioService` (2911 -> 1760 lines) into new `Apps\Studio\Services\GuiStudioGeneratedRuntimeReadService` with facade delegates. Submission/write paths stay in the facade pending a submission-fixture characterization probe (recorded in the audit closeout). All prior Studio probes (22–28/28) and the HTTP harness suite still PASS.


## 2026-12-28 — Pass 273 customization/home context characterization + extraction

- Added committed characterization probe `apps/Studio/tests/probe_studio_landing_context.php` (locked normalized hashes for customization landing model, home cards, global library contexts incl. selection, data-contract and dependency-graph contexts) and extracted the 5-method context cluster from `StudioController` (4121 -> 3891 lines) into new `Apps\Studio\Services\StudioLandingContextService` with controller delegates. HTTP harness suite (`studio-controller-http`) still PASS; routes/guards/CSRF unchanged.


## 2026-12-28 — Pass 272 label-designer preview characterization + extraction

- Added committed characterization probe `apps/Studio/tests/probe_studio_label_designer_preview.php` (locked normalized model hashes for default/alias/invalid workspaces, session-flash surface+consume assertions, CSRF presence) and extracted the 4-method label preview cluster from `StudioController` (4488 -> 4121 lines) into new `Apps\Studio\Services\StudioLabelDesignerPreviewModelService` with controller delegates. HTTP harness suite (`studio-controller-http`) still PASS; guards/CSRF/routes unchanged.


## 2026-12-28 — Pass 271 StudioController HTTP harness + theme-model extraction

- Added committed isolated HTTP harness probe `apps/Studio/tests/probe_studio_controller_http_harness.php` (registered as disposable suite `studio-controller-http`): test-only secret-gated router presets authenticated sessions in a temp docroot and dispatches to the real guard/redirect/CSRF enforcement over HTTP via the PHP built-in server — anonymous->login (+intended URL recorded), app_user->ops-dashboard denial and consumer pass, platform_admin pass, disabled-account denial, CSRF valid/invalid (419), redirect helper. Also locks theme preview model + CSS-live-editor options outputs. Extracted the 11-method theme cluster from `StudioController` (4838 -> 4488 lines) into new `Apps\Studio\Services\StudioThemePreviewModelService` with controller delegates; HTTP handling/guards stay in the controller. Credential login itself is out of harness scope (session state is the characterized boundary). Controller touched file brought to fixer-clean (style-only).


## 2026-12-28 — Pass 269 first-apply orchestration characterization + extraction

- Added committed characterization probe `apps/Studio/tests/probe_gui_studio_generated_apply.php` (isolated temp APP_ROOT; upgrade-required/stale-hash/approval denials with no live/temp residue, successful staging+commit with persisted snapshot/registry/apply records and generated-scope verification, duplicate denial, rollback-lock denial, tamper-then-restore rollback with temp cleanup, missing-snapshot denial) and extracted the 24-method orchestration slice from `GuiStudioService` (3679 -> 2911 lines) into new `Apps\Studio\Services\GuiStudioGeneratedApplyService` (mutating only inside safe generated paths; planning/templates/verification/persistence consumed from owning services). Facade delegates preserve all signatures; Pass 264-268 probes (28/28, 23/23, 27/27, 21/21, 25/25), structured-diff probe (22/22) and Pass 260/263 filesystem parities still green.


## 2026-12-28 — Pass 268 file-generation templates characterization + extraction

- Added committed characterization probe `apps/Studio/tests/probe_gui_studio_generated_file_templates.php` (isolated temp APP_ROOT with seeded live styles; locked normalized template hashes for the full module file set + app templates, manifest safety-flag assertions, user-styles preservation cases) and extracted the 11-method template slice from `GuiStudioService` (4118 -> 3679 lines) into new `Apps\Studio\Services\GuiStudioGeneratedFileTemplateService` (pure string generation + read-only live-styles extraction; compile constants mirrored). Facade delegates preserve all signatures; Pass 264–267 probes (28/28, 23/23, 27/27, 21/21), structured-diff probe (22/22) and Pass 260/263 filesystem parities still green.


## 2026-12-28 — Pass 267 governed apply execution characterization + extraction

- Added committed characterization probe `apps/Studio/tests/probe_gui_studio_apply_execution.php` (isolated temp APP_ROOT, seeded files; locked normalized hashes for simulation-mode publish denial, approval-invalid/stale-hash/concurrent-lock precondition denials, partial-failure stop with persisted failed apply record, successful apply + post-publish verification checks, duplicate idempotency, apply->rollback file outcomes) and extracted the 13-method apply engine from `GuiStudioService` (4612 -> 4118 lines) into new `Apps\Studio\Services\GuiStudioApplyExecutionService` (planning/rollback/persistence consumed from their owning services; generated-registry reads moved with verification). Facade delegates preserve all signatures; the zero-caller legacy `executeArtifact` duplicate was deleted after a repo-wide consumer check. Pass 264/265/266 probes (28/28, 23/23, 27/27), structured-diff probe (22/22) and Pass 260/263 filesystem parities still green.


## 2026-12-28 — Pass 266 rollback characterization + extraction

- Added committed characterization probe `apps/Studio/tests/probe_gui_studio_rollback.php` (isolated temp APP_ROOT with seeded files; locked normalized hashes for plan/bind/denials/execution outcomes, backup capture + restore/delete file-state assertions, unsafe-path preflight denial, reverse-order + stop-on-failure semantics) and extracted the 9-method rollback slice from `GuiStudioService` (4897 -> 4612 lines) into new `Apps\Studio\Services\GuiStudioRollbackService` (mutating only via safe-path-confined rollback steps; preview UUIDs via the Pass 264 planning service, history via the Pass 260 persistence service). Facade delegates preserve all signatures; Pass 264/265 probes (28/28, 23/23), structured-diff probe (22/22) and Pass 260/263 filesystem parities still green.


## 2026-12-28 — Pass 265 generated apply-plan characterization + extraction

- Added committed characterization probe `apps/Studio/tests/probe_gui_studio_generated_apply_plan.php` (isolated temp APP_ROOT; locked deterministic plan hashes, invalid/reserved app-key and unsafe-route denials, field normalization/dedupe, artifact types/risks, compile-identity derivation) and extracted the 16-method generated-compilation planning slice from `GuiStudioService` (5159 -> 4897 lines) into new `Apps\Studio\Services\GuiStudioGeneratedApplyPlanService` (planning-only, no file writes; compile constants mirrored). Metadata helpers are called directly on `StudioMetadataService` inside the moved bodies. Facade delegates preserve all signatures; Pass 264 planning probe (28/28), structured-diff probe (22/22) and Pass 260 snapshot filesystem parity still green.


## 2026-12-28 — Pass 264 approval/snapshot planning characterization + extraction

- Added committed characterization probe `apps/Studio/tests/probe_gui_studio_approval_snapshot_planning.php` (locked normalized hashes, approval validation denials, content-derived snapshot-hash recomputation, execution-simulation reasons for create/unsupported/unmanaged/core-blocked artifacts, publish-gate preconditions) and extracted the 14-method planning slice from `GuiStudioService` (5499 -> 5159 lines) into new `Apps\Studio\Services\GuiStudioApprovalSnapshotService` (planning-only, no filesystem persistence; `ARTIFACT_TYPES` alias carried). Facade delegates preserve all signatures; Pass 260 snapshot and Pass 263 package filesystem parity probes still identical; structured-diff probe 22/22.


## 2026-12-28 — Pass 263 package registry extraction (A4)

- Extracted the package export/signing/registry cluster from `GuiStudioService` (5837 -> 5499 lines) into new `Apps\Studio\Services\GuiStudioPackageRegistryService`: exportSnapshotPackage, persistSnapshotPackage (ZIP + HMAC signature), verifyPackageSignature, loadPackageHistory, registry load/persist, registerPackage (dedupe/regenerated entry shape unchanged), enable/disable/setPackageStatus, signing-key handling and slug helper. `readJsonFileSafely` relocated to `GuiStudioSnapshotPersistenceService` (facade delegate kept). `GuiStudioService` keeps same-signature delegates; routes/controllers and the governed Analyze -> Apply -> History workflow are unchanged. Parity: isolated-APP_ROOT package probe (export manifest/artifacts, ZIP+signature persist, VALID -> tamper-INVALID, registry register/dedupe/enable/disable/missing-toggle, history events) byte-identical before/after; Pass 260 snapshot parity probe still identical; structured-diff characterization 22/22; PHPStan OK; CS clean; Studio boundary/capability/core-lock gates PASS.


## 2026-12-28 — Pass 260 snapshot persistence extraction (A4)

- Extracted the snapshot/apply/history persistence cluster from `GuiStudioService` (6128 -> ~5840 lines) into new `Apps\Studio\Services\GuiStudioSnapshotPersistenceService`: persistSnapshot, loadSnapshotRecord/History, recordHistoryEvent, loadHistory, loadApplyHistory/Record, isSnapshotAlreadyApplied, persistApplyRecord, legacy apply-log backfill, and storageAbsolutePath (APPSTUDIO_STORAGE_ROOT carried with the block). `GuiStudioService` keeps same-signature delegates, so routes/controllers and the governed analyze -> diff -> approval -> snapshot -> apply lifecycle are unchanged. Parity: isolated-APP_ROOT filesystem probe (snapshot persist/load, history events, manual + legacy-backfilled apply records) byte-identical before/after; structured-diff characterization probe 22/22; PHPStan OK; CS clean (touched facade fixer-cleaned, style-only); Studio boundary/capability/core-lock gates PASS.


## 2026-12-22 — OH-DEV-INTEGRATION-READINESS-01 reporting milestone consolidation

- Verified the combined unpublished range (49 commits, origin/main 870d9c04..f9a1c474): 208 files, no runtime logs, no credential-bearing paths, no secret-pattern hits.
- At final HEAD: PHPStan [OK]; full architecture gates PASS; layout PASS; reporting and Manufacturing probes PASS (execution 91/91, consumer 19/19, library navigation 14/14, QC report 67/67, print 22/22, PDF 34/34, Production Plans 54/54, Production Entries org selection 39/39, QC submission replay 21/21, QC progress auth+lock 25/25, handoff continuity 27/27).
- Range hygiene finding: trailing whitespace in `apps/Platform/Routes/30_platform_ops_a.php:14,19,25` from an earlier committed route-split change. Non-blocking; not corrected in this consolidation.
- Publication: BLOCKED. No standing push authorization exists in the repository or records; repeated relays stated no push. origin/main is unchanged at 870d9c04 and the branch is a clean fast-forward, but no push was performed.
- Remaining risks: authenticated browser/HTTP qualification and real-identity database qualification are unverified; PHPStan baseline contains include-scope counts for route fragments; several Owner decisions remain (QC progress ownership table, qc_operations access, report visibility policy).


## 2026-12-22 — OH-STUDIO-REPORT-LIBRARY-NAV-01 navigation probe ownership

- The Manufacturing Report Library navigation regression probe lives under Studio tests so it can reference the Studio entry path without creating a Manufacturing→Studio dependency that the boundary gate would (correctly) reject.
- No Studio runtime behavior changed in this increment.


## 2026-12-22 — OH-MFG-QC-REPORT-SOURCE-01 QC Entries approved source

- The approved catalog now resolves three IPM module reports (Production Plans, Production Entries, QC Entries); the QC source uses the module-owned `QcReportDesignerProvider` declared in `plugin.json`.
- Extended the behavioral probe to 91/91: QC provider fields, invalid/reversed/oversized date rejection, organization and user requirements, QC-specific authority markers, and runtime permitted/cross-organization/revoked-permission/disabled-module/restricted-field plus authorized-library visibility.
- Execution path, presentation options, bounds and authorization are unchanged.


## 2026-12-22 — OH-STUDIO-REPORT-LIBRARY-01 authorized report library

- Added `/apps/studio/reports` as the business-user library, plus a link from the run page. The run page's definition list now uses the same authorized library instead of every saved definition.
- `ReportRuntimeService::library()` shares one `resolveReportAuthority()` decision with execution (user, approved source, module activation, declared permission), so unauthorized definitions are omitted entirely rather than disclosed as metadata. Organization membership and field restrictions are still rechecked when a report runs.
- Library rows show title, source, permission and actions: Open, Print (`print=1` auto-opens the browser print dialog) and CSV (CSRF-protected POST). Creating, editing and deleting remain platform-admin authoring only.
- Both IPM sources (Production Plans and Production Entries) are covered by library tests. Column order and print orientation remain saved-presentation driven.
- Verification: execution probe 76/76 (library filtering, metadata-only, anonymous, revoked permission, disabled module, Production Entries entry), consumer probe 19/19, designer 68/68, 99/99, 93/93, Production Plans 54/54, Production Entries org selection 39/39. PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS; style parity 87=87 and 0=0.
- Remaining limitation: live browser/HTTP qualification is unverified (Owner-gated); the Studio System App must be enabled for the consumer route family to exist.


## 2026-12-22 — OH-STUDIO-REPORT-CONSUMER-ACCESS-01 business-user consumption

- Access model before: the saved-report run/print/CSV routes called `guardPlatformAdmin`, so a Manufacturing-authorized non-admin could not consume reports even though the Runtime re-authorizes per report. The authoring routes were (and remain) platform-admin only.
- Change: run/print and CSV export now use a consumer guard that requires only an authenticated session; per-report permission, organization membership, module activation, field/sort allowlists and the row bound are re-evaluated by `ReportRuntimeService` on every execution. Authoring/saving keep the platform-admin guard. CSV remains CSRF-protected and POST-only.
- Fixed a real permission-contract gap: the conventional `app.<app>.access` report permission is not an ACL key. The Runtime now resolves it through the established app-access semantics using the resolved `active_assigned_apps` truth (platform admin admits, tv_display never does), while every other permission key still uses `AclPolicy`.
- New `probe_report_consumer_access.php` 15/15 (consumer vs authoring guards, no platform-admin requirement, runtime re-authorization, POST-only export, no authoring controls in the consumer view, app-access decisions). `probe_execution.php` 70/70; designer probes 68/68, 99/99, 93/93; Production Plans 54/54; Production Entries org selection 39/39. PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS; style parity 87=87 and 0=0.
- Remaining limitations: the consumer route lives in Studio, so the Studio System App must be enabled globally (not assigned to the user, and no authoring access needed). Reporting without Studio installed would require moving the runtime to a Platform-owned engine - a separate architecture decision. Live browser/HTTP qualification remains Owner-gated.


## 2026-12-22 — OH-STUDIO-REPORT-DESIGN-OPTIONS-01 saved presentation options

- Ground truth: the designer already provides column reordering (up/down) and an orientation control, and both persist inside the definition (`layout_configuration.columns`, `presentation_configuration.orientation`). The gap was execution: saved order was discarded (provider order) and orientation was never validated or applied to preview/print.
- `ReportRuntimeService::execute()` now validates orientation (`portrait` default, `landscape` allowed, anything else rejected), returns it as presentation metadata, and projects fields/rows in the saved column order. CSV lines use the same ordered fields, so CSV and print share one authorized dataset and order.
- The run/print view applies the saved orientation through `@page`; old definitions without presentation options default to portrait and provider order.
- Presentation options never affect authorization: permission, module activation, membership, field/sort allowlists and the 500-row bound are evaluated independently.
- `probe_execution.php` now 70/70, covering saved order round-trips, CSV header order, landscape/portrait/default/invalid orientation, and both IPM sources (Production Plans and Production Entries). Existing designer probes 68/68, 99/99, 93/93; Production Plans 54/54; Production Entries org selection 39/39. PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS; style 0=0.
- Remaining limitation: live-browser qualification of the printed orientation is unverified (Owner-gated).


## 2026-12-22 — OH-MFG-PRODUCTION-ENTRIES-REPORT-SOURCE-01 second approved source

- The approved catalog now resolves two IPM module reports (Production Plans and Production Entries); read-only DB check: `sources=2 non_approved=0`, both origin `module_report`.
- Extended the behavioral probe to 63/63 with Production Entries source cases through the authorizing runtime: permitted, cross-organization denial, revoked permission, disabled module and restricted field.
- No change to the P1 designer contract, storage, permissions or execution path.


## 2026-12-21 — OH-STUDIO-UNIVERSAL-REPORT-DESIGNER-VERIFY-01 behavioral verification

- Corrected a demonstrated CSV defect: control-character prefixes (e.g. `\x01=SUM(A1)`) were not neutralized because only the default trim set was inspected. The check now rejects any leading control/space run before a formula trigger.
- Extracted `ReportRuntimeService::csvLines()` so the controller export and its tests share one shaping path.
- `probe_execution.php` now 50/50 with behavioral cases for disabled modules, sort-field tampering, tab/CRLF/control formula prefixes, per-row CSV neutralization, rendered run-view escaping of untrusted values and labels, and definition-persistence safety (runtime/query keys and unsafe report keys rejected by the real validator).
- Existing designer probes 68/68, 99/99, 93/93; Production Plans schedule report 54/54. PHP lint PASS; PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS; style parity 0=0 and 87=87.
- Remaining limitations: real organization/membership data is absent in this environment, so permitted real-identity execution and cross-organization allow/deny with live identities remain unverified; authenticated HTTP is Owner-gated.


## 2026-12-21 — OH-STUDIO-UNIVERSAL-REPORT-DESIGNER-01 real read-only runtime checks

- Fixed a real integration bug found by execution: `ReportRuntimeService` referenced `ProductOrganizationScope` without loading it, which would fatal outside a preloaded request. It now requires the established membership adapter.
- Real read-only evidence in this environment: `org_companies=0`, `org_user_memberships=0`, `users=1`; the two in-window production plans are legacy NULL-owned and correctly excluded by the organization-admitted report.
- Executed with the real membership resolver: user 1 / org 1 → `ok=false`, "You are not a member of this organization." (real denial, not a seam).
- Executed the real IPM provider: org 1 → `ok=true`, 0 rows, window 2026-12-21..2027-01-03; org 0 → `ok=false`, "Organization is required."
- Blocked in this environment: a permitted real-identity case needs at least one organization, one active membership and organization-owned plan data (creating them is a forbidden live DB change). Full real ACL evaluation is also blocked because `AclPolicy::syncRegistry()` performs DDL/DML. Authenticated HTTP remains Owner-gated.
- Verification: probe 39/39; full architecture gates PASS; PHPStan [OK]; layout PASS; diff --check PASS; style parity 0=0.


## 2026-12-21 — OH-STUDIO-UNIVERSAL-REPORT-DESIGNER-01 approved-only view model

- The designer view model now contains approved module reports only: raw table discovery still runs internally (P1 diagnostics, 38 discovered sources in the current database) but is never merged into selectable suites. `viewModelSuites()` makes the exclusion an explicit, tested policy.
- Read-only database-backed check exposed and fixed an integration bug: provider classes were not loaded, so the IPM report was skipped. Module reports can now declare `report_designer_provider_file`, and the catalog loads it before class resolution. Current catalog output: mode `approved_module_reports`, 1 suite, 1 source (`manufacturing.production_plans.next_two_weeks`, permission `workflow.production_plan.approve`), 0 non-approved sources.
- `probe_execution.php` now 39/39, including the approved-only view model and provider-file loading.
- P1 boundary gate PASS (379 invariants); full architecture gates PASS; PHPStan [OK]; layout PASS; diff --check PASS; style parity 11=11.
- Remaining limitation: provider rows, cross-organization isolation with real identities and authenticated HTTP remain unverified.


## 2026-12-21 — OH-STUDIO-UNIVERSAL-REPORT-DESIGNER-01 executed scoping coverage

- Refactored `ReportRuntimeService::execute()` to accept optional test seams for the report declaration, module activity, authorizer, organization membership and provider invocation. Production defaults are unchanged (real catalog, `installed_plugins`, `AclPolicy`, `ProductOrganizationScope`, provider call).
- Added executed database-free cases to `probe_execution.php` (now 37/37): permitted access with field projection and sorting; denied permission with zero provider calls; cross-organization and unresolved membership; restricted field; changed permission on the same saved definition; 600-row input bounded to 500 with truncation disclosure; invalid provider filter; preview/export result parity.
- These execute the service's real decision flow with injected boundaries, not boolean copies. Live database row production and authenticated HTTP remain unverified.
- P1 boundary gate 379 invariants PASS; full architecture gates PASS; PHPStan [OK]; layout PASS; diff --check PASS; style parity 0=0.


## 2026-12-21 — OH-STUDIO-UNIVERSAL-REPORT-DESIGNER-01 executable report runtime

- Ground truth: definitions were file-persisted and validated but preview was placeholder-only, and the source catalog exposed raw DB tables.
- Added `ReportDesignerApprovedReportCatalogService` (manifest-declared module reports with module-owned provider field catalogs, no DB access) merged into the existing P1 source catalog. The P1 authoring contract and its boundary gate remain intact.
- Added `ReportRuntimeService` (Studio runtime, outside the P1 tool directory): resolves the approved report, re-checks module activation, the declared permission for the current user, organization membership, provider availability, field/sort allowlists and a 500-row bound on every execution. Saved definitions never grant access.
- Added `/apps/studio/reports/run` (GET preview/print) and `/apps/studio/reports/export` (POST, CSRF) sharing the same execution path and admin guard.
- IPM pilot: `ProductionPlanReportDesignerProvider` exposes only non-engineering schedule fields from `ProductionPlanScheduleReportService::reportData()` and declares no filters that can escape organization admission.
- Verification: new execution probe 25/25; existing designer probes 68/68, 99/99, 93/93; ProductionPlans schedule report 54/54; PHPStan [OK]; full architecture gates PASS; layout PASS; diff --check PASS.
- Limitations: authorized row production, cross-organization isolation and changed-permission behavior need the live database and remain unverified; authenticated browser qualification is Owner-gated. Raw-table discovery remains as the existing P1 authoring metadata pending a gate revision.


## 2026-12-21 — OH-ARCH-STUDIO-GENERATED-ROUTES-01 generated-module route ownership

- Moved generated-module route registration from the Platform runtime fragment to the Studio-owned `StudioGeneratedModuleRoutes::register()` (`apps/Studio/Routes/generated_module_routes.php`), invoked from `apps/Studio/routes.php`. Platform no longer registers generated-module routes.
- Route methods/paths, handlers, runtime authorization (`AdminToolsAccessService`, `$runtimeCanEdit`) and dynamic `$routePath`/`$runtimePath` derivation are preserved. Studio enablement gates loading, so a disabled Studio registers nothing; Platform keeps its enablement guard for the remaining transitional `/ops` contributions, compatibility redirects and legacy Design Studio bridges.
- Redundant `is_array()` narrowing in the moved code was removed (no behavior change). PHPStan baseline reconciled by relocation: Platform fragment counts reduced and two obsolete entries removed; Studio route registration counts adjusted by one. No new findings suppressed.
- New `probe_generated_module_route_parity.php` 14/14 (registration ownership, six signatures, no Platform registration, authorization markers, enablement). Studio boundary gate now PASSES; the full architecture suite reports `ARCHITECTURE GATES: PASS`. PHP lint PASS; PHPStan [OK]; layout PASS; diff --check PASS; style parity (3=3, Platform debt 1115→647, new files 0).
- Limitation: dynamic route parity requires the live generated definitions and authenticated browser qualification; both remain unverified.


## 2026-12-21 — OH-ARCH-STUDIO-ANALYTICS-MIGRATION-01 analytics ownership

- Moved the six analytics handlers to Studio-owned routes (`apps/Studio/Routes/analytics_routes.php`, registered from `apps/Studio/routes.php`) and the six `analytics*.php` views from `apps/Platform/Views` to `apps/Studio/Views`. Authorization still uses `StudioAuthorizationService::can('orders','view', $context)` with the same context and login behavior.
- Internal analytics links (views and `AnalyticsService` action URLs) now target canonical `/apps/studio/analytics*` routes.
- Platform's `10_generated_modules_runtime.php` no longer references Studio analytics classes or authorization. `/ops/analytics*` remains as compatibility redirects (query preserved) while Studio is enabled, and returns an explicit 503 diagnostic when Studio is disabled. Platform locale keys added in en/ja/ne.
- PHPStan baseline reconciled for the moved lines (Platform fragment counts reduced, Studio route counts +1 for the registration call, AnalyticsService message patterns updated to the new URLs). No baseline entry was added for new findings; the new route class is typed and needs none.
- Verification: PHPStan [OK]; PHP lint PASS; layout PASS; diff check PASS; style parity for existing files and 0 for the new route class; capability, style-registry and focus-parity gates PASS. `check_studio_boundary.sh` still reports remaining Platform→Studio references outside analytics (`10_generated_modules_runtime.php` guarded generated-module/notification block, `20_studio_bridge.php`, `50_platform_ops_c.php` legacy Design Studio family); those were not masked and remain separate ownership decisions.
- Limitation: authenticated browser qualification of the migrated analytics surface remains unverified (Owner-gated).


## 2026-12-20 — OH-ARCH-DOC-NESTED-07 nested Studio documentation (final batch)

- Recount: **7** remaining nested Studio Services/Controllers. Documented all 7 in sorted path order, completing nested Studio coverage.
- Added grounded class headers (Responsibility/Layer/Dependencies/Key Side Effects); documentation only, no executable change.
- Verification: `php -l` 7/7, PHPStan clean, layout gate PASS, `git diff --check` PASS.
- Changed-file style check still reports pre-existing PSR-12 debt (0 header-related hunks); not reformatted per batch scope.
- Remaining inventory after this batch: **0** eligible undocumented nested Studio candidates.


## 2026-12-20 — OH-ARCH-DOC-NESTED-06 nested Studio documentation (batch 3)

- Recount: **27** remaining nested Studio Services/Controllers at batch start. Completed the **next 20** in sorted path order.
- Added grounded class headers (Responsibility/Layer/Dependencies/Key Side Effects); documentation only, no executable change.
- Verification: `php -l` 20/20, PHPStan clean, layout gate PASS, `git diff --check` PASS.
- Changed-file style check still reports pre-existing PSR-12 debt (0 header-related hunks); not reformatted per batch scope.
- Remaining inventory after this batch: **7** nested Studio candidates.


## 2026-12-20 — OH-ARCH-DOC-NESTED-05 nested Studio documentation (batch 2)

- Recount: **47** remaining nested Studio Services/Controllers at batch start. Completed the **next 20** in sorted path order (batch 04 had completed the first 20).
- Added grounded class headers (Responsibility/Layer/Dependencies/Key Side Effects); documentation only, no executable change.
- Verification: `php -l` 20/20, PHPStan clean, layout gate PASS, `git diff --check` PASS.
- Changed-file style check still reports pre-existing PSR-12 debt (0 header-related hunks); not reformatted per batch scope.
- Remaining inventory after this batch: **27** nested Studio candidates.


## 2026-12-20 — OH-ARCH-DOC-NESTED-04 nested Studio documentation (batch 1)

- Recount: **67** undocumented nested Studio Services/Controllers. Completed the **first 20** in sorted path order.
- Added grounded class headers (Responsibility/Layer/Dependencies/Key Side Effects); documentation only, no executable change.
- Verification: `php -l` 20/20, PHPStan clean, layout gate PASS, `git diff --check` PASS.
- Changed-file style check still reports pre-existing PSR-12 debt (0 header-related hunks); not reformatted per batch scope.
- Remaining inventory: **47** nested Studio candidates.


## 2026-12-20 — OH-ARCH-REFACTOR-3C-06 bundle validation and generated identity

- Consolidated `generatedKey()` into `StudioMetadataService` (private facade delegate retained for existing callers).
- Extracted `validateBundle()`, `validateVisualLayoutSchema()` and `visualComponentSchema()` into `StudioValidationService`; `GuiStudioService::validateBundle()` remains a thin public delegate.
- Characterization **66/66** against pinned pre-extraction hashes (validation `c0be75b4…`, generated identity `d8387dbe…`; valid/invalid/contradictory/unsupported/unsafe/fallback/null fixtures, facade equality and determinism).
- Pre-existing array-to-string warning in `validateBundle()` is preserved, not silently altered.
- `verifyPostPublishState()` and the `generated*` cluster unchanged. PHPStan clean; layout gate PASS; diff check PASS.


## 2026-12-20 — OH-ARCH-REFACTOR-3C-05 next-action computation

- Extracted `computeNextBestAction()`, `countBlockedDownstreamTasks()` and `taskBlockingRelationships()` into `StudioNextActionService`; `GuiStudioService::computeNextBestAction()` remains a thin public delegate.
- Characterization **61/61** against the pinned pre-extraction next-action hash (`56df4ae4…`; seven fixtures covering QC/operator roles, blocked chains, empty input, unknown role, minimal entries and two-task pairs; determinism and facade/service equality).
- `validateBundle()`, `verifyPostPublishState()` and the `generated*` cluster unchanged.
- PHPStan clean; layout gate PASS; diff check PASS.


## 2026-12-20 — OH-ARCH-REFACTOR-3C-04 diff view-model projection

- Extracted `buildDiffViewModel()`, `diffSymbol()` and `diffOwnershipFilter()` into `StudioDiffViewModelService`; `GuiStudioService::buildDiffViewModel()` remains a thin delegate. `GuiStudioStructuredDiffService` unchanged.
- Consolidated shared `displayName()` into `StudioMetadataService` with a private facade delegate; projection reuses metadata `riskScore()` and `interpretDrift()`.
- Characterization **56/56** against pinned pre-extraction hashes (view model `9a220298…`, display name `033c1c6f…`; six fixtures incl. malformed/mixed artifacts, ownership and drift presentation, determinism).
- PHPStan clean; layout gate PASS; diff check PASS.


## 2026-12-20 — OH-ARCH-REFACTOR-3C-03b compile-plan extraction

- Extracted `buildCompilePlan()` and its compilation helpers, including the transitive closure (`normalizeArtifact`, `summaryGroups`, `normalizeConflicts`, `compileSnapshot`, `dependencyChecks`, `conflictChecks`, `driftChecks`, `conflictCheck`, `conflictType`, `dependencyCheck`, `diffStatus`, `diffSummary`, `driftStatus`, `driftSummary`, `escalatedRiskLevel`, `hasMissingRequiredDraftDependency`, `hasType`, `isSafeTargetPath`, `ownershipScope`, `riskMeta`, `surfaceArtifactType`, `defaultRiskLevel`) into `StudioCompilePlanService`; `GuiStudioService::buildCompilePlan()` is a thin delegate.
- Shared helpers and constants resolve through `StudioMetadataService` (`ARTIFACT_TYPES`, `GENERATOR_ID`, `TEMPLATE_VERSION`, `riskScore`, naming/taxonomy/identity/classification).
- `normalizeArtifact()` keeps its `APP_ROOT` `is_file()`/`is_dir()` target-existence checks.
- Characterization **45/45** against the pinned pre-extraction compile-plan hash (`0fc055e2…`; four fixtures, 15-key contract, determinism).
- PHPStan clean; layout gate PASS; diff check PASS.


## 2026-12-20 — OH-ARCH-REFACTOR-3C-03a shared metadata helper consolidation

- Moved `studlyPathSegment()`, `artifactId()`, `customizationZone()`, `interpretDrift()` and `targetOwnedByScope()` into `StudioMetadataService`; `GuiStudioService` keeps private delegates for existing callers.
- Consolidated `ARTIFACT_TYPES` in `StudioMetadataService` as the single source; `GuiStudioService` aliases it and `artifactTypes()` is unchanged.
- Extended `probe_studio_metadata_service.php`: **43/43** against pinned pre-extraction hashes (helper payload `aafdf65…`, artifact types `8040db13…`).
- `buildCompilePlan()` extraction and `GENERATOR_ID`/`TEMPLATE_VERSION` remain for 3C-03b.
- PHPStan clean; layout gate PASS; diff check PASS.


## 2026-12-20 — OH-ARCH-REFACTOR-3C-02 project identity and template inference

- Extended `StudioMetadataService` with `studioProjectId()`, `studioDraftId()`, `inferAppTemplate()`, `inferModuleTemplate()` and `inferViewTemplate()`; the private `GuiStudioService` entry points remain thin delegates.
- Extended `probe_studio_metadata_service.php`: **39/39** (explicit and missing draft ids, deterministic fallbacks, app taxonomy, module types, view kinds, facade parity).
- PHPStan clean; layout gate PASS; diff check PASS.


## 2026-12-20 — OH-ARCH-REFACTOR-3C-01 Studio metadata extraction

- Extracted `loadTemplates()`, `studioProjectModel()`, `templateLibrary()` and `draftLifecycle()` plus the private template loader and `TEMPLATE_DIR` into `StudioMetadataService`; `GuiStudioService` keeps thin delegates with unchanged signatures.
- Characterization probe `probe_studio_metadata_service.php`: **15/15** (normal templates, missing files, malformed JSON, facade parity).
- `artifactTypes()`, shared artifact constants and `generated*` methods remain in place.
- PHPStan clean; layout gate PASS; diff check PASS.


## 2026-12-19 — OH-ARCH-DOCBLOCK-2C Studio class documentation

- Added concise class PHPDoc headers (Responsibility, Layer, Dependencies, Key Side Effects) to the 17 undocumented top-level Studio Services/Controllers.
- Recount: 84 undocumented Studio classes total (17 top-level, 67 nested tool services). This batch covers the 17 top-level; the nested 67 are excluded pending separate agreement.
- GuiStudioStructuredDiffService already carries its header; no change.
- Verification: php -l 17/17, PHPStan no errors, layout gate PASS (0 failures), diff --check PASS. cs-check:changed reports pre-existing PSR-12 debt in all 17 legacy files (not introduced here).
- Documentation-only; no runtime change.

## Current Focus

Repository Scanner Search V1 — complete and committed.

## In Progress

None.

## In Progress

- [x] Fix HTTP 500 regression on Engineering Workspace `work.md` viewer: wrapped `WorkTaskParser::parseSupportedTaskLines()` and viewer `require` in try/catch with controlled error output. Commit 6c680fa0.

## Next

- CSS Live Editor tool label indicator: show `work.md` completion (checked/total) in the Studio page header

## Blocked

- None recorded.

## Completed

### Engineering Workspace header links in shared Studio page header
- Created `apps/Studio/Services/StudioWorkspaceRouteMapper.php` — canonical page-route-to-workspace mapping source.
- Modified `apps/Studio/Views/pages/tool_placeholder.php` — computes workspace links from the current request path and renders Overview/Work/Rules/Decisions links in the shared nav bar.
- Added CSS to `apps/Studio/styles/gui_studio.css` — `.gs-tool-nav-start`, `.gs-tool-nav-workspace`, `.gs-tool-nav-ws-link` for right-aligned compact link group.
- Seeded mappings: Studio, Studio/tools/CustomizationStudio, Studio/tools/LocalizationStudio, Studio/tools/LabelDesigner, Studio/tools/ReportDesigner.
- Links only rendered for Platform Admin, only when workspace files exist.
- Uses existing `EngineeringWorkspaceResolver::buildWorkspaceLinks()` — no new viewer, resolver, permission gate, or route.
- No raw filesystem paths exposed in HTML/URLs.
- Validation: PHP lint, `git diff --check`.

### Engineering Workspace `work.md` Checklist Interaction V1 (6c680fa0)

- [x] HTTP 500 fix: try/catch around parser + viewer require degrades to controlled error state
- Created `apps/Studio/Tools/EngineeringWorkspace/Services/WorkTaskParser.php` — parses `- [ ]`/`- [x]` lines with fenced code block exclusion, provides `parseSupportedTaskLines()`, `findTaskByOrdinal()`, `toggleTaskLine()`, `fingerprint()`.
- Added POST route `/apps/studio/engineering-workspaces/toggle-work-item` in `apps/Studio/routes.php`.
- Added controller handler `engineeringWorkspaceToggleWorkItem()` in `apps/Studio/Controllers/StudioController.php` — full validation (CSRF, fingerprint, ordinal, line hash, document type, target state, authorization), reuses `EngineeringWorkspaceResolver::writeWithFingerprint` for atomic write, redirect with session flash for success/error/stale.
- Updated `apps/Studio/Tools/EngineeringWorkspace/Views/viewer.php` — flash messages for toggle success/error/stale with "Reload Current Document" link; work.md view mode renders interactive checkboxes via JS (disabled checkbox replacement + form submit); no-JS fallback `<details>` form with task ordinal select and target state checkbox.
- Updated controller `engineeringWorkspaceViewer()` — passes `work_tasks`, `toggle_success`, `toggle_error`, `toggle_stale` to view model.
- Created `apps/Studio/tests/probe_work_toggle.php` — 59 assertions covering parser, fenced code, find, toggle (both directions), same-state rejection, invalid ordinal, extra whitespace, fingerprint stability, integration with canonical write path.
- Validation: probe_work_toggle 59/59 pass, probe_engineering_workspace_editing 26/26 pass, probe_route_mapper 23/23 pass, probe_engineering_workspace_contract 334/334 pass, probe_developer_strip_context 30/30 pass, PHP lint 4/4 files, `check_studio_boundary.sh` PASS, `check_studio_enforcement_readiness.sh` PASS, `git diff --check` PASS.

### Phase 2: Expand workspace links to Studio home + owner-backed pages
- Modified `apps/Studio/Views/pages/home.php` — added workspace links (Overview/Work/Rules/Decisions) in the hero section, uses `StudioWorkspaceRouteMapper` + `EngineeringWorkspaceResolver`, Platform Admin only.
- Added CSS `.gs-home-ew-links` to `apps/Studio/styles/gui_studio.css` — compact link group with accent colors and hover state in the home hero layout.
- Modified `public/views/layouts/admin-wrapper-open.php` — added workspace link rendering for owner-backed pages using inline URL-to-workspace mapping.
- Fixed `StudioWorkspaceRouteMapper` prefix matching — `/apps/studio` now exact-match only.
- Created `apps/Studio/tests/probe_route_mapper.php` — 23 route resolution tests.

## Evidence

- No verification evidence recorded yet.
