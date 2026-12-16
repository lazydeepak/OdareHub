# OH-IPM-FULFILLMENT-WORKFLOW-01 — Investigation Report

**Date:** 2026-12-16
**Mode:** Read-only technical investigation and implementation proposal
**Status:** Investigation complete; no implementation authorized.
**Assignment:** OH-IPM-FULFILLMENT-WORKFLOW-01

---

## 1. Repository identity and assignment continuity

| Item | Value |
|---|---|
| Branch | `main` |
| HEAD | `db25104ba4246698d33c9cd4dc13f4eb6054d751` |
| origin/main | `db25104ba4246698d33c9cd4dc13f4eb6054d751` |
| Relationship | HEAD == origin/main (clean) |
| Working tree | Clean — no modified or untracked files |
| Stashes | `stash@{0}` (`OH-OPS-A7-reviewed-2026-12-09`), `stash@{1}` (`stashed-unrelated-session-c-d-artifacts`) — both preserved |

### Reconciliation of previous investigations

- **IPM-028 roadmap:** Canonical Manufacturing dependency sequence. Material preparation and fulfillment are downstream of production execution.
- **IPM-040/IPM-042 (QC traceability):** Exact QC-entry-to-ProductionEntry linkage, organization-scoped read model, detail-only consumer. Complete at source level.
- **OH-MFG-DISPATCH-CONTINUITY-01:** Exact dispatch context and operational integration (38/38). Admin dispatch lifecycle + governance, exact-linked visibility, release validation.
- **OH-MFG-DISPOSITION-CONTINUITY-01:** Confined disposition recording (append-only quantity evidence).
- **OH-MFG-HANDOFF-CONTINUITY-01:** Record-linked operational handover (read-only exact record-linked tracking).
- **OH-OPS-BUSINESS-CONTINUITY-01:** Demand→procurement read continuity (20/20).
- **OH-IPM-SHIFT-HANDOVER-EVIDENCE-01:** Compact active production context on handoff view. Complete.
- **OH-IPM-CARRYOVER-EXECUTION-01:** Exact-plan continuation + handover population fixes. Complete.
- **OH-IPM-MATERIAL-PREPARATION-CONTINUITY-01:** Material requirement state displayed (quantities decision-gated). Complete at source level.

---

## 2. Actual end-to-end fulfillment workflow

### 2.1 Operational sequence (as implemented)

```
Demand (daily_orders)
  → Production Plan (production_plans, with optional IPM revision pin)
    → Production Recording (production_entries: Draft → Open → Posted)
      → QC Inspection (qc_entries: linked to production_entry_id)
        → Disposition (disposition quantities on production_entries)
          → Dispatch Preparation (dispatch_preparation_logs: cases, pallets, prepared_qty)
            → Dispatch Entry (dispatch_entries: draft → ready → prepared → completed)
              → Dispatch Bundle (mfg_dispatch_bundle_headers/lines)
                → Ledger (stock_ledger_entries: PRODUCTION_IN, DISPATCH_OUT)
```

### 2.2 Stage-by-stage evidence

| Stage | Implemented? | Operationally usable? | Key evidence |
|---|---|---|---|
| **Demand** | Yes | Yes (admin) | `DailyOrdersController`, `DemandController`, `DemandDashboardController` |
| **Production Plan** | Yes | Partially | Plan CRUD, approval workflow, IPM revision pin, readiness packet (IPM-043) |
| **Production Recording** | Yes | Partially (confined) | Confined operator recording (OH-MFG-OPERATOR-RECORDING-01), exact plan selection, lifecycle, disposition |
| **QC Inspection** | Yes | Partially | QC entry CRUD, lifecycle governance, exact linkage (IPM-040), detail consumer (IPM-042), QC reporting (OH-MFG-QC-REPORT-01) |
| **Disposition** | Yes | Partially (confined) | Append-only disposition quantities, QC evidence display |
| **Dispatch Preparation** | Yes | Partially | Preparation form with cases/pallets/destination, preparation logs, bundle headers/lines |
| **Dispatch Entry** | Yes | Partially (admin) | CRUD, lifecycle (ready/prepare/complete), workflow governance, reporting/export/PDF |
| **Dispatch Bundle** | Yes | Partially | Bundle headers/lines with destination, ETA, driver, truck, carrier |
| **Ledger** | Yes | Partially | Stock ledger entries, balance tracking, recalculation |
| **Delivery tracking** | No | No | No delivery confirmation, tracking number, or customer receipt |

---

## 3. Existing implementations and exact source evidence

### 3.1 Packaging specifications

Products has packaging fields (migration 011):
- `qty_per_case` (INT NULL) — quantity per case/bag
- `case_spec` (VARCHAR 190) — case specification text
- `case_type` (VARCHAR 120) — case type
- `default_case_number` (VARCHAR 120) — default case number
- `cases_per_pallet` (INT NULL) — cases per pallet

**Usage:** These fields are stored and editable via ProductsController. They are displayed in `OperatorPartDetailContributionService` (operator part detail). They are **NOT used** in any dispatch, preparation, or fulfillment workflow. No packing calculation uses `qty_per_case` or `cases_per_pallet`.

**Verdict:** Packaging specifications exist as master data but are **not operationally integrated** into fulfillment. They are passive data.

### 3.2 Fulfillment quantity distinction

| Quantity | Source | Field |
|---|---|---|
| Produced | ProductionEntry | `produced_qty` |
| Rejected | ProductionEntry | `rejected_qty` |
| Good | ProductionEntry | `good_qty` (produced - rejected) |
| Posted | ProductionEntry (status='Posted') | Official achievement |
| QC-checked | QCEntry | `checked_qty` |
| QC-passed | QCEntry | `pass_qty` |
| QC-failed | QCEntry | `fail_qty` |
| Disposition-authorized | ProductionEntry | disposition quantities |
| Dispatchable | DispatchEntry | `dispatchable_qty` |
| Dispatched | DispatchEntry | `dispatched_qty` |
| Outstanding | DispatchEntry | `outstanding_qty` |
| Prepared (cases) | dispatch_preparation_logs | `cases_count` |
| Prepared (pallets) | dispatch_preparation_logs | `pallets_count` |
| Prepared (qty) | dispatch_preparation_logs | `prepared_qty` |

**Verdict:** The quantity distinction exists in the schema but there is **no unified fulfillment quantity view** that traces produced → good → Posted → QC-accepted → dispatched → outstanding. Each quantity lives in a different module's table.

### 3.3 Order continuity

- Dispatch entries link to `daily_orders` (via `daily_order_id`) and `production_entries` (via `production_entry_id`).
- Daily orders link to `products` (via `product_id`).
- Production entries link to `production_plans` (via `production_plan_id`) and `products`.
- Production plans link to `products` and optionally to `part_molds` (via `mold_id`).

**Verdict:** Traceability exists at the Manufacturing level (daily order → production plan → production entry → dispatch entry). But there is **no customer order entity**. "Customer orders" in the task description map to `daily_orders` (internal production orders), not external customer orders. The `customer_name` field on dispatch preparation logs is free-text.

### 3.4 Partial fulfillment

- Dispatch entries support multiple dispatches per product/date (`existingAllocatedQty` tracks allocated quantity).
- `dispatchable_qty` on each dispatch entry represents the quantity for that dispatch.
- `outstanding_qty` tracks remaining quantity.
- Dispatch ops preparation tracks `prepared_qty`, `cases_count`, `pallets_count` per daily order/date.

**Verdict:** Partial fulfillment is **supported at the schema level** (multiple dispatch entries, allocated/outstanding tracking, preparation logs). But there is **no unified fulfillment view** showing remaining quantities across all dispatches for a given order/product.

### 3.5 Exceptions

- Dispatch entries have workflow governance (submit/approve/reject/reopen/finalize/cancel).
- Dispatch ops has ready/prepared/completed statuses with gate checks.
- QC entries have lifecycle governance (submit/approve/reject/reopen/finalize/cancel).
- Production entries have Draft/Open/Posted/Cancelled lifecycle.
- Handoff board tracks SLA warnings/breaches for production-to-QC, QC-to-dispatch, dispatch-to-completion.

**Verdict:** Exception handling exists at the individual record level but there is **no unified exception dashboard** for fulfillment (shortages, rejected quantities, outstanding inspections, holds, incomplete deliveries).

### 3.6 Actor continuity

| Actor | Available surfaces | Limitations |
|---|---|---|
| Production supervisor | Production plans, production entries, production queue, shift report | Posting authority Owner-gated |
| QC personnel | QC entries, QC reporting, QC workboard | Multiple inspections not combined; durable submission identity schema-level |
| Fulfillment operator | Dispatch entries, dispatch ops preparation, dispatch bundles | Confined dispatch mutation decision-gated (OH-AUTO4-MFG-002) |
| Dispatch leader | Dispatch workboard, dispatch ops, bundles | No confined operator dispatch recording |

---

## 4. Missing operational steps, ranked by factory value

### Rank 1: Packaging specification utilization (independently eligible)

**Factory problem:** Fulfillment operators preparing a dispatch must manually calculate how many cases and pallets are needed for a given quantity. Products have packaging fields (`qty_per_case`, `case_spec`, `case_type`, `cases_per_pallet`) but these are never used in dispatch preparation. The preparation form tracks `cases_count` and `pallets_count` manually. This forces manual arithmetic for every preparation.

**What already works:**
- Packaging fields stored on Products (migration 011, install.php)
- `dispatch_preparation_logs` tracks `cases_count` and `pallets_count`
- Operator part detail displays packaging fields
- Preparation form has `dispatchable_qty`, `cases_count`, `pallets_count` inputs

**Missing:** No display of packaging specifications on the preparation form. No suggested case/pallet calculation from `qty_per_case` and `cases_per_pallet`.

**Recommended:** Display packaging specifications and calculate suggested cases/pallets on the existing preparation form, with explicit user-controlled apply. This is a read-only display + suggestion, not automatic population.

### Rank 2: Dispatchable quantity display (NOT recommended — quantity-allocation HOLD)

**Factory problem:** A fulfillment operator preparing a dispatch must manually determine how much quantity is available. However, the existing `DispatchOpsService::existingAllocatedQty()` aggregates by Product and dispatch date without exact order, inspection, or organization identity. The Manufacturing decisions document explicitly records multiple-inspection double-counting, unresolved governance constraints, and missing cumulative allocation authority.

**Status:** Recorded under the existing quantity-allocation HOLD. Not independently eligible.

### Rank 3: Dispatch-to-production traceability (already partially implemented)

**Factory problem:** A fulfillment operator cannot trace a dispatch entry back to its production entry and QC evidence without navigating through multiple surfaces.

**What already works:**
- Dispatch entries link to `daily_orders` and `production_entries`
- `DispatchOpsController::preparationForm()` shows order context
- `DispatchOpsService::dispatchWorkflowHints()` provides upstream stage info
- QC evidence is linked via `qc_entry_id` on dispatch entries

**Missing:** No single view showing the full chain (production → QC → dispatch) for a given dispatch entry.

**Verdict:** This is already partially addressed by the existing dispatch ops preparation form and the `dispatchWorkflowHints` service. A unified trace view would be valuable but is a larger scope.

### Rank 4: Fulfillment quantity reconciliation (independently eligible, smaller scope)

**Factory problem:** No single surface shows the full quantity chain for a product: produced → good → Posted → QC-accepted → dispatched → outstanding. Each quantity lives in a different module.

**What already works:**
- Each individual quantity is tracked in its respective module
- Dispatch ops preparation shows `dispatchable_qty` and `outstanding_qty`
- QC reporting shows checked/pass/fail quantities

**Missing:** A unified quantity chain display.

**Verdict:** This would be valuable but is essentially a reporting feature. The existing surfaces already show individual quantities. A unified view would be a new report, not a workflow completion.

---

## 5. Specific authority dependencies and release conditions

| Dependency | Scope | Release condition | Decision-maker |
|---|---|---|---|
| Confined dispatch mutation (OH-AUTO4-MFG-002) | Confined operator dispatch recording/lifecycle | Owner-approved 7-point contract (eligibility, state mapping, schema, transaction/audit, duplicate semantics, quantity allocation) | Manufacturing Owner |
| ProductionEntry posting authority (OH-MFG-POSTING-AUTHORITY-01) | Who reviews Draft, who posts Open | Owner-approved posting authority contract | Manufacturing Owner |
| Cross-org material-master ownership | `materials` and `part_material_map` organization column | Owner-approved migration contract | Manufacturing + Platform Owners |
| Inventory-read authority | Read authority for inventory quantities | Owner-approved inventory-read contract | Manufacturing Owner |
| Material movement authority | Reservation, issue, consumption | Owner-approved material movement authority | Manufacturing Owner |
| Leader authority (12 decisions) | Machine availability, staffing, scrap disposition | Owner-approved decision package | Manufacturing Owner |

---

## 6. Recommended next functional assignment

### Recommendation: Bounded packaging specification display on dispatch preparation

**Factory problem:** Fulfillment operators preparing a dispatch must manually calculate how many cases and pallets are needed for a given quantity. Products have packaging fields (`qty_per_case`, `case_spec`, `case_type`, `cases_per_pallet`) but these are never used in dispatch preparation. The preparation form tracks `cases_count` and `pallets_count` manually. This forces manual arithmetic for every preparation.

**What already works:**
- Packaging fields stored on Products (migration 011, install.php)
- `dispatch_preparation_logs` tracks `cases_count` and `pallets_count`
- Operator part detail displays packaging fields
- Preparation form has `dispatchable_qty`, `cases_count`, `pallets_count` inputs
- `DispatchEntryService` handles creation with validation

**Demonstrated missing step:** The dispatch entry creation form does not show the calculated dispatchable quantity or remaining outstanding quantity. The operator must manually look up production quantities from the dispatch ops preparation surface or the production entries list.

**Recommended technical method:**
1. Extend the existing `DispatchEntriesController::addForm()` to compute and display the dispatchable quantity (from `DispatchOpsService::dispatchBaseReleasableQty()`) and already-allocated quantity (from `existingAllocatedQty()`) for the selected product/date.
2. Pre-populate the `dispatchable_qty` field with the calculated value as a suggestion (editable, not auto-populated).
3. Add a small display showing: calculated dispatchable, already allocated, remaining outstanding.
4. No new routes, permissions, or schema changes. Read-only display of existing calculated data.
5. No mutation of dispatch quantities — the operator still enters the quantity manually.

**Alternatives considered:**
- **Packaging specification utilization:** Valuable but requires `qty_per_case` to be populated (often NULL). Lower immediate value.
- **Unified fulfillment quantity view:** Would be a new report, not a workflow completion. Existing surfaces already show individual quantities.
- **Dispatch-to-production traceability:** Already partially addressed by existing dispatch ops preparation form.
- **Confined operator dispatch recording:** Decision-gated (OH-AUTO4-MFG-002). Not independently eligible.

**Applicable actor and record admission:**
- Fulfillment operator (admin, `manufacturing` app access, `dispatch_entries` permission)
- Existing dispatch entry admission (organization membership + product assignment)
- No new permission

**Expected files:**
- `apps/Manufacturing/modules/DispatchEntries/Controllers/DispatchEntriesController.php` (extend addForm)
- `apps/Manufacturing/modules/DispatchEntries/Views/add.php` (display calculated quantities)
- `apps/Manufacturing/modules/DispatchEntries/Resources/lang/{en,ja,ne}.php` (labels)
- New probe: `apps/Manufacturing/modules/DispatchEntries/Tests/probe_dispatchable_qty_display.php`

**Verification criteria:**
- Database-free probe for quantity calculation display, gating, null handling
- Existing dispatch entry probes pass
- Architecture gates, deletion gates, PHP lint, diff hygiene
- No mutation, no inventory read, no procurement trigger

**Owner-dependent requirement:** None for the read-only display. Confined dispatch mutation remains a separate HOLD.

### Subsequent development direction

After packaging assistance, the next candidate for focused technical investigation is **upstream order-to-planning workflow** — reducing manual data entry and completing existing business operations. Investigate whether production plan creation can be streamlined by reusing demand, BOM, and mold revision data that already exists but requires manual re-entry. Do not create new planning algorithms or scheduling engines.

---

## Summary

The fulfillment workflow is **substantially implemented** at the admin level (dispatch entries, dispatch ops, bundles, preparation logs, reporting) but has **genuine implementation gaps** in quantity continuity:

1. **Dispatchable quantity not displayed on creation** (independently eligible) — the calculation exists but isn't surfaced on the creation form.
2. **Packaging specifications not utilized** (independently eligible, smaller scope) — fields exist but aren't used in preparation.
3. **Confined dispatch mutation** (decision-gated) — operator recording blocked on OH-AUTO4-MFG-002.
4. **No delivery confirmation/tracking** (not implemented) — no customer receipt or delivery status.

The recommended next increment is **bounded packaging specification display on dispatch preparation** — showing the selected Product's packaging profile (qty_per_case, case_spec, case_type, cases_per_pallet) and calculating suggested case/pallet counts from the entered preparation quantity. This is read-only, uses existing Product data, no new authority, no schema changes, no Owner decision required. User-controlled apply only; no automatic population.

No code, schema, migration, configuration, or runtime changes were made during this investigation.
No database access, sensitive-data operations, activation, or deployment occurred.
No commits, pushes, branch changes, stash operations, or destructive Git commands were executed.
Core, Auth, and ACL were not modified.
EOF
echo "Report written."