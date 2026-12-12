# Leader Experience Dependency Reconciliation

**Date:** 2026-12-12
**Status:** Assessment complete. One slice delivered (mold changeover estimate);
the rest are blocked on explicit owner decisions.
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

## 3. Blocked gaps and the exact blocker

| Gap | What exists | Blocker | Recommended decision |
|---|---|---|---|
| Shift exception board | Operator machine view already exposes `delayed_jobs`, `waiting_qc`, and scope-filtered KPIs; plan packets expose machine and changeover states | Operator machine labels are defined in `app/Locale/{en,ja,ne}.php`, which is **Core and locked**. A new board heading/state cannot be localized without a Core edit or a locale-ownership migration | Approve either (a) a bounded Core locale addition, or (b) migrating operator-layer keys to owner-scoped `Resources/lang` under the v1 contract. Option (b) is architecturally correct; (a) is smaller |
| Machine availability & maintenance | Free-form `machines.status`, `is_active`, mold maintenance history | No machine downtime/maintenance authority, no controlled status vocabulary, and nullable organization ownership has not been qualified in a database | Owner policy for maintenance authority; then a decision package like IPM-044A |
| Staffing & skills | Assignment and workspace profiles | No staffing or skills authority contract exists | Owner decision on whether Manufacturing owns a staffing read contract |
| Scrap disposition & handover | Production entries with good/rejected quantities; QC linkage | No disposition workflow (rework/reject/scrap) and no leader handover artifact | Owner decision on disposition authority and handover storage |
| Machine availability display | Packet already states `machine_availability.unavailable` | Same as machine availability above | Keep truthful `unavailable` until authority exists |

## 4. Key finding

The operator layer's localization debt is now an implementation blocker, not a
cosmetic issue: owner-driven operator features cannot add labels without
touching Core or migrating key ownership. That decision should precede the
shift exception board.

## 5. Non-goals

No new scheduling, reservation, allocation, availability, staffing, inventory,
disposition, release, or execution authority is created by this record. No
database, migration execution, browser acceptance, deployment, activation, or
Core change occurred.
