# Discussion Record: Shared Apps and Manufacturing Specializations

**Date:** 2026-10-24  
**Status:** Discussion captured; proposed direction, not an approved architecture contract  
**Scope:** Product/domain architecture and database adaptability; no implementation

## 1. Purpose

Record the proposed product shape for reusable Shared Apps and layered
Manufacturing capabilities, compare it with current repository contracts, and
identify decisions needed before any schema or runtime work.

This is a Worker-prepared discussion brief. No direct Planner or domain-owner
consultation occurred in this session. Therefore, the “discussion direction”
below records the user's proposal and a repository-grounded technical reading;
it must not be treated as Planner, Platform, Shared Apps, or Manufacturing owner
approval.

## 2. Proposed direction from the discussion

The proposal is to distinguish:

1. **Shared Apps** — independent canonical business domains such as Items,
   Inventory, Parties, Procurement, Billing, or Accounting when justified by
   real cross-domain consumers.
2. **Domain App** — a general-purpose operational app such as Manufacturing.
3. **Company-type capability layer (proposed “Level 1”)** — a configuration or
   optional capability set for a type of operating business, such as
   manufacturing.
4. **Industry/process specialization (proposed “Level 2”)** — optional
   Manufacturing-owned capabilities such as injection molding, soap
   manufacturing, machining, or food production.

The desired product outcome is one Manufacturing operational foundation with
optional specializations, rather than a separate duplicated application and
production ledger for every industry. An injection-molding run remains a
Manufacturing production record, with additional molding-specific information.

The labels “Level 1” and “Level 2” are discussion labels only. They are not the
existing Module Contract maturity levels (L0–L4), and they do not yet map to an
approved manifest, profile, package, or loader concept.

## 3. Repository ground truths

### App and module model

- `docs/architecture/business-app-module-ownership-contract.md` defines a
  Shared App as a normal business Domain App with governance metadata; it is
  not a new runtime App type.
- The same contract defines an **App Extension** as a normal module owned by
  one App that contributes to another canonical App. Its metadata includes
  `ownership_type: app_extension`, `extension_of`, and `extension_key`.
- App modules are discovered under `apps/<Owner>/modules/`; there is no
  separate runtime `extensions/` directory or extension loader. The contract
  prohibits cross-app table writes except through the target owner's service
  API.
- `docs/architecture/MODULE-CONTRACT.md` uses maturity levels L0–L4 for module
  completeness. Those levels do not mean company type or industry level.
- The ownership inventory and September decomposition audit record
  Manufacturing as one Domain App with 18 actual module descriptors at the
  inspected baseline. Its top-level manifest lists 19 `legacy_bridge_plugins`
  (including `Products`, `Workflow`, `Supply`, `Coverage`, `MaterialManagement`,
  `Machines`, `PartMachineMap`, `PreOrders`, `DailyOrders`, `ProductionPlans`,
  `ProductionQueue`, `Ledger`, `ProductionEntries`, `AssemblyPlans`,
  `AssemblyEntries`, `QCPlans`, `QCEntries`, `DispatchEntries`, and `Bom`).
  The number of descriptors and the compatibility bridge count are different
  measures; do not call them 19 modules without recounting the current tree.
- The Manufacturing manifest currently declares `package_type: bundle`,
  `type: business`, and `group: ipm` appears in legacy/module grouping
  contracts. The decomposition audit says this vocabulary remains actively
  consumed and must not be normalized without authorization.

### Existing product and molding schema

- `apps/Manufacturing/modules/Products/migrations/001_products.sql` creates a
  Manufacturing-owned `products` table with `id`, `parts_name`, and
  `parts_number`. Later migrations add Manufacturing-specific product fields.
- Migration `008_part_molds_and_material_yield.sql` creates a separate
  `part_molds` table keyed to `product_id`, with fields including cavity count,
  mold dimensions, clamp/shot requirements, runner type, cycle time, and
  preferred machine information.
- `apps/Manufacturing/modules/Machines/migrations/001_machines.sql` defines
  the base machine record; `002_machine_specs.sql` adds `clamping_force_ton`,
  `shot_capacity_g`, tie-bar/platen dimensions, and mold-height fields to the
  shared `machines` table. This is concrete molding-specific data in a
  Manufacturing-wide table, but whether every field is mandatory or merely
  nullable must be verified from all consumers before changing it.
- The Parts/Product label and existing product/part identities are owned by
  Manufacturing today. Existing architecture records explicitly reject simply
  relabeling the Products module as a Shared Items app.

### Shared Items status and a contract tension to resolve

- `shared/Item/Foundation` and `docs/shared-items-foundation/` contain a
  preliminary canonical identity contract and a Manufacturing product
  extension note. The design intends a thin shared identity and leaves
  Manufacturing product-specific fields in Manufacturing.
- The contract says a shared identity database table was not created and the
  identity service is not a runtime consumer. Current architecture pressure-test
  findings likewise report no `Shared\Item` runtime imports and no canonical
  shared identity exercised by production code.
- Existing `products.item_ref` and BOM references have historical/contract
  descriptions that need reconciliation: some documents describe a proposed
  or adopted reference seam, while the later pressure-test records that runtime
  BOM resolution remains Manufacturing-local. The exact present schema,
  migration semantics, and source-of-truth meaning must be inventoried before
  any new item-key decision.
- Accordingly, “an Item table becomes the Parts table” is not an established
  current design. It is one possible future relationship, not a safe migration
  assumption.

## 4. Technical discussion: how the database can adapt

The least-coupled design direction to evaluate is **stable generic records plus
owner-specific extension records**, rather than changing the identity/table
meaning based on a company profile.

### Candidate pattern A — Shared identity with domain-owned extension

If and when an Items Shared App is approved and has a real consumer contract:

```text
shared_items
  item_id, shared code/name/status (only fields approved as truly universal)

manufacturing_products
  manufacturing_product_id, item_id reference, part_number/name overrides,
  manufacturing lifecycle and planning attributes

manufacturing_molds
  mold_id, manufacturing_product_id, mold-specific data
```

The shared identity is not renamed into “Parts.” A manufacturing product/part
is a Manufacturing concept linked to an item identity. Cross-App writes must
follow the canonical Shared App service/contract, not direct table access.

**Important:** this is a design option, not authorization to create tables or
move current data. It depends on Shared Items maturity, identity uniqueness,
status ownership, migration mapping, and consumer authorization decisions.

### Candidate pattern B — Preserve current local identity and isolate new
specialization data

Before a Shared Items contract is operational, keep `products` and existing
Manufacturing references intact. New specialization-only data can be modeled
as optional, Manufacturing-owned tables keyed to the existing product or
production record, with module lifecycle and compatibility behavior explicitly
specified. This is the lower-coupling path for a future molding isolation
phase, but requires separate migration approval and complete consumer inventory.

### Production record and specialization detail

For generic execution, evaluate whether the base production/operation record
can own generic facts such as work order/operation, machine reference, produced
quantity, scrap quantity, operator, and time. Molding-specific execution can
then reference that same record:

```text
manufacturing_production_record
  id, product_ref, operation_ref, machine_ref, good_qty, scrap_qty, actor/time

manufacturing_molding_run_detail
  production_record_id, mold_ref, cavity_count_snapshot, shot_count,
  resin_batch_ref, process-setting snapshot
```

This illustrates one-ledger ownership; it is not a declaration that these
tables or fields exist or that this proposed field list is approved.

### Configuration and schema principle

Company/product configuration should select supported modules and workflows,
not silently reinterpret a base table or make unrelated optional columns
mandatory. Avoid a universal “everything” table, polymorphic unvalidated IDs,
and profile-driven DDL. Prefer additive, owner-local extension tables or
versioned typed records where actual cardinality and query needs support them.
The chosen form must be based on current schema, query, transaction, lifecycle,
and migration evidence—not on a diagram alone.

## 5. Discussion topics requiring answers

### A. Vocabulary and product composition

1. What exactly is “Level 1”: a business category, a configuration profile, a
   module bundle, an industry template, or a product edition?
2. What exactly is “Level 2”: a Manufacturing-owned specialization module, a
   reusable process capability, or a package/configuration that enables several
   modules?
3. Should these concepts use names distinct from the existing App Extension
   contract, such as **business profile** and **industry specialization**?
4. Who owns profile selection and lifecycle, and can multiple specializations
   coexist in one installation/company?
5. Does optional mean installable/activatable module, profile-selected
   capability, or both? Existing lifecycle behavior must be proven before
   choosing.

### B. Shared Apps and canonical business identity

1. Which concrete second consumer justifies an Items Shared App and what
   cross-domain behavior requires canonical identity?
2. Is `item_id` global to an installation, organization-scoped, or another
   boundary? This must not be inferred from the current single-tenant setup or
   `org_companies.id`.
3. Which fields are truly universal, and which belong to Manufacturing,
   Procurement, Inventory, or another consumer?
4. How do code uniqueness, aliases, units, item categories, deactivation,
   merge/split, and consumer display overrides work?
5. Which service owns create/update/deactivate authority, and what service API
   prevents direct cross-App table writes?

### C. Manufacturing generic core and specialization boundary

1. For each current module, which concepts are general manufacturing, IPM-only,
   shared-domain candidates, technical integrations, or compatibility bridges?
2. Are molding columns in `machines` nullable compatibility fields, actively
   consumed required fields, or a migration-ready extension boundary?
3. Which product fields and flows are generic across soap, molding, machining,
   food, and assembly businesses?
4. What is the canonical generic execution entity and how does it relate to
   existing Daily Orders, Production Plans, Production Entries, Assembly, QC,
   Dispatch, and Ledger records?
5. Which specialization-specific facts are snapshots on a run versus live
   references to mold, material batch, or process specification?

### D. Database evolution and compatibility

1. Is the current `products` table retained as the Manufacturing Product
   extension, linked to a future Shared Item, or merely generalized in place?
2. What are exact identity and backfill rules for existing `products.id`,
   `parts_number`, `item_ref`, BOM refs, and foreign/logical refs?
3. How are missing, duplicate, conflicting, inactive, or unresolvable item
   mappings handled without silent merges or data loss?
4. What compatibility window is required for existing routes, reports, imports,
   exports, labels, and external references?
5. Are changes additive and reversible? What are rollback, dual-read/write,
   validation, and uninstall rules under current migration ownership?
6. How does a profile enablement affect module installation, migrations,
   permissions, navigation, APIs, and data retention?

### E. Ownership, security, and transactions

1. Which owner authorizes each generic operation and each specialization action?
2. How are organization and record scopes supplied and enforced, particularly
   for Shared Apps and cross-App references?
3. Which operations must be atomic within one database transaction, and how are
   cross-App partial failures reconciled if ownership spans services?
4. What immutable audit evidence is required for production, quality, mold
   setup, and item-identity changes?
5. Which existing tables and migrations have runtime schema initialization or
   compatibility assumptions that must be removed or preserved?

## 6. Discussion-direction decisions vs. pending decisions

### Direction supplied by the user (not yet approved as repository contract)

- Keep one general-purpose Manufacturing Domain App.
- Treat injection molding and other industry/process variants as optional
  specializations rather than duplicate Manufacturing apps/ledgers.
- Use independent Shared Apps for genuinely canonical cross-domain business
  functions when real consumers and contracts justify them.
- Make molding data optional and logically separate from universal machine,
  item, and production concepts.
- Discuss database adaptability before code or schema changes.

### Provisional technical principles for Planner/owner discussion

- Do not make an Item identity table “become” a Parts table by renaming or
  transferring ownership. Prefer explicit identity references plus
  Manufacturing-owned product/part semantics if Shared Items is approved.
- Do not put molding-only facts into mandatory generic records. Preserve one
  generic production ledger and attach typed optional specialization detail to
  the same production record when validated use cases justify it.
- Do not create a new `extensions/` runtime directory or a new loader. The
  existing App Extension term already has a narrower cross-App meaning.
- Do not infer that current module activation/configuration can provide a
  company-profile runtime; prove lifecycle and migration semantics first.
- Preserve existing IDs, routes, and behavior through separately approved,
  additive compatibility plans.

These are recommendations for discussion, not accepted architecture decisions.

### Explicitly pending owner/Planner decisions

- Adopt or reject “business profile” and “industry specialization” as formal
  concepts, and choose canonical terminology.
- Define whether specialization is represented by ordinary Manufacturing-owned
  modules, profile metadata, package composition, or a combination.
- Decide whether Items becomes a Shared App and establish its owner, scope,
  lifecycle, schema, APIs, and second-consumer evidence.
- Resolve the current `item_ref`/BOM documentation and runtime-source-of-truth
  tension before using it as the migration anchor.
- Approve a module-by-module and field-by-field Manufacturing generic/IPM
  classification before any relocation or schema change.
- Approve a staged compatibility-safe database migration plan independently
  from this discussion record.

## 7. Suggested next conversation sequence

1. Planner accepts or revises the terminology and target decomposition.
2. Manufacturing owner validates a module/field matrix: generic, IPM-specific,
   other specialization, shared-domain candidate, integration, or compatibility
   artifact.
3. Shared Items owner and actual candidate consumers decide if canonical item
   identity has a real cross-domain use case and define its authority.
4. Platform/ACL and organization owners define identity, membership, scope, and
   service-boundary constraints without assuming company IDs are universal
   authorization.
5. Manufacturing owner selects one narrowly bounded contract topic, such as
   machine capability modeling or generic production-record plus molding-run
   detail.
6. Only after contract acceptance should an implementation assignment define
   exact files, migrations, data preservation, tests, rollback, and deployment
   boundaries.

## 8. Non-authorization statement

This document authorizes no code change, schema/table/column change, migration,
data backfill, app/module creation, loader behavior, profile runtime, service
API, cross-App query, activation, database access, or deployment. Existing
Manufacturing, Shared Items, Parties, Procurement, and Auto 1/2 boundaries remain
unchanged until their responsible owners and Planner issue explicit decisions.

## 9. Repository references reviewed

- `docs/architecture/business-app-module-ownership-contract.md`
- `docs/architecture/MODULE-CONTRACT.md`
- `docs/architecture/shared-app-extension-readiness.md`
- `docs/architecture/current-ownership-inventory.md`
- `audit/decomposition-2026-09-19/manufacturing-ipm-bundle-decomposition-audit.md`
- `docs/architecture/odarehub-future-architecture-pressure-test-results.md`
- `docs/shared-items-foundation/canonical-item-contract.md`
- `docs/shared-items-foundation/manufacturing-product-extension.md`
- `apps/Manufacturing/manifest.json`
- `apps/Manufacturing/modules/Products/migrations/001_products.sql`
- `apps/Manufacturing/modules/Products/migrations/008_part_molds_and_material_yield.sql`
- `apps/Manufacturing/modules/Machines/migrations/001_machines.sql`
- `apps/Manufacturing/modules/Machines/migrations/002_machine_specs.sql`
