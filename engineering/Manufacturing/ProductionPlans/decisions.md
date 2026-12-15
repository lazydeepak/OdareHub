# Manufacturing/ProductionPlans — Decisions

## Decision Log

### 2026-12-15 — Confined operator exact-plan filtering (OH-MFG-OPERATOR-EXECUTION-01)

**Status:** Accepted and implemented.

**Context**
The operator production surface (`/u/{username}/production`) carried exact
plan identities in its queue rows and plan-scoped status actions, but no
exact-plan filter existed, so exception-board navigation could only filter
by machine. Organization membership is not part of the operator authority
model (assignment scope + module authority is), and the two must not be
conflated.

**Decision**
Add an optional strictly-normalized `production_plan_id` filter to both
existing projections (`ProductionOperationService::operatorFocus` for the
operator surface, `::build` for the admin operation page). The predicate is
parameterized inside the existing assignment-scope SQL, so machine/Product
restrictions remain enforced underneath it; malformed explicit filters fail
closed (empty queue / `1=0`) with a localized notice and never become an
unrestricted listing. Board rows with exact plan identity link to the
confined production surface with the filter; waiting-QC rows keep the
confined QC surface; contextual rows keep machine navigation. No operator
ProductionEntry recording endpoint exists (operator recording remains
plan status transitions + create), so no recording pipeline was invented —
that integration is recorded as a subsequent dependency. No administrative
escape links were added to operator views.

**Evidence**
`ProductionOperationService::{operatorFocus,build,productionRows}`,
`ProductionOperationController`, Shell `OperatorSurfaceComposer`,
operator production/machines views, admin operation view,
`apps/Manufacturing/Tests/probe_operator_plan_filter.php` (**39/39**).

### 2026-12-15 — Plan-to-execution navigation links (OH-MFG-EXECUTION-NAV-01)

**Status:** Accepted and implemented.

**Context**
Readiness evidence was display-only: recording production against the exact
plan or reviewing its recorded entries required manual re-navigation and
re-selection, losing plan/organization context.

**Decision**
The plan detail now computes an execution-navigation context only for an
admitted member of the plan organization (the existing record-admission
verdict). The recording link additionally requires the shared
recordable-plan predicate (in-progress pinned plan completeness from
`ProductionEntryPlanReferenceService::isRecordablePlan`) and carries exact
`production_plan_id` + `organization_id` plus a safe return redirect to the
plan detail; the review link carries the same identity into the entries
index exact-plan filter. Links grant nothing: every destination re-proves
its own application, permission, membership, lifecycle and CSRF contracts,
and readiness display never implies production-release authority. On the
operator leader board, exact plan identity is now carried through
consolidation (distinct plans are no longer collapsed), but no confined
exact-plan destination exists in the operator wrapper, so waiting-QC rows
link to the confined QC surface and other rows keep the existing machine
filter — no administrative escape for operators.

**Evidence**
App-level `ProductionPlansController::editForm` (`execution_navigation`),
`Views/production_plans/edit.php`,
`apps/Manufacturing/Services/OperatorLayerAdapters/MachinesAdapter.php`
(plan-scoped consolidation), `Views/operator/machines.php`,
`modules/ProductionEntries/Tests/probe_execution_navigation.php` (**40/40**).

### 2026-12-15 — Admitted two-week schedule report across screen, print, PDF and CSV (OH-MFG-PLAN-REPORT-01)

**Status:** Accepted and implemented.

**Context**
Three divergent surfaces existed: the module report used its own
open-plan today..+14 global definition with broken plan links, the export
was a placeholder, and the canonical print/PDF used today..+13 all-status
grouped data with INNER JOINs and no organization scoping. The declaration
requires `workflow.production_plan.approve` while routes used only
route-access gates.

**Decision**
One authoritative definition in `ProductionPlanScheduleReportService`:
persisted `production_plans.organization_id` admission (legacy NULL-owned
excluded and disclosed), window today..today+13 inclusive (14 dates,
preserved — distinct from ProductionQueue's +14), all statuses, established
machine grouping/ordering, LEFT JOINs preserving evidence for missing
references, explicit fields only. Authorization preserves the existing
distinctions per the Report Runtime Contract: module report/export routes
keep `requireRouteAccess('/production-plans')` **and** enforce the declared
`permission` via `AclPolicy::can` at runtime (403 when denied); app-level
print/PDF routes keep their own route-access contracts. Organization
membership never substitutes for those operation permissions. The selector
enumerates eligible organizations on context-free entry through the
existing membership seam (no fabricated selection) and names via the
established Platform organization mechanism. The module `export_view`
placeholder declaration/file are retained for the registry/gate contract
and bypassed by the controller-backed CSV. No ExportHistory recording was
added: the canonical PDF path records none today, and established CSV
patterns record none; the module controller's unreachable recording copy
is unchanged dead code, noted not extended.

**Consequences**
All representations share admitted data/grouping/counts; pre-existing
literal `{start}/{end}/{count}` placeholders in the print header are now
substituted correctly. The module report's former divergent open/+14
definition is superseded by the preserved print definition.

**Evidence**
`modules/ProductionPlans/Services/ProductionPlanScheduleReportService.php`,
app-level `ProductionPlansController` (`scheduleReport`/`scheduleExport`/
`resolveScheduleAdmission`, admission-aware `printNextTwoWeeks*`),
`modules/ProductionPlans/routes.php` (declared-permission enforcement),
module + app print/PDF views,
`modules/ProductionPlans/Tests/probe_production_plan_schedule_report.php` (**54/54**).

### 2026-12-15 — Owned-plan record admission and canonical pinned-field integrity (OH-MFG-RECORD-AUTH-01)

**Status:** Accepted and implemented.

**Context**
Only the readiness packet performed organization admission; index, detail,
update, added-by, workflow, delete and print paths exposed or mutated
organization-owned plans by id for any otherwise-authorized user. The
canonical update handler also wrote raw SQL and never invoked the service
pinned-field guard, leaving pinned Product/quantity server-side mutable.

**Decision**
Add one ProductionPlans-owned admission seam
(`ProductionPlanRecordAdmissionService::decide`, pure) driven by the
persisted plan organization and membership resolved through the existing
`ProductOrganizationScope`. Matrix: member admitted (subject to existing
permissions); non-member denied; unavailable/malformed membership evidence
denied; actual NULL organization preserves existing behavior;
zero/nonpositive/malformed persisted identities denied, never legacy.
**Bounded correction (2026-12-15, same assignment):** the column is
`organization_id INT NULL` (migration 004), so legacy is actual SQL NULL
only — the index predicate no longer compares against `''` (which could
numerically coerce identity 0), `''` classifies as malformed,
`isAdmitted()` whitelists permitted verdicts, identity comparison is
string-normalized (no saturating int cast), float quantity normalization
uses the DECIMAL(14,2) column scale, and unchanged pinned writes preserve
persisted values verbatim. MySQL comparison semantics remain
database-unverified (source-level correction);
explicit selection contradicting persisted ownership denied. Admission is
additional to app access, ACL, role, workflow, CSRF and lock controls, and
precedes rendering, session-state storage, mutation and PDF generation.
Index membership enumeration reuses `OrganizationMembershipRepository` +
`OrganizationMembershipResolver::resolve(..., null)` (no fabricated
selection): multiple valid memberships are a legitimate id set, while
unavailable/malformed evidence is distinguished from a legitimate empty
set and fails closed to legacy-only visibility. Full, added-by and delete
mutations bind the admitted identity with `organization_id <=> ?`.

Pinned integrity uses one implementation: `ProductionPlanService::
pinnedFieldViolation` extracted as a pure validator (integer Product
identity, decimal-normalized quantity so persisted DECIMAL strings and
sanitized floats compare equal; snapshot/org/mold fields string-compared),
reused by both the service guard and the canonical raw-SQL update without
rerouting through EntityStore. For owned unpinned plans, a changed Product
must currently belong to the plan organization; legacy plans gain no new
restriction.

**Supervisory disposition**
Existing supervisory contracts are preserved exactly where they already
apply: approve/reject/hold/resume/finalize/cancel and explicit
unlock_override keep their authority-role gate (unlock additionally keeps
`canOverrideLock` + locked + reason), and the admission seam admits those
purposes for that established authority. Ordinary reopen and submit are
not supervisory purposes and require membership. No generic admin bypass
was added to read/mutate/delete/print. Whether supervisory authority is
intended to be cross-organization (rather than membership-bound) is **not**
established by existing documentation and is retained as a separate policy
question; this assignment neither expands nor silently revokes it.

**Consequences**
Cross-organization owned-plan browsing and id-based access/mutation/print
are closed on canonical paths; own-organization and legacy behavior is
unchanged; index owned-row visibility is membership-scoped. The
pre-existing app-access-only deletion gate (no role requirement) is
unchanged and remains a separate recorded concern, as are legacy creation
policy, deletion retention, and audit/persistence redesign.

**Evidence**
`modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php`,
`modules/ProductionPlans/ProductionPlanService.php` (`pinnedFieldViolation`),
`apps/Manufacturing/Controllers/ProductionPlansController.php` (index,
editForm, update, delete, approvalAction, printPdf, `admitPlanRecord`),
`modules/ProductionPlans/Tests/probe_production_plan_record_admission.php`
(**73/73**).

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
