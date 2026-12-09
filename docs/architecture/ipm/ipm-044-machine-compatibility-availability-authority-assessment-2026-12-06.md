# IPM-044 Machine Compatibility and Availability Authority Assessment

**Date:** 2026-12-06
**Branch:** `ipm`
**Status:** **ASSESSMENT COMPLETE — machine-readiness implementation blocked on
authority decisions**

## 1. Assignment and scope

IPM-044 assesses whether the existing Machines, PartMachineMap,
InjectionMolding, Products, ProductionPlans, and ProductionEntries capabilities
can support machine compatibility and availability evidence in the
ProductionPlans readiness boundary.

This assessment does not implement a machine read model, add organization
columns, change schema or migrations, activate runtime gates, alter release or
execution admission, or create a machine/resource-management subsystem.

IPM-043 remains complete as a read-only, organization-admitted readiness packet.
Its outstanding obligations are unchanged: separately authorized database
qualification still requires owner-controlled `OH_IPM_*` attestation, and
authenticated HTTP/browser acceptance remains environment-bound. Those
obligations do not authorize IPM-044 implementation.

## 2. Ownership findings

| Concern | Existing owner/evidence | Assessment |
|---|---|---|
| Machine master and specifications | Machines module; `machines`, `MachinesController`, `MachineLeaderDashboardService` | Canonical machine identity/specification owner, but current records are not organization-scoped |
| Product identity | Products module; `ProductReadService`, `ProductOrganizationScope` | Organization-scoped read seam exists when supplied an opaque membership context |
| Product–Machine association | PartMachineMap module; `part_machine_map`, `PartMachineMapController` | Active Product–Machine eligibility association, not mold/revision engineering compatibility |
| Mold and revision engineering evidence | Products owns molds; InjectionMolding owns revision lifecycle/read seam | Organization-scoped revision evidence exists through `MoldRevisionReadService` |
| Engineering compatibility assessment | InjectionMolding; `MoldMachineCompatibilityAssessmentService` | Pure explicit-snapshot comparison only; no catalog or global-row authority |
| Planned machine reference | ProductionPlans; `production_plans.machine_id` | Planning reference; does not prove ownership, compatibility, availability, or allocation |
| Recorded machine reference | ProductionEntries; `production_entries.machine_id` and plan snapshots | Historical execution evidence only; does not prove the machine was compatible or authorized |
| Organization admission | Platform via `ProductOrganizationScope` and `OrganizationMembershipContext` | Existing sanctioned context source, but no equivalent machine/map ownership contract is proven |
| Production readiness presentation | ProductionPlans; IPM-043 projection | May display explicit machine-unavailable/unresolved states; must not infer availability |

No evidence supports moving the Machine master into InjectionMolding or
creating a second machine master.

## 3. Organization and authorization findings

The current migration definitions for `machines` and `part_machine_map` contain
no `organization_id`. Their controllers read and mutate by global identifiers:

- `MachinesController::index()` reads all active machine rows;
- `MachinesController::detail()` joins all Product–Machine mappings for a
  machine without organization admission;
- `PartMachineMapController::index()`, `products()`, and `machines()` use
  unrestricted Product/Machine selectors;
- create, update, and delete paths have no persisted organization predicate in
  the inspected source.

The target schema ownership contract classifies both tables as intended
organization-owned data with nullable ownership during migration, but that is
target architecture, not current runtime authority. Product ownership cannot
be inherited by a machine or map row. Creator identity, assignment, active
status, plan linkage, and historical use are also insufficient ownership
evidence.

Therefore a ProductionPlans consumer must not select or disclose a machine or
map row merely because the Product is organization-owned. A future shared
machine catalog is possible, but it requires an explicit owner-approved policy:
organization-owned rows, explicitly shared rows, or a separately authorized
cross-organization catalog. No default is inferred here.

## 4. Compatibility and eligibility semantics

### Theoretical compatibility

`MoldMachineCompatibilityAssessmentService::assess()` accepts an explicit mold
revision snapshot and an explicit machine snapshot. It can classify represented
clamp, shot, mold-height, and footprint contradictions, while retaining
unresolved opening-stroke, ejection, injection-unit, and auxiliary-equipment
checks. It always reports `safety_certified=false`.

The service deliberately does not read Machines, PartMachineMap, Products,
plans, or entries. It is suitable for a future consumer only after an
authorized machine snapshot has been admitted.

### Product–Machine eligibility

`part_machine_map.is_active` records an active association between a Product
and a Machine. Existing source and IPM-032 evidence support treating this as
general production eligibility evidence. It does not establish:

- mold/revision fit;
- clamp, shot, dimension, or safety compatibility;
- organization authorization;
- current machine availability;
- time-window capacity;
- allocation or reservation.

### Confirmed engineering eligibility

There is currently no service that combines an organization-authorized machine
row, an active Product–Machine mapping, and an exact released mold revision
under one admission contract. A plan's `machine_id`, a historical entry's
`machine_id`, or a Product–Machine mapping alone cannot be promoted to this
state.

## 5. Availability, maintenance, scheduling, and allocation findings

| Axis | Evidence found | Safe conclusion |
|---|---|---|
| Operational status | `machines.status` is free-form; `is_active` is a catalog flag and defaults to `1` | Descriptive catalog state only; no controlled availability enum or transition authority |
| Maintenance | `ipm_mold_maintenance` concerns mold/tooling history; no machine PM/downtime/repair source was found | Machine maintenance state unavailable |
| Scheduling | ProductionPlans has `plan_date`, `sequence_no`, and runtime/planning fields | Planned date/order is not a machine reservation or schedule authority |
| Current load | Machine leader and queue services count/open-sort plan rows and historical production | Work visibility only; not an authoritative capacity or occupancy interval |
| Allocation | Plan and entry rows carry `machine_id` | Identity references do not establish exclusive allocation, reservation, or conflict handling |
| Physical control | No machine-control or telemetry authority was found | Physical readiness and safety remain unavailable |

`MachineLeaderDashboardService` is not a substitute authority: it uses
assignment/scope filtering and global machine reads, aggregates plan/entry
activity, and presents workboard information. It does not establish
organization ownership, maintenance validity, reservation, or engineering
compatibility.

## 6. Existing integration seams

The following seams can support a future bounded implementation without
duplicating ownership:

1. `ProductOrganizationScope::resolve()` and
   `OrganizationMembershipContext` for authenticated organization admission.
2. `ProductReadService` for organization-scoped Product identity.
3. `MoldRevisionReadService` for exact organization-scoped mold/revision
   evidence.
4. `MoldMachineCompatibilityAssessmentService` for pure explicit-snapshot
   engineering comparisons.
5. `ProductionPlanReadinessProjectionService` for ProductionPlans-owned
   descriptive readiness composition.
6. `ProductionEntryMonitoringService::entriesForPlan()` for exact,
   organization-scoped recorded execution evidence.

The existing Machine and PartMachineMap controllers are not safe read seams for
this consumer because their current queries are not organization-admitted.

## 7. Machine-first challenge and recommendation

Machine-first work is valid only as an authority/evidence slice, not as
availability or release readiness. The repository does not support a truthful
positive availability claim today.

### Recommended next bounded implementation: IPM-044A machine evidence read boundary

After the owner decisions in §8 are approved, implement one read-only,
organization-admitted machine evidence seam while preserving Machines and
PartMachineMap as owners:

1. Machines provides a bounded read projection for one admitted organization
   or approved shared-catalog policy, with explicit legacy/unavailable handling.
2. PartMachineMap provides a bounded Product–Machine eligibility read using the
   same admission boundary.
3. ProductionPlans consumes those seams for one existing plan detail packet.
4. InjectionMolding supplies the exact released revision snapshot and invokes
   the pure compatibility assessment only when a machine snapshot is admitted.
5. The packet reports separate states such as `machine_catalog_unavailable`,
   `eligibility_unavailable`, `compatibility_unresolved`,
   `confirmed_incompatible`, and `engineering_evidence_only`.
6. No state is named `available`, `allocated`, `scheduled`, `released`, or
   `executable` unless a later owner-approved authority supplies that evidence.

This is the smallest useful machine-readiness increment because it closes
organization and engineering-evidence boundaries without pretending to solve
maintenance, scheduling, reservation, or allocation.

### Alternatives rejected for the next slice

- **Read all active Machines in ProductionPlans:** rejected; cross-organization
  disclosure and global-row authority remain unresolved.
- **Treat PartMachineMap as compatibility:** rejected; it is Product–Machine
  eligibility, not mold/revision engineering evidence.
- **Infer availability from `machines.status` or `is_active`:** rejected;
  status is free-form and lacks maintenance/time-window semantics.
- **Use plan/entry history to allocate machines:** rejected; historical
  references do not establish exclusive future allocation.
- **Create a new IPM machine master or scheduler:** rejected by ownership and
  no-duplicate-master rules.

## 8. Essential owner decisions

These decisions are prerequisites for IPM-044A:

1. **Machine catalog policy:** Are machines organization-owned, explicitly
   shared, or visible through a separate cross-organization authority?
2. **Legacy policy:** How are NULL/unowned machine and map rows handled:
   hidden, maintenance-only, or separately authorized?
3. **Map meaning:** Is `PartMachineMap.is_active` authoritative eligibility,
   advisory compatibility input, or both with distinct labels?
4. **Engineering policy:** Which mold/revision dimensions are mandatory for
   confirmed compatibility, and who approves unresolved/safety limitations?
5. **Machine read permission:** Which existing or owner-approved permission
   admits organization-scoped machine evidence to ProductionPlans?
6. **Snapshot policy:** Must machine specifications be snapshotted into a plan
   for historical reproducibility, and which owner controls that snapshot?

These are deferrable until a later release/operational milestone, but must not
be silently inferred:

- machine status vocabulary and maintenance/repair authority;
- scheduling windows and capacity-calendar ownership;
- reservation/allocation conflict semantics;
- telemetry, utilization, OEE, and physical safety certification;
- staffing, inventory, procurement, and production-release policy.

## 9. Acceptance criteria for the recommended slice

Before implementation can be accepted, it must prove:

- organization admission occurs before machine/map lookup;
- no global or NULL-owned machine/map row is disclosed by fallback;
- Product, machine, map, mold, and revision identities agree;
- Product–Machine eligibility and mold/revision compatibility remain separate;
- explicit revision/machine snapshots are the only inputs to pure compatibility
  assessment;
- missing authority yields localized unavailable/unresolved states;
- no positive compatibility state is presented as availability, allocation,
  release, or execution permission;
- existing ProductionPlans ownership and IPM-043 projection boundaries remain
  intact;
- database-free contract coverage passes, followed only later by separately
  authorized qualification and authenticated acceptance.

## 10. Assessment conclusion

IPM-044 is **assessment-complete but implementation-blocked**. The strongest
next step is not machine availability itself. It is an owner-approved,
organization-admitted machine and Product–Machine evidence read boundary,
followed by a descriptive ProductionPlans packet. Availability, maintenance,
scheduling, allocation, and release remain separate future authorities.
