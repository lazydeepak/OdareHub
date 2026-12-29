<?php

declare(strict_types=1);

namespace Apps\Hr\Services;

use App\Core\DB;

require_once APP_ROOT . '/apps/Platform/modules/Organization/Services/OrganizationMembershipRepository.php';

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

    /**
     * Attendance rows for one staff member in a period (Pass 234;
     * exact columns/order previously queried by SBAIO TimecardService).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function attendanceRowsForStaffPeriod(int $staffId, string $fromDate, string $toDate): array
    {
        if ($staffId <= 0 || !self::validDate($fromDate) || !self::validDate($toDate)) {
            return [];
        }
        try {
            return DB::fetchAll(
                'SELECT attendance_date, work_start_at, work_end_at, break_start_at, break_end_at, day_marker
                 FROM sbaio_attendance_daily
                 WHERE staff_id = ? AND attendance_date BETWEEN ? AND ?
                 ORDER BY attendance_date ASC',
                [$staffId, $fromDate, $toDate]
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * All attendance rows in a period (Pass 234; TimecardGenerationService).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function attendanceRowsForPeriod(string $fromDate, string $toDate): array
    {
        if (!self::validDate($fromDate) || !self::validDate($toDate)) {
            return [];
        }
        try {
            return DB::fetchAll(
                'SELECT * FROM sbaio_attendance_daily WHERE attendance_date BETWEEN ? AND ?',
                [$fromDate, $toDate]
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function scheduleRowsForStaffPeriod(int $staffId, string $fromDate, string $toDate): array
    {
        if ($staffId <= 0 || !self::validDate($fromDate) || !self::validDate($toDate)) {
            return [];
        }
        try {
            return DB::fetchAll(
                'SELECT schedule_date, expected_start_time, expected_end_time, break_start_time, break_end_time, expected_break_minutes
                 FROM sbaio_schedule_assignments
                 WHERE staff_id = ? AND schedule_date BETWEEN ? AND ?
                 ORDER BY schedule_date ASC',
                [$staffId, $fromDate, $toDate]
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function scheduleRowsForPeriod(string $fromDate, string $toDate): array
    {
        if (!self::validDate($fromDate) || !self::validDate($toDate)) {
            return [];
        }
        try {
            return DB::fetchAll(
                'SELECT * FROM sbaio_schedule_assignments WHERE schedule_date BETWEEN ? AND ?',
                [$fromDate, $toDate]
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Approved leave overlapping a period for one staff member
     * (Pass 234; TimecardService projection columns).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function approvedLeaveRowsForStaffPeriod(int $staffId, string $fromDate, string $toDate): array
    {
        if ($staffId <= 0 || !self::validDate($fromDate) || !self::validDate($toDate)) {
            return [];
        }
        try {
            return DB::fetchAll(
                "SELECT start_date, end_date, leave_type
                 FROM sbaio_leave_requests
                 WHERE staff_id = ? AND leave_status = 'approved' AND end_date >= ? AND start_date <= ?",
                [$staffId, $fromDate, $toDate]
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function approvedLeaveRowsForPeriod(string $fromDate, string $toDate): array
    {
        if (!self::validDate($fromDate) || !self::validDate($toDate)) {
            return [];
        }
        try {
            return DB::fetchAll(
                "SELECT * FROM sbaio_leave_requests WHERE leave_status = 'approved' AND end_date >= ? AND start_date <= ?",
                [$fromDate, $toDate]
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function holidayRowsForPeriod(string $fromDate, string $toDate): array
    {
        if (!self::validDate($fromDate) || !self::validDate($toDate)) {
            return [];
        }
        try {
            return DB::fetchAll(
                'SELECT holiday_date, holiday_name
                 FROM sbaio_holiday_calendar
                 WHERE is_active = 1 AND holiday_date BETWEEN ? AND ?',
                [$fromDate, $toDate]
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function holidayCalendarRowsForPeriod(string $fromDate, string $toDate): array
    {
        if (!self::validDate($fromDate) || !self::validDate($toDate)) {
            return [];
        }
        try {
            return DB::fetchAll(
                'SELECT * FROM sbaio_holiday_calendar WHERE is_active = 1 AND holiday_date BETWEEN ? AND ?',
                [$fromDate, $toDate]
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Active staff rows for timecard generation (Pass 234).
     *
     * @param array<int,int>|null $staffFilterIds
     * @return array<int,array<string,mixed>>
     */
    public static function activeStaffForGeneration(?array $staffFilterIds = null, ?int $organizationId = null): array
    {
        try {
            $sql = "SELECT id, full_name, name_ref, salary_type, salary_rate, helper_classification, join_date, hire_date, exit_date
             FROM sbaio_staff
             WHERE (employment_status = 'active' OR employment_status IS NULL) AND (status = 'active' OR status IS NULL)";
            $params = [];
            $ids = [];
            foreach (($staffFilterIds ?? []) as $staffId) {
                $staffId = (int)$staffId;
                if ($staffId > 0) {
                    $ids[] = $staffId;
                }
            }
            if ($ids !== []) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $sql .= " AND id IN ({$placeholders})";
                $params = $ids;
            }
            if ($organizationId !== null && $organizationId > 0 && self::staffOrganizationColumnAvailable()) {
                $sql .= ' AND organization_id = ?';
                $params[] = $organizationId;
            }
            return DB::fetchAll($sql, $params) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Staff selection rows for timecard reporting (Pass 234;
     * branch/department filters + archived exclusion preserved).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function staffRowsForSelection(string $branch, string $department): array
    {
        try {
            $where = ["COALESCE(status, 'active') <> 'archived'"];
            $params = [];
            if ($branch !== '') {
                $where[] = 'branch_name = ?';
                $params[] = $branch;
            }
            if ($department !== '') {
                $where[] = 'department_name = ?';
                $params[] = $department;
            }
            return DB::fetchAll(
                'SELECT id, employee_code, full_name, name_ref, branch_name, department_name, salary_type, salary_rate, employment_status, status
                 FROM sbaio_staff
                 WHERE ' . implode(' AND ', $where) . '
                 ORDER BY CASE WHEN COALESCE(employment_status, \'active\') = \'active\' THEN 0 ELSE 1 END, full_name ASC',
                $params
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Distinct values for whitelisted staff dimension columns
     * (branch_name / department_name; Pass 234).
     *
     * @return array<int,string>
     */
    public static function staffDimensionValues(string $column): array
    {
        $column = strtolower(trim($column));
        if (!in_array($column, ['branch_name', 'department_name'], true)) {
            return [];
        }
        try {
            $rows = DB::fetchAll(
                'SELECT DISTINCT ' . $column . ' AS value
                 FROM sbaio_staff
                 WHERE COALESCE(status, \'active\') <> \'archived\' AND ' . $column . ' IS NOT NULL AND TRIM(' . $column . ') <> \'\'
                 ORDER BY ' . $column . ' ASC'
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
        return array_values(array_filter(array_map(
            static fn ($row): string => trim((string)($row['value'] ?? '')),
            $rows
        )));
    }

    /**
     * Distinct HR-record years across attendance/schedule/leave/
     * holiday tables (Pass 234; merged by callers with own-table years).
     *
     * @return array<int,int>
     */
    public static function yearsWithHrRecords(): array
    {
        $specs = [
            ['sbaio_attendance_daily', 'attendance_date'],
            ['sbaio_schedule_assignments', 'schedule_date'],
            ['sbaio_leave_requests', 'start_date'],
            ['sbaio_leave_requests', 'end_date'],
            ['sbaio_holiday_calendar', 'holiday_date'],
        ];
        $years = [];
        foreach ($specs as [$table, $column]) {
            try {
                $rows = DB::fetchAll(
                    "SELECT DISTINCT YEAR({$column}) AS year_value FROM {$table} WHERE {$column} IS NOT NULL ORDER BY year_value DESC"
                ) ?: [];
            } catch (\Throwable) {
                continue;
            }
            foreach ($rows as $row) {
                $year = (int)($row['year_value'] ?? 0);
                if ($year > 0) {
                    $years[$year] = $year;
                }
            }
        }
        return array_values($years);
    }

    /**
     * Full staff row by id (Pass 234; parity/import identity resolution).
     *
     * @return array<string,mixed>|null
     */
    public static function findStaffById(int $staffId): ?array
    {
        if ($staffId <= 0) {
            return null;
        }
        try {
            $row = DB::fetchOne('SELECT * FROM sbaio_staff WHERE id = ? LIMIT 1', [$staffId]);
            return is_array($row) ? $row : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function findStaffByNameRef(string $nameRef): ?array
    {
        $nameRef = trim($nameRef);
        if ($nameRef === '') {
            return null;
        }
        try {
            $row = DB::fetchOne('SELECT * FROM sbaio_staff WHERE name_ref = ? LIMIT 1', [$nameRef]);
            return is_array($row) ? $row : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function findStaffByFullName(string $fullName): ?array
    {
        $fullName = trim($fullName);
        if ($fullName === '') {
            return null;
        }
        try {
            $row = DB::fetchOne('SELECT * FROM sbaio_staff WHERE full_name = ? LIMIT 1', [$fullName]);
            return is_array($row) ? $row : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Salary fields by staff id for payroll scaffold post-fill (Pass 234).
     *
     * @param array<int,int> $staffIds
     * @return array<int,array{salary_type:mixed,salary_rate:mixed}>
     */
    public static function staffSalaryByIds(array $staffIds): array
    {
        return self::staffRowsByIds($staffIds, ['salary_type', 'salary_rate']);
    }

    /**
     * Display names by staff id for payroll surfaces (Pass 234).
     *
     * @param array<int,int> $staffIds
     * @return array<int,string>
     */
    public static function staffNamesByIds(array $staffIds): array
    {
        $names = [];
        foreach (self::staffRowsByIds($staffIds, ['full_name']) as $staffId => $row) {
            $names[$staffId] = (string)($row['full_name'] ?? '');
        }
        return $names;
    }

    /**
     * Display identity (name + employee code) by staff id (Pass 234;
     * SBAIO report post-fill replacing LEFT JOINs on sbaio_staff).
     *
     * @param array<int,int> $staffIds
     * @return array<int,array{full_name:mixed,employee_code:mixed}>
     */
    public static function staffIdentityByIds(array $staffIds): array
    {
        $result = [];
        foreach (self::staffRowsByIds($staffIds, ['full_name', 'employee_code']) as $staffId => $row) {
            $result[$staffId] = [
                'full_name' => $row['full_name'] ?? null,
                'employee_code' => $row['employee_code'] ?? null,
            ];
        }
        return $result;
    }

    /**
     * Workforce table counts for dashboards (Pass 234). Missing tables
     * count as 0, matching prior dashboard count semantics.
     *
     * @return array<string,int>
     */
    public static function workforceCounts(): array
    {
        return [
            'staff' => self::countTableRows('sbaio_staff'),
            'attendance' => self::countTableRows('sbaio_attendance_daily'),
            'leave' => self::countTableRows('sbaio_leave_requests'),
            'holidays' => self::countTableRows('sbaio_holiday_calendar'),
            'schedules' => self::countTableRows('sbaio_schedule_assignments'),
        ];
    }

    /**
     * Monthly attendance summary series for dashboards (Pass 234).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function attendanceMonthlySummary(): array
    {
        try {
            return DB::fetchAll(
                "SELECT DATE_FORMAT(attendance_date, '%Y-%m') AS ym,
                        COUNT(*) AS rows_count,
                        SUM(CASE WHEN work_start_at IS NULL OR work_end_at IS NULL THEN 1 ELSE 0 END) AS missing_count
                 FROM sbaio_attendance_daily
                 GROUP BY DATE_FORMAT(attendance_date, '%Y-%m')
                 ORDER BY ym DESC
                 LIMIT 12"
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Count attendance rows missing a punch on workday-like days.
     *
     * Holiday/leave/off/closed day markers are excluded so intentional
     * non-work days are not reported as missing punches; unavailable
     * storage counts as 0 via countTableRows().
     */
    public static function countMissingPunches(): int
    {
        return self::countTableRows(
            'sbaio_attendance_daily',
            "(work_start_at IS NULL OR work_end_at IS NULL) AND LOWER(COALESCE(day_marker, 'workday')) NOT IN ('holiday','leave','off_day','closed')"
        );
    }

    /**
     * Count leave requests awaiting decision (draft/pending/submitted; NULL status counts as draft).
     *
     * Visibility count only; the leave approval lifecycle stays SBAIO-owned.
     */
    public static function countPendingLeaveRequests(): int
    {
        return self::countTableRows(
            'sbaio_leave_requests',
            "LOWER(COALESCE(leave_status, 'draft')) IN ('draft','pending','submitted')"
        );
    }

    /**
     * Latest recorded date per HR table (Pass 234; default-period
     * evidence for SBAIO timecard reporting).
     *
     * @return array<string,string>
     */
    public static function latestHrRecordDates(): array
    {
        $specs = [
            'sbaio_attendance_daily' => 'attendance_date',
            'sbaio_schedule_assignments' => 'schedule_date',
            'sbaio_leave_requests' => 'end_date',
            'sbaio_holiday_calendar' => 'holiday_date',
        ];
        $latest = [];
        foreach ($specs as $table => $column) {
            try {
                $row = DB::fetchOne("SELECT MAX({$column}) AS latest FROM {$table}");
            } catch (\Throwable) {
                continue;
            }
            $value = is_array($row) ? trim((string)($row['latest'] ?? '')) : '';
            if ($value !== '') {
                $latest[$table] = $value;
            }
        }
        return $latest;
    }

    /**
     * Whether sbaio_staff carries the organization_id column
     * (Pass 239 migration). Cached per request.
     */
    public static function staffOrganizationColumnAvailable(): bool
    {
        // Positive results are cached for the request; negative
        // results are re-checked so a mid-process migration apply
        // (and disposable qualification) is observed immediately.
        static $available = false;
        if ($available) {
            return true;
        }
        $available = self::tableHasColumn('sbaio_staff', 'organization_id');
        return $available;
    }

    /**
     * Organization ids a viewer may see workforce records for
     * (Pass 251 consolidation of the HR screen helper):
     * - platform admins / admin-like roles: null (unscoped);
     * - organization column absent: [] for ordinary users (fail
     *   closed pre-migration, Pass 241);
     * - otherwise the user's active membership organizations.
     *
     * @param array<string,mixed>|null $user
     * @return array<int,int>|null
     */
    public static function visibleOrganizationIdsForUser(?array $user): ?array
    {
        if (!is_array($user)) {
            return [];
        }
        if (self::isPlatformAdminUser($user)) {
            return null;
        }
        if (!self::staffOrganizationColumnAvailable()) {
            return [];
        }
        return self::userOrganizationIds((int)($user['id'] ?? 0));
    }

    /**
     * Active organization ids for a platform user (Pass 239), via the
     * Platform membership repository. Empty when unavailable.
     *
     * @return array<int,int>
     */
    public static function userOrganizationIds(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        try {
            $repository = new \Plugins\Organization\Services\OrganizationMembershipRepository();
            $evidence = $repository->listEvidenceForUser($userId, new \DateTimeImmutable());
        } catch (\Throwable) {
            return [];
        }
        $organizationIds = [];
        foreach ($evidence as $entry) {
            if (!is_array($entry) || ($entry['is_active'] ?? false) !== true) {
                continue;
            }
            $organizationId = (int)($entry['organization_id'] ?? 0);
            if ($organizationId > 0) {
                $organizationIds[$organizationId] = $organizationId;
            }
        }
        return array_values($organizationIds);
    }

    /**
     * Active staff options scoped to one organization (Pass 239).
     * Requires the organization column; legacy NULL-org staff are
     * excluded (fail-closed for org-scoped callers).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function activeStaffOptionsForOrganization(int $organizationId): array
    {
        if ($organizationId <= 0 || !self::staffOrganizationColumnAvailable()) {
            return [];
        }
        try {
            return DB::fetchAll(
                "SELECT id, full_name, employee_code FROM sbaio_staff WHERE organization_id = ? AND (employment_status = 'active' OR employment_status IS NULL) ORDER BY full_name ASC LIMIT 500",
                [$organizationId]
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Active staff options across several organizations (Pass 239;
     * multi-membership viewers). Same fail-closed column rule.
     *
     * @param array<int,int> $organizationIds
     * @return array<int,array<string,mixed>>
     */
    public static function activeStaffOptionsForOrganizations(array $organizationIds): array
    {
        $ids = [];
        foreach ($organizationIds as $organizationId) {
            $organizationId = (int)$organizationId;
            if ($organizationId > 0) {
                $ids[$organizationId] = $organizationId;
            }
        }
        if ($ids === [] || !self::staffOrganizationColumnAvailable()) {
            return [];
        }
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            return DB::fetchAll(
                "SELECT id, full_name, employee_code FROM sbaio_staff WHERE organization_id IN ({$placeholders}) AND (employment_status = 'active' OR employment_status IS NULL) ORDER BY full_name ASC LIMIT 500",
                array_values($ids)
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Scheduled active-staff count for one organization + date via
     * recorded assignments (Pass 239), approved-leave adjusted like
     * scheduledForDate(). Descriptive only.
     *
     * @return array<string,mixed>
     */
    public static function scheduledCountForOrganization(string $date, int $organizationId): array
    {
        $unavailable = [
            'state' => 'unavailable',
            'reason' => 'organization_scope_unavailable',
            'scheduled_count' => null,
            'scheduled_date' => $date,
            'organization_id' => $organizationId,
            'semantics' => 'hr_scheduled_active_staff_count_for_organization',
        ];
        if ($organizationId <= 0 || !self::validDate($date)) {
            return $unavailable;
        }
        try {
            $row = DB::fetchOne(
                "SELECT COUNT(*) AS c
                 FROM sbaio_schedule_assignments a
                 INNER JOIN sbaio_staff s ON s.id = a.staff_id
                 WHERE a.schedule_date = ? AND a.organization_id = ?
                   AND LOWER(COALESCE(s.employment_status, '')) = 'active'
                   AND LOWER(COALESCE(a.assignment_status, '')) NOT IN ('cancelled', 'canceled', 'void')
                   AND NOT EXISTS (
                       SELECT 1 FROM sbaio_leave_requests l
                       WHERE l.staff_id = a.staff_id
                         AND LOWER(COALESCE(l.leave_status, '')) = 'approved'
                         AND l.start_date <= ? AND l.end_date >= ?
                   )",
                [$date, $organizationId, $date, $date]
            ) ?: [];
        } catch (\Throwable) {
            return $unavailable;
        }
        $count = (int)($row['c'] ?? 0);
        return [
            'state' => $count > 0 ? 'recorded' : 'none_recorded',
            'reason' => '',
            'scheduled_count' => $count,
            'scheduled_date' => $date,
            'organization_id' => $organizationId,
            'semantics' => 'hr_scheduled_active_staff_count_for_organization',
        ];
    }

    /** Whether $table has $column (SHOW COLUMNS); lookup errors are false, so org-scoped reads degrade closed. */
    private static function tableHasColumn(string $table, string $column): bool
    {
        try {
            $rows = DB::fetchAll("SHOW COLUMNS FROM {$table}") ?: [];
        } catch (\Throwable) {
            return false;
        }
        foreach ($rows as $row) {
            if (is_array($row) && (string)($row['Field'] ?? '') === $column) {
                return true;
            }
        }
        return false;
    }

    /**
     * Staff row by employee code (Pass 240; DataExchange import
     * resolution). Case-insensitive exact match, mirroring the prior
     * import query.
     *
     * @return array<string,mixed>|null
     */
    public static function findStaffByEmployeeCode(string $employeeCode): ?array
    {
        $employeeCode = trim($employeeCode);
        if ($employeeCode === '') {
            return null;
        }
        try {
            $row = DB::fetchOne(
                "SELECT * FROM sbaio_staff WHERE LOWER(COALESCE(employee_code,'')) = LOWER(?) LIMIT 1",
                [$employeeCode]
            );
            return is_array($row) ? $row : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Resolve the organization a write may stamp for a staff member
     * (Pass 240). Returns the organization id to stamp, or null when
     * no stamp applies:
     * - organization column absent (pre-migration): null (writes
     *   continue with legacy semantics);
     * - column present, staff carries an organization: that id;
     * - column present, staff is legacy NULL-org: null (write stays
     *   legacy-unscoped) unless an expected organization is given.
     *
     * @throws \InvalidArgumentException when an expected organization
     *         is supplied and the staff record does not belong to it
     *         (foreign or legacy NULL), or the staff row is missing.
     */
    public static function resolveStaffOrganizationForWrite(int $staffId, ?int $expectedOrganizationId = null): ?int
    {
        $staff = self::findStaffById($staffId);
        if ($staff === null) {
            throw new \InvalidArgumentException('Selected staff member is not available.');
        }
        if (!self::staffOrganizationColumnAvailable()) {
            if ($expectedOrganizationId !== null && $expectedOrganizationId > 0) {
                throw new \InvalidArgumentException('Organization isolation is not available before the HR organization migration.');
            }
            return null;
        }
        $staffOrganizationId = (int)($staff['organization_id'] ?? 0);
        if ($expectedOrganizationId !== null && $expectedOrganizationId > 0) {
            if ($staffOrganizationId !== $expectedOrganizationId) {
                throw new \InvalidArgumentException('Staff member does not belong to the selected organization.');
            }
            return $expectedOrganizationId;
        }
        return $staffOrganizationId > 0 ? $staffOrganizationId : null;
    }

    /**
     * Whether attendance/leave rows can carry organization_id today
     * (Pass 239 column presence on either table; both migrate together).
     */
    public static function organizationStampingAvailable(): bool
    {
        return self::staffOrganizationColumnAvailable();
    }

    /**
     * Platform-admin / admin-like detection mirroring
     * Auth::requireAppAccess (Pass 241 actor checks).
     *
     * @param array<string,mixed>|null $user
     */
    public static function isPlatformAdminUser(?array $user): bool
    {
        if (!is_array($user)) {
            return false;
        }
        if (strtolower(trim((string)($user['authority_role'] ?? ''))) === 'platform_admin') {
            return true;
        }
        $roleSlug = str_replace([' ', '_', '-'], '', strtolower(trim((string)($user['role'] ?? ''))));
        return in_array($roleSlug, ['admin', 'itadmin', 'itadministrator', 'sysadmin', 'systemadmin', 'systemadministrator'], true);
    }

    /**
     * Authorize an actor to write workforce records for a staff
     * member (Pass 241). Returns the organization id to stamp.
     *
     * - Platform admins: always authorized (legacy NULL stamping
     *   preserved; authorized administrative access to historical
     *   records).
     * - Ordinary actors: require an actor user id; the staff
     *   organization must be one of the actor's active memberships.
     *   Pre-migration (organization column absent) and legacy
     *   NULL-org staff fail closed for ordinary actors because
     *   isolation cannot be enforced.
     * - No actor context at all: denied (no legacy actor-less path).
     *
     * @throws \InvalidArgumentException on denial.
     */
    public static function assertActorMayWriteForStaff(int $staffId, ?int $actorUserId = null, bool $actorIsPlatformAdmin = false): ?int
    {
        $staffOrganizationId = self::resolveStaffOrganizationForWrite($staffId);
        if ($actorIsPlatformAdmin) {
            return $staffOrganizationId;
        }
        if ($actorUserId === null || $actorUserId <= 0) {
            throw new \InvalidArgumentException('An actor context is required for workforce writes.');
        }
        if (!self::staffOrganizationColumnAvailable()) {
            throw new \InvalidArgumentException('Organization isolation is not available before the HR organization migration.');
        }
        if ($staffOrganizationId === null) {
            throw new \InvalidArgumentException('Staff member has no organization assignment.');
        }
        if (!in_array($staffOrganizationId, self::userOrganizationIds($actorUserId), true)) {
            throw new \InvalidArgumentException('Staff member belongs to another organization.');
        }
        return $staffOrganizationId;
    }

    /** Format-only Y-m-d shape check; calendar validity is enforced by callers/storage where needed. */
    private static function validDate(string $date): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1;
    }

    /**
     * COUNT(*) helper for fixed HR tables with an internal WHERE fragment.
     *
     * $table/$where are service-owned constants only (never user input;
     * interpolated by design). Any read failure returns 0 so absent HR
     * storage degrades counts instead of fataling consumers.
     */
    private static function countTableRows(string $table, ?string $where = null): int
    {
        try {
            $row = DB::fetchOne('SELECT COUNT(*) AS total FROM ' . $table . ($where !== null ? ' WHERE ' . $where : ''));
            return (int)($row['total'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * @param array<int,int> $staffIds
     * @param array<int,string> $columns
     * @return array<int,array<string,mixed>>
     */
    private static function staffRowsByIds(array $staffIds, array $columns): array
    {
        $ids = [];
        foreach ($staffIds as $staffId) {
            $staffId = (int)$staffId;
            if ($staffId > 0) {
                $ids[$staffId] = true;
            }
        }
        if ($ids === []) {
            return [];
        }
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $rows = DB::fetchAll(
                'SELECT id, ' . implode(', ', $columns) . " FROM sbaio_staff WHERE id IN ({$placeholders})",
                array_keys($ids)
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
        $result = [];
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['id'])) {
                $result[(int)$row['id']] = $row;
            }
        }
        return $result;
    }
}
