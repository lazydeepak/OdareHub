# Catalog — Rules

- Consumers (Manufacturing, Procurement, Platform, Shell) access
  product-master data only through Catalog-owned services; no direct
  `products` queries outside `apps/Catalog` and Manufacturing's own
  subordinate-extension composition.
- Organization-scoped reads never disclose foreign-organization
  products; unscoped admin-utility reads require admin-gated callers.
- Schema changes are additive and disposable-qualified first;
  product IDs and the `products` table name are preserved.
- Manufacturing-specific extensions stay Manufacturing-owned.
