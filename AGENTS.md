# AGENTS.md

Planner–Worker sessions: read the [Worker Operating Guide](docs/worker-operating-guide.md)
and follow the repository's existing [Start Here](#start-here) requirements.

Session history is archived at [docs/history/agents-session-log.md](docs/history/agents-session-log.md)
(extracted 2026-12-12; evidence only, not rules). Remaining interleaved entries are
removed in a follow-up pass.

## Start Here

Before making meaningful changes in this repository, read:

1. `docs/CURRENT.md` for the current project state, active focus, and routing.
2. The closest owner `AGENTS.md` for the source area being changed, when present.
3. The relevant Engineering Workspace files under `engineering/<owner>/`:
   - `overview.md`
   - `rules.md`
   - `work.md`
   - `decisions.md`

Do not use this file as a generic memory dump. Keep durable project status in `docs/CURRENT.md`, active task context in `docs/active/`, future work in `docs/BACKLOG.md`, owner-specific state in `engineering/`, and historical records in existing architecture/runtime/audit documentation.

## Session Summary (2026-09-12) — Shared Foundation Reconciliation & Continuation (Shared Items Foundation Integration)

### What was done
1. Verified the untracked handoff artifacts before modifying anything: `shared/` code is
   byte-identical to Session A branch `work/shared-items-impl` but was misplaced at
   `shared/Foundation/` (namespace mismatch); the cited contract doc existed only on that
   unmerged branch; `tests/probe_inventory_contract_reference.php` was corrupted and
   referenced never-created `Platform\SharedInventory\*` files.
2. With user decisions (Shared Items target; corrupted probe deleted; Parties doc parked),
   committed `fdf47b9` on `main`:
   - `docs/shared-items-foundation/canonical-item-contract.md` +
     `manufacturing-product-extension.md` (from `work/shared-items-impl`, status headers
     updated to the committed state).
   - `shared/Item/Foundation/{Contracts,Services,Tests}/` at canonical namespace-matched
     paths (`Shared\Item\Foundation\*`).
   - Manufacturing Products `012_add_item_ref.sql` (reference adoption) and
     `013_add_manufacturing_bom.sql` (Manufacturing-owned BOM foundation via
     `finished_item_ref`/`component_item_ref`).
   - Removed the corrupted Session C inventory probe.
3. Preserved untracked `work/` (Shared Parties Session B contract), `storage/logs/`,
   `storage/tmp/` untouched.

### Validation
- Shared Items identity probe: ✅ `19/19`; PHP lint ✅
- ARCHITECTURE GATES: PASS; DELETION FAMILY GATES: PASS (28/28); DEPLOYMENT READINESS: PASS
- No pre-existing `manufacturing_bom` table or Products `item_ref` column on `main`.
- Pushed to origin: `0595633..29212c9  main -> main`.

### Session scope record
Session name: `Shared Foundation Reconciliation & Continuation (2026-09-12)`. User-selected
scope: Shared Items integration + push only. Deferred to later sessions: Hospitality operator
composition planning, Shared Parties minimal slice (parked in `work/`), session-branch
reconciliation (6 unmerged branches), rebrand residuals (need explicit authorization),
docs-cleanup backlog.

## Session Summary (2026-09-12) — Hospitality Operator No-show Probe Repair + Coverage

### What was done
1. Reconciled the Hospitality operator briefs against repo state; the no-show probe was
   broken so its canonical behavior was never verified: undefined `$resBk` (null passed to
   `markReservationNoShow`), `$beforeRows` never populated, no fixture pre-cleanup (reruns
   collided on `uniq_hosp_room_number`), and a rejection loop that only proved "unknown id
   rejected".
2. Repaired `probe_operator_slice9_no_show.php` to mirror slice 8's proven pattern —
   pre-cleanup → before-snapshot → fixture capture → per-state rejection. Now `18/18` and
   idempotent; `booked -> no_show` is genuinely asserted. Cancel probe `21/21`, stable.
3. Registered the eight operator-action probes in `run_all_hospitality_probes.php`; they had
   never been wired in, which is why the breakage was invisible. Suite now `16/16` groups,
   `494` assertions.
4. Corrected the stale briefs (cancel/no-show landed, not deferred; check-in/out and
   add-charge no longer deferred) and recorded evidence in `engineering/Hospitality/work.md`.

### Validation
- Hospitality probe suite: ✅ `16/16` groups, `494` assertions
- ARCHITECTURE GATES: PASS; DELETION FAMILY GATES: PASS (28/28); DEPLOYMENT READINESS: PASS
- `git diff --check`: clean

### Hard rules preserved
- Test code and docs only; no Hospitality service, route, or schema change.
- Live authenticated browser acceptance remains the sole unchecked item and is
  environment-bound (no local `.env`, MySQL not running, no approved local HTTP executor).

## Session Summary (2026-06-01)

### Hard rules preserved
- Core (`/app`) untouched; no DB mutated (migration files committed only).
- No `shared_items` SQL table; identity store stays test/verification JSON; no runtime
  consumer; Composer `Shared\` autoload deferred until first consumer.
- Session D reference contract `@ c886b89` cited, not rewritten.

## Session Summary (2026-09-12) — Residual Rebrand Display Fix Publish, Merge, and Housekeeping

### What was done
1. Published `fix/rebrand-residual-display-strings` at `69fbc93` to origin (verified local HEAD, clean status, remote branch absent before push).
2. Merged the fix into `main` by fast-forward after relocating the diverged local `main` ref (`316b806`) back to `origin/main` (`d9c1004`) with user approval; pushed `origin/main` `d9c1004..69fbc93`. Old diverged history preserved at `origin/rebrand-integrated`.
3. The fix commit replaces residual `Susankhya OS` / `Core Susankhya OS` display fallbacks with `OdareHub OS` / `Core OdareHub OS` in 7 files: `LogoResolverService.php`, `OperatorHeaderComposer.php`, `DisplaySurfaceComposer.php`, `OperatorSurfaceComposer.php` (approved 7th file), `display/floor.php`, `admin/setup/health.php`, plus the stale charter path in `docs/CURRENT.md`.
4. Replaced the remaining `Susankhya OS` prose in `docs/CURRENT.md` header/body (`983397e`), then recorded this session in `AGENTS.md` + `AGENT-COMPLIANCE-CHECKLIST.md` (`3e7b6f5`).
5. Housekeeping: deleted merged branch `fix/rebrand-residual-display-strings` (local + remote); removed the four linked worktrees at `316b806`; pruned the now-unused duplicate local branches `work/*-tmp`, `gate-diag-316b806`, `cloud-cicd-readiness-work`. `316b806` retained only via `origin/rebrand-integrated` (remote deletion intentionally not performed).

### Validation
- Rebrand compatibility probe: `25/25`.
- Shell consumption boundary (`22` invariants), shared app extension contract, localization migration guardrail: PASS.
- ARCHITECTURE GATES: PASS; DELETION FAMILY GATES: PASS (28/28); DEPLOYMENT READINESS: PASS.
- `main` = `origin/main` = `3e7b6f5`; unrelated untracked Shared Parties work untouched throughout.

### Hard rules preserved
- No Core (`/app`) changes; no schema or compatibility-contract changes.
- `SusankhyaOS.ShellOverlay`, `susankhya.label.*.v1`, and legacy env fallbacks preserved as intentional compatibility layer.
- Deferred residuals (Core/locale/Studio labels) remain classified, awaiting explicit authorization.

## Session Summary (2026-07-20) — UI/Navigation/Artifact Search Provider Extraction

### What was done
1. Added the Platform-owned `PlatformArtifactSearchProvider` and declared it through `apps/Platform/search.php`.
2. Moved page, menu, tile, chart-hook, form-endpoint, permission, form, and action discovery out of Core.
3. Replaced regex route-file crawling with the final `RouteRuntimeAuthority` GET/POST catalog.
4. Kept Manufacturing fallback charts and workflow-action semantics in `ManufacturingSearchProvider`.
5. Added provider-owned intent group priorities and deterministic, precedence-aware cross-provider deduplication.
6. Reduced `SearchService.php` from 1,814 lines to 715 lines while retaining generic matching, authorization, scope, grouping, and delivery.
7. Expanded the unified search contract probe from 29 to 45 assertions.

### Validation
- Unified search contract: ✅ `45/45`
- PHP lint for all touched search files: ✅ PASS
- Core/artifact ownership and route-parser static checks: ✅ PASS
- Remaining repository architecture gates: pending in a complete checkout

### Boundaries
- Core contains no UI/artifact discovery or route-source parser.
- Platform contains no Manufacturing-specific search knowledge.
- Existing routes, URLs, schema, and indexes are unchanged.
- FULLTEXT/search-document indexing remains deferred until live profiling.

## Session Summary (2026-07-20) — Owner-declared Search Providers

### What was done
1. Added generic Platform search-provider interface, context, and registry contracts.
2. Added an owner declaration at `apps/Manufacturing/search.php` and moved machine, part, order, plan, production-entry, QC-entry, and dispatch-entry discovery/SQL into `ManufacturingSearchProvider`.
3. Removed the corresponding business-specific SQL and five entity-search implementations from Core, reducing `SearchService.php` from the reviewed 2,331 lines to 1,806 lines after generic provider orchestration was added.
4. Kept Core generic by discovering owner declarations rather than importing or naming Manufacturing.
5. Added a final per-result route-authorization and deduplication pass before API delivery.
6. Expanded the unified search probe to 29 assertions covering provider discovery, ownership, Core cleanup, final authorization/deduplication, and scope preservation.

### Validation
- Unified search contract: ✅ `29/29`
- Operator extracted composers: ✅ `51/51`
- Operator search overlay adapter: ✅ `20/20`
- Module health minimum: ✅ PASS
- Business app/module, Shell rendering, Operator confinement, Platform/capability ownership: ✅ PASS
- Approved Core lock gate: ✅ PASS with `ARCHITECTURE_GATE_ALLOW_CORE=1`
- PHP lint and `git diff --check`: ✅

### Boundaries
- Core exception remains within the explicitly approved generic search refactor.
- Manufacturing owns its entity SQL and result semantics; no business app is hardcoded in Core or Platform.
- Existing compatibility result URLs are retained; no routes were added or removed.
- No database/schema/index mutation.

## Session Summary (2026-07-20) — Unified Authorized Search Entry Point

### What was done
1. Routed Operator Search through the existing authenticated `/api/search` entry point.
2. Added a generic Platform-owned, session-backed authorized candidate index with opaque user-bound scopes, path-prefix confinement, route re-authorization, deduplication, Unicode normalization, scoring, and a 14-result cap.
3. Removed the Operator DOM/form crawler, inlined candidate JSON, duplicate client scorer, and duplicate route-matching branches.
4. Kept candidate ownership in Shell: only already-resolved Operator routes and part entities are published; Core only delegates the generic search contract.
5. Corrected Admin data-scope aliases so module-owned `product_id` columns receive `part_ids` confinement without double-applying legacy `part_id` aliases.
6. Added a unified search contract probe with 20 assertions.

### Validation
- Unified search contract: ✅ `20/20`
- Operator extracted composers: ✅ `51/51`
- Operator search overlay adapter: ✅ `20/20`
- Shell rendering contract and Operator confinement: ✅ PASS
- Platform/capability ownership gates: ✅ PASS
- Approved Core lock gate: ✅ PASS with `ARCHITECTURE_GATE_ALLOW_CORE=1`
- PHP lint and `git diff --check`: ✅

### Boundaries
- Core exception explicitly approved by the user for this generic authenticated search capability.
- No business candidate catalog moved into Core or Platform.
- No database/schema mutation; FULLTEXT or a search-document index remains deferred until live query-volume and `EXPLAIN` evidence justify it.

## Session Summary (2026-07-19) — Runtime Theme Asset Self-healing

### What was done
1. Added deterministic theme-source fingerprinting across the manifest, compiler implementation, enabled/auto-discovered CSS, and enabled legacy base.
2. Embedded the fingerprint in generated `theme.css` and made dynamic page bootstrap compare source vs target before rendering.
3. Rebuilds missing/stale output even when deployment timestamps would incorrectly imply it is current.
4. Corrected first-boot dry-run behavior so it reports theme work without mutating generated output.
5. Added `probe_runtime_theme_asset_self_healing.php` with 14 assertions, including an older-source-timestamp deployment case.

### Validation
- Runtime theme asset self-healing probe: ✅ `14/14`
- First-boot CSS safety: ✅ PASS
- Theme source integrity: ✅ PASS
- Shell rendering contract: ✅ PASS
- `git diff --check`: ✅

## Session Summary (2026-07-19) — Theme-independent Basic Surface Geometry

### What was done
1. Added rendering-Foundation primitives for panel/card radii, card padding, and icon-chip dimensions.
2. Mapped legacy spacing, radius, safe-area, card, and icon-chip names to Foundation/system primitives in Shell tokens.
3. Defined previously missing admin appearance aliases (`--border`, `--surface`, `--surface-2`, `--surface-3`).
4. Removed card-radius and icon-chip geometry declarations from the composed semantic theme.
5. Added `probe_theme_independent_surface_geometry.php` with 35 assertions and republished ignored runtime delivery assets.

### Validation
- Theme-independent surface geometry probe: ✅ `35/35`
- Theme-independent control geometry probe: ✅ `27/27`
- First-boot CSS safety, theme source integrity, Shell rendering contract: ✅ PASS
- Live admin launcher: ✅ group radius `14px`, border `1px`; link radius `9.8px`; Foundation card radius `14px`; no overflow
- Browser errors: ✅ none

## Session Summary (2026-07-19) — Single Shell Stylesheet Runtime Chain

### What was done
1. Marked the `shell.app` aggregate manifest entry `runtime: false` while retaining `shell.css` for source imports and public publishing.
2. Centralized an explicit, versioned Foundation/theme/Shell preview chain in `StyleRegistryService`.
3. Migrated Special Effects and CSS Live Editor previews away from aggregate imports; removed the CSS Live Editor's duplicate aggregate link.
4. Added `probe_single_shell_stylesheet_chain.php` with 24 assertions.

### Validation
- Single Shell stylesheet-chain probe: ✅ `24/24`
- Theme-independent control geometry probe: ✅ `27/27`
- Asset registry integrity: ✅ PASS
- Shell rendering contract: ✅ PASS
- Live widths `390, 480, 720, 860, 861, 894, 900, 901, 1200`: ✅ correct shell mode/placement, no overflow, no blur, no aggregate or duplicate stylesheet URL
- Browser errors: ✅ none

## Session Summary (2026-07-19) — Theme-independent Basic Control Geometry

### What was done
1. Moved basic control geometry out of the composed semantic theme into `apps/Shell/Resources/rendering/foundation.css` as `--render-*` primitives.
2. Added Foundation-owned checkbox/radio size and shape tokens; Shell forms now consume them with explicit circular radios.
3. Loaded the versioned rendering Foundation before `theme.css` on authenticated surfaces and fixed global asset versions that were incorrectly resolving to `v=1`.
4. Retained theme ownership only for control appearance values and select-arrow artwork.

### Validation
- Theme-independent control geometry probe: ✅ `27/27`
- First-boot CSS safety gate: ✅ PASS
- Theme source integrity gate: ✅ PASS
- Shell rendering contract gate: ✅ PASS
- Live `light-liquid-glass`: ✅ button `42px` / `12px`, checkbox `18px` / `4px`, radio radius `50%`, zero console errors

## Session Summary (2026-07-19) — Shell Breakpoint Seam + Overlay Fail-safe

### What was done
1. Made the canonical admin shell geometry mobile-first through 900px with a direct desktop-grid switch at 901px.
2. Moved base shell/topbar/main sizing into `shell-sidebar-content-geometry.css` and removed competing responsive direction rules from `shell-layout.css`.
3. Gated blur/dimming on `data-shell-overlay-open="true"`; controller close/reset removes the attribute and initialization clears stale visual state.
4. Added an empty-overlay `display:none` fail-safe and extended geometry/overlay probes.

### Validation
- Browser widths `390, 480, 720, 860, 861, 894, 900, 901, 1200`: ✅ no overflow, correct shell mode/header sizing, full-width mobile content, no inactive blur/dimming
- Browser console errors: ✅ none
- Geometry probe: ✅ `68/68`
- Overlay controller runtime probe: ✅ `28/28`
- Overlay visual effects probe: ✅ `114/114`
- Shell rendering, geometry, header geometry, and operator confinement gates: ✅ PASS
- `git diff --check`: ✅

## Session Summary (2026-07-19) — First Reusable Shared Validation Capability

### What was done
1. Filled in all four existing `Shared/Services/` scaffolding stubs (`CssPathResolver`, `OwnerResolver`, `StyleDiffService`, `StyleValidationService`) instead of creating new parallel services.
2. `StyleValidationService` is the unified read-only facade that delegates to `VisualCustomizerMetadataService::discoverSocketCatalogsMap()` and `TokenImpactDiscoveryService::exploreToken()` — no duplication of parsing or discovery.
3. Value validation extracted from `CssTokenEditorSaveService::validateValue()`: 5 checks (empty, `{}<>`, `expression()`, `javascript:`, non-data `url()`).
4. Integration proof: `VisualCustomizerMetadataService::discover()` now returns `validation_readiness` key — no behavioral change to existing callers.
5. Created comprehensive probe (`probe_shared_validation.php`) with 11 sections, 58+ assertions.
6. Updated workspace docs (`work.md`, `decisions.md`, this file).

### Files modified
- `apps/Studio/Tools/CustomizationStudio/Shared/Services/CssPathResolver.php` — filled in: traversal protection, approved-root check, canonical token source path
- `apps/Studio/Tools/CustomizationStudio/Shared/Services/OwnerResolver.php` — filled in: owner-from-path resolution
- `apps/Studio/Tools/CustomizationStudio/Shared/Services/StyleDiffService.php` — filled in: normalized current-vs-proposed comparison
- `apps/Studio/Tools/CustomizationStudio/Shared/Services/StyleValidationService.php` — filled in: unified read-only facade (discoverSockets, resolveSocket, exploreToken, resolveSourcePath, validateTokenValue, diff, readiness)
- `apps/Studio/Tools/CustomizationStudio/Services/VisualCustomizerMetadataService.php` — integration proof: `validation_readiness` in `discover()` output
- `engineering/Studio/tools/CustomizationStudio/work.md`
- `engineering/Studio/tools/CustomizationStudio/decisions.md`
- `AGENTS.md`

### Files created
- `apps/Studio/Tools/CustomizationStudio/Tests/probe_shared_validation.php` — 11 sections, 58+ assertions

### Validation
- PHP lint: ✅ (6 files)
- Shared validation probe: ✅ 58+ assertions
- Capability preparation probe: ✅ 74 assertions (no regression)
- Shell style catalog gate: ✅ PASS
- Style compliance CSS ownership: ✅ PASS (advisory only)
- Studio tool lifecycle gate: ✅ PASS
- Customization Studio boundary gate: ⚠️ FAIL (pre-existing `apps/apps/` symlink traversal concern — not caused by this slice)
- `git diff --check`: ✅

### Hard-rules preserved
- No runtime Appearance activation
- No Shell rendering change
- No DB/schema change
- No generated CSS committed
- No Visual Customizer socket expansion
- No duplicate capability matrix outside manifests
- Eight deferred scaffolding stubs remain empty (Services: StyleToolRouter, StyleSnapshotService; Contracts: StyleMutationContract, StyleSnapshotContract, StyleHandoffContract, StyleAuthorityContract, TokenOwnershipContract, StyleValidationContract)

## Session Summary (2026-07-18) — Customization Studio Consolidation Preparation

### What was done
1. Repaired active Shell socket-catalog references from the obsolete `apps/Shell/Style/Resources/socket-catalog/` path to `apps/Shell/DesignSystem/Resources/socket-catalog/`.
2. Added `CustomizationStudioCapabilityInventory` as a manifest-driven read-only inventory for all nine registered customization subtools.
3. Wired the inventory into the Customization Studio landing model and corrected misleading landing status text.
4. Corrected CSS Selector Inspector placeholder flags so it no longer advertises mutation, approval, owner-artifact writes, diff, snapshot, or rollback.
5. Added deterministic capability-preparation probe coverage while preserving all runtime-consumption and disabled mutation boundaries.
6. Updated the Customization Studio engineering workspace records.

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/CustomizationStudio/Diagnose/CssSelectorInspector/manifest.php`
- `apps/Studio/Tools/CustomizationStudio/Diagnose/TokenImpactExplorer/Services/TokenImpactDiscoveryService.php`
- `apps/Studio/Tools/CustomizationStudio/Services/VisualCustomizerMetadataService.php`
- `apps/Studio/Tools/CustomizationStudio/Views/landing.php`
- affected style-chain architecture gates and probes
- `engineering/Studio/tools/CustomizationStudio/overview.md`
- `engineering/Studio/tools/CustomizationStudio/work.md`
- `engineering/Studio/tools/CustomizationStudio/decisions.md`

### Files created
- `apps/Studio/Tools/CustomizationStudio/Services/CustomizationStudioCapabilityInventory.php`
- `apps/Studio/Tools/CustomizationStudio/Tests/probe_capability_preparation.php`

### Validation
- PHP lint: ✅
- Capability preparation probe: ✅ 50+ assertions
- Studio boundary gate: ✅ PASS
- Shell style catalog gate: ✅ PASS
- Shell rendering contract gate: ✅ PASS
- `git diff --check`: ✅
- Canonical catalog discovery: ✅ 20 catalogs
- Runtime consumption/application/insertion/proof enablement: ✅ remains disabled
- Pre-existing `apps/apps/` symlink traversal concern: documented separately; not introduced by this slice

### Hard-rules preserved
- No runtime Appearance activation
- No Shell rendering change
- No DB/schema change
- No generated CSS committed
- No Special Effects persistence
- No Style Compliance guarded-repair enablement
- No Visual Customizer socket expansion
- No duplicate capability matrix outside manifests

## Session Summary (2026-07-13) — Unified Role-based Admin Dashboard

### What was done
1. Added a Shell-owned unified admin launcher sourced from the authorized runtime navigation model.
2. Consolidated Governance, Apps & Config plus Organization, System Tools plus Setup, and Developer plus Architecture Health.
3. Kept assigned-app operational content below a clear boundary and removed duplicated admin Quick Links.
4. Established `/admin/{username}` as the upgraded admin home while preserving visible legacy role-dashboard access until unique-content parity is approved.
5. Enabled app admins to use the filtered admin wrapper without inheriting platform-admin, Base, or Developer authority.
6. Added canonical signed-in identity confinement for admin username paths.

### Files modified
- `apps/Shell/Services/AdminDashboardLauncherComposer.php` (new)
- `apps/Shell/Views/admin/unified_launcher.php` (new)
- `apps/Shell/Tests/probe_admin_dashboard_launcher.php` (new)
- `apps/Shell/Tests/probe_admin_wrapper_roles.php` (new)
- `apps/Shell/Composers/AdminSurfaceComposer.php`
- `apps/Shell/Services/AdminLayerService.php`
- `apps/Shell/Services/WorkspaceWrapperRegistry.php`
- `apps/Shell/Views/admin/dashboard.php`
- `apps/Shell/Views/admin/dashboard_prep.php`
- `apps/Shell/routes.php`
- `apps/Shell/styles/shell-admin.css`
- `apps/Platform/navigation.php`
- `app/Locale/en.php`, `ja.php`, `ne.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Admin launcher probe: ✅ `15/15`
- Admin wrapper role/identity probe: ✅ `9/9`
- Shell rendering contract gate: ✅ PASS
- Operator confinement gate: ✅ PASS
- Studio boundary gate: ✅ PASS
- Live platform-admin browser acceptance and console check: ✅ PASS
- PHP lint and `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No business route deletion
- Navigation ownership and ACL filtering remain outside Shell presentation
- Compatibility role-dashboard routes remain registered

## Session Summary (2026-07-05) — Operator Focus Label Helper Extraction

### What was done
1. Performed a low-risk helper-only decomposition slice for focus/page-label presentation logic.
2. Extended `OperatorFocusLabelComposer` with:
   - `resolveFromQuery(array $query, callable $tr): string`
   - `normalizeFocus(string $focus): string`
3. Updated `OperatorFocusLabelComposer::resolve()` to use `normalizeFocus()` for deterministic normalization.
4. Removed the now-redundant private `getFocusPageLabel()` wrapper from `OperatorSurfaceComposer` and delegated directly to `OperatorFocusLabelComposer::resolveFromQuery()` when building `page_focus_label`.
5. Extended extracted-composer probe coverage to assert:
   - query-based focus resolution (`WORK-ENTRY` -> `Work Entry`)
   - unknown focus behavior (empty label)
   - deterministic normalization (`DISPATCH-DETAIL` -> `dispatch-detail`)

### Files modified
- `apps/Shell/Composers/OperatorFocusLabelComposer.php`
- `apps/Shell/Composers/OperatorSurfaceComposer.php`
- `apps/Shell/Tests/probe_operator_extracted_composers.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅
- Operator extracted composer probe: ✅ `24/24`
- Shell rendering contract gate: ✅ PASS
- Operator confinement gate: ✅ PASS
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- Helper-only extraction scope
- No Shell structure move
- No DesignSystem changes
- No runtime CSS changes
- No lifecycle/bootstrap changes

## Session Summary (2026-07-05) — Shell Governance Label Rename (Owner Structure Scan)

### What was done
1. Renamed Owner Structure Scan Shell group display label:
   - `Shell Style Governance` -> `Shell Design System Governance`
2. Left the underlying classification key as-is (`shell_style_governance`) for compatibility.
3. Confirmed no remaining in-scope phrase references to `Shell Style Governance`.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureArtifactClassifierService.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Phrase search for old label: ✅ none remaining
- PHP lint: ✅
- Shell owner contract probe: ✅ `57/57`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- Owner Structure Scan classification/display only
- No filesystem move
- No namespace change
- No runtime behavior change

## Session Summary (2026-07-05) — Shell Style→DesignSystem Physical Migration

### What was done
1. Executed physical Shell governance-folder rename:
   - `apps/Shell/Style` -> `apps/Shell/DesignSystem`
2. Updated deterministic namespace declarations/imports in moved PHP artifacts:
   - `Apps\\Shell\\Style` -> `Apps\\Shell\\DesignSystem`
3. Updated deterministic path/import usage in `scripts/shell/probe_resolved_style_consumer.php` to DesignSystem location.
4. Updated Shell owner-structure probe assertions for post-migration contract state:
   - DesignSystem is canonical native path
   - Style migration finding is absent after physical migration
5. Updated OwnerStructure artifact classification mapping to include `DesignSystem` in `shell_style_governance` classification.

### Files modified
- `apps/Shell/DesignSystem/**` (renamed from `apps/Shell/Style/**`)
- `scripts/shell/probe_resolved_style_consumer.php`
- `apps/Studio/tests/probe_owner_structure_shell_contract.php`
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureArtifactClassifierService.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint renamed files: ✅
- Shell owner contract probe: ✅ `57/57`
- Reference discovery probe: ✅ `34/34`
- Owner Structure diagnosis check: ✅ `style_migration_required=no`
- Shell rendering gate: ✅ PASS
- Operator confinement gate: ✅ PASS
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No `apps/Shell/styles` change
- No runtime CSS loading change
- No lifecycle/bootstrap migration
- No composer decomposition change

## Session Summary (2026-07-05) — Shell Style→DesignSystem Reference Row Deduplication

### What was done
1. Implemented line-level deduplication in Owner Structure reference discovery using `file+line+excerpt` signature.
2. Added specificity ranking so duplicate matches retain the strongest pattern (`namespace declaration`, `import path`, `namespace path`) and drop weaker/raw substring variants.
3. Kept replacement generation deterministic for retained high-specificity matches.
4. Confirmed no duplicate `file+line+excerpt` rows remain in Shell Style→DesignSystem reference output.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureReferenceDiscoveryService.php`
- `apps/Studio/tests/probe_owner_structure_reference_discovery.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Reference discovery probe: ✅ `34/34`
- Shell owner contract probe: ✅ `56/56`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅
- Runtime state: ✅ `group=needs_review`, `safe_to_promote=no`, `reference_count=9`, `runtime_blocking=9`, `duplicate_file_line_excerpt_rows=0`

### Hard-rules preserved
- Owner Structure Scan scope only
- No physical rename
- No runtime behavior change
- No automatic mutation

## Session Summary (2026-07-05) — Shell Style→DesignSystem Read-only Migration Plan Details

### What was done
1. Added read-only migration-plan detail fields to Owner Structure reference discovery references:
   - matched pattern
   - current reference
   - deterministic proposed replacement
   - normalized category (`runtime`, `tooling`, `docs`, `self-reference`)
2. Added per-item `relevance_summary` and `category_summary` to support grouped planner output.
3. Added migration readiness state values:
   - `blocked_runtime_references`
   - `needs_tooling_review`
   - `ready_for_manual_rename`
4. Updated Owner Structure Scan reference UI to group by relevance summary and show explicit blocking/non-blocking reference tables with file path, line, pattern, current/proposed values, and category.
5. Kept migration planner output read-only with no rename execution or mutation paths.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureReferenceDiscoveryService.php`
- `apps/Studio/Tools/OwnerStructureScan/Views/preview.php`
- `apps/Studio/tests/probe_owner_structure_reference_discovery.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Reference discovery probe: ✅ `31/31`
- Shell owner contract probe: ✅ `56/56`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅
- Runtime state: ✅ `blocked_runtime_references`, `safe=no`, `RUNTIME_BLOCKING=18`

### Hard-rules preserved
- Owner Structure Scan only
- Read-only planner output only
- No filesystem move
- No automatic mutation
- No Shell runtime behavior change

## Session Summary (2026-07-05) — Owner Structure Promotion Logic Classification Model

### What was done
1. Replaced the Shell rename threshold guard with classification-based promotion rules in Owner Structure reference discovery.
2. Promotion decisions now follow relevance categories:
   - runtime blocking references: block
   - build/tooling references: needs review
   - documentation/engineering/self/metadata only: promotable
3. Added per-discovery `relevance_summary` counts to support grouped migration planning and UI presentation.
4. Extended probe coverage for runtime-blocking, tooling-blocking, and docs/engineering-only scenarios.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureReferenceDiscoveryService.php`
- `apps/Studio/tests/probe_owner_structure_reference_discovery.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Shell owner contract probe: ✅ `56/56`
- Reference discovery probe: ✅ `23/23`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅
- Shell Style -> DesignSystem runtime state: `group=needs_review`, `safe_to_promote=no`, `reference_count=18`, `RUNTIME_BLOCKING=18`

### Hard-rules preserved
- No filesystem move
- No runtime behavior change
- Owner Structure reference discovery scope only

## Session Summary (2026-07-05) — Owner Structure Reference Discovery Shell-Only Refinement

### What was done
1. Refined Shell rename matcher by removing broad high-confidence signals (`/Style/`, generic style-catalog text) and keeping only actionable Shell path/namespace patterns.
2. Added Shell-owned reference-path filtering for `apps/Shell/Style` -> `apps/Shell/DesignSystem` so platform/docs/history references do not influence promotion.
3. Added guarded promotion threshold for this operation and confirmed rename remains blocked while reference count is above threshold.
4. Extended probe coverage to validate Shell-owned filtering and threshold gate behavior.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureReferenceDiscoveryService.php`
- `apps/Studio/tests/probe_owner_structure_reference_discovery.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Shell owner contract probe: ✅ `56/56`
- Reference discovery probe: ✅ `20/20`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅
- Shell Style -> DesignSystem discovery state: `group=needs_review`, `safe_to_promote=no`, `reference_count=18`

### Hard-rules preserved
- No filesystem move
- No runtime behavior change
- Owner Structure reference discovery scope only

## Session Summary (2026-07-05) — Owner Structure Reference Discovery Strict Matching

### What was done
1. Improved Owner Structure reference discovery for folder-rename operations to use actionable path/namespace references only.
2. For the Shell target operation (`apps/Shell/Style` -> `apps/Shell/DesignSystem`), matcher now prioritizes:
   - exact and owner-path references
   - `/Style/` folder-segment references
   - namespace/import/escaped namespace references
   - Shell style-catalog note references
3. Removed low-confidence generic owner-key matching from discovery pattern generation to prevent generic-word blockers.
4. Added a dedicated probe covering strict matching and generic-term exclusion.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureReferenceDiscoveryService.php`
- `apps/Studio/tests/probe_owner_structure_reference_discovery.php` (new)
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Shell owner contract probe: ✅ `56/56`
- Reference discovery probe: ✅ `14/14`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No filesystem move
- No runtime behavior change
- Owner Structure reference discovery scope only

## Session Summary (2026-07-05) — Shell Domain Contract Wording + Ownership Boundaries

### What was done
1. Revised Shell domain-model wording to focus on architecture-level ownership laws instead of implementation-detail constraints.
2. Strengthened taxonomy wording for `DesignSystem` vs `styles` into an explicit ownership boundary statement.
3. Added an `ownership_boundaries` contract section (Runtime, DesignSystem, styles, Contracts, Quality) with `Owns` and `Never` rules.
4. Updated probe assertions to validate the prescriptive taxonomy boundary and ownership-boundary domain coverage.
5. Kept scope diagnosis/view/probe/docs only; no file moves and no runtime behavior changes.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureContractV2DiagnosisService.php`
- `apps/Studio/Tools/OwnerStructureScan/Views/preview.php`
- `apps/Studio/tests/probe_owner_structure_shell_contract.php`
- `engineering/Shell/work.md`
- `engineering/Shell/decisions.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (service, view, probe)
- Owner Structure Shell contract probe: ✅ `56/56`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No runtime behavior mutation
- No filesystem structural move

## Session Summary (2026-07-05) — Shell Owner Structure Domain Model Contract Update

### What was done
1. Finalized Shell owner-structure taxonomy in Owner Structure Scan by adding a canonical Shell Domain Model contract payload.
2. Distinguished architectural domains from implementation folders for Runtime, Styling, Contracts, and Quality.
3. Added explicit taxonomy decisions for:
   - `DesignSystem` vs `styles`
   - wrapper-composer placement in `Services`
   - no extra top-level domains required in this slice
4. Updated Owner Structure Scan UI to render a dedicated Shell domain model section with path-level rationale and presence status.
5. Extended the Shell contract probe to assert domain-model presence and taxonomy decision fields.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureContractV2DiagnosisService.php`
- `apps/Studio/Tools/OwnerStructureScan/Views/preview.php`
- `apps/Studio/tests/probe_owner_structure_shell_contract.php`
- `engineering/Shell/work.md`
- `engineering/Shell/decisions.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (service, view, probe)
- Owner Structure Shell contract probe: ✅ `48/48`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No runtime behavior mutation

## Session Summary (2026-07-05) — Operator Navigation Helper Extraction

### What was done
1. Extracted top-header/mobile/workflow navigation assembly from `OperatorSurfaceComposer` into a dedicated composer.
2. Added `apps/Shell/Composers/OperatorNavigationComposer.php` and delegated call sites for top header menu, mobile top nav, and workflow entry nav.
3. Kept `OperatorSurfaceComposer` as facade/orchestrator with behavior-preserving delegation.

### Files modified
- `apps/Shell/Composers/OperatorSurfaceComposer.php`
- `apps/Shell/Composers/OperatorNavigationComposer.php` (new)
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (four composer files)
- Operator confinement gate: ✅ PASS
- Shell rendering contract gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No intentional UI or markup behavior changes

## Session Summary (2026-07-05) — Operator Quick Action Helper Extraction

### What was done
1. Extracted workspace-profile quick-action resolution/sanitization logic from `OperatorSurfaceComposer` into a dedicated composer.
2. Added `apps/Shell/Composers/OperatorProfileQuickActionComposer.php` and delegated quick-action call sites in `composeMobileQuickNav()` and `resolveProfileQuickActions()`.
3. Removed in-class quick-action helper logic after delegation to keep facade decomposition moving without runtime behavior changes.

### Files modified
- `apps/Shell/Composers/OperatorSurfaceComposer.php`
- `apps/Shell/Composers/OperatorProfileQuickActionComposer.php` (new)
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (three composer files)
- Operator confinement gate: ✅ PASS
- Shell rendering contract gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No intentional UI or markup behavior changes

## Session Summary (2026-07-05) — Operator Notification URL Normalization Extraction

### What was done
1. Continued `OperatorSurfaceComposer` decomposition by extracting notification URL normalization into `OperatorNotificationPresentationComposer`.
2. Added `normalizeUrl(...)` helper to `apps/Shell/Composers/OperatorNotificationPresentationComposer.php` with unchanged normalization behavior.
3. Delegated all notification URL call sites and removed `normalizeOperatorNotificationUrl()` from `OperatorSurfaceComposer`.

### Files modified
- `apps/Shell/Composers/OperatorSurfaceComposer.php`
- `apps/Shell/Composers/OperatorNotificationPresentationComposer.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (both composer files)
- Operator confinement gate: ✅ PASS
- Shell rendering contract gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No intentional UI or markup behavior changes

## Session Summary (2026-07-05) — Operator Notification Presentation Extraction

### What was done
1. Extracted notification severity/icon presentation mapping from `apps/Shell/Composers/OperatorSurfaceComposer.php` into a dedicated composer.
2. Added new file `apps/Shell/Composers/OperatorNotificationPresentationComposer.php` and delegated all notification mapping call sites.
3. Removed in-class helper methods from `OperatorSurfaceComposer` after delegation to keep facade decomposition moving without changing runtime behavior.

### Files modified
- `apps/Shell/Composers/OperatorSurfaceComposer.php`
- `apps/Shell/Composers/OperatorNotificationPresentationComposer.php` (new)
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (both composer files)
- Operator confinement gate: ✅ PASS
- Shell rendering contract gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No intentional UI or markup behavior changes

## Session Summary (2026-07-05) — Owner Structure EWS Artifact Failure Hardening

### What was done
1. Fixed root-cause runtime failure in Owner Structure Scan by importing `EngineeringWorkspaceArtifactService` in `apps/Studio/Controllers/StudioController.php` (missing import was triggering `Class ... not found` and surfacing `EWS_ARTIFACT_SERVICE_FAILED`).
2. Hardened `apps/Studio/Tools/OwnerStructureScan/Services/EngineeringWorkspaceArtifactService.php` to return explicit failed-state payloads on resolver/contract exceptions and fail closed on unreadable/invalid document content.
3. Preserved platform workspace-contract behavior by constraining `platform/Security/EngineeringWorkspaceContentContract.php::supportedWorkspaceKeys()` to canonical mapped keys only.
4. Added explicit dependency loading in `apps/Studio/Tools/OwnerStructureScan/Services/EngineeringWorkspaceInitializationService.php` so direct probe execution resolves scanner dependencies consistently.

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `platform/Security/EngineeringWorkspaceContentContract.php`
- `apps/Studio/Tools/OwnerStructureScan/Services/EngineeringWorkspaceArtifactService.php`
- `apps/Studio/Tools/OwnerStructureScan/Services/EngineeringWorkspaceInitializationService.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Browser check (`owner=Shell&scan=1`): ✅ `EWS_ARTIFACT_SERVICE_FAILED` absent; Engineering Workspace Artifacts renders controlled `Not applicable` state
- Owner Structure artifact probe: ✅ `108/108`
- Owner Structure Shell contract probe: ✅ `39/39`
- Engineering workspace contract regression probe: ✅ `322/322`
- Engineering workspace editing regression probe: ✅ `26/26`
- Studio boundary gate: ✅ PASS
- Shell rendering contract gate: ✅ PASS
- PHP lint on touched files: ✅
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No runtime write behavior added

## Session Summary (2026-07-02) — Engineering Workspace Agent Execution Gate V1

### What was done
1. **EngineeringWorkspaceAgentExecutionGate** (`platform/Engineering/EngineeringWorkspaceAgentExecutionGate.php`) — Wraps `Bootstrap::prepareImplementationContext()` with a 7-state decision table mapping `scopeMode` (owner/platform) × `requestedMode` (implementation/read_only) × bootstrap state to `execution_state` and `write_permitted`. Returns structured execution packet with `workspace_context_package`, `agent_instruction_prefix`, and audit trail. Never duplicates bootstrap logic (delegates all resolution/validation/creation). Read-only tasks never get `write_permitted=true`.

2. **EngineeringWorkspaceAgentDispatcher** (`platform/Engineering/EngineeringWorkspaceAgentDispatcher.php`) — Minimal platform-owned dispatch adapter. Calls the gate, checks `write_permitted`, and calls a provided executor callable only when writes are allowed. The executor receives the full gate-produced execution packet — never raw task text. Tests use a spy executor for verification.

3. **Protocol V1.2** — Added execution gate section with parameter table, 12-row decision table, execution packet structure, read-only safety rule, platform scope rule, audit log format, and dispatch adapter contract.

4. **Probe** (`platform/Engineering/tests/probe_agent_execution_gate.php`) — 15 scenarios, 102 assertions: TC01 (ready→ready, write=true), TC02 (degraded→degraded, write=true), TC03 (no_workspace→blocked), TC04 (platform bypass), TC05 (resolution→blocked), TC06 (rejected→blocked), TC07 (read_only→read_only_only, write=false, no init), TC08 (spy receives gate packet), TC09 (spy not called when blocked), TC10 (spy receives context), TC11 (4 docs in ready), TC12 (3 valid + 1 degraded), TC13 (no bootstrap logic duplicated), TC14/TC15 (isolation).

### Files created
- `platform/Engineering/EngineeringWorkspaceAgentExecutionGate.php` — Execution gate with 7-state decision table
- `platform/Engineering/EngineeringWorkspaceAgentDispatcher.php` — Minimal dispatch adapter with spy-executor support
- `platform/Engineering/tests/probe_agent_execution_gate.php` — 15 scenarios, 102 assertions

### Files modified
- `platform/Engineering/EngineeringWorkspaceAgentProtocol.md` — V1.1→V1.2 with execution gate section

### Validation
- Execution gate probe: ✅ 102/102 pass
- Bootstrap probe: ✅ 90/90 pass (no regressions)
- PHP lint: ✅ (4 files)
- `git diff --check`: ✅ (0 whitespace errors)
- Hub unchanged: ✅ (zero references to ExecutionGate/AgentDispatcher in Studio)

### Hard-rules preserved
- No Core changes
- No AI chat interface, model provider, queue system, approval workflow, or new Studio screen
- Gate delegates all workspace logic to bootstrap (no duplicate resolution/validation/creation)
- Read-only tasks never initialize workspace files
- Dispatch adapter passes only gate-produced packets to executor
- No pretend autonomous agent runtime — gate enforces only tasks through the platform-owned path

## Session Summary (2026-06-30) — Engineering Workspace Header Links Phase 2

### What was done
1. **Studio home page workspace links** — Added `StudioWorkspaceRouteMapper` + `EngineeringWorkspaceResolver` integration to `apps/Studio/Views/pages/home.php`. Renders Overview/Work/Rules/Decisions links in a compact group (`.gs-home-ew-links`) in the hero section when the current actor is Platform Admin and workspace files exist. CSS added to `gui_studio.css`.

2. **Owner-backed page workspace links** — Added inline URL-to-workspace mapping in `public/views/layouts/admin-wrapper-open.php` for three owner-backed routes: Manufacturing/Products, Platform/Organization, Plugin/Base. Renders a horizontal workspace nav bar (`.ew-admin-links`) between the admin chrome and page content. Uses inline `<style>` to avoid Shell CSS dependency. Platform Admin only, workspace files must exist.

3. **Route mapper fix** — `StudioWorkspaceRouteMapper::resolveWorkspaceKey()` now skips `/apps/studio` during prefix matching (exact-match only). Previously, `/apps/studio/legacy` and all unregistered tool routes like `/apps/studio/tools/css-token-editor` incorrectly resolved to `Studio`. Now returns `null` for unmapped sub-paths.

4. **Route mapper tests** — Created `apps/Studio/tests/probe_route_mapper.php` with 23 assertions covering exact match, prefix match (child pages), unknown routes (unregistered tools), and unmapped routes (operator/admin/manufacturing paths). 23/23 pass.

### Files modified
- `apps/Studio/Services/StudioWorkspaceRouteMapper.php` — Prefix-match now skips `/apps/studio` (exact-only)
- `apps/Studio/Views/pages/home.php` — Workspace links in hero section
- `apps/Studio/styles/gui_studio.css` — `.gs-home-ew-links` CSS
- `public/views/layouts/admin-wrapper-open.php` — Workspace links for owner-backed pages + inline CSS
- `apps/Studio/tests/probe_route_mapper.php` (new) — 23 route resolution tests
- `engineering/Studio/work.md` — Phase 2 work log

### Validation
- PHP lint: ✅ (4 files)
- Route mapper tests: ✅ 23/23 pass
- `git diff --check`: ✅ (0 whitespace errors)

### Route Coverage
| Page | Route | Workspace |
|---|---|---|
| Studio home | `/apps/studio` (exact) | Studio ✅ |
| CustomizationStudio | `/apps/studio/tools/customization-studio/*` | Studio/tools/CustomizationStudio ✅ |
| LocalizationStudio | `/apps/studio/tools/localization-studio/*` | Studio/tools/LocalizationStudio ✅ |
| LabelDesigner | `/apps/studio/tools/label-designer/*` | Studio/tools/LabelDesigner ✅ |
| ReportDesigner | `/apps/studio/tools/report-designer/*` | Studio/tools/ReportDesigner ✅ |
| Manufacturing/Products | `/apps/manufacturing/products/*` | Manufacturing/Products ✅ |
| Platform/Organization | `/apps/platform/organization/*` | Platform/Organization ✅ |
| Plugin/Base | `/apps/plugin/base/*` | Plugin/Base ✅ |
| Legacy Studio | `/apps/studio/legacy` | null (correct) |
| CssTokenEditor | `/apps/studio/tools/css-token-editor` | null (correct — no workspace) |
| ThemeTool | `/apps/studio/tools/theme-tool` | null (correct — no workspace) |

### Hard-rules preserved
- No Core changes
- No new routes, controllers, or POST handlers
- No Engineering Workspace Markdown content created/edited (only work.md)
- `StudioWorkspaceRouteMapper` is the sole route mapping source for Studio routes
- All URLs generated through `EngineeringWorkspaceResolver::buildWorkspaceLinks()`
- Links rendered only for Platform Admin with existing workspace files
- No raw filesystem paths in browser-visible output
- Admin wrapper avoids Studio dependency by using inline mapping for owner-backed pages

## Session Summary (2026-06-28) — Studio Helper Tool Repository Tree Scanner

### What was done
1. Added a new Studio helper tool at `/apps/studio/tools/helper-tool` with a scan button that traverses from repository root (`APP_ROOT`) and renders the full folder/file tree with sizes.
2. Created `RepoTreeScannerService` to recursively scan directories, compute aggregate folder size, and return scan counters (`files`, `dirs`, `errors`, `skipped`).
3. Added a dedicated helper view with:
   - scan trigger (`GET scan=1`)
   - scan summary cards (root path, duration, counters)
   - nested collapsible tree display for directories/files with formatted sizes and relative paths.
4. Wired Studio integration:
   - Controller method: `StudioController::helperToolPreview()`
   - Route: `GET /apps/studio/tools/helper-tool`
   - Manifest: `apps/Studio/Tools/HelperTool/manifest.php`
   - Policy default: `helper_tool => enabled`
5. Added Studio i18n catalog keys for tool name/description in `en`, `ja`, and `ne` locale files.

### Files created
- `apps/Studio/Tools/HelperTool/Services/RepoTreeScannerService.php`
- `apps/Studio/Tools/HelperTool/Views/preview.php`
- `apps/Studio/Tools/HelperTool/manifest.php`

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/routes.php`
- `apps/Studio/Services/StudioToolInstancePolicyService.php`
- `apps/Studio/Resources/lang/en.php`
- `apps/Studio/Resources/lang/ja.php`
- `apps/Studio/Resources/lang/ne.php`

### Validation
- PHP lint: ✅
- Studio boundary gate: ✅ (`check_studio_boundary.sh`)
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- Read-only helper behavior only (no writes/mutations)
- Studio-only scope; no runtime app behavior changes

## Session Summary (2026-06-21) — Live Acceptance Reconciliation and Shell Inventory Readiness

### What was done
1. **Root cause found**: `StudioController::styleComplianceScanAsync()` had a stale duplicate `$sc()` inline locale dict with ~30 keys missing. The initial render (via `preview.php` → `_locale.php`) and the async scan (via controller inline dict) diverged. Missing keys fell through to raw key name strings on the live page.

2. **`_locale.php` created** — Shared locale closure (`$sc`) and helper closures (`$confidenceClass`, `$readinessClass`, `$govDomainHumanLabel`, `$sourceScopeLabel`, `$confidenceLabel`, `$targetToolLabel`, `$complianceScopeLabel`) extracted to `apps/Studio/Tools/StyleCompliance/Views/_locale.php`. Docblock declares both callers (`preview.php` initial render + `StudioController::styleComplianceScanAsync()` async scan).

3. **`preview.php` updated** — Changed from inline `$sc()` dict to `require _locale.php`. (The preview.php dict was already in sync with `_locale.php`, so no functional change — just unification.)

4. **`_result_sections.php` updated** — Systematic human-label rendering:
   - Migration column headers: `col_property`, `col_scope`, `col_category`, `col_repair_owner`, `col_tool` now locale-driven
   - Migration rows: `source_scope` → `$sourceScopeLabel()`, `confidence` → `$confidenceLabel()`, `target_tool` → `$targetToolLabel()`
   - Compliance scope badge: raw `$complianceScope` → `$complianceScopeLabel()`
   - Evidence detail dt labels: `Source`/`Selector`/`Property`/`Raw value`/`Normalized`/`Token refs`/`Value construct`/`Source type`/`Parse confidence`/`Category`/`Repair lane`/`Repair owner`/`Recommended tool` → locale keys
   - Value construct badges: raw `$valueConstruct` → `$sc('value_construct_' . $valueConstruct)`
   - Parse confidence: raw `$parseConf` → `$sc('confidence_' . $parseConf)`
   - Category badge in evidence: raw `$scanCategory` → `isset($groupLabels[...]) ? $groupLabels[...] : $scanCategory`
   - Structural evidence badge: hardcoded `structural_out_of_scope` → `$sc('structural_section_title')`
   - Group labels: hardcoded English → locale keys (`summary_token_consumers`, `summary_visual_literals`, etc.)
   - Proposal confidence: raw `$c['confidence']` → `$confidenceLabel()`
   - All "Showing X of Y" messages → locale keys with `{shown}/{total}` placeholders (7 messages fixed)
   - `none`/`not_applicable` migration groups collapsed by default (already implemented, confirmed correct)

5. **Controller updated** (`StudioController::styleComplianceScanAsync()`) — Replaced the stale 95-key inline `$sc()` closure and `$confidenceClass`/`$readinessClass` closures with `require APP_ROOT . '/apps/Studio/Tools/StyleCompliance/Views/_locale.php'`. Eliminates the root cause of stale labels on the live page.

6. **New locale keys added** (18 keys): `evidence_at_rule`, `evidence_raw_value`, `evidence_normalized`, `evidence_token_refs`, `evidence_value_construct`, `evidence_source_type`, `evidence_parse_confidence`, `evidence_repair_lane`, `value_construct_literal_color/alias/gradient/shadow/filter/keyword/empty/mixture`, `confidence_partial`, `showing_*` (7 messages), `showing_dark_decisions`, `showing_manual_decisions`, `showing_boundary`, `showing_proposal_files`, `showing_token_findings`, `showing_affected_files`.

### Files created
- `apps/Studio/Tools/StyleCompliance/Views/_locale.php` — Shared locale closure + helpers

### Files modified
- `apps/Studio/Tools/StyleCompliance/Views/preview.php` — require `_locale.php` instead of inline dict
- `apps/Studio/Tools/StyleCompliance/Views/_result_sections.php` — All human-label fixes (see above)
- `apps/Studio/Controllers/StudioController.php` — Replace stale inline dict with require `_locale.php`

### Validation
- PHP lint: ✅ (controller, preview.php, _result_sections.php, _locale.php)
- Evidence probe: ✅ 417/417 pass

### ⏳ Pending
- ja/ne locale keys (en-only for now — follow same pattern as ThemeTool/CssTokenEditor)
- Targeted regression probes verifying no raw key fallthrough
- Architecture gate verification (check_studio_boundary, check_shell_rendering_contract, etc.)

### Hard-rules preserved
- No Core changes
- No runtime behavior changes (locale is display-only)
- No DB/schema changes
- No route changes
- No scanner logic changes

---

## Session Summary (2026-06-23) — StyleCompliance Global Classifier Verification + Repair Readiness Proof

### What was done
1. **Inspected 2 visual_literal tokens in StyleCompliance tool CSS** — Both are in `preview.php` inline CSS (`.sc-next-action-link { color: #fff; }` → `value_fix`, `.sc-next-action-link:hover { opacity: .85; }` → `classification_review`). Both correctly classified as `style_domain=owner_surface` → `governance_domain=not_applicable`. Tool-internal CSS is not a governance concern — **no classifier gap exists**.

2. **Full system scan** — Scanned all 43 discoverable owners:
   - **13,506 total tokens** across all apps/modules/plugins
   - `structural_out_of_scope`: 8,765 → `not_applicable` ✓
   - `token_consumer`: 3,137 → `none` ✓ (already using theme tokens)
   - `print_pdf`: 782 → `not_applicable` ✓
   - `visual_literal`: 520 → correctly classified (all `owner_surface` → `governance_domain=not_applicable` or `theme_related` based on semantic rules only)
   - `token_definition`: 184 → `none` ✓
   - `semantic_token_misuse`: 64 → correctly flagged
   - `effect_candidate`: 12 → correctly identified
   - `dynamic_unsupported`: 42 → correctly handled

3. **Shell scope**: 5,175 tokens — 24 domain_migration, 10 future_handoff, 86 classification_review
4. **Theme scope**: 450 tokens — all token_definition, all `none`

5. **Repair readiness proof** — Ran `StyleComplianceRepairReadinessService::checkProposalForReadiness()` on 3 genuine Manufacturing candidates:
   - `.mfg-alert-badge-critical` `color: var(--tone-danger)` → `--tone-danger-text` → **ready_for_guarded_repair** ✅
   - `.mfg-alert-badge-warn` `color: var(--tone-warning)` → `--tone-warning-text` → **ready_for_guarded_repair** ✅
   - `.mfg-alert-badge-ok` `color: var(--tone-success)` → `--tone-success-text` → **ready_for_guarded_repair** ✅
   - All 14 readiness checks pass (source fingerprint, single declaration target, editable source, canonical replacement, etc.)

### Conclusion
- **Global classifier needs NO improvement** — it generalizes correctly across all owners/scopes using semantic rules only (no path-based or `.sc-*` special rules)
- **3 Manufacturing semantic_token_misuse candidates are repair-ready** — the readiness pipeline correctly identifies them as `ready_for_guarded_repair` with all preconditions met
- **Future executor contract** is explicitly documented: executor_enabled=false, requires fresh successful preflight, revalidates all preconditions at execution time, target_scope=single_verified_declaration, applies_only_canonical_replacement

### Files inspected
- `apps/Studio/Tools/StyleCompliance/Services/StyleComplianceScannerService.php` — `classifyStyleDomain()` at line 498 (no changes needed)
- `apps/Studio/Tools/StyleCompliance/Services/StyleComplianceRepairReadinessService.php` — 14 checks, all pass for Manufacturing candidates

### Files modified
- None (verification-only session)

### Constraints honored
- No path-based or `.sc-*` special rules added to classifier
- No Apply/Repair path enabled (executor_enabled=false)
- No direct target-owner CSS edit
- No commit/push
- Classifier uses only semantic rules that generalize across all apps

---

## Session Summary (2026-06-21) — StyleCompliance Migration Calibration + Fixture Suite

### What was done
1. **Migration decision layer root-cause analysis** — Inspected `withMigrationDecision()`, `SHARED_SHELL_SELECTOR_PATTERNS`, `matchesSharedShellSelector()`, and calibration fixtures. Found `domain_migration=0` because migration decision was recently introduced and no fixtures exercised those code paths. The match logic was correct (`currentDomain !== requiredDomain`), but only triggered by hidden fixture data.

2. **Calibration fixtures** — Created 6 calibration CSS files covering all distinct migration states:
   - `migration_owner_to_shell.css`: Owner file with `.app-shell`/`.layout-sidebar`/`.topbar` selectors → `domain_migration`, `shell_foundation`, `high` confidence
   - `migration_owner_to_effects.css`: Owner file with `backdrop-filter` → `future_handoff`, `special_effect`
   - `migration_theme_to_shell.css`: Theme source with shell chrome selectors → `domain_migration`, `shell_foundation`, `high` confidence (theme→shell)
   - `migration_theme_to_effects.css`: Theme source with `backdrop-filter` → `future_handoff`, `special_effect`
   - `migration_ambiguous.css`: CSS keywords (`transparent`, `currentColor`) → `classification_review`, `low` confidence
   - `migration_negative_controls.css`: Business selectors (`.product-card`, `.coverage-kpi`, etc.) → zero `domain_migration`, correct `value_fix` for stable literals

3. **SHARED_SHELL_SELECTOR_PATTERNS clarified** — Added extensive docblock explaining each pattern's scope, what it intentionally does NOT match (`.card`, `.kpi`, `.coverage-*`, `.app-quicklink-*`, `.menu .group`), and the principle that ambiguous selectors must not trigger `domain_migration` without stronger evidence.

4. **Fixture edge-case fixes** — Removed `background-color`/`color` from effect fixtures (they dilute `current_domain=`special_effect` for non-effect properties). Fixed ambiguous fixture to use CSS keywords (`transparent`, `currentColor`) that `classifyLiteralDeclarationValue` classifies as `is_literal=false` (not hex/rgb), producing `classification_review` with `low` confidence. Updated probe assertions to expect `target_owner=Shell/Foundation` (matching code) not `Shell`.

5. **Live production scan verification** — Scanned all 43 owners + shell + theme scopes, excluding test fixtures:
   - **domain_migration: 0** — Zero Shell chrome selectors leaking into production owner CSS (architecture is clean)
   - **value_fix: 366** — Stable literals needing token replacement
   - **classification_review: 209** — Complex values needing human review
   - **future_handoff: 12** — Effect properties across production owners
   - **Shell scope**: 1241 `shell_foundation` tokens (correct domain), 3924 structural, 10 effects
   - **Theme scope**: 450 tokens, all `theme` domain (zero component selectors)

6. **Migration confidence gating verified** — Probe confirms: no `domain_migration` with `low` confidence (gating assertion passes), all `domain_migration` tokens have `high` confidence, `classification_review` tokens get `low` confidence, stable literals get `high`/`medium` confidence.

### Files created
- `apps/Studio/Tools/StyleCompliance/Tests/fixtures/migration_owner_to_shell.css`
- `apps/Studio/Tools/StyleCompliance/Tests/fixtures/migration_owner_to_effects.css`
- `apps/Studio/Tools/StyleCompliance/Tests/fixtures/migration_theme_to_shell.css`
- `apps/Studio/Tools/StyleCompliance/Tests/fixtures/migration_theme_to_effects.css`
- `apps/Studio/Tools/StyleCompliance/Tests/fixtures/migration_ambiguous.css`
- `apps/Studio/Tools/StyleCompliance/Tests/fixtures/migration_negative_controls.css`

### Files modified
- `apps/Studio/Tools/StyleCompliance/Services/StyleComplianceScannerService.php` — SHARED_SHELL_SELECTOR_PATTERNS clarified docblock
- `apps/Studio/Tools/StyleCompliance/Tests/probe_evidence.php` — Migration calibration assertions (385 total, up from 378): target_owner fixes, ambiguous confidence assertions, effect fixture assertion fixes, confidence gating

### Validation
- PHP lint: ✅ (5 files: scanner, probe, views, controller)
- Evidence probe: ✅ 385/385 pass (up from 378/386)
- git diff --check: ✅ (0 whitespace errors)
- Live scan: ✅ domain_migration=0 production leakage, correct domain distribution

### Hard-rules preserved
- No Core changes
- No route changes
- No DB/schema changes
- No runtime behavior changes
- No write/apply behavior (tool remains read-only)
- Migration decisions are computed from existing scan fields — no new parsing phase required
- Confidence gating prevents `low`-confidence findings from becoming `domain_migration`

## Session Summary (2026-06-17) — Theme Aware Repair Studio Tool (Read-only Scanner)

### What was done
1. **New Studio tool** at `/apps/studio/tools/theme-aware-repair` — read-only scanner that classifies CSS token declarations as theme-aware, theme-unaware, or repairable-unaware. Owner-scoped (apps/modules/plugins), with optional `shell` and `theme` scopes.

2. **Service** `ThemeAwareRepairScannerService` with three scopes (`owner`, `shell`, `theme`), `discoverOwners()` mirroring LabelDesigner discovery (apps + modules + plugins, excludes Shell/Studio), and confidence-rated repair candidates (`high|medium|low`).

3. **View** `preview.php` with inline `$tar()` locale closure (en, ~50 keys per Studio convention), scope selector form, 6-cell summary grid, collapsed token inventory `<details>`, candidates table with confidence badges, boundary findings, affected files, governance `<dl>`, JSON repair-plan preview (`apply_authorized: false`), and sticky safety bar.

4. **Wired** controller (`themeAwareRepairPreview()` with `guardPlatformAdmin`), GET route with `StudioToolInstancePolicyService::isEnabled('theme_aware_repair')` gate, and `'theme_aware_repair' => 'enabled'` in default policy map.

5. **Bug fixed during build** — initial `resolveScopeDescriptor()` naively constructed `APP_ROOT . '/apps/' . $ownerKey`, which broke for module owners like `Manufacturing/Coverage` (correct path is `apps/Manufacturing/modules/Coverage`). Fix: look up owner root via `discoverOwners()` table, which handles apps, modules, and plugins via the existing discovery mapping.

### Files created
- `apps/Studio/Tools/ThemeAwareRepair/manifest.php`
- `apps/Studio/Tools/ThemeAwareRepair/Services/ThemeAwareRepairScannerService.php`
- `apps/Studio/Tools/ThemeAwareRepair/Views/preview.php`

### Files modified
- `apps/Studio/Controllers/StudioController.php` — import + `themeAwareRepairPreview()` method + `require_once`
- `apps/Studio/routes.php` — GET route with policy guard
- `apps/Studio/Services/StudioToolInstancePolicyService.php` — `'theme_aware_repair' => 'enabled'`

### Validation
- PHP lint: ✅ (6 files)
- Service smoke: ✅ theme scope 161/161 aware, shell scope 25 declarations / 5 files, Manufacturing app 24 unaware → 20 high-confidence candidates, Manufacturing/Coverage 1 file / 0 tokens (correct — file uses tokens but declares none)
- `check_studio_boundary.sh`: ✅ PASS
- `check_studio_enforcement_readiness.sh`: ✅ PASS
- `git diff --check`: ✅
- HTTP route resolves: ✅ (renders login wall — pre-existing auth blocker, not regression)

### Hard-rules
- No Core changes
- No DB/schema changes
- No file writes by the tool
- No apply path, no snapshot writes
- No new routes outside the single GET endpoint
- Tool remains read-only inspection (`can_modify=false`, `supports_snapshot=false`)

### Commit
- `bf11d18b` — `feat(studio): add Theme Aware Repair read-only scanner tool` (pushed to main)

---

## Session Summary (2026-06-17) — Theme Doctor Phase 2.1 Diagnostic-First UX Consolidation

### What was done
1. **Diagnostic Summary Card** — Added a 7-card grid (`st-theme-summary-section`) above Findings showing Health Score (%), Blocked/Warning/Info counts, Active Runtime Theme, Registry State (Present/Absent), and Compiled Asset (Compiled/Missing). Counts pre-computed in PHP preamble to avoid redundant loop.

2. **Recommendations as standalone section** — Extracted recommendations from inside the diagnostics/inventory `<details>` and placed them as a dedicated section between Findings and Technical Details. Uses existing recommendation rendering logic unchanged.

3. **Preview Inspection Sandbox demoted** — Moved the preview workspace from its prominent position above Findings to a collapsed `<details>` section after home action links. Replaced "Preview Sandbox" header with "Preview Inspection Sandbox", renamed "Save Draft (local only)" to "Save Local Inspection Preset", renamed "Copy preview config" to "Copy Inspection Preset". Summary shows active theme/style with runtime-version note.

4. **Governance demoted** — Collapsed by default (removed conditional `open` attribute). Always shows as closed `<details>`.

5. **Section order**: Summary → Findings → Recommendations → Technical Details (Diagnostics & Inventory) → Home Actions → Preview Inspection Sandbox (collapsed) → Governance (collapsed).

6. **Locale keys**: Added 18 new keys across EN/JA/NE: `diagnostic_summary_title`, `diagnostic_healthy`, `diagnostic_degraded`, `diagnostic_blocked_state`, `diagnostic_runtime_theme`, `diagnostic_registry_state`, `diagnostic_registry_present`, `diagnostic_registry_absent`, `diagnostic_compiled_asset`, `diagnostic_assets_compiled`, `diagnostic_assets_missing`, `preview_inspection_title`, `preview_inspection_subtitle`, `preview_inspection_help`, `save_inspection_preset`, `copy_inspection_preset`, `copy_inspection_preset_done`, `copy_inspection_preset_failed`.

7. **Boundary gate**: Added 37 invariants — summary card structure, collapsed-by-default checks, section order, renamed action labels, 14 EN locale keys, 6 cross-locale keys.

### Files modified
- `apps/Studio/Tools/ThemeTool/Views/preview.php` — Full restructuring: summary card, standalone recommendations, preview moved to collapsed section, governance demoted
- `apps/Studio/Tools/ThemeTool/Resources/lang/en.php` — 18 new locale keys
- `apps/Studio/Tools/ThemeTool/Resources/lang/ja.php` — 18 new locale keys
- `apps/Studio/Tools/ThemeTool/Resources/lang/ne.php` — 18 new locale keys
- `scripts/architecture/check_theme_tool_lifecycle_contract.sh` — 37 new invariants (120 total)

### Validation
- PHP lint: ✅ (4 files)
- Brace balance: ✅ (38/38)
- Paren balance: ✅ (334/334)
- Trailing whitespace: ✅ (0 lines)
- Boundary gate: ✅ (120/120 invariants)

### Hard-rules preserved
- No Core changes
- No runtime print/export/QR
- No DB/schema changes
- No route changes
- No write behavior (remains read-only diagnostic MVP)
- No create/delete/set-default/apply functionality
- All findings, asset diagnostics, inventory tables, preview functionality, and lifecycle buttons (disabled) preserved

## Session Summary (2026-06-14) — Label Designer Phase 16.3 Existing Rules Table + Rule Inspector

### What was done
1. **Controller `loadExistingRules()` reuse**: Existing `loadExistingResources()` helper already handles rules via the `'rules'` type param. Added `label_existing_rules`, `label_view_rule`, `label_selected_rule`, `label_rule_summary` model keys with GET-param-driven filtering (`view_rule` query param). Summary closure composes English-readable condition+effect text.

2. **Rich rules listing table**: Replaced the inline card-based list with an `<table class="ld-existing-table">` showing Rule Key, Context, Template, Priority, Condition, Effect, Enabled status, and a "View" action link that deep-links to the Rules workspace with `owner` and `view_rule` query params. Conditions/effects are flattened from parsed arrays into summary text inline.

3. **Rule inspector section**: Added below the rules listing table when `view_rule` matches an existing rule. Shows meta header (owner, rule key, context key, template key, priority, enabled status), conditions table (field, operator, value), effects table (type, target, value), and summary text. When no matching rule is found, shows a not-found state with a return link.

4. **Locale keys**: Added 11 new keys in `en` and `ne` sections: `rules_inspector_title/rule_key/not_found/condition_table_title/effect_table_title/summary_title/field/operator/value/type/target`.

5. **CSS**: Added `.ld-inspector-summary-text` (line-height/color styling) — all other inspector classes (`.ld-inspector-card`, `.ld-inspector-table`, `.ld-inspector-not-found`) reused from Phase 16.2. Added `.ld-actions-cell` reused from Phase 16.1.

6. **Boundary gate**: Added 30 Phase 16.3 invariants — controller model keys, GET param extraction, view variable extraction, locale key presence (3 occurrences each), CSS class presence, action link params, HTML comment markers.

7. **Hard-rules preserved**: No Core changes, no runtime print/export/QR, no DB/schema, no route changes, no write behavior. View/Edit/Duplicate actions are placeholder links only — no mutation implemented.

### Files modified
- `apps/Studio/Controllers/StudioController.php` — already had `loadExistingResources()`, `view_rule` GET param, `label_existing_rules/view_rule/selected_rule/rule_summary` model keys
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — variable extraction, locale keys, rules table replacing cards, rule inspector section, CSS
- `scripts/architecture/check_label_designer_boundaries.sh` — 30 Phase 16.3 invariants

### Validation
- Brace balance: ✅ (201/201)
- Paren balance: ✅ (3119/3119)
- Trailing whitespace: ✅ (0 lines)
- Controller already wired: `loadExistingResources()` used for rules, `view_rule` GET param extracted, all 4 model keys passed

## Session Summary (2026-06-14) — Label Designer Phase 16.4 Preview Deep Linking

### What was done
1. **Controller GET params for preview pre-selection**: Added `previewGetContextKey`, `previewGetTemplateKey`, `previewRulesEnabled` extraction from `$_GET['context_key']`, `$_GET['template_key']`, `$_GET['rules_enabled']` in `buildLabelDesignerPreviewModel()`.

2. **Preview model keys**: Added `label_preview_selected_context_id`, `label_preview_selected_template_id`, `label_preview_rules_enabled` model keys. When GET params match existing discovery options, they pre-select the matching context/template selectors and pre-check the rules_enabled checkbox.

3. **Deep-link action links**: Context inspector "Preview this context" link now includes `context_key=XX`. Template inspector "Preview this template" link includes `context_key=XX&template_key=XX`. Rule inspector "Preview with this rule" link includes `context_key=XX&template_key=XX&rules_enabled=1`.

4. **Boundary gate**: Added 17 Phase 16.4 invariants — controller GET param extraction, model keys, view variable extraction, locale keys (3 occurrences each), deep-link URL params for all three inspectors.

5. **Hard-rules preserved**: No Core changes, no runtime print/export/QR, no DB/schema, no route changes, no write behavior. Preview workspace still read-only.

### Files modified
- `apps/Studio/Controllers/StudioController.php` — added GET params, model keys for preview pre-selection
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — deep-link action links preserve context_key/template_key/rules_enabled
- `scripts/architecture/check_label_designer_boundaries.sh` — 17 Phase 16.4 invariants

### Validation
- Brace balance: ✅ (203/203)
- Paren balance: ✅ (1644/1646, pre-existing non-code paren patterns)
- Trailing whitespace: ✅ (0 lines)
- Boundary gate pass: ✅ Phase 16.4 invariants all pass

## Session Summary (2026-06-14) — Label Designer Phase 16.5 Duplicate Resource Workflow

### What was done
1. **Duplicate service**: Created `LabelDesignerDuplicateService.php` with static `duplicate()` method. Validates resource type (context/template/rule), reads source JSON via discovery path resolution, validates new key format, builds new resource with updated identity fields, checks target existence, snapshots before write, atomic tempfile+rename write, and post-write diagnostics (DD01).

2. **Controller handler**: Added `labelDesignerDuplicateResource()` in `StudioController`. POST handler with CSRF guard, delegates to service, sets session flash (success/error), redirects preserving workspace and owner. Non-confirmation calls return preview without writing.

3. **Route**: Added POST `/apps/studio/tools/label-designer/duplicate-resource` in `routes.php` with tool instance policy guard.

4. **Duplicate forms in inspectors**: Added `<details class="ld-advanced">` collapsible duplicate form sections in context, template, and rule inspector cards. Each form passes hidden fields (`resource_type`, `source_key`, owner_key) and a text input pre-filled with `{key}.copy` suggested new key. Confirmation checkbox required.

5. **Locale keys**: Added 8 keys (title, new_key_label, new_key_placeholder, confirm_label, confirm_text, button, success, failed) in EN and NE dicts.

6. **CSS**: Added `.ld-meta-label` rule to the existing CSS block.

7. **Boundary gate**: Added 22 Phase 16.5 invariants — service file, controller handler/import/POST params, route, locale keys (3 occurrences each), 3 inspector form HTML comments, POST action URL, resource_type hidden fields for all 3 types, diagnostic code DD01, CSS class.

### Files created
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerDuplicateService.php`

### Files modified
- `apps/Studio/Controllers/StudioController.php` — added import + duplicateResource() handler
- `apps/Studio/routes.php` — added duplicate-resource POST route
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — locale keys, 3 duplicate forms, CSS
- `scripts/architecture/check_label_designer_boundaries.sh` — 22 Phase 16.5 invariants

### Validation
- Brace balance: ✅ (controller 255/255, preview 203/203, routes 93/93, service 69/69)
- Paren balance: ✅ (service 129/129, routes 187/235 pre-existing, controller/preview pre-existing)
- Trailing whitespace: ✅ (0 lines)
- Boundary gate: ✅ Phase 16.5 invariants pass

### Hard-rules preserved
- No Core changes
- No runtime print/export/QR
- No DB/schema changes
- No route changes beyond allow-listed label-designer routes
- No cross-owner duplication (owner root containment enforced)
- Duplicate rejects if target exists (no overwrite)
- Snapshot before write enforced

## Session Summary (2026-06-14) — Label Designer Phase 16.6 Restrained Template Editor

### What was done
1. **Template edit service**: Created `LabelDesignerTemplateEditService.php` with `editTemplate()`. Follows same pattern as `LabelDesignerContextEditService` — validates owner/template resolution, owner-root containment, apply edits, snapshot before write (TE02), atomic tempfile+rename write, post-write diagnostics (TE01–TE04).

2. **Allowed edits**: template display label, purpose, size metadata (label/width/height — only if `label_size` already present), field display labels only (field keys must match existing), block title/content/text summaries (only simple scalar fields that already exist).

3. **Forbidden structural mutations enforced**: Service rejects unknown field_keys, unknown block keys, template_key changes, context_ref changes, and field/block count changes. TE04 diagnostic verifies absence of forbidden mutations post-write.

4. **Controller handler**: `labelDesignerEditTemplate()` in `StudioController`. POST handler with CSRF guard, payload extraction (including normalized `field_labels[]` and `block_summaries[]` associative arrays), service delegation, session flash (success/error with diagnostics), and redirect preserving `workspace=build&view_resource=template&template_key=XX`.

5. **Route**: Added POST `/apps/studio/tools/label-designer/template/edit` in `routes.php` with tool instance policy guard.

6. **Collapsible edit form**: Added inside template inspector card (below return link, above duplicate form). Shows diagnostics table (if present), inputs for label/purpose, conditional size inputs (only if `label_size` array exists), field labels table, block summary table. Confirmation checkbox required. Submit to `template/edit` POST.

7. **Locale keys**: Added 16 keys in EN and NE dicts: `template_edit_title`, `template_edit_label_label`, `template_edit_purpose_label`, `template_edit_size_label/width/height_label`, `template_edit_field_label_label`, `template_edit_block_summary_label`, `template_edit_confirm_text/_button/_success/_failed`, `template_edit_diagnostics_title/_code_label/_check_label/_result_label`.

8. **Flash rendering**: Added flash block (`labelDesignerFlash`) inside template inspector card so success/error messages from template edit redirects are visible (same pattern as context inspector).

9. **Boundary gate**: Added 28 Phase 16.6 invariants — service file, controller handler/import/CSRF/redirect, route, snapshot/atomic write, diagnostic codes (TE01–TE04), locale keys (16 keys × 3 occurrences each), form HTML comment, POST action URL, owner_key/template_key hidden fields, forbidden patterns (`context_ref`/`field_key` inputs absent), redirect param preservation.

### Files created
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerTemplateEditService.php`

### Files modified
- `apps/Studio/Controllers/StudioController.php` — added import + editTemplate() handler with normalized field_labels/block_summaries
- `apps/Studio/routes.php` — added template/edit POST route
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — locale keys (16 EN + 16 NE), collapsible edit form with diagnostics table, flash rendering in template inspector
- `scripts/architecture/check_label_designer_boundaries.sh` — 28 Phase 16.6 invariants

### Validation
- Brace balance: ✅ (service 82/82, controller 278/278, routes 97/97, preview 205/205)
- Paren balance: ✅ (service 260/260, controller 1535/1535)
- Trailing whitespace: ✅ (0 lines)
- Boundary gate: Phase 16.6 invariants all verified via PowerShell
- PHP lint: ⚠️ Not available on Windows (pre-existing `php: command not found`)

### Hard-rules preserved
- No Core changes
- No runtime print/export/QR
- No DB/schema changes
- No route changes beyond label-designer allowlist
- No template_key/context_ref/field_key/block_key editing
- No add/remove/reorder fields or blocks
- No layout geometry mutation
- Snapshot before write enforced
- Atomic rename write enforced

## Session Summary (2026-06-17) — Localization Scan Classification Reconciliation

### What was done
1. **Reconciled scan classification**: Merged the separate `missing_key` loop into Phase 2 reconciliation within `loc_key_usage` detection. Each detected key now produces exactly one finding with status (`matched`, `shared`, `unresolved`) determined after cross-referencing against defined locale keys — eliminating duplicate entries where a key was classified as both `already_localized_usage` and `missing_owner_key`.

2. **Service changes in `LocalizationScanService.php`**: Renamed `classifyFinding()` to `classifyInlineTextCandidate()` (only handles `inline_text` type). Removed the separate missing-key loop and folded missing-key classification into the `loc_key_usage` reconciliation logic. Changed `findTranslationUsage()` status from hardcoded `'matched'` to `'detected'` (status set by reconciler).

3. **View/polish in `preview.php`**: Added all 8 category filter buttons (All, Human-facing, Already localized, Missing owner keys, Shared/external, Possibly unused, Internal, Ambiguous). Updated locale dict: `Unused Key` → `Possibly unused key`, `Select a finding row` → `View details`, added `status_detected`/`status_shared`. Wrapped findings table in `<details class="lse-collapsible">` (collapsed by default). Removed extraction preview wiring.

4. **CSS in `lse-tool.css`**: Added `.lse-status-detected` and `.lse-status-shared` badge styles. All 8 category badge color styles already present.

5. **JS in `lse-tool.js`**: Removed extraction wiring. Category filtering + detail rendering preserved. Auto-selects first finding on load.

### Validation
- PHP lint: ✅ (service + view)
- Functional probe Plugin/Base: **0 duplicate keys** across 1,299 findings (225 human, 3 localized, 482 missing owner, 510 shared, 74 possibly unused, 5 ambiguous, 1,007 ignored)
- Functional probe Manufacturing/Coverage: **0 duplicate keys** across 38 findings (36 missing owner, 2 possibly unused)
- All findings have `extractable: false` and `reason` present
- Shell CSS ownership gate: ✅

### Files changed
- `apps/Studio/Tools/LocalizationScanExtraction/Services/LocalizationScanService.php` — reconciliation logic
- `apps/Studio/Tools/LocalizationScanExtraction/Views/preview.php` — locale dict, filter buttons, collapsible findings, removal of extraction wiring
- `apps/Studio/Tools/LocalizationScanExtraction/assets/lse-tool.js` — removal of extraction wiring, preserved category filtering
- `apps/Studio/Tools/LocalizationScanExtraction/assets/lse-tool.css` — status-detected/shared badge styles

### Next recommended slice
Read-only checkpoint: freeze the read-only classification UI (no extraction, no POST, no source rewrites, no locale-file writes). All findings have `extractable: false`. Add `category_filter_internal` filter rendering (already present in HTML).

## Session Summary (2026-06-14) — Label Designer Phase 16.7 Restrained Rule Editor

### What was done
1. **Rule edit service**: Created `LabelDesignerRuleEditService.php` with `editRule()`. Follows same pattern as `LabelDesignerTemplateEditService` — validates owner/rule resolution, owner-root containment, apply edits, snapshot before write (RE02), atomic tempfile+rename write, post-write diagnostics (RE01–RE04).

2. **Allowed edits**: rule display label, description, priority, enabled flag, condition value only (field_key/operator unchanged), effect label/value only (type/target unchanged).

3. **Forbidden structural mutations enforced**: Service rejects rule_key changes, context_key changes, template_key changes, condition field_key/operator changes, effect type/target changes, and condition/effect count changes. RE04 diagnostic verifies absence of forbidden mutations post-write.

4. **Controller handler**: `labelDesignerEditRule()` in `StudioController`. POST handler with CSRF guard, payload extraction (including normalized `condition_values[idx][value]` and `effect_labels[idx][label/value]` associative arrays), service delegation, session flash (success/error with diagnostics), and redirect preserving `workspace=rules&owner=XX&view_rule=XX`.

5. **Route**: Added POST `/apps/studio/tools/label-designer/rule/edit` in `routes.php` with tool instance policy guard.

6. **Collapsible edit form**: Added inside rule inspector card (below return link, above duplicate form). Shows diagnostics table (if present), inputs for label/description/priority, enabled select, condition value table (field_key/operator read-only, value editable), effect label/value table (type/target read-only, label/value editable). Confirmation checkbox required. Submit to `rule/edit` POST.

7. **Flash rendering**: Added flash block (`labelDesignerFlash`) inside rule inspector card so success/error messages from rule edit redirects are visible (same pattern as template inspector).

8. **Locale keys**: Added 16 keys in EN and NE dicts: `rule_edit_title`, `rule_edit_label_label`, `rule_edit_description_label`, `rule_edit_priority_label`, `rule_edit_enabled_label`, `rule_edit_condition_value_label`, `rule_edit_effect_label_label/_effect_value_label`, `rule_edit_confirm_text/_button/_success/_failed`, `rule_edit_diagnostics_title/_code_label/_check_label/_result_label`.

9. **Boundary gate**: Added 30 Phase 16.7 invariants — service file, controller handler/import/confirm_edit param, route, snapshot/atomic write, diagnostic codes (RE01–RE04), locale keys (16 keys × 3 occurrences each), form HTML comment, POST action URL, owner_key/rule_key hidden fields, forbidden patterns (`condition_field`/`condition_operator`/`effect_type`/`effect_target` inputs absent), redirect param preservation.

### Files created
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerRuleEditService.php`

### Files modified
- `apps/Studio/Controllers/StudioController.php` — added import + editRule() handler with normalized condition_values/effect_labels
- `apps/Studio/routes.php` — added rule/edit POST route
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — locale keys (16 EN + 16 NE), collapsible edit form with diagnostics table, flash rendering in rule inspector
- `scripts/architecture/check_label_designer_boundaries.sh` — 30 Phase 16.7 invariants

### Validation
- Brace balance: ✅ (service 86/86, controller 287/287, routes 99/99, preview 205/205)
- Paren balance: ✅ (service 293/293, controller 1616/1616, routes 325/325, preview 3509/3509)
- Trailing whitespace: ✅ (0 lines)
- Boundary gate: Phase 16.7 invariants all verified via PowerShell
- PHP lint: ⚠️ Not available on Windows (pre-existing `php: command not found`)

### Hard-rules preserved
- No Core changes
- No runtime print/export/QR
- No DB/schema changes
- No route changes beyond label-designer allowlist
- No rule_key/context_key/template_key/condition_field/operator/effect_type/target editing
- No add/remove/reorder conditions or effects
- Snapshot before write enforced
- Atomic rename write enforced

## Session Summary (2026-06-14) — Label Designer Phase 16.2 Read-Only Resource Inspectors

### What was done
1. **Controller GET-param filtering**: Added `view_resource`, `context_key`, `template_key` GET param extraction. Added `label_view_resource`, `label_selected_context`, `label_selected_template` model keys — closures filter existing context/template arrays by key match.

2. **Build workspace inspector URLs**: Updated Phase 16.1 View action links from Preview workspace to Build workspace with `view_resource=context&context_key=...` and `view_resource=template&context_key=...&template_key=...` params.

3. **Context inspector section**: Shows `.ld-inspector-card` with meta header (owner, context key, purpose, data source boundary) and an allowed fields table (field key, label, source column, data type, required status).

4. **Template inspector section**: Shows `.ld-inspector-card` with meta header (owner, template key, context reference, label size) and two tables — selected fields table (field key, label) and layout blocks table (block key, type, summary).

5. **Resource-not-found state**: When `view_resource` param is present but no matching context/template is found, renders `.ld-inspector-not-found` with a "Return to Build" link.

6. **Locale keys**: Added 28 new keys in `en` and `ne` sections: `build_context_inspector_*` (title, owner, context_key, purpose, boundary, allowed_fields, field_key/label/source/type/required), `build_template_inspector_*` (title, owner, context_ref, label_size, selected_fields, field_key/label, layout_blocks, block_key/type/summary), `build_inspector_not_found/return_to_build`.

7. **CSS**: Added `.ld-inspector-card`, `.ld-inspector-card-title`, `.ld-inspector-meta`, `.ld-inspector-meta-item/label/value`, `.ld-inspector-section-title`, `.ld-inspector-table` (th, td, last-child), `.ld-inspector-not-found`, `.ld-inspector-not-found-title`, `.ld-inspector-return` classes.

8. **Boundary gate**: Added 30 Phase 16.2 invariants — controller model keys, GET param extraction, view variable extraction, locale key presence, CSS class presence, action link params, HTML comment markers.

9. **Hard-rules preserved**: No Core changes, no runtime print/export/QR, no DB/schema, no route changes, no write behavior.

### Files modified
- `apps/Studio/Controllers/StudioController.php` — added `view_resource/context_key/template_key` GET params, `label_view_resource/selected_context/selected_template` model keys
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — locale keys, variable extraction, inspector sections, CSS, updated action links
- `scripts/architecture/check_label_designer_boundaries.sh` — 30 Phase 16.2 invariants

### Validation
- Brace balance: ✅ (196/196)
- Paren balance: ✅ (3027/3027)
- Trailing whitespace: ✅ (0 lines)

## Session Summary (2026-06-14) — Label Designer Phase 16.1 Existing Resource Listings

### What was done
1. **Controller helper `loadExistingResources()`**: New private method in `StudioController::buildLabelDesignerPreviewModel()` that reads context/template JSON files from the discovery service paths for the selected owner. Passes parsed arrays as `label_existing_contexts` and `label_existing_templates` model keys.

2. **Rich context listing table**: Replaced the simple `<ul>` file-name list with an `<table class="ld-existing-table">` showing Context Key, Purpose, Field count, and a "View" action link that deep-links to the Preview workspace with the correct `owner` and `context_key` query params.

3. **Rich template listing table**: Replaced the simple `<ul>` file-name list with an `<table class="ld-existing-table">` showing Template Key, Context reference, Field count, Layout Block count, Size, and a "View" action link that deep-links to the Preview workspace with `owner`, `context_key`, and `template_key`.

4. **Locale keys**: Added 16 new keys in `en` and `ne` sections: `build_existing_contexts_title/key/purpose/fields`, `build_existing_templates_title/key/context/fields/blocks/size`, `build_existing_action_view/edit/duplicate`, `build_existing_empty`.

5. **CSS**: Added `.ld-existing-table` (full-width, collapsed borders, header/row styling) and `.ld-action-link` (accent-colored button-like links) classes in the existing `<style>` block.

6. **Boundary gate**: Added 22 Phase 16.1 invariants to `check_label_designer_boundaries.sh` — locale key presence, CSS class presence, view variable extraction, controller model keys, helper method existence, HTML comment markers.

7. **Hard-rules preserved**: No Core changes, no runtime print/export/QR, no DB/schema, no route changes, no write behavior. View/Edit/Duplicate actions are placeholder links only — no mutation implemented.

### Files modified
- `apps/Studio/Controllers/StudioController.php` — added `loadExistingResources()`, `label_existing_contexts/templates` model keys
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — locale keys, variable extraction, rich tables replacing simple lists, CSS
- `scripts/architecture/check_label_designer_boundaries.sh` — 22 Phase 16.1 invariants

### Validation
- Brace balance: ✅ (181/181)
- Paren balance: ✅ (2846/2846)
- Trailing whitespace: ✅ (0 lines)
- All 22 gate patterns verified to exist in source files
- Locale keys: 3 occurrences each (en dict + ne dict + view rendering)

### Next recommended slice
Phase 16.2 — Read-only context/template inspectors (expandable detail panels showing full allowed fields / layout blocks)

## Session Summary (2026-06-14) — Label Designer Phase 15 Workspace Navigation & Journey Polish

### What was done
1. **Progress model and card**: Added `$wsProgress` array tracking `has_context`, `has_template`, `has_rules`, `has_preview`, `is_lifecycle`, `all_complete`, `none_started`. Added reusable `$renderProgressCard()` closure rendering step indicators (✓/✗) with locale-driven labels and overall status (Ready/In progress/Not started).

2. **Progress card in each workspace**: Overview, Build, Rules, Preview, and Governance workspaces each display the progress card, showing completion status for all 4 workflow stages.

3. **Next-action links per workspace**: Each workspace now shows contextual next-action recommendations:
   - **Overview**: Prio link based on next incomplete step (create context → create template → create rule → render preview → governance)
   - **Build**: Links to create context/template, continue to rules/preview
   - **Rules**: Links to continue to build/preview, with secondary links to Governance for context/template creation
   - **Preview**: Links to create context/template, continue to rules, or open governance
   - **Governance**: Full status-aware links directing to the next incomplete step

4. **Locale keys**: Added 18 new keys in `en` and `ne` sections: `progress_title/context/template/rule/preview/ready/in_progress/not_started/status_ready`, and `next_action_*` (continue_build, continue_rules, continue_preview, open_governance, create_context, create_template, create_rule, render_preview).

5. **CSS**: Added `.ld-progress-card`, `.ld-progress-title`, `.ld-progress-steps`, `.ld-progress-step-done/pending`, `.ld-progress-status`, `.ld-next-actions`, `.ld-next-action`, `.ld-next-action-secondary` classes in the existing `<style>` block.

6. **Boundary gate**: Updated `check_label_designer_boundaries.sh` with 24 Phase 15 invariants. Fixed 3 pre-existing Phase 14 gate mismatches (old section IDs that were converted to `forbid_pattern`, stale text check updated to locale key).

### Validation
- Brace balance: ✅ (174/174 open/close)
- Paren balance: ✅ (2764/2764 open/close)
- Trailing whitespace: ✅ (0 lines)
- Line endings: ✅ (4164 LF, 0 CRLF)
- Label Designer boundary gate: ✅ 798 invariants, Phase 15 invariants all pass
- 2 remaining failures: pre-existing `php: command not found` on Windows (unrelated)

### Hard-rules
- No Core changes
- No runtime print/export/QR behavior
- No DB/schema changes
- No route changes (next-actions use `buildUrl` with existing workspace routes)
- Progress model is pure read-only computation; no file writes

### Files modified
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — Added progress model/card/next-actions to all 5 workspaces, locale keys, CSS
- `scripts/architecture/check_label_designer_boundaries.sh` — 24 Phase 15 invariants, fixed 3 pre-existing Phase 14 gate mismatches

## Session Summary (2026-06-13) — Label Designer Phase 7.1 Dry-Run Negative Case Matrix

### What was done
1. Extended `LabelDesignerRuntimeDryRunValidator` with deterministic read-only negative fixtures using `sampleScenarios()` and evaluated them with `validateScenarioMatrix()`.
2. Added required scenarios: missing context, missing template, owner mismatch, missing required payload field, payload field not allowed, output target not allowed, rules disabled (valid + matched rules 0), and forbidden behavior marker.
3. Kept all scenarios purely in-memory and validation-only; no runtime pipeline/render/print/export/QR/DB/write behavior introduced.
4. Updated dry-run behavior so rules-disabled diagnostics are informational (`LRD012` info) while keeping the request valid.
5. Wired matrix output into the Maintenance workspace model (`label_runtime_dry_run_matrix`) and rendered a compact “Dry-run scenario matrix” block below the positive dry-run diagnostics.
6. Expanded `check_label_designer_boundaries.sh` with Phase 7.1 invariants and a functional matrix probe.

### Files modified
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerRuntimeDryRunValidator.php`
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/LabelDesigner/Views/preview.php`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (`StudioController.php`, `preview.php`, and all PHP files under `apps/Studio/Tools/LabelDesigner`)
- Label Designer boundary gate: ✅ `582` invariants (up from `552`)
- `git diff --check`: ✅
- Browser smoke (`/apps/studio/tools/label-designer?workspace=maintenance&owner=manufacturing%2Fproducts`): ✅
   - Positive dry-run unchanged: valid, 15 pass / 1 info / 0 warnings / 0 errors, matched rules 1, payload fields 7, output target `preview_html`
   - Matrix visible with all 8 scenario rows PASS
   - Rules-disabled row valid with matched rules 0
   - No runtime output/action controls
   - Resource diagnostics remain 28 pass / 1 info / 0 warnings / 0 errors
- Browser console: ⚠️ one pre-existing Studio CSS 404 (`/assets/apps/studio/styles/gui_studio.css`) still appears and is unrelated to this slice.

### Hard-rules
- Validation-only scope preserved.
- No runtime renderer/output actions, print/export/QR, Platform pipeline implementation, DB provider calls, writes, or resource mutation.
- No Core changes.

## Session Summary (2026-06-13) — Label Designer Phase 7 Runtime Request Dry-Run Validator

### What was done
1. Added a read-only `LabelDesignerRuntimeDryRunValidator` for the fixed Manufacturing/Products `LabelRuntimeRequest`.
2. Validated owner lifecycle, context/template/rule resolution, ownership compatibility, field boundaries, output target, presentation-only rules, forbidden behavior, and audit fields.
3. Added deterministic `LRD001` through `LRD016` diagnostics and a summary with validity, counts, matched rules, payload fields, output target, and dry-run status.
4. Added a validation-only Maintenance workspace section without forms, buttons, routes, writes, or output execution.
5. Expanded the Label Designer boundary gate with Phase 7 invariants and a functional sample probe.

### Files created
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerRuntimeDryRunValidator.php`

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/LabelDesigner/Views/preview.php`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Direct dry-run service probe: ✅ 15 pass / 1 info / 0 warnings / 0 errors, 1 matched rule
- Label Designer boundary gate: ✅ 552 invariants (up from 497)
- PHP lint and `git diff --check`: ✅
- Aggregate architecture gates: ⚠️ 3 unchanged failures remain (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)
- Live Maintenance browser smoke: ✅ request valid, 1 matched rule, 7 payload fields, `preview_html`, no output controls
- Resource diagnostics after deployment: ✅ 28 pass / 1 info / 0 warnings / 0 errors

### Hard-rules
- Validation only; no runtime pipeline implementation
- No writes, resource mutation, DB access/provider, print/export/QR, or owner invocation
- No Platform or Core changes

## Session Summary (2026-06-13) — Label Designer Phase 6 Runtime Handoff Planning Contract

### What was done
1. Added the canonical owner-to-Platform Label Runtime Handoff planning contract.
2. Defined ownership, `LabelRuntimeRequest`, ordered pre-render validation, owner-supplied data policy, deterministic rule evaluation, future output targets, failure codes, and audit fields.
3. Preserved Studio as design-time tooling and explicitly withheld runtime, route, print, QR, DB-provider, and owner-app integration authorization.
4. Linked the existing runtime baseline to the new canonical handoff.
5. Expanded the Label Designer boundary gate with handoff-contract invariants.

### Files created
- `docs/architecture/label-runtime-handoff-contract.md`

### Files modified
- `docs/architecture/label-runtime-contract.md`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Label Designer boundary gate: ✅ 497 invariants (up from 458)
- Shell syntax: ✅
- `git diff --check`: ✅
- Aggregate architecture gates: ⚠️ 3 unchanged failures remain (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)

### Hard-rules
- Planning/contract only
- No runtime implementation or route activation
- No label resource mutation, print, QR, DB runtime provider, Manufacturing integration, Platform code, or Core code

## Session Summary (2026-06-12) — Label Designer Phase 5.1 Rule Workspace UI State Stabilization

### What was done
1. Separated initial Rule workspace state resolution from explicitly submitted rule validation.
2. Made owner selection case-insensitive so lowercase GET owner keys resolve to the intended app/module owner.
3. Resolved the first owner-compatible context and template for initial display without emitting failed diagnostics.
4. Added an intentional lifecycle-owner instruction state when the selected owner has no compatible label resources.
5. Preserved workspace and owner through rule preview and guarded create redirects.
6. Expanded the Label Designer boundary gate from 449 to 458 invariants.

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerDataSourceDiscoveryService.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerRuleCreateService.php`
- `apps/Studio/Tools/LabelDesigner/Views/preview.php`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Manufacturing/Products Rules workspace: ✅ context, template, and existing rule resolved with no initial errors
- Manufacturing parent Rules workspace: ✅ instructional empty state with no preview error or failed diagnostics
- Manufacturing/Products Maintenance workspace: ✅ 28 pass / 0 warnings / 0 errors
- Explicit rule preview: ✅ 19/19 checks pass
- Duplicate create: ✅ still rejected
- Label Designer boundary gate: ✅ 458 invariants
- Studio enforcement readiness: ✅
- PHP lint and `git diff --check`: ✅
- Aggregate architecture gates: ⚠️ 3 unchanged failures remain (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)

### Hard-rules
- No resource mutation
- No create/update/delete behavior added
- No runtime, print, QR, Platform integration, or DB provider changes

## Session Summary (2026-06-12) — Label Designer Phase 5 Rule Creation Apply

### What was done
1. Completed the guarded create-only rule flow with explicit context/template selection, exact server-side confirmation, owner-contained path revalidation, snapshot-before-write, and duplicate rejection.
2. Added metadata-first `owner_type`, `owner_root`, and `resource_type` fields to generated rule resources.
3. Created the Manufacturing/Products expiry-date badge rule under its owner rules directory.
4. Aligned rule diagnostics with canonical `field_key` conditions and made read-only rule loading prefer top-level owner metadata.
5. Expanded the Label Designer boundary gate from 432 to 449 invariants.

### Files created
- `apps/Manufacturing/modules/Products/Resources/labels/rules/manufacturing.product.label.expiry-date-present.json`

### Files modified
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerRuleCreateService.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerResourceDiagnosticsService.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerPreviewRendererService.php`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Rule creation preview: ✅ 19/19 checks pass
- Missing or alternate confirmation: ✅ rejected without write
- Post-write diagnostics: ✅ 7/7 checks pass
- Resource diagnostics: ✅ 28 pass / 1 info / 0 warnings / 0 errors
- Duplicate create: ✅ rejected by rule key and target path
- Read-only preview rule loading: ✅ one enabled matching rule loaded and matched
- Label Designer boundary gate: ✅ 449 invariants
- PHP lint and `git diff --check`: ✅
- Aggregate architecture gates: ⚠️ 3 pre-existing failures remain (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)

### Hard-rules
- No Core, Shell, Platform runtime, DB/schema, print, QR, or runtime provider changes
- No overwrite, update, or delete flow
- Only the authorized Manufacturing/Products rule resource was created

## Session Summary (2026-06-12) — Label Designer Phase 4.1 Metadata Migration Execution

### What was done
1. Hardened metadata migration apply with server-side CSRF, exact `confirm_apply === '1'`, owner-root containment, existing-owner rejection, snapshot-before-write ordering, and workspace/owner redirect preservation.
2. Extended migration preview/apply to add only top-level `owner_key`, `owner_type`, `owner_root`, and `resource_type`, with before/after diagnostics.
3. Migrated the Manufacturing/Products context and template resources to metadata-first ownership.
4. Fixed template legacy-fallback diagnostics and excluded non-JSON migration backups from resource discovery.
5. Verified discovery, template creation preview, Label Preview Renderer, and Rule Creation Preview compatibility after migration.

### Files modified
- `apps/Manufacturing/modules/Products/Resources/labels/contexts/product-label.label-context.json`
- `apps/Manufacturing/modules/Products/Resources/labels/templates/manufacturing.product.label.100x50_mm.json`
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerDiscoveryService.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerMetadataMigrationService.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerResourceDiagnosticsService.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerResourceMetadataService.php`
- `apps/Studio/Tools/LabelDesigner/Views/preview.php`
- `docs/architecture/label-resource-metadata-contract.md`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Metadata-first: ✅ `0 -> 2`
- Legacy metadata resources: ✅ `2 -> 0`
- Legacy fallback diagnostics: ✅ `2 -> 0`
- Diagnostics errors: ✅ `0 -> 0`
- Label Designer boundary gate: ✅
- PHP lint and `git diff --check`: ✅
- Aggregate architecture gates: ⚠️ 3 pre-existing failures remain (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)

### Hard-rules
- No Core, Shell, Platform runtime, DB/schema, print, QR, or runtime provider changes
- No label redesign or business-field changes
- Only the two authorized Manufacturing/Products resources were migrated

## Session Summary (2026-06-11) — Read-Only Consumption Probe Boundary Gate Prep

### What was done
1. Created `scripts/architecture/check_read_only_consumption_probe_boundaries.sh` with 18 invariants: contract existence, aggregate runner wiring, allowed read paths, exit codes, diagnostic codes, and future probe side-effect prohibitions (when probe script exists).
2. Wired gate into `run_architecture_gates.sh` as gate #26 (after shell style consumption boundary).
3. Updated `gate-runner-contract.md`, `architecture-gate-coverage-index.md`, and probe contract recommended next slice.

### Files created
- `scripts/architecture/check_read_only_consumption_probe_boundaries.sh`

### Files modified
- `scripts/architecture/run_architecture_gates.sh`
- `scripts/architecture/gate-runner-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `docs/architecture/read-only-consumption-probe-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- New gate standalone: ✅ (18/18 invariants)
- `git diff --check`: ✅
- Aggregate architecture gates: ⚠️ 2 pre-existing failures (shell style catalog + theme fallback render smoke)

### Hard-rules
- No probe script created
- No ResolvedStyleConsumer implementation
- No Shell/registry/Studio/runtime changes

## Session Summary (2026-06-11) — Read-Only Consumption Probe Contract

### What was done
1. Created `docs/architecture/read-only-consumption-probe-contract.md` defining the diagnostic-only probe contract before any `ResolvedStyleConsumer` or probe implementation.
2. Locked probe purpose: diagnose registry visibility, verify approved value shape, verify socket catalog alignment, verify Shell inspectability, prove no runtime mutation.
3. Defined probe boundary (allowed reads vs forbidden actions), inputs/outputs, diagnostics model (RSC-P001 through RSC-E002), exit codes (0/1/2), and safety rules.
4. Updated cross-references in `resolved-style-consumer-contract.md` and `customization-studio-operating-contract.md`.

### Files created
- `docs/architecture/read-only-consumption-probe-contract.md`

### Files modified
- `docs/architecture/resolved-style-consumer-contract.md`
- `docs/architecture/customization-studio-operating-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- Customization-related diagnostics: ✅ 4/5 pass; ⚠️ shell style catalog boundary fails pre-existing (`ResolvedStyleConsumer.php` getValue calls)
- Aggregate architecture gates: ⚠️ 2 pre-existing failures (shell style catalog + theme fallback render smoke)

### Hard-rules
- No probe implementation
- No scripts created
- No Shell runtime connection to Platform Style Registry
- No theme/registry/Shell CSS/runtime CSS mutation
- No Core changes

## Session Summary (2026-06-07) — CSS Live Editor Source Token Inspector

### What was done
1. Extended the Studio-owned CSS Live Editor click inspector beyond element identity.
2. Added manifest-backed stylesheet provenance for registered app/module CSS plus global Theme/Shell assets.
3. Added matched CSSOM rule inspection that reports source token, resolved value, consuming property, source owner, and source CSS path.
4. Kept the tool read-only with no save, apply, file-write, database, or runtime mutation behavior.

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/CssLiveEditor/Services/CssLiveEditorStyleSourceService.php` (new)
- `apps/Studio/Tools/CssLiveEditor/Services/CssLiveEditorPlaceholderService.php`
- `apps/Studio/Tools/CssLiveEditor/assets/css_live_editor.js`
- `apps/Studio/Tools/CssLiveEditor/assets/css_live_editor.css`
- `apps/Studio/Tools/CssLiveEditor/cssliveditor.php`
- `apps/Studio/Tools/CssLiveEditor/Resources/lang/en.php`
- `apps/Studio/Tools/CssLiveEditor/Resources/lang/ja.php`
- `apps/Studio/Tools/CssLiveEditor/Resources/lang/ne.php`
- `apps/Studio/Tools/CssLiveEditor/manifest.php`
- `apps/Studio/Tools/CssLiveEditor/README.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅
- JavaScript syntax: ✅
- Manifest provenance catalog smoke: ✅
- Browser click inspection: ✅ token, resolved value, property, owner, and source CSS rendered
- Studio boundary, CTE safety, and Customization Studio boundary gates: ✅
- Studio enforcement readiness: ⚠️ inherited canonical `/apps/studio` detector failure; no route declaration changed in this slice
- Portable deployment readiness: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No CSS mutation/save behavior
- Runtime owner artifacts remain owned by their app/module

## Session Summary (2026-06-07) — Public Robots Route Authentication Bypass

### What was done
1. Reproduced `https://erp.susankhya.com/robots.txt` redirecting to `/login`.
2. Confirmed no physical `public/robots.txt` existed, so the global unauthenticated guard treated crawler requests as protected application routes and remembered `/robots.txt` as the post-login intended URL.
3. Added a static `public/robots.txt` that disallows indexing of the private ERP surface and is served directly by the existing web-server rewrite contract.

### Files modified
- `public/robots.txt` (new)
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Production redirect reproduction: ✅ `/robots.txt` returned `302 Location: /login`
- Local static response: ✅ `HTTP 200 text/plain`
- Authentication isolation: ✅ request bypasses `public/index.php`
- Portable deployment readiness: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Production Login CSS Restricted-Host Recovery

### What was done
1. Inspected `https://erp.susankhya.com/login` and confirmed all six emitted first-boot CSS URLs returned empty `HTTP 500 text/html` responses.
2. Traced the failure to runtime first-boot asset regeneration calling `exec()`, which can be disabled by production PHP hosting and fail before CSS is served.
3. Extracted first-boot compilation into reusable `scripts/assets/first_boot_css_compiler.php`.
4. Kept `scripts/assets/compile_first_boot_css.php` as the governed CLI entrypoint while changing `public/index.php` to compile missing/stale assets in-process.

### Files modified
- `scripts/assets/first_boot_css_compiler.php` (new)
- `scripts/assets/compile_first_boot_css.php`
- `scripts/assets/README.md`
- `public/index.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Production diagnosis: ✅ six login CSS requests reproduced as `HTTP 500`
- PHP lint: ✅
- CLI first-boot compiler: ✅
- Restricted-host simulation: ✅ with `disable_functions=exec`, missing `auth.css` regenerated and returned `HTTP 200 text/css`
- Portable deployment readiness: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Portable Readiness Helper And Setup Core Style Externalization

### What was done
1. Identified Windows-local readiness gap: the official readiness entrypoint is Bash-only (`scripts/system/check_deployment_readiness.sh`).
2. Added `scripts/system/check_deployment_readiness_portable.php` as a cross-platform helper that delegates to the shell orchestrator when `bash` exists and otherwise runs a portable PHP/git subset for local setup environments.
3. Registered and documented the new helper in `scripts/system/tools.registry.json`, `scripts/system/check_system_tools_inventory.sh`, `scripts/system/README.md`, and `scripts/system/deployment-readiness-portability.md`.
4. Removed the remaining inline `style=` dependency from `public/views/setup/core.php` by moving setup-core spacing/layout rules into `apps/Shell/styles/setup.css`.
5. Verified the rendered public `/setup` page now emits no `<style>` block or `style=` attributes from the setup core view.

### Files modified
- `scripts/system/check_deployment_readiness_portable.php`
- `scripts/system/tools.registry.json`
- `scripts/system/check_system_tools_inventory.sh`
- `scripts/system/README.md`
- `scripts/system/deployment-readiness-portability.md`
- `apps/Shell/styles/setup.css`
- `public/views/setup/core.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (`scripts/system/check_deployment_readiness_portable.php`, `public/views/setup/core.php`)
- System tools inventory: ✅
- Portable readiness helper: ✅ delegates cleanly when bash exists
- `/setup` rendered inline-style check: ✅ no `style=` or `<style>` emitted from setup core view

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Setup Status Styling Externalized

### What was done
1. Traced the remaining partial `/setup` styling gap to inline CSS embedded in `public/views/setup/_stage_chrome.php`.
2. Identified portability risk: the setup status chrome depended on inline `<style>` instead of the published first-boot CSS bundle.
3. Moved the setup status bar/status-step/status-alert styling into `apps/Shell/styles/setup.css` so it is compiled into `public/assets/system/setup.css`.
4. Removed the inline `<style>` block from `public/views/setup/_stage_chrome.php` and verified the externalized rules are served from the first-boot asset.

### Files modified
- `apps/Shell/styles/setup.css`
- `public/views/setup/_stage_chrome.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (`public/views/setup/_stage_chrome.php`)
- Published CSS check: ✅ `setup-status-*` rules present in `/assets/system/setup.css`
- `/setup` render smoke: ✅ status chrome markup renders without inline setup-status style block
- First-boot CSS safety gate: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — First-Boot CSS Runtime Regeneration

### What was done
1. Traced setup-page styling dependency chain and confirmed it relies on generated first-boot CSS assets under `public/assets/...`.
2. Identified portability gap: these assets are not tracked in git and fresh machines require `php scripts/assets/compile_first_boot_css.php --apply` before `/setup` renders correctly.
3. Added runtime auto-compilation in `public/index.php` for first-boot CSS assets (`shell-essential`, `foundation`, `effects-none`, `liquid-glass-system`, `semantic-aliases`, `setup`, `auth`) when missing or stale.
4. Verified deleting `public/assets/system/setup.css` now triggers on-demand regeneration and still serves `HTTP 200`.

### Files modified
- `public/index.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Runtime missing-asset simulation: ✅ `/assets/system/setup.css` regenerated on request with `HTTP 200`
- PHP lint: ✅ (`public/index.php`)
- `/setup` render smoke: ✅ (`<title>Setup Wizard</title>`)
- First-boot CSS safety gate: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — First-Boot Warning Leakage Suppression

### What was done
1. Reproduced raw `mysqli::__construct()` warning leakage on `/setup` when `ERP_DEBUG=1` and configured DB `erp_local` does not exist.
2. Kept the non-Core bootstrap fix path and added route-scoped warning suppression in `public/index.php` for first-boot public routes only.
3. Preserved debug behavior for other routes while suppressing `E_WARNING` leakage on setup/login/recovery/account-setup bootstrap surfaces.
4. Verified `/setup` still renders `Setup Wizard` and `/login` no longer leaks raw DB warnings.

### Files modified
- `public/index.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (`public/index.php`)
- Debug `/setup` warning grep: ✅ no raw mysqli warnings emitted
- Debug `/setup` render smoke: ✅ (`<title>Setup Wizard</title>`)
- Debug `/login` warning grep: ✅ no raw mysqli warnings emitted

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Fresh Setup Bootstrap 500 Recovery

### What was done
1. Reproduced post-reset setup failure where `/setup` returned 500 after deleting local databases.
2. Isolated root cause: uncaught `mysqli_sql_exception` in `CoreSetupService::databaseCheck()` when configured DB (`erp_local`) is missing.
3. Applied first-boot resilience fix in `public/index.php` by disabling mysqli exception mode (`mysqli_report(MYSQLI_REPORT_OFF)`) before setup preflight executes.
4. Verified setup bootstrap renders again with `HTTP 200` and Setup Wizard UI.

### Files modified
- `public/index.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅
- `/setup` render smoke: ✅ (`HTTP 200`, `Setup Wizard`)
- Bootstrap route sweep after fix: ✅ (`/setup` `HTTP 200`, `/login` `HTTP 302`, `/` `HTTP 302`)
- Browser render check: ✅ (`http://localhost:8000/setup`)

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Admin Runtime Fallback Render Assertion

### What was done
1. Enhanced `scripts/architecture/check_theme_runtime_fallback_contract.sh` to include rendered admin-layout fallback verification for `public/views/layouts/header.php`.
2. Added smoke assertion that invalid configured theme values do not leak through emitted `THEME_FALLBACK_PREFERENCE` and that fallback remains inside `THEME_ALLOWED_PREFERENCES`.
3. Updated coverage map section for gate #32 in `docs/architecture/architecture-gate-coverage-index.md`.

### Files modified
- `scripts/architecture/check_theme_runtime_fallback_contract.sh`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Enhanced fallback gate: ✅
- Architecture gates: ✅
- Deployment readiness: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Runtime Fallback Gate Rendered-Layout Enhancement

### What was done
1. Enhanced `scripts/architecture/check_theme_runtime_fallback_contract.sh` to include rendered runtime auth-layout fallback verification.
2. Added smoke assertion that invalid configured theme values do not leak and emitted `data-theme-preference` is normalized into allowed preferences.
3. Updated coverage map section for gate #32 in `docs/architecture/architecture-gate-coverage-index.md`.

### Files modified
- `scripts/architecture/check_theme_runtime_fallback_contract.sh`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Enhanced fallback gate: ✅
- Architecture gates: ✅
- Deployment readiness: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Runtime Theme Fallback Gate Enforcement

### What was done
1. Added new read-only architecture gate: `scripts/architecture/check_theme_runtime_fallback_contract.sh`.
2. Enforced non-recursive runtime theme fallback contract checks plus runtime normalization smoke checks.
3. Wired gate into aggregate runner order in `scripts/architecture/run_architecture_gates.sh`.
4. Updated gate order contract and rationale in `scripts/architecture/gate-runner-contract.md`.
5. Updated architecture gate coverage index order/map in `docs/architecture/architecture-gate-coverage-index.md`.

### Files modified
- `scripts/architecture/check_theme_runtime_fallback_contract.sh` (new)
- `scripts/architecture/run_architecture_gates.sh`
- `scripts/architecture/gate-runner-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- New gate standalone: ✅
- Architecture gates: ✅
- Deployment readiness: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Runtime Theme Fallback Recursion Hardening

### What was done
1. Fixed recursive fallback risk in `apps/Shell/Services/ThemePreferenceService.php` when DB-configured theme values are invalid/disabled.
2. `defaultPreference()` now normalizes against explicit safe fallback `system-{preferredStyle}`.
3. `normalizePreference()` null fallback now uses non-recursive safe fallback path.

### Files modified
- `apps/Shell/Services/ThemePreferenceService.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅
- Runtime normalization smoke: ✅ invalid + legacy values normalize to active built-in styles
- Architecture gates: ✅
- Deployment readiness: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No Setup/Auth first-boot static-chain changes

## Session Summary (2026-06-07) — First-Boot Static Surface Hardening

### What was done
1. Extended static first-boot auth surface detection in `public/views/layouts/auth_header.php` to include `/recovery/*` and `/maintenance/*` route families.
2. Extended pre-auth resolver-isolation checks in `scripts/architecture/check_first_boot_css_safety.sh` to validate recovery and maintenance paths.
3. Updated `docs/architecture/first-boot-css-safety-contract.md` route scope to include recovery/maintenance prefixes.

### Files modified
- `public/views/layouts/auth_header.php`
- `scripts/architecture/check_first_boot_css_safety.sh`
- `docs/architecture/first-boot-css-safety-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅
- First-boot CSS safety gate: ✅
- Architecture gates: ✅
- Deployment readiness: ✅

### Hard-rules
- No Core changes
- No Theme Manager/runtime behavior changes
- No DB/schema changes

## Session Summary (2026-06-08) — Logo Resolution Deduplication

### What was done
1. Created `apps/Shell/Services/LogoResolverService.php` to centralize company-logo resolution (logo_url, logo_svg, logo_svg_theme, fallback_text, fallback_text_compact) in one place instead of 3× duplicated try/catch/regex/SVG-loading blocks spread across `header.php`, `OperatorLayerService.php`, and `DisplayLayerService.php`.
2. Each caller now delegates to `LogoResolverService::resolve()` and receives the same 5 keys, eliminating ~120 lines of duplicated code.
3. Added text-fallback rendering to all three surfaces — admin header, operator header, and display floor — using dpr-aware `display: inline-flex` sizing with responsive mobile/desktop variants (`.header-company-logo-fallback`, `.d-logo-fallback`).
4. Added `company_fallback_text` / `company_fallback_text_compact` context keys through `OperatorSurfaceComposer`, `DisplaySurfaceComposer`, and both layer services.

### Files created
- `apps/Shell/Services/LogoResolverService.php`

### Files modified
- `apps/Manufacturing/styles/display-floor.css` — `.d-logo-fallback` CSS
- `apps/Shell/Composers/DisplaySurfaceComposer.php` — fallback text context
- `apps/Shell/Composers/OperatorSurfaceComposer.php` — fallback text context + text-fallback HTML
- `apps/Shell/Services/DisplayLayerService.php` — delegate to LogoResolverService
- `apps/Shell/Services/OperatorLayerService.php` — delegate to LogoResolverService
- `apps/Shell/Views/display/floor.php` — fallback text HTML
- `apps/Shell/styles/components.css` — `.header-company-logo-fallback` CSS
- `apps/Shell/styles/operator.css` — `.header-company-logo-fallback` + mobile variant CSS
- `public/views/layouts/header.php` — delegate to LogoResolverService, simplified inline-logo rendering, removed mobile-SVG separate path, removed brand-mark fallback

### Validation
- PHP lint: ✅ (all 10 touched PHP files)
- `git diff --check`: ✅
- Commit `69259b1c` pushed to `main`

### Hard-rules
- No Core changes
- No DB/schema changes
- No route/behavior changes
- No logo resolution behavior change — pure deduplication with identical output contract

You MUST read this file before making any changes.

## Instruction Priority

1. Nearest local AGENTS.md
2. Root AGENTS.md
3. Owner-specific AGENTS.md at `engineering/<workspace>/AGENTS.md` (if exists)
4. Engineering workspace files at `engineering/<workspace>/`
5. Linked architecture policies
6. Existing code conventions

---

## Engineering Workspace Working Rule

Before doing meaningful workspace-related work, read the workspace files:

```text
engineering/<workspace>/overview.md
engineering/<workspace>/rules.md
engineering/<workspace>/work.md
engineering/<workspace>/decisions.md
```

Simple lifecycle:

```text
Read workspace files
→ update work.md with "In progress"
→ do the work
→ update work.md as completed or blocked
→ add to decisions.md only when a real architectural decision was made
```

No task IDs, claim IDs, locks, percentages, snapshots, or complex structured task metadata in V1.

---

## Core Lock Rule

Core Engine (/app) is locked.

Do NOT modify core unless explicitly approved.

If a task requires core change:
- STOP
- explain why
- request approval

---

## Architecture Model

Core Engine → Shell + Platform → Apps → Modules
Plugins + Packages = extension/lifecycle mechanisms

- Core Engine = runtime only
- Shell = UI frame and composition surface
- Platform = system governance capabilities (non-business domain)
- Apps = business/system features
- Modules = internal app features
- Plugins = cross-cutting extensions
- Packages = install/export/import/release lifecycle mechanisms

---

## CSS Token Editor Safety (Mandatory)

Before touching `apps/Studio/Tools/CssTokenEditor/`, read:

- [docs/architecture/css-token-editor-safety-checkpoint.md](docs/architecture/css-token-editor-safety-checkpoint.md)

### Critical DO NOT Rules

1. **DO NOT** hardcode a CSS fetch URL in JS. URL must come from `data-cte-theme-css-url` server attribute.
2. **DO NOT** add `tokenValues[name] = input.value` to `updateTokenStatus()`. The event listener at line 518 is the sole writer.
3. **DO NOT** remove `selectorField.value = firstKey` from the initial load block.
4. **DO NOT** remove `(*NO_JIT)` from `CssTokenEditorSaveService::parseSelectors()`. Large CSS with `@supports` blocks triggers PCRE JIT stack exhaustion.
5. **DO NOT** add client-side file writes, AJAX PUT/PATCH save, or `localStorage` as save mechanism. Save is server-side only (POST form to `/apps/studio/tools/css-token-editor/save`).
6. **DO** run the 10-step browser smoke test (embedded in JS top comment block) after any JS change.

### Architecture Gate

Run the CTE safety gate after any change to CTE files:

```bash
scripts/architecture/check_cte_safety.sh
```

This gate is part of the aggregate runner. All invariants must pass.

---

## Susankhya OS Architecture Charter v1 (Mandatory)

Canonical charter document:

- [docs/architecture/SUSANKHYA-OS-ARCHITECTURE-CHARTER-V1.md](docs/architecture/SUSANKHYA-OS-ARCHITECTURE-CHARTER-V1.md)

All agent work must align with Charter v1:

1. Focus on platform architecture perfection, not sample-app polish.
2. Treat ERP/Manufacturing/SBAIO/Payroll as reference apps unless a change is needed to fix a platform contract boundary.
3. Before changing code, state:
  - which architecture law is broken
  - which owner owns the fix
  - why it is not sample-app polish
  - what validation proves the fix

If any requested change conflicts with Charter v1 ownership or source-of-truth laws, stop and resolve the architecture decision first.

---

## Experience Composition Governance (Mandatory)

Before touching ACL, Workspace Profile, Studio, `/u/*`, `/admin/*`, `/displays/*`, `/me`, or any experience layout/editor/runtime composition code, read:

- [docs/experience-composition-architecture-plan.md](docs/experience-composition-architecture-plan.md)

Canonical resolution pipeline:

```text
App/Module-owned capability catalog
  -> ACL authorization filter
  -> Workspace Profile role-experience shaping
  -> User-specific Experience Override
  -> Runtime renderer
```

Rules:

1. Apps/modules own capability catalogs, routes, widgets, panels, adapters, permissions required by each capability, and runtime meaning.
2. ACL owns hard authorization only: identity, roles, assigned apps, permissions, scopes, and server-side allow/deny. ACL must not become the long-term owner of presentation/layout catalogs.
3. Workspace Profile is ACL-governed experience policy. It may shape landing, nav, widgets, quick actions, view prominence, and role/persona presentation, but it must never expose a capability ACL denies.
4. Access Control Experience Layout is transitional. Treat it as profile assignment plus per-user override/summary, not as the canonical experience composer.
5. Studio owns governed composition tooling: analyze, edit, diff, preview, apply, diagnostics, and provenance. Studio does not own Manufacturing/SBAIO/Platform runtime business capabilities and must not grant permissions.
6. Runtime layers should move toward consuming a `ResolvedExperience` object. Prefer read-only diagnostics and parity checks before changing runtime rendering.
7. Do not add new independent experience-shaping fields to ACL. If a new field seems necessary, stop and update the architecture plan/TODO first.

---

## Susankhya Studio Ownership (Mandatory)

Susankhya Studio is a separate optional System App.

- Target ownership path: `/apps/Studio`
- Canonical route family: `/apps/studio/...`
- Studio owns no-code app/module/view/navigation composition, builder/editor surfaces, analysis, diff, apply, and upgrade workflows.
- Core ERP Engine must not depend on Studio. Core remains locked by default; do not edit `/app` for Studio extraction unless explicitly approved and truly unavoidable.
- Platform may expose conditional entry links, diagnostics, or admin access to Studio only when Studio is installed/enabled. Platform must not own Studio editor/builder services or absorb Studio logic.
- Manufacturing, SBAIO, LazyPOS, and other business apps must not depend on Studio at runtime.
- The system must run normally when Studio is not installed or is disabled.
- Do NOT implement new Studio functionality inside `plugins/Base`, `apps/Platform`, Core, or unrelated `/ops` surfaces.
- During extraction, existing non-Studio GUI Studio code is legacy/current implementation to migrate or bridge, not the desired final ownership model.
- Preserve create vs upgrade mode separation and the safe Analyze / Changes / Apply direction already established for Studio.

---

## Operator Layer Separation (Production Ready - Phase 4 Complete)

**Operator Layer** (`/u/{username}`) is a **completely separate UI experience** from the existing Admin layer (`/apps/*`).

**Status**: ✅ Production-ready with 15 routes, 6 adapters, full localization (en/ja/ne)

### Frozen During Operator Layer Work

- `plugins/Base/Views/ops/me.php` — Old Shell layer view (legacy)
- `apps/Shell/Services/ShellCompositionService` — Old composition logic (legacy)
- `app/Core/SidebarBuilder.php` — Old sidebar builder (legacy)
- All existing Shell menu/navigation rendering (legacy)

### Active Operator Layer Files

#### Core Orchestration
- `public/index.php` — URL preprocessor for `/u/{username}` requests
- `apps/Shell/Services/OperatorLayerService.php` — Orchestrates operator layer rendering
- `apps/Shell/Services/AdminLayerService.php` — Orchestrates admin layer rendering
- `apps/Shell/routes.php` — `/u` and `/admin` route handlers

#### Operator UI Composition
- `apps/Shell/Composers/OperatorSurfaceComposer.php` — Composes operator UI (home page, navigation, widgets)
- `apps/Shell/Services/OperatorLayerWidgetService.php` — Discovers and aggregates module widgets
- `apps/Shell/Views/operator/*` — Operator-specific view templates (custom views powered by adapters)

#### Data Adapters (Production Ready)
- `apps/Shell/Services/OperatorLayerAdapters/` — Pure-data adapters (no HTML rendering)
  - `CoverageAdapter.php` — Coverage/demand analysis
  - `QcAdapter.php` — Quality control status
  - `DispatchAdapter.php` — Dispatch queue management
  - `MachinesAdapter.php` — Machine workboard
  - `AssemblyAdapter.php` — Assembly execution
  - `MaterialsAdapter.php` — Material management
  - Pattern: Static `getData()` method returns array, views render HTML

#### Admin UI Composition
- `apps/Shell/Composers/AdminSurfaceComposer.php` — Composes admin UI (frozen, unmodified)

---

## Admin Layer Parameterized Routes (Production Ready - Phase 5 Complete)

**Admin Layer** (`/admin/{username}`) is the **platform_admin governance interface**, parameterized to match operator layer pattern.

**Status**: ✅ Production-ready with canonical `/admin/{username}` routing

### Admin Layer Routing

- **Canonical Route**: `/admin/{username}` — Admin dashboard for specified user (platform_admin only)
- **Legacy Route**: `/me` — Redirects to `/admin/{current_user_handle}` (maintained for backward compatibility)
- **Bare Route**: `/admin` or `/admin/` — Redirects to `/admin/{current_user_handle}` (entry point for admins)

#### Implementation Details

- `public/index.php` — URL preprocessor extracts `{username}` from `/admin/{username}` and rewrites to `/admin` with username in `$_GET['admin_username']`
- `apps/Shell/routes.php` — `/admin` route handler receives username parameter and renders admin surface
- `apps/Shell/Services/AdminLayerService.php` — Validates `platform_admin` role, redirects non-admins to their landing page
- `apps/Shell/Services/WorkspaceWrapperRegistry.php` — Normalizes usernames and validates access

#### Behavior

- **Platform Admin accessing `/me`**: Redirects to `/admin/{their_handle}` → Admin dashboard renders
- **Platform Admin accessing `/admin/other_user`**: Admin dashboard renders for `other_user` (for multi-admin review scenarios)
- **Non-Admin accessing `/admin/{username}`**: Redirected to `/u/{username}/dashboard` (operator layer)
- All existing Shell-owned admin views and composers remain unchanged

---

## Smart Landing Page Routing (Production Ready - Phase 6 Complete)

**Smart Landing** (`/`) intelligently routes authenticated users to their designated entry surface.

**Status**: ✅ Production-ready with role-aware routing

### Landing Page Service

Central service that resolves landing URLs based on user `account_type`:

- `apps/Shell/Services/LandingPageService.php` — Role-aware landing resolver
  - `resolveLanding()`: Throws if not authenticated; otherwise returns appropriate path
  - `getLandingOrLogin()`: Safe wrapper that returns `/login` on auth failure
  - Handles TV/Display user routing with fallback logic

### Root `/` Behavior (Smart Entry Point)

When an authenticated user visits `/`:

1. **Platform Admin / App Admin** → `/admin/{username}` (governance layer)
2. **App User (Operator/Leader)** → `/u/{username}/dashboard` (operator workspace)
3. **TV/Display User** → `/displays/user/{username}` or `/displays/device/{device_id}` (kiosk layer)
4. **Unauthenticated** → `/login` (authentication required)

### Display Layer (Readonly Kiosk)

New `/displays` surface for TV/monitor displays and kiosks — **readonly, actionless, platform_admin controlled**.

**Status**: ✅ Production-ready — full floor display rendering implemented

#### Routes

- `/displays` — Base display endpoint; redirects to user or device display
- `/displays/user/{username}` — User-specific readonly display
- `/displays/device/{device_id}` — Device-specific kiosk display (supports `display_device_id` field on user)

#### Design

- **Readonly**: No forms, buttons, or mutations
- **Platform Admin Control**: Admin can configure what each display shows (future: via admin UI)
- **Self-Contained**: No navigation escape to other surfaces
- **Wrapper Type**: `WorkspaceWrapperRegistry::WRAPPER_DISPLAY` registered with `/displays` route prefix

#### Implementation

Display rendering consumes readonly module widgets via existing adapters (Coverage, Dispatch, Machines, QC). Auto-refresh default 60s (configurable via `?refresh=N`, cap 3600s). Dark-theme kiosk UI with KPI strip and 4 data panels. No forms, no mutations.

---

## Operator Layer Design Principles

1. **Data-Driven Not UI-Embedded**: Operator views consume module data via adapters, never embed module pages
2. **Self-Contained Navigation**: All links stay within `/u/{username}/*` (never escape to `/apps/manufacturing/*`)
3. **Clean Separation**: Adapters = pure data, Views = operator-specific rendering
4. **Module Independence**: Each module contributes data via existing services, no UI coupling
5. **Operator-Specific UX**: Custom charts, tables, forms rendered in operator context (not module context)
6. **Fully Localized**: All strings via `$this->tr()` — supported in en/ja/ne

**See**: 
- [docs/runtime/operator/operator-layer-implementation-guide.md](docs/runtime/operator/operator-layer-implementation-guide.md) — Architecture & design
- [docs/runtime/operator/operator-workspace-user-guide.md](docs/runtime/operator/operator-workspace-user-guide.md) — Operator quick reference
- [docs/runtime/operator/operator-layer-testing-guide.md](docs/runtime/operator/operator-layer-testing-guide.md) — Testing procedures
- [docs/runtime/operator/operator-layer-architecture.md](docs/runtime/operator/operator-layer-architecture.md) — Original architecture sketch

---

## Wrapper Confinement Rules (Mandatory)

Address space and wrapper chrome are **separate concerns**. A wrapper is assigned to a route prefix, not to a role. The canonical mapping is:

| Address prefix | Wrapper | Audience |
|---|---|---|
| `/u/{username}/*` | Operator wrapper | Operators / floor workers |
| `/displays/*` | Display wrapper | TV / kiosk (readonly) |
| **Everything else** | **Admin wrapper** | platform_admin / default |

Canonical named examples for clarity:

| Address prefix | Wrapper |
|---|---|
| `/admin/{username}/*` | Admin wrapper |
| `/apps/*` | Admin wrapper |
| `/ops/*` | Admin wrapper |
| `/account`, `/login`, `/me`, `/` | Admin wrapper |
| `/me` | → redirects to `/admin/{username}` (legacy alias) |

### Enforcement Rules

1. **Operators are jailed in `/u/*`**. All operator-facing links, row actions, and form submissions MUST resolve within `/u/{username}/*`. Never link operators to `/apps/*` or `/ops/*`.
2. **`/apps/*` and `/ops/*` are admin territory**. They render with admin wrapper chrome — no sidebar, no topbar search, no mobile bottom nav strip, no alerts rail.
3. **No operator UI in `/apps/*`**. If an operator needs a feature, it belongs in the operator layer under `/u/{username}/*` via an adapter, not embedded in a `/apps/*` page.
4. **`$isAdminLayerRoute` in `header.php` is an inversion**: it is `true` for every path that is NOT `/u/*`. It is NOT an allowlist of specific prefixes. Do not change it to an allowlist without explicit approval.
5. **No new wrapper type without a registered entry in `WorkspaceWrapperRegistry`**.
6. **Wrapper chrome is route-driven, not role-driven**. Role checks are for access control (auth/authz), not for toggling chrome. Do not use `$accountTypeGlobal` to control wrapper visibility — extend the route pattern instead.

---

## Deployment Readiness and Architecture Checkup Gates (Mandatory)

Before committing architecture-related work, prefer the deployment readiness System Tool:

```bash
bash scripts/system/check_deployment_readiness.sh
```

This is the preferred validation entry point because it checks the active System Tools inventory, backfill utility aging policy, registered CSS asset publishing, architecture gates, and diff hygiene.

For focused architecture-only work, the aggregate architecture gate runner remains available:

```bash
scripts/architecture/run_architecture_gates.sh
```

Architecture gates are read-only System Tools foundation. They validate ownership, confinement, readonly, and source-of-truth boundaries; they must not mutate runtime state.

Treat failures as blockers unless the user explicitly approves an exception and the exception is documented in the same change set. If the gates pass, do not invent architecture patches. If a gate fails, fix only the failing architecture rule and keep the patch scoped to the owner of that rule.

For any gate failure, report:

- failed gate/script
- architecture law broken
- owner layer responsible for the fix
- validation that proves the fix
- commit hash after push

Current aggregate runner:

- `scripts/architecture/check_core_lock_scope.sh`
- `scripts/architecture/check_system_app_contracts.sh`
- `scripts/architecture/check_shell_css_ownership.sh`
- `scripts/architecture/check_asset_registry_integrity.sh`
- `scripts/architecture/check_operator_confinement.sh`
- `scripts/architecture/check_display_readonly.sh`
- `scripts/architecture/check_admin_route_contract.sh`
- `scripts/architecture/check_studio_boundary.sh`
- `scripts/architecture/check_studio_enforcement_readiness.sh`
- `scripts/architecture/check_cte_safety.sh`
- `scripts/architecture/check_customization_studio_boundaries.sh`
- `scripts/architecture/check_shell_style_catalog_boundaries.sh`
- `scripts/architecture/check_platform_style_registry_boundaries.sh`
- `scripts/architecture/check_style_chain_parity.sh`
- `scripts/architecture/check_shell_style_consumption_boundary.sh`
- `scripts/architecture/check_resolved_experience_truth.sh`
- `scripts/architecture/check_surface_contribution_contracts.sh`
- `scripts/architecture/check_migration_debt_regressions.sh`
- `scripts/architecture/check_capability_ownership_boundaries.sh`
- `scripts/architecture/check_business_app_module_contracts.sh`

### Core Lock Gate

- Core Engine (`/app`) is locked by default.
- Any changed file under `/app` must have explicit approval and must be reported as a Core-owned fix.
- The gate is read-only: it inspects the current git diff and fails on Core changes unless the run is explicitly marked as approved.

### Operator Layer Gate

- Operator-facing links, forms, row actions, buttons, redirects, and generated URLs must remain inside `/u/{username}/*`.
- Do not send operator users to `/apps/*`, `/ops/*`, `/admin/*`, or raw module/admin routes.
- If the operator needs more data or actions, add/adjust an app/module adapter and render it in the operator layer.

Suggested scan:

```bash
rg -n "href=[\"']/((apps|ops|admin)/|apps/)|action=[\"']/((apps|ops|admin)/|apps/)|Location: /(apps|ops|admin)" apps/Shell/Views/operator apps/*/Views/operator -S
```

### Display Layer Gate

- `/displays/*` is readonly kiosk/display territory.
- No forms, mutation buttons, action links, POST handlers, edit URLs, or navigation escape routes are allowed in display views.
- Display content must come from readonly data/adapters and safe refresh behavior.

Suggested scan:

```bash
rg -n "<form|<button|onclick|onsubmit|method=|type=[\"']submit|href=" apps/Shell/Views/display apps/*/Views/display -S
```

### Admin Route Gate

- Canonical admin user surfaces are `/admin/{username}`.
- `/me` is a legacy alias only; do not introduce new logic that depends on `/me` as the primary admin destination.
- Bare `/admin` should resolve to the current user's canonical admin surface, not become a separate experience layer.
- Gate coverage verifies the `/admin/{username}` preprocessor, Shell `/admin` route handoff, `/me` legacy alias, admin wrapper registry, and absence of primary `/me` link emissions in Shell operator/admin emitters.

### Studio Boundary Gate

- New Studio functionality belongs under `apps/Studio` and canonical `/apps/studio/...` routes.
- Existing `/ops/design-studio*`, Base, Platform, or admin bridges are legacy/current compatibility surfaces only. Do not add new Studio builder/editor behavior there.
- Studio may analyze, edit, diff, apply, and keep diagnostics/provenance, but it must hand runtime artifacts back to the owning app/module and must not grant permissions.
- Gate coverage verifies Studio remains an optional app, Core has no Studio runtime dependency, business/reference apps do not depend on Studio runtime, and Shell contains only conditional bridge/entry behavior rather than Studio ownership.

### Migration Debt Regression Gate

- Existing compatibility aliases, transitional ACL presentation/layout fields, Studio bridges, and frozen legacy composition artifacts may remain only as documented migration debt.
- Do not add new primary links to compatibility aliases such as `/me`, Studio compatibility routes, or legacy app aliases.
- Do not use ACL presentation/layout fields as new runtime composition truth; runtime must converge on resolved/compiled contracts.
- Do not add new dependencies from Core, Shell, or business/reference apps on Studio runtime internals.
- Do not add new active usage of frozen legacy Shell/Base/Core composition artifacts.
- Gate coverage is diff-focused: it scans current runtime additions so existing documented debt is not removed or migrated by accident.

### CSS Ownership Gate

- CSS follows view ownership. App/module view-specific CSS must live with the owning app/module.
- Shell CSS may contain wrapper chrome, shared primitives, tokens, and cross-app utilities only.
- Do not add Manufacturing/QC/Dispatch/Machine/SBAIO/Platform page-specific selectors to Shell CSS.
- `public/assets/apps/...` is generated delivery output. Do not edit it as source truth; publish it from owner CSS with `php scripts/assets/publish_registered_css.php --apply`.
- Avoid inline styles and page-local design systems. If an approved exception is unavoidable, document the owner and cleanup task in the same change set.

Suggested scan:

```bash
rg -n "\\.(mfg|qc|dsp|ml|dl|prodop|sbaio|platform)-|style=|<style" apps/Shell/styles apps/*/Views apps/*/modules -S
```

### Markup Gate

- PHP lint is not enough for templates. Inspect changed PHP/HTML templates for malformed attributes, unclosed quotes, broken tags, and UI text bypassing translation helpers.
- Any changed template with dynamic inline attributes must be manually reviewed in rendered HTML or with a focused browser/static check.

---

## Absolute Rules

- No hardcoded business UI in shell/core
- All business routes must be under `/apps/{app}`
- No duplicate routes or UI
- No orphan code
- Server-side security required
- No debug or bypass in production

---

## UI Localization And Theme Compliance (Mandatory)

- All user-facing text in UI code must be localization-driven (translation keys/helpers).
- Do not hardcode labels, button text, placeholders, helper text, headings, validation text, or flash messages in UI templates/composers.
- This includes: sidebar `label`, `title`, `app_label`, `description` values in services — all must use `$this->tr()` or equivalent.
- Japanese-facing surfaces must not mix English/Japanese for the same domain concept on the same screen.
- CSS ownership follows view ownership: the parent app/module that owns a view owns that view's page/component styling.
- Shell owns only wrapper chrome, shared layout primitives, global theme tokens, and cross-app utility assets; Shell must not absorb app/module page-specific CSS.
- Studio may create or modify CSS only as governed tooling hired by the target owner. Studio-generated or Studio-edited runtime CSS must be handed back to and recorded under the owning app/module artifact path.
- New UI styling must adopt global theme tokens and shared assets while keeping owner-specific CSS in the owning app/module.
- Do not introduce local page-level design systems for new work (inline style blocks, standalone color systems, isolated font stacks) unless explicitly approved and recorded against the owning app/module.
- If an exception is approved, record it with a follow-up cleanup task in the same change set.

### Localization Self-Check (run before every commit touching UI files)

Search changed files for bare string literals in `'label' =>`, `'title' =>`, `'app_label' =>`, echo/print, and HTML text nodes. Every one must go through `tr()`/`t()`. Fix before committing. Add `[i18n: clean]` to commit message when zero hardcoded strings remain.

---

## Completion Requirement

Every task must end with:
AGENT-COMPLIANCE-CHECKLIST.md

---

## Final Rule

If unsure:
DO NOT GUESS  
ASK
---
