# Architecture Audit — 2026-12-28 (Pass 251)

Full-resume architecture audit across Core, independent Apps
(Manufacturing, HR, Catalog, SBAIO, Procurement, Hospitality, Shell,
Platform), shared masters, cross-App access, service ownership,
organization isolation, transactions, navigation/registration,
duplication/obsolete paths, and oversized files. Evidence is from
executed scans of the current tree; prior ownership records were
reused and corrected where code disagreed.

## Findings (severity-ordered)

### A1 — Shell reads Manufacturing tables directly (Medium, partially corrected)

`OperatorKpiFeedService` (fully delegated by Pass 253 — no DB access remains in the class) queried `production_entries`,
`production_plans`, `part_material_map`, `materials`,
`material_ledger`, `material_reservations` directly for site-wide
KPI tiles. **Corrected (Pass 251):** waste + material-shortage
metrics now delegate to the new Manufacturing-owned
`ProductionKpiReadService` (verbatim SQL preserved).

Also corrected (Pass 252): `buildZairyoInsights` shortage queries moved verbatim into `ProductionKpiReadService::materialShortageInsights()`; the Shell composer now only shapes display items (zero `material_ledger` references remain in that composer). Pass 254 completed the composer: orders/parts/overstock/waste/dispatch insight queries also moved verbatim into `ProductionKpiReadService` — the composer now contains zero DB access and only shapes display/trend data. Pass 253 completed the KPI feed itself: orders/critical-parts/overstock/dispatch-problem counts also delegate to ProductionKpiReadService (verbatim SQL; the overstock dead first query was dropped as behavior-identical).

Passes 255 delegated PartPlan queued-plan checks, DailyOrderChart sources, and RecentActivity entity summaries (Manufacturing via ProductionKpiReadService, Procurement via new ProcurementRecentReadService; injected-fetcher test paths preserved). Pass 256 completed the remaining named surfaces: OperatorSurfaceComposer dispatch-bundle queries (products/focus/destinations/defaults/detail) moved verbatim into new DispatchEntries `DispatchBundleReadService`; critical-parts/zairyo detail queries into ProductionKpiReadService; WorkEntryComposer loaders (products via Catalog `optionsForScope`, machines via `machineOptionsForScope`, materials via `MaterialManagementService::listMaterialOptions`, pending/open entries, delay plans, open orders via ProductionKpiReadService) and save-path product/machine lookups via Catalog/Manufacturing contracts; defect-report persistence extracted to `QcEntryRecordingService::recordDefectReport`. Remaining Shell direct reads (documented pattern, staged): operator
composers (`OperatorDashboardInsightsComposer`,
`OperatorRecentActivityComposer`, `OperatorSurfaceComposer`,
`OperatorPartPlanComposer`, `WorkEntryComposer`,
`OperatorDailyOrderChartComposer`, `DataExchangeService`,
`Shell/routes.php`) query Manufacturing tables under admitted
operator scopes. The Manufacturing `OperatorLayerAdapters` are the
intended contract for scoped reads; migrating every composer is a
large staged program, not a single increment. Risk today is
mitigated by scope predicates at each site (admission suites PASS
170/170 historically). Classification: architectural debt, not a
demonstrated authorization defect.

### A2 — Core demo seed service writes HR/SBAIO tables (Medium, corrected Pass 277)

`app/Services/SbaioWorkbookDemoSeedService.php` (Core, ~1370 lines)
inserts directly into HR-owned (`sbaio_staff`, schedules,
holidays, leave, attendance) and SBAIO-owned (salary rates,
payroll profiles, sales, expenses, timecard approvals) tables. No
static callers found in `app/`, `apps/`, `plugins/`, `public/`
(likely invoked dynamically by demo tooling). Root cause: demo
seeding grew in Core instead of owning Apps. Proposed correction
(**CORE-3**, needs Core authorization): relocate seeding to the
owning Apps (HR demo seed using HR write paths; SBAIO seed for
SBAIO tables) or delete if the demo path is obsolete. Until then
the file is inert (no callers) but misplaced.

### A3 — Duplicated HR screen authorization helper (Low, corrected)

`visibleOrganizationIds()` was copy-pasted into Staff, Attendance
and Leave controllers (Pass 239), each with inline admin detection.
**Corrected (Pass 251):** consolidated into
`StaffingAvailabilityReadService::visibleOrganizationIdsForUser()`
(+ shared `isPlatformAdminUser`); controllers delegate. Behavior
identical (disposable suites green).

### A4 — Oversized files / extraction candidates (Low, bounded extractions complete; remainder staged)

Pass 257 additionally extracted the material coverage/demand calculation block (~1350 lines) from `MaterialManagementService` into new `MaterialCoverageCalculationService` (verbatim SQL/math; old class delegates, shared helpers/constants carried with the block and repointed). Pass 258 extracted its scope-resolution cluster (`scopeForUser`, `emptyScope`, read-only scope shaping/state, `scopeFiltersForTable`) into new `UserScopeResolutionService` with delegates preserving every signature; parity asserted in the `sbaio-independence` suite (real resolveUserContext scope/visibility checks run before and after). Pass 259 extracted the path-classification cluster (`normalizeModuleKey`, `tokensForPath`, `moduleForPath`, `appForPath`, dashboard/platform/supervisory/QC-execution path gates, `canAccessAssignedApp`, enabled-app lookup, and the `MODULE_SYNONYMS`/`PATH_*_RULES` constants) into new `UserPathClassificationService` with same-signature delegates; parity asserted in the `sbaio-independence` suite (reflection-level path/token/module checks plus real `routeAccessDecision` denials, run before and after). The permission-audit builders were evaluated for the same increment but pull a 45-method closure through the access-defaults/normalizer helpers; they remain staged behind an access-defaults extraction rather than moving a cross-cutting closure. Pass 260 extracted the `GuiStudioService` snapshot/apply/history persistence cluster (`persistSnapshot`, snapshot/history loaders, `recordHistoryEvent`, apply-record persistence + legacy apply-log backfill, `storageAbsolutePath`) verbatim into new `GuiStudioSnapshotPersistenceService` with facade delegates preserved; an isolated-`APP_ROOT` filesystem parity probe produced byte-identical normalized output before and after (the touched facade was also brought to fixer-clean, style-only). Pass 261 extracted the access-defaults/normalization cluster (33 methods: account/dashboard normalization, profile/permission context normalization incl. admin-only and leader-token denials, default-bundle composition, suggested role defaults, assigned/default-app resolution incl. governance registry chain, token helpers; plus 17 constant tables) into new `UserAccessDefaultsService` with same-signature delegates; parity asserted in the `sbaio-independence` suite (normalization, token helpers, profile composition, cross-functional grants, and permission-denial cases run before and after). This removes the 45-method closure blocker for the permission-audit builders. Pass 262 extracted the permission-audit construction block (15 builders/helpers + 17 audit-local constant tables) verbatim into new `UserPermissionAuditService`, consuming defaults from `UserAccessDefaultsService` and module-visibility reads from `UserScopeResolutionService` (the `moduleVisibilityForUser` read moved there as the peer of `scopeForUser`); same-signature delegates preserved. Parity asserted in the `sbaio-independence` suite (audit trace structure/authority/visibility, operator-view normalization, token filtering denials by account type, module-visibility read) before and after. Pass 263 extracted the `GuiStudioService` package export/signing/registry cluster (17 methods) into new `GuiStudioPackageRegistryService` and relocated `readJsonFileSafely` to `GuiStudioSnapshotPersistenceService`; an isolated-`APP_ROOT` package parity probe (export, ZIP+signature persist, VALID->tamper-INVALID verification, registry register/dedupe/enable/disable) produced identical normalized output before and after, and the Pass 260 snapshot parity probe still matches. Pass 264 characterized and extracted the `GuiStudioService` approval/snapshot planning slice (14 methods: approval payload build/validation denials, integrity-hashed snapshot construction, publish-gate preconditions, execution simulation actions/reasons) into new `GuiStudioApprovalSnapshotService` behind a new committed characterization probe (`probe_gui_studio_approval_snapshot_planning`, 28/28 incl. locked hashes, content-derived snapshot-hash recomputation, and facade-vs-direct parity); Pass 260/263 filesystem parity probes still identical. Pass 265 characterized and extracted generated compilation planning (`buildGeneratedApplyPlan` + context/artifact builders, route/live-path safety, field normalization) into new `GuiStudioGeneratedApplyPlanService` behind a committed isolated-root probe (`probe_gui_studio_generated_apply_plan`, 23/23 incl. locked deterministic plan hashes, invalid/reserved-key and unsafe-route denials, facade-vs-direct parity). Pass 266 characterized and extracted rollback planning/execution (`buildRollbackPlan`, reverse-order `executeRollback` with safe-path preflight and stop-on-failure, delete/restore steps, apply binding) into new `GuiStudioRollbackService` behind a committed isolated-root probe (`probe_gui_studio_rollback`, 27/27 incl. locked hashes, backup capture/restore file outcomes, unsafe-path denials, facade-vs-direct parity on reseeded fixtures). Pass 267 characterized governed apply execution with isolated fixtures (successful apply, publish/approval/stale-hash/lock validation denials, partial-failure stop with persisted failed record, duplicate-apply idempotency, apply->rollback chain) and extracted the engine (transaction, safe artifact execution, post-publish verification, locks, generated-registry reads) into new `GuiStudioApplyExecutionService` behind a committed probe (`probe_gui_studio_apply_execution`, 21/21); the zero-caller legacy `executeArtifact` duplicate was removed. Pass 268 characterized and extracted the generated file templates (module file set, routes/navigation/styles/controller/provider/view/locales, user-styles preservation) into new `GuiStudioGeneratedFileTemplateService` behind a committed isolated-root probe (`probe_gui_studio_generated_file_templates`, 25/25). Pass 269 characterized and extracted first-apply orchestration (temp-tree staging/validation, live commit/backup, snapshot persistence, registry versioning, generated rollback restoration, approval/hash/upgrade/duplicate denials) into new `GuiStudioGeneratedApplyService` behind a committed isolated-root probe (`probe_gui_studio_generated_apply`, 26/26). Pass 270 characterized lifecycle writes against the disposable `sbaio-independence` database (create/update/status/list/save incl. self-deactivation, last-active-admin and demotion guards, workspace-key validation-before-write) and extracted them (19 methods) into new `UserLifecycleWriteService` with same-signature delegates; the five dashboard/landing compatibility predicates were widened to public facade APIs consumed by the lifecycle service. Pass 271 built an isolated HTTP/session harness for `StudioController` (test-only secret-gated router + PHP built-in server against the disposable DB; anonymous/app-user/platform-admin/disabled session authorization, intended-URL recording, CSRF pass/419 denial, redirect helper) and extracted the theme preview model cluster (11 methods) into new `StudioThemePreviewModelService` behind it (`probe_studio_controller_http_harness`, registered as suite `studio-controller-http`). Pass 272 characterized and extracted the label-designer preview model builder (workspace alias resolution, session-flash consumption, discovery/readiness/dry-run composition) into new `StudioLabelDesignerPreviewModelService` behind a committed probe (`probe_studio_label_designer_preview`, 12/12). Pass 273 characterized and extracted the customization/home context builders (landing model, home cards, global library, data-contract and dependency-graph contexts) into new `StudioLandingContextService` behind a committed probe (`probe_studio_landing_context`, 14/14). Pass 274 characterized and extracted generated-runtime reads (38 methods: definitions, definition loading, runtime data/contract/workflow/SLA, lifecycle entries, app listing, studio registry, dashboard aggregation) into new `GuiStudioGeneratedRuntimeReadService` behind a committed isolated-root probe (`probe_gui_studio_generated_runtime_reads`, 26/26). Pass 275 characterized and extracted the submission/workflow write cluster (module submission handling, workflow transitions, row persistence, lifecycle enable/disable/uninstall with audit logging) into new `GuiStudioGeneratedModuleSubmissionService` behind a committed isolated-fixture probe (`probe_gui_studio_module_submission`, 37/37, incl. denial atomicity: rejected submissions leave the rows file byte-identical). Pass 276 characterized and extracted the remaining library/manager composition logic (artifact-kind resolution, library kinds, loadable gating, manager merge, admin sidebar entries) into new `GuiStudioLibraryCompositionService` behind a committed isolated-fixture probe (`probe_gui_studio_library_composition`, 13/13). Largest production files now: `UserDashboardAssignmentService` (~4610 after extraction; lifecycle write paths remain staged),
Studio GUI service/controller/view (~4800–6100), `ProductionOperationService`
(3764 pre-extraction), `MaterialManagementService` (2718),
`ProcurementOverviewService` (2651). **Corrected (Pass 251):**
plant-performance aggregates extracted from
`ProductionOperationService` into `ProductionKpiReadService`
(behavior probe-covered by `plant-performance` suite). Remaining
extractions are staged candidates, not defects; no churn-only
splits performed. **Closeout (Pass 263):** all bounded, probe-coverable clusters identified by this audit have been extracted with before/after parity (Passes 251, 257–263). The files that remain oversized — `GuiStudioService` generated-module compile/apply/rollback execution and file-generation templates, `StudioController` tool-page handlers, and `UserDashboardAssignmentService` lifecycle write paths (`saveFromInput` family) — Rollback planning/execution was subsequently characterized and extracted (Pass 266). Rollback planning/execution (Pass 266), governed apply execution (Pass 267) and file-generation templates (Pass 268) have since been characterized and extracted. Lifecycle writes were subsequently characterized and extracted (Pass 270). The `StudioController` HTTP/session harness now exists (Pass 271) and label-designer/customization/home builders were extracted behind it (Passes 272–273); generated-runtime reads and dashboard aggregation followed (Pass 274). **Audit closeout:** A4's identified extraction candidates are resolved with before/after parity. Submission/workflow writes were subsequently characterized and extracted (Pass 275). Library/manager composition was subsequently characterized and extracted (Pass 276); compile-plan/library wrappers were already one-line delegates to their owning services. The facade now holds only compatibility delegates plus the `applySnapshot` mode dispatcher by design — no further extraction is warranted without a new demonstrated need (no cosmetic splits). **Audit closeout:** every finding in this audit is resolved or carries a precise recorded dependency: A1 delegated (documented residual pattern), A3 corrected, A4 bounded extractions complete (Passes 251, 257–276), A6 informational; A2/CORE-3 and A5/CORE-4 remain pending specific Owner decisions with proposals preserved. `StudioController` handler HTTP/responses stay in the controller by design. `GuiStudioService` generated-app first-apply orchestration (`applyGeneratedSnapshot` temp-tree staging/validation/live swap) likewise remains staged behind isolated-filesystem apply fixtures. A4 is therefore closed as an audit finding with those staged candidates carried as documented follow-ups.

### A5 — Obsolete Core SupplyModel bridge (Low, corrected Pass 278)

`app/Core/SupplyModel.php` is a documented compatibility alias to
Manufacturing's `Plugins\Supply\Services\SupplyModel` with **no
live callers** (grep-verified). Proposed correction (**CORE-4**,
needs Core authorization): delete the bridge (or keep as documented
legacy). No runtime impact expected either way.

### A6 — Dual plan-state model (Informational)

Production plans carry operational `status` (Draft/Planned/
InProgress/Hold/Completed/Cancelled via confined surface) and
workflow `workflow_state` (registry transitions). The confined
surface writes operational status only (pre-existing design,
Passes 222–245); workflow_state advances only via workflow
transitions. Documented residual duality; no demonstrated defect.

### Verified-clean areas (no findings)

- Cross-App master writes: Procurement→Manufacturing stock via
  owning posting boundary; QRCode→Catalog reads via contract;
  SBAIO→HR reads via contract (zero direct queries, Pass 234);
  Manufacturing→SBAIO runtime references zero.
- Organization isolation: HR org dimension + fail-closed writes
  (Passes 239–241); Catalog foreign-org label denial; operator
  scope admission suites.
- Registration: manifest alignment probe PASS; HR/Catalog apps
  discovered + enabled via governed registry paths.
- Core coupling: only documented bridges (SupplyModel A5,
  ManufacturingPostPersistHelper — corrected Pass 238) plus
  generic platform engines (workflow/entity/audit) that are
  legitimately Core.

## Post-audit structural increments (Clean Physical and Logical Architecture milestone)

- **Pass 308 (stranded fallback feature):** the pinned setup-evidence section existed only in the Shell legacy fallback twin `apps/Shell/Views/operator/production.php`, shadowed by the Manufacturing contribution view for assigned users, so the prepared `setup_evidence` projection never rendered. Section ported verbatim into the Manufacturing primary template; its probe repointed (15/15).
- **Shell twin retirement (staged, per-probe):** `production`/`materials`/`processing`/`fulfillment` twins in `apps/Shell/Views/operator/` are fallback-only duplicates (Manufacturing contribution views are primary). **Pass 311:** materials + production twins retired (materials localized-error ported; leader-intake assertion updated to the primary briefing contract with baseline-identical 2 pre-existing failures; both composer fallbacks repointed; twins deleted). **Twin program complete:** all four Shell operator twins (processing 309, fulfillment 310, materials+production 311) are retired; operator focus views have a single Manufacturing-owned source with composer fallbacks pointing at the same files. **Pass 310:** fulfillment twin retired — bundle-fallback/Action-column/label hunks ported to the primary, dispatch contract repointed and its stale unavailable-action assertion updated (32/32), preparation contract repointed (22/23 baseline-identical), composer fallback repointed, Shell twin deleted. **Pass 309:** processing twin retired — its lane-gating/return-context hunks (absent from the primary, which called the service directly in-view) ported to the Manufacturing primary, both processing probes repointed (scope probe at its 30/35 pre-existing baseline, redirect probe 21/21), composer fallback repointed, Shell twin deleted. Fallback paths in `OperatorDashboardComposer` must move to the Manufacturing files (or be removed with an `is_file` guard) in the same increment as deletion. No mass moves without per-probe parity.

## Milestone closeout — Clean Physical and Logical Architecture (Passes 308–311 + closeout)

- **Corrected:** Shell operator twin program retired (processing 309, fulfillment 310, materials+production 311) with stranded features ported to Manufacturing primaries first (setup evidence 308, processing lane gating 309, fulfillment bundle fallback/Action 310, materials localized errors 311); composer fallbacks repointed to the single Manufacturing-owned source per focus view; affected probes repointed with baseline-identical results.
- **Retained deliberately:** Catalog inheritance shims in Manufacturing `modules/Products` (40 consumer files; mass namespace migration is churn without demonstrated need — staged), `apps/Generated` Studio runtime workspace (intentional generated-module root), A1 residual Shell-composer scoped reads (documented staged program; admission suites green), oversized Studio/Base files (audit-closed staged candidates).
- **LabelDesigner boundary gate (remediated Pass 312):** the 26 baseline failures traced to the Pass 272 extraction — preview-model logic now lives in the extracted service, so gate string-checks repointed from `StudioController` to the actual owning service (same needles, truthful labels; controller delegation checks retained), and the service relocated from `apps/Studio/Services` to `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerPreviewModelService.php` (namespace follows siblings; consumers/probes/bootstrap-probe updated). Gate PASS (1142 invariants); boundary enforcement preserved, no assertion deleted.
- **No database ownership changes, no Core changes, no mass moves.** Runtime loading re-verified per increment (served-bootstrap-loading 35/35; served pages via production loader).

## Catalog namespace migration + structural refinement — milestone closeout (Passes 312–329)

- **LabelDesigner gate remediated (312):** 26 baseline failures -> PASS (1142 invariants); preview-model service relocated under `Tools/LabelDesigner/Services`, gate assertions repointed to the actual owner, none deleted.
- **A1 import ownership (313–319):** DataExchange identity lookups delegated (313); daily-orders (315), production-daily (316), attendance (317), and timecard (318) import writes delegated to owning services with verbatim semantics; `mfg.dispatch_manifest` import **disabled** (319) because its direct inserts allowed caller-supplied `Dispatched` status bypassing governed preparation/release — executor refuses even legacy stored definitions, export preserved, guidance localized. Governed dispatch restrictions intact.
- **Catalog shim migration complete (314–329):** all runtime consumers migrated in coherent batches (Shell routes/Studio, DailyOrders, DispatchEntries, QCEntries, Machines, ProductionEntries, ProductionPlans/Queue/MoldRevision, Products internals, app-level services/controllers, tests); final runtime refs (PartDetail lazy require, Manufacturing bootstrap, ScanAdmission, MoldOwnership) repointed; three `Plugins\\Products` shim files deleted after zero-consumer verification (class refs, explicit includes, bootstrap registration, routes/manifests, dynamic refs, tests — remaining mentions are intentional absence assertions). Genuine Manufacturing-owned `Plugins\\Products` extension classes (Part360, molds, scan admission) retained. Migration caught and fixed one live regression in-pass (MoldOwnership same-directory require → served 500 on Parts Detail, repointed before publish; production-loader verification per batch).
- **Baseline failures preserved & documented (not regressions):** leader-plan-intake (2), dispatch-adapter-isolation, machine-availability, processing-scope (5), preparation contract (1), mold ipm014/ownership singletons — each worktree/stash-verified identical at pre-batch baselines during its batch.
- **No remaining independently eligible structural corrections:** remaining items are recorded decisions/environment gates (below), not demonstrated defects. No cosmetic moves, mass renames, or repeated audits performed.

## Baseline-failure resolution (Pass 330)

- Leader-plan-intake + machine-availability: real defect fixed in `MachineAvailabilityReadService` (`setup` was in both unavailable and affirmative lists).
- Dispatch-adapter isolation + plant-performance (Pass 305): fixture timezone hardening (explicit app-today timestamps).
- Machine-availability adapter count, processing-scope, preparation contract, mold singletons: stale probe expectations updated to current contracts (row-derived evidence design; qc_status leader boundary `9b0a081e`; delegated route mutations; Pass 256 read-service extraction; deliberately activated guarded revision routes). Authorization/org/lifecycle enforcement preserved in every updated assertion. All named suites green.

## Structural refinement milestone — TECHNICALLY COMPLETE at `bf0f427c` (2026-12-28)

- Closed on the reported verification evidence: twin retirement (308–311), LabelDesigner gate remediation (312), A1 import delegation/dispatch-disable (313–319), Catalog shim migration + deletion (320–329), and documented baseline-failure resolution (330: setup-state availability defect fixed in the owning service; fixture/assertion contract updates with enforcement preserved). Production-loader checks (`served-bootstrap-loading` 35/35 per increment), affected authenticated-page verification, and baseline comparisons are recorded per pass in the umbrella brief and Manufacturing work log.
- Retained queue (unchanged, recorded once): tablet viewport and served-demo mutation acceptance (environment), Materials zero-reorder semantics (product decision), exception responsible-role semantics (decision candidate), `sbaio_*` rename (separate authorization), trigger-based Accounting (trigger unmet). Owner acceptance remains separate from this technical completion.

## Repository layout investigation (Pass 332)

- Studio `Tests`/`tests`: single directory (same inode; git tracks lowercase `tests/` only) — gate false positive fixed via inode comparison; genuinely distinct case-variant directories still warn/fail as before.
- Locale drift: `app/locales/en_US.php` has zero consumers (active catalogs in `app/Locale/`), but it is Core territory — consolidation/deletion stays Core-gated (Track 1F).
- Platform/shared overlap: `platform/` (PSR-4 governed engines), `shared/` (PSR-4 foundation), `apps/Platform` (app), and `apps/Shared` (bundle app) are four distinct namespaces/purposes with live consumers each — lexical overlap only; no correction without an architecture decision.
- Deptrac: not installed in project or global bins — environment limitation, gate warns as before.

## Pending specific decisions

- **CORE-3:** relocate/delete `SbaioWorkbookDemoSeedService` (Core file). **Implemented Pass 277** under `OWNER-DEC-20261228T135224Z-CORE34`: workbook parsing + HR-table seeding in `Apps\Hr\Services\HrWorkbookDemoSeedService`, SBAIO money/timecard seeding in `Apps\SBAIO\Services\SbaioWorkbookDemoSeedService`; Core file removed; disposable suite `sbaio-workbook-demo-seed` PASS (missing-workbook parity, empty-seed safety, full minimal-XLSX seed execution).
- **CORE-4:** delete obsolete Core `SupplyModel` bridge. **Implemented Pass 278** under `OWNER-DEC-20261228T135224Z-CORE34`: bridge deleted after verifying zero `App\Core\SupplyModel` consumers (all consumers import the Manufacturing-owned `Plugins\Supply\Services\SupplyModel`); supply transaction/concurrency suites PASS before and after. Corrective Pass 279: the bridge's bootstrap `require_once` in `public/index.php` (its only remaining consumer hook, missed by class-reference scans) was removed after the served site began returning 500s; served root now 302s to login and login renders 200.
- Previously recorded: `sbaio_*` rename (separate authorization),
  Accounting extraction (trigger-based), tablet viewport
  (environment), served-demo mutation acceptance (environment).
