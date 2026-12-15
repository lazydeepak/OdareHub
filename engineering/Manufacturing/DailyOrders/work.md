# Manufacturing/DailyOrders — Work

## Current Focus

State the current verified objective.

## In Progress

- None. OH-MFG-REPORT-EXPORT-01 completed 2026-12-15 (see Completed).

## Next

- [ ] Record the next confirmed task here.

## Blocked

- None recorded.

## Completed

- 2026-12-15 — OH-MFG-WIDGET-SCOPE-01 (DailyOrders half): widget figures now
  reuse the organization-scoped report summary with scope-keyed caching and
  fail-closed scope states; canonical scoped report/export navigation.
  Probe `apps/Manufacturing/Tests/probe_widget_organization_scope.php`
  (**34/34**); Daily Orders report probe **64/64** (its no-swallow assertion
  scoped to the summary query after widget enumeration was added).

- 2026-12-15 — OH-MFG-REPORT-EXPORT-01: Daily Orders report is now
  organization-admitted (current Product organization via
  `OrganizationSelectionInput` + `ProductOrganizationScope`; no global or
  legacy fallback) and Export downloads the complete admitted 7-day/overdue
  open-order CSV with spreadsheet formula-injection protection, replacing the
  placeholder export page on the route. Report queries moved from the view
  into `DailyOrderReportService` with definitions preserved; query failure now
  renders a localized unavailable state instead of zero demand. Probe
  **58/58** (pure CSV/selection behaviour + source contracts); Order 360
  **33/33**, organization-input **105/105**, IPM-038 **38/38**; architecture
  gates PASS. Database-backed filtering and authenticated browser acceptance
  remain deferred. Evidence:
  `modules/DailyOrders/Tests/probe_daily_order_report_export.php`.

- 2026-12-15 — OH-MFG-ORDER360-QC-01: Order 360 now classifies QC rows as this
  order, other order, absent reference, or invalid reference, with separate
  groups and a reference caveat. SQL, record visibility, and the existing QC
  edit link are unchanged. Probe **33/33**; architecture gates PASS.
  Evidence: `modules/DailyOrders/Tests/probe_order360_qc_relations.php`.

## Evidence

- OH-MFG-REPORT-EXPORT-01: `modules/DailyOrders/Tests/probe_daily_order_report_export.php`
  (**58/58**, database-free); architecture gates PASS (deletion family 28/28).
  No database was contacted; HTTP download and rendered behaviour unverified.
