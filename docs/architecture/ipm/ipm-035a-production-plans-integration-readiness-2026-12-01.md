# IPM-035A ProductionPlans Integration Readiness Review

**Date:** 2026-12-01  
**Branch:** `ipm`  
**Baseline:** `d4f11317935f2cb84131c876719241617d05248b`  
**Status:** **REVIEW COMPLETE — IPM-035 implementation accepted for the
theoretical calculation boundary. The bounded IPM-036 implementation was
subsequently authorized and is recorded in the Manufacturing workspace.**

## 1. Review objective and architecture law

IPM-035A verifies whether the existing Manufacturing ProductionPlans module can
consume IPM-035 calculations without creating a second planning subsystem,
duplicating calculation logic, weakening organization or lifecycle authority, or
presenting unresolved feasibility as production readiness.

This is architecture work rather than sample-app polish. The relevant laws are:

- ProductionPlans owns planned-record lifecycle and planning authorization.
- InjectionMolding owns mold-revision identity, released engineering values, and
  theoretical requirement calculation.
- Products remains the canonical Product/mold owner.
- Machines and PartMachineMap remain their existing catalog and eligibility
  authorities; neither is silently upgraded to organization-scoped mold
  compatibility authority.
- MaterialManagement owns material masters and inventory movement. IPM-035 may
  calculate gross theoretical requirements but may not claim stock availability.
- Released revision values are immutable historical engineering evidence.

No IPM-036 implementation was started by this review.

The subsequent implementation and IPM-036A second-pass closeout are recorded
in
`docs/architecture/ipm/ipm-036a-production-plans-second-pass-closeout-2026-12-01.md`.

## 2. Existing ProductionPlans architecture

### 2.1 Entity and persistence

The existing `ProductionPlan` entity is registered in
`apps/Manufacturing/modules/ProductionPlans/EntityDefinition.php` and persisted
by the generic `EntityStore` through
`modules/ProductionPlans/ProductionPlanService.php`.

The migration
`apps/Manufacturing/modules/ProductionPlans/migrations/001_production_plans.sql`
defines:

| Field | Current meaning |
| --- | --- |
| `id` | Production-plan identity |
| `plan_date` | Planned calendar date |
| `machine_id` | Required machine reference |
| `product_id` | Required Product reference |
| `planned_qty` | Planned quantity |
| `sequence_no` | Ordering within a machine/date plan |
| `runtime` | Existing generic runtime value |
| `status` | Plan workflow state |
| `plan_type` | Manual/recovery/other plan classification |
| `reference_doctype`, `reference_name` | Generic source-document reference |
| `coverage_pct`, `shortage_qty` | Existing coverage/recovery fields |
| `auto_created`, `notes` | Existing provenance and free-text fields |

There is currently no `organization_id`, `mold_id`, `revision_id`,
`revision_no`, material snapshot, calculation snapshot, or structured
assumption payload in `production_plans`.

The migration also has no foreign key from a plan to Product, Machine, Mold, or
Mold Revision. Product and Machine identity are application-validated in
existing controller/service paths, not represented by a revision-pinning
constraint.

### 2.2 Routes and route access

Canonical routes are owned by
`apps/Manufacturing/Routes/production_plans.php`:

- `GET /apps/manufacturing/production-plans`
- `GET /apps/manufacturing/production-plans/add`
- `POST /apps/manufacturing/production-plans/start-draft`
- `POST /apps/manufacturing/production-plans/add`
- `GET /apps/manufacturing/production-plans/edit`
- `POST /apps/manufacturing/production-plans/edit`
- `POST /apps/manufacturing/production-plans/approval-action`
- `POST /apps/manufacturing/production-plans/delete`
- print, download, report, and queue routes

The `/production-plans/*` paths are compatibility aliases that redirect to the
canonical `/apps/manufacturing/*` paths for most GET flows. Existing aliases
must remain unchanged; no new alias is justified.

Route protection is mixed but established:

- list/edit/report paths use existing route or Manufacturing app access;
- create/update/delete use app access plus CSRF;
- approval actions use the existing workflow ACL tokens and CSRF;
- operator mutations are admitted by
  `ProductionOperationService::authorizeOperatorMutation()` and then delegate
  status persistence to `ProductionPlanService::quickStatusUpdate()`.

### 2.3 Lifecycle operations

`ProductionPlanService` exposes:

- `create()`
- `createDraft()`
- `update()`
- `transitionStatus()`
- `quickStatusUpdate()`
- `delete()`
- `find()`
- `canEdit()` and `canView()`

The registered workflow states are `Draft`, `Planned`, `InProgress`,
`Completed`, `Closed`, and `Cancelled`. The normal legal sequence is:

`Draft -> Planned -> InProgress -> Completed -> Closed`

Cancellation is available from the relevant open states, and existing
workflow-governance actions remain authoritative.

`createDraft()` is a coverage-recovery convenience path. It performs direct SQL,
selects a machine through existing fallback logic, and creates a Draft plan.
It is not an adequate IPM-036 revision-pinning boundary.

`create()` is the existing generic plan creation operation and delegates to
`EntityStore`; it is the correct existing lifecycle operation to extend with a
separately authorized, revision-aware admission contract. Revision pinning must
occur before the plan is persisted, not during `transitionStatus()`,
`quickStatusUpdate()`, printing, queue rendering, or operator status mutation.

The existing InjectionMolding lifecycle operation
`MoldRevisionMutationService::releaseDraft()` is the authoritative operation
that makes a revision eligible for pinning. It atomically releases one draft,
supersedes the prior release, verifies exactly one released revision, and
preserves released immutability. It is not a ProductionPlan pin operation and
must not be called as a side effect of plan creation.

## 3. Verified identity and ownership boundaries

### Production target

IPM-035 accepts an explicit `targetGoodParts` value. ProductionPlans currently
stores `planned_qty`, which is a plan quantity, but does not declare whether it
is a good-part target, gross quantity, cycle count, or material quantity.
IPM-036 must define `planned_qty` as the explicit good-part target only if the
owner approves that semantic mapping. It must not infer this from existing
coverage or shortage fields.

### Product

ProductionPlans stores `product_id` and joins Products for display. Existing
operator scope applies `part_ids` before production-plan reads and mutations.
The plan Product must match the Product represented by the selected canonical
mold/revision. Product identity must be validated through the existing Products
authority; no Product or mold ownership is inferred from a plan row.

### Machine

ProductionPlans stores `machine_id` and uses active Machines rows plus existing
`part_machine_map` checks in selected paths. IPM-035's calculator deliberately
accepts an explicit machine engineering snapshot and does not read the global
catalog. A plan machine reference therefore cannot be treated as confirmed
mold compatibility, organization ownership, availability, or capacity
allocation.

### Organization

`production_plans` has no `organization_id`. Existing plan authorization is
assignment/role/module/workflow based and the operator projection applies
machine/product scope. That is not equivalent to persisted organization
ownership or a revision-to-plan organization invariant.

Before a revision-pinned plan is activated, owners must decide whether
ProductionPlans receives a migration-owned `organization_id` and which
membership/context resolver governs creation, reads, update, workflow, and
operator actions. This review does not infer or add that contract.

## 4. Exact released-revision pinning boundary

No existing ProductionPlans operation currently pins a Mold Revision. Generic
`reference_doctype/reference_name` is free-form, editable, and historically
used for `DailyOrder`; it cannot provide exact identity or immutability.

The recommended IPM-036 boundary is:

1. The caller supplies an explicit `revision_id` only as an admission input.
2. InjectionMolding's read seam resolves that exact revision with the validated
   organization context and canonical mold identity.
3. Admission requires `status = released`, genuine release evidence, and
   Product identity equal to the plan Product.
4. The plan creation operation records the exact revision identity and a
   release-time engineering snapshot in one plan transaction.
5. Subsequent plan update and workflow operations reject changes to the pinned
   revision identity and historical snapshot.
6. A later mold revision release does not rewrite an existing plan. New plans
   may select the new released revision explicitly.

The required pin is therefore an **immutable plan-create admission**, using
`ProductionPlanService::create()` as the existing lifecycle entry point and
`MoldRevisionReadService::findByRevisionId()` as the existing read authority.
`MoldRevisionMutationService::releaseDraft()` remains the prior release
operation; it is not nested into plan creation.

The exact stored identity should include at least:

- `mold_revision_id` (`revision_id`);
- `mold_id`;
- `revision_no`;
- organization identity once the plan organization contract is approved;
- release evidence needed to explain the selected release.

The foreign-key and deletion policy require owner decision because the current
revision table is migration-owned by InjectionMolding and released revisions
are retained as history. A restrictive reference or explicit immutable
historical snapshot is safer than a mutable live lookup.

## 5. Reusing IPM-035 calculations

ProductionPlans must call
`Plugins\InjectionMolding\Services\MoldProductionRequirementCalculator` and
must not reimplement cycle, quantity, time, capacity, material, machine, or
labor formulas.

The calculator is pure and side-effect free:

- `summarize()` provides revision-level engineering capacity;
- `calculate()` accepts a released revision snapshot, explicit good-part target,
  explicit assumptions, and an optional explicit machine snapshot;
- it does not read a database, inventory, machine catalog, or staffing source;
- it preserves separate theoretical, effective, expected-good, machine-hour,
  labor-hour, and unresolved operational axes.

The future plan admission adapter should prepare the calculator inputs, call it
once, and persist the resulting approved historical calculation snapshot. It
must not call the calculator separately for display, queue, PDF, or status
transitions and then recompute different values.

## 6. Historical reproducibility requirements

A live revision lookup alone is insufficient because IPM-034 explicitly
distinguishes historical engineering values from live material/BOM master-data
references. For a reproducible plan record, the approved IPM-036 contract
should retain:

### Immutable engineering snapshot

- exact revision, mold, Product, and organization identities;
- revision number and release timestamp/actor;
- all revision fields consumed by IPM-035, including cycle/cavity, setup,
  changeover, process loss, part/runner weights, and material configuration;
- the Product item reference used for the calculation;
- machine identity and any explicitly supplied engineering snapshot used for
  compatibility assessment.

### Immutable planning input snapshot

- target good parts;
- every supplied assumption: yield, utilization, shift duration, operators per
  machine, and available machine hours;
- explicit absence of each omitted assumption;
- calculation scale/rounding contract and calculator version/contract marker.

### Immutable result snapshot

- the complete IPM-035 result, including quantity, time, capacity, machine,
  labor, unresolved reasons, and feasibility state;
- material mapping identity and UOM context if material requirements are
  included;
- BOM identity/diagnostic context as reference evidence only.

The live material mapping and BOM may remain separately labeled current
master-data references. They must not silently replace the historical snapshot
or convert unavailable inventory into a stock quantity.

## 7. Feasibility and unresolved resources

IPM-035 already provides the correct fail-closed representation:

- theoretical calculation may be `calculated`;
- operational feasibility remains `unresolved`;
- machine association remains `unresolved` when organization-scoped catalog
  and engineering eligibility are not proven;
- material stock availability is `unresolved`;
- staff availability is unavailable even when operator-hours are calculated;
- explicit assumptions are listed rather than defaulted.

ProductionPlans must persist and display these states as diagnostic/result data,
not convert them into `Approved`, `Ready`, `Scheduled`, `Allocated`, or
`Executable`. `status` remains the existing plan workflow state and must not
be overloaded with capacity feasibility.

No scheduling, reservation, machine allocation, procurement, inventory read,
stock mutation, or staffing assignment is authorized by this review.

## 8. Required schema and service changes for IPM-036

These are integration prerequisites, not implemented changes:

1. Add migration-owned revision pin and historical snapshot columns or a
   clearly owner-approved child snapshot table. Do not alter historical
   migrations.
2. Resolve whether `production_plans.organization_id` is mandatory for new
   revision-pinned plans and how legacy NULL-owned plans are handled.
3. Extend `ProductionPlan` entity validation and `ProductionPlanService::create`
   with an InjectionMolding-owned admission adapter.
4. Add immutable update protection for revision identity and snapshots.
5. Define exact Product/mold/revision/machine consistency checks.
6. Define whether `planned_qty` is the IPM-035 good-part target or add a
   distinct target field.
7. Define decimal storage precision for each persisted result and assumption;
   do not coerce four-decimal calculator outputs into the current
   `DECIMAL(14,2)` without approval.
8. Define workflow/approval behavior for incomplete or operationally
   unresolved calculations. The recommended default is to permit a theoretical
   draft/planning record while preventing any claim of executable readiness.
9. Add database-free contract coverage and governed disposable fresh/replay,
   authorization, rollback, immutability, and cross-organization acceptance.

No new planning subsystem is required or recommended.

## 9. Material ownership and inventory recommendation

The IPM-034 decision remains correct:

- InjectionMolding must not add material-master ownership.
- `materials` and `part_material_map` remain unverified global master data in
  this slice.
- Material requirements may be calculated from an admitted Product-linked
  mapping and explicitly labeled engineering/current-reference data.
- Inventory quantity, stock availability, reservation, procurement, issue,
  adjustment, and ledger operations remain unavailable.

Owner decisions still required:

1. Whether MaterialManagement's material master receives migration-owned
   organization identity.
2. Which owner controls organization-scoped material reads and mapping
   admission.
3. Whether inventory-read authority is organization-scoped and which existing
   authorization contract supplies it.
4. How legacy global material rows are treated after any future migration.

IPM-036 must proceed without inventory integration unless these decisions are
explicitly accepted.

## 10. Second-pass findings and corrections

The independent second-pass review of the ProductionPlans source found:

- **Finding 1 — generic reference fields are not revision pins.** Confirmed:
  `reference_doctype/reference_name` are free-form, editable, and already used
  for DailyOrder/recovery provenance. **Correction:** record this as a hard
  IPM-036 boundary; no source correction made.
- **Finding 2 — no persisted organization ownership.** Confirmed:
  migration `001` and `EntityDefinition` contain no organization field.
  **Correction:** keep organization ownership as an explicit prerequisite;
  no speculative migration added.
- **Finding 3 — coverage draft selects fallback machines and writes directly.**
  Confirmed in `createDraft()`/`resolveDraftMachineId()`. **Correction:**
  exclude this path from revision-pinned IPM-036 admission until it receives
  the same exact revision, Product, machine, and organization contract.
- **Finding 4 — existing plan status is not feasibility.** Confirmed:
  workflow states are lifecycle states. **Correction:** retain separate
  calculation/feasibility evidence and do not overload status.
- **Finding 5 — no existing revision pin operation exists.** Confirmed by
  repository-wide search. **Correction:** use `ProductionPlanService::create()`
  as the future lifecycle boundary, with InjectionMolding admission before
  persistence; do not invent a second lifecycle.

No production-code defect or approved correction was identified. No source,
schema, route, Core, historical migration, or runtime behavior was changed in
IPM-035A.

## 11. Qualification and verification results

### Passed

- Repository baseline and remote parity before review: `HEAD == origin/ipm`.
- Worktree was clean before review.
- IPM-035 capacity/resource probe: **111/111**.
- Previously completed IPM-011–IPM-034 focused regressions: PASS as recorded
  in the IPM-035 implementation commit.
- Existing ProductionPlans source, migration, route, entity, workflow,
  controller, service, operator authorization, and IPM revision seams were
  inspected directly.
- The committed mold ownership runtime gate remains literal `false`.
- No Core files, historical migrations, installed database, or production
  resources were accessed.

### Blocked or unexecuted

- Governed disposable application qualification was not executed because no
  owner-controlled `OH_IPM_*` evidence was present. Direct guarded probe
  invocation failed closed before Composer/bootstrap/SQL with:
  `INCONCLUSIVE ... missing governed OH_IPM database entry-point evidence:
  repo` (exit 2).
- ProductionPlans-to-IPM-035 runtime acceptance is not yet possible because
  IPM-036 integration is unauthorized and does not exist.
- Browser acceptance remains environment-bound and unexecuted.
- Installed/production database, deployment, module activation, and runtime
  ownership enforcement remain unexecuted and unauthorized.

The blocked qualification is an environmental/authorization blocker, not an
implementation failure. It must not be reported as passed.

## 12. Consolidated verdict

**IPM-035A: REVIEW COMPLETE — INTEGRATION READY FOR OWNER-APPROVED IPM-036
DESIGN/IMPLEMENTATION, NOT FOR IMPLEMENTATION AUTOMATICALLY.**

IPM-035 itself is recommended for final acceptance as a bounded theoretical
calculation slice, subject to recording that governed disposable application
acceptance was unavailable in this closeout. Its outputs are suitable as an
IPM-036 calculation dependency, not as an authorization, schedule, allocation,
inventory, staffing, or production-readiness decision.

### Recommended IPM-036 scope

The next milestone, after explicit authorization, should be limited to:

1. owner-approved ProductionPlans revision-pin schema;
2. organization/context and Product/mold/revision consistency admission;
3. immutable release-time engineering, assumptions, and result snapshots;
4. one ProductionPlans create-boundary adapter calling the existing IPM-035
   calculator;
5. explicit unresolved feasibility presentation;
6. database-free and governed disposable fresh/replay/authorization/
   immutability/rollback qualification.

It must exclude scheduling, allocation, procurement, inventory mutations,
staffing assignment, machine reservation, execution, safety limits, runtime
mold ownership activation, and any Core change.

## 13. Delivery record

This report records the IPM-035A review only. No IPM-036 implementation,
migration, route, activation, deployment, installed database operation, or
merge to `main` was performed.
