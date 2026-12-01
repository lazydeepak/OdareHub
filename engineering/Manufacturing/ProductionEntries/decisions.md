# Manufacturing/ProductionEntries — Decisions

## Decision Log

### 2026-12-01 — IPM-037 planning reference integration
**Status:** Accepted — bounded implementation and second-pass review complete.

**Context**

ProductionEntries is the existing execution-record owner, but it has no plan,
organization, pinned revision, engineering snapshot, execution timing, or
explicit actual-resource fields. ProductionPlans approval is a planning
transition and is not an independently proven production-order release.

**Decision**

Reuse the existing ProductionEntries CRUD, workflow, ledger, audit, and routes.
For opt-in IPM-036 plans only, persist a nullable organization-scoped
`production_plan_id` plus immutable Product-compatible mold/revision identity,
planned-machine/quantity snapshots, contract marker, and exact engineering,
assumption, and calculation snapshots. Mark the relationship
`planning_reference` and admit only authorized `InProgress` plans. Record
optional start/finish/duration/setup/changeover/downtime/cycle and rejection
details through the same entry record; do not add operator/staff,
inventory/material, allocation, scheduling, telemetry, or release lifecycles.

Legacy entries remain nullable and retain existing behavior. IPM linked
entries cannot change their Product or historical plan/reference fields.
Planned-versus-recorded reporting sums only entries linked to the selected
plan; unlinked legacy entries are not attributed to an IPM plan.

**Consequences**

ProductionEntries can record multiple actual entries against one eligible plan
without duplicating execution persistence or double-counting IPM queue totals.
Actual machine, staff, material, and production-release semantics remain
explicitly bounded or unresolved. Disposable qualification remains blocked
without owner-controlled `OH_IPM_*` evidence.

**Evidence**

`docs/architecture/ipm/ipm-037-production-entry-integration-2026-12-01.md`;
database-free contract probe `32/32`.

### YYYY-MM-DD — Decision title
**Status:** Proposed / Accepted / Superseded

**Context**
Why the decision was needed.

**Decision**
What was decided.

**Consequences**
What this enables, constrains, or requires next.

**Evidence**
Relevant validation, source references, or implementation links.
