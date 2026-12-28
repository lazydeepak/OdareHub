# HR (Human Resources App)

## Purpose

The HR App is the independent shared owner of workforce identity and
time records for OdareHub. Manufacturing, SBAIO and Hospitality are
consumers; none of them owns these masters.

**Workspace key:** `Hr`
**App:** `apps/Hr` (manifest id `hr`, canonical route `/apps/hr`)

## Target State

One employee identity master, one attendance/leave/schedule record set,
consumed by every business App through HR-owned contracts. Apps keep
their own business workflows (payroll calculation in SBAIO, production
assignments and machine qualifications in Manufacturing).

## Responsibilities

- Employee identity master (`sbaio_staff`, physical name retained).
- Attendance records and the manual submission contract.
- Leave requests and the draft-only submission contract.
- Holiday calendar and schedule templates/assignments.
- Shared read contract `Apps\Hr\Services\StaffingAvailabilityReadService`.
- HR-owned schema migration `apps/Hr/migrations/001_hr_core_tables.sql`.

## Boundaries

- Payroll calculation, timecard generation workflows and leave
  approval lifecycle remain SBAIO-owned consumers.
- Production assignments, machine qualifications and production
  responsibilities remain Manufacturing-owned.
- Table renaming (`sbaio_*` -> `hr_*`) is a later persistent decision;
  IDs and history are preserved meanwhile.
