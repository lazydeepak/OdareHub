# HR — Work

## 2026-12-29 — Pass 415 Slice C: HR report registry for hub discovery

- New `apps/Hr/Services/ModuleReportRegistryService.php`: declares the four HR module reports (attendance/leave/schedules/staff) from plugin.json manifests gated by installed_plugins activation (sibling registry pattern). Discovery only — `hr_require_access` view/export gates on destination routes unchanged (view does not confer export). Live-verified via Shell hub HR group (4 reports resolve).

## 2026-12-29 — Pass 357 Cross-App contract method docblocks

- Documentation-only increment: why-focused docblocks for the 9 previously undocumented HR contract methods. Documents absent-punch null semantics in datetime combining, the always-false personnel widget privacy gate, salary-bearing CSV export bounds/authorization-at-caller and formula-injection cell neutralization, missing-punch/pending-leave count definitions (workday-like days only; draft weighs as pending; approval lifecycle stays SBAIO-owned), and fail-closed column/count degradation for absent HR storage. Re-scan: 0 undocumented methods across HR services excluding `HrWorkbookDemoSeedService` (demo seed orchestration, not a consumer contract; 48 methods remain undocumented there by scope decision). Verified: `sbaio-independence` PASS; `sbaio-submission-contracts` PASS; `manufacturing-e2e-cycle` PASS; served-bootstrap-loading PASS (35/35); PHPStan/CS clean.

## 2026-12-28 — Pass 226 Independent HR App established

- New `apps/Hr` business app owns the shared HR contracts: staffing
  read service, attendance submission service, leave submission
  service, and the core-table migration (physical `sbaio_*` names and
  IDs preserved). SBAIO classes are compatibility shims extending the
  HR classes. Manufacturing/Shell consumers rewired to
  `Apps\Hr\Services\*`; disposable `sbaio-independence` probe
  verifies SBAIO-absent operation and HR-owned schema creation
  (13/13). SBAIO module UI (Staff/Attendance/Leave/Schedules screens)
  migrates in later slices; payroll/timecards/leave-approval stay
  SBAIO-owned consumers.
- Local registration on `odarehub_demo`: migration 001 applied, app enabled, `/apps/hr` verified live in browser (Human Resources / Active staff: 0).

## 2026-12-28 — Pass 229 HR module screens migrated to HR ownership (direct on main)

- Staff, Attendance, Leave and Schedules modules move from `apps/SBAIO/modules/` to `apps/Hr/modules/` (controllers, views, routes, lang, install/update, widget registries, Schedules personnel-link migration). Canonical routes become `/apps/hr/staff|attendance|leave|schedules`; SBAIO keeps GET compatibility redirects from the old URLs. HR screens gate via `hr_require_access()` (platform admin, HR assignment, or legacy SBAIO assignment during transition) and no longer depend on SBAIO's ModuleReportRegistryService (personnel containment gate was SBAIO-registry policy; HR-local report/export service replaces it). Physical `sbaio_*` tables/IDs unchanged.
- Verification: disposable `sbaio-independence` probe extended (35/35 incl. module ownership/routing assertions); `sbaio-submission-contracts` 9/9 and `personnel-assignment-link` 6/6 green on moved paths; SBAIO containment + widget-privacy probes updated/green; PHPStan OK; CS clean on new/changed files; gates PASS (core-lock, system-app, business-modules, capability-ownership, confinement, layout). Browser live: `/apps/hr/staff|attendance|leave|schedules` render, `/apps/sbaio/staff` compat-redirects to `/apps/hr/staff`, HR CSV export streams correctly. Access decision: HR screens gate on platform-admin/HR-assignment/legacy-SBAIO-assignment (transition); the SBAIO registry fail-closed containment no longer applies to HR-owned screens (SBAIO-side surfaces for migrated keys now simply do not exist).

## 2026-12-28 — Pass 230 Access-boundary correction (level+module gates)

- Defect corrected: Pass 229's blanket legacy-SBAIO grant exposed mutations and salary-bearing CSV exports to any SBAIO-assigned user. Prior to migration those users held SBAIO app access but personnel screens/exports were fail-closed by the SBAIO registry (containment, not authorization), so the blanket grant exceeded prior effective access. `hr_require_access()` is now level+module aware: platform admin/admin-like parity retained; explicit ACL permissions (`hr.{module}.view|manage|export`, `hr.view|manage|export|access`) honored via AclPolicy within Core ownership (no Core edits — `hr.*` grants are not seeded in the Core role matrix, recorded as a Core-owned follow-up if the Owner wants role-matrix grants); HR assignment grants view+manage but not export; legacy SBAIO assignment grants view only. Compat redirects enforce nothing themselves (302 to canonical HR routes which gate). Organization isolation unchanged from the pre-migration schema: HR masters are site-global (`sbaio_staff` has no organization dimension — recorded F4/F5 residual, schema decision separate). Verification: independence probe 51/51 (incl. 16 policy assertions); PHPStan/CS/gates clean; browser: platform-admin staff screen + CSV export still live.

## 2026-12-28 — Pass 234 SBAIO adopts HR contracts for timecard/payroll/dashboard reads (direct on main)

- Extending `StaffingAvailabilityReadService` with the workforce reads SBAIO still performed directly against HR tables: attendance/schedule/leave/holiday period rows (staff-scoped and period-wide), staff selection + dimension values, staff identity lookups (id/name_ref/full_name) for parity/import, salary/name batch maps for payroll scaffold/index, dashboard workforce counts + monthly attendance summary. SBAIO TimecardService, TimecardGenerationService, PayrollParityValidationService, LegacyWorkbookImportService, SbaioLegacyImportService, PayrollScaffoldService, PayrollController, TasksService, NoticesService and SbaioDashboardController rewired to the contract with identical SQL semantics inside the HR owner.
- Verification: disposable `sbaio-independence` probe extended (66/66 incl. contract parity + structural no-direct-query assertions for all nine SBAIO consumers); `sbaio-submission-contracts` PASS; PHPStan/CS/gates clean. Browser: SBAIO dashboard renders with HR-contract counts; reports/timecards/payroll pages show their pre-existing personnel containment responses unchanged (no fatals). Note: Tasks/Notices active-staff options now use the HR contract's bounded (500) list where SBAIO previously queried uncapped — identical ordering/semantics below the cap.

## 2026-12-28 — Pass 239 HR organization isolation (direct on main)

- Additive migration `002_hr_organization_scope.sql` (nullable organization_id + index + FK on staff/attendance/leave; rollback = drop FK/index/column). HR contract gains org-aware reads (user org ids, org staff options, org scheduled count, column availability). Staff/Attendance/Leave HR screens scope lists to viewer memberships when the column exists (platform admins unscoped; legacy NULL-org rows admin-only); Staff creation stamps a validated organization_id. Disposable-qualified only — persistent execution not performed this pass.
- Verification: disposable `sbaio-independence` extended (75/75 incl. migration application, FK rejection, NULL-legacy exclusion from org-scoped options, org scheduled count, membership resolution); PHPStan/CS/gates clean. Browser live: HR Staff/Attendance/Leave screens render unchanged on the demo (column absent there — pre-migration behavior preserved). Persistent application of 002 to any target remains a separate authorized step; rollback = drop FK/index/column in reverse order (documented in the migration header).

## 2026-12-28 — Pass 240 HR write-path isolation (direct on main)

- Submission services (attendance/leave) validate staff organization and stamp it on writes when the Pass 239 column exists; explicit expected-organization callers fail closed on foreign or legacy-NULL staff. Pre-migration (column absent) behavior continues unchanged. HR screens re-validate POSTed staff against viewer organizations before writing; DataExchange attendance import stamps from the resolved staff row via the HR contract. Timecard generation gains an optional organization filter (SBAIO site-wide default preserved as its documented workflow scope).
- Verification: disposable `sbaio-independence` extended (81/81 incl. two-org write/stamp/foreign-denial/legacy-NULL assertions across attendance + leave submissions); pre-migration `sbaio-submission-contracts` still PASS (column-absent continuation proven); PHPStan/CS/gates clean; HR/SBAIO screens browser-verified live (demo DB pre-migration, behavior unchanged). Migration-first semantics: expected-organization writes fail closed pre-migration by design; unscoped legacy writes continue only where no organization can be enforced (documented). Persistent 002 application still separate authorized step.

## 2026-12-28 — Pass 241 Close pre-migration HR bypass; execute 002 on identified target (direct on main)

- Bypass found: actor-less submission calls (WorkEntry) and pre-migration screen lists (visibleOrganizationIds returned unscoped when the column was absent) let ordinary users read/write across organizations. Fix at the HR service boundary: submission services now require an actor context (admin flag or actor user id resolved to memberships); ordinary actors fail closed pre-migration and on foreign/legacy-NULL staff; screens fail closed pre-migration for non-admins. Migration 002 executed on identified target odarehub_demo under recorded authorization after backup (see verification in final entry).
- Verification: disposable `sbaio-independence` 86/86 (pre-migration ordinary-actor denial + admin preservation, post-migration cross-org actor denial, legacy ordinary denial, actor-less denial); pre-migration `sbaio-submission-contracts` PASS; PHPStan/CS/gates clean. Migration readiness on `odarehub_demo`: prerequisites verified (tables present, 0 rows, no conflicting FKs, org_companies present); per-table SQL backups written to session temp backups (stamp 20261228_205436); 002 applied via the app migration runner (recorded applied; row counts unchanged at 0; rollback = drop FK/index/column in reverse order per migration header, or restore backups). Browser live post-migration: HR Staff/Attendance/Leave and SBAIO dashboard render unchanged for platform admin.

## 2026-12-28 — Pass 251 visibleOrganizationIds consolidated into HR contract

- The Pass 239 helper duplicated across Staff/Attendance/Leave controllers is now `StaffingAvailabilityReadService::visibleOrganizationIdsForUser()` (admin detection shared via `isPlatformAdminUser`); controllers delegate one-liners. Behavior identical (sbaio-independence 86/86 previously; re-verified this pass).
