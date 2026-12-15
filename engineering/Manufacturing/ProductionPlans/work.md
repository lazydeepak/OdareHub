# Manufacturing/ProductionPlans — Work

## Current Focus

State the current verified objective.

## In Progress

- None. OH-MFG-RECORD-AUTH-01 completed 2026-12-15 (see Completed).

## Next

- [ ] Record the next confirmed task here.

## Blocked

- None recorded.

## Completed

- 2026-12-15 — OH-MFG-PLAN-REPORT-01: the two-week schedule is now one
  admitted report definition shared by screen report, HTML print, PDF and
  CSV — persisted `organization_id` admission (legacy NULL-owned excluded
  and disclosed), preserved today..+13 inclusive window and all-status
  coverage, LEFT JOIN reference preservation, explicit field selection.
  Module report/export routes enforce the declared
  `workflow.production_plan.approve` permission through ACL in addition to
  their existing route gate; app-level print/PDF keep their distinct
  route-access contracts (Report Runtime Contract distinctions preserved).
  Selector enumerates eligible organizations up front via the existing
  membership seam with Platform company names. Probe **54/54**; record
  admission **81/81**, IPM-043 **50/50**, IPM-036A **39/39**, edit feedback
  **31/31**, ProductionQueue **52/52**, DailyOrders **64/64**,
  organization-input **105/105**; architecture gates PASS. Database-backed
  filtering, generated-PDF visual acceptance, browser printing and
  authenticated downloads remain deferred. Evidence:
  `modules/ProductionPlans/Tests/probe_production_plan_schedule_report.php`.

- 2026-12-15 — OH-MFG-RECORD-AUTH-01: organization-owned plans are now
  admitted by persisted-organization membership across index, detail/edit,
  full update, added-by reassignment, submit/reopen/supervisory workflow
  actions, delete, and individual print/PDF — via the new
  `ProductionPlanRecordAdmissionService` seam (legacy NULL behavior
  preserved; malformed/nonpositive persisted identities, unavailable or
  malformed membership evidence, and explicit organization contradictions
  fail closed). The canonical update handler now reuses the single
  `ProductionPlanService::pinnedFieldViolation` pure guard (decimal-
  normalized quantity, integer Product identity; no EntityStore reroute)
  and validates replacement-Product organization for owned plans; full,
  added-by, and delete mutations bind the admitted persisted organization
  (`organization_id <=> ?`). Probe **81/81** (incl. bounded numeric
  correction: SQL-NULL-only legacy predicate, verdict whitelist, overflow-safe
  identity compare, DECIMAL(14,2)-scale float normalization, persisted-value
  preservation on unchanged pinned writes); IPM-036 **25/25**, IPM-036A
  **39/39**, IPM-043 **50/50**, IPM-044A **59/59**, organization-input
  **105/105**, edit-feedback **31/31**, Daily Orders **64/64**; architecture
  gates PASS. Database-backed concurrency and authenticated browser
  acceptance remain deferred. Evidence:
  `modules/ProductionPlans/Tests/probe_production_plan_record_admission.php`.

## Evidence

- OH-MFG-RECORD-AUTH-01: `modules/ProductionPlans/Tests/probe_production_plan_record_admission.php`
  (**81/81**, database-free); architecture gates PASS (deletion family 28/28).
  No database was contacted; mutations were not executed.
