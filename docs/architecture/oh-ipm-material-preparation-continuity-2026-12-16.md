# OH-IPM-MATERIAL-PREPARATION-CONTINUITY-01 — Investigation Report

**Date:** 2026-12-16
**Mode:** Read-only technical investigation and implementation proposal
**Status:** Investigation complete; no implementation authorized.
**Assignment:** OH-IPM-MATERIAL-PREPARATION-CONTINUITY-01

---

## 1. Repository identity and assignment continuity

| Item | Value |
|---|---|
| Branch | `main` |
| HEAD | `5953c5c70c98993e36e7aa5e909c6a39c16e4387` |
| origin/main | `5953c5c70c98993e36e7aa5e909c6a39c16e4387` |
| Relationship | HEAD == origin/main (clean) |
| Working tree | Clean — no modified or untracked files |
| Stashes | `stash@{0}` (`OH-OPS-A7-reviewed-2026-12-09`), `stash@{1}` (`stashed-unrelated-session-c-d-artifacts`) — both preserved |

### Reconciliation of previous investigations

- **IPM-034 (Material and BOM Integration):** Complete at source level. Added nullable `material_mapping_id` reference on mold revisions, combined/decomposed loss modes, deterministic material requirement calculation, BOM read-only reference context, discrepancy handling. Operational material movement remains disabled. No inventory quantities read or displayed.
- **IPM-035 (Production capacity calculations):** Complete (111/111 database-free). Pure side-effect-free calculations. IPM-035A confirmed ProductionPlans has no organization ownership, released mold revision pin, or historical calculation snapshot at that time (resolved by IPM-036).
- **IPM-036 (ProductionPlans revision pin):** Complete at source level. Opt-in pinning of exact released mold revision. Immutable engineering/assumptions/calculation snapshots persisted on the plan.
- **IPM-043 (Production control readiness boundary):** Complete at source level. Read-only readiness packet on ProductionPlans detail surface. Shows `material_requirements` state (historical_evidence/unresolved/unavailable) but not quantities.
- **OH-OPS-BUSINESS-CONTINUITY-01:** Delivered (20/20). Per-demand Procurement linkage on administrative Demand Workspace.
- **OH-PROC-REPORT-01:** Delivered (71/71 + 37/37). Procurement operational reporting and CSV export.

---

## 2. Evidence-based material preparation workflow map

### 2.1 Where material identity and specifications originate

| Source | Owner | Evidence |
|---|---|---|
| **Material master** | MaterialManagement (`materials` table) | `modules/MaterialManagement/` — CRUD, stock, receipts, coverage, planning, orders, capacity, cost |
| **Part-material mapping** | MaterialManagement (`part_material_map`) | `material_mapping_id` on `ipm_mold_revisions` references `part_material_map.id` |
| **BOM/recipe** | BOM module (`manufacturing_bom`, `manufacturing_bom_line`) | `BomReadService::forProduct()` — read-only reference context |
| **Engineering specs** | InjectionMolding (mold revision) | `part_weight_g`, `runner_sprue_weight_g`, `expected_process_loss_pct`, `material_rejection_pct`, `material_regrind_ratio_pct`, `material_loss_mode` on `ipm_mold_revisions` |

**Key finding:** Material master and `part_material_map` have **no organization column**. Cross-organization material-master ownership remains unresolved (IPM-034 §6). No organization is inferred from material number, creator, BOM, or request input.

### 2.2 BOM and revision-specific material requirements consistency

- The BOM is read-only reference context. Its lines never enter the material calculation (IPM-034 §5).
- The revision's material mapping (`material_mapping_id`) references `part_material_map.id`, validated against Product organization, active status, and effective window.
- Discrepancies between BOM and revision mapping are surfaced as review evidence only (single-line quantity/unit differences, multi-line BOM vs. single mapping, mapping vs. part-weight differences). Neither source overwrites the other.
- `MoldMaterialContextService::forRevision()` orchestrates the read-only material and BOM seams. It computes `material_summary` and `calculation` from the revision + mapping.

### 2.3 Required material quantity calculation

The calculation is deterministic and pinned in the production plan's `ipm_calculation_snapshot` (JSON). From IPM-034 §4:

- `T` = target good parts
- `C` = effective cavities
- `N = ceil(T / C)` required cycles
- `P = N × C` planned positions
- `q` = `part_material_map.qty_per_part`
- `B = P × q` net material

**Combined mode:** `G = B × (1 + L/100)` where L = revision's `expected_process_loss_pct`

**Decomposed mode:** `G = B + A + J + Q + (B + Q) × L/100` where:
- `A = B × S/100` (mapping scrap)
- `J = B × R/100` (rejection)
- `Q = N × W` (runner/sprue, converted to mapping UOM)
- `L` = process loss (excluding runner, scrap, rejection)

**Regrind:** `D = G × ratio/100` (source split, not addition); `V = G - D`

Final quantities rounded half-up to 4 decimal places. Missing inputs produce incomplete results with reason codes.

### 2.4 Historical pinning vs. mutable master data

- The production plan's `ipm_calculation_snapshot` (JSON) pins the material calculation at plan creation time.
- The material mapping is **live**, not snapshotted. A later master-data change can change a historical revision's live context.
- The UI must label revision engineering values as historical and material mapping/BOM as current master data (IPM-034 §2).
- The readiness packet (IPM-043) shows `material_requirements` as `historical_evidence` (from the snapshot) or `unresolved` (if snapshot missing).
- **No foreign key** on `material_mapping_id` because `part_material_map` is runtime-DDL-created with no migration-owned organization contract.

### 2.5 What is already available to planners and preparation operators

| Surface | Material information | Evidence |
|---|---|---|
| **InjectionMolding revision workspace** | Full material context: mapping status, material summary, calculation, BOM reference, discrepancies | `MoldRevisionController::index()` → `MoldMaterialContextService::forRevision()` |
| **ProductionPlans readiness packet** | Material requirements state only (`historical_evidence`/`unresolved`/`unavailable`) | `ProductionPlanReadinessProjectionService::materialEvidence()` |
| **MaterialManagement dashboard** | Material master, stock, receipts, coverage, planning, orders, capacity, cost | `MaterialManagementController::dashboard()` |
| **MaterialManagement planning** | Material planning view | `/apps/manufacturing/materials/planning` |
| **MaterialManagement coverage** | Coverage analysis | `/apps/manufacturing/materials/coverage` |
| **BOM** | BOM/recipes | `/apps/manufacturing/bom` |
| **Procurement demand** | Generated material demands | `mfg_procurement_demands` via `UpstreamSupplyGenerationService` |
| **Procurement continuity** | Per-demand linkage to Procurement requests | OH-OPS-BUSINESS-CONTINUITY-01 (20/20) |

### 2.6 Can an authorized operator reach material evidence from the production plan?

**No.** The ProductionPlans detail surface shows the readiness packet with `material_requirements` state, but not the actual quantities, material identity, BOM reference, or discrepancies. The planner must navigate to the InjectionMolding revision workspace and manually select the mold to see material context. There is no direct link from the production plan to the material requirements.

### 2.7 How material shortfall relates to Procurement demands

- `UpstreamSupplyGenerationService` generates `mfg_procurement_demands` from material shortfalls.
- Procurement can intake these demands into purchase requests with exact source attribution (`source_app='manufacturing'`, `source_ref_id=<demand id>`).
- Organization stamping and idempotency are enforced on intake.
- OH-OPS-BUSINESS-CONTINUITY-01 provides per-demand linkage visibility on the administrative Demand Workspace.

### 2.8 Unnecessary manual searching or re-entry

- **Manual mold selection required:** To see material requirements, the planner must navigate to InjectionMolding revision workspace and select the mold. The production plan already has the pinned revision ID but doesn't link to the material context.
- **No per-plan material view:** MaterialManagement planning/coverage surfaces are global, not per-plan.
- **No material requirement display on ProductionPlans:** The readiness packet only shows state, not quantities.

### 2.9 Genuine authority dependencies vs. incomplete implementation

| Gap | Type | Evidence |
|---|---|---|
| Material requirements not displayed on ProductionPlans detail | **Incomplete implementation** | Data exists in `ipm_calculation_snapshot`; readiness packet only shows state |
| No direct link from production plan to material context | **Incomplete implementation** | Navigation gap, no authority needed |
| Cross-organization material-master ownership unresolved | **Authority dependency** | `materials` and `part_material_map` have no organization column (IPM-034 §6) |
| No inventory quantity read or displayed | **Authority dependency** | No inventory-read authority contract exists |
| No material reservation or issuance | **Authority dependency** | No reservation/issue authority |
| No stock movement against production plans | **Authority dependency** | No material movement authority |
| Material mapping is live, not snapshotted | **Design decision** | IPM-034 §2: live reference, no FK (runtime-DDL table) |

---

## 3. Stage-by-stage functional completeness (material preparation focus)

| Step | Implemented? | Operationally usable? | Blocker |
|---|---|---|---|
| Material identity (part_material_map) | Yes | Partially (global ownership unverified) | Cross-org material-master authority |
| Material specifications (revision-owned) | Yes | Yes (read-only, org-scoped) | None |
| BOM reference | Yes | Yes (read-only) | None |
| Material requirement calculation | Yes | Yes (deterministic, pinned) | None |
| Material requirement display on production plan | **No** (state only) | **No** | Incomplete implementation |
| Material requirement display on revision workspace | Yes | Yes | None |
| Material shortfall → Procurement demand | Yes | Yes (admin surface) | None |
| Demand → Procurement request linkage | Yes | Yes (admin surface) | None |
| Material availability/stock | Yes (MaterialManagement) | Partially (no per-plan view) | No per-plan material surface |
| Material reservation/issue/consumption | No | No | Authority dependency |

---

## 4. Missing integrations and genuine operational gaps

### Genuine implementation gaps (independently eligible)

1. **Material requirement state displayed but quantities not persisted.** The readiness packet shows `material_requirements` state (`historical_evidence`/`unresolved`/`unavailable`). The pinned `ipm_calculation_snapshot` contains `material_requirement.status = unresolved` (reason: `material_master_and_inventory_authority_not_integrated`). Actual material quantities are computed live from the revision's material mapping via `MoldMaterialContextService`, which requires live material-master access. Displaying quantities from the snapshot is not supported by the persisted contract. Recorded as a HOLD pending reconciliation of material-master ownership and historical calculation provenance.

2. **No direct link from production plan to material context.** A planner viewing a production plan cannot navigate to the material requirements for that plan's pinned revision without manually selecting the mold in the InjectionMolding workspace.

3. **No per-plan material requirement view.** MaterialManagement planning/coverage surfaces are global, not per-plan. A planner cannot see material requirements scoped to a specific production plan.

### Authority dependencies (not independently eligible)

4. **Cross-organization material-master ownership.** `materials` and `part_material_map` have no organization column. No organization is inferred. Requires an approved migration-owned organization contract.

5. **Inventory quantity read authority.** No inventory-read authority contract exists. MaterialManagement shows stock but it's not integrated with production plans.

6. **Material reservation/issue/consumption.** No reservation, issue, or consumption authority exists. Operational material movement is explicitly out of scope.

---

## 5. DEV/MISC/REV classification

### DEV — Missing business functionality or operational integration (independently eligible)

| Item | Description | Status | Dependencies |
|---|---|---|---|
| Material requirement display on ProductionPlans detail | Show pinned gross/net material, regrind split, BOM reference, discrepancies from `ipm_calculation_snapshot` | **Not implemented** | None — data exists in pinned snapshot |
| Direct link from production plan to material context | Navigation from plan to existing InjectionMolding material context or MaterialManagement planning | **Not implemented** | None — surfaces exist |
| Per-plan material requirement view | Bounded material requirement display scoped to a production plan | **Not implemented** | None — data exists in pinned snapshot |

### DEV — Decision-gated (Owner approval required)

| Item | Description | Gate |
|---|---|---|
| Cross-org material-master ownership | Add organization column to `materials`/`part_material_map` | Owner-approved migration contract |
| Inventory-read authority | Read authority for inventory quantities | Owner-approved inventory-read contract |
| Material reservation/issue/consumption | Operational material movement | Owner-approved material movement authority |

### MISC — Defects, maintenance, technical debt

| Item | Description |
|---|---|
| Material mapping is live, not snapshotted | A later master-data change can change a historical revision's live context. UI must label as current master data. |
| No FK on `material_mapping_id` | Referenced table is runtime-DDL-created with no migration-owned org contract |

### REV — Independent verification and qualification

| Item | Description | Status |
|---|---|---|
| IPM-034 disposable qualification | Governed disposable material/BOM qualification | Complete (55/55) |
| IPM-034 controller acceptance | IPM-029 authenticated controller acceptance | Complete (50/50) |
| IPM-034 database-free probe | Material/BOM probe | Complete (44/44) |

---

## 6. Owner decision dependencies and HOLD release conditions

### New HOLDs identified

| HOLD | Scope | Release condition | Decision-maker |
|---|---|---|---|
| Cross-org material-master ownership | Add `organization_id` to `materials` and `part_material_map` | Owner-approved migration contract | Manufacturing + Platform Owners |
| Inventory-read authority | Read authority for inventory quantities against production plans | Owner-approved inventory-read contract | Manufacturing Owner |
| Material movement authority | Reservation, issue, consumption, adjustment against production plans | Owner-approved material movement authority | Manufacturing Owner |

### Existing HOLDs (unchanged)

All 7 previously recorded HOLDs remain in effect (OH-MFG-POSTING-AUTHORITY-01, OH-MFG-DISPATCH-MUTATION-01, IPM-027 activation, IPM-033+ qualification, OH-PROC-MUTATION-AUTHORITY-01, SBAIO D-01–D-04, Leader authority 12 decisions).

---

## 7. Recommended next IPM functional increment

### Recommendation: Bounded material requirement display on ProductionPlans detail

**Factory problem:** A planner viewing a production plan cannot see the material requirements (gross/net material quantity, regrind split, BOM reference, discrepancies) without navigating to the InjectionMolding revision workspace and manually selecting the mold. The readiness packet shows the state (`historical_evidence`/`unresolved`) but not the values. This forces manual cross-application searching.

**What already works:**
- IPM-034 deterministic material requirement calculation (combined/decomposed modes)
- Pinned `ipm_calculation_snapshot` on ProductionPlans (contains `material_requirement` with gross/net/regrind/discrepancies)
- IPM-043 readiness packet shows material_requirements state
- MaterialManagement planning/coverage surfaces exist
- MoldMaterialContextService computes material context from revision + mapping
- Procurement demand generation and linkage (OH-OPS-BUSINESS-CONTINUITY-01)

**Recommended disposition: Record as decision-gated HOLD (no implementation).**

The canonical snapshot writer (`InjectionMoldingPlanAdmissionService::buildPinnedFields()`) persists `material_requirement.status = unresolved` with reason `material_master_and_inventory_authority_not_integrated`. It does not persist material quantities. Material quantities are computed live from the revision's material mapping via `MoldMaterialContextService`, which requires live material-master access (an authority dependency, not an independently eligible implementation).

No independently eligible implementation exists for material quantity display under current contracts. The existing readiness packet correctly shows `unresolved` state.

**Recommended technical method:**
1. Extend the existing IPM-043 readiness packet (or ProductionPlans detail/edit view) to display the pinned material requirement from `ipm_calculation_snapshot`:
   - Gross material quantity (with UOM)
   - Net material quantity
   - Regrind split (if available)
   - BOM reference (latest released BOM identity + bounded lines)
   - Discrepancies (single-line differences, multi-line BOM, mapping vs. part-weight)
   - Label as "historical engineering reference" (live mapping, not snapshotted)
2. Add a direct link to the existing MaterialManagement planning surface (`/apps/manufacturing/materials/planning`) for operational action.
3. No new routes, permissions, or schema changes. Read-only display of existing pinned data.
4. No inventory quantities, reservation, issue, or consumption — those are authority dependencies.

**Alternatives considered:**
- **Navigation link only** (no quantity display): Lower value; planner still can't see quantities without navigating.
- **Per-plan material management surface:** Would duplicate MaterialManagement; violates no-duplicate-source-of-truth.
- **Live material calculation on plan detail:** Would require loading the mold, revision, mapping, and BOM — more DB reads. The pinned snapshot already has the calculation. Better to display pinned data.
- **Material requirement on operator surface:** Not needed; material preparation is a planning function, not an operator function.

**Applicable actor and record admission:**
- Planner (admin, `manufacturing.view` or `manufacturing.manage`)
- Existing ProductionPlan record admission (organization membership + plan ownership)
- No new permission

**Expected files:**
- `apps/Manufacturing/modules/ProductionPlans/Views/edit.php` (material requirement section in readiness packet area)
- `apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php` (extend material evidence to include quantities from snapshot)
- `apps/Manufacturing/modules/ProductionPlans/Resources/lang/{en,ja,ne}.php` (labels)
- New probe: `apps/Manufacturing/modules/ProductionPlans/Tests/probe_material_requirement_display.php`

**Verification criteria:**
- Database-free probe for snapshot field extraction, display gating, null handling, unit preservation
- Existing IPM-036, IPM-043, readiness regressions pass
- Architecture gates, deletion gates, PHP lint, diff hygiene
- No mutation, no inventory read, no procurement trigger

**Owner-dependent requirement:** None for the read-only display. Cross-org material-master ownership and inventory-read authority remain separate HOLDs.

---

## Summary

The material preparation workflow is **substantially implemented at the calculation level** (IPM-034) but has a **genuine implementation gap**: the pinned material requirement quantities are not displayed on the production plan detail surface. The data exists in the immutable `ipm_calculation_snapshot` but is only surfaced as a state label (`historical_evidence`/`unresolved`).

The recommended next increment is a **bounded material requirement display on the ProductionPlans detail surface** — showing gross/net material, regrind split, BOM reference, and discrepancies from the pinned snapshot, with a direct link to the existing MaterialManagement planning surface. This is read-only, uses existing pinned data, no new authority, no schema changes, no Owner decision required. It is the material equivalent of the setup evidence display (already implemented for mold revision engineering parameters).

No code, schema, migration, configuration, or runtime changes were made during this investigation.
No database access, sensitive-data operations, activation, or deployment occurred.
No commits, pushes, branch changes, stash operations, or destructive Git commands were executed.
Core, Auth, and ACL were not modified.
EOF
echo "Report written."