# Manufacturing/ProductionQueue — Decisions

## Decision Log

### 2026-12-15 — Organization-admitted queue report and CSV export (OH-MFG-QUEUE-REPORT-01)

**Status:** Accepted and implemented.

**Context**
The queue report executed global SQL inside the view with no organization
predicate, its export rendered a placeholder page, and its focus links
pointed to an unregistered `/production-plans/{id}` destination.

**Decision**
Reuse the established report pattern: strict `OrganizationSelectionInput`
plus `ProductOrganizationScope` membership resolution; every query binds
the admitted persisted `production_plans.organization_id`. Unlike the
ProductionPlans index, this explicitly organization-selected report
excludes legacy NULL-owned plans and discloses that scope. Existing
definitions are preserved exactly — summary over open plans today..+14
inclusive, status distribution over all statuses in the window, machine
distribution over open plans limited to 15 groups (scheduled volume, not
availability/utilization), focus list over open plans today..+2 limited
to 30 — with LEFT JOINs so missing Product/machine references preserve
plan evidence honestly. Export downloads the complete admitted window
with standard-quoted (empty-escape), formula-neutralized CSV. Canonical
`/apps/manufacturing/production-queue/report|export` routes are primary;
the previous short paths redirect with query strings preserved. Focus
links use the canonical admitted `/production-plans/edit?id=` destination.
The declared `export_view` placeholder is retained for the registry/gate
contract and bypassed by the route (established precedent).

**Consequences**
Cross-organization queue pressure is no longer aggregated for app-access
users in this report; legacy plans are invisible here (unchanged in the
operational queue and ProductionPlans index). Canonical queue calculation,
the disabled-app fallback, and widget aggregates are unchanged.

**Evidence**
`modules/ProductionQueue/Services/ProductionQueueReportService.php`,
`modules/ProductionQueue/Controllers/ProductionQueueController.php`,
`modules/ProductionQueue/Views/report.php`, module `Resources/lang/{en,ja,ne}.php`,
`modules/ProductionQueue/Tests/probe_production_queue_report_export.php` (**52/52**).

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
