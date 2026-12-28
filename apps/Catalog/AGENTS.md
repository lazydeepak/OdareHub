# /apps/Catalog/AGENTS.md

> This directory owns the independent shared Product Catalog capability.
> Keep catalog logic in this app, not in core or other apps.

## Scope

Catalog owns:
- product master (`products` table, physical name retained)
- shared catalog read contract (`Services/ProductReadService`)
- catalog home screen (`/apps/catalog`)

## Rules

- Use app-owned routes under `/apps/catalog/...` for canonical Catalog surfaces.
- Do NOT move catalog business logic into core, Manufacturing, Procurement or Platform.
- Manufacturing, Procurement and Platform consume catalog data only
  through Catalog-owned services and must tolerate unavailable
  evidence when Catalog is absent. No direct cross-App `products`
  queries or writes outside Manufacturing's subordinate-extension
  composition (documented staged remainder).
- Manufacturing-specific extensions (mold revisions, machine
  compatibility, material map, BOM/routing, production execution)
  stay Manufacturing-owned.
- Schema changes are additive, disposable-qualified first; product
  IDs, organization scope and the `products` name are preserved.
- Do NOT create runtime dependencies on OdareHub Studio; Catalog must
  run normally when `/apps/Studio` is absent or disabled.
