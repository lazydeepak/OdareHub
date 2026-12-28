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
