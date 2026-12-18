# Planner Handoff — Code Quality Tracks (Architecture, Comments/Indexing, Large-File Refactoring)

**Date:** 2026-12-19 JST  
**Baseline:** `78496542` (`main` synced with `origin/main`)  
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
- **Preserved Owner-gated HOLDs (do not idle on these):** Authenticated-runtime UI verification (`docs/active/owner-hold-authenticated-runtime-verification.md`), SBAIO D-01–D-04, owner CSS (leave unchanged).
- **Uncommitted noise (do not commit):** 5 runtime/cache files (`storage/db_config.php`, `storage/logs/app-lifecycle-dedupe.json`, `storage/logs/app-lifecycle.log`, `storage/logs/php-error.log`, `vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ufm.json`).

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
1. **Batch 3A (READY NOW — agreed):** Extract `GuiStudioService.php` **Slice A** (14 pure-transform methods, lines 65–1150: `mapStructuredEditorPayload` … `validateMigrationPlanOverride`, plus cohesive helpers `structuredFieldMap/ViewMap/NavigationMap/AdapterName`, `stableJson`, `buildFieldDownstreamMap`, `generatedKey`, `displayName`, `normalizeVisualLayout`) into `Apps\Studio\Services\GuiStudioStructuredDiffService`.
   - External callers: only `apps/Studio/Routes/gui_studio_routes.php` (+ `decodeStructuredBundlePayload` in `StudioController.php`).
   - Reverse `self::` calls from rest of `GuiStudioService`: **0**.
   - Keep thin delegating wrappers in `GuiStudioService`; leave routes/controller untouched in phase 1.
   - Verification: characterization output-equality probe before/after, `php -l`, `composer analyse` (no new baseline regressions), `check_repo_layout.sh`.
2. **Batch 3B (after 3A):** Split `apps/Platform/routes.php` (3,635 lines) into domain-scoped route files required from `routes.php` (zero URL changes).
3. **Batch 3C:** Extract remaining cohesive slices of `GuiStudioService.php` (project/template/draft metadata next; `generated*` 33-method cluster last because `routes.php`, `DashboardAggregatorService`, and `StudioViewIntrospectionService` call into it and `generatedKey` has 72 internal calls).
4. **Batch 3D:** Next-tier services/controllers (`StyleComplianceScannerService.php`, `MaterialManagementService.php`, `UserDashboardAssignmentService.php`, `RoleDashboardsController.php`).

## Recommended Relay Execution Order

1. **Batch 3A** (`GuiStudioStructuredDiffService` extraction — already agreed)
2. **Batch 2A** (`apps/Manufacturing` 24 docblock headers — independent, zero conflict)
3. **Batch 1A + 1B** (7 root scratch files audit/move + `apps/Procurement/AGENTS.md`)
4. **Batch 2B** (SBAIO/Hospitality/Shell/Platform 22 docblock headers)
5. **Batch 1C + 1D** (`apps/Generated` 5 `INVESTIGATE` traces + `ARCHITECTURE.md` boundary note)
6. **Batch 3B → 2C → 3C → 3D**

## Per-Batch Verification & Report Format

Every Worker batch must run:
- `PATH="/opt/homebrew/bin:$PATH" php -l` on touched files
- Targeted probe / PHPUnit test for behavior touched (disposable DB via `PHP_BIN=/Applications/ServBay/bin/php` when DB-backed)
- `bash scripts/architecture/check_repo_layout.sh`
- `composer analyse` (no new PHPStan regressions)
- Close with the 4-line **Sync Pulse**: (1) local HEAD + pushed status, (2) files/scope changed, (3) exact verification output, (4) next 2 unblocked batches + open HOLDs.
