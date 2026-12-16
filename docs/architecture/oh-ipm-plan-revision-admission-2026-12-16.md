# OH-IPM-PLAN-REVISION-ADMISSION-01 — Investigation Report

**Date:** 2026-12-16
**Mode:** Read-only technical investigation
**Status:** Investigation complete; implementation attempted, rejected, and forward-reverted (2026-12-16). **Re-attempted 2026-12-17:** locally implemented and uncommitted; publication pending Planner review; database-backed and authenticated browser qualification deferred. Current delivery record: `engineering/Manufacturing/work.md`.
**Assignment:** OH-IPM-PLAN-REVISION-ADMISSION-01

---

## 1. Repository identity and assignment continuity

| Item | Value |
|---|---|
| Branch | `main` |
| HEAD | `a37759af956c2b8696bbf0905ab73e04cc4d02f3` |
| origin/main | `a37759af956c2b8696bbf0905ab73e04cc4d02f3` |
| Relationship | HEAD == origin/main (clean) |
| Working tree | Clean — no modified or untracked files |
| Stashes | `stash@{0}` (`OH-OPS-A7-reviewed-2026-12-09`), `stash@{1}` (`stashed-unrelated-session-c-d-artifacts`) — both preserved |

### Reconciliation of previous investigations

- **IPM-028 roadmap:** Canonical Manufacturing dependency sequence. Mold revision lifecycle is upstream of production planning.
- **IPM-029 (Mold revision draft mutation):** Complete (45/45 disposable). Draft create/edit with server-assigned numbering, transaction safety.
- **IPM-030 (Mold revision release/supersession):** Complete. Release, atomic supersession, superseded archival.
- **IPM-031 (Revision workspace navigation):** Complete. Organization-scoped revision workspace.
- **IPM-036 (ProductionPlans revision pin):** Complete at source level. Opt-in pinning via `InjectionMoldingPlanAdmissionService::admit()`. Immutable snapshots.
- **IPM-043 (Production control readiness boundary):** Complete at source level. Read-only readiness packet. Material requirements `unresolved` (no live enrichment).
- **OH-IPM-DEMAND-PLAN-CONTINUITY-01:** Implementation rejected and forward-reverted. Investigation document corrected. No runtime changes remain.
- **OH-IPM-MATERIAL-PREPARATION-CONTINUITY-01:** Material requirement state displayed; quantities decision-gated. Complete at source level.
- **OH-IPM-PACKING-ASSIST-01:** Restored (forward-revert). Packing assistance undelivered.

---

## 2. Actual registered routes and owning controllers

### Production Plans routes (apps/Manufacturing/Routes/production_plans.php)

| Route | Method | Controller | Purpose |
|---|---|---|---|
| `/apps/manufacturing/production-plans` | GET | `ProductionPlansController::index()` | List plans |
| `/apps/manufacturing/production-plans/add` | GET | `ProductionPlansController::addForm()` | Create form |
| `/apps/manufacturing/production-plans/add` | POST | `ProductionPlansController::create()` | Create plan |
| `/apps/manufacturing/production-plans/start-draft` | POST | `ProductionPlansController::createDraft()` | Create draft from coverage |
| `/apps/manufacturing/production-plans/edit` | GET | `ProductionPlansController::editForm()` | Edit form |
| `/apps/manufacturing/production-plans/edit` | POST | `ProductionPlansController::update()` | Update plan |
| `/apps/manufacturing/production-plans/approval-action` | POST | `ProductionPlansController::approvalAction()` | Workflow transitions |
| `/apps/manufacturing/production-plans/delete` | POST | `ProductionPlansController::delete()` | Delete plan |
| `/apps/manufacturing/production-plans/print-pdf` | GET | `ProductionPlansController::printPdf()` | PDF export |
| `/apps/manufacturing/production-plans/edit?id=X` | GET | `ProductionPlansController::editForm()` | Edit specific plan |

### InjectionMolding routes (apps/Manufacturing/modules/InjectionMolding/routes.php)

| Route | Method | Controller | Purpose |
|---|---|---|---|
| `/apps/manufacturing/injection-molding/revisions` | GET | `MoldRevisionController::index()` | List revisions |
| `/apps/manufacturing/injection-molding/revisions/new` | GET | `MoldRevisionController::createForm()` | Create form |
| `/apps/manufacturing/injection-molding/revisions/new` | POST | `MoldRevisionController::create()` | Create revision |
| `/apps/manufacturing/injection-molding/revisions/edit` | GET | `MoldRevisionController::editForm()` | Edit form |
| `/apps/manufacturing/injection-molding/revisions/edit` | POST | `MoldRevisionController::update()` | Update revision |
| `/apps/manufacturing/injection-molding/revisions/release` | POST | `MoldRevisionController::release()` | Release revision |
| `/apps/manufacturing/injection-molding/revisions/archive` | POST | `MoldRevisionController::archive()` | Archive revision |

**Key finding:** There is NO route that links plan creation to revision selection. The two surfaces are completely separate.

### Views rendered

| Route | View rendered | Owner |
|---|---|---|
| `/production-plans/add` | `manufacturing::production_plans/add.php` | ProductionPlans module |
| `/production-plans/edit` | `manufacturing::production_plans/edit.php` | ProductionPlans module |
| `/injection-molding/revisions` | `InjectionMolding::index.php` | InjectionMolding module |
| `/injection-molding/revisions/new` | `InjectionMolding::create.php` (or similar) | InjectionMolding module |

**Key finding:** The add form does NOT display mold revision selection. The edit form does NOT display mold revision selection (only the readiness packet shows revision identity as read-only).

---

## 3. Authoritative production plan creation service

### ProductionPlanService::create()

The `create()` method in `ProductionPlansController` calls `ProductionPlanService::create($data, $context)`. This creates a plan with the standard fields (plan_date, machine_id, product_id, planned_qty, etc.). It does NOT accept mold_id or mold_revision_id. These fields are added later via `update()` or `createDraft()`.

### ProductionPlanService::createDraft()

The `createDraft()` method creates a plan from a daily order context. It auto-resolves the machine from the part-machine map. It does NOT include mold revision.

### InjectionMoldingPlanAdmissionService::admit()

This is the revision admission seam. It:
1. Requires organization_id, mold_id, revision_id, product_id, entityContext
2. Validates organization membership
3. Reads the revision via MoldRevisionReadService (requires released status + released_at + released_by)
4. Validates identity agreement (revision.product_id == productId, revision.mold_id == moldId, revision.organization_id == organizationId)
5. Computes production requirements and material context
6. Returns pinned fields (organization_id, mold_revision_id, mold_id, mold_revision_no, ipm_revision_released_at, ipm_revision_released_by_user_id, ipm_contract_version, ipm_engineering_snapshot, ipm_assumptions_snapshot, ipm_calculation_snapshot)

**Key finding:** `admit()` requires ALL identities upfront. There's no incremental admission. The caller must provide mold_id, revision_id, product_id, organization_id, and entityContext. These are then validated against the revision's own identities.

---

## 4. Can an authorized planner select a released mold revision during manual plan creation?

**No.** The current manual plan creation flow (`addForm` → `create`) does not:
- Accept mold_id or mold_revision_id in the input
- Display a mold revision selector
- Call `InjectionMoldingPlanAdmissionService::admit()`

The `create()` method creates a plan with standard fields only. Mold revision pinning is available only through `createDraft()` (which doesn't include revision) or through a hypothetical flow that calls `admit()` after plan creation (which would require a separate update).

The `update()` method (edit) does not accept mold/revision params either. The `ipm_mold_id` and `ipm_mold_revision_id` fields are set only through `admit()` which is not called from any controller.

**Verdict:** Creation-time revision selection is **not currently possible** through any UI surface. The admission seam exists but is not wired to any controller or view.

---

## 5. Does an existing revision workspace provide a supported plan-creation entry point?

**No.** The MoldRevisionController provides:
- List revisions (`index`)
- Create form (`createForm`)
- Edit form (`editForm`)
- Create (`create`)
- Update (`update`)
- Release (`release`)
- Archive (`archive`)

There is no "create plan from this revision" link or action. The revision workspace is a standalone engineering surface that doesn't connect to production planning.

**Verdict:** The revision workspace is **disconnected** from production planning. No supported entry point exists.

---

## 6. Can creation-time revision selection be completed using existing contracts?

**Partially.** The `InjectionMoldingPlanAdmissionService::admit()` contract exists and validates all required identities. But:

1. **No UI to select a revision:** The planner would need to select a mold and revision, which requires browsing the revision workspace. There's no dropdown or selector on the plan creation form.

2. **No controller wiring:** No controller calls `admit()` during plan creation. The `create()` method doesn't accept mold/revision params.

3. **No "select revision for existing plan" flow:** The `update()` method doesn't accept mold/revision params. Once a plan is created without a revision, there's no way to pin one later.

4. **Organization context:** The `admit()` method requires an `OrganizationMembershipContext` which is resolved from the authenticated user. This is available during plan creation (the user is authenticated). So this part is feasible.

5. **Machine selection:** The `admit()` method doesn't validate machine compatibility. That's a separate concern (IPM-032/044A). The plan's `machine_id` is set independently.

**Verdict:** The admission contract **exists and is complete** for validating a revision pin. But it is **not wired to any UI or controller**. Creation-time revision selection would require:
- A mold/revision selector on the plan creation form (or a separate "pin revision" action on the edit form)
- Controller wiring to call `admit()` with the selected identities
- A way to handle the case where the planner doesn't want to pin a revision (optional pinning)

---

## 7. Missing operational steps, ranked by factory value

### Rank 1: Mold revision selector on plan edit form (independently eligible, highest value)

**Factory problem:** A planner who has created a production plan cannot pin a mold revision to it. The IPM admission seam exists but is not wired to any UI. The planner must separately navigate to the revision workspace, but there's no way to connect a revision to a plan.

**What already works:**
- `InjectionMoldingPlanAdmissionService::admit()` validates and pins revisions
- `MoldRevisionReadService` provides organization-scoped revision reads
- `MoldRevisionController` provides list/create/edit/release/archive
- `ProductionPlansController::editForm()` loads the plan and passes it to the view
- `ProductionPlanRecordAdmissionService` provides record-level admission

**Demonstrated missing step:** No UI to select a mold revision for an existing plan. No controller calls `admit()`. No "pin revision" action.

**Recommended:** Add a bounded "Pin Mold Revision" section to the existing ProductionPlans edit view. When the plan has no pinned revision (`mold_revision_id` is null/0), show a mold/revision selector. On submit, call `InjectionMoldingPlanAdmissionService::admit()` with the selected identities. Display the pinned revision's engineering snapshot after pinning. This reuses the existing admission contract without new authority.

**Alternatives:**
- **Creation-time selector on add form:** More complex (requires all identities upfront). The edit-form approach is simpler because the plan already exists.
- **Separate "pin revision" page:** Unnecessary; the edit form already has the plan context.

### Rank 2: Auto-machine resolution in manual plan creation (small scope, independently eligible)

**Factory problem:** The manual `addForm()` requires manual machine selection. But `createDraft()` auto-resolves the machine from the part-machine map. The manual form could do the same when only one machine is mapped.

**What already works:**
- `resolveDraftMachineId($productId)` in `createDraft`
- `machines` list passed to `addForm()`

**Demonstrated missing step:** The manual form doesn't auto-select the machine even when only one is mapped.

**Recommended:** Add auto-machine-selection to `addForm()` when a single machine is mapped to the product (reusing `resolveDraftMachineId`). This is a small bounded change. Note: the task says "Do not reuse resolveDraftMachineId as an automatic machine eligibility decision" — so this would need to be a separate, clearly-labeled suggestion, not an automatic selection.

Actually, re-reading the task: "Do not reuse `resolveDraftMachineId()` as an automatic machine eligibility decision. Historical usage and active mappings do not establish availability, compatibility or authorization."

So auto-machine resolution is NOT recommended. The machine selection should remain manual. The planner determines the machine.

### Rank 3: Demand-to-plan contextual links (independently eligible, already attempted)

**Factory problem:** No surface links to plan creation with pre-populated context. All links are generic.

**Status:** Attempted and rejected (OH-IPM-DEMAND-PLAN-CONTINUITY-01). The implementation was forward-reverted due to authorization, reference integrity, session isolation, and route/view ownership issues.

**Recommended:** If retried, use a more careful approach: server-side source resolution, stale session prevention, and proper route/view ownership. But this is a separate assignment.

---

## 8. Specific authority dependencies and release conditions

| Dependency | Scope | Release condition | Decision-maker |
|---|---|---|---|
| Mold revision selection in plan creation | How to select/pin revision during plan creation or after | Technical design decision (admission contract) | Manufacturing Owner |
| Cross-org material-master ownership | `materials` and `part_material_map` organization column | Owner-approved migration contract | Manufacturing + Platform Owners |
| Inventory-read authority | Read authority for inventory quantities | Owner-approved inventory-read contract | Manufacturing Owner |
| Material movement authority | Reservation, issue, consumption | Owner-approved material movement authority | Manufacturing Owner |
| Confined dispatch mutation | Operator dispatch recording/lifecycle | OH-AUTO4-MFG-002 7-point contract | Manufacturing Owner |
| ProductionEntry posting authority | Who reviews/posts | Owner-approved posting contract | Manufacturing Owner |

---

## 9. Recommended next functional assignment

### Recommendation: Bounded mold revision pinning on ProductionPlans edit form

**Factory problem:** A planner who has created a production plan cannot pin a mold revision to it. The IPM admission seam exists and validates all required identities, but is not wired to any UI or controller. The planner must separately navigate to the revision workspace, but there's no way to connect a revision to a plan. This breaks the mold-to-plan-to-execution workflow.

**What already works:**
- `InjectionMoldingPlanAdmissionService::admit()` validates and pins revisions
- `MoldRevisionReadService` provides organization-scoped revision reads
- `MoldRevisionController` provides list/create/edit/release/archive
- `ProductionPlansController::editForm()` loads the plan and passes it to the view
- `ProductionPlanRecordAdmissionService` provides record-level admission
- IPM-036 already pins revisions via `admit()` (but only when all identities provided upfront)

**Demonstrated missing step:** No UI to select a mold revision for an existing plan. No controller calls `admit()`. No "pin revision" action. The admission seam is disconnected from the plan edit surface.

**Recommended technical method:**
1. Add a bounded "Pin Mold Revision" section to the existing ProductionPlans edit view. When the plan has no pinned revision (`mold_revision_id` is null/0), show a mold/revision selector.
2. The selector lists organization-scoped molds (via `MoldRevisionReadService::listMoldOptions`) and their released revisions.
3. On submit (POST), call `InjectionMoldingPlanAdmissionService::admit()` with the selected identities + organization context.
4. Display the pinned revision's engineering snapshot after pinning (read-only).
5. If the plan already has a pinned revision, show it as read-only (immutable).
6. No new routes (reuse existing edit form POST or add a dedicated POST to the edit view).
7. No new permissions (reuse existing `manufacturing.manage` + plan edit admission).

**Alternatives considered:**
- **Creation-time selector on add form:** More complex (requires all identities upfront before plan exists). The edit-form approach is simpler because the plan already exists.
- **Separate "pin revision" page:** Unnecessary; the edit form already has the plan context.
- **Auto-revision selection:** Not authorized; planner must explicitly select.

**Applicable actor and record admission:**
- Planner (admin, `manufacturing` app access, `manufacturing.manage`)
- Existing `ProductionPlanRecordAdmissionService` (read admission)
- `InjectionMoldingPlanAdmissionService::admit()` (revision admission)
- No new permission

**Expected files:**
- `apps/Manufacturing/Controllers/ProductionPlansController.php` (add pinRevision action)
- `apps/Manufacturing/modules/ProductionPlans/Views/edit.php` (add mold/revision selector section)
- `apps/Manufacturing/modules/ProductionPlans/Resources/lang/{en,ja,ne}.php` (labels)
- New probe: `apps/Manufacturing/modules/ProductionPlans/Tests/probe_revision_pinning.php`

**Verification criteria:**
- Database-free probe for admission identity validation, snapshot extraction
- Existing IPM-036, IPM-043, readiness regressions pass
- Architecture gates, deletion gates, PHP lint, diff hygiene
- No mutation beyond admission, no new routes, no schema changes

**Owner-dependent requirement:** None for the read-only display and admission wiring. The admission contract already exists and is validated. Technical agreement with the Planner is recommended before implementation.

### Subsequent development direction

After mold revision pinning on the edit form, the next candidate for focused technical investigation is **contextual plan creation links from demand/daily-order/coverage surfaces** — but only after the authorization and reference integrity issues from the previous attempt are resolved. The previous implementation was rejected due to: (1) DailyOrder queried solely by ID without admission, (2) reference not revalidated against submitted Product, (3) stale session data mixing, (4) route/view ownership mismatch, (5) source-string-only verification. A retried implementation must address all five. All recorded Owner-dependent HOLDs remain unchanged.

---

## Summary

The production plan execution path and revision admission capabilities were traced:

1. **Routes:** Plan creation (`/production-plans/add`), edit (`/production-plans/edit`), approval (`/production-plans/approval-action`), delete. Revision management (`/injection-molding/revisions/*`). No route connects them.

2. **Authoritative service:** `ProductionPlanService::create()` for plan creation. `InjectionMoldingPlanAdmissionService::admit()` for revision pinning. These are separate, unconnected services.

3. **Revision admission:** Complete contract exists (`admit()` validates organization, mold, revision, Product identity; reads revision; checks released status; computes snapshots). But it's not wired to any controller or view.

4. **Can a planner select a revision during manual plan creation?** No. The add form has no mold/revision selector. The `create()` method doesn't accept mold/revision params.

5. **Existing revision workspace entry point:** The MoldRevisionController provides full revision CRUD. But no "create plan from this revision" link exists.

6. **Creation-time revision selection:** Not currently possible. The admission contract exists but is disconnected from the UI.

7. **Independently eligible improvement:** Bounded mold revision pinning on the ProductionPlans edit form. Reuses existing admission contract. No new authority, no new routes, no schema changes. The planner explicitly selects a mold and revision; the system validates and pins.

No code, schema, migration, configuration, or runtime changes were made during this investigation.
No database access, sensitive-data operations, activation, or deployment occurred.
No commits, pushes, branch changes, stash operations, or destructive Git commands were executed.
Core, Auth, and ACL were not modified.
EOF
echo "Report written."