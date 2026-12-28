# /apps/Hr/AGENTS.md

> This directory owns the independent shared HR capability.
> Keep HR logic in this app, not in core or other apps.

## Scope

HR owns:
- employee identity master (`sbaio_staff`, physical name retained)
- attendance records + manual submission contract
- leave requests + draft-only submission contract
- holiday calendar, schedule templates and assignments
- shared workforce read contract (`Services/StaffingAvailabilityReadService`)
- HR module screens under `modules/` (Staff, Attendance, Leave, Schedules at `/apps/hr/...`)

## Rules

- Use app-owned routes under `/apps/hr/...` for canonical HR surfaces.
- Legacy `/apps/sbaio/staff|attendance|leave|schedules` GET bookmarks redirect here from SBAIO (compat routes owned by SBAIO, enforcement by HR).
- Do NOT move HR business logic into core, SBAIO, Manufacturing or Hospitality.
- Screen admission is level+module aware (`hr_require_access(level, module)`): view / manage / export. Legacy SBAIO assignment grants view only during transition; mutations require HR assignment or `hr.{module}.manage`; exports (salary-bearing) require `hr.{module}.export` or `hr.manage` even for HR-assigned users.
- Manufacturing, SBAIO and Hospitality consume workforce evidence only
  through HR-owned services and must tolerate `unavailable` when HR is absent.
- Manufacturing production assignments and machine qualifications stay
  Manufacturing-owned; payroll calculation, timecard workflows and leave
  approval lifecycle stay SBAIO-owned consumers.
- Schema changes are additive, disposable-qualified first; physical
  `sbaio_*` table names and existing IDs are preserved until a recorded
  rename decision.
- Do NOT create runtime dependencies on OdareHub Studio; HR must run
  normally when `/apps/Studio` is absent or disabled.
