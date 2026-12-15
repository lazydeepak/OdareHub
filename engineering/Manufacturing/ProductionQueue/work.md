# Manufacturing/ProductionQueue — Work

## Current Focus

State the current verified objective.

## In Progress

- None. OH-MFG-QUEUE-REPORT-01 completed 2026-12-15 (see Completed).

## Next

- [ ] Record the next confirmed task here.

## Blocked

- None recorded.

## Completed

- 2026-12-15 — OH-MFG-QUEUE-REPORT-01: queue report is now
  organization-admitted on persisted `production_plans.organization_id`
  (legacy NULL-owned plans excluded and disclosed; no Product/machine/
  creator-derived ownership), with queries extracted from the view into
  `ProductionQueueReportService` and definitions preserved (summary =
  open, today..+14 inclusive; status distribution = all statuses in
  window; machine = open, limit 15, scheduled volume only; focus = open,
  today..+2, limit 30 with LEFT JOINs preserving evidence for missing
  references). Export downloads the complete admitted window as
  formula-safe standard-quoted CSV. Canonical
  `/apps/manufacturing/production-queue/report|export` routes added; short
  paths redirect with query preserved; broken `/production-plans/{id}`
  focus links now use the canonical admitted edit destination. Probe
  **52/52**; record-admission **81/81**, Daily Orders **64/64**,
  organization-input **105/105**; architecture gates PASS. Database-backed
  and authenticated acceptance remain deferred. Evidence:
  `modules/ProductionQueue/Tests/probe_production_queue_report_export.php`.

## Evidence

- OH-MFG-QUEUE-REPORT-01: `modules/ProductionQueue/Tests/probe_production_queue_report_export.php`
  (**52/52**, database-free); architecture gates PASS (deletion family 28/28).
  No database was contacted; HTTP download and rendered behaviour unverified.
