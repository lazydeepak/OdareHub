# OH-AUTO3-003 — SBAIO Leave Security Containment and Independent Milestone Selection

**Date:** 2026-10-22  
**Mode:** Read-only repository verification and planning  
**OH-AUTO3-002 status:** **BLOCKED — accepted**  
**Selected next milestone:** **OH-AUTO3-004 — SBAIO Customers bounded admin workflow**  
**Implementation authorized:** No

## 1. Executive summary

The OH-AUTO3-002 security finding is accepted and preserved. No SBAIO Leave
self-service, staff identity mapping, approval workflow, or provider restoration
should be implemented.

Static analysis shows that Leave is conditionally reachable through normal
production route loading when its module is installed and active. The routes
are protected by authentication, SBAIO app assignment, and module/path policy,
but those controls are not record-level authorization. The existing Leave
controller remains capable of broad reads and browser-selected staff/status
writes whenever an authorized app-level caller reaches it.

This assessment does not claim a live exploit or current production activation;
no database, browser, HTTP, or module activation operation was performed.

The smallest safe containment is to preserve sensitive-provider suppression and
prevent unreviewed Leave writes/approval exposure until an owner-approved
identity and lifecycle contract exists. A separate, bounded SBAIO Customers
admin workflow is selected as OH-AUTO3-004 because it does not depend on Staff
identity, Leave authorization, Auto 1/2 work, or schema changes.

## 2. Preserved OH-AUTO3-002 decision

`docs/architecture/oh-auto3-002-sbaio-staff-identity-leave-authorization-contract-2026-10-22.md`
remains **BLOCKED**.

Do not:

- add employee Leave self-service;
- add a provisional `users.email` or employee-code match;
- add Staff/user mappings or new ACL fields as a shortcut;
- trust hidden or disabled browser fields as security controls;
- add Leave approval/rejection/cancellation workflows;
- restore SBAIO personnel, Leave, attendance, payroll, or watchlist host data;
- modify Auto 1/2 work or reopen the OH-AUTO2 SBAIO incident boundary.

## 3. Existing Leave execution and authorization graph

```text
module lifecycle / runtime registry
  -> if installed and active, load Leave plugin.json entry routes.php
  -> /apps/sbaio/leave* request
  -> Base bootstrap assignment policy (when loaded)
  -> Auth::requireAppAccess('sbaio')
       - authenticated session required
       - platform_admin bypass
       - otherwise assigned_apps contains sbaio
  -> UserDashboardAssignmentService route decision
       - app path: sbaio
       - module path: sbaio_leave
       - route/module assignment checks
  -> LeaveController
       GET /apps/sbaio/leave
         - all recent Leave rows
         - active Staff selector
         - holiday rows
       POST /apps/sbaio/leave/create
         - CSRF only
         - browser staff_id
         - browser leave_status
         - insert
       GET /report and /export
         - broad report/export queries
  -> Timecards
       approved Leave rows -> leave day classification -> timecard records
```

### Source evidence

| Path | Evidence |
|---|---|
| `apps/SBAIO/modules/Leave/plugin.json:19-51` | Active-only routes/menus/widgets/reports and required tables |
| `app/Services/AppRuntimeLoader.php:49-70` | Active runtime entries load their declared route file |
| `app/Services/ModuleLifecycleService.php:35-56,101-107` | Installed/status state is tracked; inactive modules are not configured as active |
| `apps/SBAIO/modules/Leave/routes.php:11-57` | GET, create, holiday, report, and export endpoints |
| `app/Core/Auth.php:224-254` | App-level SBAIO assignment gate and platform-admin bypass |
| `plugins/Base/Services/UserDashboardAssignmentService.php:842-847,2283-2374` | Leave module route mapping and assignment/module checks |
| `apps/SBAIO/modules/Leave/Controllers/LeaveController.php:11-63` | Broad read and browser-controlled create path |
| `apps/SBAIO/modules/Leave/Views/index.php:29-47` | Staff selector and editable status field |
| `apps/SBAIO/modules/Leave/Services/LeaveWidgetRegistry.php:65-115` | Broad pending Leave count/list if this provider is admitted |
| `apps/SBAIO/modules/Timecards/Services/TimecardGenerationService.php:64-95` | Approved Leave is consumed for generated timecards |

## 4. Reachability classification

| Surface | Static classification | Reason |
|---|---|---|
| Leave source and manifest | Present | `plugin.json`, routes, controller, views, schema, report/export exist |
| Normal route loading | **Conditionally reachable** | Runtime loader loads active installed module entries; current active DB state was not inspected |
| Admin/app route | **Reachable when active and assigned** | `requireAppAccess('sbaio')`; platform admin bypass; module/path policy applies |
| Non-admin assigned SBAIO user | **Potentially reachable** | App/module assignment is not a Staff-record or Leave-record permission |
| Platform administrator | **Reachable by explicit platform authority** | `Auth::requireAppAccess()` bypasses app assignment for platform admins |
| Anonymous user | Blocked | `Auth::requireAppAccess()` redirects to login |
| Disabled account | Blocked when account-status contract is available | `Auth::isLoggedIn()` rejects inactive account state |
| Operator `/u` Leave tab | **Navigation-linked to admin route** | `apps/SBAIO/Views/operator/sbaio.php` targets `/apps/sbaio/leave`; it is not a jailed self-service endpoint |
| `/me` sensitive Leave host provider | **Suppressed by accepted decision** | SBAIO host contribution returns no sensitive summary/monitoring data; this does not repair canonical Leave routes |
| Leave widget provider | **Admission-controlled, source is unsafe if admitted** | Provider performs unscoped pending count/list; accepted suppression remains required |
| Timecard downstream consumer | **Reachable through existing generation/service paths** | It selects approved Leave by date or staff ID; no provenance check was found |

### Exposure conclusion

The vulnerable behaviors are **conditionally reachable existing-route behavior**,
not merely dead or hypothetical code. They require the Leave module to be
active and the caller to pass existing app/module access checks. Static evidence
does not establish whether the module is active in any particular deployment,
and this assessment makes no production exploitability claim.

## 5. Minimum containment requirements

These are containment requirements, not implementation instructions for this
assignment.

### Immediate containment — smallest safe boundary

1. Retain suppression of all SBAIO personnel/Leave host summaries, watchlists,
   and widgets. Do not broaden `/me`, operator, or display exposure.
2. Do not enable or expose Leave to general assigned-app users as an employee
   workflow. Until record-level authority exists, Leave writes and approval
   semantics require an explicitly authorized administrative boundary.
3. Ensure any operational deployment decision treats the existing Leave create
   endpoint as unsafe for self-service. Hiding `staff_id` or `leave_status` in
   HTML is not containment.
4. Do not treat existing `approved` rows as newly trustworthy. The current
   schema cannot distinguish a properly authorized approval from a forged or
   legacy status based on source evidence alone.
5. Preserve the OH-AUTO2 incident and database restrictions. Any assessment of
   existing data requires separate authorization and must not use the repository
   database configuration.

### Required larger correction before Leave reopens

- authoritative exactly-one user/Staff identity with missing/duplicate/inactive
  fail-closed states;
- organization/tenant and supervisor scope where applicable;
- server-derived ownership predicates on every Leave read/write/report/export;
- server-owned pending status for employee submission;
- separate approval authority and actor attribution;
- finite transition rules and immutable transition history;
- a policy for legacy/unverified approved rows before Timecard consumption;
- isolated static/fixture proof followed by separately authorized disposable
  runtime acceptance.

### What is deliberately not proposed

No UI-only field removal, client-side validation, email matching, hidden input,
route alias, broad ACL grant, or restoration of suppressed providers is a safe
containment measure.

## 6. Timecard downstream-risk assessment

The risk is direct:

1. Leave creation accepts a browser-selected `staff_id`.
2. A browser-selected `leave_status` can be `approved`.
3. An approved row receives `approved_by='system'` and `approved_at`.
4. `TimecardGenerationService` selects approved Leave rows for a date range.
5. It indexes those rows by numeric `staff_id` and marks matching days as
   `leave`.
6. Generated daily and period timecards therefore inherit the unverified Leave
   decision.

`TimecardService` also reads approved Leave for a selected staff ID and date
range. No approval provenance, request owner, transition history, or separate
authorization predicate was found in either consumer. This is a downstream
integrity risk; no database state was inspected and no impact is claimed.

## 7. Updated Auto 3 backlog ranking

This ranking reuses OH-AUTO3-001’s top ten, removes blocked/deferred/overlapping
items from immediate selection, and narrows G7 to an independent non-personnel
workflow. Ranking is not implementation authorization.

| Rank | Candidate | Disposition |
|---:|---|---|
| 1 | **SBAIO Customers bounded admin create/list workflow** | **Selected OH-AUTO3-004**; existing module, no Staff identity, no schema change, database-free contract/fixture validation possible |
| 2 | SBAIO Leave self-service | Deferred; OH-AUTO3-002 security block |
| 3 | SBAIO Leave approval/review queue | Deferred; depends on the same missing identity, scope, lifecycle, and audit contracts |
| 4 | Inventory location/warehouse/transfer workflow | Not selected; requires owner/schema foundation and migration decisions |
| 5 | Shared Parties adoption | Not selected; cross-owner identity/data migration dependency |
| 6 | Manufacturing dispatch operator lifecycle | Excluded; Auto 2 MFG-001/MFG-002 blocked and owned |
| 7 | Procurement approval/cancellation/PO handoff | Excluded; Auto 2 deferred mutation scope |
| 8 | Procurement receiving operator workflow | Excluded; Auto 2/inventory/rollback dependencies |
| 9 | Hospitality folio charge/void | Excluded; active Hospitality planning and money/audit authority |
| 10 | Hospitality reservation modification or Assembly/QC completion | Excluded; existing Auto 2/Hospitality or Manufacturing ownership and acceptance dependencies |

## 8. Selected OH-AUTO3-004 milestone

### Name

**OH-AUTO3-004 — SBAIO Customers bounded admin create/list workflow**

### Why it is independently actionable

- It is a real SBAIO business workflow, not a cosmetic refactor.
- It does not use `sbaio_staff`, Leave, attendance, payroll, or Timecards.
- It does not require a user-to-Staff mapping or sensitive host contribution.
- It does not overlap any recorded Auto 1/2 assignment found in the registry.
- The existing `sbaio_customers` table is sufficient for a bounded create/list
  slice; no migration is proposed.
- Existing `/apps/sbaio/customers` routes already establish the canonical owner
  surface and app-level authentication boundary.

### Proposed implementation scope — not authorized yet

Candidate files, pending Planner acceptance:

- `apps/SBAIO/modules/Customers/Controllers/CustomersController.php`
- `apps/SBAIO/modules/Customers/Services/CustomersService.php`
- `apps/SBAIO/modules/Customers/Views/index.php`
- `apps/SBAIO/modules/Customers/Resources/lang/{en,ja,ne}.php`
- new database-free focused probe under `apps/SBAIO/Tests/`

No route, schema, Core, operator, display, host-provider, or Studio change is
part of the proposed slice. The existing admin routes remain canonical.

### Acceptance criteria

1. Existing GET/POST canonical customer routes remain under
   `/apps/sbaio/customers`.
2. App access and CSRF checks remain server-side and occur before the create
   operation.
3. Customer name is validated server-side; optional email is validated when
   supplied; status accepts only an owner-approved finite set.
4. Browser input cannot silently select Staff identity, Leave status, approval,
   or any personnel record because the slice has no such dependency.
5. List output remains bounded and limited to the Customers module’s existing
   fields; no `/u`, `/me`, `/displays`, or host-provider contribution is added.
6. EN/JA/NE labels remain localized and no new schema/migration is required.
7. Database-free probe coverage verifies route scope, CSRF/app-gate anchors,
   required-field validation, optional-email validation, status allowlist,
   bounded list behavior, and absence of Staff/Leave coupling.
8. No database, browser, HTTP, module activation, commit, push, or deployment
   operation is implied until separately authorized.

### Dependencies and authority requirements

- SBAIO owner approval for the bounded Customers behavior and status values.
- Planner acceptance and reservation of OH-AUTO3-004.
- Existing app/module lifecycle and `sbaio_customers` schema availability.
- No new identity, ACL, Core, schema, or Auto 1/2 authority is required.

## 9. Assessment boundaries

- Static repository analysis only.
- No database connection or SQL execution.
- No browser or HTTP testing.
- No module activation or lifecycle operation.
- No source/runtime implementation changes.
- No Auto 1/2 files or workstreams modified.
- Existing unrelated working-tree artifacts remain preserved.

## 10. Final containment decision

**Containment state: RETAIN SUPPRESSION / DO NOT IMPLEMENT LEAVE.**

The existing Leave path is conditionally reachable behind app/module access,
but its record-level controls are insufficient. The accepted security boundary
must remain in place while Auto 3 proceeds independently with the proposed
Customers milestone, pending Planner acceptance of OH-AUTO3-004.
