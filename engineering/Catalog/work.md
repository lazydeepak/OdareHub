# Catalog — Work

## 2026-12-29 — Pass 414 Slice B: catalog_user_has_access bool predicate (single policy source)

- `apps/Catalog/bootstrap.php`: admission policy extracted into `catalog_user_has_access(?array $user, level, module): bool` (fail-closed on ACL/assignment resolution errors); `catalog_require_access()` now delegates to it with identical login/403 handling — catalog screens unchanged. Predicate is the shared policy for authorized consumers (Shell report builder merged products provider enforces view level on screen, export level on CSV/PDF). New probe `apps/Catalog/Tests/probe_catalog_access_predicate.php` 9/9 (platform_admin/admin-slug pass; tv_display, unassigned plain user, null denied at both levels). catalog-independence disposable suite PASS.

## 2026-12-29 — Pass 357 Cross-App contract method docblocks

- Documentation-only increment: why-focused docblocks for the 5 previously undocumented Catalog contract methods. Documents strict membership-evidence id parsing (malformed classified, never coerced), id-based write ownership semantics (supplied context asserts ownership with legacy NULL-org pass-through; null context is trusted-caller-only and must be gated upstream), false-on-missing lifecycle writes, and reserved `lead` quoting over the allowlisted field set. Re-scan: 0 undocumented methods across Catalog services. Verified: `catalog-independence` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan/CS clean.

## 2026-12-28 — Pass 231 Independent Product Catalog App established

- New `apps/Catalog` business app owns the `products` master: consolidated schema migration (verified against live SHOW CREATE TABLE; `IF NOT EXISTS`), the moved `ProductReadService` contract (Manufacturing class is now a shim), admin-utility reads for QRCode (`findAnyById`, `findAnyByPartNumber`, `adminLabelsByIds`, `countActiveProducts`), and a minimal home screen. Procurement reports and QRCode label/stock/report reads rewired to the Catalog seam (no direct master queries remain there). Disposable `catalog-independence` probe 12/12 (absent-table degradation, migration creation, foreign-org label exclusion). Local registration on `odarehub_demo`: migration recorded (no-op), app enabled, `/apps/catalog` verified live. Staged remainder: Products module UI/writes migration from Manufacturing.

## 2026-12-28 — Pass 232 Product management screens + writes migrated to Catalog (direct on main)

- Catalog gains product management: org-scoped list/add/edit/import screens at `/apps/catalog/products*`, lifecycle actions (activate/deactivate/delete), CSV import/export, all gated level+module (`view|manage|export`). Product master writes route through new `Apps\Catalog\Services\ProductWriteService` (context-based create/upsert from the former ProductCreationService plus id-based update/delete/set-active/set-active-machine). `ProductOrganizationScope` moves to Catalog (Manufacturing shim). Manufacturing keeps Part 360, molds, material maps, machine compatibility checks, responsible-user and item-ref actions; its shared-management GET routes redirect to Catalog while POST compat handlers keep working through the Catalog write service.
- Verification: disposable `catalog-independence` extended (21/21 incl. write-service create/update/foreign-org denial/lifecycle/delete + shim assertions); `procurement-report-acceptance` PASS; QR catalog probe 11/11; PHPStan/CS/gates clean. Browser live: `/apps/catalog/products` + add form render, Manufacturing `/products` and legacy `/products` aliases compat-redirect to Catalog. Note: demo platform admin holds no org memberships, so the org picker is honestly empty live (membership selection required, parity with prior Manufacturing create); org-scoped flows are disposable-verified. QRCode review: scan identity resolution already flows through the catalog contract (`findByQrIdentity`); scan admission (machine/mold fit) and ledger stock posting stay Manufacturing-owned behind their existing services.

## 2026-12-28 — Pass 235 Manufacturing product reads via Catalog contract

- ProductsController remaining master reads (edit row, existence checks in machine/responsible/lifecycle actions) now resolve through `ProductReadService::findAnyById()`; only `SHOW COLUMNS` legacy schema guards remain direct (documented residual).
