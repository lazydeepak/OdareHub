# IPM-044A Machine Evidence Read Boundary — Owner Decision Package

**Date:** 2026-12-12
**Status:** **DECISIONS APPROVED 2026-12-12 — IPM-044A implemented at source
level with database-free contract coverage. Operational qualification remains
blocked by missing owner-controlled `OH_IPM_*` attestation.**
**Parent:** `docs/architecture/ipm/ipm-044-machine-compatibility-availability-authority-assessment-2026-12-06.md` (§8)
**Owner record:** `engineering/Manufacturing/decisions.md` (2026-12-06 IPM-044 entry)

This package answers nothing by itself. It presents the six decisions IPM-044
requires, with the repository evidence behind each option and a recommended
default. Only the owner can approve them.

No code, schema, migration, database, route, permission, UI, or runtime
activation is changed by this document.

---

## 1. Verified baseline

| Fact | Evidence |
|---|---|
| `machines` has no `organization_id` | `modules/Machines/migrations/001_machines.sql`, `002_machine_specs.sql` |
| `part_machine_map` has no `organization_id` | `modules/PartMachineMap/migrations/001_part_machine_map.sql` |
| Machine routes admit on Manufacturing app access only | `modules/Machines/routes.php`, `modules/PartMachineMap/routes.php` (`Auth::requireAppAccess('manufacturing')`) |
| The ProductionPlans packet already refuses to infer machine state | `ProductionPlanReadinessProjectionService`: `machine_compatibility.state=unresolved`, `machine_availability.state=unavailable` |
| Organization admission seam exists | `ProductOrganizationScope`, `OrganizationMembershipContext` |
| Organization-scoped revision evidence exists | `MoldRevisionReadService` |
| Pure engineering comparison exists | `MoldMachineCompatibilityAssessmentService` (always `safety_certified=false`) |
| Target schema declares organization ownership | `docs/architecture/ipm/schema-ownership-contract.md` (`machines`, `part_machine_map`: "Organization-owned (target)") |

Machine specification columns available for comparison: `clamping_force_ton`,
`shot_capacity_g`, `tie_bar_spacing_mm`, `platen_size_mm`,
`min_mold_height_mm`, `max_mold_height_mm`, plus descriptive
`machine_group`, `machine_type`, `status`, `capacity_per_hour`, `is_active`.

---

## 2. The six decisions

### D1. Machine catalog policy

**Question:** Are machines organization-owned, explicitly shared, or visible
through a separate cross-organization authority?

**Options**

| Option | Meaning | Consequence |
|---|---|---|
| A. Organization-owned | Add nullable `organization_id`; org-scoped reads; legacy rows excluded | Matches the declared target schema; requires a forward migration |
| B. Explicitly shared | One catalog visible to every organization with app access | No migration, but cross-organization disclosure by default |
| C. Separate cross-org authority | New policy/service decides visibility | New authority surface; slowest to justify |

**Recommended: A.** The schema-ownership contract already declares
organization ownership as the target, and Products/molds follow that pattern.
Sharing, if ever needed, should be an explicit later decision (a shared flag or
an approved cross-organization policy), never a default.

**Security implications:** NULL-owned rows must not leak through fallback
reads. Organization admission must precede any machine lookup.

**Authority:** Owner (Manufacturing). **Depends on:** D2.

---

### D2. Legacy NULL/unowned row policy

**Options:** hide from organization-scoped consumers; keep visible for admin
maintenance only; expose under a separately authorized path.

**Recommended: hide from the organization-scoped consumer, keep existing admin
maintenance unchanged, and perform no backfill** without a separate data
migration authorization. This follows the NULL-owned mold precedent from
IPM-025/IPM-026, where unowned legacy rows stay hidden rather than being
attributed by guesswork.

**Authority:** Owner (Manufacturing + Platform data policy).

---

### D3. Meaning of `PartMachineMap.is_active`

**Options:** authoritative eligibility; advisory compatibility input; both with
distinct labels.

**Recommended: eligibility evidence only, advisory for planning, never
compatibility.** It must be labelled "Product–Machine eligibility" and must not
feed the pure mold/revision compatibility assessment as if it were engineering
evidence (IPM-044 §4).

**Authority:** Owner (Manufacturing).

---

### D4. Engineering acceptance policy

**Question:** Which mold/revision dimensions are mandatory before a
compatibility claim, and who approves unresolved or safety limitations?

**Recommended:**

- `confirmed_compatible` only when clamp force, shot capacity, mold height
  (min/max), and platen/footprint are all represented on both sides and agree.
- `confirmed_incompatible` only for a represented contradiction (for example,
  mold height outside the machine's min/max).
- `compatibility_unresolved` whenever a required dimension is missing or a
  non-represented check (opening stroke, ejection, injection unit, auxiliary
  equipment) could change the answer.
- `safety_certified` remains `false` in every state.

**Authority:** Owner (Manufacturing + InjectionMolding/Products engineering).

---

### D5. Machine read permission

**Current state:** the Machines and PartMachineMap routes require only
`Auth::requireAppAccess('manufacturing')`. The ProductionPlans detail route is
the record-level admission boundary, and the packet additionally requires
`OrganizationMembershipContext` and a positive `EntityContext` user.

**Options:** reuse the existing route admission; add a machine-specific
permission; require a module-scoped permission.

**Recommended: reuse the existing ProductionPlans detail admission plus
Manufacturing app access for this read-only descriptive packet.** A new
permission would not by itself fix the unresolved catalog ownership, and
inventing permissions is outside this slice. Any future allocation, reservation,
or release action needs a new, separately approved permission.

**Authority:** Owner (Platform ACL + Manufacturing).

---

### D6. Machine snapshot policy

**Options:** no snapshot (live read); snapshot into the plan row; snapshot only
at production release.

**Recommended: no plan snapshot in IPM-044A.** The packet may display live
admitted machine identity plus a specification fingerprint. Historical
reproducibility becomes a requirement only if a later release decision pins a
machine to a plan; the IPM-036 snapshot pattern is available then.

**Why:** snapshotting into `production_plans` adds columns and immutable-
snapshot semantics without an approved release authority.

**Authority:** Owner (ProductionPlans + Manufacturing).

---

## 3. Approval record

| Decision | Recommended default | Status |
|---|---|---|
| D1 machine catalog policy | Organization-owned | APPROVED 2026-12-12 |
| D2 legacy rows | Hidden from org consumer; admin maintenance only; no backfill | APPROVED 2026-12-12 |
| D3 map meaning | Eligibility only | APPROVED 2026-12-12 |
| D4 engineering policy | Four mandatory dimensions; unresolved otherwise; never safety-certified | APPROVED 2026-12-12 |
| D5 permission | Existing ProductionPlans detail admission | APPROVED 2026-12-12 |
| D6 snapshot policy | No plan snapshot | APPROVED 2026-12-12 |

Approved by: Owner (Manufacturing)  Date: 2026-12-12

---

## 4. What becomes implementable after approval

IPM-044A, bounded to a read-only evidence seam:

1. **Schema (only if D1 = A):** forward migration adding nullable
   `organization_id` to `machines` and `part_machine_map`, with indexes and no
   backfill. Committed as a migration file only; never executed here.
2. **Machines owner:** a bounded organization-admitted read projection with an
   explicit legacy-excluded state.
3. **PartMachineMap owner:** a bounded Product–Machine eligibility read under
   the same admission.
4. **InjectionMolding:** exact released revision snapshot passed to the
   existing pure assessment only when a machine snapshot is admitted.
5. **ProductionPlans:** consume the seams in the existing packet and report
   separate states (`machine_catalog_unavailable`, `eligibility_unavailable`,
   `compatibility_unresolved`, `confirmed_incompatible`,
   `engineering_evidence_only`).
6. **Probes:** database-free source-contract coverage only.

### Acceptance mapping (IPM-044 §9)

| Criterion | How it would be proven |
|---|---|
| Organization admission before machine/map lookup | Source probe asserts admission precedes query |
| No global/NULL row disclosed | Source probe asserts explicit legacy-excluded state and no fallback |
| Product/machine/map/mold/revision identity agreement | Source probe on identity predicates |
| Eligibility and compatibility stay separate | Source probe on distinct fields and labels |
| Explicit snapshots only for the pure assessment | Source probe on inputs |
| Missing authority yields unresolved/unavailable | Source probe on state vocabulary |
| No compatibility presented as availability/release | Source probe on forbidden state names |
| Existing ProductionPlans/IPM-043 boundaries intact | Existing IPM-043 probe still passes |
| Database-free coverage first | `probe_ipm044a_contract.php` (no DB) |

---

## 5. Explicit non-goals

Machine availability, maintenance validity, capacity calendars, scheduling,
reservation, allocation, production release, execution permission, telemetry,
utilization/OEE, physical safety certification, staffing, inventory, and
procurement. None is authorized by IPM-044A or this package.

## 6. Validation of this package

Documentation-only deliverable: no PHP lint target, no database, no browser.
Architecture gates and `git diff --check` are run with the commit.

## 7. Implementation record (2026-12-12)

All six decisions were approved as recommended, and the bounded source
implementation was completed:

| Artifact | Path |
|---|---|
| Machine ownership migration | `apps/Manufacturing/modules/Machines/migrations/003_machine_organization_ownership.sql` |
| Map ownership migration | `apps/Manufacturing/modules/PartMachineMap/migrations/002_part_machine_map_organization_ownership.sql` |
| Machine evidence read | `apps/Manufacturing/modules/Machines/Services/MachineEvidenceReadService.php` |
| Eligibility read | `apps/Manufacturing/modules/PartMachineMap/Services/PartMachineEligibilityReadService.php` |
| Compatibility evidence | `apps/Manufacturing/modules/InjectionMolding/Services/MoldMachineCompatibilityEvidenceService.php` |
| Packet consumption | `apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php` |
| Contract probe | `apps/Manufacturing/modules/ProductionPlans/Tests/probe_ipm044a_contract.php` (**59/59**) |

The packet also carries a descriptive `mold_changeover` estimate from the
released revision's setup and changeover durations. It is labelled
`engineering_estimate_only`: it is not a schedule, reservation, or availability
window, and a non-released revision reports `revision_not_released`.

Existing regressions remained green: IPM-043 **27/27**, IPM-032 **15/15**.
The migrations were committed as files only and were not executed. No database
was contacted, and `machine_availability` remains permanently `unavailable` in
this slice.
