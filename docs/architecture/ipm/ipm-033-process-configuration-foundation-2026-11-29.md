# IPM-033 Injection Molding Process Configuration Foundation

**Date:** 2026-11-29
**Status:** **COMPLETE for the bounded configuration/calculation slice; browser
acceptance and separately owned prerequisites remain outstanding**

## Existing capability investigation

The repository evidence establishes these owners and reusable fields:

| Concern | Existing authority | Evidence | IPM-033 treatment |
| --- | --- | --- | --- |
| Canonical Product and mold | Products | `part_molds`, `PartMoldScopedReadService`, Products ownership admission | Reused; no duplicate master |
| Mold revision identity/lifecycle | InjectionMolding | `ipm_mold_revisions`, `MoldRevisionReadService`, `MoldRevisionMutationService` | Reused as the sole configuration lifecycle |
| Physical cavity count and standard cycle | Mold/revision records | `cavity_count`, `cycle_time_sec` in Products and revision projections | Reused; effective productive cavities added |
| Machine specifications | Machines | `machines` plus `002_machine_specs.sql` | Not loaded into the organization workspace; compatibility remains IPM-032 unresolved |
| Product–Machine eligibility | PartMachineMap | `part_machine_map` | Not treated as engineering compatibility |
| Product cycle time | Products | `products.cycle_time` | Not copied; revision cycle time is authoritative for this configuration |
| Product material map/yield | MaterialManagement/Products | `part_material_map`, `yield_parts_per_kg`, snapshots | Not adopted as revision material identity; IPM-034 boundary |
| BOM/recipe identity | Products Manufacturing BOM foundation | `manufacturing_bom` and `manufacturing_bom_line` | Not mutated or duplicated; IPM-034 boundary |
| Planned production | ProductionPlans | `production_plans.planned_qty`, `runtime`, machine/product identity | No plan integration; IPM-036 boundary |
| Actual production | ProductionEntries | produced/rejected/good quantities | No entry integration; IPM-037 boundary |

No existing revision-linked process configuration or machine-specific molding
settings source was found. Machine temperature, pressure, speed, holding,
cooling, drying, and auxiliary settings therefore remain deferred rather than
being fabricated.

## Selected minimum model

IPM-033 adds six nullable fields to the existing `ipm_mold_revisions` row:

- `effective_cavity_count` — productive cavities used by calculations;
- `setup_duration_sec`;
- `mold_changeover_duration_sec`;
- `expected_process_loss_pct` — explicit engineering allowance, not actual
  yield;
- `part_weight_g`;
- `runner_sprue_weight_g`.

Existing `cavity_count` and `cycle_time_sec` remain the physical mold and
standard-cycle inputs. The fields are edited only on draft revisions and are
frozen with released, superseded, and archived revisions by the existing
revision lifecycle. No separate process-configuration table or approval
lifecycle is introduced.

Material identity, drying/preparation, machine-specific settings, and quality
requirements are deferred because their authoritative organization and
engineering contracts are not present in the current repository evidence.

## Calculations

The pure `MoldProcessConfigurationCalculator` supports:

- theoretical parts/hour:
  `3600 / cycle_time_sec * effective_cavity_count`;
- theoretical output for a positive duration in hours:
  `theoretical_parts_per_hour * duration_hours`;
- required cycles for a positive target:
  `ceil(target_good_parts / effective_cavity_count)`;
- gross material kilograms when explicit weights and loss are present:
  `required_cycles * ((part_weight_g * effective_cavity_count) + runner_sprue_weight_g)
  * (1 + expected_process_loss_pct / 100) / 1000`.

Results are rounded to four decimal places. Required cycles use upward
rounding. Missing or invalid inputs produce incomplete/unavailable results;
zero is accepted only where semantically valid (durations, runner/sprue
weight, and loss allowance). No utilization, downtime, machine availability,
OEE, guaranteed yield, scheduling, allocation, or safety assumption is
introduced.

## Boundaries and qualification

- Revision ownership remains Products/InjectionMolding and organization
  admission remains the existing Platform membership seam.
- Runtime mutation activation remains literally disabled.
- Compatibility remains IPM-032's explicit unresolved/unassessed boundary;
  process configuration does not confirm machine compatibility.
- No PLC, machine command, executable work instruction, or safety certification
  is represented.
- Fresh install, upgrade, and migration replay are exercised through the
  existing disposable IPM qualification runner.
- Browser acceptance remains environment-blocked for IPM-031/IPM-032 and is
  carried forward for IPM-033.

## Recommended IPM-034 scope

Based on the actual repository, IPM-034 should first resolve the authoritative
material identity and organization-scope contract for `materials`,
`part_material_map`, and the Manufacturing BOM item-reference foundation.
Only after that decision should it bind a released mold revision to material
requirements and distinguish engineering consumption from planned and actual
material movements.

## Validation evidence

- Database-free IPM-033 process configuration probe: **17/17**.
- IPM-020 governed disposable qualification: fresh migration, upgrade/replay,
  organization scoping, lifecycle schema, and **41/41** assertions passed.
- IPM-029 draft mutation acceptance: **45/45**.
- IPM-030 lifecycle/controller acceptance: **73/73**.
- Architecture gates: **PASS**.
- Deployment readiness: **PASS** in read-only verify mode.
- Browser acceptance remains environment-bound; no installed database,
  production, deployment, merge-to-main, or runtime activation was performed.
