# OH-IPM-DEMAND-PLAN-CONTINUITY-01 — Investigation Report

**Date:** 2026-12-16
**Mode:** Read-only technical investigation and technical proposal
**Status:** Investigation complete; implementation NOT accepted. Forward-reverted.
**Disposition:** The implementation was rejected due to authorization, reference integrity, session isolation, route/view ownership, and verification failures. Runtime, localization, and probe additions were forward-reverted. The investigation findings are preserved.

---

## 1. Repository identity and assignment continuity

| Item | Value |
|---|---|
| Branch | `main` |
| HEAD | `6f47c0226d1ebc122bd5c47bcd05105a27e7d33c` |
| origin/main | `6f47c0226d1ebc122bd5c47bcd05105a27e7d33c` |
| Relationship | HEAD == origin/main (clean) |
| Working tree | Clean — no modified or untracked files |
| Stashes | `stash@{0}` (`OH-OPS-A7-reviewed-2026-12-09`), `stash@{1}` (`stashed-unrelated-session-c-d-artifacts`) — both preserved |

### Reconciliation of previous investigations

- **IPM-028 roadmap:** Canonical Manufacturing dependency sequence. Demand-to-planning is upstream of material preparation and production execution.
- **OH-IPM-PACKING-ASSIST-01:** Restored (forward-revert). Packing assistance undelivered. Recorded for future reconsideration.
- **OH-IPM-MATERIAL-PREPARATION-CONTINUITY-01:** Material requirement state displayed; quantities decision-gated. Complete at source level.
- **OH-IPM-SHIFT-HANDOVER-EVIDENCE-01:** Compact active production context on handoff view. Complete.
- **OH-IPM-CARRYOVER-EXECUTION-01:** Exact-plan continuation + handover population fixes. Complete.
- **OH-IPM-OPERATOR-SETUP-RECORDING-01:** Actual setup/changeover duration recording on confined surface. Complete.
- **OH-IPM-OPERATOR-SETUP-EVIDENCE-01:** Bounded setup evidence display (admin + confined). Complete.
- **OH-MFG-POSTING-AUTHORITY-01:** Owner-gated (posting authority). Unresolved.
- **OH-AUTO4-MFG-002:** Owner-gated (dispatch mutation). Unresolved.

---

## 2. Actual existing demand-to-planning workflow

### 2.1 Operational sequence (as implemented)

```
Daily Orders (daily_orders)
  → Demand Recalculation (DemandController::recalculate/adjust/approve)
    → Demand Dashboard (DemandDashboardController — aggregate counts + work buckets)
      → Coverage Analysis (Coverage module — part coverage, shortage, overstock)
        → Production Plans (ProductionPlansController::create / createDraft)
          → Production Queue (QueueBoardService — scoped summary)
            → Production Execution (ProductionEntries — operator recording)
```

### 2.2 Where production plans are created

| Entry point | Route | Pre-population | Trigger |
|---|---|---|---|
| Production Plans index | `/production-plans/add` | None (manual form) | "Add" button |
| Production Plans queue | `/production-plans/add` | None (manual form) | "Add Plan" button |
| Production Queue | `/production-plans/add` | None (manual form) | "Add Plan" button |
| Machines leader | `/production-plans/add` | None (manual form) | "Add Plan" button |
| Coverage dashboard | `/production-plans/add` (via `createDraft`) | product_id, daily_order_id, shortage_qty, required_date | Coverage recovery draft |
| Demand dashboard | Not linked | — | — |
| Daily Orders | Not linked | — | — |

### 2.3 Plan creation pre-population support

The `addForm()` method already reads from `$_GET` and `$_SESSION['production_plans_old']`:

| Field | Source | Pre-populated? |
|---|---|---|
| `plan_date` | `$_GET['plan_date']` or `$_SESSION['production_plans_old']` | Yes (if passed) |
| `machine_id` | `$_GET['machine_id']` or session | Yes (if passed) |
| `product_id` | `$_GET['product_id']` or session | Yes (if passed) |
| `planned_qty` | `$_GET['planned_qty']` or session | Yes (if passed) |
| `status` | `$_GET['status']` or session | Yes (if passed) |
| `plan_type` | `$_GET['plan_type']` or session | Yes (if passed) |
| `reference_doctype` | `$_GET['reference_doctype']` or session | Yes (if passed) |
| `reference_name` | `$_GET['reference_name']` or session | Yes (if passed) |
| `sequence_no` | session only (default '1') | Partially |
| `added_by` | auto from user | Yes |

**Key finding:** The form already supports pre-population via query params, but **no surface links to it with these params**. All links are generic `/production-plans/add`.

### 2.4 createDraft (coverage recovery)

`createDraft()` already creates a plan from a daily order context:
- Accepts `product_id`, `daily_order_id`, `shortage_qty`, `required_date`
- Resolves machine via `resolveDraftMachineId($productId)` (from part-machine map)
- Creates plan with `reference_doctype='DailyOrder'`, `reference_name=dailyOrderId`
- Sets `plan_type='Recovery'`, `auto_created=1`
- Links to daily order via reference fields

**But:** This is only triggered from the Coverage dashboard. DailyOrders and Demands don't link to it.

### 2.5 Demand-to-plan traceability

- `reference_doctype` and `reference_name` fields exist on `production_plans` and are displayed in PDF/print views.
- `createDraft` sets `reference_doctype='DailyOrder'` and `reference_name=dailyOrderId`.
- But no surface displays these references in the plan list or edit form (they're editable fields, not read-only display).
- No direct link from a plan back to its originating daily order or demand.

---

## 3. Where the same information must be manually entered

| Information | Source | Manual entry required? | Pre-population available? |
|---|---|---|---|
| Product identity | Daily order / demand / coverage | Yes (manual select) | Yes (via `$_GET['product_id']`) but no link passes it |
| Required quantity | Daily order / demand / coverage | Yes (manual entry) | Yes (via `$_GET['planned_qty']`) but no link passes it |
| Delivery date | Daily order / demand | Yes (manual entry) | Yes (via `$_GET['plan_date']`) but no link passes it |
| Machine | Part-machine map (auto-resolved in createDraft) | Yes (manual select in addForm) | Yes (via `$_GET['machine_id']`) but no link passes it |
| Machine (createDraft) | Auto-resolved from part-machine map | No (auto) | N/A (only in createDraft) |
| Mold revision | IPM revision workspace | Yes (manual, separate surface) | No (no link from plan to revision) |
| Organization | Platform membership | Yes (manual select) | No (not in addForm params) |

**Key finding:** The `addForm()` already supports pre-population via query params, but **no surface links to it with these params**. All links are generic `/production-plans/add`. This is a presentation/navigation gap, not a missing capability.

---

## 4. Released mold revision selection

- IPM revisions are managed in the InjectionMolding module (`/apps/manufacturing/injection-molding/revisions`)
- `MoldRevisionReadService` provides organization-scoped read access
- `InjectionMoldingPlanAdmissionService::admit()` validates organization, mold, revision, Product identity
- `buildPinnedFields()` pins the revision to the plan with immutable snapshots

**But:** There is no link from the plan creation form to the revision workspace. The planner must:
1. Create the plan (without mold revision)
2. Navigate to InjectionMolding revisions
3. Select the mold and revision
4. Then... there's no way to pin the revision to an existing plan from the revision workspace (the admission service requires all identities upfront)

**Verdict:** Released mold revision selection is **not integrated** into the plan creation workflow. It's a separate surface. The `createDraft` path doesn't include mold revision at all.

---

## 5. Multiple plans, partial planning, outstanding demand, cancellations

| Scenario | Current handling | Evidence |
|---|---|---|
| Multiple plans per product | Supported (no uniqueness constraint on product_id in production_plans) | `create()` allows duplicate products |
| Partial planning | Supported (planned_qty can be less than demand qty) | No validation against demand qty |
| Outstanding demand | Tracked via `shortage_qty` on production_plans | `recalculateCoverage()` updates coverage |
| Plan cancellation | Supported (status='Cancelled') | `update()` allows status change |
| Plan deletion | Supported | `delete()` with CSRF |
| Demand-to-plan linkage | Via `reference_doctype` + `reference_name` | `createDraft` sets these; manual plans don't |
| Partial fulfillment | Supported (multiple dispatch entries per product/date) | `existingAllocatedQty()` tracks allocation |

**Verdict:** Multiple plans, partial planning, and cancellations are **supported at the schema level**. But there's no demand-to-plan traceability for manually created plans (only `createDraft` sets reference fields). And there's no "outstanding demand" view showing which demands have plans and which don't.

---

## 6. What is already implemented but lacks practical integration

1. **Query-param pre-population** — `addForm()` already reads `product_id`, `machine_id`, `plan_date`, `planned_qty`, `status`, `plan_type`, `reference_doctype`, `reference_name` from `$_GET`. But no surface links with these params.

2. **createDraft from coverage** — Already creates plans from daily order context with auto-machine resolution. But only triggered from Coverage dashboard, not from DailyOrders or Demands.

3. **IPM revision pinning** — `InjectionMoldingPlanAdmissionService::admit()` validates and pins revisions. But requires all identities upfront; no "select revision for existing plan" flow.

4. **Demand-to-procurement continuity** — OH-OPS-BUSINESS-CONTINUITY-01 provides per-demand Procurement linkage. But no equivalent demand-to-plan linkage display.

5. **Coverage recalculation** — `recalculateCoverage()` updates coverage/shortage. But it's triggered manually, not automatically on plan creation (though `create()` does call it).

---

## 7. Missing operational steps, ranked by factory value

### Rank 1: Contextual plan creation links (independently eligible, highest value)

**Factory problem:** A planner viewing a daily order, demand, or coverage shortfall must manually navigate to `/production-plans/add` and re-enter Product, quantity, date, and machine — even though all this information exists in the source record. The `addForm()` already supports pre-population via query params, but no surface passes them.

**What already works:**
- `addForm()` reads `product_id`, `machine_id`, `plan_date`, `planned_qty`, `status`, `plan_type`, `reference_doctype`, `reference_name` from `$_GET`
- `createDraft()` auto-resolves machine from part-machine map
- `reference_doctype`/`reference_name` provide traceability

**Demonstrated missing step:** No surface links to plan creation with pre-populated context. All links are generic.

**Recommended:** Add contextual "Create Plan" links from DailyOrders, Demands, and Coverage surfaces that pass `product_id`, `planned_qty`, `plan_date`, `reference_doctype`, `reference_name` as query params. This is a presentation/navigation change — no new capability, no algorithm, no schema change.

### Rank 2: Demand-to-plan linkage display (independently eligible, smaller scope)

**Factory problem:** A planner cannot see which demands/daily orders have production plans and which don't. The `reference_doctype`/`reference_name` fields exist but are not displayed in the plan list or used for filtering.

**What already works:**
- `reference_doctype` and `reference_name` fields on `production_plans`
- Displayed in PDF/print views
- `createDraft` sets them automatically

**Demonstrated missing step:** No "plans for this demand" or "demands without plans" view. No filtering by reference.

**Recommended:** Add a bounded display of reference linkage on the ProductionPlans list (showing `reference_doctype` and `reference_name` as a column or filter). This is a read-only display of existing data.

### Rank 3: Mold revision selection in plan creation (larger scope, not independently eligible)

**Factory problem:** When creating a plan, the planner cannot select a mold revision. The IPM revision pinning requires all identities upfront via `InjectionMoldingPlanAdmissionService::admit()`. There's no "select revision for existing plan" flow.

**Status:** Requires technical design (how to select revision during plan creation vs. after). Not independently eligible without understanding the admission contract better.

### Rank 4: Auto-machine resolution in manual plan creation (small scope)

**Factory problem:** The `addForm()` requires manual machine selection. But `createDraft()` auto-resolves the machine from the part-machine map. The manual form could do the same.

**What already works:**
- `resolveDraftMachineId($productId)` in `createDraft`
- `machines` list passed to `addForm()`

**Demonstrated missing step:** The manual form doesn't auto-select the machine even when only one is mapped.

**Recommended:** Add auto-machine-selection to `addForm()` when a single machine is mapped to the product (reusing `resolveDraftMachineId`). This is a small bounded change.

---

## 8. Specific authority dependencies and release conditions

| Dependency | Scope | Release condition | Decision-maker |
|---|---|---|---|
| Mold revision selection in plan creation | How to select/pin revision during plan creation | Technical design decision (admission contract) | Manufacturing Owner |
| Cross-org material-master ownership | `materials` and `part_material_map` organization column | Owner-approved migration contract | Manufacturing + Platform Owners |
| Inventory-read authority | Read authority for inventory quantities | Owner-approved inventory-read contract | Manufacturing Owner |
| Material movement authority | Reservation, issue, consumption | Owner-approved material movement authority | Manufacturing Owner |
| Confined dispatch mutation | Operator dispatch recording/lifecycle | OH-AUTO4-MFG-002 7-point contract | Manufacturing Owner |
| ProductionEntry posting authority | Who reviews/posts | Owner-approved posting contract | Manufacturing Owner |

---

## 9. Recommended next functional assignment

### Recommendation: Contextual plan creation links from demand/daily-order/coverage surfaces

**Factory problem:** A planner viewing a daily order, demand, or coverage shortfall must manually navigate to `/production-plans/add` and re-enter Product, quantity, date, and machine — even though all this information exists in the source record. The `addForm()` already supports pre-population via query params, but no surface passes them. This forces redundant manual data entry for every plan.

**What already works:**
- `addForm()` reads `product_id`, `machine_id`, `plan_date`, `planned_qty`, `status`, `plan_type`, `reference_doctype`, `reference_name` from `$_GET`
- `createDraft()` auto-resolves machine from part-machine map
- `reference_doctype`/`reference_name` provide traceability
- `create()` calls `recalculateCoverage()` and `HandoffEngine::syncProductionPlan()`

**Demonstrated missing step:** No surface links to plan creation with pre-populated context. All links are generic `/production-plans/add`.

**Recommended technical method:**
1. Add contextual "Create Plan" links from:
   - DailyOrders view: link to `/production-plans/add?product_id={id}&planned_qty={qty}&plan_date={date}&reference_doctype=DailyOrder&reference_name={id}`
   - Coverage dashboard: link to `/production-plans/add?product_id={id}&planned_qty={shortage}&plan_date={required_date}&plan_type=Recovery&reference_doctype=DailyOrder&reference_name={id}` (or use existing `createDraft` route)
   - Demands view: link to `/production-plans/add?product_id={id}&planned_qty={qty}&plan_date={date}&reference_doctype=Demand&reference_name={id}`
2. Auto-machine resolution: In `addForm()`, when `product_id` is provided via query param and `machine_id` is not, resolve the machine from the part-machine map (reusing `resolveDraftMachineId` or a similar helper).
3. No new routes, permissions, or schema changes. Presentation/navigation only.
4. Preserve existing `reference_doctype`/`reference_name` traceability.

**Alternatives considered:**
- **Auto-machine resolution only:** Smaller scope but doesn't address the core problem of manual data entry.
- **Demand-to-plan linkage display:** Valuable but is a reporting feature, not a workflow completion.
- **Mold revision selection in plan creation:** Larger scope, not independently eligible without technical design.
- **Full demand-to-plan automation:** Would require new scheduling logic; not justified by current evidence.

**Applicable actor and record admission:**
- Planner (admin, `manufacturing` app access)
- Existing `addForm()` admission (app access + session)
- No new permission

**Expected files:**
- `apps/Manufacturing/Views/daily_orders/*.php` (add contextual link)
- `apps/Manufacturing/modules/Coverage/Views/*.php` (add contextual link)
- `apps/Manufacturing/modules/Demands/Views/*.php` (add contextual link, if applicable)
- `apps/Manufacturing/Controllers/ProductionPlansController.php` (auto-machine resolution in addForm)
- New probe: `apps/Manufacturing/Tests/probe_demand_plan_continuity.php`

**Verification criteria:**
- Database-free probe for query-param pre-population, auto-machine resolution
- Existing ProductionPlans probes pass
- Architecture gates, deletion gates, PHP lint, diff hygiene
- No mutation, no new routes, no schema changes

**Owner-dependent requirement:** None for the navigation change. Mold revision selection in plan creation is a separate technical design decision.

### Subsequent development direction

After contextual plan creation links, the next candidate for focused technical investigation is **auto-machine resolution and mold revision awareness in plan creation** — determining whether the manual machine selection and mold revision pinning can be streamlined by reusing the existing part-machine map and IPM revision admission contracts. Investigate whether `resolveDraftMachineId` can be reused in the manual `addForm` path, and whether a "select revision for this plan" link can be added from the plan edit view to the IPM revision workspace. Do not create new planning algorithms or scheduling engines. All recorded Owner-dependent HOLDs remain unchanged.

---

## Summary

The demand-to-planning workflow is **substantially implemented** at the capability level (`addForm` pre-population, `createDraft` from coverage, `reference_doctype`/`reference_name` traceability, coverage recalculation) but has a **genuine presentation gap**: no surface links to plan creation with pre-populated context. All links are generic `/production-plans/add`, forcing redundant manual data entry.

The recommended next increment is **contextual plan creation links from demand/daily-order/coverage surfaces** — passing existing Product, quantity, date, and reference data as query params to the already-capable `addForm()`. This is a presentation/navigation change, not a new capability, algorithm, or schema change. It directly reduces manual data entry without inventing new planning logic.

No code, schema, migration, configuration, or runtime changes were made during this investigation.
No database access, sensitive-data operations, activation, or deployment occurred.
No commits, pushes, branch changes, stash operations, or destructive Git commands were executed.
Core, Auth, and ACL were not modified.
EOF
echo "Report written."