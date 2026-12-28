<?php

declare(strict_types=1);

namespace Apps\Hr\Services;

use App\Core\DB;

/**
 * Responsibility: Shared HR read contract (HR-owned masters:
 * sbaio_staff, sbaio_schedule_assignments, sbaio_leave_requests —
 * physical table names retained in this phase; IDs/history preserved).
 * Layer: Apps\Hr\Services
 * Dependencies: App\Core\DB (sbaio_schedule_assignments, sbaio_staff)
 * Key Side Effects: None beyond returning its computed data.
 *
 * Ownership terms (Pass 224, transferred Pass 226): the HR App owns
 * employee identity, attendance, leave, schedules and time records.
 * Independent Apps (Manufacturing, SBAIO, Hospitality) consume
 * workforce evidence ONLY through this contract and must tolerate
 * `unavailable` states when HR is absent.
 * Manufacturing production assignments remain Manufacturing-owned
 * (production_plans); scheduled-staff evidence here is descriptive
 * only and never certifies sufficiency, qualification, or authorization.
 *
 * SBAIO staff and schedule assignments carry no organization dimension,
 * so the count is a site workforce figure for the date — descriptive
 * scheduling evidence only. It never certifies staffing sufficiency,
 * skill coverage, or production authorization.
 */
class StaffingAvailabilityReadService
{
    /**
     * @return array<string,mixed>
     */
    public static function scheduledForDate(string $date): array
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return [
                'state' => 'unavailable',
                'reason' => 'invalid_schedule_date',
                'scheduled_count' => null,
                'scheduled_date' => null,
                'semantics' => 'sbaio_scheduled_active_staff_count',
            ];
        }

        try {
            $row = DB::fetchOne(
                "SELECT COUNT(*) AS c
                 FROM sbaio_schedule_assignments a
                 INNER JOIN sbaio_staff s ON s.id = a.staff_id
                 WHERE a.schedule_date = ?
                   AND LOWER(COALESCE(s.employment_status, '')) = 'active'
                   AND LOWER(COALESCE(a.assignment_status, '')) NOT IN ('cancelled', 'canceled', 'void')",
                [$date]
            ) ?: [];
            try {
                $adjusted = DB::fetchOne(
                    "SELECT COUNT(*) AS c
                     FROM sbaio_schedule_assignments a
                     INNER JOIN sbaio_staff s ON s.id = a.staff_id
                     WHERE a.schedule_date = ?
                       AND LOWER(COALESCE(s.employment_status, '')) = 'active'
                       AND LOWER(COALESCE(a.assignment_status, '')) NOT IN ('cancelled', 'canceled', 'void')
                       AND NOT EXISTS (
                           SELECT 1 FROM sbaio_leave_requests l
                           WHERE l.staff_id = a.staff_id
                             AND LOWER(COALESCE(l.leave_status, '')) = 'approved'
                             AND l.start_date <= ? AND l.end_date >= ?
                       )",
                    [$date, $date, $date]
                ) ?: [];
                if (isset($adjusted['c'])) {
                    $row = $adjusted;
                }
            } catch (\Throwable) {
                // Leave evidence unavailable: keep the unadjusted count.
            }

            return [
                'state' => 'recorded',
                'scheduled_count' => (int)($row['c'] ?? 0),
                'scheduled_date' => $date,
                'semantics' => 'sbaio_scheduled_active_staff_count',
            ];
        } catch (\Throwable) {
            return [
                'state' => 'unavailable',
                'reason' => 'sbaio_staffing_evidence_unavailable',
                'scheduled_count' => null,
                'scheduled_date' => null,
                'semantics' => 'sbaio_scheduled_active_staff_count',
            ];
        }
    }

    /**
     * Recorded personnel assignments for one organization/machine/date
     * (Proposal B, Pass 209). Only assignments captured with explicit
     * organization + machine links count; the result describes recorded
     * assignments only — never presence, attendance, qualification, or
     * production authorization. Returns state `unavailable` when the
     * link columns are absent (pre-migration installs).
     *
     * @return array<string,mixed>
     */
    public static function recordedAssignmentsForMachineDate(?int $organizationId, int $machineId, string $date): array
    {
        $unavailable = [
            'state' => 'unavailable',
            'reason' => 'personnel_link_contract_absent',
            'count' => null,
            'roles' => [],
            'semantics' => 'sbaio_recorded_assignments_for_machine_date',
        ];
        if ($machineId <= 0 || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            $unavailable['reason'] = 'invalid_assignment_scope';
            return $unavailable;
        }

        try {
            $columns = [];
            foreach (DB::fetchAll("SHOW COLUMNS FROM sbaio_schedule_assignments") ?: [] as $columnRow) {
                if (is_array($columnRow) && isset($columnRow['Field'])) {
                    $columns[(string)$columnRow['Field']] = true;
                }
            }
            if (!isset($columns['organization_id'], $columns['machine_id'], $columns['assignment_role'])) {
                return $unavailable;
            }

            $orgId = $organizationId !== null && $organizationId > 0 ? $organizationId : null;
            $orgCondition = $orgId !== null ? 'a.organization_id = ?' : 'a.organization_id IS NULL';
            $params = $orgId !== null ? [$orgId, $machineId, $date] : [$machineId, $date];
            $rows = DB::fetchAll(
                "SELECT COALESCE(NULLIF(TRIM(a.assignment_role), ''), 'unspecified') AS role, COUNT(*) AS c
                 FROM sbaio_schedule_assignments a
                 INNER JOIN sbaio_staff s ON s.id = a.staff_id
                 WHERE {$orgCondition}
                   AND a.machine_id = ?
                   AND a.schedule_date = ?
                   AND LOWER(COALESCE(s.employment_status, '')) = 'active'
                   AND LOWER(COALESCE(a.assignment_status, '')) NOT IN ('cancelled', 'canceled', 'void')
                 GROUP BY role",
                $params
            ) ?: [];

            $roles = [];
            $count = 0;
            foreach ($rows as $row) {
                if (is_array($row)) {
                    $roleCount = (int)($row['c'] ?? 0);
                    $roles[(string)($row['role'] ?? 'unspecified')] = $roleCount;
                    $count += $roleCount;
                }
            }

            return [
                'state' => $count > 0 ? 'recorded' : 'none_recorded',
                'reason' => '',
                'count' => $count,
                'roles' => $roles,
                'semantics' => 'sbaio_recorded_assignments_for_machine_date',
            ];
        } catch (\Throwable) {
            $unavailable['reason'] = 'sbaio_staffing_evidence_unavailable';
            return $unavailable;
        }
    }

    /**
     * Active staff options for explicit staff selection on submission
     * forms (id, full_name, employee_code). Mirrors the SBAIO Attendance
     * module's active-staff predicate. Returns [] when the HR tables
     * are unavailable.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function activeStaffOptions(): array
    {
        try {
            return DB::fetchAll(
                "SELECT id, full_name, employee_code FROM sbaio_staff WHERE employment_status = 'active' OR employment_status IS NULL ORDER BY full_name ASC LIMIT 500"
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Scheduled roster for a date, split into day/night shifts.
     * Night means a start hour of 18:00-04:59, or a shift/job label
     * indicating night work. Descriptive scheduling evidence only.
     *
     * @return array<string,mixed>
     */
    public static function scheduledStaffForDate(string $date): array
    {
        $unavailable = [
            'state' => 'unavailable',
            'reason' => 'sbaio_staffing_evidence_unavailable',
            'date' => $date,
            'day' => [],
            'night' => [],
            'day_count' => 0,
            'night_count' => 0,
            'semantics' => 'sbaio_scheduled_staff_by_shift',
        ];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            $unavailable['reason'] = 'invalid_schedule_date';
            return $unavailable;
        }

        try {
            $rows = DB::fetchAll(
                "SELECT a.staff_id, s.full_name, a.job_label, t.job_label AS template_job_label,
                        a.expected_start_time, a.expected_end_time, t.shift_code
                 FROM sbaio_schedule_assignments a
                 INNER JOIN sbaio_staff s ON s.id = a.staff_id
                 LEFT JOIN sbaio_schedule_templates t ON t.id = a.template_id
                 WHERE a.schedule_date = ?
                   AND LOWER(COALESCE(s.employment_status, '')) = 'active'
                   AND LOWER(COALESCE(a.assignment_status, '')) NOT IN ('cancelled', 'canceled', 'void')
                 ORDER BY a.expected_start_time ASC, s.full_name ASC",
                [$date]
            ) ?: [];
        } catch (\Throwable) {
            return $unavailable;
        }

        try {
            $leaveIdRows = DB::fetchAll(
                "SELECT staff_id FROM sbaio_leave_requests
                 WHERE LOWER(COALESCE(leave_status, '')) = 'approved'
                   AND start_date <= ? AND end_date >= ?",
                [$date, $date]
            ) ?: [];
            $leaveStaffIds = [];
            foreach ($leaveIdRows as $leaveIdRow) {
                if (is_array($leaveIdRow) && (int)($leaveIdRow['staff_id'] ?? 0) > 0) {
                    $leaveStaffIds[(int)$leaveIdRow['staff_id']] = true;
                }
            }
            if ($leaveStaffIds !== []) {
                $rows = array_values(array_filter($rows, static fn ($row): bool => !is_array($row) || !isset($leaveStaffIds[(int)($row['staff_id'] ?? 0)])));
            }
        } catch (\Throwable) {
            // Leave evidence unavailable: roster remains unfiltered.
        }

        $day = [];
        $night = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $start = trim((string)($row['expected_start_time'] ?? ''));
            $hour = (int)substr($start, 0, 2);
            $label = strtolower(trim((string)($row['shift_code'] ?? '') . ' ' . (string)($row['job_label'] ?? '') . ' ' . (string)($row['template_job_label'] ?? '')));
            $job = trim((string)($row['job_label'] ?? ''));
            if ($job === '') {
                $job = trim((string)($row['template_job_label'] ?? ''));
            }
            $entry = [
                'staff_id' => (int)($row['staff_id'] ?? 0),
                'name' => (string)($row['full_name'] ?? ''),
                'job_label' => $job,
                'start' => $start,
                'end' => trim((string)($row['expected_end_time'] ?? '')),
            ];
            if ($hour >= 18 || $hour < 5 || str_contains($label, 'night')) {
                $night[] = $entry;
            } else {
                $day[] = $entry;
            }
        }

        return [
            'state' => 'recorded',
            'date' => $date,
            'day' => $day,
            'night' => $night,
            'day_count' => count($day),
            'night_count' => count($night),
            'semantics' => 'sbaio_scheduled_staff_by_shift',
        ];
    }

    /**
     * Approved leave overlapping a date (sudden-leave evidence).
     * Descriptive only; pending/draft requests are not absence proof.
     *
     * @return array<string,mixed>
     */
    public static function staffOnLeaveForDate(string $date): array
    {
        $unavailable = [
            'state' => 'unavailable',
            'reason' => 'sbaio_leave_evidence_unavailable',
            'date' => $date,
            'rows' => [],
            'count' => 0,
            'semantics' => 'sbaio_approved_leave_for_date',
        ];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            $unavailable['reason'] = 'invalid_schedule_date';
            return $unavailable;
        }

        try {
            $rows = DB::fetchAll(
                "SELECT l.staff_id, COALESCE(NULLIF(s.full_name, ''), l.legacy_name_ref, '') AS staff_name,
                        l.leave_type, l.start_date, l.end_date, l.leave_status
                 FROM sbaio_leave_requests l
                 LEFT JOIN sbaio_staff s ON s.id = l.staff_id
                 WHERE LOWER(COALESCE(l.leave_status, '')) = 'approved'
                   AND l.start_date <= ? AND l.end_date >= ?
                 ORDER BY staff_name ASC",
                [$date, $date]
            ) ?: [];
        } catch (\Throwable) {
            return $unavailable;
        }

        $leaveRows = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $leaveRows[] = [
                'staff_id' => (int)($row['staff_id'] ?? 0),
                'name' => trim((string)($row['staff_name'] ?? '')),
                'leave_type' => (string)($row['leave_type'] ?? ''),
                'start_date' => (string)($row['start_date'] ?? ''),
                'end_date' => (string)($row['end_date'] ?? ''),
                'status' => (string)($row['leave_status'] ?? ''),
            ];
        }

        return [
            'state' => 'recorded',
            'date' => $date,
            'rows' => $leaveRows,
            'count' => count($leaveRows),
            'semantics' => 'sbaio_approved_leave_for_date',
        ];
    }
}
