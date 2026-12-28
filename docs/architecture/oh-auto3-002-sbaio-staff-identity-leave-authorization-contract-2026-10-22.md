# OH-AUTO3-002 — SBAIO Staff Identity and Leave Authorization Contract

**Date:** 2026-10-22  
**Repository:** `/Users/lazydeepak/dev/OdareHub`  
**Mode:** Read-only source and contract assessment  
**Decision:** **BLOCKED**  
**Implementation authorized:** No

## 1. Executive decision

Employee self-service Leave cannot safely proceed on the current contracts.

The repository proves authenticated application identity and app/module route
assignment, but it does **not** prove an authenticated-user-to-`sbaio_staff`
relationship. The Staff record has no `user_id`, organization membership, or
unique enforced identity binding. Its nullable `email` is not unique and is
not used by any Leave authorization path.

The existing Leave route is therefore an app-level administrative surface, not
a record-level self-service surface. It lists broad Leave data and accepts a
browser-supplied `staff_id` and `leave_status` on create. A caller with SBAIO
app/module access could select another staff record or submit an immediately
approved request. No existing contract restricts reads, writes, or approval
authority to the authenticated employee or an authorized subordinate scope.

This is consistent with the accepted SBAIO decisions to suppress personnel and
Leave host providers until record-level authorization exists:
`engineering/SBAIO/decisions.md`, OH-AUTO2-105 and OH-AUTO2-108.

## 2. OH-AUTO3-001 continuity and Auto 1/2 independence

The local OH-AUTO3-001 artifact is present at:

`docs/architecture/oh-auto3-001-product-readiness-functional-gap-audit-2026-10-22.md`

Its status is “Audit complete; Auto 3 implementation cycle remains open.” The
artifact is untracked and was not found on the remote default branch during the
preceding continuity check. It remains local evidence, not a published remote
baseline.

OH-AUTO3-001 explicitly made Leave self-service conditional on:

- a unique authenticated-user-to-staff identity contract;
- fail-closed missing, duplicate, inactive, and cross-context handling;
- server-derived staff identity rather than browser `staff_id`;
- pending-only self-service creation;
- no approval, rejection, cancellation, holiday administration, or broad
  personnel summaries in the proposed slice.

No Auto 1 or Auto 2 assignment supplies this missing contract. The assignment
registry records SBAIO personnel authorization suppression under OH-AUTO2-105,
OH-AUTO2-105B/R, OH-AUTO2-105S, OH-AUTO2-106, and OH-AUTO2-108. Those records
must remain independent and are not authorization for Leave implementation.

## 3. Staff identity relationship diagram

```text
authenticated request/session
        |
        v
users.id ------------------------------+
users.email (unique)                   |
users.username (optional/compatibility)|
users.role / authority_role             |
account_status / auth session version   |
        |                               |
        v                               v
Auth::user()                    UserDashboardAssignmentService
                                - assigned_apps
                                - module_visibility
                                - permissions
                                - scopes
                                - operational roles
                                - workspace profile

        X  no source-backed join or ownership edge

sbaio_staff.id
sbaio_staff.employee_code (nullable, not unique)
sbaio_staff.email (nullable, not unique)
sbaio_staff.employment_status
sbaio_staff.status
sbaio_staff.department_name / branch_name
        |
        v
sbaio_leave_requests.staff_id (nullable, no declared FK)
```

The only practical relationship currently visible in source is a manually
selected numeric `staff_id` submitted to Leave. Email, employee code, name,
department, and branch are data fields, not an authenticated ownership
contract. Organization, tenant, supervisor, and subordinate relationships are
absent from the Staff schema inspected for this assessment.

## 4. Existing authorization execution graph

```text
HTTP request
  -> public/bootstrap and Base route enforcement
  -> Auth::isLoggedIn()
       - session user_id
       - optional users.account_status active check
       - optional auth_session_version check
  -> Auth::requireAppAccess('sbaio')
       - platform_admin bypass
       - otherwise assigned_apps contains sbaio
  -> UserDashboardAssignmentService::routeAccessDecision()
       - app path maps to app=sbaio
       - /apps/sbaio/leave maps to module=sbaio_leave
       - module visibility / route tokens / app assignment checks
  -> LeaveController
       - GET: broad Leave rows, holidays, active Staff choices
       - POST: CSRF, then browser-supplied staff_id and status
  -> database query/write
```

This graph establishes route and capability access only. It contains no step
that resolves a staff record from `Auth::user()`, verifies ownership of a Leave
row, checks supervisor-to-subordinate authority, or binds an approval actor.
The `scope` values returned by `UserDashboardAssignmentService` are generic
assignment scopes and are not mapped to `sbaio_staff.id` by the Leave code.

Relevant source evidence:

- `app/Core/Auth.php:68-111` — session user and active-account resolution.
- `app/Core/Auth.php:220-254` — app assignment gate; platform-admin bypass.
- `plugins/Base/Services/UserDashboardAssignmentService.php:1935-2130` — user
  context, assignments, permissions, roles, and scopes.
- `plugins/Base/Services/UserDashboardAssignmentService.php:2283-2374` — route
  decision and module/app checks.
- `plugins/Base/Services/UserDashboardAssignmentService.php:796-846` — Leave
  module synonym and `/apps/sbaio/leave` path mapping.
- `apps/SBAIO/modules/Leave/routes.php:11-23` — all Leave index/create routes
  use `requireAppAccess('sbaio')`, not record-level authorization.

## 5. Leave domain capability assessment

| Capability | Existing evidence | Assessment |
|---|---|---|
| Leave request ownership | `sbaio_leave_requests.staff_id` only | **Missing** authenticated owner binding; nullable and no FK |
| Request submission | `LeaveController::createLeave()` | **Present but unsafe**; browser chooses staff and status |
| Own-request status retrieval | Index selects all rows | **Missing**; no user/staff predicate |
| Approval/rejection | Status field and report labels only | **Missing** transition service/endpoint/policy |
| Audit history | `approved_by`, `approved_at`, timestamps | **Insufficient**; no actor identity/history/events; approved actor is literal `system` |
| Valid lifecycle transitions | Free-form POST `leave_status` | **Missing**; no allowlist or transition graph |
| Employment validity | Staff selection filters `employment_status` only | **Incomplete**; no identity resolution and no consistent `status` enforcement |
| Organization/tenant scope | No Staff or Leave organization key | **Missing** |
| Supervisor scope | No supervisor/reporting relation or policy | **Missing** |
| Timecard integration | Approved Leave is consumed by timecard generation | **Present downstream, increases risk**; unsafe approved records affect attendance/timecards |
| Host/operator exposure | Sensitive SBAIO providers suppressed | **Correct containment**, not a self-service contract |

Specific source evidence:

- `apps/SBAIO/modules/Staff/install.php:7-34` defines Staff without `user_id`,
  organization/tenant, supervisor, or uniqueness on email/employee code.
- `apps/SBAIO/modules/Staff/Controllers/StaffController.php:34-65` accepts
  nullable identity fields without creating a user relationship.
- `apps/SBAIO/modules/Leave/install.php:7-24` defines nullable `staff_id`, no
  foreign key, no requester/creator, organization, transition, or history data.
- `apps/SBAIO/modules/Leave/Controllers/LeaveController.php:11-63` performs
  broad reads and inserts browser-controlled staff/status values.
- `apps/SBAIO/modules/Leave/Views/index.php:29-47` exposes the staff selector
  and editable text status with default `approved`.
- `apps/SBAIO/modules/Timecards/Services/TimecardGenerationService.php:64-66`
  consumes every approved Leave row in the requested date range.
- `apps/SBAIO/modules/Timecards/Services/TimecardService.php:190-196`
  consumes approved Leave by the selected numeric staff ID.

## 6. Record-level access matrix

| Actor / condition | Current route result | Record-level result | Required self-service result | Evidence |
|---|---|---|---|---|
| Authenticated employee with unique staff identity | SBAIO app/module access if assigned | **Not proven**; no mapping exists | Own rows only; server-derived staff ID | `Auth.php`; Staff schema; Leave controller |
| Employee selects another `staff_id` | Route may allow if SBAIO assigned | **Not blocked** by Leave controller | Reject/ignore client ID | `LeaveController.php:38-60` |
| Employee submits `approved` status | Route may allow if SBAIO assigned | **Not blocked**; record can be immediately approved | Force pending; no self-approval | `LeaveController.php:56-59`; `Views/index.php:45` |
| Employee reads Leave index | Route may allow if SBAIO assigned | **All returned rows** | Exact owner predicate before lookup | `LeaveController.php:13-21` |
| Supervisor reads subordinate records | No subordinate route/policy distinction | **Not proven**; no reporting relation | Explicit subordinate scope and permission | Staff schema; assignment context |
| Administrator/platform admin | Platform-admin/app access bypass exists | Broad administrative visibility, but no explicit Leave policy/audit contract | Explicitly granted admin authority, audited | `Auth.php:234-235`; Leave routes/controller |
| Disabled application account | `Auth::isLoggedIn()` fails when account status is supported | Access denied | Deny before any record lookup | `Auth.php:76-96` |
| Inactive Staff record | Staff selector filters `employment_status`, inconsistently | Existing Leave rows can still be read; no owner resolution | Deny or owner-approved historical read | Leave query and Staff schema |
| Missing user-to-staff mapping | No current mapping lookup | **No safe self-service identity** | Unavailable/deny before query | No mapping field or service found |
| Duplicate email/employee code match | Fields are nullable/nonunique | **Ambiguous and unsafe** if inferred | Deny ambiguity | `Staff/install.php:9-16` |
| Cross-handle operator request | Operator tabs link to `/apps/sbaio/*` | Not a jailed self-service flow; app route controls only app assignment | Same-user `/u/{username}` route and exact identity | `apps/SBAIO/Views/operator/sbaio.php:11-31`; operator contribution |
| Anonymous/display user | Auth/app gate denies normal app route; display is separately constrained | No Leave record access proven | Deny and suppress data | `Auth.php`; SBAIO host suppression decisions |

## 7. Failure-case analysis

The current system fails closed for authentication and some route assignment
conditions, but not for the record-level cases required by self-service:

1. **Missing identity:** there is no resolver to invoke, so the request cannot
   be safely bound to a Staff row.
2. **Ambiguous identity:** nullable, nonunique email/employee code cannot be
   used as a deterministic fallback. No code currently rejects ambiguity.
3. **Inactive identity:** Leave selection checks `employment_status` but not a
   complete identity lifecycle, and existing rows remain broadly readable.
4. **Cross-staff tampering:** numeric `staff_id` is cast and inserted without
   ownership comparison.
5. **Self-approval:** `leave_status` is browser-controlled; `approved` causes
   `approved_by='system'` and sets `approved_at` immediately.
6. **Broad read leakage:** index, reports, exports, and the widget registry use
   unscoped queries over Leave rows. Host provider suppression reduces one
   `/me` exposure path but does not repair canonical Leave routes.
7. **Downstream contamination:** an unsafe approved row is consumed by
   Timecards, so the defect can affect operational attendance interpretation.
8. **Supervisor overreach:** no subordinate relation, organization boundary,
   or manager permission contract was found.
9. **Cross-handle confinement:** the current operator SBAIO tab metadata points
   to admin `/apps` routes, so it does not establish a self-service route
   confinement guarantee.
10. **Audit ambiguity:** timestamps and a literal `system` approver do not
    provide an immutable request actor, decision actor, transition history, or
    reason trail.

## 8. Security and architecture gaps

- **Identity gap:** add no implementation yet; first approve an owner contract
  for exactly-one Staff binding, including duplicate/missing/inactive behavior.
- **Ownership gap:** every self-service read/write must use server-resolved
  Staff identity and an owner predicate; browser IDs must not select ownership.
- **Authorization gap:** app/module assignment is not record-level authority.
  Supervisor and administrator capabilities require explicit, separate policy.
- **Lifecycle gap:** define the allowed state graph and make submitted status
  server-owned. Approval must be a separate authorized action.
- **Audit gap:** define immutable requester/decision actor, timestamps,
  transition history, and reason semantics before approval/rejection work.
- **Schema/integration gap:** confirm whether the existing table can carry the
  contract without migration. Current evidence suggests requester identity,
  organization scope, and transition history are absent.
- **Surface gap:** the future operator workflow must remain under `/u/*`; the
  current `/apps/sbaio/leave` link is an admin route and must not be reused as
  an employee self-service surface.
- **Host boundary:** do not restore SBAIO personnel/Leave host widgets as a
  workaround. OH-AUTO2 suppression remains correct.

## 9. Decision and next authorization boundary

### Decision: BLOCKED

The essential identity and record-level authorization contracts are missing.
This is not an implementation-ready Leave feature, and no Leave source,
schema, route, or runtime change is authorized by this assessment.

Before a future implementation assignment can be considered, SBAIO ownership
must approve a contract that proves:

1. exactly one active Staff identity for an authenticated user, with explicit
   missing/duplicate/inactive/ambiguous behavior;
2. organization/tenant context and any supervisor/subordinate relation needed
   for non-employee access;
3. separate employee, supervisor, and administrator permissions for reads,
   submission, approval, rejection, cancellation, and history;
4. server-bound ownership predicates for every Leave read and write;
5. a finite lifecycle with server-owned status and no self-approval;
6. immutable requester/decision audit semantics;
7. downstream Timecard behavior for pending, approved, rejected, and invalid
   records; and
8. an independently authorized disposable runtime/HTTP acceptance plan.

Only after that contract is accepted should a new domain-qualified Auto 3
implementation assignment be reserved. The first bounded implementation scope
should remain the OH-AUTO3-001 proposal: own pending-request submission and
own-request read-only status under `/u/{username}/sbaio`, with approval,
rejection, cancellation, holiday administration, broad summaries, and host
providers still excluded.

## 10. Assessment boundaries and validation

- Read-only source inspection only.
- No database connection, SQL execution, migration, browser, HTTP, activation,
  deployment, commit, push, or Auto 1/2 modification.
- No sensitive database values were accessed or exposed.
- Evidence was checked against the local OH-AUTO3-001 report, SBAIO workspace
  decisions, Auth, Base assignment/route policy, Staff schema/controller,
  Leave routes/controller/schema/views, Leave widget provider, and Timecards
  consumers.
- The local OH-AUTO3-001 artifact remains untracked; unrelated working-tree
  artifacts were preserved.
