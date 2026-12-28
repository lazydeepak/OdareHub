# App Ownership Map — Manufacturing / SBAIO / Hospitality (+ Procurement)

Date: 2026-12-28 · Status: review record (evidence from code, manifests, migrations)
Companion records: `ODAREHUB-OS-ARCHITECTURE-CHARTER-V1.md`,
`business-app-module-ownership-contract.md`, `current-ownership-inventory.md`
(2026-12-19 baseline), `OH-MFG-TRACEABILITY-PERSONNEL-CONTRACT-PROPOSAL-01.md`.

Owner clarification applied: **Manufacturing, SBAIO, and Hospitality are
independent Apps.** Shared-looking names do not imply shared modules.
Platform = governance (identity, orgs, ACL, audit, QR utilities); Shell =
composition only.

## Capability ownership

| Capability | Owner (App / module) | Master → child tables | Consumers | Boundary verdict |
|---|---|---|---|---|
| Accounting (money records) | SBAIO `Expenses`, `Payroll` (`sbaio_payroll_runs/records/rates/profiles`), `Sales` (`sbaio_sales`) | SBAIO-only tables | SBAIO surfaces | Correct. Manufacturing has **no** GL/journal (grep: none); its `Ledger` module is product-stock ledger, not accounting. No shared accounting module needed. |
| HR (staff, attendance, leave, schedules, timecards, payroll) | **HR App** (`apps/Hr`): identity/attendance/leave/schedule services, core-table migration, and module screens (`modules/Staff|Attendance|Leave|Schedules` at `/apps/hr/...`, Pass 229). SBAIO keeps payroll, timecards and its other modules; SBAIO screens link to HR canonical routes + GET compat redirects from legacy `/apps/sbaio/...` bookmarks | `sbaio_*` tables (physical names retained; HR migration creates them `IF NOT EXISTS`) | Manufacturing + Shell Work Entry via `Apps\Hr\Services\*`; SBAIO via inheritance shims + canonical links | **Independent HR ownership complete for services + screens (Pass 226/229):** IDs/history preserved; Manufacturing runs with SBAIO absent (disposable-verified). SBAIO adoption complete (Pass 234). Organization isolation (Pass 239): nullable organization_id engagement dimension on staff/attendance/leave (additive migration, NULL = legacy unscoped, no backfill, no user inference); HR screens scope lists to viewer memberships when the column exists (platform admins unscoped); schedules already org-scoped (Pass 209); holiday calendar remains site-global by decision. Write paths completed (Pass 240): submission services + HR screens validate staff organization and stamp writes when the column exists (expected-org callers fail closed on foreign/legacy-NULL staff); DataExchange attendance import stamps from the resolved staff row; timecard generation reads stay contract-based with an optional org filter (SBAIO site-wide default). Write-path actor authorization completed (Pass 241): ordinary actors fail closed pre-migration and on foreign/legacy staff; admin-only legacy access preserved. Migration 002 applied on identified local target odarehub_demo (backups recorded; other targets remain separately authorized). Access (Pass 230): level+module gates — legacy SBAIO assignment is view-only during transition; manage/export require HR assignment or explicit `hr.*` permissions. Staged remainder: `sbaio_*`->`hr_*` rename (separate persistent decision); staff org-dimension/user-link gaps (F4/F5); Core-seeded `hr.*` role-matrix grants if desired (Core-owned). |
| Parts & Products | **Catalog App** (`apps/Catalog`, manifest `catalog`): `products` master + read contract (Pass 231). Manufacturing keeps subordinate extensions (molds/revisions, machine/material maps, BOM/routing, execution, Part 360) | `products` (Catalog migration `001_products_master.sql`, consolidated current schema) -> Manufacturing subordinate tables | Manufacturing via shim `Plugins\Products\Services\ProductReadService`; Procurement reports via `labelsByIds`; Platform QRCode via admin-utility reads (`findAnyById`, `adminLabelsByIds`, `countActiveProducts`, `activeProductOptions`) | **Independent Catalog ownership established (Pass 231):** master + contract transfer complete; IDs/org scope preserved; foreign-org labels denied; Catalog operates without Manufacturing (disposable-verified). Product management screens + writes migrated (Pass 232): Catalog `/apps/catalog/products*` canonical, Manufacturing GETs compat-redirect, POST compat handlers write via Catalog `ProductWriteService`. Remaining: QRCode scan admission (machine/mold fit) and ledger stock posting stay Manufacturing-owned by design; Manufacturing internal subordinate JOINs over the master remain (owner-internal composition). |
| Inventory — materials | Manufacturing `MaterialManagement` | `materials` → `material_ledger`, `material_reservations`, `part_material_map` | Manufacturing services | Correct. Distinct master (materials) from product stock — not duplication. |
| Inventory — product stock | Manufacturing `Ledger` | `stock_ledger_entries` (source_module/source_id/movement identity) | Manufacturing writers via `LedgerMutationService`; QRCode (Platform) now delegates (F1) | Correct after Pass 200. |
| Inventory — finished/movements | Manufacturing `ProductionEntries`, `QCEntries`, `DispatchEntries` | `production_entries`, `qc_entries`, `dispatch_entries` (each optionally plan/entry-linked) | Manufacturing surfaces | Correct, module-owned lifecycles. |
| Procurement | **Procurement App** (`suppliers`, `requests`, `purchase_orders(_lines)`, `receipts`) | `procurement_*` tables, own migrations | Procurement surfaces; Manufacturing reads bounded demand previews | App correctly independent. Boundary debt at the Manufacturing-demand seam — see F2. Manufacturing `Supply` module is *supply-mode semantics* (in-house/third-party/hybrid + IPM-QC flags), not procurement — name similarity only, no shared module. |
| Machines & assets | Manufacturing `Machines` (+ `PartMachineMap` eligibility) | `machines` → `machine_interventions` | Manufacturing only | Correct. No other App references machines (grep: 0). |
| Planning & execution | Manufacturing app services + modules (`DailyOrders`, `ProductionPlans`, `ProductionQueue`, `Coverage`, `Bom`, `PreOrders`, `AssemblyPlans/Entries`, `QCPlans/Entries`, `DispatchEntries`, `Workflow`) | `daily_orders`, `production_plans`, `mfg_part_demands` (shared demand table, Manufacturing-app-owned per AssemblyPlans contract), `mfg_procurement_demands`, `mfg_assembly_entries`, `qc_plans`, `mfg_work_execution_links` | Manufacturing surfaces; Procurement reads `mfg_procurement_demands` (F2) | Correct single-app ownership of the shared demand table. |
| Hospitality operations | Hospitality App (`Rooms`, `Guests`, `Reservations`, `FrontDesk`, `Housekeeping`) | `hosp_rooms/guests/reservations/housekeeping_status/folios/folio_charges` | Hospitality surfaces; Shell routes delegate to `Apps\Hospitality\Controllers\OperatorActions` | Correct and independent: zero references to Manufacturing/SBAIO tables or services (grep: 0). |
| Platform-shared | Platform app (identity/orgs/ACL/audit `audit_activity_log`) | `users`, `org_companies`, `org_user_memberships`, audit log | All Apps via contracts | Correct. `AuditLogService` is Core-owned and locked; consumers must anchor to real entities. |

## Target ownership for reusable capabilities (Pass 203 review)

Judged by actual consumers, business meaning, lifecycle, and table
ownership — not name similarity. No capability below currently warrants
extraction into a shared module.

- **Accounting — remains SBAIO App-owned.** Sole consumer is SBAIO
  (Expenses/Payroll/Sales money records). Manufacturing's ledgers are
  quantity ledgers (materials, product stock), not accounting. A shared
  GL would need a second consumer and an Owner decision (D3 below).
- **Human Resources — remains SBAIO bundle-owned.** Staff, attendance,
  leave, schedules, timecards, payroll are SBAIO modules with SBAIO
  lifecycles. Manufacturing consumes only descriptive scheduled-staff
  counts via `StaffingAvailabilityReadService` (never certifies
  sufficiency/authorization). No Manufacturing HR tables exist.
- **Parts/Products — remains Manufacturing App-owned master.**
  `products` is consumed only inside Manufacturing (grep: no other App
  reads it; Procurement stores `product_id` values only). Manufacturing
  features extend the master through subordinate tables it owns:
  `part_molds` + `ipm_mold_revisions` (InjectionMolding), `part_material_map`
  (MaterialManagement), `part_machine_map`, BOM structures. Extraction
  to a shared Products App would orphan those subordinates — rejected
  unless a second App actually consumes product masters (D4).
- **Inventory — remains Manufacturing App-owned, two distinct masters.**
  Materials (`materials` → `material_ledger`, `material_reservations`)
  and product stock (`stock_ledger_entries`) have different lifecycles
  and writers; neither is duplicated. Procurement receipts record
  procurement-side receipt state only and deliberately do **not**
  auto-post Manufacturing material stock (independence); whether a
  receipt should ever credit `material_ledger` through a Manufacturing
  contract is an integration decision (D5), not assumed here.
- **Machines/assets — remains Manufacturing App-owned** (`machines` →
  `machine_interventions`); no other consumer exists.

Independence pressure points that would complicate independent operation:
Manufacturing's declared dependency on Platform QRCode (`>=1.0.0` in its
manifest) for labels; Procurement's optional-source dependence on the
Manufacturing demand read contract (guarded, F8); Manufacturing's
descriptive SBAIO roster reads (guarded try/catch, absence tolerated);
Shell Work Entry SBAIO audit-dump types (presentation-level ownership
filtering only, no SBAIO writes — see F4).

## Cross-App dependency evidence

- **Manufacturing → SBAIO:** read-only via
  `SBAIO\Services\StaffingAvailabilityReadService` (roster/leave counts,
  explicitly descriptive-never-certifying) from `ProductionOperationService`
  (3 sites) and `ProductionPlanReadinessProjectionService`. **Zero** direct
  `sbaio_*` table access in Manufacturing (grep: 0). Boundary: acceptable.
- **SBAIO → Manufacturing/Hospitality:** none (grep: 0).
- **Hospitality → Manufacturing/SBAIO:** none (grep: 0). Shell operator
  routes delegate to Hospitality-owned `OperatorActions`.
- **Procurement → Manufacturing:** guarded direct reads of
  `mfg_procurement_demands` in `ProcurementOverviewService` (optional-source
  shape checks; join to own `procurement_requests` by `source_ref`). Read-only.
- **Manufacturing → Procurement:** bounded demand previews labelled
  unavailable when Procurement evidence is absent. Read-only.
- **Platform QRCode → Manufacturing:** product scan admission + coverage
  services (established), and — until Pass 200 — direct
  `stock_ledger_entries` writes (F1, fixed).

## Findings (prioritized)

- **F1 (fixed, Pass 200) — Platform wrote Manufacturing's stock ledger
  directly.** `QRCodeController::postLedgerEntry` computed balance via
  unlocked `SUM(qty_delta)` and inserted rows itself, bypassing
  `LedgerMutationService` serialization/idempotency. Now delegates as a
  transaction participant. Evidence: structural probe
  `probe_qr_ledger_delegation.php`; ledger service probe 19/19 unchanged.
- **F2 (implemented Pass 201, `01ea59a1`) — Procurement reads Manufacturing tables
  directly.** `mfg_procurement_demands` is Manufacturing-owned;
  Procurement's optional-source reads are guarded and read-only, so this
  is boundary debt, not a data-integrity defect. Staged correction:
  (1) add a Manufacturing read method returning bounded demand rows
  (owner: Manufacturing `UpstreamSupplyGenerationService` area);
  (2) Procurement consumes it behind the same optional-source guard and
  joins its own `procurement_requests` without cross-schema SQL;
  (3) remove direct cross-app reads. Rollback: restore guarded reads.
  Implemented in Pass 201: Manufacturing read contract in
  `UpstreamSupplyGenerationService` (`procurementDemandsAvailable`,
  `latestProcurementDemands`, `procurementDemandsByIds`,
  `procurementDemandById`); Procurement consumes it at readiness,
  latest-listing (PHP merge of own linkage), classification counts
  (own-table grouped aggregate + contract map), and intake. No direct
  `mfg_procurement_demands` SQL remains in Procurement; disposable
  probe `procurement-read-contract` 13/13. Decision recorded in
  `engineering/Procurement/decisions.md`.
- **F3 (implemented Pass 212, staged verification) — Manufacturing manifest
  classification drift.** `manifest.json` lists 8 capability `modules`
  and 6 `native_modules` while 20 module directories exist under
  `legacy_bridge_plugins`. Runtime discovery works; the manifest
  understates ownership. Disposition: **manifest intentionally unchanged
  for now** — `native_modules` is not inert documentation:
  `AppManifestService::normalizeModuleContracts` turns it into generated
  `module_contracts` runtime entries (merged with the existing runtime
  contract's 7 entries), so realigning it is a runtime-contract change
  requiring generation/qualification scope beyond a registry tidy.
  Implemented in Pass 212 exactly as staged: pre-alignment snapshot of
  generated contracts (7 entries) taken via the generator itself;
  `native_modules` aligned to all 20 module-directory keys (snake_case,
  `qc_` normalized); regenerated contracts diffed — 0 existing entries
  changed (list ordering only), 14 additive default entries, 21 total.
  Probe `probe_manifest_alignment.php` pins set equality and additive
  preservation. Rollback: restore the prior manifest (single file).
- **F7 (observation, P3) — QRCode read-only direct reads.** Platform
  QRCode still reads `products` (label/stock forms) and counts
  `stock_ledger_entries` directly, guarded by table-existence checks.
  Writes were the integrity risk and are fixed (F1/Pass 200); reads are
  bounded and read-only. Optional staged correction: Manufacturing
  Products read service for the active-product list, same pattern as F2.
- **F4 (proposal pending, P1 when authorized) — SBAIO submissions from
  Manufactu
...[truncated 615 chars]

- **F8 (fixed Pass 203) — Procurement cross-App calls lacked absence
  guards.** Two of the four Pass 201 contract call sites in
  `ProcurementOverviewService` (`latestManufacturingDemands`, intake
  availability) invoked the Manufacturing class unguarded, so a
  Procurement-only installation without Manufacturing would fatal
  instead of degrading to the established empty/'not available' states
  (the other two sites were already try/catch-guarded, as are
  Manufacturing's SBAIO roster calls). `class_exists` guards added with
  identical unavailable behavior.

## Target ownership recommendation (Pass 204)

Current state (above) vs target state if the Owner pursues shared
Accounting / HR / Product Catalog capabilities. Consumer count today
does **not** by itself decide the target; triggers below do.

| Capability | Current owner | Proposed target | Existing consumers | Master → child tables | Migration implication |
|---|---|---|---|---|---|
| Accounting | SBAIO (`Expenses`, `Payroll`, `Sales`) | Shared Accounting **only when a second consumer materializes** (candidate: Manufacturing stock valuation — today Manufacturing tracks quantities only, no values) | SBAIO surfaces only | `sbaio_expenses`, `sbaio_payroll_runs/records/rates/profiles`, `sbaio_sales` | No move now. When triggered: GL/journal behind an Accounting service contract; SBAIO keeps UI/reporting adapters; Manufacturing posts valuation events through the contract, never tables. |
| HR | SBAIO bundle (`Staff`, `Attendance`, `Leave`, `Schedules`, `Timecards`, `Payroll`) | SBAIO-owned shared HR service contract consumed by independent Apps (structure stays in SBAIO; contract becomes the boundary) | Manufacturing (descriptive roster/leave counts via `StaffingAvailabilityReadService`) | `sbaio_staff` → `sbaio_attendance_daily`, `sbaio_leave_requests`, `sbaio_schedule_assignments/templates`, payroll tables | Formalize submissions (D1/T2): per-module submission services + explicit staff selection. No table moves; Manufacturing never writes HR tables. |
| Product Catalog | Manufacturing `Products` | Shared catalog master **only when a second real consumer appears**; until then Manufacturing-owned | Manufacturing only (Procurement holds `product_id` values only; Hospitality none) | `products` → subordinate extensions below | Trigger-based: (1) catalog read contract first (F2 pattern, incl. QRCode list reads F7); (2) master transfer later with id-stable migration — `product_id` values preserved so subordinate tables need no rewrite. Products read seam stays org-scoped by design. |
| Inventory | Manufacturing (`MaterialManagement` + `Ledger`) | Remains Manufacturing-owned: two masters, distinct meanings (raw materials vs finished-product stock). Procurement receipts stay independent evidence unless T4 integration is approved | Manufacturing services; QRCode via `LedgerMutationService` (W-owned writes fixed F1) | `materials` → `material_ledger`, `material_reservations`; `products` → `stock_ledger_entries` | No merge of the two ledgers. Optional T4: Procurement receipt posting credits `material_ledger` through a Manufacturing service contract — integration decision, not assumed. |
| Machines/assets | Manufacturing `Machines` | Remains Manufacturing-owned | Manufacturing only | `machines` → `machine_interventions` | None. |

**Manufacturing-owned extensions of the products master** (stay in
Manufacturing under any catalog target; reference `product_id`):
`part_molds` + `ipm_mold_revisions` (mold setup/changeover evidence),
`part_machine_map` (machine eligibility), BOM structures
(`PartExecutionRouteResolver`, `PreOrders`), `part_material_map` and
material consumption (`material_ledger`/`material_reservations` via
`MaterialManagementService`), and all execution tables
(`production_plans/entries`, `qc_plans/entries`, assembly, dispatch).
These are production semantics, not catalog data — extracting the
catalog master would leave them as Manufacturing subordinates keyed by
the preserved product ids.

**Recommended migration order:** (1) keep contracts explicit and
guarded (F2 done; HR read contract exists; SBAIO submissions = D1);
(2) catalog read contract for QRCode/Procurement list consumers (F7
staging); (3) only on trigger, master transfers with id-stable
migration and dual-read rollback. Independent Apps remain operable
without each other at every step (absence guards: F8).

**Owner choices (smallest set):** T1 approve deferring shared Accounting
until a second consumer exists (recommended) vs commissioning GL now;
T2 = D1 (SBAIO submission services + staff identity model);
T3 approve trigger-based catalog extraction (recommended) vs immediate
extraction; T4 decide Procurement-receipt → material-stock integration
or permanent independence; T5 = D6 delay anchor requirement. D2
(Proposals A/B) and D7 (F3 timing) are unchanged.

## Owner decisions needed to unblock remaining architecture work

Smallest decision set (each independently approvable):

- **D1 — SBAIO submission services + staff identity (F4).** Approve
  SBAIO-owned per-module submission services with explicit active-staff
  selection on Work Entry forms, `timecard_entry` removal or remap to
  attendance correction, and explicit leave creation status. Until then
  SBAIO Work Entry submissions remain audit-log records only.
- **D2 — Assembly/personnel impact contracts (F5, Proposals A/B).**
  Approve or reject: (A) nullable `production_plan_id` capture on
  assembly entries; (B) SBAIO nullable
  organization/machine/role on schedule assignments. Until then both
  impact lanes stay explicitly unknown.
- **D3 — Shared accounting.** Decide whether a future GL/accounting
  capability is wanted at all; today SBAIO-only money records are
  sufficient and no second consumer exists.
- **D4 — Shared products master.** Decide whether Products should ever
  leave Manufacturing; today Manufacturing is the sole consumer, so
  extraction is unwarranted.
- **D5 — Procurement receipt to material stock.** Decide whether a
  Procurement receipt should credit Manufacturing `material_ledger`
  through a Manufacturing contract (integration) or remain independent
  procurement-side evidence (current behavior).
- **D6 — Delay anchor requirement (F6).** Decide whether plan-less
  delays must capture a structured anchor (plan/order/machine select
  required) or remain accepted as unanchored audit records.
- **D7 — F3 manifest realignment timing.** Schedule the staged
  contract-generation qualification when convenient; cosmetic until
  then.

## Trigger evaluation (Pass 219, 2026-12-28)

Re-evaluated the two trigger-based decisions against current evidence
(no new survey — targeted checks only):

- **T1/D3 Accounting trigger: NOT met.** No Manufacturing valuation
  consumer exists (grep for valuation/unit-cost/standard-cost in
  Manufacturing finds only mold-fit "evaluation" false positives; stock
  ledgers remain quantity-only). SBAIO money records remain solely
  SBAIO-owned. Shared Accounting stays deferred until a real second
  consumer (e.g. stock valuation posting) is documented.
- **T3/D4 Product Catalog trigger: NOT met.** No second catalog consumer
  exists: Hospitality and SBAIO contain zero `products` reads (grep:
  0), Procurement holds `product_id` values only. Manufacturing remains
  catalog owner; extraction remains trigger-based with the recorded
  id-stable migration path.

Both decisions therefore remain in their approved trigger-based posture;
no extraction work is released by this evaluation.

## Dependency-order review (Passes 225-228)

Reviewed in the Owner's dependency order after HR (Pass 224); re-verified Pass 228 against runtime references:

- **HR:** independent HR App established (Pass 226), screens migrated (Pass 229) — see HR row above.
- **Product Catalog:** independent Catalog App established
  (Pass 231) per Owner direction — see catalog row above.
- **Accounting:** re-checked — SBAIO-only money records; no GL/journal
  anywhere; Manufacturing ledgers remain quantity-only. Trigger not met;
  no change.
- **Procurement:** contracts established both directions
  (Manufacturing demand read contract Pass 201; Procurement receipt
  posting/reversal Passes 211/216; Purchasing seam for Manufacturing
  previews pre-existing; report labels via catalog seam Pass 227).
  No further change identified.
- **Inventory:** two Manufacturing masters remain distinct by meaning
  (raw materials vs product stock); Procurement receipts credit product
  stock (Pass 213 verified); no direct stock-table reads exist in
  Procurement/SBAIO/Hospitality/Hr (Shell operator composers read
  within admitted Manufacturing scopes as frame composition). No
  merge warranted.
- **Hospitality:** zero cross-App references re-verified in Pass 224
  evidence; fully independent.

## Accounting boundary (Pass 233)

Inspected SBAIO's actual financial responsibilities against the
shared-capability principle:

- **Financial masters (all SBAIO-owned, no cross-App readers):**
  payroll (`sbaio_payroll_runs`, `sbaio_payroll_records`,
  `sbaio_salary_monthly_rates`, `sbaio_payroll_fixed_profiles`),
  expenses (`sbaio_expenses`), sales (`sbaio_sales`), and derived
  timecards (`sbaio_timecards_daily`, `sbaio_timecard_periods`).
  Grep-verified: zero reads of these tables in Manufacturing,
  Procurement, Hospitality, Hr or Catalog (one HR nav link to the
  SBAIO payroll screen only); the SBAIO payroll operator widget is
  fail-closed. There is no general ledger, journal, chart of
  accounts, or posting engine anywhere in the codebase.
- **Lifecycle rules (SBAIO-specific):** timecard generation from
  HR attendance/leave, period approval, payroll run creation from
  approved periods (run_status/approval_status/locked_at), salary
  rates/profiles, payslip calculation incl. statutory deductions.
  These are SBAIO business workflows consuming HR-owned attendance
  records; they stay SBAIO-owned.
- **Verdict:** no meaningful independent Accounting capability
  exists yet. Extracting an Accounting App now would invent a GL /
  posting engine without documented business requirements and
  without a second consumer (T1 trigger still not met). SBAIO
  retains payroll/expenses/sales/timecards. Manufacturing costing
  inputs (cycle_time, material yields) remain Catalog/Manufacturing
  fields; Manufacturing ledgers remain quantity-only.
- **Extraction triggers (any one reopens T1):** (1) a second real
  consumer of money records (e.g. Manufacturing stock valuation,
  Hospitality folio settlement against expenses); (2) a documented
  GL/journal requirement; (3) a shared expense-approval workflow.
  When triggered: Accounting App owns GL/journal behind a posting
  contract; SBAIO keeps payroll UI/calculation adapters;
  Manufacturing posts valuation events through the contract only.
- **Ownership cleanup landed (Pass 233):** SBAIO's
  ModuleReportRegistryService no longer carries CSV export
  definitions or owner-decision keys for the four HR-migrated
  masters (staff/attendance/leave/schedules) — HR exports those via
  `HrReportExportService`. Remaining SBAIO-internal direct reads of
  HR-owned attendance/leave/staff tables (timecard generation,
  payroll parity/legacy import, dashboard counts) are the staged
  contract-expansion remainder, not Accounting scope.
- **Escalation (Core-owned, not edited):** `app/Core/ManufacturingPostPersistHelper.php`
  in locked Core writes `stock_ledger_entries` directly
  (INSERT + balance UPDATE), bypassing Manufacturing's
  LedgerMutationService. Pass 234 recorded the exact bypass, its
  (non-)callers — the ledger entry points have no live app callers;
  only coverage hooks are live — and the smallest correction
  (delegate syncLedgerForEntry to LedgerMutationService::post behind
  the existing class_exists pattern, with transaction-participation
  semantics) in `engineering/Manufacturing/decisions.md`. Pass 235
  prepared the Manufacturing-side boundary
  (`LedgerMutationService::deleteForSource`/`recalculateBalancesForProduct`,
  disposable-qualified 12/12) and recorded the exact proposed Core
  diff in `docs/architecture/core-ledger-helper-correction-proposal.md`.
  Applying it is a Core (/app) change requiring explicit approval.
