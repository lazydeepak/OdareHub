# OH-MFG-TRACEABILITY-PERSONNEL-CONTRACT-PROPOSAL-01

Decision-ready proposal — 2026-12-28 — Planner/Worker
Status: **Owner decision required.** No implementation, schema change, or
persistent-database execution is authorized by this document.

## Question

Two emergency-impact lanes remain explicitly unknown because the required
relationships are not recorded anywhere:

1. **Assembly** — which assembly work depends on a specific production plan?
2. **Personnel** — which assigned people are recorded against a machine/plan
   on a given date?

This proposal asks the Owner to approve (or reject) the smallest
ownership-correct contract change for each, or to leave both lanes unknown.

## Evidence (verified in current code, Pass 184)

### Assembly

- `mfg_assembly_entries` (`AssemblyEntries/migrations/001_assembly_entries.sql`)
  has **no** `production_plan_id`, `production_entry_id`, or lot/batch column,
  and no `organization_id`.
- `assembly_plan_id` references the shared `mfg_part_demands` assembly
  demand bucket, unique per *(product, date)* — shared by every production
  plan for that product/day.
- `source_type`/`source_id` are written only as `assembly_plan` /
  `processing_operation` (both = assembly demand id) or `work_demand`
  (null ids; linkage via `mfg_work_execution_links` on product+date+route key).
- Existing consumers (`StageTransitionService`, `AssemblyAdapter`) aggregate
  by product(+date) only. Product/date matching cannot attribute quantities
  when two plans share a product and day (disposable-probe proven, Pass 184).

### Personnel

- `sbaio_schedule_assignments` (`SBAIO/modules/Schedules/install.php`) carries
  `staff_id`, `schedule_date`, `template_id`, times, free-text `job_label`,
  and `assignment_status` — **no** `organization_id`, `machine_id`,
  `production_plan_id`, qualification, or role foreign key.
- `sbaio_staff` carries free-text `department_name` / `branch_name` /
  `role_label` only. Unique key *(staff_id, schedule_date)*: one assignment
  row per staff member per day.
- Manufacturing consumes SBAIO rosters descriptively today; nothing certifies
  that a named person is assigned/qualified for a specific machine or plan.

## Proposal A — Assembly plan link (recommended)

**Owner:** Manufacturing `AssemblyEntries` module (table owner);
Manufacturing impact service is read-only consumer.

Smallest change:

1. Additive nullable `production_plan_id INT NULL` + index on
   `mfg_assembly_entries` (master = `production_plans`, existing Manufacturing
   master; no new table, no parallel planning engine).
2. Capture **only at execution creation**, only when the operator explicitly
   selects a production plan that existing admission already covers
   (same product; organization parity/membership via existing services).
   Writers that do not select a plan leave it `NULL`. **No backfill and no
   product/date inference — ever.**
3. Read upgrade: the impact `assembly` lane reports recorded entries per
   plan (count, planned/completed/rejected quantities, statuses) only for
   linked rows, resolving organization through the linked plan. Unlinked
   plans stay `unknown` with reason `no_production_plan_link_recorded`
   (distinct from today's contract-absent `no_production_plan_link`).
4. Migration is prepared as a file and qualified **disposable-only** (the
   Decision B precedent). Persistent execution requires separate Owner
   authorization; rollback is trivial (nullable column, readers ignore it).

Rejected alternatives: deriving links from the demand bucket by product+date
(ambiguous — proven); a separate assembly↔plan allocation table (heavier,
duplicate subsystem for a single FK).

Explicitly out of scope: lot/batch traceability (no lot concept exists in
production entries today), assembly scheduling/feasibility claims,
auto-assignment of plans to assembly work.

## Proposal B — Personnel recorded-assignment link (recommended)

**Owner:** SBAIO `Schedules` module (assignment owner); Manufacturing impact
service is a read-only consumer through an SBAIO-owned read method.
No Manufacturing-owned staffing table (parallel subsystem — rejected).

Smallest change:

1. Additive nullable columns on `sbaio_schedule_assignments`:
   `organization_id INT NULL`, `machine_id INT NULL` (Manufacturing machine
   master id, stored as a plain reference), `assignment_role VARCHAR(40) NULL`
   (controlled vocabulary proposed: `operator`, `setup`, `helper`, `qc`,
   `leader`, `other`). Index on *(organization_id, machine_id, schedule_date)*.
2. Capture in the existing SBAIO schedule-assignment surface as optional
   fields (machine chosen from the organization's active machines). Existing
   rows stay `NULL` — no inference from `job_label`, department, or names.
3. Read upgrade: the impact `people` lane reports **recorded assignments**
   only (count + role breakdown for the plan's organization/machine/date
   with `assignment_status` in the planned/confirmed set). Wording stays
   "recorded assignment" — it does **not** claim presence, attendance, or
   certification. Qualification/certification evidence is a phase-2 decision
   (would need cert name/expiry ownership on staff records) and is not
   smuggled into v1.
4. Same staged rollout as Proposal A: migration file + disposable
   qualification first; persistent execution under separate authorization.

Rejected alternatives: Manufacturing-owned staffing/assignment table
(parallel subsystem, splits schedule truth); parsing `job_label`/
`department_name` text (inference from free text — unsafe).

## Validation either way (when authorized)

- Disposable probes: organization isolation (foreign org sees nothing),
  multiple plans per product/day (assembly rows attribute only where linked),
  partial production, overlapping disruptions, unlinked rows stay unknown,
  quantity reconciliation (planned vs completed vs rejected, never summed
  with production quantities).
- PHPStan, architecture gates (core-lock, confinement, module contracts),
  progress validation, browser verification on the served instance with a
  read-only actor. Persistent DB untouched until separately authorized.

## Decision requested

Approve A, B, both, or neither — with the conditions above (additive nullable
contracts, capture-at-source only, no backfill/inference, disposable
qualification first, persistent execution separately authorized). Until then
both lanes remain explicitly unknown, which is the correct fail-closed state.

---

## Addendum (Pass 197) — SBAIO Work Entry submission contracts

**Status: proposal only — Owner decision required. Nothing implemented.**

Evidence: Work Entry `attendance_entry`, `timecard_entry`, and
`leave_request` submissions currently land only in `audit_activity_log`
metadata and never reach the SBAIO modules. Tracing the owning modules:

- Attendance: `AttendanceController::saveEntry` inserts into
  `sbaio_attendance_daily` (staff_id + date unique; upsert-as-correction)
  from an explicit active-staff select. No service-layer contract.
- Leave: `LeaveController::createLeave` inserts into
  `sbaio_leave_requests` (staff_id, dates, type; status defaults to
  `approved` when not submitted — an approval-lifecycle decision in
  itself). No service-layer contract.
- Timecards: `TimecardGenerationService` derives timecards from
  attendance; there is no manual timecard-entry table contract for the
  Work Entry clock fields to write to.
- Staff identity: `sbaio_staff` has no `user_id`; `email` is nullable and
  non-unique. Matching a login user to a staff row by email would be
  inference and is expressly rejected. `sbaio_staff` also has no
  organization dimension today (global active-staff list is existing
  SBAIO semantics, mirrored by the Attendance form).

Smallest proposed change (SBAIO-owned, no Core change):

1. Per-module submission services extracted from the controllers'
   insert logic (`recordManualEntry` for attendance honoring the
   staff+date upsert-as-correction semantics; `createRequest` for leave
   with explicit status), leaving controller HTTP behavior unchanged.
2. Work Entry SBAIO forms gain an explicit active-staff select (the same
   list the Attendance form uses); the submitting operator's role gates
   stay as they are. No email/name matching anywhere.
3. `timecard_entry` is removed from Work Entry (timecards keep generating
   from attendance) unless the Owner prefers remapping it to an
   attendance correction — a product decision, not an engineering guess.
4. Authorization boundary: existing SBAIO app/module access contracts
   govern who may submit; staff must exist and be active; leave status
   on creation must be decided explicitly (draft vs approved) rather
   than inherited from the controller default.

Until authorized, SBAIO Work Entry submissions remain audit-log records
only and must not be treated as attendance/timecard/leave records of
account.
