# Catalog — Decisions

## 2026-12-28 — Product master ownership transferred to the independent Catalog App (Pass 231)

Owner direction: shared business capabilities have independent
ownership. The `products` master and its read contract move to
`apps/Catalog`; Manufacturing retains all subordinate extensions
(molds/revisions, machine compatibility, material map, BOM/routing,
execution). Table name and IDs unchanged. Products CRUD screen/write
migration from Manufacturing is a later staged slice.
