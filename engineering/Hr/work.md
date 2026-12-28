# HR — Work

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
