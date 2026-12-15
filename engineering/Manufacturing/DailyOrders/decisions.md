# Manufacturing/DailyOrders — Decisions

## Decision Log

### 2026-12-15 — Organization-scoped DailyOrders widget reuses the report summary (OH-MFG-WIDGET-SCOPE-01)

**Status:** Accepted and implemented.

**Context**
The widget maintained its own global snapshot query behind an unkeyed
static cache, presenting cross-organization demand as the viewer's demand.

**Decision**
The widget resolves one admitted organization (validated explicit host
candidate, else the single eligible membership via the report service's
existing-seam enumeration; multiple memberships require selection in the
admitted report; missing/invalid/unavailable evidence fails closed with a
localized scope state and no figures). Figures come from the shared
`DailyOrderReportService::summary()` definition, cached per organization
only (failures are never cached as zeros), labeled with the organization
scope. Navigation uses the canonical admitted report/export with the
organization context; the quick-filter form targeting the
non-organization-admitted demand index is suppressed.

**Evidence**
`DailyOrderWidgetRegistry::{contribute,resolveWidgetScope,snapshot}`,
`DailyOrderReportService::eligibleMembershipsForCurrentUser`,
`apps/Manufacturing/Tests/probe_widget_organization_scope.php` (**34/34**).

### 2026-12-15 — Organization-admitted Daily Orders report and CSV export (OH-MFG-REPORT-EXPORT-01)

**Status:** Accepted and implemented.

**Context**
The Daily Orders report queried all organizations from SQL embedded in the
view, and its Export route rendered a placeholder page instead of a file.
No approved DailyOrders contract requires global administrative visibility
for this report; its declaration requires only `app.manufacturing.access`.

**Decision**
Reuse the existing admission contracts: strict three-state
`OrganizationSelectionInput` plus membership resolution through
`ProductOrganizationScope`. An order is in report scope only when its
ordered Product **currently** belongs to the admitted organization — a
current-ownership admission boundary for reporting, not immutable
historical order ownership. Absent, invalid and non-member selections fail
closed with localized states; there is no global or legacy fallback and no
backfill. Query definitions (open/overdue/7-day/shortage/coverage) are
preserved exactly and extracted into `DailyOrderReportService`; the status
distribution keeps covering all statuses while the summary/list/count
exclude terminal statuses. The screen preview stays limited to 20 rows and
is labeled as such; CSV export downloads the complete admitted set with
formula-injection neutralization for text cells and numeric preservation.

The declared `export_view` and placeholder view file are retained because
`check_business_app_module_contracts.sh` requires the declaration field for
every declared report (the ProductionEntries precedent); the export route
bypasses the placeholder and delivers the controller CSV. Retiring the
declaration would require a separate architecture-gate decision.

**Consequences**
Cross-organization demand is no longer aggregated for app-access users in
this report. Users without a selected/member organization see guidance
states instead of data. Exported evidence matches the screen by sharing
one service. The widget summary snapshot remains global (recorded
follow-up, unchanged here). The ProductionEntries CSV lacks the same
formula-injection protection; recorded as a separate hardening candidate,
not changed by this assignment.

**Evidence**
`modules/DailyOrders/Services/DailyOrderReportService.php`,
`modules/DailyOrders/Controllers/DailyOrdersController.php`
(`report()`/`export()`/`resolveReportAdmission()`),
`modules/DailyOrders/Views/report.php`,
`modules/DailyOrders/Tests/probe_daily_order_report_export.php` (**58/58**).

### 2026-12-15 — Order 360 inspection relationship classification

**Status:** Accepted and implemented.

**Context**
Order 360 selected QC entries by `daily_order_id` OR Product/date and rendered
them all under "Linked QC Entries". `daily_order_id` is a nullable, unvalidated,
non-FK recorded reference, so the label overstated the relationship.

**Decision**
Classify every returned row into exactly one relationship: this order, other
order, absent reference, or invalid reference. Render separate groups with a
caveat that a recorded reference is not exact production-entry linkage. Preserve
other-order evidence in its own group. The SQL selection, record visibility, and
the existing QC edit link are unchanged.

**Consequences**
Contextual history stays useful without being presented as linked. Malformed
identifiers are never coerced into an order identity.

**Evidence**
`apps/Manufacturing/Services/Order360Service.php` (`classifyQcOrderReference`,
`groupQcOrderRelations`), `Views/daily_orders/order_360.php`, and
`modules/DailyOrders/Tests/probe_order360_qc_relations.php` (**33/33**).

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
