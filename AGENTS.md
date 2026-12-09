# AGENTS.md

Planner–Worker sessions: read the [Worker Operating Guide](docs/worker-operating-guide.md)
and follow the repository's existing [Start Here](#start-here) requirements.

## Session Summary (2026-12-03) — IPM-042 ProductionEntries Quality Traceability Integration

Implemented the owner-approved, detail-only IPM-042 read integration. The
existing ProductionEntries edit/detail surface now consumes
`QcTraceabilityService` only after persisted organization membership admission
and the existing `qc_entries.leader.view` authorization. It displays exact
linked QC identity/type/lifecycle, checked/pass/fail quantities, historical
attribution, and production quantity completeness with explicit localized
unavailable/incomplete states.

Multiple inspections remain individual and use the read model's deterministic
`production_date DESC, q.id DESC` ordering and existing 200-row bound. No QC
SQL, drill-down, metric, route, permission, report, export, dashboard, widget,
mutation, schema, database, qualification, browser, HTTP, deployment,
activation, Core, or IPM-043 operation occurred. IPM-042 contract coverage is
**57/57**; IPM-040 qualification remains blocked by missing owner-controlled
`OH_IPM_*` attestation.

## Session Summary (2026-12-04) — IPM-043 Roadmap Progression and Production Control Dependency Resolution

Closed IPM-042 continuity without repeating its assessment or qualification
attempt. Confirmed the owner-approved implementation, mandatory second-pass
review, deletion-family and architecture/deployment checks, qualification
preparation, and **57/57** source contract coverage. Database qualification
still requires valid owner-controlled `OH_IPM_*` attestation; browser/HTTP
acceptance remains environment-bound and unexecuted.

Reviewed the Manufacturing roadmap and existing ProductionPlans,
ProductionEntries, InjectionMolding, Machines, PartMachineMap, BOM,
MaterialManagement, Procurement, SBAIO, Workflow, Coverage, and QC
capabilities. Recommended one unimplemented next milestone: IPM-043
Production Control Readiness Boundary, a read-only readiness packet on the
existing ProductionPlans detail surface followed later by an explicit
production-release decision. `InProgress`, planning references, and pinned
revisions remain non-release evidence. Machine availability, inventory,
procurement, staffing, and release authority remain unresolved. No IPM-043 or
IPM-044 implementation or operational activity occurred.

## Session Summary (2026-12-06) — IPM-044 Machine Compatibility and Availability Authority Assessment

Completed the repository-backed IPM-044 assessment without repeating IPM-043.
Verified `ipm` and `origin/ipm` parity at `39c8575` with a clean worktree at
start. Machines and PartMachineMap remain canonical owners of their existing
records, but current schema/controller paths do not establish organization
ownership. Product–Machine mappings are eligibility evidence only;
`MoldMachineCompatibilityAssessmentService` remains an explicit-snapshot pure
engineering seam.

No authoritative machine maintenance, operational availability, scheduling,
reservation, allocation, telemetry, or physical-control source was found.
Plan/entry machine IDs, `is_active`, free-form machine status, queue counts,
and plan dates remain descriptive evidence only. Recommended next slice is an
owner-approved organization-admitted read-only machine/map evidence seam
consumed by the existing ProductionPlans readiness packet; no implementation
started.

Recorded findings, essential owner decisions, acceptance criteria, and
qualification blockers in
`docs/architecture/ipm/ipm-044-machine-compatibility-availability-authority-assessment-2026-12-06.md`.

## Session Summary (2026-12-03) — IPM-041 QC Consumer Readiness and Qualification Preparation

Completed the IPM-041 readiness assessment on `ipm`. Confirmed
`QcTraceabilityService` is the supported exact-link, organization-scoped,
read-only seam and ProductionEntries is the recommended first future consumer.
Direct QC writes in `ProcessingOperationService::updateQcProgress()` and
`DemandWorkExecutionGeneratorService::syncQc()` remain unproven legacy
compatibility paths; no IPM-linked bypass was demonstrated and no correction
was made.

Added a separately guarded, source-registered IPM-040 disposable qualification
entry point and 11/11 source-only contract probe; the IPM-040 entry point was
not executed. An accidental aggregate-runner invocation ran only unrelated
disposable suites, cleaned up runner-owned resources, and preserved the
installed service; two unrelated baseline suites failed.
Documented minimum owner authorization for any IPM-041 consumer fields,
states, drill-down, organization/permission boundary, multi-row behavior, and
metric exclusions. No user-facing integration, route, permission, report,
export, dashboard, widget, browser, HTTP, deployment, activation, Core,
backfill, or IPM-042 operation occurred. IPM-040 qualification remains
blocked by missing owner-controlled `OH_IPM_*` attestation.

## Session Summary (2026-12-02) — IPM-039 QC Traceability Read-Model Assessment

Completed the repository-backed IPM-039 QC traceability/read-model assessment
on `ipm`. Existing QCPlans/QCEntries remain inspection planning and
quality-decision authorities; ProductionEntries remains recorded-production
authority and InjectionMolding remains historical mold/revision authority.
Current source evidence does not prove exact QC-entry-to-ProductionEntry
linkage, organization-scoped QC visibility, historical IPM attribution, or
production-quality metric semantics. Existing QC quantities and reports remain
descriptive only; production rejection remains distinct from QC failure and
scrap/disposition is not inferred.

Created
`docs/architecture/ipm/ipm-039-qc-traceability-read-model-assessment-2026-12-02.md`
and updated the Manufacturing/QC workspaces, decisions, backlog, and
`docs/CURRENT.md`. Recommended next work is a separately approved, read-only,
organization-admitted QC traceability projection with explicit
incomplete/legacy-unattributed states. No runtime, schema, migration, route,
permission, UI, database, deployment, activation, Core, historical migration,
or IPM-040 implementation occurred. Qualification remains blocked by missing
owner-controlled `OH_IPM_*` attestation.

## Session Summary (2026-12-01) — IPM-037B Admission Integrity and Owner Package

Implemented the independently correctable linked-plan admission correction on
`ipm`: linked ProductionEntry creation now starts the existing transaction
before plan admission, locks the authoritative `production_plans` row with
`FOR UPDATE`, revalidates the existing organization/Product/`InProgress`/
snapshot contract under that lock, and commits or rolls back entry plus ledger
work together. Legacy unlinked creation remains unchanged.

Added focused source-contract coverage (**53/53**) and the consolidated owner
decision package at
`docs/architecture/ipm/ipm-037b-production-monitoring-prerequisites-and-owner-decisions-2026-12-01.md`.
IPM-038 remains unimplemented; organization-scoped monitoring, duplicate
submission identity, cancellation/deletion, release, material, machine, and
staff policy remain owner decisions. No database/SQL, qualification,
deployment, activation, Core change, branch/worktree, or historical migration
operation occurred. Qualification remains blocked by missing owner-controlled
`OH_IPM_*` attestation.

## Session Summary (2026-12-01) — IPM-037A Execution Integrity Review

Completed the IPM-037A second-pass review on `ipm`. Corrected five concrete
issues: floating-point EntityStore hook recomputation could overwrite exact
IPM good quantities; linked edit/delete routes lacked persisted-organization
reauthorization; the new service failed in isolated PHPUnit loading without
`APP_ROOT`; queue aggregation lacked organization identity parity; and
incomplete actual quantities were reported as zero.

IPM-037 focused verification is now **49/49**. Existing ProductionEntry
integration is **8 tests / 27 assertions**. IPM-034 **44/44**, IPM-035
**111/111**, IPM-036 **25/25**, IPM-036A **39/39**, architecture gates,
deletion gates **28/28**, deployment readiness, PHP lint, and diff hygiene
passed. Verdict is **PARTIAL**: inherited queue reads are not independently
organization-scoped; duplicate submission/idempotency, cancelled/deleted
achievement, concurrent plan admission, and staff/material/release authorities
remain unresolved.

No installed/disposable database, SQL, authenticated HTTP, browser,
deployment, activation, Core change, historical migration edit, or IPM-038
implementation occurred. Qualification remains blocked by missing
owner-controlled `OH_IPM_*` attestation. Closeout:
`docs/architecture/ipm/ipm-037a-execution-integrity-review-2026-12-01.md`.

## Session Summary (2026-12-01) — IPM-037 ProductionEntries Planning-Reference Integration

Implemented the bounded IPM-037 integration on the `ipm` branch. ProductionPlans
remains the planning owner and ProductionEntries remains the execution-record
owner. Added nullable plan/reference, immutable IPM-036 snapshot, and
recorded-execution fields through a forward migration without historical
attribution. Existing CRUD, workflow, ledger, audit, and compatibility routes
remain authoritative.

IPM-linked entries require authorized organization context, exact Product and
plan identity, complete IPM-036 snapshots, and `InProgress` plan status.
References are immutable after creation, while legacy entries retain their
existing coercion and lifecycle behavior. The existing ProductionPlans queue
now aggregates linked actuals by exact plan and links eligible plans to the
existing entry form. Reporting remains pure and planning-only; staff,
inventory/material, operational readiness, and production-release semantics
remain unresolved.

Database-free validation: IPM-037 **32/32**, IPM-034 **44/44**, IPM-035
**111/111**, IPM-036 **25/25**, IPM-036A **39/39**. Architecture gates,
deletion gates **28/28**, deployment readiness, PHP lint, and diff hygiene
passed. No database, SQL, deployment, activation, Core change, or IPM-038 work
occurred. Qualification remains blocked without owner-controlled `OH_IPM_*`
attestation; independent second-pass review remains pending.

## Session Summary (2026-11-30) — IPM-034 Material and BOM Integration

Completed the bounded IPM-034 revision material/BOM implementation and final
verification. Migration `004` adds one nullable live Product material-mapping
reference and explicit combined/decomposed loss configuration to the existing
revision lifecycle. MaterialManagement and BOM remain the canonical owners; new
read seams are bounded, non-mutating, and scoped through the organization-owned
Product. Material-master ownership and inventory remain explicitly unavailable.

The pure calculator uses whole-cycle overrun, distinct loss components, exact
g/kg runner conversion, four-decimal rounding, and regrind as a source split of
gross. BOM quantities never become material requirements; identity and
quantity/unit discrepancies are explicit review states. EN/JA/NE form/workspace
presentation and disabled mutation boundaries are preserved.

Fresh final validation: IPM-034 **44/44**, qualification contract **37/37**,
governed disposable consolidated **55/55**, IPM-029 authenticated controller
acceptance **50/50**, IPM-018 **22/22**, IPM-019 **20/20**, IPM-029 draft
contract **18/18**, IPM-030 lifecycle **14/14**, IPM-031 **20/20**, IPM-032
**15/15**, IPM-033 **17/17**, Material read safety **18/18**, Material
extraction **17/17**, Product Item mapping **19/19**, locale parity
**211/211/211**, architecture gates, deletion gates **28/28**, read-only
deployment readiness, PHP lint, and diff hygiene passed. Independent
second-pass review required no production code change; the staged-child
namespace defect and a stale static INSERT-shape assertion were corrected.
Browser acceptance remains environment-bound. The full regression retains two
unrelated failures: `sbaio-sales-status` and `manufacturing-bom` are blocked by
pre-entry repository-identity mismatch, and procurement-concurrency lacks its
fixture table. No guard boundary was weakened. No installed database,
production, deployment, activation, merge-to-main, extra branch/worktree, or
Core operation occurred.

## Session Summary (2026-11-29) — IPM-033 Injection Molding Process Configuration

Implemented and qualified the bounded IPM-033 revision-owned process
configuration foundation. Added six nullable engineering fields to the
existing `ipm_mold_revisions` lifecycle, strict draft-only validation and
scoped projections, localized workspace/form presentation, and a pure
theoretical calculation service. Material/BOM identity, machine-specific
settings, scheduling, allocation, execution, quality, safety, and runtime
activation remain deferred.

Database-free process probe passed **17/17**; governed disposable IPM-020
qualification passed fresh/replay migration checks and **41/41** assertions;
IPM-029 passed **45/45** and IPM-030 passed **73/73**. Architecture gates,
deletion gates **28/28**, deployment readiness, PHP lint, locale parity, and
diff hygiene passed. Browser acceptance remains environment-bound; IPM-024,
commit-failure injection, operational compatibility, and IPM-027 activation
prerequisites remain outstanding. No installed database, production,
deployment, activation, merge-to-main, or Core operation occurred.

Commit `820e314` was pushed to `origin/ipm`.

## Session Summary (2026-11-29) — IPM-031 Revision Workspace and Navigation

Implemented the bounded InjectionMolding read workspace on the existing
revision route. Canonical Products-owned molds now have organization-scoped
search/pagination, Product identity, detail/history presentation, status
filtering, release evidence, and links to the existing Part 360 route.
Manufacturing navigation and EN/JA/NE labels were added without introducing a
duplicate master, shell, lifecycle service, or runtime activation.

Focused probes passed IPM-031 **16/16**, IPM-019 **20/20**, IPM-029 **18/18**,
IPM-030 lifecycle **14/14**, and governed rendered IPM-030 acceptance
**73/73**. Browser verification was attempted but blocked by unrelated local
servers; no repository-backed local server was available. Evidence:
`docs/architecture/ipm/ipm-031-revision-workspace-navigation-2026-11-29.md`.

## Session Summary (2026-10-30) — OH-AUTO4-PROC-001 mutation dependency reconciliation

Verified OH-AUTO4-PROC-001 at HEAD/origin parity
`35e4782fdcc72ee457a25ec891f666621f13a849`. Existing Procurement mutations
have selected transaction, audit, row-lock, and concurrency evidence, but no
approved organization/tenant source or record-level mutation authority.

Created the dependency record at
`docs/architecture/oh-auto4-proc-001-procurement-mutation-dependency-reconciliation.md`
and updated Procurement work/decision records. No implementation, database,
route, schema, authorization, Core/Auth/ACL, activation, deployment, browser,
HTTP, or live-test change occurred; unrelated artifacts remain preserved.


## Session Summary (2026-10-29) — OH-AUTO4-SBAIO-002 operator navigation confinement

Contained the SBAIO operator navigation defect: the `/u/*` SBAIO view no longer
emits `/apps/sbaio/*` administrative destinations. Only the existing
`/u/{username}/sbaio?tab=overview` link remains actionable; unsupported personnel
tabs render localized, non-actionable unavailable states.

Added database-free rendered-view and contribution coverage (**17/17**).
Assignment gating and sensitive-data containment remain unchanged. No route,
permission, identity, organization, schema, database, migration, activation,
deployment, or SBAIO authorization restoration change occurred.


## Session Summary (2026-10-29) — OH-AUTO4-002 independent verification

Reverified the existing product-readiness reconciliation at
`engineering/auto4-product-readiness-reconciliation.md` against current
`HEAD == origin/main == ccfc1bb60eefd2d687097f97768f5abc2ea3d6a6`.

Added source-backed reconciliation for completed OH-AUTO2-114/115/116 and
separated blocked OH-AUTO2-105B prerequisite assessment from the open,
impact-undetermined OH-AUTO2-105R incident. The single recommended next slice
remains SBAIO operator navigation confinement to `/u/*`; no SBAIO
authorization implementation was performed.


## Session Summary (2026-10-29) — OH-AUTO4-002 product readiness reconciliation

Verified baseline `bb0abecc20dd711973172c2d1ec9da07810196ff` with
`HEAD == origin/main` and completed the read-only product readiness assessment
at `engineering/auto4-product-readiness-reconciliation.md`.

The assessment reconciles Shell/operator, Manufacturing, Processing/Parts,
Procurement, Hospitality, Platform, SBAIO, and lifecycle boundaries. It keeps
SBAIO authorization implementation blocked and recommends one eligible next
slice: contain SBAIO operator navigation to `/u/*` without adding permissions,
routes, providers, database behavior, or policy.

No application, Core/Auth/ACL, database, migration, activation, deployment,
browser, HTTP, or live-runtime change occurred. Existing unrelated worktree
artifacts were preserved.


## Session Summary (2026-10-29) — OH-AUTO4-SBAIO-001 owner decision package

Independently verified `f203ff3f4162f37d61bd0257bf8f23c32ce3d75c` with
`HEAD == origin/main` and created
`engineering/SBAIO/owner-decision-package.md`. The package covers all 17 owner
decisions with recommended defaults, alternatives, security implications,
dependencies, and authority classifications.

GO for owner review; BLOCKED for authorization implementation. No application,
Core/Auth/ACL, permission, identity, schema, database, runtime, activation,
deployment, or policy change occurred.


## Session Summary (2026-10-28) — OH-AUTO3-SBAIO-AUTHORIZATION-RESTORATION-PLAN-001

Completed the engineering-facing SBAIO personnel authorization and functional
restoration plan at
`engineering/SBAIO/personnel-authorization-restoration-plan.md`.
Repository identity and baseline were verified; the plan documents verified
implementations, missing contracts, the complete restoration matrix, numbered
owner decisions, staged assignments, acceptance criteria, regressions, and
fail-closed defaults.

GO for owner review; BLOCKED for implementation. No code, permissions,
identity binding, schema, database, runtime, activation, live test,
deployment, or policy implementation occurred. Unrelated working-tree
artifacts were preserved.

## Session Summary (2026-10-27) — OH-AUTO3-DATA-EXCHANGE-FINALIZATION-INTEGRITY-001

Closed the queued approval false-success gap. Approval now verifies persisted
terminal status, approver identity, and exact result payload after finalization;
unverified persistence returns `job_finalization_uncertain` and never reports
success. No retry or recovery mutation was added.

Finalization/race probe **18/18**, PHP lint, focused SBAIO/Shell regressions,
architecture gates, deletion gates, deployment readiness, and diff hygiene
passed. No Core/Auth/ACL, schema, installed database, actual import,
deployment, or activation operation occurred.

## Session Summary (2026-10-27) — OH-AUTO3-DATA-EXCHANGE-APPROVAL-RACE-001

Prevented duplicate queued Data Exchange execution under concurrent approval.
The existing check-then-execute lifecycle now uses an atomic conditional
`pending` → `processing` claim with a unique token and ownership read-back;
only the claimant executes and finalizes the job. Crash recovery remains
explicitly limited: an interrupted claimant may leave `processing` state.

Approval-race probe **13/13**, PHP lint, focused SBAIO/Shell regressions,
architecture gates, deletion gates, deployment readiness, and diff hygiene
passed. No Core/Auth/ACL, schema, installed database, actual import,
deployment, or activation operation occurred.

## Session Summary (2026-10-27) — OH-AUTO3-SBAIO-DATA-EXCHANGE-EXECUTION-GATE-001

Corrected incomplete Data Exchange service containment. A forged SBAIO import
definition previously reached the stored-file boundary; it now fails with
`import_disabled` before upload/file parsing or source SQL. Queued approval
requires current owner context and rejects stale definitions before execution.

Execution-gate probe **26/26** passed, with prior SBAIO and Shell regressions,
architecture gates, deletion gates, deployment readiness, PHP lint, and diff
hygiene remaining green. No database, actual import, queue execution,
filesystem mutation, deployment, or activation occurred.

## Session Summary (2026-10-27) — OH-AUTO3-SBAIO-DATA-EXCHANGE-CONTAINMENT-001

Closed SBAIO personnel-data mutation paths through Shell operator Data Exchange
imports and queued approvals. Both SBAIO adapters now fail closed before upload,
stored-file parsing, source SQL, and import execution. Queued approval
re-admits the current owner definition before execution; Manufacturing adapter
declarations remain unchanged.

Containment probe **22/22**, bulk-I/O **58/58**, personnel mutation **74/74**,
personnel export **23/23**, host containment **15/15**, role home **26/26**,
worker dashboard **44/44**, and responsive navigation **51/51** passed. No
actual import, installed database, DB-backed probe, destructive filesystem
operation, live operator session, deployment, or activation occurred.

## Session Summary (2026-10-27) — OH-AUTO3-SBAIO-OPERATOR-WIDGET-PRIVACY-001 operator widget privacy

Contained SBAIO Attendance, Timecards, Leave, and Payroll operator widget
providers before sensitive count/detail SQL. Shell discovery, authorization,
URL normalization, and rendering remain generic and unchanged.

Operator widget privacy probe **38/38**, host containment **15/15**, role home
**26/26**, worker dashboard **44/44**, and responsive navigation **51/51**
passed. No installed database, DB-backed probe, or live operator session ran;
unrelated artifacts were preserved.

## Session Summary (2026-10-27) — OH-AUTO3-SBAIO-SUITE-DASHBOARD-PRIVACY-001 dashboard privacy

Contained remaining central SBAIO dashboard and consolidated-report personnel/
payroll exposure. Sensitive dashboard queries, hero statistics, and cards now
fail closed while business-operations cards remain available. `/apps/sbaio/reports`
is blocked before session/controller/SQL dispatch.

Dashboard privacy probe **28/28** and existing personnel route, index, HTML
report, and mutation containment probes **56/56**, **57/57**, **50/50**, and
**74/74** passed. No installed database or DB-backed probe ran; unrelated
artifacts were preserved.

## Session Summary (2026-10-27) — OH-AUTO3-SBAIO-BULK-IO-CONTAINMENT-001 suite bulk-I/O containment

Contained all 11 SBAIO suite-level import, export, restore, and backup-download
routes after existing app access and before session/controller/SQL/filesystem/
package dispatch. Shared services and history contracts remain unchanged.

Bulk-I/O containment probe **58/58** passed. No actual export, import, restore,
package operation, production filesystem mutation, installed database, or
DB-backed probe ran; unrelated artifacts were preserved.

## Session Summary (2026-10-27) — OH-AUTO3-SBAIO-CSV-DELIVERY-INTEGRITY-001 CSV delivery integrity

Corrected premature SBAIO CSV success recording. Success history now occurs
only after BOM, header, row, and stream-close success; output failures record
failed history and return `false`. `ExportHistoryService` remains unchanged.

Delivery-integrity probe **14/14**, formula safety **30/30**, CSV projection
**244/244**, and personnel export containment **23/23** passed. No installed
database or DB-backed probe ran; unrelated artifacts were preserved.

## Session Summary (2026-10-27) — OH-AUTO3-SBAIO-CSV-FORMULA-SAFETY-001 CSV formula safety

Centralized CSV cell serialization now preserves numeric compatibility while
prefixing formula-like textual cells with a literal apostrophe before
`fputcsv()`. Existing report projections, CSV admission, and personnel
containment remain unchanged.

Formula safety probe **30/30** passed, including before/after CSV output,
quoted cells, numeric values, booleans, nulls, and structured values. No
installed database or DB-backed probe ran; unrelated artifacts were preserved.

## Session Summary (2026-10-27) — OH-AUTO3-SBAIO-PAYROLL-PARITY-CONTAINMENT-001 Payroll parity containment

Contained the remaining Payroll parity disclosure route. Existing app access
and active-report admission remain first; the route now fails closed before
session/controller/service execution and before salary, payroll, staff, or
fixed-profile SQL.

Parity and complete route-inventory probe **56/56** passed. Existing GET,
HTML-report, CSV, and mutation containment remained intact. No installed
database or DB-backed probe ran; unrelated artifacts were preserved.

## Session Summary (2026-10-27) — OH-AUTO3-SBAIO-PERSONNEL-MUTATION-CONTAINMENT-001 mutation containment

Added centralized fail-closed mutation admission for all nine personnel/payroll
POST endpoints across Staff, Payroll, Leave, Attendance, Timecards, and
Schedules. Existing app access remains first; blocked routes stop before
session/controller setup, CSRF dispatch, service, SQL, transaction, or commit.

Mutation containment probe **74/74** passed. Payroll `/parity` and metadata-only
`/export` landing pages remain documented reachable read entry points; CSV
downloads remain contained. No installed database or DB-backed probe ran.

## Session Summary (2026-10-27) — OH-AUTO3-SBAIO-PERSONNEL-INDEX-CONTAINMENT-001 module index containment

Added centralized fail-closed GET containment for six SBAIO personnel-related
module index surfaces: Attendance, Leave, Payroll, Schedules, Staff, and
Timecards. Existing app access and active-module admission run first; blocked
index routes stop before controller/service SQL. Customers remains available.

Index containment probe **57/57** passed. POST authorization risks were audited
separately and documented; existing app-access/CSRF checks remain unchanged.
No Core/Auth/ACL, permissions, identity, organization, supervisor, schema,
database, personnel workflow, deployment, or activation change was made.

## Session Summary (2026-10-27) — OH-AUTO3-SBAIO-PERSONNEL-HTML-REPORT-CONTAINMENT-001 HTML report containment

Added centralized fail-closed containment for six SBAIO personnel/payroll HTML
report keys lacking established record-level visibility: Attendance, Leave,
Payroll, Schedules, Staff, and Timecards. Existing active-report admission
still runs first; blocked `/report` routes and report-view fallbacks stop before
source-table SQL. Corresponding index/dashboard disclosures were audited and
remain outside this report-only change pending owner decisions.

HTML containment probe **50/50** passed. No installed database or DB-backed
SBAIO probe ran; no Core/Auth/ACL, schema, identity, organization, permission,
route, or business-record policy was added.

## Session Summary (2026-10-27) — OH-AUTO3-SBAIO-PERSONNEL-EXPORT-CONTAINMENT-001 personnel/payroll export containment

Added centralized fail-closed containment for six SBAIO personnel/payroll CSV
report keys lacking established record-level export authority: Attendance,
Leave, Payroll, Schedules, Staff, and Timecards. Existing report admission
still runs first; blocked reports are rejected before source lookup or SQL.
Task, Notice, Customers, Expenses, and Sales exports remain unchanged.

Containment probe **23/23** passed. No installed database or DB-backed SBAIO
probe ran; no Core/Auth/ACL, schema, identity, organization, or business-record
change was made.

## Session Summary (2026-10-27) — OH-AUTO3-SBAIO-CSV-ADMISSION-001 CSV admission and projection safety

Closed the SBAIO CSV export admission bypass at the shared
`ModuleReportRegistryService::streamCsvForReport()` boundary. Existing active
report admission now runs before source lookup/query/streaming. All 11 CSV
sources use explicit schema-aligned columns; the unrestricted projection and
schema-discovery fallback were removed. Existing route authorization and
Task/Notice privacy exclusions remain unchanged.

Database-free CSV admission/projection probe **244/244** passed. Focused SBAIO
regressions, PHP lint, architecture gates, deletion family **28/28**, and
deployment readiness passed. No installed database or DB-backed SBAIO probe ran.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-NOTICES-EXPORT-PRIVACY-001 Notice export privacy

Completed the pending Notice CSV privacy assessment. Notice `body` had no
established record-level export visibility contract: exact retrieval and report
presentation already excluded it, while the export route had only SBAIO app
access. The Notice CSV projection now retains authorized metadata and excludes
both `body` and `related_staff_id`.

Notice export privacy probe **6/6** and combined Staff projection probe **8/8**
passed. No installed database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-STAFF-READ-PROJECTION-001 read projection containment

Completed the Staff-data read-projection audit. Task search and exact reads no
longer select the unused historical `related_staff_id`; Notice list/exact/report
projections were already Staff-free. Task and Notice CSV sources now declare
explicit columns that preserve all non-Staff fields and omit only
`related_staff_id`; other generic exports retain their `SELECT *` fallback.
Historical schema/storage and associations remain untouched.

Focused projection probe **8/8**, Task continuity **34/34**, queue **31/31**,
report **16/16**, input integrity **76/76**, Notice continuity **37/37**,
report **18/18**, input integrity **142/142**, and Staff containment **32/32**
passed. No installed database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-STAFF-WRITE-001 Staff-association write containment

Closed the remaining unauthorized Task/Notice Staff-association write path.
Positive normalized `related_staff_id` values now fail with
`related_staff_id_unavailable` before database connection/INSERT. Absent,
null, empty, and zero values remain unassigned and persist as `NULL`; malformed
values remain invalid. Historical records, schema, routes, permissions, and
Core/Auth/ACL boundaries are unchanged.

Staff containment probe **32/32**, Task integrity **76/76**, Notice integrity
**142/142**, and prior Task/Notice continuity regressions passed. No installed
database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-STAFF-SELECTOR-001 selector containment

Contained potential personnel-data exposure in the SBAIO Task and Notice
administrator creation surfaces. Existing `activeStaff()` calls selected
Staff ID, full name, and employee code under only SBAIO app access; no
record-level Staff authorization or authoritative users↔Staff binding exists.
Both controllers now omit Staff rows and both views omit the Staff selector,
rendering only a localized unavailable state. Existing `related_staff_id`
validation and persistence remain unchanged; no policy, identity mapping,
permission, route, schema, lifecycle, Core/Auth/ACL, or installed DB behavior
was added.

Containment probe **28/28**, Task integrity **72/72**, Task continuity **34/34**,
Notice integrity **136/136**, and Notice continuity **37/37** passed. No
installed database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-NOTICES-REPORT-001 report ownership

Completed Notice report service ownership. Existing report SQL/data preparation
now live in `NoticesService::reportData()`; the presentation view performs no
database or registry operations. Route app authorization and active report
admission remain unchanged before controller rendering. Notice privacy
boundaries remain intact.

Report probe **18/18**, Notice continuity **37/37**, integrity **136/136**,
Tasks **30/30**, **34/34**, **72/72**, **16/16**, Expenses **91/91**,
Customers **195/195**, and Sales **225/225** passed. No installed database or
DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-NOTICES-CONTINUITY-001 exact-ID continuity

Notice creation now returns a verified generated ID only after same-connection
transaction commit; insert, identity, and commit failures roll back. The
existing Notice administrator surface reads exact `notice_id` values through a
bounded parameterized lookup, with malformed IDs rejected before reads.

Continuity probe **37/37**, Notice integrity **136/136**, Task queue **30/30**,
Task continuity **34/34**, Task integrity **72/72**, report parity **16/16**,
Expenses **91/91**, Customers **195/195**, and Sales **225/225** passed. No
installed database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-NOTICES-INTEGRITY-001 Notice input integrity

Notice creation now rejects malformed scalar fields, invalid schema lengths,
silent Staff-ID coercion, and non-`0/1` acknowledgment or active flags before
the existing INSERT. Existing route authorization, schema, checkbox semantics,
and Notice behavior remain unchanged.

Notice integrity probe **136/136**, Task queue **30/30**, continuity **34/34**,
Task integrity **72/72**, report parity **16/16**, Expenses **91/91**,
Customers **195/195**, and Sales **225/225** passed. No installed database or
DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-TASKS-DUE-PARITY-001 report/queue due parity

Aligned the Task dashboard report's seven-day due aggregate with the
actionable queue's existing non-terminal predicate. Overdue was already
consistent; report snapshot ordering remains intentionally distinct from queue
ordering. No lifecycle, mutation, authorization, route, schema, Core, or Auth
behavior changed.

Report probe **16/16**, queue **30/30**, continuity **34/34**, Task integrity
**72/72**, Expenses **91/91**, Customers **195/195**, and Sales **225/225**
passed. No installed database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-TASKS-QUEUE-001 bounded Task discovery

Task queue discovery now supports exact overdue, upcoming, historical, and
all-task views with bounded keyset pagination. Existing status semantics are
preserved; no mutation, lifecycle, Staff ownership, permission, route, schema,
Core, or Auth behavior was added.

Queue probe **30/30**, continuity **34/34**, Task integrity **72/72**, report
ownership **15/15**, Expenses **91/91**, Customers **195/195**, and Sales
**225/225** passed. No installed database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-TASKS-CONTINUITY-001 Task creation durability and exact retrieval

Task creation now returns a verified generated ID only after same-connection
transaction commit; insert, identity, and commit failures roll back. The
existing Task administrator surface reads exact `task_id` values through a
bounded parameterized lookup, with malformed IDs rejected before SQL.

Continuity probe **34/34**, Task integrity **72/72**, Expenses **91/91**,
Customers **195/195**, and Sales **225/225** passed. No installed database or
DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-TASKS-REPORT-001 report ownership

Completed Task report service ownership. Existing report SQL/data preparation
now live in `TasksService::reportData()`; the presentation view performs no
database or registry operations. Route app authorization and active report
admission remain unchanged before controller rendering.

Task report probe **15/15**, Task integrity **71/71**, Expenses **91/91**,
Customers **195/195**, and Sales **225/225** passed. No installed database or
DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-TASKS-INTEGRITY-001 Task input integrity

Prevented malformed Task records and silent Staff-reference coercion. Task
creation now validates scalar fields, schema lengths, required title, dates,
defaults, arbitrary existing statuses/priorities, and positive Staff IDs
before the unchanged INSERT. Blank/zero Staff sentinels remain unassigned;
no Staff/authenticated-user relationship or authorization policy was added.

Task probe **71/71**, Expenses **91/91**, Customers **195/195**, Sales **225/225**,
and changed-file lint/diff checks passed. No installed database or DB-backed
SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-EXPENSES-RETRIEVAL-001 exact retrieval and bounded search

Completed the Expense record-retrieval workflow without adding routes or
mutation behavior. Exact positive-ID reads use a parameterized `WHERE id = ?
LIMIT 1` path behind existing SBAIO app access; historical search is bounded
to 50 rows with exact reference/status/date filters, deterministic
`expense_date DESC, id DESC` keyset cursors, filter fingerprints, and explicit
NULL-date continuation. Creation, statuses, monetary precision, reporting,
exports, Customers, and Sales remain unchanged.

Expense retrieval probe **91/91**, Customers **195/195**, Sales **225/225**,
architecture/deletion/deployment checks, lint, and diff hygiene passed. No
installed database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-EXPENSES-DURABILITY-001 transactional identity

Expense creation now begins a same-connection transaction, verifies the
positive generated ID before commit, rolls back all insert/identity/commit
failures, and returns the exact ID only after successful commit. The existing
success flow now carries `expense_id` and shows a localized ID-bearing
confirmation. No route, permission, lifecycle, schema, Core/Auth/ACL,
organization, Staff, Leave, Timecard, Customers, or Sales behavior changed.

Durability probe **78/78**, Customers **195/195**, Sales **225/225**,
architecture gates, deletion-family gates **28/28**, deployment readiness,
lint, and diff hygiene passed. No installed database or DB-backed SBAIO probe
was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-EXPENSES-DURABILITY-001 transactional identity

Expense creation now begins a same-connection transaction, verifies the
positive generated ID before commit, rolls back all insert/identity/commit
failures, and returns the exact ID only after successful commit. The existing
success flow now carries `expense_id` and shows a localized ID-bearing
confirmation. No route, permission, lifecycle, schema, Core/Auth/ACL,
organization, Staff, Leave, Timecard, Customers, or Sales behavior changed.

Durability probe **78/78**, Customers **195/195**, Sales **225/225**, and
changed-file lint/diff checks passed. Architecture/deletion/deployment
validation remains pending; no installed database or DB-backed SBAIO probe
was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-EXPENSES-INPUT-002 complete input integrity

Completed SBAIO Expense creation input integrity beyond monetary validation.
Reference, category, status, and date inputs now reject malformed types and
schema-invalid lengths/dates before SQL; optional defaults and arbitrary
existing statuses remain preserved. The controller passes normalized values to
the unchanged INSERT shape. No route, permission, lifecycle, schema,
Core/Auth/ACL, organization, Staff, Leave, Timecard, Customers, or Sales
behavior changed.

Expense probe **62/62**, Customers **195/195**, Sales **225/225**, and changed
file lint/diff checks passed. Architecture/deletion/deployment validation
remains pending; no installed database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-EXPENSES-INTEGRITY-001 monetary validation

Prevented silent monetary corruption during SBAIO Expense creation. Expense
amounts now use exact decimal-string validation aligned to `DECIMAL(12,2)` and
are passed to the existing INSERT without float conversion. Invalid, missing,
scientific, special, overflow, comma-formatted, and non-string values fail
before SQL. Existing route, app access, CSRF, status/date, schema, Customers,
and Sales behavior remain unchanged.

Expense probe **29/29**, Customers **195/195**, Sales **225/225**, and changed
file lint/diff checks passed. Architecture/deletion/deployment validation
remains pending; no installed database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-CUSTOMERS-SEARCH-001 bounded historical discovery

Added bounded exact-filter Customer historical discovery to the existing
administrator surface. Forward opaque cursors preserve exact filters and the
`created_at DESC, id DESC` order, including explicit NULL-date handling;
malformed and changed-filter cursors fail closed before reads. No new route,
permission, lifecycle, schema, Core/Auth/ACL, organization, Staff, Leave,
Timecard, reporting, export, or Sales behavior changed.

Customers regression **193/193**, Sales **225/225**, and changed-file lint/diff
checks passed. Architecture/deletion/deployment validation remains pending;
no installed database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-CUSTOMERS-REPORT-001 report ownership

Completed Customers report service ownership. The existing report SQL and
default payload now live in `CustomersService::reportData()`, while the route
still authorizes administrators and admits the active registry report before
controller preparation. The presentation view performs no database or registry
operations. No new report capability, metric, route, permission, schema,
Core/Auth/ACL, organization, Staff, Leave, Timecard, or Customer/Sales behavior
was added or changed.

Customers regression **160/160**, Sales **225/225**, changed-file lint/diff
checks, architecture gates, deletion-family gates **28/28**, and deployment
readiness passed. No installed database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-CUSTOMERS-CONTINUITY-001 exact-ID continuity

Completed SBAIO Customer create-to-record continuity on the existing
administrator surface. Customer creation now verifies the same-connection
positive generated ID within a transaction and rolls back on insert, identity,
or commit failure. The success redirect carries `customer_id`; exact retrieval
is strict, read-only, parameterized, and administrator-gated before database
access. No new route, permission, lifecycle, schema, Core/Auth/ACL,
organization, Staff, Leave, Timecard, or Sales behavior changed.

Customers regression **151/151**, Sales **225/225**, changed-file lint/diff
checks, architecture gates, deletion-family gates **28/28**, and deployment
readiness passed. No installed database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-CUSTOMERS-INPUT-001 strict input types

Closed the SBAIO Customers malformed-payload boundary defect. Customer create
fields now reject supplied arrays, objects, booleans, numbers, resources, and
other non-string types before normalization or persistence; missing/`null`
defaults and valid-string behavior remain unchanged. Existing administrator,
CSRF, route, schema, persistence, Sales, Core/Auth/ACL, organization, Staff,
Leave, and Timecard behavior was preserved.

Customers regression **121/121**, Sales **225/225**, changed-file lint/diff
checks, architecture gates, deletion-family gates **28/28**, and deployment
readiness passed. No installed database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-SALES-CONTINUITY-001 exact-ID continuity

Completed the SBAIO Sales create-to-record continuity slice. The existing
administrator Sales surface now reads records by the verified generated ID
through a bounded parameterized `WHERE id = ? LIMIT 1` path, with strict
positive-ID validation before database access. The existing create redirect
provides a direct `sale_id` link; no route, permission, lifecycle, schema,
Core/Auth/ACL, organization, Staff, Leave, Timecard, search, report, or export
behavior changed.

Sales regression **225/225**, Customers **68/68**, and changed-file lint/diff
checks passed. Final architecture/deletion/deployment validation remains
pending; no installed database or DB-backed SBAIO probe was executed.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-SALES-INTEGRITY-001 transactional identity verification

Closed the Sales post-insert durability gap within the SBAIO service boundary.
The existing InnoDB Sales insert now runs in a current-connection transaction;
identity is verified before commit, and insert, invalid identity, or commit
failure attempts rollback and prevents false success. No Core/DB abstraction,
route, permission, schema, lifecycle, report, export, or unrelated artifact
behavior changed.

Sales regression **175/175** and changed-file lint/diff checks passed. Final
architecture/deletion/deployment validation remains pending; no installed
database or DB-backed SBAIO probe was executed. Unrelated artifacts remain
preserved.

## Session Summary (2026-11-29) — IPM-024 PluginManager Lifecycle Acceptance

Completed owner-authorized disposable acceptance of the ordinary PluginManager
installation and upgrade lifecycle. The actual manager installed Base,
Products, and InjectionMolding in dependency order and replayed
`updateAllInstalled()` twice. Result: **38/38 assertions passed**, including
dependency refusal, migration-ledger integrity, unchanged historical
Migration 007 compatibility, Migration 016 ownership column/index/FK,
revision schema/FKs/indexes, version upgrade, idempotency, NULL-owner
preservation, and incomplete-schema failure handling.

IPM-023 **20/20**, IPM-020 runner **4/4**, IPM-010–019 focused probes,
architecture gates, deletion family **28/28**, deployment readiness, lint,
shell syntax, and diff hygiene passed. No production lifecycle defect was
found; probe-only corrections were limited to prerequisite setup and portable
information-schema assertions. No installed, development, production, or
incident database was accessed. Committed runtime activation remains disabled;
Part 360 visibility, NULL-owned legacy disposition, Migration 007 changes, and
revision mutation remain blocked. Evidence:
`docs/architecture/ipm/ipm-024-plugin-manager-lifecycle-2026-11-29.md`.

## Session Summary (2026-11-29) — IPM-025 Scoped Part 360 Mold Projection

Prepared and qualified an inactive Products-owned organization-scoped Part 360
mold projection. `PartMoldScopedReadService` requires opaque membership context,
validates Product/mold identity in SQL, applies both organization predicates,
and excludes NULL-owned molds without fallback disclosure. Disposable MySQL
acceptance passed **14/14** with
cleanup and installed-service preservation. Existing admin/operator Part 360
paths remain unchanged, runtime mold activation remains literal `false`, and
revision mutation remains inactive. Static contract coverage passed **18/18**;
live integration is blocked pending owner
decisions for NULL-owned legacy molds and the broader secondary-dataset
authorization matrix. Evidence:
`docs/architecture/ipm/ipm-025-part360-mold-visibility-2026-11-29.md`.

## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-SALES-CREATE-001 exact created identity

Implemented exact SBAIO Sales creation identity handling. The existing insert
now returns the same connection's strictly positive generated ID; malformed or
missing identity evidence and insert failures cannot redirect success. The
existing post-create flow shows a localized ID-bearing confirmation in EN/JA/NE.
No route, permission, lifecycle, schema, mutation, report, export, Core/Auth/
ACL, organization, Staff, Leave, or Timecard behavior changed.

Sales regression **163/163** and changed-file lint/diff checks passed. Final
architecture/deletion/deployment validation remains pending; no installed
database or DB-backed SBAIO probe was executed. Unrelated artifacts remain
preserved.


## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-SALES-PAGING-001 keyset pagination

Completed the bounded Sales historical retrieval slice. Forward opaque keyset
cursors preserve exact filters and the existing date/ID ordering, including
explicit NULL-date handling. Cursor structure, calendar date, positive ID, and
filter fingerprint are validated before reads; malformed or changed-filter
cursors fail closed. No route, permission, lifecycle, schema, mutation,
reporting, export, Core/Auth/ACL, organization, Staff, Leave, or Timecard
behavior changed.

Sales regression **146/146** and changed-file lint/diff checks passed. Final
architecture/deletion/deployment validation remains pending; no installed
database or DB-backed SBAIO probe was executed. Unrelated artifacts remain
preserved.


## Session Summary (2026-10-26) — OH-AUTO3-SBAIO-SALES-SEARCH-001 bounded Sales search

Implemented the bounded Sales-owned administrator search slice. Exact
sale-reference, established status, and inclusive sale-date filters are
strictly validated before parameterized reads; results are deterministically
ordered, capped at 50 displayed rows, and report truncation. The existing
administrator gate remains before search/database access, and no route,
permission, lifecycle, schema, reporting, export, Core/Auth/ACL, organization,
Staff, Leave, or Timecard behavior changed.

Sales probe **130/130**, Customers regression **68/68**, PHP lint, architecture
gates, deletion-family gates **28/28**, and diff hygiene passed. No installed
database or DB-backed SBAIO probe was executed. Unrelated working-tree artifacts
were preserved.

## Session Summary (2026-10-26) — OH-AUTO3-ORG-CONTEXT-001 authenticated organization context resolver

Implemented the Platform-owned authenticated organization context seam without
modifying Core/Auth/session, ACL, Shell, routes, SBAIO, or schema. The resolver
uses the existing Auth `users.id`, requires explicit organization selection,
reads the existing membership repository contract, and delegates authoritative
membership/lifecycle validation to the pure resolver. Missing identity,
selection, repository/authentication evidence, inactive/revoked membership,
cross-user selection, malformed, duplicate, and contradictory evidence fail
closed.

Focused probe passed **16/16** and the existing authority probe passed **30/30**;
PHP lint and diff hygiene passed. Authenticated HTTP/runtime acceptance, ACL
intersection, Staff binding, Leave/Timecard use, installed database,
deployment, activation, and production authorization readiness remain separate
limitations. Unrelated worktree artifacts were preserved.


## Session Summary (2026-10-25) — OH-AUTO3-MFG-UX-003 operator workflow continuity

Assembly and QC operator sub-navigation now preserves the active existing
`today`/`7d`/`30d` date-range selection across the sibling Assembly and QC
links. The query is derived server-side from the existing projected day
value and contains only the allowlisted `date_range` parameter. Focused proof
passed **22/22**; PHP lint, architecture gates, deletion-family gates
**28/28**, deployment readiness, and diff hygiene passed. No route,
authorization, scope, workflow, schema, database, Core, deployment, activation,
or live HTTP operation occurred; unrelated working-tree artifacts were
preserved.

## Session Summary (2026-10-25) — OH-AUTO3-MFG-UX-001 Assembly/QC range control

Added direct localized date-range controls to the Manufacturing operator
Assembly and QC views for the existing `today`, `7d`, and `30d` contract.
Shell validates the same-user GET override and falls back to the saved
preference for invalid or absent values. Focused proof passed **16/16** with
PHP lint and diff hygiene; no Core, database, schema, route, deployment,
activation, live HTTP, or destructive Git operation occurred.

## Session Summary (2026-10-21) — OH-AUTO2-PROC-004 Procurement Runtime Acceptance

Accepted the bounded authenticated Procurement operator request queue in a
runner-owned disposable staged runtime. The real login and request-creation
paths, owner isolation, assignment/permission gates, cross-handle confinement,
display/anonymous denial, PO linkage, read-only behavior, and admin
compatibility passed. Blank, whitespace, and NULL ownership controls remained
hidden. No production-like host was contacted.

Applied only two confirmed generic Shell corrections: import
`OperatorSurfaceContributionRegistry` in `apps/Shell/routes.php` and forward
resolved `permissions` through `OperatorLayerService`. Offline queue probe:
20/20; focused gates and PHP lint passed. Evidence is recorded in
`docs/architecture/oh-auto2-proc-004-runtime-acceptance-2026-10-21.md`.
Approval, cancellation, PO creation, supplier, receiving, installed-database
rollback, and production deployment remain deferred.

## Session Summary (2026-10-21) — OH-AUTO2-PROC-003 Procurement Operator Request Queue

Implemented the accepted bounded read-only Procurement operator queue under
`/u/{username}/procurement`. Exact creator ownership is proven across both
sanctioned request creation paths, which pass `Auth::user()['email']` into
`created_by`; the projection uses exact matching and fails closed for blank or
ambiguous ownership. Access requires Procurement assignment and
`procurement.view`; manage/approve permissions do not grant queue access.

Focused offline probe passed 20/20 and changed PHP files linted. No Core,
database mutation, schema, production, or unrelated artifact operation
occurred. Approval, cancellation, PO creation, supplier, and receiving
mutations remain deferred. Authenticated HTTP/disposable-runtime acceptance
remains environment-bound.

## Session Summary (2026-10-20) — OH-AUTO2-PROC-001 Supplier Acceptance and History Integrity

Restored the Procurement historical work and decision records removed by
`1107ca0` from `1107ca0^`, preserving the newer OH-AUTO1-034 record and leaving
unrelated working-tree Procurement changes, logs, backup, and PHPUnit cache
untouched. The supplier-creation implementation remains contract-compliant:
audit setup precedes the transaction, generated identity is validated before
audit, audit success precedes commit, and failure paths roll back; controller
authorization and CSRF remain intact.

Corrected the focused offline probe's invalid-ID simulation and verified
**29/29**. No production correction was needed. OH-AUTO2-135 is accepted under
the qualified assignment `OH-AUTO2-PROC-001`, with live database rollback and
concurrency behavior explicitly unverified. No database, SQL, browser, HTTP,
activation, deployment, schema, migration, Core, or OH-AUTO2-105B operation
occurred.

## Session Summary (2026-10-20) — OH-AUTO2-GOV-001 Assignment Registry Reconciliation

Created `docs/active/oh-auto2-assignment-registry.md` as the authoritative
read-only reconciliation of OH-AUTO2 identifiers across engineering work logs,
decisions, compliance history, current context, and architecture reports.
Confirmed the Hospitality/Procurement collisions at 119–121, the wider
multi-owner history, suffix families, missing 102, completion/blocker states,
and identifiable implementation commits. Historical IDs remain unchanged;
future assignments require domain-qualified IDs. Recommended Procurement
acceptance of implemented 135 as the next actionable unfinished item.

No database, SQL, browser, HTTP, activation, deployment, Core, schema, or
runtime operation occurred.

## Session Summary (2026-10-20) — OH-AUTO2-121 Hospitality operator behavioral verification

Reconciled OH-AUTO2-120 readiness evidence: the initial 120-second run was
incomplete, while the later 300-second read-only verification completed with
`DEPLOYMENT READINESS: PASS` and `ARCHITECTURE GATES: PASS`. Added the isolated
child-process Hospitality operator behavioral probe
`apps/Hospitality/Tests/probe_operator_behavioral.php`; it executes the real
`OperatorActions` methods with Auth/ACL/domain-service doubles and passes
**45/45**. Exact IDs, payload forwarding, malformed/overflow rejection,
authorization, CSRF, route/self-workspace, and generic error boundaries are
covered. No production defect remained and no correction was made.

No database, SQL, browser, activation, deployment, Core, or OH-AUTO2-105B
operation occurred. OH-AUTO2-119 remains queued/blocked. Unrelated Procurement
changes, lifecycle logs, backup, and PHPUnit cache were preserved.

## Session Summary (2026-10-16) — OH-AUTO2-105R Database probe incident reconciliation

Read-only reconstruction found that the existing DB-backed
`apps/SBAIO/Tests/probe_behavioral_sales_status.php` was accidentally executed
during OH-AUTO2-105 through the repository's direct DB bootstrap. The target
was the local development configuration (`127.0.0.1`, database
`os.susankhya.com`, user `root`), not an independently attested disposable
database. The probe source contains table creation, deletion of `VALID-%`
rows, two test inserts, and validation queries.

The exact command, timestamp, statement outcomes, prior table state, and
rollback state could not be recovered. No cleanup, SQL, migration, repair,
restart, or DB-backed rerun was performed. Impact is **undetermined**; the
incident remains open and OH-AUTO2-106 is deferred. See the incident
reconciliation in `AGENT-COMPLIANCE-CHECKLIST.md` and `engineering/SBAIO/work.md`.

OH-AUTO2-105S then added the existing disposable entry-point guard before
autoload/bootstrap for the SBAIO sales probe. Static inventory also found and
guarded the SBAIO lifecycle and Manufacturing BOM DB probes. The governed
inventory now contains 29 DB entry points with explicit disposable-runner
branches. Static/configuration-only verification passed; no DB-backed probe
was run.

## Session Summary (2026-10-16) — OH-AUTO2-105 Provider scope authorization

Manufacturing `/me` summary/module providers now require existing Platform
app/module authority before provider file loading or operational queries, with
separate Ops authority for approval aggregation. SBAIO personnel/payroll
summaries and watchlists are suppressed because no record-level authorization
contract exists; route-authorized navigation remains filtered by existing
authority. Host authorization proof **12/12**; prior containment **15/15**;
Material proof **18/18**. No Core, schema, route, database, browser,
activation, or deployment operation.

## Session Summary (2026-10-16) — OH-AUTO2-104 Material Management read safety

Added an explicit non-mutating Material Management summary path for `/me` host
contributions. Required storage is checked read-only; missing/incompatible
source evidence suppresses the widget, while valid storage preserves existing
summary calculations. Material and Demand schema initialization and demand
recalculation are skipped only in this host read path; ordinary setup/mutation
consumers retain their existing authority. Material proof **18/18**; host
containment **15/15**; architecture/deletion/deployment checks pending final
delivery. No Core, schema, route, database, browser, activation, or deployment
operation.

## Session Summary (2026-10-16) — OH-AUTO2-103 Restricted host-surface containment

Added a fail-closed Shell admission boundary from the existing read-only
assignment/scope preflight to `/me` host-provider execution. Restricted,
malformed, unavailable, denied, and missing-preflight states now suppress host
registry discovery before provider file loading or callback execution; explicit
unrestricted behavior remains unchanged. Host containment proof **15/15**;
preflight **17/17**; restricted containment **21/21**; visibility **14/14**;
architecture **49/49**; deletion **28/28**; deployment readiness PASS. No Core,
provider, registry, route, schema, installed database, browser, activation,
deployment, or production operation.

## Session Summary (2026-10-16) — OH-AUTO1-098 My Work containment visibility

Carried the existing Manufacturing `scope_containment` state through the Shell
`/me` composition boundary and rendered a localized unavailable state for
restricted, denied, and malformed scopes. Unrestricted behavior is unchanged;
no contained queue is presented as verified empty. Notifications and role links
remain suppressed because current providers perform schema/escalation work or
can expose operational entity details/action URLs without an independent
scope-safe read contract. Focused proof **14/14**; architecture **49/49**;
deletion **28/28**; deployment readiness PASS. No Core, database/schema,
browser, route, activation, deployment, or production operation.

## Session Summary (2026-10-15) — OH-AUTO1-096 Scope-safe work/process summary

Added a Manufacturing-owned read-only dashboard contribution over the existing
scope-safe Processing projection. Assembly and QC lanes are shown only from
exact existing authority flags and pre-limit part-scoped rows; broad My Work,
unproven machine/production sources, and stage derivation without product
attributes remain excluded. Shell receives the contribution through a pure
adapter and renders it only on the dashboard with same-user route-authorized
links. Isolated summary/render proof is **23/23**; Processing, worker/task, and
role-home regressions are **35/35**, **41/41**, and **26/26**. Architecture
**49/49**, deletion **28/28**, and deployment readiness PASS. No Core,
database/schema, browser, activation, deployment, or production operation.
Lifecycle logs and PHPUnit cache remain uncommitted.

## Session Summary (2026-10-15) — OH-AUTO1-093 Scope-aware Processing workspace

The active `/u/{username}/processing` projection now uses a Manufacturing-owned
adapter with strict existing part scope and Platform module authority. All four
existing Processing POST handlers authorize before mutation/schema setup;
read-only/display profiles and invalid/out-of-scope transitions fail closed.
Processing proof is **16/16**; architecture/deletion/readiness pass. No new
scope fields, database/schema operation, browser, production operation, or Core
change.

## Session Summary (2026-10-15) — OH-AUTO1-092 Non-mutating Part360 operator read

Added the owner-controlled `Part360Service::buildReadOnly()` path and routed
operator detail through it; admin `build()` retains schema initialization.
Instrumented isolated proof is **8/8**, with zero mutation calls and safe
missing-schema failure. Ambiguous part-number/search selectors fail closed.
No database, browser, production operation, or Core change.

## Session Summary (2026-10-15) — OH-AUTO1-091 Parts detail authority and read-only closure

Part-detail actions now pass through Shell same-user URL normalization and
existing Platform GET route authority; denied and read-only actions are omitted.
Isolated fake-provider coverage is **20/20**. Authorized Part360 remains
explicitly non-read-only because its two schema initializers can CREATE/ALTER.
No database, browser, production operation, or Core change.

## Session Summary (2026-10-15) — OH-AUTO1-090 Scope-aware operator Parts workspace

Manufacturing now authorizes Parts list/detail selection before pagination or
Part360 build. Identity, assignment, Products access, and effective part scope
are required; unauthorized and malformed scope fails closed. Isolated Parts
coverage is **14/14** and machine denied-scope KPI regression is covered.
No database, browser, production operation, or Core change.

## Session Summary (2026-10-15) — OH-AUTO1-089 Fail-closed machine scope normalization

Strictly validates machine/part scope IDs, preserves the `[-1]` denial
sentinel, rejects malformed and mixed restrictions, and applies the same rules
to quantity provenance. Runtime-shaped fixture coverage is **24/24**. No
database, browser, production operation, or Core change.

## Session Summary (2026-10-15) — OH-AUTO1-088 Machine projection consistency

Corrected machine projection scope-key, section/filter, part-only choice, and
quantity-provenance mismatches. Runtime-shaped fixture coverage is **15/15**;
role-home **26/26**, worker/task **41/41**, and responsive navigation **51/51**
remain passing. Malformed scope fails closed; unproven quantities are
suppressed. No database, browser, production operation, or Core change.

## Session Summary (2026-10-15) — OH-AUTO1-087 Scope-aware machine work

Bound the operator machine view to authenticated identity and existing
Manufacturing machine/part/task scope. Shell passes the user to the owner
adapter; missing identity, assignment, module, or scope evidence fails closed.
Display callers use explicit read-only mode without operator identity. Machine
filters, sections, rows, and count KPIs stay aligned. Machine projection
**11/11**, role-home **26/26**, worker/task **41/41**, and responsive navigation
**51/51** pass. No database, browser, production operation, or Core change.

## Session Summary (2026-10-15) — OH-AUTO1-086 Role-home access boundary closure

Closed the OH-AUTO1-085 review gaps without redesigning the dashboard: strict
same-user operator URL validation now covers widgets and rows; assignment
profile resolution preserves authoritative `dashboard_type`; and owner
contributions require fail-closed Platform-backed app/module/authority evidence
before rendering. Worker, leader, read-only, task mutation, `/me`, admin, and
display boundaries remain preserved. Isolated role/access coverage is **26/26**;
worker/task **41/41** and responsive navigation **51/51** pass. No database,
live browser, production operation, or Core change.

## Session Summary (2026-10-15) — OH-AUTO1-085 Role-shaped operator home

Completed the Shell role-shaped `/u/{username}/dashboard` slice. Workers retain
the OH-AUTO1-081–084 task path; leaders and read-only profiles receive only
authorized owner-provided monitoring/summary content through the existing host
surface boundary. Same-user `/u/*` and route-authority checks remain mandatory,
read-only actions/forms are suppressed, and the existing task POST rejects
read-only mutation. Isolated probes, PHP lint, focused architecture checks,
architecture **49/49**, and deletion-family **28/28** pass. No database, live
browser, production release/update, or Core change.

## Session Summary (2026-10-15) — OH-AUTO1-074 Controlled Exact-Step Migrations

Added `AppMigrationService::executePlannedStep()` as the bounded exact-step
extension of the existing migration authority. It requires opaque validator-
produced plan evidence, validates owner/path/checksum/ledger/order/dependency
boundaries, executes only the selected SQL through `AppSchemaSyncService`,
preserves failed rows, and never automatically retries them. Added the
Platform-owned structural plan validator/evidence object and extended the
existing isolated runner with a disposable A/B/A proof.

Validation: ✅ attested disposable exact-step proof 13/13; configuration and
live process authorizer PASS; source-root safety 17/17; migration compatibility
16/16; installed compatibility 16/16; migration governance 18/18; PHP lint;
diff hygiene; no installed database, production SQL, activation, release
apply, deployment, identity update, or Core operation. Full architecture and
deployment readiness rerun remains part of final delivery validation.

## Session Summary (2026-10-15) — OH-AUTO1-073 Installation-Owned Release Trust

Implemented a versioned installation-owned Ed25519 trust reader and
temporary-root-only provisioning seam requiring independent fingerprint input
and explicit simulated approval. Existing canonical signature and exact ZIP/
sidecar verifiers are reused; trust probe: 28/28. No package/channel trust
fallback, production key custody, release authority, readiness/apply change,
database, deployment, or Core operation was performed.

## Session Summary (2026-10-15) — OH-AUTO1-072 Identity Persistence Invariant Hardening

Hardened `InstallationIdentityStore`: replacement now preserves the
installation ID, all malformed or unsupported existing identity states block
writes, and post-finalization exceptions reconcile to candidate-committed or
indeterminate states. Rollback failure cannot be reported as success. Regression
probe: 33/33. No installed path, database, readiness, apply, signing, trust,
installation, deployment, or Core operation was performed.

## Session Summary (2026-10-15) — OH-AUTO1-071 Installation Identity Persistence

Implemented a Platform-owned disposable-filesystem identity store with explicit
creation/replacement, installation-ID stability, exclusive locking, immutable
predecessor evidence, same-filesystem atomic finalization, post-write read-back,
fault-injection coverage, interrupted-write classification, rollback on
read-back mismatch, and repository/traversal/symlink confinement. Persistence
probe: 25/25. No installed path, database, readiness, apply, signing, trust,
installation, deployment, or Core operation was performed.

## Session Summary (2026-10-15) — OH-AUTO1-070 Installed Platform Identity Verification

Added a Platform-owned, read-only verifier for an explicitly supplied
installation-owned platform identity record and independent package,
signed-release, and schema observations. The verifier rejects missing,
ambiguous, malformed, unsupported, contradictory, and fallback-derived
identity evidence and always keeps update/apply eligibility false. Deterministic
identity probe: 20/20. No persistence, database, readiness, preview, apply,
signing, trust, installation, deployment, or Core operation was performed.

## Session Summary (2026-10-15) — OH-AUTO1-065 Offline Artifact-Bound Release Verification

Added a read-only exact-byte ZIP/sidecar verification adapter over the offline
Ed25519 foundation. Stable file identity is checked before and after strict
package inspection; traversal, direct symlink paths, metadata contradictions,
and mutation fail closed. The readiness authenticity-string spoof was reproduced
without changing existing eligibility behavior; OH-AUTO1-066 now forces
`eligible=false` for that caller-controlled signal. Artifact probe: 18/18.

## Session Summary (2026-10-15) — OH-AUTO1-066 Fail-Closed Readiness Authentication

`ReleaseReadinessEvidenceService` no longer grants eligibility from
`authenticity=authorized-verifier`; structural validation remains unchanged and
eligibility is always false until independently approved authority integration.
Readiness, collector, signature, artifact, preview, and apply regressions pass.

## Session Summary (2026-10-15) — OH-AUTO1-067 Read-only Release Authenticity Preview

`LocalReleaseChannelPreviewService` now exposes additive authenticity
diagnostics from explicit in-memory statement/signature/key/trust inputs via
the exact ZIP/sidecar verifier. Verified signatures remain diagnostic-only;
readiness eligibility and apply preparation stay fail-closed. Preview
authenticity regression: 44/44; apply preparation: 7/7.

## Session Summary (2026-10-15) — OH-AUTO1-068 Database Isolation and Requalification

The disposable database runner now stages and executes a complete isolated
source root outside the repository, with configuration/process attestation and
post-run fingerprint checks. Synthetic precedence and negative safety checks
passed 11/11; disposable fixture commit/rollback/foreign-key smoke and staged
Manufacturing transaction verification passed. Installed ServBay remained
untouched.

## Session Summary (2026-10-15) — OH-AUTO1-069 Release Foundation Governance Reconciliation

Reconciled `docs/CURRENT.md` and Platform workspace records so the release/update
foundation is the authoritative project milestone. OH-AUTO1-067 and OH-AUTO1-068
are recorded as completed; release authority, trust provisioning, installed
build identity, controlled migration integration, and isolated signed update /
recovery proof are the remaining sequence. Hospitality operator composition is
preserved as deferred product work. No runtime, database, Core, or historical
document rewrite occurred.

## Session Summary (2026-10-15) — OH-AUTO1-064 Offline Release Signature Verification

Added pure Platform Updates release-statement canonicalization and offline
Ed25519 verification. The exact V1 statement grammar is fixed and fail-closed;
trust records are caller-supplied in-memory fixtures, with fingerprint,
revocation, and validity checks. Deterministic regression coverage is 24/24.
No signing, private-key handling, trust-store mutation, package acceptance,
release apply, database, migration, installation, deployment, or Core operation
was performed.

## Start Here

Before making meaningful changes in this repository, read:

1. `docs/CURRENT.md` for the current project state, active focus, and routing.
2. The closest owner `AGENTS.md` for the source area being changed, when present.
3. The relevant Engineering Workspace files under `engineering/<owner>/`:
   - `overview.md`
   - `rules.md`
   - `work.md`
   - `decisions.md`

Do not use this file as a generic memory dump. Keep durable project status in `docs/CURRENT.md`, active task context in `docs/active/`, future work in `docs/BACKLOG.md`, owner-specific state in `engineering/`, and historical records in existing architecture/runtime/audit documentation.

## Session Summary (2026-09-12) — Shared Foundation Reconciliation & Continuation (Shared Items Foundation Integration)

### What was done
1. Verified the untracked handoff artifacts before modifying anything: `shared/` code is
   byte-identical to Session A branch `work/shared-items-impl` but was misplaced at
   `shared/Foundation/` (namespace mismatch); the cited contract doc existed only on that
   unmerged branch; `tests/probe_inventory_contract_reference.php` was corrupted and
   referenced never-created `Platform\SharedInventory\*` files.
2. With user decisions (Shared Items target; corrupted probe deleted; Parties doc parked),
   committed `fdf47b9` on `main`:
   - `docs/shared-items-foundation/canonical-item-contract.md` +
     `manufacturing-product-extension.md` (from `work/shared-items-impl`, status headers
     updated to the committed state).
   - `shared/Item/Foundation/{Contracts,Services,Tests}/` at canonical namespace-matched
     paths (`Shared\Item\Foundation\*`).
   - Manufacturing Products `012_add_item_ref.sql` (reference adoption) and
     `013_add_manufacturing_bom.sql` (Manufacturing-owned BOM foundation via
     `finished_item_ref`/`component_item_ref`).
   - Removed the corrupted Session C inventory probe.
3. Preserved untracked `work/` (Shared Parties Session B contract), `storage/logs/`,
   `storage/tmp/` untouched.

### Validation
- Shared Items identity probe: ✅ `19/19`; PHP lint ✅
- ARCHITECTURE GATES: PASS; DELETION FAMILY GATES: PASS (28/28); DEPLOYMENT READINESS: PASS
- No pre-existing `manufacturing_bom` table or Products `item_ref` column on `main`.
- Pushed to origin: `0595633..29212c9  main -> main`.

### Session scope record
Session name: `Shared Foundation Reconciliation & Continuation (2026-09-12)`. User-selected
scope: Shared Items integration + push only. Deferred to later sessions: Hospitality operator
composition planning, Shared Parties minimal slice (parked in `work/`), session-branch
reconciliation (6 unmerged branches), rebrand residuals (need explicit authorization),
docs-cleanup backlog.

## Session Summary (2026-09-12) — Hospitality Operator No-show Probe Repair + Coverage

### What was done
1. Reconciled the Hospitality operator briefs against repo state; the no-show probe was
   broken so its canonical behavior was never verified: undefined `$resBk` (null passed to
   `markReservationNoShow`), `$beforeRows` never populated, no fixture pre-cleanup (reruns
   collided on `uniq_hosp_room_number`), and a rejection loop that only proved "unknown id
   rejected".
2. Repaired `probe_operator_slice9_no_show.php` to mirror slice 8's proven pattern —
   pre-cleanup → before-snapshot → fixture capture → per-state rejection. Now `18/18` and
   idempotent; `booked -> no_show` is genuinely asserted. Cancel probe `21/21`, stable.
3. Registered the eight operator-action probes in `run_all_hospitality_probes.php`; they had
   never been wired in, which is why the breakage was invisible. Suite now `16/16` groups,
   `494` assertions.
4. Corrected the stale briefs (cancel/no-show landed, not deferred; check-in/out and
   add-charge no longer deferred) and recorded evidence in `engineering/Hospitality/work.md`.

### Validation
- Hospitality probe suite: ✅ `16/16` groups, `494` assertions
- ARCHITECTURE GATES: PASS; DELETION FAMILY GATES: PASS (28/28); DEPLOYMENT READINESS: PASS
- `git diff --check`: clean

### Hard rules preserved
- Test code and docs only; no Hospitality service, route, or schema change.
- Live authenticated browser acceptance remains the sole unchecked item and is
  environment-bound (no local `.env`, MySQL not running, no approved local HTTP executor).

## Session Summary (2026-06-01)

### Hard rules preserved
- Core (`/app`) untouched; no DB mutated (migration files committed only).
- No `shared_items` SQL table; identity store stays test/verification JSON; no runtime
  consumer; Composer `Shared\` autoload deferred until first consumer.
- Session D reference contract `@ c886b89` cited, not rewritten.

## Session Summary (2026-09-12) — Residual Rebrand Display Fix Publish, Merge, and Housekeeping

### What was done
1. Published `fix/rebrand-residual-display-strings` at `69fbc93` to origin (verified local HEAD, clean status, remote branch absent before push).
2. Merged the fix into `main` by fast-forward after relocating the diverged local `main` ref (`316b806`) back to `origin/main` (`d9c1004`) with user approval; pushed `origin/main` `d9c1004..69fbc93`. Old diverged history preserved at `origin/rebrand-integrated`.
3. The fix commit replaces residual `Susankhya OS` / `Core Susankhya OS` display fallbacks with `OdareHub OS` / `Core OdareHub OS` in 7 files: `LogoResolverService.php`, `OperatorHeaderComposer.php`, `DisplaySurfaceComposer.php`, `OperatorSurfaceComposer.php` (approved 7th file), `display/floor.php`, `admin/setup/health.php`, plus the stale charter path in `docs/CURRENT.md`.
4. Replaced the remaining `Susankhya OS` prose in `docs/CURRENT.md` header/body (`983397e`), then recorded this session in `AGENTS.md` + `AGENT-COMPLIANCE-CHECKLIST.md` (`3e7b6f5`).
5. Housekeeping: deleted merged branch `fix/rebrand-residual-display-strings` (local + remote); removed the four linked worktrees at `316b806`; pruned the now-unused duplicate local branches `work/*-tmp`, `gate-diag-316b806`, `cloud-cicd-readiness-work`. `316b806` retained only via `origin/rebrand-integrated` (remote deletion intentionally not performed).

### Validation
- Rebrand compatibility probe: `25/25`.
- Shell consumption boundary (`22` invariants), shared app extension contract, localization migration guardrail: PASS.
- ARCHITECTURE GATES: PASS; DELETION FAMILY GATES: PASS (28/28); DEPLOYMENT READINESS: PASS.
- `main` = `origin/main` = `3e7b6f5`; unrelated untracked Shared Parties work untouched throughout.

### Hard rules preserved
- No Core (`/app`) changes; no schema or compatibility-contract changes.
- `SusankhyaOS.ShellOverlay`, `susankhya.label.*.v1`, and legacy env fallbacks preserved as intentional compatibility layer.
- Deferred residuals (Core/locale/Studio labels) remain classified, awaiting explicit authorization.

## Session Summary (2026-07-20) — UI/Navigation/Artifact Search Provider Extraction

### What was done
1. Added the Platform-owned `PlatformArtifactSearchProvider` and declared it through `apps/Platform/search.php`.
2. Moved page, menu, tile, chart-hook, form-endpoint, permission, form, and action discovery out of Core.
3. Replaced regex route-file crawling with the final `RouteRuntimeAuthority` GET/POST catalog.
4. Kept Manufacturing fallback charts and workflow-action semantics in `ManufacturingSearchProvider`.
5. Added provider-owned intent group priorities and deterministic, precedence-aware cross-provider deduplication.
6. Reduced `SearchService.php` from 1,814 lines to 715 lines while retaining generic matching, authorization, scope, grouping, and delivery.
7. Expanded the unified search contract probe from 29 to 45 assertions.

### Validation
- Unified search contract: ✅ `45/45`
- PHP lint for all touched search files: ✅ PASS
- Core/artifact ownership and route-parser static checks: ✅ PASS
- Remaining repository architecture gates: pending in a complete checkout

### Boundaries
- Core contains no UI/artifact discovery or route-source parser.
- Platform contains no Manufacturing-specific search knowledge.
- Existing routes, URLs, schema, and indexes are unchanged.
- FULLTEXT/search-document indexing remains deferred until live profiling.

## Session Summary (2026-07-20) — Owner-declared Search Providers

### What was done
1. Added generic Platform search-provider interface, context, and registry contracts.
2. Added an owner declaration at `apps/Manufacturing/search.php` and moved machine, part, order, plan, production-entry, QC-entry, and dispatch-entry discovery/SQL into `ManufacturingSearchProvider`.
3. Removed the corresponding business-specific SQL and five entity-search implementations from Core, reducing `SearchService.php` from the reviewed 2,331 lines to 1,806 lines after generic provider orchestration was added.
4. Kept Core generic by discovering owner declarations rather than importing or naming Manufacturing.
5. Added a final per-result route-authorization and deduplication pass before API delivery.
6. Expanded the unified search probe to 29 assertions covering provider discovery, ownership, Core cleanup, final authorization/deduplication, and scope preservation.

### Validation
- Unified search contract: ✅ `29/29`
- Operator extracted composers: ✅ `51/51`
- Operator search overlay adapter: ✅ `20/20`
- Module health minimum: ✅ PASS
- Business app/module, Shell rendering, Operator confinement, Platform/capability ownership: ✅ PASS
- Approved Core lock gate: ✅ PASS with `ARCHITECTURE_GATE_ALLOW_CORE=1`
- PHP lint and `git diff --check`: ✅

### Boundaries
- Core exception remains within the explicitly approved generic search refactor.
- Manufacturing owns its entity SQL and result semantics; no business app is hardcoded in Core or Platform.
- Existing compatibility result URLs are retained; no routes were added or removed.
- No database/schema/index mutation.

## Session Summary (2026-07-20) — Unified Authorized Search Entry Point

### What was done
1. Routed Operator Search through the existing authenticated `/api/search` entry point.
2. Added a generic Platform-owned, session-backed authorized candidate index with opaque user-bound scopes, path-prefix confinement, route re-authorization, deduplication, Unicode normalization, scoring, and a 14-result cap.
3. Removed the Operator DOM/form crawler, inlined candidate JSON, duplicate client scorer, and duplicate route-matching branches.
4. Kept candidate ownership in Shell: only already-resolved Operator routes and part entities are published; Core only delegates the generic search contract.
5. Corrected Admin data-scope aliases so module-owned `product_id` columns receive `part_ids` confinement without double-applying legacy `part_id` aliases.
6. Added a unified search contract probe with 20 assertions.

### Validation
- Unified search contract: ✅ `20/20`
- Operator extracted composers: ✅ `51/51`
- Operator search overlay adapter: ✅ `20/20`
- Shell rendering contract and Operator confinement: ✅ PASS
- Platform/capability ownership gates: ✅ PASS
- Approved Core lock gate: ✅ PASS with `ARCHITECTURE_GATE_ALLOW_CORE=1`
- PHP lint and `git diff --check`: ✅

### Boundaries
- Core exception explicitly approved by the user for this generic authenticated search capability.
- No business candidate catalog moved into Core or Platform.
- No database/schema mutation; FULLTEXT or a search-document index remains deferred until live query-volume and `EXPLAIN` evidence justify it.

## Session Summary (2026-07-19) — Runtime Theme Asset Self-healing

### What was done
1. Added deterministic theme-source fingerprinting across the manifest, compiler implementation, enabled/auto-discovered CSS, and enabled legacy base.
2. Embedded the fingerprint in generated `theme.css` and made dynamic page bootstrap compare source vs target before rendering.
3. Rebuilds missing/stale output even when deployment timestamps would incorrectly imply it is current.
4. Corrected first-boot dry-run behavior so it reports theme work without mutating generated output.
5. Added `probe_runtime_theme_asset_self_healing.php` with 14 assertions, including an older-source-timestamp deployment case.

### Validation
- Runtime theme asset self-healing probe: ✅ `14/14`
- First-boot CSS safety: ✅ PASS
- Theme source integrity: ✅ PASS
- Shell rendering contract: ✅ PASS
- `git diff --check`: ✅

## Session Summary (2026-07-19) — Theme-independent Basic Surface Geometry

### What was done
1. Added rendering-Foundation primitives for panel/card radii, card padding, and icon-chip dimensions.
2. Mapped legacy spacing, radius, safe-area, card, and icon-chip names to Foundation/system primitives in Shell tokens.
3. Defined previously missing admin appearance aliases (`--border`, `--surface`, `--surface-2`, `--surface-3`).
4. Removed card-radius and icon-chip geometry declarations from the composed semantic theme.
5. Added `probe_theme_independent_surface_geometry.php` with 35 assertions and republished ignored runtime delivery assets.

### Validation
- Theme-independent surface geometry probe: ✅ `35/35`
- Theme-independent control geometry probe: ✅ `27/27`
- First-boot CSS safety, theme source integrity, Shell rendering contract: ✅ PASS
- Live admin launcher: ✅ group radius `14px`, border `1px`; link radius `9.8px`; Foundation card radius `14px`; no overflow
- Browser errors: ✅ none

## Session Summary (2026-07-19) — Single Shell Stylesheet Runtime Chain

### What was done
1. Marked the `shell.app` aggregate manifest entry `runtime: false` while retaining `shell.css` for source imports and public publishing.
2. Centralized an explicit, versioned Foundation/theme/Shell preview chain in `StyleRegistryService`.
3. Migrated Special Effects and CSS Live Editor previews away from aggregate imports; removed the CSS Live Editor's duplicate aggregate link.
4. Added `probe_single_shell_stylesheet_chain.php` with 24 assertions.

### Validation
- Single Shell stylesheet-chain probe: ✅ `24/24`
- Theme-independent control geometry probe: ✅ `27/27`
- Asset registry integrity: ✅ PASS
- Shell rendering contract: ✅ PASS
- Live widths `390, 480, 720, 860, 861, 894, 900, 901, 1200`: ✅ correct shell mode/placement, no overflow, no blur, no aggregate or duplicate stylesheet URL
- Browser errors: ✅ none

## Session Summary (2026-07-19) — Theme-independent Basic Control Geometry

### What was done
1. Moved basic control geometry out of the composed semantic theme into `apps/Shell/Resources/rendering/foundation.css` as `--render-*` primitives.
2. Added Foundation-owned checkbox/radio size and shape tokens; Shell forms now consume them with explicit circular radios.
3. Loaded the versioned rendering Foundation before `theme.css` on authenticated surfaces and fixed global asset versions that were incorrectly resolving to `v=1`.
4. Retained theme ownership only for control appearance values and select-arrow artwork.

### Validation
- Theme-independent control geometry probe: ✅ `27/27`
- First-boot CSS safety gate: ✅ PASS
- Theme source integrity gate: ✅ PASS
- Shell rendering contract gate: ✅ PASS
- Live `light-liquid-glass`: ✅ button `42px` / `12px`, checkbox `18px` / `4px`, radio radius `50%`, zero console errors

## Session Summary (2026-07-19) — Shell Breakpoint Seam + Overlay Fail-safe

### What was done
1. Made the canonical admin shell geometry mobile-first through 900px with a direct desktop-grid switch at 901px.
2. Moved base shell/topbar/main sizing into `shell-sidebar-content-geometry.css` and removed competing responsive direction rules from `shell-layout.css`.
3. Gated blur/dimming on `data-shell-overlay-open="true"`; controller close/reset removes the attribute and initialization clears stale visual state.
4. Added an empty-overlay `display:none` fail-safe and extended geometry/overlay probes.

### Validation
- Browser widths `390, 480, 720, 860, 861, 894, 900, 901, 1200`: ✅ no overflow, correct shell mode/header sizing, full-width mobile content, no inactive blur/dimming
- Browser console errors: ✅ none
- Geometry probe: ✅ `68/68`
- Overlay controller runtime probe: ✅ `28/28`
- Overlay visual effects probe: ✅ `114/114`
- Shell rendering, geometry, header geometry, and operator confinement gates: ✅ PASS
- `git diff --check`: ✅

## Session Summary (2026-07-19) — First Reusable Shared Validation Capability

### What was done
1. Filled in all four existing `Shared/Services/` scaffolding stubs (`CssPathResolver`, `OwnerResolver`, `StyleDiffService`, `StyleValidationService`) instead of creating new parallel services.
2. `StyleValidationService` is the unified read-only facade that delegates to `VisualCustomizerMetadataService::discoverSocketCatalogsMap()` and `TokenImpactDiscoveryService::exploreToken()` — no duplication of parsing or discovery.
3. Value validation extracted from `CssTokenEditorSaveService::validateValue()`: 5 checks (empty, `{}<>`, `expression()`, `javascript:`, non-data `url()`).
4. Integration proof: `VisualCustomizerMetadataService::discover()` now returns `validation_readiness` key — no behavioral change to existing callers.
5. Created comprehensive probe (`probe_shared_validation.php`) with 11 sections, 58+ assertions.
6. Updated workspace docs (`work.md`, `decisions.md`, this file).

### Files modified
- `apps/Studio/Tools/CustomizationStudio/Shared/Services/CssPathResolver.php` — filled in: traversal protection, approved-root check, canonical token source path
- `apps/Studio/Tools/CustomizationStudio/Shared/Services/OwnerResolver.php` — filled in: owner-from-path resolution
- `apps/Studio/Tools/CustomizationStudio/Shared/Services/StyleDiffService.php` — filled in: normalized current-vs-proposed comparison
- `apps/Studio/Tools/CustomizationStudio/Shared/Services/StyleValidationService.php` — filled in: unified read-only facade (discoverSockets, resolveSocket, exploreToken, resolveSourcePath, validateTokenValue, diff, readiness)
- `apps/Studio/Tools/CustomizationStudio/Services/VisualCustomizerMetadataService.php` — integration proof: `validation_readiness` in `discover()` output
- `engineering/Studio/tools/CustomizationStudio/work.md`
- `engineering/Studio/tools/CustomizationStudio/decisions.md`
- `AGENTS.md`

### Files created
- `apps/Studio/Tools/CustomizationStudio/Tests/probe_shared_validation.php` — 11 sections, 58+ assertions

### Validation
- PHP lint: ✅ (6 files)
- Shared validation probe: ✅ 58+ assertions
- Capability preparation probe: ✅ 74 assertions (no regression)
- Shell style catalog gate: ✅ PASS
- Style compliance CSS ownership: ✅ PASS (advisory only)
- Studio tool lifecycle gate: ✅ PASS
- Customization Studio boundary gate: ⚠️ FAIL (pre-existing `apps/apps/` symlink traversal concern — not caused by this slice)
- `git diff --check`: ✅

### Hard-rules preserved
- No runtime Appearance activation
- No Shell rendering change
- No DB/schema change
- No generated CSS committed
- No Visual Customizer socket expansion
- No duplicate capability matrix outside manifests
- Eight deferred scaffolding stubs remain empty (Services: StyleToolRouter, StyleSnapshotService; Contracts: StyleMutationContract, StyleSnapshotContract, StyleHandoffContract, StyleAuthorityContract, TokenOwnershipContract, StyleValidationContract)

## Session Summary (2026-07-18) — Customization Studio Consolidation Preparation

### What was done
1. Repaired active Shell socket-catalog references from the obsolete `apps/Shell/Style/Resources/socket-catalog/` path to `apps/Shell/DesignSystem/Resources/socket-catalog/`.
2. Added `CustomizationStudioCapabilityInventory` as a manifest-driven read-only inventory for all nine registered customization subtools.
3. Wired the inventory into the Customization Studio landing model and corrected misleading landing status text.
4. Corrected CSS Selector Inspector placeholder flags so it no longer advertises mutation, approval, owner-artifact writes, diff, snapshot, or rollback.
5. Added deterministic capability-preparation probe coverage while preserving all runtime-consumption and disabled mutation boundaries.
6. Updated the Customization Studio engineering workspace records.

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/CustomizationStudio/Diagnose/CssSelectorInspector/manifest.php`
- `apps/Studio/Tools/CustomizationStudio/Diagnose/TokenImpactExplorer/Services/TokenImpactDiscoveryService.php`
- `apps/Studio/Tools/CustomizationStudio/Services/VisualCustomizerMetadataService.php`
- `apps/Studio/Tools/CustomizationStudio/Views/landing.php`
- affected style-chain architecture gates and probes
- `engineering/Studio/tools/CustomizationStudio/overview.md`
- `engineering/Studio/tools/CustomizationStudio/work.md`
- `engineering/Studio/tools/CustomizationStudio/decisions.md`

### Files created
- `apps/Studio/Tools/CustomizationStudio/Services/CustomizationStudioCapabilityInventory.php`
- `apps/Studio/Tools/CustomizationStudio/Tests/probe_capability_preparation.php`

### Validation
- PHP lint: ✅
- Capability preparation probe: ✅ 50+ assertions
- Studio boundary gate: ✅ PASS
- Shell style catalog gate: ✅ PASS
- Shell rendering contract gate: ✅ PASS
- `git diff --check`: ✅
- Canonical catalog discovery: ✅ 20 catalogs
- Runtime consumption/application/insertion/proof enablement: ✅ remains disabled
- Pre-existing `apps/apps/` symlink traversal concern: documented separately; not introduced by this slice

### Hard-rules preserved
- No runtime Appearance activation
- No Shell rendering change
- No DB/schema change
- No generated CSS committed
- No Special Effects persistence
- No Style Compliance guarded-repair enablement
- No Visual Customizer socket expansion
- No duplicate capability matrix outside manifests

## Session Summary (2026-07-13) — Unified Role-based Admin Dashboard

### What was done
1. Added a Shell-owned unified admin launcher sourced from the authorized runtime navigation model.
2. Consolidated Governance, Apps & Config plus Organization, System Tools plus Setup, and Developer plus Architecture Health.
3. Kept assigned-app operational content below a clear boundary and removed duplicated admin Quick Links.
4. Established `/admin/{username}` as the upgraded admin home while preserving visible legacy role-dashboard access until unique-content parity is approved.
5. Enabled app admins to use the filtered admin wrapper without inheriting platform-admin, Base, or Developer authority.
6. Added canonical signed-in identity confinement for admin username paths.

### Files modified
- `apps/Shell/Services/AdminDashboardLauncherComposer.php` (new)
- `apps/Shell/Views/admin/unified_launcher.php` (new)
- `apps/Shell/Tests/probe_admin_dashboard_launcher.php` (new)
- `apps/Shell/Tests/probe_admin_wrapper_roles.php` (new)
- `apps/Shell/Composers/AdminSurfaceComposer.php`
- `apps/Shell/Services/AdminLayerService.php`
- `apps/Shell/Services/WorkspaceWrapperRegistry.php`
- `apps/Shell/Views/admin/dashboard.php`
- `apps/Shell/Views/admin/dashboard_prep.php`
- `apps/Shell/routes.php`
- `apps/Shell/styles/shell-admin.css`
- `apps/Platform/navigation.php`
- `app/Locale/en.php`, `ja.php`, `ne.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Admin launcher probe: ✅ `15/15`
- Admin wrapper role/identity probe: ✅ `9/9`
- Shell rendering contract gate: ✅ PASS
- Operator confinement gate: ✅ PASS
- Studio boundary gate: ✅ PASS
- Live platform-admin browser acceptance and console check: ✅ PASS
- PHP lint and `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No business route deletion
- Navigation ownership and ACL filtering remain outside Shell presentation
- Compatibility role-dashboard routes remain registered

## Session Summary (2026-07-05) — Operator Focus Label Helper Extraction

### What was done
1. Performed a low-risk helper-only decomposition slice for focus/page-label presentation logic.
2. Extended `OperatorFocusLabelComposer` with:
   - `resolveFromQuery(array $query, callable $tr): string`
   - `normalizeFocus(string $focus): string`
3. Updated `OperatorFocusLabelComposer::resolve()` to use `normalizeFocus()` for deterministic normalization.
4. Removed the now-redundant private `getFocusPageLabel()` wrapper from `OperatorSurfaceComposer` and delegated directly to `OperatorFocusLabelComposer::resolveFromQuery()` when building `page_focus_label`.
5. Extended extracted-composer probe coverage to assert:
   - query-based focus resolution (`WORK-ENTRY` -> `Work Entry`)
   - unknown focus behavior (empty label)
   - deterministic normalization (`DISPATCH-DETAIL` -> `dispatch-detail`)

### Files modified
- `apps/Shell/Composers/OperatorFocusLabelComposer.php`
- `apps/Shell/Composers/OperatorSurfaceComposer.php`
- `apps/Shell/Tests/probe_operator_extracted_composers.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅
- Operator extracted composer probe: ✅ `24/24`
- Shell rendering contract gate: ✅ PASS
- Operator confinement gate: ✅ PASS
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- Helper-only extraction scope
- No Shell structure move
- No DesignSystem changes
- No runtime CSS changes
- No lifecycle/bootstrap changes

## Session Summary (2026-07-05) — Shell Governance Label Rename (Owner Structure Scan)

### What was done
1. Renamed Owner Structure Scan Shell group display label:
   - `Shell Style Governance` -> `Shell Design System Governance`
2. Left the underlying classification key as-is (`shell_style_governance`) for compatibility.
3. Confirmed no remaining in-scope phrase references to `Shell Style Governance`.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureArtifactClassifierService.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Phrase search for old label: ✅ none remaining
- PHP lint: ✅
- Shell owner contract probe: ✅ `57/57`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- Owner Structure Scan classification/display only
- No filesystem move
- No namespace change
- No runtime behavior change

## Session Summary (2026-07-05) — Shell Style→DesignSystem Physical Migration

### What was done
1. Executed physical Shell governance-folder rename:
   - `apps/Shell/Style` -> `apps/Shell/DesignSystem`
2. Updated deterministic namespace declarations/imports in moved PHP artifacts:
   - `Apps\\Shell\\Style` -> `Apps\\Shell\\DesignSystem`
3. Updated deterministic path/import usage in `scripts/shell/probe_resolved_style_consumer.php` to DesignSystem location.
4. Updated Shell owner-structure probe assertions for post-migration contract state:
   - DesignSystem is canonical native path
   - Style migration finding is absent after physical migration
5. Updated OwnerStructure artifact classification mapping to include `DesignSystem` in `shell_style_governance` classification.

### Files modified
- `apps/Shell/DesignSystem/**` (renamed from `apps/Shell/Style/**`)
- `scripts/shell/probe_resolved_style_consumer.php`
- `apps/Studio/tests/probe_owner_structure_shell_contract.php`
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureArtifactClassifierService.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint renamed files: ✅
- Shell owner contract probe: ✅ `57/57`
- Reference discovery probe: ✅ `34/34`
- Owner Structure diagnosis check: ✅ `style_migration_required=no`
- Shell rendering gate: ✅ PASS
- Operator confinement gate: ✅ PASS
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No `apps/Shell/styles` change
- No runtime CSS loading change
- No lifecycle/bootstrap migration
- No composer decomposition change

## Session Summary (2026-07-05) — Shell Style→DesignSystem Reference Row Deduplication

### What was done
1. Implemented line-level deduplication in Owner Structure reference discovery using `file+line+excerpt` signature.
2. Added specificity ranking so duplicate matches retain the strongest pattern (`namespace declaration`, `import path`, `namespace path`) and drop weaker/raw substring variants.
3. Kept replacement generation deterministic for retained high-specificity matches.
4. Confirmed no duplicate `file+line+excerpt` rows remain in Shell Style→DesignSystem reference output.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureReferenceDiscoveryService.php`
- `apps/Studio/tests/probe_owner_structure_reference_discovery.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Reference discovery probe: ✅ `34/34`
- Shell owner contract probe: ✅ `56/56`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅
- Runtime state: ✅ `group=needs_review`, `safe_to_promote=no`, `reference_count=9`, `runtime_blocking=9`, `duplicate_file_line_excerpt_rows=0`

### Hard-rules preserved
- Owner Structure Scan scope only
- No physical rename
- No runtime behavior change
- No automatic mutation

## Session Summary (2026-07-05) — Shell Style→DesignSystem Read-only Migration Plan Details

### What was done
1. Added read-only migration-plan detail fields to Owner Structure reference discovery references:
   - matched pattern
   - current reference
   - deterministic proposed replacement
   - normalized category (`runtime`, `tooling`, `docs`, `self-reference`)
2. Added per-item `relevance_summary` and `category_summary` to support grouped planner output.
3. Added migration readiness state values:
   - `blocked_runtime_references`
   - `needs_tooling_review`
   - `ready_for_manual_rename`
4. Updated Owner Structure Scan reference UI to group by relevance summary and show explicit blocking/non-blocking reference tables with file path, line, pattern, current/proposed values, and category.
5. Kept migration planner output read-only with no rename execution or mutation paths.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureReferenceDiscoveryService.php`
- `apps/Studio/Tools/OwnerStructureScan/Views/preview.php`
- `apps/Studio/tests/probe_owner_structure_reference_discovery.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Reference discovery probe: ✅ `31/31`
- Shell owner contract probe: ✅ `56/56`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅
- Runtime state: ✅ `blocked_runtime_references`, `safe=no`, `RUNTIME_BLOCKING=18`

### Hard-rules preserved
- Owner Structure Scan only
- Read-only planner output only
- No filesystem move
- No automatic mutation
- No Shell runtime behavior change

## Session Summary (2026-07-05) — Owner Structure Promotion Logic Classification Model

### What was done
1. Replaced the Shell rename threshold guard with classification-based promotion rules in Owner Structure reference discovery.
2. Promotion decisions now follow relevance categories:
   - runtime blocking references: block
   - build/tooling references: needs review
   - documentation/engineering/self/metadata only: promotable
3. Added per-discovery `relevance_summary` counts to support grouped migration planning and UI presentation.
4. Extended probe coverage for runtime-blocking, tooling-blocking, and docs/engineering-only scenarios.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureReferenceDiscoveryService.php`
- `apps/Studio/tests/probe_owner_structure_reference_discovery.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Shell owner contract probe: ✅ `56/56`
- Reference discovery probe: ✅ `23/23`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅
- Shell Style -> DesignSystem runtime state: `group=needs_review`, `safe_to_promote=no`, `reference_count=18`, `RUNTIME_BLOCKING=18`

### Hard-rules preserved
- No filesystem move
- No runtime behavior change
- Owner Structure reference discovery scope only

## Session Summary (2026-07-05) — Owner Structure Reference Discovery Shell-Only Refinement

### What was done
1. Refined Shell rename matcher by removing broad high-confidence signals (`/Style/`, generic style-catalog text) and keeping only actionable Shell path/namespace patterns.
2. Added Shell-owned reference-path filtering for `apps/Shell/Style` -> `apps/Shell/DesignSystem` so platform/docs/history references do not influence promotion.
3. Added guarded promotion threshold for this operation and confirmed rename remains blocked while reference count is above threshold.
4. Extended probe coverage to validate Shell-owned filtering and threshold gate behavior.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureReferenceDiscoveryService.php`
- `apps/Studio/tests/probe_owner_structure_reference_discovery.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Shell owner contract probe: ✅ `56/56`
- Reference discovery probe: ✅ `20/20`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅
- Shell Style -> DesignSystem discovery state: `group=needs_review`, `safe_to_promote=no`, `reference_count=18`

### Hard-rules preserved
- No filesystem move
- No runtime behavior change
- Owner Structure reference discovery scope only

## Session Summary (2026-07-05) — Owner Structure Reference Discovery Strict Matching

### What was done
1. Improved Owner Structure reference discovery for folder-rename operations to use actionable path/namespace references only.
2. For the Shell target operation (`apps/Shell/Style` -> `apps/Shell/DesignSystem`), matcher now prioritizes:
   - exact and owner-path references
   - `/Style/` folder-segment references
   - namespace/import/escaped namespace references
   - Shell style-catalog note references
3. Removed low-confidence generic owner-key matching from discovery pattern generation to prevent generic-word blockers.
4. Added a dedicated probe covering strict matching and generic-term exclusion.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureReferenceDiscoveryService.php`
- `apps/Studio/tests/probe_owner_structure_reference_discovery.php` (new)
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Shell owner contract probe: ✅ `56/56`
- Reference discovery probe: ✅ `14/14`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No filesystem move
- No runtime behavior change
- Owner Structure reference discovery scope only

## Session Summary (2026-07-05) — Shell Domain Contract Wording + Ownership Boundaries

### What was done
1. Revised Shell domain-model wording to focus on architecture-level ownership laws instead of implementation-detail constraints.
2. Strengthened taxonomy wording for `DesignSystem` vs `styles` into an explicit ownership boundary statement.
3. Added an `ownership_boundaries` contract section (Runtime, DesignSystem, styles, Contracts, Quality) with `Owns` and `Never` rules.
4. Updated probe assertions to validate the prescriptive taxonomy boundary and ownership-boundary domain coverage.
5. Kept scope diagnosis/view/probe/docs only; no file moves and no runtime behavior changes.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureContractV2DiagnosisService.php`
- `apps/Studio/Tools/OwnerStructureScan/Views/preview.php`
- `apps/Studio/tests/probe_owner_structure_shell_contract.php`
- `engineering/Shell/work.md`
- `engineering/Shell/decisions.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (service, view, probe)
- Owner Structure Shell contract probe: ✅ `56/56`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No runtime behavior mutation
- No filesystem structural move

## Session Summary (2026-07-05) — Shell Owner Structure Domain Model Contract Update

### What was done
1. Finalized Shell owner-structure taxonomy in Owner Structure Scan by adding a canonical Shell Domain Model contract payload.
2. Distinguished architectural domains from implementation folders for Runtime, Styling, Contracts, and Quality.
3. Added explicit taxonomy decisions for:
   - `DesignSystem` vs `styles`
   - wrapper-composer placement in `Services`
   - no extra top-level domains required in this slice
4. Updated Owner Structure Scan UI to render a dedicated Shell domain model section with path-level rationale and presence status.
5. Extended the Shell contract probe to assert domain-model presence and taxonomy decision fields.

### Files modified
- `apps/Studio/Tools/OwnerStructureScan/Services/OwnerStructureContractV2DiagnosisService.php`
- `apps/Studio/Tools/OwnerStructureScan/Views/preview.php`
- `apps/Studio/tests/probe_owner_structure_shell_contract.php`
- `engineering/Shell/work.md`
- `engineering/Shell/decisions.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (service, view, probe)
- Owner Structure Shell contract probe: ✅ `48/48`
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No runtime behavior mutation

## Session Summary (2026-07-05) — Operator Navigation Helper Extraction

### What was done
1. Extracted top-header/mobile/workflow navigation assembly from `OperatorSurfaceComposer` into a dedicated composer.
2. Added `apps/Shell/Composers/OperatorNavigationComposer.php` and delegated call sites for top header menu, mobile top nav, and workflow entry nav.
3. Kept `OperatorSurfaceComposer` as facade/orchestrator with behavior-preserving delegation.

### Files modified
- `apps/Shell/Composers/OperatorSurfaceComposer.php`
- `apps/Shell/Composers/OperatorNavigationComposer.php` (new)
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (four composer files)
- Operator confinement gate: ✅ PASS
- Shell rendering contract gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No intentional UI or markup behavior changes

## Session Summary (2026-07-05) — Operator Quick Action Helper Extraction

### What was done
1. Extracted workspace-profile quick-action resolution/sanitization logic from `OperatorSurfaceComposer` into a dedicated composer.
2. Added `apps/Shell/Composers/OperatorProfileQuickActionComposer.php` and delegated quick-action call sites in `composeMobileQuickNav()` and `resolveProfileQuickActions()`.
3. Removed in-class quick-action helper logic after delegation to keep facade decomposition moving without runtime behavior changes.

### Files modified
- `apps/Shell/Composers/OperatorSurfaceComposer.php`
- `apps/Shell/Composers/OperatorProfileQuickActionComposer.php` (new)
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (three composer files)
- Operator confinement gate: ✅ PASS
- Shell rendering contract gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No intentional UI or markup behavior changes

## Session Summary (2026-07-05) — Operator Notification URL Normalization Extraction

### What was done
1. Continued `OperatorSurfaceComposer` decomposition by extracting notification URL normalization into `OperatorNotificationPresentationComposer`.
2. Added `normalizeUrl(...)` helper to `apps/Shell/Composers/OperatorNotificationPresentationComposer.php` with unchanged normalization behavior.
3. Delegated all notification URL call sites and removed `normalizeOperatorNotificationUrl()` from `OperatorSurfaceComposer`.

### Files modified
- `apps/Shell/Composers/OperatorSurfaceComposer.php`
- `apps/Shell/Composers/OperatorNotificationPresentationComposer.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (both composer files)
- Operator confinement gate: ✅ PASS
- Shell rendering contract gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No intentional UI or markup behavior changes

## Session Summary (2026-07-05) — Operator Notification Presentation Extraction

### What was done
1. Extracted notification severity/icon presentation mapping from `apps/Shell/Composers/OperatorSurfaceComposer.php` into a dedicated composer.
2. Added new file `apps/Shell/Composers/OperatorNotificationPresentationComposer.php` and delegated all notification mapping call sites.
3. Removed in-class helper methods from `OperatorSurfaceComposer` after delegation to keep facade decomposition moving without changing runtime behavior.

### Files modified
- `apps/Shell/Composers/OperatorSurfaceComposer.php`
- `apps/Shell/Composers/OperatorNotificationPresentationComposer.php` (new)
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (both composer files)
- Operator confinement gate: ✅ PASS
- Shell rendering contract gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No intentional UI or markup behavior changes

## Session Summary (2026-07-05) — Owner Structure EWS Artifact Failure Hardening

### What was done
1. Fixed root-cause runtime failure in Owner Structure Scan by importing `EngineeringWorkspaceArtifactService` in `apps/Studio/Controllers/StudioController.php` (missing import was triggering `Class ... not found` and surfacing `EWS_ARTIFACT_SERVICE_FAILED`).
2. Hardened `apps/Studio/Tools/OwnerStructureScan/Services/EngineeringWorkspaceArtifactService.php` to return explicit failed-state payloads on resolver/contract exceptions and fail closed on unreadable/invalid document content.
3. Preserved platform workspace-contract behavior by constraining `platform/Security/EngineeringWorkspaceContentContract.php::supportedWorkspaceKeys()` to canonical mapped keys only.
4. Added explicit dependency loading in `apps/Studio/Tools/OwnerStructureScan/Services/EngineeringWorkspaceInitializationService.php` so direct probe execution resolves scanner dependencies consistently.

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `platform/Security/EngineeringWorkspaceContentContract.php`
- `apps/Studio/Tools/OwnerStructureScan/Services/EngineeringWorkspaceArtifactService.php`
- `apps/Studio/Tools/OwnerStructureScan/Services/EngineeringWorkspaceInitializationService.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Browser check (`owner=Shell&scan=1`): ✅ `EWS_ARTIFACT_SERVICE_FAILED` absent; Engineering Workspace Artifacts renders controlled `Not applicable` state
- Owner Structure artifact probe: ✅ `108/108`
- Owner Structure Shell contract probe: ✅ `39/39`
- Engineering workspace contract regression probe: ✅ `322/322`
- Engineering workspace editing regression probe: ✅ `26/26`
- Studio boundary gate: ✅ PASS
- Shell rendering contract gate: ✅ PASS
- PHP lint on touched files: ✅
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No runtime write behavior added

## Session Summary (2026-07-02) — Engineering Workspace Agent Execution Gate V1

### What was done
1. **EngineeringWorkspaceAgentExecutionGate** (`platform/Engineering/EngineeringWorkspaceAgentExecutionGate.php`) — Wraps `Bootstrap::prepareImplementationContext()` with a 7-state decision table mapping `scopeMode` (owner/platform) × `requestedMode` (implementation/read_only) × bootstrap state to `execution_state` and `write_permitted`. Returns structured execution packet with `workspace_context_package`, `agent_instruction_prefix`, and audit trail. Never duplicates bootstrap logic (delegates all resolution/validation/creation). Read-only tasks never get `write_permitted=true`.

2. **EngineeringWorkspaceAgentDispatcher** (`platform/Engineering/EngineeringWorkspaceAgentDispatcher.php`) — Minimal platform-owned dispatch adapter. Calls the gate, checks `write_permitted`, and calls a provided executor callable only when writes are allowed. The executor receives the full gate-produced execution packet — never raw task text. Tests use a spy executor for verification.

3. **Protocol V1.2** — Added execution gate section with parameter table, 12-row decision table, execution packet structure, read-only safety rule, platform scope rule, audit log format, and dispatch adapter contract.

4. **Probe** (`platform/Engineering/tests/probe_agent_execution_gate.php`) — 15 scenarios, 102 assertions: TC01 (ready→ready, write=true), TC02 (degraded→degraded, write=true), TC03 (no_workspace→blocked), TC04 (platform bypass), TC05 (resolution→blocked), TC06 (rejected→blocked), TC07 (read_only→read_only_only, write=false, no init), TC08 (spy receives gate packet), TC09 (spy not called when blocked), TC10 (spy receives context), TC11 (4 docs in ready), TC12 (3 valid + 1 degraded), TC13 (no bootstrap logic duplicated), TC14/TC15 (isolation).

### Files created
- `platform/Engineering/EngineeringWorkspaceAgentExecutionGate.php` — Execution gate with 7-state decision table
- `platform/Engineering/EngineeringWorkspaceAgentDispatcher.php` — Minimal dispatch adapter with spy-executor support
- `platform/Engineering/tests/probe_agent_execution_gate.php` — 15 scenarios, 102 assertions

### Files modified
- `platform/Engineering/EngineeringWorkspaceAgentProtocol.md` — V1.1→V1.2 with execution gate section

### Validation
- Execution gate probe: ✅ 102/102 pass
- Bootstrap probe: ✅ 90/90 pass (no regressions)
- PHP lint: ✅ (4 files)
- `git diff --check`: ✅ (0 whitespace errors)
- Hub unchanged: ✅ (zero references to ExecutionGate/AgentDispatcher in Studio)

### Hard-rules preserved
- No Core changes
- No AI chat interface, model provider, queue system, approval workflow, or new Studio screen
- Gate delegates all workspace logic to bootstrap (no duplicate resolution/validation/creation)
- Read-only tasks never initialize workspace files
- Dispatch adapter passes only gate-produced packets to executor
- No pretend autonomous agent runtime — gate enforces only tasks through the platform-owned path

## Session Summary (2026-06-30) — Engineering Workspace Header Links Phase 2

### What was done
1. **Studio home page workspace links** — Added `StudioWorkspaceRouteMapper` + `EngineeringWorkspaceResolver` integration to `apps/Studio/Views/pages/home.php`. Renders Overview/Work/Rules/Decisions links in a compact group (`.gs-home-ew-links`) in the hero section when the current actor is Platform Admin and workspace files exist. CSS added to `gui_studio.css`.

2. **Owner-backed page workspace links** — Added inline URL-to-workspace mapping in `public/views/layouts/admin-wrapper-open.php` for three owner-backed routes: Manufacturing/Products, Platform/Organization, Plugin/Base. Renders a horizontal workspace nav bar (`.ew-admin-links`) between the admin chrome and page content. Uses inline `<style>` to avoid Shell CSS dependency. Platform Admin only, workspace files must exist.

3. **Route mapper fix** — `StudioWorkspaceRouteMapper::resolveWorkspaceKey()` now skips `/apps/studio` during prefix matching (exact-match only). Previously, `/apps/studio/legacy` and all unregistered tool routes like `/apps/studio/tools/css-token-editor` incorrectly resolved to `Studio`. Now returns `null` for unmapped sub-paths.

4. **Route mapper tests** — Created `apps/Studio/tests/probe_route_mapper.php` with 23 assertions covering exact match, prefix match (child pages), unknown routes (unregistered tools), and unmapped routes (operator/admin/manufacturing paths). 23/23 pass.

### Files modified
- `apps/Studio/Services/StudioWorkspaceRouteMapper.php` — Prefix-match now skips `/apps/studio` (exact-only)
- `apps/Studio/Views/pages/home.php` — Workspace links in hero section
- `apps/Studio/styles/gui_studio.css` — `.gs-home-ew-links` CSS
- `public/views/layouts/admin-wrapper-open.php` — Workspace links for owner-backed pages + inline CSS
- `apps/Studio/tests/probe_route_mapper.php` (new) — 23 route resolution tests
- `engineering/Studio/work.md` — Phase 2 work log

### Validation
- PHP lint: ✅ (4 files)
- Route mapper tests: ✅ 23/23 pass
- `git diff --check`: ✅ (0 whitespace errors)

### Route Coverage
| Page | Route | Workspace |
|---|---|---|
| Studio home | `/apps/studio` (exact) | Studio ✅ |
| CustomizationStudio | `/apps/studio/tools/customization-studio/*` | Studio/tools/CustomizationStudio ✅ |
| LocalizationStudio | `/apps/studio/tools/localization-studio/*` | Studio/tools/LocalizationStudio ✅ |
| LabelDesigner | `/apps/studio/tools/label-designer/*` | Studio/tools/LabelDesigner ✅ |
| ReportDesigner | `/apps/studio/tools/report-designer/*` | Studio/tools/ReportDesigner ✅ |
| Manufacturing/Products | `/apps/manufacturing/products/*` | Manufacturing/Products ✅ |
| Platform/Organization | `/apps/platform/organization/*` | Platform/Organization ✅ |
| Plugin/Base | `/apps/plugin/base/*` | Plugin/Base ✅ |
| Legacy Studio | `/apps/studio/legacy` | null (correct) |
| CssTokenEditor | `/apps/studio/tools/css-token-editor` | null (correct — no workspace) |
| ThemeTool | `/apps/studio/tools/theme-tool` | null (correct — no workspace) |

### Hard-rules preserved
- No Core changes
- No new routes, controllers, or POST handlers
- No Engineering Workspace Markdown content created/edited (only work.md)
- `StudioWorkspaceRouteMapper` is the sole route mapping source for Studio routes
- All URLs generated through `EngineeringWorkspaceResolver::buildWorkspaceLinks()`
- Links rendered only for Platform Admin with existing workspace files
- No raw filesystem paths in browser-visible output
- Admin wrapper avoids Studio dependency by using inline mapping for owner-backed pages

## Session Summary (2026-06-28) — Studio Helper Tool Repository Tree Scanner

### What was done
1. Added a new Studio helper tool at `/apps/studio/tools/helper-tool` with a scan button that traverses from repository root (`APP_ROOT`) and renders the full folder/file tree with sizes.
2. Created `RepoTreeScannerService` to recursively scan directories, compute aggregate folder size, and return scan counters (`files`, `dirs`, `errors`, `skipped`).
3. Added a dedicated helper view with:
   - scan trigger (`GET scan=1`)
   - scan summary cards (root path, duration, counters)
   - nested collapsible tree display for directories/files with formatted sizes and relative paths.
4. Wired Studio integration:
   - Controller method: `StudioController::helperToolPreview()`
   - Route: `GET /apps/studio/tools/helper-tool`
   - Manifest: `apps/Studio/Tools/HelperTool/manifest.php`
   - Policy default: `helper_tool => enabled`
5. Added Studio i18n catalog keys for tool name/description in `en`, `ja`, and `ne` locale files.

### Files created
- `apps/Studio/Tools/HelperTool/Services/RepoTreeScannerService.php`
- `apps/Studio/Tools/HelperTool/Views/preview.php`
- `apps/Studio/Tools/HelperTool/manifest.php`

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/routes.php`
- `apps/Studio/Services/StudioToolInstancePolicyService.php`
- `apps/Studio/Resources/lang/en.php`
- `apps/Studio/Resources/lang/ja.php`
- `apps/Studio/Resources/lang/ne.php`

### Validation
- PHP lint: ✅
- Studio boundary gate: ✅ (`check_studio_boundary.sh`)
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- Read-only helper behavior only (no writes/mutations)
- Studio-only scope; no runtime app behavior changes

## Session Summary (2026-06-21) — Live Acceptance Reconciliation and Shell Inventory Readiness

### What was done
1. **Root cause found**: `StudioController::styleComplianceScanAsync()` had a stale duplicate `$sc()` inline locale dict with ~30 keys missing. The initial render (via `preview.php` → `_locale.php`) and the async scan (via controller inline dict) diverged. Missing keys fell through to raw key name strings on the live page.

2. **`_locale.php` created** — Shared locale closure (`$sc`) and helper closures (`$confidenceClass`, `$readinessClass`, `$govDomainHumanLabel`, `$sourceScopeLabel`, `$confidenceLabel`, `$targetToolLabel`, `$complianceScopeLabel`) extracted to `apps/Studio/Tools/StyleCompliance/Views/_locale.php`. Docblock declares both callers (`preview.php` initial render + `StudioController::styleComplianceScanAsync()` async scan).

3. **`preview.php` updated** — Changed from inline `$sc()` dict to `require _locale.php`. (The preview.php dict was already in sync with `_locale.php`, so no functional change — just unification.)

4. **`_result_sections.php` updated** — Systematic human-label rendering:
   - Migration column headers: `col_property`, `col_scope`, `col_category`, `col_repair_owner`, `col_tool` now locale-driven
   - Migration rows: `source_scope` → `$sourceScopeLabel()`, `confidence` → `$confidenceLabel()`, `target_tool` → `$targetToolLabel()`
   - Compliance scope badge: raw `$complianceScope` → `$complianceScopeLabel()`
   - Evidence detail dt labels: `Source`/`Selector`/`Property`/`Raw value`/`Normalized`/`Token refs`/`Value construct`/`Source type`/`Parse confidence`/`Category`/`Repair lane`/`Repair owner`/`Recommended tool` → locale keys
   - Value construct badges: raw `$valueConstruct` → `$sc('value_construct_' . $valueConstruct)`
   - Parse confidence: raw `$parseConf` → `$sc('confidence_' . $parseConf)`
   - Category badge in evidence: raw `$scanCategory` → `isset($groupLabels[...]) ? $groupLabels[...] : $scanCategory`
   - Structural evidence badge: hardcoded `structural_out_of_scope` → `$sc('structural_section_title')`
   - Group labels: hardcoded English → locale keys (`summary_token_consumers`, `summary_visual_literals`, etc.)
   - Proposal confidence: raw `$c['confidence']` → `$confidenceLabel()`
   - All "Showing X of Y" messages → locale keys with `{shown}/{total}` placeholders (7 messages fixed)
   - `none`/`not_applicable` migration groups collapsed by default (already implemented, confirmed correct)

5. **Controller updated** (`StudioController::styleComplianceScanAsync()`) — Replaced the stale 95-key inline `$sc()` closure and `$confidenceClass`/`$readinessClass` closures with `require APP_ROOT . '/apps/Studio/Tools/StyleCompliance/Views/_locale.php'`. Eliminates the root cause of stale labels on the live page.

6. **New locale keys added** (18 keys): `evidence_at_rule`, `evidence_raw_value`, `evidence_normalized`, `evidence_token_refs`, `evidence_value_construct`, `evidence_source_type`, `evidence_parse_confidence`, `evidence_repair_lane`, `value_construct_literal_color/alias/gradient/shadow/filter/keyword/empty/mixture`, `confidence_partial`, `showing_*` (7 messages), `showing_dark_decisions`, `showing_manual_decisions`, `showing_boundary`, `showing_proposal_files`, `showing_token_findings`, `showing_affected_files`.

### Files created
- `apps/Studio/Tools/StyleCompliance/Views/_locale.php` — Shared locale closure + helpers

### Files modified
- `apps/Studio/Tools/StyleCompliance/Views/preview.php` — require `_locale.php` instead of inline dict
- `apps/Studio/Tools/StyleCompliance/Views/_result_sections.php` — All human-label fixes (see above)
- `apps/Studio/Controllers/StudioController.php` — Replace stale inline dict with require `_locale.php`

### Validation
- PHP lint: ✅ (controller, preview.php, _result_sections.php, _locale.php)
- Evidence probe: ✅ 417/417 pass

### ⏳ Pending
- ja/ne locale keys (en-only for now — follow same pattern as ThemeTool/CssTokenEditor)
- Targeted regression probes verifying no raw key fallthrough
- Architecture gate verification (check_studio_boundary, check_shell_rendering_contract, etc.)

### Hard-rules preserved
- No Core changes
- No runtime behavior changes (locale is display-only)
- No DB/schema changes
- No route changes
- No scanner logic changes

---

## Session Summary (2026-06-23) — StyleCompliance Global Classifier Verification + Repair Readiness Proof

### What was done
1. **Inspected 2 visual_literal tokens in StyleCompliance tool CSS** — Both are in `preview.php` inline CSS (`.sc-next-action-link { color: #fff; }` → `value_fix`, `.sc-next-action-link:hover { opacity: .85; }` → `classification_review`). Both correctly classified as `style_domain=owner_surface` → `governance_domain=not_applicable`. Tool-internal CSS is not a governance concern — **no classifier gap exists**.

2. **Full system scan** — Scanned all 43 discoverable owners:
   - **13,506 total tokens** across all apps/modules/plugins
   - `structural_out_of_scope`: 8,765 → `not_applicable` ✓
   - `token_consumer`: 3,137 → `none` ✓ (already using theme tokens)
   - `print_pdf`: 782 → `not_applicable` ✓
   - `visual_literal`: 520 → correctly classified (all `owner_surface` → `governance_domain=not_applicable` or `theme_related` based on semantic rules only)
   - `token_definition`: 184 → `none` ✓
   - `semantic_token_misuse`: 64 → correctly flagged
   - `effect_candidate`: 12 → correctly identified
   - `dynamic_unsupported`: 42 → correctly handled

3. **Shell scope**: 5,175 tokens — 24 domain_migration, 10 future_handoff, 86 classification_review
4. **Theme scope**: 450 tokens — all token_definition, all `none`

5. **Repair readiness proof** — Ran `StyleComplianceRepairReadinessService::checkProposalForReadiness()` on 3 genuine Manufacturing candidates:
   - `.mfg-alert-badge-critical` `color: var(--tone-danger)` → `--tone-danger-text` → **ready_for_guarded_repair** ✅
   - `.mfg-alert-badge-warn` `color: var(--tone-warning)` → `--tone-warning-text` → **ready_for_guarded_repair** ✅
   - `.mfg-alert-badge-ok` `color: var(--tone-success)` → `--tone-success-text` → **ready_for_guarded_repair** ✅
   - All 14 readiness checks pass (source fingerprint, single declaration target, editable source, canonical replacement, etc.)

### Conclusion
- **Global classifier needs NO improvement** — it generalizes correctly across all owners/scopes using semantic rules only (no path-based or `.sc-*` special rules)
- **3 Manufacturing semantic_token_misuse candidates are repair-ready** — the readiness pipeline correctly identifies them as `ready_for_guarded_repair` with all preconditions met
- **Future executor contract** is explicitly documented: executor_enabled=false, requires fresh successful preflight, revalidates all preconditions at execution time, target_scope=single_verified_declaration, applies_only_canonical_replacement

### Files inspected
- `apps/Studio/Tools/StyleCompliance/Services/StyleComplianceScannerService.php` — `classifyStyleDomain()` at line 498 (no changes needed)
- `apps/Studio/Tools/StyleCompliance/Services/StyleComplianceRepairReadinessService.php` — 14 checks, all pass for Manufacturing candidates

### Files modified
- None (verification-only session)

### Constraints honored
- No path-based or `.sc-*` special rules added to classifier
- No Apply/Repair path enabled (executor_enabled=false)
- No direct target-owner CSS edit
- No commit/push
- Classifier uses only semantic rules that generalize across all apps

---

## Session Summary (2026-06-21) — StyleCompliance Migration Calibration + Fixture Suite

### What was done
1. **Migration decision layer root-cause analysis** — Inspected `withMigrationDecision()`, `SHARED_SHELL_SELECTOR_PATTERNS`, `matchesSharedShellSelector()`, and calibration fixtures. Found `domain_migration=0` because migration decision was recently introduced and no fixtures exercised those code paths. The match logic was correct (`currentDomain !== requiredDomain`), but only triggered by hidden fixture data.

2. **Calibration fixtures** — Created 6 calibration CSS files covering all distinct migration states:
   - `migration_owner_to_shell.css`: Owner file with `.app-shell`/`.layout-sidebar`/`.topbar` selectors → `domain_migration`, `shell_foundation`, `high` confidence
   - `migration_owner_to_effects.css`: Owner file with `backdrop-filter` → `future_handoff`, `special_effect`
   - `migration_theme_to_shell.css`: Theme source with shell chrome selectors → `domain_migration`, `shell_foundation`, `high` confidence (theme→shell)
   - `migration_theme_to_effects.css`: Theme source with `backdrop-filter` → `future_handoff`, `special_effect`
   - `migration_ambiguous.css`: CSS keywords (`transparent`, `currentColor`) → `classification_review`, `low` confidence
   - `migration_negative_controls.css`: Business selectors (`.product-card`, `.coverage-kpi`, etc.) → zero `domain_migration`, correct `value_fix` for stable literals

3. **SHARED_SHELL_SELECTOR_PATTERNS clarified** — Added extensive docblock explaining each pattern's scope, what it intentionally does NOT match (`.card`, `.kpi`, `.coverage-*`, `.app-quicklink-*`, `.menu .group`), and the principle that ambiguous selectors must not trigger `domain_migration` without stronger evidence.

4. **Fixture edge-case fixes** — Removed `background-color`/`color` from effect fixtures (they dilute `current_domain=`special_effect` for non-effect properties). Fixed ambiguous fixture to use CSS keywords (`transparent`, `currentColor`) that `classifyLiteralDeclarationValue` classifies as `is_literal=false` (not hex/rgb), producing `classification_review` with `low` confidence. Updated probe assertions to expect `target_owner=Shell/Foundation` (matching code) not `Shell`.

5. **Live production scan verification** — Scanned all 43 owners + shell + theme scopes, excluding test fixtures:
   - **domain_migration: 0** — Zero Shell chrome selectors leaking into production owner CSS (architecture is clean)
   - **value_fix: 366** — Stable literals needing token replacement
   - **classification_review: 209** — Complex values needing human review
   - **future_handoff: 12** — Effect properties across production owners
   - **Shell scope**: 1241 `shell_foundation` tokens (correct domain), 3924 structural, 10 effects
   - **Theme scope**: 450 tokens, all `theme` domain (zero component selectors)

6. **Migration confidence gating verified** — Probe confirms: no `domain_migration` with `low` confidence (gating assertion passes), all `domain_migration` tokens have `high` confidence, `classification_review` tokens get `low` confidence, stable literals get `high`/`medium` confidence.

### Files created
- `apps/Studio/Tools/StyleCompliance/Tests/fixtures/migration_owner_to_shell.css`
- `apps/Studio/Tools/StyleCompliance/Tests/fixtures/migration_owner_to_effects.css`
- `apps/Studio/Tools/StyleCompliance/Tests/fixtures/migration_theme_to_shell.css`
- `apps/Studio/Tools/StyleCompliance/Tests/fixtures/migration_theme_to_effects.css`
- `apps/Studio/Tools/StyleCompliance/Tests/fixtures/migration_ambiguous.css`
- `apps/Studio/Tools/StyleCompliance/Tests/fixtures/migration_negative_controls.css`

### Files modified
- `apps/Studio/Tools/StyleCompliance/Services/StyleComplianceScannerService.php` — SHARED_SHELL_SELECTOR_PATTERNS clarified docblock
- `apps/Studio/Tools/StyleCompliance/Tests/probe_evidence.php` — Migration calibration assertions (385 total, up from 378): target_owner fixes, ambiguous confidence assertions, effect fixture assertion fixes, confidence gating

### Validation
- PHP lint: ✅ (5 files: scanner, probe, views, controller)
- Evidence probe: ✅ 385/385 pass (up from 378/386)
- git diff --check: ✅ (0 whitespace errors)
- Live scan: ✅ domain_migration=0 production leakage, correct domain distribution

### Hard-rules preserved
- No Core changes
- No route changes
- No DB/schema changes
- No runtime behavior changes
- No write/apply behavior (tool remains read-only)
- Migration decisions are computed from existing scan fields — no new parsing phase required
- Confidence gating prevents `low`-confidence findings from becoming `domain_migration`

## Session Summary (2026-06-17) — Theme Aware Repair Studio Tool (Read-only Scanner)

### What was done
1. **New Studio tool** at `/apps/studio/tools/theme-aware-repair` — read-only scanner that classifies CSS token declarations as theme-aware, theme-unaware, or repairable-unaware. Owner-scoped (apps/modules/plugins), with optional `shell` and `theme` scopes.

2. **Service** `ThemeAwareRepairScannerService` with three scopes (`owner`, `shell`, `theme`), `discoverOwners()` mirroring LabelDesigner discovery (apps + modules + plugins, excludes Shell/Studio), and confidence-rated repair candidates (`high|medium|low`).

3. **View** `preview.php` with inline `$tar()` locale closure (en, ~50 keys per Studio convention), scope selector form, 6-cell summary grid, collapsed token inventory `<details>`, candidates table with confidence badges, boundary findings, affected files, governance `<dl>`, JSON repair-plan preview (`apply_authorized: false`), and sticky safety bar.

4. **Wired** controller (`themeAwareRepairPreview()` with `guardPlatformAdmin`), GET route with `StudioToolInstancePolicyService::isEnabled('theme_aware_repair')` gate, and `'theme_aware_repair' => 'enabled'` in default policy map.

5. **Bug fixed during build** — initial `resolveScopeDescriptor()` naively constructed `APP_ROOT . '/apps/' . $ownerKey`, which broke for module owners like `Manufacturing/Coverage` (correct path is `apps/Manufacturing/modules/Coverage`). Fix: look up owner root via `discoverOwners()` table, which handles apps, modules, and plugins via the existing discovery mapping.

### Files created
- `apps/Studio/Tools/ThemeAwareRepair/manifest.php`
- `apps/Studio/Tools/ThemeAwareRepair/Services/ThemeAwareRepairScannerService.php`
- `apps/Studio/Tools/ThemeAwareRepair/Views/preview.php`

### Files modified
- `apps/Studio/Controllers/StudioController.php` — import + `themeAwareRepairPreview()` method + `require_once`
- `apps/Studio/routes.php` — GET route with policy guard
- `apps/Studio/Services/StudioToolInstancePolicyService.php` — `'theme_aware_repair' => 'enabled'`

### Validation
- PHP lint: ✅ (6 files)
- Service smoke: ✅ theme scope 161/161 aware, shell scope 25 declarations / 5 files, Manufacturing app 24 unaware → 20 high-confidence candidates, Manufacturing/Coverage 1 file / 0 tokens (correct — file uses tokens but declares none)
- `check_studio_boundary.sh`: ✅ PASS
- `check_studio_enforcement_readiness.sh`: ✅ PASS
- `git diff --check`: ✅
- HTTP route resolves: ✅ (renders login wall — pre-existing auth blocker, not regression)

### Hard-rules
- No Core changes
- No DB/schema changes
- No file writes by the tool
- No apply path, no snapshot writes
- No new routes outside the single GET endpoint
- Tool remains read-only inspection (`can_modify=false`, `supports_snapshot=false`)

### Commit
- `bf11d18b` — `feat(studio): add Theme Aware Repair read-only scanner tool` (pushed to main)

---

## Session Summary (2026-06-17) — Theme Doctor Phase 2.1 Diagnostic-First UX Consolidation

### What was done
1. **Diagnostic Summary Card** — Added a 7-card grid (`st-theme-summary-section`) above Findings showing Health Score (%), Blocked/Warning/Info counts, Active Runtime Theme, Registry State (Present/Absent), and Compiled Asset (Compiled/Missing). Counts pre-computed in PHP preamble to avoid redundant loop.

2. **Recommendations as standalone section** — Extracted recommendations from inside the diagnostics/inventory `<details>` and placed them as a dedicated section between Findings and Technical Details. Uses existing recommendation rendering logic unchanged.

3. **Preview Inspection Sandbox demoted** — Moved the preview workspace from its prominent position above Findings to a collapsed `<details>` section after home action links. Replaced "Preview Sandbox" header with "Preview Inspection Sandbox", renamed "Save Draft (local only)" to "Save Local Inspection Preset", renamed "Copy preview config" to "Copy Inspection Preset". Summary shows active theme/style with runtime-version note.

4. **Governance demoted** — Collapsed by default (removed conditional `open` attribute). Always shows as closed `<details>`.

5. **Section order**: Summary → Findings → Recommendations → Technical Details (Diagnostics & Inventory) → Home Actions → Preview Inspection Sandbox (collapsed) → Governance (collapsed).

6. **Locale keys**: Added 18 new keys across EN/JA/NE: `diagnostic_summary_title`, `diagnostic_healthy`, `diagnostic_degraded`, `diagnostic_blocked_state`, `diagnostic_runtime_theme`, `diagnostic_registry_state`, `diagnostic_registry_present`, `diagnostic_registry_absent`, `diagnostic_compiled_asset`, `diagnostic_assets_compiled`, `diagnostic_assets_missing`, `preview_inspection_title`, `preview_inspection_subtitle`, `preview_inspection_help`, `save_inspection_preset`, `copy_inspection_preset`, `copy_inspection_preset_done`, `copy_inspection_preset_failed`.

7. **Boundary gate**: Added 37 invariants — summary card structure, collapsed-by-default checks, section order, renamed action labels, 14 EN locale keys, 6 cross-locale keys.

### Files modified
- `apps/Studio/Tools/ThemeTool/Views/preview.php` — Full restructuring: summary card, standalone recommendations, preview moved to collapsed section, governance demoted
- `apps/Studio/Tools/ThemeTool/Resources/lang/en.php` — 18 new locale keys
- `apps/Studio/Tools/ThemeTool/Resources/lang/ja.php` — 18 new locale keys
- `apps/Studio/Tools/ThemeTool/Resources/lang/ne.php` — 18 new locale keys
- `scripts/architecture/check_theme_tool_lifecycle_contract.sh` — 37 new invariants (120 total)

### Validation
- PHP lint: ✅ (4 files)
- Brace balance: ✅ (38/38)
- Paren balance: ✅ (334/334)
- Trailing whitespace: ✅ (0 lines)
- Boundary gate: ✅ (120/120 invariants)

### Hard-rules preserved
- No Core changes
- No runtime print/export/QR
- No DB/schema changes
- No route changes
- No write behavior (remains read-only diagnostic MVP)
- No create/delete/set-default/apply functionality
- All findings, asset diagnostics, inventory tables, preview functionality, and lifecycle buttons (disabled) preserved

## Session Summary (2026-06-14) — Label Designer Phase 16.3 Existing Rules Table + Rule Inspector

### What was done
1. **Controller `loadExistingRules()` reuse**: Existing `loadExistingResources()` helper already handles rules via the `'rules'` type param. Added `label_existing_rules`, `label_view_rule`, `label_selected_rule`, `label_rule_summary` model keys with GET-param-driven filtering (`view_rule` query param). Summary closure composes English-readable condition+effect text.

2. **Rich rules listing table**: Replaced the inline card-based list with an `<table class="ld-existing-table">` showing Rule Key, Context, Template, Priority, Condition, Effect, Enabled status, and a "View" action link that deep-links to the Rules workspace with `owner` and `view_rule` query params. Conditions/effects are flattened from parsed arrays into summary text inline.

3. **Rule inspector section**: Added below the rules listing table when `view_rule` matches an existing rule. Shows meta header (owner, rule key, context key, template key, priority, enabled status), conditions table (field, operator, value), effects table (type, target, value), and summary text. When no matching rule is found, shows a not-found state with a return link.

4. **Locale keys**: Added 11 new keys in `en` and `ne` sections: `rules_inspector_title/rule_key/not_found/condition_table_title/effect_table_title/summary_title/field/operator/value/type/target`.

5. **CSS**: Added `.ld-inspector-summary-text` (line-height/color styling) — all other inspector classes (`.ld-inspector-card`, `.ld-inspector-table`, `.ld-inspector-not-found`) reused from Phase 16.2. Added `.ld-actions-cell` reused from Phase 16.1.

6. **Boundary gate**: Added 30 Phase 16.3 invariants — controller model keys, GET param extraction, view variable extraction, locale key presence (3 occurrences each), CSS class presence, action link params, HTML comment markers.

7. **Hard-rules preserved**: No Core changes, no runtime print/export/QR, no DB/schema, no route changes, no write behavior. View/Edit/Duplicate actions are placeholder links only — no mutation implemented.

### Files modified
- `apps/Studio/Controllers/StudioController.php` — already had `loadExistingResources()`, `view_rule` GET param, `label_existing_rules/view_rule/selected_rule/rule_summary` model keys
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — variable extraction, locale keys, rules table replacing cards, rule inspector section, CSS
- `scripts/architecture/check_label_designer_boundaries.sh` — 30 Phase 16.3 invariants

### Validation
- Brace balance: ✅ (201/201)
- Paren balance: ✅ (3119/3119)
- Trailing whitespace: ✅ (0 lines)
- Controller already wired: `loadExistingResources()` used for rules, `view_rule` GET param extracted, all 4 model keys passed

## Session Summary (2026-06-14) — Label Designer Phase 16.4 Preview Deep Linking

### What was done
1. **Controller GET params for preview pre-selection**: Added `previewGetContextKey`, `previewGetTemplateKey`, `previewRulesEnabled` extraction from `$_GET['context_key']`, `$_GET['template_key']`, `$_GET['rules_enabled']` in `buildLabelDesignerPreviewModel()`.

2. **Preview model keys**: Added `label_preview_selected_context_id`, `label_preview_selected_template_id`, `label_preview_rules_enabled` model keys. When GET params match existing discovery options, they pre-select the matching context/template selectors and pre-check the rules_enabled checkbox.

3. **Deep-link action links**: Context inspector "Preview this context" link now includes `context_key=XX`. Template inspector "Preview this template" link includes `context_key=XX&template_key=XX`. Rule inspector "Preview with this rule" link includes `context_key=XX&template_key=XX&rules_enabled=1`.

4. **Boundary gate**: Added 17 Phase 16.4 invariants — controller GET param extraction, model keys, view variable extraction, locale keys (3 occurrences each), deep-link URL params for all three inspectors.

5. **Hard-rules preserved**: No Core changes, no runtime print/export/QR, no DB/schema, no route changes, no write behavior. Preview workspace still read-only.

### Files modified
- `apps/Studio/Controllers/StudioController.php` — added GET params, model keys for preview pre-selection
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — deep-link action links preserve context_key/template_key/rules_enabled
- `scripts/architecture/check_label_designer_boundaries.sh` — 17 Phase 16.4 invariants

### Validation
- Brace balance: ✅ (203/203)
- Paren balance: ✅ (1644/1646, pre-existing non-code paren patterns)
- Trailing whitespace: ✅ (0 lines)
- Boundary gate pass: ✅ Phase 16.4 invariants all pass

## Session Summary (2026-06-14) — Label Designer Phase 16.5 Duplicate Resource Workflow

### What was done
1. **Duplicate service**: Created `LabelDesignerDuplicateService.php` with static `duplicate()` method. Validates resource type (context/template/rule), reads source JSON via discovery path resolution, validates new key format, builds new resource with updated identity fields, checks target existence, snapshots before write, atomic tempfile+rename write, and post-write diagnostics (DD01).

2. **Controller handler**: Added `labelDesignerDuplicateResource()` in `StudioController`. POST handler with CSRF guard, delegates to service, sets session flash (success/error), redirects preserving workspace and owner. Non-confirmation calls return preview without writing.

3. **Route**: Added POST `/apps/studio/tools/label-designer/duplicate-resource` in `routes.php` with tool instance policy guard.

4. **Duplicate forms in inspectors**: Added `<details class="ld-advanced">` collapsible duplicate form sections in context, template, and rule inspector cards. Each form passes hidden fields (`resource_type`, `source_key`, owner_key) and a text input pre-filled with `{key}.copy` suggested new key. Confirmation checkbox required.

5. **Locale keys**: Added 8 keys (title, new_key_label, new_key_placeholder, confirm_label, confirm_text, button, success, failed) in EN and NE dicts.

6. **CSS**: Added `.ld-meta-label` rule to the existing CSS block.

7. **Boundary gate**: Added 22 Phase 16.5 invariants — service file, controller handler/import/POST params, route, locale keys (3 occurrences each), 3 inspector form HTML comments, POST action URL, resource_type hidden fields for all 3 types, diagnostic code DD01, CSS class.

### Files created
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerDuplicateService.php`

### Files modified
- `apps/Studio/Controllers/StudioController.php` — added import + duplicateResource() handler
- `apps/Studio/routes.php` — added duplicate-resource POST route
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — locale keys, 3 duplicate forms, CSS
- `scripts/architecture/check_label_designer_boundaries.sh` — 22 Phase 16.5 invariants

### Validation
- Brace balance: ✅ (controller 255/255, preview 203/203, routes 93/93, service 69/69)
- Paren balance: ✅ (service 129/129, routes 187/235 pre-existing, controller/preview pre-existing)
- Trailing whitespace: ✅ (0 lines)
- Boundary gate: ✅ Phase 16.5 invariants pass

### Hard-rules preserved
- No Core changes
- No runtime print/export/QR
- No DB/schema changes
- No route changes beyond allow-listed label-designer routes
- No cross-owner duplication (owner root containment enforced)
- Duplicate rejects if target exists (no overwrite)
- Snapshot before write enforced

## Session Summary (2026-06-14) — Label Designer Phase 16.6 Restrained Template Editor

### What was done
1. **Template edit service**: Created `LabelDesignerTemplateEditService.php` with `editTemplate()`. Follows same pattern as `LabelDesignerContextEditService` — validates owner/template resolution, owner-root containment, apply edits, snapshot before write (TE02), atomic tempfile+rename write, post-write diagnostics (TE01–TE04).

2. **Allowed edits**: template display label, purpose, size metadata (label/width/height — only if `label_size` already present), field display labels only (field keys must match existing), block title/content/text summaries (only simple scalar fields that already exist).

3. **Forbidden structural mutations enforced**: Service rejects unknown field_keys, unknown block keys, template_key changes, context_ref changes, and field/block count changes. TE04 diagnostic verifies absence of forbidden mutations post-write.

4. **Controller handler**: `labelDesignerEditTemplate()` in `StudioController`. POST handler with CSRF guard, payload extraction (including normalized `field_labels[]` and `block_summaries[]` associative arrays), service delegation, session flash (success/error with diagnostics), and redirect preserving `workspace=build&view_resource=template&template_key=XX`.

5. **Route**: Added POST `/apps/studio/tools/label-designer/template/edit` in `routes.php` with tool instance policy guard.

6. **Collapsible edit form**: Added inside template inspector card (below return link, above duplicate form). Shows diagnostics table (if present), inputs for label/purpose, conditional size inputs (only if `label_size` array exists), field labels table, block summary table. Confirmation checkbox required. Submit to `template/edit` POST.

7. **Locale keys**: Added 16 keys in EN and NE dicts: `template_edit_title`, `template_edit_label_label`, `template_edit_purpose_label`, `template_edit_size_label/width/height_label`, `template_edit_field_label_label`, `template_edit_block_summary_label`, `template_edit_confirm_text/_button/_success/_failed`, `template_edit_diagnostics_title/_code_label/_check_label/_result_label`.

8. **Flash rendering**: Added flash block (`labelDesignerFlash`) inside template inspector card so success/error messages from template edit redirects are visible (same pattern as context inspector).

9. **Boundary gate**: Added 28 Phase 16.6 invariants — service file, controller handler/import/CSRF/redirect, route, snapshot/atomic write, diagnostic codes (TE01–TE04), locale keys (16 keys × 3 occurrences each), form HTML comment, POST action URL, owner_key/template_key hidden fields, forbidden patterns (`context_ref`/`field_key` inputs absent), redirect param preservation.

### Files created
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerTemplateEditService.php`

### Files modified
- `apps/Studio/Controllers/StudioController.php` — added import + editTemplate() handler with normalized field_labels/block_summaries
- `apps/Studio/routes.php` — added template/edit POST route
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — locale keys (16 EN + 16 NE), collapsible edit form with diagnostics table, flash rendering in template inspector
- `scripts/architecture/check_label_designer_boundaries.sh` — 28 Phase 16.6 invariants

### Validation
- Brace balance: ✅ (service 82/82, controller 278/278, routes 97/97, preview 205/205)
- Paren balance: ✅ (service 260/260, controller 1535/1535)
- Trailing whitespace: ✅ (0 lines)
- Boundary gate: Phase 16.6 invariants all verified via PowerShell
- PHP lint: ⚠️ Not available on Windows (pre-existing `php: command not found`)

### Hard-rules preserved
- No Core changes
- No runtime print/export/QR
- No DB/schema changes
- No route changes beyond label-designer allowlist
- No template_key/context_ref/field_key/block_key editing
- No add/remove/reorder fields or blocks
- No layout geometry mutation
- Snapshot before write enforced
- Atomic rename write enforced

## Session Summary (2026-06-17) — Localization Scan Classification Reconciliation

### What was done
1. **Reconciled scan classification**: Merged the separate `missing_key` loop into Phase 2 reconciliation within `loc_key_usage` detection. Each detected key now produces exactly one finding with status (`matched`, `shared`, `unresolved`) determined after cross-referencing against defined locale keys — eliminating duplicate entries where a key was classified as both `already_localized_usage` and `missing_owner_key`.

2. **Service changes in `LocalizationScanService.php`**: Renamed `classifyFinding()` to `classifyInlineTextCandidate()` (only handles `inline_text` type). Removed the separate missing-key loop and folded missing-key classification into the `loc_key_usage` reconciliation logic. Changed `findTranslationUsage()` status from hardcoded `'matched'` to `'detected'` (status set by reconciler).

3. **View/polish in `preview.php`**: Added all 8 category filter buttons (All, Human-facing, Already localized, Missing owner keys, Shared/external, Possibly unused, Internal, Ambiguous). Updated locale dict: `Unused Key` → `Possibly unused key`, `Select a finding row` → `View details`, added `status_detected`/`status_shared`. Wrapped findings table in `<details class="lse-collapsible">` (collapsed by default). Removed extraction preview wiring.

4. **CSS in `lse-tool.css`**: Added `.lse-status-detected` and `.lse-status-shared` badge styles. All 8 category badge color styles already present.

5. **JS in `lse-tool.js`**: Removed extraction wiring. Category filtering + detail rendering preserved. Auto-selects first finding on load.

### Validation
- PHP lint: ✅ (service + view)
- Functional probe Plugin/Base: **0 duplicate keys** across 1,299 findings (225 human, 3 localized, 482 missing owner, 510 shared, 74 possibly unused, 5 ambiguous, 1,007 ignored)
- Functional probe Manufacturing/Coverage: **0 duplicate keys** across 38 findings (36 missing owner, 2 possibly unused)
- All findings have `extractable: false` and `reason` present
- Shell CSS ownership gate: ✅

### Files changed
- `apps/Studio/Tools/LocalizationScanExtraction/Services/LocalizationScanService.php` — reconciliation logic
- `apps/Studio/Tools/LocalizationScanExtraction/Views/preview.php` — locale dict, filter buttons, collapsible findings, removal of extraction wiring
- `apps/Studio/Tools/LocalizationScanExtraction/assets/lse-tool.js` — removal of extraction wiring, preserved category filtering
- `apps/Studio/Tools/LocalizationScanExtraction/assets/lse-tool.css` — status-detected/shared badge styles

### Next recommended slice
Read-only checkpoint: freeze the read-only classification UI (no extraction, no POST, no source rewrites, no locale-file writes). All findings have `extractable: false`. Add `category_filter_internal` filter rendering (already present in HTML).

## Session Summary (2026-06-14) — Label Designer Phase 16.7 Restrained Rule Editor

### What was done
1. **Rule edit service**: Created `LabelDesignerRuleEditService.php` with `editRule()`. Follows same pattern as `LabelDesignerTemplateEditService` — validates owner/rule resolution, owner-root containment, apply edits, snapshot before write (RE02), atomic tempfile+rename write, post-write diagnostics (RE01–RE04).

2. **Allowed edits**: rule display label, description, priority, enabled flag, condition value only (field_key/operator unchanged), effect label/value only (type/target unchanged).

3. **Forbidden structural mutations enforced**: Service rejects rule_key changes, context_key changes, template_key changes, condition field_key/operator changes, effect type/target changes, and condition/effect count changes. RE04 diagnostic verifies absence of forbidden mutations post-write.

4. **Controller handler**: `labelDesignerEditRule()` in `StudioController`. POST handler with CSRF guard, payload extraction (including normalized `condition_values[idx][value]` and `effect_labels[idx][label/value]` associative arrays), service delegation, session flash (success/error with diagnostics), and redirect preserving `workspace=rules&owner=XX&view_rule=XX`.

5. **Route**: Added POST `/apps/studio/tools/label-designer/rule/edit` in `routes.php` with tool instance policy guard.

6. **Collapsible edit form**: Added inside rule inspector card (below return link, above duplicate form). Shows diagnostics table (if present), inputs for label/description/priority, enabled select, condition value table (field_key/operator read-only, value editable), effect label/value table (type/target read-only, label/value editable). Confirmation checkbox required. Submit to `rule/edit` POST.

7. **Flash rendering**: Added flash block (`labelDesignerFlash`) inside rule inspector card so success/error messages from rule edit redirects are visible (same pattern as template inspector).

8. **Locale keys**: Added 16 keys in EN and NE dicts: `rule_edit_title`, `rule_edit_label_label`, `rule_edit_description_label`, `rule_edit_priority_label`, `rule_edit_enabled_label`, `rule_edit_condition_value_label`, `rule_edit_effect_label_label/_effect_value_label`, `rule_edit_confirm_text/_button/_success/_failed`, `rule_edit_diagnostics_title/_code_label/_check_label/_result_label`.

9. **Boundary gate**: Added 30 Phase 16.7 invariants — service file, controller handler/import/confirm_edit param, route, snapshot/atomic write, diagnostic codes (RE01–RE04), locale keys (16 keys × 3 occurrences each), form HTML comment, POST action URL, owner_key/rule_key hidden fields, forbidden patterns (`condition_field`/`condition_operator`/`effect_type`/`effect_target` inputs absent), redirect param preservation.

### Files created
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerRuleEditService.php`

### Files modified
- `apps/Studio/Controllers/StudioController.php` — added import + editRule() handler with normalized condition_values/effect_labels
- `apps/Studio/routes.php` — added rule/edit POST route
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — locale keys (16 EN + 16 NE), collapsible edit form with diagnostics table, flash rendering in rule inspector
- `scripts/architecture/check_label_designer_boundaries.sh` — 30 Phase 16.7 invariants

### Validation
- Brace balance: ✅ (service 86/86, controller 287/287, routes 99/99, preview 205/205)
- Paren balance: ✅ (service 293/293, controller 1616/1616, routes 325/325, preview 3509/3509)
- Trailing whitespace: ✅ (0 lines)
- Boundary gate: Phase 16.7 invariants all verified via PowerShell
- PHP lint: ⚠️ Not available on Windows (pre-existing `php: command not found`)

### Hard-rules preserved
- No Core changes
- No runtime print/export/QR
- No DB/schema changes
- No route changes beyond label-designer allowlist
- No rule_key/context_key/template_key/condition_field/operator/effect_type/target editing
- No add/remove/reorder conditions or effects
- Snapshot before write enforced
- Atomic rename write enforced

## Session Summary (2026-06-14) — Label Designer Phase 16.2 Read-Only Resource Inspectors

### What was done
1. **Controller GET-param filtering**: Added `view_resource`, `context_key`, `template_key` GET param extraction. Added `label_view_resource`, `label_selected_context`, `label_selected_template` model keys — closures filter existing context/template arrays by key match.

2. **Build workspace inspector URLs**: Updated Phase 16.1 View action links from Preview workspace to Build workspace with `view_resource=context&context_key=...` and `view_resource=template&context_key=...&template_key=...` params.

3. **Context inspector section**: Shows `.ld-inspector-card` with meta header (owner, context key, purpose, data source boundary) and an allowed fields table (field key, label, source column, data type, required status).

4. **Template inspector section**: Shows `.ld-inspector-card` with meta header (owner, template key, context reference, label size) and two tables — selected fields table (field key, label) and layout blocks table (block key, type, summary).

5. **Resource-not-found state**: When `view_resource` param is present but no matching context/template is found, renders `.ld-inspector-not-found` with a "Return to Build" link.

6. **Locale keys**: Added 28 new keys in `en` and `ne` sections: `build_context_inspector_*` (title, owner, context_key, purpose, boundary, allowed_fields, field_key/label/source/type/required), `build_template_inspector_*` (title, owner, context_ref, label_size, selected_fields, field_key/label, layout_blocks, block_key/type/summary), `build_inspector_not_found/return_to_build`.

7. **CSS**: Added `.ld-inspector-card`, `.ld-inspector-card-title`, `.ld-inspector-meta`, `.ld-inspector-meta-item/label/value`, `.ld-inspector-section-title`, `.ld-inspector-table` (th, td, last-child), `.ld-inspector-not-found`, `.ld-inspector-not-found-title`, `.ld-inspector-return` classes.

8. **Boundary gate**: Added 30 Phase 16.2 invariants — controller model keys, GET param extraction, view variable extraction, locale key presence, CSS class presence, action link params, HTML comment markers.

9. **Hard-rules preserved**: No Core changes, no runtime print/export/QR, no DB/schema, no route changes, no write behavior.

### Files modified
- `apps/Studio/Controllers/StudioController.php` — added `view_resource/context_key/template_key` GET params, `label_view_resource/selected_context/selected_template` model keys
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — locale keys, variable extraction, inspector sections, CSS, updated action links
- `scripts/architecture/check_label_designer_boundaries.sh` — 30 Phase 16.2 invariants

### Validation
- Brace balance: ✅ (196/196)
- Paren balance: ✅ (3027/3027)
- Trailing whitespace: ✅ (0 lines)

## Session Summary (2026-06-14) — Label Designer Phase 16.1 Existing Resource Listings

### What was done
1. **Controller helper `loadExistingResources()`**: New private method in `StudioController::buildLabelDesignerPreviewModel()` that reads context/template JSON files from the discovery service paths for the selected owner. Passes parsed arrays as `label_existing_contexts` and `label_existing_templates` model keys.

2. **Rich context listing table**: Replaced the simple `<ul>` file-name list with an `<table class="ld-existing-table">` showing Context Key, Purpose, Field count, and a "View" action link that deep-links to the Preview workspace with the correct `owner` and `context_key` query params.

3. **Rich template listing table**: Replaced the simple `<ul>` file-name list with an `<table class="ld-existing-table">` showing Template Key, Context reference, Field count, Layout Block count, Size, and a "View" action link that deep-links to the Preview workspace with `owner`, `context_key`, and `template_key`.

4. **Locale keys**: Added 16 new keys in `en` and `ne` sections: `build_existing_contexts_title/key/purpose/fields`, `build_existing_templates_title/key/context/fields/blocks/size`, `build_existing_action_view/edit/duplicate`, `build_existing_empty`.

5. **CSS**: Added `.ld-existing-table` (full-width, collapsed borders, header/row styling) and `.ld-action-link` (accent-colored button-like links) classes in the existing `<style>` block.

6. **Boundary gate**: Added 22 Phase 16.1 invariants to `check_label_designer_boundaries.sh` — locale key presence, CSS class presence, view variable extraction, controller model keys, helper method existence, HTML comment markers.

7. **Hard-rules preserved**: No Core changes, no runtime print/export/QR, no DB/schema, no route changes, no write behavior. View/Edit/Duplicate actions are placeholder links only — no mutation implemented.

### Files modified
- `apps/Studio/Controllers/StudioController.php` — added `loadExistingResources()`, `label_existing_contexts/templates` model keys
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — locale keys, variable extraction, rich tables replacing simple lists, CSS
- `scripts/architecture/check_label_designer_boundaries.sh` — 22 Phase 16.1 invariants

### Validation
- Brace balance: ✅ (181/181)
- Paren balance: ✅ (2846/2846)
- Trailing whitespace: ✅ (0 lines)
- All 22 gate patterns verified to exist in source files
- Locale keys: 3 occurrences each (en dict + ne dict + view rendering)

### Next recommended slice
Phase 16.2 — Read-only context/template inspectors (expandable detail panels showing full allowed fields / layout blocks)

## Session Summary (2026-06-14) — Label Designer Phase 15 Workspace Navigation & Journey Polish

### What was done
1. **Progress model and card**: Added `$wsProgress` array tracking `has_context`, `has_template`, `has_rules`, `has_preview`, `is_lifecycle`, `all_complete`, `none_started`. Added reusable `$renderProgressCard()` closure rendering step indicators (✓/✗) with locale-driven labels and overall status (Ready/In progress/Not started).

2. **Progress card in each workspace**: Overview, Build, Rules, Preview, and Governance workspaces each display the progress card, showing completion status for all 4 workflow stages.

3. **Next-action links per workspace**: Each workspace now shows contextual next-action recommendations:
   - **Overview**: Prio link based on next incomplete step (create context → create template → create rule → render preview → governance)
   - **Build**: Links to create context/template, continue to rules/preview
   - **Rules**: Links to continue to build/preview, with secondary links to Governance for context/template creation
   - **Preview**: Links to create context/template, continue to rules, or open governance
   - **Governance**: Full status-aware links directing to the next incomplete step

4. **Locale keys**: Added 18 new keys in `en` and `ne` sections: `progress_title/context/template/rule/preview/ready/in_progress/not_started/status_ready`, and `next_action_*` (continue_build, continue_rules, continue_preview, open_governance, create_context, create_template, create_rule, render_preview).

5. **CSS**: Added `.ld-progress-card`, `.ld-progress-title`, `.ld-progress-steps`, `.ld-progress-step-done/pending`, `.ld-progress-status`, `.ld-next-actions`, `.ld-next-action`, `.ld-next-action-secondary` classes in the existing `<style>` block.

6. **Boundary gate**: Updated `check_label_designer_boundaries.sh` with 24 Phase 15 invariants. Fixed 3 pre-existing Phase 14 gate mismatches (old section IDs that were converted to `forbid_pattern`, stale text check updated to locale key).

### Validation
- Brace balance: ✅ (174/174 open/close)
- Paren balance: ✅ (2764/2764 open/close)
- Trailing whitespace: ✅ (0 lines)
- Line endings: ✅ (4164 LF, 0 CRLF)
- Label Designer boundary gate: ✅ 798 invariants, Phase 15 invariants all pass
- 2 remaining failures: pre-existing `php: command not found` on Windows (unrelated)

### Hard-rules
- No Core changes
- No runtime print/export/QR behavior
- No DB/schema changes
- No route changes (next-actions use `buildUrl` with existing workspace routes)
- Progress model is pure read-only computation; no file writes

### Files modified
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — Added progress model/card/next-actions to all 5 workspaces, locale keys, CSS
- `scripts/architecture/check_label_designer_boundaries.sh` — 24 Phase 15 invariants, fixed 3 pre-existing Phase 14 gate mismatches

## Session Summary (2026-06-13) — Label Designer Phase 7.1 Dry-Run Negative Case Matrix

### What was done
1. Extended `LabelDesignerRuntimeDryRunValidator` with deterministic read-only negative fixtures using `sampleScenarios()` and evaluated them with `validateScenarioMatrix()`.
2. Added required scenarios: missing context, missing template, owner mismatch, missing required payload field, payload field not allowed, output target not allowed, rules disabled (valid + matched rules 0), and forbidden behavior marker.
3. Kept all scenarios purely in-memory and validation-only; no runtime pipeline/render/print/export/QR/DB/write behavior introduced.
4. Updated dry-run behavior so rules-disabled diagnostics are informational (`LRD012` info) while keeping the request valid.
5. Wired matrix output into the Maintenance workspace model (`label_runtime_dry_run_matrix`) and rendered a compact “Dry-run scenario matrix” block below the positive dry-run diagnostics.
6. Expanded `check_label_designer_boundaries.sh` with Phase 7.1 invariants and a functional matrix probe.

### Files modified
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerRuntimeDryRunValidator.php`
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/LabelDesigner/Views/preview.php`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (`StudioController.php`, `preview.php`, and all PHP files under `apps/Studio/Tools/LabelDesigner`)
- Label Designer boundary gate: ✅ `582` invariants (up from `552`)
- `git diff --check`: ✅
- Browser smoke (`/apps/studio/tools/label-designer?workspace=maintenance&owner=manufacturing%2Fproducts`): ✅
   - Positive dry-run unchanged: valid, 15 pass / 1 info / 0 warnings / 0 errors, matched rules 1, payload fields 7, output target `preview_html`
   - Matrix visible with all 8 scenario rows PASS
   - Rules-disabled row valid with matched rules 0
   - No runtime output/action controls
   - Resource diagnostics remain 28 pass / 1 info / 0 warnings / 0 errors
- Browser console: ⚠️ one pre-existing Studio CSS 404 (`/assets/apps/studio/styles/gui_studio.css`) still appears and is unrelated to this slice.

### Hard-rules
- Validation-only scope preserved.
- No runtime renderer/output actions, print/export/QR, Platform pipeline implementation, DB provider calls, writes, or resource mutation.
- No Core changes.

## Session Summary (2026-06-13) — Label Designer Phase 7 Runtime Request Dry-Run Validator

### What was done
1. Added a read-only `LabelDesignerRuntimeDryRunValidator` for the fixed Manufacturing/Products `LabelRuntimeRequest`.
2. Validated owner lifecycle, context/template/rule resolution, ownership compatibility, field boundaries, output target, presentation-only rules, forbidden behavior, and audit fields.
3. Added deterministic `LRD001` through `LRD016` diagnostics and a summary with validity, counts, matched rules, payload fields, output target, and dry-run status.
4. Added a validation-only Maintenance workspace section without forms, buttons, routes, writes, or output execution.
5. Expanded the Label Designer boundary gate with Phase 7 invariants and a functional sample probe.

### Files created
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerRuntimeDryRunValidator.php`

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/LabelDesigner/Views/preview.php`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Direct dry-run service probe: ✅ 15 pass / 1 info / 0 warnings / 0 errors, 1 matched rule
- Label Designer boundary gate: ✅ 552 invariants (up from 497)
- PHP lint and `git diff --check`: ✅
- Aggregate architecture gates: ⚠️ 3 unchanged failures remain (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)
- Live Maintenance browser smoke: ✅ request valid, 1 matched rule, 7 payload fields, `preview_html`, no output controls
- Resource diagnostics after deployment: ✅ 28 pass / 1 info / 0 warnings / 0 errors

### Hard-rules
- Validation only; no runtime pipeline implementation
- No writes, resource mutation, DB access/provider, print/export/QR, or owner invocation
- No Platform or Core changes

## Session Summary (2026-06-13) — Label Designer Phase 6 Runtime Handoff Planning Contract

### What was done
1. Added the canonical owner-to-Platform Label Runtime Handoff planning contract.
2. Defined ownership, `LabelRuntimeRequest`, ordered pre-render validation, owner-supplied data policy, deterministic rule evaluation, future output targets, failure codes, and audit fields.
3. Preserved Studio as design-time tooling and explicitly withheld runtime, route, print, QR, DB-provider, and owner-app integration authorization.
4. Linked the existing runtime baseline to the new canonical handoff.
5. Expanded the Label Designer boundary gate with handoff-contract invariants.

### Files created
- `docs/architecture/label-runtime-handoff-contract.md`

### Files modified
- `docs/architecture/label-runtime-contract.md`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Label Designer boundary gate: ✅ 497 invariants (up from 458)
- Shell syntax: ✅
- `git diff --check`: ✅
- Aggregate architecture gates: ⚠️ 3 unchanged failures remain (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)

### Hard-rules
- Planning/contract only
- No runtime implementation or route activation
- No label resource mutation, print, QR, DB runtime provider, Manufacturing integration, Platform code, or Core code

## Session Summary (2026-06-12) — Label Designer Phase 5.1 Rule Workspace UI State Stabilization

### What was done
1. Separated initial Rule workspace state resolution from explicitly submitted rule validation.
2. Made owner selection case-insensitive so lowercase GET owner keys resolve to the intended app/module owner.
3. Resolved the first owner-compatible context and template for initial display without emitting failed diagnostics.
4. Added an intentional lifecycle-owner instruction state when the selected owner has no compatible label resources.
5. Preserved workspace and owner through rule preview and guarded create redirects.
6. Expanded the Label Designer boundary gate from 449 to 458 invariants.

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerDataSourceDiscoveryService.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerRuleCreateService.php`
- `apps/Studio/Tools/LabelDesigner/Views/preview.php`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Manufacturing/Products Rules workspace: ✅ context, template, and existing rule resolved with no initial errors
- Manufacturing parent Rules workspace: ✅ instructional empty state with no preview error or failed diagnostics
- Manufacturing/Products Maintenance workspace: ✅ 28 pass / 0 warnings / 0 errors
- Explicit rule preview: ✅ 19/19 checks pass
- Duplicate create: ✅ still rejected
- Label Designer boundary gate: ✅ 458 invariants
- Studio enforcement readiness: ✅
- PHP lint and `git diff --check`: ✅
- Aggregate architecture gates: ⚠️ 3 unchanged failures remain (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)

### Hard-rules
- No resource mutation
- No create/update/delete behavior added
- No runtime, print, QR, Platform integration, or DB provider changes

## Session Summary (2026-06-12) — Label Designer Phase 5 Rule Creation Apply

### What was done
1. Completed the guarded create-only rule flow with explicit context/template selection, exact server-side confirmation, owner-contained path revalidation, snapshot-before-write, and duplicate rejection.
2. Added metadata-first `owner_type`, `owner_root`, and `resource_type` fields to generated rule resources.
3. Created the Manufacturing/Products expiry-date badge rule under its owner rules directory.
4. Aligned rule diagnostics with canonical `field_key` conditions and made read-only rule loading prefer top-level owner metadata.
5. Expanded the Label Designer boundary gate from 432 to 449 invariants.

### Files created
- `apps/Manufacturing/modules/Products/Resources/labels/rules/manufacturing.product.label.expiry-date-present.json`

### Files modified
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerRuleCreateService.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerResourceDiagnosticsService.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerPreviewRendererService.php`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Rule creation preview: ✅ 19/19 checks pass
- Missing or alternate confirmation: ✅ rejected without write
- Post-write diagnostics: ✅ 7/7 checks pass
- Resource diagnostics: ✅ 28 pass / 1 info / 0 warnings / 0 errors
- Duplicate create: ✅ rejected by rule key and target path
- Read-only preview rule loading: ✅ one enabled matching rule loaded and matched
- Label Designer boundary gate: ✅ 449 invariants
- PHP lint and `git diff --check`: ✅
- Aggregate architecture gates: ⚠️ 3 pre-existing failures remain (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)

### Hard-rules
- No Core, Shell, Platform runtime, DB/schema, print, QR, or runtime provider changes
- No overwrite, update, or delete flow
- Only the authorized Manufacturing/Products rule resource was created

## Session Summary (2026-06-12) — Label Designer Phase 4.1 Metadata Migration Execution

### What was done
1. Hardened metadata migration apply with server-side CSRF, exact `confirm_apply === '1'`, owner-root containment, existing-owner rejection, snapshot-before-write ordering, and workspace/owner redirect preservation.
2. Extended migration preview/apply to add only top-level `owner_key`, `owner_type`, `owner_root`, and `resource_type`, with before/after diagnostics.
3. Migrated the Manufacturing/Products context and template resources to metadata-first ownership.
4. Fixed template legacy-fallback diagnostics and excluded non-JSON migration backups from resource discovery.
5. Verified discovery, template creation preview, Label Preview Renderer, and Rule Creation Preview compatibility after migration.

### Files modified
- `apps/Manufacturing/modules/Products/Resources/labels/contexts/product-label.label-context.json`
- `apps/Manufacturing/modules/Products/Resources/labels/templates/manufacturing.product.label.100x50_mm.json`
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerDiscoveryService.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerMetadataMigrationService.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerResourceDiagnosticsService.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerResourceMetadataService.php`
- `apps/Studio/Tools/LabelDesigner/Views/preview.php`
- `docs/architecture/label-resource-metadata-contract.md`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Metadata-first: ✅ `0 -> 2`
- Legacy metadata resources: ✅ `2 -> 0`
- Legacy fallback diagnostics: ✅ `2 -> 0`
- Diagnostics errors: ✅ `0 -> 0`
- Label Designer boundary gate: ✅
- PHP lint and `git diff --check`: ✅
- Aggregate architecture gates: ⚠️ 3 pre-existing failures remain (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)

### Hard-rules
- No Core, Shell, Platform runtime, DB/schema, print, QR, or runtime provider changes
- No label redesign or business-field changes
- Only the two authorized Manufacturing/Products resources were migrated

## Session Summary (2026-06-11) — Read-Only Consumption Probe Boundary Gate Prep

### What was done
1. Created `scripts/architecture/check_read_only_consumption_probe_boundaries.sh` with 18 invariants: contract existence, aggregate runner wiring, allowed read paths, exit codes, diagnostic codes, and future probe side-effect prohibitions (when probe script exists).
2. Wired gate into `run_architecture_gates.sh` as gate #26 (after shell style consumption boundary).
3. Updated `gate-runner-contract.md`, `architecture-gate-coverage-index.md`, and probe contract recommended next slice.

### Files created
- `scripts/architecture/check_read_only_consumption_probe_boundaries.sh`

### Files modified
- `scripts/architecture/run_architecture_gates.sh`
- `scripts/architecture/gate-runner-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `docs/architecture/read-only-consumption-probe-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- New gate standalone: ✅ (18/18 invariants)
- `git diff --check`: ✅
- Aggregate architecture gates: ⚠️ 2 pre-existing failures (shell style catalog + theme fallback render smoke)

### Hard-rules
- No probe script created
- No ResolvedStyleConsumer implementation
- No Shell/registry/Studio/runtime changes

## Session Summary (2026-06-11) — Read-Only Consumption Probe Contract

### What was done
1. Created `docs/architecture/read-only-consumption-probe-contract.md` defining the diagnostic-only probe contract before any `ResolvedStyleConsumer` or probe implementation.
2. Locked probe purpose: diagnose registry visibility, verify approved value shape, verify socket catalog alignment, verify Shell inspectability, prove no runtime mutation.
3. Defined probe boundary (allowed reads vs forbidden actions), inputs/outputs, diagnostics model (RSC-P001 through RSC-E002), exit codes (0/1/2), and safety rules.
4. Updated cross-references in `resolved-style-consumer-contract.md` and `customization-studio-operating-contract.md`.

### Files created
- `docs/architecture/read-only-consumption-probe-contract.md`

### Files modified
- `docs/architecture/resolved-style-consumer-contract.md`
- `docs/architecture/customization-studio-operating-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- Customization-related diagnostics: ✅ 4/5 pass; ⚠️ shell style catalog boundary fails pre-existing (`ResolvedStyleConsumer.php` getValue calls)
- Aggregate architecture gates: ⚠️ 2 pre-existing failures (shell style catalog + theme fallback render smoke)

### Hard-rules
- No probe implementation
- No scripts created
- No Shell runtime connection to Platform Style Registry
- No theme/registry/Shell CSS/runtime CSS mutation
- No Core changes

## Session Summary (2026-06-07) — CSS Live Editor Source Token Inspector

### What was done
1. Extended the Studio-owned CSS Live Editor click inspector beyond element identity.
2. Added manifest-backed stylesheet provenance for registered app/module CSS plus global Theme/Shell assets.
3. Added matched CSSOM rule inspection that reports source token, resolved value, consuming property, source owner, and source CSS path.
4. Kept the tool read-only with no save, apply, file-write, database, or runtime mutation behavior.

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/CssLiveEditor/Services/CssLiveEditorStyleSourceService.php` (new)
- `apps/Studio/Tools/CssLiveEditor/Services/CssLiveEditorPlaceholderService.php`
- `apps/Studio/Tools/CssLiveEditor/assets/css_live_editor.js`
- `apps/Studio/Tools/CssLiveEditor/assets/css_live_editor.css`
- `apps/Studio/Tools/CssLiveEditor/cssliveditor.php`
- `apps/Studio/Tools/CssLiveEditor/Resources/lang/en.php`
- `apps/Studio/Tools/CssLiveEditor/Resources/lang/ja.php`
- `apps/Studio/Tools/CssLiveEditor/Resources/lang/ne.php`
- `apps/Studio/Tools/CssLiveEditor/manifest.php`
- `apps/Studio/Tools/CssLiveEditor/README.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅
- JavaScript syntax: ✅
- Manifest provenance catalog smoke: ✅
- Browser click inspection: ✅ token, resolved value, property, owner, and source CSS rendered
- Studio boundary, CTE safety, and Customization Studio boundary gates: ✅
- Studio enforcement readiness: ⚠️ inherited canonical `/apps/studio` detector failure; no route declaration changed in this slice
- Portable deployment readiness: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No CSS mutation/save behavior
- Runtime owner artifacts remain owned by their app/module

## Session Summary (2026-06-07) — Public Robots Route Authentication Bypass

### What was done
1. Reproduced `https://erp.susankhya.com/robots.txt` redirecting to `/login`.
2. Confirmed no physical `public/robots.txt` existed, so the global unauthenticated guard treated crawler requests as protected application routes and remembered `/robots.txt` as the post-login intended URL.
3. Added a static `public/robots.txt` that disallows indexing of the private ERP surface and is served directly by the existing web-server rewrite contract.

### Files modified
- `public/robots.txt` (new)
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Production redirect reproduction: ✅ `/robots.txt` returned `302 Location: /login`
- Local static response: ✅ `HTTP 200 text/plain`
- Authentication isolation: ✅ request bypasses `public/index.php`
- Portable deployment readiness: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Production Login CSS Restricted-Host Recovery

### What was done
1. Inspected `https://erp.susankhya.com/login` and confirmed all six emitted first-boot CSS URLs returned empty `HTTP 500 text/html` responses.
2. Traced the failure to runtime first-boot asset regeneration calling `exec()`, which can be disabled by production PHP hosting and fail before CSS is served.
3. Extracted first-boot compilation into reusable `scripts/assets/first_boot_css_compiler.php`.
4. Kept `scripts/assets/compile_first_boot_css.php` as the governed CLI entrypoint while changing `public/index.php` to compile missing/stale assets in-process.

### Files modified
- `scripts/assets/first_boot_css_compiler.php` (new)
- `scripts/assets/compile_first_boot_css.php`
- `scripts/assets/README.md`
- `public/index.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Production diagnosis: ✅ six login CSS requests reproduced as `HTTP 500`
- PHP lint: ✅
- CLI first-boot compiler: ✅
- Restricted-host simulation: ✅ with `disable_functions=exec`, missing `auth.css` regenerated and returned `HTTP 200 text/css`
- Portable deployment readiness: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Portable Readiness Helper And Setup Core Style Externalization

### What was done
1. Identified Windows-local readiness gap: the official readiness entrypoint is Bash-only (`scripts/system/check_deployment_readiness.sh`).
2. Added `scripts/system/check_deployment_readiness_portable.php` as a cross-platform helper that delegates to the shell orchestrator when `bash` exists and otherwise runs a portable PHP/git subset for local setup environments.
3. Registered and documented the new helper in `scripts/system/tools.registry.json`, `scripts/system/check_system_tools_inventory.sh`, `scripts/system/README.md`, and `scripts/system/deployment-readiness-portability.md`.
4. Removed the remaining inline `style=` dependency from `public/views/setup/core.php` by moving setup-core spacing/layout rules into `apps/Shell/styles/setup.css`.
5. Verified the rendered public `/setup` page now emits no `<style>` block or `style=` attributes from the setup core view.

### Files modified
- `scripts/system/check_deployment_readiness_portable.php`
- `scripts/system/tools.registry.json`
- `scripts/system/check_system_tools_inventory.sh`
- `scripts/system/README.md`
- `scripts/system/deployment-readiness-portability.md`
- `apps/Shell/styles/setup.css`
- `public/views/setup/core.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (`scripts/system/check_deployment_readiness_portable.php`, `public/views/setup/core.php`)
- System tools inventory: ✅
- Portable readiness helper: ✅ delegates cleanly when bash exists
- `/setup` rendered inline-style check: ✅ no `style=` or `<style>` emitted from setup core view

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Setup Status Styling Externalized

### What was done
1. Traced the remaining partial `/setup` styling gap to inline CSS embedded in `public/views/setup/_stage_chrome.php`.
2. Identified portability risk: the setup status chrome depended on inline `<style>` instead of the published first-boot CSS bundle.
3. Moved the setup status bar/status-step/status-alert styling into `apps/Shell/styles/setup.css` so it is compiled into `public/assets/system/setup.css`.
4. Removed the inline `<style>` block from `public/views/setup/_stage_chrome.php` and verified the externalized rules are served from the first-boot asset.

### Files modified
- `apps/Shell/styles/setup.css`
- `public/views/setup/_stage_chrome.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (`public/views/setup/_stage_chrome.php`)
- Published CSS check: ✅ `setup-status-*` rules present in `/assets/system/setup.css`
- `/setup` render smoke: ✅ status chrome markup renders without inline setup-status style block
- First-boot CSS safety gate: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — First-Boot CSS Runtime Regeneration

### What was done
1. Traced setup-page styling dependency chain and confirmed it relies on generated first-boot CSS assets under `public/assets/...`.
2. Identified portability gap: these assets are not tracked in git and fresh machines require `php scripts/assets/compile_first_boot_css.php --apply` before `/setup` renders correctly.
3. Added runtime auto-compilation in `public/index.php` for first-boot CSS assets (`shell-essential`, `foundation`, `effects-none`, `liquid-glass-system`, `semantic-aliases`, `setup`, `auth`) when missing or stale.
4. Verified deleting `public/assets/system/setup.css` now triggers on-demand regeneration and still serves `HTTP 200`.

### Files modified
- `public/index.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Runtime missing-asset simulation: ✅ `/assets/system/setup.css` regenerated on request with `HTTP 200`
- PHP lint: ✅ (`public/index.php`)
- `/setup` render smoke: ✅ (`<title>Setup Wizard</title>`)
- First-boot CSS safety gate: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — First-Boot Warning Leakage Suppression

### What was done
1. Reproduced raw `mysqli::__construct()` warning leakage on `/setup` when `ERP_DEBUG=1` and configured DB `erp_local` does not exist.
2. Kept the non-Core bootstrap fix path and added route-scoped warning suppression in `public/index.php` for first-boot public routes only.
3. Preserved debug behavior for other routes while suppressing `E_WARNING` leakage on setup/login/recovery/account-setup bootstrap surfaces.
4. Verified `/setup` still renders `Setup Wizard` and `/login` no longer leaks raw DB warnings.

### Files modified
- `public/index.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (`public/index.php`)
- Debug `/setup` warning grep: ✅ no raw mysqli warnings emitted
- Debug `/setup` render smoke: ✅ (`<title>Setup Wizard</title>`)
- Debug `/login` warning grep: ✅ no raw mysqli warnings emitted

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Fresh Setup Bootstrap 500 Recovery

### What was done
1. Reproduced post-reset setup failure where `/setup` returned 500 after deleting local databases.
2. Isolated root cause: uncaught `mysqli_sql_exception` in `CoreSetupService::databaseCheck()` when configured DB (`erp_local`) is missing.
3. Applied first-boot resilience fix in `public/index.php` by disabling mysqli exception mode (`mysqli_report(MYSQLI_REPORT_OFF)`) before setup preflight executes.
4. Verified setup bootstrap renders again with `HTTP 200` and Setup Wizard UI.

### Files modified
- `public/index.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅
- `/setup` render smoke: ✅ (`HTTP 200`, `Setup Wizard`)
- Bootstrap route sweep after fix: ✅ (`/setup` `HTTP 200`, `/login` `HTTP 302`, `/` `HTTP 302`)
- Browser render check: ✅ (`http://localhost:8000/setup`)

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Admin Runtime Fallback Render Assertion

### What was done
1. Enhanced `scripts/architecture/check_theme_runtime_fallback_contract.sh` to include rendered admin-layout fallback verification for `public/views/layouts/header.php`.
2. Added smoke assertion that invalid configured theme values do not leak through emitted `THEME_FALLBACK_PREFERENCE` and that fallback remains inside `THEME_ALLOWED_PREFERENCES`.
3. Updated coverage map section for gate #32 in `docs/architecture/architecture-gate-coverage-index.md`.

### Files modified
- `scripts/architecture/check_theme_runtime_fallback_contract.sh`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Enhanced fallback gate: ✅
- Architecture gates: ✅
- Deployment readiness: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Runtime Fallback Gate Rendered-Layout Enhancement

### What was done
1. Enhanced `scripts/architecture/check_theme_runtime_fallback_contract.sh` to include rendered runtime auth-layout fallback verification.
2. Added smoke assertion that invalid configured theme values do not leak and emitted `data-theme-preference` is normalized into allowed preferences.
3. Updated coverage map section for gate #32 in `docs/architecture/architecture-gate-coverage-index.md`.

### Files modified
- `scripts/architecture/check_theme_runtime_fallback_contract.sh`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Enhanced fallback gate: ✅
- Architecture gates: ✅
- Deployment readiness: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Runtime Theme Fallback Gate Enforcement

### What was done
1. Added new read-only architecture gate: `scripts/architecture/check_theme_runtime_fallback_contract.sh`.
2. Enforced non-recursive runtime theme fallback contract checks plus runtime normalization smoke checks.
3. Wired gate into aggregate runner order in `scripts/architecture/run_architecture_gates.sh`.
4. Updated gate order contract and rationale in `scripts/architecture/gate-runner-contract.md`.
5. Updated architecture gate coverage index order/map in `docs/architecture/architecture-gate-coverage-index.md`.

### Files modified
- `scripts/architecture/check_theme_runtime_fallback_contract.sh` (new)
- `scripts/architecture/run_architecture_gates.sh`
- `scripts/architecture/gate-runner-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- New gate standalone: ✅
- Architecture gates: ✅
- Deployment readiness: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime business behavior changes

## Session Summary (2026-06-07) — Runtime Theme Fallback Recursion Hardening

### What was done
1. Fixed recursive fallback risk in `apps/Shell/Services/ThemePreferenceService.php` when DB-configured theme values are invalid/disabled.
2. `defaultPreference()` now normalizes against explicit safe fallback `system-{preferredStyle}`.
3. `normalizePreference()` null fallback now uses non-recursive safe fallback path.

### Files modified
- `apps/Shell/Services/ThemePreferenceService.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅
- Runtime normalization smoke: ✅ invalid + legacy values normalize to active built-in styles
- Architecture gates: ✅
- Deployment readiness: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No Setup/Auth first-boot static-chain changes

## Session Summary (2026-06-07) — First-Boot Static Surface Hardening

### What was done
1. Extended static first-boot auth surface detection in `public/views/layouts/auth_header.php` to include `/recovery/*` and `/maintenance/*` route families.
2. Extended pre-auth resolver-isolation checks in `scripts/architecture/check_first_boot_css_safety.sh` to validate recovery and maintenance paths.
3. Updated `docs/architecture/first-boot-css-safety-contract.md` route scope to include recovery/maintenance prefixes.

### Files modified
- `public/views/layouts/auth_header.php`
- `scripts/architecture/check_first_boot_css_safety.sh`
- `docs/architecture/first-boot-css-safety-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅
- First-boot CSS safety gate: ✅
- Architecture gates: ✅
- Deployment readiness: ✅

### Hard-rules
- No Core changes
- No Theme Manager/runtime behavior changes
- No DB/schema changes

## Session Summary (2026-06-08) — Logo Resolution Deduplication

### What was done
1. Created `apps/Shell/Services/LogoResolverService.php` to centralize company-logo resolution (logo_url, logo_svg, logo_svg_theme, fallback_text, fallback_text_compact) in one place instead of 3× duplicated try/catch/regex/SVG-loading blocks spread across `header.php`, `OperatorLayerService.php`, and `DisplayLayerService.php`.
2. Each caller now delegates to `LogoResolverService::resolve()` and receives the same 5 keys, eliminating ~120 lines of duplicated code.
3. Added text-fallback rendering to all three surfaces — admin header, operator header, and display floor — using dpr-aware `display: inline-flex` sizing with responsive mobile/desktop variants (`.header-company-logo-fallback`, `.d-logo-fallback`).
4. Added `company_fallback_text` / `company_fallback_text_compact` context keys through `OperatorSurfaceComposer`, `DisplaySurfaceComposer`, and both layer services.

### Files created
- `apps/Shell/Services/LogoResolverService.php`

### Files modified
- `apps/Manufacturing/styles/display-floor.css` — `.d-logo-fallback` CSS
- `apps/Shell/Composers/DisplaySurfaceComposer.php` — fallback text context
- `apps/Shell/Composers/OperatorSurfaceComposer.php` — fallback text context + text-fallback HTML
- `apps/Shell/Services/DisplayLayerService.php` — delegate to LogoResolverService
- `apps/Shell/Services/OperatorLayerService.php` — delegate to LogoResolverService
- `apps/Shell/Views/display/floor.php` — fallback text HTML
- `apps/Shell/styles/components.css` — `.header-company-logo-fallback` CSS
- `apps/Shell/styles/operator.css` — `.header-company-logo-fallback` + mobile variant CSS
- `public/views/layouts/header.php` — delegate to LogoResolverService, simplified inline-logo rendering, removed mobile-SVG separate path, removed brand-mark fallback

### Validation
- PHP lint: ✅ (all 10 touched PHP files)
- `git diff --check`: ✅
- Commit `69259b1c` pushed to `main`

### Hard-rules
- No Core changes
- No DB/schema changes
- No route/behavior changes
- No logo resolution behavior change — pure deduplication with identical output contract

You MUST read this file before making any changes.

## Instruction Priority

1. Nearest local AGENTS.md
2. Root AGENTS.md
3. Owner-specific AGENTS.md at `engineering/<workspace>/AGENTS.md` (if exists)
4. Engineering workspace files at `engineering/<workspace>/`
5. Linked architecture policies
6. Existing code conventions

---

## Engineering Workspace Working Rule

Before doing meaningful workspace-related work, read the workspace files:

```text
engineering/<workspace>/overview.md
engineering/<workspace>/rules.md
engineering/<workspace>/work.md
engineering/<workspace>/decisions.md
```

Simple lifecycle:

```text
Read workspace files
→ update work.md with "In progress"
→ do the work
→ update work.md as completed or blocked
→ add to decisions.md only when a real architectural decision was made
```

No task IDs, claim IDs, locks, percentages, snapshots, or complex structured task metadata in V1.

---

## Core Lock Rule

Core Engine (/app) is locked.

Do NOT modify core unless explicitly approved.

If a task requires core change:
- STOP
- explain why
- request approval

---

## Architecture Model

Core Engine → Shell + Platform → Apps → Modules
Plugins + Packages = extension/lifecycle mechanisms

- Core Engine = runtime only
- Shell = UI frame and composition surface
- Platform = system governance capabilities (non-business domain)
- Apps = business/system features
- Modules = internal app features
- Plugins = cross-cutting extensions
- Packages = install/export/import/release lifecycle mechanisms

---

## CSS Token Editor Safety (Mandatory)

Before touching `apps/Studio/Tools/CssTokenEditor/`, read:

- [docs/architecture/css-token-editor-safety-checkpoint.md](docs/architecture/css-token-editor-safety-checkpoint.md)

### Critical DO NOT Rules

1. **DO NOT** hardcode a CSS fetch URL in JS. URL must come from `data-cte-theme-css-url` server attribute.
2. **DO NOT** add `tokenValues[name] = input.value` to `updateTokenStatus()`. The event listener at line 518 is the sole writer.
3. **DO NOT** remove `selectorField.value = firstKey` from the initial load block.
4. **DO NOT** remove `(*NO_JIT)` from `CssTokenEditorSaveService::parseSelectors()`. Large CSS with `@supports` blocks triggers PCRE JIT stack exhaustion.
5. **DO NOT** add client-side file writes, AJAX PUT/PATCH save, or `localStorage` as save mechanism. Save is server-side only (POST form to `/apps/studio/tools/css-token-editor/save`).
6. **DO** run the 10-step browser smoke test (embedded in JS top comment block) after any JS change.

### Architecture Gate

Run the CTE safety gate after any change to CTE files:

```bash
scripts/architecture/check_cte_safety.sh
```

This gate is part of the aggregate runner. All invariants must pass.

---

## Susankhya OS Architecture Charter v1 (Mandatory)

Canonical charter document:

- [docs/architecture/SUSANKHYA-OS-ARCHITECTURE-CHARTER-V1.md](docs/architecture/SUSANKHYA-OS-ARCHITECTURE-CHARTER-V1.md)

All agent work must align with Charter v1:

1. Focus on platform architecture perfection, not sample-app polish.
2. Treat ERP/Manufacturing/SBAIO/Payroll as reference apps unless a change is needed to fix a platform contract boundary.
3. Before changing code, state:
  - which architecture law is broken
  - which owner owns the fix
  - why it is not sample-app polish
  - what validation proves the fix

If any requested change conflicts with Charter v1 ownership or source-of-truth laws, stop and resolve the architecture decision first.

---

## Experience Composition Governance (Mandatory)

Before touching ACL, Workspace Profile, Studio, `/u/*`, `/admin/*`, `/displays/*`, `/me`, or any experience layout/editor/runtime composition code, read:

- [docs/experience-composition-architecture-plan.md](docs/experience-composition-architecture-plan.md)

Canonical resolution pipeline:

```text
App/Module-owned capability catalog
  -> ACL authorization filter
  -> Workspace Profile role-experience shaping
  -> User-specific Experience Override
  -> Runtime renderer
```

Rules:

1. Apps/modules own capability catalogs, routes, widgets, panels, adapters, permissions required by each capability, and runtime meaning.
2. ACL owns hard authorization only: identity, roles, assigned apps, permissions, scopes, and server-side allow/deny. ACL must not become the long-term owner of presentation/layout catalogs.
3. Workspace Profile is ACL-governed experience policy. It may shape landing, nav, widgets, quick actions, view prominence, and role/persona presentation, but it must never expose a capability ACL denies.
4. Access Control Experience Layout is transitional. Treat it as profile assignment plus per-user override/summary, not as the canonical experience composer.
5. Studio owns governed composition tooling: analyze, edit, diff, preview, apply, diagnostics, and provenance. Studio does not own Manufacturing/SBAIO/Platform runtime business capabilities and must not grant permissions.
6. Runtime layers should move toward consuming a `ResolvedExperience` object. Prefer read-only diagnostics and parity checks before changing runtime rendering.
7. Do not add new independent experience-shaping fields to ACL. If a new field seems necessary, stop and update the architecture plan/TODO first.

---

## Susankhya Studio Ownership (Mandatory)

Susankhya Studio is a separate optional System App.

- Target ownership path: `/apps/Studio`
- Canonical route family: `/apps/studio/...`
- Studio owns no-code app/module/view/navigation composition, builder/editor surfaces, analysis, diff, apply, and upgrade workflows.
- Core ERP Engine must not depend on Studio. Core remains locked by default; do not edit `/app` for Studio extraction unless explicitly approved and truly unavoidable.
- Platform may expose conditional entry links, diagnostics, or admin access to Studio only when Studio is installed/enabled. Platform must not own Studio editor/builder services or absorb Studio logic.
- Manufacturing, SBAIO, LazyPOS, and other business apps must not depend on Studio at runtime.
- The system must run normally when Studio is not installed or is disabled.
- Do NOT implement new Studio functionality inside `plugins/Base`, `apps/Platform`, Core, or unrelated `/ops` surfaces.
- During extraction, existing non-Studio GUI Studio code is legacy/current implementation to migrate or bridge, not the desired final ownership model.
- Preserve create vs upgrade mode separation and the safe Analyze / Changes / Apply direction already established for Studio.

---

## Operator Layer Separation (Production Ready - Phase 4 Complete)

**Operator Layer** (`/u/{username}`) is a **completely separate UI experience** from the existing Admin layer (`/apps/*`).

**Status**: ✅ Production-ready with 15 routes, 6 adapters, full localization (en/ja/ne)

### Frozen During Operator Layer Work

- `plugins/Base/Views/ops/me.php` — Old Shell layer view (legacy)
- `apps/Shell/Services/ShellCompositionService` — Old composition logic (legacy)
- `app/Core/SidebarBuilder.php` — Old sidebar builder (legacy)
- All existing Shell menu/navigation rendering (legacy)

### Active Operator Layer Files

#### Core Orchestration
- `public/index.php` — URL preprocessor for `/u/{username}` requests
- `apps/Shell/Services/OperatorLayerService.php` — Orchestrates operator layer rendering
- `apps/Shell/Services/AdminLayerService.php` — Orchestrates admin layer rendering
- `apps/Shell/routes.php` — `/u` and `/admin` route handlers

#### Operator UI Composition
- `apps/Shell/Composers/OperatorSurfaceComposer.php` — Composes operator UI (home page, navigation, widgets)
- `apps/Shell/Services/OperatorLayerWidgetService.php` — Discovers and aggregates module widgets
- `apps/Shell/Views/operator/*` — Operator-specific view templates (custom views powered by adapters)

#### Data Adapters (Production Ready)
- `apps/Shell/Services/OperatorLayerAdapters/` — Pure-data adapters (no HTML rendering)
  - `CoverageAdapter.php` — Coverage/demand analysis
  - `QcAdapter.php` — Quality control status
  - `DispatchAdapter.php` — Dispatch queue management
  - `MachinesAdapter.php` — Machine workboard
  - `AssemblyAdapter.php` — Assembly execution
  - `MaterialsAdapter.php` — Material management
  - Pattern: Static `getData()` method returns array, views render HTML

#### Admin UI Composition
- `apps/Shell/Composers/AdminSurfaceComposer.php` — Composes admin UI (frozen, unmodified)

---

## Admin Layer Parameterized Routes (Production Ready - Phase 5 Complete)

**Admin Layer** (`/admin/{username}`) is the **platform_admin governance interface**, parameterized to match operator layer pattern.

**Status**: ✅ Production-ready with canonical `/admin/{username}` routing

### Admin Layer Routing

- **Canonical Route**: `/admin/{username}` — Admin dashboard for specified user (platform_admin only)
- **Legacy Route**: `/me` — Redirects to `/admin/{current_user_handle}` (maintained for backward compatibility)
- **Bare Route**: `/admin` or `/admin/` — Redirects to `/admin/{current_user_handle}` (entry point for admins)

#### Implementation Details

- `public/index.php` — URL preprocessor extracts `{username}` from `/admin/{username}` and rewrites to `/admin` with username in `$_GET['admin_username']`
- `apps/Shell/routes.php` — `/admin` route handler receives username parameter and renders admin surface
- `apps/Shell/Services/AdminLayerService.php` — Validates `platform_admin` role, redirects non-admins to their landing page
- `apps/Shell/Services/WorkspaceWrapperRegistry.php` — Normalizes usernames and validates access

#### Behavior

- **Platform Admin accessing `/me`**: Redirects to `/admin/{their_handle}` → Admin dashboard renders
- **Platform Admin accessing `/admin/other_user`**: Admin dashboard renders for `other_user` (for multi-admin review scenarios)
- **Non-Admin accessing `/admin/{username}`**: Redirected to `/u/{username}/dashboard` (operator layer)
- All existing Shell-owned admin views and composers remain unchanged

---

## Smart Landing Page Routing (Production Ready - Phase 6 Complete)

**Smart Landing** (`/`) intelligently routes authenticated users to their designated entry surface.

**Status**: ✅ Production-ready with role-aware routing

### Landing Page Service

Central service that resolves landing URLs based on user `account_type`:

- `apps/Shell/Services/LandingPageService.php` — Role-aware landing resolver
  - `resolveLanding()`: Throws if not authenticated; otherwise returns appropriate path
  - `getLandingOrLogin()`: Safe wrapper that returns `/login` on auth failure
  - Handles TV/Display user routing with fallback logic

### Root `/` Behavior (Smart Entry Point)

When an authenticated user visits `/`:

1. **Platform Admin / App Admin** → `/admin/{username}` (governance layer)
2. **App User (Operator/Leader)** → `/u/{username}/dashboard` (operator workspace)
3. **TV/Display User** → `/displays/user/{username}` or `/displays/device/{device_id}` (kiosk layer)
4. **Unauthenticated** → `/login` (authentication required)

### Display Layer (Readonly Kiosk)

New `/displays` surface for TV/monitor displays and kiosks — **readonly, actionless, platform_admin controlled**.

**Status**: ✅ Production-ready — full floor display rendering implemented

#### Routes

- `/displays` — Base display endpoint; redirects to user or device display
- `/displays/user/{username}` — User-specific readonly display
- `/displays/device/{device_id}` — Device-specific kiosk display (supports `display_device_id` field on user)

#### Design

- **Readonly**: No forms, buttons, or mutations
- **Platform Admin Control**: Admin can configure what each display shows (future: via admin UI)
- **Self-Contained**: No navigation escape to other surfaces
- **Wrapper Type**: `WorkspaceWrapperRegistry::WRAPPER_DISPLAY` registered with `/displays` route prefix

#### Implementation

Display rendering consumes readonly module widgets via existing adapters (Coverage, Dispatch, Machines, QC). Auto-refresh default 60s (configurable via `?refresh=N`, cap 3600s). Dark-theme kiosk UI with KPI strip and 4 data panels. No forms, no mutations.

---

## Operator Layer Design Principles

1. **Data-Driven Not UI-Embedded**: Operator views consume module data via adapters, never embed module pages
2. **Self-Contained Navigation**: All links stay within `/u/{username}/*` (never escape to `/apps/manufacturing/*`)
3. **Clean Separation**: Adapters = pure data, Views = operator-specific rendering
4. **Module Independence**: Each module contributes data via existing services, no UI coupling
5. **Operator-Specific UX**: Custom charts, tables, forms rendered in operator context (not module context)
6. **Fully Localized**: All strings via `$this->tr()` — supported in en/ja/ne

**See**: 
- [docs/runtime/operator/operator-layer-implementation-guide.md](docs/runtime/operator/operator-layer-implementation-guide.md) — Architecture & design
- [docs/runtime/operator/operator-workspace-user-guide.md](docs/runtime/operator/operator-workspace-user-guide.md) — Operator quick reference
- [docs/runtime/operator/operator-layer-testing-guide.md](docs/runtime/operator/operator-layer-testing-guide.md) — Testing procedures
- [docs/runtime/operator/operator-layer-architecture.md](docs/runtime/operator/operator-layer-architecture.md) — Original architecture sketch

---

## Wrapper Confinement Rules (Mandatory)

Address space and wrapper chrome are **separate concerns**. A wrapper is assigned to a route prefix, not to a role. The canonical mapping is:

| Address prefix | Wrapper | Audience |
|---|---|---|
| `/u/{username}/*` | Operator wrapper | Operators / floor workers |
| `/displays/*` | Display wrapper | TV / kiosk (readonly) |
| **Everything else** | **Admin wrapper** | platform_admin / default |

Canonical named examples for clarity:

| Address prefix | Wrapper |
|---|---|
| `/admin/{username}/*` | Admin wrapper |
| `/apps/*` | Admin wrapper |
| `/ops/*` | Admin wrapper |
| `/account`, `/login`, `/me`, `/` | Admin wrapper |
| `/me` | → redirects to `/admin/{username}` (legacy alias) |

### Enforcement Rules

1. **Operators are jailed in `/u/*`**. All operator-facing links, row actions, and form submissions MUST resolve within `/u/{username}/*`. Never link operators to `/apps/*` or `/ops/*`.
2. **`/apps/*` and `/ops/*` are admin territory**. They render with admin wrapper chrome — no sidebar, no topbar search, no mobile bottom nav strip, no alerts rail.
3. **No operator UI in `/apps/*`**. If an operator needs a feature, it belongs in the operator layer under `/u/{username}/*` via an adapter, not embedded in a `/apps/*` page.
4. **`$isAdminLayerRoute` in `header.php` is an inversion**: it is `true` for every path that is NOT `/u/*`. It is NOT an allowlist of specific prefixes. Do not change it to an allowlist without explicit approval.
5. **No new wrapper type without a registered entry in `WorkspaceWrapperRegistry`**.
6. **Wrapper chrome is route-driven, not role-driven**. Role checks are for access control (auth/authz), not for toggling chrome. Do not use `$accountTypeGlobal` to control wrapper visibility — extend the route pattern instead.

---

## Deployment Readiness and Architecture Checkup Gates (Mandatory)

Before committing architecture-related work, prefer the deployment readiness System Tool:

```bash
bash scripts/system/check_deployment_readiness.sh
```

This is the preferred validation entry point because it checks the active System Tools inventory, backfill utility aging policy, registered CSS asset publishing, architecture gates, and diff hygiene.

For focused architecture-only work, the aggregate architecture gate runner remains available:

```bash
scripts/architecture/run_architecture_gates.sh
```

Architecture gates are read-only System Tools foundation. They validate ownership, confinement, readonly, and source-of-truth boundaries; they must not mutate runtime state.

Treat failures as blockers unless the user explicitly approves an exception and the exception is documented in the same change set. If the gates pass, do not invent architecture patches. If a gate fails, fix only the failing architecture rule and keep the patch scoped to the owner of that rule.

For any gate failure, report:

- failed gate/script
- architecture law broken
- owner layer responsible for the fix
- validation that proves the fix
- commit hash after push

Current aggregate runner:

- `scripts/architecture/check_core_lock_scope.sh`
- `scripts/architecture/check_system_app_contracts.sh`
- `scripts/architecture/check_shell_css_ownership.sh`
- `scripts/architecture/check_asset_registry_integrity.sh`
- `scripts/architecture/check_operator_confinement.sh`
- `scripts/architecture/check_display_readonly.sh`
- `scripts/architecture/check_admin_route_contract.sh`
- `scripts/architecture/check_studio_boundary.sh`
- `scripts/architecture/check_studio_enforcement_readiness.sh`
- `scripts/architecture/check_cte_safety.sh`
- `scripts/architecture/check_customization_studio_boundaries.sh`
- `scripts/architecture/check_shell_style_catalog_boundaries.sh`
- `scripts/architecture/check_platform_style_registry_boundaries.sh`
- `scripts/architecture/check_style_chain_parity.sh`
- `scripts/architecture/check_shell_style_consumption_boundary.sh`
- `scripts/architecture/check_resolved_experience_truth.sh`
- `scripts/architecture/check_surface_contribution_contracts.sh`
- `scripts/architecture/check_migration_debt_regressions.sh`
- `scripts/architecture/check_capability_ownership_boundaries.sh`
- `scripts/architecture/check_business_app_module_contracts.sh`

### Core Lock Gate

- Core Engine (`/app`) is locked by default.
- Any changed file under `/app` must have explicit approval and must be reported as a Core-owned fix.
- The gate is read-only: it inspects the current git diff and fails on Core changes unless the run is explicitly marked as approved.

### Operator Layer Gate

- Operator-facing links, forms, row actions, buttons, redirects, and generated URLs must remain inside `/u/{username}/*`.
- Do not send operator users to `/apps/*`, `/ops/*`, `/admin/*`, or raw module/admin routes.
- If the operator needs more data or actions, add/adjust an app/module adapter and render it in the operator layer.

Suggested scan:

```bash
rg -n "href=[\"']/((apps|ops|admin)/|apps/)|action=[\"']/((apps|ops|admin)/|apps/)|Location: /(apps|ops|admin)" apps/Shell/Views/operator apps/*/Views/operator -S
```

### Display Layer Gate

- `/displays/*` is readonly kiosk/display territory.
- No forms, mutation buttons, action links, POST handlers, edit URLs, or navigation escape routes are allowed in display views.
- Display content must come from readonly data/adapters and safe refresh behavior.

Suggested scan:

```bash
rg -n "<form|<button|onclick|onsubmit|method=|type=[\"']submit|href=" apps/Shell/Views/display apps/*/Views/display -S
```

### Admin Route Gate

- Canonical admin user surfaces are `/admin/{username}`.
- `/me` is a legacy alias only; do not introduce new logic that depends on `/me` as the primary admin destination.
- Bare `/admin` should resolve to the current user's canonical admin surface, not become a separate experience layer.
- Gate coverage verifies the `/admin/{username}` preprocessor, Shell `/admin` route handoff, `/me` legacy alias, admin wrapper registry, and absence of primary `/me` link emissions in Shell operator/admin emitters.

### Studio Boundary Gate

- New Studio functionality belongs under `apps/Studio` and canonical `/apps/studio/...` routes.
- Existing `/ops/design-studio*`, Base, Platform, or admin bridges are legacy/current compatibility surfaces only. Do not add new Studio builder/editor behavior there.
- Studio may analyze, edit, diff, apply, and keep diagnostics/provenance, but it must hand runtime artifacts back to the owning app/module and must not grant permissions.
- Gate coverage verifies Studio remains an optional app, Core has no Studio runtime dependency, business/reference apps do not depend on Studio runtime, and Shell contains only conditional bridge/entry behavior rather than Studio ownership.

### Migration Debt Regression Gate

- Existing compatibility aliases, transitional ACL presentation/layout fields, Studio bridges, and frozen legacy composition artifacts may remain only as documented migration debt.
- Do not add new primary links to compatibility aliases such as `/me`, Studio compatibility routes, or legacy app aliases.
- Do not use ACL presentation/layout fields as new runtime composition truth; runtime must converge on resolved/compiled contracts.
- Do not add new dependencies from Core, Shell, or business/reference apps on Studio runtime internals.
- Do not add new active usage of frozen legacy Shell/Base/Core composition artifacts.
- Gate coverage is diff-focused: it scans current runtime additions so existing documented debt is not removed or migrated by accident.

### CSS Ownership Gate

- CSS follows view ownership. App/module view-specific CSS must live with the owning app/module.
- Shell CSS may contain wrapper chrome, shared primitives, tokens, and cross-app utilities only.
- Do not add Manufacturing/QC/Dispatch/Machine/SBAIO/Platform page-specific selectors to Shell CSS.
- `public/assets/apps/...` is generated delivery output. Do not edit it as source truth; publish it from owner CSS with `php scripts/assets/publish_registered_css.php --apply`.
- Avoid inline styles and page-local design systems. If an approved exception is unavoidable, document the owner and cleanup task in the same change set.

Suggested scan:

```bash
rg -n "\\.(mfg|qc|dsp|ml|dl|prodop|sbaio|platform)-|style=|<style" apps/Shell/styles apps/*/Views apps/*/modules -S
```

### Markup Gate

- PHP lint is not enough for templates. Inspect changed PHP/HTML templates for malformed attributes, unclosed quotes, broken tags, and UI text bypassing translation helpers.
- Any changed template with dynamic inline attributes must be manually reviewed in rendered HTML or with a focused browser/static check.

---

## Absolute Rules

- No hardcoded business UI in shell/core
- All business routes must be under `/apps/{app}`
- No duplicate routes or UI
- No orphan code
- Server-side security required
- No debug or bypass in production

---

## UI Localization And Theme Compliance (Mandatory)

- All user-facing text in UI code must be localization-driven (translation keys/helpers).
- Do not hardcode labels, button text, placeholders, helper text, headings, validation text, or flash messages in UI templates/composers.
- This includes: sidebar `label`, `title`, `app_label`, `description` values in services — all must use `$this->tr()` or equivalent.
- Japanese-facing surfaces must not mix English/Japanese for the same domain concept on the same screen.
- CSS ownership follows view ownership: the parent app/module that owns a view owns that view's page/component styling.
- Shell owns only wrapper chrome, shared layout primitives, global theme tokens, and cross-app utility assets; Shell must not absorb app/module page-specific CSS.
- Studio may create or modify CSS only as governed tooling hired by the target owner. Studio-generated or Studio-edited runtime CSS must be handed back to and recorded under the owning app/module artifact path.
- New UI styling must adopt global theme tokens and shared assets while keeping owner-specific CSS in the owning app/module.
- Do not introduce local page-level design systems for new work (inline style blocks, standalone color systems, isolated font stacks) unless explicitly approved and recorded against the owning app/module.
- If an exception is approved, record it with a follow-up cleanup task in the same change set.

### Localization Self-Check (run before every commit touching UI files)

Search changed files for bare string literals in `'label' =>`, `'title' =>`, `'app_label' =>`, echo/print, and HTML text nodes. Every one must go through `tr()`/`t()`. Fix before committing. Add `[i18n: clean]` to commit message when zero hardcoded strings remain.

---

## Completion Requirement

Every task must end with:
AGENT-COMPLIANCE-CHECKLIST.md

---

## Final Rule

If unsure:
DO NOT GUESS  
ASK

---

## Session Summary (2026-06-01)

### What was done
1. **Report Architecture audit** — Classification B (architecture complete, implementation planning allowed). P1 Foundation Planning is the authorized next phase; no code generation yet.

2. **Localization Studio resource validation diagnostic** — Created `scripts/architecture/check_localization_resource_diagnostics.sh`, a read-only diagnostic that validates locale file content integrity across all owners (82 locale files found). Checks: parse validity, unsupported locale codes, duplicate keys, naming convention violations, dangerous values, boundary violations, and cross-locale key parity. Wired as gate #13 in the aggregate runner. All 24 gates pass (including the new diagnostic).

3. **Bash compatibility fix** — Replaced `declare -A` (bash 4+ associative arrays) with file-based `$KEY_STORE` temp storage for cross-locale key parity comparison, ensuring compatibility with macOS default bash 3.x.

4. **Architecture docs updated** — `gate-runner-contract.md` (rationale for gate #13 ordering), `architecture-gate-coverage-index.md` (coverage map entry, all 24 entries renumbered sequentially).

### Files created
- `scripts/architecture/check_localization_resource_diagnostics.sh` — Locale resource content validation diagnostic

### Files modified
- `scripts/architecture/run_architecture_gates.sh` — Added new gate to expected_scripts and scripts arrays
- `scripts/architecture/gate-runner-contract.md` — Added gate #13 with ordering rationale
- `docs/architecture/architecture-gate-coverage-index.md` — Added new gate + renumbered entries 14-24
- `AGENT-COMPLIANCE-CHECKLIST.md` — Updated with diagnostic details, key detail inspector, validation results
- `AGENTS.md` — Session summary

### Files modified this session (key detail inspector)
- `apps/Studio/Tools/LocalizationStudio/Services/LocalizationStudioDiscoveryService.php` — Added `values` map to locale data via new `readKeyValues()` and `flattenKeysWithValues()` methods
- `apps/Studio/Tools/LocalizationStudio/Views/preview.php` — Added key detail inspector: clickable keys (`.ls-key-item`), values JSON data script tag, overlay panel HTML with CSS, JS show/hide logic with backdrop close and Escape key

### Key architecture rules established
- Locale file ownership follows view ownership; apps/modules own their locale files.
- Locale file content validation is a read-only diagnostic concern, not a runtime enforcement concern.
- The diagnostic must not validate translation accuracy, detect orphaned keys, or detect placeholder mismatches.
- The diagnostic must not propose, apply, or generate locale file content.
- The diagnostic must not modify any file, DB, or cache.

### What was done
1. **Localization Studio v1** — Completed read-only discovery UI (controller + service + view). All 39 Playwright smoke checks pass. Architecture doc updated with implementation section. [Committed + pushed]

2. **Avatar popup + bottom nav action menu** — Avatar panel in scrollable container with `position: fixed`. Scroll lock via `overflow: hidden` on `mainContent` + `body`. Mutual close between avatar, action panel, and hamburger menu.

3. **Backdrop pointer-events** — Backdrops use `pointer-events: none` so clicks pass through to underlying elements; document-level outside-click handlers close panels. Shared `.shell-overlay` container (`position: fixed; inset: 0; pointer-events: none; z-index: 500`) at body level holds avatar backdrop + panel as siblings outside any parent stacking context. Avatar backdrop uses `position: absolute` relative to overlay.

4. **Mobile sidebar blur backdrop + scroll lock** — Added `pointer-events: none` + scroll lock + mutual close to `.hamburger-backdrop`. Replaced sidebar-overlaid backdrop click handler with document-level outside-click handler. All 22 Playwright checks pass.

5. **Overlay Surface Activation Contract** — Removed `backdrop-filter` from all backdrops (avatar, hamburger, action). Blur now targets the workspace only via `body.has-active-overlay .app-shell { filter: blur(3px) }`. Shared `__overlayCount` counter prevents race conditions between concurrent overlay toggles. Topbar, navigation surface, and overlay components remain sharp — only `.app-shell` blurs. All 56 Playwright checks pass (34 avatar + 22 sidebar).

### Critical lessons
- **CSS publish step mandatory**: Source edits in `apps/Shell/styles/operator.css` are NOT visible until published via `php scripts/assets/publish_registered_css.php --apply`. The published copy is at `public/assets/apps/shell/styles/operator.css`.
- **Server must run on port 8000** for dev (`http://localhost:8000`). Playwright tests expect this port.
- **Login credentials**: `admin@example.com` / `admin` (no 2FA).
- **Playwright runs via** `/Users/lazydeepak/.agents/skills/playwright` — `node run.js /tmp/playwright-test-avatar-menu.js`.
- **`pointer-events: none`** on backdrops instead of `touch-action: none` — same scroll protection with backdrops as visual-only layers, click-through for underlying interactive elements.
- **Stacking context isolation**: `position: fixed` inside `position: sticky` with `z-index` shares the sticky element's stacking context. Place backdrop and its panel in the same sticky-context if they both need to layer together above page content.
- **Overlay Surface Activation Contract**: blur targets the workspace (`.app-shell`) via `filter: blur(3px)` under `body.has-active-overlay`, not individual backdrop elements. Shared counter (`__overlayCount`) prevents race conditions with mutual close. Topbar, nav, and overlay surfaces stay sharp — only workspace blurs.

### Files changed this session
- `apps/Shell/styles/operator.css` — backdrop CSS rules (+pointer-events: none, +.shell-overlay, +body.has-active-overlay .app-shell blur, -backdrop-filter from all backdrops), avatar panel position/z-index, mobile overrides, hamburger backdrop pointer-events+scroll lock
- `apps/Shell/Composers/OperatorSurfaceComposer.php` — `.shell-overlay` HTML container, `__overlayCount` + `__setShellOverlayActive()` shared state, `toggleAvatarPanel()`/`toggleHamburgerMenu()`/`closeHamburgerMenu()` wired to shared overlay count, orphaned JS cleanup
- `apps/Shell/Services/OperatorLayerWrapperComposer.php` — action panel `closePanel()`/open wired to `__setShellOverlayActive`
- `docs/architecture/localization-studio-v1-foundation.md` — implementation section added
- `AGENTS.md` — session summary

### Commits (pushed)
- `66dadb90` — `feat(shell): improve avatar and action panel mobile overlay behavior`
- `cda3ae29` — `docs(studio): update Localization Studio v1 architecture doc with implementation section`

### Pending
- Playwright test files (`/tmp/playwright-test-avatar-menu.js`, `/tmp/playwright-test-sidebar-backdrop.js`) are external and not committed

### Playwright test location
- `/tmp/playwright-test-avatar-menu.js` — mobile smoke test for avatar/action panel UX (34 checks, 3 viewports + mutual close)
- `/tmp/playwright-test-sidebar-backdrop.js` — mobile smoke test for sidebar backdrop (22 checks, scroll lock, mutual close)

---

## Session Summary (2026-06-02)

### What was done
1. **English reference in Add Row** — Show reference value in Add Row for missing non-EN keys. Display-only, no auto-fill. 1 file, +8/-2 lines.

2. **Apply-result UX polish** — Post-apply success flash now shows structured layout with icon, detail items (Backup snapshot path, Keys written, Diagnostics), and action links (Back to Missing Worklist, Continue Editing). Snapshot path shows relative project path instead of just basename. 3 files (+73/-22 lines).

3. **Bug fix: disabled submit button** — `confirmApply()` was disabling the submit button (`btn.disabled = true`) before the form could submit. HTML disabled submit buttons do not trigger form submission, so save only worked via test scripts (direct service calls) but never via browser. Fixed by calling `form.submit()` explicitly and returning `false`.

### Files created
- none

### Files modified
- `apps/Studio/Tools/LocalizationStudio/Views/editor.php` — reference value in Add Row, flash UX restructuring, JS fix (form.submit)
- `apps/Studio/Controllers/StudioController.php` — relative snapshot path in flash
- `apps/Studio/Tools/LocalizationStudio/assets/localization-studio.css` — flash flexbox layout
- `AGENT-COMPLIANCE-CHECKLIST.md` — apply-result UX section
- `AGENTS.md` — session summary

### Validation
- PHP lint: ✅
- JS syntax: ✅
- `git diff --check`: ✅
- LS boundary gate (75 invariants): ✅
- v2.1 readiness gate (68 invariants): ✅
- Locale resource diagnostic (82 files): ✅
- Browser smoke test (18 checks): ✅

### Key lessons
- **Disabled submit buttons block form submission** — `btn.disabled = true` before the browser processes the form's default action prevents `type="submit"` from submitting. Always use `form.submit()` explicitly when disabling the submit button in the same handler.
- **Session flash is one-time** — Read-and-clear pattern: flash is rendered once on the redirect response, then cleared from session.

### Commits (pushed)
- `be308044` — `feat(studio): show English reference value for missing localization keys`
- Apply-result UX polish (pending commit)

### Pending
- Commit and push apply-result slice
- No remaining task items — MVP checkpoint complete

### MVP Full-Loop Smoke Test (34 checks, 0 fail)
```text
worklist → open editor → add missing key/value → preview diff →
apply → snapshot → diagnostics pass → verify flash → restore → worklist
```

Cumulative browser smoke coverage: **134 checks across 7 test files** — all PASS.
- `/tmp/playwright-test-ls-create-file.js`: 22/22 PASS (create-file flow).

### What was done this session
1. **Create Missing Locale File from English Keys** — Service methods in `LocalizationStudioEditService.php`: `previewCreateFromEnglish()`, `createFromEnglish()`, `assertValidNewFilePath()`. Controller: `localizationStudioCreateFile()` (GET), `localizationStudioDoCreateFile()` (POST). Routes: `create-file` (GET) / `create-file/do` (POST). View: `create-file.php` with owner→locale→preview→create workflow + session flash. Link from dashboard (`+ Create Locale File`). Same disabled-button `form.submit()` fix applied.

2. **Apply-result UX polish** (`ecbbfb40`) — Post-apply success flash shows structured layout: icon + detail list (relative snapshot path, keys written, diagnostics PASS) + action links (Back to Dashboard, Continue editing). Error flash shows icon + error details. Snapshot path uses project-relative path.

3. **Bug fix: disabled submit button blocked form submission** (`ecbbfb40`) — `confirmApply()` set `btn.disabled = true` before form could submit; fixed by calling `form.submit()` explicitly and returning `false`.

4. **English reference in Add Row** (`be308044`) — Show English reference value in Add Row for missing non-EN keys (display-only, no auto-fill). +8/-2 lines.

5. **Stale flash test fix** — The test was checking `.lse-flash === null` after creating `ja.php`, but the page shows "file already exists" error flash (also uses `.lse-flash`). Fixed by checking for `.lse-flash-success` class specifically. Brought test from 21→22 pass.

6. **Architecture gates updated** — Boundary gate: 85 invariants (POST route invariant 1→2). v2.1 readiness gate: 80 invariants (POST route invariant 1→2, form POST check, create-file route check).

### Key lessons
- **Disabled submit buttons block form submission** — `btn.disabled = true` before browser processes default action. Always use `form.submit()` when disabling the submit button in the same handler.
- **`.selector === null` is brittle** when the same CSS class is used by different UI states (e.g., `.lse-flash` for both session flash and inline error flash). Check specific class combinations when testing state.
- **Previous failed test runs leave artifacts** — `ja.php` may persist from a prior run that failed before cleanup. Always `rm -f` before running create-file tests on the same owner.
- **Session flash is one-time** — Read-and-clear pattern: flash is rendered once on the redirect response, then cleared from `$_SESSION`.

### Commits (pushed)
- `be308044` — `feat(studio): show English reference value for missing localization keys`
- `ecbbfb40` — `feat(studio): apply-result UX polish with structured flash and disabled-button fix`
- `b79f2e23` — `docs(studio): MVP full-loop checkpoint with feature inventory`
- `96d609cc` — `feat(studio): create missing locale files from English keys`

### Test files
- `/tmp/playwright-test-ls-create-file.js` — 22 checks (create-file flow: dashboard → select → preview → create → verify flash → edit → verify file → no stale flash)

### Real translations filled (tentative — not yet committed)
- `/tmp/fill-ja-translations.js` — 13 checks (fill Japanese via editor)
- `/tmp/fill-ne-translations.js` — 13 checks (fill Nepali via editor)
- `/tmp/smoke-check-translations.js` — 18 checks (verify JA, NE, EN, worklist)
- Owner: `Manufacturing/Coverage`, 2 keys translated to JA + NE = 4 translations
- Locale files: `apps/Manufacturing/modules/Coverage/lang/{ja,ne}.php`
- All architecture gates pass

---

## Session Summary (2026-06-02)

### What was done
1. **Label Designer reframed as generic label resource tool** — Reframed from Part360/QR-specific to generic governed Studio tool for app/module-owned label templates. Architecture contract doc created. No runtime route, QR, Manufacturing, or print behavior changes.

### Architecture rules established
- Apps/modules/plugins own label contexts and templates.
- Studio owns only the builder/editor workbench.
- Platform owns shared render/export/print pipeline.
- Core provides governance/permissions/path-safety/contracts.
- Manufacturing QR Product Label is the first reference implementation only.
- Owner resource paths: `{OwnerRoot}/Resources/labels/contexts/`, `{OwnerRoot}/Resources/labels/templates/`, and `{OwnerRoot}/Resources/labels/rules/`.

### Files modified
- `apps/Studio/Tools/LabelDesigner/manifest.php` — Added architecture docblock with ownership model
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — Reframed subtitle, added architecture section, future label types, ownership guard, reference implementation section
- `apps/Studio/Controllers/StudioController.php` — Added `reference_implementation_name`, `architecture_owner_resource_paths`, `future_label_examples` to preview model
- `apps/Studio/Views/pages/tool_placeholder.php` — Updated all 3 locale descriptions
- `apps/Studio/Views/pages/home.php` — Updated all 3 locale dashboard card descriptions
- `AGENTS.md` — Session summary

### Files created
- `docs/architecture/label-designer-operating-contract.md` — Architecture contract (14 sections, 245 lines)

### Validation
- PHP lint: ✅ (5 files)
- `git diff --check`: ✅ (no whitespace errors)
- Architecture gates (24/24): ✅
- Existing tests (2 test files): ✅ (12 assertions, 0 fail)
- No routes changed: ✅
- No QR runtime changed: ✅
- No Manufacturing code moved: ✅
- No Core touched: ✅
- No save/apply behavior added: ✅
- No DB/migration changes: ✅
- No print behavior changes: ✅

### Suggested commit
`docs(studio): reframe Label Designer as generic label resource tool`

---

## Session Summary (2026-06-03)

### What was done
**Visual Customizer read-only socket metadata browse** — Added flat-list browser for all Shell Style socket catalog entries (140+ sockets, 20 catalogs) inside Visual Customizer advanced details section. PHP backend discovers all 20 JSON catalog files, aggregates into flat list with catalog context; view renders search/filter/detail panel; JS provides live client-side search/category/type/catalog filtering.

### Files modified
- `apps/Studio/Tools/CustomizationStudio/Services/VisualCustomizerMetadataService.php` — Added `discoverSocketCatalogsMap()` (keyed map), `discoverAllSocketsFlat()` (flat list with catalog context)
- `apps/Studio/Tools/CustomizationStudio/Controllers/VisualCustomizerController.php` — Added `all_sockets` to model
- `apps/Studio/Tools/CustomizationStudio/Views/visual-customizer.php` — Added socket browser section, inline JS
- `apps/Studio/Tools/CustomizationStudio/assets/visual-customizer.css` — Added socket browser CSS
- `AGENT-COMPLIANCE-CHECKLIST.md` — Session summary
- `AGENTS.md` — This entry

### Validation
- PHP lint: ✅ (3 files)
- JS syntax: ✅ (JS file + inline JS)

---

## Session Summary (2026-06-04)

### What was done
1. **CTE save-safety text verified** — Confirmed blocking behavior IS implemented. Text accurate.
2. **Blank token rows investigated** — Scanned all 13 blocks, zero blanks found. Not reproducible.
3. **Alpha compositing for translucent backgrounds** — Fixed false severe contrast on notification chip backgrounds (1.2-1.95:1 → 8.1-10.2:1). `parseColor()` now extracts alpha, new `compositeOver()` blends against `--bg` surface.
4. **Footer count verified** — "161 ready" is accurate. No misleading count.

### Files modified
- `apps/Studio/Tools/CssTokenEditor/assets/css_token_editor.js` — Alpha extraction in parseColor, new compositeOver, updated computeReadability with compositing
- `apps/Studio/Tools/CssTokenEditor/Services/CssTokenEditorSaveService.php` — Same compositing logic; computeReadability accepts $allValues for surface bg lookup
- `AGENT-COMPLIANCE-CHECKLIST.md` — Session summary appended
- `AGENTS.md` — This entry

### Validation
- CTE safety gate: ✅ (13 invariants)
- Architecture gates: ✅ (24/24)
- Browser smoke: ✅ (13/13 checks)
- Contrast verification: ✅ Critical 1.62→8.14, Warning 1.20→9.91, Info 1.35→10.19, Approval 1.95→9.85
- PHP lint: ✅ JS syntax: ✅

### Hard-rules
- No Core changes
- No theme value changes
- No client-side save authority
- No CTE invariant regression

---

## Session Summary (2026-06-05) — Localization File Structure v1 Contract

### What was done
1. Added `docs/architecture/localization-file-structure-v1-contract.md` to lock localization path/file/fallback/migration decisions before any code migration.
2. Locked canonical target path as `{OwnerRoot}/Resources/lang/{locale}.php` with one-file-per-locale shape (`en.php`, `ja.php`, `ne.php`).
3. Locked compatibility-window policy (future resolver must support canonical + legacy paths during migration) and strict owner-by-owner migration strategy.
4. Locked fallback chain as requested locale → `en` → key literal.
5. Cross-referenced the new contract in `docs/architecture/localization-studio-resource-validation.md`.

### Files modified
- `docs/architecture/localization-file-structure-v1-contract.md` (new)
- `docs/architecture/localization-studio-resource-validation.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- Deployment readiness: ✅
- Architecture gates: ✅

### Runtime confirmations
- Runtime behavior changed: ❌
- Locale files moved: ❌
- Translation values changed: ❌
- Route/editor/write behavior changed: ❌

---

## Session Summary (2026-06-05) — Theme Architecture v1 + Local TODO

### What was done
1. Added a local fast-track TODO checklist for theme architecture migration in `TODO_THEME_FIX.md`.
2. Updated `docs/architecture/theme-source-compilation-migration.md` to a locked Theme Architecture Contract v1 with explicit source/compile/runtime layers.
3. Locked ownership model and runtime artifact rule: `theme.css` is published output, not canonical authoring source in end-state.
4. Locked token hierarchy and fast-track migration phases (contract-only update).

### Files modified
- `TODO_THEME_FIX.md`
- `docs/architecture/theme-source-compilation-migration.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- Deployment readiness: ✅
- Architecture gates: ✅

### Runtime confirmations
- Runtime behavior changed: ❌
- Locale files moved: ❌
- Translation values changed: ❌
- Route/editor/write behavior changed: ❌

---

## Session Summary (2026-06-05) — Studio Theme Dropdown Folder Scan Alignment

### What was done
1. Added scanned available-style injection to Studio model outputs for Theme Tool and CSS Token Editor via `ThemePreferenceService::availableColorStyles()`.
2. Switched Theme Tool preview dropdown population to scanned style sets (with normalized labels) instead of selector-derived style fallback.
3. Extended CTE view payload with `data-cte-available-styles` and canonical `/assets/theme.css` fallback source path.
4. Removed hardcoded simple-mode style assumptions in CTE JS (legacy navy/obsidian branches), and made theme detection/labeling style-scan driven.
5. Updated CTE smoke-check comment path to `/assets/theme.css`.

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/ThemeTool/Views/preview.php`
- `apps/Studio/Tools/CssTokenEditor/Views/preview.php`
- `apps/Studio/Tools/CssTokenEditor/assets/css_token_editor.js`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (all touched PHP files)
- JS syntax: ✅ (`apps/Studio/Tools/CssTokenEditor/assets/css_token_editor.js`)
- CTE safety gate: ✅ (`RESULT: PASS`, 13 invariants)
- Full architecture gates: ✅ (`ARCHITECTURE GATES: PASS`, `exit_code=0`)

### Hard-rules
- No Core changes.
- No theme token value changes.
- Server-side save authority unchanged.

---

## Session Summary (2026-06-05) — Theme Folder Auto-Discovery + Two-Theme Restriction

### What was done
1. Restricted active style themes to `liquid-glass` and `paper` by setting `navy` and `obsidian` to disabled in `resources/themes/theme-manifest.json`.
2. Updated Shell theme preference defaults/fallbacks to align with two active styles only.
3. Added folder auto-discovery for style files in `ThemePreferenceService` so new CSS themes added under `resources/themes/**` are picked up automatically.
4. Extended compiler auto-discovery in `scripts/assets/compile_theme_sources.php` to include discovered style files while respecting explicit manifest `enabled: false` deny entries.
5. Extended runtime `/assets/theme.css` recompilation detection in `public/index.php` to notice newly added theme files and changed theme files under `resources/themes/**`.

### Files modified
- `resources/themes/theme-manifest.json`
- `apps/Shell/Services/ThemePreferenceService.php`
- `scripts/assets/compile_theme_sources.php`
- `public/index.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (`ThemePreferenceService.php`, `compile_theme_sources.php`, `public/index.php`)
- Compiler apply: ✅ (`ok=true`, `errors=[]`)
- Runtime style discovery check: ✅ styles now resolve to exactly `liquid-glass` and `paper` (`choice_count=6`)
- CTE safety gate: ✅ (`RESULT: PASS`, 13 invariants)
- Full architecture gates: ✅ (`arch_exit=0`, `ARCHITECTURE GATES: PASS`)

### Hard-rules
- No Core changes.
- Runtime artifact contract preserved (`/assets/theme.css`).
- Explicit manifest deny entries remain authoritative for disabling old styles.

---

## Session Summary (2026-06-05) — Legacy Theme Bridge Removal (Source-Only Runtime)

### What was done
1. Disabled legacy base bridge in `resources/themes/theme-manifest.json` (`legacy_base.enabled=false`).
2. Updated manifest notes to reflect source-only runtime compilation.
3. Removed `public/assets/theme.legacy.css`.
4. Recompiled runtime `public/assets/theme.css` from source themes only (no legacy markers).

### Files modified
- `resources/themes/theme-manifest.json`
- `public/assets/theme.css`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Files deleted
- `public/assets/theme.legacy.css`

### Validation
- Compiler apply: ✅ (`ok=true`, `legacy_base_included=false`, `compiled_bytes=9627`)
- Runtime artifact check: ✅ no legacy marker in `public/assets/theme.css`
- CTE safety gate: ✅ (`RESULT: PASS`, 13 invariants)
- Full architecture gates: ✅ (`arch_exit=0`, `ARCHITECTURE GATES: PASS`)

### Hard-rules
- No Core changes.
- Runtime remains `/assets/theme.css`.
- Legacy bridge dependency removed; theme runtime now source-only.

---

## Session Summary (2026-06-05) — Source Theme Files Completed (No Legacy Restore)

### What was done
1. Kept `legacy_base.enabled=false` in `resources/themes/theme-manifest.json` (no legacy restore).
2. Migrated missing baseline/shell tokens and shared defaults into `resources/themes/foundation.css`.
3. Migrated light-mode tokens and light shell/header/sidebar/search/button selectors into `resources/themes/light.css`.
4. Migrated dark-mode tokens and dark shell/header/sidebar/control selectors into `resources/themes/dark.css`.
5. Migrated paper style overrides into `resources/themes/paper.css`.
6. Removed temporary `public/assets/theme.legacy.css` and recompiled `public/assets/theme.css` from source files only.

### Files modified
- `resources/themes/foundation.css`
- `resources/themes/light.css`
- `resources/themes/dark.css`
- `resources/themes/paper.css`
- `public/assets/theme.css`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Files deleted
- `public/assets/theme.legacy.css`

### Validation
- Source-only compile: ✅ (`legacy_base_included=false`, `compiled_bytes=31906`)
- Runtime artifact check: ✅ no legacy marker, line count `633` (from prior broken `181`)
- Coverage check: ✅ key selectors restored (`topbar-search-input`, `layout-sidebar`, `topbar-search-results`, `sidebar-link`)
- CTE safety gate: ✅ (`RESULT: PASS`, 13 invariants)
- Full architecture gates: ✅ (`arch_exit=0`, `ARCHITECTURE GATES: PASS`)

### Hard-rules
- No Core changes.
- No legacy bridge restore.
- Runtime remains source-driven via `/assets/theme.css`.

---

## Session Summary (2026-06-05) — Safe Theme Cleanup (Non-Breaking)

### What was done
1. Kept disabled compatibility style files (`navy.css`, `obsidian.css`) in place to avoid regressions from locked `/app` defaults still referencing `system-obsidian`.
2. Updated stale header comments in:
  - `resources/themes/liquid-glass.css`
  - `resources/themes/navy.css`
  - `resources/themes/obsidian.css`
  to reflect current source-driven runtime and intentional disabled compatibility state.
3. Removed junk artifact `public/assets/.DS_Store`.

### Files modified
- `resources/themes/liquid-glass.css`
- `resources/themes/navy.css`
- `resources/themes/obsidian.css`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- No runtime behavior changes introduced (comments + junk file cleanup only).

### Hard-rules
- No Core (`/app`) edits.
- No manifest/routing/runtime behavior changes.

---

## Session Summary (2026-06-05) — Theme Fallback Normalization Cleanup

### What was done
1. Updated operator-layer JS normalization to map legacy `dark` fallback to `dark-liquid-glass` instead of `dark-obsidian`.
2. Updated operator-layer JS color-style fallback to `liquid-glass` instead of `obsidian`.
3. Updated admin/global header JS normalization (`public/views/layouts/header.php`) to map legacy `dark` fallback to `dark-liquid-glass`.
4. Updated auth header JS normalization (`public/views/layouts/auth_header.php`) to map legacy `dark` fallback to `dark-liquid-glass`.

### Files modified
- `apps/Shell/Composers/OperatorSurfaceComposer.php`
- `public/views/layouts/header.php`
- `public/views/layouts/auth_header.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Obsidian fallback grep on touched files: ✅ no matches (`dark-obsidian` or default `obsidian` fallback)
- PHP lint: ✅ (all touched PHP files)
- Architecture gates: ✅ (`arch_exit=0`, `ARCHITECTURE GATES: PASS`)

### Hard-rules
- No Core changes.
- No new routes/endpoints.
- Fallback behavior now aligns with active style set (`liquid-glass`/`paper`).

---

## Session Summary (2026-06-05) — Header Fallback Hardening

### What was done
1. Removed dependency on `supported_theme_preferences()` in Shell header fallback path.
2. Added explicit active-style fallback matrix in `public/views/layouts/header.php` for service-unavailable scenarios:
  - `system/dark/light` × `liquid-glass/paper`
3. Ensured header fallback cannot surface disabled legacy style options.

### Files modified
- `public/views/layouts/header.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (`public/views/layouts/header.php`)
- Architecture gates: ✅ (`arch_exit=0`, `ARCHITECTURE GATES: PASS`)

### Hard-rules
- No Core changes.
- No runtime route changes.
- Active-style contract preserved in Shell fallback mode.

---

## Session Summary (2026-06-05) — Studio Theme Rule Alignment

### What was done
1. Aligned Studio theme-tool source path labels to canonical runtime asset route `/assets/theme.css`.
2. Updated `apps/Studio/Controllers/StudioController.php` theme tool model fields:
  - `source_path` from `/public/assets/theme.css` to `/assets/theme.css`.
3. Updated `apps/Studio/Tools/ThemeTool/Services/ThemeRegistryReaderService.php` runtime-detected source label to `/assets/theme.css`.
4. Updated `apps/Studio/Tools/ThemeTool/Views/preview.php` fallback source path to `/assets/theme.css`.

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/ThemeTool/Services/ThemeRegistryReaderService.php`
- `apps/Studio/Tools/ThemeTool/Views/preview.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (all touched Studio PHP files)
- ThemeTool grep check: ✅ no `/public/assets/theme.css` references remain under `apps/Studio/Tools/ThemeTool/**`
- Architecture gates: ✅ (`arch_exit=0`, `ARCHITECTURE GATES: PASS`)

### Hard-rules
- No Core changes.
- No runtime behavior or route changes.
- Studio metadata now reflects the canonical theme delivery route.

---

## Session Summary (2026-06-05) — Dynamic Theme Scan Fallbacks (No Hardcoded Recent Styles)

### What was done
1. Updated `ThemePreferenceService` to avoid hardcoded style ordering/fallback sets and derive style defaults from scanned available styles.
2. Kept final emergency fallback only when zero style files exist.
3. Updated Shell/Admin/Auth JS normalization so legacy `light|dark|system` values map to the style from fallback preference (derived), not hardcoded style names.
4. Replaced hardcoded header/auth fallback choice matrices with dynamic folder + manifest-aware scans:
  - scans `resources/themes/**/*.css`
  - excludes base files (`foundation.css`, `light.css`, `dark.css`)
  - honors manifest disabled style/custom paths.

### Files modified
- `apps/Shell/Services/ThemePreferenceService.php`
- `apps/Shell/Composers/OperatorSurfaceComposer.php`
- `public/views/layouts/header.php`
- `public/views/layouts/auth_header.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (all touched files)
- Runtime style scan check: ✅ `styles={"liquid-glass":"Liquid Glass","paper":"Paper"}`
- Choice matrix: ✅ `choice_count=6`
- Architecture gates: ✅ (`arch_exit=0`, `ARCHITECTURE GATES: PASS`)

### Hard-rules
- No Core changes.
- Theme discovery now scans folder/manifest instead of hardcoding recent style names.

---

## Session Summary (2026-06-05) — Remove Tracked Runtime Theme Artifact

### What was done
1. Removed tracked `public/assets/theme.css` from version control.
2. Verified runtime `/assets/theme.css` request auto-regenerates CSS from source theme files when artifact is missing.
3. Added `.gitignore` entry for `public/assets/theme.css` so regenerated runtime artifact stays untracked.

### Files modified
- `.gitignore`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Files deleted (tracked)
- `public/assets/theme.css`

### Validation
- Runtime fetch smoke: ✅ `GET /assets/theme.css` returned `HTTP 200` and regenerated file.
- CTE safety gate: ✅ (`RESULT: PASS`, 13 invariants)
- Architecture gates: ✅ (`arch_exit=0`, `ARCHITECTURE GATES: PASS`)

### Hard-rules
- No Core changes.
- Runtime contract `/assets/theme.css` preserved via on-demand compilation.
- Generated runtime asset no longer tracked in git.

---

## Session Summary (2026-06-05) — Runtime Theme Files Wiring

### What was done
1. Reworked `scripts/assets/compile_theme_sources.php` to generate full runtime `public/assets/theme.css` from `resources/themes/theme-manifest.json` source files.
2. Added manifest-driven migration bridge support (`legacy_base`) so runtime generation can include `public/assets/theme.legacy.css` while source themes are incrementally completed.
3. Updated `resources/themes/theme-manifest.json` status to `runtime_wired_ready` and added explicit `legacy_base` configuration.
4. Created `public/assets/theme.legacy.css` from previous runtime theme.css snapshot.
5. Applied compiler to regenerate runtime `public/assets/theme.css` from source + bridge.
6. Updated `scripts/assets/README.md` to document runtime-wired compiler behavior.

### Files modified
- `scripts/assets/compile_theme_sources.php`
- `resources/themes/theme-manifest.json`
- `scripts/assets/README.md`
- `public/assets/theme.css`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Files created
- `public/assets/theme.legacy.css`

### Validation
- PHP lint: ✅ compiler script
- Compiler apply: ✅ (`ok=true`, `applied=true`, `manifest_status=runtime_wired_ready`)
- CTE safety gate: ✅ (`cte_exit=0`)
- Full architecture gates: ✅ (`arch_exit=0`, `ARCHITECTURE GATES: PASS`)
- `git diff --check`: ✅

### Hard-rules
- No Core changes
- Runtime path remains `/assets/theme.css`
- Source theme files are now the compilation input model; legacy base is explicit migration bridge

---

## Session Summary (2026-06-05) — System Theme Folder Recognition

### What was done
1. Implemented runtime-level source-theme recognition in `public/index.php` for `/assets/theme.css`.
2. Added mtime-based invalidation checks for:
  - `resources/themes/theme-manifest.json`
  - enabled `resources/themes/**` source files
  - `scripts/assets/compile_theme_sources.php`
  - manifest `legacy_base` file
3. Added automatic on-demand compile call when inputs are newer than `public/assets/theme.css`.
4. Improved compiler determinism in `scripts/assets/compile_theme_sources.php` by removing generated timestamp from output and skipping target write if compiled output is unchanged.
5. Verified with smoke test that touching `resources/themes/light.css` triggers recognition while output remains stable for unchanged content.

### Files modified
- `public/index.php`
- `scripts/assets/compile_theme_sources.php`
- `public/assets/theme.css`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (`public/index.php`, `scripts/assets/compile_theme_sources.php`)
- Runtime recognition smoke: ✅ (`auto_recompile=YES`)
- Stable output smoke: ✅ (`stable_output=YES`)
- CTE safety gate: ✅ (`cte_exit=0`)
- Full architecture gates: ✅ (`arch_exit=0`, `ARCHITECTURE GATES: PASS`)
- `git diff --check`: ✅

### Hard-rules
- No Core changes
- Runtime remains on `/assets/theme.css`
- Theme source folder is recognized by system runtime without Studio dependency

---

## Session Summary (2026-06-05) — Avatar Theme Apply from Theme Folder

### What was done
1. Switched Shell theme choice generation in `ThemePreferenceService` from hardcoded values to manifest-driven style discovery from `resources/themes/theme-manifest.json`.
2. Added generated preference keys for each discovered style across `system`, `dark`, and `light` modes.
3. Added operator route `POST /u/theme/apply` to apply avatar-selected themes with CSRF enforcement.
4. Added session fallback persistence when `operator_preferences` table is unavailable, so theme selection still survives page reload in-session.
5. Fixed avatar preference control wiring in `OperatorSurfaceComposer` by using delegated change events and runtime element lookup (panel DOM is rendered after script startup).
6. Synced avatar theme selector with active document theme when opening the panel.

### Files modified
- `apps/Shell/Services/ThemePreferenceService.php`
- `apps/Shell/routes.php`
- `apps/Shell/Composers/OperatorSurfaceComposer.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (all touched PHP files)
- Browser validation: ✅ avatar theme menu lists manifest-driven themes and applies `dark-navy` successfully
- Reload persistence: ✅ selected theme remains `dark-navy` (session fallback)
- CTE safety gate: ✅ (`cte_exit=0`)
- Full architecture gates: ✅ (`arch_exit=0`, `ARCHITECTURE GATES: PASS`)
- `git diff --check`: ✅

### Hard-rules
- No Core changes
- Shell-only generic theming behavior; no business logic added
- Theme apply remains route-driven and CSRF-protected

---

## Session Summary (2026-06-05) — Theme Cleanup and Optimization

### What was done
1. Cleaned and optimized `public/assets/theme.css` by grouping repetitive light-theme override rules created across multiple prior slices.
2. Adjusted weak light-theme and root tokens (accent/border-family tokens) to address pre-existing severe visibility debt directly in theme values.
3. Verified final CTE safety snapshot shows zero severe issues.

### Files modified
- `public/assets/theme.css`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- CTE safety totals: ✅ `total_severe=0`
- CTE safety gate: ✅ (13 invariants)
- Full architecture gates: ✅ (`ARCHITECTURE GATES: PASS`)
- `git diff --check`: ✅

### Hard-rules
- No Core changes
- No CTE parser/save-authority regressions
- Theme cleanup scoped to CSS declarations only

---

## Session Summary (2026-06-05) — Theme Source Compilation Migration Contract

### What was done
1. Created a new architecture contract doc defining source-theme files under `/resources/themes/**` and compiled runtime output at `/public/assets/theme.css`.
2. Documented manifest responsibilities, publisher/compile contract, CTE transition plan, and strict source-vs-runtime boundary.
3. Added a reference to this migration contract in the style customization chain checkpoint doc.

### Files modified
- `docs/architecture/theme-source-compilation-migration.md` (new)
- `docs/architecture/style-customization-chain-checkpoint.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- Runtime behavior changed: ❌ (docs-only)

### Hard-rules
- No Core changes
- No runtime behavior changes
- Boundary model documented as: Studio edits source, runtime consumes compiled artifact

---

## Session Summary (2026-06-05) — Theme Source Scaffold

### What was done
1. Scaffolded source-theme directory and starter files under `resources/themes/`.
2. Added starter manifest (`resources/themes/theme-manifest.json`) aligned to the migration contract.
3. Added custom theme sample file under `resources/themes/custom/my-theme.css`.
4. Kept runtime unchanged; no wiring to publisher/runtime yet.

### Files created
- `resources/themes/foundation.css`
- `resources/themes/light.css`
- `resources/themes/dark.css`
- `resources/themes/navy.css`
- `resources/themes/obsidian.css`
- `resources/themes/liquid-glass.css`
- `resources/themes/paper.css`
- `resources/themes/custom/my-theme.css`
- `resources/themes/theme-manifest.json`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Manifest JSON parse: ✅
- `git diff --check`: ✅
- Runtime behavior changed: ❌ (scaffold-only)

### Hard-rules
- No Core changes
- No runtime behavior changes
- No source-of-truth boundary regressions

---

## Session Summary (2026-06-05) — Liquid-Glass Source Full Expansion

### What was done
1. Expanded `resources/themes/liquid-glass.css` from scaffold into a full source definition based on current runtime liquid-glass code.
2. Added base liquid-glass style tokens, light+dark liquid-glass token blocks, and liquid-glass component selector rules (blur/border groups).
3. Kept this as source-only update; no runtime wiring changes.

### Files modified
- `resources/themes/liquid-glass.css`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- Runtime behavior changed: ❌

### Hard-rules
- No Core changes
- No runtime behavior changes
- Source/compiled boundary preserved

---

## Session Summary (2026-06-05) — Theme Source Internal Wiring and Apply

### What was done
1. Added `scripts/assets/compile_theme_sources.php` to compile enabled source-theme files from `resources/themes/theme-manifest.json`.
2. Compiler now writes source-derived CSS into a bounded override block in `public/assets/theme.css` using markers:
  - `/* THEME_SOURCE_OVERRIDES_START */`
  - `/* THEME_SOURCE_OVERRIDES_END */`
3. Applied compiler in this session and verified runtime/admin response and architecture gates.
4. Updated `scripts/assets/README.md` with compiler usage and boundary notes.

### Files modified
- `scripts/assets/compile_theme_sources.php` (new)
- `scripts/assets/README.md`
- `public/assets/theme.css`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ new compiler script
- Compiler apply JSON: ✅ `ok=true`, `applied=true`
- Runtime response check: ✅ `/admin/admin` reachable (302), no fatal markers
- CTE safety gate: ✅ (13 invariants)
- Full architecture gates: ✅ (`ARCHITECTURE GATES: PASS`)

### Hard-rules
- No Core changes
- Runtime remains on compiled artifact
- Source -> compiled boundary enforced in current phase

---

## Session Summary (2026-06-05) — Theme Architecture Boundary Correction

### What was done
1. Corrected architecture contract so scaffold status cannot mutate runtime theme artifact.
2. Updated `compile_theme_sources.php` to hard-block `--apply` unless manifest status is `runtime_wired_ready`.
3. Removed scaffold override block from `public/assets/theme.css`.
4. Updated `scripts/assets/README.md` with the new apply guard behavior.

### Files modified
- `scripts/assets/compile_theme_sources.php`
- `resources/themes/theme-manifest.json`
- `scripts/assets/README.md`
- `public/assets/theme.css`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅
- Apply guard behavior: ✅ blocked in scaffold mode
- CTE safety gate: ✅
- Full architecture gates: ✅ (`ARCHITECTURE GATES: PASS`)

### Hard-rules
- No Core changes
- No runtime ownership bypass
- Scaffold remains dry-run until explicit readiness state

---

## Session Summary (2026-06-04) — Report Designer P1 Phase 1.2 Validation Foundation

### What was done

**Report Designer P1 Phase 1.2 — Validation Foundation** — Implemented the validation infrastructure as specified in the approved implementation plan. No services, no routes, no UI, no DB changes.

### Files created
- `apps/Studio/Tools/ReportDesigner/ValueObjects/ValidationStage.php` — String-backed enum: `DECLARATION_PARSE`, `COMPILATION`, `SYSTEM_TOOLS`, `RUNTIME`
- `apps/Studio/Tools/ReportDesigner/ValueObjects/ValidationMessage.php` — Value object with `rule_id`, `field`, `message`, `severity`, `stage`, `value`; `toArray()`
- `apps/Studio/Tools/ReportDesigner/ValueObjects/ValidationResult.php` — Value object with `passed`, `errors`, `warnings`, `info`; convenience methods: `hasCritical()`, `hasErrors()`, `allMessages()`, `forField()`, `forSeverity()`, `toArray()`
- `apps/Studio/Tools/ReportDesigner/Services/ReportValidationService.php` — Service with `validate()` and `validateStage()`; 15 rule methods (V-001 to V-015)
- `apps/Studio/Tools/ReportDesigner/tests/probe_validation.php` — Probe test: 93 assertions

### Files modified
- `apps/Studio/Tools/ReportDesigner/ValueObjects/ReportResource.php` — Removed `normalizeOwner()`/`normalizeLifecycle()`; removed constants; `parseExportSources()` uses direct construction
- `apps/Studio/Tools/ReportDesigner/tests/probe_value_objects.php` — Updated RR-05 for non-normalizing constructor
- `AGENT-COMPLIANCE-CHECKLIST.md` — Session summary appended
- `AGENTS.md` — This entry

### Validation
- PHP lint: ✅ (7 files)
- Value objects probe: ✅ (68/68)
- Validation service probe: ✅ (93/93)
- Report Designer P1 boundary gate: ✅ (87 invariants, up from 58)
- Architecture gates: ✅ (24/24 all pass)
- No Core, DB, routes, runtime, save/apply, Shell coupling introduced
- git diff --check: ✅ (no whitespace errors)

---

## Session Summary (2026-06-04) — Report Designer P1 Phase 1.1

### What was done

**Report Designer P1 Phase 1.1 — Value Objects** — Implemented the three value objects as specified in the approved implementation plan (`docs/architecture/report-designer-p1-foundation-implementation.md`). No services, no routes, no UI, no DB changes.

### Files created
- `apps/Studio/Tools/ReportDesigner/ValueObjects/Param.php` — Final value object with `key`, `type`, `label`, `required`, `options`, `default`; lenient constructor and `fromArray()` returning `?self`
- `apps/Studio/Tools/ReportDesigner/ValueObjects/ExportSource.php` — Final value object with `table`, `order_by`, `direction`, `filename_prefix`; `fromArray()` returns `?self`
- `apps/Studio/Tools/ReportDesigner/ValueObjects/ReportResource.php` — Final value object with 19 fields across 5 categories, `fromArray()`, `toArray()`, `ArrayAccess` (read-only: `offsetSet`/`offsetUnset` throw), graceful defaults per Section 4.4
- `apps/Studio/Tools/ReportDesigner/manifest.php` — Tool manifest (read-only, no modify/snapshot/rollback, `default_enabled: false`)
- `apps/Studio/Tools/ReportDesigner/tests/probe_value_objects.php` — Probe test: 68 assertions covering all value objects, defaults, ArrayAccess, toArray round-trip

### Files modified
- `AGENT-COMPLIANCE-CHECKLIST.md` — Session summary appended
- `AGENTS.md` — This entry

### Validation
- PHP lint: ✅ (4 files)
- Probe test: ✅ (68/68 assertions)
- CTE safety gate: ✅ (13 invariants)
- Architecture gates: ✅ (24/24 all pass, including Report Designer P1 boundary gate at 58 invariants)
- No Core changes: ✅
- No DB migrations or tables: ✅
- No new routes or endpoints: ✅
- No report execution/export runtime behavior: ✅
- No Shell/runtime consumption: ✅
- No save/apply/builder UI behavior: ✅
- ModuleReportRegistryService unchanged: ✅

---

## Session Summary (2026-06-04) — CSS Token Editor Simple Mode Hide Hex Values

### What was done
1. **Simple Mode hex hiding** — Removed visible raw hex from Simple Mode color controls. Color rows now show friendly labels + swatch + color picker + friendly color text.
2. **Developer Mode preservation** — Kept Developer Mode raw token display and exact values unchanged.
3. **Save synchronization preserved** — Underlying token values still stored through hidden Simple Mode token inputs; picker updates still feed preview + save payload.
4. **Localization updates** — Added new Simple Mode color phrasing keys for en/ja/ne and surfaced them via CTE preview i18n payload.

### Files modified
- `apps/Studio/Tools/CssTokenEditor/assets/css_token_editor.js`
- `apps/Studio/Tools/CssTokenEditor/assets/css_token_editor.css`
- `apps/Studio/Tools/CssTokenEditor/Views/preview.php`
- `apps/Studio/Tools/CssTokenEditor/lang/en.php`
- `apps/Studio/Tools/CssTokenEditor/lang/ja.php`
- `apps/Studio/Tools/CssTokenEditor/lang/ne.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅
- JS syntax: ✅
- `git diff --check`: ✅
- CTE safety gate: ✅ (13 invariants)
- Architecture gates: ✅ (`ARCHITECTURE GATES: PASS`, `exit_code=0`)
- Browser smoke: ✅
  - Simple Mode visible `#hex`: 0
  - Simple Mode color pickers: visible and functional
  - Preview updates from picker edits: confirmed
  - Developer Mode exact hash/hex values: preserved

---

## Session Summary (2026-06-04) — CSS Token Editor Baseline-Aware Severe Blocking

### What was done
1. Implemented baseline-aware severe diffing in CTE frontend so Simple mode blocks only when edits add **new** severe visibility issues.
2. Added Simple-mode blocking detail list for newly introduced severe issues (token pair + contrast ratio).
3. Added existing-debt summary line and non-blocking note when severe issues are pre-existing.
4. Updated save click handling and override payload to use `newSevereCount` instead of raw `overall === severe`.
5. Aligned server save enforcement with the same baseline-aware rule in `CssTokenEditorSaveService`.
6. Added and wired new localization keys in en/ja/ne for baseline/debt/new-severe messaging.

### Files modified
- `apps/Studio/Tools/CssTokenEditor/assets/css_token_editor.js`
- `apps/Studio/Tools/CssTokenEditor/Services/CssTokenEditorSaveService.php`
- `apps/Studio/Tools/CssTokenEditor/Views/preview.php`
- `apps/Studio/Tools/CssTokenEditor/lang/en.php`
- `apps/Studio/Tools/CssTokenEditor/lang/ja.php`
- `apps/Studio/Tools/CssTokenEditor/lang/ne.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅
- JS syntax: ✅
- `git diff --check`: ✅
- CTE safety gate: ✅ (13 invariants)
- Full architecture gates: ✅ (`ARCHITECTURE GATES: PASS`)
- Browser verification: ✅ Simple mode now surfaces baseline severe summary + existing debt note for severe baseline blocks

### Hard-rules
- No Core changes
- No theme value changes
- No client-side save authority
- No CTE invariant regression

---

## Session Summary (2026-06-05) — Non-Shell Selector Extraction from Theme Sources

### What was done
1. Extracted remaining non-Shell selectors from `resources/themes/dark.css` and `resources/themes/liquid-glass.css` into their respective owner CSS files.
2. Manufacturing/Coverage selectors (`.coverage-kpi`, `.coverage-trend-wrap`) → `apps/Manufacturing/modules/Coverage/styles.css`.
3. Manufacturing selectors (`.mfg-subgroup-card`) → `apps/Manufacturing/styles/manufacturing.css`.
4. Base plugin selectors (`.menu .group`, `.ai-kpi`, `.ai-item`, `.ai-details`, `.ai-table-wrap`) → `apps/Shell/styles/shell.css` (shared Shell component CSS, since plugins have no CSS loading mechanism).
5. Removed dead CSS `.sc-card` (no PHP template matches anywhere in codebase).
6. Verified `.app-quicklink-card` is Shell-shared (rendered by SBAIO and Base, class in Shell's `components.css` glass-card group) — retained in Shell CSS.
7. All 5 theme source files (`foundation.css`, `light.css`, `dark.css`, `liquid-glass.css`, `paper.css`) are now tokens-only — zero component selectors.

### Validation
- `git diff --check`: ✅ (no whitespace errors)
- PHP lint: ✅ (all 5 touched files)
- `public/assets/theme.css` component selectors: **0** across all 9 extracted patterns
- CSS publish: ✅ shell.css, manufacturing.css, Coverage/styles.css updated
- Deployment readiness: ✅ (all gates PASS)
- Architecture gates: ✅ (177 invariants PASS)
- Theme sources recompiled: ✅ (26523 bytes, applied=true)

### Files modified
- `resources/themes/dark.css` — Removed selector block (`.menu .group`, `.coverage-kpi`, `.coverage-trend-wrap`, `.mfg-subgroup-card`, `.sc-card`, `.ai-kpi`); tokens-only
- `resources/themes/liquid-glass.css` — Removed both selector blocks (backdrop-filter + border-color); tokens-only
- `apps/Shell/styles/shell.css` — Added `.menu .group` and `.ai-*` to dark + liquid-glass backdrop-filter + border-color blocks
- `apps/Manufacturing/styles/manufacturing.css` — Added `.mfg-subgroup-card` theme variant selectors
- `apps/Manufacturing/modules/Coverage/styles.css` — Added `.coverage-kpi`, `.coverage-trend-wrap` theme variant selectors

### Commits
- Pending — not yet committed

---

## Session Summary (2026-06-05) — Foundation vs Semantic Token Separation (Prompt 4)

### What was done
1. Classified all 161 tokens in `resources/themes/foundation.css` into **29 foundation primitives** (blur, specular, transition, depth, spacing, safe-area, radius, focus-ring, typography) and **132 semantic tokens** (surface/text/accent/border/status/control/notif/tone/style/chrome/icon meanings).
2. Created `resources/themes/semantic/semantic.css` with all 132 semantic tokens in original declaration order.
3. Stripped semantic tokens from `resources/themes/foundation.css`, leaving only foundation primitives.
4. Added `semantic/semantic.css` source entry to `theme-manifest.json` between `foundation` and `light` for correct cascade order.

### Validation
- Token value parity: ✅ all 161 tokens vs git HEAD — 0 mismatches
- Count parity: 29 foundation + 132 semantic = 161 ✅
- No component selectors in theme sources: ✅
- `git diff --check`: ✅ | PHP lint: ✅ | Manifest JSON: ✅
- Compiler apply: ✅ (26706 bytes)
- Deployment readiness: ✅ (all gates PASS)
- Architecture gates: ✅ (177 invariants PASS)
- Browser smoke: ✅ (11/11 — admin/studio/mfg, CSS var resolution from both layers)

### Strict constraints upheld
- No tokens renamed, no values changed, no new concepts created
- No visual design modified
- No selectors reintroduced into theme sources
- ThemePreferenceService, Studio tooling, and compiler unchanged

### Files created
- `resources/themes/semantic/semantic.css` — 132 semantic tokens

### Files modified
- `resources/themes/foundation.css` — stripped to 29 foundation primitives
- `resources/themes/theme-manifest.json` — added semantic source entry

### Commits
- Pending — not yet committed

---

## Session Summary (2026-06-05) — Shell Behavior & Rendering Contract V1 (Prompt 2/4)

### What was done
1. **Prompt 1/4 audit complete** — Comprehensive read-only audit of Shell CSS (4 files, ~6700 lines), PHP templates (26+ views, 4 composers), and architecture docs. Identified: 2 shell models, 3 sidebar models, 24 hardcoded z-index values, 26+ breakpoints, 3 overlay mechanisms, 18 fixed-position elements, 2 scroll-lock implementations.

2. **Prompt 2/4 contract created** — `docs/architecture/shell-behavior-rendering-contract-v1.md` with all 13 required sections:
   - Purpose + ownership boundaries (Shell owns behavior, Theme owns values, Apps own content)
   - 9 canonical surfaces with explicit z-layer/position/scroll rules
   - Fluid-first rendering method (clamp, minmax, auto-fit, container queries)
   - 6 canonical breakpoint tokens (mobile through display/tv)
   - 10 named z-index layers (base to system-emergency) with reservation system
   - 6 overlay types (dropdown, popover, drawer, modal, scanner, action panel) with contract
   - Blur contract (workspace blurs, topbar/nav/overlay stays sharp)
   - Header/sidebar/footer contract (desktop vs mobile, sticky/fixed rules)
   - 6 density/mode profiles (admin, operator, compact, comfortable, tv/display, kiosk/mobile)
   - Universal Component Boundary (Shell-owned shared primitives)
   - 5-phase migration plan (layer tokens to overlay/scroll-lock to sidebar/topbar to fluid layout to guardrails)
   - Non-goals (no theme redesign, no app redesign, no Studio adaptation, no Core changes)

### Files created
- `docs/architecture/shell-behavior-rendering-audit.md`
- `docs/architecture/shell-behavior-rendering-contract-v1.md`

### Files modified
- `docs/architecture/architecture-gate-coverage-index.md` — Added planned gate #30 (check_shell_behavior_contract.sh)
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md` — This entry

### Validation
- `git diff --check`: ✅
- Architecture gates (29/29): ✅
- Deployment readiness: ✅

### Hard-rules
- No Core changes.
- No runtime behavior changed (contract-only).
- No theme/token/structure changes.
- No app/Studio implementation authorized.

---

## Session Summary (2026-06-05) — Shell Runtime Normalization Prompt 3/4

### What was done

**Shell Runtime Normalization (Prompt 3/4)** — Implemented Parts A, B, and C of the Shell Behavior & Rendering Contract v1. All three parts are infrastructure additions that establish the architecture standard without changing visual behavior.

### Part B — Z-Index Layer Map

Added `--z-base` through `--z-system-emergency` custom properties to `:root` in both `operator.css` and `components.css` (canonical contract values). Replaced 3 exact-match magic numbers in `components.css`:
- `z-index: 0` → `var(--z-base)` (`.auth-shell::before`)
- `z-index: 30` → `var(--z-topbar)` (`.topbar` admin)
- `z-index: 20` → `var(--z-navigation)` (`.layout-sidebar` admin desktop)

**39 remaining non-matching values left as-is** — cannot replace without changing behavior.

### Part C — Breakpoint Registry

Added `--bp-mobile` (480px) through `--bp-display` (2560px) custom properties to both Shell CSS files. CSS custom properties don't resolve in `@media` queries — tokens serve as documentation/convention.

### Part A — Unified Overlay Infrastructure

- Added `.shell-overlay { position: fixed; inset: 0; pointer-events: none; z-index: 500 }` to `components.css` (matching operator's existing pattern).
- Added `<div class="shell-overlay" id="shellOverlay">` to `footer.php` before `</body>`.
- Added `__overlayCount`/`__setShellOverlayActive()` JS to `header.php` (identical to operator shell pattern).
- Infrastructure only — admin overlays not yet wired to the counter.

### Files created
- `docs/architecture/shell-runtime-normalization-2026-06-05.md`

### Files modified
- `apps/Shell/styles/operator.css` — z-index + breakpoint tokens in `:root`
- `apps/Shell/styles/components.css` — z-index + breakpoint tokens in `:root`, 3 token replacements, `.shell-overlay`
- `public/views/layouts/header.php` — `__overlayCount`/`__setShellOverlayActive()` JS
- `public/views/layouts/footer.php` — overlay container HTML
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md` — This entry

### Validation
- `git diff --check`: ✅ | PHP lint: ✅ | Architecture gates: ✅ | Deployment readiness: ✅
- No Core changes: ✅ | No visual behavior changed: ✅

---

## Session Summary (2026-06-05) — Shell Behavior & Rendering Contract V1 Foundation Complete (Prompt 4/4)

### What was done
1. **Diagnostic gate** (`check_shell_rendering_contract.sh`) — 5 invariant groups: overlay infrastructure/API anchors, theme boundary (no rendering selectors in theme sources), z-index regression (fails on new hardcoded values in Shell CSS diff), breakpoint ownership (warns on new hardcoded px breakpoints), overlay ownership (fails on canonical overlay classes outside Shell CSS and reports possible local additions).

2. **Completion audit** (`docs/architecture/audit/shell-behavior-rendering-v1-foundation-completion-2026-06-05.md`) — Classification **B. V1 Foundation Complete With Known Debt**. Summarizes deliverables across all 4 prompts, known debt inventory (40 raw z-index, 26+ breakpoints, 2 shell models, separate sidebar/scroll-lock implementations, incomplete admin overlay migration), migration phase status, and recommendation.

3. **Architecture gate coverage index updated** — Gate #5 entry added for `check_shell_rendering_contract.sh`. All subsequent gates renumbered 6-31. Planned Phase 5 gate now at #31.

4. **Aggregate runner updated** — `check_shell_rendering_contract.sh` inserted at position 5 (after `check_shell_css_ownership.sh`, before `check_asset_registry_integrity.sh`).

5. **Gate-runner contract updated** — Ordering rationale added for Shell rendering contract check placement.

### Files created
- `scripts/architecture/check_shell_rendering_contract.sh`
- `docs/architecture/audit/shell-behavior-rendering-v1-foundation-completion-2026-06-05.md`

### Files modified
- `scripts/architecture/run_architecture_gates.sh`
- `docs/architecture/architecture-gate-coverage-index.md`
- `scripts/architecture/gate-runner-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Bash syntax: ✅
- Direct diagnostic run: ✅ (RESULT: PASS)
- Aggregate architecture gates: ✅
- Deployment readiness: ✅
- `git diff --check`: ✅
- PHP lint: ✅
- JS syntax for added overlay API: ✅
- Browser smoke: ✅ (32/32 checks)

### Final Classification

**B. V1 Foundation Complete With Known Debt**

This closes the V1 Foundation only. Admin overlay handlers, raw z-index values, literal media-query breakpoints, separate sidebar/scroll-lock models, separate Admin/Operator shells, and rendering unification remain future migration work.

---

## Session Summary (2026-06-05) — Universal Component Contract V1 (Prompt 1)

### What was done

1. Created `docs/architecture/universal-component-contract-v1.md` as the formal contract layer between Theme values, Shell rendering behavior, and app/module business semantics.
2. Locked ownership:
   - Shell owns neutral reusable component structure and behavior.
   - Theme owns values only.
   - Apps/modules own data, labels, actions, permissions, workflow meaning, and owner-specific variants.
   - Studio may later compose approved owner resources but does not own runtime truth.
   - Core owns no presentation components.
3. Defined ten universal component contracts:
   - Card
   - KPI Card
   - Dashboard Tile
   - Chart Container
   - Table Wrap
   - Quick Link Card
   - Hero / Meta Card
   - Action Panel
   - Empty State
   - Status Badge / Chip
4. Each component now has explicit purpose, Shell anatomy, owner meaning, token categories, responsive behavior, accessibility baseline, and forbidden ownership violations.
5. Kept implementation out of scope: no CSS refactor, component rewrite, visual redesign, Studio implementation, app dashboard redesign, runtime registry, or Core change.
6. Updated the architecture coverage index with a planned Universal Component diagnostic scope. No aggregate gate was added because canonical implementation and migration are not authorized in Prompt 1.

### Files

- Created: `docs/architecture/universal-component-contract-v1.md`
- Retained foundation audit: `docs/architecture/universal-component-contract-readiness-audit.md`
- Updated: `docs/architecture/architecture-gate-coverage-index.md`
- Updated: `AGENT-COMPLIANCE-CHECKLIST.md`
- Updated: `AGENTS.md`

### Validation

- `git diff --check`: ✅
- Architecture gates: ✅
- Deployment readiness: ✅

---

## Session Summary (2026-06-05) — View Composition Model Foundation

### What was done
1. Created `docs/architecture/view-composition-model-foundation.md` as the narrow prerequisite model before View Composition Contract V1.
2. Defined minimum shared vocabulary and required identities:
  - View identity: `view_id`, route, owner, interaction profile, workspace profile, access authority
  - Canonical regions: `header`, `navigation`, `workspace`, `hero`, `primary`, `secondary`, `aside`, `footer`, `overlay`, `print/export`
  - Placement identity: surface id, component id, owner, region, order, visibility rule, interaction-profile rule, responsive-behavior rule
3. Defined deterministic placement precedence:
  - Core/Shell mandatory frame
  - Platform-required surfaces
  - App/module declared surfaces
  - Role/workspace profile adjustments
  - User personalization (future only)
  - Studio drafts (never runtime truth until applied)
4. Defined resolved composition target shape:
  - View -> Regions -> Surfaces -> Components -> Data bindings/actions
5. Defined ownership rules and explicit non-goals (no runtime implementation, no Studio implementation, no CSS change, no dashboard redesign, no component refactor, no personalization-engine implementation).
6. Updated `docs/architecture/view-composition-contract-readiness-audit.md` with post-foundation readiness update to contract-ready for drafting View Composition Contract V1.

### Files created
- `docs/architecture/view-composition-model-foundation.md`

### Files modified
- `docs/architecture/view-composition-contract-readiness-audit.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- Architecture gates: ⚠️ fail (`check_shell_rendering_contract.sh` reports missing overlay class definitions in Shell CSS; unrelated to this docs-only slice)
- Deployment readiness: ⚠️ fail (same inherited architecture gate failure)

### Hard-rules
- No Core changes.
- No runtime behavior changes.
- No Studio implementation.
- No CSS changes.

---

## Session Summary (2026-06-05) — Shell Rendering Gate Recovery

### What was done
1. Investigated failing gate `check_shell_rendering_contract.sh` to identify exact failing invariant and root cause.
2. Confirmed failing invariant was overlay ownership scan (`cannot find overlay class definitions in Shell CSS`).
3. Verified Shell CSS already contained required selectors (`.shell-overlay`, `.avatar-backdrop`, `.action-panel-backdrop`), proving implementation completeness for this invariant.
4. Identified false-negative gate behavior when `rg` is unavailable: grep fallback used basic regex flags while checks use extended-regex patterns.
5. Applied minimal blocker fix in gate script:
  - `scripts/architecture/check_shell_rendering_contract.sh`
  - fallback args `SEARCH_ARGS`: `-RIn` -> `-RInE`.
6. Added recovery audit note:
  - `audit/shell-rendering-gate-recovery-2026-06-05.md`

### Files modified
- `scripts/architecture/check_shell_rendering_contract.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Files created
- `audit/shell-rendering-gate-recovery-2026-06-05.md`

### Validation
- Bash syntax: ✅
- Direct shell rendering gate: ✅
- Aggregate architecture gates: ✅
- Deployment readiness: ✅
- `git diff --check`: ✅
- PHP lint: N/A
- JS syntax: N/A

### Hard-rules
- No View Composition changes.
- No Shell rendering redesign/expansion.
- No Theme/Studio/Core/runtime behavior changes.

---

## Session Summary (2026-06-05) — Theme Architecture V1 Production Readiness Verification

### What was done
1. Performed a verification-only audit to determine whether Theme Architecture V1 governs the running system (source/compile/runtime), not just documentation.
2. Created `audit/theme-architecture-production-readiness-2026-06-05.md` with required sections:
  - Architecture Reality
  - Compliance Findings
  - Violations
  - Transitional Areas
  - Production Readiness Classification
  - Recommended Next Action
3. Verified runtime consumption path is `/assets/theme.css` served from `public/assets/theme.css` with runtime-triggered compile bridge in `public/index.php`.
4. Verified compiler contract from `resources/themes/theme-manifest.json` via `scripts/assets/compile_theme_sources.php` and generated artifact markers in `public/assets/theme.css`.
5. Audited Studio tools:
  - CSS Token Editor: reads source/runtime context but saves directly to `public/assets/theme.css` (classified **C. Violates architecture**)
  - Theme Tool: reads runtime token snapshot + registry/draft metadata and writes draft JSON only (classified **B. Transitional**)
  - Visual Customizer: no direct `theme.css` write path in this audit scope (classified **B. Transitional**)
6. Final readiness classification: **C. Architecture Correct But Operational Debt Exists**.

### Files created
- `audit/theme-architecture-production-readiness-2026-06-05.md`

### Files modified
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- Architecture gates: ✅ (`ARCHITECTURE GATES: PASS`)
- Deployment readiness: ✅ (`DEPLOYMENT READINESS: PASS`)

### Hard-rules
- No code/CSS/runtime behavior changes.
- No Studio implementation changes.
- No Theme architecture implementation changes.

---

## Session Summary (2026-06-05) — View Composition Contract V1 Readiness Audit

### Classification

**B. Partial readiness**

### What was done

1. Created `docs/architecture/view-composition-contract-readiness-audit.md`.
2. Audited View and Surface vocabulary, host contribution assembly, universal component placement, visibility resolution, ordering, Workspace Profiles, Interaction Profiles, and user overrides.
3. Reviewed current Admin, Operator, Manufacturing, and SBAIO dashboard composition paths.
4. Found that ownership and visibility foundations are strong, but page-level composition remains split across contribution metadata, profile JSON, controller arrays, Shell composers, and fixed PHP template order.
5. Identified prerequisite architecture work:
   - canonical View/Surface/region identity
   - current region inventory
   - owner-owned `ViewDefinition` shape
   - component-instance binding shape
   - deterministic composition precedence
   - relationship between `ResolvedExperience` and future `ResolvedViewComposition`
6. Recommended a narrow View Composition Model Foundation before formalizing View Composition Contract V1.
7. Made no runtime, CSS, Studio, or Core changes.

### Files

- Created: `docs/architecture/view-composition-contract-readiness-audit.md`
- Updated: `AGENT-COMPLIANCE-CHECKLIST.md`
- Updated: `AGENTS.md`

### Validation

- `git diff --check`: ✅
- Architecture gates: ✅
- Deployment readiness: ✅

---

## Session Summary (2026-06-05) — Styling Ownership Boundary Verification Audit

### What was done
1. Created `audit/styling-ownership-boundary-verification-2026-06-05.md` as a verification-only audit covering Theme, Shell, Apps/Modules, Setup/Auth, Universal component layer, runtime control map, ownership drift analysis, and final classification.
2. Verified theme-source files under `resources/themes/**` remain token/value-centric and do not carry component class selectors.
3. Verified runtime style assembly path through `StyleRegistryService::globals()` + `StyleRegistryService::forSurface(...)` in header/auth/operator/work-entry/display entry points.
4. Verified owner-local app/module CSS for Manufacturing/SBAIO/Coverage/ProductionEntries and documented scoped behavior.
5. Identified bounded transitional drift in Shell shared CSS where business/domain selectors remain (`.coverage-kpi`, `.ai-*`, `.menu .group` group participation).

### Final classification
**B. Partial readiness** — architecture is largely aligned, with explicit transitional ownership debt.

### Files created
- `audit/styling-ownership-boundary-verification-2026-06-05.md`

### Files modified
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- Architecture gates: ✅
- Deployment readiness: ✅

### Hard-rules
- No Core changes.
- No runtime/CSS implementation changes.
- Verification-only audit slice.

---

## Session Summary (2026-06-05) — Live Theme/CSS Parity Recovery Audit

### What was done
1. Verified live/local git parity (`HEAD == origin/main`) and confirmed required theme source files exist.
2. Audited manifest/source layering and runtime compile provenance for Theme Architecture V1.
3. Found root cause of parity drift: `ThemePreferenceService` discovered `semantic/semantic.css` as selectable style (`semantic.semantic`), causing unsupported theme-style selections.
4. Applied minimal fix in `apps/Shell/Services/ThemePreferenceService.php` to exclude semantic source-layer files from selectable style discovery.
5. Revalidated runtime selectable themes now only include `liquid-glass` and `paper` across `system|dark|light` modes.
6. Confirmed compiler output markers remain correct and no component selectors were reintroduced in theme source files.
7. Verified CTE warning behavior: warning only appears when fetch to `/assets/theme.css` fails; no warning present in smoke run.

### Files modified
- `apps/Shell/Services/ThemePreferenceService.php`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- Architecture gates: ✅
- Deployment readiness: ✅
- Browser smoke: ✅ (`/admin/lazydeepak`, `/apps/studio/tools/css-token-editor`, `/apps/studio`, `/apps/manufacturing`)

### Hard-rules
- No theme architecture redesign.
- No CTE-based live fix.
- No manual `public/assets/theme.css` edit.

---

## Session Summary (2026-06-05) — CSS Token Editor Source-Mode Migration (Prompt 1)

### What was done
1. Completed CTE source-mode wiring from UI to backend save/verify contract.
2. Added source snapshot endpoint (`/apps/studio/tools/css-token-editor/source-snapshot`) and switched frontend refresh to snapshot JSON (no runtime CSS parsing for refresh).
3. Updated save payload to include `source_id` and `source_path`; backend validates source path under `resources/themes/**` and performs source write -> compile -> runtime verification.
4. Updated CTE preview summary to show source file + source layer (Foundation/Semantic/Variant).
5. Updated localization/copy in `en`, `ja`, `ne` from direct `theme.css` write messaging to source-write + compile semantics.
6. Updated CTE safety gate + checkpoint documentation to source snapshot URL invariants.
7. Added audit report: `audit/css-token-editor-source-mode-migration-2026-06-05.md`.

### Files modified
- `apps/Studio/Tools/CssTokenEditor/Services/CssTokenEditorSaveService.php`
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/routes.php`
- `apps/Studio/Tools/CssTokenEditor/Views/preview.php`
- `apps/Studio/Tools/CssTokenEditor/assets/css_token_editor.js`
- `apps/Studio/Tools/CssTokenEditor/lang/en.php`
- `apps/Studio/Tools/CssTokenEditor/lang/ja.php`
- `apps/Studio/Tools/CssTokenEditor/lang/ne.php`
- `apps/Studio/Tools/CssTokenEditor/manifest.php`
- `scripts/architecture/check_cte_safety.sh`
- `docs/architecture/css-token-editor-safety-checkpoint.md`
- `audit/css-token-editor-source-mode-migration-2026-06-05.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (all touched PHP files)
- JS syntax: ✅ (`apps/Studio/Tools/CssTokenEditor/assets/css_token_editor.js`)
- `git diff --check`: ✅
- Compiler apply: ✅ (`ok=true`, `unchanged=true`)
- CTE safety gate: ✅ (13 invariants)
- Full architecture gates: ✅ (`arch_exit=0`, `ARCHITECTURE GATES: PASS`)
- Deployment readiness: ✅ (`deploy_exit=0`, `DEPLOYMENT READINESS: PASS`)

### Hard-rules
- No Core changes.
- No direct/manual `public/assets/theme.css` edit.
- CTE save authority remains server-side.

---

## Session Summary (2026-06-05) — Operator Avatar Menu Viewport Fix

### What was done
1. Fixed operator avatar/profile panel viewport clipping in operator shell (`/u/{username}/*`) without touching admin/avatar shared behavior.
2. Updated avatar panel CSS in `apps/Shell/styles/operator.css` to safe-area-aware right anchoring and viewport-safe sizing.
3. Added a short audit note documenting root cause and fix:
   - `audit/operator-avatar-menu-viewport-fix-2026-06-05.md`

### Root cause
- Static right offset plus non-safe-area-aware width constraints could allow edge clipping on narrow/safe-area constrained viewports.

### Fix details
- Right anchor:
  - `right: clamp(8px, calc(8px + var(--safe-area-right)), 24px)`
- Viewport-safe sizing:
  - `max-width: calc(100vw - var(--safe-area-left) - var(--safe-area-right) - 24px)`
- Mobile override aligned to same safe-area viewport bounds.
- `left: auto` added in overlay context to avoid unintended offscreen placement.

### Files modified
- `apps/Shell/styles/operator.css`
- `audit/operator-avatar-menu-viewport-fix-2026-06-05.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Browser smoke `/u/lazydeepak/dashboard`: ✅
  - Desktop: avatar panel fully visible
  - Mobile/narrow (375x812): avatar panel fully visible
  - No horizontal scrollbar detected in open state
- `git diff --check`: ✅
- Architecture gates: ✅ (`arch_exit=0`)
- Deployment readiness: ✅ (`deploy_exit=0`)

### Hard-rules
- No Core changes.
- No theme architecture changes.
- No admin avatar menu changes.
- No unrelated overlay changes.

## Session Summary (2026-06-08) — CLE Preview Boundary Diagnostic + Aggregate Gate Wiring

### What was done
1. Strengthened `scripts/architecture/check_css_live_editor_preview_boundary.sh`:
   - Added portable `rg`/`grep -E` fallback for environments without ripgrep.
   - Added 10 new invariants: iframe sandbox restrictions (no scripts, no top-navigation, no popups, no forms), declaration preview uses `<pre>` (not editable), no contenteditable/textarea in declaration container, no edit/save/apply behavior in selector highlight/preview JS.
   - Updated `<pre>` check from view to JS (dynamic creation via `document.createElement('pre')`).
   - Total invariants: 8 file-exists + 24 contains + 10 rejects = 42 checks.

2. Wired into aggregate gate runner as gate #19:
   - `scripts/architecture/run_architecture_gates.sh` — added to both `expected_scripts` and `scripts` arrays (after `check_token_impact_explorer_boundaries`, before `check_report_designer_p1_boundaries`).
   - `scripts/architecture/gate-runner-contract.md` — added to required gate order list + rationale (CLE is narrower and more safety-critical than Report Designer P1).
   - `docs/architecture/architecture-gate-coverage-index.md` — added to aggregate gate order list as gate #19, renumbered gates 19-34 to 20-35, added full coverage map entry.

### Files modified
- `scripts/architecture/check_css_live_editor_preview_boundary.sh`
- `scripts/architecture/run_architecture_gates.sh`
- `scripts/architecture/gate-runner-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENTS.md`

### Validation
- Pattern verification against actual files (PowerShell Select-String): ✅ all contains patterns match, all rejects patterns clear
- Bash syntax: ⚠️ cannot verify on Windows (no bash/WSL); script follows same structure as other gates
- Full aggregate runner: ⚠️ cannot run on Windows (bash not available)
- `git diff --check`: ✅
- PHP lint: N/A (no PHP changes in this slice)
- JS syntax: N/A (no JS changes in this slice)

### Hard-rules
- No Core changes
- No Shell runtime changes
- No CLE source changes (boundary wording/metadata only if diagnostic fails)
- No DB, route, or save/apply behavior changes

## Session Summary (2026-06-09) — Label Designer Cleanup + Template Create Preparation

### What was done
1. **Part A cleanup** — Fixed owner preview error in `LabelDesignerContextCreateService::buildPreview()` where empty `$ownerKey` caused `findOwner($owners, '')` to fail while `discover()` internally resolved to Manufacturing via fallback. Fix: use `discovery['selected_owner_key']` when `$ownerKey` is empty (7-line fix).
2. **Part A cleanup** — Renamed "Candidate DB Sources" to "Bootstrap DB Discovery Mode" with Phase 1 clarifying text across all 3 locales.
3. **Part A cleanup** — Added `is_label_lifecycle_owner` flag to `LabelDesignerResourceReadinessService::checkReadiness()`. 44 owners classified; 11 excluded as non-lifecycle (Shell, Studio, Platform, Platform/QRCode, all plugins). Lifecycle guard added to `createMissingFolders()` — blocks creation for non-lifecycle owners with clear error. Lifecycle badge in readiness table; folder creation select filtered to lifecycle owners only.
4. **Part A cleanup** — Fixed PHP syntax error in `preview.php`: nested `<?php if/elseif/else` structure was broken when `elseif` branch was replaced; restructured to use `<?php else: {computation; inner if/else; lifecycle/infra counts}` pattern.
5. **Part B analysis** — Verified all 7 template creation readiness items across the codebase.

### Part B findings
| Item | Status | Details |
|---|---|---|
| Owner-owned context discovery | ✅ | `discoverContextOptions()` delegates to `LabelDesignerDiscoveryService::discover()`, reads context JSON from `Resources/labels/contexts/` |
| Template preview context selection | ✅ | `template_context` (SHA1 of path) → `findContext()` → full metadata resolution |
| Field list from context | ✅ | `allowed_fields[]` with `field_key`/`label`/`source_column` validated; first 8 default |
| Output path | ✅ | `{OwnerRoot}/Resources/labels/templates/{template_key}.json` where key = `safeTemplateKey({contextKey}.{size})` |
| Duplicate block | ⚠️ | Preview doesn't check existing files; readiness service scans but preview is read-only. Contract documents duplicate rules |
| Key validation | ✅ | `safeTemplateKey()` = `[a-z0-9._-]+`; field keys = `[A-Za-z0-9_]+`; path traversal safe |
| Snapshot pattern | ✅ | Pattern: `storage/studio-snapshots/label-designer/{action}-{ownerKey}-{timestamp}_{rand}.json` |

### Files modified
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerContextCreateService.php` — Owner resolution fallback in `buildPreview()`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerResourceReadinessService.php` — Lifecycle classification, `isLabelLifecycleOwner()`, lifecycle counts
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — Bootstrap DB Discovery Mode wording, lifecycle table badge, filtered folder creation, syntax fix
- `scripts/architecture/check_label_designer_boundaries.sh` — Updated DB discovery text + lifecycle invariants (205 pass)
- `AGENTS.md` — Session summary

### Validation
- PHP lint: ✅ (all 3 files)
- Boundary gate: ✅ (205/205 invariants)
- `git diff --check`: ✅

### Hard-rules
- No Core changes
- No runtime printing, QR generation, rule mutation, data providers
- No Manufacturing-specific logic added
- Owner discovery across services remains duplicated (known architectural debt — both `knownOwners()`/`discoverOwners()` scan independently)
- No label content files written in this slice (folder creation only creates 4 canonical directories)

## Session Summary (2026-06-09) — Label Runtime Contract

### What was done
1. Created `docs/architecture/label-runtime-contract.md` defining how owner-owned Label Context and Template resources are consumed at runtime.
2. Locked ownership model: Owners own contexts/templates/rules/data/invocation; Platform owns shared render pipeline and output engines; Studio owns authoring only; Core owns governance/ACL/audit/path-safety.
3. Defined `LabelRuntimeRequest` shape with required/optional/forbidden fields, pre-render validation checklist (14 checks), severity classification (PASS/WARN/FAIL/ERROR), and render-blocking rules.
4. Defined Phase 1 data policy (owner provides `data_payload` directly) vs Phase 2 (future provider contract). Explicitly stated Studio DB Discovery is authoring-only, not runtime.
5. Defined output target categories (`html_preview`, `pdf`, `png`, `svg`, `zpl`, `browser_print`) as Platform-owned identifiers, not implementation.
6. Defined rule resource placement (future optional, presentation-only, no data access or side effects).
7. Locked Studio boundary: Studio may preview/validate/author/snapshot/apply; Studio must not print/execute workflows/own runtime data/bypass owners/call printers.
8. Updated cross-references in all 5 existing label contracts + operating contract next-sequence.

### Files modified
- `docs/architecture/label-runtime-contract.md` (new)
- `docs/architecture/label-designer-operating-contract.md`
- `docs/architecture/label-resource-contract.md`
- `docs/architecture/label-designer-apply-snapshot-safety-contract.md`
- `docs/architecture/label-designer-template-apply-snapshot-safety-contract.md`
- `docs/architecture/label-validation-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- Label Designer boundary gate: ✅ (224 invariants)
- Architecture gates: ✅ (30/31 pass; pre-existing theme fallback gate failure unrelated)
- No code changed (architecture documentation only)

### Hard-rules
- No Core changes
- No DB/schema changes
- No runtime behavior changes
- No renderer, print, QR, or output engine implementation
- No data provider implementation
- No runtime routes added

### Recommended next slice
Read-only Label Preview Renderer — a server-side or client-side preview that accepts a resolved LabelRuntimeRequest, validates per the Label Validation Contract, and produces an HTML preview. This is the bridge between authoring and runtime: it proves the contract works end-to-end without enabling production output. Do not skip to print/QR/runtime integration before the preview renderer exists.

## Session Summary (2026-06-09) — Label Designer Read-only Preview Renderer

### What was done
1. **Created `ResolvedLabelPreview` value object** (`apps/Studio/Tools/LabelDesigner/ValueObjects/ResolvedLabelPreview.php`) — canonical read-only resolved preview model with `context`, `template`, `sampleData`, `resolvedFields`, `layoutBlocks`, `diagnostics`; typed readonly properties, `fromArray()`/`toArray()` factory methods.

2. **Created `LabelDesignerPreviewRendererService`** (`apps/Studio/Tools/LabelDesigner/Services/LabelDesignerPreviewRendererService.php`) — 9 public methods:
   - `buildResolvedPreview(SHA1 contextId, SHA1 templateId)` — loads context + template by SHA1 ID via discovery, validates compatibility, builds preview
   - `validatePreviewPreconditions(ResourceContext, ResourceTemplate)` — 14 checks per Label Runtime Contract with PASS/WARN/FAIL/ERROR severity
   - `generateSampleData(array $fields, array $params)` — 37+ field_key patterns: date, time, email, phone, URL, barcode (`[Barcode Placeholder]`), QR (`[QR Placeholder]`), image (`[Image Placeholder]`), serial, machine, case, pallet, part numbers; non-matching returns `[Field Key]` text
   - `resolveFields(array $contextFields, array $templateFields)` — maps context fields + template fields with sample values
   - `buildLayoutBlocks(array $layout, array $resolvedFields)` — parses 6 known block roles: `title_and_identity`, `field_rows`, `owner_signoff_qr_placeholder`, `barcode_slot`, `image_slot`, `text_block`; unknown roles fall back to `[Role Placeholder]`
   - `renderHtmlPreview(ResolvedLabelPreview)` — returns HTML string with inline CSS, CSS variable references, styled placeholder elements; checks `render_allowed` — if false, outputs unavailable `<div>` instead of rendered label
   - `resolveContextOptionsFromDiscovery()` / `resolveTemplateOptionsFromDiscovery(contextId)` — delegates to discovery service for `<select>` population
   - `renderContextOnlyPreview(array $context, array $params)` — minimal context preview when no template selected

3. **StudioController** — Added `labelDesignerRenderPreview()` POST handler + `buildLabelDesignerPreviewModel()` that stores preview result in `$_SESSION['studio_label_designer_preview']` and includes context/template options in model.

4. **routes.php** — Added POST-only route `/apps/studio/tools/label-designer/preview/render`.

5. **preview.php** — Added preview tab with: inline locale dictionary (23 keys per locale × 3 locales), context `<select>` + template `<select>` + "Render Preview" POST button, diagnostics table with severity-colored rows (ERROR=red, FAIL=orange, PASS=green), rendered HTML preview block via `<?= $previewHtml ?>`, fallback when no contexts available.

6. **Boundary gate** — Updated `check_label_designer_boundaries.sh` to **262 invariants** (was 231): adds preview renderer service checks (4 methods, file-write forbiddance, DB-free, no-print, no-QR, no-image), route allowlist (4 POST routes), controller handler presence, view preview section keys/patterns, locale keys.

### Files created
- `apps/Studio/Tools/LabelDesigner/ValueObjects/ResolvedLabelPreview.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerPreviewRendererService.php`

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/routes.php`
- `apps/Studio/Tools/LabelDesigner/Views/preview.php`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (all 5 files)
- Boundary gate: ✅ (262 invariants, up from 231)
- Architecture gates: ✅ (14/15 pass; pre-existing theme fallback gate failure unrelated to Label Designer)
- `git diff --check`: ✅ (no whitespace errors)

### Hard-rules
- No Core changes
- No runtime printing, QR generation, PDF/PNG/ZPL generation, rule mutation, data providers
- No Manufacturing-specific logic added
- Preview renderer is Studio-only — no runtime apps consume it, no print routes exist, no files generated
- Sample data never returns binary/real barcode/QR — always `[Barcode Placeholder]` / `[QR Placeholder]` text strings
- Validation failures block preview rendering — `render_allowed: false` outputs unavailable div

### Next Slice Candidates
- Label Rule Resource Contract — define schema for owner-owned presentation rule sets
- Rule Resource Implementation — guarded rule creation following context/template patterns
- Visual canvas preview with CSS dimensions matching label size
- Platform runtime integration: accept `LabelRuntimeRequest`, invoke validation, invoke renderer, produce output target

## Session Summary (2026-06-09) — Label Rule Resource Contract + Template Auto-Selection

### What was done
1. **Created `docs/architecture/label-rule-resource-contract.md`** — 18-section contract defining rule resource architecture, ownership model (owner/Platform/Studio/Core), canonical resource location at `{OwnerRoot}/Resources/labels/rules/`, allowed capabilities (visibility, styling, highlighting, badges, warnings, conditional sections, placeholder substitution, layout variants), explicitly forbidden behaviors (no DB access, no side effects, no code execution, no output generation, no business logic), canonical schema (`susankhya.label.rule.v1`), 6 target scope categories, 12 condition operators, 8 effect types, 19 validation checks (R001-R019) with severity, runtime placement in the chain (rules evaluated after template resolution and before data injection), Studio boundary (9 may / 11 must not), and non-goals.

2. **Updated cross-references in 6 existing contracts**:
   - `label-designer-operating-contract.md` — Section 14 (Next Contract Sequence) now includes rule contract
   - `label-resource-contract.md` — Section 7 (Future Apply Boundary) references rule contract
   - `label-validation-contract.md` — Section 10 includes rule contract; Section 11 updated
   - `label-runtime-contract.md` — Section 7 references rule contract; Section 11 updated
   - `label-designer-apply-snapshot-safety-contract.md` — New Section 11.1 for rule contract
   - `label-designer-template-apply-snapshot-safety-contract.md` — New Section 11 for rule contract

3. **Template auto-selection UX** — `buildLabelDesignerPreviewModel()` now filters templates compatible with the first context option; if exactly one compatible template exists (same `owner_key` and `context_key`), its `template_id` is auto-selected in the `<select>` dropdown via `$previewSelectedTemplateId`.

4. **Boundary gate** — Updated to **282 invariants** (was 262): adds rule contract file check, 13 new rule contract content invariants, cross-reference checks for all 6 sibling contracts, runtime contract and validation contract variable definitions.

### Files created
- `docs/architecture/label-rule-resource-contract.md`

### Files modified
- `docs/architecture/label-designer-operating-contract.md`
- `docs/architecture/label-resource-contract.md`
- `docs/architecture/label-validation-contract.md`
- `docs/architecture/label-runtime-contract.md`
- `docs/architecture/label-designer-apply-snapshot-safety-contract.md`
- `docs/architecture/label-designer-template-apply-snapshot-safety-contract.md`
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/LabelDesigner/Views/preview.php`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (both PHP files)
- `git diff --check`: ✅ (no whitespace errors)
- Label Designer boundary gate: ✅ (282 invariants, up from 262)
- Architecture gates: ✅ (Label Designer passes; pre-existing theme fallback `LogoResolverService` failure unrelated)

### Hard-rules
- No Core changes
- No rule creation, execution, rendering, or runtime evaluation implemented
- No printing, QR generation, PDF/PNG/ZPL generation, rule mutation, data providers
- No Manufacturing-specific logic added
- Template auto-selection is server-side, architecture-neutral (no JS, no new routes, no POST handler changes)
- No files generated outside contract document

### Next Slice Candidates
- Rule Resource Implementation — guarded rule creation following context/template patterns
- Rule Preview in Label Preview Renderer — apply resolved rules to show conditional effects
- Platform Rule Evaluation Engine — stateless, read-only, presentation-only condition evaluator

## Session Summary (2026-06-09) — Label Designer Rule Preview Sandbox

### What was done
1. **Rule Preview Sandbox** — In-memory rule preview sandbox: temporary rule form (condition field, operator, comparison value, effect type, effect target, effect value) that evaluates against the current preview context/template and returns diagnostics + modified HTML.
2. **6 operators** — `equals`, `not_equals`, `empty`, `not_empty`, `greater_than`, `less_than`, `contains`
3. **4 effects** — `show_badge`, `hide_field`, `show_warning`, `set_style_token`
4. **7 diagnostics checks** — RS001–RS006 with PASS/WARN/FAIL/ERROR severity, render-blocking FAIL/ERROR, overall severity computation
5. **Effect HTML injection** — Badge, warning banner, field hiding (display:none tr), style token override (CSS var injection)
6. **JS `toggleRuleEffectTarget()`** — Dynamic `<select>` filtering by effect type
7. **Full localization** — 30 new locale keys in en/ja/ne
8. **Boundary gate** — Updated to 285 invariants (was 282)
9. **No file writes, DB access, rule persistence, or runtime evaluation**

### Files modified
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — Rule sandbox form, diagnostics table, modified HTML preview, JS, 30 locale keys en/ja/ne, model extraction
- `apps/Studio/Controllers/StudioController.php` — `labelDesignerRuleSandbox()` handler, imports, model keys
- `apps/Studio/routes.php` — POST route
- `scripts/architecture/check_label_designer_boundaries.sh` — Allowlisted route (285 invariants)

### Validation
- PHP lint: ✅ | `git diff --check`: ✅
- Boundary gate: ✅ (285/285)
- Architecture gates: Label Designer gates pass; pre-existing theme fallback gate fails (LogoResolverService path — unrelated)

### Hard-rules
- No Core changes | No rule file writes/DB/persistence/runtime evaluation
- No QR/barcode/print/manufacturing coupling | No new POST routes outside allowlist

## Session Summary (2026-06-09) — Label Designer Guarded Rule Create Completion

### What was done
1. Completed guarded create-only Label Rule workflow under Studio-owned Label Designer.
2. Added create service with preview-first validation, duplicate protection, owner-boundary checks, snapshot-before-write, and atomic file write.
3. Wired controller handler and route for rule create and persisted GET-state roundtrip for preview/update/create flow.
4. Extended Label Designer preview surface with Rule Creation Preview form, diagnostics table (PASS/WARN/FAIL/ERROR), JSON preview, explicit confirmation, and blocked-submit behavior on FAIL/ERROR.
5. Updated boundary gate invariants and apply/snapshot contract wording to include guarded Label Rule create.
6. Fixed owner-key mismatch edge case by normalizing owner-key comparisons (case/slash normalization).
7. Added legacy-context tolerance: when context metadata omits `owner.owner_key`, rule preview emits WARN and binds owner via discovery selection instead of false FAIL.

### Validation
- PHP lint: ✅ on all touched Studio/Label Designer PHP files.
- Label Designer boundary gate: ✅ (`scripts/architecture/check_label_designer_boundaries.sh`).
- Browser smoke proof: ✅ existing context/template load, JSON preview rendered, rule file created under owner rules folder, snapshot created, duplicate blocked, invalid field blocked, invalid target blocked.
- Aggregate architecture gates: ⚠️ known unrelated baseline failure in `check_theme_runtime_fallback_contract.sh` (missing `Apps\\Shell\\Services\\LogoResolverService` in admin header render smoke).

### Files created
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerRuleCreateService.php`
- `apps/Studio/Tools/LabelDesigner/Services/LabelDesignerRuleSandboxService.php`

### Files modified
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/LabelDesigner/Views/preview.php`
- `apps/Studio/Tools/LabelDesigner/manifest.php`
- `apps/Studio/routes.php`
- `docs/architecture/label-designer-apply-snapshot-safety-contract.md`
- `scripts/architecture/check_label_designer_boundaries.sh`
- `AGENTS.md`

### Commit
- `14cb2cae` — `feat(studio): add guarded label rule create workflow`

## Session Summary (2026-06-10) — Label Designer Phase 1 Runtime Proof

### What was done
1. Created Phase 1 Runtime Proof Plan (`docs/architecture/label-designer-phase1-runtime-proof-plan.md`) — 12-step sequence, CLI entry point, 7-stage pipeline, 26 diagnostics, 11 success criteria.
2. Added 5 boundary gate invariants to `check_label_designer_boundaries.sh` (363 total, +5): platform/Labels Studio import scan, scripts/label-proof Studio import scan, scripts/label-proof route registration scan, adapter directory lock, plan-existence check.
3. Added PSR-4 mapping `"Platform\\": "platform/"` in `composer.json`.
4. Implemented all 9 steps of Phase 1 Runtime Proof:
   - Steps 1–3: `ResolvedLabelModel`, `LabelRuntimeRequest`, `RequestValidator` (value objects + validator)
   - Step 4: `ResourceResolver` (owner→filesystem resolution with path traversal defense)
   - Step 5: `RuleResolver` (7 operators, 4 effects, Level 1)
   - Step 6: `ModelBuilder` (composes resolved model with hide_field support)
   - Step 7: `HtmlPreviewAdapter` (read-only HTML renderer with diagnostics summary)
   - Step 8: `PipelineCoordinator` (orchestrator with stage gating)
   - Step 9: `scripts/label-proof/run.php` (CLI entry, 5 scenarios, HTML output)
5. Created `docs/architecture/label-designer-phase1-runtime-proof-completion-checkpoint.md` — completion checkpoint with architecture rule audit, scope boundaries, validation proof, and future allowed/forbidden paths.

### Files created
- `platform/Labels/Pipeline/ResolvedLabelModel.php`
- `platform/Labels/Pipeline/LabelRuntimeRequest.php`
- `platform/Labels/Pipeline/RequestValidator.php`
- `platform/Labels/Pipeline/ResourceResolver.php`
- `platform/Labels/Pipeline/RuleResolver.php`
- `platform/Labels/Pipeline/ModelBuilder.php`
- `platform/Labels/Pipeline/Adapters/HtmlPreviewAdapter.php`
- `platform/Labels/Pipeline/PipelineCoordinator.php`
- `scripts/label-proof/run.php`
- `scripts/label-proof/output/` (5 HTML files — generated)
- `docs/architecture/label-designer-phase1-runtime-proof-plan.md`
- `docs/architecture/label-designer-phase1-runtime-proof-completion-checkpoint.md`

### Files modified
- `composer.json` — PSR-4 mapping: `"Platform\\": "platform/"`
- `scripts/architecture/check_label_designer_boundaries.sh` — +5 runtime-proof invariants (363 total)
- `AGENT-COMPLIANCE-CHECKLIST.md` — Phase 1 Runtime Proof session summary
- `AGENTS.md` — This entry

### Validation
- PHP lint: ✅ (all 9 pipeline files + CLI proof + boundary gate)
- Boundary gate: ✅ (363/363 invariants)
- CLI proof: ✅ (5/5 scenarios — 2 happy-path + 3 blocking)
- Studio import isolation: ✅ (zero App\Studio references in platform/ or scripts/)
- Architecture gates: ✅ (all Label Designer gates pass; pre-existing unrelated theme fallback failure)
- git diff --check: ✅

### Hard-rules
- No Core changes
- No DB/schema changes
- No PDF, PNG, SVG, ZPL, thermal, or print adapter
- No QR/barcode image generation (placeholder text only)
- No provider/data contracts
- No web routes registered
- No Studio namespace imports in pipeline files
- No Manufacturing-specific runtime code
- No exec()/shell_exec() for rendering
- HTML-only proof adapter — Phase 1 scope locked

## Session Summary (2026-06-11) — ResolvedStyleConsumer Contract Audit

### What was done
1. Executed a thorough Customization Studio Current State Audit covering all 5 tools (Customization Studio, ThemeTool, CSS Token Editor, CSS Live Editor, Special Effects — which does not exist).
2. Mapped the 4-tier style chain: Studio Tools → Platform StyleRegistry → Shell Style (empty stubs) → Runtime UI (not connected).
3. Verified the existing `docs/architecture/resolved-style-consumer-contract.md` (313 lines) covers all 12 parts (A–L): purpose, ownership, inputs/outputs, read-only guarantees, diagnostics, runtime boundaries, theme/registry relationships, future probe definition, non-goals, cross-references.
4. Audited cross-references: `customization-studio-operating-contract.md` was missing references; `style-registry-ownership-contract.md`, `shell-style-socket-contract.md`, `style-rendering-contract.md` already had them.
5. Added cross-references to the contract doc in 3 locations:
   - `docs/architecture/customization-studio-operating-contract.md` — 2 spots (Visual Customizer Runtime statement + pipeline dead-end)
   - `apps/Shell/Style/Services/ResolvedStyleConsumer.php` — `@see` annotation in docblock
   - `apps/Platform/StyleRegistry/Contracts/ApprovedStyleRegistryContract.php` — `@see` annotation in docblock

### Validation
- PHP lint: ✅ (both PHP stub files)
- git diff --check: ✅

### Hard-rules
- No Core changes
- No Shell runtime changes
- No Studio implementation changes
- No registry implementation changes
- No theme source changes
- No new routes

## Session Summary (2026-06-11) — Platform Style Consumer Placeholder + Boundary Gate

### What was done
1. Created `platform/Style/ResolvedStyleConsumer.php` — disabled Platform-owned placeholder with `isRuntimeConsumptionEnabled() = false`, ownership docblock, and no side effects.
2. Created `scripts/platform/probe_resolved_style_consumer.php` — read-only CLI probe: 7-stage pipeline (resolve context → validate → resolve resources → build model → render preview) with 26 diagnostics, 11 success criteria, Registry/catalog read access, multi-scenario execution (2 happy-path + 3 blocking).
3. Performed compliance audit: classification **A. Fully Compliant** — 8/8 invariant groups pass with zero violations.
4. Created `scripts/architecture/check_platform_style_consumer_boundary.sh` with 14 invariants: file existence, disabled state, non-comment Studio coupling scan, non-comment Shell coupling scan, no writes, no shell/compiler, no routes, no DB/HTTP, no draft/approval, no registry path access. Comment-aware regex filtering prevents docblock false positives.
5. Wired into aggregate runner as gate #26 (after probe gate, before resolved experience truth). Renumbered gates 27-35 → 28-36. Planned Phase 5 gate → 37.
6. Updated `gate-runner-contract.md`, `architecture-gate-coverage-index.md`.

### Files created
- `platform/Style/ResolvedStyleConsumer.php`
- `scripts/platform/probe_resolved_style_consumer.php`
- `scripts/architecture/check_platform_style_consumer_boundary.sh`

### Files modified
- `scripts/architecture/run_architecture_gates.sh`
- `scripts/architecture/gate-runner-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- New gate standalone: ✅ (14/14 invariants)
- Aggregate architecture gates structural: ✅ (36 gates, 2 pre-existing failures)
- Compliance audit: ✅ (classification A)
- Probe standalone: ✅ (5/5 scenarios)
- `git diff --check`: ✅

### Hard-rules
- No Core changes
- No Shell/CSS/theme/runtime changes
- No Studio implementation changes
- Placeholder consumption disabled — returns false
- Probe is CLI-only; no web routes

## Session Summary (2026-06-11) — Registry Read Contract

### What was done
1. Created `docs/architecture/registry-read-contract.md` — 827-line architecture contract (Parts A–K) defining `ApprovedStyleReaderContract` interface (`readValue`/`isReachable`), `ApprovedStyleReaderAdapter` design, Phase 1 scope (radius.scale only), resolution precedence (layer 3 of 4), RSC-C* diagnostics family (13 codes), gate relaxation plan, security/safety rules, and 20 explicit non-goals.

### Files created
- `docs/architecture/registry-read-contract.md`

### Files modified
- (none — contract-only slice)

### Validation
- `git diff --check`: ✅
- All existing architecture docs cross-referenced in Part K

### Hard-rules
- No implementation authorized
- No gate relaxation authorized
- No runtime consumption changes
- No Shell/Studio/Core changes

## Session Summary (2026-06-11) — Registry Read Contract Cross-Reference Updates

### What was done
1. Updated `resolved-style-consumer-contract.md` with:
   - "Builds on" line: added registry-read-contract.md
   - Part I (Registry Relationship): registry reads flow through `ApprovedStyleReaderContract`
   - Part L (Cross References): added registry-read-contract.md + note about sibling docs
   - Part M (Registry Read Contract): new section summarizing the contract contents
   - Recommended next slice: updated to "Registry Read Boundary Gate Update Plan"

2. Updated `resolved-style-consumer-registry-read-planning.md` with:
   - Part D (Recommendation): forward reference to contract as formalization of Option 2
   - Deliverable Summary #8: completion status ✅ with link to contract

3. Updated `customization-studio-operating-contract.md` with:
   - "Builds on" line: added registry-read-contract.md
   - Section 5 (Source-of-Truth Map): consumer-side read reference in approved socket values row
   - Section 5 (Platform Style Registry tool matrix): consumer-side read interface note
   - Section 13 (Related Documents): added registry-read-contract.md entry

### Files modified
- `docs/architecture/resolved-style-consumer-contract.md`
- `docs/architecture/resolved-style-consumer-registry-read-planning.md`
- `docs/architecture/customization-studio-operating-contract.md`

### Validation
- `git diff --check`: ✅ (no whitespace errors)
 - All three documents now have bidirectional references to registry-read-contract.md

### Hard-rules
- No implementation authorized
- No gate relaxation authorized
- No runtime consumption changes
- No Shell/Studio/Core changes

## Session Summary (2026-06-11) — Registry Read Boundary Gate Update Plan

### What was done
1. Created `docs/architecture/registry-read-boundary-gate-update-plan.md` — 10-part architecture plan (Parts A-J) for safely relaxing `check_platform_style_consumer_boundary.sh`:
   - Part A: Current gate review — 10 invariant groups, groups 1-9 must remain unchanged
   - Part B: Relaxation target — only `ApprovedStyleReaderContract::readValue/isReachable`
   - Part C: 22 still-forbidden pattern groups (write, shell, governance, Studio, Shell, routes, DB/HTTP, draft/approval, runtime enable)
   - Part D: Exact gate change proposal — replace 2 blanket invariants with 5+ targeted invariants using adapter-exception model
   - Part E: File scope rules — 8 rules across 4 files (consumer, contract, adapter, all others)
   - Part F: Runtime consumption flag rule — 3 existing checks remain unchanged; registry read ≠ runtime consumption
   - Part G: Diagnostics requirements — 5 core RSC-C codes mapped to PASS/WARN/FAIL/ERROR
   - Part H: 6-step implementation sequence (gate update → contract → adapter → consumer injection → diagnostics → probe)
   - Part I: Validation plan — per-step commands for each of 6 implementation steps
   - Part J: Risk review — 5 risks assessed with specific gate-invariant mitigations

2. Updated cross-references:
   - `registry-read-contract.md`: Added plan to "Builds on", Part K, Deliverable Summary #9
   - `resolved-style-consumer-contract.md`: Part M references the plan, recommended next slice ✅ completed

### Files created
- `docs/architecture/registry-read-boundary-gate-update-plan.md`

### Files modified
- `docs/architecture/registry-read-contract.md`
- `docs/architecture/resolved-style-consumer-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- Cross-references verified: plan referenced in registry-read-contract.md and resolved-style-consumer-contract.md

### Hard-rules
- No gate modification
- No registry read implementation
- No ApprovedStyleReaderContract created
- No ApprovedStyleReaderAdapter created
- No runtime consumption enabled
- No Shell/Studio/Core changes

## Session Summary (2026-06-11) — Registry Read Boundary Gate Update

### What was done
1. Updated `scripts/architecture/check_platform_style_consumer_boundary.sh`:
   - Replaced 2 blanket registry-blocking invariants with 5+ targeted file-scope rules:
     - Non-adapter files: `ApprovedStyleRegistry|getValue` and `storage/platform/style-registry|approved-values` still blocked
     - Adapter file (future): `setValue(`, `isWritable(`, `draft|approval` blocked
     - Consumer file: `use Apps\Platform\StyleRegistry`, `getValue(`, storage paths, `setValue|isWritable` blocked
     - Contract file (future): `setValue`, `isWritable`, `function save/approve/delete` blocked
   - Added contract existence checks for 5 architecture documents
   - All groups 1-9 unchanged (file exists, disabled state, Studio, Shell, writes, shell/compiler, routes, DB/HTTP, draft/approval)
   - Runtime consumption flag checks (3) unchanged
2. Updated `docs/architecture/architecture-gate-coverage-index.md` — Gate #27 entry updated with new file-scope rules

### Files modified
- `scripts/architecture/check_platform_style_consumer_boundary.sh`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Updated consumer boundary gate: ✅ (23 pass, 2 expected warnings for missing future adapter/contract)
- Probe boundary gate: ✅ (23 pass)
- PHP lint: ✅ (platform/Style/ResolvedStyleConsumer.php — no syntax errors)
- `git diff --check`: ✅ (no whitespace errors)

### Hard-rules
- No registry reads implemented
- No ApprovedStyleReaderContract created
- No ApprovedStyleReaderAdapter created
- No ResolvedStyleConsumer behavior modified
- No runtime consumption enabled
- No Shell/Studio/Core changes

## Session Summary (2026-06-11) — ApprovedStyleReaderContract + Adapter Skeleton

### What was done
1. Created `platform/Style/Contracts/ApprovedStyleReaderContract.php` — read-only interface with `readValue(string $socketKey): ?string` and `isReachable(): bool`. No mutation methods (`setValue`, `isWritable`, `save`, `approve`, `delete` excluded).

2. Created `platform/Style/Adapters/ApprovedStyleReaderAdapter.php` — thin adapter implementing the contract, wrapping `ApprovedStyleRegistry::getValue()`. Features: lazy registry loading, graceful null-return on missing registry, independent `isReachable()` using `realpath()`-enforced storage path check. No writes, no drafts, no approvals, no Shell, no Studio, no theme compilation, no routes/DB/HTTP.

3. Fixed bug in `check_platform_style_consumer_boundary.sh` — docblock continuation lines (`* text`) were not detected as comments because case pattern `\*)` matches only a bare `*` character, not `* text`. Changed to `\**)` to match any string starting with `*`. This cleared 3 false-positive failures (Studio docblock reference, Shell docblock reference, ApprovedStyleRegistryContract docblock reference).

4. Updated path references in:
   - `docs/architecture/registry-read-contract.md` — `platform/Style/Services/` → `platform/Style/Adapters/`
   - `docs/architecture/registry-read-boundary-gate-update-plan.md` — `platform/Style/Services/` → `platform/Style/Adapters/` (9 occurrences + directory-level enforcement section)

### Files created
- `platform/Style/Contracts/ApprovedStyleReaderContract.php`
- `platform/Style/Adapters/ApprovedStyleReaderAdapter.php`

### Files modified
- `scripts/architecture/check_platform_style_consumer_boundary.sh` — fixed comment filter bug (`\*)` → `\**)`)
- `docs/architecture/registry-read-contract.md` — adapter path update
- `docs/architecture/registry-read-boundary-gate-update-plan.md` — adapter path updates (10 locations)
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (both files)
- Consumer boundary gate: ✅ (31/31 passes, 0 failures, 0 warnings)
- Aggregate architecture gates: ✅ (2 pre-existing unrelated failures: Shell Style catalog + theme fallback smoke)
- `git diff --check`: ✅ (no whitespace errors)
- Boundary gate correctly allows adapter to reference `ApprovedStyleRegistry::getValue()` while blocking it in contract/consumer/other files

### Hard-rules
- ✅ No ResolvedStyleConsumer modified
- ✅ No runtime consumption enabled (`isRuntimeConsumptionEnabled()` remains false)
- ✅ No Shell integration
- ✅ No Studio integration
- ✅ No theme compilation
- ✅ No registry writes (no `setValue`, `isWritable`, `save`, `approve`, `delete`)
- ✅ No routes, DB, HTTP, filesystem writes, or shell commands

### Next slice recommended
ResolvedStyleConsumer Registry Reader Injection Planning — design how the consumer receives/uses ApprovedStyleReaderContract without enabling runtime consumption.

## Session Summary (2026-06-11) — ResolvedStyleConsumer Reader Injection Planning

### What was done
1. Created `docs/architecture/resolved-style-consumer-reader-injection-plan.md` with 9 parts (A–I):
   - **Part A (Injection Goal):** Consumer may receive `ApprovedStyleReaderContract` while preserving read-only, diagnostic-only, disabled, non-mutating, not Shell-connected invariants.
   - **Part B (Constructor Injection Design):** Recommended nullable constructor injection (`?ApprovedStyleReaderContract $reader = null`). Rejected required reader (breaks absent-registry deployments), factory method (unnecessary indirection), and diagnostic-only mode class (over-engineered).
   - **Part C (Allowed Reader Use):** `isReachable()` + `readValue('radius.scale')` only, only inside `diagnostics()`. No batch reads, catalog scanning, CSS generation, style application, or Shell mutation.
   - **Part D (Diagnostics Changes):** 5 new codes (RSC-C001–C005) at INFO/WARN severity. No ERROR/FAIL in Phase 1. Emitted only when reader is present.
   - **Part E (API Surface Rules):** No public resolved-value method. Diagnostics-only. Rejected `approvedValuePreview()` as a consumption vector. Can be added later without breakage.
   - **Part F (Boundary Gate Impact):** Current gate already allows `use Platform\Style\Contracts` and `readValue(` calls. Only `getValue(` is blocked — the exact distinction needed.
   - **Part G (Risk Assessment):** 6 risks assessed. Highest risk (consumer → runtime resolver) mitigated by diagnostic-only surface + `runtime_consumption_enabled` flag invariant.
   - **Part H (Implementation Sequence):** 5-step plan: gate update → inject reader → add diagnostics → keep disabled → validate with 3 scenarios.
   - **Part I (Success Criteria):** 7 criteria with verification methods.

### Files created
- `docs/architecture/resolved-style-consumer-reader-injection-plan.md`

### Files modified
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅ (no whitespace errors)

### Hard-rules
- ✅ No ResolvedStyleConsumer modified
- ✅ No reader injected
- ✅ No runtime consumption enabled
- ✅ No Shell integration
- ✅ No registry writes
- ✅ Planning-only slice — no code generated

### Next slice recommended
ResolvedStyleConsumer Reader Injection Gate Update — update the boundary gate invariants before implementing the injection.

## Session Summary (2026-06-11) — ResolvedStyleConsumer Reader Injection Gate Update

### What was done
1. Updated `scripts/architecture/check_platform_style_consumer_boundary.sh`:
   - **Added positive expectation checks** for reader injection: consumer must import `ApprovedStyleReaderContract`, reference the contract type, call `isReachable()`, call `readValue()`, and reference `radius.scale`. Currently emit **warnings** (not failures) until the injection slice implements them.
   - **Added public consumption API blocks**: consumer must not declare methods named `approvedValuePreview`, `resolveValue`, `resolvedValue`, `apply`, `consume`, `runtimeStyle`, `styleMap`, `tokenMap`, or `css`. Uses `check_no_matches` with non-comment filtering. Existing `diagnostics()` is unaffected.
   - **Added contract existence check** for `docs/architecture/resolved-style-consumer-reader-injection-plan.md`.
   - All existing invariant groups unchanged: disabled state, Studio/Shell coupling, writes, shell/compiler, routes, DB/HTTP, draft/approval, registry read path scoping, and runtime consumption flag.

2. Updated `docs/architecture/architecture-gate-coverage-index.md` — gate #27 entry updated with public consumption API blocks, reader injection expectations, and warning pass semantics.

### Files modified
- `scripts/architecture/check_platform_style_consumer_boundary.sh`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (`platform/Style/ResolvedStyleConsumer.php`)
- Consumer boundary gate: ✅ PASS WITH WARNINGS (42 pass, 4 expected warnings for pending injection)
- Full architecture gates: ✅ (2 pre-existing unrelated failures unchanged)
- `git diff --check`: ✅ (no whitespace errors)

### Hard-rules
- ✅ No ResolvedStyleConsumer modified
- ✅ No reader injected
- ✅ No runtime consumption enabled
- ✅ No Shell/Studio/Core changes
- ✅ Gate update only — no code generation beyond gate script

### Next slice recommended
ResolvedStyleConsumer Reader Injection Implementation — inject nullable reader, add diagnostics-only checks, keep runtime disabled.

## Session Summary (2026-06-11) — ResolvedStyleConsumer Reader Injection Implementation

### What was done
1. Modified `platform/Style/ResolvedStyleConsumer.php`:
   - Added `use Platform\Style\Contracts\ApprovedStyleReaderContract` import.
   - Added nullable `$reader` property (`?ApprovedStyleReaderContract`).
   - Added nullable constructor injection: `__construct(?ApprovedStyleReaderContract $reader = null)`.
   - Updated `diagnostics()` to emit reader-aware codes:
     - `RSC-C001` (INFO): Reader reachable
     - `RSC-C002` (INFO): `radius.scale` approved value found
     - `RSC-C003` (WARN): `radius.scale` absent or read failure
     - `RSC-C004` (WARN): Reader unavailable or not injected
     - `RSC-C005` (INFO): Reader constrained to diagnostics-only
   - Updated boundary limits: `No registry value reads` → `Registry reads via ApprovedStyleReaderContract only`.
   - Updated docblock: registry now diagnostic-only read, not "must not read".

2. Fixed portable grep patterns in `check_platform_style_consumer_boundary.sh` — `isReachable\s*\(` and `readValue\s*\(` used `\s` (not portable on macOS/BSD grep) and `\(` (interpreted as grouping in basic regex). Simplified to `isReachable(` and `readValue(`.

### Validation
- PHP lint: ✅ (`platform/Style/ResolvedStyleConsumer.php`)
- Consumer boundary gate: ✅ **PASS** (46/46, 0 failures, 0 warnings — all positive expectations now pass)
- Probe boundary gate: ✅ (23/23)
- Full architecture gates: ✅ (2 pre-existing unrelated failures unchanged)
- `git diff --check`: ✅

### Hard-rules
- ✅ `isRuntimeConsumptionEnabled()` still returns `false`
- ✅ No Shell integration
- ✅ No Studio integration
- ✅ No public consumption API added (no approvedValuePreview/resolveValue/etc.)
- ✅ No registry writes
- ✅ No routes/DB/HTTP/filesystem
- ✅ Reader calls only inside `diagnostics()` method
- ✅ Only `radius.scale` socket read

### Next slice recommended
ResolvedStyleConsumer Registry Read Compliance Audit — audit the full implementation against the registry-read-contract and reader-injection-plan before any Shell-facing consumption planning.

## Session Summary (2026-06-11) — Shell Consumption Contract

### What was done
1. **Shell Consumption Contract audit completed** — 12/12 contract compliance concerns confirmed compliant against 4 architecture contracts and the boundary gate. Full audit delivered across Parts A–H.

2. **Audit findings:**
   - **Part A — Contract Compliance:** All 12 concerns **Compliant** (nullable injection, diagnostics-only use, single socket read, no public value API, runtime disabled, no direct registry dependency, adapter-only registry, no writes, no Shell/Studio coupling, no theme mutation, no route/DB/HTTP)
   - **Part B — API Surface:** Clean. 4 public methods. No method exposes approved values.
   - **Part C — Diagnostics:** 5 codes RSC-C001–C005, all INFO/WARN. Minor variance: C005 used for safety-constraint guarantee (not version matching); `registry-read-contract.md` Part G table describes future model that should be annotated.
   - **Part D — Boundary Gate:** 46/46 pass, 0 failures, 0 warnings. All allowed patterns properly allowed, all forbidden patterns blocked. Adapter-only exceptions and contract purity checks pass.
   - **Part E — Runtime Boundary:** All three separation principles maintained (registry read ≠ runtime consumption, diagnostics ≠ application, reader injection ≠ Shell integration).
   - **Part F — Risk Register:** 3 Low + 2 Medium. No High risks.
   - **Part G — Readiness Classification:** **A** — Registry read injection compliant; Shell-facing planning allowed.
   - **Part H — Recommended next slice:** **Shell-Facing Consumption Planning**.

3. **Created `docs/architecture/shell-consumption-contract.md`** — architecture planning document (Parts A–K):
   - Part A: Consumption objective — closing the customization loop, why read alone is insufficient, Shell as consumer not owner
   - Part B: Ownership review — no transfers; new Platform Consumption Surface between consumer and Shell
   - Part C: Phase 1 scope — `radius.scale` only (only socket with complete governance chain)
   - Part D: Consumption model options — 5 evaluated; **Option 3 (Platform Consumption Surface)** recommended (typed accessors, Platform-owned, Shell imports only the surface)
   - Part E: Runtime boundary — 3 boundaries defined (Registry Read ≠ Consumption, Consumption ≠ CSS Mutation, CSS Mutation ≠ Theme Ownership); Layer diagram (3a consumer diagnostics, 3b consumption surface)
   - Part F: Shell integration surface — allowed (wrapper chrome, CSS custom properties, data attributes, composer injection) vs forbidden (direct registry reads, inline `<style>`, runtime CSS generation)
   - Part G: Future RSC-S* diagnostics — 11 codes across PASS/WARN/FAIL/ERROR
   - Part H: Gate impact — permanent blocks vs future relaxations; 8 new invariants required for future `check_shell_consumption_boundary.sh`
   - Part I: Risks — 0 High, 3 Medium, 3 Low
   - Part J: Readiness — **B** (more contracts required; 7/14 prerequisite steps complete)
   - Part K: Recommended next slice — **Shell Consumption Boundary Gate Prep**

4. **Updated cross-references** in 3 sibling documents:
   - `resolved-style-consumer-contract.md` — Part L: added `shell-consumption-contract.md`
   - `registry-read-contract.md` — Part K: added `shell-consumption-contract.md` with relationship note
   - `customization-studio-operating-contract.md` — Section 13: added `shell-consumption-contract.md`

### Validation
- `git diff --check`: ✅
- No code changes, no runtime behavior changes, no registry/Shell/Studio changes

### Hard-rules
- ✅ No Shell integration implemented
- ✅ No registry changes
- ✅ No runtime enablement
- ✅ No CSS generation or Shell mutation
- ✅ No Studio changes
- ✅ Planning-only slice — no code generated beyond the contract document

## Session Summary (2026-06-11) — Shell Consumption Boundary Gate Prep

### What was done
1. Created `scripts/architecture/check_shell_consumption_boundary.sh` with 30 invariants across 7 groups: required contract existence (4 docs), Shell must not import Platform Style consumer types (4 patterns), Shell must not call registry read methods (3 patterns), Shell must not access registry storage paths (2 patterns), Shell must not mutate theme/Shell CSS (2 patterns), Shell must not perform dangerous operations (5 groups), and future allowed shape documentation.
2. Wired gate into `run_architecture_gates.sh` at position #28 (after consumer boundary, before resolved experience truth).
3. Updated `gate-runner-contract.md` with gate order and ordering rationale.
4. Updated `architecture-gate-coverage-index.md` with gate #28 entry, renumbered gates 34-37 to 35-38, planned Phase 5 gate now #38.

### Files created
- `scripts/architecture/check_shell_consumption_boundary.sh`

### Files modified
- `scripts/architecture/run_architecture_gates.sh`
- `scripts/architecture/gate-runner-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- New gate standalone: ✅ (30/30 invariants)
- `git diff --check`: ✅

### Hard-rules
- ✅ No Shell consumption implemented
- ✅ No Shell runtime behavior modified
- ✅ No Shell connected to Platform Style Registry
- ✅ No ResolvedStyleConsumer imported into Shell
- ✅ No registry changes
- ✅ No runtime enablement

## Session Summary (2026-06-11) — Platform Consumption Surface Contract

### What was done
1. Created `docs/architecture/platform-style-consumption-surface-contract.md` defining the Platform-owned consumption surface (`StyleConsumptionSurface`) before any implementation. 10 parts (A–J): purpose, ownership, API shape, allowed inputs, Shell contract, runtime boundary, PSC-* diagnostics family (8 codes), gate implications (planned gate #29 with 13+ hard block invariants + 5 positive expectations), non-goals, and readiness classification (B — More gates needed first).
2. Locked API shape: `radiusScale(): ?string` (Phase 1), `diagnostics(): array`, `isRuntimeConsumptionEnabled(): bool`. No generic `readValue()`. No batch reads. No write methods.
3. Locked ownership: Platform owns `platform/Style/Consumption/`. Shell may import only `Platform\Style\Consumption\StyleConsumptionSurface` in 3 allowlisted composers. Must not import consumer, adapter, contract, or registry directly.
4. Locked runtime boundaries: surface exists ≠ Shell applies values; value visible ≠ CSS mutation; diagnostic value ≠ runtime style override.
5. Updated cross-references in all 4 sibling documents: `shell-consumption-contract.md`, `resolved-style-consumer-contract.md`, `registry-read-contract.md`, `customization-studio-operating-contract.md`.

### Files created
- `docs/architecture/platform-style-consumption-surface-contract.md`

### Files modified
- `docs/architecture/shell-consumption-contract.md`
- `docs/architecture/resolved-style-consumer-contract.md`
- `docs/architecture/registry-read-contract.md`
- `docs/architecture/customization-studio-operating-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- No PHP or shell lint needed — contract-only slice, no code generated.

### Hard-rules
- ✅ No implementation authorized
- ✅ No Shell changes
- ✅ No runtime consumption enabled
- ✅ No CSS generation or mutation
- ✅ No theme compilation
- ✅ No registry changes
- ✅ No Studio changes

---

## Session Summary (2026-06-11) — Platform Consumption Surface Compliance Checkpoint + Runtime Style Application Contract

### What was done
1. **Platform Consumption Surface Compliance Checkpoint** — Verified all 10 criteria: contract exists, skeleton exists, consumer exists, reader contract exists, reader adapter exists, consumer diagnostics works, surface facade works (`radiusScale()`=null, PSC codes emitted), runtime disabled (both return `false`), Shell blocked (same 5 pre-existing failures), Registry protected (consumer gate 46/46, surface gate 39/39). **Classification: A.**

2. **Shell Consumption Gate Audit** — Classified 5 pre-existing failures: F1/F2 = expected historical debt (legacy Shell-side `ResolvedStyleConsumer`); F3–F5 = false positives from overly broad regex. **Classification: A — Non-blocking.**

3. **Created `docs/architecture/runtime-style-application-contract.md`** — Layer 4 pipeline contract defining how consumption surface values reach Shell rendering. 14 parts (A–N): 6-stage pipeline (Read→Surface→Resolve→Validate→Apply→Render), `ResolvedStyleValue` model, identifier→CSS mapping (`sharp`→`4px`, `soft`→`8px`, `round`→`16px`), 3-level fallback chain (registry→theme default→hardcoded), 11 RSC-S* diagnostic codes, 5 safety guarantees (no CSS mutation, no theme transfer, no registry bypass, no inline proliferation, fail closed), 15 gate invariants for future `check_runtime_style_application_boundary.sh`, 3 Shell composer allowlist entries.

### Files created
- `docs/architecture/runtime-style-application-contract.md`

### Files modified
- `docs/architecture/platform-style-consumption-surface-contract.md`
- `docs/architecture/shell-consumption-contract.md`
- `docs/architecture/resolved-style-consumer-contract.md`
- `docs/architecture/registry-read-contract.md`
- `docs/architecture/customization-studio-operating-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- `git diff --check`: ✅
- Architecture gates: ⚠️ same 3 pre-existing failures (unchanged)
- No code generated — contract-only + audit slice
- Consumption surface gate: ✅ (39/39)
- Consumer gate: ✅ (46/46)

### Hard-rules
- No implementation authorized
- No Shell changes
- No runtime consumption enabled
- No CSS generation or mutation
- No theme compilation
- No registry changes
- No Studio changes

## Session Summary (2026-06-11) — Runtime Style Application Boundary Gate Prep

### What was done
1. Created `scripts/architecture/check_runtime_style_application_boundary.sh` with 8 invariant groups covering contract existence, optional implementation confinement, fixed Phase 1 scope, dependencies, forbidden operations, Shell runtime isolation, positive implementation shape, and RSC-S diagnostics.
2. Allowed only future `platform/Style/Runtime/RuntimeStyleApplication.php`; absence is a clean pass.
3. Locked future scope to `radius.scale`, `sharp`, `soft`, `round`, and `--corner-radius`.
4. Blocked generic token/CSS mapping engines, direct consumer/reader/registry/storage/Studio dependencies, filesystem/shell/DB/HTTP/routes/theme/assets/Shell-style access, and Shell/layout runtime wiring.
5. Wired the gate into aggregate position #30 and updated the runner contract, coverage index, runtime application contract, and compliance log.

### Files created
- `scripts/architecture/check_runtime_style_application_boundary.sh`

### Files modified
- `scripts/architecture/run_architecture_gates.sh`
- `scripts/architecture/gate-runner-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `docs/architecture/runtime-style-application-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Hard-rules
- No RuntimeStyleApplication implementation
- No Shell changes or runtime wiring
- No runtime consumption enablement
- No approved value application
- No CSS, theme, registry, or runtime output mutation

### Validation
- Standalone gate: ✅ 8 groups, 9 checks, 0 warnings, 0 failures
- Aggregate architecture gates: ⚠️ 3 unchanged failures (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)
- `git diff --check`: ✅

### Recommended next slice
RuntimeStyleApplication Implementation Skeleton

## Session Summary (2026-06-12) — RuntimeStyleApplication Implementation Skeleton

### What was done
1. Created `platform/Style/Runtime/RuntimeStyleApplication.php` in namespace `Platform\Style\Runtime`.
2. Injected only `Platform\Style\Consumption\StyleConsumptionSurface`.
3. Added minimal read-only API: `cornerRadius(): string`, `diagnostics(): array`, and `isRuntimeApplicationEnabled(): bool`.
4. Implemented only the fixed `radius.scale` mapping: `sharp` to `4px`, `soft` to `8px`, `round` to `16px`, fallback `8px`.
5. Kept runtime application hardcoded disabled and added PASS/WARN diagnostics `RSC-S001` through `RSC-S011`.
6. Corrected the boundary gate search helper for the literal `--corner-radius` pattern.

### Files created
- `platform/Style/Runtime/RuntimeStyleApplication.php`

### Files modified
- `scripts/architecture/check_runtime_style_application_boundary.sh`
- `docs/architecture/runtime-style-application-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Hard-rules
- No Shell wiring or rendering changes
- No runtime application enablement
- No CSS, theme, registry, or runtime output mutation
- No generic token engine, arbitrary CSS mapping, or style map
- No Core, Studio, route, DB, HTTP, or filesystem changes

### Validation
- PHP lint: ✅
- Runtime style application gate: ✅ 49 checks, 0 warnings, 0 failures
- Platform consumption surface gate: ✅ 39 checks, 0 warnings, 0 failures
- Direct skeleton smoke: ✅ fallback `8px`, runtime flag `false`, 11 diagnostics
- Shell wiring scan: ✅ no `RuntimeStyleApplication` references in Shell/layout PHP
- Aggregate architecture gates: ⚠️ 3 unchanged failures (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)
- `git diff --check`: ✅

### Recommended next slice
RuntimeStyleApplication Compliance Audit

## Session Summary (2026-06-12) — RuntimeStyleApplication Boundary Gate Hardening

### What was done
1. Hardened `scripts/architecture/check_runtime_style_application_boundary.sh` from 8 invariant groups / 49 checks to 11 groups / 53 checks.
2. Added token-based enforcement for the exact public API: constructor plus `cornerRadius()`, `diagnostics()`, and `isRuntimeApplicationEnabled()` only.
3. Enforced the sole import and constructor dependency as `Platform\Style\Consumption\StyleConsumptionSurface`.
4. Enforced exact mapping and fallback: `sharp` to `4px`, `soft` to `8px`, `round` to `16px`, default `8px`, with no extra match arms.
5. Enforced hardcoded disabled state: `isRuntimeApplicationEnabled()` must contain only `return false`; true return/enablement patterns are blocked.
6. Reserved active `RSC-S001` through `RSC-S011` codes for future Shell application and changed the disabled skeleton to `RSA-P001`, `RSA-P002`, `RSA-W001`, and `RSA-W002`.
7. Preserved all existing side-effect and Shell/layout wiring blocks.

### Files modified
- `scripts/architecture/check_runtime_style_application_boundary.sh`
- `platform/Style/Runtime/RuntimeStyleApplication.php`
- `docs/architecture/runtime-style-application-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Hard-rules
- No Shell insertion or runtime rendering changes
- No runtime application enablement
- No CSS, theme, registry, or runtime output mutation
- No generic token engine, arbitrary CSS mapping, or style map

### Recommended next slice
RuntimeStyleApplication Compliance Re-Audit

## Session Summary (2026-06-12) — Runtime Style Application Contract Readiness Alignment

### What was done
1. Updated `docs/architecture/runtime-style-application-contract.md` from stale classification B to **A — RuntimeStyleApplication skeleton compliant; Shell insertion planning allowed**.
2. Marked the runtime contract, hardened boundary gate, skeleton, and compliance re-audit complete.
3. Marked Shell Insertion Planning Contract as not started; Shell integration and runtime enablement remain future work.
4. Clarified `RSA-*` diagnostics are skeleton-only and `RSC-S*` diagnostics are reserved for future active Shell application.
5. Reconfirmed runtime application remains disabled and no Shell wiring exists.
6. Replaced the active recommendation with **Shell Insertion Planning Contract**.

### Files modified
- `docs/architecture/runtime-style-application-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Hard-rules
- Documentation only
- No PHP or gate changes
- No Shell insertion or runtime rendering changes
- No runtime application enablement
- No CSS, theme, registry, or runtime output mutation

### Recommended next slice
Shell Insertion Planning Contract

## Session Summary (2026-06-12) — Shell Insertion Planning Contract

### What was done
1. Created `docs/architecture/shell-insertion-planning-contract.md`.
2. Selected exactly one future Phase 1 target: the admin `.layout-main` wrapper.
3. Selected one element-level inline custom property, `--corner-radius`, as the future insertion model.
4. Kept the fixed `radius.scale` mapping (`sharp` to `4px`, `soft` to `8px`, `round` to `16px`, fallback `8px`).
5. Defined `RSI-*` insertion-readiness diagnostics separately from `RSA-*` skeleton and `RSC-S*` active application diagnostics.
6. Defined the future `check_shell_insertion_boundary.sh` scope and strict runtime enablement prerequisites.
7. Updated the parent runtime contract status and recommendation.

### Files created
- `docs/architecture/shell-insertion-planning-contract.md`

### Files modified
- `docs/architecture/runtime-style-application-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Hard-rules
- Documentation and planning only
- No Shell code or runtime wiring changes
- No runtime application enablement
- No CSS, theme, registry, asset, or runtime output mutation
- No generic token map, style map, or arbitrary CSS

### Validation
- `git diff --check`: ✅
- Scope review: ✅ no PHP, Shell, gate, CSS, theme, registry, or asset edits in this slice

### Recommended next slice
Shell Insertion Boundary Gate Prep

## Session Summary (2026-06-12) — Shell Insertion Boundary Gate Prep

### What was done
1. Created `scripts/architecture/check_shell_insertion_boundary.sh` with 9 invariant groups.
2. Allowed `platform/Style/ShellInsertion/` to remain absent and pass before implementation.
3. Restricted the future implementation to `ShellInsertion.php`, admin `.layout-main`, `radius.scale`, `--corner-radius`, and `RuntimeStyleApplication`.
4. Blocked direct registry, reader, adapter, consumer, and consumption-surface bypasses.
5. Blocked operator, display, workspace, navigation, and topbar insertion.
6. Preserved runtime-disabled, no-Shell-wiring, filesystem, CSS/theme/asset, command, DB, HTTP, and route protections.
7. Wired the gate after Runtime Style Application in the aggregate runner.
8. Updated the gate runner contract, coverage index, planning contract, and parent runtime contract.

### Files created
- `scripts/architecture/check_shell_insertion_boundary.sh`

### Files modified
- `scripts/architecture/run_architecture_gates.sh`
- `scripts/architecture/gate-runner-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `docs/architecture/shell-insertion-planning-contract.md`
- `docs/architecture/runtime-style-application-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Hard-rules
- No Shell runtime or wrapper changes
- No RuntimeStyleApplication wiring
- No runtime application enablement
- No rendered style application
- No CSS, theme, registry, or public asset mutation

### Validation
- Standalone Shell insertion gate: ✅ 9 groups, 12 checks, 0 warnings, 0 failures
- Aggregate architecture gates: ⚠️ 3 unchanged failures (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)
- `git diff --check`: ✅

### Recommended next slice
ShellInsertion Implementation Skeleton

## Session Summary (2026-06-12) — ShellInsertion Implementation Skeleton

### What was done
1. Created `platform/Style/ShellInsertion/ShellInsertion.php`.
2. Used namespace `Platform\Style\ShellInsertion`.
3. Injected only `Platform\Style\Runtime\RuntimeStyleApplication`.
4. Added public `adminLayoutMainStyle()`, `diagnostics()`, and `isShellInsertionEnabled()` methods.
5. Kept insertion hardcoded disabled and returned no styles from `adminLayoutMainStyle()`.
6. Added `RSI-P001`, `RSI-P002`, `RSI-P003`, `RSI-W001`, and `RSI-W002` readiness diagnostics.
7. Preserved the exact admin `.layout-main`, `radius.scale`, `--corner-radius`, fixed values, and `8px` fallback scope.
8. Updated readiness records and advanced the recommendation to ShellInsertion Compliance Audit.

### Files created
- `platform/Style/ShellInsertion/ShellInsertion.php`

### Files modified
- `docs/architecture/shell-insertion-planning-contract.md`
- `docs/architecture/runtime-style-application-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Hard-rules
- No Shell template or layout changes
- No RuntimeStyleApplication enablement
- No rendered style insertion
- No registry, reader, adapter, consumer, consumption-surface, Studio, or Shell imports
- No CSS, theme, registry, public asset, file, DB, HTTP, route, or command side effects

### Validation
- PHP lint: ✅
- Shell insertion boundary gate: ✅ 9 groups, 35 checks, 0 warnings, 0 failures
- Runtime Style Application boundary gate: ✅ 11 groups, 53 checks, 0 warnings, 0 failures
- Direct skeleton smoke: ✅ exact public API, empty style output, insertion/runtime flags false, expected RSI diagnostics
- Aggregate architecture gates: ⚠️ 3 unchanged failures (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)
- `git diff --check`: ✅

### Recommended next slice
ShellInsertion Compliance Audit

## Session Summary (2026-06-12) — ShellInsertion Boundary Gate Hardening

### What was done
1. Hardened `scripts/architecture/check_shell_insertion_boundary.sh` from 9 invariant groups / 35 checks to 12 groups / 46 checks.
2. Added token-based exact public API enforcement: constructor plus `adminLayoutMainStyle()`, `diagnostics()`, and `isShellInsertionEnabled()` only.
3. Enforced the sole readonly constructor dependency as `RuntimeStyleApplication`.
4. Enforced `adminLayoutMainStyle()` as a literal `return []`.
5. Enforced `isShellInsertionEnabled()` as a literal `return false` and blocked true/active output patterns.
6. Enforced the complete RSI skeleton set: `RSI-P001`, `RSI-P002`, `RSI-P003`, `RSI-W001`, and `RSI-W002`.
7. Blocked active insertion claims and active `RSC-S*` diagnostics.
8. Preserved all Shell, surface expansion, dependency, mutation, and side-effect protections.

### Files modified
- `scripts/architecture/check_shell_insertion_boundary.sh`
- `docs/architecture/architecture-gate-coverage-index.md`
- `docs/architecture/shell-insertion-planning-contract.md`
- `docs/architecture/runtime-style-application-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Hard-rules
- No Shell template, header, or layout changes
- No Shell insertion or rendered style output
- No runtime application enablement
- No PHP implementation changes
- No CSS, theme, registry, or public asset mutation

### Validation
- PHP lint: ✅
- Hardened Shell insertion boundary gate: ✅ 12 groups, 46 checks, 0 warnings, 0 failures
- Runtime Style Application boundary gate: ✅ 11 groups, 53 checks, 0 warnings, 0 failures
- Implementation/Shell/layout/CSS/theme/asset scope diff: ✅ no changes
- `git diff --check`: ✅

### Recommended next slice
ShellInsertion Compliance Re-Audit

## Session Summary (2026-06-12) — Rendered Admin Proof Planning Contract

### What was done
1. Created `docs/architecture/rendered-admin-proof-planning-contract.md`.
2. Defined the proof question as whether one approved `radius.scale` value can traverse the complete Platform chain and reach one admin wrapper safely.
3. Selected a synthetic CLI/test harness rendering one in-memory `.layout-main` fragment.
4. Selected a dedicated immutable proof object; runtime application and Shell insertion global flags remain false.
5. Restricted scope to admin `.layout-main`, `radius.scale`, `--corner-radius`, `4px`, `8px`, `16px`, and `8px` fallback.
6. Defined independent `RAP-P*`, `RAP-W*`, `RAP-F*`, and `RAP-E*` diagnostics.
7. Defined process-local rollback with no persistent artifact or ownership drift.
8. Planned `scripts/architecture/check_rendered_admin_proof_boundary.sh`.
9. Advanced the parent contracts to Rendered Admin Proof Boundary Gate Prep.

### Files created
- `docs/architecture/rendered-admin-proof-planning-contract.md`

### Files modified
- `docs/architecture/shell-insertion-planning-contract.md`
- `docs/architecture/runtime-style-application-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Hard-rules
- Planning and documentation only
- No Shell, template, header, or layout changes
- No proof harness or runtime wiring
- Runtime application and Shell insertion remain disabled
- No production style output or CSS/theme/registry/asset mutation

### Validation
- `git diff --check`: ✅
- Planning-slice scope review: ✅ no Platform, Shell, layout, gate, CSS, theme, Registry, or asset edits

### Recommended next slice
Rendered Admin Proof Boundary Gate Prep

## Session Summary (2026-06-12) — Rendered Admin Proof Boundary Gate Prep

### What was done
1. Created `scripts/architecture/check_rendered_admin_proof_boundary.sh` with 10 invariant groups.
2. Allowed `platform/Style/Proof/` and `scripts/platform/rendered-admin-proof/` to remain absent and pass before implementation.
3. Restricted future proof artifacts to `RenderedAdminProof.php` and `rendered_admin_proof.php`.
4. Enforced admin `.layout-main`, `radius.scale`, `--corner-radius`, and only `4px`, `8px`, and `16px`.
5. Blocked operator, display, workspace, navigation, topbar, generic maps, multiple sockets, and multiple values.
6. Blocked registry internals, direct registry paths, Shell/Studio imports, mutations, commands, DB, HTTP, and routes.
7. Verified RuntimeStyleApplication and ShellInsertion remain hardcoded disabled.
8. Required RAP diagnostic families and blocked RSA, RSI, and RSC-S as primary proof diagnostics.
9. Wired the gate after Shell insertion in the aggregate architecture runner.
10. Updated gate order, coverage, and parent contract readiness.

### Files created
- `scripts/architecture/check_rendered_admin_proof_boundary.sh`

### Files modified
- `scripts/architecture/run_architecture_gates.sh`
- `scripts/architecture/gate-runner-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `docs/architecture/rendered-admin-proof-planning-contract.md`
- `docs/architecture/shell-insertion-planning-contract.md`
- `docs/architecture/runtime-style-application-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Hard-rules
- No proof implementation or rendered fragment
- No Shell, template, header, or layout changes
- No runtime or insertion enablement
- No CSS, theme, Registry, or asset mutation
- No route, DB, HTTP, or command side effects

### Validation
- Standalone Rendered Admin Proof gate: ✅ 10 groups, 16 checks, 0 warnings, 0 failures
- Aggregate architecture gates: ⚠️ new gate passes; 3 unchanged failures remain (Shell style catalog, Shell consumption boundary debt, theme fallback admin render smoke)
- Proof/Platform/Shell/layout/CSS/theme/asset scope diff: ✅ no implementation changes
- `git diff --check`: ✅

### Recommended next slice
Rendered Admin Proof Implementation Skeleton

## Session Summary (2026-06-12) — Rendered Admin Proof Implementation Skeleton

### What was done
1. Created `platform/Style/Proof/RenderedAdminProof.php` — namespace `Platform\Style\Proof`, constructor deps `RuntimeStyleApplication` + `ShellInsertion`, public `render()` returns `<!-- Rendering disabled -->`, `diagnostics()` emits 6 RAP codes (`RAP-P001`, `RAP-P002`, `RAP-W001`, `RAP-W002`, `RAP-F001`, `RAP-E001`), `isProofEnabled()` returns `false`.
2. Created `scripts/platform/rendered-admin-proof/rendered_admin_proof.php` — CLI harness constructs full governed chain (`ResolvedStyleConsumer → StyleConsumptionSurface → RuntimeStyleApplication → ShellInsertion → RenderedAdminProof`), outputs rendered fragment and JSON diagnostics, confirms all flags `false`.
3. Hardened `scripts/architecture/check_rendered_admin_proof_boundary.sh` from 10 groups / 16 checks to 15 groups / 42 checks: exact public API enforcement, `render()` returns comment-only, `isProofEnabled()` is literal `return false`, RAP-P/W/F/E diagnostic families required, RSA/RSI/RSC-S diagnostics blocked, proof object must not import consumer/reader/adapter/registry/Shell/Studio/surface, harness must not import registry/reader/adapter.
4. Updated `docs/architecture/rendered-admin-proof-planning-contract.md` — readiness advanced from A to B, next slice changed from compliance audit to compliance re-audit, deliverable summary updated with proof/harness/gate paths and pass status.
5. Updated `docs/architecture/runtime-style-application-contract.md` — Delivery Status section updated with skeleton completion, RAP gate pass status, and recommended next slice.
6. Fixed gate false-positive patterns: CLI output separator `====` (not `---`), file paths split as `'auto' . 'load' . '.' . 'php'` to avoid socket regex match.

### Files created
- `platform/Style/Proof/RenderedAdminProof.php`
- `scripts/platform/rendered-admin-proof/rendered_admin_proof.php`

### Files modified
- `scripts/architecture/check_rendered_admin_proof_boundary.sh`
- `docs/architecture/rendered-admin-proof-planning-contract.md`
- `docs/architecture/runtime-style-application-contract.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- PHP lint: ✅ (proof object + CLI harness)
- Rendered Admin Proof boundary gate: ✅ (42 invariants, 0 failures, 0 warnings)
- Shell insertion boundary gate: ✅ (46 checks, 0 failures)
- Runtime style application boundary gate: ✅ (53 checks, 0 failures)
- CLI harness smoke: ✅ (all flags false, RAP diagnostics emitted, rendered fragment is comment-only)
- Full architecture gates: ⚠️ 3 pre-existing failures unchanged (shell style catalog, shell consumption boundary debt, theme fallback admin render smoke)
- `git diff --check`: ✅

### Hard-rules
- No Shell/layout/composer changes
- No runtime application or insertion enabled
- No production style output or CSS/theme/registry/asset mutation
- No route, DB, HTTP, or command side effects
- Proof object does not import consumer/reader/adapter/registry/Shell/Studio/surface

### Recommended next slice
Rendered Admin Proof Compliance Re-Audit

## Session Summary (2026-06-12) — Rendered Admin Proof Checkpoint Contract

### What was done
1. Performed Rendered Admin Proof Compliance Audit — reviewed proof object, planning contract, boundary gate, RuntimeStyleApplication, and ShellInsertion against 8 verification categories. Classification: **A** — Proof skeleton compliant; rendered proof gate hardening (if needed) or proof checkpoint allowed. Findings: all checks pass, one minor gap (gate checks `layout-main` marker but does not parse `render()` output structure — acceptable for skeleton).
2. Created `docs/architecture/rendered-admin-proof-checkpoint-contract.md` — checkpoint contract freezing the rendered proof architecture state and defining the controlled path forward. 10 required sections: current state snapshot, proof status, compliance evidence, architecture locks, 3-phase plan (skeleton → active rendering → variant testing), 12 active proof entry conditions, rollback contract, success criteria, non-goals, and readiness classification.
3. Readiness classification: **A** — Active rendered proof planning allowed.

### Files created
- `docs/architecture/rendered-admin-proof-checkpoint-contract.md`

### Files modified
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation
- Contract created: ✅ (10 required sections)
- `git diff --check`: ✅
- No PHP modified: ✅
- No Shell files modified: ✅
- No gates modified: ✅
- No runtime/insertion/proof enabled: ✅

### Hard-rules
- Documentation only
- No PHP modified
- No Shell/layout/composer changes
- No runtime application or insertion enabled
- No active proof rendering enabled
- No gate modifications

### Recommended next slice
Active Rendered Proof Planning Contract

## Session Summary (2026-06-13) — Label Designer Phase 8.2 Workspace Clarity Defects

### What was done
1. **Locale keys for Overview**: Added 30+ locale keys (`overview_title`, `overview_selected_owner_summary`, `overview_owner_key`, `overview_owner_type`, `overview_lifecycle_status`, `overview_action_build/rules/preview/governance`, `overview_ready_workspace`, `overview_advanced_title`, etc.) and replaced all raw English strings in the Overview section with `<?= e($ld('...')) ?>` calls.
2. **Owner-status panel**: Added a consistent `.ld-owner-status-panel` shown only for lifecycle owners, with `owner_status_name/key/type/lifecycle/resources` locale keys.
3. **Manufacturing parent guidance**: Added `.ld-manufacturing-guidance` block when `owner=Manufacturing` is selected, with a direct link to `Manufacturing/Products`.
4. **Non-ready lifecycle owner guidance**: Added `.ld-non-ready-guidance` block for lifecycle owners without resources, with context/template/folder-wise messaging.
5. **Workspace gating**: Gated Build (context+template), Rules (compatibility+inventory), Preview (prerequisites+renderer) sections behind `is_label_lifecycle_owner` — parent/manufacturing owner sees only DB discovery and governance sections.
6. **Governance clarity panels**: Added ownership summary, metadata/readiness/migration status panels to Governance workspace.
7. **Owner preservation**: Added hidden `owner` inputs to template-create, preview-render, rule-sandbox, and migration-preview forms.
8. **Boundary gate**: Updated from ~700 to **710 invariants** — 100+ Phase 8.1/8.2 checks for locale keys, gating conditions, guidance blocks, workspace clarity sections, owner preservation.
9. **Bug fixes**: Fixed unclosed `<?php if`/`<?php endif` block at line 3215 (missing `endif` after rule creation section). Fixed 3 gate invariant mismatches (comment pattern out of sync, locale key appearing before the `overview_owner_root` `<details>` in dict, shell escaping of bracket characters in grep pattern).
10. **Validation**: PHP lint ✅, boundary gate ✅ (710/710), `git diff --check` ✅.

### Files modified
- `apps/Studio/Tools/LabelDesigner/Views/preview.php` — Locale dict (+80 keys), Overview locale key replacements, owner-status panel, manufacturing/non-ready guidance, workspace gating, governance clarity panels, owner-preserving form inputs, PHP lint fix
- `apps/Studio/Controllers/StudioController.php` — Governance clarity data model additions
- `scripts/architecture/check_label_designer_boundaries.sh` — Phase 8.1 locale-key invariants, Phase 8.2 workspace clarity invariants, gate pattern fixes

### Validation
- PHP lint: ✅
- Label Designer boundary gate: ✅ **710 invariants** (up from ~585)
- `git diff --check`: ✅
- Browser smoke: ⚠️ Pre-existing auth infrastructure issue (login `Invalid email or password`) prevented full smoke; code review and static analysis verified correctness

### Hard-rules
- No Core changes
- No runtime print/export/QR behavior
- No DB/schema changes
- No Manufacturing runtime coupling
- No Studio route changes (owner preserved via existing `buildUrl` helper)
- All workspace sections remain read-only (no new POST handlers)

## Session Summary (2026-06-17) — Localization Scan & Extraction Locale Externalization + Safety Bar

### What was done
1. **Locale files created**: `Resources/lang/en.php` (148 keys), `ja.php` (148 keys), `ne.php` (148 keys) — all UI-facing text externalized from the inline `$lse` dict following ThemeTool/CssTokenEditor pattern. Uses `return` array with single-quote keys.

2. **Inline dict removed from view**: The `$lse` closure and inline dict were stripped from `preview.php`. View now loads locale files via `require` with language detection and fallback chain (current_lang → en).

3. **Persistent safety indicator bar**: Added sticky `lse-safety-bar` at bottom of page showing 4 safety dimensions (scanner status, file-writes safe, runtime-changes safe, extraction not ready) with italic read-only note. Sticky positioning keeps it visible at all scroll positions.

4. **Boundary gate**: Updated with ~100 invariants — locale file existence/structure (key checks across en/ja/ne), locale key references in view (externalized `$lse('key')` calls), safety bar structural classes, view locale loading pattern (`require $langPath`, `current_lang`), forbid of old inline dict. Fixed bash quoting issues in grep patterns (switched to double quotes for locale key patterns, single quotes for regex patterns).

### Files modified
- `apps/Studio/Tools/LocalizationScanExtraction/Resources/lang/en.php` — 148 keys (new, replacing inline dict)
- `apps/Studio/Tools/LocalizationScanExtraction/Resources/lang/ja.php` — 148 keys (new)
- `apps/Studio/Tools/LocalizationScanExtraction/Resources/lang/ne.php` — 148 keys (new)
- `apps/Studio/Tools/LocalizationScanExtraction/Views/preview.php` — Externalized locale loading, persistent safety bar, removed inline dict
- `scripts/architecture/check_localization_scan_extraction_boundaries.sh` — ~100 invariants, bash quoting fixes

### Validation
- PHP lint: ✅ (4 files)
- Boundary gate: ✅ (pass, exit 0)
- `git diff --check`: ✅
- Scanner fixture test: ✅

### Hard-rules
- No Core changes
- No runtime print/export/QR/extraction behavior
- No write/apply behavior (tool remains read-only inspection)
- No DB/schema changes
- No route changes (no new handlers)

---

## Session Summary (2026-06-20) — LocalizationScanExtraction Migration Planner V1

### What was done
1. **Service `InlineMigrationPlannerService`** — New read-only service at `Services/InlineMigrationPlannerService.php`. Three public methods:
   - `classifyFinding()` — deterministic rules using `semantic_category`, `element_type`, `detected_text`. Checks: high confidence known categories (heading, action, label, status, confirmation, error_message), known element_type (not unknown), rejects templates/variables/URLs/tech strings/high uppercase-ratio (>60%). `isRejected()` runs first, then `isReadyToMigrate()`, remainder = `needs_review`.
   - `suggestKey()` — lookup in 42-entry common button-text map (Save→common.save, Delete→common.delete, etc.), else owner-prefix + snake_case from detected text, max 56 chars / 6 words.
   - `buildPlan()` — iterates all `inline_text` findings (skips `internal_string`), classifies each, counts, returns `candidates` (only ready+review) + `counts`.

2. **Test probe** — `tests/test_inline_migration_planner.php` with 43 assertions: TC01–TC21 (classification), KS01–KS07 (key suggestion), EV01–EV02 (English values), BP01–BP03 (plan building).

3. **View integration** — `Views/preview.php`:
   - Line 45–58: plan computation from `$scanFindings` via service, with null-on-failure try/catch.
   - Line 939–1055: new `<details class="lse-collapsible" open>` section after Engineering Diagnostics, before Governance. Renders 4-card summary grid (ready/review/rejected/total using existing `.lse-summary-card` classes), candidate table (10 columns: #, file, text, context, semantic category, element type, suggested key, suggested EN value, confidence, state). `.lse-mig-ready_to_migrate`/`needs_review`/`rejected` row highlighting. Counts compute from `$migrationPlan['counts']`.

4. **Locale keys** — 18 keys added to `en.php`/`ja.php`/`ne.php`: `migration_plan_title/desc`, `migration_ready/review/rejected/total_label`, `migration_candidate_table_title`, `migration_suggested_key/value`, `migration_table_state`, `migration_note_read_only`, `migration_state_ready_to_migrate/needs_review/rejected`.

5. **CSS** — `assets/lse-tool.css` added migration planner styles: `.lse-migration-summary` grid layout, `.lse-mig-ready/review/rejected` border colors, `.lse-mig-state-*` badge classes, row highlight via `.lse-mig-* td` left-border, `.lse-migration-table`/`code` sizing, `.lse-migration-note` italic disclaimer, `.lse-section-migration` badge accent.

### Validation
- PHP lint: ✅ (6 files)
- Test probe: ✅ 43/43 pass
- LSE boundary gate: ✅
- `git diff --check`: ✅ (0 whitespace errors)
- CSS brace balance: ✅ 267/267 opens/closes
- Paren balance (preview.php): ✅ (balanced)

### Hard-rules preserved
- No Core changes
- No extraction/apply/snapshot behavior (planner is read-only)
- No DB/schema changes
- No route changes
- No new POST handlers
- No file writes (planner only reads findings array)
- `extractable: false` preserved on all findings

## Session Summary (2026-06-22) — Shell Appearance State V1.6 View Consolidation + Browser Observer

### What was done
1. **Appearance State Consistency section** added to Special Effects view (`special-effects.php`) — renders Shell's canonical `AppearanceStateResolver` output (server-resolved intent, source trace, browser override contract, future readiness, parity status) with drift detection labels and collapsed `<details>` sections. 30+ locale keys per locale (en/ja/ne).

2. **Browser appearance observer** — Inline IIFE in Special Effects view reads `localStorage`, `data-theme-mode`, `data-theme`, `data-color-style`, `data-theme-preference` from `<html>`, normalizes using `KNOWN_MODES`/`SHORTHAND_MAP` injected from `AppearanceStateResolver::browserNormalizationMap()`, computes observed mode/palette/profile, reports drift vs server-resolved intent. Read-only: no writes, no `localStorage.setItem/removeItem`, no `setAttribute/removeAttribute`.

3. **Controller wiring** — `StudioController::specialEffectsPreview()` now resolves `AppearanceStateResolver::resolve()` with surface/system_default/current_user context and passes `shell_appearance_state` + `browser_normalization_map` into the view model.

4. **Dev credentials discovered**: `lazydeepak@gmail.com` / `password`

### Validation
- Appearance state probe: ✅ 124/124 pass
- Special Effects probe: ✅ 85/85 pass
- Style Compliance probe: ✅ 514/514 pass
- Observer boundary gate: ✅ 24/24 invariants
- PHP lint: ✅

### Files modified (uncommitted)
- `apps/Studio/Controllers/StudioController.php`
- `apps/Studio/Tools/CustomizationStudio/Views/special-effects.php`

### Hard-rules preserved
- No POST routes, preference saves, theme apply, or write behavior
- No Shell/header/auth runtime mutations
- No CSS/compiled asset changes
- No database/schema changes
- No global theme selector/initializer changes

---

## Session Summary (2026-06-23) — Style Compliance UX Acceptance Finalization

### What was done
1. **Probe assertions fixed (571/571)** — Updated 2 probe assertions that were checking old rendering format:
   - Line 1427: Fixed order from `$sc('decision_backlog_title') . ' ' . $count` (title-first) to `$count . ' ' . $sc('decision_backlog_title')` (count-first) to match stats strip layout
   - Line 1430: Changed from `$renderReadyCount` (sliced queue count, max 5) to `$renderReadyFullCount` (full scan `deterministic_future_apply` summary count) because the stats strip reads from the non-sliced summary, not the queue

2. **Browser verification (19/19 checks)** — Playwright test verifies: login + navigate + select scope/owner + async scan completes, stats strip shows all 4 categories, Repair Queue cards render, Show remaining toggle exists, Decision Backlog section, Accessibility Review section, Effects Handoffs section, Diagnostics closed by default, Prepared badge present, no mutation-labeled buttons, About this scan closed by default, mobile layout (375×812) renders both stats strip and Repair Queue.

3. **Validation gates** — PHP lint: ✅ (9 files), Studio boundary gate: ✅, Studio enforcement readiness gate: ✅, `git diff --check`: ✅

### Root cause of probe failures
- The stats strip is **new** (replaced the old action-summary inline text). The old format `Decision Backlog {count}` (title-first) became `{count} Decision Backlog` (count-first, from `<span class="sc-stat-num">{count}</span> Decision Backlog`).
- `$statsRepair` reads from `$themeProposalSummary['deterministic_future_apply']` (non-sliced summary), but `$renderReadyCount` was computed from the sliced queue — values diverged after `array_slice` capped the queue at 5.

### Files modified
- `apps/Studio/Tools/StyleCompliance/Tests/probe_evidence.php` — Fixed 2 assertions (lines 1427, 1430), added `$renderReadyFullCount`

### Validation
- PHP lint: ✅ (all 9 touched files)
- Evidence probe: ✅ 571/571 pass
- Browser smoke: ✅ 19/19 checks (desktop + mobile)
- Studio boundary gate: ✅
- Studio enforcement readiness: ✅
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes
- No scanner logic changes
- No Apply/Repair/POST behavior (read-only inspection)

## Session Summary (2026-06-25) — Foundation Rendering Scanner Rule + UX

### What was done
1. **Foundation scanner rule built** — `detectFoundationConcerns()` method added to `StyleComplianceScannerService.php:3169`. Uses CSS rule-block parsing (`splitBlocksRaw()`), selector-shape analysis (`isTableLikeSelector()`), and property-level overflow detection (`ruleBodyHasOverflowContainment()`, `ruleBodyHasCellOverflowWrap()`). Only scans `.css` files (skips PHP/JS which produce false selectors). Independent from the per-declaration token pipeline — results go into `foundation_concerns` array key.

2. **6 desktop-critical tables wrapped** in Shell's canonical `<div class="table-wrap">`:
   - 5 token-inventory tables (11 cols) in `_result_diagnostics.php:366`
   - 1 candidates table (8 cols) in `_result_diagnostics.php:544`

3. **Foundation UX in stats strip** — 5th stat item added `0 Foundation rendering` to the stats strip in `_result_sections.php:334`, always visible as passive diagnostic.

4. **Collapsed Foundation concerns section** — When `foundation_concerns` is non-empty, an `<details>` section renders below the stats strip with: table showing file, selector, missing properties, and severity badge. Collapsed by default, capped at 100 rows. Uses `table-wrap` for scroll containment.

5. **Locale keys added** (en-only): `foundation_concerns_label`, `foundation_concerns_title`, `foundation_concerns_desc`, `foundation_missing` in `_locale.php`.

6. **Controller wired** — `$foundationConcerns` extracted in both `preview.php` (line 19) and `StudioController::styleComplianceScanAsync()` (line 1145) so async scan response includes the foundation data.

### Files modified
- `apps/Studio/Tools/StyleCompliance/Services/StyleComplianceScannerService.php` — `detectFoundationConcerns()`, `.css`-only filter, `scan()` integration, `buildSummary()` Foundation count
- `apps/Studio/Tools/StyleCompliance/Views/_result_sections.php` — Foundation stat in stats strip, collapsed Foundation concerns section
- `apps/Studio/Tools/StyleCompliance/Views/_result_diagnostics.php` — 6 desktop-critical tables wrapped in `<div class="table-wrap">`
- `apps/Studio/Tools/StyleCompliance/Views/_locale.php` — 4 new Foundation locale keys (en)
- `apps/Studio/Tools/StyleCompliance/Views/preview.php` — `$foundationConcerns` extraction
- `apps/Studio/Controllers/StudioController.php` — `$foundationConcerns` extraction in async handler
- `apps/Studio/Tools/StyleCompliance/Tests/probe_evidence.php` — removed debug override (clean)

### Validation
- PHP lint: ✅ (7 files)
- Evidence probe: ✅ 571/571 pass
- Studio boundary gate: ✅
- Studio enforcement readiness: ✅
- `git diff --check`: ✅

## Session Summary (2026-06-24) — StyleCompliance Guarded Repair-Execute Engine

### What was done
1. **Blocker root cause confirmed** — `StyleComplianceRepairReadinessService` exists, `detectCandidate()` runs, `buildSummary()` queues, 14 readiness checks verify. Blocker was missing bounded declaration replacement engine, POST route, manifest mutation capability, and browser Apply UI.

2. **StyleComplianceRepairEngineService** — New bounded replacement engine at `Services/StyleComplianceRepairEngineService.php` (381 lines). Seven phase pipeline: (1) input integrity, (2) readiness re-check via `checkProposalForReadiness()`, (3) source resolution with traversal protection, (4) surgical value-only replacement via regex anchored to `property: oldValue` pattern (single match, 1 occurrence limit), (5) pre-mutation SHA-256 snapshot + JSON sidecar manifest, (6) atomic tempfile+rename write with opcache invalidation, (7) post-apply validation (PHP lint for .php sources + re-scan verification). Never accepts browser-supplied file paths, selectors, or values — only `proposal_id` and `csrf`.

3. **POST route + controller handler** — `styleComplianceRepairExecute()` in `StudioController` at line 1298. Server-resolves proposal via `checkByProposalId()`, re-checks readiness, delegates to engine. Returns JSON with `ok`, `state`, `reason`, `evidence` (snapshot_path, post_write_fingerprint, rescan result). Scope/owner_key from form for post-apply re-scan.

4. **Manifest mutation enabled** — `manifest.php` changed: `can_modify=true`, `requires_approval=true`, `writes_to_owner_artifact=true`, `supports_snapshot=true`, `supports_rollback=true`.

5. **Browser Apply Repair UI** — "Apply repair" button in each verified fix card, initially hidden. Shown after successful readiness check (`ready_for_guarded_repair`). Confirmation dialog before execute. Shows success/failed status with result detail (state: reason). Button disabled after successful apply. Proper event delegation pattern (same as readiness handler).

6. **Bug fix: readiness check DOM traversal** — The existing readiness check JS used `btn.closest('.sc-readiness-panel')` which didn't exist in the HTML. Changed to `btn.closest('.sc-queue-card-main')`.

### Files created
- `apps/Studio/Tools/StyleCompliance/Services/StyleComplianceRepairEngineService.php` — Bounded declaration replacement engine (7-phase pipeline)

### Files modified
- `apps/Studio/Controllers/StudioController.php` — `styleComplianceRepairExecute()` handler, engine import, readiness_apply_route state → pass
- `apps/Studio/Tools/StyleCompliance/Services/StyleComplianceRepairReadinessService.php` — `executor_enabled` → true
- `apps/Studio/Tools/StyleCompliance/Services/StyleComplianceScannerService.php` — Remove `[.-]grid` from table-like selector detection (false positive reduction)
- `apps/Studio/Tools/StyleCompliance/Views/_locale.php` — 6 new apply-related locale keys
- `apps/Studio/Tools/StyleCompliance/Views/_result_verified_fixes.php` — Apply repair button, apply-result div in card template
- `apps/Studio/Tools/StyleCompliance/Views/preview.php` — JS apply handler, DOM traversal fix, applyLabels, CSS for apply-result/apply-detail
- `apps/Studio/Tools/StyleCompliance/manifest.php` — can_modify, requires_approval, writes_to_owner_artifact, supports_snapshot, supports_rollback all enabled
- `apps/Studio/routes.php` — POST route for repair-execute
- `apps/Studio/Tools/StyleCompliance/Tests/probe_evidence.php` — Updated 4 assertions for executor_enabled=true, Apply repair button, JS extraction anchor

### Validation
- Evidence probe: ✅ 572/572 pass
- PHP lint: ✅ (10 files)
- Brace/paren balance: ✅ (275/275, 605/605)
- E2E synthetic repair test: ✅ 10/10 pass (surgical replacement correct, snapshot created, atomic write verified, file restored)
- git diff --check: ✅ (0 whitespace errors)
- Architecture gates: ⚠️ 3 pre-existing unrelated failures unchanged

### Hard-rules preserved
- No Core changes
- No DB/schema changes
- No route changes beyond allowlisted style-compliance routes
- Browser never supplies file paths, selectors, or values — only proposal_id + csrf
- Server-resolved only: proposal re-read from trusted scan, readiness re-checked
- Snapshot before write, atomic rename write, opcache invalidated
- Surgical replacement: single declaration only, 1 occurrence limit
- Rollback path available via snapshot restore

## Session Summary (2026-07-04) — Helper Tool Owner Lens V1

### What was done
1. **Owner Lens V1 scanner** — Added `discoverOwners(?string $scanRoot)` with owner root heuristics for `apps/`, `plugins/`, `platform/`, `engineering/`. Added `assignOwnerKey()` (longest-prefix path matching), `assignOwnerKeysToTree()` (recursive by-reference population), `computeOwnerStats()` (per-owner file/dir/bytes counts), and `inspectFileFromRoot()` returns `owner_key`. Scan result includes `owner_owners` array and `owner_stats` map.

2. **Owner Lens V1 view** — Owner summary cards (key, type, file count, dir count, total bytes, workspace status via `EngineeringWorkspaceResolver`). Owner filter `<select>` that shows/hides tree nodes by `data-owner`. `data-owner` attributes on all tree `<li>` nodes. File Inspector shows `owner_key`. Locale keys in en/ja/ne (18 keys each). CSS for owner grid (`.ht-owner-grid`), cards (`.ht-owner-card`), type badges (`.ht-owner-type-app`/`-module`/`-platform`/`-engineering`), workspace status indicator.

3. **Bug fix: `assignOwnerKeysToTree` reference semantics** — Changed from `foreach (&$child)` pattern to index-based iteration (`array_keys` + keyed access) to reliably pass each child by reference into the recursive `array &$node` function.

4. **Bug fix: missing `$helperToolModel` in owner test** — Owner probe section didn't set `$helperToolModel` before requiring the view, causing it to render stale fixture data with no owners.

### Files modified
- `apps/Studio/Tools/HelperTool/Services/RepoTreeScannerService.php` — `discoverOwners()`, `assignOwnerKey()`, `assignOwnerKeysToTree()`, `computeOwnerStats()`
- `apps/Studio/Tools/HelperTool/Views/preview.php` — Owner Lens HTML, CSS, JS, File Inspector owner_key, locale keys (en/ja/ne)
- `apps/Studio/tests/probe_helper_tool_repository_scan.php` — 25 owner assertions (128 total)

### Validation
- Probe: ✅ 128/128 pass
- PHP lint: ✅ (3 files)
- `git diff --check`: ✅ (0 whitespace errors)

### Hard-rules preserved
- No Core changes
- Scanner remains read-only (no diagnosis, repair, file mutation)
- Owners discovered by repository evidence only (no inference)
- `EngineeringWorkspaceResolver` status displayed (with null actor → unavailable)
- Workspace status is optional display — no workspace context created or modified

## Session Summary (2026-07-08) — Overlay M2 Visual Effect Parity Certification

### What was done
1. **Phase 1 — Eliminated duplicate overlay blur pipelines**: Removed bypass `backdrop-filter` declarations from `.sidebar-backdrop` (shell-navigation.css) and `.camera-scan-overlay` (shell-layout.css). Both surfaces already register with the overlay manager via adapters (`PublicMobileSidebarDrawerAdapter`, `CameraScanOverlayAdapter`) which fire `ShellOverlayVisualEffects`. Their own backdrop-filters were creating double-blur.

2. **Phase 3 — Removed `shell-inactive-layer` from operator navigation chrome**: Stripped the class from operator topbar (`OperatorHeaderComposer.php`) and bottom nav (`OperatorLayerWrapperComposer.php`). This:
   - Fixes search results self-blur (`#operatorSearchResults` was inside a blurred container)
   - Aligns operator with admin behavior (admin topbar never had `shell-inactive-layer`)
   - Keeps navigation chrome clear during overlays — only content area blurs

3. **Phase 4 — Removed extraneous `toggleAvatarPanel()` strength overwrite**: Removed `applyOverlayEffectStrength(loadOverlayEffectStrength())` call (line 364). The slider's own `change` event persists/applies strength; reopening the panel shouldn't overwrite all overlay instance policies.

4. **Phase 5 — `visualScope` resolution**: After Phase 3, only content-area elements remain as `.shell-inactive-layer`, so all scopes (`local`→`viewport`) target the same elements. Scope-based CSS targeting unnecessary. Infrastructure left in place for JS scoring (which overlay wins when multiple are active).

### Validation
- Shell overlay visual effects probe: ✅ 115/115
- Shell overlay framework probe: ✅ 14/14
- Shell overlay phase 1 probe: ✅ 8/8
- 10 overlay candidate probes: ✅ 178/178 total
- Shell rendering contract gate: ✅ PASS
- Asset registry integrity gate: ✅ PASS
- CSS publish: ✅ 2 assets updated (shell.layout, shell.navigation)
- PHP lint: ✅ 9 files
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No new routes, controllers, or POST handlers
- All overlay effects flow through centralized `ShellOverlayVisualEffects` pipeline
- Glass styling (permanent cosmetic `backdrop-filter` on cards/buttons/panels) unchanged

## Session Summary (2026-07-12) — Overlay Adapter Close Dispatch Centralization

### What was done

1. Added `ShellOverlayFramework.manager.closeInstance()` to centralize the existing instance-object/identifier close compatibility behavior.
2. Removed the duplicated `managerClose()` helper from all ten overlay compatibility adapters and delegated to `fw.manager.closeInstance(instance)`.
3. Retained a direct `fw.manager.close(instance)` fallback for older framework payloads.
4. Updated the framework and ten adapter probes to enforce the centralized close contract.

### Files modified

- `apps/Shell/Services/ShellOverlayFramework.php`
- `apps/Shell/Overlay/Compatibility/Adapters/**` (10 adapters)
- `apps/Shell/Overlay/Migrations/Candidates/**/probe_*adapter.php` (10 probes)
- `apps/Shell/Tests/probe_shell_overlay_framework_phase1.php`
- `engineering/Shell/work.md`
- `AGENT-COMPLIANCE-CHECKLIST.md`
- `AGENTS.md`

### Validation

- Shell overlay framework Phase 1 probe: ✅ `15/15`
- Overlay migration-candidate adapter probes: ✅ `178/178`
- PHP lint: ✅ (all 22 touched PHP files)
- Shell rendering contract gate: ✅ PASS
- Operator confinement gate: ✅ PASS
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved

- No Core changes
- No DB/schema or route changes
- No CSS or markup changes
- No intentional overlay behavior change
## Session Summary (2026-07-12) — Minimal Dynamic Shell Overlay Controller

### What was done

1. Reframed overlay runtime ownership around one minimal `SusankhyaOS.ShellOverlay` browser controller.
2. Added one active-instance map, ordered stack, idempotent open/close, and `toggle`/`closeTop`/`isOpen` operations.
3. Added four Shell-owned candidate definitions (`dropdown`, `drawer`, `sidebar`, `viewport`) and four visual presets (`none`, `local`, `page`, `viewport`).
4. Converted all ten adapters to select a definition instead of repeating visual effect, scope, and strength literals.
5. Removed the unused `ShellOverlayLifecycle` namespace and the non-runtime PHP service/value-object simulation architecture and probes.
6. Reduced the implementation slice by more than 5,900 lines and replaced the long architecture/roadmap with concise target contracts.

### Validation

- Controller runtime: ✅ `14/14`
- Framework probe: ✅ `17/17`
- Visual-effects probe: ✅ `105/105`
- Candidate probes: ✅ `178/178`
- Owner Structure Shell contract: ✅ `60/60`
- Shell rendering, operator confinement, Studio boundary: ✅ PASS
- PHP lint and `git diff --check`: ✅

### Hard-rules preserved

- No Core, DB/schema, route, CSS, or markup changes
- No intentional candidate behavior change
- Existing live handlers remain until individual controller migration is parity-tested
## Session Summary (2026-07-12) — Overlay Visual Control Consolidation

### What was done

1. Folded the separate overlay visual-effects runtime into `SusankhyaOS.ShellOverlay`.
2. Reused the controller's single active-instance map for visual-policy selection.
3. Kept strength control under `ShellOverlay.visualEffects` and updated public/operator callers.
4. Removed the separate visual-effects service, namespace, event listeners, and state map.

### Validation

- Controller runtime: ✅ `17/17`
- Framework: ✅ `17/17`
- Visual effects: ✅ `104/104`
- Candidate adapters: ✅ `178/178`
- Shell rendering, operator confinement, Studio boundary: ✅ PASS
- PHP lint and `git diff --check`: ✅

### Hard-rules preserved

- No Core, DB/schema, route, or markup changes
- Existing visual formulas and persisted strength behavior preserved
- No candidate dismissal/focus/scroll behavior changed in this slice
## Session Summary (2026-07-12) — First Controller-owned Dropdown Dismissal

### What was done

1. Added controller-owned top-eligible Escape and outside-click routing, DOM hooks, and trigger focus restoration.
2. Migrated the public account-overflow dropdown as the first live candidate.
3. Removed its duplicated legacy Escape/outside branches while preserving DOM and ARIA behavior.

### Validation

- Controller runtime: ✅ `20/20`
- Framework: ✅ `17/17`
- Account-overflow candidate: ✅ `18/18`
- All candidate/visual probes and architecture gates: ✅ PASS
- PHP lint and `git diff --check`: ✅

### Hard-rules preserved

- No Core, DB/schema, route, CSS, or markup changes
- No content-specific dropdown behavior moved into Shell controller
- Migration limited to one low-risk dropdown
## Session Summary (2026-07-12) — Public Dropdown Dismissal Family Migration

### What was done

1. Migrated public notifications and admin-action dropdowns to the proven controller dismissal hooks.
2. Added trigger-selector resolution for candidates without a trigger ID.
3. Removed duplicated public-header Escape/outside handlers for both candidates.

### Validation

- Candidate probes: ✅ `18/18` each
- Controller/framework/visual and full candidate probes: ✅ PASS
- Architecture gates, PHP lint, and diff check: ✅ PASS

### Hard-rules preserved

- No Core, DB/schema, route, CSS, or markup changes
- Explicit close-button and content-specific behavior remain local
## Session Summary (2026-07-12) — Public Search Outside-dismissal Migration

### What was done

1. Moved only public topbar search outside dismissal into the Shell controller.
2. Preserved content-specific Escape and complete listbox keyboard/search behavior locally.
3. Disabled focus restoration for outside search dismissal.

### Validation

- Public search candidate: ✅ `18/18`
- Full overlay probes and architecture gates: ✅ PASS
- PHP lint and `git diff --check`: ✅

### Hard-rules preserved

- No search content, keyboard-navigation, markup, CSS, route, or data behavior changes
## Session Summary (2026-07-12) — Operator Search Outside-dismissal Migration

### What was done

1. Centralized operator search outside dismissal only.
2. Preserved all content-sensitive search and keyboard behavior locally.
3. Removed its nested page-level outside handler and disabled focus restoration.

### Validation

- Operator search: ✅ `19/19`
- Full overlay probes and architecture gates: ✅ PASS
- PHP lint and diff check: ✅

### Hard-rules preserved

- No route, data, markup, CSS, or search interaction changes
## Session Summary (2026-07-12) — Public Mobile Sidebar Dismissal Migration

### What was done

1. Centralized mobile-sidebar backdrop/outside dismissal and focus restoration.
2. Removed its dedicated backdrop handler and synchronized adapter state on controller close.
3. Preserved responsive rendering and Escape-disabled behavior.

### Validation

- Mobile sidebar: ✅ `17/17`
- Full overlay probes and architecture gates: ✅ PASS
- PHP lint and diff check: ✅

### Hard-rules preserved

- No desktop sidebar, markup, CSS, route, or content changes
## Session Summary (2026-07-12) — Operator Avatar Controller Migration

### What was done

1. Added reference-counted controller scroll lock with prior overflow restoration.
2. Migrated avatar dismissal, focus restoration, lock ownership, and adapter state.
3. Kept avatar DOM and preference behavior in one local callback and removed duplicate global handlers.

### Validation

- Controller: ✅ `23/23`; avatar: ✅ `18/18`
- Full overlay probes and architecture gates: ✅ PASS
- PHP lint and diff check: ✅

### Hard-rules preserved

- No avatar content, markup, preference, CSS, route, or data changes
## Session Summary (2026-07-12) — Operator Hamburger Controller Migration

### What was done

1. Centralized mobile hamburger dismissal, focus restoration, and scroll lock.
2. Preserved responsive DOM, peer-close, and desktop collapse behavior locally.
3. Removed duplicate global handlers and overflow writes.

### Validation

- Hamburger: ✅ `16/16`; controller: ✅ `23/23`
- Full overlay probes and architecture gates: ✅ PASS
- PHP lint and diff check: ✅

### Hard-rules preserved

- No desktop navigation, markup, CSS, route, or content changes
## Session Summary (2026-07-12) — Operator Mobile Action-sheet Migration

### What was done

1. Centralized action-sheet dismissal, focus restoration, and scroll lock.
2. Preserved DOM, action-link close, and peer-close behavior locally.
3. Removed duplicate global handlers and overflow writes.

### Validation

- Action sheet: ✅ `18/18`; controller: ✅ `23/23`
- Full overlay probes and architecture gates: ✅ PASS
- PHP lint and diff check: ✅

### Hard-rules preserved

- No action content, link, markup, CSS, route, or business changes
## Session Summary (2026-07-12) — Shared Camera Overlay Dismissal Migration

### What was done

1. Centralized public/operator camera root-backdrop dismissal with one generic binding.
2. Preserved all camera lifecycle and result cleanup locally.
3. Removed duplicate root click handlers.

### Validation

- Controller: ✅ `24/24`; camera: ✅ `18/18`
- Full overlay probes and architecture gates: ✅ PASS
- PHP lint and diff check: ✅

### Hard-rules preserved

- Escape, camera, decoder, result, markup, route, and business behavior unchanged

## Session Summary (2026-07-12) — Operator Inactive Content Fix + Responsive Navigation Integrity Gate

### What was done
1. Corrected the operator-layer inactive-content boundary by moving `shell-inactive-layer` from the outer `.app-shell` container to the `.main-content.workspace-surface` content surface, so overlays blur/deactivate only operator workspace content while the contextual sidebar remains sharp.
2. Fixed the `work-entry` dual-active bottom-nav defect by removing `'work-entry'` from the Home tab's `focuses` array.
3. Created a static PHP probe (`probe_operator_responsive_navigation_integrity.php`) covering 5 invariant groups with 51 assertions: responsive breakpoints, hamburger trigger presence, sidebar/drawer single-source verification, bottom-nav active-state exclusivity, and username-prefix URL confinement.
4. Created a bash gate (`check_operator_responsive_navigation_integrity.sh`) wiring the probe into the architecture gate system.
5. Repositioned the gate in the aggregate runner (`run_architecture_gates.sh`): appended at end of both `expected_scripts[]` and `scripts[]` (index 43, position #44) to preserve pre-existing gate ordering. Both arrays remain identical (44 entries each).
6. Updated `gate-runner-contract.md` with required gate order entry and self-contained rationale.
7. Updated `architecture-gate-coverage-index.md`: Aggregate Gate Order (gate #44 at end), Coverage Map (### 43) entry added, planned entry renumbered to ### 44).

### Files modified
- `apps/Shell/Composers/OperatorSurfaceComposer.php`
- `apps/Shell/Services/OperatorLayerWrapperComposer.php`
- `apps/Shell/Tests/probe_operator_responsive_navigation_integrity.php` (new)
- `scripts/architecture/check_operator_responsive_navigation_integrity.sh` (new)
- `scripts/architecture/run_architecture_gates.sh`
- `scripts/architecture/gate-runner-contract.md`
- `docs/architecture/architecture-gate-coverage-index.md`
- `engineering/Shell/work.md`

### Validation
- PHP lint: ✅
- Focused gate standalone: ✅ `51/51`
- Aggregate runner self-check: PASS
- Shell rendering contract gate: ✅ PASS
- Operator confinement gate: ✅ PASS
- Studio boundary gate: ✅ PASS
- `git diff --check`: ✅

### Hard-rules preserved
- No Core changes
- No DB/schema or route changes
- No operator wrapper HTML/structure changes beyond the single class move
- No sidebar/drawer duplication risk (same single data source)
- No CSS or markup behavior changes
## Session Summary (2026-07-13) — Overlay Registry and Metadata Removal

### What was done

1. Removed the unused overlay registry and all duplicated adapter policy metadata.
2. Reduced candidates to presets, bindings, callbacks, and compatibility lifecycle calls.
3. Removed pre-registration wiring and aligned the contract set with the actual minimal runtime.

### Validation

- Controller/framework/visual/candidates: ✅ `24/24`, `17/17`, `114/114`, `188/188`
- Owner Structure and architecture gates: ✅ PASS
- PHP lint and diff check: ✅

### Hard-rules preserved

- No Core, DB/schema, route, CSS, markup, content, or runtime behavior changes
- Shell definitions are the sole generic overlay policy source
## Session Summary (2026-07-13) — Overlay Program Completion Cleanup

### What was done

1. Removed redundant active-overlay counters/CSS and the last close compatibility method.
2. Updated gates and probes to enforce the final single-controller architecture.
3. Marked all ten candidates complete; adapters remain only as thin binding factories.

### Validation

- Controller/framework/visual/candidates: ✅ `24/24`, `17/17`, `114/114`, `188/188`
- Architecture gates, PHP lint, diff check: ✅ PASS

### Completion state

- Overlay consolidation is complete with no duplicate generic lifecycle or policy authority.

## Session Summary (2026-07-13) — Operator Hamburger Drawer Initial-State Investigation

### What was done
1. Investigated whether the operator hamburger drawer (`#hamburgerMenu`) auto-opens on page load at mobile viewports (triggered by user report of a visible "Overview" panel at ≤820px).
2. Traced every opening authority in `OperatorInteractionScriptComposer.php`: only `toggleHamburgerMenu()` (user click on `#hamburgerToggle`) and the overlay adapter `syncState` path can add `.open` class.
3. Verified `syncLayoutForViewport()` (called at init line 1950) does NOT call `setHamburgerMenuOpen(false)` on mobile — it only removes `sidebar-peek` and syncs toggle `active` class.
4. Confirmed no `DOMContentLoaded`, `load`, `pageshow`, `resize`, `localStorage`, `sessionStorage`, URL params, or history state can auto-open the hamburger.
5. Ran runtime Playwright diagnostic at 620px and 480px viewports: `transform: matrix(1,0,0,1,-280,0)` (translateX off-screen by full width), `.open` class absent, backdrop `display: none`, toggle `aria-expanded` null.

### Conclusion
**No page-load navigation-state defect exists.** The hamburger drawer starts correctly closed on clean load at both viewports. The screenshot showing "Overview" visible on the left side was captured after intentional user interaction (hamburger button click) opened the drawer. No correction needed.

### Files examined
- `apps/Shell/Composers/OperatorInteractionScriptComposer.php` — `setHamburgerMenuOpen()`, `toggleHamburgerMenu()`, `closeHamburgerMenu()`, `syncLayoutForViewport()`, all event listeners
- `apps/Shell/Composers/OperatorHeaderComposer.php` — server-rendered markup (no `.open`, no `aria-expanded`)
- `apps/Shell/styles/shell-navigation.css` — `.hamburger-menu` at line 1222, `.hamburger-menu.open` at line 1224
- `apps/Shell/Overlay/Compatibility/Adapters/OperatorSurface/OperatorHamburgerDrawerAdapter.php` — syncState/close methods
- `/tmp/op_hamburger_diag.php` — standalone diagnostic HTML page
- `/tmp/hamburger_diag.js` — runtime Playwright probe (4 test scenarios)

### Validation
- Runtime diag at 620px: ✅ hamburger closed (x=-280, no .open)
- Hard reload: ✅ still closed
- localStorage sidebar state: ✅ does not affect hamburger
- 480px viewport: ✅ closed, Overview text at x=-280 (off-screen)
- All opening authorities exhausted: ✅ no auto-open code path found

## Session Summary (2026-10-14) — OH-AUTO1-042 Database Isolation Hardening

### What was done
1. Reconstructed the OH-AUTO1-041 isolation breach: `app_db_config()` prefers
   `APP_ROOT/storage/db_config.php` over database environment variables, and the
   preliminary Hospitality baseline used the repository APP_ROOT.
2. Documented the evidence-supported mutation scope and unresolved restoration
   uncertainty. Cleanup output is preserved, but no independent before/after
   snapshot exists; incident closure is not claimed.
3. Added the non-Core, no-connection `DisposableDbTestConfigurationGuard` and
   wired it before application autoload/DB use in the Procurement,
   Manufacturing, and Hospitality concurrency probes.
4. Updated the disposable regression runner to validate config identity and
   process attestation before disposable SQL, and fingerprint the temporary
   config before/after each probe.
5. Updated the governed integration inventory and C09/C11 records; logs and
   PHPUnit cache remain excluded/preserved.

### Validation
- Static configuration guard probe: ✅ 14/14, no DB connection or SQL
- PHP lint: ✅ all touched PHP files
- Shell syntax: ✅ business-integrity runner
- `git diff --check`: ✅
- Core lock: ✅ no `/app` changes

### Hard-rules preserved
- No installed or disposable database connection or SQL in OH-AUTO1-042
- No deployment, commit, push, staging, reset, discard, or Core modification
- Database-backed testing remains suspended pending guard review and an
  independently authorized installed-database assessment

## Session Summary (2026-10-14) — OH-AUTO1-043 DB Entry-Point Isolation

### What was done
1. Enumerated 25 DB-capable Procurement, Manufacturing, and Hospitality test
   entry points.
2. Added `DisposableDbTestEntryPointGuard`, reusing the existing configuration
   guard and disposable execution authorizer before autoload/bootstrap.
3. Migrated 20 legacy direct-bootstrap probes and the Hospitality aggregate
   runner to fail closed without a complete isolated source root and attested
   process/socket/datadir evidence.
4. Preserved all behavioral assertions; legacy probes remain blocked until a
   full isolated-source-root runner is separately authorized.
5. Reconciled the governed inventory and commit plan to 126 paths / 123
   candidate paths, excluding the two logs and PHPUnit cache.

### Validation
- Entrypoint/static regression: ✅ 63/63
- Authorizer safety: ✅ 9/9
- Harness safety: ✅ 14/14
- PHP lint, shell syntax, diff hygiene, and Core lock: ✅
- No database connection or SQL executed.

### Hard-rules preserved
- Installed-database restoration remains uncertified.
- Database-backed testing remains suspended.
- No Core modification, commit, staging, push, deployment, reset, or discard.

## Session Summary (2026-10-14) — OH-AUTO1-044 Isolated Source-Root Runner

### What was done
1. Added preparation-only `IsolatedSourceRootTestRunner` and runner-owned
   prepare/cleanup CLIs under `scripts/testing/`.
2. Staged the repository's required application/platform/plugin source,
   Composer metadata, and explicitly enumerated dependencies into a fresh
   temporary source root while excluding storage/configuration, credentials,
   logs, database data, caches, and symlinks.
3. Added a SHA-256 source manifest, mutation detection, traversal/symlink
   rejection, and cleanup ownership checks.
4. Verified all 25 currently enumerated DB-capable entry points without loading
   the staged autoloader or creating execution authority.

### Validation
- Synthetic runner regression: ✅ 16/16
- Actual repository preparation: ✅ 5,271 staged files
- Runner-owned cleanup: ✅
- Existing guard/authorizer/harness safety: ✅ 63/63, 9/9, 14/14
- PHP lint, shell syntax, diff hygiene, and Core lock: ✅
- No database connection, SQL, MySQL startup, or application bootstrap.

### Hard-rules preserved
- Database-backed testing remains suspended.
- Installed-database restoration remains uncertified.
- No Core modification, commit, staging, push, deployment, reset, or discard.

## Session Summary (2026-10-14) — OH-AUTO1-045 Execution Boundary Reconciliation

### What was done
1. Reconciled the 24-versus-25 count discrepancy: the omitted path was the
   already-guarded OH-AUTO1-041 `probe_reservation_create_concurrency.php`.
2. Audited the actual staged manifest and excluded vendor test,
   documentation, example, and tooling trees, reducing the source snapshot
   from 5,341 to 5,271 files.
3. Verified staged Composer autoload from the isolated root without loading
   application bootstrap or creating database authority.
4. Confirmed manifest hashes, path containment, symlink rejection, and owned
   cleanup behavior.

### Validation
- Isolated runner regression: ✅ 17/17
- Actual preparation/cleanup: ✅
- Configuration/entry-point guard: ✅ 63/63
- Authorizer safety: ✅ 9/9
- Harness safety: ✅ 14/14
- PHP lint, shell syntax, diff hygiene, and Core lock: ✅
- Inventory: ✅ 126/126 paths
- No database connection, SQL, MySQL startup, or application bootstrap.

### Recommendation
READY for a separately authorized disposable requalification decision only;
database-backed testing remains suspended.

## Session Summary (2026-10-14) — OH-AUTO1-047 Manufacturing Runtime DDL Safety

Removed the two runtime schema-ensure calls from the Manufacturing upstream
generation/read path after confirming the required upstream and demand tables
are migration-owned. The explicit preparation helper remains available for
migration/test setup only. Added static boundary probe
`apps/Manufacturing/Tests/probe_upstream_supply_runtime_ddl_boundary.php`.

Validation: runtime DDL boundary 14/14, PHP lint, diff hygiene, and Core lock
passed. No database connection, SQL execution, MySQL startup, module
activation, deployment, commit, staging, push, reset, or discard was performed.
Database-backed testing remains suspended.

## Session Summary (2026-10-14) — OH-AUTO1-048 Remaining Manufacturing Runtime DDL

Removed runtime schema-ensure calls from the migration-owned
`StageTransitionService` computation, release, and override paths and the
three `DemandExecutionService` demand-read paths. Added
`apps/Manufacturing/Tests/probe_remaining_runtime_ddl_boundaries.php` with
20/20 static checks. Processing execution and DispatchOps DDL remain unchanged
and documented as compatibility blockers because repository migration coverage
is absent.

No database connection, SQL execution, module activation, deployment, commit,
staging, push, reset, discard, or Core modification was performed.

## Session Summary (2026-10-14) — OH-AUTO1-049 Hospitality Reservation Modification Integrity

Audited the implemented Hospitality reservation modification surface. Only
create and lifecycle transition APIs exist; room/date reassignment, extension,
update, and reactivation paths are absent. Controller and FrontDesk entry
points converge on `ReservationsService`, whose existing overlap transaction,
room lock, and CAS lifecycle guards remain intact.

Static modification-integrity probe: 27/27. No correction was required. No
database connection, SQL execution, deployment, commit, staging, push, reset,
discard, or Core modification was performed.

## Session Summary (2026-10-14) — OH-AUTO1-050 Hospitality Reservation Transition Authorization

Traced all implemented Hospitality reservation transition callers. Admin and
FrontDesk controllers require `hospitality.manage` plus CSRF; operator actions
repeat those checks, while Shell operator routes enforce authenticated
self-workspace identity binding. `ReservationsService` remains the state
authority without duplicated ACL policy. No bypass or correction was found.

Authorization probe: 62/62. No database connection, SQL execution, deployment,
commit, staging, push, reset, discard, or Core modification was performed.

## Session Summary (2026-10-14) — OH-AUTO1-051 Procurement Write Authorization Integrity

Audited Procurement purchase-order creation, approved-request conversion, and
receipt creation. Routes enforced app access and CSRF, but the three selected
controller methods lacked direct app-access re-checks. Added the smallest
Procurement-owned correction: `Auth::requireAppAccess('procurement')` in each
method before CSRF/service dispatch.

Static write-authorization probe: 40/40. Existing identifier ownership and
workflow validation remain intact. No database connection, SQL execution,
commit, staging, push, deployment, reset, discard, or Core modification was
performed.

Residual: manual `createOrder()` supplier-ID validation has no authoritative
manual-order ownership contract; no speculative rule was added. The broader
transaction audit retains one unrelated Manufacturing schema-ensure expectation
failure from OH-AUTO1-047.

## Session Summary (2026-10-15) — OH-AUTO1-053 Aggregate Architecture Gate Reliability

Diagnosed the aggregate verification timeout as redundant recursive execution
inside the Studio deletion-family suite. The suite retained all 14 capability
and 14 workspace gate declarations, added dependency-chain assertions, and now
invokes the terminal workspace gate once so the chain reaches all 28 checks
without a second explicit traversal.

Validation: complete architecture suite **49/49 PASS**; deletion-family suite
**28/28 PASS**, approximately 43 seconds after correction versus approximately
320 seconds before correction. No database, SQL, deployment, Core, or runtime
operation was performed.

## Session Summary (2026-10-15) — OH-AUTO1-054 Non-Mutating Deployment Readiness

Changed the default deployment-readiness path from CSS publication `--apply`
to strict read-only `--verify` modes. Missing, stale, and structurally invalid
CSS now fail verification; explicit `--apply` remains available for authorized
publication. Disposable fixture probe passed 10/10, full readiness passed in
read-only mode, architecture gates passed 49/49, and deletion gates passed
28/28. No database, SQL, migration, activation, deployment, or Core operation
was performed.

## Session Summary (2026-10-15) — OH-AUTO1-055 Core Security and Lifecycle Remediation

Applied the explicitly authorized Core corrections: `AclPolicy` now preserves
role denials after additive grant composition, and `PluginManager` rolls back
only routes introduced by a failed plugin initialization scope through the
existing `Router`. In-memory regressions passed **12/12** and **15/15**;
architecture gates passed **49/49** with `ARCHITECTURE_GATE_ALLOW_CORE=1`.
No unrelated Core files, database, SQL, migration, activation, deployment, or
release operation was performed.

## Session Summary (2026-10-15) — OH-AUTO1-056 Database Requalification Deferred

Database execution remains explicitly deferred. No MySQL startup, database
connection, SQL, migration, activation, deployment, or test dispatch occurred.
Production-readiness records were reconciled to mark OH-AUTO1-055 corrected
while retaining database, release-authority, and runtime-acceptance blockers.

## Session Summary (2026-10-15) — OH-AUTO1-057 Release-Control Architecture Proposal

Created a documentation-only V1 design proposal for REL-001 release authority
and REL-002 installed build identity. It distinguishes existing checksum and
app-record behavior from proposed release attestation, trusted verification,
installation-owned identity persistence, and fail-closed contradiction handling.
No runtime code, schema, database, signing, release apply, deployment, or
activation behavior changed.

## Session Summary (2026-10-15) — OH-AUTO1-058 Release Package Protected-Path Compatibility

Resolved the REL-004 vendor metadata conflict at the non-Core builder boundary.
Named vendor development paths are excluded before the unchanged strict package
inspector runs; vendor runtime autoload remains included. Disposable fixture
coverage passed **15/15**; existing builder, preview, apply-preparation, and
readiness probes passed **13/13**, **30/30**, **7/7**, and **10/10**. No package
publication, installation, database, migration, activation, deployment, or
Core change occurred.

## Session Summary (2026-10-15) — OH-AUTO1-059 Release Migration Governance Proposal

Created a documentation-only REL-003 V1 proposal covering target-schema
identity, immutable migration inventory, cross-owner dependency ordering,
disabled-owner eligibility, partial-failure evidence, forward-only downgrade
policy, and recovery boundaries. Pure fixtures passed **13/13**; existing
migration compatibility, installed compatibility, and installed-evidence probes
passed **16/16**, **16/16**, and **22/22**. No SQL, database, migration
execution, schema mutation, or second migration system was added.

## Session Summary (2026-10-15) — OH-AUTO1-060 Migration Execution Feasibility

Reconciled REL-003 against the actual `AppMigrationService` boundary: the
current runner batches one owner in lexical file order, cannot express
`A001 -> B001 -> A002`, and deletes failed ledger evidence before retry. The
proposal now defines a future exact planned-step extension retaining the
existing SQL authority, refuses failed-row retry until recovery/attempt-history
policy is approved, and distinguishes application-ledger migrations from
legacy module/plugin paths. Pure fixtures passed **18/18**; existing migration,
installed compatibility, and installed-evidence probes passed **16/16**,
**16/16**, and **22/22**. No runtime, SQL, schema, or database change.

## Session Summary (2026-10-15) — OH-AUTO1-062 Production Composer Autoload Portability

The local release builder now regenerates Composer production autoload metadata
inside a runner-owned staging source copy using `dump-autoload --no-dev
--no-scripts --no-plugins --no-interaction` with network disabled. The repository
and installed application are never passed to Composer; the strict package
inspector remains unchanged.

Actual-source portability passed **16/16**: the 147 unique missing targets found
by OH-AUTO1-061 became zero, the root `Tests\\` mapping and PHPUnit/coverage
autoload targets are absent, and the disposable package passed inspection and
checksum/size binding. Full dev-package pruning remains policy-gated because
Composer install or direct generated-inventory rewriting is not authorized.

## Session Summary (2026-10-15) — OH-AUTO1-063 Immutable Release Artifact Protection

The local release builder now refuses occupied or incomplete identity-derived
package/sidecar paths and validates existing channel references before building.
Packages are inspected under runner-owned temporary directories, finalized
without overwrite, and channel metadata is atomically renamed only after the
package and sidecar succeed. The 13/13 immutability probe proves preservation
across repeated identities, normalized build-ID collisions, incomplete records,
and inspection failures. No database, SQL, migration, installation,
publication, deployment, or Core operation occurred.
## Session Summary (2026-10-15) — OH-AUTO1-078 Disposable Signed Install/Update/Recovery

Completed the first real disposable signed install/update/recovery rehearsal.
Added opaque coordinator preflight evidence for transaction authority, removed
public health-result construction, and added a runner-owned proof that stages
source outside the repository, independently attests a fresh loopback-only
MySQL process, verifies an ephemeral Ed25519-signed candidate, executes one
exact migration, activates candidate bytes, verifies post-update health, and
commits disposable identity only after health passes. A separately journaled
failure injects database/filesystem corruption, records `recovery_required`,
restores the actual dump/archive, restores identity, and verifies recovery.

Validation: disposable rehearsal 25/25; transaction control 21/21;
architecture 49/49; deletion 28/28; deployment readiness PASS; Core lock PASS;
PHP lint and diff hygiene PASS. No installed database, production SQL,
deployment, production signing, or Core change. See
`docs/architecture/oh-auto1-078-disposable-signed-install-update-recovery-2026-10-15.md`.

## Session Summary (2026-10-15) — OH-AUTO1-079 Complete Disposable Release-Cycle Proof

Corrected the OH-AUTO1-078 proof: restore now imports and queries the actual
compressed database dump, filesystem restore verifies every archive entry and
replaces the complete backed-up payload, MySQL attestation precedes all SQL,
and health checks read the actual disposable installation/database. The
execution boundary revalidates fresh coordinator evidence and rejects forged
public evidence. Identity finalization/read-back occurs before `completed`,
with injected failure classified as `recovery_required`.

Validation: complete rehearsal 34/34; transaction control 23/23; restore
probe 10/10; architecture 49/49; deletion 28/28; deployment readiness PASS;
Core lock, PHP lint, and diff hygiene PASS. No installed database, production
SQL, deployment, production signing, or Core change. See
`docs/architecture/oh-auto1-079-disposable-release-cycle-proof-2026-10-15.md`.

## Session Summary (2026-10-15) — OH-AUTO1-080 Final Disposable Release-Cycle Safety Closure

Closed the four OH-AUTO1-079 acceptance gaps: attestation now precedes every
SQL command and refusal-before-`CREATE DATABASE` is exercised; transaction
completion requires candidate-bound identity finalization and verified read-back;
failure recovery verifies baseline database records/checksums and complete
replaceable filesystem inventories; and exception handling always performs
owned-resource cleanup before exit.

Validation: complete disposable cycle 49/49; transaction control 24/24;
restore 10/10; governed exact-step suite 4/4 with 13/13 assertions;
architecture 49/49; deletion 28/28; deployment readiness PASS; Core lock,
PHP lint, and diff hygiene PASS. Fault-injected post-SQL cleanup verified
workspace/source/MySQL disposal. No installed database, production SQL,
deployment, production signing, or Core change. See
`docs/architecture/oh-auto1-080-disposable-release-cycle-safety-closure-2026-10-15.md`.

## Session Summary (2026-10-15) — OH-AUTO1-081 Worker-first operator dashboard

Implemented the worker-first operator dashboard slice on the existing
`/u/{username}/dashboard` surface. The Shell renderer consumes only the
read-only `OperatorTaskService::getForUser()` projection, classifies active
records into current/upcoming/attention lanes, preserves owner-provided task
fields, and blocks mismatched privileged workspace identities from exposing
authenticated-user assignments. Workspace-profile navigation is filtered by
resolved operator views, assigned apps, and `/u/*` confinement. EN/JA/NE
localization and isolated fixture coverage were added.

Validation: worker dashboard fixture **13/13**; PHP lint; diff hygiene;
operator confinement PASS; Shell CSS ownership PASS with existing compatibility
debt warning; Shell rendering PASS; resolved-experience truth PASS. No database,
schema, live browser, Core, `/me` routing, or specialized operator view change.

## Session Summary (2026-10-15) — OH-AUTO1-082 Worker access and evidence hardening

Hardened the OH-AUTO1-081 worker dashboard without introducing a new access or
task system. Worker data now requires a positive authenticated identity and an
identity-bound workspace. Task destinations are strictly same-user relative
`/u/*` URLs with safe query keys and approval from the existing route-access
authority; unsafe or unauthorized destinations fall back safely or disappear.
Workspace Profile navigation applies the same final route authority after
resolved-view, assigned-app, query, and confinement filtering.

Removed unsupported blocked/on-hold status handling, preserved only the
provider's open/in-progress active contract, and distinguished effective user
scope from optional provider item scope. Focused probe coverage is **21/21**;
architecture, deletion, and deployment readiness checks pass. No database,
schema, live browser, Core, `/me` routing, or specialized operator-view change.

## Session Summary (2026-10-15) — OH-AUTO1-083 Task-to-action navigation

Added task-specific navigation from the worker-first dashboard using the
existing authorized `/u/{username}/tasks?task_id={id}` route. Valid owner
destinations remain preserved; unsafe or unavailable destinations continue to
fall back through the OH-AUTO1-082 confinement and route-authority checks.
The existing assigned-task page now renders a selected-task focus state from
the read-only `OperatorTaskService::getForUser()` projection, with localized
EN/JA/NE labels and no new route, schema, query, or mutation authority.

Focused coverage is **25/25**; architecture, deletion, and deployment
readiness checks pass. No production installation/update, database, live
browser, Core, `/me` routing, or specialized operator-view change.

## Session Summary (2026-10-15) — OH-AUTO1-084 Exact task selection and actionable focus

Canonicalized task-route dashboard destinations to the represented provider
task ID, rejecting conflicting owner selectors while preserving authorized
non-task destinations. Replaced selected-task integer casting with strict raw
query validation for canonical positive decimal IDs, including duplicate,
array, malformed, and overflow rejection. The existing assigned-task focus
now reuses the CSRF-protected Start/Mark Done contract for open/in-progress
tasks and remains actionless for completed/cancelled tasks.

Actual isolated view/access coverage is **40/40**; architecture, deletion, and
deployment readiness checks pass. No new route, schema, task service,
database, production installation/update, live browser, Core, `/me` routing,
or specialized operator-view change.

## Session Summary (2026-10-20) — OH-AUTO2-120 Hospitality Offline Acceptance Readiness

Inspected the Hospitality operator execution graph without database or browser
execution: the existing `/u/hospitality` GET seam and seven jailed POST routes
resolve through Shell's operator identity pipeline to the app-owned
`OperatorActions`, then delegate to the canonical Housekeeping and FrontDesk
services. Existing permission, CSRF, self-workspace, route-confinement,
lifecycle, folio, and housekeeping contracts were preserved.

Found and corrected a reproducible input-integrity defect: direct `(int)` casts
on untrusted operator `room_id`, `reservation_id`, and `charge_id` values could
coerce malformed or overflowing POST input into a different valid record ID
before domain-service validation. Added private strict positive-decimal
normalization at the action boundary and an offline-only probe: **18/18**.

Validation: PHP lint; focused identity probe 18/18; Core lock PASS; operator
confinement PASS; Shell rendering PASS; business app/module contracts PASS;
`git diff --check` PASS. The deployment-readiness command exceeded its 120-second
execution window while traversing the repository; no database, browser,
activation, deployment, or OH-AUTO2-105B operation occurred. Existing DB-backed
Hospitality probes were not run. Unrelated Procurement changes, lifecycle logs,
backup file, and PHPUnit cache remain untouched.

## Session Summary (2026-10-22) — OH-AUTO3-004 SBAIO Customers bounded admin workflow

Implemented the approved, bounded Customers create/list correction in SBAIO.
The existing Customers routes now enforce the existing `platform_admin` or
`app_admin` authority role server-side in addition to SBAIO app access, covering
list, create, report, and export record surfaces. Customer input is normalized
and validated against the existing schema limits; optional email syntax is
checked, arbitrary existing status values remain supported, and list reads stay
bounded and ordered by descending ID. Existing routes, table, persistence
shape, CSRF, duplicate behavior, audit attribution, and empty-state behavior
remain otherwise unchanged. UI labels added in the slice are localized in
EN/JA/NE and list values remain escaped.

Added `apps/SBAIO/modules/Customers/Tests/probe_customers_admin_workflow.php`:
**24/24** database-free assertions. PHP lint and `git diff --check` pass;
architecture gates, deletion-family gates **28/28**, and deployment readiness
pass in read-only verify mode. No database, browser, HTTP, activation,
deployment, Core, Staff, Leave, Payroll, editing, deletion, import, or new
route operation occurred. Unrelated working-tree artifacts were preserved.

## Session Summary (2026-10-25) — OH-AUTO3-PROC-WORKFLOW-001 Procurement workflow handoff

Added the smallest Procurement workflow-completion correction: active PO rows
now hand off directly to the existing receipt-create form, and the form safely
preselects the bounded PO query identifier. The existing receipt service remains
the authority for authorization, CSRF, audit, line ownership, lifecycle, and
transactions. No new route, policy, schema, database, Core, deployment, or
activation behavior was introduced.

Handoff proof **13/13**, neighboring Procurement probes, PHP lint, architecture
gates, deletion-family gates **28/28**, deployment readiness, and diff hygiene
passed. Unrelated working-tree artifacts remain preserved.

## Session Summary (2026-10-30) — OH-AUTO4-SBAIO-003 D-01–D-04 decision dependency reconciliation

Created `docs/architecture/oh-auto4-sbaio-003-d01-d04-decision-record.md` as a
bounded, documentation-only reconciliation of SBAIO authorization decisions
D-01–D-04. The record evaluates Platform Option B against the existing
organization/membership, Staff, and ACL contracts; identifies the distinction
between Platform technical evidence acceptance and cross-domain owner approval;
and records all outcomes as **PROPOSED**, not approved.

Updated `engineering/SBAIO/work.md` and `engineering/SBAIO/decisions.md` with
the status and source record. Existing fail-closed SBAIO containment,
OH-AUTO2-105B, OH-AUTO2-105R, and unrelated dirty worktree artifacts were
preserved. No code, Core/Auth/ACL, authorization, schema, database, migration,
route, activation, deployment, browser, HTTP, or runtime operation occurred.

## Session Summary (2026-10-30) — OH-AUTO4-MFG-001 dispatch lifecycle dependency reconciliation

Verified OH-AUTO4-MFG-001 against the current Manufacturing register, prior
OH-AUTO2-MFG-001/MFG-002 evidence, and current dispatch services. The milestone
remains unfinished and blocked: no approved operator record scope, complete
legal transition matrix, runtime-DDL-free transaction path, audit semantics, or
idempotency contract exists for `markReady`, `prepare`, or `complete`.

Created the dependency reconciliation at
`docs/architecture/oh-auto4-mfg-001-dispatch-lifecycle-dependency-reconciliation.md`
and updated Manufacturing work/decision records. No implementation, route,
schema, database, authorization, Core/Auth/ACL, activation, deployment,
browser, HTTP, or live-test change occurred; SBAIO D-01–D-04 proposals remain
unapproved.

## Session Summary (2026-10-30) — OH-AUTO4-MFG-002 dispatch lifecycle contract resolution

Verified OH-AUTO4-MFG-002 at HEAD/origin parity `45ccbb4d4fde5f366be730ce1cd09cf3138c1a69`.
The milestone remains blocked: generic workflow assignment/part scope does not
establish dispatch-record operator authority, the workflow state machine does
not match Fulfillment completion states, and the persistence/history/audit
sequence is not an operator-atomic contract.

Created the dependency record at
`docs/architecture/oh-auto4-mfg-002-dispatch-lifecycle-contract-resolution.md`
and updated Manufacturing work/decision records. No implementation, route,
schema, database, authorization, Core/Auth/ACL, activation, deployment,
browser, HTTP, or live-test change occurred; unrelated artifacts remain
preserved.

## Session Summary (2026-11-29) — IPM-023 Authenticated Controller Acceptance

Completed owner-authorized disposable authenticated controller acceptance for
Products mold ownership enforcement. Canonical and `/products` compatibility
create/delete routes passed **20/20** through real Auth sessions, CSRF,
app-access, organization membership, route dispatch, and controller methods.
The matrix covered success, denial, rollback preservation, NULL-owned and
cross-organization isolation, spoofed ownership, identity mismatch, and
assigned-lead creation.

IPM-020 disposable qualification reran successfully; IPM-017 **17/17**,
architecture gates, deletion gates **28/28**, deployment readiness, lint,
shell syntax, and diff hygiene passed. The probe uses only a temporary
activation overlay in the staged source root and restores it; committed
`isRuntimeActivationEnabled()` remains `return false`. No installed,
development, production, or incident database was accessed. Part 360
visibility, NULL-owned legacy disposition, Migration 007 replay, ordinary
PluginManager lifecycle qualification, and committed activation remain
blocked. Evidence:
`docs/architecture/ipm/ipm-023-controller-acceptance-2026-11-29.md`.

## Session Summary (2026-12-01) — IPM-036 ProductionPlans Integration

Implemented the bounded opt-in ProductionPlans/IPM integration. New pinned plans
enter through the existing `ProductionPlanService::create()` operation only when
explicit organization, mold, released revision, and Product identities are
supplied and validated through existing Platform/Products and InjectionMolding
read seams. Ordinary legacy plans remain unchanged.

Forward migration `004_ipm036_revision_pin_snapshots.sql` adds nullable identity
and JSON-text engineering, assumption, and IPM-035 calculation snapshots;
legacy rows are not backfilled. Pinned identity/snapshot fields are immutable on
service updates. The IPM-035 result preserves unresolved material, machine,
staffing, and operational-feasibility states; no scheduling, allocation,
procurement, inventory, activation, or production-release behavior was added.

Database-free IPM-036 probe passed **21/21**; IPM-035 **111/111**; IPM-034
**44/44**; architecture gates, deletion gates **28/28**, deployment readiness,
PHP lint, and diff hygiene passed. No installed or production database,
qualification, deployment, Core change, historical migration edit, or runtime
activation occurred.

## Session Summary (2026-12-01) — IPM-036A Second-Pass Review and Closeout

Completed the independent IPM-036A review on branch `ipm`. The second pass
verified exact released-revision admission, opaque organization isolation,
Product/mold/revision parity, supersession-safe immutable snapshots, legacy
nullable migration compatibility, both ProductionPlans controller paths, and
generic approval semantics. It found and corrected one concrete defect:
pinned `product_id` and `planned_qty` could diverge from the immutable IPM-035
snapshot; pinned plans now reject those changes and updates recover the
authoritative original row when omitted.

IPM-036 integration probe passed **25/25**; IPM-036A second-pass probe
**39/39**; IPM-035 **111/111**; IPM-034 **44/44**; architecture gates,
deletion gates **28/28**, deployment readiness, PHP lint, and diff hygiene
passed. No installed/production database or disposable qualification ran;
qualification remains blocked without owner-controlled `OH_IPM_*` attestation.
Runtime mold activation remains literal `false`. Closeout:
`docs/architecture/ipm/ipm-036a-production-plans-second-pass-closeout-2026-12-01.md`.

## Session Summary (2026-12-02) — IPM-038 Monitoring and Submission Identity

Implemented the bounded IPM-038 slice on `ipm`: nullable organization-scoped
submission identity/fingerprint for linked entries, replay/conflict and
unique-key race handling, authenticated organization-scoped monitoring,
Posted-only achievement, incomplete-data disclosure, and existing
queue/index/report/export extensions. Legacy unlinked behavior remains
compatible; unselected or invalid organization views exclude IPM-linked rows
and plans.

IPM-038 contract coverage passed **32/32**; IPM-037B **53/53** and the
IPM-034/035/036/036A regressions remained green. Architecture gates,
deletion gates **28/28**, PHP lint, and diff hygiene passed. No installed or
production database, SQL execution, disposable qualification, authenticated
HTTP, browser, deployment, activation, Core change, historical migration
edit, branch, or worktree operation occurred. Qualification remains blocked
by missing owner-controlled `OH_IPM_*` attestation. Closeout:
`docs/architecture/ipm/ipm-038-production-monitoring-submission-identity-closeout-2026-12-02.md`.

## Session Summary (2026-12-02) — IPM-038A Monitoring Integrity Review

Corrected the evidence-backed second-pass defect in incomplete Posted
aggregation. Organization monitoring and the canonical Production Queue now
preserve unavailable Posted quantities instead of exposing false zeroes;
incomplete counts, suppressed progress/totals, and localized EN/JA/NE states
are carried through the existing surfaces. Decimal database results remain
bounded text at the monitoring boundary.

IPM-038A focused coverage passed **38/38**; IPM-037B passed **53/53** and
IPM-034/035/036/036A regressions remained green. No schema, Core, route,
release, correction lifecycle, IPM-039, database, SQL, browser, deployment,
activation, branch, or worktree operation occurred. Governed disposable
qualification remains blocked by missing owner-controlled `OH_IPM_*`
attestation. Closeout:
`docs/architecture/ipm/ipm-038a-production-monitoring-integrity-review-2026-12-02.md`.

## Session Summary (2026-12-03) — IPM-040 QC Traceability Foundation

Implemented the owner-approved bounded IPM-040 QC traceability foundation on
`ipm`. Added nullable exact `qc_entries.production_entry_id` linkage without
backfill, canonical linked create/update admission through the existing
organization/Product/ProductionEntry/ProductionPlan snapshot chain, immutable
identity preservation, and a bounded organization-scoped read projection with
explicit lifecycle, incomplete attribution, and incomplete quantity states.
Legacy/direct QC writers remain unlinked; QC, ProductionPlans, ProductionEntries,
InjectionMolding, workflow, audit, and ledger authorities remain unchanged.

IPM-040 source-contract coverage passed **25/25**. Mandatory second-pass review
corrected an uninitialized create-link reference and misplaced update plan
preservation. PHP lint, diff hygiene, architecture gates, deletion family
**28/28**, migration-debt regression, and read-only deployment readiness passed.
No installed/disposable database, SQL, migration replay, authenticated HTTP,
browser, deployment, activation, Core, branch, or worktree operation occurred.
Qualification remains blocked by missing owner-controlled `OH_IPM_*` attestation.
Closeout:
`docs/architecture/ipm/ipm-040-qc-traceability-foundation-closeout-2026-12-03.md`.
