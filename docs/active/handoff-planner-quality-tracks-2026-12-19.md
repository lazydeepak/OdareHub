# Planner Handoff — Code Quality Tracks (Architecture, Comments/Indexing, Large-File Refactoring)

**Date:** 2026-12-19 JST  
**Baseline:** `a3383db3` (Batch 3A landed; `dbd637db` created this handoff doc)  
**Protocol:** `docs/active/planner-worker-partnership-flow.md` (`Discuss → Agree → Implement`, Always-Working rule, 4-line Sync Pulse per batch)  
**Scope:** 3 tracks executed in small, verified, reversible batches.

## Verified Environment & Guardrails

- **Hard-gated (explicit Owner approval required):** Core (`app/`), Auth/ACL or tenant-isolation changes, production DB/migrations/data writes, destructive deletes, and unapproved pushes.
- **Archive, don't delete** for repo docs and legacy files.
- **`vendor/` is tracked in git:** Do NOT run `composer require --dev` for Deptrac, PHPMD, or Rector without explicit approval (avoid `vendor/` churn). Prefer standalone PHARs or Homebrew packages if adding them later.
- **Already installed & working:**
  - Project (`vendor/bin/`): `phpstan` (`^2.4`, level 5, PHP 8.5, `phpstan-baseline.neon`), `phpunit` (`^13.1`), `php-cs-fixer` (`^3.95`), `php-parse`.
  - Global: `php` (`/opt/homebrew/bin/php`), `composer`, `shellcheck`, `gitleaks`, `ctags` (BSD variant, not Universal Ctags), `ruff`, `rg`, `jq`, `sqlite3`, `mysql`.
  - Linux CI (`.github/workflows/cloud.yml`): `ubuntu-24.04`, PHP 8.5, `composer validate/install`, full `php -l`, PHPStan, PHPUnit, ShellCheck, deployment readiness, and `check_repo_layout.sh` (wired in `78496542`).
  - Not installed yet: `deptrac`, `phpmd`, `rector`, `phpdoc`, `phpcs`, `eslint`, `stylelint`, `semgrep`.
- **Recent pushed milestones:**
  - `a337ac67` — Procurement `ownedOperatorRequests` fix (43/43 PASS)
  - `e912c8c6` — Planner–Worker partnership flow & `docs/CURRENT.md` pointer
  - `204e1cc7` — Manufacturing `LedgerMutationService::post` replace-mode fix (19/19 PASS)
  - `c53c9e6b` — Updated `docs/active/handoff-dev-followups-2026-12-18.md`
  - `62e1612f` — `OH-SETUP-BOOTSTRAP-AUDIT-01` Core setup/bootstrap branding & i18n (full ServBay suite: 11 suites, 0 failures)
  - `54dca372` — Track #1 kickoff: `scripts/architecture/check_repo_layout.sh` + starter `deptrac.yaml`
  - `78496542` — Wired `check_repo_layout.sh` into `.github/workflows/cloud.yml` + tracked case-fold duplicate check (`git ls-files`: 0 tracked duplicates)
  - `a3383db3` — Batch 3A complete: extracted `GuiStudioStructuredDiffService` (1,456 lines) from `GuiStudioService.php` (`-1,246` lines), added `probe_gui_studio_structured_diff_extraction.php` (168 lines), and updated `phpstan-baseline.neon`
- **Preserved Owner-gated HOLDs (do not idle on these):** Authenticated-runtime UI verification (`docs/active/owner-hold-authenticated-runtime-verification.md`), SBAIO D-01–D-04, owner CSS (leave unchanged).
- **Uncommitted noise (do not commit):** `storage/logs/app-lifecycle-dedupe.json`.

## Track 1 — Code Architecture & File/Folder Structure

**Status:** Guardrail wired (`54dca372`, `78496542`). `check_repo_layout.sh` passes with **12 known-debt warnings, 0 failures**.

**Remaining work (ordered safest → gated):**
1. **Batch 1A (fast-track, non-Core):** Audit references for the 7 loose root files (`test.png`, `test_db_conn.php`, `test_db_conn_fixed.php`, `test_safe_loading.php`, `verify-experience-layout.php`, `verify_implementation.sh`, `verify_studio_css_implementation.php`) and move unreferenced ones to `scripts/` or `docs/history/scratch/`.
2. **Batch 1B (fast-track, non-Core):** Add concise `apps/Procurement/AGENTS.md` (only active business app missing one).
3. **Batch 1C (read-only trace):** Inspect references for the 5 `INVESTIGATE` entries flagged by `check_generated_apps_archive_candidates.sh` (`inventory_app/parts_master`, `inventory_app/stock_entries`, `manufacturing_app/production_plan`, `manufacturing_studio/assemblyentries_studio`, `manufacturing_studio/manufacturing_studio`) to classify archive candidates vs. active dependencies.
4. **Batch 1D (documentation clarity):** Document exact boundary between top-level `platform/`/`shared/` vs. `apps/Platform/`/`apps/Shared/` in `ARCHITECTURE.md` (and update stale `"Susankhya"` description in `composer.json` when convenient).
5. **Batch 1E (optional, Owner decision):** Install standalone `deptrac` PHAR/Homebrew binary and baseline legacy couplings (e.g., Core → `Plugins\Base` bridges) before enforcing `deptrac.yaml` in CI.
6. **Batch 1F (Core-gated):** Consolidate `app/locales/en_US.php` into `app/Locale/` only with explicit Owner Core approval. Note: `apps/Studio/tests` is the sole tracked case variant (47 files; `Tests` is a macOS alias) — standardize only if desired and coordinated with CI/references.

## Track 2 — Codeblock Comments & Indexing

**Baseline:** Across **539** Services and Controllers (`app`, `apps`, `platform`, `shared`), **450 (83.5%)** have at least one `/**` docblock; **89** have none:
- `apps/Studio`: **25** *(hold until Track 3 Slice A lands so headers don't move twice)*
- `apps/Manufacturing`: **24** *(independent, ready immediately)*
- `apps/SBAIO`: **9**
- `apps/Generated`: **9** *(skip — generated code)*
- `app/Services`: **9** *(Core-locked — requires approval)*
- `apps/Hospitality`: **5**
- `apps/Shell`: **4**
- `apps/Platform`: **4**

**Standard:** Short class-level PHPDoc header (`Responsibility`, `Layer`, `Dependencies`, `Key Side Effects/DB Writes`) + public-method docblocks on Services/Controllers. Skip filler comments on trivial getters/setters. Validate with existing `composer analyse` (PHPStan) and `composer cs-check:changed` (PHP-CS-Fixer).

**Ordered batches:**
1. **Batch 2A (fast-track):** `apps/Manufacturing` (24 files)
2. **Batch 2B (fast-track):** `apps/SBAIO` (9) + `apps/Hospitality` (5) + `apps/Shell` (4) + `apps/Platform` (4)
3. **Batch 2C (after Track 3 Slice A):** `apps/Studio` (25 files, plus newly extracted `GuiStudioStructuredDiffService`)
4. **Optional indexing upgrade:** Install `universal-ctags` (replacing macOS BSD `ctags`) or `phpDocumentor` outside `vendor/` for fast symbol/API indexing.

## Track 3 — Refactoring Large Files

**Baseline:** **2,058** PHP files (`app`, `apps`, `platform`, `shared`, `plugins`): **69 files ≥ 1,000 lines**, **114 files 500–999 lines**, **204 files 300–499 lines**.

**Largest non-locale targets (in priority order):**
- `apps/Studio/Services/GuiStudioService.php` (**8,697 lines**, 241 methods: 79 public, 162 non-public)
- `plugins/Base/Services/UserDashboardAssignmentService.php` (**7,000 lines**)
- `apps/Studio/Views/gui_studio.php` (**4,792 lines**)
- `apps/Studio/Controllers/StudioController.php` (**4,722 lines**)
- `apps/Studio/Tools/ReportDesigner/Views/index.php` (**4,629 lines**)
- `apps/Studio/Tools/CustomizationStudio/Diagnose/StyleCompliance/Services/StyleComplianceScannerService.php` (**4,203 lines**)
- `plugins/Base/Controllers/RoleDashboardsController.php` (**3,801 lines**)
- `apps/Platform/routes.php` (**3,635 lines**)
- `app/AppManager/Controllers/SetupController.php` (**2,901 lines**, *Core-locked*)
- `apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php` (**2,713 lines**)
- `apps/Studio/Routes/gui_studio_routes.php` (**2,607 lines**)

**Note:** `app/Locale/{en,ne,ja}.php` (6,953–7,077 lines) are pure translation data maps; leave intact unless splitting by domain becomes necessary.

**Ordered batches (facade pattern + characterization probe first):**
1. **Batch 3A (DONE — `a3383db3`):** Extracted `GuiStudioStructuredDiffService.php` (1,456 lines) from `GuiStudioService.php` (`-1,246` lines), added `probe_gui_studio_structured_diff_extraction.php` (168 lines), and updated `phpstan-baseline.neon`.
2. **Batch 3B (READY):** Split `apps/Platform/routes.php` (3,635 lines) into domain-scoped route files required from `routes.php` (zero URL changes).
3. **Batch 3C:** Extract remaining cohesive slices of `GuiStudioService.php` (project/template/draft metadata next; `generated*` 33-method cluster last because `routes.php`, `DashboardAggregatorService`, and `StudioViewIntrospectionService` call into it and `generatedKey` has 72 internal calls).
4. **Batch 3D:** Next-tier services/controllers (`StyleComplianceScannerService.php`, `MaterialManagementService.php`, `UserDashboardAssignmentService.php`, `RoleDashboardsController.php`).

## Recommended Relay Execution Order

1. **Batch 2A** (`apps/Manufacturing` 24 docblock headers — independent, zero conflict)
2. **Batch 1A + 1B** (7 root scratch files audit/move + `apps/Procurement/AGENTS.md`)
3. **Batch 2C** (`apps/Studio` 25 docblock headers + new `GuiStudioStructuredDiffService` — unblocked now that 3A landed)
4. **Batch 2B** (SBAIO/Hospitality/Shell/Platform 22 docblock headers)
5. **Batch 1C + 1D** (`apps/Generated` 5 `INVESTIGATE` traces + `ARCHITECTURE.md` boundary note)
6. **Batch 3B → 3C → 3D**

## Per-Batch Verification & Report Format

Every Worker batch must run:
- `PATH="/opt/homebrew/bin:$PATH" php -l` on touched files
- Targeted probe / PHPUnit test for behavior touched (disposable DB via `PHP_BIN=/Applications/ServBay/bin/php` when DB-backed)
- `bash scripts/architecture/check_repo_layout.sh`
- `composer analyse` (no new PHPStan regressions)
- Close with the 4-line **Sync Pulse**: (1) local HEAD + pushed status, (2) files/scope changed, (3) exact verification output, (4) next 2 unblocked batches + open HOLDs.

## OH-PHPSTAN-BASELINE-01 assignment (Relay 8d953317, 2026-12-30, recorded before implementation)

Planner assignment accepted under standing delegation `OWNER-DELEGATION-20261228T172053Z` (verified in register): restore trustworthy PHPStan analysis with safeguards — do NOT regenerate the entire baseline blindly. Scope: (1) remove stale entries for deleted paths after verifying ownership/relocation; (2) investigate the pathless `count: 1315` entry and recover its intended scope where evidence allows; (3) capture diagnostics and classify newly surfaced errors by file/identifier/cause; (4) distinguish inherited framework typing limitations from genuine defects/recent regressions; (5) rebaseline only verified existing technical debt with narrow path-specific entries; (6) preserve existing baseline restrictions, no broad ignores/disabled rules/lowered levels; (7) report genuine defects separately with exact locations and a bounded correction proposal. Acceptance: `composer analyse` exits 0 if all remaining diagnostics are justified; baseline changes traceable to measured diagnostics; no unclassified errors suppressed; a new unrelated diagnostic still fails analysis; served-bootstrap-loading 35/35 and relevant gates pass; production code and Core unchanged.

Relocation verification (pre-implementation): `app/Services/SbaioWorkbookDemoSeedService.php` deleted (CORE-3 relocation; successor `apps/Hr/Services/HrWorkbookDemoSeedService.php` exists); `apps/SBAIO/modules/{Attendance,Leave,Schedules,Staff}/routes.php` deleted (successors under `apps/Hr/modules/{Attendance,Leave,Schedules,Staff}/routes.php` exist); `apps/Manufacturing/modules/Products/Services/ProductCreationService.php` deleted with no same-name successor (Products services restructured to Part* services).

## Results (recorded after execution below)

## OH-PHPSTAN-BASELINE-01 results (Pass 438, 2026-12-30)

Method (no blind regeneration): (1) verified stale-path deletions via git history — `SbaioWorkbookDemoSeedService` deleted in CORE-3/Pass 277 (successor `apps/Hr/Services/HrWorkbookDemoSeedService.php`), `ProductCreationService` deleted in Pass 329 shim cleanup (no same-name successor; Products services restructured), SBAIO Attendance/Leave/Schedules/Staff routes relocated to `apps/Hr/modules/.../routes.php` — and removed the 12 stale entries; (2) recovered the pathless entry's intent: `count: 1315` on `Variable $router might not be defined` was a global catch-all for the inherited-scope routes pattern — replaced by narrow per-file `variable.undefined` entries measured from current diagnostics (35 `$router` + 7 `$view` + 4 conditional `$staffOrganizationId` occurrences in the delta set); (3) captured all diagnostics surfaced by the repaired baseline (366 identifier lines) and classified them (below) before any rebaselining; (4) rebuilt the baseline as narrow path-specific entries covering exactly the classified diagnostics (paths relativized), excluding the genuine defect.

Classification of the 366 surfaced diagnostics (316 parsed by identifier + 50 `ignore.unmatched` from drifted patterns): `method.unused` 161, `variable.undefined` 46, `nullCoalesce.offset` 42, `classConstant.unused` 15, `function.alreadyNarrowedType` 10, `argument.type` 9, `ignore.count` 7, `notIdentical.alwaysTrue` 6, `return.type` 4, `parameter.notFound` 2 (stale PHPDoc), `arrayValues.list` 2, `identical.alwaysFalse` 2, `return.phpDocType` 2, small singles, and `ignore.unmatched` 50 (old entries whose message patterns drifted — removed). All are pre-existing debt classes already baselined elsewhere in the file (dead private methods/constants, inherited-scope route variables, always-true narrowings, phpdoc shape drift). One diagnostic in a Pass 432-436 file: `OperatorSurfaceComposer` notIdentical.alwaysTrue (benign narrowing, pre-existing code). No other recent-file diagnostics.

**Genuine defect found (NOT baselined, reported separately):** `plugins/Base/Services/UserLifecycleWriteService.php:439` and `:459` call `self::appDisplayLabel()` which does not exist in that class — on the incompatible-default-app validation path this throws an engine `Error` instead of the intended `InvalidArgumentException`. The method exists as `UserAccessDefaultsService::appDisplayLabel()` (public, line 744) with a private delegate in `UserDashboardAssignmentService` (line 2300). Smallest correction proposal (not applied — production code unchanged per assignment bounds): replace the two `self::appDisplayLabel(` calls with `UserAccessDefaultsService::appDisplayLabel(` (same namespace, already used in the file). This is a two-line, no-behavior-change fix suitable for a follow-up assignment.

Result: `vendor/bin/phpstan analyse` (composer analyse) now reports exactly **2 errors** — both the defect above — exit 1 honestly, instead of the previous invalid-configuration exit. Negative test: a temporary probe file calling an undefined function in an analysed path failed analysis as required (file removed after the test); no broad ignores added, level/rules unchanged (phpstan.neon untouched). Baseline diff is confined to `phpstan-baseline.neon` (1079 entries; +1488/-1415 lines vs the drifted original: stale/drifted entries removed, per-file entries for the classified diagnostics). served-bootstrap-loading 35/35 PASS; business-module-contract gate PASS. Production code and Core unchanged. Technical acceptance pending Planner review; the `appDisplayLabel` correction is proposed as the smallest follow-up.

## Label-resolution fix assignment (Relay 99a2e16c, 2026-12-30, recorded before implementation)

"Fix UserLifecycleWriteService label resolution." Scope: verify the two reported calls at UserLifecycleWriteService.php:439/:459; confirm UserAccessDefaultsService::appDisplayLabel() is the correct existing public contract; replace the invalid calls with the owning service reference; verify incompatible default-app selection raises the intended InvalidArgumentException; verify valid selections and existing lifecycle authorization remain unchanged. Acceptance: composer analyse exits 0; no new baseline ignores; relevant user lifecycle/access tests pass; served-bootstrap-loading 35/35; production changes limited to the demonstrated defect. Authority: standing delegation OWNER-DELEGATION-20261228T172053Z (verified in register). Results recorded below when executed.

## Label-resolution fix results (Pass 439, 2026-12-30)

Fix (2 lines, `plugins/Base/Services/UserLifecycleWriteService.php`): line 439 `self::appDisplayLabel(...)` -> `UserAccessDefaultsService::appDisplayLabel(...)`; line 459 likewise. Verified contract: `UserAccessDefaultsService::appDisplayLabel(string)` is public static in the same namespace (Plugins\Base\Services), already used throughout the file; the same-named private delegate in UserDashboardAssignmentService confirms the intended target.

Functional verification (disposable staged env + seed, session actor = seeded platform admin, target = seeded operator, canonical Production/my_work profile requiring default app Manufacturing):
- Incompatible selection (`default_app=sbaio` manual against canonical Manufacturing): raises intended `InvalidArgumentException` — message: "Cannot save: profile `Production Worker Execution` requires default app `Manufacturing`, but current default app is `SBAIO` for access authority `App User`." Both fixed callsites execute (default-app label + required-app label). Pre-fix this path threw an engine `Error` (undefined method).
- Valid compatible save (`default_app=manufacturing`): completes without exception and persists `default_app='manufacturing'` — lifecycle authorization/save behavior otherwise unchanged (probe RESULT PASS).

Checks: `php -l` clean; `composer analyse` (`vendor/bin/phpstan analyse --no-progress --memory-limit=2G`) exits **0** `[OK] No errors` with **no new baseline ignores** (baseline untouched this pass); served-bootstrap-loading 35/35 PASS; business-module-contract gate PASS; progress check PASS. No dedicated user-lifecycle suite exists in the targeted runners (searched registry/Tests) — the functional probe above is the lifecycle evidence. Production changes limited to the two defect lines; no Core/schema/permission/deployment changes. Staged env torn down. Technical acceptance pending Planner review; Owner acceptance separate.

## Planner technical acceptance — Pass 439 (Relay a156f38a, 2026-12-30)

Planner technically accepted Pass 439 (commit 8318e337) on reported evidence; Owner acceptance remains separate. The two-line correction is justified; PHPStan exits 0 without additional suppressions. Functional regression evidence (incompatible-selection InvalidArgumentException with both labels; valid save persists) and the narrow baseline repair history (Pass 438) are preserved above. Do not repeat the completed analysis or add unrelated refactoring.
