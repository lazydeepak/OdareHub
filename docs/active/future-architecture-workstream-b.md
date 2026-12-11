# Future Architecture Workstream B — Domain Ownership, Extensions, Evolution

Status: Active pressure-test brief.

Canonical authority: `docs/architecture/odarehub-future-architecture-planning-brief.md`.

## Objective

Expose failure modes around domain authority, extension containment, customization, upgrade/deactivation/removal, and concept evolution before any Shared/Foundation restructuring.

## Focus

- authoritative domain ownership for lifecycle, operational mutations, and domain-specific history
- suite versus domain versus module versus extension boundaries
- extension-owned storage, linked domain entities, capability providers, metadata/custom fields, controlled schema extension, and hybrid models
- app-extension compatibility, version conflicts, upgrade/deactivation/removal, historical readability, and preservation strategies
- schema/domain evolution when concepts split, merge, change ownership, or become richer
- impact on Manufacturing, Hospitality, Procurement, Inventory, Sales, Accounting, and future industry suites

## Required common gauntlet

Address these seven scenarios from this workstream's perspective:

1. multi-role object
2. multi-company contextual truth
3. historical audit
4. correction/merge-split
5. partial cross-domain failure
6. extension lifecycle
7. small-business null case

## Method

Remain architecture-neutral. Compare against current modular domains with stronger contracts. Test extension-owned state against shared-schema mutation and suite-owned domain variants. Identify which ownership decisions are irreversible versus safely deferrable.

## Boundaries

- Do not redesign the canonical brief.
- Do not make implementation changes or migrations.
- Do not create an `extensions/` loader model or Shared/Foundation runtime behavior.
- Do not treat current Shared/Item or Hospitality local stand-ins as final architecture law.

## Required output

Produce the workstream deliverables listed in the canonical brief, with special attention to failed extension patterns, historical readability requirements, promotion gates for shared concepts, and ownership decisions safe to defer.
