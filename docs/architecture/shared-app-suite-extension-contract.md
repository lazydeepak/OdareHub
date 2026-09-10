# Shared Apps, Suites, Suite Core, and Suite Extensions — Architecture Contract

Status: Contract definition only. No runtime behavior change, no file extraction, no module move, no DB mutation, no route change, no manifest mutation in this slice.

Date: 2026-09-10

Builds on:
- `docs/architecture/business-app-module-ownership-contract.md`
- `docs/architecture/MODULE-CONTRACT.md`
- `docs/architecture/shared-app-extension-readiness.md`
- `docs/architecture/current-ownership-inventory.md`
- `docs/architecture/app-ownership-classification-and-hospitality-readiness.md`
- `engineering/Manufacturing/` workspace rules/overview (Module count = 18; smallest modules = Supply [L0/service_only, 3 files], Workflow [L0, 7 files])
- `docs/architecture/ODAREHUB-OS-ARCHITECTURE-CHARTER-V1.md` (Charter Laws 1–10)
- `docs/architecture/module-completeness-matrix.md` (evidence that Manufacturing module maturity varies; Products is Manufacturing-owned `business_entity` L3, not a shared seed)

Scope boundary: This document defines the contract rules. It does not create a `suites/` loader, promote any Manufacturing module to Shared App, or extract Manufacturing modules physically.

---

## 1. Definitions

### 1.1 Shared App (`kind: shared_app`)

A Shared App is a normal `business` App (`type: business`; manifest `package_type: bundle`) that owns a cross-domain reusable business domain. It is consumed by one or more known consumer Apps through a declared contract, not through code imports or database coupling.

Evidence from current contracts (`business-app-module-ownership-contract.md`):
- `kind` must be exactly `shared_app`.
- `consumers` is a non-empty array of unique App keys; Shared App must not list itself.
- No manifest introduces `type: shared_app` as a runtime type; type stays `business`.
- `scoped_by_company` and company-level scope flags are rejected at App level (Slice 2 correction in ownership contract).

Current candidate evidence (`shared-app-extension-readiness.md`):
- Parties (identity): no shared app exists; guests stay Hospitality-local; future promotion requires second consuming domain + cross-domain contracts.
- Billing: no seed exists beyond Hospitality Folio (local stand-in).
- Procurement: Domain App today (`type: business`, undecided); promotion requires owner-neutral contracts, per-domain permissions, domain-neutral request intake, and a second committed consumer.
- Inventory/Items: no seed exists.

Shared App promotion is never a side effect of one domain's feature work. It requires its own approved contract change.

### 1.2 Domain App (existing reference model)

A Domain App (`type: business`) is an installable business capability that owns routes, modules, schema, permissions, reports, and business semantics for a specific domain.

Evidence (`current-ownership-inventory.md`): Manufacturing (`18 modules`), SBAIO (`11 modules`), Procurement (`undecided`), Shell/Platform/Studio (`system` apps). No first-class Suite loader exists today; `suite` fields in manifests and `Suite*Service` names are compatibility-only vocabulary (`APP-CONTRACT`, `MODULE-CONTRACT`).

### 1.3 Suite (architecture definition, not new runtime type)

A Suite is a named composition of:
- exactly one canonical Domain App (the Suite's host app);
- one or more Suite Core modules (owned by the host Domain App);
- optional Suite Extensions (local stand-in modules that reference a shared app that does not yet exist or is not yet promoted);
- optional required Shared App dependencies (`dependencies` array in manifest/module descriptors).

No `suites/` runtime loader exists today (`current-ownership-inventory.md` §1; `shared-app-extension-readiness.md` §6). A Suite is a governance/composition label, not a separate package loader type. The Suite's host App owns runtime truth; Suite-level governance only documents composition, lifecycle coordination, and dependency relationships.

### 1.4 Suite Core Module

A Suite Core module is an App Module owned by the Suite's host App. It owns a focused capability required for the Suite's first usable scope. It may reference shared capabilities through read-only contracts; it must not import, extend, or take ownership of another App's business logic.

Module maturity levels (`MODULE-CONTRACT.md`): L0 (service), L1 (UI shell), L2 (CRUD), L3 (operational), L4 (analytical). A Suite Core module must declare its `target_maturity_level` honestly; promotion is not automatic.

### 1.5 Suite Extension

A Suite Extension is a module owned by the host App (`owner_app` matches host App key) that acts as a local stand-in for a future Shared App (`kind: shared_app`) or a cross-domain capability that is not yet promoted. It must declare:

```json
{
  "ownership_type": "app_extension",
  "extension_of": "<future-shared-app-key>",
  "extension_key": "<globally-unique-key>",
  "required_target_version": ">=0.1.0"
}
```

Rules (`business-app-module-ownership-contract.md` §App Extension Contract):
- `extension_of` must reference an existing or planned Shared App key; must differ from `owner_app`.
- `extension_key` must be globally unique and stable.
- `required_target_version` uses simple semver (`>=0.1.0`, `^1.0`, `~1.2`, `1.0.0`); invalid syntax is a gate failure.
- No `extensions/` directory exists; extension is a module descriptor metadata convention only (`shared-app-extension-readiness.md` §6).
- Dependency direction: Owner Extension → Target Shared App (target must not depend back merely to satisfy the contract).
- No cross-app table writes except via target's declared service API.
- Extension does not become canonical owner of target data.

---

## 2. Dependency-Direction Matrix (Acyclic)

Dependencies must be acyclic. The direction rules below are derived from Charter v1 (Core → Shell → Platform → Apps; Studio edits but does not own runtime truth; System Tools do not bypass governance) and the existing module/app contracts.

### 2.1 Allowed directions

```
Core Engine (locked) → Shell, Platform, System Tools (always allowed; Core owns primitives)
Shell (generic wrapper) → Core only; must NOT depend on any App or Module business logic
Platform System App → Core, Shell; may consume App contributions through declared contracts; must NOT import business logic from any App/Module directly
Platform Engines (Search, Style, Labels, Reports) → Core only; no App business dependency
App (Domain) → Core, Shell, Platform (governance/adapters), System Tools; may declare module dependencies; must NOT import another App's module internals
Module (App-owned) → same App; may declare `requires`/`optional` on other modules/plugins through the loader (`PackageManager` `canonicalModulePath`); must declare `owner_app` matching parent App
Shared App → Core, Shell (for generic surfaces), Platform (for governance); must NOT depend on any consuming Domain App
Shared App → other Shared App: allowed only through an explicit service/read-only contract (not through module import or DB ownership), and only when a second real consumer exists
Domain App (Suite Host) → Shared App dependencies allowed (declared in `dependencies` array or module descriptors); must NOT take ownership of Shared App data
Suite Core Module → Module within same host App (same `owner_app`) allowed; cross-app service consumption allowed only through declared read-only adapter or contract
Suite Extension (local stand-in) → references a Shared App that does not yet exist or is unpromoted; must NOT write to Shared App tables; must declare its stand-in status
```

### 2.2 Forbidden directions (anti-pattern list expanded in §11)

```
Shared App → Domain App (Shared App must not know its consumers at code level; only `consumers` metadata)
Shared App → Suite Extension (target must not depend back merely to satisfy contract)
Domain App A → Domain App B module/service import (no cross-app business import; use Platform adapter or service contract only)
Module (App A) → App B module import directly (loader discovers modules only through `owner_app`; import must use declared adapter or service contract)
Platform Engine → Manufacturing/SBAIO business logic direct import (Platform owns generic contracts; it must not absorb Manufacturing-specific SQL/formatting/semantics — current audit evidence: `ManufacturingSearchProvider` remains Manufacturing-owned; `PlatformArtifactSearchProvider` is Platform-owned and references Manufacturing through contracts, not direct SQL)
Suite Core → optional Suite Extension (Suite Core must run independently; optional extension must be disabled without failure)
Any runtime layer → `extensions/` directory loader (no such loader exists; `extensions/` is forbidden)
```

### 2.3 Acyclic verification rule for architecture gates

A future gate (`check_suite_extension_contract.sh`) must enforce:
- No `Shared App → Suite` dependency found in manifest/module descriptor `dependencies`/`requires`.
- No `Suite Core module` depends on `optional` extension module within same app such that disabling the extension breaks the core module's declared capabilities.
- No `extension_of` points to a key that is the same as the owning app (`extension_of` must differ from `owner_app`).
- No `target_app` field exists (forbidden per ownership contract).

---

## 3. Domain Ownership Rules

### 3.1 One authoritative owner per business entity

Every business entity (table, route namespace, permission key space, report scope) must have exactly one authoritative owner declared in its manifest/module descriptor or database schema contract.

Evidence (`business-app-module-ownership-contract.md`): App owns routes, views, services, schema, permissions, menus, widgets, reports, exports. Module owns focused feature surfaces within its parent App. Platform owns report engine, PDF infrastructure, scheduling, audit, saved filters. Technical providers (plugins) own only adapter/provider mechanics.

For Manufacturing modules (evidence from `current-ownership-inventory.md`):
- `Products`: Manufacturing-owned (`owner_app: manufacturing`, `module_type: business_entity`, feature_key `parts_master`).
- All 18 Manufacturing modules declare `owner_app: manufacturing`.
- Manufacturing routes stay under `/apps/manufacturing/...` (`MANUFACTURING AGENTS.md`).
- Manufacturing must not import SBAIO, Platform business modules, or any non-manufacturing module directly (only through declared adapter contracts or loader-compatible `requires`).

### 3.2 Mutation and read-only rules

| Role / Layer | Mutation authority | Read-only authority | Notes |
|---|---|---|---|
| Core Engine | Platform primitives (DB base, auth primitives, loader primitives, registry primitives) only | May read anything; must not change business data | Locked; changes require approval (`CORE-LOCK-POLICY.md`) |
| Shell | Generic wrapper chrome, generic rendering surfaces only | May compose App contributions; must not own business data | Shell does not become business owner (`Charter v1` Law 3) |
| Platform System App | Governance surfaces (ACL, workspace profile assignment, Studio entry links, admin launcher) | Read business contributions through contracts; no direct business mutation | `PlatformArtifactSearchProvider` owns provider contracts; it does not absorb Manufacturing SQL/formatting (`AGENT-COMPLIANCE-CHECKLIST.md` §Session Summary 2026-07-20) |
| Platform Engines (Labels, Reports, Search, Style) | Engine-level contracts and registry; no business entity mutation | May read business definitions through declared contracts | Engine contracts must not become duplicate source of truth (`style-compliance-css-ownership-ledger.md`) |
| Shared App (e.g., future Parties) | Owns its domain entities, schema, migrations, routes, services | Consumed through service contracts/read adapters | Must declare `kind: shared_app`; must declare non-empty `consumers` |
| Domain App (Manufacturing, SBAIO) | Owns its business logic, routes, modules, schema, permissions | May read Shared App through declared contracts; may not read another Domain App's module internals directly | Cross-app reads must go through declared adapter/service contract |
| Suite Core Module (future) | Owns its module surfaces; may reference Shared App through contracts; must not take ownership of Shared App data | May use read-only contracts from Shared App | Core must not depend on optional extension |
| Suite Extension (local stand-in) | Owns its local module surfaces; may add routes/views/services/permissions within host app; must not take ownership of Shared App data; must not modify Shared App tables directly | May read Shared App contracts when promoted; before promotion, must document stand-in status (`ownership_type: app_extension`) | No cross-app table writes except through Shared App service API |

### 3.3 How another suite/app extends an entity without taking ownership

Extension rules (derived from `business-app-module-ownership-contract.md` §App Extension Contract and `shared-app-extension-readiness.md` §6–7):

1. The extension module lives under the host App's module directory (`apps/<Host>/modules/<Module>/`); no separate `extensions/` loader.
2. It declares `ownership_type: app_extension`, `extension_of: <shared-app-key>`, and a globally unique `extension_key`.
3. It must not declare `target_app`; `extension_of` is the single target declaration.
4. It must declare its dependency on the host App's capabilities explicitly in `requires`/`optional` (e.g., `Base>=3.0.0`, `ACL>=1.0.0`).
5. It must not introduce a second owner key for the same entity (e.g., a local `manufacturing_parts` table that duplicates `Products` semantics without contract).
6. If the target Shared App is not yet promoted, the extension remains a stand-in; its documentation must say so.
7. It may add local routes/services/permissions within the host App namespace but must not claim cross-domain authority (e.g., must not declare a `parties` permission key when referencing a future `parties` Shared App; it should declare `manufacturing.supply.` or `manufacturing.extensions.` namespace).

### 3.4 Roles and relationships representation

The repository provides `parties-data-model.md`. Parties-related identity/relationship concepts must use the Parties data-model contract when promoted. Until promotion, identity fields stay in their local module (e.g., `hosp_guests` for Hospitality; Manufacturing's identity concepts stay within Manufacturing modules or future Shared App contracts). No new `company_id`/`branch_id`/`tenant_id` App-level flags are allowed in this contract (`business-app-module-ownership-contract.md` §Shared App Contract correction note).

---

## 4. Persistence and Data Ownership

### 4.1 Migration ownership

- Each module/app owns its own migrations (`MODULE-CONTRACT.md` §Schema Ownership). Migration files stay under the module/app directory (`migrations/` under module/app root, or module-level migration directory).
- Shared App migrations must declare which entities are shared and which are scoped to the consuming domain (future contract work; deferred until promotion).
- A module must not write migration scripts that alter another App's tables directly (e.g., Manufacturing module must not add columns to `procurement_*` or `hosp_*` tables).
- Migration compatibility rules: new migrations must declare `target_version` compatibility; rollback must restore previous schema without corrupting cross-app foreign keys.

### 4.2 Shared tables

Today, there is no first-class Shared App runtime. Therefore, no shared business table exists as an authoritative cross-domain entity. Evidence (`current-ownership-inventory.md` §2, `shared-app-extension-readiness.md` §2):
- Procurement is Domain App, undecided. It must not be treated as shared until promotion is approved.
- Manufacturing `Products` is Manufacturing-owned `business_entity` L3; not a shared seed.
- No `parties` table exists; `hosp_guests` stays Hospitality-local.

When a Shared App is promoted (future), its shared tables must:
- Declare `shared_contract` metadata in the manifest.
- Declare schema contracts distinguishing instance-wide identity entities (e.g., canonical party identity) from domain-scoped relationships (e.g., party↔company mapping).
- Use a neutral table naming convention (e.g., `shared_app_key_*` or `entity_contract_*`), not assume one App's namespace.

### 4.3 Foreign-key rules

- Module-level foreign keys must reference entities owned by the same App or declared shared entities (when promoted).
- Cross-app foreign keys must reference only through declared adapter/service contracts (e.g., `procurement.request_id` referencing a Manufacturing process must be documented as a cross-domain reference, not hidden in schema).
- A module must not silently add a foreign-key column to another App's table to create an implicit cross-app dependency (anti-pattern in §11).

### 4.4 Extension tables

- Suite Extensions (local stand-ins) may create local module-level tables (`module_key_*`) within their host App.
- They must not create tables prefixed with another App's namespace (e.g., `manufacturing_supply_*` when hosted in Manufacturing is fine; `parties_*` when `parties` is not yet promoted must not be created unless the contract explicitly permits it — it does not today).
- If the target Shared App is promoted, extension tables should migrate to the Shared App schema or become compatibility aliases; the contract for this migration is deferred.

### 4.5 Deletion semantics

When a Suite Extension (local stand-in) is disabled/uninstalled:
- It must not delete data owned by the future Shared App target.
- If the target is not yet promoted, the extension's local data stays with the host App until the Shared App promotion contract defines migration/deletion rules.
- Deletion of an App Module must respect lifecycle contracts (`active_only` routes/menus/reports removed; `installed_or_active` schema preserved until explicit purge). (`MODULE-CONTRACT.md` §Lifecycle Behavior.)

### 4.6 Identifiers

- Shared App key (`kind: shared_app`) must use stable lowercase alphanumeric identifiers (e.g., `parties`, `billing`, `procurement` if promoted).
- Module keys (`plugin.json`) use existing naming (`AssemblyEntries`, `Products`, `Supply`, `Workflow`).
- Extension keys must be globally unique (`extension_key` must not collide with any App/module key).
- No `suite` identifier introduces a new loader target; existing `suite: manufacturing` vocabulary remains compatibility-only.

### 4.7 Cross-suite references

Cross-suite/business-app references must use:
- Service/read-only adapter contracts (`platform/Labels` contract model: `ApprovedStyleReaderContract`, `ApprovedStyleRegistry` adapter);
- Read-only query adapters (not direct SQL import);
- Declared event subscriptions (not hard-coded event emit/consume across domain boundaries);
- Registry/catalog contracts (e.g., report registry, module registry, style registry) owned by Platform.

No direct implementation import across domain boundaries is permitted (§6).

---

## 5. Integration Mechanisms (Contracts)

### 5.1 Allowed integration mechanisms

Based on existing Platform contracts (`platform/Labels/Contracts/ApprovedStyleReaderContract.php`, `platform/Labels/Adapters/ApprovedStyleReaderAdapter.php`, `docs/architecture/registry-read-contract.md`, `docs/architecture/resolved-style-consumer-contract.md`, `docs/architecture/style-compliance-css-ownership-ledger.md`):

| Mechanism | Allowed | Required contract / evidence |
|---|---|---|
| Service interfaces (read) | ✅ | Adapter contracts (`ApprovedStyleReaderContract`, module service contracts) |
| Read-only query adapters | ✅ | `discoverContextOptions()`, `findContext()` in discovery services; must not mutate |
| Commands (mutation) | ✅ Only through owning App/module service API | `StyleComplianceRepairEngineService` shows bounded command pipeline: input integrity → readiness re-check → source resolution → surgical replacement → snapshot → atomic write → validation |
| Events / event bus | ✅ Declared subscriptions only; no hidden emit/consume | Must declare `events` in module manifest or adapter contract |
| Extension points | ✅ Module-level hooks (`plugin.json` lifecycle hooks, `extensions/` metadata only when loader contract approved) | `ModuleLifecycleService` operates through parent-app module descriptors |
| Registries (Platform-owned) | ✅ Read/write through Platform engine contracts | `ModuleReportRegistryService` (current duplication noted), `PlatformArtifactSearchProvider`, `AppLocalDiscoveryService` |
| API contracts (service-level) | ✅ Declared routes + permissions + manifest metadata | `routes.php` + `plugin.json` + `permissions` array |

### 5.2 Forbidden patterns

- Direct PHP class import from another App's module/service into a different domain (`use Apps\Manufacturing\...` inside Hospitality code is forbidden unless it is through a declared adapter/service contract).
- Direct SQL queries against another App's table namespace (e.g., Manufacturing module querying `hosp_*` tables; Hospitality module querying `mfg_*` tables).
- Shared App code importing consuming App business logic (Shared App must remain independent of consumer-specific behavior).
- Suite Extension taking ownership of Shared App data by creating duplicate tables or inserting into Shared App tables without going through the Shared App's declared service/API.
- Creating `extensions/` directory as a runtime loader target (no loader exists; only module descriptor convention allowed per `shared-app-extension-readiness.md` §6).
- Adding `scoped_by_company`, `company_scoped`, `branch_scoped`, or `tenant_scope` at App level (rejected in this contract; scope belongs to entity/domain contracts).
- Using `suite` vocabulary as a runtime loader key (`suite` remains compatibility-only; no `suites/` loader authorization in this contract).

---

## 6. Optional Extension Contract (Detailed)

### 6.1 Declaration

Module descriptor (`plugin.json`) extension metadata:

```json
{
  "ownership_type": "app_extension",
  "extension_of": "parties",
  "extension_key": "manufacturing.supply.parties_extension",
  "required_target_version": ">=0.1.0",
  "note": "Local stand-in for future Parties identity integration in Manufacturing supply workflows. Not a shared seed."
}
```

Requirements:
- `ownership_type` must be exactly `app_extension` (not `module` or `plugin`).
- `extension_of` must reference a known or planned Shared App key; must differ from `owner_app`.
- `extension_key` must be globally unique among all extensions.
- `required_target_version` syntax must be simple semver (`>=x.y.z`, `^x.y`, `~x.y`, `x.y.z`); invalid syntax = gate failure.
- `note` must state stand-in status clearly when target is unpromoted.

### 6.2 Registration

- Extension registers through its host App's module lifecycle (`plugin.json` descriptor scanned by `AppLocalDiscoveryService`, installed through `PackageManager`).
- No separate loader or registry entry for extensions; `ModuleLifecycleService` treats it as a module with special ownership metadata.
- Extension must declare its host App's capabilities explicitly (`routes`, `views`, `services`, etc.) and not pretend to be a separate App.

### 6.3 Dependency declaration

In the descriptor or manifest:

```json
{
  "requires": ["Base>=3.0.0", "manufacturing>=1.0.0"],
  "optional": ["parties>=0.1.0"]
}
```

- `optional` references to future Shared Apps must use the future Shared App key; until promoted, the loader treats missing optional dependency as acceptable (no failure), but the contract requires explicit documentation (`note` field) of the stand-in status.
- If `optional` dependency is missing at runtime, the extension must disable features that depend on it gracefully (no hard failure).

### 6.4 Routes and UI

- Routes stay within the host App's namespace (`/apps/manufacturing/supply/...` for Manufacturing Supply module; not `/apps/parties/...` unless Parties is promoted and the contract allows that mapping).
- Menu/navigation contributions must declare `extension_of` so that Shell composition can label the contribution correctly (future contract work; deferred until loader recognizes it).
- UI surfaces must declare that they are stand-in surfaces in labels (`label-designer-operating-contract.md` language model applies here).

### 6.5 Permissions

- Extension permissions must stay under the host App namespace (e.g., `manufacturing.supply.*`, not `parties.*`) until target promotion.
- No permission key collision with the target Shared App's future permission space.

### 6.6 Migration and database rules

- Extension migrations stay under the host App/module directory.
- Extension tables must use host-app-prefixed names (`manufacturing_supply_*` or `supply_*` under Manufacturing; not `parties_*` unless promoted).
- If the target Shared App is promoted later, a migration contract must define how extension data moves or maps; this is deferred work.
- Deletion/uninstall of extension must not delete future Shared App table data; only local stand-in data may be removed.

### 6.7 Enabling/disabling

- Extension follows standard module lifecycle (`installed`, `active`, `inactive`, `uninstalled`).
- When `inactive`, routes/menus/reports must be unavailable (`MODULE-CONTRACT.md` lifecycle contract).
- When `uninstalled`, schema removal must be explicit and audited (not automatic purge unless documented).

### 6.8 Event subscriptions

- Extension may subscribe to events within the host App or through Platform event contracts.
- It must declare event subscriptions in its descriptor or adapter contract; hidden event coupling is forbidden.

### 6.9 Behavior when target Shared App is absent

- If the optional dependency is missing and the extension's `note` states stand-in status, the module must still operate independently (no failure on load).
- Read-only adapter contracts must return `null` or empty results gracefully when the target is absent (following `ApprovedStyleReaderContract::isReachable()` pattern).

---

## 7. UI Composition Rules

UI composition must follow `docs/experience-composition-architecture-plan.md` pipeline: App/Module capability catalog → ACL filter → Workspace Profile → User override → Runtime renderer.

### 7.1 Shared App surface composition

- Shared App must declare capability catalogs (`routes`, `views`, `widgets`, `reports`, `permissions`) in its manifest/module descriptors.
- Shell may compose Shared App contributions into admin/operator/display surfaces through declared contribution contracts (widget registry, menu contributions, dashboard contributions).
- Shared App must not inject UI directly into Shell chrome; it must declare contributions through contracts.

### 7.2 Suite extension surface composition

- Extension contributions must declare which surfaces they contribute to (`primary_work`, `operator_actions`, `monitoring`, `supporting_visibility`, etc. — using locked vocabulary from Manufacturing module rules: `primary_work`, `operator_actions`, `monitoring`, `supporting_visibility`).
- Shell must label extension contributions clearly (stand-in status visible) so users understand that the surface is not the promoted Shared App.
- No duplicate surfaces: if a host App already provides a surface for the same domain, the extension must coordinate with it or be disabled (`MODULE-CONTRACT.md` §Widget And Dashboard Ownership: "App-owned surfaces" compose cross-module; duplicate surfaces are forbidden).

### 7.3 Ownership visibility

Every composed surface must display or declare ownership metadata:
- Module/app key (e.g., `manufacturing.products`).
- Extension status (`stand-in`, `local`, `promoted` when applicable).
- Shared App target (`extension_of`) when relevant.
- Read-only vs mutation surface type (no hidden mutation through read-only display contracts).

---

## 8. Versioning and Backward Compatibility

### 8.1 Contract versioning

Every contract in this document uses versioned identifiers:
- `business-app-contract.v1` (`business-app-module-ownership-contract.md`)
- `module-contract.v1` (`MODULE-CONTRACT.md`)
- `shared-app-extension-contract.v1` (this document)

Future changes must declare new versions explicitly and document migration prerequisites (`CLEANUP-AND-LIFECYCLE.md` rules apply).

### 8.2 Migration compatibility

When a module/app is promoted or changed:
- Migration scripts must declare target version (`version` in descriptor, `required_target_version` in extension metadata).
- Schema changes that affect cross-app references must declare compatibility contracts (e.g., adding a new foreign-key column requires a declaration in the target Shared App contract before promotion).
- Rollback must restore previous schema without corrupting cross-app references.

### 8.3 Deprecation

- Deprecated capabilities or contracts must declare deprecation in descriptor metadata (`deprecated: true`, `replaced_by: ...`) before removal.
- No silent removal of routes, permissions, or reports; compatibility aliases must be temporary (`ROUTING-STANDARD.md` rules).

### 8.4 Aliases and adapters

- Compatibility aliases must be temporary and documented; primary links must use canonical routes (`MANUFACTURING AGENTS.md` route rules; `business-app-module-ownership-contract.md` route ownership rules).
- Adapter contracts (`ApprovedStyleReaderAdapter`, `PlatformArtifactSearchProvider`) must declare their source contract version and must not introduce new business logic that duplicates owner-app logic.

### 8.5 Consumer upgrade expectations

- Consumers of Shared Apps or extensions must declare `required_target_version` constraints.
- When the Shared App releases a new contract version, consumers must upgrade their adapter contracts or declare compatibility windows.
- Platform registry/services must support version-aware lookup (current `StyleRegistry` model provides precedent for registry contract; future Shared App registry should follow the same pattern).

---

## 9. Architecture Gates (Proposed)

These gates enforce architectural value with high enforcement precision. They must not duplicate existing gates unnecessarily.

### 9.1 Gate proposal: `check_shared_app_extension_contract.sh`

Purpose: Verify contract compliance for Shared App promotion, Suite Core/Extension definitions, dependency direction, and forbidden patterns.

Invariants (high-value, enforceable):

1. **Shared App declaration** — Any manifest with `shared_contract.kind == "shared_app"` must declare non-empty `consumers` array; Shared App key must not appear in its own `consumers`; no `scoped_by_company` or `company_scoped` App-level flag present.
2. **Module ownership** — Every module descriptor (`plugin.json`) under `apps/*/modules/` must declare `owner_app` matching its directory parent; `extension_of` (if present) must differ from `owner_app`.
3. **Extension metadata** — Any `ownership_type == "app_extension"` must have `extension_of`, globally unique `extension_key`, and valid `required_target_version` syntax; no `extensions/` directory loader reference; `target_app` field is forbidden.
4. **Dependency direction** — No Shared App manifest/module descriptor lists a Domain App module/service as a `requires`/`optional` dependency that creates backward dependency; no `extension_of` points back to owner; no `Suite Core` descriptor depends on `optional` extension descriptor in the same App such that disabling extension breaks core capabilities.
5. **Cross-app import isolation** — No PHP file under a Domain App imports `Apps\{OtherApp}\...` business logic directly (only allowed through declared adapter/service contracts in `platform/` or `plugins/` providers). No Manufacturing module PHP file contains `use Apps\Hospitality` or `use Apps\SBAIO` business service imports (Platform adapter imports allowed only when declared in adapter contract).
6. **Migration ownership** — Migration files stay within owner directory; no cross-app `ALTER TABLE` references to non-owner table prefixes in migration SQL (e.g., `manufacturing_*` migration altering `hosp_*` tables is forbidden).
7. **UI ownership visibility** — Any extension/module contributing to Shell/composed surfaces must declare ownership metadata (`extension_key`, `extension_of`, or `owner_app`) in descriptor; no hidden duplicate surfaces without declaration.
8. **No generic dumping ground** — Any new module under `apps/*/modules/` that lacks a clear business-entity or process-execution purpose (per `MODULE-CONTRACT.md` module types) and has no `shared_contract` must not be promoted as Shared App; it must declare its domain purpose explicitly.

### 9.2 Integration with existing aggregate runner (`run_architecture_gates.sh`)

This gate should append to the aggregate list (after `check_business_app_module_contracts.sh`) without replacing existing gates. It does not create dozens of theoretical checks; it focuses on enforceable rules with high architectural value: dependency direction (items 1, 2, 4), ownership isolation (item 5), persistence rules (item 6), UI composition rules (item 7), and anti-dumping-ground rule (item 8).

---

## 10. Migration Strategy for Manufacturing Modules

Based on `engineering/Manufacturing/` workspace evidence (`MANUFACTURING AGENTS.md`, module list, `plugin.json` descriptors, `current-ownership-inventory.md`):

### 10.1 Manufacturing module inventory

| Module | Type | Size (files) | Maturity | Notes |
|---|---|---|---|---|
| Supply | `service_only` | 3 | L0 | Smallest; no complex DB dependency |
| Workflow | `process_execution` (likely) | 7 | L0/L1 | Small |
| Coverage | `business_entity` | 14 | L3 (likely) | Business entity |
| Products | `business_entity` | 40 | L3 | Manufacturing-owned Parts Master; NOT shared seed (`shared-app-extension-readiness.md` §5; `current-ownership-inventory.md` §4) |
| AssemblyEntries | `process_execution` | 22 | L3 | |
| AssemblyPlans | `planning` | 21 | L3 | |
| DailyOrders | `business_entity` | 26 | L3 | |
| DispatchEntries | `process_execution` | 31 | L3 | |
| Ledger | `service_only` / governance | 18 | L? | |
| Machines | `business_entity` | 23 | L3 | |
| MaterialManagement | `business_entity` / process | 28 | L3 | |
| PartMachineMap | `business_entity` / integration | 18 | L3 | |
| PreOrders | `business_entity` | 19 | L3 | |
| ProductionEntries | `process_execution` | 23 | L3 | |
| ProductionPlans | `planning` | 29 | L3 | |
| ProductionQueue | `process_execution` | 10 | L? | Small |
| QCEntries | `process_execution` | 26 | L3 | |
| QCPlans | `planning` | 22 | L3 | |

Evidence: `MANUFACTURING AGENTS.md` confirms Manufacturing owns business functionality; routes stay `/apps/manufacturing/*`; no cross-app business logic allowed in Shell/Core. Module descriptors declare `owner_app: manufacturing`, maturity levels (`L0` for Supply/Workflow; `L3` for Products, Coverage, ProductionEntries, etc.), and capability declarations.

### 10.2 Migration strategy rules

1. **No physical module extraction during this contract session.** The user explicitly stated: "Do not physically extract Manufacturing modules during this job."
2. **Promotion order**: Smallest L0 service modules first (`Supply` [3 files], `Workflow` [7 files], `ProductionQueue` [10 files]), because they have minimal schema dependency and can prove the contract before larger business entities (`Products`, `ProductionEntries`, `QCEntries`).
3. **Promotion prerequisites** (derived from `shared-app-extension-readiness.md` and `business-app-module-ownership-contract.md`):
   - Module must declare owner-neutral contracts (if promoted to Shared App) OR must declare extension contract clearly (if remaining Suite Core or Extension).
   - A second real consuming domain must exist or be committed (for Shared App promotion only).
   - Migration scripts must declare version compatibility.
   - No silent cross-app table writes.
4. **Manufacturing Products (`Products`) is Manufacturing-owned** (`MANUFACTURING AGENTS.md` §5; `current-ownership-inventory.md` §4; `plugin.json` `module_type: business_entity`, `feature_key: parts_master`). It must not be treated as a shared seed; any future shared Items/Inventory must be a new contract, not a relabel of `Products`.
5. **No `suite` loader creation** in this contract; Suite remains product/composition vocabulary (`app-ownership-classification-and-hospitality-readiness.md` §Suite Boundary; `shared-app-extension-readiness.md` §6).

---

## 11. Anti-Patterns That Must Not Be Introduced

These patterns must not appear in any new or existing code, manifest, descriptor, database schema, route, or extension:

1. **Shared App creates backward dependency** (`Shared App → Domain App` import/code dependency). Shared App must not import business logic from any consumer.
2. **Shared App without `consumers`** or with empty `consumers` array. Shared App promotion requires at least one other committed consumer domain.
3. **Shared App with `scoped_by_company` or company-level scope flags** at App level (`business-app-module-ownership-contract.md` correction note). Scope belongs to entity/domain contracts.
4. **Cross-app table mutation without declared adapter/service contract.** Manufacturing module must not alter SBAIO/Hospitality/Platform governance tables; Shared App must not silently modify host App module data.
5. **Module import across domain boundary.** Manufacturing module PHP code importing `Apps\SBAIO\...` or `Apps\Hospitality\...` business services/models directly is forbidden; only adapter/service contracts allowed.
6. **Extension without `ownership_type: app_extension`.** A stand-in module must declare its extension status; it must not pretend to be the promoted Shared App.
7. **Extension with `target_app`** (`target_app` is forbidden; `extension_of` is the only target declaration).
8. **Extension with invalid `required_target_version` syntax** (gate failure).
9. **Extension creating duplicate business entity** without stand-in documentation. If Manufacturing creates a `manufacturing_inventory_items` table that duplicates a future `inventory_items` Shared App concept, it must declare `extension_of: inventory`, `note: stand-in`, and must not claim ownership of the shared domain.
10. **Suite Core → optional extension dependency.** A core module must operate independently; optional extensions must be disable-safe.
11. **Generic shared-code dumping ground.** Any new module/app that claims to be "shared" but lacks clear domain ownership, consumer contracts, and promotion prerequisites is an anti-pattern (`shared-app-extension-readiness.md` promotion rules).
12. **No `extensions/` loader directory** (`shared-app-extension-readiness.md` §6; `current-ownership-inventory.md` §6).
13. **No new `suite` loader** (`current-ownership-inventory.md` §1; `shared-app-extension-readiness.md` §10).
14. **Migration ownership violation.** Migration files altering tables outside owner namespace without explicit cross-domain contract.

---

## 12. Reconciliation Against Session C Evidence

### 12.1 What Session C produced (evidence from repository inventory and Manufacturing workspace)

Evidence sources:
- `current-ownership-inventory.md` (§4: Manufacturing 18 modules; §5: Manufacturing `Products` owned by Manufacturing; §6: no `extensions/` loader; §7: Platform engines are not Apps).
- `engineering/Manufacturing/overview.md` (workspace owns Manufacturing domain; does not claim cross-app ownership).
- `engineering/Manufacturing/rules.md` (no guess ownership; keep Manufacturing logic in Manufacturing boundary).
- `MANUFACTURING AGENTS.md` (§Scope: Manufacturing owns demand/coverage/workflows; must not import Studio; routes must stay `/apps/manufacturing/*`;
§Boundary Rules: no cross-app business logic import; must not duplicate surfaces; must not depend on Studio).
- Module descriptors (`plugin.json` files): all declare `owner_app: manufacturing`; `Supply` is `service_only` L0; `Products` is `business_entity` L3 with `parts_master` feature key; `Workflow` is small L0 service.
- `docs/architecture/shared-app-extension-readiness.md` (§5: Manufacturing Products is Manufacturing-owned, not shared seed; §6: extension representation is metadata-only; §7: no cross-app reads/writes; no premature promotion).
- `business-app-module-ownership-contract.md` (§Shared App Contract: promotion requires non-empty `consumers`, no `scoped_by_company`, no `type: shared_app`; §App Extension Contract: `ownership_type: app_extension`, globally unique `extension_key`, `extension_of` must differ from `owner_app`, `target_app` forbidden, dependency direction Owner → Target, no cross-app table writes except through target service API).
- `docs/architecture/app-ownership-classification-and-hospitality-readiness.md` (§Suite Boundary: no first-class Suite loader; `extensions/` proposed convention requires loader check; `extensions/` is not authorized yet).

### 12.2 Reconciliation results

| Contract rule | Session C evidence | Reconciliation status |
|---|---|---|
| Shared App requires `consumers` | No Shared App exists (`current-ownership-inventory.md`); Procurement undecided | ✅ Confirmed — no promotion authorized now |
| Manufacturing Products is Manufacturing-owned | `plugin.json`: `business_entity`, `feature_key: parts_master` (`MANUFACTURING AGENTS.md`, `shared-app-extension-readiness.md` §5) | ✅ Confirmed — must not be treated as shared seed |
| Extension representation = module descriptor | `shared-app-extension-readiness.md` §6 defines this; no loader exists | ✅ Confirmed — contract aligns with evidence |
| Dependency direction acyclic | Manufacturing modules declare `requires` only on `Base`/`ACL`/`Audit`; no cross-app business imports (`MANUFACTURING AGENTS.md`) | ✅ Confirmed — acyclic by design |
| Migration ownership stays with module/app | Manufacturing `migrations/` directory exists; `MODULE-CONTRACT.md` requires module-owned schema | ✅ Confirmed — no cross-app schema mutation allowed |
| No `extensions/` loader | No loader code exists; `PackageManager` handles `bundle`/`module`/`plugin` only (`PackageManager.php`) | ✅ Confirmed — `extensions/` loader creation deferred |
| UI ownership visible | Manufacturing module widgets/contributions must declare ownership (`MANUFACTURING AGENTS.md` §Surface Ownership Rules) | ✅ Confirmed — contract reinforces existing rules |
| No generic shared-code dumping ground | Manufacturing modules declare focused types (`business_entity`, `service_only`, `process_execution`); Supply is smallest service module (`MANUFACTURING modules/` evidence) | ✅ Confirmed — any new shared module must declare domain purpose, not just "shared" |

---

## 13. First Extraction Candidate Safety Assessment

### 13.1 Candidate: Manufacturing Supply (`Supply` module)

Evidence (`MANUFACTURING modules/Supply/plugin.json`):
- `name`: Supply
- `type`: business
- `package_type`: module
- `owner_app`: manufacturing
- `module_key`: Supply
- `module_type`: `service_only`
- `target_maturity_level`: L0
- `declared_capabilities`: `routes`, `services`, `dependencies`, `lifecycle_hooks` (no `schema`, `views`, `forms`, `menus`, `widgets`, `reports`, `permissions` as primary capabilities — though it has a `reports` declaration in descriptor)
- `requires`: `Base>=3.0.0`
- `optional`: `ACL>=1.0.0`, `Audit>=1.0.0`
- Size: 3 files (`plugin.json`, `routes.php`, `Services/SupplyModel.php`)

Safety assessment against contract rules:

| Contract rule | Supply evidence | Safe? |
|---|---|---|
| Shared App promotion requires second consumer | Supply is Manufacturing domain module; no second consumer for Supply domain exists | Not safe as Shared App promotion — only safe as Suite Core / local module or future Extension stand-in |
| Shared App promotion requires `consumers` array | Supply descriptor has no `shared_contract` | Not applicable |
| Extension `ownership_type` | Not present; Supply is `module` with `service_only` type | Safe — it stays a normal Manufacturing module |
| Dependency direction acyclic | Supply depends only on `Base` (platform); Manufacturing depends on `Base`; no cross-app dependency | ✅ Safe |
| Migration ownership | Supply has minimal schema footprint (L0); no cross-app table mutation evidence | ✅ Safe (low risk) |
| Cross-app import isolation | Supply PHP (`routes.php`, `Services/SupplyModel.php`) must be inspected for `use Apps\...` business imports; current evidence shows only `Base` dependency; no SBAIO/Hospitality import expected | ⚠️ Must verify before extraction |
| UI ownership visibility | Supply has minimal UI (`routes.php` with minimal route entry, no full module view set) | ✅ Low complexity; easy to preserve ownership visibility |

### 13.2 Verdict on first extraction candidate

Supply is the smallest Manufacturing module (3 files, L0, `service_only`) and has minimal cross-dependency footprint. However, under this contract's rules, it is **not safe to promote as a Shared App** because:
- No second committed consumer domain exists (`shared-app-extension-readiness.md` promotion rules: second real consumer required).
- It is a Manufacturing-specific supply concept (`MANUFACTURING AGENTS.md` scope confirms Manufacturing domain ownership), not a cross-domain generic concept.
- It must declare a focused business purpose; promoting it without a cross-domain contract would violate the anti-dumping-ground rule (§11 item 11).

**Safe extraction path for Supply:**
- Keep it as Manufacturing-owned Suite Core module.
- If a future Shared App (`Supply` or `Inventory`) is promoted, Supply can become an Extension stand-in (`ownership_type: app_extension`, `extension_of: inventory`, `note: local stand-in`).
- If it is extracted physically, it must remain under Manufacturing's module directory (`apps/Manufacturing/modules/Supply`) with `owner_app: manufacturing`, or it must become an explicit module with documented ownership and no hidden cross-app dependency.

Because the user explicitly stated: "Do not physically extract Manufacturing modules during this job," and the task is a contract-definition session, the recommendation below is architecture-level only — no file moves.

---

## 14. Recommended Implementation-Ready Extraction Slice

**Exactly one slice recommended for future implementation (not in this session): Manufacturing Supply module as a documented Suite Core extraction test case — NOT a Shared App promotion.**

Rationale:
- Smallest Manufacturing module (3 files, L0, `service_only`, no complex schema dependency).
- Minimal UI surface (`routes.php` + service model only).
- No cross-app database dependency (only `Base` platform dependency).
- Allows the architecture contract to be validated in practice: dependency direction, module descriptor metadata (`plugin.json`), migration ownership, extension contract readiness, and gate enforcement (`check_shared_app_extension_contract.sh`) can all be tested against a real but low-risk Manufacturing module without altering Manufacturing's core business modules (`Products`, `ProductionEntries`, `QCEntries`).

What the slice must include when implemented (future session):
1. Confirm Supply descriptor (`plugin.json`) has no hidden cross-app business imports.
2. Confirm Supply service/model has no Manufacturing-specific business logic that requires other Manufacturing modules to function independently.
3. Confirm Supply routes/services are self-contained and can be disabled (`lifecycle_contract`: `routes: active_only`, `services: active_only`) without breaking Manufacturing core.
4. If promoted as Suite Core: declare `shared_contract` ONLY if a second consumer exists; else declare `service_only` with explicit domain documentation and no `shared_contract`.
5. If used as Extension stand-in: add `ownership_type: app_extension`, `extension_of: <future-shared-app-key>`, `extension_key: manufacturing.supply_extension`, `note: stand-in until future inventory/supply promotion`, without promoting Supply itself.
6. Update architecture gate (`check_shared_app_extension_contract.sh`) to verify Supply descriptor complies with this contract.

What must NOT happen in this slice:
- No `extensions/` loader creation (`current-ownership-inventory.md` §6; `shared-app-extension-readiness.md` §6).
- No `suite` loader creation.
- No promotion of Supply to Shared App (no second consumer exists; `MANUFACTURING` domain is single-consumer today).
- No cross-app table mutation (
§4.4, §11 item 5).
- No direct import of Manufacturing business logic into Platform Shell or another App (`MANUFACTURING AGENTS.md` §Boundary Rules).

---

## 15. Explicit Anti-Patterns That Must Not Be Introduced

These are drawn from the contract rules, existing architecture gates (`run_architecture_gates.sh`), Manufacturing workspace rules (`MANUFACTURING AGENTS.md`), ownership inventory (`current-ownership-inventory.md`), and Module/Shared App contracts:

1. **Shared App without `consumers`** (`business-app-module-ownership-contract.md` Shared App rules).
2. **App-level `scoped_by_company` / company-level scope flags** (rejected; scope belongs to entity/domain contracts, not App-level classification — corrected in `business-app-module-ownership-contract.md` §Shared App Contract).
3. **Cross-app module import** (`MANUFACTURING AGENTS.md` boundary rules; `business-app-module-ownership-contract.md` §Boundaries).
4. **Shared App importing consumer business logic** (dependency direction violation; Shared App must remain independent).
5. **Module creating duplicate entity without stand-in documentation** (anti-pattern from `shared-app-extension-readiness.md` §7; anti-pattern from §11 item 9 of this contract).
6. **No `extensions/` loader** (`shared-app-extension-readiness.md` §6, §10; `current-ownership-inventory.md` §6).
7. **No first-class `suite` loader** (`current-ownership-inventory.md` §1; `app-ownership-classification-and-hospitality-readiness.md` §Suite Boundary; `MODULE-CONTRACT.md` uses `module`; `APP-CONTRACT.md` uses `app`).
8. **Promotion of Manufacturing Products (`Products`) as Shared App** (`MANUFACTURING AGENTS.md` §5; `current-ownership-inventory.md` §4; `shared-app-extension-readiness.md` §5).
9. **Migration script altering another App's tables** (`MODULE-CONTRACT.md` §Schema Ownership; `business-app-module-ownership-contract.md` §Module Declaration).
10. **UI surface without declared ownership metadata** (`MANUFACTURING AGENTS.md` §Surface Ownership Rules; `MODULE-CONTRACT.md` §View Ownership).
11. **Generic code dumping under a new module/app** (any module/app claiming shared/reusable status without domain focus, consumer contract, or promotion prerequisites is a dumping ground; `shared-app-extension-readiness.md` promotion rules prevent this).
12. **Direct `Apps\Manufacturing\...` import in Platform/Shell/Studio runtime** (only adapter/service contracts allowed; `MANUFACTURING AGENTS.md` §Boundary Rules; `platform/Labels/Contracts/ApprovedStyleReaderContract.php` pattern for adapter contracts).
13. **Creating `platform/Manufacturing` or `platform/Suite*` business logic duplication** (Platform owns generic contracts only; Manufacturing business logic stays in Manufacturing; `MANUFACTURING AGENTS.md` §Scope; `business-app-module-ownership-contract.md` §Boundaries).

---

## 16. Contract Status and Next Steps

Status: **Architecture contract defined. Implementation not authorized by this document.**

This contract is a governance/read-only architecture document. It does not:
- Create a `suites/` loader.
- Move Manufacturing modules.
- Promote Supply or any Manufacturing module.
- Change any `plugin.json` descriptor (except future session when extraction is approved).
- Change database schema.
- Change routes, UI, CSS, or runtime behavior.

Next work (future session, not this slice):
1. Implement architecture gate script (`scripts/architecture/check_shared_app_extension_contract.sh`) with 8 invariant groups (§9.1).
2. Add the gate to aggregate runner (`run_architecture_gates.sh`) after existing business/module contract gate.
3. If Supply is selected as the safe test extraction: verify descriptor compliance (§13), confirm no hidden cross-app imports (§13.2, verification required), document the stand-in/extension contract for Supply, and only then consider physical module extraction or promotion — never before contract verification.
4. Document any promotion request for Supply or any Manufacturing module as its own contract/planning task (per `shared-app-extension-readiness.md` promotion rules; `MANUFACTURING AGENTS.md` rules).

---

## 17. Evidence References (Repository Sources)

- `docs/architecture/business-app-module-ownership-contract.md` (§Shared App Contract, §App Extension Contract, §Module Declaration, §Schema Ownership, §Lifecycle Behavior)
- `docs/architecture/MODULE-CONTRACT.md` (§Module Types, Maturity Levels, Capability Declarations, Schema Ownership, Report Ownership, Widget And Dashboard Ownership, Lifecycle Behavior, Route Ownership)
- `docs/architecture/shared-app-extension-readiness.md` (§Shared App Candidates, Procurement Status, SBAIO Classification, Manufacturing Products Local, Extension Representation, Shared-App Debt Rules, Future Extraction Paths)
- `docs/architecture/current-ownership-inventory.md` (§Inventory Summary, Module Ownership, Platform Engines, Legacy Terminology, Ambiguous/Needs Decision — Procurement, Extension Convention)
- `docs/architecture/app-ownership-classification-and-hospitality-readiness.md` (§Ownership Types, Suite Boundary, Non-Goals)
- `MANUFACTURING AGENTS.md` (§Scope, Route Rules, Boundary Rules, Surface Ownership)
- `engineering/Manufacturing/overview.md` (workspace scope; does not claim cross-app ownership)
- `engineering/Manufacturing/rules.md` (safety/validation/change rules)
- `MANUFACTURING modules/*/plugin.json` (all 18 module descriptors showing `owner_app: manufacturing`)
- `MANUFACTURING modules/Supply/plugin.json` (L0 service module; 3-file module; `service_only`; minimal dependency footprint)
- `MANUFACTURING modules/Products/plugin.json` (`business_entity` L3; `parts_master` feature; Manufacturing-owned; NOT a shared seed)
- `MANUFACTURING modules/Workflow/plugin.json` (L0 service/process; 7 files; next smallest after Supply)
- `MANUFACTURING routes.php`, `navigation.php`, `manifest.json` (route/app-level ownership evidence)
- `app/Core/PackageManager.php` (§Module lifecycle; loader uses `canonicalModulePath` with `owner_app`; `plugin.json` parsing; no `extensions/` loader; `bundle`/`module`/`plugin` package types only)
- `platform/Labels/Contracts/ApprovedStyleReaderContract.php` (adapter/service contract model for cross-owner read contracts)
- `docs/architecture/ODAREHUB-OS-ARCHITECTURE-CHARTER-V1.md` (Charter Laws 1–10; ownership boundaries; no hidden duplicate source of truth)
- `docs/architecture/CORE-LOCK-POLICY.md` (Core locked; no business logic in Core)
- `docs/architecture/style-compliance-css-ownership-ledger.md` (CSS/style ownership contract precedent for domain-level artifact contracts)
- `docs/architecture/registry-read-contract.md` (read-only adapter/registry contract precedent)
- `docs/architecture/style-registry-ownership-contract.md` (registry ownership contract precedent for Platform-owned engine contracts)
