# IPM-032 Mold and Machine Compatibility Foundation

**Date:** 2026-11-29
**Verdict:** **PASS for bounded read-only compatibility assessment foundation;
organization-scoped machine catalog authorization and runtime allocation remain
deferred.**

## Scope

IPM-032 adds an InjectionMolding-owned, database-free compatibility assessment
seam and extends the IPM-031 revision workspace with the engineering
requirements represented by the selected mold/revision.

The workspace:

- prefers a released revision as the displayed reference snapshot when one is
  present in the bounded revision page;
- displays represented clamp, shot, mold-dimension, and preferred-machine
  fields;
- explicitly reports the compatibility state as **Unassessed** because the
  existing Machines catalog has no approved organization-scoped shared-catalog
  authority;
- links to the existing Machines and PartMachineMap masters without copying or
  mutating them; and
- states that Product–Machine mapping is production eligibility evidence, not
  mold/revision engineering compatibility evidence.

No compatibility table, machine master, Product–Machine map, production-plan
link, allocation workflow, scheduling behavior, or machine-control behavior was
added.

## Compatibility boundary

`MoldMachineCompatibilityAssessmentService` is pure and receives explicit
revision and machine snapshots. It does not read `machines`,
`part_machine_map`, Products, plans, entries, or any other persistence.

For an explicitly supplied machine snapshot, represented checks can produce:

- `confirmed_incompatible` when a represented hard comparison contradicts the
  machine data;
- `unresolved` when required values are missing or unsupported engineering
  dimensions are not represented; or
- a passing represented-check result only when all checks are complete.

The current service deliberately retains unsupported opening-stroke,
ejection, injection-unit, and auxiliary-equipment checks as unresolved. The
workspace never supplies a machine snapshot and therefore never claims a
positive compatibility result. `safety_certified` is always `false`.

This is engineering review input only. It is not physical safety
certification, production authorization, availability, capacity, scheduled
allocation, or execution approval.

## Ownership and authorization

Products remains the canonical owner of molds and Product identity.
InjectionMolding owns revision workflow and the compatibility assessment
boundary. Machines remains the owner of machine master/specification records.
PartMachineMap remains the owner of Product–Machine eligibility associations.

The organization-scoped IPM read seam remains unchanged and continues to
authorize canonical mold/revision visibility through the existing
`OrganizationMembershipContext`. No global machine or map row is newly
represented as organization-owned.

## Verification

- IPM-031 workspace contract: **20/20**
- IPM-032 compatibility assessment probe: **13/13**
- PHP lint for touched PHP files: **PASS**
- `git diff --check`: **PASS**
- Database/schema mutation: **none**
- Runtime revision/mold mutation activation: **unchanged and disabled**
- Browser/interactive acceptance: remains environment-bound and not claimed
- Governed disposable database acceptance: no new SQL path was introduced;
  existing IPM qualification remains separately required

## Deferred

The following remain outside IPM-032:

- organization-owned/shared-catalog authorization for Machines;
- authoritative compatibility policy for all engineering dimensions;
- physical safety certification and engineering approval workflow;
- availability, capacity, planning, scheduling, allocation, and execution
  linkage;
- revision-to-production-plan or revision-to-production-entry persistence;
- runtime mold/revision mutation activation; and
- IPM-033–IPM-038 milestones.

IPM-024 qualification and commit-failure injection gaps remain carried
forward. IPM-031 rendered browser acceptance also remains outstanding.
