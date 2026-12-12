# Leader Experience Dependency Reconciliation

**Date:** 2026-12-12
**Status:** Assessment complete. Two slices delivered (mold changeover estimate;
read-only shift exception board); the rest are blocked on explicit owner decisions.
**Owner record:** `engineering/Manufacturing/decisions.md`, `work.md`

## 1. Requested gaps

Five leader-experience gaps were requested:

1. shift exception board;
2. mold changeover readiness;
3. machine availability and maintenance;
4. staffing and skills;
5. scrap disposition and shift handover.

## 2. Delivered

**Mold changeover readiness** (commit `d01b1bf`): the existing ProductionPlans
readiness packet now reports a descriptive `mold_changeover` estimate from the
released revision's setup and changeover durations, labelled
`engineering_estimate_only`. Non-released revisions report
`revision_not_released`; missing catalog evidence reports `unavailable`. It is
not a schedule, reservation, or availability window.

Database-free coverage is **59/59**, and IPM-032 through IPM-043 remain green.

**Leader shift exception board** (read-only): the existing operator machines
view now shows one consolidated exception list (delayed, waiting QC, at risk),
deduplicated by machine/product/planned quantity, bounded to 20 rows, and
linked only to existing `/u/{username}/machines?machine_id=` filters. Labels are
owner-scoped under `apps/Manufacturing/Resources/lang/` and required no Core
edit (see §4). The probe is **14/14**.

## 3. Blocked gaps and the exact blocker

| Gap | What exists | Blocker | Recommended decision |
|---|---|---|---|
| Shift exception board | Delivered 2026-12-12: consolidated delayed/QC/risk queue on the operator machines view | None for the delivered scope; broader cross-domain exceptions would need plan, material, and mold reads | Extend only after the next authority decisions |
| Machine availability & maintenance | Free-form `machines.status`, `is_active`, mold maintenance history | No machine downtime/maintenance authority, no controlled status vocabulary, and nullable organization ownership has not been qualified in a database | Owner policy for maintenance authority; then a decision package like IPM-044A |
| Staffing & skills | Assignment and workspace profiles | No staffing or skills authority contract exists | Owner decision on whether Manufacturing owns a staffing read contract |
| Scrap disposition & handover | Production entries with good/rejected quantities; QC linkage | No disposition workflow (rework/reject/scrap) and no leader handover artifact | Owner decision on disposition authority and handover storage |
| Machine availability display | Packet already states `machine_availability.unavailable` | Same as machine availability above | Keep truthful `unavailable` until authority exists |

## 4. Key finding

Operator-layer localization can be extended without touching Core:
`load_locale()` loads `app/Locale/{lang}.php` first and then overlays owner
files from `apps/*/Resources/lang`, `apps/*/modules/*/Resources/lang`,
`plugins/*/Resources/lang`, and `apps/Studio/Tools/*/Resources/lang`, with the
owner value winning. The exception board proves this with `en`/`ja`/`ne`
labels supplied by Manufacturing.

Legacy operator keys remain in Core. Removing or migrating them is optional
cleanup that would require Core approval; additive owner-scoped work does not.

## 5. Non-goals

No new scheduling, reservation, allocation, availability, staffing, inventory,
disposition, release, or execution authority is created by this record. No
database, migration execution, browser acceptance, deployment, activation, or
Core change occurred.
