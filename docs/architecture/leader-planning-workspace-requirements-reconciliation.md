# Leader and Management Workspace Requirements Reconciliation

**Assignment:** OH-MFG-LEADER-PLANNING-WORKSPACE-01
**Date:** 2026-12-24
**Baseline:** `5e0ae91f`
**Source:** Owner's twelve documented Leader and Management Workspace requirements (LP-R01…LP-R12)

This record maps each Owner requirement to existing repository capabilities. It
is an evidence map, not a new authority model. Status vocabulary:

- **Delivered** — the capability exists and is reachable in an authorized workspace.
- **Partial** — a real mechanism exists, but a required part is missing or not integrated.
- **Missing** — no owning mechanism exists yet.
- **Authority-dependent** — implementation is blocked on an Owner/contract decision.

## Production follow-up panel review

Reviewed commit `ab398ac6` and the current owner surfaces:

| Aspect | Verdict | Evidence |
|---|---|---|
| Leader access | PASS | Panel renders on `/apps/manufacturing/production-plans`, which is gated by `Auth::requireRouteAccess('/production-plans')` (`apps/Manufacturing/Routes/production_plans.php`); service wired in `apps/Manufacturing/Controllers/ProductionPlansController.php`. |
| Organization scope | PASS | `ProductionPlanRecordAdmissionService::indexOrganizationPredicate()` admits NULL-owned ordinary plans plus eligible member organizations and fails closed to legacy-only when membership evidence is not `ok`. |
| Assignment scope | PASS | `ProductionPlanFollowUpService::assignmentScope()` applies machine/Part scope from the Platform user context; denied `-1` scope returns an empty queue. |
| Workflow action parity | PASS | Actions come from `WorkflowPolicy::canTransitionApproval()`; supervisory actions are hidden for `app_user`, matching the controller's authority gate. Links are read-only to the canonical edit route. |
| Queue filtering | PASS | Includes plans with an available action or submitted/rejected/reopened workflow or approval state. |
| Bounds | PASS | Default 20, maximum 50 (`ProductionPlanFollowUpService::DEFAULT_LIMIT/MAX_LIMIT`). |
| Pre-filter retrieval limit | **MATERIAL LIMITATION** | The query reads `LIMIT ($limit * 3)` ordered by `plan_date ASC, id ASC`, then filters in PHP. A plan needing follow-up can be excluded when many non-attention plans sort before it; this disproportionately affects recent plans. Documented for a bounded correction (push the attention predicate into SQL) rather than changed in this review-only assignment. |

Governed qualification: `leader-plan-intake` 98 passed, 0 failed
(`SUITE PASS cleanup=true installed_service_preserved=true`).

## Requirement matrix

| ID | Requirement | Status | Existing capability / evidence | Remaining dependency |
|---|---|---|---|---|
| LP-R01 | Interactive departmental leader planning, management and follow-up | **Partial** | Leader dashboards and workboards (`apps/Manufacturing/Routes/role_dashboards.php`, `workboards.php`); operator plan create/status/record (`apps/Shell/routes.php`, `apps/Shell/Views/operator/production.php`); assembly/QC plan create and status (`/u/processing`); dispatch create/release (`/u/fulfillment`); follow-up panel (`ProductionPlanFollowUpService`). | Production leaders cannot edit plan fields (admin-only in `ProductionPlansController::canEditPlan()`); production/assembly supervisory approval is held by `manufacturing_approval`; assembly workboard is a redirect. Authority decisions required. |
| LP-R02 | Demand-driven planning from orders, QC/Assembly demand, production pressure, due dates, buffer days | **Partial** | Demands, Daily Orders, Coverage modules and routes; leader dashboards summarize open demand and delays. | No unified due-date/buffer-day recommended-plan surface; buffer-day policy is not defined in Manufacturing. |
| LP-R03 | Compare usable stock, WIP and current/future supply | **Partial** | Coverage module; production queue actuals; material planning map. | Inventory authority is unavailable in readiness (`inventory_authority_not_available`); no single stock/WIP/supply comparison workspace. |
| LP-R04 | Material requirements, shortages and purchase planning | **Partial** | MaterialManagement, BOM reads, MaterialContext services; Procurement app owns purchasing. | Manufacturing does not own purchase planning; inventory authority and cross-app material request continuity remain unresolved. |
| LP-R05 | Part–Machine mapping, tooling compatibility, operational availability, feasible capacity | **Partial** | `PartMachineEligibilityReadService`, `MachineEvidenceReadService`, `MoldMachineCompatibilityEvidenceService`, `MachineAvailabilityReadService` (IPM-045), machine specs and `capacity_per_hour`. | Shared machine catalog authority and capacity/staffing integration remain unresolved; availability is operational evidence only. |
| LP-R06 | Workforce planning by process, skill and availability, including 1 worker : 3 machines and 2 workers : 1 machine | **Missing** | SBAIO owns personnel, attendance and schedules; Manufacturing has no workforce planning seam or ratio authority. | Owner decision on staffing authority and assignment model; SBAIO integration. |
| LP-R07 | Explainable, constraint-aware recommended plans and alternatives | **Missing** | `ProductionPlanReadinessProjectionService` explains constraints but makes no recommendation or alternative. | A recommendation contract and constraint model are needed; no optimizer exists. |
| LP-R08 | Controlled replanning after machine failure, workforce insufficiency or material disruption | **Partial** | Plan edit/reopen/transition workflow; `MachineOperationalStateService` interventions; readiness reports unavailable resources. | No trigger that turns an operational event into a replanning case; workforce and material disruption signals are not integrated. |
| LP-R09 | Integrated authenticated operational acceptance | **Authority-dependent** | Service/database qualification is extensive; the IPM-023 route pattern exists. | Authenticated HTTP acceptance is Owner-held (`docs/active/owner-hold-authenticated-runtime-verification.md`); the Shell POST harness needs a persisted assignment-scope fixture. |
| LP-R10 | Critical alerts to assigned leaders for uncovered future demand and unsafe pressure | **Partial** | Leader dashboard KPI cards (delays, shortages, blocked rows), notification service. | No leader-targeted critical-alert contract for future demand coverage or unsafe production pressure; no escalation policy. |
| LP-R11 | Plan-change recommendations with final decisions by the responsible authorized person or higher authority | **Partial** | Workflow submit/approve/reject/reopen with authority split; approval inbox for authorized approvers. | No plan-change recommendation object or traceable decision record beyond generic workflow events; authority matrix is split across profiles. |
| LP-R12 | Manufacturing Management Workspace for higher-authority roles | **Partial** | `RoleDashboardsController` app/platform admin dashboards, governance inbox, stage board, coverage, production plans, dispatch ops. | No single management workspace organized around coverage, cross-department planning, priorities, plan changes and escalation decisions; pieces live on separate routes. |

## Summary

- Delivered: none of the twelve in full.
- Partial: LP-R01, LP-R02, LP-R03, LP-R04, LP-R05, LP-R08, LP-R10, LP-R11, LP-R12.
- Missing: LP-R06, LP-R07.
- Authority-dependent: LP-R09.

No duplicate planning system, optimizer, or new authority was introduced by
this reconciliation.

## Recommended first independently executable increment

**Demand, stock, supply and priority comparison for the leader planning workspace (advances LP-R02 and LP-R03).**

Operational value: leaders currently see demand counts and coverage separately
from WIP and supply. A single read-only comparison would show, per Product, open
demand, usable stock, WIP, posted supply and due-date pressure, with an explicit
`unavailable` state for authorities that do not exist yet.

Proposed method: extend the existing Coverage/Material planning reads into one
bounded projection service (no new tables, no optimizer) and render it in the
existing production leader workspace. It would reuse `daily_orders`,
`production_plans`/`production_entries`, the material planning map and the
existing organization/assignment admission. Buffer days, future supply beyond
posted entries, and purchase planning stay explicitly unresolved until their
authorities are decided. Acceptance would be governed-probe based with
organization isolation, unavailable-authority states and no plan mutation.

## M3 proposal — material availability and purchase-planning support (read-only investigation)

**Authorities to reuse (no new subsystem):**

| Concern | Existing authority | Evidence |
|---|---|---|
| Material requirements per Product | `MoldMaterialContextService` + `MaterialMappingReadService` (organization-scoped mapping reads); `BomReadService::forProduct()` released BOM lines | `apps/Manufacturing/modules/InjectionMolding/Services/MoldMaterialContextService.php`, `apps/Manufacturing/modules/MaterialManagement/Services/MaterialMappingReadService.php`, `apps/Manufacturing/modules/Bom/BomReadService.php` |
| Stock balances | MaterialManagement stock reads (`MaterialManagementService`, `MaterialSchemaService`) — balance evidence only, never mutated | `apps/Manufacturing/modules/MaterialManagement/Services/` |
| Outstanding purchase orders / expected receipts | Procurement purchase orders with organization ownership (`20261031_000002_add_purchase_order_organization_ownership.sql`) | `apps/Procurement/` |

**Proposed bounded increment:** a read-only `MaterialAvailabilityComparisonService` in Manufacturing composing, per Product, the existing BOM/material requirement for open demand, the recorded stock balance, and outstanding PO/receipt evidence as separate lanes. No purchasing action, allocation, reservation or net-requirement invention: lanes without an admitted read stay `unavailable`.

**Acceptance criteria (for agreement):**

- M3-AC1: requirement lane uses only released BOM / organization-scoped material mappings; foreign Products excluded.
- M3-AC2: stock lane reports the recorded balance with source and as-of; absent balance is `unavailable`, never zero.
- M3-AC3: outstanding PO lane never summed into stock; expected receipts remain descriptive with their PO status.
- M3-AC4: no business-record mutation; governed probe proves counts unchanged.
- M3-AC5: organization isolation and assignment scope identical to M2; incomplete scans disclosed.
- M3-AC6: IPM-036/043/044A regressions and architecture gates pass unchanged.

**Dependencies:** Procurement cross-app read admission for Manufacturing (Owner decision); BOM released-version selection policy; unit authority (kg vs pcs) per material.

## M4B2 investigation — workforce capacity (read-only)

**Existing SBAIO authorities found:**

| Concern | Authority | Evidence |
|---|---|---|
| Personnel master | SBAIO Staff module (`sbaio_staff`) | `apps/SBAIO/modules/Staff/install.php`, `Controllers/StaffController.php` |
| Shifts / templates | SBAIO Schedules (`sbaio_schedule_templates`) | `apps/SBAIO/modules/Schedules/install.php` |
| Assignments | SBAIO schedule assignments (`sbaio_schedule_assignments`) | `apps/SBAIO/modules/Schedules/install.php` |
| Attendance | SBAIO Attendance (`sbaio_attendance_daily`) | `apps/SBAIO/modules/Attendance/install.php` |
| Skills | No skill authority found in SBAIO modules (no skill tables/services) | repository search 2026-12-24 |

**Smallest practical M4B2 contract (proposed, not implemented):**

- A read-only SBAIO-owned `StaffingEvidenceReadService` seam returning, per
  Manufacturing machine/process and date window: assigned personnel ids,
  shift windows, attendance-derived presence, and explicit `unavailable`
  reasons when evidence is absent. Manufacturing consumes it read-only.
- Variable ratios are evidence, not arithmetic: 1 worker : up to 3 machines
  is supported when assignment rows link one person to several machines;
  2 workers : 1 machine only when assignment rows (or a recorded
  `operators_per_machine` assumption) state it. No fractional staffing is
  invented and no ratio is inferred from headcount alone.
- Skills remain `unavailable` until an SBAIO skill authority exists.

**Authority gaps requiring Owner decisions:**

1. SBAIO→Manufacturing cross-app read admission for personnel evidence.
2. Skill taxonomy ownership (SBAIO vs Manufacturing process).
3. Concurrent-machine assignment semantics (one worker, simultaneous
   machines vs sequential coverage) and shift-window timezone.
4. Whether attendance authorizes planning evidence or is HR-only.

## M5A future-demand coverage investigation

Existing dated evidence can support a trustworthy coverage assessment without
double counting, if each quantity keeps its own authority:

| Lane | Authority | Rule |
|---|---|---|
| Confirmed recorded shortage | `daily_orders.shortage_qty` (per-order, recalculated rows only) | Sum over open recalculated orders; uncalculated rows make it incomplete |
| Demand by date | `daily_orders` required dates + `mfg_part_demands` | Bucketed overdue / in-window / later / undated (M2) |
| Planned supply intention | `production_plans.planned_qty` | Intention only; never added to demand or actuals |
| Posted supply | Posted `production_entries.good_qty` | Actuals only; never added to plans |
| QC / Assembly demand | `mfg_part_demands` types | Effective approved ?? adjusted ?? system |
| Projected coverage | Derived | Only under explicit recorded assumptions (available hours, staffing); otherwise `cannot be determined` |

**Smallest trustworthy next increment (M5B):** an `unsupported_future_demand`
recommendation kind in the existing recommendation service — for each Product,
compare overdue + in-window demand buckets against recorded shortage evidence
and planned intentions, emitting `attention` when recorded shortage covers the
bucket and `investigation` when coverage evidence is incomplete. Notification
to assigned leaders reuses the existing notification service surface only after
the alert contract (LP-R10) is agreed; replanning (LP-R08) remains a separate
human-decision workflow.

## M5B critical-alert and controlled-replanning contract (proposal only)

**Recipient resolution:** assigned leaders are resolved from the existing
assignment scope (machine/Product scope + organization membership) for the
affected Product/plan. No new notification subsystem: delivery reuses the
existing Base notification surface, and undeliverable recipients fail closed
to the leader workspace panel only.

**Alert lifecycle (proposed states, not implemented):**
`raised -> acknowledged -> resolved | escalated`. Severity mirrors the
recommendation severities (critical / attention / investigation); unknown
evidence can only raise `investigation`.

**Duplicate suppression:** one open alert per (kind, plan_id or product_id,
evidence fingerprint). Re-raising with identical evidence updates
`last_seen_at` instead of creating a duplicate.

**Acknowledgment / resolution:** acknowledgment records actor and timestamp
through the existing audit-log mechanism; resolution requires the underlying
evidence to clear (shortage recalculated to zero, disruption closed,
incompatibility superseded) or an authorized override with a recorded reason.

**Escalation:** unacknowledged critical alerts escalate to `manufacturing_approval`
/ app-admin holders after an Owner-agreed window; escalation never changes
plan state.

**Controlled replanning:** a replanning recommendation may link to existing
plan edit/transition surfaces only. Applying a change revalidates identity,
organization, assignment scope and workflow authority at submit time
(existing `WorkflowTransitionEngine`), records the decision through the
existing workflow/audit events, and keeps final authority with the
responsible authorized person or higher authority (LP-R11).

**LP status after M5B:** LP-R07 partial (explainable recommendations with
constraints, no optimizer), LP-R08 partial (replanning review options
surfaced; application remains human workflow), LP-R10 partial (risk kinds
surfaced in-workspace; persisted alerts pending this contract), LP-R11
partial (decisions remain in existing workflow; recommendation-to-decision
traceability pending the alert contract).
