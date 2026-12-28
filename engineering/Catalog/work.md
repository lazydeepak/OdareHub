# Catalog — Work

## 2026-12-28 — Pass 231 Independent Product Catalog App established

- New `apps/Catalog` business app owns the `products` master: consolidated schema migration (verified against live SHOW CREATE TABLE; `IF NOT EXISTS`), the moved `ProductReadService` contract (Manufacturing class is now a shim), admin-utility reads for QRCode (`findAnyById`, `findAnyByPartNumber`, `adminLabelsByIds`, `countActiveProducts`), and a minimal home screen. Procurement reports and QRCode label/stock/report reads rewired to the Catalog seam (no direct master queries remain there). Disposable `catalog-independence` probe 12/12 (absent-table degradation, migration creation, foreign-org label exclusion). Local registration on `odarehub_demo`: migration recorded (no-op), app enabled, `/apps/catalog` verified live. Staged remainder: Products module UI/writes migration from Manufacturing.
