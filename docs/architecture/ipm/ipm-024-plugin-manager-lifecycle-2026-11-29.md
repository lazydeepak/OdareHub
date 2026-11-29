# IPM-024 Ordinary PluginManager Lifecycle Acceptance

**Date:** 2026-11-29
**Verdict:** **PASS** for owner-authorized disposable lifecycle acceptance.

## Scope and Execution Path

The guarded entry point
`apps/Manufacturing/modules/InjectionMolding/Tests/probe_ipm024_plugin_manager_lifecycle.php`
uses the existing `OH_IPM` configuration guard, live MySQL process/socket/
datadir attestation, and isolated source-root runner. It invokes the actual
`App\Core\PluginManager` methods:

- `install('Base')`
- `install('Products')`
- `install('InjectionMolding')`
- `updateAllInstalled()` twice

The probe prepares only the existing Platform Organization and Shared Item
application migration prerequisites. It does not boot unrelated plugins,
construct a parallel migration framework, or access installed configuration.

## Acceptance Results

- **38/38 assertions passed**
- Fresh install order: Base → Products → InjectionMolding
- Dependency refusal: InjectionMolding fails before Products/Base installation
- PluginManager migration ledger: Base, Products 007/016, and InjectionMolding
  revision migration recorded
- Historical Migration 007: exact committed bytes preserved; columns and
  indexes present; duplicate-column/index behavior tolerated by the ordinary
  PluginManager ledger path
- Migration 016: nullable `part_molds.organization_id`, index, and restrictive
  organization foreign key present
- Revision schema: required table, restrictive mold/organization foreign keys,
  uniqueness, and lookup indexes present
- Existing-installation upgrade: stored versions updated through
  `updateAllInstalled()` in dependency order
- Repeated update: no duplicate migration rows or schema failure
- Legacy NULL-owned mold: preserved across upgrade without attribution/backfill
- Incomplete schema: missing revision table fails readiness and does not record
  successful InjectionMolding installation

## Regression and Safety Evidence

- IPM-023 authenticated controller acceptance: **20/20**
- IPM-020 consolidated disposable qualification: runner **4/4**
- IPM-020 source contract probe: **28/28**
- IPM-010–019 focused probes: all passed, including IPM-017 **17/17**
- Architecture gates: PASS
- Deletion family: **28/28**
- Deployment readiness: PASS in read-only verify mode
- PHP lint, shell syntax, and `git diff --check`: PASS
- Disposable cleanup: PASS; installed MySQL service preserved
- No installed, development, production, or incident database was accessed

## Defect Review and Boundaries

No production lifecycle defect was found. Probe-only corrections were made for
the existing Shared Item prerequisite, no-ledger-table negative setup, and
portable information-schema result aliases. Migration 007 was not modified.

This acceptance does not authorize runtime mold ownership activation, revision
mutation, Part 360 organization-scoped visibility, NULL-owned legacy mold
disposition, migration replay outside the ordinary lifecycle, or production
deployment.
