# AGENTS.md

Planner–Worker sessions: read the [Worker Operating Guide](docs/worker-operating-guide.md)
and follow the repository's existing [Start Here](#start-here) requirements.

Session history is archived at [docs/history/agents-session-log.md](docs/history/agents-session-log.md)
(extracted 2026-12-12; evidence only, not rules).

## Start Here

Before making meaningful changes in this repository, read:

1. `docs/CURRENT.md` for the current project state, active focus, and routing.
2. The closest owner `AGENTS.md` for the source area being changed, when present.
3. The relevant Engineering Workspace files under `engineering/<owner>/`:
   - `overview.md`
   - `rules.md`
   - `work.md`
   - `decisions.md`

Do not use this file as a generic memory dump. Keep durable project status in `docs/progress.yaml` (Relay Beacon progress format v1; generated view: `docs/CURRENT.md` — do not hand-edit it; the pre-v1 native router is archived at `docs/history/native-current-2026-12-25.md`), active task context in `docs/active/`, future work in `docs/BACKLOG.md` (seed source for the register), owner-specific state in `engineering/`, and historical records in existing architecture/runtime/audit documentation.

You MUST read this file before making any changes.

## Instruction Priority

1. Nearest local AGENTS.md
2. Root AGENTS.md
3. Owner-specific AGENTS.md at `engineering/<workspace>/AGENTS.md` (if exists)
4. Engineering workspace files at `engineering/<workspace>/`
5. Linked architecture policies
6. Existing code conventions

---

## Planner–Worker agreement and authority

Planner and Worker must discuss the goal, implementation, risks and
acceptance criteria until they reach sufficient technical agreement.
Within authority already recorded in the canonical register (Owner
delegation or authorization records), that agreement aligns scope and
permits proceeding without repeated Owner permission. Agreement itself
does not create or expand authorization; check the register before
implementation.

Escalate to the Owner only decisions that exceed delegated authority,
materially change project direction, introduce significant risk, or
require authorization for external actions. Ordinary technical issues
inside the agreed scope are resolved by Planner and Worker within the
same assignment, not bounced to the Owner.

Owner acceptance boundaries (Owner instruction, Pass 499): do not ask the
Owner to accept routine implementation details, migration numbers,
internal technical steps, or other small matters already within an agreed
job scope — Planner and Worker verify those against the agreed acceptance
criteria and record technical acceptance. Ask for Owner acceptance when
the Owner can meaningfully review the delivered outcome (a completed
user-facing workflow, functional result, or UI/UX experience), and for
Owner authorization before major architectural changes, Core edits,
adding a different subsystem, or other work outside the agreed scope.
Keep Owner review focused on meaningful product outcomes and
consequential decisions; do not repeatedly pull the Owner into routine
closeouts.

Ground-truth selection and scope discipline (Pass 504): before selecting
or assigning work, check the canonical register (`docs/progress.yaml`),
the relevant active brief, dependencies, and available source evidence;
do not reassign completed, duplicate, superseded, blocked, or
unauthorized work. A specific Owner-directed job takes priority. A
Planner prompt alone does not constitute Planner–Worker agreement:
either role may challenge the proposed need, scope, alternatives,
authority, or evidence, and read-only investigation may precede
agreement; keep any disagreement bounded to the exact unresolved point
with evidence. If evidence shows the agreed scope or authority must
change, stop the affected work, report the evidence, and seek renewed
agreement; side improvements are separate candidates, never folded in
silently. For each acceptance criterion report the command or measure,
expected result, actual result, and PASS/FAIL; the Planner reviews that
evidence independently and returns gaps as exact bounded corrections —
if repeated attempts do not resolve a blocker, escalate with evidence
rather than guessing or repeating the same approach. Record agreement
and final scope in the canonical register and relevant native records
(no parallel tracker); worker prompts state the canonical register job
ID, authority, objective, scope, exclusions, evidence, and stop
condition. A relay report is evidence, never authority by itself. If no
eligible work exists, record the exact blocker and release condition
instead of inventing work. Operational detail remains in
`docs/worker-operating-guide.md`.

Joint post-implementation audit (Pass 505): a Worker completion report is
evidence, not proof. Before implementation, Planner and Worker agree
explicitly on objective, scope, exclusions, acceptance evidence, and
stop conditions; without that agreement — or with required authority
missing — only read-only investigation proceeds. After implementation,
the Planner independently inspects the delivery against the agreed
criteria. For user-facing UI/UX, both Planner and Worker must inspect
the rendered experience, not just source or test output, across the
agreed workflows and relevant viewport sizes/states, and record what
each verified and any limitations. Discuss discrepancies and close
bounded defects before technical acceptance; if the Planner cannot
access a usable rendered preview, the visual audit is not complete and
the work must not go to Owner review. Technical acceptance requires the
agreed criteria to pass and this joint audit to conclude the result is
ready.

Owner review (Pass 505): only after joint verification, prepare a
concise Owner review package for meaningful user-facing outcomes,
including a usable preview/access path, what to inspect, acceptance
criteria, and known limitations. Do not ask the Owner to review internal
implementation details, migrations, routine tests, or incomplete UI,
and do not repeatedly report Owner acceptance as an action item while
the Owner cannot inspect the result. Owner acceptance is the Owner's
decision; never infer or record it automatically.

Lifecycle: ground-truth selection → discussion → explicit agreement →
bounded implementation → joint audit → technical acceptance → Owner
review only for meaningful outcomes.

Technical acceptance is judged against the agreed bounded job criteria,
plus the Pass 505 joint rendered audit for user-facing UI/UX. Before
requesting Owner acceptance of a meaningful outcome, additionally verify
the complete user goal through real backend wiring, usable UI/UX,
end-to-end behavior and failure handling. Record the relevant
verification evidence in `docs/progress.yaml`.

Authority and exchange discipline (Pass 508): Distinguish standing
permission, specific authorization, technical agreement and project
decision. Check scope, exclusions, conditions, validity and recipient
role in the canonical register before acting. Agreement does not grant
authority. A missing context slice does not stop independent eligible
work. Mark the affected claim unverified or request the specific record
or output needed, then continue work that does not depend on it.
Planner decides and communicates the technical verdict. Worker records
it in the canonical register and relevant native record. Planner
verifies the updated record before treating closeout as complete. If
five substantive Worker exchanges attempting to resolve the same
blocker produce no progress, summarize attempts and evidence, preserve
verified work, and escalate or remain explicitly blocked. Status-only
messages and acknowledgments do not count as attempts. For a HOLD,
record the exact job and scope, cause and evidence, urgency and impact,
dependencies, actual deadline or none, release condition, and decision
owner. Continue independent eligible agreed work or state that the
queue is idle. Do not expand authority or resume held work without
release evidence.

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

## OdareHub OS Architecture Charter v1 (Mandatory)

Canonical charter document:

- [docs/architecture/ODAREHUB-OS-ARCHITECTURE-CHARTER-V1.md](docs/architecture/ODAREHUB-OS-ARCHITECTURE-CHARTER-V1.md)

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

## OdareHub Studio Ownership (Mandatory)

OdareHub Studio is a separate optional System App.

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

PHP static analysis, style, and layer-boundary tools already configured in this repo (CI runs `lint`, `analyse`, `test`, `shellcheck`, layout, and readiness in `.github/workflows/cloud.yml`):

- `composer analyse` — PHPStan (`phpstan.neon` + `phpstan-baseline.neon`)
- `composer cs-check:changed` — `php-cs-fixer` dry-run on changed PHP files
- `composer test` — PHPUnit unit suite
- `deptrac.yaml` — PHP layer-boundary config (run report-only if `deptrac` is installed locally; do not add to `composer.json` without approval)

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

Every task must end with the checklist items from the blank template at
`docs/architecture/AGENT-COMPLIANCE-CHECKLIST.md`. Record durable closeout
evidence in the active task brief (`docs/active/`) or owner `work.md`
(`engineering/<owner>/work.md`); do not append new entries to the retired
root `AGENT-COMPLIANCE-CHECKLIST.md` log.

---

## Relay Beacon Managed Development

This repository is managed through Relay Beacon progress format v1
(`docs/progress.yaml`, schema `relay-beacon/progress@v1`; adapter map:
`.relay-beacon/manifest.yaml`). `docs/CURRENT.md` is a generated view —
regenerate with `python3 scripts/progress_tool.py generate` after register
edits, and validate with `python3 scripts/progress_tool.py check` (requires
PyYAML). Start from CURRENT plus your active job record; update the
register and the job's evidence record with verification measures before
reporting complete. A job reaches lifecycle `fully_accepted` only with
recorded Owner acceptance of its meaningful delivered outcome. Routine
in-scope sub-steps close on technical acceptance without an Owner
request under the Pass 499 boundaries. Do not repeatedly surface
technically accepted jobs as Owner-acceptance action items. Worker-level
technical acceptance recorded under Owner direction (status
`technically_accepted`, verification measured with evidence in the
register) is not Owner acceptance: keep `acceptance.owner.state` pending
and report the job as technically accepted with Owner acceptance pending
separately. Never record or imply `fully_accepted` or Owner acceptance
without the Owner's explicit recorded acceptance. Independent
jobs may be promoted around Owner-acceptance waits, dependent
jobs wait at their recorded dependency level. Agents fill roles (Planner,
Worker, Reviewer, Verifier, Master, Host) — role is an assignment, never
inferred from agent type or connection. Raw conversation archive:
`.relay-beacon/conversations/` (Beacon-owned, bodies gitignored, index
committed). Native systems remain authoritative for their detail:
`docs/BACKLOG.md`, `docs/active/`, `engineering/<owner>/`, and
`docs/architecture/` are pointed to by the manifest, not replaced.

No change without its documentation update: every change lands with its
register/history/decision-record update in the same change — at minimum
the active job's verification evidence in `docs/progress.yaml`. If no
documentation update can be identified for a change, the write is not
allowed: stop for an explicit recorded Owner/Planner waiver first.
Never report an undocumented change complete; a self-declared "no
documentation applies" is not a waiver. (Adopted from Relay Beacon
DDD-DEC-06.)

---

## Final Rule

If unsure:
DO NOT GUESS  
ASK
---
