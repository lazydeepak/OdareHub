# HR — Decisions

## 2026-12-28 — HR ownership transferred from SBAIO to the independent HR App (Pass 226)

Owner direction: Manufacturing, SBAIO and Hospitality must operate
independently; shared HR capability therefore lives in its own App
(`apps/Hr`), not inside SBAIO. Existing SBAIO classes remain as
inheritance shims so historical references keep working. Table
renaming and SBAIO module-UI migration are staged later slices;
persistent schema execution beyond identified targets remains
separately authorized.

## 2026-12-28 — Organization isolation model for workforce records (Pass 239)

Ownership split established from existing records:

- **Person-owned records** (belong to the employee/staff identity):
  `sbaio_staff` identity row, `sbaio_attendance_daily` rows (per
  staff_id), `sbaio_leave_requests` (per staff_id). Organization is
  an engagement dimension stamped on the person/rows, never inferred
  from names or emails.
- **Organization-owned records:** `sbaio_schedule_assignments`
  (already carries organization_id/machine_id/assignment_role,
  Pass 209), schedule templates remain site-wide templates.
- **Site-global:** `sbaio_holiday_calendar` (shared calendar; stays
  global until a per-organization calendar requirement exists).
- **Identity mapping:** platform users link to organizations via
  `org_user_memberships`; there is deliberately **no** user-to-staff
  identity link (Pass 207: explicit staff selection on submissions,
  no login inference, email/name matching forbidden). Staff rows
  gain a nullable `organization_id` (engagement organization);
  NULL means legacy/unscoped and stays visible only to platform
  admins on HR screens. No backfill is performed or implied.
- **Exposure risk addressed:** before this pass any HR/SBAIO-screen
  user could list every employee (incl. salary fields) site-wide.
  HR screens now scope by the viewer's organization memberships
  when the column exists; pre-migration installs keep prior
  behavior until the additive migration runs.
