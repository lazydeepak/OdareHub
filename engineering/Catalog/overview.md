# Catalog (Product Catalog App)

## Purpose

The Catalog App is the independent shared owner of the product
master for OdareHub. Manufacturing, Procurement and Platform
(QRCode) are consumers; none owns the master.

**Workspace key:** `Catalog`
**App:** `apps/Catalog` (manifest id `catalog`, canonical route `/apps/catalog`)

## Target State

One product master, consumed by every business App through
Catalog-owned contracts. Apps keep their own extensions and
workflows (Manufacturing molds/BOM/execution, Procurement
purchasing, QRCode label/stock operations).

## Responsibilities

- Product master table (`products`, physical name unchanged) and
  its schema migration (`migrations/001_products_master.sql`).
- Shared read contract `Apps\Catalog\Services\ProductReadService`
  (org-scoped finds, batch labels, admin-utility label reads).
- Catalog home screen (`/apps/catalog`).

## Boundaries

- Mold revisions/changeover, machine compatibility
  (`part_machine_map`), material map, BOM/routing and all
  production-execution records remain Manufacturing-owned.
- Product CRUD screens currently remain in Manufacturing's
  Products module (staged remainder); writes there are the
  documented residual cross-app write path.
- QRCode scan admission and ledger stock posting remain
  Manufacturing-owned workflows hosted by the Platform QRCode
  module (legacy).
