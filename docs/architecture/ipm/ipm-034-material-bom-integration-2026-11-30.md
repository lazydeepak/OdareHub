# IPM-034 Material and BOM Integration — Decision and Delivery Contract

**Date:** 2026-11-30  
**Status:** ACCEPTED FOR BOUNDED IMPLEMENTATION; operational material movement and runtime mold activation remain disabled.  
**Baseline:** `32a12820136261c66fcd2d64c25683e7570f5c9e` (`HEAD == origin/ipm`).

## 1. Architecture law and owner

The revision lifecycle had no persisted, revision-owned reference to the
authoritative Product material mapping. Its existing IPM-033 mass estimate could
not identify a material, unit, mapping allowance, or BOM relationship and must
not be presented as a complete material requirement.

This violates the no-duplicate-source-of-truth and explicit-authority laws:
InjectionMolding must not create a material master, BOM, inventory ledger, or
implicit organization assignment. The correction is architecture work, not
sample-app polish, because it establishes a fail-closed cross-module reference
and calculation boundary.

Ownership remains:

- Products: canonical mold, Product, and Product organization ownership.
- InjectionMolding: mold revision lifecycle, revision-owned engineering values,
  and deterministic theoretical material calculations.
- MaterialManagement: `materials`, `part_material_map`, and all inventory or
  movement records.
- BOM: `manufacturing_bom` and `manufacturing_bom_line`.
- Platform: authenticated organization membership context.

## 2. Authoritative identity and organization scope

`materials` and `part_material_map` have no organization column. A material
master therefore has **unverified global ownership** in this slice. No
organization is inferred from material number, creator, BOM, item reference, or
request input.

A revision may reference one existing `part_material_map.id`. The mapping is
admitted only when all of the following are proven in the same read:

1. `part_material_map.product_id` equals the canonical mold's `product_id`.
2. The Product and mold both belong to the validated organization context.
3. The mapping and material are active.
4. The mapping effective window includes the revision `effective_from` date, or
   the current date when that revision field is absent.

The reference is live, not a snapshot. No foreign key is added because the
referenced table is runtime-DDL-created and has no migration-owned organization
contract. Write, release, and read paths validate the relationship instead.
A later master-data change can change a historical revision's live context;
the UI must label revision engineering values as historical and the material
mapping/BOM as current master data.

## 3. Additive revision contract

Forward migration `004_revision_material_configuration.sql` adds only:

- `material_mapping_id INT NULL` — live `part_material_map.id` reference.
- `material_loss_mode ENUM('combined','decomposed') NULL` — required when a
  mapping is linked; never defaulted for legacy rows.
- `material_rejection_pct DECIMAL(8,4) NULL` — valid only in decomposed mode.
- `material_regrind_ratio_pct DECIMAL(8,4) NULL` — optional source split of
  gross material; never an added quantity.

Constraints require positive mapping IDs, allowed loss modes, percentages in
`0..100`, and rejection only in decomposed mode. Migrations `001`–`003` remain
byte-stable. Released revisions remain immutable through the existing
draft-only mutation and release validation seams.

## 4. Deterministic material requirement

Inputs are strict decimal strings. No utilization, downtime, OEE, guaranteed
yield, scheduling, allocation, safety limit, or operational authorization is
inferred.

Common quantities:

- `T` = requested target good parts.
- `C` = effective production cavities.
- `N = ceil(T / C)` required whole cycles.
- `P = N × C` planned good-part positions; cycle overrun is explicit.
- `q` = authoritative `part_material_map.qty_per_part` in its declared UOM.
- `B = P × q` net material in that UOM.

### Combined mode

`L` is the revision's explicit `expected_process_loss_pct`, interpreted as the
single all-inclusive allowance over net material. It includes runner/sprue,
mapping scrap, rejection, process loss, and regrind generation.

`G = B × (1 + L / 100)`

The calculator does **not** separately add runner/sprue, mapping `scrap_pct`,
or rejection. `material_rejection_pct` must be absent. A nonzero mapping scrap
allowance is surfaced as an explicit excluded-master-data discrepancy, not
silently compounded.

### Decomposed mode

Each component is distinct and additive; allowances are not compounded:

- `S` = live mapping `scrap_pct`.
- `L` = revision `expected_process_loss_pct`, excluding runner/sprue, mapping
  scrap, and rejection.
- `R` = revision `material_rejection_pct`, excluding the other components.
- `W` = revision runner/sprue grams per cycle.
- `A = B × S / 100`
- `J = B × R / 100`
- `Q = N × W` converted exactly to the mapping UOM (`g` or `kg` only).
- `G = B + A + J + Q + (B + Q) × L / 100`

The process-loss base matches the existing shot-basis convention by applying
loss to net part material plus runner/sprue. Unsupported or missing UOM
conversion fails closed; no density or conversion factor is invented.

### Regrind and rounding

If `material_regrind_ratio_pct` is explicit, `D = G × ratio / 100` is the
regrind source split and `V = G - D` is the remaining virgin/source requirement.
Regrind is never added to `G`. If the ratio is absent, the split remains
unavailable rather than assuming zero.

Final quantities are rounded half-up to four decimal places. Missing inputs
produce an incomplete result and reason codes, never fabricated quantities.

## 5. BOM authority and discrepancy handling

The BOM is read-only reference context. Its lines never enter the material
calculation and are never mutated, aggregated into a material requirement, or
treated as material identity. BOM component references have no `material_id`.

The workspace exposes:

- latest released BOM identity and bounded lines for the organization-owned
  Product item reference;
- `not_comparable` when material identity cannot be proven;
- single-line quantity/unit differences as review evidence only, never as an
  automatic correction;
- multi-line BOM versus single revision mapping as an explicit review state;
- mapping-versus-part-weight differences where exact `g`/`kg` conversion is
  possible.

BOM remains authoritative for its recipe. Revision engineering remains
authoritative for its own values. Discrepancies require owner review; neither
source overwrites the other.

## 6. Inventory and operational boundary

No inventory quantity is read or displayed. `material_ledger`, reservations,
orders, stock issue, adjustment, procurement, and all other movements remain
untouched. The workspace reports inventory as unavailable because material
master organization ownership is unverified.

No automatic reservation, procurement, stock issue, adjustment, ledger
transaction, or execution linkage is added. The committed mold mutation gate
remains literal `false`.

## 7. Validation required

- Database-free IPM-034 probe for migration shape, strict input validation,
  combined/decomposed calculations, cycle overrun, regrind split, missing
  inputs, discrepancy handling, and absence of operational writes.
- Governed disposable migration fresh/replay and material/BOM organization
  isolation qualification through the existing `OH_IPM` runner.
- IPM-029/IPM-030 controller regressions and IPM-031–033 focused probes.
- PHP lint, architecture gates, deletion-family gates, read-only deployment
  readiness, locale parity, and diff hygiene.
- Mandatory second-pass review and defect correction before commit.

## 8. Delivery evidence and closeout

Baseline: branch `ipm`, `HEAD == origin/ipm ==
32a12820136261c66fcd2d64c25683e7570f5c9e`. No IPM-034 implementation,
migration, probe, document, commit, or push existed at baseline.

### Freshly re-executed in final closeout

- IPM-034 database-free material/BOM probe: **44/44**.
- IPM-020 qualification-tool contract probe: **37/37**.
- Governed disposable consolidated qualification (`OH_TEST_ONLY=ipm-consolidated`):
  **55/55**, including fresh/replay application of migration `004`, organization
  isolation, material/BOM reads, inventory suppression, inactive mapping
  handling, and constraint enforcement; runner cleanup completed and the
  installed MySQL service was preserved.
- IPM-029 authenticated controller acceptance
  (`OH_TEST_ONLY=ipm029-controller-acceptance`): **50/50**, including persisted
  material configuration, cross-Product rejection, combined-mode rejection of a
  separate rejection component, and draft-edit preservation; cleanup completed
  and the installed service was preserved.
- Focused database-free neighbor probes: IPM-018 **22/22**, IPM-019 **20/20**,
  IPM-029 draft mutation contract **18/18**, IPM-030 lifecycle contract **14/14**,
  IPM-031 workspace **20/20**, IPM-032 compatibility **15/15**, and IPM-033
  process configuration **17/17**.
- Authoritative neighboring read probes: Material read safety **18/18**, Material
  host extraction **17/17**, and Product Item mapping contract **19/19**.
- Locale key parity: **211/211/211** in EN/JA/NE, with no duplicate keys. The
  stale duplicate `module.injection_molding.gross_material` definition was removed
  earlier; the key remains consumed once by `Views/index.php`.
- PHP lint: all changed PHP files passed. Changed-file `git diff --check`: PASS.
- Core diff/untracked entries: **0/0**. Runtime mold ownership/generation gate
  remains the literal `false`.
- Architecture gates: **PASS**. Deletion-family gates: **28/28**. Deployment
  readiness: **PASS** in read-only verify mode.
- Repository root and staged application root remained separated. No command in
  this closeout pointed `${prefix}_REPO` at the staged root, and no guard or
  authorizer boundary was weakened.

During final neighbor revalidation, the IPM-029 static draft mutation probe
still asserted the pre-IPM-034 25-column INSERT shape. Its assertion was updated
to the 29-column INSERT and the persisted material fields; behavior and
production code were unchanged. The rerun passed **18/18**.

### Independent review

An independent second-pass review found no blocking implementation defect and
required no production code change. It recommended provenance wording updates
only. The staged-child namespace defect found in that review cycle had already
been corrected by adding the explicit
`Plugins\MaterialManagement\Services\MaterialMappingReadService` import in
`MoldRevisionMutationService`; the fresh IPM-029 controller acceptance above
confirms the corrected path.

### Known blockers preserved, not repaired here

- Browser acceptance remains environment-bound and is not claimed.
- `OH_TEST_ONLY=sbaio-sales-status` reaches `configuration-guard=PASS`,
  `authorizer=PASS checks=24`, then fails before probe dispatch with
  `governed database probe repository identity mismatch` at the staged
  `DisposableDbTestEntryPointGuard.php:39` (`SUITE FAIL`, `rc=255`,
  `socket_removed=1`, `installed_service_preserved=1`).
- `OH_TEST_ONLY=manufacturing-bom` fails with the same repository-identity
  mismatch before BOM probe dispatch. The IPM-034 BOM read path is qualified only
  inside the consolidated disposable proof.
- The full regression reports `suites=9 failed=2`. Its procurement-concurrency
  dispatch fails before acceptance with
  `Table '...procurement_requests' doesn't exist` at the staged probe's fixture
  insert (`rc=255`); the focused selector `procurement-concurrency` is not a
  supported `OH_TEST_ONLY` value, so that failure was captured in the default
  full run. Manufacturing transaction and concurrency suites passed.
- Cross-organization material-master ownership remains unresolved pending an
  approved migration-owned organization contract. No material master, BOM,
  inventory ledger, procurement, reservation, issue, adjustment, or operational
  transaction was added.

### Runtime and delivery status

Migration `004_revision_material_configuration.sql` is additive and forward-only.
It was applied only inside the governed disposable qualification; no installed,
development, production, or incident database was contacted. Runtime mold
mutation/ownership and generation activation remain disabled. No deployment,
module activation, Core change, historical migration edit, extra branch/worktree,
merge to `main`, or production release operation occurred.

Next scope: IPM-035 is not yet assigned. The candidate dependency is an owner
decision for migration-owned material-master organization ownership and an
explicit inventory-read authority contract; operational material movement stays
out of scope until that authority exists.

### Delivery record

Final verification completed on branch `ipm` at baseline
`32a12820136261c66fcd2d64c25683e7570f5c9e`. The verified change set contains
only IPM-034 implementation, migration, probes, and state records. No runtime,
database, deployment, activation, merge, or unrelated artifact operation was
performed after final verification.
